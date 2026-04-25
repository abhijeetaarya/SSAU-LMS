<?php
$inv    = $invoice ?? [];
$isEdit = !empty($inv);
?>
<form id="hpInvoiceForm" autocomplete="off">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
    <input type="hidden" name="invoice_id" value="<?= (int)$inv['id'] ?>">
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Lead ID <span class="text-danger">*</span></label>
            <input type="number" name="lead_id" class="form-control form-control-sm" value="<?= (int)($inv['lead_id'] ?? '') ?>" required <?= $isEdit ? 'readonly' : '' ?>>
            <?php if ($isEdit && !empty($inv['customer_name'])): ?>
            <small class="text-muted"><?= esc($inv['customer_name']) ?></small>
            <?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label">Invoice Type <span class="text-danger">*</span></label>
            <select name="invoice_type" class="form-select form-select-sm" id="invoiceTypeSelect" required>
                <option value="">Select</option>
                <?php foreach ($invoiceTypes as $t): ?>
                <option value="<?= esc($t) ?>" <?= ($inv['invoice_type'] ?? '') === $t ? 'selected' : '' ?>><?= esc($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6" id="plumberField" style="display:<?= ($inv['invoice_type'] ?? '') === 'Plumber' ? 'block' : 'none' ?>">
            <label class="form-label">Plumber</label>
            <select name="plumber_id" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($plumbers as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (int)($inv['plumber_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6" id="electricianField" style="display:<?= ($inv['invoice_type'] ?? '') === 'Electrician' ? 'block' : 'none' ?>">
            <label class="form-label">Electrician</label>
            <select name="electrician_id" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($electricians as $e): ?>
                <option value="<?= (int)$e['id'] ?>" <?= (int)($inv['electrician_id'] ?? 0) === (int)$e['id'] ? 'selected' : '' ?>><?= esc($e['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label">Invoice No</label>
            <input type="text" name="invoice_no" class="form-control form-control-sm" value="<?= esc($inv['invoice_no'] ?? '') ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label">Amount (inc GST) <span class="text-danger">*</span></label>
            <input type="number" name="invoice_amount" class="form-control form-control-sm" value="<?= number_format((float)($inv['amount_inc_gst'] ?? 0), 2, '.', '') ?>" step="0.01" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">Invoice Date</label>
            <input type="date" name="invoice_date" class="form-control form-control-sm" value="<?= esc($inv['invoice_date'] ?? '') ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control form-control-sm" value="<?= esc($inv['due_date'] ?? '') ?>">
        </div>

        <div class="col-12">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" class="form-control form-control-sm" rows="2"><?= esc($inv['remarks'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update' : 'Save' ?></button>
    </div>
</form>

<script>
$('#invoiceTypeSelect').on('change', function() {
    const t = $(this).val();
    $('#plumberField').toggle(t === 'Plumber');
    $('#electricianField').toggle(t === 'Electrician');
});
</script>
