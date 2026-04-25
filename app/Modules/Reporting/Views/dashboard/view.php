<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><?= esc($dashboard['name']) ?></h4>
            <?php if (!empty($dashboard['description'])): ?>
                <small class="text-muted"><?= esc($dashboard['description']) ?></small>
            <?php endif; ?>
        </div>
        <div>
            <button class="btn btn-sm btn-outline-primary" id="btnAddWidget">
                <i class="fas fa-plus me-1"></i> Add Widget
            </button>
            <button class="btn btn-sm btn-outline-secondary" id="btnEditDashboard">
                <i class="fas fa-cog me-1"></i> Settings
            </button>
        </div>
    </div>

    <div class="row g-3" id="widgetContainer">
        <?php if (empty($widgets)): ?>
            <div class="col-12">
                <div class="alert alert-info">No widgets added yet. Click "Add Widget" to pin a report or KPI.</div>
            </div>
        <?php endif; ?>

        <?php foreach ($widgets as $widget): ?>
            <div class="col-md-<?= (int)($widget['width'] ?? 6) ?>" data-widget-id="<?= $widget['id'] ?>">
                <div class="card widget-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center py-2">
                        <span class="fw-semibold small"><?= esc($widget['title'] ?: ($widget['report_name'] ?? 'Widget')) ?></span>
                        <div class="dropdown">
                            <button class="btn btn-link btn-sm text-muted p-0" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item btn-edit-widget" href="#" data-id="<?= $widget['id'] ?>"><i class="fas fa-edit me-1"></i> Edit</a></li>
                                <li><a class="dropdown-item text-danger btn-delete-widget" href="#" data-id="<?= $widget['id'] ?>"><i class="fas fa-trash me-1"></i> Remove</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body widget-body" data-widget-id="<?= $widget['id'] ?>" data-widget-type="<?= esc($widget['widget_type']) ?>">
                        <div class="text-center py-4">
                            <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                            <div class="small text-muted mt-1">Loading...</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/apex-charts/apexcharts.js') ?>"></script>
<script>
const DASHBOARD_ID = <?= (int)$dashboard['id'] ?>;
const CSRF_NAME = '<?= csrf_token() ?>';
const CSRF_HASH = '<?= csrf_hash() ?>';

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.widget-body').forEach(el => {
        const widgetId = el.dataset.widgetId;
        const widgetType = el.dataset.widgetType;

        fetch(`<?= site_url('reporting/dashboards/widget-data/') ?>${widgetId}`, {
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(r => r.json())
        .then(data => {
            if (data.error === 'Yes') {
                el.innerHTML = '<div class="text-danger small">' + (data.message || 'Error') + '</div>';
                return;
            }

            if (data.type === 'kpi') {
                let formatted = data.value;
                if (data.format === 'currency') formatted = '$' + Number(data.value).toLocaleString();
                else if (data.format === 'percentage') formatted = data.value + '%';
                else formatted = Number(data.value).toLocaleString();

                el.innerHTML = `
                    <div class="text-center py-3">
                        <div class="display-6 fw-bold text-primary">${formatted}</div>
                        <div class="text-muted small mt-1">${data.label || ''}</div>
                    </div>`;
            } else if (data.type === 'table' && data.data) {
                let html = '<div class="table-responsive"><table class="table table-sm table-striped mb-0"><tbody>';
                data.data.slice(0, 10).forEach(row => {
                    html += '<tr>';
                    Object.values(row).forEach(v => { html += '<td class="small">' + (v ?? '') + '</td>'; });
                    html += '</tr>';
                });
                html += '</tbody></table></div>';
                if (data.total > 10) html += '<div class="text-muted small text-end mt-1">Showing 10 of ' + data.total + '</div>';
                el.innerHTML = html;
            } else if (data.type === 'chart' && typeof ApexCharts !== 'undefined') {
                const chartTypeMap = {bar:'bar', line:'line', area:'area', stacked_bar:'bar', pie:'pie', doughnut:'donut'};
                const apexType = chartTypeMap[data.chart_type] || 'bar';
                const isPie = (apexType === 'pie' || apexType === 'donut');

                el.innerHTML = '<div class="apex-chart-container" style="min-height:250px;"></div>';
                const container = el.querySelector('.apex-chart-container');

                const series = isPie
                    ? (data.datasets[0] ? data.datasets[0].data : [])
                    : data.datasets.map(ds => ({
                        name: ds.label || '',
                        data: ds.data || []
                    }));

                const colors = data.datasets
                    .map(ds => ds.backgroundColor)
                    .filter(c => c);

                const options = {
                    chart: {
                        type: apexType,
                        height: 250,
                        stacked: data.chart_type === 'stacked_bar',
                        toolbar: { show: false }
                    },
                    series: series,
                    labels: isPie ? (data.labels || []) : undefined,
                    xaxis: isPie ? undefined : {
                        categories: data.labels || [],
                        title: { text: (data.axis_labels && data.axis_labels.x) || '' }
                    },
                    yaxis: isPie ? undefined : {
                        title: { text: (data.axis_labels && data.axis_labels.y) || '' }
                    },
                    legend: { show: data.legend !== false },
                    title: { text: data.title || '', align: 'center' },
                    dataLabels: { enabled: isPie },
                    stroke: { curve: 'smooth', width: apexType === 'line' || apexType === 'area' ? 2 : 0 }
                };

                if (colors.length) options.colors = colors;

                new ApexCharts(container, options).render();
            } else {
                el.innerHTML = '<div class="text-muted small">No chart data available</div>';
            }
        })
        .catch(() => {
            el.innerHTML = '<div class="text-danger small">Failed to load widget</div>';
        });
    });

    document.getElementById('btnAddWidget')?.addEventListener('click', () => {
        AppOffcanvas.open({
            url: `<?= site_url('reporting/dashboards/widget-form') ?>?dashboard_id=${DASHBOARD_ID}`,
            method: 'GET',
            size: 'md',
            onSuccess: () => location.reload()
        });
    });

    document.getElementById('btnEditDashboard')?.addEventListener('click', () => {
        AppOffcanvas.open({
            url: `<?= site_url('reporting/dashboards/form') ?>?id=${DASHBOARD_ID}`,
            method: 'GET',
            size: 'md',
            onSuccess: () => location.reload()
        });
    });

    document.querySelectorAll('.btn-edit-widget').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            AppOffcanvas.open({
                url: `<?= site_url('reporting/dashboards/widget-form') ?>?dashboard_id=${DASHBOARD_ID}&id=${btn.dataset.id}`,
                method: 'GET',
                size: 'md',
                onSuccess: () => location.reload()
            });
        });
    });

    document.querySelectorAll('.btn-delete-widget').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            if (!confirm('Remove this widget?')) return;
            const fd = new FormData();
            fd.append(CSRF_NAME, CSRF_HASH);
            fetch(`<?= site_url('reporting/dashboards/delete-widget/') ?>${btn.dataset.id}`, {
                method: 'POST',
                body: fd,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            }).then(() => location.reload());
        });
    });
});
</script>
<?= $this->endSection() ?>
