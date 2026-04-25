<?php $s = $source; ?>
<form id="offcanvas_form" action="<?= site_url('reporting/admin/settings/sources/save') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $s['id'] ?? '' ?>">

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label oc-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control oc-input" value="<?= esc($s['name'] ?? '') ?>" required
                   placeholder="e.g. leads">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Internal identifier (unique)</small>
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Label <span class="text-danger">*</span></label>
            <input type="text" name="label" class="form-control oc-input" value="<?= esc($s['label'] ?? '') ?>" required
                   placeholder="e.g. Customer Leads">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <div class="col-md-6">
            <label class="form-label oc-label">Table Name <span class="text-danger">*</span></label>
            <input type="text" name="table_name" class="form-control oc-input font-monospace" value="<?= esc($s['table_name'] ?? '') ?>" required
                   placeholder="e.g. leads">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Actual database table</small>
        </div>

        <div class="col-md-3">
            <label class="form-label oc-label">Alias <span class="text-danger">*</span></label>
            <input type="text" name="alias" class="form-control oc-input font-monospace" value="<?= esc($s['alias'] ?? '') ?>" required maxlength="10"
                   placeholder="e.g. l">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">SQL alias (max 10)</small>
        </div>

        <div class="col-md-3">
            <label class="form-label oc-label">Category</label>
            <input type="text" name="category" class="form-control oc-input" value="<?= esc($s['category'] ?? 'General') ?>"
                   placeholder="e.g. Core">
        </div>

        <div class="col-12">
            <label class="form-label oc-label">Description</label>
            <textarea name="description" class="form-control oc-input" rows="2" placeholder="What data does this source provide?"><?= esc($s['description'] ?? '') ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Status</label>
            <select name="is_active" class="form-select oc-input">
                <option value="1" <?= ($s['is_active'] ?? 1) == 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= ($s['is_active'] ?? 1) == 0 ? 'selected' : '' ?>>Inactive</option>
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
.form-check-input:checked { background-color:var(--bs-primary,#8c57ff); border-color:var(--bs-primary,#8c57ff); }
[data-bs-theme=dark] .oc-label { color:var(--bs-secondary-color,#a8a4b8); }
[data-bs-theme=dark] .oc-input { background:var(--bs-body-bg,#28243d); border-color:var(--bs-border-color,#444267); color:var(--bs-body-color,#d5d0e5); }
[data-bs-theme=dark] .oc-divider { border-color:rgba(255,255,255,.06); }
</style>
