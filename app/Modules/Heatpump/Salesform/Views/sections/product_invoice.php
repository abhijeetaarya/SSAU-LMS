<?php $l = $lead; ?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="fw-bold mb-0" style="font-size:.82rem">Invoices</h6>
</div>

<?php if (!empty($invoices)): ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered table-hover" style="font-size:.78rem">
        <thead class="table-light">
            <tr><th>Type</th><th>Invoice #</th><th>Amount (inc GST)</th><th>Date</th><th>Due Date</th><th>Status</th><th>Paid</th><th>Verified</th></tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $inv): ?>
            <tr>
                <td><?= esc($inv['invoice_type']) ?></td>
                <td><?= esc($inv['invoice_no'] ?? '') ?></td>
                <td>$<?= number_format((float)$inv['amount_inc_gst'], 2) ?></td>
                <td><?= !empty($inv['invoice_date']) ? date_display($inv['invoice_date']) : '' ?></td>
                <td><?= !empty($inv['due_date']) ? date_display($inv['due_date']) : '' ?></td>
                <td><span class="badge bg-label-<?= $inv['status'] === 'Paid' ? 'success' : ($inv['status'] === 'Overdue' ? 'danger' : 'warning') ?>"><?= esc($inv['status']) ?></span></td>
                <td>$<?= number_format((float)($inv['total_paid'] ?? 0), 2) ?></td>
                <td><?= (int)$inv['is_verified'] ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-clock text-muted"></i>' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="text-muted small">No invoices recorded.</div>
<?php endif; ?>
