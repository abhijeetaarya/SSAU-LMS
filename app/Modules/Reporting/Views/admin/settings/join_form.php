<?php $j = $join; ?>
<form id="offcanvas_form" action="<?= site_url('reporting/admin/settings/joins/save') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $j['id'] ?? '' ?>">
    <input type="hidden" name="source_id" value="<?= $source_id ?>">

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label oc-label">Target Table <span class="text-danger">*</span></label>
            <input type="text" name="target_table" class="form-control oc-input font-monospace" value="<?= esc($j['target_table'] ?? '') ?>" required
                   placeholder="e.g. vendor">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Database table to join</small>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Alias <span class="text-danger">*</span></label>
            <input type="text" name="target_alias" class="form-control oc-input font-monospace" value="<?= esc($j['target_alias'] ?? '') ?>" required maxlength="10"
                   placeholder="e.g. v">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <div class="col-md-4">
            <label class="form-label oc-label">Join Type <span class="text-danger">*</span></label>
            <select name="join_type" class="form-select oc-input" required>
                <option value="LEFT" <?= ($j['join_type'] ?? 'LEFT') === 'LEFT' ? 'selected' : '' ?>>LEFT JOIN</option>
                <option value="INNER" <?= ($j['join_type'] ?? '') === 'INNER' ? 'selected' : '' ?>>INNER JOIN</option>
                <option value="RIGHT" <?= ($j['join_type'] ?? '') === 'RIGHT' ? 'selected' : '' ?>>RIGHT JOIN</option>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Source Column <span class="text-danger">*</span></label>
            <input type="text" name="on_source_column" class="form-control oc-input font-monospace" value="<?= esc($j['on_source_column'] ?? '') ?>" required
                   placeholder="e.g. l.vendor_id">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Column from source table</small>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Target Column <span class="text-danger">*</span></label>
            <input type="text" name="on_target_column" class="form-control oc-input font-monospace" value="<?= esc($j['on_target_column'] ?? '') ?>" required
                   placeholder="e.g. v.id">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Column from joined table</small>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <div class="col-md-6">
            <label class="form-label oc-label">Label</label>
            <input type="text" name="label" class="form-control oc-input" value="<?= esc($j['label'] ?? '') ?>"
                   placeholder="e.g. Vendor Details">
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Description</label>
            <input type="text" name="description" class="form-control oc-input" value="<?= esc($j['description'] ?? '') ?>"
                   placeholder="Optional description">
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control oc-input" value="<?= (int) ($j['sort_order'] ?? 0) ?>" min="0">
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Status</label>
            <select name="is_active" class="form-select oc-input">
                <option value="1" <?= ($j['is_active'] ?? 1) == 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= ($j['is_active'] ?? 1) == 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
    </div>
</form>

<style>
.oc-label { font-size:.72rem; font-weight:600; color:#475467; margin-bottom:2px; letter-spacing:.2px; }
.oc-input { border-radius:8px; border-color:#e2e8f0; font-size:.84rem; padding:6px 10px; transition:border-color .15s, box-shadow .15s; }
.oc-input:focus { border-color:var(--bs-primary,#8c57ff); box-shadow:0 0 0 3px rgba(140,87,255,.08); }
.oc-hint { font-size:.68rem; color:var(--bs-secondary-color,#aba8b1); margin-top:2px; display:block; }
.oc-divider { border-color:#f0f0f0; margin:4px 0; }
[data-bs-theme=dark] .oc-label { color:var(--bs-secondary-color,#a8a4b8); }
[data-bs-theme=dark] .oc-input { background:var(--bs-body-bg,#28243d); border-color:var(--bs-border-color,#444267); color:var(--bs-body-color,#d5d0e5); }
[data-bs-theme=dark] .oc-divider { border-color:rgba(255,255,255,.06); }
</style>
