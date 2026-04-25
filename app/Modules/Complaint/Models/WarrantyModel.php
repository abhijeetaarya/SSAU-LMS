<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class WarrantyModel extends Model
{
    protected $table         = 'tbl_warranty_applied';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'tid', 'lead_id', 'warranty_applied_date', 'warranty_approved_date',
        'product_have_issue', 'faulty_product_serial_no', 'new_product_serial_no',
        'warranty_claim_ref_no', 'replaced_on', 'faulty_product_picked_on',
        'replacement_deliver_address', 'warranty_status', 'added_by', 'added_on',
    ];
    protected $returnType = 'array';

    /**
     * Full warranty info with ticket, lead, product details.
     */
    public function warrantyInfo(int $id): ?array
    {
        $row = $this->db->query("
            SELECT w.*, t.ticket_no, t.priority, t.remarks AS ticket_remarks,
                   t.purpose_id, p.purpose AS purpose_name,
                   l.first_name, l.last_name, l.email, l.phone_no, l.mobile_no,
                   l.address, l.suburb, l.state, l.postcode, l.sales_rep_id,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                   sr.alias_name AS sales_rep,
                   sl.sale_date, sl.install_date,
                   ws.name AS warranty_status_name
            FROM tbl_warranty_applied w
            JOIN tbl_tickets t ON t.id = w.tid
            JOIN leads l ON l.id = w.lead_id
            LEFT JOIN tbl_complaints_purpose p ON p.id = t.purpose_id
            LEFT JOIN users_list sr ON sr.id = l.sales_rep_id
            LEFT JOIN tbl_sale_lead sl ON sl.lead_id = w.lead_id
            LEFT JOIN tbl_complaint_warranty_status ws ON ws.id = w.warranty_status
            WHERE w.id = ?
        ", [$id])->getRowArray();

        if ($row) {
            // Products
            $row['products'] = $this->db->query("
                SELECT lpd.*, pm.model AS model_name, pb.brand AS brand_name,
                       pp.product AS product_type, pb.manufacturer_url, pb.manufacturer_contact_no
                FROM lead_product_detail lpd
                LEFT JOIN tbl_product_model pm ON pm.id = lpd.pmid
                LEFT JOIN tbl_product_brand pb ON pb.id = pm.pbid
                LEFT JOIN tbl_product pp ON pp.id = lpd.pid
                WHERE lpd.lead_id = ?
            ", [$row['lead_id']])->getResultArray();

            // Invoices
            $row['invoices'] = $this->db->query("
                SELECT i.*, u.alias_name AS added_by_name
                FROM tbl_complaint_warranty_invoice i
                LEFT JOIN users_list u ON u.id = i.added_by
                WHERE i.wid = ?
                ORDER BY i.id DESC
            ", [$id])->getResultArray();

            // Documents
            $row['documents'] = $this->db->query("
                SELECT f.*, dc.name AS doc_type_name, u.alias_name AS uploaded_by_name
                FROM tbl_complaint_warranty_files f
                LEFT JOIN tbl_complaint_warranty_doccat dc ON dc.id = f.doc_type
                LEFT JOIN users_list u ON u.id = f.uploaded_by
                WHERE f.wid = ? AND f.status = 1
                ORDER BY f.id DESC
            ", [$id])->getResultArray();
        }

        return $row;
    }

    /**
     * Create warranty from ticket.
     */
    public function createFromTicket(int $ticketId, int $leadId, int $userId): int
    {
        return (int)$this->insert([
            'tid'      => $ticketId,
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'added_on' => date('Y-m-d H:i:s'),
        ], true);
    }

    /**
     * Get warranty statuses for dropdown.
     */
    public function getStatuses(): array
    {
        return $this->db->table('tbl_complaint_warranty_status')
            ->where('status', 1)
            ->orderBy('id')
            ->get()->getResultArray();
    }

    /**
     * Get document categories for dropdown.
     */
    public function getDocCategories(): array
    {
        return $this->db->table('tbl_complaint_warranty_doccat')
            ->where('status', 1)
            ->orderBy('id')
            ->get()->getResultArray();
    }
}
