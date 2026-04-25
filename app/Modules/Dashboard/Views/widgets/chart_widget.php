<?php
/**
 * Chart Widget
 * Variables: $widget, $data, $config, $filterDefs, $filters
 */
$widgetId   = $widget['id'];
$chartType  = $widget['chart_type'] ?? 'bar';
$library    = $config['chart_library'] ?? 'apexcharts';
$labelField = $config['label_field'] ?? '';
$valueField = $config['value_field'] ?? '';
$seriesDefs = is_array($config['series'] ?? null) ? $config['series'] : [];
$height     = $config['height'] ?? 350;
$colors     = $config['colors'] ?? '#696cff,#03c3ec,#71dd37,#fdb528,#ff4560';
$stacked    = !empty($config['stacked']);
$widgetTitle = strtolower(trim((string) ($widget['title'] ?? '')));
$widgetSlug  = strtolower(trim((string) ($widget['slug'] ?? '')));
$isWeeklySalesWon = ($widgetTitle === 'weekly sales won' || str_contains($widgetSlug, 'weekly-sales-won'));
$localFilterDefs = array_values(array_filter($filterDefs ?? [], static function ($def) use ($isWeeklySalesWon) {
    $filterKey = (string) ($def['filter_key'] ?? '');
    if ($isWeeklySalesWon && $filterKey === 'sales_period') {
        return true;
    }

    return (int) ($def['is_global'] ?? 0) !== 1;
}));

$labels = [];
$values = [];
$series = [];
foreach ($data as $row) {
    $labels[] = $row[$labelField] ?? '';
    if ($seriesDefs) {
        foreach ($seriesDefs as $idx => $seriesDef) {
            $seriesField = $seriesDef['field'] ?? '';
            if ($seriesField === '') {
                continue;
            }

            if (!isset($series[$idx])) {
                $series[$idx] = [
                    'name' => (string) ($seriesDef['label'] ?? $seriesField),
                    'data' => [],
                ];
            }

            $series[$idx]['data'][] = (float) ($row[$seriesField] ?? 0);
        }
    } else {
        $values[] = (float) ($row[$valueField] ?? 0);
    }
}

$chartId = 'chart_' . $widgetId . '_' . rand(100, 999);
$filterPanelId = 'cwFilterPanel' . $widgetId;
?>

<?php if (!empty($localFilterDefs)): ?>
<style>
#cw-<?= $widgetId ?> .cw-filter-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:12px;
}
#cw-<?= $widgetId ?> .cw-filter-title {
    font-size:.72rem;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
    color:#64748b;
}
#cw-<?= $widgetId ?> .cw-toggle-filter {
    width:34px;
    height:34px;
    border-radius:10px;
    border:1px solid #dbe4ef;
    background:#fff;
    color:#475569;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    transition:.18s ease;
}
#cw-<?= $widgetId ?> .cw-toggle-filter:hover,
#cw-<?= $widgetId ?> .cw-toggle-filter.is-open {
    border-color:#c4b5fd;
    color:#7c3aed;
    background:#f8f5ff;
}
#cw-<?= $widgetId ?> .cw-filter-panel {
    display:none;
    margin-bottom:14px;
    padding:14px;
    border:1px solid #e2e8f0;
    border-radius:16px;
    background:linear-gradient(180deg, rgba(248,250,252,.96) 0%, rgba(241,245,249,.96) 100%);
}
#cw-<?= $widgetId ?> .cw-filter-panel.is-open {
    display:block;
}
#cw-<?= $widgetId ?> .cw-filter-grid {
    display:flex;
    flex-wrap:wrap;
    align-items:end;
    gap:12px;
}
#cw-<?= $widgetId ?> .cw-filter-group {
    display:grid;
    gap:6px;
    min-width:180px;
    flex:1 1 180px;
}
#cw-<?= $widgetId ?> .cw-filter-group label {
    font-size:.72rem;
    font-weight:700;
    letter-spacing:.04em;
    color:#64748b;
}
#cw-<?= $widgetId ?> .cw-filter-group .form-control,
#cw-<?= $widgetId ?> .cw-filter-group .form-select {
    min-height:42px;
    border-radius:12px;
    border-color:#dbe4ef;
    font-size:.85rem;
    font-weight:600;
    color:#243447;
}
#cw-<?= $widgetId ?> .cw-filter-actions {
    display:flex;
    gap:8px;
    flex:0 0 auto;
}
#cw-<?= $widgetId ?> .cw-filter-actions .btn {
    min-height:42px;
    border-radius:12px;
    padding:0 14px;
}
@media (max-width: 575.98px) {
    #cw-<?= $widgetId ?> .cw-filter-group,
    #cw-<?= $widgetId ?> .cw-filter-actions {
        width:100%;
        flex-basis:100%;
    }
}
</style>
<?php endif; ?>

<div id="cw-<?= $widgetId ?>">
<?php if (!empty($localFilterDefs)): ?>
    <div class="cw-filter-head">
        <div class="cw-filter-title">Widget Filter</div>
        <button type="button" class="cw-toggle-filter" data-wid="<?= $widgetId ?>" aria-expanded="false" title="Show filters">
            <i class="fas fa-sliders-h"></i>
        </button>
    </div>
    <div class="cw-filter-panel" id="<?= $filterPanelId ?>">
        <div class="cw-filter-grid">
            <?php foreach ($localFilterDefs as $def): ?>
                <?php
                    $key = (string) ($def['filter_key'] ?? '');
                    $type = (string) ($def['filter_type'] ?? 'select');
                    $value = $filters[$key] ?? ($def['default_value'] ?? '');
                    $options = $def['filter_options'] ?? [];
                    if (is_string($options)) {
                        $options = json_decode($options, true) ?? [];
                    }
                ?>
                <div class="cw-filter-group">
                    <label for="cw-filter-<?= $widgetId ?>-<?= esc($key) ?>"><?= esc($def['filter_label'] ?? $key) ?></label>
                    <?php if ($type === 'period'): ?>
                        <select class="form-select cw-local-filter" id="cw-filter-<?= $widgetId ?>-<?= esc($key) ?>" data-wid="<?= $widgetId ?>" data-key="<?= esc($key) ?>">
                            <option value="">All</option>
                            <option value="today" <?= $value === 'today' ? 'selected' : '' ?>>Today</option>
                            <option value="this_week" <?= $value === 'this_week' ? 'selected' : '' ?>>This Week</option>
                            <option value="this_month" <?= $value === 'this_month' ? 'selected' : '' ?>>This Month</option>
                            <option value="last_4_weeks" <?= $value === 'last_4_weeks' ? 'selected' : '' ?>>Last 4 Weeks</option>
                            <option value="this_year" <?= $value === 'this_year' ? 'selected' : '' ?>>This Year</option>
                        </select>
                    <?php elseif ($type === 'date_range'): ?>
                        <input type="text" class="form-control cw-local-filter cw-date-range" id="cw-filter-<?= $widgetId ?>-<?= esc($key) ?>" data-wid="<?= $widgetId ?>" data-key="<?= esc($key) ?>" value="<?= esc((string) $value) ?>" placeholder="Date range">
                    <?php else: ?>
                        <select class="form-select cw-local-filter" id="cw-filter-<?= $widgetId ?>-<?= esc($key) ?>" data-wid="<?= $widgetId ?>" data-key="<?= esc($key) ?>">
                            <option value="">All</option>
                            <?php foreach ($options as $optionValue => $optionLabel): ?>
                                <?php
                                    if (is_array($optionLabel)) {
                                        $optionValue = $optionLabel['value'] ?? $optionValue;
                                        $optionLabel = $optionLabel['label'] ?? $optionValue;
                                    }
                                ?>
                                <option value="<?= esc((string) $optionValue) ?>" <?= (string) $value === (string) $optionValue ? 'selected' : '' ?>>
                                    <?= esc((string) $optionLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="cw-filter-actions">
                <button type="button" class="btn btn-primary cw-apply-filter" data-wid="<?= $widgetId ?>">Apply</button>
                <button type="button" class="btn btn-label-secondary cw-reset-filter" data-wid="<?= $widgetId ?>">Reset</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<div id="<?= $chartId ?>" style="min-height:<?= (int)$height ?>px"></div>
</div>

<?php if ($library === 'apexcharts'): ?>
<script src="<?= base_url('public/assets/vendor/libs/apex-charts/apexcharts.js') ?>"></script>
<script>
(function(){
    const labels = <?= json_encode($labels) ?>;
    const values = <?= json_encode($values) ?>;
    const colors = '<?= esc($colors) ?>'.split(',').map(c => c.trim());
    const chartType = '<?= esc($chartType) ?>';

    let options = {
        chart: {
            type: (chartType === 'doughnut' ? 'donut' : chartType),
            height: <?= (int)$height ?>,
            toolbar: { show: false },
            fontFamily: 'inherit',
            stacked: <?= $stacked ? 'true' : 'false' ?>
        },
        colors: colors,
        legend: { position: 'bottom' }
    };

    if (['pie', 'doughnut', 'donut'].includes(chartType)) {
        options.series = values;
        options.labels = labels;
    } else {
        options.series = <?= json_encode(array_values($series)) ?>.length
            ? <?= json_encode(array_values($series)) ?>
            : [{ name: '<?= esc($widget['title']) ?>', data: values }];
        options.xaxis = { categories: labels };
        if (chartType === 'area') {
            options.chart.type = 'area';
            options.stroke = { curve: 'smooth' };
            options.fill = { type: 'gradient', gradient: { opacityFrom: 0.5, opacityTo: 0.1 }};
        }
        if (chartType === 'bar') {
            options.plotOptions = { bar: { borderRadius: 4, columnWidth: '50%' }};
        }
        if (chartType === 'line') {
            options.stroke = { width: 3, curve: 'smooth' };
            options.markers = { size: 4 };
        }
    }

    const chart = new ApexCharts(document.querySelector('#<?= $chartId ?>'), options);
    chart.render();

    <?php if (!empty($localFilterDefs)): ?>
    if (typeof window.flatpickr === 'function') {
        document.querySelectorAll('#cw-<?= $widgetId ?> .cw-date-range').forEach(function(input) {
            if (!input._flatpickr) {
                window.flatpickr(input, { mode: 'range', dateFormat: 'Y-m-d', allowInput: true });
            }
        });
    }

    $(document).off('click', '.cw-toggle-filter[data-wid="<?= $widgetId ?>"]')
        .on('click', '.cw-toggle-filter[data-wid="<?= $widgetId ?>"]', function(){
            const wid = $(this).data('wid');
            const $panel = $('#<?= $filterPanelId ?>');
            const isOpen = !$panel.hasClass('is-open');
            $panel.toggleClass('is-open', isOpen);
            $(this).toggleClass('is-open', isOpen).attr('aria-expanded', isOpen ? 'true' : 'false');
        });

    $(document).off('click', '.cw-apply-filter[data-wid="<?= $widgetId ?>"]')
        .on('click', '.cw-apply-filter[data-wid="<?= $widgetId ?>"]', function(){
            const wid = $(this).data('wid');
            const params = {};

            $(`#cw-${wid} .cw-local-filter`).each(function(){
                const key = $(this).data('key');
                const value = $(this).val();
                if (key && value) {
                    params[key] = value;
                }
            });

            if (typeof loadWidget === 'function') {
                loadWidget(wid, params);
            }
        });

    $(document).off('click', '.cw-reset-filter[data-wid="<?= $widgetId ?>"]')
        .on('click', '.cw-reset-filter[data-wid="<?= $widgetId ?>"]', function(){
            const wid = $(this).data('wid');

            $(`#cw-${wid} .cw-local-filter`).each(function(){
                const defaultValue = this.tagName === 'SELECT' ? '' : '';
                $(this).val(defaultValue).trigger('change');
            });

            <?php foreach ($localFilterDefs as $def): ?>
            <?php if (($def['filter_type'] ?? '') === 'period' && isset($def['default_value']) && $def['default_value'] !== ''): ?>
            $(`#cw-filter-<?= $widgetId ?>-<?= esc((string) $def['filter_key']) ?>`).val('<?= esc((string) $def['default_value']) ?>');
            <?php endif; ?>
            <?php endforeach; ?>

            const params = {};
            $(`#cw-${wid} .cw-local-filter`).each(function(){
                const key = $(this).data('key');
                const value = $(this).val();
                if (key && value) {
                    params[key] = value;
                }
            });

            if (typeof loadWidget === 'function') {
                loadWidget(wid, params);
            }
        });
    <?php endif; ?>
})();
</script>
<?php else: ?>
<!-- Chart.js fallback -->
<canvas id="<?= $chartId ?>_canvas" height="<?= (int)$height ?>"></canvas>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
(function(){
    const ctx = document.getElementById('<?= $chartId ?>_canvas').getContext('2d');
    const labels = <?= json_encode($labels) ?>;
    const values = <?= json_encode($values) ?>;
    const series = <?= json_encode(array_values($series)) ?>;
    const colors = '<?= esc($colors) ?>'.split(',').map(c => c.trim());
    const chartType = '<?= esc($chartType) ?>';

    new Chart(ctx, {
        type: chartType === 'area' ? 'line' : chartType,
        data: {
            labels: labels,
            datasets: series.length ? series.map((item, index) => ({
                label: item.name,
                data: item.data,
                backgroundColor: colors[index % colors.length],
                borderColor: colors[index % colors.length],
                borderWidth: 2,
                fill: chartType === 'area'
            })) : [{
                label: '<?= esc($widget['title']) ?>',
                data: values,
                backgroundColor: colors,
                borderColor: colors[0],
                borderWidth: 2,
                fill: chartType === 'area'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { stacked: <?= $stacked ? 'true' : 'false' ?> }, y: { stacked: <?= $stacked ? 'true' : 'false' ?> } },
            plugins: { legend: { position: 'bottom' } }
        }
    });
})();
</script>
<?php endif; ?>
