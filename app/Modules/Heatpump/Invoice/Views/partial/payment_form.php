<?php $inv = $invoice ?? []; ?>

<div class="mb-3">
    <div class="row g-2">
        <div class="col-md-4">
            <div class="card bg-label-primary text-center p-2">
                <div style="font-size:.7rem;font-weight:600">Invoice Total</div>
                <div class="fw-bold">$<?= number_format((float)($inv['amount_inc_gst'] ?? 0), 2) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-label-success text-center p-2">
                <div style="font-size:.7rem;font-weight:600">Total Paid</div>
                <?php $totalPaid = array_sum(array_column($payments, 'paid_amount')); ?>
                <div class="fw-bold">$<?= number_format($totalPaid, 2) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <?php $balance = (float)($inv['amount_inc_gst'] ?? 0) - $totalPaid; ?>
            <div class="card bg-label-<?= $balance > 0 ? 'danger' : 'success' ?> text-center p-2">
                <div style="font-size:.7rem;font-weight:600">Balance</div>
                <div class="fw-bold">$<?= number_format($balance, 2) ?></div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($payments)): ?>
<h6 class="fw-bold mb-2" style="font-size:.82rem">Payment History</h6>
<div class="table-responsive mb-3">
    <table class="table table-sm table-bordered" style="font-size:.78rem">
        <thead class="table-light"><tr><th>Amount</th><th>Date</th><th>Method</th><th>Reference</th><th>By</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td>$<?= number_format((float)$p['paid_amount'], 2) ?></td>
                <td><?= !empty($p['payment_date']) ? date_display($p['payment_date']) : '' ?></td>
                <td><?= esc($p['payment_method'] ?? '') ?></td>
                <td><?= esc($p['reference_no'] ?? '') ?></td>
                <td><?= esc($p['added_by_name'] ?? '') ?></td>
                <td>
                    <?php if (auth()->user()->can('heatpump.invoice.manage')): ?>
                    <button class="btn btn-xs btn-outline-danger delete-payment" data-id="<?= (int)$p['id'] ?>" data-invoice="<?= (int)$inv['id'] ?>"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if (auth()->user()->can('heatpump.invoice.manage')): ?>
<h6 class="fw-bold mb-2" style="font-size:.82rem">Record Payment</h6>
<form id="hpPaymentForm" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="invoice_id" value="<?= (int)($inv['id'] ?? 0) ?>">
    <div class="row g-2">
        <div class="col-md-3">
            <input type="number" name="paid_amount" class="form-control form-control-sm" placeholder="Amount" step="0.01" required>
        </div>
        <div class="col-md-3">
            <input type="date" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-3">
            <input type="text" name="payment_method" class="form-control form-control-sm" placeholder="Method">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fas fa-plus me-1"></i> Record</button>
        </div>
    </div>
</form>
<?php endif; ?>

<script>
$('.delete-payment').on('click', function() {
    if (!confirm('Delete this payment?')) return;
    $.post('<?= site_url("hp/invoice/delete-payment") ?>', {
        payment_id: $(this).data('id'),
        invoice_id: $(this).data('invoice'),
    }, function(res) {
        if (res.error === 'No') location.reload();
        else toastr.error(res.message);
    });
});
</script>
