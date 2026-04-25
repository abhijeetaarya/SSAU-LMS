<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class TicketFeedbackModel extends Model
{
    protected $table         = 'tbl_tickets_feedback';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        't_id', 'status_id', 'remarks', 'is_internal', 'closer_mail',
        'closer_remarks', 'followup_date', 'added_by', 'is_customer',
        'customer_name', 'added_on',
    ];
    protected $returnType = 'array';

    public function forTicket(int $ticketId): array
    {
        return $this->db->query("
            SELECT f.*, u.alias_name AS added_by_name,
                   ts.name AS status_name, ts.color AS status_color
            FROM tbl_tickets_feedback f
            LEFT JOIN users_list u ON u.id = f.added_by
            LEFT JOIN tbl_ticket_statuses ts ON ts.id = f.status_id
            WHERE f.t_id = ?
            ORDER BY f.id ASC
        ", [$ticketId])->getResultArray();
    }
}
