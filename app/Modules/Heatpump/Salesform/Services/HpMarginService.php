<?php

namespace Modules\Heatpump\Salesform\Services;

/**
 * Calculates company margin for a heatpump lead.
 *
 * Revenue = Customer paid + Finance received + Rebate received + STC amount + VEEC amount
 * Expenses = Product cost (invoices) + Sales rep commission
 * Margin = Revenue - Expenses
 */
class HpMarginService
{
    protected $hpDb;

    public function __construct()
    {
        $this->hpDb = db_connect('heatpump');
    }

    /**
     * Calculate full margin breakdown for a lead.
     */
    public function calculate(int $leadId): array
    {
        // Lead financial fields
        $lead = $this->hpDb->table('leads')
            ->select('total_due, solar_vic_rebate, financed_amt, finance_applied,
                      total_stc_amount, total_veec_amount')
            ->where('id', $leadId)
            ->get()->getRowArray();

        if (! $lead) {
            return $this->emptyResult();
        }

        // Payment totals
        $payments = $this->hpDb->table('tbl_heatpump_payment')
            ->select("
                SUM(IF(payment_type IN (1,2,5), payment_amount, 0)) AS customer_paid,
                SUM(IF(payment_type = 3, payment_amount, 0)) AS finance_received,
                SUM(IF(payment_type = 4, payment_amount, 0)) AS rebate_received
            ", false)
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        // Invoice totals by type
        $invoices = $this->hpDb->table('tbl_invoice')
            ->select("
                SUM(IF(invoice_type = 'Product', amount_inc_gst, 0)) AS product_cost,
                SUM(IF(invoice_type = 'Electrician', amount_inc_gst, 0)) AS electrician_cost,
                SUM(IF(invoice_type = 'Plumber', amount_inc_gst, 0)) AS plumber_cost,
                SUM(IF(invoice_type = 'Delivery', amount_inc_gst, 0)) AS delivery_cost,
                SUM(IF(invoice_type = 'Extras', amount_inc_gst, 0)) AS extras_cost,
                SUM(IF(invoice_type = 'Other', amount_inc_gst, 0)) AS other_cost,
                SUM(amount_inc_gst) AS total_invoice_cost
            ", false)
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        // Extras (chargeable only)
        $extras = $this->hpDb->table('tbl_heatpump_post_extras_detail')
            ->selectSum('extra_amount')
            ->where(['lead_id' => $leadId, 'is_chargeable' => 'Yes'])
            ->get()->getRowArray();

        // Discounts
        $discounts = $this->hpDb->table('tbl_heatpump_post_discount_detail')
            ->selectSum('discount_amount')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        // Commission
        $commission = $this->hpDb->table('tbl_sales_rep_payment')
            ->selectSum('paid_amount')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        $customerPaid    = (float) ($payments['customer_paid'] ?? 0);
        $financeReceived = (float) ($payments['finance_received'] ?? 0);
        $rebateReceived  = (float) ($payments['rebate_received'] ?? 0);
        $stcAmount       = (float) ($lead['total_stc_amount'] ?? 0);
        $veecAmount      = (float) ($lead['total_veec_amount'] ?? 0);
        $extraAmount     = (float) ($extras['extra_amount'] ?? 0);
        $discountAmount  = (float) ($discounts['discount_amount'] ?? 0);
        $commissionPaid  = (float) ($commission['paid_amount'] ?? 0);
        $totalInvoice    = (float) ($invoices['total_invoice_cost'] ?? 0);

        $totalRevenue = $customerPaid + $financeReceived + $rebateReceived + $stcAmount + $veecAmount;
        $totalExpense = $totalInvoice + $commissionPaid;
        $margin       = $totalRevenue - $totalExpense;

        return [
            'total_due'        => (float) ($lead['total_due'] ?? 0),
            'extras'           => $extraAmount,
            'discounts'        => $discountAmount,
            'customer_paid'    => $customerPaid,
            'finance_received' => $financeReceived,
            'rebate_received'  => $rebateReceived,
            'stc_amount'       => $stcAmount,
            'veec_amount'      => $veecAmount,
            'total_revenue'    => $totalRevenue,
            'product_cost'     => (float) ($invoices['product_cost'] ?? 0),
            'electrician_cost' => (float) ($invoices['electrician_cost'] ?? 0),
            'plumber_cost'     => (float) ($invoices['plumber_cost'] ?? 0),
            'delivery_cost'    => (float) ($invoices['delivery_cost'] ?? 0),
            'extras_cost'      => (float) ($invoices['extras_cost'] ?? 0),
            'other_cost'       => (float) ($invoices['other_cost'] ?? 0),
            'total_invoice'    => $totalInvoice,
            'commission_paid'  => $commissionPaid,
            'total_expense'    => $totalExpense,
            'margin'           => $margin,
        ];
    }

    protected function emptyResult(): array
    {
        return array_fill_keys([
            'total_due', 'extras', 'discounts',
            'customer_paid', 'finance_received', 'rebate_received',
            'stc_amount', 'veec_amount', 'total_revenue',
            'product_cost', 'electrician_cost', 'plumber_cost',
            'delivery_cost', 'extras_cost', 'other_cost',
            'total_invoice', 'commission_paid', 'total_expense', 'margin',
        ], 0);
    }
}
