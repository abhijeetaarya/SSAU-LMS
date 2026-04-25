<?php

namespace Modules\Heatpump\Salesform\Models;

use Modules\Heatpump\Core\Models\HpBaseModel;

class HpSalesformModel extends HpBaseModel
{
    protected $table      = 'leads';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /**
     * Comprehensive lead detail with all joined data for the salesform.
     */
    public function lead_information(int $leadId): ?array
    {
        $lead = $this->db->table('leads l')
            ->select('l.*,
                cs.case_status AS case_status_name, cs.order_no AS case_order,
                s.current_status AS current_status_name,
                ls.source AS lead_source_name,
                bt.business_type AS business_type_name,
                hp.name AS plumber_name, hp.contact_no AS plumber_contact,
                he.name AS electrician_name, he.contact_no AS electrician_contact,
                pd.product, pd.brand, pd.size, pd.model,
                pd.residential_gas_rate, pd.residential_electric_rate,
                pd.commercial_gas_rate, pd.commercial_electric_rate,
                pd.residential_gas_stc, pd.residential_gas_veec,
                pd.residential_electric_stc, pd.residential_electric_veec,
                pd.commercial_gas_stc, pd.commercial_gas_veec,
                pd.commercial_electric_stc, pd.commercial_electric_veec,
                pd.warranty_url, pd.datasheet_url')
            ->join('tbl_case_status cs', 'cs.id = l.case_status', 'left')
            ->join('tbl_current_status s', 's.id = l.current_status', 'left')
            ->join('tbl_lead_source ls', 'ls.id = l.lead_source', 'left')
            ->join('tbl_business_type bt', 'bt.id = l.business_type', 'left')
            ->join('tbl_heatpump_users hp', 'hp.id = l.plumber', 'left')
            ->join('tbl_heatpump_users he', 'he.id = l.electrician', 'left')
            ->join('product_detail pd', 'pd.pid = l.pid AND pd.brand_id = l.pbid AND pd.size_id = l.psid AND pd.model_id = l.pmid', 'left')
            ->where('l.id', $leadId)
            ->get()
            ->getRowArray();

        if (! $lead) return null;

        // Fetch user names from primary DB
        $primaryDb = $this->primaryDb();
        foreach (['rep_id', 'sales_rep_id', 'post_installer_id'] as $field) {
            $uid = (int) ($lead[$field] ?? 0);
            $lead[$field . '_name'] = '';
            if ($uid > 0) {
                $user = $primaryDb->table('users_list')
                    ->select('alias_name')
                    ->where('id', $uid)
                    ->get()->getRowArray();
                $lead[$field . '_name'] = $user['alias_name'] ?? '';
            }
        }

        // Vendor name from primary DB
        $vendorId = (int) ($lead['vendor_id'] ?? 0);
        $lead['vendor_name'] = '';
        if ($vendorId > 0) {
            $vendor = $primaryDb->table('vendor')
                ->select('name')
                ->where('id', $vendorId)
                ->get()->getRowArray();
            $lead['vendor_name'] = $vendor['name'] ?? '';
        }

        return $lead;
    }

    /**
     * Payment summary for a lead.
     */
    public function payment_summary(int $leadId): array
    {
        $row = $this->db->table('tbl_heatpump_payment')
            ->select("
                SUM(IF(payment_type IN (1,2,5), payment_amount, 0)) AS customer_paid,
                SUM(IF(payment_type = 3, payment_amount, 0)) AS finance_received,
                SUM(IF(payment_type = 3, fee, 0)) AS finance_fees,
                SUM(IF(payment_type = 4, payment_amount, 0)) AS rebate_received
            ", false)
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        return [
            'customer_paid'     => (float) ($row['customer_paid'] ?? 0),
            'finance_received'  => (float) ($row['finance_received'] ?? 0),
            'finance_fees'      => (float) ($row['finance_fees'] ?? 0),
            'rebate_received'   => (float) ($row['rebate_received'] ?? 0),
        ];
    }

    /**
     * Payment records for a lead.
     */
    public function payment_list(int $leadId): array
    {
        return $this->db->table('tbl_heatpump_payment p')
            ->select('p.*, pt.name AS payment_type_name, pm.name AS payment_method_name')
            ->join('tbl_payment_type pt', 'pt.id = p.payment_type', 'left')
            ->join('tbl_payment_method pm', 'pm.id = p.payment_method', 'left')
            ->where('p.lead_id', $leadId)
            ->orderBy('p.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Extras (chargeable and non-chargeable).
     */
    public function extras_list(int $leadId): array
    {
        return $this->db->table('tbl_heatpump_post_extras_detail')
            ->where('lead_id', $leadId)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Discounts for a lead.
     */
    public function discount_list(int $leadId): array
    {
        return $this->db->table('tbl_heatpump_post_discount_detail')
            ->where('lead_id', $leadId)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Tasks assigned to a lead.
     */
    public function task_list(int $leadId): array
    {
        return $this->db->table('tbl_lead_tasks lt')
            ->select('lt.*, t.task_name')
            ->join('tbl_task t', 't.id = lt.task_id', 'left')
            ->where('lt.lead_id', $leadId)
            ->orderBy('t.sort_order', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Available tasks (master list).
     */
    public function available_tasks(): array
    {
        return $this->db->table('tbl_task')
            ->where('status', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Remarks list for a lead.
     */
    public function remarks_list(int $leadId, ?string $type = null): array
    {
        $builder = $this->db->table('tbl_remarks')
            ->where('lead_id', $leadId);

        if ($type !== null) {
            $builder->where('type', $type);
        }

        $remarks = $builder->orderBy('created_at', 'DESC')->get()->getResultArray();

        // Fetch user names from primary DB
        $primaryDb = $this->primaryDb();
        foreach ($remarks as &$r) {
            $uid = (int) ($r['added_by'] ?? 0);
            $r['added_by_name'] = '';
            if ($uid > 0) {
                $user = $primaryDb->table('users_list')
                    ->select('alias_name')
                    ->where('id', $uid)->get()->getRowArray();
                $r['added_by_name'] = $user['alias_name'] ?? '';
            }
        }

        return $remarks;
    }

    /**
     * Invoices for a lead (with payment totals).
     */
    public function invoice_list(int $leadId): array
    {
        return $this->db->table('tbl_invoice i')
            ->select('i.*, COALESCE(ip.total_paid, 0) AS total_paid', false)
            ->join(
                '(SELECT iid, SUM(paid_amount) AS total_paid FROM tbl_invoice_payment GROUP BY iid) ip',
                'ip.iid = i.id', 'left'
            )
            ->where('i.lead_id', $leadId)
            ->orderBy('i.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Commission payments for a lead.
     */
    public function commission_list(int $leadId): array
    {
        return $this->db->table('tbl_sales_rep_payment')
            ->where('lead_id', $leadId)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Product cascade: unique products.
     */
    public function product_types(): array
    {
        return $this->db->table('product_detail')
            ->select('DISTINCT pid, product', false)
            ->where('status', 1)
            ->orderBy('product', 'ASC')
            ->get()->getResultArray();
    }

    public function product_brands(int $pid): array
    {
        return $this->db->table('product_detail')
            ->select('DISTINCT brand_id, brand', false)
            ->where(['pid' => $pid, 'status' => 1])
            ->orderBy('brand', 'ASC')
            ->get()->getResultArray();
    }

    public function product_sizes(int $pid, int $brandId): array
    {
        return $this->db->table('product_detail')
            ->select('DISTINCT size_id, size', false)
            ->where(['pid' => $pid, 'brand_id' => $brandId, 'status' => 1])
            ->orderBy('size', 'ASC')
            ->get()->getResultArray();
    }

    public function product_models(int $pid, int $brandId, int $sizeId): array
    {
        return $this->db->table('product_detail')
            ->select('DISTINCT model_id, model', false)
            ->where(['pid' => $pid, 'brand_id' => $brandId, 'size_id' => $sizeId, 'status' => 1])
            ->orderBy('model', 'ASC')
            ->get()->getResultArray();
    }

    public function product_detail_row(int $pid, int $brandId, int $sizeId, int $modelId): ?array
    {
        return $this->db->table('product_detail')
            ->where(['pid' => $pid, 'brand_id' => $brandId, 'size_id' => $sizeId, 'model_id' => $modelId, 'status' => 1])
            ->get()->getRowArray();
    }
}
