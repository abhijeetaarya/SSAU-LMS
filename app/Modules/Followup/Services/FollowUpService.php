<?php

namespace Modules\Followup\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Events\Events;
use Modules\Followup\Models\FollowupModel;
use Modules\Leads\Services\LeadActivityLogger;

class FollowUpService
{
    protected ?LeadActivityLogger $activityLogger;

    public function __construct(
        protected FollowupModel $fu,
        protected BaseConnection $db,
        ?LeadActivityLogger $activityLogger = null
    ) {
        $this->activityLogger = $activityLogger
            ?? (function_exists('service') ? service('leadActivityLogger') : null);
    }

    public function save(array $payload, int $userId): int
    {
        $leadId = (int) ($payload['lead_id'] ?? 0);
        if ($leadId <= 0) {
            throw new \InvalidArgumentException('Invalid lead_id');
        }

        $status      		= trim((string) ($payload['follow_status'] ?? 'Open'));
        $isClose     		= ($status === 'Close');
        $now         		= date('Y-m-d H:i:s');
        $today       		= date('Y-m-d');
        $priority    		= (int) ($payload['priority'] ?? 2);
		$isReopen    		= ! empty($payload['reopen_mode']);
        $roleId      		= (int) ($payload['role_id'] ?? 0);

        foreach ([
			'contact_result',
            'next_action_date',
            'next_action_time',
            'output',
            'reason',
            'met_status',
            'remarks',
            'sales_rep_remarks',
            'appt_date',
            'appt_time',
            'follow_date',
            'follow_time',
        ] as $key) {
            if (array_key_exists($key, $payload) && $payload[$key] === '') {
                $payload[$key] = null;
            }
        }

        $nextActionDate = !empty($payload['next_action_date']) ? mysql_date($payload['next_action_date']) : null;
        $nextActionTime = !empty($payload['next_action_time']) ? mysql_time($payload['next_action_time']) : null;

        /**
         * Prevent close as sale if quotation/agreement not approved
         */
        if ($status === 'Close' && (string) ($payload['reason'] ?? '') === '15') {
            $saleLead = $this->db->table('tbl_sale_lead')
                ->select('quotation_approved, quotation_approved_date')
                ->where('lead_id', $leadId)
                ->get()
                ->getRowArray();

            $isApproved = isset($saleLead['quotation_approved'])
                && strtolower(trim((string) $saleLead['quotation_approved'])) === 'yes';

            if (! $isApproved) {
                throw new \RuntimeException('Quotation is not approved, so this lead cannot be closed as sale.');
            }
        }

        $this->db->transBegin();

        try {
            /**
             * Make old latest followup as not latest
             */
            $this->db->table('tbl_follow_up')
                ->where('lead_id', $leadId)
                ->where('is_latest', 1)
                ->update(['is_latest' => 0]);

            /**
             * Insert followup using new schema
             */
            $followData = [
                'lead_id'          => $leadId,
                'follow_status'    => $status,
				'contact_result'   => $payload['contact_result'] ?? null,
                'priority'         => $priority,
                'interaction_at'   => $now,
                'next_action_date' => $isClose ? null : $nextActionDate,
                'next_action_time' => $isClose ? null : $nextActionTime,
                'output'           => $payload['output'] ?? null,
                'reason'           => $payload['reason'] ?? null,
                'met_status'       => (string) ($payload['met_status'] ?? 'No'),
                'remarks'          => (string) ($payload['remarks'] ?? ''),
                'added_by'         => $userId,
                'added_on'         => $now,
                'is_latest'        => 1,
                'closed_on'        => $isClose ? $now : null,
                'closed_by'        => $isClose ? $userId : null,
            ];

            $this->fu->insert($followData);
            $followUpId = (int) $this->fu->getInsertID();

            if ($followUpId <= 0) {
                throw new \RuntimeException('Failed to save follow-up.');
            }

            /**
             * Default leads table update
             */
            $leadUpdate = [
                'feedback'         => $status,
                'interaction_date' => date('Y-m-d'),
                'interaction_time' => date('H:i:s'),
                'output'           => $payload['output'] ?? null,
                'reason'           => $payload['reason'] ?? null,
            ];

            /**
             * Appointment logic
             * old logic updated leads table only
             */
            if ($status === 'Appointment') {
               
                $leadUpdate['lead_appointment'] = 'Appointment';
                $leadUpdate['interaction_date'] = $nextActionDate;
                $leadUpdate['interaction_time'] = $nextActionTime;
            }

            /**
             * Close logic
             */
            elseif ($status === 'Close') {
                $reason = $payload['reason'] ?? null;
                $output = $payload['output'] ?? null;

                $leadUpdate['feedback'] = 'Close';
                $leadUpdate['output']   = $output;
                $leadUpdate['reason']   = $reason;

                /**
                 * Sale logic
                 */
                if ((string) $reason === '15') {
                    $saleLeadRow = $this->db->table('tbl_sale_lead')
                        ->select('quotation_approved, quotation_approved_date')
                        ->where('lead_id', $leadId)
                        ->get()
                        ->getRowArray();

                    $saleDate = $today;

                    if (
                        !empty($saleLeadRow['quotation_approved']) &&
                        strtolower(trim((string) $saleLeadRow['quotation_approved'])) === 'Yes' &&
                        !empty($saleLeadRow['quotation_approved_date'])
                    ) {
                        $saleDate = mysql_date($saleLeadRow['quotation_approved_date']);
                    }

                    $saleLeadData = [
                        'lead_id'   => $leadId,
                        'sale_date' => $saleDate,
                    ];

                    $saleExists = $this->db->table('tbl_sale_lead')
                        ->where('lead_id', $leadId)
                        ->countAllResults();

                    if ($saleExists) {
                        $this->db->table('tbl_sale_lead')
                            ->where('lead_id', $leadId)
                            ->update($saleLeadData);
                    } else {
                        $this->db->table('tbl_sale_lead')->insert($saleLeadData);
                    }

                    $this->db->table('tbl_lead_remarks')->insert([
                        'lead_id'  	=> $leadId,
                        'type'  	=> 'remarks_for_all',
                        'added_by' 	=> $userId,
                        'remarks'  	=> (string) ($payload['remarks'] ?? ''),
                    ]);
                } else {
                    /**
                     * closer notification for non-admin/non-superadmin
                     * pass role_id from controller/session in payload
                     */
                    $roleId = (int) ($payload['role_id'] ?? 0);

                    // Closer notification for non-admin users when output != 1 (Interested)
                    if (! in_array($roleId, [1, 2], true) && (string)($output ?? '') !== '1') {
                        $this->db->table('tbl_closer_notification')->insert([
                            'lead_id'     => $leadId,
                            'closed_by'   => $userId,
                            'closer_date' => $today,
                            'followup_id' => $followUpId,
                        ]);
                    }
                }

                /**
                 * DNC logic
                 */
                if ((string) $reason === '31') {
                    $leadInfo = $this->db->table('leads')
                        ->where('id', $leadId)
                        ->get()
                        ->getRowArray();

                    if ($leadInfo) {
                        $dncExists = $this->db->table('tbl_dnc')
                            ->where('lead_id', $leadId)
                            ->countAllResults();

                        if (! $dncExists) {
                            $this->db->table('tbl_dnc')->insert([
                                'lead_id'     => $leadId,
                                'first_name'  => $leadInfo['first_name'] ?? '',
                                'last_name'   => $leadInfo['last_name'] ?? '',
                                'address'     => $leadInfo['address'] ?? '',
                                'suburb'      => $leadInfo['suburb'] ?? '',
                                'state'       => $leadInfo['state'] ?? '',
                                'postcode'    => $leadInfo['postcode'] ?? '',
                                'phone_no'    => $leadInfo['phone_no'] ?? '',
                                'mobile_no'   => $leadInfo['mobile_no'] ?? '',
                                'vendor_id'   => $leadInfo['vendor_id'] ?? null,
                                'create_date' => $today,
                                'status'      => 'Y',
                            ]);
                        }
                    }
                }
            }

            /**
             * Reminder logic
             * old code updated follow_date/follow_time in leads table
             */
            elseif ($status === 'Follow up') {
               
                $leadUpdate['interaction_date'] = $nextActionDate;
                $leadUpdate['interaction_time'] = $nextActionTime;
            }

            /**
             * Update lead row
             */
            $this->db->table('leads')
                ->where('id', $leadId)
                ->update($leadUpdate);

            /**
             * Sales rep remarks
             */
            if (!empty($payload['sales_rep_remarks'])) {
                $this->db->table('tbl_sales_rep_remarks')->insert([
                    'lead_id'      => $leadId,
                    'user_id'      => $userId,
                    'date'         => $now,
                    'sales_remark' => (string) $payload['sales_rep_remarks'],
                ]);
            }

            /**
             * Activity log
             */
            if ($this->activityLogger) {
				
                $meta = [
                    'followup_id'    => $followUpId,
                    'follow_status'  => $status,
                    'priority'       => $priority,
                    'met_status'     => $payload['met_status'] ?? 'No',
                    'interaction_at' => $now,
                    'next_action'    => (!$isClose && ($nextActionDate || $nextActionTime))
                        ? trim(($nextActionDate ?? '') . ' ' . ($nextActionTime ?? ''))
                        : null,
                    'next_action_at' => (!$isClose && ($nextActionDate || $nextActionTime))
                        ? trim(($nextActionDate ?? '') . ' ' . ($nextActionTime ?? ''))
                        : null,
                    'output'         => $payload['output'] ?? null,
                    'reason'         => $payload['reason'] ?? null,
                    'source'         => 'staff_action',
                ];

                if (!empty($payload['remarks'])) {
                    $meta['remarks'] = mb_substr((string) $payload['remarks'], 0, 250);
                }

                try {
                    Events::trigger('lead.activity', [[
                        'lead_id'  => $leadId,
                        'module'   => 'follow_up',
                        'action'   => $isClose ? 'closed' : ($isReopen ? 'reopened' : 'created'),
                        'meta'     => $meta,
                        'actor_type' => 'staff',
                        'actor_id'   => $userId,
                        'performed_role' => session('group_name') ?? session('user_group') ?? null,
                    ]]);
                } catch (\Throwable $e) {
                    // ignore logger failure
                }
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Failed to save follow-up.');
            }

            $this->db->transCommit();
            return $followUpId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
