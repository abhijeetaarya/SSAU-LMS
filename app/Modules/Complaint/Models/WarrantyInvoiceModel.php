<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class WarrantyInvoiceModel extends Model
{
    protected $table         = 'tbl_complaint_warranty_invoice';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'wid', 'invoice_no', 'invoice_amount', 'gst_amount', 'total_amount',
        'invoice_date', 'email_send', 'email_send_on', 'email_send_by',
        'added_by', 'added_on',
    ];
    protected $returnType = 'array';

    /**
     * Full invoice with warranty + product details.
     */
    public function invoiceInfo(int $id): ?array
    {
        return $this->db->query("
            SELECT i.*, w.lead_id, w.tid, w.product_have_issue, w.faulty_product_serial_no,
                   w.warranty_claim_ref_no,
                   t.ticket_no,
                   l.first_name, l.last_name, l.address, l.suburb, l.state, l.postcode,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name
            FROM tbl_complaint_warranty_invoice i
            JOIN tbl_warranty_applied w ON w.id = i.wid
            JOIN tbl_tickets t ON t.id = w.tid
            JOIN leads l ON l.id = w.lead_id
            WHERE i.id = ?
        ", [$id])->getRowArray();
    }
}
