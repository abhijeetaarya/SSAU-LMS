<?php

namespace Modules\Quotation\Services;

use Modules\Quotation\Models\QuotationModel;

class QuotationVersionService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Snapshot the current quotation state when sent.
     * Stores system details, pricing, products as JSON.
     */
    public function createSnapshot(int $leadId, int $sentBy): int
    {
        // Get current version
        $saleLead = $this->db->table('tbl_sale_lead')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        $quotationId = $this->resolveQuotationId($leadId, $sentBy, $saleLead);

        $currentVersion = (int)($saleLead['quotation_version'] ?? 1);
        $newVersion     = $currentVersion;

        // Check if a snapshot for this version already exists
        $exists = $this->db->table('quot_versions')
            ->where('quotation_id', $quotationId)
            ->where('version', $currentVersion)
            ->get()->getRowArray();

        if ($exists) {
            $newVersion = $currentVersion + 1;
        }

        // Build snapshot data
        $snapshot = [
            'sale_lead'   => $saleLead,
            'systems'     => $this->getSystemsSnapshot($leadId),
            'costs'       => $this->getCostsSnapshot($leadId),
            'rebates'     => $this->getRebatesSnapshot($leadId),
            'sent_at'     => date('Y-m-d H:i:s'),
        ];

        // Insert version
        $this->db->table('quot_versions')->insert([
            'quotation_id' => $quotationId,
            'version'      => $newVersion,
            'snapshot'     => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
            'change_reason'=> 'Quotation sent (v' . $newVersion . ')',
            'changed_by'   => $sentBy,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        // Update version number
        $this->db->table('tbl_sale_lead')
            ->where('lead_id', $leadId)
            ->update(['quotation_version' => $newVersion]);

        $this->db->table('quot_quotations')
            ->where('id', $quotationId)
            ->update([
                'version'    => $newVersion,
                'status'     => 'Sent',
                'sent_at'    => date('Y-m-d H:i:s'),
                'updated_by' => $sentBy,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return $newVersion;
    }

    /**
     * Get all versions for a lead.
     */
    public function getVersions(int $leadId): array
    {
        $quotationId = $this->getQuotationIdByLead($leadId);
        if ($quotationId <= 0) {
            return [];
        }

        return $this->db->table('quot_versions qv')
            ->select('qv.*, u.alias_name AS sent_by_name')
            ->join('users_list u', 'u.id = qv.changed_by', 'left')
            ->where('qv.quotation_id', $quotationId)
            ->orderBy('qv.version', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Get a specific version snapshot.
     */
    public function getVersion(int $leadId, int $version): ?array
    {
        $quotationId = $this->getQuotationIdByLead($leadId);
        if ($quotationId <= 0) {
            return null;
        }

        $row = $this->db->table('quot_versions')
            ->where('quotation_id', $quotationId)
            ->where('version', $version)
            ->get()->getRowArray();

        if ($row && !empty($row['snapshot'])) {
            $row['snapshot_data'] = json_decode($row['snapshot'], true);
        }

        return $row;
    }

    protected function getQuotationIdByLead(int $leadId): int
    {
        $row = $this->db->table('quot_quotations')
            ->select('id')
            ->where('lead_id', $leadId)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        return (int) ($row['id'] ?? 0);
    }

    protected function resolveQuotationId(int $leadId, int $sentBy, array $saleLead = []): int
    {
        $quotationId = $this->getQuotationIdByLead($leadId);
        if ($quotationId > 0) {
            return $quotationId;
        }

        $leadInfo = (new QuotationModel())->quotation_data($leadId);
        if (empty($leadInfo)) {
            throw new \RuntimeException('Unable to build quotation header for this lead.');
        }

        $systems = $leadInfo['systems'] ?? [];
        $primarySystem = $systems[0] ?? [];

        $systemSizeKw = 0.0;
        $subtotal = 0.0;
        $discountAmount = 0.0;
        $extrasAmount = 0.0;
        $taxAmount = 0.0;
        $totalAmount = 0.0;
        $grantAmount = 0.0;
        $netPayable = 0.0;

        if (!empty($systems)) {
            foreach ($systems as $system) {
                $systemSizeKw += (float) ($system['system_size'] ?? 0);
                $subtotal += (float) ($system['total_exc_gst_cost'] ?? 0);
                $taxAmount += (float) ($system['gst_cost'] ?? 0);
                $totalAmount += (float) ($system['total_inc_gst_cost'] ?? 0);
                $grantAmount += (float) ($system['gov_rebate'] ?? 0);

                foreach (($system['otherCostData'] ?? []) as $costRow) {
                    $amount = (float) ($costRow['cost'] ?? $costRow['amount'] ?? 0);
                    if ($amount >= 0) {
                        $extrasAmount += $amount;
                    } else {
                        $discountAmount += abs($amount);
                    }
                }

                foreach (($system['rebateCostData'] ?? []) as $rebateRow) {
                    $grantAmount += (float) ($rebateRow['rebate_amount'] ?? $rebateRow['amount'] ?? 0);
                }
            }
        }

        $netPayable = $totalAmount - $grantAmount - $discountAmount;
        if ($netPayable <= 0) {
            $netPayable = (float) ($primarySystem['pocket_cost'] ?? $primarySystem['charged_to_customer'] ?? $totalAmount);
        }

        $insert = [
            'lead_id'          => $leadId,
            'quotation_no'     => (string) ($leadInfo['quotation_no'] ?? ($leadId . '/01')),
            'version'          => (int) ($saleLead['quotation_version'] ?? 1),
            'title'            => 'Solar Quotation',
            'status'           => 'Draft',
            'customer_name'    => (string) ($leadInfo['customer_name'] ?? ''),
            'customer_email'   => $leadInfo['email'] ?? null,
            'customer_phone'   => $leadInfo['mobile_no'] ?? ($leadInfo['phone_no'] ?? null),
            'customer_address' => $leadInfo['customer_address'] ?? null,
            'system_type'      => $leadInfo['system_type'] ?? null,
            'system_size_kw'   => $systemSizeKw,
            'subtotal'         => $subtotal,
            'discount_amount'  => $discountAmount,
            'extras_amount'    => $extrasAmount,
            'tax_rate'         => 10,
            'tax_amount'       => $taxAmount,
            'total_amount'     => $totalAmount,
            'grant_amount'     => $grantAmount,
            'net_payable'      => max(0, $netPayable),
            'finance_available'=> 0,
            'valid_days'       => 30,
            'created_by'       => $sentBy,
            'created_at'       => date('Y-m-d H:i:s'),
        ];

        $this->db->table('quot_quotations')->insert($insert);

        return (int) $this->db->insertID();
    }

    protected function getSystemsSnapshot(int $leadId): array
    {
        $systems = $this->db->table('tbl_lead_system_detail')
            ->where('lead_id', $leadId)
            ->get()->getResultArray();

        foreach ($systems as &$sys) {
            $sys['products'] = $this->db->table('lead_product_detail')
                ->where('lead_id', $leadId)
                ->where('sid', $sys['sid'])
                ->get()->getResultArray();
        }
        unset($sys);

        return $systems;
    }

    protected function getCostsSnapshot(int $leadId): array
    {
        return $this->db->table('tbl_lead_cost_detail')
            ->where('lead_id', $leadId)
            ->get()->getResultArray();
    }

    protected function getRebatesSnapshot(int $leadId): array
    {
        return $this->db->table('tbl_lead_applied_rebate ar')
            ->select('ar.*, r.rebate_label')
            ->join('tbl_rebate_type r', 'r.id = ar.rebate_type', 'left')
            ->where('ar.lead_id', $leadId)
            ->get()->getResultArray();
    }
}
