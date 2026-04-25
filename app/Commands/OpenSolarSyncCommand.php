<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Salesform\Models\OpenSolarProjectsModel;
use App\Services\OpenSolarKpiService;
use App\Services\S3Service;

class OpenSolarSyncCommand extends BaseCommand
{
    protected $group       = 'OpenSolar';
    protected $name        = 'opensolar:sync';
    protected $description = 'Sync OpenSolar projects (row lock) + compute KPI tables from systems/details payload.';

    public function run(array $params)
    {
        $limit = isset($params[0]) ? max(1, (int) $params[0]) : 20;

        /** @var \App\Services\OpenSolarService $os */
        $os = service('opensolar');

        $m  = new OpenSolarProjectsModel();
        $db = db_connect();

        // Find candidates needing sync
        $candidates = $m->groupStart()
                ->where('needs_project_sync', 1)
                ->orWhere('needs_system_sync', 1)
            ->groupEnd()
            ->orderBy('last_webhook_at', 'ASC')
            ->findAll($limit * 3);

        if (!$candidates) {
            CLI::write('No pending OpenSolar sync.', 'yellow');
            return;
        }

        $processed = 0;

        foreach ($candidates as $row) {
            if ($processed >= $limit) break;

            $id        = (int) ($row['id'] ?? 0);
            $leadId    = (int) ($row['lead_id'] ?? 0);
            $projectId = (int) ($row['opensolar_project_id'] ?? 0);
            if (!$id || !$leadId || !$projectId) continue;

            // ---- lock (5 minutes)
            $token = bin2hex(random_bytes(16));
            $now   = date('Y-m-d H:i:s');
            $exp   = date('Y-m-d H:i:s', time() + 300);

            $builder = $db->table($m->table);
            $builder->set([
                'sync_lock_token'      => $token,
                'sync_locked_at'       => $now,
                'sync_lock_expires_at' => $exp,
            ]);

            $builder->where('id', $id)
                // lock only if unlocked OR expired
                ->groupStart()
                    ->where('sync_lock_expires_at IS NULL', null, false)
                    ->orWhere('sync_lock_expires_at <', $now)
                ->groupEnd()
                // must still need sync at claim time
                ->groupStart()
                    ->where('needs_project_sync', 1)
                    ->orWhere('needs_system_sync', 1)
                ->groupEnd();

            $builder->update();

            if ($db->affectedRows() !== 1) {
                continue; // locked by another worker
            }

            // Reload after lock
            $row = $m->find($id);
            if (!$row) continue;

            $needsProject = (int) ($row['needs_project_sync'] ?? 0) === 1;
            $needsSystem  = (int) ($row['needs_system_sync'] ?? 0) === 1;

            CLI::write("Locked lead={$leadId} project={$projectId} (P={$needsProject} S={$needsSystem})", 'cyan');

            $update = [
                'last_synced_at'  => date('Y-m-d H:i:s'),
                'last_sync_error' => null,
            ];

            $normalizedDetails = null; // array

            // ---- project sync
            if ($needsProject) {
                $p = $os->getProject($projectId);
                if (!$p['ok']) {
                    $update['last_sync_error'] = 'getProject failed: ' . ($p['error'] ?? '');
                    // keep needs_project_sync=1 (retry)
                } else {
                    $update['raw_project_json']    = json_encode($p['data'], JSON_UNESCAPED_SLASHES);
                    $update['needs_project_sync']  = 0;
                }
            }

            // ---- system/details sync
            if ($needsSystem) {
                $sd = $os->getSystemsDetails($projectId);

                if (!$sd['ok']) {
                    $msg = 'getSystemsDetails failed ' . ($sd['error'] ?? '');
                    $update['last_sync_error'] = $update['last_sync_error']
                        ? ($update['last_sync_error'] . ' | ' . $msg)
                        : $msg;

                    // keep flag = 1 so it retries
                    $update['needs_system_sync'] = 1;
                } else {
                    // Normalize + slim to avoid max_allowed_packet and to make KPI extraction stable
                    $normalizedDetails = OpenSolarKpiService::buildKpiPayload($sd['data']);

                    $json = json_encode($normalizedDetails, JSON_UNESCAPED_SLASHES);
                    log_message('debug', 'KPI payload bytes=' . strlen($json));

                    $update['raw_system_details_json'] = $json;
                    $update['needs_system_sync']       = 0;
                }
            }

            // ---- Release lock ALWAYS (so next run can retry quickly)
            $update['sync_lock_token']      = null;
            $update['sync_locked_at']       = null;
            $update['sync_lock_expires_at'] = null;

            $m->update($id, $update);

            // ---- KPI compute
            // If we just fetched systems -> use normalizedDetails
            // Else if systems weren't fetched in this run but raw_system_details_json already exists -> use it
            $detailsArr = $normalizedDetails;

            if (!$detailsArr) {
                $rowAfter = $m->find($id);
                $raw = $rowAfter['raw_system_details_json'] ?? null;

                if (is_string($raw) && $raw !== '') {
                    $tmp = json_decode($raw, true);
                    if (is_array($tmp)) $detailsArr = $tmp;
                }
            }

            if (is_array($detailsArr) && !empty($detailsArr)) {
                try {
                    $kpi = new OpenSolarKpiService();
                    $kpi->computeAllSystems($leadId, $projectId, $detailsArr);
                    CLI::write("KPI computed lead={$leadId}", 'green');
					
					$uploader = service('s3');

					$hashToUrl = []; // dedupe uploads by image hash within this run

					$systems = $detailsArr['systems'] ?? [];
					foreach ($systems as $i => $sys) {
						
						$uuid = $sys['uuid'] ?? null;
						if (!$uuid) continue;

						// fetch image binary from OpenSolar
						$img = $os->getSystemImageBinary($projectId, $uuid, 500, 500);
						if (empty($img['ok'])) {
							log_message('error', "System image fetch failed project={$projectId} uuid={$uuid}: " . ($img['error'] ?? ''));
							continue;
						}

						$hash = (string) ($img['hash'] ?? '');
						$ext  = (string) ($img['ext'] ?? 'png');
						$mime = (string) ($img['mime'] ?? 'image/png');
						// DEDUPE: same image content can exist for multiple system UUIDs (same layout).
						// We upload once per unique sha256 hash and reuse URL across systems.
						$url = null;

						if (!empty($hashToUrl[$hash])) {
							$url = $hashToUrl[$hash];
						} else {
							// If any row for this project already has this hash + URL, reuse it (even across runs)
							$rowSame = $db->table('opensolar_kpi_summary')
								->select('panel_layout_image_url')
								->where([
									'lead_id' => $leadId,
									'opensolar_project_id' => $projectId,
									'panel_layout_image_hash' => $hash,
								])
								->where('panel_layout_image_url IS NOT NULL', null, false)
								->get()->getRowArray();

							if (!empty($rowSame['panel_layout_image_url'])) {
								$url = $rowSame['panel_layout_image_url'];
							} else {
								// Upload once per unique hash (store under /shared/ to avoid duplicates)
								$key = $uploader->buildKey($projectId, 'shared', $hash, $ext);
								$up  = $uploader->putRawBody($key, (string) $img['bytes'], $mime);

								if (empty($up['ok'])) {
									log_message('error', "S3 upload failed project={$projectId} uuid={$uuid} hash={$hash}");
									continue;
								}
								$url = (string) $up['url'];
							}

							$hashToUrl[$hash] = $url;
						}

						$db->table('opensolar_kpi_summary')
							->where(['lead_id'=>$leadId,'opensolar_project_id'=>$projectId,'system_index'=>$i+1])
							->update([
								'opensolar_system_uuid' => $uuid,
								'panel_layout_image_url' => $url,
								'panel_layout_image_hash' => $hash,
								'panel_layout_image_updated_at' => date('Y-m-d H:i:s'),
								'updated_at' => date('Y-m-d H:i:s'),
							]);
					}
					
					
					
                } catch (\Throwable $e) {
                    log_message('error', "KPI compute failed lead={$leadId} project={$projectId}: " . $e->getMessage());
                    CLI::write("KPI compute failed lead={$leadId}", 'red');
                }
            } else {
                CLI::write("KPI skipped (no system payload) lead={$leadId}", 'yellow');
            }

            CLI::write(
                "Updated lead={$leadId} (P=" . ((int)($update['needs_project_sync'] ?? $row['needs_project_sync'])) .
                ", S=" . ((int)($update['needs_system_sync'] ?? $row['needs_system_sync'])) . ")",
                'yellow'
            );

            $processed++;
        }

        CLI::write("Done. processed={$processed}", 'yellow');
    }
}
