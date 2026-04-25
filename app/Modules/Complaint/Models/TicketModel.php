<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class TicketModel extends Model
{
    protected $table         = 'tbl_tickets';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'lead_id', 'ticket_no', 'type', 'source_id', 'purpose_id', 'priority',
        'status_id', 'call_attended_by', 'owner', 'assigned_to', 'assigned_role',
        'remarks', 'question_answers', 'resolution_date', 'followup_date',
        'sla_response_due', 'sla_resolution_due', 'sla_responded_at', 'sla_breached',
        'tags', 'is_active', 'closing_date', 'close_by', 'close_reason',
        'reopened_at', 'reopened_by', 'added_by', 'added_by_role', 'added_on',
    ];
    protected $returnType = 'array';

    /**
     * Generate ticket number: SS260404/123/01 or SR260404/123/01
     */
    public function generateTicketNo(int $leadId, string $type = 'Complaint'): string
    {
        $count = $this->where('lead_id', $leadId)->countAllResults();
        $prefix = ($type === 'Complaint') ? 'SS' : 'SR';
        return $prefix . date('dmy') . '/' . $leadId . '/' . sprintf('%02d', $count + 1);
    }

    /**
     * Full ticket info with joins.
     */
    public function ticketInfo(int $id): ?array
    {
        return $this->db->query("
            SELECT t.*,
                   l.first_name, l.last_name, l.email, l.phone_no, l.mobile_no,
                   l.address, l.suburb, l.state, l.postcode, l.sales_rep_id,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                   sr.alias_name AS sales_rep,
                   src.source AS source_name,
                   p.purpose AS purpose_name,
                   ts.name AS status_name, ts.color AS status_color, ts.is_closed,
                   au.alias_name AS added_by_name,
                   asn.alias_name AS assigned_to_name,
                   sl.sale_date
            FROM tbl_tickets t
            LEFT JOIN leads l ON l.id = t.lead_id
            LEFT JOIN users_list sr ON sr.id = l.sales_rep_id
            LEFT JOIN tbl_complaints_source src ON src.id = t.source_id
            LEFT JOIN tbl_complaints_purpose p ON p.id = t.purpose_id
            LEFT JOIN tbl_ticket_statuses ts ON ts.id = t.status_id
            LEFT JOIN users_list au ON au.id = t.added_by
            LEFT JOIN users_list asn ON asn.id = t.assigned_to
            LEFT JOIN tbl_sale_lead sl ON sl.lead_id = t.lead_id
            WHERE t.id = ?
        ", [$id])->getRowArray();
    }

    /**
     * List tickets with filters for index page.
     */
    public function filteredList(array $filters = []): array
    {
        $builder = $this->db->table('tbl_tickets t')
            ->select("t.*, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email,
                      CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                      src.source AS source_name, p.purpose AS purpose_name,
                      ts.name AS status_name, ts.color AS status_color, ts.is_closed,
                      au.alias_name AS added_by_name, asn.alias_name AS assigned_to_name,
                      sr.alias_name AS sales_rep,
                      (SELECT COUNT(*) FROM tbl_tickets_feedback WHERE t_id = t.id) AS feedback_count,
                      (SELECT COUNT(*) FROM tbl_tickets_files WHERE tid = t.id) AS file_count")
            ->join('leads l', 'l.id = t.lead_id')
            ->join('tbl_complaints_source src', 'src.id = t.source_id', 'LEFT')
            ->join('tbl_complaints_purpose p', 'p.id = t.purpose_id', 'LEFT')
            ->join('tbl_ticket_statuses ts', 'ts.id = t.status_id', 'LEFT')
            ->join('users_list au', 'au.id = t.added_by', 'LEFT')
            ->join('users_list asn', 'asn.id = t.assigned_to', 'LEFT')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'LEFT');

        // Status filter
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'open') {
                $builder->where('ts.is_closed', 0);
            } elseif ($filters['status'] === 'closed') {
                $builder->where('ts.is_closed', 1);
            } elseif (is_numeric($filters['status'])) {
                $builder->where('t.status_id', (int)$filters['status']);
            }
        }

        if (!empty($filters['priority'])) {
            $builder->where('t.priority', $filters['priority']);
        }

        if (!empty($filters['purpose_id'])) {
            $builder->where('t.purpose_id', (int)$filters['purpose_id']);
        }

        if (!empty($filters['assigned_to'])) {
            $builder->where('t.assigned_to', (int)$filters['assigned_to']);
        }

        if (!empty($filters['search'])) {
            $q = $filters['search'];
            $builder->groupStart()
                ->like('l.first_name', $q)
                ->orLike('l.last_name', $q)
                ->orLike('l.phone_no', $q)
                ->orLike('l.mobile_no', $q)
                ->orLike('t.ticket_no', $q)
                ->orLike('l.email', $q)
                ->groupEnd();
        }

        // Salesrep visibility
        if (!empty($filters['sales_rep_id'])) {
            $builder->where('l.sales_rep_id', (int)$filters['sales_rep_id']);
        }

        if (!empty($filters['sla_breached'])) {
            $builder->where('t.sla_breached', 1);
        }

        return $builder->orderBy('t.id', 'DESC')->get()->getResultArray();
    }

    /**
     * Dashboard stats.
     */
    public function dashboardStats(?int $salesRepId = null): array
    {
        $where = $salesRepId ? "AND l.sales_rep_id = {$salesRepId}" : '';

        return $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(IF(ts.is_closed = 0, 1, 0)) AS open_count,
                SUM(IF(ts.is_closed = 1, 1, 0)) AS closed_count,
                SUM(IF(t.priority = 'Critical', 1, 0)) AS critical,
                SUM(IF(t.priority = 'High', 1, 0)) AS high,
                SUM(IF(t.priority = 'Medium', 1, 0)) AS medium,
                SUM(IF(t.priority = 'Normal', 1, 0)) AS normal,
                SUM(IF(t.sla_breached = 1 AND ts.is_closed = 0, 1, 0)) AS sla_breached,
                AVG(IF(ts.is_closed = 1, TIMESTAMPDIFF(HOUR, t.added_on, t.closing_date), NULL)) AS avg_resolution_hours
            FROM tbl_tickets t
            LEFT JOIN tbl_ticket_statuses ts ON ts.id = t.status_id
            LEFT JOIN leads l ON l.id = t.lead_id
            WHERE 1=1 {$where}
        ")->getRowArray();
    }

    /**
     * Monthly trend for chart.
     */
    public function monthlyTrend(int $months = 12): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(added_on, '%Y-%m') AS month,
                   COUNT(*) AS total,
                   SUM(IF(ts.is_closed = 1, 1, 0)) AS resolved
            FROM tbl_tickets t
            LEFT JOIN tbl_ticket_statuses ts ON ts.id = t.status_id
            WHERE t.added_on >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(added_on, '%Y-%m')
            ORDER BY month ASC
        ", [$months])->getResultArray();
    }

    /**
     * Check recurring complaints for a lead.
     */
    public function recurringCount(int $leadId, int $days = 90): int
    {
        return $this->where('lead_id', $leadId)
            ->where('added_on >=', date('Y-m-d', strtotime("-{$days} days")))
            ->countAllResults();
    }
}
