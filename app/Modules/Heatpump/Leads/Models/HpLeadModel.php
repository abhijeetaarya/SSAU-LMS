<?php

namespace Modules\Heatpump\Leads\Models;

use Modules\Heatpump\Core\Models\HpBaseModel;

class HpLeadModel extends HpBaseModel
{
    protected $table      = 'leads';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'ref_no', 'vendor_id', 'rep_id', 'sales_rep_id', 'post_installer_id',
        'post_installer_completed',
        'first_name', 'last_name', 'phone_no', 'mobile_no', 'email',
        'address', 'suburb', 'state', 'postcode',
        'lead_source', 'lead_cat', 'business_type',
        'interaction_type', 'interaction_date', 'interaction_time',
        'feedback', 'output', 'reason', 'case_status', 'current_status',
        'sale_date', 'approved_by_customer', 'approved_on', 'quotation_sent_on',
        'pid', 'pbid', 'psid', 'pmid', 'quantity',
        'plumber', 'electrician',
        'plumber_install_date', 'plumber_scheduled_date',
        'electrician_install_date', 'electrician_scheduled_date',
        'total_due', 'solar_vic_rebate', 'financed_amt', 'finance_applied',
        'total_stc_amount', 'total_veec_amount',
        'rebate_applied', 'rebate_expiry_date', 'solar_vic_id', 'solarvic_status',
        'alitsy_install_id', 'alitsy_customer_id',
        'date_uploaded', 'create_date',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'create_date';
    protected $updatedField  = 'updated_at';

    /**
     * Lead detail with joined lookup data.
     */
    public function lead_info(int $leadId): ?array
    {
        return $this->db->table('leads l')
            ->select('l.*,
                cs.case_status AS case_status_name,
                s.current_status AS current_status_name,
                ls.source AS lead_source_name,
                hp.name AS plumber_name,
                he.name AS electrician_name')
            ->join('tbl_case_status cs', 'cs.id = l.case_status', 'left')
            ->join('tbl_current_status s', 's.id = l.current_status', 'left')
            ->join('tbl_lead_source ls', 'ls.id = l.lead_source', 'left')
            ->join('tbl_heatpump_users hp', 'hp.id = l.plumber', 'left')
            ->join('tbl_heatpump_users he', 'he.id = l.electrician', 'left')
            ->where('l.id', $leadId)
            ->get()
            ->getRowArray();
    }

    /**
     * Check for duplicate leads by phone number.
     *
     * @param  int    $leadId     Exclude this lead from results
     * @param  string $returnType 'count' or 'list'
     * @return int|array
     */
    public function duplicate_lead(int $leadId, string $returnType = 'count')
    {
        $lead = $this->find($leadId);
        if (! $lead) {
            return $returnType === 'count' ? 0 : [];
        }

        $phone  = trim($lead['phone_no'] ?? '');
        $mobile = trim($lead['mobile_no'] ?? '');

        if ($phone === '' && $mobile === '') {
            return $returnType === 'count' ? 0 : [];
        }

        $builder = $this->db->table('leads')
            ->where('id !=', $leadId);

        $builder->groupStart();
        if ($phone !== '') {
            $builder->like('phone_no', $phone);
            if ($mobile !== '') {
                $builder->orLike('mobile_no', $phone);
                $builder->orLike('phone_no', $mobile);
                $builder->orLike('mobile_no', $mobile);
            }
        } else {
            $builder->like('phone_no', $mobile);
            $builder->orLike('mobile_no', $mobile);
        }
        $builder->groupEnd();

        if ($returnType === 'count') {
            return $builder->countAllResults();
        }

        return $builder->get()->getResultArray();
    }
}
