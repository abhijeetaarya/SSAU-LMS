<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

<?php
    $slug       = $report['slug'];
    $chartType  = $report['chart_type'] ?? '';
    $exportable = (int)($report['exportable'] ?? 1);
    $config     = json_decode($report['config'] ?? '{}', true) ?: [];

    $numericCols = [];
    foreach ($headers as $ci => $col) {
        $fmt = $col['format'] ?? 'text';
        if (in_array($fmt, ['number', 'currency', 'percentage'])) {
            $numericCols[] = ['index' => $ci, 'alias' => $col['alias'], 'label' => $col['label']];
        }
    }
    $iconMap = ['bar' => 'fa-chart-bar', 'line' => 'fa-chart-line', 'pie' => 'fa-chart-pie', 'doughnut' => 'fa-chart-pie'];
    $hIcon = $iconMap[$chartType] ?? 'fa-table';
?>

<div class="container-fluid py-3">

    <!-- Header Bar -->
    <div class="rv-topbar">
        <div class="rv-topbar__left">
            <a href="<?= site_url('reporting') ?>" class="rv-topbar__back"><i class="fas fa-arrow-left"></i></a>
            <div class="rv-topbar__icon"><i class="fas <?= $hIcon ?>"></i></div>
            <div>
                <h5 class="rv-topbar__title"><?= esc($report['name']) ?></h5>
                <?php if ($report['description']): ?>
                <p class="rv-topbar__desc"><?= esc($report['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <?php if ($chartType): ?>
            <div class="rv-viewtoggle">
                <button class="rv-viewtoggle__btn active" data-view="both" title="Both"><i class="fas fa-th-list"></i></button>
                <button class="rv-viewtoggle__btn" data-view="table" title="Table"><i class="fas fa-table"></i></button>
                <button class="rv-viewtoggle__btn" data-view="chart" title="Chart"><i class="fas fa-chart-bar"></i></button>
            </div>
            <?php endif; ?>
            <?php if ($exportable): ?>
            <button class="btn btn-sm rv-export-btn" id="btnExportResult"><i class="fas fa-file-export"></i> Export Result</button>
            <?php if (!empty($isLeadSource)): ?>
            <button class="btn btn-sm rv-export-leads-btn" id="btnExportLeads"><i class="fas fa-file-excel"></i> Export Leads</button>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters -->
    <?php if (!empty($userFilters)): ?>
    <div class="rv-filters">
        <div class="rv-filters__body">
            <div class="row g-2 align-items-end">
                <?php foreach ($userFilters as $f): ?>
                <?php $key = $f['key'] ?? ''; $type = $f['type'] ?? 'text'; $label = $f['label'] ?? $key; ?>
                <?php if ($type === 'date_range'): ?>
                <div class="col-auto">
                    <label class="rv-flabel"><?= esc($label) ?> From</label>
                    <input type="date" class="form-control form-control-sm rv-finput rpt-filter" data-key="<?= esc($key) ?>" data-part="from">
                </div>
                <div class="col-auto">
                    <label class="rv-flabel"><?= esc($label) ?> To</label>
                    <input type="date" class="form-control form-control-sm rv-finput rpt-filter" data-key="<?= esc($key) ?>" data-part="to">
                </div>
                <?php elseif ($type === 'select' || $type === 'multi_select'): ?>
                <div class="col-auto">
                    <label class="rv-flabel"><?= esc($label) ?></label>
                    <select class="form-select form-select-sm rv-finput rpt-filter rpt-select2" data-key="<?= esc($key) ?>" data-type="<?= $type ?>" <?= $type === 'multi_select' ? 'multiple' : '' ?> style="min-width:170px;" data-placeholder="<?= $type === 'multi_select' ? 'Select...' : 'All' ?>">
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
                    <label class="rv-flabel"><?= esc($label) ?></label>
                    <input type="text" class="form-control form-control-sm rv-finput rpt-filter" data-key="<?= esc($key) ?>" data-type="text" placeholder="<?= esc($label) ?>">
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
                <div class="col-auto d-flex gap-1">
                    <button class="btn btn-sm rv-run-btn" id="btnRunReport"><i class="fas fa-play"></i> Run</button>
                    <button class="btn btn-sm rv-reset-btn" id="btnResetFilters" title="Reset"><i class="fas fa-redo"></i></button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Chart -->
    <?php if ($chartType): ?>
    <div class="rv-panel rv-panel--chart" id="chartCard">
        <div class="rv-panel__body" style="height:320px;padding:16px;">
            <canvas id="reportChart"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <!-- Percentage Columns -->
    <?php if (count($numericCols) >= 2): ?>
    <div class="rv-panel" id="pctBuilderCard">
        <div class="rv-panel__head rv-panel__head--sm">
            <span><i class="fas fa-percentage" style="color:var(--bs-primary)"></i> Percentage Columns</span>
            <button class="btn btn-sm rv-add-btn" id="btnAddPctCol"><i class="fas fa-plus"></i> Add</button>
        </div>
        <div class="rv-panel__body" id="pctColsContainer" style="display:none;padding:10px 14px;">
            <div id="pctColsList"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- DataTable -->
    <div class="rv-panel" id="tableCard">
        <div class="rv-panel__head">
            <span><i class="fas fa-table"></i> Data</span>
            <span class="rv-record-badge" id="recordCount"></span>
        </div>
        <div class="rv-panel__body" style="padding:8px;">
            <div class="table-responsive">
            <table id="reportTable" class="table table-sm table-hover w-100 rv-datatable">
                <thead>
                    <tr>
                        <?php foreach ($headers as $h): ?>
                        <th><?= esc($h['label']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot id="summaryRow" class="d-none">
                    <tr class="rv-summary">
                        <?php foreach ($headers as $h): ?>
                        <td data-alias="<?= esc($h['alias']) ?>"></td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
            </div>
        </div>
    </div>
</div>

<!-- Export Column Picker Modal -->
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px;overflow:hidden">
            <div class="modal-header py-2" style="background:#f9fafb;border-bottom:1px solid #e5e7eb">
                <h6 class="modal-title fw-bold mb-0" id="exportModalLabel">
                    <i class="fas fa-file-excel me-1 text-success"></i> Export
                </h6>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted" id="exportColCount"></small>
                    <div>
                        <a href="#" id="exportSelectAll" class="text-decoration-none" style="font-size:.75rem">Select All</a>
                        <span class="mx-1 text-muted">|</span>
                        <a href="#" id="exportSelectNone" class="text-decoration-none" style="font-size:.75rem">Deselect All</a>
                    </div>
                </div>
                <div id="exportColList" style="max-height:320px;overflow-y:auto;"></div>
            </div>
            <div class="modal-footer py-2" style="background:#f9fafb;border-top:1px solid #e5e7eb">
                <button class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm btn-success" id="btnDoExport" disabled>
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* -- Top Bar -- */
.rv-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
    padding: 14px 20px;
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    box-shadow: 0 1px 4px rgba(46,38,61,.04);
}
.rv-topbar__left { display: flex; align-items: center; gap: 12px; }
.rv-topbar__back {
    width: 32px; height: 32px;
    border-radius: 8px;
    border: 1.5px solid #e8e6ee;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: var(--bs-secondary-color);
    font-size: .7rem;
    transition: all .15s;
    text-decoration: none;
}
.rv-topbar__back:hover { border-color: var(--bs-primary-border-subtle); color: var(--bs-primary); }
.rv-topbar__icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--bs-primary, #8c57ff), #a37aff);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .9rem;
}
.rv-topbar__title { font-size: .95rem; font-weight: 800; margin: 0; color: var(--bs-heading-color); letter-spacing: -.2px; }
.rv-topbar__desc { font-size: .72rem; color: var(--bs-secondary-color); margin: 0; }

/* View Toggle */
.rv-viewtoggle {
    display: flex;
    background: #f4f4f8;
    border-radius: 8px;
    padding: 3px;
    gap: 2px;
}
.rv-viewtoggle__btn {
    border: none;
    background: transparent;
    border-radius: 6px;
    padding: 5px 10px;
    font-size: .68rem;
    color: var(--bs-secondary-color);
    cursor: pointer;
    transition: all .15s;
}
.rv-viewtoggle__btn.active {
    background: #fff;
    color: var(--bs-primary);
    box-shadow: 0 1px 4px rgba(0,0,0,.08);
    font-weight: 600;
}

.rv-export-btn {
    background: #f0fff0; color: #2d8a0f; border: 1.5px solid #ccefb3;
    font-weight: 600; font-size: .72rem; border-radius: 8px;
    display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px;
    transition: all .15s;
}
.rv-export-btn:hover { background: #e4f7d6; border-color: #56ca00; color: #1d6e0a; transform: translateY(-1px); }

.rv-export-leads-btn {
    background: #f0f4ff; color: #1a56db; border: 1.5px solid #bdd0f7;
    font-weight: 600; font-size: .72rem; border-radius: 8px;
    display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px;
    transition: all .15s;
}
.rv-export-leads-btn:hover { background: #dbe5ff; border-color: #3b82f6; color: #1042b0; transform: translateY(-1px); }

/* -- Filters -- */
.rv-filters {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    margin-bottom: 16px;
    overflow: hidden;
    border-left: 4px solid var(--bs-primary, #8c57ff);
}
.rv-filters__body { padding: 10px 14px; }
.rv-flabel {
    font-size: .66rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    color: var(--bs-secondary-color);
    margin-bottom: 2px;
    display: block;
}
.rv-finput {
    border-radius: 6px;
    border: 1.5px solid #e2e0ea;
    font-size: .76rem;
    padding: 4px 8px;
    transition: border-color .15s, box-shadow .15s;
}
.rv-finput:focus {
    border-color: var(--bs-primary);
    box-shadow: 0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255), .08);
}
.rv-run-btn {
    background: var(--bs-primary); color: #fff;
    font-weight: 600; font-size: .72rem; border-radius: 8px;
    display: inline-flex; align-items: center; gap: 5px; padding: 5px 14px;
    transition: all .15s;
}
.rv-run-btn:hover { background: #7a48e6; color: #fff; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(140,87,255,.25); }
.rv-reset-btn {
    background: #f4f4f8; color: var(--bs-secondary-color);
    font-size: .72rem; border-radius: 8px; border: none;
    padding: 5px 10px; transition: all .15s;
}
.rv-reset-btn:hover { background: #eee; color: var(--bs-heading-color); }

/* -- Panels -- */
.rv-panel {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(46,38,61,.04);
}
.rv-panel--chart { border-top: 3px solid var(--bs-primary, #8c57ff); }
.rv-panel__head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    background: #fafafa;
    border-bottom: 1px solid #f0f0f0;
    font-size: .78rem;
    font-weight: 700;
    color: var(--bs-heading-color);
}
.rv-panel__head i { margin-right: 6px; color: var(--bs-secondary-color); font-size: .72rem; }
.rv-panel__head--sm { padding: 8px 14px; font-size: .75rem; }
.rv-record-badge {
    font-size: .62rem;
    font-weight: 600;
    background: var(--bs-primary, #8c57ff);
    color: #fff;
    padding: 2px 10px;
    border-radius: 20px;
    letter-spacing: .3px;
}
.rv-add-btn {
    font-size: .66rem; font-weight: 600; border-radius: 6px;
    background: #fff; border: 1.5px solid #e2e0ea; color: var(--bs-heading-color);
    padding: 2px 10px; display: inline-flex; align-items: center; gap: 4px;
    transition: all .15s;
}
.rv-add-btn:hover { border-color: var(--bs-primary-border-subtle); color: var(--bs-primary); }

/* -- DataTable -- */
.rv-datatable { font-size: .76rem; }
.rv-datatable thead th {
    font-size: .66rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--bs-secondary-color, #aba8b1);
    background: #fafafa;
    padding: 8px 12px;
    border-bottom: 1.5px solid #eee;
    white-space: nowrap;
}
.rv-datatable tbody td { padding: 7px 12px; border-color: #f5f5f5; }
.rv-datatable tbody tr:hover { background: #faf9ff; }
.rv-summary td {
    background: #fef9e7 !important;
    border-top: 2px solid #ffd966;
    font-weight: 700;
    font-size: .74rem;
}

/* DataTable controls */
.rv-panel .dataTables_wrapper .dataTables_filter input {
    border-radius: 6px; border: 1.5px solid #e2e0ea; font-size: .76rem; padding: 4px 10px;
}
.rv-panel .dataTables_wrapper .dataTables_filter input:focus {
    border-color: var(--bs-primary); box-shadow: 0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.08); outline: none;
}
.rv-panel .dataTables_wrapper .dataTables_length select { border-radius: 6px; font-size: .76rem; }
.rv-panel .dt-buttons .btn { border-radius: 6px; font-size: .72rem; }

/* Pct rows */
.pct-row {
    background: #f8f8fb; border-radius: 8px; padding: 8px 10px;
    border: 1px solid #eee;
}

/* -- Export modal checkbox list -- */
#exportColList .form-check {
    padding: 4px 8px 4px 28px;
    border-radius: 6px;
    transition: background .1s;
}
#exportColList .form-check:hover {
    background: #f8f8fb;
}

/* -- Dark -- */
[data-bs-theme=dark] .rv-topbar,
[data-bs-theme=dark] .rv-filters,
[data-bs-theme=dark] .rv-panel { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rv-topbar__back { border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .rv-filters { border-left-color: var(--bs-primary); }
[data-bs-theme=dark] .rv-viewtoggle { background: rgba(255,255,255,.05); }
[data-bs-theme=dark] .rv-viewtoggle__btn.active { background: rgba(255,255,255,.08); box-shadow: none; }
[data-bs-theme=dark] .rv-panel__head { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rv-datatable thead th { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rv-datatable tbody td { border-color: rgba(255,255,255,.04); }
[data-bs-theme=dark] .rv-datatable tbody tr:hover { background: rgba(140,87,255,.04); }
[data-bs-theme=dark] .rv-finput { background: var(--bs-body-bg); border-color: rgba(255,255,255,.1); color: var(--bs-body-color); }
[data-bs-theme=dark] .pct-row { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rv-export-btn { background: rgba(86,202,0,.08); border-color: rgba(86,202,0,.2); color: #7ae44a; }
[data-bs-theme=dark] .rv-export-leads-btn { background: rgba(59,130,246,.08); border-color: rgba(59,130,246,.2); color: #93bbfc; }
[data-bs-theme=dark] .rv-summary td { background: rgba(255,217,102,.06) !important; border-color: rgba(255,217,102,.2); }
[data-bs-theme=dark] #exportModal .modal-content { background: var(--bs-body-bg); }
[data-bs-theme=dark] #exportModal .modal-header,
[data-bs-theme=dark] #exportModal .modal-footer { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] #exportColList .form-check:hover { background: rgba(255,255,255,.04); }

/* -- Responsive -- */
@media (max-width: 991px) {
    .rv-topbar { flex-direction: column; align-items: flex-start; padding: 12px 14px; gap: 10px; }
    .rv-topbar > .d-flex { width: 100%; flex-wrap: wrap; }
    .rv-topbar__left { gap: 8px; }
    .rv-topbar__icon { width: 32px; height: 32px; font-size: .75rem; border-radius: 8px; }
    .rv-topbar__title { font-size: .84rem; }

    .rv-filters__body .row { flex-direction: column; }
    .rv-filters__body .col-auto { width: 100%; }
    .rv-filters__body .col-auto .rv-finput,
    .rv-filters__body .col-auto .form-select { width: 100% !important; min-width: 0 !important; }
    .rv-filters__body .col-auto.d-flex { flex-direction: row; width: 100%; }
    .rv-run-btn { flex: 1; justify-content: center; }

    .rv-panel__body { padding: 4px !important; }
    .rv-datatable { display: block; }
    #reportTable_wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .rv-datatable thead th { padding: 6px 8px; font-size: .62rem; }
    .rv-datatable tbody td { padding: 5px 8px; font-size: .72rem; }

    .rv-panel .dataTables_wrapper .d-flex.justify-content-between {
        flex-direction: column;
        gap: 8px;
        align-items: flex-start !important;
    }
    .rv-panel .dataTables_wrapper .dataTables_filter { width: 100%; }
    .rv-panel .dataTables_wrapper .dataTables_filter input { width: 100% !important; }

    .pct-row { flex-wrap: wrap !important; gap: 6px !important; }
    .pct-row select, .pct-row input { min-width: 0 !important; flex: 1 1 45% !important; }
    .pct-row .pct-apply, .pct-row .pct-remove { flex: 0 0 auto !important; }

    .rv-panel--chart .rv-panel__body { height: 240px !important; }
}

@media (max-width: 576px) {
    .container-fluid { padding-left: 8px; padding-right: 8px; }
    .rv-topbar { padding: 10px 12px; border-radius: 8px; }
    .rv-topbar__back { width: 28px; height: 28px; }
    .rv-topbar__title { font-size: .8rem; }
    .rv-topbar__desc { font-size: .66rem; }
    .rv-viewtoggle { display: none; }

    .rv-export-btn, .rv-export-leads-btn { font-size: .66rem; padding: 4px 8px; }

    .rv-filters { border-radius: 8px; }
    .rv-filters__body { padding: 8px 10px; }

    .rv-panel { border-radius: 8px; }
    .rv-panel__head { padding: 8px 10px; font-size: .72rem; }

    .rv-datatable thead th { font-size: .58rem; letter-spacing: .3px; }
    .rv-datatable tbody td { font-size: .68rem; }
    .rv-summary td { font-size: .68rem; }

    #exportModal .modal-dialog { margin: 8px; }
}
</style>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<?php if ($chartType): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<?php endif; ?>

<script>
$(function(){
    var headers   = <?= json_encode($headers) ?>;
    var slug      = <?= json_encode($slug) ?>;
    var chartType = <?= json_encode($chartType) ?>;
    var chartInstance = null;

    var isLeadSource     = <?= json_encode(!empty($isLeadSource)) ?>;
    var allSourceColumns = <?= json_encode(array_map(fn($c) => [
        'alias'      => $c['column_alias'],
        'label'      => $c['label'],
        'is_default' => in_array($c['column_alias'], $leadDefaultExportAliases ?? [], true),
    ], array_values(array_filter($allSourceColumns ?? [], fn($c) => in_array($c['column_alias'], $leadExportAliases ?? [], true))))) ?>;
    var exportHeaders    = <?= json_encode($exportHeaders ?? $headers) ?>;
    var exportMode       = '';

    $('.rpt-select2').select2({ width: '100%', allowClear: true });

    function collectFilters(){
        var f = {};
        $('.rpt-filter').each(function(){
            var key  = $(this).data('key');
            var type = $(this).data('type') || '';
            var part = $(this).data('part') || '';
            if (part) { if (!f[key]) f[key] = {}; f[key][part] = $(this).val(); }
            else if (type === 'multi_select') { f[key] = $(this).val() || []; }
            else { f[key] = $(this).val() || ''; }
        });
        return f;
    }

    var dtColumns = headers.map(function(h){
        return {
            data: h.alias, name: h.alias,
            render: function(val){
                if (val === null || val === undefined) return '<span style="color:#c4c0d0">—</span>';
                if (h.format === 'currency') return '$' + parseFloat(val).toLocaleString('en-AU', {minimumFractionDigits: 2});
                if (h.format === 'percentage') return parseFloat(val).toFixed(2) + '%';
                if (h.format === 'number' && !isNaN(val)) return parseFloat(val).toLocaleString();
                if (h.format === 'date' && val) { var d = new Date(val); if (!isNaN(d.getTime())) return d.toLocaleDateString('en-AU'); }
                return escHtml(String(val));
            }
        };
    });

    var table = $('#reportTable').DataTable({
        processing: true, serverSide: true,
        ajax: {
            url: base_url + 'reporting/data/' + slug, type: 'POST',
            data: function(d){ d[csrfName] = csrfHash; d.report_filters = JSON.stringify(collectFilters()); },
            dataSrc: function(json){
                if (json[csrfName]) csrfHash = json[csrfName];
                if (json.csrf_token_value) csrfHash = json.csrf_token_value;
                $('#recordCount').text(json.recordsTotal + ' records');
                if (json.summary && Object.keys(json.summary).length > 0) {
                    $('#summaryRow').removeClass('d-none');
                    $('#summaryRow td').each(function(){ var a = $(this).data('alias'); if (a && json.summary[a] !== undefined) { var v = json.summary[a]; $(this).text(typeof v === 'number' ? v.toLocaleString() : v); } else { $(this).text(''); } });
                } else { $('#summaryRow').addClass('d-none').find('td').text(''); }
                return json.data || [];
            }
        },
        columns: dtColumns, pageLength: 25, lengthMenu: [10, 25, 50, 100],
        dom: '<"d-flex justify-content-between align-items-center mb-3"lBf>rt<"d-flex justify-content-between align-items-center mt-3"ip>',
        buttons: [{ extend: 'csvHtml5', text: '<i class="fas fa-download me-1"></i> CSV', className: 'btn btn-sm btn-outline-secondary' }],
        order: [],
        language: {
            processing: '<div class="d-flex align-items-center gap-2"><span class="spinner-border spinner-border-sm" style="color:var(--bs-primary)"></span> Loading...</div>',
            emptyTable: '<div style="padding:24px;text-align:center;color:var(--bs-secondary-color)"><i class="fas fa-inbox" style="font-size:1.5rem;opacity:.3;display:block;margin-bottom:8px"></i>No data</div>',
        }
    });

    $('#btnRunReport').on('click', function(){ table.ajax.reload(null, true); if (chartType) loadChart(); });
    $('#btnResetFilters').on('click', function(){ $('.rpt-filter').val('').trigger('change'); $('.rpt-select2').val(null).trigger('change'); table.ajax.reload(null, true); if (chartType) loadChart(); });

    function loadChart(){
        if (!chartType) return;
        $.getJSON(base_url + 'reporting/chart-data/' + slug + '?filters=' + encodeURIComponent(JSON.stringify(collectFilters())), function(data){
            if (chartInstance) chartInstance.destroy();
            var palette = ['#8c57ff','#16b1ff','#56ca00','#ffb400','#ff4c51','#ec4899','#06b6d4','#84cc16','#f97316','#6366f1'];
            var datasets = (data.datasets || []).map(function(ds, i){
                var c = palette[i % palette.length];
                return { label: ds.label, data: ds.data,
                    backgroundColor: chartType === 'line' ? c + '20' : palette.slice(0, ds.data.length),
                    borderColor: chartType === 'line' ? c : palette.slice(0, ds.data.length),
                    borderWidth: chartType === 'line' ? 2.5 : 1,
                    fill: chartType === 'line',
                    borderRadius: chartType === 'bar' ? 5 : 0,
                    tension: .35,
                    pointRadius: chartType === 'line' ? 3 : 0,
                    pointBackgroundColor: c,
                };
            });
            chartInstance = new Chart(document.getElementById('reportChart').getContext('2d'), {
                type: chartType,
                data: { labels: data.labels || [], datasets: datasets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 16, usePointStyle: true, pointStyleWidth: 8 } } },
                    scales: (chartType === 'bar' || chartType === 'line') ? {
                        y: { beginAtZero: true, grid: { color: '#f5f5f5', drawBorder: false }, ticks: { font: { size: 10 } } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    } : {}
                }
            });
        });
    }
    if (chartType) loadChart();

    /* View toggle */
    $('.rv-viewtoggle__btn').on('click', function(){
        var view = $(this).data('view');
        $('.rv-viewtoggle__btn').removeClass('active');
        $(this).addClass('active');
        if (view === 'table') { $('#chartCard').hide(); $('#tableCard').show(); }
        else if (view === 'chart') { $('#chartCard').show(); $('#tableCard').hide(); }
        else { $('#chartCard').show(); $('#tableCard').show(); }
    });

    /* ── Export Column Picker ── */
    function updateExportColCount(){
        var total   = $('.export-col-chk').length;
        var checked = $('.export-col-chk:checked').length;
        $('#exportColCount').text(checked + ' of ' + total + ' selected');
        $('#btnDoExport').prop('disabled', checked === 0);
    }

    function openExportModal(cols, title) {
        exportMode = title;
        $('#exportModalLabel').html('<i class="fas fa-file-excel me-1 text-success"></i> ' + title);
        var html = '';
        cols.forEach(function(col){
            var alias = col.alias;
            var label = col.label;
            var isDefault = col.is_default !== undefined ? col.is_default : false;
            var checked = isDefault ? ' checked' : '';
            html += '<div class="form-check mb-1">' +
                '<input class="form-check-input export-col-chk" type="checkbox" ' +
                'value="' + alias + '" id="exp_' + alias + '"' + checked + '>' +
                '<label class="form-check-label" for="exp_' + alias + '" ' +
                'style="font-size:.78rem;cursor:pointer">' + escHtml(label) + '</label></div>';
        });
        $('#exportColList').html(html);
        updateExportColCount();
        new bootstrap.Modal('#exportModal').show();
    }

    $('#btnExportResult').on('click', function(){
        openExportModal(exportHeaders, 'Export Result');
    });

    $('#btnExportLeads').on('click', function(){
        openExportModal(allSourceColumns, 'Export Leads');
    });

    $(document).on('change', '.export-col-chk', updateExportColCount);

    $('#exportSelectAll').on('click', function(e){
        e.preventDefault();
        $('.export-col-chk').prop('checked', true);
        updateExportColCount();
    });

    $('#exportSelectNone').on('click', function(e){
        e.preventDefault();
        $('.export-col-chk').prop('checked', false);
        updateExportColCount();
    });

    $('#btnDoExport').on('click', function(){
        var selected = [];
        $('.export-col-chk:checked').each(function(){ selected.push($(this).val()); });
        if (selected.length === 0) return;

        var filters  = encodeURIComponent(JSON.stringify(collectFilters()));
        var columns  = encodeURIComponent(JSON.stringify(selected));
        var endpoint = (exportMode === 'Export Leads') ? 'export-leads' : 'export';

        window.location.href = base_url + 'reporting/' + endpoint + '/' + slug +
            '?filters=' + filters + '&columns=' + columns;
        bootstrap.Modal.getInstance(document.getElementById('exportModal')).hide();
    });

    /* ── Percentage Columns ── */
    var numericCols = <?= json_encode($numericCols) ?>;
    var pctCounter = 0, activePctCols = [];

    function buildNumericOptions(sel){
        var h = '<option value="">-- Select --</option>';
        numericCols.forEach(function(c){ h += '<option value="' + c.alias + '"' + (c.alias == sel ? ' selected' : '') + '>' + c.label + '</option>'; });
        return h;
    }

    function rebuildTable() {
        table.destroy();
        $('#reportTable thead tr').find('.pct-th').remove();
        $('#summaryRow tr').find('.pct-td').remove();
        var allCols = dtColumns.slice();
        activePctCols.forEach(function(p){
            $('#reportTable thead tr').append('<th class="pct-th">' + escHtml(p.label) + '</th>');
            $('#summaryRow tr').append('<td class="pct-td" data-alias="' + p.id + '"></td>');
            allCols.push({ data: '_pct_' + p.id, name: '_pct_' + p.id, orderable: false, render: function(v){ return v != null ? v : '-'; } });
        });
        table = $('#reportTable').DataTable({
            processing: true, serverSide: true,
            ajax: {
                url: base_url + 'reporting/data/' + slug, type: 'POST',
                data: function(d){ d[csrfName] = csrfHash; d.report_filters = JSON.stringify(collectFilters()); },
                dataSrc: function(json){
                    if (json[csrfName]) csrfHash = json[csrfName]; if (json.csrf_token_value) csrfHash = json.csrf_token_value;
                    $('#recordCount').text(json.recordsTotal + ' records');
                    if (json.summary && Object.keys(json.summary).length > 0) { $('#summaryRow').removeClass('d-none'); $('#summaryRow td').each(function(){ var a=$(this).data('alias'); if(a&&json.summary[a]!==undefined){var v=json.summary[a];$(this).text(typeof v==='number'?v.toLocaleString():v);}else{$(this).text('');}}); } else { $('#summaryRow').addClass('d-none').find('td').text(''); }
                    var rows = json.data || [];
                    activePctCols.forEach(function(p){ rows.forEach(function(row){ var n=parseFloat(row[p.numAlias])||0, d=parseFloat(row[p.denAlias])||0; row['_pct_'+p.id]=d===0?'0.00%':(n/d*100).toFixed(2)+'%'; }); });
                    return rows;
                }
            },
            columns: allCols, pageLength: 25, lengthMenu: [10,25,50,100],
            dom: '<"d-flex justify-content-between align-items-center mb-3"lBf>rt<"d-flex justify-content-between align-items-center mt-3"ip>',
            buttons: [{ extend:'csvHtml5', text:'<i class="fas fa-download me-1"></i> CSV', className:'btn btn-sm btn-outline-secondary' }],
            order: [], language: { processing: '<span class="spinner-border spinner-border-sm" style="color:var(--bs-primary)"></span> Loading...', emptyTable: 'No data' }
        });
    }

    $('#btnAddPctCol').on('click', function(){
        pctCounter++;
        var id = 'pct_' + pctCounter;
        var h = '<div class="d-flex gap-2 align-items-center mb-2 pct-row" data-pct-id="' + id + '">'
            + '<input type="text" class="form-control form-control-sm rv-finput" placeholder="Name" value="Ratio %" data-pct-label style="flex:1">'
            + '<select class="form-select form-select-sm rv-finput" data-pct-num style="flex:1">' + buildNumericOptions('') + '</select>'
            + '<span style="color:#aba8b1;font-size:.76rem">&divide;</span>'
            + '<select class="form-select form-select-sm rv-finput" data-pct-den style="flex:1">' + buildNumericOptions('') + '</select>'
            + '<span style="color:#aba8b1;font-size:.68rem">&times;100</span>'
            + '<button class="btn btn-sm rv-run-btn pct-apply" style="font-size:.66rem;padding:2px 10px">Apply</button>'
            + '<button class="btn btn-sm rv-reset-btn pct-remove" style="font-size:.66rem;padding:2px 6px"><i class="fas fa-times"></i></button>'
            + '</div>';
        $('#pctColsList').append(h);
        $('#pctColsContainer').show();
    });

    $(document).on('click', '.pct-apply', function(){
        var $r=$(this).closest('.pct-row'), id=$r.data('pct-id'), lbl=$r.find('[data-pct-label]').val()||'%', n=$r.find('[data-pct-num]').val(), d=$r.find('[data-pct-den]').val();
        if(!n||!d){alert('Select both columns.');return;}
        var ex=activePctCols.find(function(p){return p.id===id;});
        if(ex){ex.label=lbl;ex.numAlias=n;ex.denAlias=d;}else{activePctCols.push({id:id,label:lbl,numAlias:n,denAlias:d});}
        rebuildTable();
        $r.find('.pct-apply').text('Update').css('background','#56ca00');
    });

    $(document).on('click', '.pct-remove', function(){
        var $r=$(this).closest('.pct-row'), id=$r.data('pct-id');
        activePctCols=activePctCols.filter(function(p){return p.id!==id;});
        $r.remove();
        if(!$('#pctColsList').children().length)$('#pctColsContainer').hide();
        rebuildTable();
    });
});
</script>

<?= $this->endSection() ?>
