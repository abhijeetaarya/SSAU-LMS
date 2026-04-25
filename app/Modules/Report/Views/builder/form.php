<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<?php
    $isEdit = !empty($report);
    $rpt    = $report ?? [];
    $decode = function($key) use ($rpt) {
        $v = $rpt[$key] ?? '[]';
        return is_array($v) ? $v : (json_decode($v, true) ?: []);
    };
    $existingColumns  = $decode('columns');
    $existingJoins    = $decode('joins');
    $existingFilters  = $decode('filters');
    $existingDefaults = $decode('default_filters');
    $existingGroupBy  = $decode('group_by');
    $existingOrderBy  = $decode('order_by');
    $existingChartCfg = $decode('chart_config');

    // Build category-grouped tables from ReportMeta
    $meta = \Modules\Report\Config\ReportMeta::class;
    $tablesByCategory = $meta::getTablesByCategory();
    $allTablesMeta    = $meta::TABLES;
    $friendlyOps      = $meta::FRIENDLY_OPERATORS;
    $friendlyAggs     = $meta::FRIENDLY_AGGREGATES;
    $scopeFields      = $meta::SCOPE_FIELDS;
?>

<style>
/* ── Stepper ── */
.rb-stepper {
    display: flex; gap: 0; overflow-x: auto;
    border-radius: 12px; border: 1px solid #e5e7eb;
    background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.rb-step {
    flex: 1; text-align: center; padding: 14px 10px; cursor: pointer;
    position: relative; font-size: .78rem; font-weight: 600;
    color: #98a2b3; transition: all .25s; border-right: 1px solid #e5e7eb;
    min-width: 110px; user-select: none;
}
.rb-step:last-child { border-right: none; }
.rb-step .rb-step-num {
    display: inline-flex; align-items: center; justify-content: center;
    width: 28px; height: 28px; border-radius: 50%;
    background: #f2f4f7; color: #98a2b3;
    font-size: .72rem; font-weight: 700; margin-bottom: 4px;
    transition: all .25s;
}
.rb-step .rb-step-label { display: block; font-size: .68rem; font-weight: 500; letter-spacing: .2px; }
.rb-step:hover { background: #f9fafb; color: #475467; }
.rb-step.active { background: #696cff; color: #fff; }
.rb-step.active .rb-step-num { background: rgba(255,255,255,.2); color: #fff; }
.rb-step.completed { color: #027a48; }
.rb-step.completed .rb-step-num { background: #ecfdf3; color: #027a48; }
.rb-step.completed .rb-step-num::after {
    content: '\f00c'; font-family: 'Font Awesome 5 Free'; font-weight: 900;
    font-size: .6rem;
}
.rb-step.completed .rb-step-num .num-text { display: none; }

/* ── Panels & sections ── */
.rb-panel { display: none; animation: rbFadeIn .3s ease; }
.rb-panel.active { display: block; }
@keyframes rbFadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

.rb-section {
    border: 1px solid #e5e7eb; border-radius: 10px;
    padding: 18px 20px; margin-bottom: 16px;
    background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.03);
}
.rb-section-header {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #f2f4f7;
}
.rb-section-title {
    font-size: .78rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .5px; color: #344054; margin: 0;
    display: flex; align-items: center; gap: 6px;
}
.rb-section-title i { color: #696cff; font-size: .82rem; }
.rb-section-hint {
    font-size: .72rem; color: #98a2b3; margin: 0 0 10px 0; line-height: 1.4;
}

/* ── Add button ── */
.rb-add-btn {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: .74rem; font-weight: 600; color: #696cff;
    background: #f4f3ff; border: 1px solid #d9d6fe; border-radius: 6px;
    padding: 4px 10px; cursor: pointer; transition: all .15s;
    text-decoration: none;
}
.rb-add-btn:hover { background: #ede9fe; color: #5b21b6; border-color: #c4b5fd; }
.rb-add-btn i { font-size: .7rem; }

/* ── Dynamic rows ── */
.rb-row {
    display: flex; gap: 8px; align-items: center; margin-bottom: 6px;
    padding: 6px 8px; border-radius: 6px;
    background: #f9fafb; border: 1px solid #f2f4f7;
    transition: border-color .15s, background .15s;
}
.rb-row:hover { border-color: #d0d5dd; background: #fff; }
.rb-row .form-control, .rb-row .form-select { font-size: .78rem; padding: 5px 10px; border-radius: 6px; }
.rb-row .form-control:focus, .rb-row .form-select:focus { border-color: #696cff; box-shadow: 0 0 0 2px rgba(105,108,255,.12); }

/* Flex cells */
.rb-row .rb-cell { min-width: 0; }
.rb-row .rb-cell .select2-container { width: 100% !important; }
.rb-row .rb-cell .select2-container .select2-selection { font-size: .78rem; min-height: 30px; border-radius: 6px; }
.rb-row .rb-cell .select2-container .select2-selection__rendered { line-height: 28px; padding-left: 8px; }
.rb-row .rb-cell .select2-container .select2-selection__arrow { height: 28px; }

/* ── Remove button ── */
.btn-remove {
    width: 26px; height: 26px; padding: 0; border-radius: 6px;
    border: 1px solid #fecdca; background: #fef3f2; color: #f04438;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .68rem; cursor: pointer; transition: all .15s; flex-shrink: 0;
}
.btn-remove:hover { background: #fee4e2; border-color: #f04438; color: #b42318; }

/* ── Column dropdown ── */
.col-dropdown { font-size: .78rem; padding: 5px 10px; }
.col-dropdown optgroup { font-weight: 700; font-size: .72rem; color: #696cff; }

/* ── Form labels ── */
.form-label { font-size: .78rem; font-weight: 500; color: #475467; margin-bottom: 4px; }

/* ── Sticky footer ── */
.rb-footer {
    position: sticky; bottom: 0; z-index: 10;
    background: rgba(255,255,255,.95); backdrop-filter: blur(8px);
    border-top: 1px solid #e5e7eb; padding: 12px 20px;
    display: flex; justify-content: space-between; align-items: center;
    border-radius: 0 0 10px 10px;
    box-shadow: 0 -2px 8px rgba(0,0,0,.04);
}
.rb-footer .btn { border-radius: 8px; font-size: .82rem; font-weight: 600; padding: 7px 20px; }

/* ── Access badges ── */
.access-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 16px; font-size: .78rem; font-weight: 500;
    background: #eff8ff; color: #175cd3; border: 1px solid #b2ddff;
    margin: 0 4px 4px 0; cursor: default;
}
.access-badge .badge-remove {
    cursor: pointer; font-size: .65rem; color: #175cd3; opacity: .6;
    transition: opacity .15s; margin-left: 2px;
}
.access-badge .badge-remove:hover { opacity: 1; }

/* ── Group checkboxes ── */
.group-check {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-size: .78rem;
    background: #f9fafb; border: 1px solid #e5e7eb;
    cursor: pointer; transition: all .15s; user-select: none;
}
.group-check:hover { border-color: #b2ddff; background: #f0f9ff; }
.group-check input:checked ~ .group-label { color: #175cd3; font-weight: 600; }
.group-check:has(input:checked) { border-color: #b2ddff; background: #eff8ff; }
.group-label { font-weight: 400; color: #475467; }

/* ── Preview ── */
.preview-table th {
    font-size: .72rem; font-weight: 600; color: #fff;
    background: #344054; padding: .5rem .65rem;
    text-transform: uppercase; letter-spacing: .3px;
}
.preview-table td { font-size: .78rem; padding: .45rem .65rem; border-bottom: 1px solid #f2f4f7; }
.preview-table tbody tr:hover { background: #f8f9fb; }

/* ── Schedule cards ── */
.sched-card {
    display: flex; gap: 10px; align-items: flex-start;
    padding: 14px 16px; border-radius: 10px; margin-bottom: 10px;
    background: #fffaeb; border: 1px solid #fedf89;
    flex-wrap: wrap; transition: border-color .15s;
}
.sched-card:hover { border-color: #f79009; }
.sched-card .form-control, .sched-card .form-select {
    font-size: .78rem; padding: 5px 10px; border-radius: 6px;
    background: #fff;
}
.sched-field { min-width: 0; }
.sched-field label { font-size: .7rem; font-weight: 600; color: #93370d; margin-bottom: 3px; text-transform: uppercase; letter-spacing: .3px; }

/* ── Column header row ── */
.rb-cols-header {
    display: flex; gap: 8px; padding: 0 8px 6px; margin-bottom: 4px;
    border-bottom: 1px solid #e5e7eb;
}
.rb-cols-header span {
    font-size: .68rem; font-weight: 600; text-transform: uppercase;
    letter-spacing: .4px; color: #98a2b3; white-space: nowrap; overflow: hidden;
    text-overflow: ellipsis;
}

/* ── Condition rows (sub-rows beneath column) ── */
.rb-conditions-wrap {
    margin: 0 0 6px 30px;
}
.rb-condition-row {
    display: flex; gap: 8px; align-items: center;
    margin-bottom: 4px; padding: 5px 8px;
    border-radius: 6px; background: #fef9ef; border: 1px dashed #f5c542;
    font-size: .76rem;
}
.rb-condition-row .form-control,
.rb-condition-row .form-select { font-size: .76rem; padding: 4px 8px; border-radius: 6px; }
.rb-condition-row .cond-label {
    font-size: .68rem; font-weight: 600; color: #93370d; text-transform: uppercase;
    letter-spacing: .3px; white-space: nowrap;
}
.rb-cond-add {
    display: inline-flex; align-items: center; gap: 4px;
    font-size: .7rem; font-weight: 600; color: #93370d;
    background: #fef9ef; border: 1px dashed #f5c542; border-radius: 5px;
    padding: 3px 8px; cursor: pointer; margin-left: 30px; margin-top: 2px;
    transition: all .15s;
}
.rb-cond-add:hover { background: #fdf0d5; border-color: #e5a500; }
.rb-col-wrapper { margin-bottom: 6px; }
/* ── Formula input ── */
.rb-formula-row {
    margin: 0 0 6px 30px; padding: 5px 8px;
    border-radius: 6px; background: #f0f9ff; border: 1px dashed #7dd3fc;
    font-size: .76rem;
}
.rb-formula-row .form-control { font-size: .76rem; padding: 4px 8px; border-radius: 6px; font-family: monospace; }
.rb-formula-row .formula-label {
    font-size: .68rem; font-weight: 600; color: #0369a1; text-transform: uppercase;
    letter-spacing: .3px; white-space: nowrap;
}
.rb-row-num {
    width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0;
    background: #f2f4f7; color: #98a2b3; font-size: .65rem; font-weight: 700;
    display: inline-flex; align-items: center; justify-content: center;
}

/* ── Empty state ── */
.rb-empty {
    text-align: center; padding: 30px 20px; color: #98a2b3;
}
.rb-empty i { font-size: 2rem; margin-bottom: 8px; display: block; opacity: .4; }
.rb-empty span { font-size: .78rem; }

/* ── Page header ── */
.hdr-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-size: .8rem; font-weight: 600;
    border: 1px solid; transition: all .15s; text-decoration: none; cursor: pointer;
}
.hdr-btn-back { background: #fff; color: #344054; border-color: #d0d5dd; }
.hdr-btn-back:hover { background: #f2f4f7; color: #101828; text-decoration: none; }

/* ── Refresh button ── */
.btn-refresh {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: .74rem; font-weight: 600; color: #027a48;
    background: #ecfdf3; border: 1px solid #a6f4c5; border-radius: 6px;
    padding: 5px 12px; cursor: pointer; transition: all .15s;
}
.btn-refresh:hover { background: #d1fadf; border-color: #6ce9a6; }
.btn-refresh i { font-size: .7rem; }

/* ── Connected tables badges ── */
.connected-badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 12px; font-size: .72rem; font-weight: 500;
    background: #f0f9ff; color: #026aa2; border: 1px solid #b9e6fe;
    margin: 0 4px 4px 0;
}
.connected-badge i { font-size: .65rem; }

/* ── Advanced toggle ── */
.adv-toggle {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: .72rem; color: #98a2b3; cursor: pointer;
    padding: 4px 10px; border-radius: 6px; border: 1px solid #e5e7eb;
    background: #fff; transition: all .15s;
}
.adv-toggle:hover { color: #696cff; border-color: #d9d6fe; }
.adv-toggle.active { color: #696cff; background: #f4f3ff; border-color: #d9d6fe; }

/* ── Table card picker ── */
.table-card {
    padding: 12px 16px; border-radius: 8px; border: 2px solid #e5e7eb;
    cursor: pointer; transition: all .2s; background: #fff;
}
.table-card:hover { border-color: #b2ddff; background: #f0f9ff; }
.table-card.selected { border-color: #696cff; background: #f4f3ff; box-shadow: 0 0 0 3px rgba(105,108,255,.12); }
.table-card .tc-label { font-size: .82rem; font-weight: 600; color: #101828; margin-bottom: 2px; }
.table-card .tc-desc { font-size: .7rem; color: #98a2b3; line-height: 1.3; }
.table-card .tc-cat { font-size: .62rem; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; color: #696cff; margin-bottom: 4px; }

/* ── Tooltip for column descriptions ── */
.col-desc-tip { font-size: .68rem; color: #98a2b3; font-style: italic; margin-top: 1px; }

/* ── Preset badges ── */
.rb-presets-bar {
    display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 0;
    border-bottom: 1px solid #f2f4f7; margin-bottom: 12px;
}
.rb-presets-bar .presets-label {
    font-size: .72rem; font-weight: 600; color: #667085;
    display: flex; align-items: center; gap: 4px; margin-right: 4px;
}
.rb-preset-btn {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: .72rem; font-weight: 600; padding: 4px 12px;
    border-radius: 16px; border: 1px solid #e5e7eb;
    background: #fff; color: #344054; cursor: pointer;
    transition: all .18s; white-space: nowrap;
}
.rb-preset-btn:hover { border-color: #696cff; background: #f4f3ff; color: #696cff; }
.rb-preset-btn.added { border-color: #a6f4c5; background: #ecfdf3; color: #027a48; pointer-events: none; opacity: .65; }
.rb-preset-btn i { font-size: .65rem; }

/* ── Percentage config row ── */
.rb-pct-row {
    display: flex; gap: 8px; align-items: center;
    padding: 8px 12px; margin: 4px 0 2px 0;
    background: #f0f9ff; border: 1px solid #b9e6fe; border-radius: 6px;
    font-size: .74rem;
}
.rb-pct-row label { font-weight: 600; color: #026aa2; margin: 0; white-space: nowrap; font-size: .72rem; }
.rb-pct-row select { max-width: 200px; font-size: .76rem; }
</style>

<div class="container-fluid py-3">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold">
                <i class="fas fa-<?= $isEdit ? 'pen' : 'plus-circle' ?> me-2" style="color:#696cff;"></i><?= esc($title) ?>
            </h5>
            <div class="text-muted" style="font-size:.8rem">
                <?= $isEdit ? 'Modify report configuration, access, and scheduling.' : 'Configure a new dynamic report step by step.' ?>
            </div>
        </div>
        <a href="<?= site_url('reports/builder') ?>" class="hdr-btn hdr-btn-back">
            <i class="fas fa-arrow-left"></i> Back to Reports
        </a>
    </div>

    <!-- Stepper -->
    <div class="rb-stepper mb-3" id="stepper">
        <div class="rb-step active" data-step="1">
            <span class="rb-step-num"><span class="num-text">1</span></span>
            <span class="rb-step-label">Choose Data</span>
        </div>
        <div class="rb-step" data-step="2">
            <span class="rb-step-num"><span class="num-text">2</span></span>
            <span class="rb-step-label">Select Columns</span>
        </div>
        <div class="rb-step" data-step="3">
            <span class="rb-step-num"><span class="num-text">3</span></span>
            <span class="rb-step-label">Filters</span>
        </div>
        <div class="rb-step" data-step="4">
            <span class="rb-step-num"><span class="num-text">4</span></span>
            <span class="rb-step-label">Grouping & Charts</span>
        </div>
        <div class="rb-step" data-step="5">
            <span class="rb-step-num"><span class="num-text">5</span></span>
            <span class="rb-step-label">Access & Preview</span>
        </div>
        <div class="rb-step" data-step="6">
            <span class="rb-step-num"><span class="num-text">6</span></span>
            <span class="rb-step-label">Scheduling</span>
        </div>
    </div>

    <form id="reportForm">

        <!-- ═══ STEP 1: Choose Data ═══ -->
        <div class="rb-panel active" data-panel="1">
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-info-circle"></i> Report Details</h6>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Report Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" value="<?= esc($rpt['name'] ?? '') ?>" required placeholder="e.g. Sales Rep Performance">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control form-control-sm" value="<?= esc($rpt['description'] ?? '') ?>" placeholder="Brief description of what this report shows">
                    </div>
                </div>
            </div>

            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-database"></i> What data do you want to report on?</h6>
                </div>
                <p class="rb-section-hint">Choose the primary data source for your report. You can include related data in the next step.</p>
                <input type="hidden" name="base_table" id="base_table" value="<?= esc($rpt['base_table'] ?? '') ?>">
                <input type="hidden" name="base_alias" id="base_alias" value="<?= esc($rpt['base_alias'] ?? 't') ?>">
                <div class="row g-2" id="tableCards">
                    <?php foreach ($tablesByCategory as $cat => $catTables): ?>
                        <?php foreach ($catTables as $tbl => $meta): ?>
                        <div class="col-md-4 col-lg-3">
                            <div class="table-card <?= ($rpt['base_table'] ?? '') === $tbl ? 'selected' : '' ?>"
                                 data-table="<?= esc($tbl) ?>" data-alias="<?= esc($meta['alias']) ?>">
                                <div class="tc-cat"><?= esc($cat) ?></div>
                                <div class="tc-label"><?= esc($meta['label']) ?></div>
                                <div class="tc-desc"><?= esc($meta['description']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="rb-section">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold"><i class="fas fa-shield-alt me-1 text-muted"></i> Restrict data by sales rep?</label>
                        <div class="form-check form-switch mt-1">
                            <input type="checkbox" name="auto_scope" id="autoScope" class="form-check-input" value="1" <?= !empty($rpt['data_scope_field']) ? 'checked' : '' ?>>
                            <label class="form-check-label" style="font-size:.78rem;">Yes — each sales rep only sees their own leads</label>
                        </div>
                        <input type="hidden" name="data_scope_field" id="data_scope_field" value="<?= esc($rpt['data_scope_field'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Export</label>
                        <div class="form-check form-switch mt-1">
                            <input type="checkbox" name="exportable" class="form-check-input" value="1" <?= ($rpt['exportable'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" style="font-size:.78rem;">Allow Excel export for this report</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ STEP 2: Select Columns ═══ -->
        <div class="rb-panel" data-panel="2">
            <!-- Connected tables info -->
            <div class="rb-section" id="connectedTablesSection" style="display:none;">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-link"></i> Connected Data Sources</h6>
                </div>
                <p class="rb-section-hint">These tables are automatically linked based on the columns you've selected.</p>
                <div id="connectedTablesBadges"></div>
            </div>

            <!-- Columns -->
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-columns"></i> Report Columns</h6>
                    <span class="rb-add-btn" id="addColumn"><i class="fas fa-plus"></i> Add Column</span>
                </div>
                <p class="rb-section-hint">Choose the fields to include in your report. Columns from all related data sources are available.</p>
                <div class="rb-presets-bar" id="presetsBar" style="display:none;">
                    <span class="presets-label"><i class="fas fa-magic"></i> Quick Add:</span>
                </div>
                <div class="rb-cols-header" id="columnsHeader" style="display:none;">
                    <span style="flex:2.5;">Field</span>
                    <span style="flex:1.5;">Display Label</span>
                    <span style="flex:1;">Summarise</span>
                    <span style="flex:1;">Format</span>
                    <span style="flex:0 0 60px;">Condition</span>
                    <span style="width:26px;"></span>
                </div>
                <div id="columnsContainer">
                    <?php if (empty($existingColumns)): ?>
                    <div class="rb-empty" id="noColumnsMsg"><i class="fas fa-columns"></i><span>Click <b>"Add Column"</b> to select fields for your report</span></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Advanced Mode (hidden by default) -->
            <div class="text-end mb-2">
                <span class="adv-toggle" id="advToggle"><i class="fas fa-cog"></i> Advanced Mode</span>
            </div>
            <div class="rb-section" id="advJoinsSection" style="display:none;">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-link"></i> Manual Table Joins</h6>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn-refresh" id="btnRefreshCols"><i class="fas fa-sync-alt"></i> Refresh Columns</button>
                        <span class="rb-add-btn" id="addJoin"><i class="fas fa-plus"></i> Add Join</span>
                    </div>
                </div>
                <p class="rb-section-hint">For advanced users: manually configure table joins. This overrides automatic join detection.</p>
                <div class="rb-cols-header" id="joinsHeader" style="display:none;">
                    <span style="flex:.6;">Type</span>
                    <span style="flex:1.5;">Table</span>
                    <span style="flex:.5;">Alias</span>
                    <span style="flex:3;">ON Condition</span>
                    <span style="width:26px;"></span>
                </div>
                <div id="joinsContainer"></div>
            </div>
        </div>

        <!-- ═══ STEP 3: Filters ═══ -->
        <div class="rb-panel" data-panel="3">
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-filter"></i> User Filters</h6>
                    <span class="rb-add-btn" id="addFilter"><i class="fas fa-plus"></i> Add Filter</span>
                </div>
                <p class="rb-section-hint">Add filters that report viewers can use to narrow results (e.g. by date range, state, or status).</p>
                <div class="rb-cols-header" id="filtersHeader" style="display:none;">
                    <span style="flex:1.5;">Field</span>
                    <span style="flex:1;">Display Label</span>
                    <span style="flex:.8;">Filter Type</span>
                    <span style="width:26px;"></span>
                </div>
                <div id="filtersContainer"></div>
            </div>
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-lock"></i> Pre-set Conditions</h6>
                    <span class="rb-add-btn" id="addDefault"><i class="fas fa-plus"></i> Add Condition</span>
                </div>
                <p class="rb-section-hint">These conditions are always applied automatically and hidden from report viewers. Use them to pre-filter data (e.g. only show active leads).</p>
                <div class="rb-cols-header" id="defaultsHeader" style="display:none;">
                    <span style="flex:2;">Field</span>
                    <span style="flex:1;">Condition</span>
                    <span style="flex:2;">Value</span>
                    <span style="width:26px;"></span>
                </div>
                <div id="defaultsContainer"></div>
            </div>
        </div>

        <!-- ═══ STEP 4: Grouping & Charts ═══ -->
        <div class="rb-panel" data-panel="4">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="rb-section" style="height:100%;">
                        <div class="rb-section-header">
                            <h6 class="rb-section-title"><i class="fas fa-layer-group"></i> Group By</h6>
                            <span class="rb-add-btn" id="addGroupBy"><i class="fas fa-plus"></i> Add</span>
                        </div>
                        <p class="rb-section-hint">Group rows together by a field to create summary reports (e.g. group by State to see totals per state).</p>
                        <div id="groupByContainer"></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="rb-section" style="height:100%;">
                        <div class="rb-section-header">
                            <h6 class="rb-section-title"><i class="fas fa-sort-amount-down"></i> Sort By</h6>
                            <span class="rb-add-btn" id="addOrderBy"><i class="fas fa-plus"></i> Add</span>
                        </div>
                        <p class="rb-section-hint">Choose how results are sorted (e.g. newest first, highest amount first).</p>
                        <div id="orderByContainer"></div>
                    </div>
                </div>
            </div>
            <div class="rb-section mt-3">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-chart-pie"></i> Chart</h6>
                </div>
                <p class="rb-section-hint">Optionally add a visual chart alongside the table.</p>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Chart Type</label>
                        <select name="chart_type" class="form-select form-select-sm">
                            <option value="">Table Only</option>
                            <?php foreach (['bar' => 'Bar Chart + Table', 'line' => 'Line Chart + Table', 'pie' => 'Pie Chart + Table', 'doughnut' => 'Doughnut Chart + Table'] as $ct => $ctLabel): ?>
                            <option value="<?= $ct ?>" <?= ($rpt['chart_type'] ?? '') === $ct ? 'selected' : '' ?>><?= $ctLabel ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Label Column</label>
                        <select name="chart_label_column" class="form-select form-select-sm col-dropdown-alias s2-chart">
                            <option value="">-- Select --</option>
                        </select>
                        <div class="text-muted mt-1" style="font-size:.7rem;">The field used for labels (X-axis or segments)</div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Value Columns</label>
                        <select name="chart_dataset_columns" class="form-select form-select-sm col-dropdown-alias s2-chart" multiple style="min-height:60px;">
                        </select>
                        <div class="text-muted mt-1" style="font-size:.7rem;">Numeric columns to plot (Ctrl+click to select multiple)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ STEP 5: Access & Preview ═══ -->
        <div class="rb-panel" data-panel="5">
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-users-cog"></i> Who can view this report?</h6>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold"><i class="fas fa-user-shield me-1 text-muted"></i>User Groups</label>
                        <div class="d-flex flex-wrap gap-2 mt-1">
                            <?php foreach ($groups as $g): ?>
                            <label class="group-check">
                                <input type="checkbox" class="form-check-input chk-group" value="<?= esc($g['name']) ?>" <?= in_array($g['name'], $assignedGroups) ? 'checked' : '' ?>>
                                <span class="group-label"><?= esc($g['display_name'] ?? $g['name']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold"><i class="fas fa-user-plus me-1 text-muted"></i>Individual Users</label>
                        <div class="input-group input-group-sm mb-2 mt-1">
                            <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted" style="font-size:.72rem;"></i></span>
                            <input type="text" id="userSearch" class="form-control border-start-0" placeholder="Search users by name or email...">
                            <button type="button" class="btn btn-outline-primary" id="btnSearchUser" style="border-radius:0 6px 6px 0;"><i class="fas fa-plus me-1"></i>Add</button>
                        </div>
                        <div id="userAccessList">
                            <?php foreach ($assignedUsers as $au): ?>
                            <span class="access-badge user-badge" data-uid="<?= (int)$au['user_id'] ?>">
                                <i class="fas fa-user" style="font-size:.65rem;"></i>
                                <?= esc($au['alias_name'] ?? $au['email'] ?? '') ?>
                                <i class="fas fa-times badge-remove" onclick="$(this).parent().remove();"></i>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-play-circle"></i> Data Preview</h6>
                    <button type="button" id="btnPreview" class="rb-add-btn" style="background:#ecfdf3;color:#027a48;border-color:#a6f4c5;">
                        <i class="fas fa-play"></i> Run Preview
                    </button>
                </div>
                <div id="previewArea">
                    <div class="rb-empty"><i class="fas fa-table"></i><span>Click <b>"Run Preview"</b> to see the first 10 rows of your report</span></div>
                </div>
                <div class="table-responsive">
                    <table id="previewTable" class="table table-sm mb-0 preview-table d-none"></table>
                </div>
            </div>
        </div>

        <!-- ═══ STEP 6: Scheduling ═══ -->
        <div class="rb-panel" data-panel="6">
            <div class="rb-section">
                <div class="rb-section-header">
                    <h6 class="rb-section-title"><i class="fas fa-clock"></i> Email Schedules</h6>
                    <span class="rb-add-btn" id="addSchedule"><i class="fas fa-plus"></i> Add Schedule</span>
                </div>
                <p class="rb-section-hint">
                    <i class="fas fa-info-circle me-1"></i>
                    Automatically email this report to recipients on a recurring basis. Reports are generated as Excel attachments.
                </p>
                <div id="schedulesContainer">
                    <?php if (empty($schedules ?? [])): ?>
                    <div class="rb-empty" id="noSchedulesMsg"><i class="fas fa-calendar-alt"></i><span>No schedules configured. Click <b>"Add Schedule"</b> to create one.</span></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sticky Footer -->
        <div class="rb-footer">
            <button type="button" id="btnPrev" class="btn btn-outline-secondary d-none">
                <i class="fas fa-chevron-left me-1"></i> Previous
            </button>
            <div class="ms-auto d-flex gap-2">
                <button type="button" id="btnNext" class="btn btn-primary">
                    Next <i class="fas fa-chevron-right ms-1"></i>
                </button>
                <button type="submit" id="btnSave" class="btn btn-success d-none">
                    <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update' : 'Save' ?> Report
                </button>
            </div>
        </div>
    </form>
</div>

<script>
$(function(){
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';
    var baseUrl  = '<?= site_url() ?>';
    var isEdit   = <?= $isEdit ? 'true' : 'false' ?>;
    var reportId = <?= (int)($rpt['id'] ?? 0) ?>;
    var currentStep = 1, totalSteps = 6;
    var advancedMode = false;

    var availableColumns = [];

    var allowedTables = <?= json_encode($tables) ?>;
    var tablesMeta = <?= json_encode($allTablesMeta) ?>;
    var friendlyOps = <?= json_encode($friendlyOps) ?>;
    var friendlyAggs = <?= json_encode($friendlyAggs) ?>;
    var columnPresets = <?= json_encode(\Modules\Report\Config\ReportMeta::COLUMN_PRESETS) ?>;

    function csrf(d){ d[csrfName]=csrfHash; return d; }
    function updateCsrf(r){ if(r&&r[csrfName]) csrfHash=r[csrfName]; }
    function esc(s){ return $('<span>').text(s||'').html(); }

    function initSelect2(container){
        var s2ColOpts = {
            width:'100%',
            placeholder:'-- Choose a field --',
            allowClear:true,
            templateResult: function(data){
                if(!data.element) return data.text;
                var desc = $(data.element).data('desc');
                if(!desc) return data.text;
                return $('<span>'+esc(data.text)+'<br><small style="color:#98a2b3;font-size:.7rem;">'+esc(desc)+'</small></span>');
            }
        };
        $(container||document).find('.s2-col').not('.select2-hidden-accessible').select2(s2ColOpts);
        $(container||document).find('.s2-col-cond').not('.select2-hidden-accessible').select2(s2ColOpts);
        $(container||document).find('.s2-tbl').not('.select2-hidden-accessible').select2({ width:'100%', placeholder:'-- Select Table --', allowClear:true });
        $(container||document).find('.s2-chart').not('.select2-hidden-accessible').select2({ width:'100%', allowClear:true });
    }

    // ══════════ TABLE CARD SELECTION ══════════

    $(document).on('click', '.table-card', function(){
        $('.table-card').removeClass('selected');
        $(this).addClass('selected');
        var tbl = $(this).data('table');
        var alias = $(this).data('alias');
        $('#base_table').val(tbl);
        $('#base_alias').val(alias);
        loadAvailableColumns();
    });

    // ══════════ COLUMN DROPDOWN HELPERS ══════════

    function buildColumnOptions(selectedVal){
        var html = '<option value="">-- Choose a field --</option>';
        var groups = {};
        availableColumns.forEach(function(c){
            if(!groups[c.group]) groups[c.group] = [];
            groups[c.group].push(c);
        });
        Object.keys(groups).forEach(function(g){
            html += '<optgroup label="'+esc(g)+'">';
            groups[g].forEach(function(c){
                var sel = c.value===selectedVal?' selected':'';
                html += '<option value="'+esc(c.value)+'"'+sel+' data-desc="'+esc(c.description||'')+'" data-format="'+esc(c.format||'text')+'" data-table="'+esc(c.table||'')+'" data-column="'+esc(c.column||'')+'">'+esc(c.label)+'</option>';
            });
            html += '</optgroup>';
        });
        return html;
    }

    function buildTableOptions(selectedVal){
        var html = '<option value="">-- Select Table --</option>';
        Object.keys(allowedTables).forEach(function(t){
            var meta = tablesMeta[t]||{};
            html += '<option value="'+t+'"'+(t===selectedVal?' selected':'')+'>'+(meta.label||allowedTables[t])+' ('+t+')</option>';
        });
        return html;
    }

    function refreshAllColumnDropdowns(){
        $('.col-dropdown, .s2-col-cond').each(function(){
            var cur = $(this).val();
            if($(this).hasClass('select2-hidden-accessible')) $(this).select2('destroy');
            $(this).html(buildColumnOptions(cur));
        });
        initSelect2();
        refreshAliasDropdowns();
        updateConnectedTables();
    }

    function refreshAliasDropdowns(){
        var aliases = [];
        $('#columnsContainer .rb-row').each(function(){
            var alias = $(this).find('[data-key="alias"]').val();
            var label = $(this).find('[data-key="label"]').val() || alias;
            if(alias) aliases.push({alias:alias, label:label});
        });

        var curLabel = $('[name="chart_label_column"]').val();
        var curDataset = $('[name="chart_dataset_columns"]').val() || [];

        var html = '<option value="">-- Select --</option>';
        aliases.forEach(function(a){
            html += '<option value="'+esc(a.alias)+'">'+esc(a.label)+'</option>';
        });
        $('[name="chart_label_column"]').html(html).val(curLabel);

        var mhtml = '';
        aliases.forEach(function(a){
            mhtml += '<option value="'+esc(a.alias)+'"'+(curDataset.indexOf(a.alias)>-1?' selected':'')+'>'+esc(a.label)+'</option>';
        });
        $('[name="chart_dataset_columns"]').html(mhtml);
    }

    function updateConnectedTables(){
        var baseTable = $('#base_table').val();
        var tables = {};
        if(baseTable && tablesMeta[baseTable]) tables[baseTable] = tablesMeta[baseTable].label;

        $('#columnsContainer .rb-row').each(function(){
            var field = $(this).find('[data-key="field"]').val()||'';
            var opt = $(this).find('[data-key="field"] option:selected');
            var tbl = opt.data('table');
            if(tbl && tablesMeta[tbl]) tables[tbl] = tablesMeta[tbl].label;
        });

        var keys = Object.keys(tables);
        if(keys.length > 1){
            var html = '';
            keys.forEach(function(k){
                var icon = k===baseTable ? 'fa-database' : 'fa-link';
                html += '<span class="connected-badge"><i class="fas '+icon+'"></i> '+esc(tables[k])+'</span>';
            });
            $('#connectedTablesBadges').html(html);
            $('#connectedTablesSection').show();
        } else {
            $('#connectedTablesSection').hide();
        }
    }

    function loadAvailableColumns(callback){
        var baseTable = $('#base_table').val();
        var baseAlias = $('#base_alias').val() || 't';
        if(!baseTable){ availableColumns = []; refreshAllColumnDropdowns(); return; }

        var manualJoins = [];
        if(advancedMode){
            $('#joinsContainer .rb-row').each(function(){
                var t = $(this).find('[data-key="table"]').val();
                var a = $(this).find('[data-key="alias"]').val();
                if(t && a) manualJoins.push({table:t, alias:a});
            });
        }

        var postData = {
            base_table: baseTable,
            base_alias: baseAlias,
            joins: JSON.stringify(manualJoins),
            include_related: advancedMode ? 0 : 1
        };
        postData[csrfName] = csrfHash;

        $.ajax({
            url: baseUrl+'reports/builder/all-columns',
            type:'POST', data:postData, dataType:'json',
            success: function(cols){
                updateCsrf(cols);
                availableColumns = cols || [];
                refreshAllColumnDropdowns();
                renderPresetButtons();
                if(callback) callback();
            }
        });
    }

    // ══════════ DYNAMIC ROW BUILDERS ══════════

    function toggleHeader(containerId, headerId) {
        var hasRows = $(containerId + ' .rb-col-wrapper').length > 0 || $(containerId + ' .rb-row').length > 0;
        $(headerId).toggle(hasRows);
    }

    function buildConditionRowHtml(cond){
        cond = cond||{};
        var condOpOptions = '';
        ['=','!=','>','<','>=','<=','LIKE','NOT LIKE'].forEach(function(op){
            condOpOptions += '<option value="'+op+'"'+((cond.condition_operator||'=')===op?' selected':'')+'>'+op+'</option>';
        });
        var joinOptions = '<option value="AND"'+((cond.condition_join||'AND')==='AND'?' selected':'')+'>AND</option>'
            +'<option value="OR"'+((cond.condition_join)==='OR'?' selected':'')+'>OR</option>';
        return '<div class="rb-condition-row">'
            +'<div class="rb-cell" style="flex:0 0 65px;"><select class="form-select" data-cond-key="condition_join">'+joinOptions+'</select></div>'
            +'<div class="rb-cell" style="flex:2;"><select class="form-select col-dropdown s2-col-cond" data-cond-key="condition_field">'+buildColumnOptions(cond.condition_field||'')+'</select></div>'
            +'<div class="rb-cell" style="flex:.6;"><select class="form-select" data-cond-key="condition_operator">'+condOpOptions+'</select></div>'
            +'<div class="rb-cell" style="flex:1.5;"><input type="text" class="form-control" placeholder="Value" value="'+esc(cond.condition_value||'')+'" data-cond-key="condition_value"></div>'
            +'<button type="button" class="btn-remove-cond"><i class="fas fa-times"></i></button>'
            +'</div>';
    }

    function buildAliasOptions(selectedVal){
        var html = '<option value="">-- Select Column --</option>';
        $('#columnsContainer .rb-col-wrapper').each(function(){
            var alias = $(this).find('[data-key="alias"]').val();
            var label = $(this).find('[data-key="label"]').val() || alias;
            if(alias){
                var sel = alias===selectedVal ? ' selected' : '';
                html += '<option value="'+esc(alias)+'"'+sel+'>'+esc(label)+' ('+esc(alias)+')</option>';
            }
        });
        return html;
    }

    function refreshPctDropdowns(){
        $('.pct-alias-select').each(function(){
            var cur = $(this).val();
            $(this).html(buildAliasOptions(cur));
        });
    }

    function renderPresetButtons(){
        var baseTable = $('#base_table').val();
        var presets = columnPresets[baseTable] || [];
        var $bar = $('#presetsBar');
        $bar.find('.rb-preset-btn').remove();
        if(!presets.length){ $bar.hide(); return; }

        presets.forEach(function(p, idx){
            var btn = '<button type="button" class="rb-preset-btn" data-preset-idx="'+idx+'" data-preset-table="'+esc(baseTable)+'">'
                +'<i class="fas '+esc(p.icon||'fa-plus')+'" style="color:'+esc(p.color||'#696cff')+'"></i> '+esc(p.name)
                +'</button>';
            $bar.append(btn);
        });
        $bar.show();
        markAddedPresets();
    }

    function markAddedPresets(){
        var existingAliases = [];
        $('#columnsContainer .rb-col-wrapper').each(function(){
            var a = $(this).find('[data-key="alias"]').val();
            if(a) existingAliases.push(a);
        });
        $('.rb-preset-btn').each(function(){
            var tbl = $(this).data('preset-table');
            var idx = $(this).data('preset-idx');
            var presets = columnPresets[tbl] || [];
            var p = presets[idx];
            if(p && existingAliases.indexOf(p.col.alias) > -1){
                $(this).addClass('added').html('<i class="fas fa-check" style="color:#027a48"></i> '+esc(p.name));
            } else {
                $(this).removeClass('added');
            }
        });
    }

    function addColumnRow(data){
        data = data||{};
        $('#noColumnsMsg').remove();
        var aggOptions = '';
        Object.keys(friendlyAggs).forEach(function(k){
            aggOptions += '<option value="'+k+'"'+(data.aggregate===k?' selected':'')+'>'+esc(friendlyAggs[k])+'</option>';
        });
        // Migrate legacy single condition to conditions array
        var conditions = data.conditions || [];
        if(typeof conditions === 'string') try{ conditions = JSON.parse(conditions); }catch(e){ conditions = []; }
        if(!conditions.length && data.condition_field){
            conditions = [{condition_field:data.condition_field, condition_operator:data.condition_operator||'=', condition_value:data.condition_value||'', condition_join:'AND'}];
        }
        var hasCondition = conditions.length > 0;
        var isFormula = (data.format === 'formula');

        var h = '<div class="rb-col-wrapper">'
            +'<div class="rb-row">'
            +'<div class="rb-cell" style="flex:2.5;"><select class="form-select col-dropdown s2-col" data-key="field">'+buildColumnOptions(data.field||'')+'</select></div>'
            +'<div class="rb-cell" style="flex:1.5;"><input type="text" class="form-control" placeholder="Display label" value="'+esc(data.label||'')+'" data-key="label"></div>'
            +'<input type="hidden" data-key="alias" value="'+esc(data.alias||'')+'">'
            +'<div class="rb-cell" style="flex:1;"><select class="form-select agg-select" data-key="aggregate">'+aggOptions+'</select></div>'
            +'<div class="rb-cell" style="flex:1;"><select class="form-select fmt-select" data-key="format">'
            +'<option value="text"'+(data.format==='text'?' selected':'')+'>Text</option>'
            +'<option value="number"'+(data.format==='number'?' selected':'')+'>Number</option>'
            +'<option value="currency"'+(data.format==='currency'?' selected':'')+'>Currency</option>'
            +'<option value="date"'+(data.format==='date'?' selected':'')+'>Date</option>'
            +'<option value="percentage"'+(data.format==='percentage'?' selected':'')+'>Percentage</option>'
            +'<option value="formula"'+(data.format==='formula'?' selected':'')+'>Formula</option></select></div>'
            +'<div class="rb-cell" style="flex:0 0 60px;text-align:center;">'
            +'<button type="button" class="btn btn-sm btn-cond-toggle'+(hasCondition?' active':'')+'" title="Add condition filter" style="font-size:.68rem;padding:3px 8px;border-radius:5px;border:1px solid #d0d5dd;background:'+(hasCondition?'#fef9ef':'#f9fafb')+';color:'+(hasCondition?'#93370d':'#98a2b3')+';"><i class="fas fa-filter"></i></button>'
            +'</div>'
            +'<button type="button" class="btn-remove"><i class="fas fa-times"></i></button>'
            +'</div>'
            +'<div class="rb-conditions-wrap" style="'+(hasCondition?'':'display:none;')+'">';

        conditions.forEach(function(c){ h += buildConditionRowHtml(c); });
        var isPct = (data.format === 'percentage');
        h += '</div>'
            +'<button type="button" class="rb-cond-add" style="'+(hasCondition?'':'display:none;')+'"><i class="fas fa-plus"></i> Add Condition</button>'
            +'<div class="rb-formula-row" style="'+(isFormula?'':'display:none;')+'">'
            +'<span class="formula-label"><i class="fas fa-calculator me-1"></i>Formula</span>'
            +'<input type="text" class="form-control mt-1" placeholder="e.g. COUNT(CASE WHEN l.feedback = \'Close\' THEN l.id END) * 100.0 / NULLIF(COUNT(l.id), 0)" value="'+esc(data.formula||'')+'" data-key="formula">'
            +'</div>'
            +'<div class="rb-pct-row" style="'+(isPct?'':'display:none;')+'">'
            +'<i class="fas fa-percentage" style="color:#6941c6;"></i>'
            +'<label>Numerator:</label>'
            +'<select class="form-select form-select-sm pct-alias-select" data-key="pct_numerator">'+buildAliasOptions(data.pct_numerator||'')+'</select>'
            +'<span style="color:#98a2b3;font-size:.8rem;">÷</span>'
            +'<label>Denominator:</label>'
            +'<select class="form-select form-select-sm pct-alias-select" data-key="pct_denominator">'+buildAliasOptions(data.pct_denominator||'')+'</select>'
            +'<span style="color:#98a2b3;font-size:.72rem;">× 100</span>'
            +'</div>'
            +'</div>';
        $('#columnsContainer').append(h);
        toggleHeader('#columnsContainer', '#columnsHeader');
    }

    function addJoinRow(data){
        data = data||{};
        var h = '<div class="rb-row">'
            +'<div class="rb-cell" style="flex:.6;"><select class="form-select" data-key="type">'
            +'<option value="left"'+(data.type==='left'?' selected':'')+'>LEFT</option>'
            +'<option value="inner"'+(data.type==='inner'?' selected':'')+'>INNER</option>'
            +'<option value="right"'+(data.type==='right'?' selected':'')+'>RIGHT</option></select></div>'
            +'<div class="rb-cell" style="flex:1.5;"><select class="form-select s2-tbl" data-key="table">'+buildTableOptions(data.table||'')+'</select></div>'
            +'<div class="rb-cell" style="flex:.5;"><input type="text" class="form-control" placeholder="e.g. sl" value="'+esc(data.alias||'')+'" data-key="alias" style="font-family:monospace;"></div>'
            +'<div class="rb-cell" style="flex:3;"><input type="text" class="form-control" placeholder="e.g. sl.lead_id = t.id" value="'+esc(data.on||'')+'" data-key="on" style="font-family:monospace;font-size:.76rem;"></div>'
            +'<button type="button" class="btn-remove"><i class="fas fa-times"></i></button>'
            +'</div>';
        $('#joinsContainer').append(h);
        toggleHeader('#joinsContainer', '#joinsHeader');
    }

    function addFilterRow(data){
        data = data||{};
        var h = '<div class="rb-row">'
            +'<input type="hidden" data-key="key" value="'+esc(data.key||'')+'">'
            +'<input type="hidden" data-key="options_source" value="'+esc(data.options_source||'')+'">'
            +'<div class="rb-cell" style="flex:1.5;"><select class="form-select col-dropdown s2-col" data-key="field">'+buildColumnOptions(data.field||'')+'</select></div>'
            +'<div class="rb-cell" style="flex:1;"><input type="text" class="form-control" placeholder="Display label" value="'+esc(data.label||'')+'" data-key="label"></div>'
            +'<div class="rb-cell" style="flex:.8;"><select class="form-select" data-key="type">'
            +'<option value="date_range"'+(data.type==='date_range'?' selected':'')+'>Date Range</option>'
            +'<option value="select"'+(data.type==='select'?' selected':'')+'>Dropdown</option>'
            +'<option value="multi_select"'+(data.type==='multi_select'?' selected':'')+'>Multi-Select</option>'
            +'<option value="text"'+(data.type==='text'?' selected':'')+'>Text Search</option></select></div>'
            +'<button type="button" class="btn-remove"><i class="fas fa-times"></i></button>'
            +'</div>';
        $('#filtersContainer').append(h);
        toggleHeader('#filtersContainer', '#filtersHeader');
    }

    function addDefaultRow(data){
        data = data||{};
        var opOptions = '';
        Object.keys(friendlyOps).forEach(function(k){
            var sel = (data.operator||'')===k ? ' selected' : '';
            opOptions += '<option value="'+esc(k)+'"'+sel+'>'+esc(friendlyOps[k])+'</option>';
        });
        var hideValue = (data.operator==='IS NULL'||data.operator==='IS NOT NULL');
        var h = '<div class="rb-row">'
            +'<div class="rb-cell" style="flex:2;"><select class="form-select col-dropdown s2-col" data-key="field">'+buildColumnOptions(data.field||'')+'</select></div>'
            +'<div class="rb-cell" style="flex:1;"><select class="form-select op-select" data-key="operator">'+opOptions+'</select></div>'
            +'<div class="rb-cell val-cell" style="flex:2;'+(hideValue?'display:none;':'')+'"><input type="text" class="form-control" placeholder="Value" value="'+esc(data.value||'')+'" data-key="value"></div>'
            +'<button type="button" class="btn-remove"><i class="fas fa-times"></i></button>'
            +'</div>';
        $('#defaultsContainer').append(h);
        toggleHeader('#defaultsContainer', '#defaultsHeader');
    }

    function addGroupByRow(val){
        var h = '<div class="rb-row">'
            +'<div class="rb-cell" style="flex:1;"><select class="form-select col-dropdown s2-col">'+buildColumnOptions(val||'')+'</select></div>'
            +'<button type="button" class="btn-remove"><i class="fas fa-times"></i></button></div>';
        $('#groupByContainer').append(h);
    }

    function addOrderByRow(data){
        data = data||{};
        var h = '<div class="rb-row">'
            +'<div class="rb-cell" style="flex:2;"><select class="form-select col-dropdown s2-col" data-key="field">'+buildColumnOptions(data.field||'')+'</select></div>'
            +'<div class="rb-cell" style="flex:1;"><select class="form-select" data-key="dir"><option value="ASC"'+(data.dir==='ASC'?' selected':'')+'>Ascending (A → Z, oldest first)</option><option value="DESC"'+(data.dir==='DESC'?' selected':'')+'>Descending (Z → A, newest first)</option></select></div>'
            +'<button type="button" class="btn-remove"><i class="fas fa-times"></i></button></div>';
        $('#orderByContainer').append(h);
    }

    // ══════════ SCHEDULE ROW BUILDER ══════════

    function addScheduleRow(data){
        data = data||{};
        $('#noSchedulesMsg').remove();
        var emailTo = data.email_to || '';
        if(Array.isArray(emailTo)) emailTo = emailTo.join(', ');

        var h = '<div class="rb-row sched-card">'
            +'<div class="sched-field" style="flex:1;min-width:130px;">'
            +'<label>Frequency</label>'
            +'<select class="form-select form-select-sm" data-key="frequency" onchange="toggleScheduleFields(this)">'
            +'<option value="daily"'+(data.frequency==='daily'?' selected':'')+'>Daily</option>'
            +'<option value="weekly"'+(data.frequency==='weekly'?' selected':'')+'>Weekly</option>'
            +'<option value="monthly"'+(data.frequency==='monthly'?' selected':'')+'>Monthly</option>'
            +'</select></div>'
            +'<div class="sched-field sched-dow" style="flex:.8;min-width:100px;'+(data.frequency!=='weekly'?'display:none;':'')+'">'
            +'<label>Day of Week</label>'
            +'<select class="form-select form-select-sm" data-key="day_of_week">'
            +['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(function(d,i){return '<option value="'+i+'"'+((data.day_of_week||1)==i?' selected':'')+'>'+d+'</option>';}).join('')
            +'</select></div>'
            +'<div class="sched-field sched-dom" style="flex:.7;min-width:80px;'+(data.frequency!=='monthly'?'display:none;':'')+'">'
            +'<label>Day of Month</label>'
            +'<input type="number" class="form-control form-control-sm" data-key="day_of_month" min="1" max="28" value="'+(data.day_of_month||1)+'">'
            +'</div>'
            +'<div class="sched-field" style="flex:.7;min-width:90px;">'
            +'<label>Send Time</label>'
            +'<input type="time" class="form-control form-control-sm" data-key="send_time" value="'+(data.send_time||'08:00')+'">'
            +'</div>'
            +'<div class="sched-field" style="flex:2.5;min-width:200px;">'
            +'<label>Email Recipients</label>'
            +'<input type="text" class="form-control form-control-sm" data-key="email_to" placeholder="user@example.com, user2@example.com" value="'+esc(emailTo)+'">'
            +'</div>'
            +'<div class="sched-field" style="flex:.5;min-width:60px;">'
            +'<label>Active</label>'
            +'<select class="form-select form-select-sm" data-key="status"><option value="1"'+((data.status||1)==1?' selected':'')+'>Yes</option><option value="0"'+((data.status||1)==0?' selected':'')+'>No</option></select>'
            +'</div>'
            +'<div style="padding-top:18px;flex:0;"><button type="button" class="btn-remove"><i class="fas fa-times"></i></button></div>'
            +'</div>';
        $('#schedulesContainer').append(h);
    }

    window.toggleScheduleFields = function(el){
        var $row = $(el).closest('.rb-row');
        var freq = $(el).val();
        $row.find('.sched-dow').toggle(freq==='weekly');
        $row.find('.sched-dom').toggle(freq==='monthly');
    };

    // ══════════ LOAD EXISTING DATA ══════════

    function loadExistingData(){
        <?php foreach ($existingJoins as $j): ?>
        addJoinRow(<?= json_encode($j) ?>);
        <?php endforeach; ?>

        <?php if (!empty($existingJoins)): ?>
        advancedMode = true;
        $('#advToggle').addClass('active');
        $('#advJoinsSection').show();
        <?php endif; ?>

        loadAvailableColumns(function(){
            <?php foreach ($existingColumns as $c): ?>
            addColumnRow(<?= json_encode($c) ?>);
            <?php endforeach; ?>
            <?php foreach ($existingFilters as $f): ?>
            addFilterRow(<?= json_encode($f) ?>);
            <?php endforeach; ?>
            <?php foreach ($existingDefaults as $d): ?>
            addDefaultRow(<?= json_encode($d) ?>);
            <?php endforeach; ?>
            <?php foreach ($existingGroupBy as $g): ?>
            addGroupByRow(<?= json_encode($g) ?>);
            <?php endforeach; ?>
            <?php foreach ($existingOrderBy as $o): ?>
            addOrderByRow(<?= json_encode($o) ?>);
            <?php endforeach; ?>

            var chartLabel = '<?= esc($existingChartCfg['label_column'] ?? '') ?>';
            var chartDataset = <?= json_encode($existingChartCfg['dataset_columns'] ?? []) ?>;
            refreshAliasDropdowns();
            $('[name="chart_label_column"]').val(chartLabel);
            $('[name="chart_dataset_columns"]').val(chartDataset);

            initSelect2();
            refreshPctDropdowns();
            markAddedPresets();
        });

        <?php foreach ($schedules ?? [] as $sch): ?>
        addScheduleRow(<?= json_encode([
            'frequency'    => $sch['frequency'],
            'day_of_week'  => $sch['day_of_week'],
            'day_of_month' => $sch['day_of_month'],
            'send_time'    => $sch['send_time'],
            'email_to'     => json_decode($sch['email_to'] ?? '[]', true) ?: [],
            'status'       => $sch['status'],
        ]) ?>);
        <?php endforeach; ?>
    }

    initSelect2();
    if($('#base_table').val()){
        loadExistingData();
    }

    // ══════════ EVENT HANDLERS ══════════

    $('#btnRefreshCols').on('click', function(){ loadAvailableColumns(); });
    $('#addColumn').on('click', function(){ addColumnRow(); initSelect2('#columnsContainer .rb-col-wrapper:last'); });
    $('#addJoin').on('click', function(){ addJoinRow(); initSelect2('#joinsContainer'); });
    $('#addFilter').on('click', function(){ addFilterRow(); initSelect2('#filtersContainer'); });
    $('#addDefault').on('click', function(){ addDefaultRow(); initSelect2('#defaultsContainer'); });
    $('#addGroupBy').on('click', function(){ addGroupByRow(''); initSelect2('#groupByContainer'); });
    $('#addOrderBy').on('click', function(){ addOrderByRow(); initSelect2('#orderByContainer'); });
    $('#addSchedule').on('click', function(){ addScheduleRow(); });

    // Advanced mode toggle
    $('#advToggle').on('click', function(){
        advancedMode = !advancedMode;
        $(this).toggleClass('active', advancedMode);
        $('#advJoinsSection').toggle(advancedMode);
        if(advancedMode) loadAvailableColumns();
    });

    $(document).on('click', '.btn-remove', function(){
        var $wrapper = $(this).closest('.rb-col-wrapper');
        var $target = $wrapper.length ? $wrapper : $(this).closest('.rb-row');
        $target.find('.select2-hidden-accessible').select2('destroy');
        $target.fadeOut(200, function(){
            $(this).remove();
            toggleHeader('#columnsContainer', '#columnsHeader');
            toggleHeader('#joinsContainer', '#joinsHeader');
            toggleHeader('#filtersContainer', '#filtersHeader');
            toggleHeader('#defaultsContainer', '#defaultsHeader');
            refreshAliasDropdowns();
            refreshPctDropdowns();
            markAddedPresets();
            updateConnectedTables();
        });
    });

    // Auto-fill alias & label from selected column
    $(document).on('change', '#columnsContainer .col-dropdown', function(){
        var row = $(this).closest('.rb-row');
        var val = $(this).val();
        var opt = $(this).find('option:selected');
        if(val){
            var parts = val.split('.');
            var colName = parts[parts.length-1];
            if(!row.find('[data-key="alias"]').val()){
                row.find('[data-key="alias"]').val(colName);
            }
            if(!row.find('[data-key="label"]').val()){
                row.find('[data-key="label"]').val(opt.text() || colName.replace(/_/g, ' ').replace(/\b\w/g, function(c){ return c.toUpperCase(); }));
            }
            var fmt = opt.data('format');
            if(fmt && fmt !== 'text'){
                row.find('[data-key="format"]').val(fmt);
            }
        }
        refreshAliasDropdowns();
        refreshPctDropdowns();
        updateConnectedTables();
    });

    // Auto-fill filter key & label from column, and options_source
    $(document).on('change', '#filtersContainer .col-dropdown', function(){
        var row = $(this).closest('.rb-row');
        var val = $(this).val();
        var opt = $(this).find('option:selected');
        if(val){
            var parts = val.split('.');
            var colName = parts[parts.length-1];
            if(!row.find('[data-key="key"]').val()){
                row.find('[data-key="key"]').val(colName);
            }
            if(!row.find('[data-key="label"]').val()){
                row.find('[data-key="label"]').val(opt.text() || colName.replace(/_/g, ' ').replace(/\b\w/g, function(c){ return c.toUpperCase(); }));
            }
            var tbl = opt.data('table');
            if(tbl){
                row.find('[data-key="options_source"]').val(tbl+'.'+colName);
            }
            var fmt = opt.data('format');
            if(fmt === 'date'){
                row.find('[data-key="type"]').val('date_range');
            }
        }
    });

    // Hide/show value field based on operator
    $(document).on('change', '.op-select', function(){
        var op = $(this).val();
        var $valCell = $(this).closest('.rb-row').find('.val-cell');
        if(op === 'IS NULL' || op === 'IS NOT NULL'){
            $valCell.hide().find('input').val('');
        } else {
            $valCell.show();
        }
    });

    // Toggle conditions panel for a column
    $(document).on('click', '.btn-cond-toggle', function(){
        var $wrapper = $(this).closest('.rb-col-wrapper');
        var $condWrap = $wrapper.find('.rb-conditions-wrap');
        var $addBtn = $wrapper.find('.rb-cond-add');
        var isVisible = $condWrap.is(':visible');
        $condWrap.toggle(!isVisible);
        $addBtn.toggle(!isVisible);
        $(this).toggleClass('active', !isVisible)
            .css({'background': !isVisible ? '#fef9ef' : '#f9fafb', 'color': !isVisible ? '#93370d' : '#98a2b3'});
        if(!isVisible && $condWrap.find('.rb-condition-row').length === 0){
            $condWrap.append(buildConditionRowHtml({condition_join:'AND'}));
            initSelect2($wrapper);
        }
    });

    // Add another condition row
    $(document).on('click', '.rb-cond-add', function(){
        var $wrapper = $(this).closest('.rb-col-wrapper');
        $wrapper.find('.rb-conditions-wrap').append(buildConditionRowHtml({condition_join:'AND'}));
        initSelect2($wrapper);
    });

    // Remove single condition row
    $(document).on('click', '.btn-remove-cond', function(){
        var $wrapper = $(this).closest('.rb-col-wrapper');
        $(this).closest('.rb-condition-row').remove();
        if($wrapper.find('.rb-condition-row').length === 0){
            $wrapper.find('.rb-conditions-wrap').hide();
            $wrapper.find('.rb-cond-add').hide();
            $wrapper.find('.btn-cond-toggle').removeClass('active')
                .css({'background':'#f9fafb','color':'#98a2b3'});
        }
    });

    // Toggle formula / percentage inputs when format changes
    $(document).on('change', '.fmt-select', function(){
        var $wrapper = $(this).closest('.rb-col-wrapper');
        var val = $(this).val();
        $wrapper.find('.rb-formula-row').toggle(val === 'formula');
        $wrapper.find('.rb-pct-row').toggle(val === 'percentage');
        if(val === 'percentage') refreshPctDropdowns();
    });

    // Preset button click
    $(document).on('click', '.rb-preset-btn:not(.added)', function(){
        var tbl = $(this).data('preset-table');
        var idx = $(this).data('preset-idx');
        var presets = columnPresets[tbl] || [];
        var p = presets[idx];
        if(!p) return;
        addColumnRow(JSON.parse(JSON.stringify(p.col)));
        initSelect2('#columnsContainer .rb-col-wrapper:last');
        refreshPctDropdowns();
        markAddedPresets();
        refreshAliasDropdowns();
    });

    // ══════════ STEPPER ══════════

    function goToStep(step){
        if(step < 1 || step > totalSteps) return;
        if(step > currentStep && !validateStep(currentStep)) return;
        currentStep = step;
        $('.rb-step').each(function(){
            var s = $(this).data('step');
            $(this).removeClass('active completed');
            if(s === currentStep) $(this).addClass('active');
            else if(s < currentStep) $(this).addClass('completed');
        });
        $('.rb-panel').removeClass('active');
        $('.rb-panel[data-panel="'+currentStep+'"]').addClass('active');
        $('#btnPrev').toggleClass('d-none', currentStep === 1);
        $('#btnNext').toggleClass('d-none', currentStep === totalSteps);
        $('#btnSave').toggleClass('d-none', currentStep !== totalSteps);
        $('html,body').animate({scrollTop: $('.rb-stepper').offset().top - 20}, 200);
    }

    function validateStep(step){
        if(step === 1){
            if(!$('[name="name"]').val().trim()){ show_error_alert('Report name is required.'); return false; }
            if(!$('#base_table').val()){ show_error_alert('Please select a data source.'); return false; }
        }
        if(step === 2){
            if($('#columnsContainer .rb-row').length === 0){ show_error_alert('Add at least one column.'); return false; }
        }
        return true;
    }

    $('#btnNext').on('click', function(){ goToStep(currentStep + 1); });
    $('#btnPrev').on('click', function(){ goToStep(currentStep - 1); });
    $('.rb-step').on('click', function(){ var t = $(this).data('step'); if(t <= currentStep+1) goToStep(t); });

    // ══════════ COLLECT FORM DATA ══════════

    function collectRows(container, keys){
        var rows = [];
        var $items;
        if($(container).find('.rb-col-wrapper').length > 0){
            $items = $(container).find('.rb-col-wrapper');
        } else {
            $items = $(container).find('.rb-row');
        }
        $items.each(function(){
            var row = {};
            var $r = $(this);
            if(keys){
                keys.forEach(function(k){
                    var el = $r.find('[data-key="'+k+'"]');
                    if(el.length) row[k] = el.val()||'';
                });
            } else {
                row = $r.find('select.col-dropdown, input').first().val()||'';
            }
            rows.push(row);
        });
        return rows;
    }

    function collectFormData(){
        var d = {};
        d.name = $('[name="name"]').val();
        d.description = $('[name="description"]').val();
        d.base_table = $('#base_table').val();
        d.base_alias = $('#base_alias').val();
        d.chart_type = $('[name="chart_type"]').val();
        d.auto_scope = $('#autoScope').is(':checked') ? 1 : 0;
        d.data_scope_field = $('#data_scope_field').val();
        d.exportable = $('[name="exportable"]').is(':checked') ? 1 : 0;

        var cols = [];
        $('#columnsContainer .rb-col-wrapper').each(function(){
            var $w = $(this);
            var col = {};
            ['field','label','alias','aggregate','format','formula','pct_numerator','pct_denominator'].forEach(function(k){
                var el = $w.find('[data-key="'+k+'"]');
                if(el.length) col[k] = el.val()||'';
            });
            var conditions = [];
            $w.find('.rb-condition-row').each(function(){
                var c = {};
                $(this).find('[data-cond-key]').each(function(){
                    c[$(this).data('cond-key')] = $(this).val()||'';
                });
                if(c.condition_field) conditions.push(c);
            });
            col.conditions = conditions;
            cols.push(col);
        });
        d.columns = JSON.stringify(cols);

        if(advancedMode){
            d.joins = JSON.stringify(collectRows('#joinsContainer', ['type','table','alias','on']));
        } else {
            d.joins = '[]';
        }

        d.filters = JSON.stringify(collectRows('#filtersContainer', ['key','field','label','type','options_source']));
        d.default_filters = JSON.stringify(collectRows('#defaultsContainer', ['field','operator','value']));

        var gb = [];
        $('#groupByContainer .rb-row').each(function(){ var v = $(this).find('select.col-dropdown').val(); if(v) gb.push(v); });
        d.group_by = JSON.stringify(gb);
        d.order_by = JSON.stringify(collectRows('#orderByContainer', ['field','dir']));

        var chartCfg = {
            label_column: $('[name="chart_label_column"]').val()||'',
            dataset_columns: $('[name="chart_dataset_columns"]').val()||[]
        };
        d.chart_config = JSON.stringify(chartCfg);

        var groups = []; $('.chk-group:checked').each(function(){ groups.push($(this).val()); });
        d.access_groups = JSON.stringify(groups);
        var users = []; $('#userAccessList .user-badge').each(function(){ users.push($(this).data('uid')); });
        d.access_users = JSON.stringify(users);

        var schedules = [];
        $('#schedulesContainer .rb-row').each(function(){
            var $r = $(this);
            schedules.push({
                frequency: $r.find('[data-key="frequency"]').val(),
                day_of_week: $r.find('[data-key="day_of_week"]').val(),
                day_of_month: $r.find('[data-key="day_of_month"]').val(),
                send_time: $r.find('[data-key="send_time"]').val(),
                email_to: $r.find('[data-key="email_to"]').val(),
                status: $r.find('[data-key="status"]').val()
            });
        });
        d.schedules = JSON.stringify(schedules);

        return d;
    }

    // ══════════ SAVE ══════════
    $('#reportForm').on('submit', function(e){
        e.preventDefault();
        if(!validateStep(currentStep)) return;
        var d = csrf(collectFormData());
        var url = isEdit ? baseUrl+'reports/builder/update/'+reportId : baseUrl+'reports/builder/store';
        var $btn = $('#btnSave');
        $.ajax({
            url:url, type:'POST', data:d, dataType:'json',
            beforeSend: function(){ $btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...'); },
            success: function(r){
                updateCsrf(r);
                if(r.error==='No'){
                    show_success_alert(r.message);
                    if(!isEdit) setTimeout(function(){ location.href=baseUrl+'reports/builder'; }, 800);
                } else {
                    show_error_alert(r.message||'Failed to save report.');
                }
            },
            error: function(){ show_error_alert('Something went wrong. Please try again.'); },
            complete: function(){ $btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i> '+(isEdit?'Update':'Save')+' Report'); }
        });
    });

    // ══════════ PREVIEW ══════════
    $('#btnPreview').on('click', function(){
        var d = csrf(collectFormData());
        var $btn = $(this);
        $.ajax({
            url: baseUrl+'reports/builder/preview', type:'POST', data:d, dataType:'json',
            beforeSend: function(){ $btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i> Loading...'); },
            success: function(r){
                updateCsrf(r);
                if(r.error==='No' && r.data){
                    var cols = JSON.parse(d.columns||'[]');
                    var html = '<thead><tr>';
                    cols.forEach(function(c){ html += '<th>'+esc(c.label||c.alias||c.field)+'</th>'; });
                    html += '</tr></thead><tbody>';
                    if(r.data.length===0) html += '<tr><td colspan="'+cols.length+'" class="text-center text-muted py-3">No data found</td></tr>';
                    r.data.forEach(function(row){
                        html += '<tr>';
                        cols.forEach(function(c){ html += '<td>'+(row[c.alias]!==undefined?row[c.alias]:'')+'</td>'; });
                        html += '</tr>';
                    });
                    html += '</tbody>';
                    $('#previewTable').html(html).removeClass('d-none');
                    $('#previewArea').html(
                        '<div style="display:flex;align-items:center;gap:8px;padding:8px 12px;background:#ecfdf3;border:1px solid #a6f4c5;border-radius:8px;margin-bottom:10px;font-size:.78rem;color:#027a48;">'
                        +'<i class="fas fa-check-circle"></i>'
                        +'<span>Showing <b>'+r.data.length+'</b> of <b>'+r.total+'</b> total rows</span>'
                        +'</div>'
                    );
                } else {
                    show_error_alert(r.message||'Preview failed');
                }
            },
            complete: function(){ $btn.prop('disabled',false).html('<i class="fas fa-play"></i> Run Preview'); }
        });
    });

    // ══════════ USER SEARCH ══════════
    $('#btnSearchUser').on('click', function(){
        var q = $('#userSearch').val(); if(q.length<2) return;
        $.getJSON(baseUrl+'reports/builder/search-users?q='+encodeURIComponent(q), function(users){
            users.forEach(function(u){
                if($('#userAccessList .user-badge[data-uid="'+u.id+'"]').length===0)
                    $('#userAccessList').append(
                        '<span class="access-badge user-badge" data-uid="'+u.id+'">'
                        +'<i class="fas fa-user" style="font-size:.65rem;"></i> '
                        +esc(u.alias_name)
                        +' <i class="fas fa-times badge-remove" onclick="$(this).parent().remove();"></i>'
                        +'</span>'
                    );
            });
            $('#userSearch').val('');
        });
    });
    $('#userSearch').on('keypress', function(e){ if(e.which===13){ e.preventDefault(); $('#btnSearchUser').click(); }});
});
</script>

<?= $this->endSection() ?>
