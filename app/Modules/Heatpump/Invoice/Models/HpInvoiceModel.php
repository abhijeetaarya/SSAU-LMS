<?php

namespace Modules\Heatpump\Invoice\Models;

use Modules\Heatpump\Core\Models\HpBaseModel;

class HpInvoiceModel extends HpBaseModel
{
    protected $table      = 'tbl_invoice';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'lead_id', 'invoice_type', 'plumber_id', 'electrician_id',
        'invoice_no', 'invoice_amount', 'gst_amount', 'amount_inc_gst',
        'invoice_date', 'due_date', 'status', 'is_verified',
        'verified_by', 'verified_at', 'file_path', 'remarks', 'added_by',
    ];

    /**
     * Invoice list with lead info and payment totals — for DataTable.
     */
    public function invoiceQuery(array $filters = [])
    {
        $builder = $this->db->table('tbl_invoice i')
            ->select('i.*,
                CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name,
                l.ref_no, l.phone_no, l.suburb, l.state,
                hp.name AS plumber_name,
                he.name AS electrician_name,
                COALESCE(ip.total_paid, 0) AS total_paid', false)
            ->join('leads l', 'l.id = i.lead_id', 'left')
            ->join('tbl_heatpump_users hp', 'hp.id = i.plumber_id', 'left')
            ->join('tbl_heatpump_users he', 'he.id = i.electrician_id', 'left')
            ->join(
                '(SELECT iid, SUM(paid_amount) AS total_paid FROM tbl_invoice_payment GROUP BY iid) ip',
                'ip.iid = i.id', 'left'
            );

        // Apply filters
        if (! empty($filters['invoice_type'])) {
            $builder->where('i.invoice_type', $filters['invoice_type']);
        }
        if (! empty($filters['status'])) {
            $builder->where('i.status', $filters['status']);
        }
        if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
            $builder->where('i.is_verified', (int) $filters['is_verified']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('i.invoice_date >=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('i.invoice_date <=', $filters['date_to']);
        }

        return $builder;
    }

    /**
     * Summary totals grouped by invoice type.
     */
    public function summaryTotals(): array
    {
        return $this->db->table('tbl_invoice')
            ->select("
                invoice_type,
                COUNT(*) AS total_count,
                SUM(amount_inc_gst) AS total_amount,
                SUM(CASE WHEN status = 'Paid' THEN amount_inc_gst ELSE 0 END) AS total_paid_amount,
                SUM(CASE WHEN status != 'Paid' THEN amount_inc_gst ELSE 0 END) AS total_balance
            ", false)
            ->groupBy('invoice_type')
            ->get()->getResultArray();
    }

    /**
     * Single invoice with all details.
     */
    public function invoiceDetail(int $id): ?array
    {
        $invoice = $this->db->table('tbl_invoice i')
            ->select('i.*,
                CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name,
                l.ref_no, l.phone_no, l.email,
                hp.name AS plumber_name,
                he.name AS electrician_name')
            ->join('leads l', 'l.id = i.lead_id', 'left')
            ->join('tbl_heatpump_users hp', 'hp.id = i.plumber_id', 'left')
            ->join('tbl_heatpump_users he', 'he.id = i.electrician_id', 'left')
            ->where('i.id', $id)
            ->get()->getRowArray();

        return $invoice;
    }

    /**
     * Payment records for an invoice.
     */
    public function paymentList(int $invoiceId): array
    {
        return $this->db->table('tbl_invoice_payment')
            ->where('iid', $invoiceId)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Recalculate invoice status based on payments.
     */
    public function recalcStatus(int $invoiceId): void
    {
        $invoice = $this->find($invoiceId);
        if (! $invoice) return;

        $totalPaid = (float) ($this->db->table('tbl_invoice_payment')
            ->selectSum('paid_amount')
            ->where('iid', $invoiceId)
            ->get()->getRowArray()['paid_amount'] ?? 0);

        $totalAmount = (float) ($invoice['amount_inc_gst'] ?? 0);

        if ($totalPaid >= $totalAmount && $totalAmount > 0) {
            $status = 'Paid';
        } elseif ($totalPaid > 0) {
            $status = 'Partial paid';
        } elseif (! empty($invoice['due_date']) && $invoice['due_date'] < date('Y-m-d')) {
            $status = 'Overdue';
        } else {
            $status = 'New';
        }

        $this->update($invoiceId, ['status' => $status]);
    }

    /**
     * Plumbers list from HP users.
     */
    public function plumbers(): array
    {
        return $this->db->table('tbl_heatpump_users')
            ->where(['user_type' => 'plumber', 'status' => 1])
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Electricians list from HP users.
     */
    public function electricians(): array
    {
        return $this->db->table('tbl_heatpump_users')
            ->where(['user_type' => 'electrician', 'status' => 1])
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }
}
