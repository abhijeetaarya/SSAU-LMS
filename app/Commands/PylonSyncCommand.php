<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Pylon\Models\PylonProjectModel;
use Modules\Pylon\Services\PylonLeadSyncService;

class PylonSyncCommand extends BaseCommand
{
    protected $group       = 'Pylon';
    protected $name        = 'pylon:sync';
    protected $description = 'Sync Pylon projects: poll events, then re-sync flagged projects with row-level locking.';

    public function run(array $params)
    {
        $limit = isset($params[0]) ? max(1, (int) $params[0]) : 20;

        $pylon = service('pylon');
        $m     = new PylonProjectModel();
        $db    = db_connect();

        // ---- Step 1: Poll events to discover recently changed projects
        $this->pollEvents($pylon, $m, $db);

        // ---- Step 2: Process flagged rows
        $candidates = $m->getRowsNeedingSync($limit * 3);

        if (empty($candidates)) {
            CLI::write('No pending Pylon sync.', 'yellow');
            return;
        }

        $syncService = new PylonLeadSyncService($db);
        $processed   = 0;

        foreach ($candidates as $row) {
            if ($processed >= $limit) break;

            $id             = (int) ($row['id'] ?? 0);
            $leadId         = (int) ($row['lead_id'] ?? 0);
            $pylonProjectId = (string) ($row['pylon_project_id'] ?? '');

            if (!$id || !$pylonProjectId) continue;

            // Acquire lock (5 minutes)
            $token = bin2hex(random_bytes(16));

            if (!$m->acquireLock($id, $token, 300)) {
                continue; // locked by another worker
            }

            CLI::write("Locked id={$id} lead={$leadId} project={$pylonProjectId}", 'cyan');

            $update = [
                'synced_at'       => date('Y-m-d H:i:s'),
                'last_sync_error' => null,
                'needs_sync'      => 0,
            ];

            try {
                // Fetch latest project data from Pylon
                $projectResp = $pylon->getProject($pylonProjectId);

                if (!$projectResp['ok']) {
                    $update['last_sync_error'] = 'getProject failed: ' . ($projectResp['error'] ?? '');
                    $update['needs_sync']      = 1; // retry next run
                } else {
                    $project  = $projectResp['data'];
                    $customer = $syncService->buildCustomerData($project);

                    // Fetch designs
                    $designIds = $project['data']['relationships']['designs']['data'] ?? [];
                    $designs   = [];

                    foreach ($designIds as $dRef) {
                        if (empty($dRef['id'])) continue;

                        $dResp = $pylon->getSolarDesign($dRef['id']);
                        if ($dResp['ok']) {
                            $designs[] = $dResp['data'];
                        }
                    }

                    // Update project record
                    $attr = $project['data']['attributes'] ?? [];
                    $normalized = [
                        'customer' => $customer,
                        'project'  => $project['data'] ?? [],
                        'designs'  => array_map(fn($d) => $d['data'] ?? [], $designs),
                    ];

                    $update['project_name']    = $attr['title'] ?? $attr['name'] ?? null;
                    $update['project_status']  = $attr['status'] ?? null;
                    $update['customer_name']   = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
                    $update['customer_email']  = $customer['email'] ?? null;
                    $update['customer_phone']  = $customer['phone_no'] ?? null;
                    $update['customer_mobile'] = $customer['mobile_no'] ?? null;
                    $update['site_address']    = $customer['address'] ?? null;
                    $update['project_json']    = json_encode($project, JSON_UNESCAPED_UNICODE);
                    $update['normalized_json'] = json_encode($normalized, JSON_UNESCAPED_UNICODE);

                    // Re-save designs
                    if ($leadId > 0) {
                        $designModel = new \Modules\Pylon\Models\PylonSolarDesignModel($db);
                        $designModel->deleteByProjectId($pylonProjectId);

                        foreach ($designs as $design) {
                            $dData = $design['data'] ?? [];
                            $dAttr = $dData['attributes'] ?? [];

                            $designModel->insert([
                                'lead_id'          => $leadId,
                                'pylon_project_id' => $pylonProjectId,
                                'pylon_design_id'  => $dData['id'] ?? null,
                                'design_type'      => $dData['type'] ?? null,
                                'is_primary'       => !empty($dAttr['is_primary']) ? 1 : 0,
                                'summary_text'     => is_array($dAttr['summary'] ?? null)
                                    ? json_encode($dAttr['summary'], JSON_UNESCAPED_UNICODE)
                                    : ($dAttr['summary'] ?? null),
                                'description_text' => is_array($dAttr['description'] ?? null)
                                    ? json_encode($dAttr['description'], JSON_UNESCAPED_UNICODE)
                                    : ($dAttr['description'] ?? null),
                                'pricing_json'     => json_encode($dAttr['pricing'] ?? [], JSON_UNESCAPED_UNICODE),
                                'line_items_json'  => json_encode($dAttr['line_items'] ?? [], JSON_UNESCAPED_UNICODE),
                                'design_json'      => json_encode($design, JSON_UNESCAPED_UNICODE),
                                'synced_at'        => date('Y-m-d H:i:s'),
                            ]);
                        }
                    }

                    CLI::write("Synced project={$pylonProjectId} designs=" . count($designs), 'green');
                }
            } catch (\Throwable $e) {
                $update['last_sync_error'] = $e->getMessage();
                $update['needs_sync']      = 1; // retry
                CLI::write("Error project={$pylonProjectId}: " . $e->getMessage(), 'red');
            }

            // Update record
            $m->update($id, $update);

            // Release lock ALWAYS
            $m->releaseLock($id);

            $processed++;
        }

        CLI::write("Done. processed={$processed}", 'yellow');
    }

    /**
     * Poll Pylon's events endpoint to discover recently changed projects
     * and flag them for sync.
     */
    protected function pollEvents($pylon, PylonProjectModel $m, $db): void
    {
        try {
            $resp = $pylon->getEvents([
                'filter[created_at.within]' => 'PT30M', // last 30 minutes
            ]);

            if (!$resp['ok']) {
                CLI::write('Event polling failed: ' . ($resp['error'] ?? ''), 'red');
                return;
            }

            $events = $resp['data']['data'] ?? [];

            if (empty($events)) {
                CLI::write('No recent events.', 'yellow');
                return;
            }

            $flagged = 0;

            foreach ($events as $event) {
                $eventAttr = $event['attributes'] ?? [];
                $eventId   = $event['id'] ?? null;

                // Look for project-related relationships
                $projectRef = $event['relationships']['solar_project']['data'] ?? null;

                if (empty($projectRef['id'])) continue;

                $pylonProjectId = $projectRef['id'];

                // Flag the project for sync if it exists locally
                $existing = $m->getByProjectId($pylonProjectId);

                if ($existing) {
                    $db->table('pylon_projects')
                        ->where('id', $existing['id'])
                        ->update([
                            'needs_sync'    => 1,
                            'last_event_id' => $eventId,
                            'last_event_at' => date('Y-m-d H:i:s'),
                        ]);
                    $flagged++;
                }
            }

            if ($flagged > 0) {
                CLI::write("Flagged {$flagged} project(s) from events.", 'green');
            }
        } catch (\Throwable $e) {
            CLI::write('Event polling exception: ' . $e->getMessage(), 'red');
        }
    }
}
