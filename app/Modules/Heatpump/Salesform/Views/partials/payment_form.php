<?php
$p      = $payment ?? [];
$isEdit = !empty($p);
?>
<form id="paymentModalForm" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="lead_id" value="<?= (int)$leadId ?>">
    <?php if ($isEdit): ?>
    <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Payment Type <span class="text-danger">*</span></label>
            <select name="payment_type" class="form-select form-select-sm" required>
                <option value="">Select</option>
                <?php foreach ($paymentTypes as $pt): ?>
                <option value="<?= (int)$pt['id'] ?>" <?= (int)($p['payment_type'] ?? 0) === (int)$pt['id'] ? 'selected' : '' ?>><?= esc($pt['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($paymentMethods as $pm): ?>
                <option value="<?= (int)$pm['id'] ?>" <?= (int)($p['payment_method'] ?? 0) === (int)$pm['id'] ? 'selected' : '' ?>><?= esc($pm['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Amount <span class="text-danger">*</span></label>
            <input type="number" name="payment_amount" class="form-control form-control-sm" value="<?= number_format((float)($p['payment_amount'] ?? 0), 2, '.', '') ?>" step="0.01" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Fee</label>
            <input type="number" name="fee" class="form-control form-control-sm" value="<?= number_format((float)($p['fee'] ?? 0), 2, '.', '') ?>" step="0.01">
        </div>
        <div class="col-md-4">
            <label class="form-label">Date</label>
            <input type="date" name="payment_date" class="form-control form-control-sm" value="<?= esc($p['payment_date'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Reference No</label>
            <input type="text" name="reference_no" class="form-control form-control-sm" value="<?= esc($p['reference_no'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Remarks</label>
            <input type="text" name="remarks" class="form-control form-control-sm" value="<?= esc($p['remarks'] ?? '') ?>">
        </div>
    </div>

    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update' : 'Save' ?> Payment</button>
    </div>
</form>
