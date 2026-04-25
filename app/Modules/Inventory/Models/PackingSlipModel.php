<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class PackingSlipModel extends Model
{
    protected $table         = 'tbl_stock_packing_slips';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'lead_id', 'packed_by', 'received_by',
        'packed_by_sign', 'received_by_sign',
        'packed_by_sign_date', 'received_by_sign_date',
        'form_data', 'status', 'pdf_url',
        'generated_at', 'generated_by', 'updated_at',
    ];
    protected $useTimestamps = false;

    /**
     * Get or create packing slip data for a lead.
     */
    public function getOrCreate(int $leadId): array
    {
        $existing = $this->where('lead_id', $leadId)->first();
        if ($existing) {
            if (! empty($existing['form_data']) && is_string($existing['form_data'])) {
                $existing['form_data'] = json_decode($existing['form_data'], true) ?? [];
            }
            return $existing;
        }

        $this->insert(['lead_id' => $leadId]);
        return $this->where('lead_id', $leadId)->first();
    }

    /**
     * Get full packing slip context for rendering.
     */
    public function getPackingSlipContext(int $leadId): array
    {
        $db = $this->db;

        // Customer info
        $customer = $db->table('leads l')
            ->select('
                l.id, l.ref_no, l.first_name, l.last_name, l.phone_no,
                l.mobile_no, l.address, l.email,
                sl.sale_date, sl.scheduled_install_date, sl.scheduled_install_time,
                sl.roof_type, sl.status
            ')
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        // Installer info
        $installer = $db->table('tbl_installer_data id')
            ->select('ifl.name AS installer_name, ifl.email AS installer_email, id.installer_id')
            ->join('tbl_installer_field ifl', 'ifl.id = id.installer_id', 'left')
            ->where('id.lead_id', $leadId)
            ->get()->getRowArray();

        // Packing slip data
        $slipData = $this->getOrCreate($leadId);

        // Existing packing slip file count (for slip numbering)
        $fileCount = (int) $db->table('tbl_leads_files')
            ->where('lead_id', $leadId)
            ->where('doc_type', 38)
            ->countAllResults();

        // Supporting files from packing slip files table
        $files = $db->table('tbl_stock_packing_slip_files')
            ->where('lead_id', $leadId)
            ->orderBy('uploaded_on', 'DESC')
            ->get()->getResultArray();

        // Products grouped by slip_generated
        $assignmentModel = new StockAssignmentModel();
        $products = $assignmentModel->getAssignedDataGrouped($leadId);

        return [
            'customer'    => $customer,
            'installer'   => $installer,
            'slipData'    => $slipData,
            'slipNumber'  => $fileCount + 1,
            'files'       => $files,
            'newProducts' => $products['new'],
            'genProducts' => $products['generated'],
        ];
    }

    /**
     * Save form data as JSON.
     */
    public function saveFormData(int $leadId, array $data): bool
    {
        $existing = $this->where('lead_id', $leadId)->first();

        $record = [
            'lead_id'    => $leadId,
            'form_data'  => json_encode($data),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            return $this->update($existing['id'], $record);
        }

        return (bool) $this->insert($record);
    }

    /**
     * Save signature URL.
     */
    public function saveSignature(int $leadId, string $type, string $url, string $name): bool
    {
        $existing = $this->where('lead_id', $leadId)->first();

        $data = ['lead_id' => $leadId, 'updated_at' => date('Y-m-d H:i:s')];

        if ($type === 'packed_by') {
            $data['packed_by']           = $name;
            $data['packed_by_sign']      = $url;
            $data['packed_by_sign_date'] = date('Y-m-d H:i:s');
        } else {
            $data['received_by']           = $name;
            $data['received_by_sign']      = $url;
            $data['received_by_sign_date'] = date('Y-m-d H:i:s');
        }

        if ($existing) {
            return $this->update($existing['id'], $data);
        }

        return (bool) $this->insert($data);
    }

    /**
     * Clean up temp data after packing slip generation.
     */
    public function cleanupAfterGeneration(int $leadId): void
    {
        $this->where('lead_id', $leadId)->delete();

        $this->db->table('tbl_stock_packing_slip_files')
            ->where('lead_id', $leadId)
            ->delete();
    }
}
