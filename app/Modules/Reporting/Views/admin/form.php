<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="bf-hero">
        <div class="bf-hero__inner">
            <div class="d-flex align-items-center gap-3">
                <div class="bf-hero__icon">
                    <i class="fas fa-<?= $report ? 'pen-fancy' : 'plus-circle' ?>"></i>
                </div>
                <div>
                    <h4 class="bf-hero__title"><?= $report ? 'Edit Report' : 'Create Report' ?></h4>
                    <nav><ol class="breadcrumb mb-0" style="font-size:.76rem">
                        <li class="breadcrumb-item"><a href="<?= site_url('reporting/admin') ?>" class="text-decoration-none" style="color:var(--bs-primary,#8c57ff)">Report Builder</a></li>
                        <li class="breadcrumb-item active" style="color:var(--bs-secondary-color)"><?= $report ? 'Edit' : 'Create' ?></li>
                    </ol></nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Step 1: Basic Info -->
    <div class="bf-section mb-3" style="animation-delay:0ms">
        <div class="bf-section__head">
            <span class="bf-section__num">1</span>
            <span class="bf-section__label">Basic Information</span>
        </div>
        <div class="bf-section__body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="bf-label">Report Name <span class="text-danger">*</span></label>
                    <input type="text" id="rptName" class="form-control bf-input" value="<?= esc($report['name'] ?? '') ?>" placeholder="e.g. Vendor-wise Lead Summary">
                </div>
                <div class="col-md-4">
                    <label class="bf-label">Data Source <span class="text-danger">*</span></label>
                    <select id="rptSource" class="form-select bf-input">
                        <option value="">-- Select Data Source --</option>
                        <?php foreach ($sources as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= ($report && (int)$report['source_id'] === (int)$s['id']) ? 'selected' : '' ?>>
                                <?= esc($s['label']) ?> (<?= esc($s['table_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="bf-label">Visibility</label>
                    <select id="rptPublic" class="form-select bf-input">
                        <option value="1" <?= ($report && (int)($report['is_public'] ?? 1) === 1) ? 'selected' : '' ?>>Public</option>
                        <option value="0" <?= ($report && (int)($report['is_public'] ?? 1) === 0) ? 'selected' : '' ?>>Restricted</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="bf-label">Description</label>
                    <input type="text" id="rptDesc" class="form-control bf-input" value="<?= esc($report['description'] ?? '') ?>" placeholder="Short description">
                </div>
                <div class="col-md-4">
                    <label class="bf-label">Scope Field</label>
                    <select id="rptScope" class="form-select bf-input">
                        <option value="">-- None --</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="bf-label">Exportable</label>
                    <select id="rptExportable" class="form-select bf-input">
                        <option value="1" <?= ($report && (int)($report['exportable'] ?? 1) === 1) ? 'selected' : '' ?>>Yes</option>
                        <option value="0" <?= ($report && (int)($report['exportable'] ?? 1) === 0) ? 'selected' : '' ?>>No</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Access Control -->
    <div class="bf-section mb-3" id="accessCard" style="display:none;animation-delay:40ms">
        <div class="bf-section__head bf-section__head--amber">
            <span class="bf-section__num" style="background:#f59e0b;color:#fff">!</span>
            <span class="bf-section__label">Access Control</span>
        </div>
        <div class="bf-section__body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="bf-label">Allowed Groups</label>
                    <select id="rptGroups" class="form-select" multiple>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= esc($g['alias']) ?>"><?= esc($g['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="bf-label">Allowed Users</label>
                    <select id="rptUsers" class="form-select" multiple></select>
                </div>
            </div>
        </div>
    </div>

    <!-- Dynamic sections -->
    <div id="builderSections" style="display:none;">

        <!-- Joins -->
        <div class="bf-section mb-3" style="animation-delay:80ms">
            <div class="bf-section__head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="bf-section__num">2</span>
                    <span class="bf-section__label">Joins</span>
                </div>
                <small class="text-muted" style="font-size:.7rem">Select tables to join</small>
            </div>
            <div class="bf-section__body">
                <div id="joinsList" class="row g-2"></div>
            </div>
        </div>

        <!-- Columns -->
        <div class="bf-section mb-3" style="animation-delay:120ms">
            <div class="bf-section__head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="bf-section__num">3</span>
                    <span class="bf-section__label">Columns</span>
                </div>
                <small class="text-muted" style="font-size:.68rem">L = List view &nbsp; E = Export &nbsp; D = Default export</small>
            </div>
            <div class="bf-section__body">
                <div class="mb-2">
                    <input type="text" id="colSearch" class="form-control form-control-sm bf-input" placeholder="Search columns..." style="max-width:300px">
                </div>
                <div id="columnsList" class="row g-2" style="max-height:400px;overflow-y:auto;"></div>
            </div>
        </div>

        <!-- Metrics -->
        <div class="bf-section mb-3" style="animation-delay:160ms">
            <div class="bf-section__head">
                <span class="bf-section__num" style="background:#16b1ff;color:#fff">4</span>
                <span class="bf-section__label">Metrics</span>
            </div>
            <div class="bf-section__body">
                <div id="metricsList" class="row g-2"></div>
            </div>
        </div>

        <!-- Group By -->
        <div class="bf-section mb-3" style="animation-delay:200ms">
            <div class="bf-section__head">
                <span class="bf-section__num" style="background:#56ca00;color:#fff">5</span>
                <span class="bf-section__label">Group By</span>
            </div>
            <div class="bf-section__body">
                <div id="groupByList" class="d-flex flex-wrap gap-2"></div>
            </div>
        </div>

        <!-- Default Filters -->
        <div class="bf-section mb-3" style="animation-delay:240ms">
            <div class="bf-section__head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="bf-section__num">6</span>
                    <span class="bf-section__label">Default Filters</span>
                </div>
                <button type="button" class="btn btn-sm bf-btn bf-btn--outline" id="addFilterBtn"><i class="fas fa-plus me-1"></i>Add</button>
            </div>
            <div class="bf-section__body">
                <div class="mb-2">
                    <label class="bf-label">Top-level logic:</label>
                    <select id="filterLogic" class="form-select form-select-sm bf-input" style="width:100px;display:inline-block">
                        <option value="AND">AND</option>
                        <option value="OR">OR</option>
                    </select>
                </div>
                <div id="filterRules"></div>
            </div>
        </div>

        <!-- User-Facing Filters -->
        <div class="bf-section mb-3" style="animation-delay:280ms">
            <div class="bf-section__head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="bf-section__num">7</span>
                    <span class="bf-section__label">User Filters <small class="text-muted ms-2" style="font-size:.68rem">(shown to end users)</small></span>
                </div>
                <button type="button" class="btn btn-sm bf-btn bf-btn--outline" id="addUserFilterBtn"><i class="fas fa-plus me-1"></i>Add</button>
            </div>
            <div class="bf-section__body">
                <div id="userFiltersList"></div>
                <div class="text-muted small mt-1">For select/multi_select, set Options Source as <code>table.column</code> or <code>table.id:label</code></div>
            </div>
        </div>

        <!-- Order By -->
        <div class="bf-section mb-3" style="animation-delay:320ms">
            <div class="bf-section__head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="bf-section__num">8</span>
                    <span class="bf-section__label">Order By</span>
                </div>
                <button type="button" class="btn btn-sm bf-btn bf-btn--outline" id="addOrderBtn"><i class="fas fa-plus me-1"></i>Add</button>
            </div>
            <div class="bf-section__body">
                <div id="orderByList"></div>
            </div>
        </div>

        <!-- Chart Config -->
        <div class="bf-section mb-3" style="animation-delay:360ms">
            <div class="bf-section__head">
                <span class="bf-section__num" style="background:#16b1ff;color:#fff">9</span>
                <span class="bf-section__label">Chart Configuration</span>
            </div>
            <div class="bf-section__body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="bf-label">Chart Type</label>
                        <select id="rptChartType" class="form-select bf-input">
                            <option value="">None</option>
                            <option value="bar">Bar</option>
                            <option value="line">Line</option>
                            <option value="pie">Pie</option>
                            <option value="doughnut">Doughnut</option>
                        </select>
                    </div>
                    <div class="col-md-4" id="chartLabelCol" style="display:none;">
                        <label class="bf-label">Label Column</label>
                        <select id="rptChartLabel" class="form-select bf-input"></select>
                    </div>
                    <div class="col-md-5" id="chartDatasetCols" style="display:none;">
                        <label class="bf-label">Dataset Columns (metrics)</label>
                        <select id="rptChartDatasets" class="form-select bf-input" multiple></select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="bf-actions mb-3">
            <button type="button" class="btn bf-btn bf-btn--preview" id="previewBtn">
                <i class="fas fa-eye me-1"></i> Preview
            </button>
            <button type="button" class="btn bf-btn bf-btn--save" id="saveBtn">
                <i class="fas fa-save me-1"></i> <?= $report ? 'Update Report' : 'Save Report' ?>
            </button>
            <a href="<?= site_url('reporting/admin') ?>" class="btn bf-btn bf-btn--cancel">Cancel</a>
        </div>

        <!-- Preview -->
        <div class="bf-section mb-3" id="previewCard" style="display:none;">
            <div class="bf-section__head d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="bf-section__num" style="background:#56ca00;color:#fff"><i class="fas fa-table" style="font-size:.6rem"></i></span>
                    <span class="bf-section__label">Preview <small class="text-muted">(first 50 rows)</small></span>
                </div>
                <span id="previewCount" class="bf-pill bf-pill--blue"></span>
            </div>
            <div class="bf-section__body p-0">
                <div class="table-responsive">
                    <table id="previewTable" class="table table-sm mb-0 bf-preview" style="width:100%"></table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ── Hero ── */
.bf-hero {
    background: linear-gradient(135deg, #f8f7ff, #f0edff, #ebe6ff);
    border-radius: 14px;
    padding: 10px 15px;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}
.bf-hero::after {
    content: '';
    position: absolute;
    top: -30px; right: -20px;
    width: 110px; height: 110px;
    border-radius: 50%;
    background: var(--bs-primary, #8c57ff);
    opacity: .05;
}
.bf-hero__inner { position: relative; }
.bf-hero__icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--bs-primary, #8c57ff), #a78bfa);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .95rem;
    flex-shrink: 0;
}
.bf-hero__title {
    font-weight: 800;
    font-size: 1.2rem;
    margin: 0;
    letter-spacing: -.3px;
    color: var(--bs-heading-color);
}

/* ── Sections ── */
@keyframes bfSectionIn {
    from { opacity: 0; transform: translateY(10px); }
    to   { opacity: 1; transform: translateY(0); }
}
.bf-section {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    box-shadow: 0 1px 4px rgba(46, 38, 61, .04);
    overflow: hidden;
    animation: bfSectionIn .35s ease both;
}
.bf-section__head {
    background: #fafafa;
    border-bottom: 1px solid #f0f0f0;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.bf-section__head--amber { border-left: 3px solid #f59e0b; }
.bf-section__num {
    width: 26px; height: 26px;
    border-radius: 8px;
    background: var(--bs-primary, #8c57ff);
    color: #fff;
    font-size: .68rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.bf-section__label {
    font-size: .82rem;
    font-weight: 700;
    color: var(--bs-heading-color);
}
.bf-section__body { padding: 16px; }

/* ── Labels & Inputs ── */
.bf-label {
    font-size: .72rem;
    font-weight: 600;
    color: #475467;
    margin-bottom: 2px;
    display: block;
}
.bf-input {
    border-radius: 8px;
    border-color: #e2e8f0;
    font-size: .84rem;
    padding: 4px 8px;
    transition: border-color .15s, box-shadow .15s;
}
.bf-input:focus {
    border-color: var(--bs-primary, #8c57ff);
    box-shadow: 0 0 0 3px rgba(140, 87, 255, .08);
}

/* ── Buttons ── */
.bf-btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: .8rem;
    padding: 7px 16px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all .2s;
    border: none;
}
.bf-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,0,0,.1); }
.bf-btn--outline {
    background: #fff;
    color: var(--bs-heading-color);
    border: 1.5px solid #e2e0ea;
    font-size: .74rem;
    padding: 4px 12px;
}
.bf-btn--outline:hover { border-color: var(--bs-primary-border-subtle); color: var(--bs-primary); }
.bf-btn--preview { background: #f0faff; color: #0c7dba; border: 1.5px solid #b9e8ff; }
.bf-btn--preview:hover { background: #16b1ff; color: #fff; }
.bf-btn--save { background: var(--bs-primary, #8c57ff); color: #fff; }
.bf-btn--save:hover { background: #7a48e6; color: #fff; }
.bf-btn--cancel { background: #f5f5f5; color: #6d6777; }
.bf-btn--cancel:hover { background: #eee; color: #333; }
.bf-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    padding: 4px 0;
}

/* ── Filter/Order rows ── */
.filter-row, .uf-row, .order-row {
    background: #f9fafb;
    border-radius: 8px;
    padding: 6px 8px;
    border: 1px solid #f0f0f0;
}
.filter-row .form-select, .filter-row .form-control,
.uf-row .form-select, .uf-row .form-control,
.order-row .form-select, .order-row .form-control {
    border-radius: 6px;
    font-size: .78rem;
}

/* ── Preview table ── */
.bf-preview thead th {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    color: var(--bs-secondary-color, #aba8b1);
    background: #fafafa;
    padding: .5rem .75rem;
    border-bottom: 1.5px solid #eee;
    white-space: nowrap;
}
.bf-preview tbody td {
    font-size: .78rem;
    padding: .45rem .75rem;
    border-bottom: 1px solid #f5f5f5;
}
.bf-preview tbody tr:hover { background: #faf9ff; }

/* ── Pills ── */
.bf-pill {
    font-size: .65rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 6px;
    letter-spacing: .3px;
}
.bf-pill--blue { background: #daf3ff; color: #0c7dba; }

/* ── Column badges ── */
.bf-col-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px; height: 20px;
    border-radius: 4px;
    font-size: .56rem;
    font-weight: 800;
    cursor: pointer;
    background: #f0f0f0;
    color: #b0b0b0;
    border: 1px solid #e0e0e0;
    transition: all .15s;
    user-select: none;
}
.bf-col-badge--active {
    background: var(--bs-primary, #8c57ff);
    color: #fff;
    border-color: var(--bs-primary, #8c57ff);
}

/* ── Checkbox ── */
.form-check-input:checked {
    background-color: var(--bs-primary, #8c57ff);
    border-color: var(--bs-primary, #8c57ff);
}

/* ── Dark ── */
[data-bs-theme=dark] .bf-hero { background: linear-gradient(135deg, #2f2b47, #352f52); }
[data-bs-theme=dark] .bf-section { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .bf-section__head { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .bf-label { color: var(--bs-secondary-color, #a8a4b8); }
[data-bs-theme=dark] .bf-input { background: var(--bs-body-bg); border-color: var(--bs-border-color, #444267); color: var(--bs-body-color); }
[data-bs-theme=dark] .bf-preview thead th { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .bf-preview tbody td { border-color: rgba(255,255,255,.04); }
[data-bs-theme=dark] .bf-preview tbody tr:hover { background: rgba(140,87,255,.04); }
[data-bs-theme=dark] .bf-btn--outline { background: transparent; border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .bf-btn--cancel { background: rgba(255,255,255,.05); color: var(--bs-body-color); }
[data-bs-theme=dark] .filter-row,
[data-bs-theme=dark] .uf-row,
[data-bs-theme=dark] .order-row { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .bf-pill--blue { background: rgba(22,177,255,.12); color: #5cc8ff; }

/* ── Responsive ── */
@media (max-width: 768px) {
    .bf-hero { padding: 16px 18px; }
    .bf-hero__title { font-size: 1.05rem; }
    .bf-section__head { padding: 8px 12px; }
    .bf-section__body { padding: 12px; }
}
</style>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(function(){
    var meta = { columns: [], metrics: [], joins: [] };
    var existingConfig = <?= json_encode($report ? json_decode($report['config'] ?? '{}', true) : null) ?>;
    var reportId = <?= $report ? (int)$report['id'] : 'null' ?>;
    var previewDT = null;

    function toggleAccess() {
        var restricted = $('#rptPublic').val() === '0';
        $('#accessCard')[restricted ? 'show' : 'hide']();
    }
    $('#rptPublic').on('change', toggleAccess);
    toggleAccess();

    $('#rptGroups').select2({ width: '100%', placeholder: 'Select groups...' });
    $('#rptUsers').select2({
        width: '100%',
        placeholder: 'Search users...',
        minimumInputLength: 2,
        ajax: {
            url: base_url + 'reporting/admin/search-users',
            dataType: 'json',
            delay: 300,
            data: function(params) { return { q: params.term }; },
            processResults: function(data) {
                if (data.csrf_token_value) csrfHash = data.csrf_token_value;
                return { results: data.results || [] };
            }
        }
    });

    <?php if ($report): ?>
    (function(){
        var groups = <?= $report['allowed_groups'] ?? '[]' ?>;
        if (groups && groups.length) {
            groups.forEach(function(g){ $('#rptGroups option[value="' + g + '"]').prop('selected', true); });
            $('#rptGroups').trigger('change');
        }

        var users = <?= $report['allowed_users'] ?? '[]' ?>;
        if (users && users.length) {
            users.forEach(function(uid){
                var opt = new Option('User #' + uid, uid, true, true);
                $('#rptUsers').append(opt);
            });
            $('#rptUsers').trigger('change');
        }
    })();
    <?php endif; ?>

    $('#rptChartType').on('change', function(){
        var hasChart = $(this).val() !== '';
        $('#chartLabelCol, #chartDatasetCols')[hasChart ? 'show' : 'hide']();
        if (hasChart) refreshChartOptions();
    });

    function refreshChartOptions() {
        var colOpts = '<option value="">-- Select --</option>';
        meta.columns.forEach(function(c){
            if ($('.col-cb[value="' + c.column_alias + '"]').is(':checked') || $('.gb-cb[value="' + c.column_alias + '"]').is(':checked')) {
                colOpts += '<option value="' + escHtml(c.column_alias) + '">' + escHtml(c.label) + '</option>';
            }
        });
        $('#rptChartLabel').html(colOpts);

        var metOpts = '';
        meta.metrics.forEach(function(m){
            if ($('.metric-cb[value="' + m.alias + '"]').is(':checked')) {
                metOpts += '<option value="' + escHtml(m.alias) + '">' + escHtml(m.label) + '</option>';
            }
        });
        $('#rptChartDatasets').html(metOpts);
    }

    $('#rptSource').on('change', function(){
        var sourceId = $(this).val();
        if (!sourceId) { $('#builderSections').hide(); return; }

        $.getJSON(base_url + 'reporting/admin/metadata', {source_id: sourceId}, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            if (res.error !== 'No') { alert(res.message); return; }

            meta = res;
            renderJoins(res.joins);
            renderColumns(res.columns);
            renderMetrics(res.metrics);
            renderGroupByOptions(res.columns);
            renderScopeOptions(res.columns);
            $('#builderSections').show();

            if (existingConfig) {
                restoreConfig(existingConfig);
                existingConfig = null;
            }
        });
    });

    if ($('#rptSource').val()) $('#rptSource').trigger('change');

    function renderJoins(joins) {
        var html = '';
        joins.forEach(function(j){
            html += '<div class="col-md-4"><label class="form-check">' +
                '<input type="checkbox" class="form-check-input join-cb" value="' + j.id + '" data-alias="' + escHtml(j.target_alias) + '">' +
                '<span class="form-check-label">' + escHtml(j.target_table) + ' (' + escHtml(j.target_alias) + ') <span class="badge bg-label-secondary">' + escHtml(j.join_type) + '</span></span>' +
                '</label></div>';
        });
        $('#joinsList').html(html);
    }

    function renderColumns(columns) {
        var html = '';
        columns.forEach(function(c){
            var alias = escHtml(c.column_alias);
            html += '<div class="col-md-4 col-item" data-search="' + escHtml(c.label.toLowerCase()) + '">' +
                '<div class="d-flex align-items-center gap-2 py-1 px-2" style="background:#f9fafb;border-radius:6px;border:1px solid #f0f0f0">' +
                '<input type="checkbox" class="form-check-input col-cb" value="' + alias + '" data-label="' + escHtml(c.label) + '" title="Select column">' +
                '<span class="small flex-grow-1" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="' + escHtml(c.label) + '">' + escHtml(c.label) + '</span>' +
                '<span class="d-flex gap-1" style="flex-shrink:0">' +
                '<label class="bf-col-badge" title="List view"><input type="checkbox" class="list-cb" value="' + alias + '" style="display:none"><span>L</span></label>' +
                '<label class="bf-col-badge" title="Export"><input type="checkbox" class="export-cb" value="' + alias + '" style="display:none"><span>E</span></label>' +
                '<label class="bf-col-badge" title="Default export"><input type="checkbox" class="defexp-cb" value="' + alias + '" style="display:none"><span>D</span></label>' +
                '</span>' +
                '</div></div>';
        });
        $('#columnsList').html(html);

        // When main checkbox is checked, auto-check L and E
        $(document).off('change', '.col-cb').on('change', '.col-cb', function(){
            var row = $(this).closest('.col-item');
            if ($(this).is(':checked')) {
                row.find('.list-cb, .export-cb, .defexp-cb').prop('checked', true);
            } else {
                row.find('.list-cb, .export-cb, .defexp-cb').prop('checked', false);
            }
            updateBadges();
        });
        $(document).off('change', '.list-cb, .export-cb, .defexp-cb').on('change', '.list-cb, .export-cb, .defexp-cb', function(){
            var row = $(this).closest('.col-item');
            var anyChecked = row.find('.list-cb:checked, .export-cb:checked').length > 0;
            row.find('.col-cb').prop('checked', anyChecked);
            // D requires E
            if ($(this).hasClass('defexp-cb') && $(this).is(':checked')) {
                row.find('.export-cb').prop('checked', true);
            }
            if ($(this).hasClass('export-cb') && !$(this).is(':checked')) {
                row.find('.defexp-cb').prop('checked', false);
            }
            updateBadges();
        });

        function updateBadges(){
            $('.bf-col-badge').each(function(){
                var cb = $(this).find('input');
                $(this).toggleClass('bf-col-badge--active', cb.is(':checked'));
            });
        }
        updateBadges();
    }

    $('#colSearch').on('input', function(){
        var q = $(this).val().toLowerCase();
        $('.col-item').each(function(){
            $(this).toggle($(this).data('search').indexOf(q) !== -1);
        });
    });

    function renderMetrics(metrics) {
        var html = '';
        metrics.forEach(function(m){
            var badge = m.metric_type === 'formula' ? 'bg-label-warning' :
                       (m.metric_type === 'conditional_count' ? 'bg-label-info' : 'bg-label-success');
            html += '<div class="col-md-3"><label class="form-check">' +
                '<input type="checkbox" class="form-check-input metric-cb" value="' + escHtml(m.alias) + '">' +
                '<span class="form-check-label small">' + escHtml(m.label) + ' <span class="badge ' + badge + '">' + escHtml(m.metric_type) + '</span></span>' +
                '</label></div>';
        });
        $('#metricsList').html(html);
    }

    function renderGroupByOptions(columns) {
        var html = '';
        columns.filter(function(c){ return parseInt(c.is_groupable) === 1; }).forEach(function(c){
            html += '<label class="form-check">' +
                '<input type="checkbox" class="form-check-input gb-cb" value="' + escHtml(c.column_alias) + '">' +
                '<span class="form-check-label small">' + escHtml(c.label) + '</span>' +
                '</label>';
        });
        $('#groupByList').html(html);
    }

    function renderScopeOptions(columns) {
        var savedScope = <?= json_encode($report['scope_field'] ?? '') ?>;
        var html = '<option value="">-- None --</option>';
        columns.forEach(function(c){
            var sel = (savedScope === c.column_alias) ? ' selected' : '';
            html += '<option value="' + escHtml(c.column_alias) + '"' + sel + '>' + escHtml(c.label) + ' (' + escHtml(c.column_alias) + ')</option>';
        });
        $('#rptScope').html(html);
    }

    $('#addFilterBtn').on('click', function(){ addFilterRow(); });

    function addFilterRow(data) {
        var colOpts = '<option value="">-- Column --</option>';
        meta.columns.forEach(function(c){
            var sel = (data && data.column_alias === c.column_alias) ? ' selected' : '';
            colOpts += '<option value="' + escHtml(c.column_alias) + '"' + sel + '>' + escHtml(c.label) + '</option>';
        });

        var ops = ['=','!=','>','<','>=','<=','LIKE','NOT LIKE','IN','NOT IN','IS NULL','IS NOT NULL'];
        var opOpts = '';
        ops.forEach(function(op){
            var sel = (data && data.operator === op) ? ' selected' : '';
            opOpts += '<option value="' + op + '"' + sel + '>' + op + '</option>';
        });

        var val = data ? escHtml(data.value || '') : '';

        var row = $('<div class="d-flex gap-2 mb-2 align-items-center filter-row">' +
            '<select class="form-select form-select-sm filter-col" style="width:200px">' + colOpts + '</select>' +
            '<select class="form-select form-select-sm filter-op" style="width:130px">' + opOpts + '</select>' +
            '<input type="text" class="form-control form-control-sm filter-val" placeholder="Value" value="' + val + '" style="width:200px">' +
            '<button type="button" class="btn btn-sm btn-outline-danger bf-btn filter-remove" style="padding:2px 8px"><i class="fas fa-times"></i></button>' +
            '</div>');

        row.find('.filter-remove').on('click', function(){ row.remove(); });
        $('#filterRules').append(row);
    }

    $('#addUserFilterBtn').on('click', function(){ addUserFilterRow(); });

    function addUserFilterRow(data) {
        var colOpts = '<option value="">-- Column --</option>';
        meta.columns.filter(function(c){ return parseInt(c.is_filterable) === 1; }).forEach(function(c){
            var sel = (data && data.column_alias === c.column_alias) ? ' selected' : '';
            colOpts += '<option value="' + escHtml(c.column_alias) + '"' + sel + '>' + escHtml(c.label) + '</option>';
        });

        var types = ['text','select','multi_select','date_range'];
        var typeOpts = '';
        types.forEach(function(t){
            var sel = (data && data.type === t) ? ' selected' : '';
            typeOpts += '<option value="' + t + '"' + sel + '>' + t.replace('_', ' ') + '</option>';
        });

        var label = data ? escHtml(data.label || '') : '';
        var optSrc = data ? escHtml(data.options_source || '') : '';

        var row = $('<div class="d-flex gap-2 mb-2 align-items-center uf-row">' +
            '<select class="form-select form-select-sm uf-col" style="width:180px">' + colOpts + '</select>' +
            '<input type="text" class="form-control form-control-sm uf-label" placeholder="Label" value="' + label + '" style="width:140px">' +
            '<select class="form-select form-select-sm uf-type" style="width:130px">' + typeOpts + '</select>' +
            '<input type="text" class="form-control form-control-sm uf-opts" placeholder="Options source" value="' + optSrc + '" style="width:180px">' +
            '<button type="button" class="btn btn-sm btn-outline-danger bf-btn uf-remove" style="padding:2px 8px"><i class="fas fa-times"></i></button>' +
            '</div>');

        row.find('.uf-remove').on('click', function(){ row.remove(); });
        $('#userFiltersList').append(row);
    }

    $('#addOrderBtn').on('click', function(){ addOrderRow(); });

    function addOrderRow(data) {
        var colOpts = '<option value="">-- Field --</option>';
        meta.columns.forEach(function(c){
            var sel = (data && data.field === c.column_alias) ? ' selected' : '';
            colOpts += '<option value="' + escHtml(c.column_alias) + '"' + sel + '>' + escHtml(c.label) + '</option>';
        });
        meta.metrics.forEach(function(m){
            var sel = (data && data.field === m.alias) ? ' selected' : '';
            colOpts += '<option value="' + escHtml(m.alias) + '"' + sel + '>' + escHtml(m.label) + ' (metric)</option>';
        });

        var dirSel = (data && data.dir === 'DESC') ? ' selected' : '';

        var row = $('<div class="d-flex gap-2 mb-2 align-items-center order-row">' +
            '<select class="form-select form-select-sm order-field" style="width:250px">' + colOpts + '</select>' +
            '<select class="form-select form-select-sm order-dir" style="width:100px">' +
            '<option value="ASC">ASC</option><option value="DESC"' + dirSel + '>DESC</option></select>' +
            '<button type="button" class="btn btn-sm btn-outline-danger bf-btn order-remove" style="padding:2px 8px"><i class="fas fa-times"></i></button>' +
            '</div>');

        row.find('.order-remove').on('click', function(){ row.remove(); });
        $('#orderByList').append(row);
    }

    function restoreConfig(cfg) {
        (cfg.joins || []).forEach(function(jId){
            $('.join-cb[value="' + jId + '"]').prop('checked', true);
        });
        (cfg.columns || []).forEach(function(alias){
            $('.col-cb[value="' + alias + '"]').prop('checked', true);
        });
        // Restore list/export/default or fall back to columns for legacy
        var lc = cfg.list_columns || cfg.columns || [];
        var ec = cfg.export_columns || cfg.columns || [];
        var dc = cfg.default_export_columns || ec;
        lc.forEach(function(alias){ $('.list-cb[value="' + alias + '"]').prop('checked', true); });
        ec.forEach(function(alias){ $('.export-cb[value="' + alias + '"]').prop('checked', true); });
        dc.forEach(function(alias){ $('.defexp-cb[value="' + alias + '"]').prop('checked', true); });
        // Update badge styles
        $('.bf-col-badge').each(function(){
            var cb = $(this).find('input');
            $(this).toggleClass('bf-col-badge--active', cb.is(':checked'));
        });
        (cfg.metrics || []).forEach(function(alias){
            $('.metric-cb[value="' + alias + '"]').prop('checked', true);
        });
        (cfg.group_by || []).forEach(function(alias){
            $('.gb-cb[value="' + alias + '"]').prop('checked', true);
        });
        if (cfg.filters && cfg.filters.logic) {
            $('#filterLogic').val(cfg.filters.logic);
            (cfg.filters.rules || []).forEach(function(r){ addFilterRow(r); });
        }
        (cfg.order_by || []).forEach(function(ob){ addOrderRow(ob); });
        (cfg.user_filters || []).forEach(function(uf){ addUserFilterRow(uf); });

        <?php if ($report): ?>
        var chartType = <?= json_encode($report['chart_type'] ?? '') ?>;
        var chartConfig = <?= $report['chart_config'] ?? '{}' ?>;
        if (chartType) {
            $('#rptChartType').val(chartType).trigger('change');
            setTimeout(function(){
                if (chartConfig.label_column) $('#rptChartLabel').val(chartConfig.label_column);
                if (chartConfig.dataset_columns) {
                    chartConfig.dataset_columns.forEach(function(dc){
                        $('#rptChartDatasets option[value="' + dc + '"]').prop('selected', true);
                    });
                }
            }, 200);
        }
        <?php endif; ?>
    }

    function collectConfig() {
        var columns = []; $('.col-cb:checked').each(function(){ columns.push($(this).val()); });
        var listColumns = []; $('.list-cb:checked').each(function(){ listColumns.push($(this).val()); });
        var exportColumns = []; $('.export-cb:checked').each(function(){ exportColumns.push($(this).val()); });
        var defaultExportColumns = []; $('.defexp-cb:checked').each(function(){ defaultExportColumns.push($(this).val()); });
        var metrics = []; $('.metric-cb:checked').each(function(){ metrics.push($(this).val()); });
        var joins   = []; $('.join-cb:checked').each(function(){ joins.push(parseInt($(this).val())); });
        var groupBy = []; $('.gb-cb:checked').each(function(){ groupBy.push($(this).val()); });

        var rules = [];
        $('.filter-row').each(function(){
            var col = $(this).find('.filter-col').val();
            var op  = $(this).find('.filter-op').val();
            var val = $(this).find('.filter-val').val();
            if (col) rules.push({column_alias: col, operator: op, value: val});
        });

        var userFilters = [];
        $('.uf-row').each(function(){
            var col   = $(this).find('.uf-col').val();
            var label = $(this).find('.uf-label').val();
            var type  = $(this).find('.uf-type').val();
            var opts  = $(this).find('.uf-opts').val();
            if (col) userFilters.push({key: col, column_alias: col, label: label || col, type: type, options_source: opts});
        });

        var orderBy = [];
        $('.order-row').each(function(){
            var f = $(this).find('.order-field').val();
            var d = $(this).find('.order-dir').val();
            if (f) orderBy.push({field: f, dir: d});
        });

        var chartType = $('#rptChartType').val();
        var chartConfig = {};
        if (chartType) {
            chartConfig = {
                label_column: $('#rptChartLabel').val() || '',
                dataset_columns: $('#rptChartDatasets').val() || [],
            };
        }

        var allowedGroups = $('#rptGroups').val() || [];
        var allowedUsers = ($('#rptUsers').val() || []).map(function(v){ return parseInt(v); });

        return {
            source_id:              parseInt($('#rptSource').val()),
            name:                   $('#rptName').val().trim(),
            description:            $('#rptDesc').val().trim(),
            is_public:              parseInt($('#rptPublic').val()),
            scope_field:            $('#rptScope').val().trim(),
            exportable:             parseInt($('#rptExportable').val()),
            columns:                columns,
            list_columns:           listColumns,
            export_columns:         exportColumns,
            default_export_columns: defaultExportColumns,
            metrics:                metrics,
            joins:          joins,
            group_by:       groupBy,
            filters:        { logic: $('#filterLogic').val(), rules: rules },
            user_filters:   userFilters,
            order_by:       orderBy,
            chart_type:     chartType,
            chart_config:   chartConfig,
            allowed_groups: allowedGroups,
            allowed_users:  allowedUsers,
        };
    }

    $('#previewBtn').on('click', function(){
        var cfg = collectConfig();
        if (!cfg.source_id) { alert('Select a data source'); return; }
        if (!cfg.columns.length && !cfg.metrics.length) { alert('Select at least one column or metric'); return; }

        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Loading...');

        $.post(base_url + 'reporting/admin/preview', {
            [csrfName]: csrfHash,
            payload: JSON.stringify(cfg)
        }, function(res){
            btn.prop('disabled', false).html('<i class="fas fa-eye me-1"></i> Preview');
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;

            if (res.error !== 'No') { alert(res.message || 'Preview failed'); return; }

            renderPreview(res.headers, res.data, res.total);
        }, 'json').fail(function(){
            btn.prop('disabled', false).html('<i class="fas fa-eye me-1"></i> Preview');
            alert('Preview request failed');
        });
    });

    function renderPreview(headers, data, total) {
        if (previewDT) { previewDT.destroy(); $('#previewTable').empty(); }

        var dtColumns = headers.map(function(h){
            return {
                data: h.alias,
                title: h.label,
                render: function(val){
                    if (val === null || val === undefined) return '-';
                    if (h.format === 'currency') return '$' + parseFloat(val).toLocaleString('en-AU', {minimumFractionDigits: 2});
                    if (h.format === 'percentage') return parseFloat(val).toFixed(2) + '%';
                    if (h.format === 'number') return parseFloat(val).toLocaleString();
                    return escHtml(String(val));
                }
            };
        });

        previewDT = $('#previewTable').DataTable({
            data: data,
            columns: dtColumns,
            paging: false,
            searching: false,
            info: false,
            ordering: false,
        });

        $('#previewCount').text(total + ' total rows');
        $('#previewCard').show();
    }

    $('#saveBtn').on('click', function(){
        var cfg = collectConfig();
        if (!cfg.name) { alert('Enter a report name'); return; }
        if (!cfg.source_id) { alert('Select a data source'); return; }
        if (!cfg.columns.length && !cfg.metrics.length) { alert('Select at least one column or metric'); return; }

        var btn = $(this);
        btn.prop('disabled', true);

        var url = reportId
            ? base_url + 'reporting/admin/update/' + reportId
            : base_url + 'reporting/admin/store';

        $.post(url, {
            [csrfName]: csrfHash,
            payload: JSON.stringify(cfg)
        }, function(res){
            btn.prop('disabled', false);
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;

            if (res.error === 'No') {
                if (typeof show_success_alert === 'function') show_success_alert('Success', res.message);
                if (!reportId && res.id) {
                    reportId = res.id;
                    window.history.replaceState(null, '', base_url + 'reporting/admin/edit/' + res.id);
                }
            } else {
                alert(res.message || 'Save failed');
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            alert('Save request failed');
        });
    });

});
</script>

<?= $this->endSection() ?>
