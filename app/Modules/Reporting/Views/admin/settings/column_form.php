<?php $c = $column; ?>
<form id="offcanvas_form" action="<?= site_url('reporting/admin/settings/columns/save') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $c['id'] ?? '' ?>">
    <input type="hidden" name="source_id" value="<?= $source_id ?>">

    <div class="row g-3">
        <div class="col-12">
            <label class="form-label oc-label">Column Expression <span class="text-danger">*</span></label>
            <input type="text" name="column_name" class="form-control oc-input font-monospace" value="<?= esc($c['column_name'] ?? '') ?>" required
                   placeholder="e.g. l.first_name or CONCAT(u.first_name,' ',u.last_name)">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">SQL expression including table alias</small>
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Column Alias <span class="text-danger">*</span></label>
            <input type="text" name="column_alias" class="form-control oc-input font-monospace" value="<?= esc($c['column_alias'] ?? '') ?>" required
                   placeholder="e.g. first_name">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Unique identifier for this column</small>
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Label <span class="text-danger">*</span></label>
            <input type="text" name="label" class="form-control oc-input" value="<?= esc($c['label'] ?? '') ?>" required
                   placeholder="e.g. First Name">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-12">
            <label class="form-label oc-label">Description</label>
            <textarea name="description" class="form-control oc-input" rows="2" placeholder="Optional description"><?= esc($c['description'] ?? '') ?></textarea>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <div class="col-md-4">
            <label class="form-label oc-label">Data Type</label>
            <select name="data_type" class="form-select oc-input">
                <?php foreach (['string', 'integer', 'decimal', 'date', 'datetime', 'boolean'] as $t): ?>
                    <option value="<?= $t ?>" <?= ($c['data_type'] ?? 'string') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Format</label>
            <select name="format" class="form-select oc-input">
                <?php foreach (['text', 'number', 'currency', 'date', 'datetime', 'percentage', 'boolean'] as $f): ?>
                    <option value="<?= $f ?>" <?= ($c['format'] ?? 'text') === $f ? 'selected' : '' ?>><?= ucfirst($f) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Table Ref</label>
            <input type="text" name="table_ref" class="form-control oc-input font-monospace" value="<?= esc($c['table_ref'] ?? '') ?>"
                   placeholder="e.g. leads">
            <small class="oc-hint">Source table for join detection</small>
        </div>

        <div class="col-12">
            <label class="form-label oc-label">Filter Options</label>
            <textarea name="filter_options" class="form-control oc-input font-monospace" rows="2" placeholder='e.g. table.column or table.id:label_column'><?= esc($c['filter_options'] ?? '') ?></textarea>
            <small class="oc-hint">Options source for filter dropdowns</small>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <div class="col-12">
            <label class="form-label oc-label d-block mb-2">Capabilities</label>
            <div class="d-flex flex-wrap gap-3">
                <div class="form-check oc-check">
                    <input type="checkbox" name="is_filterable" value="1" class="form-check-input" id="chk_filter"
                        <?= ($c['is_filterable'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="chk_filter">Filterable</label>
                </div>
                <div class="form-check oc-check">
                    <input type="checkbox" name="is_sortable" value="1" class="form-check-input" id="chk_sort"
                        <?= ($c['is_sortable'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="chk_sort">Sortable</label>
                </div>
                <div class="form-check oc-check">
                    <input type="checkbox" name="is_groupable" value="1" class="form-check-input" id="chk_group"
                        <?= ($c['is_groupable'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="chk_group">Groupable</label>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control oc-input" value="<?= (int) ($c['sort_order'] ?? 0) ?>" min="0">
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Status</label>
            <select name="is_active" class="form-select oc-input">
                <option value="1" <?= ($c['is_active'] ?? 1) == 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= ($c['is_active'] ?? 1) == 0 ? 'selected' : '' ?>>Inactive</option>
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
.oc-check .form-check-label { font-size:.82rem; }
.form-check-input:checked { background-color:var(--bs-primary,#8c57ff); border-color:var(--bs-primary,#8c57ff); }
[data-bs-theme=dark] .oc-label { color:var(--bs-secondary-color,#a8a4b8); }
[data-bs-theme=dark] .oc-input { background:var(--bs-body-bg,#28243d); border-color:var(--bs-border-color,#444267); color:var(--bs-body-color,#d5d0e5); }
[data-bs-theme=dark] .oc-divider { border-color:rgba(255,255,255,.06); }
</style>
