<?php

namespace Modules\BoiLeads\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class BoiLeadsModel extends Model
{
    private const HIGH_BALANCE_THRESHOLD = 5000;

    public const WORKFLOW_ACTIVE = 'active';
    public const WORKFLOW_PENDING = 'pending_chase';
    public const WORKFLOW_CUSTOMER = 'awaiting_customer';
    public const WORKFLOW_FINANCE = 'awaiting_finance';
    public const WORKFLOW_REBATE = 'awaiting_rebate';
    public const WORKFLOW_ESCALATED = 'escalated';
    public const WORKFLOW_RESOLVED = 'resolved';

    private function baseWhere(): string
    {
        return 'sl.status NOT IN (2,3) AND sl.install_date IS NOT NULL AND sl.install_date != "0000-00-00"';
    }

    private function balanceExpr(): string
    {
        return '(IFNULL(lsd.total_inc_gst_cost, 0) + IFNULL(ascd.total_extras, 0) - IFNULL(ascd.total_discount, 0) - IFNULL(pd.total_paid_amount, 0))';
    }

    private function financeBalanceExpr(): string
    {
        return '(CASE WHEN IFNULL(lsd.finance_applied, "No") = "Yes" THEN ((IFNULL(lsd.financed_amount, 0) + IFNULL(lsd.finance_fee, 0)) - IFNULL(pd.finance_received, 0) - IFNULL(pd.finance_fee_received, 0)) ELSE 0 END)';
    }

    private function rebateBalanceExpr(): string
    {
        return '(CASE WHEN IFNULL(sl.rebate_applied, "No") = "Yes" THEN (IFNULL(r.rebate_amount, 0) - IFNULL(pd.rebate_received, 0)) ELSE 0 END)';
    }

    private function customerBalanceExpr(): string
    {
        return 'GREATEST((' . $this->balanceExpr() . ') - (' . $this->financeBalanceExpr() . ') - (' . $this->rebateBalanceExpr() . '), 0)';
    }

    private function workflowStatusExpr(): string
    {
        return "(CASE
            WHEN bfu.remarks LIKE " . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%') . " THEN '" . self::WORKFLOW_RESOLVED . "'
            WHEN bfu.remarks LIKE " . $this->db->escape(BoiFollowUpModel::ESCALATED_PREFIX . '%') . " THEN '" . self::WORKFLOW_ESCALATED . "'
            WHEN " . $this->customerBalanceExpr() . " > 0 THEN '" . self::WORKFLOW_CUSTOMER . "'
            WHEN " . $this->financeBalanceExpr() . " > 0 THEN '" . self::WORKFLOW_FINANCE . "'
            WHEN " . $this->rebateBalanceExpr() . " > 0 THEN '" . self::WORKFLOW_REBATE . "'
            ELSE '" . self::WORKFLOW_PENDING . "'
        END)";
    }

    private function latestFollowSubquery(): string
    {
        return '(SELECT bf1.lead_id, bf1.reminder_date, bf1.remarks, bf1.follow_by
            FROM tbl_boi_follow_up bf1
            INNER JOIN (
                SELECT lead_id, MAX(id) AS max_id
                FROM tbl_boi_follow_up
                GROUP BY lead_id
            ) bfl ON bfl.max_id = bf1.id
        ) bfu';
    }

    private function afterSaleCostSubquery(): string
    {
        return '(SELECT lead_id, sid,
            SUM(IF(type = "discount" AND charged_to_customer="Yes", cost_inc_gst, 0)) AS total_discount,
            SUM(IF(type = "extras" AND charged_to_customer="Yes", cost_inc_gst, 0)) AS total_extras
            FROM tbl_lead_cost_detail
            WHERE before_sale = 0
            GROUP BY lead_id, sid
        ) ascd';
    }

    private function paymentSummarySubquery(): string
    {
        return '(SELECT lead_id,
            SUM(IF(payment_type != 6, payment_amount + IFNULL(fee, 0), 0)) - SUM(IF(payment_type = 6, payment_amount, 0)) AS total_paid_amount,
            SUM(IF(payment_type IN (1,2,5), payment_amount, 0)) AS paid_by_customer,
            SUM(IF(payment_type = 6, payment_amount, 0)) AS refund_amount,
            SUM(IF(payment_type = 4, payment_amount, 0)) AS rebate_received,
            SUM(IF(payment_type = 3, payment_amount, 0)) AS finance_received,
            SUM(IF(payment_type = 3, fee, 0)) AS finance_fee_received
            FROM tbl_lead_deposit_detail
            GROUP BY lead_id
        ) pd';
    }

    private function rebateSubquery(): string
    {
        return '(SELECT lead_id, sid, SUM(rebate_amount) AS rebate_amount
            FROM tbl_lead_applied_rebate
            GROUP BY lead_id, sid
        ) r';
    }

    private function baseQuery(): BaseBuilder
    {
        return $this->db->table('leads l')
            ->select('
                l.id AS lead_id,
                l.sales_rep_id,
                l.first_name, l.last_name,
                l.address, l.suburb, l.state, l.postcode,
                l.phone_no, l.mobile_no,
                u.alias_name AS sales_rep,
                IFNULL(pv_kw.total_kw, 0) AS system_size,
                sl.sale_date,
                sl.install_date,
                sl.selected_system,
                sl.status AS case_status_id,
                cs.case_status,
                IFNULL(lsd.total_inc_gst_cost, 0) AS system_cost,
                ' . $this->balanceExpr() . ' AS balance_amount,
                ' . $this->financeBalanceExpr() . ' AS finance_balance,
                ' . $this->rebateBalanceExpr() . ' AS rebate_balance,
                ' . $this->customerBalanceExpr() . ' AS customer_balance,
                ' . $this->workflowStatusExpr() . ' AS boi_workflow_status,
                bfu.reminder_date AS boi_follow_date,
                bfu.remarks AS boi_follow_remarks,
                bfu.follow_by AS boi_follow_by,
                bfu_user.alias_name AS boi_follow_by_name
            ')
            ->join('tbl_sale_lead sl', 'l.id = sl.lead_id')
            ->join('tbl_case_status cs', 'cs.id = sl.status')
            ->join('users_list u', 'u.id = l.sales_rep_id', 'left')
            ->join('tbl_lead_system_detail lsd', 'lsd.lead_id = l.id AND lsd.sid = sl.selected_system', 'left')
            ->join('(SELECT lead_id, ROUND(SUM(system_size),2) AS total_kw FROM tbl_lead_product_detail WHERE pid = 1 GROUP BY lead_id) pv_kw', 'pv_kw.lead_id = l.id', 'left')
            ->join($this->latestFollowSubquery(), 'bfu.lead_id = l.id', 'left')
            ->join('users_list bfu_user', 'bfu_user.id = bfu.follow_by', 'left')
            ->join($this->afterSaleCostSubquery(), 'ascd.lead_id = l.id AND ascd.sid = sl.selected_system', 'left')
            ->join($this->paymentSummarySubquery(), 'pd.lead_id = l.id', 'left')
            ->join($this->rebateSubquery(), 'r.lead_id = l.id AND r.sid = sl.selected_system', 'left')
            ->where($this->baseWhere())
            ->where($this->balanceExpr() . ' != 0', null, false);
    }

    private function baseCountQuery(): BaseBuilder
    {
        return $this->db->table('leads l')
            ->join('tbl_sale_lead sl', 'l.id = sl.lead_id')
            ->join('tbl_case_status cs', 'cs.id = sl.status')
            ->join('users_list u', 'u.id = l.sales_rep_id', 'left')
            ->join('tbl_lead_system_detail lsd', 'lsd.lead_id = l.id AND lsd.sid = sl.selected_system', 'left')
            ->join($this->latestFollowSubquery(), 'bfu.lead_id = l.id', 'left')
            ->join($this->afterSaleCostSubquery(), 'ascd.lead_id = l.id AND ascd.sid = sl.selected_system', 'left')
            ->join($this->paymentSummarySubquery(), 'pd.lead_id = l.id', 'left')
            ->join($this->rebateSubquery(), 'r.lead_id = l.id AND r.sid = sl.selected_system', 'left')
            ->where($this->baseWhere())
            ->where($this->balanceExpr() . ' != 0', null, false);
    }

    private function searchColumns(): array
    {
        return [
            'l.id',
            "CONCAT_WS(' ', l.first_name, l.last_name)",
            'l.phone_no',
            'l.mobile_no',
            'l.address',
            'l.suburb',
            'u.alias_name',
            'cs.case_status',
            'bfu.remarks',
        ];
    }

    private function applySearch(BaseBuilder $builder, string $searchValue): void
    {
        if ($searchValue === '') {
            return;
        }

        $builder->groupStart();
        foreach ($this->searchColumns() as $i => $col) {
            if ($i === 0) {
                $builder->like($col, $searchValue, 'both', false);
            } else {
                $builder->orLike($col, $searchValue, 'both', false);
            }
        }
        $builder->groupEnd();
    }

    private function applyCommonFilters(BaseBuilder $builder, array $filters, bool $applyQueueFilter = true): void
    {
        $salesRepId = (int) ($filters['sales_rep_id'] ?? 0);
        if ($salesRepId > 0) {
            $builder->where('l.sales_rep_id', $salesRepId);
        }

        $caseStatus = (int) ($filters['case_status'] ?? 0);
        if ($caseStatus > 0) {
            $builder->where('sl.status', $caseStatus);
        }

        $workflowStatus = trim((string) ($filters['boi_workflow_status'] ?? ''));
        $this->applyWorkflowFilter($builder, $workflowStatus);

        if (!$applyQueueFilter) {
            return;
        }

        $queueFilter = trim((string) ($filters['queue_filter'] ?? ''));
        switch ($queueFilter) {
            case 'overdue':
                $builder->where('bfu.reminder_date < CURDATE()', null, false);
                break;

            case 'due_today':
                $builder->where('bfu.reminder_date = CURDATE()', null, false);
                break;

            case 'upcoming':
                $builder->where('bfu.reminder_date > CURDATE()', null, false);
                break;

            case 'no_chase':
                $builder->groupStart()
                    ->where('bfu.reminder_date IS NULL', null, false)
                    ->orWhere('bfu.reminder_date', '0000-00-00')
                    ->groupEnd();
                break;

            case 'high_balance':
                $builder->where($this->balanceExpr() . ' >= ' . self::HIGH_BALANCE_THRESHOLD, null, false);
                break;

            case 'customer_balance':
                $builder->where($this->customerBalanceExpr() . ' > 0', null, false);
                break;

            case 'finance_balance':
                $builder->where($this->financeBalanceExpr() . ' > 0', null, false);
                break;

            case 'rebate_balance':
                $builder->where($this->rebateBalanceExpr() . ' > 0', null, false);
                break;
        }
    }

    private function applyWorkflowFilter(BaseBuilder $builder, string $workflowStatus): void
    {
        switch ($workflowStatus) {
            case self::WORKFLOW_RESOLVED:
                $builder->where('bfu.remarks LIKE ' . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%'), null, false);
                break;

            case self::WORKFLOW_ESCALATED:
                $builder->where('bfu.remarks LIKE ' . $this->db->escape(BoiFollowUpModel::ESCALATED_PREFIX . '%'), null, false);
                break;

            case self::WORKFLOW_CUSTOMER:
                $builder->where("(bfu.remarks IS NULL OR (bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%') . " AND bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::ESCALATED_PREFIX . '%') . "))", null, false);
                $builder->where($this->customerBalanceExpr() . ' > 0', null, false);
                break;

            case self::WORKFLOW_FINANCE:
                $builder->where("(bfu.remarks IS NULL OR (bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%') . " AND bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::ESCALATED_PREFIX . '%') . "))", null, false);
                $builder->where($this->customerBalanceExpr() . ' <= 0', null, false);
                $builder->where($this->financeBalanceExpr() . ' > 0', null, false);
                break;

            case self::WORKFLOW_REBATE:
                $builder->where("(bfu.remarks IS NULL OR (bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%') . " AND bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::ESCALATED_PREFIX . '%') . "))", null, false);
                $builder->where($this->customerBalanceExpr() . ' <= 0', null, false);
                $builder->where($this->financeBalanceExpr() . ' <= 0', null, false);
                $builder->where($this->rebateBalanceExpr() . ' > 0', null, false);
                break;

            case self::WORKFLOW_PENDING:
                $builder->where("(bfu.remarks IS NULL OR (bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%') . " AND bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::ESCALATED_PREFIX . '%') . "))", null, false);
                $builder->where($this->customerBalanceExpr() . ' <= 0', null, false);
                $builder->where($this->financeBalanceExpr() . ' <= 0', null, false);
                $builder->where($this->rebateBalanceExpr() . ' <= 0', null, false);
                break;

            case self::WORKFLOW_ACTIVE:
            case '':
            default:
                $builder->where("(bfu.remarks IS NULL OR bfu.remarks NOT LIKE " . $this->db->escape(BoiFollowUpModel::RESOLVED_PREFIX . '%') . ")", null, false);
                break;
        }
    }

    private function getQueueSummary(array $filters): array
    {
        $builder = $this->baseCountQuery();
        $this->applyCommonFilters($builder, $filters, false);
        $this->applySearch($builder, trim((string) ($filters['search_value'] ?? '')));

        $row = $builder->select('
            COUNT(*) AS all_pending,
            SUM(CASE WHEN bfu.reminder_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_count,
            SUM(CASE WHEN bfu.reminder_date = CURDATE() THEN 1 ELSE 0 END) AS due_today_count,
            SUM(CASE WHEN bfu.reminder_date > CURDATE() THEN 1 ELSE 0 END) AS upcoming_count,
            SUM(CASE WHEN bfu.reminder_date IS NULL OR bfu.reminder_date = "0000-00-00" THEN 1 ELSE 0 END) AS no_chase_count,
            SUM(CASE WHEN ' . $this->balanceExpr() . ' >= ' . self::HIGH_BALANCE_THRESHOLD . ' THEN 1 ELSE 0 END) AS high_balance_count,
            SUM(CASE WHEN ' . $this->customerBalanceExpr() . ' > 0 THEN 1 ELSE 0 END) AS customer_balance_count,
            SUM(CASE WHEN ' . $this->financeBalanceExpr() . ' > 0 THEN 1 ELSE 0 END) AS finance_balance_count,
            SUM(CASE WHEN ' . $this->rebateBalanceExpr() . ' > 0 THEN 1 ELSE 0 END) AS rebate_balance_count
        ', false)
        ->get()
        ->getRowArray();

        return [
            'all_pending'  => (int) ($row['all_pending'] ?? 0),
            'overdue'      => (int) ($row['overdue_count'] ?? 0),
            'due_today'    => (int) ($row['due_today_count'] ?? 0),
            'upcoming'     => (int) ($row['upcoming_count'] ?? 0),
            'no_chase'     => (int) ($row['no_chase_count'] ?? 0),
            'high_balance' => (int) ($row['high_balance_count'] ?? 0),
            'customer_balance' => (int) ($row['customer_balance_count'] ?? 0),
            'finance_balance'  => (int) ($row['finance_balance_count'] ?? 0),
            'rebate_balance'   => (int) ($row['rebate_balance_count'] ?? 0),
        ];
    }

    public function getDatatableList(array $post): array
    {
        $columnOrder = [
            null, 'l.id', 'l.first_name', 'l.phone_no', 'l.address', 'sales_rep',
            'sl.sale_date', 'system_size', 'system_cost', 'sl.install_date',
            'cs.case_status', 'balance_amount', 'bfu.reminder_date', null
        ];

        $filters = [
            'queue_filter'        => $post['queue_filter'] ?? '',
            'sales_rep_id'        => $post['sales_rep_id'] ?? '',
            'case_status'         => $post['case_status'] ?? '',
            'boi_workflow_status' => $post['boi_workflow_status'] ?? '',
            'search_value'        => trim((string) ($post['search']['value'] ?? '')),
        ];

        $builder = $this->baseQuery();
        $this->applyCommonFilters($builder, $filters, true);
        $this->applySearch($builder, $filters['search_value']);

        $countFiltered = $this->baseCountQuery();
        $this->applyCommonFilters($countFiltered, $filters, true);
        $this->applySearch($countFiltered, $filters['search_value']);
        $recordsFiltered = $countFiltered->countAllResults();

        if (!empty($post['order'])) {
            foreach ($post['order'] as $order) {
                $colIdx = (int) $order['column'];
                if (isset($columnOrder[$colIdx]) && $columnOrder[$colIdx] !== null) {
                    $dir = ($order['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
                    $builder->orderBy($columnOrder[$colIdx], $dir);
                }
            }
        } else {
            $builder->orderBy('sl.sale_date', 'DESC');
        }

        $length = (int) ($post['length'] ?? 25);
        $start  = (int) ($post['start'] ?? 0);
        if ($length !== -1) {
            $builder->limit($length, $start);
        }

        $rows = $builder->get()->getResultArray();

        $recordsTotal = $this->baseCountQuery()->countAllResults();

        $balanceBuilder = $this->baseCountQuery();
        $this->applyCommonFilters($balanceBuilder, $filters, true);
        $this->applySearch($balanceBuilder, $filters['search_value']);
        $balRow = $balanceBuilder
            ->select('FLOOR(SUM(' . $this->balanceExpr() . ')) AS total_balance', false)
            ->get()
            ->getRowArray();

        $summary = $this->getQueueSummary($filters);

        return [
            'rows'             => $rows,
            'records_total'    => $recordsTotal,
            'records_filtered' => $recordsFiltered,
            'ttl_lead'         => $recordsTotal,
            'balance'          => $balRow['total_balance'] ?? 0,
            'summary'          => $summary,
            'high_balance_threshold' => self::HIGH_BALANCE_THRESHOLD,
        ];
    }

    public function getLeadBalanceData(int $leadId): ?array
    {
        return $this->db->table('leads l')
            ->select('
                l.id AS lead_id, l.first_name, l.last_name,
                l.address, l.suburb, l.state, l.postcode,
                l.phone_no, l.mobile_no,
                u.alias_name AS sales_rep,
                sl.sale_date, sl.install_date,
                cs.case_status
            ')
            ->join('tbl_sale_lead sl', 'l.id = sl.lead_id')
            ->join('tbl_case_status cs', 'cs.id = sl.status')
            ->join('users_list u', 'u.id = l.sales_rep_id', 'left')
            ->where('sl.lead_id', $leadId)
            ->get()
            ->getRowArray();
    }

    public function getExportData(array $filters = []): array
    {
        $builder = $this->baseQuery();
        $this->applyCommonFilters($builder, $filters, true);
        $this->applySearch($builder, trim((string) ($filters['search_value'] ?? '')));

        $selectedIds = array_filter(array_map('intval', (array) ($filters['selected_ids'] ?? [])));
        if (!empty($selectedIds)) {
            $builder->whereIn('l.id', $selectedIds);
        }

        return $builder
            ->orderBy('sl.sale_date', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getSalesRepOptions(): array
    {
        return $this->baseCountQuery()
            ->select('l.sales_rep_id AS id, u.alias_name AS text')
            ->where('l.sales_rep_id IS NOT NULL', null, false)
            ->groupBy('l.sales_rep_id')
            ->orderBy('u.alias_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getCaseStatusOptions(): array
    {
        return $this->baseCountQuery()
            ->select('sl.status AS id, cs.case_status AS text')
            ->groupBy('sl.status')
            ->orderBy('cs.case_status', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getBoiWorkflowOptions(): array
    {
        return [
            ['id' => self::WORKFLOW_ACTIVE, 'text' => 'All Active'],
            ['id' => self::WORKFLOW_PENDING, 'text' => 'Pending Chase'],
            ['id' => self::WORKFLOW_CUSTOMER, 'text' => 'Awaiting Customer'],
            ['id' => self::WORKFLOW_FINANCE, 'text' => 'Awaiting Finance'],
            ['id' => self::WORKFLOW_REBATE, 'text' => 'Awaiting Rebate'],
            ['id' => self::WORKFLOW_ESCALATED, 'text' => 'Escalated'],
            ['id' => self::WORKFLOW_RESOLVED, 'text' => 'Resolved'],
        ];
    }
}
