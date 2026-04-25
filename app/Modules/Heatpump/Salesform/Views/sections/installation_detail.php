<?php $l = $lead; ?>
<form class="sf-section-form" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="installation_detail">
    <div class="row g-3">
        <div class="col-md-3">
            <label class="sf-field-label">Case Status</label>
            <?php if ($canEdit): ?>
            <select name="case_status" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($caseStatuses as $cs): ?>
                <option value="<?= (int)$cs['id'] ?>" <?= (int)($l['case_status'] ?? 0) === (int)$cs['id'] ? 'selected' : '' ?>><?= esc($cs['case_status']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['case_status_name'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Approved by Customer</label>
            <?php if ($canEdit): ?>
            <select name="approved_by_customer" class="form-select form-select-sm">
                <option value="">Select</option>
                <option value="Yes" <?= ($l['approved_by_customer'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes</option>
                <option value="No" <?= ($l['approved_by_customer'] ?? '') === 'No' ? 'selected' : '' ?>>No</option>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['approved_by_customer'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Approved On</label>
            <?php if ($canEdit): ?>
            <input type="date" name="approved_on" class="form-control form-control-sm" value="<?= esc($l['approved_on'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= !empty($l['approved_on']) ? date_display($l['approved_on']) : '-' ?></div>
            <?php endif; ?>
        </div>

        <div class="col-12"><hr class="my-1"><h6 class="fw-bold" style="font-size:.8rem"><i class="fas fa-wrench me-1"></i> Plumber</h6></div>

        <div class="col-md-3">
            <label class="sf-field-label">Plumber</label>
            <?php if ($canEdit): ?>
            <select name="plumber" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($plumbers as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (int)($l['plumber'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['plumber_name'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Scheduled Date</label>
            <?php if ($canEdit): ?>
            <input type="date" name="plumber_scheduled_date" class="form-control form-control-sm" value="<?= esc($l['plumber_scheduled_date'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= !empty($l['plumber_scheduled_date']) ? date_display($l['plumber_scheduled_date']) : '-' ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Install Date</label>
            <?php if ($canEdit): ?>
            <input type="date" name="plumber_install_date" class="form-control form-control-sm" value="<?= esc($l['plumber_install_date'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= !empty($l['plumber_install_date']) ? date_display($l['plumber_install_date']) : '-' ?></div>
            <?php endif; ?>
        </div>

        <div class="col-12"><hr class="my-1"><h6 class="fw-bold" style="font-size:.8rem"><i class="fas fa-bolt me-1"></i> Electrician</h6></div>

        <div class="col-md-3">
            <label class="sf-field-label">Electrician</label>
            <?php if ($canEdit): ?>
            <select name="electrician" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($electricians as $e): ?>
                <option value="<?= (int)$e['id'] ?>" <?= (int)($l['electrician'] ?? 0) === (int)$e['id'] ? 'selected' : '' ?>><?= esc($e['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['electrician_name'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Scheduled Date</label>
            <?php if ($canEdit): ?>
            <input type="date" name="electrician_scheduled_date" class="form-control form-control-sm" value="<?= esc($l['electrician_scheduled_date'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= !empty($l['electrician_scheduled_date']) ? date_display($l['electrician_scheduled_date']) : '-' ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Install Date</label>
            <?php if ($canEdit): ?>
            <input type="date" name="electrician_install_date" class="form-control form-control-sm" value="<?= esc($l['electrician_install_date'] ?? '') ?>">
            <?php else: ?>
            <div class="sf-field-value"><?= !empty($l['electrician_install_date']) ? date_display($l['electrician_install_date']) : '-' ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($canEdit): ?>
    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save</button>
    </div>
    <?php endif; ?>
</form>
