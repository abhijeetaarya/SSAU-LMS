<?php

namespace Modules\JobScheduler\Models;

use CodeIgniter\Database\BaseConnection;

class JobScheduleModel
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Get installer by unique_url token. Returns null if not found/revoked/inactive.
     */
    public function getInstallerByToken(string $token): ?array
    {
        $row = $this->db->table('tbl_installer')
            ->where('unique_url', $token)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Get jobs list for an installer with filter support.
     */
    public function getJobsList(int $installerId, array $filters = []): array
    {
        $b = $this->db->table('tbl_sale_lead sl')
            ->select('
                l.id AS lead_id,
                CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name,
                l.phone_no, l.mobile_no, l.email,
                CONCAT_WS(", ", l.address, l.suburb, l.state, l.postcode) AS full_address,
                l.address, l.suburb, l.state, l.postcode,
                sl.scheduled_install_date, sl.scheduled_install_time,
                sl.install_date, sl.installed_date, sl.installed_by_installer,
                sl.sale_date, sl.meter_no, sl.nmi_no, sl.meter_phase,
                sl.installer_remark,
                sl.status AS case_status_id,
                cs.case_status AS overall_status,
                sr.alias_name AS sales_rep,
                pr.name AS retailer, pd.name AS distributor
            ', false)
            ->join('leads l', 'l.id = sl.lead_id', 'inner')
            ->join('tbl_case_status cs', 'cs.id = sl.status', 'left')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left')
            ->join('tbl_power_ret pr', 'pr.id = sl.ele_retailer', 'left')
            ->join('tbl_power_dis pd', 'pd.id = sl.ele_distributor', 'left')
            ->where('sl.installer_id', $installerId)
            ->where('sl.visible_to_installer', 1)
            ->whereNotIn('sl.status', [2, 3]); // exclude cancelled/hold

        // Apply filters
        if (!empty($filters)) {
            $b->groupStart();
            $first = true;
            foreach ($filters as $f) {
                switch ($f) {
                    case 'yet_to_schedule':
                        $cond = "(sl.scheduled_install_date IS NULL OR sl.scheduled_install_date = '0000-00-00')";
                        break;
                    case 'scheduled':
                        $cond = "(sl.scheduled_install_date IS NOT NULL AND sl.scheduled_install_date <> '0000-00-00' AND (sl.installed_date IS NULL OR sl.installed_date = '0000-00-00'))";
                        break;
                    case 'yet_to_install':
                        $cond = "(sl.installed_date IS NULL OR sl.installed_date = '0000-00-00')";
                        break;
                    case 'ces_pending':
                        $cond = "(sl.installed_date IS NOT NULL AND sl.installed_date <> '0000-00-00' AND NOT EXISTS (SELECT 1 FROM tbl_leads_files lf WHERE lf.lead_id = l.id AND lf.doc_type = 9 AND lf.status = 1))";
                        break;
                    case 'invoice_pending':
                        $cond = "(sl.installed_date IS NOT NULL AND sl.installed_date <> '0000-00-00' AND NOT EXISTS (SELECT 1 FROM tbl_lead_payment_detail pd2 WHERE pd2.lead_id = l.id AND pd2.installer_id = {$installerId}))";
                        break;
                    default:
                        continue 2;
                }
                if ($first) {
                    $b->where($cond, null, false);
                    $first = false;
                } else {
                    $b->orWhere($cond, null, false);
                }
            }
            $b->groupEnd();
        }

        $b->orderBy('sl.scheduled_install_date', 'ASC');

        $rows = $b->get()->getResultArray();

        // Attach products, document flags, and custom fields per lead
        foreach ($rows as &$row) {
            $lid = (int) $row['lead_id'];
            $row['products']     = $this->getProducts($lid);
            $row['has_ces']      = $this->hasDocument($lid, 9);
            $row['has_invoice']  = $this->hasInvoice($lid, $installerId);

            // Fetch roof_type and storeys from custom_field_values
            $cfFields = $this->getInstallationCustomFields($lid);
            $row['roof_type'] = $cfFields['roof_type'] ?? '';
            $row['storeys']   = $cfFields['storeys'] ?? '';



        }
        unset($row);

        return $rows;
    }

    /**
     * Get full job detail for a single lead.
     */
    public function getJobDetail(int $leadId, int $installerId): ?array
    {
        $row = $this->db->table('tbl_sale_lead sl')
            ->select('
                l.id AS lead_id, l.first_name, l.last_name,
                CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name,
                l.phone_no, l.mobile_no, l.email,
                l.address, l.suburb, l.state, l.postcode,
                CONCAT_WS(", ", l.address, l.suburb, l.state, l.postcode) AS full_address,
                l.lead_source, l.lead_cat,
                sl.*,
                cs.case_status AS overall_status,
                sr.alias_name AS sales_rep, sr.phone_no AS sales_rep_phone,
                pr.name AS retailer, pd.name AS distributor,
                inst.alias_name AS installer_name, inst.accreditation_no, inst.logo_url
            ', false)
            ->join('leads l', 'l.id = sl.lead_id', 'inner')
            ->join('tbl_case_status cs', 'cs.id = sl.status', 'left')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left')
            ->join('tbl_power_ret pr', 'pr.id = sl.ele_retailer', 'left')
            ->join('tbl_power_dis pd', 'pd.id = sl.ele_distributor', 'left')
            ->join('tbl_installer inst', 'inst.id = sl.installer_id', 'left')
            ->where('sl.lead_id', $leadId)
            ->where('sl.installer_id', $installerId)
            ->get()->getRowArray();

        if (!$row) return null;

        $row['products']  = $this->getProducts($leadId);
        $row['documents'] = $this->getDocuments($leadId);
        $row['invoices']  = $this->getInvoices($leadId, $installerId);

        return $row;
    }

    /**
     * Get installation custom fields (roof_type, storeys) for a lead.
     * Field IDs: 1=Storeys, 3=Roof type
     */
    public function getInstallationCustomFields(int $leadId): array
    {
        $cfRows = $this->db->table('custom_field_values cfv')
            ->select('cfv.field_id, cfv.value')
            ->where('cfv.module_key', 'installation_detail')
            ->where('cfv.record_id', $leadId)
            ->whereIn('cfv.field_id', [1, 3])
            ->get()->getResultArray();

        $result = ['storeys' => '', 'roof_type' => ''];
        foreach ($cfRows as $cf) {
            if ((int)$cf['field_id'] === 1) $result['storeys'] = ucfirst(strtolower($cf['value'] ?? ''));
            if ((int)$cf['field_id'] === 3) $result['roof_type'] = ucfirst(strtolower($cf['value'] ?? ''));
        }
        return $result;
    }

    /**
     * Get products for a lead (panels, inverters, batteries).
     */
    public function getProducts(int $leadId): array
    {
        return $this->db->table('lead_product_detail')
            ->where('lead_id', $leadId)
            ->orderBy('pid', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get documents for a lead grouped by doc_type.
     */
    public function getDocuments(int $leadId): array
    {
        return $this->db->table('tbl_leads_files f')
            ->select('f.*, dc.name AS doc_cat_name')
            ->join('tbl_doc_cat dc', 'dc.id = f.doc_type', 'left')
            ->where('f.lead_id', $leadId)
            ->where('f.status', 1)
            ->orderBy('f.doc_type', 'ASC')
            ->orderBy('f.uploaded_on', 'DESC')
            ->get()->getResultArray();
    }

    public function hasDocument(int $leadId, int $docType): bool
    {
        return $this->db->table('tbl_leads_files')
            ->where(['lead_id' => $leadId, 'doc_type' => $docType, 'status' => 1])
            ->countAllResults() > 0;
    }

    public function hasInvoice(int $leadId, int $installerId): bool
    {
        return $this->db->table('tbl_lead_payment_detail')
            ->where(['lead_id' => $leadId, 'installer_id' => $installerId])
            ->countAllResults() > 0;
    }

    public function getInvoices(int $leadId, int $installerId): array
    {
        return $this->db->table('tbl_lead_payment_detail')
            ->where(['lead_id' => $leadId, 'installer_id' => $installerId])
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Calendar events for FullCalendar.
     */
    public function getCalendarEvents(int $installerId): array
    {
        $rows = $this->db->table('tbl_sale_lead sl')
            ->select('l.id AS lead_id, CONCAT_WS(" ", l.first_name, l.last_name) AS title,
                      sl.scheduled_install_date, sl.scheduled_install_time,
                      sl.installed_date, l.phone_no, l.address, l.suburb', false)
            ->join('leads l', 'l.id = sl.lead_id', 'inner')
            ->where('sl.installer_id', $installerId)
            ->where('sl.visible_to_installer', 1)
            ->where('sl.scheduled_install_date IS NOT NULL', null, false)
            ->where("sl.scheduled_install_date <> '0000-00-00'", null, false)
            ->whereNotIn('sl.status', [2, 3])
            ->get()->getResultArray();

        $today  = date('Y-m-d');
        $events = [];

        foreach ($rows as $r) {
            $isInstalled = !empty($r['installed_date']) && $r['installed_date'] !== '0000-00-00';
            $isOverdue   = !$isInstalled && $r['scheduled_install_date'] < $today;

            $events[] = [
                'id'        => $r['lead_id'],
                'title'     => $r['title'] . ' — #' . $r['lead_id'],
                'start'     => $r['scheduled_install_date'] . ($r['scheduled_install_time'] ? 'T' . $r['scheduled_install_time'] : ''),
                'color'     => $isInstalled ? '#22c55e' : ($isOverdue ? '#ef4444' : '#3b82f6'),
                'extendedProps' => [
                    'lead_id'   => (int) $r['lead_id'],
                    'phone'     => $r['phone_no'],
                    'address'   => trim($r['address'] . ', ' . $r['suburb']),
                    'installed' => $isInstalled,
                ],
            ];
        }

        return $events;
    }

    /**
     * Calculate next Friday + 1 week from a date (invoice due date logic).
     */
    public function calculateDueDate(string $invoiceDate): string
    {
        $ts = strtotime($invoiceDate);
        $nextFriday = strtotime('next friday', $ts);
        $dueDate = strtotime('+1 week', $nextFriday);
        return date('Y-m-d', $dueDate);
    }
}
