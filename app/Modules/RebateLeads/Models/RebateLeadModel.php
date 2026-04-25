<?php

namespace Modules\RebateLeads\Models;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

class RebateLeadModel
{
    protected BaseConnection $db;

    // Base filter: only rebate-eligible sale leads
    protected string $baseWhere = "l.reason = 15 AND sl.status = 1 AND sl.rebate_applied = 'Yes' AND sl.rebate_completed = 0";

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    protected function normaliseArrayFilter($values): array
    {
        if (!is_array($values)) {
            return [];
        }

        return array_values(array_filter($values, static fn($value) => $value !== null && $value !== ''));
    }

    public function extractFilters(array $input): array
    {
        return [
            'salesrep'    => $this->normaliseArrayFilter($input['filter_salesrep'] ?? []),
            'status'      => $this->normaliseArrayFilter($input['filter_status'] ?? []),
            'rebatetype'  => trim((string) ($input['filter_rebatetype'] ?? '')),
            'queue'       => trim((string) ($input['filter_queue'] ?? '')),
        ];
    }

    /**
     * Build the base query for rebate leads.
     */
    protected function baseBuilder(?int $salesRepId = null): BaseBuilder
    {
        $b = $this->db->table('leads l')
            ->select("
                l.id AS lead_id,
                l.first_name, l.last_name,
                CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                l.phone_no, l.mobile_no, l.email,
                l.address, l.suburb, l.state, l.postcode,
                CONCAT_WS(', ', l.address, l.suburb, l.state, l.postcode) AS full_address,
                l.sales_rep_id,
                sr.alias_name AS sales_rep,
                r.rebate AS rebate_type,
                sl.solar_rebate AS rebate_type_id,
                sl.solar_vic_id,
                sl.date_uploaded,
                sl.rebate_approved_date,
                sl.rebate_expiry_date,
                sl.solarvic_status AS status_id,
                svs.solarvic_status AS solarvic_status,
                cs.case_status AS overall_status,
                sl.rebate_field_updated_on,
                sl.rebate_status_changed_on,
                DATEDIFF(CURRENT_DATE, sl.rebate_status_changed_on) AS days_since_update
            ", false)
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'inner')
            ->join('tbl_case_status cs', 'cs.id = sl.status', 'left')
            ->join('tbl_solar_rebate r', 'r.id = sl.solar_rebate', 'left')
            ->join('tbl_solarvic_status svs', 'svs.id = sl.solarvic_status', 'left')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left')
            ->where($this->baseWhere, null, false);

        if ($salesRepId) {
            $b->where('l.sales_rep_id', $salesRepId);
        }

        return $b;
    }

    protected function applyQueueFilter(BaseBuilder $builder, string $queueFilter): void
    {
        switch ($queueFilter) {
            case 'expired':
                $builder->where("sl.rebate_expiry_date IS NOT NULL AND sl.rebate_expiry_date != '0000-00-00' AND sl.rebate_expiry_date < CURRENT_DATE", null, false);
                break;

            case 'expiring_7':
                $builder->where("sl.rebate_expiry_date IS NOT NULL AND sl.rebate_expiry_date != '0000-00-00' AND sl.rebate_expiry_date >= CURRENT_DATE AND sl.rebate_expiry_date <= DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY)", null, false);
                break;

            case 'missing_vic':
                $builder->groupStart()
                    ->where('sl.solar_vic_id IS NULL', null, false)
                    ->orWhere("TRIM(COALESCE(sl.solar_vic_id, '')) = ''", null, false)
                    ->groupEnd();
                break;

            case 'pending_upload':
                $builder->where("(sl.date_uploaded IS NULL OR sl.date_uploaded = '' OR sl.date_uploaded = '0000-00-00')", null, false);
                break;

            case 'approved_pending':
                $builder->where("sl.rebate_approved_date IS NOT NULL AND sl.rebate_approved_date != '' AND sl.rebate_approved_date != '0000-00-00'", null, false);
                break;

            case 'approved_missing_vic':
                $builder->where("sl.rebate_approved_date IS NOT NULL AND sl.rebate_approved_date != '' AND sl.rebate_approved_date != '0000-00-00'", null, false);
                $builder->groupStart()
                    ->where('sl.solar_vic_id IS NULL', null, false)
                    ->orWhere("TRIM(COALESCE(sl.solar_vic_id, '')) = ''", null, false)
                    ->groupEnd();
                break;

            case 'uploaded_no_approval':
                $builder->where("sl.date_uploaded IS NOT NULL AND sl.date_uploaded != '' AND sl.date_uploaded != '0000-00-00'", null, false);
                $builder->groupStart()
                    ->where('sl.rebate_approved_date IS NULL', null, false)
                    ->orWhere("sl.rebate_approved_date = ''", null, false)
                    ->orWhere("sl.rebate_approved_date = '0000-00-00'", null, false)
                    ->groupEnd();
                break;
        }
    }

    protected function applyFilters(
        BaseBuilder $builder,
        array $filters,
        bool $applyStatusFilter = true,
        bool $applyQueueFilter = true
    ): BaseBuilder {
        $filterSalesReps = $filters['salesrep'] ?? [];
        if (!empty($filterSalesReps)) {
            $builder->whereIn('l.sales_rep_id', $filterSalesReps);
        }

        if ($applyStatusFilter) {
            $filterStatuses = $filters['status'] ?? [];
            if (!empty($filterStatuses)) {
                $builder->whereIn('sl.solarvic_status', $filterStatuses);
            }
        }

        $filterRebateType = trim((string) ($filters['rebatetype'] ?? ''));
        if ($filterRebateType !== '') {
            if (ctype_digit($filterRebateType)) {
                $builder->where('sl.solar_rebate', (int) $filterRebateType);
            } else {
                $builder->where('r.rebate', $filterRebateType);
            }
        }

        if ($applyQueueFilter) {
            $this->applyQueueFilter($builder, trim((string) ($filters['queue'] ?? '')));
        }

        return $builder;
    }

    public function metrics(array $filters = [], ?int $salesRepId = null): array
    {
        $baseBuilder = $this->applyFilters($this->baseBuilder($salesRepId), $filters, true, false);

        $metricDefinitions = [
            'total'            => '',
            'expiring_7'       => 'expiring_7',
            'expired'          => 'expired',
            'missing_vic'      => 'missing_vic',
            'pending_upload'   => 'pending_upload',
            'approved_pending' => 'approved_pending',
            'approved_missing_vic' => 'approved_missing_vic',
            'uploaded_no_approval' => 'uploaded_no_approval',
        ];

        $metrics = [];
        foreach ($metricDefinitions as $key => $queueFilter) {
            $builder = clone $baseBuilder;
            if ($queueFilter !== '') {
                $this->applyQueueFilter($builder, $queueFilter);
            }
            $metrics[$key] = $builder->countAllResults();
        }

        return $metrics;
    }

    /**
     * Get paginated rebate leads for DataTable.
     */
    public function datatable(array $post, ?int $salesRepId = null): array
    {
        $draw   = (int) ($post['draw'] ?? 1);
        $start  = (int) ($post['start'] ?? 0);
        $length = (int) ($post['length'] ?? 25);
        $search = trim((string) ($post['search']['value'] ?? ''));
        $filters = $this->extractFilters($post);

        $builder = $this->applyFilters($this->baseBuilder($salesRepId), $filters);

        // Total count (before filtering)
        $totalBuilder = $this->baseBuilder($salesRepId);
        $recordsTotal = $totalBuilder->countAllResults();

        // Global search
        if ($search !== '') {
            $builder->groupStart()
                ->like('l.id', $search)
                ->orLike('l.first_name', $search)
                ->orLike('l.last_name', $search)
                ->orLike('l.phone_no', $search)
                ->orLike('l.mobile_no', $search)
                ->orLike('l.address', $search)
                ->orLike('l.suburb', $search)
                ->orLike('sl.solar_vic_id', $search)
                ->groupEnd();
        }

        $recordsFiltered = (clone $builder)->countAllResults();

        // Order
        $orderCol = (int) ($post['order'][0]['column'] ?? 10);
        $orderDir = strtolower($post['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        // Column indices: 0=LMSID, 1=Actions, 2=Customer, 3=Contact, 4=Address...
        $colMap   = [
            0 => 'l.id', 2 => 'l.first_name', 3 => 'l.phone_no', 4 => 'l.address',
            5 => 'sr.alias_name', 6 => 'r.rebate', 7 => 'sl.solar_vic_id',
            8 => 'sl.date_uploaded', 9 => 'sl.rebate_approved_date', 10 => 'sl.rebate_expiry_date',
            11 => 'svs.solarvic_status', 12 => 'sl.rebate_field_updated_on',
        ];
        $orderField = $colMap[$orderCol] ?? 'sl.rebate_expiry_date';
        $builder->orderBy($orderField, $orderDir);

        $rows = $builder->limit($length, $start)->get()->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows,
        ];
    }

    /**
     * Get status counts for summary bar.
     */
    public function statusCounts(?int $salesRepId = null): array
    {
        return $this->statusCountsFiltered([], $salesRepId);
    }

    public function statusCountsFiltered(array $filters = [], ?int $salesRepId = null): array
    {
        $statuses = $this->db->table('tbl_solarvic_status')
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $countBuilder = $this->applyFilters($this->baseBuilder($salesRepId), $filters, false, true);
        $countRows = (clone $countBuilder)
            ->select('sl.solarvic_status AS sid, COUNT(*) AS cnt', false)
            ->groupBy('sl.solarvic_status')
            ->get()->getResultArray();

        $countMap = [];
        foreach ($countRows as $cr) {
            $countMap[(int) $cr['sid']] = (int) $cr['cnt'];
        }

        // Also count "No status"
        $noStatusBase = $this->applyFilters($this->baseBuilder($salesRepId), $filters, false, true);
        $noStatusCount = (clone $noStatusBase)
            ->groupStart()
                ->where('sl.solarvic_status IS NULL', null, false)
                ->orWhere('sl.solarvic_status', 0)
            ->groupEnd()
            ->countAllResults();

        $result = [];
        foreach ($statuses as $s) {
            $result[] = [
                'id'    => (int) $s['id'],
                'name'  => $s['solarvic_status'],
                'count' => $countMap[(int) $s['id']] ?? 0,
            ];
        }
        $result[] = ['id' => 0, 'name' => 'No Status', 'count' => $noStatusCount];

        $total = array_sum(array_column($result, 'count'));

        return ['statuses' => $result, 'total' => $total];
    }

    /**
     * Summary data grouped by sales rep.
     */
    public function summaryBySalesRep(?int $salesRepId = null): array
    {
        return $this->summaryBySalesRepFiltered([], $salesRepId);
    }

    public function summaryBySalesRepFiltered(array $filters = [], ?int $salesRepId = null): array
    {
        $statuses = $this->db->table('tbl_solarvic_status')
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $selects = ['l.sales_rep_id AS sales_rep_id', 'sr.alias_name AS sales_rep'];
        foreach ($statuses as $s) {
            $sid = (int) $s['id'];
            $selects[] = "SUM(CASE WHEN sl.solarvic_status = {$sid} THEN 1 ELSE 0 END) AS `status_{$sid}`";
        }
        $selects[] = 'COUNT(*) AS total';

        $builder = $this->applyFilters($this->baseBuilder($salesRepId), $filters, true, true);
        $builder->select(implode(', ', $selects), false)
            ->groupBy('l.sales_rep_id, sr.alias_name')
            ->orderBy('sr.alias_name', 'ASC');

        $rows = $builder->get()->getResultArray();

        return ['rows' => $rows, 'statuses' => $statuses];
    }

    /**
     * Get SolarVIC statuses dropdown.
     */
    public function getSolarvicStatuses(): array
    {
        return $this->db->table('tbl_solarvic_status')
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get solar rebate types.
     */
    public function getRebateTypes(): array
    {
        return $this->db->table('tbl_solar_rebate')
            ->where('status', 1)
            ->orderBy('rebate', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get sales reps (group 9 users).
     */
    public function getSalesReps(): array
    {
        return $this->db->table('users_list')
            ->select('id, alias_name')
            ->where('group_id', 9)
            ->orderBy('alias_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Log status change history.
     */
    public function logStatusChange(int $leadId, ?int $oldStatus, int $newStatus, int $userId): void
    {
        $this->db->table('tbl_solarvic_status_history')->insert([
            'lead_id'        => $leadId,
            'old_status'     => $oldStatus,
            'current_status' => $newStatus,
            'updated_by'     => $userId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
