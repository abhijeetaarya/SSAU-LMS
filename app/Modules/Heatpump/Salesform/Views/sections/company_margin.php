<?php $m = $margin; ?>
<div class="row g-3">
    <div class="col-md-6">
        <h6 class="fw-bold mb-2" style="font-size:.82rem"><i class="fas fa-arrow-down text-success me-1"></i> Revenue</h6>
        <table class="table table-sm" style="font-size:.78rem">
            <tr><td>Customer Paid</td><td class="text-end fw-bold">$<?= number_format($m['customer_paid'], 2) ?></td></tr>
            <tr><td>Finance Received</td><td class="text-end fw-bold">$<?= number_format($m['finance_received'], 2) ?></td></tr>
            <tr><td>Rebate Received</td><td class="text-end fw-bold">$<?= number_format($m['rebate_received'], 2) ?></td></tr>
            <tr><td>STC Amount</td><td class="text-end fw-bold">$<?= number_format($m['stc_amount'], 2) ?></td></tr>
            <tr><td>VEEC Amount</td><td class="text-end fw-bold">$<?= number_format($m['veec_amount'], 2) ?></td></tr>
            <tr class="table-success"><td class="fw-bold">Total Revenue</td><td class="text-end fw-bold">$<?= number_format($m['total_revenue'], 2) ?></td></tr>
        </table>
    </div>
    <div class="col-md-6">
        <h6 class="fw-bold mb-2" style="font-size:.82rem"><i class="fas fa-arrow-up text-danger me-1"></i> Expenses</h6>
        <table class="table table-sm" style="font-size:.78rem">
            <tr><td>Product Cost</td><td class="text-end fw-bold">$<?= number_format($m['product_cost'], 2) ?></td></tr>
            <tr><td>Electrician</td><td class="text-end fw-bold">$<?= number_format($m['electrician_cost'], 2) ?></td></tr>
            <tr><td>Plumber</td><td class="text-end fw-bold">$<?= number_format($m['plumber_cost'], 2) ?></td></tr>
            <tr><td>Delivery</td><td class="text-end fw-bold">$<?= number_format($m['delivery_cost'], 2) ?></td></tr>
            <tr><td>Extras / Other</td><td class="text-end fw-bold">$<?= number_format($m['extras_cost'] + $m['other_cost'], 2) ?></td></tr>
            <tr><td>Sales Rep Commission</td><td class="text-end fw-bold">$<?= number_format($m['commission_paid'], 2) ?></td></tr>
            <tr class="table-danger"><td class="fw-bold">Total Expenses</td><td class="text-end fw-bold">$<?= number_format($m['total_expense'], 2) ?></td></tr>
        </table>
    </div>
    <div class="col-12">
        <div class="card <?= $m['margin'] >= 0 ? 'bg-label-success' : 'bg-label-danger' ?> text-center p-3">
            <div class="sf-field-label">Company Margin</div>
            <div class="fw-bold" style="font-size:1.3rem">$<?= number_format($m['margin'], 2) ?></div>
        </div>
    </div>
</div>
