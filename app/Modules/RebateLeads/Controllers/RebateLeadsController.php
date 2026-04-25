<?php

namespace Modules\RebateLeads\Controllers;

use App\Controllers\BaseController;
use Modules\RebateLeads\Models\RebateLeadModel;

class RebateLeadsController extends BaseController
{
    protected RebateLeadModel $model;

    public function __construct()
    {
        $this->model = new RebateLeadModel();
    }

    // ─── Helpers ─────────────────────────────────────────

    private function isSalesRep(): bool
    {
        return auth()->user()->inGroup('salesrep');
    }

    private function isAdmin(): bool
    {
        return auth()->user()->inGroup('superadmin', 'manager', 'admin');
    }

    private function salesRepFilter(): ?int
    {
        return $this->isSalesRep() ? (int) auth()->user()->id : null;
    }

    private function jsonOk(string $message, array $extra = []): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(array_merge([
            'error'            => 'No',
            'message'          => $message,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ], $extra));
    }

    private function jsonErr(string $message): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON([
            'error'            => 'Yes',
            'message'          => $message,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    // ─── Page: Listing ───────────────────────────────────

    public function index()
    {
        $this->data['title']           = 'Rebate Leads';
        $this->data['salesReps']       = $this->model->getSalesReps();
        $this->data['solarvicStatuses'] = $this->model->getSolarvicStatuses();
        $this->data['rebateTypes']     = $this->model->getRebateTypes();
        $this->data['isAdmin']         = $this->isAdmin();
        $this->data['isSalesRep']      = $this->isSalesRep();

        return view('Modules\RebateLeads\Views\index', $this->data);
    }

    // ─── AJAX: DataTable ─────────────────────────────────

    public function datatable()
    {
        $post   = $this->request->getPost();
        $result = $this->model->datatable($post, $this->salesRepFilter());

        $today = date('Y-m-d');
        $data  = [];

        foreach ($result['data'] as $r) {
            $days = (int) ($r['days_since_update'] ?? 0);
            $expiryDate = $r['rebate_expiry_date'] ?? null;
            $expiryHtml = '-';
            $updatedHtml = '-';

            if (!empty($expiryDate) && $expiryDate !== '0000-00-00') {
                $displayDate = function_exists('date_display') ? date_display($expiryDate) : $expiryDate;
                $expiryTs = strtotime($expiryDate);
                $dayDelta = $expiryTs ? (int) floor(($expiryTs - strtotime($today)) / 86400) : null;

                $badgeHtml = '';
                if ($dayDelta !== null) {
                    if ($dayDelta < 0) {
                        $badgeHtml = '<span class="rebate-aging-badge rebate-aging-badge--overdue">' . abs($dayDelta) . 'd overdue</span>';
                    } elseif ($dayDelta === 0) {
                        $badgeHtml = '<span class="rebate-aging-badge rebate-aging-badge--today">Due today</span>';
                    } elseif ($dayDelta <= 7) {
                        $badgeHtml = '<span class="rebate-aging-badge rebate-aging-badge--warning">' . $dayDelta . 'd left</span>';
                    }
                }

                $expiryHtml = '<div class="rebate-date-stack">'
                    . '<span class="rebate-date-stack-main">' . esc($displayDate) . '</span>'
                    . $badgeHtml
                    . '</div>';
            }

            // Status badge
            $statusLabel = esc($r['solarvic_status'] ?? 'No Status');
            if (!$this->isSalesRep()) {
                $statusHtml = '<span class="rebate-status-badge js-change-status" '
                    . 'data-id="' . (int) $r['lead_id'] . '" data-status="' . (int) ($r['status_id'] ?? 0) . '">'
                    . $statusLabel . '</span>';
            } else {
                $statusHtml = '<span class="rebate-status-badge readonly">' . $statusLabel . '</span>';
            }

            // Days badge
            $staleBadge = '';
            if (!empty($r['rebate_field_updated_on'])) {
                if ($days <= 0) {
                    $staleBadge = '<span class="rebate-aging-badge rebate-aging-badge--fresh">Fresh</span>';
                } elseif ($days <= 3) {
                    $staleBadge = '<span class="rebate-aging-badge rebate-aging-badge--today">' . $days . 'd active</span>';
                } elseif ($days <= 5) {
                    $staleBadge = '<span class="rebate-aging-badge rebate-aging-badge--warning">' . $days . 'd aging</span>';
                } else {
                    $staleBadge = '<span class="rebate-aging-badge rebate-aging-badge--overdue">' . $days . 'd stale</span>';
                }

                $updatedHtml = '<div class="rebate-date-stack">'
                    . '<span class="rebate-date-stack-main">' . esc(function_exists('date_display') ? date_display($r['rebate_field_updated_on']) : $r['rebate_field_updated_on']) . '</span>'
                    . $staleBadge
                    . '</div>';
            }

            // Actions as compact context menu trigger
            $rowActions = [
                [
                    'key'   => 'open',
                    'name'  => 'Open Lead',
                    'icon'  => 'fa-solid fa-arrow-up-right-from-square',
                    'type'  => 'link',
                    'href'  => site_url('salesform/' . $r['lead_id']),
                    'blank' => true,
                ],
            ];

            if (!$this->isSalesRep()) {
                $rowActions[] = [
                    'key'      => 'edit_fields',
                    'name'     => 'Edit Rebate Fields',
                    'icon'     => 'fa-solid fa-pen-to-square',
                    'type'     => 'action',
                    'lead_id'  => (int) $r['lead_id'],
                    'vic'      => (string) ($r['solar_vic_id'] ?? ''),
                    'uploaded' => (string) ($r['date_uploaded'] ?? ''),
                    'approved' => (string) ($r['rebate_approved_date'] ?? ''),
                    'expiry'   => (string) ($r['rebate_expiry_date'] ?? ''),
                ];

                $rowActions[] = [
                    'key'     => 'mark_completed',
                    'name'    => 'Mark Completed',
                    'icon'    => 'fa-solid fa-check-double',
                    'type'    => 'action',
                    'lead_id' => (int) $r['lead_id'],
                ];
            }

            $payload = htmlspecialchars(json_encode($rowActions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
            $actions = '<button type="button" class="btn btn-sm btn-icon btn-outline-secondary lead-menu-btn rebate-menu-btn"'
                . ' data-lead_id="' . (int) $r['lead_id'] . '"'
                . ' data-actions="' . $payload . '"'
                . ' title="More actions">'
                . '<i class="fa-solid fa-ellipsis"></i>'
                . '</button>';

            $data[] = [
                (int) $r['lead_id'],
                $actions,
                esc($r['customer_name']),
                esc(($r['phone_no'] ?? '') . ($r['mobile_no'] ? ' / ' . $r['mobile_no'] : '')),
                esc($r['full_address']),
                esc($r['sales_rep'] ?? '-'),
                esc($r['rebate_type'] ?? '-'),
                esc($r['solar_vic_id'] ?? '-'),
                !empty($r['date_uploaded']) ? esc(function_exists('date_display') ? date_display($r['date_uploaded']) : $r['date_uploaded']) : '-',
                !empty($r['rebate_approved_date']) ? esc(function_exists('date_display') ? date_display($r['rebate_approved_date']) : $r['rebate_approved_date']) : '-',
                $expiryHtml,
                $statusHtml,
                $updatedHtml,
            ];
        }

        return $this->response->setJSON([
            'draw'            => $result['draw'],
            'recordsTotal'    => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data'            => $data,
        ]);
    }

    // ─── AJAX: Status Counts ─────────────────────────────

    public function statusCounts()
    {
        $filters = $this->model->extractFilters($this->request->getGetPost());
        return $this->response->setJSON($this->model->statusCountsFiltered($filters, $this->salesRepFilter()));
    }

    public function metrics()
    {
        $filters = $this->model->extractFilters($this->request->getGetPost());
        return $this->response->setJSON($this->model->metrics($filters, $this->salesRepFilter()));
    }

    // ─── AJAX: Summary by Sales Rep ──────────────────────

    public function summary()
    {
        $filters = $this->model->extractFilters($this->request->getGetPost());
        $data = $this->model->summaryBySalesRepFiltered($filters, $this->salesRepFilter());
        return view('Modules\RebateLeads\Views\partials\summary_table', $data);
    }

    // ─── AJAX: Update SolarVIC Status ────────────────────

    public function updateStatus()
    {
        $leadId   = (int) $this->request->getPost('lead_id');
        $statusId = (int) $this->request->getPost('status_id');

        if (!$leadId || !$statusId) return $this->jsonErr('Lead ID and status are required.');

        $current = $this->db->table('tbl_sale_lead')
            ->select('solarvic_status')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        $oldStatus = (int) ($current['solarvic_status'] ?? 0);
        $today     = date('Y-m-d');
        $userId    = (int) auth()->user()->id;

        $update = [
            'solarvic_status'       => $statusId,
            'rebate_field_updated_on' => $today,
        ];

        if ($oldStatus !== $statusId) {
            $update['rebate_status_changed_on'] = $today;
            $this->model->logStatusChange($leadId, $oldStatus, $statusId, $userId);
        }

        $this->db->table('tbl_sale_lead')->where('lead_id', $leadId)->update($update);

        return $this->jsonOk('Status updated successfully.');
    }

    // ─── AJAX: Update Rebate Fields ──────────────────────

    public function updateFields()
    {
        $leadId = (int) $this->request->getPost('lead_id');
        if (!$leadId) return $this->jsonErr('Lead ID is required.');

        $data = [
            'solar_vic_id'          => trim((string) $this->request->getPost('solar_vic_id')),
            'date_uploaded'         => function_exists('mysql_date') ? mysql_date($this->request->getPost('date_uploaded')) : $this->request->getPost('date_uploaded'),
            'rebate_approved_date'  => function_exists('mysql_date') ? mysql_date($this->request->getPost('rebate_approved_date')) : $this->request->getPost('rebate_approved_date'),
            'rebate_expiry_date'    => function_exists('mysql_date') ? mysql_date($this->request->getPost('rebate_expiry_date')) : $this->request->getPost('rebate_expiry_date'),
            'rebate_field_updated_on' => date('Y-m-d'),
        ];

        $this->db->table('tbl_sale_lead')->where('lead_id', $leadId)->update($data);

        return $this->jsonOk('Rebate fields updated.');
    }

    // ─── AJAX: Mark Completed ────────────────────────────

    public function markCompleted()
    {
        $leadId = (int) $this->request->getPost('lead_id');
        if (!$leadId) return $this->jsonErr('Lead ID is required.');

        $this->db->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
            'rebate_completed' => 1,
        ]);

        return $this->jsonOk('Rebate marked as completed.');
    }

    // ─── AJAX: Get SolarVIC Statuses ─────────────────────

    public function solarvicStatuses()
    {
        return $this->response->setJSON($this->model->getSolarvicStatuses());
    }

    // ─── Page: Bulk Status Upload ────────────────────────

    public function bulkUpload()
    {
        if (!$this->isAdmin()) {
            return redirect()->to(site_url('rebate-leads'))->with('error', 'Access denied.');
        }

        $this->data['title']   = 'Update SolarVIC Portal Status';
        $this->data['results'] = session()->getFlashdata('upload_results') ?? null;

        return view('Modules\RebateLeads\Views\bulk_upload', $this->data);
    }

    public function processBulkUpload()
    {
        if (!$this->isAdmin()) return $this->jsonErr('Access denied.');

        $file = $this->request->getFile('upload_file');
        if (!$file || !$file->isValid()) {
            return redirect()->to(site_url('rebate-leads/bulk-upload'))->with('error', 'Please select a valid file.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['xls', 'xlsx', 'csv'])) {
            return redirect()->to(site_url('rebate-leads/bulk-upload'))->with('error', 'Only .xls, .xlsx, .csv files are accepted.');
        }

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file->getTempName());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows  = $sheet->toArray();
        } catch (\Throwable $e) {
            return redirect()->to(site_url('rebate-leads/bulk-upload'))->with('error', 'Failed to read file: ' . $e->getMessage());
        }

        $ignored = ['Installation completed', 'Additional information required', 'Payment approved', 'Payment Processed'];
        $userId  = (int) auth()->user()->id;
        $today   = date('Y-m-d');
        $updated = [];

        // Build portal_status → id map
        $statusMap = [];
        $allStatuses = $this->model->getSolarvicStatuses();
        foreach ($allStatuses as $s) {
            if (!empty($s['solarvic_portal_status'])) {
                $statusMap[strtolower(trim($s['solarvic_portal_status']))] = (int) $s['id'];
            }
        }

        foreach ($rows as $i => $row) {
            if ($i === 0) continue; // skip header

            $insNo     = trim((string) ($row[0] ?? ''));
            $statusStr = trim((string) ($row[1] ?? ''));

            if ($insNo === '' || $statusStr === '') continue;
            if (in_array($statusStr, $ignored)) continue;

            $newStatusId = $statusMap[strtolower($statusStr)] ?? null;
            if (!$newStatusId) continue;

            // Find lead
            $lead = $this->db->table('tbl_sale_lead sl')
                ->select('sl.lead_id, sl.solarvic_status, CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name, sl.solar_vic_id', false)
                ->join('leads l', 'l.id = sl.lead_id', 'inner')
                ->where('sl.solar_vic_id', $insNo)
                ->get()->getRowArray();

            if (!$lead) continue;

            $oldStatusId = (int) ($lead['solarvic_status'] ?? 0);
            $updateData  = ['rebate_field_updated_on' => $today];

            if ($oldStatusId !== $newStatusId) {
                $updateData['solarvic_status']        = $newStatusId;
                $updateData['rebate_status_changed_on'] = $today;
                $this->model->logStatusChange((int) $lead['lead_id'], $oldStatusId, $newStatusId, $userId);
            }

            $this->db->table('tbl_sale_lead')->where('lead_id', (int) $lead['lead_id'])->update($updateData);

            $oldName = '';
            $newName = '';
            foreach ($allStatuses as $s) {
                if ((int) $s['id'] === $oldStatusId) $oldName = $s['solarvic_status'];
                if ((int) $s['id'] === $newStatusId) $newName = $s['solarvic_status'];
            }

            $updated[] = [
                'lead_id'       => (int) $lead['lead_id'],
                'customer_name' => $lead['customer_name'],
                'solar_vic_id'  => $lead['solar_vic_id'],
                'old_status'    => $oldName,
                'new_status'    => $newName,
                'changed'       => $oldStatusId !== $newStatusId,
            ];
        }

        session()->setFlashdata('upload_results', $updated);

        return redirect()->to(site_url('rebate-leads/bulk-upload'))
            ->with('message', count($updated) . ' record(s) processed.');
    }
}
