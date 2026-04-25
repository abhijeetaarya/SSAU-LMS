<?php
$l   = $lead;
$ps  = $paymentSummary;
$due = (float)($l['total_due'] ?? 0);
$extrasTotal   = array_sum(array_column(array_filter($extras, fn($e) => $e['is_chargeable'] === 'Yes'), 'extra_amount'));
$discountTotal = array_sum(array_column($discounts, 'discount_amount'));
$totalPayable  = $due + $extrasTotal - $discountTotal - (float)($l['financed_amt'] ?? 0);
$balance       = $totalPayable - $ps['customer_paid'];
?>

<!-- Summary cards -->
<div class="row g-2 mb-3">
    <div class="col-md-2">
        <div class="card bg-label-primary text-center p-2">
            <div class="sf-field-label">Total Due</div>
            <div class="fw-bold">$<?= number_format($due, 2) ?></div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-label-success text-center p-2">
            <div class="sf-field-label">Customer Paid</div>
            <div class="fw-bold">$<?= number_format($ps['customer_paid'], 2) ?></div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-label-info text-center p-2">
            <div class="sf-field-label">Finance Received</div>
            <div class="fw-bold">$<?= number_format($ps['finance_received'], 2) ?></div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-label-warning text-center p-2">
            <div class="sf-field-label">Rebate Received</div>
            <div class="fw-bold">$<?= number_format($ps['rebate_received'], 2) ?></div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-label-<?= $balance > 0 ? 'danger' : 'success' ?> text-center p-2">
            <div class="sf-field-label">Balance</div>
            <div class="fw-bold">$<?= number_format($balance, 2) ?></div>
        </div>
    </div>
</div>

<!-- Finance info -->
<div class="row g-3 mb-3">
    <div class="col-md-3">
        <label class="sf-field-label">Finance Applied</label>
        <div class="sf-field-value"><?= esc($l['finance_applied'] ?? '-') ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">Financed Amount</label>
        <div class="sf-field-value">$<?= number_format((float)($l['financed_amt'] ?? 0), 2) ?></div>
    </div>
</div>

<!-- Payment records -->
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="fw-bold mb-0" style="font-size:.82rem">Payment Records</h6>
    <?php if ($canEdit): ?>
    <button class="btn btn-xs btn-primary" id="btnAddPayment"><i class="fas fa-plus me-1"></i> Add Payment</button>
    <?php endif; ?>
</div>

<?php if (!empty($payments)): ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered table-hover" style="font-size:.78rem">
        <thead class="table-light">
            <tr><th>Type</th><th>Amount</th><th>Fee</th><th>Method</th><th>Date</th><th>Reference</th></tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td><?= esc($p['payment_type_name'] ?? '') ?></td>
                <td>$<?= number_format((float)$p['payment_amount'], 2) ?></td>
                <td>$<?= number_format((float)$p['fee'], 2) ?></td>
                <td><?= esc($p['payment_method_name'] ?? '') ?></td>
                <td><?= !empty($p['payment_date']) ? date_display($p['payment_date']) : '' ?></td>
                <td><?= esc($p['reference_no'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="text-muted small">No payment records yet.</div>
<?php endif; ?>

<!-- Extras -->
<?php if (!empty($extras)): ?>
<h6 class="fw-bold mt-3 mb-2" style="font-size:.82rem">Extras</h6>
<div class="table-responsive">
    <table class="table table-sm table-bordered" style="font-size:.78rem">
        <thead class="table-light"><tr><th>Type</th><th>Amount</th><th>Chargeable</th></tr></thead>
        <tbody>
            <?php foreach ($extras as $e): ?>
            <tr><td><?= esc($e['extra_type'] ?? '') ?></td><td>$<?= number_format((float)$e['extra_amount'], 2) ?></td><td><?= esc($e['is_chargeable']) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Discounts -->
<?php if (!empty($discounts)): ?>
<h6 class="fw-bold mt-3 mb-2" style="font-size:.82rem">Discounts</h6>
<div class="table-responsive">
    <table class="table table-sm table-bordered" style="font-size:.78rem">
        <thead class="table-light"><tr><th>Amount</th><th>Reason</th></tr></thead>
        <tbody>
            <?php foreach ($discounts as $d): ?>
            <tr><td>$<?= number_format((float)$d['discount_amount'], 2) ?></td><td><?= esc($d['discount_reason'] ?? '') ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
