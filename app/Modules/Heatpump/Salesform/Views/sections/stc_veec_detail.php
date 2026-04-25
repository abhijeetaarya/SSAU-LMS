<?php $l = $lead; ?>
<div class="row g-3">
    <div class="col-md-3">
        <label class="sf-field-label">STC Amount</label>
        <div class="sf-field-value">$<?= number_format((float)($l['total_stc_amount'] ?? 0), 2) ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">VEEC Amount</label>
        <div class="sf-field-value">$<?= number_format((float)($l['total_veec_amount'] ?? 0), 2) ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">Solar VIC Rebate</label>
        <div class="sf-field-value">$<?= number_format((float)($l['solar_vic_rebate'] ?? 0), 2) ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">Rebate Applied</label>
        <div class="sf-field-value"><?= esc($l['rebate_applied'] ?? '-') ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">Rebate Expiry</label>
        <div class="sf-field-value"><?= !empty($l['rebate_expiry_date']) ? date_display($l['rebate_expiry_date']) : '-' ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">Solar VIC ID</label>
        <div class="sf-field-value"><?= esc($l['solar_vic_id'] ?? '-') ?></div>
    </div>
    <div class="col-md-3">
        <label class="sf-field-label">Date Uploaded</label>
        <div class="sf-field-value"><?= !empty($l['date_uploaded']) ? date_display($l['date_uploaded']) : '-' ?></div>
    </div>
</div>
