<form id="widgetForm">
    <input type="hidden" name="id" value="<?= $widget['id'] ?? '' ?>">
    <input type="hidden" name="dashboard_id" value="<?= $dashboard_id ?? ($widget['dashboard_id'] ?? '') ?>">

    <div class="mb-3">
        <label class="form-label">Widget Type</label>
        <select name="widget_type" class="form-select" id="widgetTypeSelect">
            <option value="chart" <?= ($widget['widget_type'] ?? '') === 'chart' ? 'selected' : '' ?>>Chart</option>
            <option value="table" <?= ($widget['widget_type'] ?? '') === 'table' ? 'selected' : '' ?>>Table</option>
            <option value="kpi" <?= ($widget['widget_type'] ?? '') === 'kpi' ? 'selected' : '' ?>>KPI</option>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Report <span class="text-danger">*</span></label>
        <select name="report_id" class="form-select" required>
            <option value="">Select report...</option>
            <?php foreach ($reports as $r): ?>
                <option value="<?= $r['id'] ?>" <?= ((int)($widget['report_id'] ?? 0) === (int)$r['id']) ? 'selected' : '' ?>>
                    <?= esc($r['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Title (optional)</label>
        <input type="text" name="title" class="form-control" value="<?= esc($widget['title'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Width (Bootstrap columns 1-12)</label>
        <input type="number" name="width" class="form-control" min="1" max="12" value="<?= (int)($widget['width'] ?? 6) ?>">
    </div>

    <?php
        $widgetConfig = [];
        if (!empty($widget['config'])) {
            $widgetConfig = is_string($widget['config']) ? (json_decode($widget['config'], true) ?: []) : $widget['config'];
        }
    ?>

    <div id="kpiConfig" style="<?= ($widget['widget_type'] ?? '') === 'kpi' ? '' : 'display:none' ?>">
        <div class="mb-3">
            <label class="form-label">KPI Metric Alias</label>
            <input type="text" name="kpi_metric" class="form-control" value="<?= esc($widgetConfig['kpi_metric'] ?? '') ?>" placeholder="e.g. total_leads">
        </div>
        <div class="mb-3">
            <label class="form-label">KPI Label</label>
            <input type="text" name="kpi_label" class="form-control" value="<?= esc($widgetConfig['kpi_label'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Aggregation</label>
            <select name="kpi_aggregation" class="form-select">
                <option value="sum" <?= ($widgetConfig['kpi_aggregation'] ?? '') === 'sum' ? 'selected' : '' ?>>Sum</option>
                <option value="count" <?= ($widgetConfig['kpi_aggregation'] ?? '') === 'count' ? 'selected' : '' ?>>Count</option>
                <option value="avg" <?= ($widgetConfig['kpi_aggregation'] ?? '') === 'avg' ? 'selected' : '' ?>>Average</option>
                <option value="min" <?= ($widgetConfig['kpi_aggregation'] ?? '') === 'min' ? 'selected' : '' ?>>Min</option>
                <option value="max" <?= ($widgetConfig['kpi_aggregation'] ?? '') === 'max' ? 'selected' : '' ?>>Max</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Format</label>
            <select name="kpi_format" class="form-select">
                <option value="number" <?= ($widgetConfig['kpi_format'] ?? '') === 'number' ? 'selected' : '' ?>>Number</option>
                <option value="currency" <?= ($widgetConfig['kpi_format'] ?? '') === 'currency' ? 'selected' : '' ?>>Currency</option>
                <option value="percentage" <?= ($widgetConfig['kpi_format'] ?? '') === 'percentage' ? 'selected' : '' ?>>Percentage</option>
            </select>
        </div>
    </div>

    <div id="tableConfig" style="<?= ($widget['widget_type'] ?? '') === 'table' ? '' : 'display:none' ?>">
        <div class="mb-3">
            <label class="form-label">Row Limit</label>
            <input type="number" name="row_limit" class="form-control" min="1" max="100" value="<?= (int)($widgetConfig['row_limit'] ?? 10) ?>">
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Save Widget</button>
</form>

<script>
document.getElementById('widgetTypeSelect')?.addEventListener('change', function() {
    document.getElementById('kpiConfig').style.display = this.value === 'kpi' ? '' : 'none';
    document.getElementById('tableConfig').style.display = this.value === 'table' ? '' : 'none';
});

document.getElementById('widgetForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    const id = fd.get('id');
    const widgetType = fd.get('widget_type');

    const config = {};
    if (widgetType === 'kpi') {
        config.kpi_metric = fd.get('kpi_metric');
        config.kpi_label = fd.get('kpi_label');
        config.kpi_aggregation = fd.get('kpi_aggregation');
        config.kpi_format = fd.get('kpi_format');
    } else if (widgetType === 'table') {
        config.row_limit = parseInt(fd.get('row_limit')) || 10;
    }

    const payload = {
        dashboard_id: fd.get('dashboard_id'),
        report_id: fd.get('report_id'),
        widget_type: widgetType,
        title: fd.get('title'),
        width: parseInt(fd.get('width')) || 6,
        config: config,
    };

    const url = id
        ? '<?= site_url('reporting/dashboards/update-widget/') ?>' + id
        : '<?= site_url('reporting/dashboards/add-widget') ?>';

    const body = new FormData();
    body.append('payload', JSON.stringify(payload));
    body.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    fetch(url, {
        method: 'POST',
        body: body,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        if (data.error === 'No') {
            if (typeof AppOffcanvas !== 'undefined') AppOffcanvas.close();
        } else {
            alert(data.message || 'Error');
        }
    });
});
</script>
