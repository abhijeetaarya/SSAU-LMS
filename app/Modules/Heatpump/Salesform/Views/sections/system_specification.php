<?php $l = $lead; ?>
<form class="sf-section-form" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="system_specification">
    <div class="row g-3">
        <div class="col-md-3">
            <label class="sf-field-label">Product</label>
            <?php if ($canEdit): ?>
            <select name="pid" class="form-select form-select-sm">
                <option value="">Select Product</option>
                <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['pid'] ?>" <?= (int)($l['pid'] ?? 0) === (int)$p['pid'] ? 'selected' : '' ?>><?= esc($p['product']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['product'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Brand</label>
            <?php if ($canEdit): ?>
            <select name="pbid" class="form-select form-select-sm">
                <option value="">Select Brand</option>
                <?php if (!empty($l['pbid'])): ?>
                <option value="<?= (int)$l['pbid'] ?>" selected><?= esc($l['brand'] ?? '') ?></option>
                <?php endif; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['brand'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Size</label>
            <?php if ($canEdit): ?>
            <select name="psid" class="form-select form-select-sm">
                <option value="">Select Size</option>
                <?php if (!empty($l['psid'])): ?>
                <option value="<?= (int)$l['psid'] ?>" selected><?= esc($l['size'] ?? '') ?></option>
                <?php endif; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['size'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="sf-field-label">Model</label>
            <?php if ($canEdit): ?>
            <select name="pmid" class="form-select form-select-sm">
                <option value="">Select Model</option>
                <?php if (!empty($l['pmid'])): ?>
                <option value="<?= (int)$l['pmid'] ?>" selected><?= esc($l['model'] ?? '') ?></option>
                <?php endif; ?>
            </select>
            <?php else: ?>
            <div class="sf-field-value"><?= esc($l['model'] ?? '-') ?></div>
            <?php endif; ?>
        </div>
        <div id="productDetailInfo" class="col-12"></div>
        <div class="col-md-2">
            <label class="sf-field-label">Quantity</label>
            <?php if ($canEdit): ?>
            <input type="number" name="quantity" class="form-control form-control-sm" value="<?= (int)($l['quantity'] ?? 1) ?>" min="1">
            <?php else: ?>
            <div class="sf-field-value"><?= (int)($l['quantity'] ?? 1) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="sf-field-label">Total Due (inc GST)</label>
            <?php if ($canEdit): ?>
            <input type="number" name="total_due" class="form-control form-control-sm" value="<?= number_format((float)($l['total_due'] ?? 0), 2, '.', '') ?>" step="0.01">
            <?php else: ?>
            <div class="sf-field-value">$<?= number_format((float)($l['total_due'] ?? 0), 2) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="sf-field-label">STC Amount</label>
            <?php if ($canEdit): ?>
            <input type="number" name="total_stc_amount" class="form-control form-control-sm" value="<?= number_format((float)($l['total_stc_amount'] ?? 0), 2, '.', '') ?>" step="0.01">
            <?php else: ?>
            <div class="sf-field-value">$<?= number_format((float)($l['total_stc_amount'] ?? 0), 2) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="sf-field-label">VEEC Amount</label>
            <?php if ($canEdit): ?>
            <input type="number" name="total_veec_amount" class="form-control form-control-sm" value="<?= number_format((float)($l['total_veec_amount'] ?? 0), 2, '.', '') ?>" step="0.01">
            <?php else: ?>
            <div class="sf-field-value">$<?= number_format((float)($l['total_veec_amount'] ?? 0), 2) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="sf-field-label">Solar VIC Rebate</label>
            <?php if ($canEdit): ?>
            <input type="number" name="solar_vic_rebate" class="form-control form-control-sm" value="<?= number_format((float)($l['solar_vic_rebate'] ?? 0), 2, '.', '') ?>" step="0.01">
            <?php else: ?>
            <div class="sf-field-value">$<?= number_format((float)($l['solar_vic_rebate'] ?? 0), 2) ?></div>
            <?php endif; ?>
        </div>
        <?php if (!empty($l['warranty_url']) || !empty($l['datasheet_url'])): ?>
        <div class="col-12">
            <?php if (!empty($l['warranty_url'])): ?>
            <a href="<?= esc($l['warranty_url']) ?>" target="_blank" class="btn btn-xs btn-outline-info me-2"><i class="fas fa-shield-alt me-1"></i>Warranty</a>
            <?php endif; ?>
            <?php if (!empty($l['datasheet_url'])): ?>
            <a href="<?= esc($l['datasheet_url']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary"><i class="fas fa-file-pdf me-1"></i>Datasheet</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($canEdit): ?>
    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save</button>
    </div>
    <?php endif; ?>
</form>
