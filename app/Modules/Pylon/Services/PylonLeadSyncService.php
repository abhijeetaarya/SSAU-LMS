<?php

namespace Modules\Pylon\Services;

use Modules\Leads\Models\LeadModel;
use Modules\Pylon\Models\PylonProjectModel;
use Modules\Pylon\Models\PylonSolarDesignModel;
use CodeIgniter\Database\BaseConnection;
use Exception;

class PylonLeadSyncService
{
    protected BaseConnection $db;
    protected LeadModel $leadModel;
    protected PylonProjectModel $projectModel;
    protected PylonSolarDesignModel $designModel;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db           = $db ?? db_connect();
        $this->leadModel    = new LeadModel($this->db);
        $this->projectModel = new PylonProjectModel($this->db);
        $this->designModel  = new PylonSolarDesignModel($this->db);
    }

    // ---------------------------------------------------------
    // API calls (delegated to PylonApiService)
    // ---------------------------------------------------------

    protected function api(): \App\Services\PylonApiService
    {
        return service('pylon');
    }

    public function getProject(string $projectId): array
    {
        $resp = $this->api()->getProject($projectId);

        if (!$resp['ok']) {
            throw new Exception('Pylon API Error: HTTP ' . $resp['status'] . ' — ' . ($resp['error'] ?? ''));
        }

        return $resp['data'];
    }

    public function getSolarDesign(string $designId): array
    {
        $resp = $this->api()->getSolarDesign($designId);

        if (!$resp['ok']) {
            throw new Exception('Pylon API Error: HTTP ' . $resp['status'] . ' — ' . ($resp['error'] ?? ''));
        }

        return $resp['data'];
    }

    public function getProjectList(int $page = 1, int $pageSize = 25): array
    {
        $resp = $this->api()->getProjectList($page, $pageSize);

        if (!$resp['ok']) {
            throw new Exception('Pylon API Error: HTTP ' . $resp['status'] . ' — ' . ($resp['error'] ?? ''));
        }

        return $resp['data'];
    }

    // ---------------------------------------------------------
    // Payload assembly
    // ---------------------------------------------------------

    protected function extractDesignIds(array $project): array
    {
        $ids  = [];
        $rows = $project['data']['relationships']['designs']['data'] ?? [];

        foreach ($rows as $row) {
            if (!empty($row['id'])) {
                $ids[] = $row['id'];
            }
        }

        return array_values(array_unique($ids));
    }

    public function getFullProjectPayload(string $projectId): array
    {
        $project   = $this->getProject($projectId);
        $designIds = $this->extractDesignIds($project);

        $designs = [];
        foreach ($designIds as $designId) {
            $designs[] = $this->getSolarDesign($designId);
        }

        return [
            'project'    => $project,
            'designs'    => $designs,
            'design_ids' => $designIds,
        ];
    }

    // ---------------------------------------------------------
    // Data mapping helpers
    // ---------------------------------------------------------

    protected function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        $phone = preg_replace('/[^0-9+]/', '', $phone);
        return $phone !== '' ? $phone : null;
    }

    protected function normalizeAustralianState(?string $state): ?string
    {
        $state = trim((string) $state);

        if ($state === '') {
            return null;
        }

        $map = [
            'new south wales'              => 'NSW',
            'nsw'                          => 'NSW',
            'victoria'                     => 'VIC',
            'vic'                          => 'VIC',
            'queensland'                   => 'QLD',
            'qld'                          => 'QLD',
            'south australia'              => 'SA',
            'sa'                           => 'SA',
            'western australia'            => 'WA',
            'wa'                           => 'WA',
            'tasmania'                     => 'TAS',
            'tas'                          => 'TAS',
            'northern territory'           => 'NT',
            'nt'                           => 'NT',
            'australian capital territory'  => 'ACT',
            'act'                          => 'ACT',
        ];

        $key = strtolower($state);
        return $map[$key] ?? strtoupper($state);
    }

    public function buildCustomerData(array $project): array
    {
        $data = $project['data'] ?? [];
        $attr = $data['attributes'] ?? [];

        $customerDetails = $attr['customer_details'] ?? [];
        $siteAddress     = $attr['site_address'] ?? [];

        // Full name
        $fullName = '';
        if (!empty($customerDetails['name'])) {
            $fullName = trim((string) $customerDetails['name']);
        } elseif (!empty($attr['customer_name'])) {
            $fullName = trim((string) $attr['customer_name']);
        }

        $firstName = null;
        $lastName  = null;

        if ($fullName !== '') {
            $nameParts = preg_split('/\s+/', $fullName);
            $firstName = array_shift($nameParts);
            $lastName  = !empty($nameParts) ? implode(' ', $nameParts) : null;
        }

        // Email
        $email = null;
        if (!empty($customerDetails['email'])) {
            $email = trim((string) $customerDetails['email']);
        } elseif (!empty($attr['email'])) {
            $email = trim((string) $attr['email']);
        }

        // Phone
        $rawPhone = null;
        if (!empty($customerDetails['phone'])) {
            $rawPhone = trim((string) $customerDetails['phone']);
        } elseif (!empty($attr['mobile'])) {
            $rawPhone = trim((string) $attr['mobile']);
        } elseif (!empty($attr['phone'])) {
            $rawPhone = trim((string) $attr['phone']);
        }

        $mobile = $rawPhone;
        $phone  = $rawPhone;

        // Address
        $address1 = null;
        $address2 = null;
        $suburb   = null;
        $state    = null;
        $postcode = null;
        $country  = null;

        if (!empty($siteAddress)) {
            $address1 = !empty($siteAddress['line1']) ? trim((string) $siteAddress['line1']) : null;
            $address2 = !empty($siteAddress['line2']) ? trim((string) $siteAddress['line2']) : null;
            $suburb   = !empty($siteAddress['city'])  ? trim((string) $siteAddress['city'])  : null;
            $state    = !empty($siteAddress['state']) ? $this->normalizeAustralianState($siteAddress['state']) : null;
            $postcode = !empty($siteAddress['zip'])   ? trim((string) $siteAddress['zip'])   : null;
            $country  = !empty($siteAddress['country']) ? trim((string) $siteAddress['country']) : null;
        }

        $addressParts = array_filter([$address1, $address2]);
        $fullAddress  = !empty($addressParts) ? implode(', ', $addressParts) : null;

        $remarks = null;
        if (!empty($attr['reference_number'])) {
            $remarks = 'Pylon Ref: ' . $attr['reference_number'];
        }

        return [
            'title'             => $attr['title'] ?? null,
            'first_name'        => $firstName ?: 'Unknown',
            'last_name'         => $lastName,
            'email'             => $email,
            'mobile_no'         => $this->normalizePhone($mobile),
            'phone_no'          => $this->normalizePhone($phone),
            'address'           => $fullAddress,
            'suburb'            => $suburb,
            'state'             => $state,
            'postcode'          => $postcode ?: '',
            'country'           => $country,
            'company_name'      => $attr['company_name'] ?? '',
            'remarks'           => $remarks,
            'reference_number'  => $attr['reference_number'] ?? null,
            'site_address_raw'  => $siteAddress,
            'customer_raw'      => $customerDetails,
        ];
    }

    protected function buildLeadData(array $project, array $customer, array $options = []): array
    {
        return [
            'vendor_id'          => (int) ($options['vendor_id'] ?? 1),
            'rep_id'             => (int) ($options['rep_id'] ?? 1),
            'lead_appointment'   => (string) ($options['lead_appointment'] ?? 'Appointment'),
            'lead_source'        => (int) ($options['lead_source'] ?? 1),
            'lead_sub_source'    => $options['lead_sub_source'] ?? null,
            'lead_cat'           => (string) ($options['lead_cat'] ?? 'Commercial'),
            'company_name'       => $customer['company_name'] ?? '',
            'create_date'        => date('Y-m-d'),
            'title'              => $customer['title'],
            'first_name'         => $customer['first_name'],
            'last_name'          => $customer['last_name'],
            'address'            => $customer['address'],
            'suburb'             => $customer['suburb'],
            'state'              => $customer['state'],
            'postcode'           => $customer['postcode'] ?: '',
            'email'              => $customer['email'],
            'phone_no'           => $customer['phone_no'],
            'mobile_no'          => $customer['mobile_no'],
            'output'             => (string) ($options['output'] ?? 0),
            'reason'             => (int) ($options['reason'] ?? 0),
            'sales_rep_id'       => $options['sales_rep_id'] ?? null,
            'feedback'           => (string) ($options['feedback'] ?? 'Open'),
            'remarks'            => $customer['remarks'],
            'qc_status'          => 'QC',
            'original_lead_type' => (string) ($options['original_lead_type'] ?? 'Pylon'),
            'created_by'         => $options['created_by'] ?? null,
        ];
    }

    protected function findExistingLead(string $pylonProjectId, array $customer): ?array
    {
        // 1. Check if this pylon project already has a linked lead
        $existing = $this->projectModel->getByProjectId($pylonProjectId);
        if ($existing && !empty($existing['lead_id'])) {
            $lead = $this->leadModel->find($existing['lead_id']);
            if ($lead) {
                return $lead;
            }
        }

        // 2. Match by email
        $email = trim((string) ($customer['email'] ?? ''));
        if ($email !== '') {
            $lead = $this->leadModel->where('email', $email)->first();
            if ($lead) {
                return $lead;
            }
        }

        // 3. Match by phone or mobile
        $phone  = trim((string) ($customer['phone_no'] ?? ''));
        $mobile = trim((string) ($customer['mobile_no'] ?? ''));

        if ($phone !== '' || $mobile !== '') {
            $builder = $this->leadModel->builder();
            $builder->groupStart();
            if ($phone !== '') {
                $builder->where('phone_no', $phone);
                $builder->orWhere('mobile_no', $phone);
            }
            if ($mobile !== '' && $mobile !== $phone) {
                $builder->orWhere('phone_no', $mobile);
                $builder->orWhere('mobile_no', $mobile);
            }
            $builder->groupEnd();
            $lead = $builder->get(1)->getRowArray();
            if ($lead) {
                return $lead;
            }
        }

        return null;
    }

    protected function saveLead(array $leadData, string $pylonProjectId, array $customer): array
    {
        // Check for existing lead before inserting
        $existingLead = $this->findExistingLead($pylonProjectId, $customer);

        if ($existingLead) {
            return [
                'lead_id' => (int) $existingLead['id'],
                'action'  => 'existing',
            ];
        }

        $leadData['created_at'] = date('Y-m-d H:i:s');
        $leadId = $this->leadModel->insert($leadData, true);

        return [
            'lead_id' => (int) $leadId,
            'action'  => 'inserted',
        ];
    }

    // ---------------------------------------------------------
    // Project & Design persistence
    // ---------------------------------------------------------

    protected function buildNormalizedProject(array $project, array $designs, array $customer): array
    {
        return [
            'customer' => $customer,
            'project'  => $project['data'] ?? [],
            'designs'  => array_map(static fn($row) => $row['data'] ?? [], $designs),
        ];
    }

    protected function extractProposalUrl(array $designs): ?string
    {
        // Look for web_proposal_url in the primary design first, then any design
        $fallback = null;
        foreach ($designs as $design) {
            $attr    = $design['data']['attributes'] ?? [];
            $summary = $attr['summary'] ?? [];
            $url     = $summary['web_proposal_url'] ?? null;
            if (!empty($url)) {
                if (!empty($attr['is_primary'])) {
                    return $url;
                }
                $fallback = $fallback ?? $url;
            }
        }
        return $fallback;
    }

    protected function saveProject(int $leadId, array $project, array $customer, array $normalized, array $designs = []): array
    {
        $data = $project['data'] ?? [];
        $attr = $data['attributes'] ?? [];

        $payload = [
            'lead_id'          => $leadId,
            'pylon_project_id' => $data['id'] ?? null,
            'project_type'     => $data['type'] ?? null,
            'project_name'     => $attr['title'] ?? $attr['name'] ?? null,
            'project_status'   => $attr['status'] ?? null,
            'customer_name'    => trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')),
            'customer_email'   => $customer['email'] ?? null,
            'customer_phone'   => $customer['phone_no'] ?? null,
            'customer_mobile'  => $customer['mobile_no'] ?? null,
            'site_address'     => $customer['address'] ?? null,
            'web_proposal_url' => $this->extractProposalUrl($designs),
            'project_json'     => json_encode($project, JSON_UNESCAPED_UNICODE),
            'normalized_json'  => json_encode($normalized, JSON_UNESCAPED_UNICODE),
            'push_direction'   => 'pull',
            'synced_at'        => date('Y-m-d H:i:s'),
            'needs_sync'       => 0,
            'last_sync_error'  => null,
        ];

        $existing = $this->projectModel->getByProjectId((string) $payload['pylon_project_id']);

        if ($existing) {
            $this->projectModel->update($existing['id'], $payload);

            return [
                'project_db_id' => (int) $existing['id'],
                'action'        => 'updated',
            ];
        }

        $id = $this->projectModel->insert($payload, true);

        return [
            'project_db_id' => (int) $id,
            'action'        => 'inserted',
        ];
    }

    protected function saveDesigns(int $leadId, string $projectId, array $designs): array
    {
        $this->designModel->deleteByProjectId($projectId);

        $count = 0;

        foreach ($designs as $design) {
            $data = $design['data'] ?? [];
            $attr = $data['attributes'] ?? [];

            $this->designModel->insert([
                'lead_id'          => $leadId,
                'pylon_project_id' => $projectId,
                'pylon_design_id'  => $data['id'] ?? null,
                'design_type'      => $data['type'] ?? null,
                'is_primary'       => !empty($attr['is_primary']) ? 1 : 0,
                'summary_text'     => is_array($attr['summary'] ?? null)
                    ? json_encode($attr['summary'], JSON_UNESCAPED_UNICODE)
                    : ($attr['summary'] ?? null),
                'description_text' => is_array($attr['description'] ?? null)
                    ? json_encode($attr['description'], JSON_UNESCAPED_UNICODE)
                    : ($attr['description'] ?? null),
                'pricing_json'     => json_encode($attr['pricing'] ?? [], JSON_UNESCAPED_UNICODE),
                'line_items_json'  => json_encode($attr['line_items'] ?? [], JSON_UNESCAPED_UNICODE),
                'design_json'      => json_encode($design, JSON_UNESCAPED_UNICODE),
                'synced_at'        => date('Y-m-d H:i:s'),
            ]);

            $count++;
        }

        return [
            'design_count' => $count,
            'action'       => 'recreated',
        ];
    }

    // ---------------------------------------------------------
    // Main sync operations
    // ---------------------------------------------------------

    public function syncProjectToLead(string $projectId, array $options = []): array
    {
        $this->db->transBegin();

        try {
            $payload    = $this->getFullProjectPayload($projectId);
            $project    = $payload['project'];
            $designs    = $payload['designs'];
            $customer   = $this->buildCustomerData($project);
            $leadData   = $this->buildLeadData($project, $customer, $options);
            $leadResult = $this->saveLead($leadData, $projectId, $customer);
            $leadId     = (int) $leadResult['lead_id'];

            $normalized    = $this->buildNormalizedProject($project, $designs, $customer);
            $projectResult = $this->saveProject($leadId, $project, $customer, $normalized, $designs);
            $designResult  = $this->saveDesigns($leadId, $projectId, $designs);

            if ($this->db->transStatus() === false) {
                throw new Exception('Database transaction failed');
            }

            $this->db->transCommit();

            return [
                'status'   => true,
                'message'  => 'Project synced successfully',
                'lead'     => $leadResult,
                'project'  => $projectResult,
                'designs'  => $designResult,
                'customer' => $customer,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function syncAllProjectsToDatabase(int $startPage = 1, int $pageSize = 25, int $maxPages = 100, array $options = []): array
    {
        $results = [
            'status'         => true,
            'total_pages'    => 0,
            'total_found'    => 0,
            'success_count'  => 0,
            'existing_count' => 0,
            'failed_count'   => 0,
            'inserted'       => [],
            'failed'         => [],
        ];

        for ($page = $startPage; $page <= $maxPages; $page++) {
            $listResponse = $this->getProjectList($page, $pageSize);
            $rows = $listResponse['data'] ?? [];

            if (empty($rows)) {
                break;
            }

            $results['total_pages']++;

            foreach ($rows as $row) {
                $projectId = $row['id'] ?? null;

                if (!$projectId) {
                    continue;
                }

                $results['total_found']++;

                try {
                    $sync = $this->syncProjectToLead($projectId, $options);

                    if (!empty($sync['status'])) {
                        $leadAction = $sync['lead']['action'] ?? 'inserted';
                        if ($leadAction === 'existing') {
                            $results['existing_count']++;
                        }
                        $results['success_count']++;
                        $results['inserted'][] = [
                            'project_id'  => $projectId,
                            'lead_action' => $leadAction,
                            'message'     => $sync['message'] ?? 'Synced',
                        ];
                    } else {
                        $results['failed_count']++;
                        $results['failed'][] = [
                            'project_id' => $projectId,
                            'message'    => $sync['message'] ?? 'Failed',
                        ];
                    }
                } catch (\Throwable $e) {
                    $results['failed_count']++;
                    $results['failed'][] = [
                        'project_id' => $projectId,
                        'message'    => $e->getMessage(),
                    ];
                }
            }

            if (count($rows) < $pageSize) {
                break;
            }
        }

        return $results;
    }
}
