<?php $l = $lead; ?>

<?php if (!empty($commissions)): ?>
<div class="table-responsive mb-3">
    <table class="table table-sm table-bordered" style="font-size:.78rem">
        <thead class="table-light"><tr><th>Amount</th><th>Date</th><th>Remarks</th></tr></thead>
        <tbody>
            <?php $total = 0; foreach ($commissions as $c): $total += (float)$c['paid_amount']; ?>
            <tr>
                <td>$<?= number_format((float)$c['paid_amount'], 2) ?></td>
                <td><?= !empty($c['payment_date']) ? date_display($c['payment_date']) : '' ?></td>
                <td><?= esc($c['remarks'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="table-primary"><td class="fw-bold">$<?= number_format($total, 2) ?></td><td colspan="2" class="fw-bold">Total Commission</td></tr>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($canEdit): ?>
<form id="commissionForm" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row g-2">
        <div class="col-md-3">
            <input type="number" name="paid_amount" class="form-control form-control-sm" placeholder="Amount" step="0.01" required>
        </div>
        <div class="col-md-3">
            <input type="date" name="payment_date" class="form-control form-control-sm">
        </div>
        <div class="col-md-4">
            <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Remarks">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fas fa-plus me-1"></i> Add</button>
        </div>
    </div>
</form>
<script>
$('#commissionForm').on('submit', function(e){
    e.preventDefault();
    $.post('<?= site_url("hp/salesform-api/commission-save") ?>', $(this).serialize()+'&lead_id='+<?= (int)$leadId ?>, function(res){
        if(res.error==='No'){ toastr.success(res.message); location.reload(); } else { toastr.error(res.message); }
    });
});
</script>
<?php endif; ?>
