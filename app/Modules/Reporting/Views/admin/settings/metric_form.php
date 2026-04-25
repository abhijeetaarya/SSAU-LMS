<?php $m = $metric; ?>
<form id="offcanvas_form" action="<?= site_url('reporting/admin/settings/metrics/save') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $m['id'] ?? '' ?>">
    <input type="hidden" name="source_id" value="<?= $source_id ?>">

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label oc-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control oc-input font-monospace" value="<?= esc($m['name'] ?? '') ?>" required
                   placeholder="e.g. COUNT(l.id)">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">SQL expression or internal name</small>
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Alias <span class="text-danger">*</span></label>
            <input type="text" name="alias" class="form-control oc-input font-monospace" value="<?= esc($m['alias'] ?? '') ?>" required
                   placeholder="e.g. total_leads">
            <div class="invalid-feedback"></div>
            <small class="oc-hint">Unique identifier</small>
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Label <span class="text-danger">*</span></label>
            <input type="text" name="label" class="form-control oc-input" value="<?= esc($m['label'] ?? '') ?>" required
                   placeholder="e.g. Total Leads">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label class="form-label oc-label">Metric Type <span class="text-danger">*</span></label>
            <select name="metric_type" class="form-select oc-input" id="sel_metric_type" required>
                <option value="aggregate" <?= ($m['metric_type'] ?? 'aggregate') === 'aggregate' ? 'selected' : '' ?>>Aggregate</option>
                <option value="conditional_count" <?= ($m['metric_type'] ?? '') === 'conditional_count' ? 'selected' : '' ?>>Conditional Count</option>
                <option value="formula" <?= ($m['metric_type'] ?? '') === 'formula' ? 'selected' : '' ?>>Formula</option>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label oc-label">Description</label>
            <textarea name="description" class="form-control oc-input" rows="2" placeholder="Optional description"><?= esc($m['description'] ?? '') ?></textarea>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <!-- Aggregate fields -->
        <div class="col-md-4 metric-field metric-aggregate">
            <label class="form-label oc-label">Aggregate Function</label>
            <select name="aggregate_fn" class="form-select oc-input">
                <?php foreach (['COUNT', 'SUM', 'AVG', 'MIN', 'MAX'] as $fn): ?>
                    <option value="<?= $fn ?>" <?= ($m['aggregate_fn'] ?? 'COUNT') === $fn ? 'selected' : '' ?>><?= $fn ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-8 metric-field metric-aggregate metric-conditional">
            <label class="form-label oc-label">Field</label>
            <input type="text" name="field" class="form-control oc-input font-monospace" value="<?= esc($m['field'] ?? '') ?>"
                   placeholder="e.g. l.id or *">
            <small class="oc-hint">SQL field/expression to aggregate</small>
        </div>

        <!-- Conditional count fields -->
        <div class="col-12 metric-field metric-conditional">
            <label class="form-label oc-label">Conditions (JSON)</label>
            <?php
                $condVal = '';
                if (!empty($m['conditions'])) {
                    $decoded = is_string($m['conditions']) ? json_decode($m['conditions'], true) : $m['conditions'];
                    $condVal = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                }
            ?>
            <textarea name="conditions" class="form-control oc-input font-monospace" rows="5"
                      placeholder='[{"field":"l.feedback","operator":"=","value":"Open","join":"AND"}]'><?= esc($condVal) ?></textarea>
            <small class="oc-hint">Array of conditions: <code>[{field, operator, value, join}]</code></small>
        </div>

        <!-- Formula field -->
        <div class="col-12 metric-field metric-formula">
            <label class="form-label oc-label">Formula</label>
            <input type="text" name="formula" class="form-control oc-input font-monospace" value="<?= esc($m['formula'] ?? '') ?>"
                   placeholder="e.g. (closed_leads / total_leads) * 100">
            <small class="oc-hint">Reference other metric aliases. Calculated after query.</small>
        </div>

        <div class="col-12"><hr class="oc-divider"></div>

        <div class="col-md-4">
            <label class="form-label oc-label">Format</label>
            <select name="format" class="form-select oc-input">
                <?php foreach (['number', 'currency', 'percentage'] as $f): ?>
                    <option value="<?= $f ?>" <?= ($m['format'] ?? 'number') === $f ? 'selected' : '' ?>><?= ucfirst($f) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control oc-input" value="<?= (int) ($m['sort_order'] ?? 0) ?>" min="0">
        </div>

        <div class="col-md-4">
            <label class="form-label oc-label">Status</label>
            <select name="is_active" class="form-select oc-input">
                <option value="1" <?= ($m['is_active'] ?? 1) == 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= ($m['is_active'] ?? 1) == 0 ? 'selected' : '' ?>>Inactive</option>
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

<script>
(function() {
    var $type = $('#sel_metric_type');

    function toggleFields() {
        var val = $type.val();
        $('.metric-field').hide();

        if (val === 'aggregate') {
            $('.metric-aggregate').show();
        } else if (val === 'conditional_count') {
            $('.metric-conditional').show();
        } else if (val === 'formula') {
            $('.metric-formula').show();
        }
    }

    $type.on('change', toggleFields);
    toggleFields();
})();
</script>
