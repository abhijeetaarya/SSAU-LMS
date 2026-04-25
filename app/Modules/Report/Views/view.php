<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

<?php
    $slug      = $report['slug'];
    $chartType = $report['chart_type'] ?? '';
    $exportable = (int)($report['exportable'] ?? 1);
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i><?= esc($report['name']) ?></h5>
            <?php if ($report['description']): ?>
            <small class="text-muted"><?= esc($report['description']) ?></small>
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <?php if ($exportable): ?>
            <button class="btn btn-success btn-sm" id="btnExport"><i class="fas fa-file-excel me-1"></i> Export</button>
            <?php endif; ?>
            <a href="<?= site_url('reports') ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Back</a>
        </div>
    </div>

    <!-- Filters -->
    <?php if (!empty($filters)): ?>
    <div class="card mb-3">
        <div class="card-body py-2 px-3">
            <div class="row g-2 align-items-end">
                <?php foreach ($filters as $f): ?>
                <?php $key = $f['key'] ?? ''; $type = $f['type'] ?? 'text'; $label = $f['label'] ?? $key; ?>
                <?php if ($type === 'date_range'): ?>
                <div class="col-auto">
                    <label class="form-label mb-0 fw-semibold" style="font-size:.72rem;"><?= esc($label) ?> From</label>
                    <input type="date" class="form-control form-control-sm rpt-filter" data-key="<?= esc($key) ?>" data-part="from" style="font-size:.78rem;">
                </div>
                <div class="col-auto">
                    <label class="form-label mb-0 fw-semibold" style="font-size:.72rem;"><?= esc($label) ?> To</label>
                    <input type="date" class="form-control form-control-sm rpt-filter" data-key="<?= esc($key) ?>" data-part="to" style="font-size:.78rem;">
                </div>
                <?php elseif ($type === 'select' || $type === 'multi_select'): ?>
                <div class="col-auto">
                    <label class="form-label mb-0 fw-semibold" style="font-size:.72rem;"><?= esc($label) ?></label>
                    <select class="form-select form-select-sm rpt-filter rpt-select2" data-key="<?= esc($key) ?>" data-type="<?= $type ?>" <?= $type === 'multi_select' ? 'multiple' : '' ?> style="font-size:.78rem;min-width:180px;" data-placeholder="<?= $type === 'multi_select' ? 'Select...' : 'All' ?>">
                        <?php if ($type === 'select'): ?><option value="">All</option><?php endif; ?>
                        <?php if (isset($filterOptions[$key])): ?>
                            <?php foreach ($filterOptions[$key] as $opt): ?>
                            <option value="<?= esc($opt['val']) ?>"><?= esc($opt['lbl']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <?php elseif ($type === 'text'): ?>
                <div class="col-auto">
                    <label class="form-label mb-0 fw-semibold" style="font-size:.72rem;"><?= esc($label) ?></label>
                    <input type="text" class="form-control form-control-sm rpt-filter" data-key="<?= esc($key) ?>" data-type="text" placeholder="<?= esc($label) ?>" style="font-size:.78rem;">
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
                <div class="col-auto">
                    <button class="btn btn-primary btn-sm" id="btnRunReport"><i class="fas fa-play me-1"></i> Run</button>
                    <button class="btn btn-outline-secondary btn-sm" id="btnResetFilters"><i class="fas fa-redo me-1"></i></button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- View Toggle -->
    <?php if ($chartType): ?>
    <div class="d-flex gap-1 mb-3">
        <button class="btn btn-sm btn-primary view-toggle active" data-view="both"><i class="fas fa-th-list me-1"></i> Both</button>
        <button class="btn btn-sm btn-outline-primary view-toggle" data-view="table"><i class="fas fa-table me-1"></i> Table Only</button>
        <button class="btn btn-sm btn-outline-primary view-toggle" data-view="chart"><i class="fas fa-chart-bar me-1"></i> Chart Only</button>
    </div>
    <?php endif; ?>

    <!-- Chart -->
    <?php if ($chartType): ?>
    <div class="card mb-3" id="chartCard">
        <div class="card-body" style="height:320px;">
            <canvas id="reportChart"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <!-- Runtime Percentage Columns -->
    <?php
        $numericCols = [];
        foreach ($columns as $ci => $col) {
            $fmt = $col['format'] ?? 'text';
            $agg = $col['aggregate'] ?? '';
            if ($agg || in_array($fmt, ['number','currency','percentage','formula'])) {
                $numericCols[] = ['index' => $ci, 'alias' => $col['alias'] ?? '', 'label' => $col['label'] ?? $col['alias'] ?? ''];
            }
        }
    ?>
    <?php if (count($numericCols) >= 2): ?>
    <div class="card mb-3" id="pctBuilderCard">
        <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0" style="font-size:.82rem;"><i class="fas fa-percentage me-1" style="color:#6941c6;"></i> Percentage Columns</h6>
            <button class="btn btn-sm btn-outline-primary" id="btnAddPctCol" style="font-size:.72rem;padding:2px 10px;">
                <i class="fas fa-plus me-1"></i> Add % Column
            </button>
        </div>
        <div class="card-body py-2 px-3" id="pctColsContainer" style="display:none;">
            <div id="pctColsList"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- DataTable -->
    <div class="card" id="tableCard">
        <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0" style="font-size:.82rem;"><i class="fas fa-table me-1"></i> Report Data</h6>
            <span class="badge bg-secondary" id="recordCount"></span>
        </div>
        <div class="card-body p-2">
            <table id="reportTable" class="table table-sm table-bordered table-striped table-hover w-100" style="font-size:.78rem;">
                <thead class="table-dark">
                    <tr>
                        <?php foreach ($columns as $col): ?>
                        <th><?= esc($col['label'] ?? $col['alias'] ?? '') ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot id="summaryRow" class="d-none">
                    <tr class="fw-bold table-warning">
                        <?php foreach ($columns as $col): ?>
                        <td data-alias="<?= esc($col['alias'] ?? '') ?>"></td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';
    var baseUrl  = '<?= site_url() ?>';
    var slug     = '<?= esc($slug) ?>';
    var chartType = '<?= esc($chartType) ?>';
    var chartInstance = null;

    function updateCsrf(d){ if(d&&d[csrfName]) csrfHash = d[csrfName]; }

    // Init select2 on filter dropdowns
    $('.rpt-select2').select2({ width: '100%', allowClear: true });

    function collectFilters(){
        var f = {};
        $('.rpt-filter').each(function(){
            var key  = $(this).data('key');
            var type = $(this).data('type')||'';
            var part = $(this).data('part')||'';

            if(part){ // date_range
                if(!f[key]) f[key] = {};
                f[key][part] = $(this).val();
            } else if(type==='multi_select'){
                f[key] = $(this).val()||[];
            } else {
                f[key] = $(this).val()||'';
            }
        });
        return f;
    }

    // ── DataTable ──
    var table = $('#reportTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        stateSave: false,
        ajax: {
            url: baseUrl + 'reports/data/' + slug,
            type: 'POST',
            data: function(d){
                d[csrfName] = csrfHash;
                d.report_filters = JSON.stringify(collectFilters());
            },
            dataSrc: function(json){
                updateCsrf(json);
                // Record count
                $('#recordCount').text(json.recordsTotal + ' records');

                // Summary row
                if(json.summary && Object.keys(json.summary).length > 0){
                    $('#summaryRow').removeClass('d-none');
                    $('#summaryRow td').each(function(){
                        var alias = $(this).data('alias');
                        if(alias && json.summary[alias] !== undefined){
                            var v = json.summary[alias];
                            $(this).text(typeof v === 'number' ? v.toLocaleString() : v);
                        }
                    });
                }
                return json.data;
            }
        }
    });

    // ── Run button ──
    $('#btnRunReport').on('click', function(){
        table.ajax.reload(null, true);
        if(chartType) loadChart();
    });

    $('#btnResetFilters').on('click', function(){
        $('.rpt-filter').val('').trigger('change');
        $('.rpt-select2').val(null).trigger('change');
        table.ajax.reload(null, true);
        if(chartType) loadChart();
    });

    // ── Chart ──
    function loadChart(){
        if(!chartType) return;
        var filters = JSON.stringify(collectFilters());
        $.getJSON(baseUrl + 'reports/chart-data/' + slug + '?filters=' + encodeURIComponent(filters), function(data){
            if(chartInstance) chartInstance.destroy();

            var colors = ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#06b6d4','#84cc16','#f97316','#6366f1'];
            var datasets = (data.datasets||[]).map(function(ds, i){
                var c = colors[i % colors.length];
                return {
                    label: ds.label,
                    data: ds.data,
                    backgroundColor: chartType==='line' ? c+'33' : colors.slice(0, ds.data.length),
                    borderColor: chartType==='line' ? c : colors.slice(0, ds.data.length),
                    borderWidth: 1,
                    fill: chartType==='line'
                };
            });

            var ctx = document.getElementById('reportChart').getContext('2d');
            chartInstance = new Chart(ctx, {
                type: chartType,
                data: { labels: data.labels||[], datasets: datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
                    scales: (chartType==='bar'||chartType==='line') ? { y: { beginAtZero: true } } : {}
                }
            });
        });
    }

    if(chartType) loadChart();

    // ── View Toggle ──
    $('.view-toggle').on('click', function(){
        var view = $(this).data('view');
        $('.view-toggle').removeClass('active btn-primary').addClass('btn-outline-primary');
        $(this).addClass('active btn-primary').removeClass('btn-outline-primary');

        if(view === 'table'){
            $('#chartCard').hide();
            $('#tableCard').show();
        } else if(view === 'chart'){
            $('#chartCard').show();
            $('#tableCard').hide();
        } else {
            $('#chartCard').show();
            $('#tableCard').show();
        }
    });

    // ── Export ──
    $('#btnExport').on('click', function(){
        var filters = encodeURIComponent(JSON.stringify(collectFilters()));
        window.location.href = baseUrl + 'reports/export/' + slug + '?filters=' + filters;
    });

    // ── Runtime Percentage Columns ──
    var numericCols = <?= json_encode($numericCols ?? []) ?>;
    var pctCounter = 0;
    var activePctCols = [];

    function buildNumericOptions(selectedVal){
        var html = '<option value="">-- Select --</option>';
        numericCols.forEach(function(c){
            html += '<option value="'+c.index+'"'+(c.index==selectedVal?' selected':'')+'>'+c.label+'</option>';
        });
        return html;
    }

    $('#btnAddPctCol').on('click', function(){
        pctCounter++;
        var id = 'pct_'+pctCounter;
        var html = '<div class="d-flex gap-2 align-items-center mb-2 pct-row" data-pct-id="'+id+'">'
            +'<input type="text" class="form-control form-control-sm" placeholder="Column name" value="Qualified %" data-pct-label style="flex:1;font-size:.76rem;">'
            +'<select class="form-select form-select-sm" data-pct-num style="flex:1;font-size:.76rem;">'+buildNumericOptions('')+'</select>'
            +'<span style="color:#98a2b3;font-size:.78rem;">÷</span>'
            +'<select class="form-select form-select-sm" data-pct-den style="flex:1;font-size:.76rem;">'+buildNumericOptions('')+'</select>'
            +'<span style="color:#98a2b3;font-size:.72rem;">× 100</span>'
            +'<button class="btn btn-sm btn-primary pct-apply" style="font-size:.7rem;padding:2px 8px;">Apply</button>'
            +'<button class="btn btn-sm btn-outline-danger pct-remove" style="font-size:.7rem;padding:2px 6px;"><i class="fas fa-times"></i></button>'
            +'</div>';
        $('#pctColsList').append(html);
        $('#pctColsContainer').show();
    });

    $(document).on('click', '.pct-apply', function(){
        var $row = $(this).closest('.pct-row');
        var pctId = $row.data('pct-id');
        var label = $row.find('[data-pct-label]').val() || 'Pct %';
        var numIdx = parseInt($row.find('[data-pct-num]').val());
        var denIdx = parseInt($row.find('[data-pct-den]').val());
        if(isNaN(numIdx) || isNaN(denIdx)){ alert('Please select both numerator and denominator columns.'); return; }

        var existing = activePctCols.find(function(p){ return p.id === pctId; });
        if(existing){
            existing.label = label;
            existing.numIdx = numIdx;
            existing.denIdx = denIdx;
            // Update header text
            var colIdx = existing.colIdx;
            $('#reportTable thead th').eq(colIdx).text(label);
            $('#summaryRow td').eq(colIdx).attr('data-alias', pctId);
        } else {
            var colIdx = table.columns().count();
            table.column.add({
                title: label,
                data: null,
                render: function(data, type, row){
                    var num = parseFloat(row[numIdx]) || 0;
                    var den = parseFloat(row[denIdx]) || 0;
                    if(den === 0) return '0.00%';
                    return (num / den * 100).toFixed(2) + '%';
                },
                orderable: false
            });
            activePctCols.push({id: pctId, label: label, numIdx: numIdx, denIdx: denIdx, colIdx: colIdx});

            // Add summary footer cell
            var $footRow = $('#summaryRow tr');
            $footRow.append('<td data-alias="'+pctId+'"></td>');
        }

        table.draw(false);
        $row.find('.pct-apply').text('Update').removeClass('btn-primary').addClass('btn-success');
    });

    $(document).on('click', '.pct-remove', function(){
        var $row = $(this).closest('.pct-row');
        var pctId = $row.data('pct-id');

        var pctObj = activePctCols.find(function(p){ return p.id === pctId; });
        if(pctObj){
            table.column(pctObj.colIdx).remove();
            activePctCols = activePctCols.filter(function(p){ return p.id !== pctId; });
            // Reindex remaining pct columns
            activePctCols.forEach(function(p, i){
                p.colIdx = table.columns().count() - activePctCols.length + i;
            });
            table.draw(false);
        }
        $row.remove();
        if($('#pctColsList').children().length === 0) $('#pctColsContainer').hide();
    });
});
</script>

<?= $this->endSection() ?>
