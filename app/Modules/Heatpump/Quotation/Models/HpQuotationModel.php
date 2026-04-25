<?php

namespace Modules\Heatpump\Quotation\Models;

use Modules\Heatpump\Core\Models\HpBaseModel;

class HpQuotationModel extends HpBaseModel
{
    protected $table      = 'leads';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /**
     * Quotation data for a lead — product, pricing, customer info.
     */
    public function quotation_data(int $leadId): ?array
    {
        $lead = $this->db->table('leads l')
            ->select('l.*,
                cs.case_status AS case_status_name,
                pd.product, pd.brand, pd.size, pd.model,
                pd.warranty_url, pd.datasheet_url,
                pd.residential_gas_rate, pd.residential_electric_rate,
                pd.commercial_gas_rate, pd.commercial_electric_rate,
                pd.residential_gas_stc, pd.residential_gas_veec,
                pd.residential_electric_stc, pd.residential_electric_veec')
            ->join('tbl_case_status cs', 'cs.id = l.case_status', 'left')
            ->join('product_detail pd', 'pd.pid = l.pid AND pd.brand_id = l.pbid AND pd.size_id = l.psid AND pd.model_id = l.pmid', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (! $lead) return null;

        // Vendor name from primary DB
        $vendorId = (int) ($lead['vendor_id'] ?? 0);
        $lead['vendor_name'] = '';
        if ($vendorId > 0) {
            $vendor = $this->primaryDb()->table('vendor')
                ->select('name, logo, address, phone, email, abn, website')
                ->where('id', $vendorId)
                ->get()->getRowArray();
            if ($vendor) {
                $lead = array_merge($lead, array_combine(
                    array_map(fn($k) => 'vendor_' . $k, array_keys($vendor)),
                    array_values($vendor)
                ));
            }
        }

        return $lead;
    }

    /**
     * Decrypt an encrypted lead ID for public URLs.
     */
    public function decryptLeadId(string $encrypted): ?int
    {
        $encrypter = \Config\Services::encrypter();
        try {
            $decrypted = $encrypter->decrypt(hex2bin($encrypted));
            $id = (int) $decrypted;
            return $id > 0 ? $id : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Encrypt a lead ID for public URLs.
     */
    public function encryptLeadId(int $leadId): string
    {
        $encrypter = \Config\Services::encrypter();
        return bin2hex($encrypter->encrypt((string) $leadId));
    }
}
