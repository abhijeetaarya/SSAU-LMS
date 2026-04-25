<?php

namespace Modules\Complaint\Services;

use Modules\Complaint\Models\TicketModel;
use Modules\Complaint\Models\TicketFeedbackModel;
use Modules\Complaint\Models\TicketFileModel;

class TicketService
{
    protected TicketModel $ticketModel;
    protected TicketFeedbackModel $feedbackModel;
    protected SlaService $sla;

    public function __construct()
    {
        $this->ticketModel  = new TicketModel();
        $this->feedbackModel = new TicketFeedbackModel();
        $this->sla          = new SlaService();
    }

    /**
     * Create a new ticket.
     */
    public function create(array $data, int $userId, string $userGroup): int
    {
        $db = db_connect();

        // Generate ticket number
        $data['ticket_no']    = $this->ticketModel->generateTicketNo((int)$data['lead_id'], $data['type'] ?? 'Complaint');
        $data['added_by']     = $userId;
        $data['added_by_role'] = $userGroup;
        $data['added_on']     = date('Y-m-d H:i:s');

        // Default status = "New"
        if (empty($data['status_id'])) {
            $defaultStatus = $db->table('tbl_ticket_statuses')->where('is_default', 1)->get()->getRowArray();
            $data['status_id'] = $defaultStatus['id'] ?? 1;
        }

        // SLA deadlines
        $slaDeadlines = $this->sla->getDeadlines($data['priority'] ?? 'Normal');
        $data['sla_response_due']   = $slaDeadlines['response_due'];
        $data['sla_resolution_due'] = $slaDeadlines['resolution_due'];

        // JSON encode question answers
        if (isset($data['question_answers']) && is_array($data['question_answers'])) {
            $data['question_answers'] = json_encode($data['question_answers']);
        }

        $id = (int)$this->ticketModel->insert($data, true);

        if ($id > 0) {
            // Audit log
            $this->logActivity($id, 'created', null, null, null, $userId);

            // Lead remarks
            $db->table('tbl_lead_remarks')->insert([
                'lead_id'  => $data['lead_id'],
                'added_by' => $userId,
                'remarks'  => "Complaint ticket #{$data['ticket_no']} created — " . ($data['remarks'] ?? ''),
            ]);

            // Check recurring
            $recurring = $this->ticketModel->recurringCount((int)$data['lead_id']);
            if ($recurring >= 3) {
                $this->notifyRecurring((int)$data['lead_id'], $recurring);
            }

            // Notify if assigned
            if (!empty($data['assigned_to'])) {
                $this->notifyAssignment($id, (int)$data['assigned_to'], $userId);
            }
        }

        return $id;
    }

    /**
     * Update ticket fields.
     */
    public function update(int $ticketId, array $data, int $userId): bool
    {
        $old = $this->ticketModel->find($ticketId);
        if (!$old) return false;

        // Track field changes for audit
        $trackFields = ['priority', 'status_id', 'assigned_to', 'purpose_id', 'resolution_date', 'followup_date'];
        foreach ($trackFields as $f) {
            if (isset($data[$f]) && ($old[$f] ?? '') != ($data[$f] ?? '')) {
                $this->logActivity($ticketId, 'updated', $f, $old[$f] ?? '', $data[$f] ?? '', $userId);
            }
        }

        // If assignment changed, notify new assignee
        if (isset($data['assigned_to']) && (int)($data['assigned_to'] ?? 0) !== (int)($old['assigned_to'] ?? 0)) {
            if (!empty($data['assigned_to'])) {
                $this->notifyAssignment($ticketId, (int)$data['assigned_to'], $userId);

                // Set status to "Assigned" if still "New"
                $defaultStatus = db_connect()->table('tbl_ticket_statuses')->where('is_default', 1)->get()->getRowArray();
                if ((int)($old['status_id'] ?? 0) === (int)($defaultStatus['id'] ?? 0)) {
                    $assignedStatus = db_connect()->table('tbl_ticket_statuses')->where('name', 'Assigned')->get()->getRowArray();
                    if ($assignedStatus) {
                        $data['status_id'] = $assignedStatus['id'];
                    }
                }
            }
        }

        if (isset($data['question_answers']) && is_array($data['question_answers'])) {
            $data['question_answers'] = json_encode($data['question_answers']);
        }

        return $this->ticketModel->update($ticketId, $data);
    }

    /**
     * Add feedback/follow-up.
     */
    public function addFeedback(array $data, int $userId): int
    {
        $data['added_by'] = $userId;
        $data['added_on'] = date('Y-m-d H:i:s');

        $id = (int)$this->feedbackModel->insert($data, true);

        if ($id > 0 && !empty($data['t_id'])) {
            $ticket = $this->ticketModel->find($data['t_id']);

            // Update ticket status if provided
            if (!empty($data['status_id'])) {
                $this->ticketModel->update($data['t_id'], ['status_id' => $data['status_id']]);
                $this->logActivity((int)$data['t_id'], 'status_changed', 'status_id', $ticket['status_id'] ?? '', $data['status_id'], $userId);
            }

            // Update followup date
            if (!empty($data['followup_date'])) {
                $this->ticketModel->update($data['t_id'], ['followup_date' => $data['followup_date']]);
            }

            // Mark SLA responded if first feedback
            if ($ticket && empty($ticket['sla_responded_at'])) {
                $this->ticketModel->update($data['t_id'], ['sla_responded_at' => date('Y-m-d H:i:s')]);
            }

            $this->logActivity((int)$data['t_id'], 'feedback_added', null, null, $data['remarks'] ?? '', $userId);
        }

        return $id;
    }

    /**
     * Close ticket.
     */
    public function close(int $ticketId, int $userId, string $reason = ''): bool
    {
        $ticket = $this->ticketModel->find($ticketId);
        if (!$ticket) return false;

        $closedStatus = db_connect()->table('tbl_ticket_statuses')->where('is_closed', 1)->get()->getRowArray();

        $this->ticketModel->update($ticketId, [
            'status_id'    => $closedStatus['id'] ?? 6,
            'is_active'    => 0,
            'closing_date' => date('Y-m-d H:i:s'),
            'close_by'     => $userId,
            'close_reason' => $reason,
        ]);

        $this->logActivity($ticketId, 'closed', null, null, $reason, $userId);

        // Lead remark
        db_connect()->table('tbl_lead_remarks')->insert([
            'lead_id'  => $ticket['lead_id'],
            'added_by' => $userId,
            'remarks'  => "Complaint #{$ticket['ticket_no']} closed" . ($reason ? " — {$reason}" : ''),
        ]);

        return true;
    }

    /**
     * Reopen ticket.
     */
    public function reopen(int $ticketId, int $userId): bool
    {
        $ticket = $this->ticketModel->find($ticketId);
        if (!$ticket) return false;

        $reopenedStatus = db_connect()->table('tbl_ticket_statuses')->where('name', 'Reopened')->get()->getRowArray();

        $this->ticketModel->update($ticketId, [
            'status_id'    => $reopenedStatus['id'] ?? 7,
            'is_active'    => 1,
            'closing_date' => null,
            'close_by'     => null,
            'reopened_at'  => date('Y-m-d H:i:s'),
            'reopened_by'  => $userId,
        ]);

        $this->logActivity($ticketId, 'reopened', null, null, null, $userId);
        return true;
    }

    /**
     * Log activity for audit trail.
     */
    public function logActivity(int $ticketId, string $action, ?string $field, $old, $new, int $userId): void
    {
        db_connect()->table('tbl_ticket_activity_log')->insert([
            'ticket_id'  => $ticketId,
            'action'     => $action,
            'field_name' => $field,
            'old_value'  => $old !== null ? (string)$old : null,
            'new_value'  => $new !== null ? (string)$new : null,
            'user_id'    => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Notify assigned user.
     */
    protected function notifyAssignment(int $ticketId, int $assignedTo, int $assignedBy): void
    {
        try {
            $ticket = $this->ticketModel->ticketInfo($ticketId);
            if (!$ticket) return;

            $db = db_connect();
            $db->table('notifications')->insert([
                'user_id'    => $assignedTo,
                'type'       => 'complaint_assigned',
                'title'      => 'Complaint Assigned',
                'message'    => "Ticket #{$ticket['ticket_no']} for {$ticket['customer_name']} assigned to you",
                'ref_type'   => 'complaint',
                'ref_id'     => $ticketId,
                'created_on' => date('Y-m-d H:i:s'),
            ]);

            // Email notification
            $assigneeEmail = $db->table('auth_identities')
                ->where('user_id', $assignedTo)
                ->where('type', 'email_password')
                ->get()->getRowArray();

            if (!empty($assigneeEmail['secret'])) {
                $dataService = new \App\Services\MailDataService();
                $vars = $dataService->forLead((int)$ticket['lead_id']);

                (new \App\Services\MailService())->send([
                    'sync'          => true,
                    'template_code' => 'COMPLAINT_ASSIGNED',
                    'to'            => [$assigneeEmail['secret']],
                    'vars'          => array_merge($vars, [
                        'ticket' => [
                            'ticket_no' => $ticket['ticket_no'],
                            'priority'  => $ticket['priority'],
                            'remarks'   => $ticket['remarks'] ?? '',
                            'link'      => site_url("complaint/detail/{$ticketId}"),
                        ],
                    ]),
                    'lead_id' => $ticket['lead_id'],
                    'sent_by' => $assignedBy,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Complaint assignment notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Alert manager about recurring complaints.
     */
    protected function notifyRecurring(int $leadId, int $count): void
    {
        try {
            $db = db_connect();
            $managers = $db->query("
                SELECT u.id FROM users u
                JOIN auth_groups_users ag ON ag.user_id = u.id
                WHERE ag.group = 'manager'
            ")->getResultArray();

            foreach ($managers as $m) {
                $db->table('notifications')->insert([
                    'user_id'    => $m['id'],
                    'type'       => 'recurring_complaint',
                    'title'      => 'Recurring Complaint Alert',
                    'message'    => "Lead #{$leadId} has {$count} complaints in the last 90 days",
                    'ref_type'   => 'lead',
                    'ref_id'     => $leadId,
                    'created_on' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Recurring complaint notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Get all statuses for dropdowns.
     */
    public function getStatuses(): array
    {
        return db_connect()->table('tbl_ticket_statuses')
            ->where('status', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get purposes for dropdown.
     */
    public function getPurposes(): array
    {
        return db_connect()->table('tbl_complaints_purpose')
            ->where('status', 1)
            ->orderBy('purpose', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get sources for dropdown.
     */
    public function getSources(): array
    {
        return db_connect()->table('tbl_complaints_source')
            ->where('status', 1)
            ->orderBy('source', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get questions for a purpose.
     */
    public function getQuestions(int $purposeId): array
    {
        return db_connect()->table('tbl_purpose_question')
            ->where('pid', $purposeId)
            ->where('status', 1)
            ->get()->getResultArray();
    }

    /**
     * Get quick solutions for a purpose.
     */
    public function getQuickSolutions(int $purposeId): array
    {
        return db_connect()->table('tbl_quick_solution')
            ->where('pid', $purposeId)
            ->where('status', 1)
            ->get()->getResultArray();
    }
}
