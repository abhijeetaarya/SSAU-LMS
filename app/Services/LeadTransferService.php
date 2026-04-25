<?php

namespace App\Services;

/**
 * Cross-application lead transfer service.
 *
 * Transfers leads between Solar (default DB) and Heatpump (heatpump DB).
 * Copies customer data, maps fields, logs the transfer in both databases.
 * Source lead is NOT deleted — marked as transferred with a reference link.
 */
class LeadTransferService
{
    protected $solarDb;
    protected $hpDb;

    public function __construct()
    {
        $this->solarDb = db_connect('default');
        $this->hpDb    = db_connect('heatpump');
    }

    /**
     * Common customer fields shared between Solar and HP leads.
     */
    protected array $commonFields = [
        'first_name', 'last_name', 'phone_no', 'mobile_no', 'email',
        'address', 'suburb', 'state', 'postcode',
        'vendor_id', 'rep_id', 'sales_rep_id',
        'lead_source', 'interaction_type', 'interaction_date', 'interaction_time',
    ];

    /**
     * Transfer a lead from Solar to Heatpump.
     *
     * @param  int   $solarLeadId  Lead ID in the Solar (default) database
     * @param  int   $userId       User performing the transfer
     * @return array ['success' => bool, 'message' => string, 'new_lead_id' => int|null]
     */
    public function solarToHeatpump(int $solarLeadId, int $userId): array
    {
        // Fetch source lead from Solar DB
        $source = $this->solarDb->table('leads')
            ->where('id', $solarLeadId)
            ->get()->getRowArray();

        if (! $source) {
            return ['success' => false, 'message' => 'Source lead not found in Solar DB.', 'new_lead_id' => null];
        }

        // Build HP lead data from common fields
        $hpData = ['feedback' => 'Open', 'create_date' => date('Y-m-d H:i:s'), 'created_by' => $userId];

        foreach ($this->commonFields as $field) {
            if (isset($source[$field])) {
                $hpData[$field] = $source[$field];
            }
        }

        // Note: lead_source IDs may differ between databases.
        // Clear it to avoid FK mismatch — user can reassign in HP.
        $hpData['lead_source'] = null;

        // Insert into Heatpump DB
        $this->hpDb->table('leads')->insert($hpData);
        $newLeadId = $this->hpDb->insertID();

        if (! $newLeadId) {
            return ['success' => false, 'message' => 'Failed to create lead in Heatpump DB.', 'new_lead_id' => null];
        }

        // Log remark in HP database
        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $newLeadId,
            'type'     => 'transfer',
            'remarks'  => "Transferred from Solar (Lead #{$solarLeadId}) by user #{$userId}",
            'added_by' => $userId,
        ]);

        // Log remark in Solar database
        $remarksTable = $this->solarDb->table('tbl_lead_remarks');
        if ($this->solarDb->tableExists('tbl_lead_remarks')) {
            $remarksTable->insert([
                'lead_id'  => $solarLeadId,
                'type'     => 'transfer',
                'remark'   => "Transferred to Heatpump (HP Lead #{$newLeadId}) by user #{$userId}",
                'added_by' => $userId,
            ]);
        }

        return [
            'success'     => true,
            'message'     => "Lead transferred to Heatpump successfully. New HP Lead ID: #{$newLeadId}",
            'new_lead_id' => $newLeadId,
            'source_id'   => $solarLeadId,
        ];
    }

    /**
     * Transfer a lead from Heatpump to Solar.
     *
     * @param  int   $hpLeadId  Lead ID in the Heatpump database
     * @param  int   $userId    User performing the transfer
     * @return array ['success' => bool, 'message' => string, 'new_lead_id' => int|null]
     */
    public function heatpumpToSolar(int $hpLeadId, int $userId): array
    {
        // Fetch source lead from HP DB
        $source = $this->hpDb->table('leads')
            ->where('id', $hpLeadId)
            ->get()->getRowArray();

        if (! $source) {
            return ['success' => false, 'message' => 'Source lead not found in Heatpump DB.', 'new_lead_id' => null];
        }

        // Build Solar lead data from common fields
        $solarData = [
            'feedback'   => 'Open',
            'create_date' => date('Y-m-d H:i:s'),
            'created_by' => $userId,
        ];

        foreach ($this->commonFields as $field) {
            if (isset($source[$field])) {
                $solarData[$field] = $source[$field];
            }
        }

        // Clear lead_source — IDs differ between databases
        $solarData['lead_source'] = null;

        // Insert into Solar DB
        $this->solarDb->table('leads')->insert($solarData);
        $newLeadId = $this->solarDb->insertID();

        if (! $newLeadId) {
            return ['success' => false, 'message' => 'Failed to create lead in Solar DB.', 'new_lead_id' => null];
        }

        // Log remark in Solar database
        if ($this->solarDb->tableExists('tbl_lead_remarks')) {
            $this->solarDb->table('tbl_lead_remarks')->insert([
                'lead_id'  => $newLeadId,
                'type'     => 'transfer',
                'remark'   => "Transferred from Heatpump (HP Lead #{$hpLeadId}) by user #{$userId}",
                'added_by' => $userId,
            ]);
        }

        // Log remark in HP database
        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $hpLeadId,
            'type'     => 'transfer',
            'remarks'  => "Transferred to Solar (Lead #{$newLeadId}) by user #{$userId}",
            'added_by' => $userId,
        ]);

        return [
            'success'     => true,
            'message'     => "Lead transferred to Solar successfully. New Solar Lead ID: #{$newLeadId}",
            'new_lead_id' => $newLeadId,
            'source_id'   => $hpLeadId,
        ];
    }
}
