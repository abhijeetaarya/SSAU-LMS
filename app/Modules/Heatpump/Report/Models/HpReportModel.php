<?php

namespace Modules\Heatpump\Report\Models;

use Modules\Heatpump\Core\Models\HpBaseModel;

class HpReportModel extends HpBaseModel
{
    protected $table = 'leads';

    /**
     * Sales rep performance report.
     */
    public function salesRepReport(array $filters = []): array
    {
        $builder = $this->db->table('leads l')
            ->select("
                l.sales_rep_id,
                COUNT(*) AS total_leads,
                SUM(IF(l.feedback='Close' AND l.output=1 AND l.reason=15, 1, 0)) AS total_sales,
                SUM(IF(l.feedback='Open', 1, 0)) AS total_open,
                SUM(IF(l.feedback='Close' AND l.output=1 AND l.reason=15, l.total_due, 0)) AS total_revenue
            ", false)
            ->where('l.sales_rep_id IS NOT NULL', null, false)
            ->groupBy('l.sales_rep_id');

        $this->applyDateFilter($builder, $filters, 'l.create_date');

        return $builder->get()->getResultArray();
    }

    /**
     * Vendor performance report.
     */
    public function vendorReport(array $filters = []): array
    {
        $builder = $this->db->table('leads l')
            ->select("
                l.vendor_id,
                COUNT(*) AS total_leads,
                SUM(IF(l.feedback='Close' AND l.output=1 AND l.reason=15, 1, 0)) AS total_sales,
                SUM(IF(l.feedback='Open', 1, 0)) AS total_open,
                SUM(IF(l.feedback='Close' AND (l.output=0 OR l.reason!=15), 1, 0)) AS total_closed_nosale
            ", false)
            ->where('l.vendor_id IS NOT NULL', null, false)
            ->groupBy('l.vendor_id');

        $this->applyDateFilter($builder, $filters, 'l.create_date');
        if (! empty($filters['state'])) {
            $builder->where('l.state', $filters['state']);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Lead assigned report — who has how many leads.
     */
    public function leadAssignedReport(array $filters = []): array
    {
        $builder = $this->db->table('leads l')
            ->select("
                l.sales_rep_id,
                l.feedback,
                l.case_status,
                cs.case_status AS case_status_name,
                COUNT(*) AS cnt
            ", false)
            ->join('tbl_case_status cs', 'cs.id = l.case_status', 'left')
            ->where('l.sales_rep_id IS NOT NULL', null, false)
            ->groupBy('l.sales_rep_id, l.feedback, l.case_status');

        $this->applyDateFilter($builder, $filters, 'l.create_date');

        return $builder->get()->getResultArray();
    }

    /**
     * Invoice report — totals by type and status.
     */
    public function invoiceReport(array $filters = []): array
    {
        $builder = $this->db->table('tbl_invoice i')
            ->select("
                i.invoice_type,
                i.status,
                COUNT(*) AS cnt,
                SUM(i.amount_inc_gst) AS total_amount,
                SUM(COALESCE(ip.total_paid, 0)) AS total_paid
            ", false)
            ->join(
                '(SELECT iid, SUM(paid_amount) AS total_paid FROM tbl_invoice_payment GROUP BY iid) ip',
                'ip.iid = i.id', 'left'
            )
            ->groupBy('i.invoice_type, i.status');

        if (! empty($filters['date_from'])) {
            $builder->where('i.invoice_date >=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('i.invoice_date <=', $filters['date_to']);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Apply common date filter.
     */
    protected function applyDateFilter($builder, array $filters, string $dateField): void
    {
        if (! empty($filters['date_from'])) {
            $builder->where("{$dateField} >=", $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where("{$dateField} <=", $filters['date_to']);
        }
    }

    /**
     * Resolve user names from primary DB for an array of user IDs.
     */
    public function resolveUserNames(array $userIds): array
    {
        if (empty($userIds)) return [];

        $rows = $this->primaryDb()->table('users_list')
            ->select('id, alias_name')
            ->whereIn('id', $userIds)
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r['alias_name'];
        }
        return $map;
    }

    /**
     * Resolve vendor names from primary DB.
     */
    public function resolveVendorNames(array $vendorIds): array
    {
        if (empty($vendorIds)) return [];

        $rows = $this->primaryDb()->table('vendor')
            ->select('id, name')
            ->whereIn('id', $vendorIds)
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r['name'];
        }
        return $map;
    }
}
