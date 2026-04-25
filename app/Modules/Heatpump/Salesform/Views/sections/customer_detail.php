<?php $l = $lead; ?>
<form class="sf-section-form" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="customer_detail">
    <div class="row g-3">
        <div class="col-md-3">
            <label class="sf-field-label">First Name</label>
            <?php if ($canEdit): ?>
            <input type="text" name="first_name" class="form-control form-control-sm" value="<?= esc($l['first_name'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['first_name'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Last Name</label>
            <?php if ($canEdit): ?>
            <input type="text" name="last_name" class="form-control form-control-sm" value="<?= esc($l['last_name'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['last_name'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Phone</label>
            <?php if ($canEdit): ?>
            <input type="text" name="phone_no" class="form-control form-control-sm" value="<?= esc($l['phone_no'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><a href="tel:<?= esc($l['phone_no'] ?? '') ?>"><?= esc($l['phone_no'] ?? '-') ?></a></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Mobile</label>
            <?php if ($canEdit): ?>
            <input type="text" name="mobile_no" class="form-control form-control-sm" value="<?= esc($l['mobile_no'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['mobile_no'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="sf-field-label">Email</label>
            <?php if ($canEdit): ?>
            <input type="email" name="email" class="form-control form-control-sm" value="<?= esc($l['email'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['email'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="sf-field-label">Address</label>
            <?php if ($canEdit): ?>
            <input type="text" name="address" class="form-control form-control-sm" value="<?= esc($l['address'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= esc(implode(', ', array_filter([$l['address'] ?? '', $l['suburb'] ?? '', $l['state'] ?? '', $l['postcode'] ?? '']))) ?: '-' ?></div>
            <?php endif; ?>
        </div>
        <?php if ($canEdit): ?>
        <div class="col-md-3">
            <label class="sf-field-label">Suburb</label>
            <input type="text" name="suburb" class="form-control form-control-sm" value="<?= esc($l['suburb'] ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">State</label>
            <select name="state" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($states as $s): ?>
                <option value="<?= esc($s['id']) ?>" <?= ($l['state'] ?? '') === $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Postcode</label>
            <input type="text" name="postcode" class="form-control form-control-sm" value="<?= esc($l['postcode'] ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Lead Source</label>
            <select name="lead_source" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($leadSources as $ls): ?>
                <option value="<?= (int)$ls['id'] ?>" <?= (int)($l['lead_source'] ?? 0) === (int)$ls['id'] ? 'selected' : '' ?>><?= esc($ls['source']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-3">
            <label class="sf-field-label">Vendor</label>
            <div class="sf-field-value"><?= esc($l['vendor_name'] ?? '-') ?></div>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Agent</label>
            <div class="sf-field-value"><?= esc($l['rep_id_name'] ?? '-') ?></div>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Sales Rep</label>
            <div class="sf-field-value"><?= esc($l['sales_rep_id_name'] ?? '-') ?></div>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Created</label>
            <div class="sf-field-value"><?= !empty($l['create_date']) ? date_display($l['create_date']) : '-' ?></div>
        </div>
    </div>
    <?php if ($canEdit): ?>
    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save</button>
    </div>
    <?php endif; ?>
</form>
