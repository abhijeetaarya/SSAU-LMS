<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
$isEdit = !empty($widget);
$action = $isEdit
    ? site_url("master/dashboard-widgets/update/{$widget['id']}")
    : site_url('master/dashboard-widgets/store');
$ds  = $widget['data_source'] ?? [];
$cfg = $widget['config_json'] ?? [];

$accessGroupIds = array_column(array_filter($access, fn($a) => $a['access_type'] === 'group'), 'group_id');
$accessUserIds  = array_column(array_filter($access, fn($a) => $a['access_type'] === 'user'), 'user_id');
$currentDataset = $ds['dataset'] ?? '';
$summaryMode    = $cfg['mode'] ?? 'single';
$widgetTypeMeta = [
    'summary_card'           => ['label' => 'Number Card', 'group' => 'Starter', 'note' => 'Best for headline numbers like totals, wins, or alerts.'],
    'table'                  => ['label' => 'Table', 'group' => 'Starter', 'note' => 'Best when people need to scan rows of records.'],
    'chart'                  => ['label' => 'Chart', 'group' => 'Starter', 'note' => 'Best for trends, comparisons, and breakdowns.'],
    'sales_matrix'           => ['label' => 'Sales Matrix', 'group' => 'Advanced', 'note' => 'Specialised sales layout for internal analysis.'],
    'sales_pipeline_card'    => ['label' => 'Sales Pipeline', 'group' => 'Advanced', 'note' => 'Specialised sales progress widget.'],
    'my_wins_month'          => ['label' => 'My Wins This Month', 'group' => 'Advanced', 'note' => 'Prebuilt sales performance widget.'],
    'preapproval_expiry'     => ['label' => 'Pre-approval Expiry', 'group' => 'Advanced', 'note' => 'Compliance-focused expiry tracker.'],
    'stc_expiry'             => ['label' => 'STC Expiry', 'group' => 'Advanced', 'note' => 'Compliance-focused expiry tracker.'],
    'rebate_expiry'          => ['label' => 'Rebate Expiry', 'group' => 'Advanced', 'note' => 'Compliance-focused expiry tracker.'],
    'pending_upload'         => ['label' => 'Pending Upload', 'group' => 'Advanced', 'note' => 'Compliance-focused task tracker.'],
    'stale_leads_alert'      => ['label' => 'Stale Leads Alert', 'group' => 'Advanced', 'note' => 'Productivity alert widget.'],
    'my_day_action_queue'    => ['label' => 'My Day Action Queue', 'group' => 'Advanced', 'note' => 'Task queue for operational follow-up.'],
    'vendor_lead_action_hub' => ['label' => 'Vendor Lead Action Hub', 'group' => 'Advanced', 'note' => 'Vendor operations widget.'],
];
?>

<!-- jQuery QueryBuilder -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@3.0.0/dist/css/query-builder.default.css">
<style>
/* ── QueryBuilder Sneat theme ── */
.query-builder{margin:0;}

/* Group container */
.query-builder .rules-group-container{
    background:var(--bs-card-bg,#fff);
    border:1px solid var(--bs-border-color,#e5e7eb);
    border-radius:10px;
    padding:0;
    margin:0;
}
.query-builder .rules-group-container .rules-group-container{
    background:var(--bs-gray-50,#fafbfc);
    border:1px dashed var(--bs-primary-border-subtle,#ddcdff);
    margin:8px 10px;
}

/* Group header (Add Rule / Add Group / AND|OR) */
.query-builder .rules-group-header{
    background:var(--bs-gray-100,#f8f9fa);
    border-bottom:1px solid var(--bs-border-color,#e5e7eb);
    border-radius:10px 10px 0 0;
    padding:.55rem .85rem;
    display:flex;
    align-items:center;
    gap:.5rem;
}
.query-builder .rules-group-container .rules-group-container>.rules-group-header{
    border-radius:9px 9px 0 0;
    background:rgba(var(--bs-primary-rgb,140,87,255),.04);
}

/* AND / OR toggle */
.query-builder .group-conditions{margin:0;}
.query-builder .group-conditions .btn{
    font-size:.7rem;font-weight:600;padding:.25rem .65rem;border-radius:6px;
    border:1px solid var(--bs-border-color,#d5d7da);
    background:var(--bs-card-bg,#fff);color:var(--bs-body-color);
    transition:all .2s;
}
.query-builder .group-conditions .btn.active,
.query-builder .group-conditions .btn-primary{
    background:var(--bs-primary,#8c57ff)!important;border-color:var(--bs-primary,#8c57ff)!important;color:#fff!important;
    box-shadow:0 2px 6px rgba(var(--bs-primary-rgb,140,87,255),.3);
}
.query-builder .group-conditions .btn:not(.active):hover{
    background:var(--bs-primary-bg-subtle,#ede4ff);border-color:var(--bs-primary,#8c57ff);color:var(--bs-primary,#8c57ff);
}

/* Add Rule / Add Group buttons */
.query-builder .group-actions{margin-left:0;}
.query-builder .group-actions button,
.query-builder .rules-group-header>.btn-success,
.query-builder .rules-group-header [data-add="rule"],
.query-builder .rules-group-header [data-add="group"]{
    font-size:.72rem!important;font-weight:600;padding:.28rem .7rem;border-radius:7px;
    border:1px solid var(--bs-primary,#8c57ff)!important;
    background:var(--bs-primary,#8c57ff)!important;color:#fff!important;
    transition:all .2s;
}
.query-builder .rules-group-header [data-add="group"]{
    background:transparent!important;color:var(--bs-primary,#8c57ff)!important;
}
.query-builder .rules-group-header [data-add="group"]:hover{
    background:var(--bs-primary,#8c57ff)!important;color:#fff!important;
}

/* Delete group button */
.query-builder .group-actions [data-delete="group"],
.query-builder .rules-group-header [data-delete="group"]{
    font-size:.72rem!important;padding:.28rem .6rem;border-radius:7px;
    background:transparent!important;border:1px solid var(--bs-danger,#ea5455)!important;
    color:var(--bs-danger,#ea5455)!important;
}
.query-builder .rules-group-header [data-delete="group"]:hover{
    background:var(--bs-danger,#ea5455)!important;color:#fff!important;
}

/* Rules list */
.query-builder .rules-list{padding:.6rem .85rem;margin:0;list-style:none;}
.query-builder .rules-list>li{margin-bottom:0;}

/* Rule row */
.query-builder .rule-container{
    background:var(--bs-card-bg,#fff);
    border:1px solid var(--bs-border-color,#e5e7eb);
    border-radius:8px;
    padding:.55rem .75rem;
    margin-bottom:.5rem;
    display:flex;
    align-items:center;
    gap:.5rem;
    flex-wrap:wrap;
    transition:border-color .2s,box-shadow .2s;
}
.query-builder .rule-container:hover{
    border-color:var(--bs-primary-border-subtle,#ddcdff);
    box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);
}

/* Vertical connector line */
.query-builder .rules-list::before,
.query-builder .rules-list::after,
.query-builder .rule-container::before,
.query-builder .rule-container::after,
.query-builder .rules-group-container::before,
.query-builder .rules-group-container::after{
    border-color:var(--bs-primary-border-subtle,#ddcdff)!important;
}

/* Filter / Operator / Value containers */
.query-builder .rule-filter-container,
.query-builder .rule-operator-container{flex:0 0 auto;}
.query-builder .rule-value-container{flex:1 1 auto;min-width:120px;}

/* All select & input inside rules */
.query-builder .rule-filter-container select,
.query-builder .rule-operator-container select,
.query-builder .rule-value-container select,
.query-builder .rule-value-container input[type="text"],
.query-builder .rule-value-container input[type="number"]{
    font-size:.8rem;
    padding:.35rem .6rem;
    height:auto;
    border:1px solid var(--bs-border-color,#d5d7da);
    border-radius:7px;
    background:var(--bs-card-bg,#fff);
    color:var(--bs-body-color);
    transition:border-color .2s,box-shadow .2s;
    min-width:0;
}
.query-builder .rule-filter-container select{min-width:180px;}
.query-builder .rule-operator-container select{min-width:120px;}
.query-builder .rule-value-container input{min-width:100px;}

.query-builder .rule-filter-container select:focus,
.query-builder .rule-operator-container select:focus,
.query-builder .rule-value-container select:focus,
.query-builder .rule-value-container input:focus{
    border-color:var(--bs-primary,#8c57ff);
    box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.1);
    outline:none;
}

/* Delete rule button */
.query-builder .rule-actions button,
.query-builder [data-delete="rule"]{
    font-size:.7rem!important;font-weight:600;
    padding:.25rem .55rem;border-radius:7px;
    background:transparent!important;
    border:1px solid var(--bs-border-color,#d5d7da)!important;
    color:var(--bs-secondary-color,#667085)!important;
    transition:all .2s;
    white-space:nowrap;
}
.query-builder [data-delete="rule"]:hover{
    background:var(--bs-danger,#ea5455)!important;
    border-color:var(--bs-danger,#ea5455)!important;
    color:#fff!important;
}

/* Error styling */
.query-builder .has-error{border-color:var(--bs-danger,#ea5455)!important;}
.query-builder .error-container{font-size:.7rem;color:var(--bs-danger,#ea5455);margin-top:.15rem;}

/* Between separator */
.query-builder .rule-value-container .rule-val-sep{
    font-size:.72rem;color:var(--bs-secondary-color,#667085);margin:0 .35rem;font-weight:600;
}

/* ── Dark mode ── */
[data-bs-theme=dark] .query-builder .rules-group-container{
    background:var(--bs-body-bg,#28243d);border-color:var(--bs-gray-300,#686480);
}
[data-bs-theme=dark] .query-builder .rules-group-container .rules-group-container{
    background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);
}
[data-bs-theme=dark] .query-builder .rules-group-header{
    background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);
}
[data-bs-theme=dark] .query-builder .rule-container{
    background:var(--bs-body-bg,#28243d);border-color:var(--bs-gray-300,#686480);
}
[data-bs-theme=dark] .query-builder .rule-filter-container select,
[data-bs-theme=dark] .query-builder .rule-operator-container select,
[data-bs-theme=dark] .query-builder .rule-value-container select,
[data-bs-theme=dark] .query-builder .rule-value-container input{
    background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);color:var(--bs-body-color);
}
[data-bs-theme=dark] .query-builder .group-conditions .btn:not(.active){
    background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);color:var(--bs-body-color);
}
[data-bs-theme=dark] .query-builder [data-delete="rule"]{
    border-color:var(--bs-gray-300,#686480)!important;color:var(--bs-body-color)!important;
}

/* ── QB date preset input ── */
.qb-date-wrap{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;}
.qb-date-wrap .qb-date-preset{
    width:165px;font-size:.8rem;padding:.35rem .5rem;height:auto;
    border-radius:7px;border:1px solid var(--bs-border-color,#d5d7da);
    background:var(--bs-card-bg,#fff);color:var(--bs-body-color);
}
.qb-date-wrap .qb-date-preset:focus{border-color:var(--bs-primary,#8c57ff);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.1);}
.qb-date-custom-wrap{display:flex;align-items:center;gap:.35rem;}
.qb-date-custom-wrap input{
    width:125px;font-size:.8rem;padding:.35rem .5rem;height:auto;
    border-radius:7px;border:1px solid var(--bs-border-color,#d5d7da);
    background:var(--bs-card-bg,#fff);color:var(--bs-body-color);
}
.qb-date-custom-wrap input:focus{border-color:var(--bs-primary,#8c57ff);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.1);}
.qb-date-sep{font-size:.72rem;font-weight:600;color:var(--bs-secondary-color,#667085);white-space:nowrap;}
[data-bs-theme=dark] .qb-date-wrap .qb-date-preset,
[data-bs-theme=dark] .qb-date-custom-wrap input{
    background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);color:var(--bs-body-color);
}

/* ── Wizard stepper ── */
.wz-stepper{display:flex;gap:0;margin-bottom:1.5rem;position:relative;background:var(--bs-card-bg,#fff);border:1px solid var(--bs-border-color,#e5e7eb);border-radius:12px;overflow:hidden;}
.wz-step{flex:1;display:flex;align-items:center;gap:.6rem;padding:.7rem 1rem;cursor:pointer;transition:all .25s;position:relative;background:transparent;}
.wz-step:not(:last-child)::after{content:'';position:absolute;right:-1px;top:15%;height:70%;width:1px;background:var(--bs-border-color,#e5e7eb);}
.wz-step:hover{background:var(--bs-primary-bg-subtle,#ede4ff);}
.wz-step.active{background:var(--bs-primary,#8c57ff);color:#fff;}
.wz-step.active .wz-num{background:rgba(255,255,255,.25);color:#fff;}
.wz-step.active .wz-label{color:#fff;}
.wz-step.active .wz-sub{color:rgba(255,255,255,.7);}
.wz-step.done .wz-num{background:var(--bs-success,#28c76f);color:#fff;}
.wz-num{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;background:var(--bs-gray-200,#f1f5f9);color:var(--bs-body-color);flex-shrink:0;transition:all .25s;}
.wz-label{font-size:.8rem;font-weight:600;color:var(--bs-heading-color);line-height:1.2;}
.wz-sub{font-size:.65rem;color:var(--bs-secondary-color,#667085);}
.wz-panel{display:none;}
.wz-panel.active{display:block;}

/* ── Builder cards ── */
.builder-card{border-radius:.75rem;border:1px solid var(--bs-border-color,#e5e7eb);}
.builder-card .card-header{background:var(--bs-gray-100,#f9fafb);border-bottom:1px solid var(--bs-border-color,#e5e7eb);padding:.6rem 1rem;}
.builder-card .card-header h6{font-size:.85rem;font-weight:600;margin:0;}
.builder-card .card-body{padding:.75rem 1rem;}
.field-picker{max-height:240px;overflow-y:auto;border:1px solid var(--bs-border-color,#e5e7eb);border-radius:.5rem;padding:.5rem;}
.field-picker .form-check{padding-left:1.5rem;margin-bottom:.15rem;}
.field-picker .form-check-label{font-size:.78rem;}
.rule-row{background:var(--bs-gray-100,#f9fafb);border:1px solid var(--bs-border-color,#e5e7eb);border-radius:.5rem;padding:.5rem .6rem;}
.section-hint{font-size:.7rem;color:var(--bs-secondary-color,#9ca3af);margin-bottom:.5rem;}
.advanced-hero {
    background: linear-gradient(135deg, rgba(105,108,255,.12), rgba(255,159,67,.08));
    border: 1px solid rgba(105,108,255,.14);
    border-radius: 1rem;
    padding: 1rem 1.1rem;
}
.choice-chip {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    border-radius: 999px;
    padding: .35rem .7rem;
    font-size: .78rem;
    font-weight: 600;
    background: rgba(105,108,255,.1);
    color: var(--bs-primary,#8c57ff);
}
.form-soft-note {
    font-size: .78rem;
    color: var(--bs-secondary-color,#667085);
}
.builder-help-box {
    border: 1px dashed var(--bs-border-color,#d5d7da);
    border-radius: .8rem;
    padding: .85rem 1rem;
    background: rgba(255,255,255,.45);
}
.access-panel{
    border:1px solid var(--bs-border-color,#e5e7eb);
    border-radius:.9rem;
    padding:.85rem .95rem;
    background:linear-gradient(180deg, rgba(105,108,255,.04), rgba(255,255,255,.02));
}
.access-panel + .access-panel{margin-top:.85rem;}
.access-panel-label{
    display:flex;align-items:center;gap:.55rem;
    font-size:.82rem;font-weight:700;color:var(--bs-heading-color);
    margin-bottom:.25rem;
}
.access-panel-note{
    font-size:.75rem;color:var(--bs-secondary-color,#667085);margin-bottom:.65rem;
}
.select2-container--default .select2-selection--multiple{
    min-height:38px;
    border:1px solid var(--bs-border-color,#d5d7da);
    border-radius:.6rem;
    padding:.2rem .35rem;
    background:var(--bs-card-bg,#fff);
}
.select2-container--default.select2-container--focus .select2-selection--multiple{
    border-color:var(--bs-primary,#8c57ff);
    box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.1);
}
.select2-container--default .select2-selection--multiple .select2-selection__choice{
    background:rgba(105,108,255,.1);
    border:1px solid rgba(105,108,255,.18);
    color:var(--bs-primary,#8c57ff);
    border-radius:999px;
    padding:.18rem .5rem;
    font-size:.72rem;
    font-weight:700;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove{
    color:inherit;
    margin-right:.35rem;
}
.select2-dropdown{
    border:1px solid var(--bs-border-color,#d5d7da);
    border-radius:.7rem;
    overflow:hidden;
}
.select2-search--dropdown .select2-search__field{
    border:1px solid var(--bs-border-color,#d5d7da);
    border-radius:.5rem;
}

/* ── Aggregation builder rows ── */
.agg-row{background:var(--bs-gray-100,#f9fafb);border:1px solid var(--bs-border-color,#e5e7eb);border-radius:.5rem;padding:.6rem .75rem;transition:border-color .2s;}
.agg-row:hover{border-color:var(--bs-primary,#8c57ff);}
.agg-cond-wrap{margin-top:.4rem;padding-top:.4rem;border-top:1px dashed var(--bs-border-color,#e5e7eb);}

/* ── Footer nav ── */
.wz-footer{display:flex;justify-content:space-between;align-items:center;padding-top:1rem;border-top:1px solid var(--bs-border-color,#e5e7eb);margin-top:1.5rem;}

/* ── Responsive stepper ── */
@media(max-width:767px){
    .wz-stepper{flex-direction:column;}
    .wz-step:not(:last-child)::after{display:none;}
}
/* ── Dark ── */
[data-bs-theme=dark] .wz-stepper{background:var(--bs-body-bg,#28243d);border-color:var(--bs-gray-300,#686480);}
[data-bs-theme=dark] .wz-step:not(.active):hover{background:var(--bs-tertiary-bg,#403c5a);}
[data-bs-theme=dark] .wz-num{background:var(--bs-tertiary-bg,#403c5a);}
[data-bs-theme=dark] .builder-card{border-color:var(--bs-gray-300,#686480);}
[data-bs-theme=dark] .builder-card .card-header{background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);}
[data-bs-theme=dark] .rule-row,[data-bs-theme=dark] .agg-row{background:var(--bs-tertiary-bg,#403c5a);border-color:var(--bs-gray-300,#686480);}
/* ── Icon Picker ── */
#iconPickerPanel{left:0;}
#iconGrid button{display:flex;align-items:center;justify-content:center;border-radius:6px;transition:all .15s;}
#iconGrid button:hover{background:var(--bs-primary,#8c57ff)!important;border-color:var(--bs-primary,#8c57ff)!important;color:#fff!important;}
[data-bs-theme=dark] #iconPickerPanel{background:var(--bs-body-bg,#28243d);border-color:var(--bs-gray-300,#686480);}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h5 class="mb-1">
                <i class="fa-solid fa-<?= $isEdit ? 'pen-to-square' : 'plus' ?> me-2 text-primary"></i><?= esc($title) ?>
            </h5>
            <p class="text-muted mb-0">Advanced widget builder for cases where templates are not enough.</p>
        </div>
        <a href="<?= site_url("master/dashboard-widgets?dashboard_id={$dashboardId}") ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Widgets
        </a>
    </div>

    <div id="widgetFormAlerts"></div>

    <div class="advanced-hero mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="choice-chip mb-2"><i class="fa-solid fa-sliders"></i> Advanced Mode</div>
                <div class="form-soft-note">Recommended path: start from a template for most dashboards. Use this screen when you need custom logic, custom filters, or a layout that templates do not provide yet.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url("master/dashboard-widgets/templates?dashboard_id={$dashboardId}") ?>" class="btn btn-sm btn-primary waves-effect">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Start from Template Instead
                </a>
            </div>
        </div>
    </div>

    <!-- ═══ STEPPER ═══ -->
    <div class="wz-stepper" id="wzStepper">
        <div class="wz-step active" data-step="1">
            <span class="wz-num">1</span>
            <div><div class="wz-label">Basics</div><div class="wz-sub">Name, data source, style</div></div>
        </div>
        <div class="wz-step" data-step="2">
            <span class="wz-num">2</span>
            <div><div class="wz-label">Build Display</div><div class="wz-sub">Columns, totals, chart setup</div></div>
        </div>
        <div class="wz-step" data-step="3">
            <span class="wz-num">3</span>
            <div><div class="wz-label">Audience Rules</div><div class="wz-sub">Filters and logic</div></div>
        </div>
        <div class="wz-step" data-step="4">
            <span class="wz-num">4</span>
            <div><div class="wz-label">Review</div><div class="wz-sub">Visibility, advanced settings, preview</div></div>
        </div>
    </div>

    <form id="widgetForm">

        <!-- ═══ STEP 1: Basic Info ═══ -->
        <div class="wz-panel active" data-panel="1">
            <div class="card builder-card">
                <div class="card-header"><h6><i class="fa-solid fa-circle-info me-2 text-muted"></i>Basic Information</h6></div>
                <div class="card-body">
                    <div class="builder-help-box mb-3">
                        <div class="fw-medium mb-1">What this step does</div>
                        <div class="form-soft-note mb-0">Choose a clear widget name, the business data source behind it, and the display style people will see on the dashboard.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Widget Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="<?= esc($widget['title'] ?? '') ?>" required placeholder="e.g. NSW Leads This Month">
                            <div class="form-soft-note mt-1">Example: "Open Leads This Week" or "Sales by State".</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Dashboard <span class="text-danger">*</span></label>
                            <select name="dashboard_id" class="form-select" required>
                                <?php foreach ($dashboards as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= ($widget['dashboard_id'] ?? $dashboardId) == $d['id'] ? 'selected' : '' ?>><?= esc($d['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Data Source <span class="text-danger">*</span></label>
                            <select name="dataset" id="datasetSelect" class="form-select" required>
                                <option value="">-- Choose a data source --</option>
                                <?php foreach ($datasets as $k => $d): ?>
                                <option value="<?= $k ?>" <?= $currentDataset === $k ? 'selected' : '' ?>><?= esc($d['title']) ?> &mdash; <?= esc($d['description'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-soft-note mt-1">Choose the business data this widget should read from. This controls which fields and filters become available.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Display Style <span class="text-danger">*</span></label>
                            <?php
                            $typeGroups = [];
                            foreach ($widgetTypeMeta as $tk => $td) {
                                $typeGroups[$td['group']][$tk] = $td;
                            }
                            ?>
                            <select name="widget_type" id="widgetType" class="form-select">
                                <?php foreach ($typeGroups as $groupName => $types): ?>
                                <optgroup label="<?= esc($groupName) ?>">
                                    <?php foreach ($types as $tk => $td): ?>
                                    <option value="<?= $tk ?>" <?= ($widget['widget_type'] ?? 'summary_card') === $tk ? 'selected' : '' ?>><?= esc($td['label']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-soft-note mt-1" id="widgetTypeHelp"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Layout Width</label>
                            <?php
                            $widthOpts = [
                                'col-md-3'  => ['label' => 'Quarter', 'visual' => '&#9724;&#9634;&#9634;&#9634;'],
                                'col-md-4'  => ['label' => 'One Third', 'visual' => '&#9724;&#9724;&#9634;&#9634;'],
                                'col-md-6'  => ['label' => 'Half', 'visual' => '&#9724;&#9724;&#9724;&#9634;'],
                                'col-md-8'  => ['label' => 'Two Thirds', 'visual' => '&#9724;&#9724;&#9724;&#9724;'],
                                'col-md-12' => ['label' => 'Full Width', 'visual' => '&#9724;&#9724;&#9724;&#9724;'],
                            ];
                            ?>
                            <select name="width" class="form-select">
                                <?php foreach ($widthOpts as $v => $wo): ?>
                                <option value="<?= $v ?>" <?= ($widget['width'] ?? 'col-md-4') === $v ? 'selected' : '' ?>><?= $wo['label'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Publishing Status</label>
                            <select name="is_active" class="form-select">
                                <option value="0" <?= ($widget['is_active'] ?? 0) == 0 ? 'selected' : '' ?>>Save as Draft</option>
                                <option value="1" <?= ($widget['is_active'] ?? 0) == 1 ? 'selected' : '' ?>>Publish Now</option>
                            </select>
                            <div class="form-soft-note mt-1">Draft is safer while you are still testing the widget.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Position</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= esc($widget['sort_order'] ?? 0) ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ STEP 2: Data Configuration ═══ -->
        <div class="wz-panel" data-panel="2">

            <!-- TABLE CONFIG -->
            <div id="cfgTable" class="widget-cfg" style="<?= ($widget['widget_type'] ?? '') !== 'table' ? 'display:none' : '' ?>">
                <div class="card builder-card mb-3">
                    <div class="card-header"><h6><i class="fa-solid fa-table-columns me-2 text-muted"></i>Table Columns</h6></div>
                    <div class="card-body">
                        <div class="section-hint">Select which columns people should see in the table.</div>
                        <div class="field-picker" id="tableColPicker">
                            <div class="text-muted small">Select a dataset first</div>
                        </div>
                        <div class="row g-2 mt-3">
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Start By Sorting On</label>
                                <select name="ds_order_field" id="dsOrderField" class="form-select form-select-sm"></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-medium">Order</label>
                                <select name="ds_order_dir" class="form-select form-select-sm">
                                    <option value="DESC" <?= ($ds['order_by'][0]['dir'] ?? 'DESC') === 'DESC' ? 'selected' : '' ?>>Descending</option>
                                    <option value="ASC" <?= ($ds['order_by'][0]['dir'] ?? '') === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-medium">Rows to Show</label>
                                <input type="number" name="ds_limit" class="form-control form-control-sm" value="<?= esc($ds['limit'] ?? 10) ?>" min="1">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="form-check">
                                    <input type="checkbox" name="cfg_export" value="1" class="form-check-input" <?= !empty($cfg['export']) ? 'checked' : '' ?>>
                                    <label class="form-check-label">Allow CSV export</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CHART CONFIG -->
            <div id="cfgChart" class="widget-cfg" style="<?= ($widget['widget_type'] ?? '') !== 'chart' ? 'display:none' : '' ?>">
                <div class="card builder-card mb-3">
                    <div class="card-header"><h6><i class="fa-solid fa-chart-pie me-2 text-muted"></i>Chart Settings</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Chart Type</label>
                                <select name="chart_type" class="form-select">
                                    <?php foreach (['bar'=>'Bar','line'=>'Line','pie'=>'Pie','doughnut'=>'Doughnut','area'=>'Area'] as $ct => $cl): ?>
                                    <option value="<?= $ct ?>" <?= ($widget['chart_type'] ?? 'bar') === $ct ? 'selected' : '' ?>><?= $cl ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Group / Label Field</label>
                                <select name="cfg_label_field" id="chartLabelField" class="form-select"></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Value / Aggregation</label>
                                <select name="ds_select" id="chartAggSelect" class="form-select">
                                    <option value="COUNT(*) AS value">COUNT(*)</option>
                                    <option value="SUM">SUM(field)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Height (px)</label>
                                <input type="number" name="cfg_chart_height" class="form-control" value="<?= esc($cfg['height'] ?? 350) ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-medium">Colors (comma sep.)</label>
                                <input type="text" name="cfg_colors" class="form-control" value="<?= esc($cfg['colors'] ?? '#696cff,#03c3ec,#71dd37,#fdb528,#ff4560') ?>" placeholder="#696cff,#03c3ec">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SUMMARY CARD CONFIG (Visual Aggregation Builder) -->
            <div id="cfgSummary" class="widget-cfg" style="<?= ($widget['widget_type'] ?? 'summary_card') !== 'summary_card' ? 'display:none' : '' ?>">
                <div class="card builder-card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6><i class="fa-solid fa-square-poll-vertical me-2 text-muted"></i>Summary Card Settings</h6>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="cfg_summary_mode" id="modeSingle" value="single" <?= $summaryMode === 'single' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="modeSingle"><i class="fa-solid fa-square me-1"></i>Single</label>
                            <input type="radio" class="btn-check" name="cfg_summary_mode" id="modeMulti" value="multi" <?= $summaryMode === 'multi' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="modeMulti"><i class="fa-solid fa-grip me-1"></i>Multi</label>
                        </div>
                    </div>
                    <div class="card-body">

                        <!-- Visual Aggregation Builder -->
                        <div class="section-hint">
                            <i class="fa-solid fa-lightbulb text-warning me-1"></i>
                            Build your summary values visually. Each row generates a metric card.
                        </div>

                        <div class="d-grid gap-2 mb-3" id="aggRowsWrap">
                            <!-- Populated by JS or from existing data -->
                        </div>
                        <button type="button" class="btn btn-sm btn-label-primary" id="addAggRow">
                            <i class="fa-solid fa-plus me-1"></i>Add Metric
                        </button>

                        <hr class="my-3">

                        <!-- Appearance -->
                        <h6 class="mb-2" style="font-size:.82rem;font-weight:600"><i class="fa-solid fa-palette me-2 text-muted"></i>Appearance</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label">Icon</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text" id="iconPreviewBox"><i class="<?= esc($widget['icon'] ?? 'fa-solid fa-chart-bar') ?>"></i></span>
                                    <input type="text" name="icon" id="iconInput" class="form-control form-control-sm" value="<?= esc($widget['icon'] ?? '') ?>" placeholder="fa-solid fa-chart-bar" readonly style="cursor:pointer">
                                    <button type="button" class="btn btn-outline-primary" id="openIconPicker"><i class="fa-solid fa-icons"></i></button>
                                </div>
                                <div id="iconPickerPanel" style="display:none;position:absolute;z-index:100;background:var(--bs-card-bg,#fff);border:1px solid var(--bs-border-color);border-radius:10px;padding:.75rem;width:320px;max-height:280px;box-shadow:0 8px 24px rgba(0,0,0,.12);margin-top:4px;">
                                    <input type="text" id="iconSearch" class="form-control form-control-sm mb-2" placeholder="Search icons...">
                                    <div id="iconGrid" style="display:grid;grid-template-columns:repeat(8,1fr);gap:4px;max-height:200px;overflow-y:auto;"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Color Theme</label>
                                <select name="color" class="form-select form-select-sm">
                                    <option value="">Auto</option>
                                    <?php foreach (['primary'=>'Purple','success'=>'Green','warning'=>'Orange','danger'=>'Red','info'=>'Cyan','secondary'=>'Gray'] as $c => $cl): ?>
                                    <option value="<?= $c ?>" <?= ($widget['color'] ?? '') === $c ? 'selected' : '' ?>><?= $cl ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Click URL</label>
                                <input type="text" name="click_url" class="form-control form-control-sm" value="<?= esc($widget['click_url'] ?? '') ?>" placeholder="/leads?feedback=Open">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SALES MATRIX CONFIG (placeholder) -->
            <div id="cfgMatrix" class="widget-cfg" style="<?= ($widget['widget_type'] ?? '') !== 'sales_matrix' ? 'display:none' : '' ?>">
                <div class="card builder-card mb-3">
                    <div class="card-header"><h6><i class="fa-solid fa-table-cells me-2 text-muted"></i>Sales Matrix</h6></div>
                    <div class="card-body">
                        <div class="section-hint">Sales matrix uses the leads_sales dataset automatically. Configure conditions in the next step.</div>
                    </div>
                </div>
            </div>

            <!-- No dataset selected message -->
            <div id="noDsMsg" class="text-center text-muted py-5" style="display:none">
                <i class="fa-solid fa-database fa-2x mb-2 d-block opacity-50"></i>
                <p class="small mb-0">Please select a Dataset in Step 1 first.</p>
            </div>
        </div>

        <!-- ═══ STEP 3: Conditions / Filters (jQuery QueryBuilder) ═══ -->
        <div class="wz-panel" data-panel="3">
            <div class="card builder-card">
                <div class="card-header">
                    <h6><i class="fa-solid fa-filter me-2 text-muted"></i>Filters and Rules</h6>
                </div>
                <div class="card-body">
                    <div class="section-hint mb-3">
                        <i class="fa-solid fa-circle-info text-info me-1"></i>
                        Build audience and record rules visually. Use groups when you need AND/OR combinations.
                    </div>
                    <div id="queryBuilder"></div>
                    <div id="qbNoDataset" class="text-center text-muted py-4" style="display:none">
                        <i class="fa-solid fa-database fa-2x mb-2 d-block opacity-40"></i>
                        <p class="small mb-0">Select a Dataset in Step 1 to configure filters.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ STEP 4: Access & Options ═══ -->
        <div class="wz-panel" data-panel="4">
            <div class="row g-3">
                <div class="col-lg-6">
                    <!-- Access Control -->
                    <div class="card builder-card mb-3" id="access-control">
                        <div class="card-header"><h6><i class="fa-solid fa-user-shield me-2 text-muted"></i>Who Can See This</h6></div>
                        <div class="card-body">
                            <div class="section-hint mb-2">Leave both lists empty if everyone on this dashboard should see the widget.</div>
                            <div class="access-panel">
                                <div class="access-panel-label"><i class="fa-solid fa-users text-primary"></i>Teams</div>
                                <div class="access-panel-note">Choose one or more teams if this widget should only be visible to certain roles or departments.</div>
                                <select name="access_groups[]" id="accessGroups" class="form-select form-select-sm" multiple data-placeholder="Select teams">
                                    <?php foreach ($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>" <?= in_array($g['id'], $accessGroupIds) ? 'selected' : '' ?>><?= esc($g['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="access-panel">
                                <div class="access-panel-label"><i class="fa-solid fa-user-group text-info"></i>Specific Users</div>
                                <div class="access-panel-note">Use this when the widget should be limited to a few named people rather than an entire team.</div>
                                <select name="access_users[]" id="accessUsers" class="form-select form-select-sm" multiple data-placeholder="Search and select users">
                                    <?php foreach ($accessUserIds as $uid): ?>
                                    <option value="<?= $uid ?>" selected>User #<?= $uid ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <!-- Options -->
                    <div class="card builder-card mb-3">
                        <div class="card-header"><h6><i class="fa-solid fa-gear me-2 text-muted"></i>Advanced Settings</h6></div>
                        <div class="card-body">
                            <div class="section-hint mb-3">Only change these if you need finer control over size, caching, or refresh behavior.</div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label fw-medium">Minimum Height</label>
                                    <select name="min_height" class="form-select form-select-sm">
                                        <?php foreach (['auto'=>'Auto','100px'=>'Compact','150px'=>'Small','200px'=>'Medium','300px'=>'Large','400px'=>'XL'] as $v=>$l): ?>
                                        <option value="<?= $v ?>" <?= ($widget['min_height'] ?? 'auto') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-medium">Cache Duration</label>
                                    <select name="cache_ttl" class="form-select form-select-sm">
                                        <?php
                                        $cacheTtlOpts = [0=>'No caching',60=>'1 minute',300=>'5 minutes',900=>'15 minutes',1800=>'30 minutes',3600=>'1 hour',7200=>'2 hours',86400=>'1 day'];
                                        $curCache = (int)($widget['cache_ttl'] ?? 0);
                                        foreach ($cacheTtlOpts as $cv => $cl):
                                        ?>
                                        <option value="<?= $cv ?>" <?= $curCache === $cv ? 'selected' : '' ?>><?= $cl ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-medium">Auto Refresh</label>
                                    <select name="refresh_interval" class="form-select form-select-sm">
                                        <?php
                                        $refreshOpts = [0=>'Off',30=>'Every 30 seconds',60=>'Every minute',120=>'Every 2 minutes',300=>'Every 5 minutes',600=>'Every 10 minutes',1800=>'Every 30 minutes'];
                                        $curRefresh = (int)($widget['refresh_interval'] ?? 0);
                                        foreach ($refreshOpts as $rv => $rl):
                                        ?>
                                        <option value="<?= $rv ?>" <?= $curRefresh === $rv ? 'selected' : '' ?>><?= $rl ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Preview -->
                    <?php if ($isEdit): ?>
                    <div class="card builder-card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6><i class="fa-solid fa-eye me-2 text-muted"></i>Live Preview</h6>
                            <button type="button" class="btn btn-sm btn-label-primary" id="btnPreview"><i class="fa-solid fa-play me-1"></i>Load</button>
                        </div>
                        <div class="card-body">
                            <div id="livePreviewBox" class="border rounded p-2 bg-light" style="min-height:80px">
                                <div class="text-muted small text-center py-3">Click "Load" to see a live preview</div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ FOOTER NAV ═══ -->
        <div class="wz-footer">
            <button type="button" class="btn btn-outline-secondary" id="wzPrev" style="display:none">
                <i class="fa-solid fa-arrow-left me-1"></i> Previous
            </button>
            <div class="ms-auto d-flex gap-2">
                <button type="button" class="btn btn-primary" id="wzNext">
                    Next <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
                <button type="submit" class="btn btn-success" id="wzSubmit" style="display:none">
                    <i class="fa-solid fa-check me-1"></i> <?= $isEdit ? 'Update Widget' : 'Create Widget' ?>
                </button>
            </div>
        </div>

    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@3.0.0/dist/js/query-builder.standalone.js"></script>
<script>
$(function(){
    let isDirty = false;
    let isSubmitting = false;
    const widgetTypeMeta = <?= json_encode($widgetTypeMeta) ?>;

    function showFormAlert(message, type){
        $('#widgetFormAlerts').html(`
            <div class="alert alert-${type || 'danger'} alert-dismissible fade show">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function updateWidgetTypeHelp(){
        const widgetType = $('#widgetType').val();
        const meta = widgetTypeMeta[widgetType] || null;
        $('#widgetTypeHelp').text(meta ? meta.note : '');
    }
    // ══════════ WIZARD NAV ══════════
    let step = 1;
    const totalSteps = 4;

    function goToStep(n){
        if(n < 1 || n > totalSteps) return;

        // Validate current step before moving forward
        if(n > step && !validateStep(step)) return;

        step = n;
        $('.wz-panel').removeClass('active');
        $(`.wz-panel[data-panel="${step}"]`).addClass('active');

        // Stepper indicators
        $('.wz-step').removeClass('active done');
        $('.wz-step').each(function(){
            const s = $(this).data('step');
            if(s < step) $(this).addClass('done');
            else if(s === step) $(this).addClass('active');
        });

        // Nav buttons
        $('#wzPrev').toggle(step > 1);
        $('#wzNext').toggle(step < totalSteps);
        $('#wzSubmit').toggle(step === totalSteps);

        // Show no-dataset message on step 2 if needed
        if(step === 2){
            const hasDs = !!$('#datasetSelect').val();
            $('#noDsMsg').toggle(!hasDs);
            $('.widget-cfg').each(function(){
                if(!hasDs) $(this).hide();
            });
            if(hasDs) showActiveWidgetCfg();
        }

        // Show QB or no-dataset message on step 3
        if(step === 3){
            const hasDs = !!$('#datasetSelect').val();
            if(!hasDs){
                $('#queryBuilder').hide();
                $('#qbNoDataset').show();
            } else if(!qbInitialized){
                initQueryBuilder();
            }
        }
    }

    function validateStep(s){
        if(s === 1){
            const title = $('[name="title"]').val().trim();
            const ds = $('#datasetSelect').val();
            if(!title){ showFormAlert('Please enter a widget title before continuing.'); $('[name="title"]').focus(); return false; }
            if(!ds){ showFormAlert('Please choose a data source before continuing.'); $('#datasetSelect').focus(); return false; }
        }
        return true;
    }

    $('#wzNext').on('click', function(){ goToStep(step + 1); });
    $('#wzPrev').on('click', function(){ goToStep(step - 1); });
    $('.wz-step').on('click', function(){
        const target = $(this).data('step');
        if(target < step) goToStep(target);
        else if(target === step + 1) goToStep(target);
    });

    const forcedStep = parseInt(new URLSearchParams(window.location.search).get('step') || '', 10);
    if(forcedStep >= 1 && forcedStep <= totalSteps){
        goToStep(forcedStep);
        if(window.location.hash === '#access-control'){
            setTimeout(function(){
                const accessCard = document.getElementById('access-control');
                if(accessCard) accessCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 80);
        }
    }

    function showActiveWidgetCfg(){
        const wt = $('#widgetType').val();
        $('.widget-cfg').hide();
        if(wt === 'table') $('#cfgTable').show();
        else if(wt === 'chart') $('#cfgChart').show();
        else if(wt === 'summary_card') $('#cfgSummary').show();
        else if(wt === 'sales_matrix') $('#cfgMatrix').show();
    }

    // ══════════ DATASET & FIELDS ══════════
    const datasetsMeta = <?= json_encode(array_map(function($d){ return $d['fields']; }, $datasets)) ?>;
    const opsByType = <?= json_encode($opsByType) ?>;
    let currentFields = {};

    function loadDatasetFields(dsKey){
        currentFields = datasetsMeta[dsKey] || {};
        refreshColumnPickers();
        initQueryBuilder();
        refreshAggFieldDropdowns();
    }

    function refreshColumnPickers(){
        // Table columns picker
        const $picker = $('#tableColPicker');
        const existingCols = <?= json_encode(array_column($cfg['columns'] ?? [], 'key')) ?>;
        let html = '';
        for(const [key, meta] of Object.entries(currentFields)){
            const checked = existingCols.includes(key) ? 'checked' : '';
            html += `<div class="form-check">
                <input class="form-check-input tbl-col-check" type="checkbox" name="tbl_columns[]" value="${key}" id="tc_${key.replace('.','_')}" ${checked}>
                <label class="form-check-label" for="tc_${key.replace('.','_')}">${meta.label} <code class="text-muted" style="font-size:.65rem">${key}</code></label>
            </div>`;
        }
        $picker.html(html || '<div class="text-muted small">Select a dataset first</div>');

        // Order field dropdown
        const $order = $('#dsOrderField');
        const curOrder = '<?= esc($ds['order_by'][0]['field'] ?? '') ?>';
        $order.html('<option value="">-- None --</option>');
        for(const [key, meta] of Object.entries(currentFields)){
            const sel = (key === curOrder) ? 'selected' : '';
            $order.append(`<option value="${key}" ${sel}>${meta.label}</option>`);
        }

        // Chart label field
        const $clf = $('#chartLabelField');
        const curLabel = '<?= esc($cfg['label_field'] ?? '') ?>';
        $clf.html('');
        for(const [key, meta] of Object.entries(currentFields)){
            const sel = (key === curLabel) ? 'selected' : '';
            $clf.append(`<option value="${key}" ${sel}>${meta.label}</option>`);
        }
    }

    // ══════════ JQUERY QUERYBUILDER ══════════
    let qbInitialized = false;

    // Map our operator names to QB operator types
    const opMap = {
        '=': 'equal', '!=': 'not_equal', '>': 'greater', '>=': 'greater_or_equal',
        '<': 'less', '<=': 'less_or_equal', 'LIKE': 'contains', 'NOT LIKE': 'not_contains',
        'IN': 'in', 'NOT IN': 'not_in', 'IS NULL': 'is_null', 'IS NOT NULL': 'is_not_null',
        'BETWEEN': 'between',
    };
    const opMapReverse = {};
    for(const [k,v] of Object.entries(opMap)) opMapReverse[v] = k;

    // Map field type to QB type
    function qbType(metaType){
        if(metaType === 'number') return 'integer';
        if(metaType === 'date') return 'date';
        return 'string';
    }

    // Build QB filters from currentFields
    function buildQbFilters(){
        const filters = [];
        for(const [key, meta] of Object.entries(currentFields)){
            const filter = {
                id: key,
                label: meta.label + ' <code style="font-size:.65rem;color:#9ca3af">' + key + '</code>',
                type: qbType(meta.type),
            };

            // Map operators per type
            const typeOps = opsByType[meta.type] || ['=','!=','LIKE','IN'];
            filter.operators = typeOps.map(o => opMap[o]).filter(Boolean);

            // Enum values → select input
            if(meta.type === 'enum' && meta.options && meta.options.length){
                filter.input = 'select';
                filter.values = {};
                meta.options.forEach(o => { filter.values[o] = o; });
                // Also allow text input for IN operator
                filter.valueSetter = function(rule, value) {
                    if(rule.operator && (rule.operator.type === 'in' || rule.operator.type === 'not_in')){
                        rule.$el.find('.rule-value-container input').val(value);
                    } else {
                        rule.$el.find('.rule-value-container select').val(value);
                    }
                };
            }

            if(meta.type === 'date'){
                filter.type = 'string';
                filter.input = function(rule, name){
                    const presetOpts = `
                        <option value="">Custom date...</option>
                        <optgroup label="Relative">
                            <option value="{{today}}">Today</option>
                            <option value="{{yesterday}}">Yesterday</option>
                            <option value="{{last_7_days}}">Last 7 Days</option>
                            <option value="{{last_30_days}}">Last 30 Days</option>
                            <option value="{{last_90_days}}">Last 90 Days</option>
                        </optgroup>
                        <optgroup label="Week">
                            <option value="{{this_week}}">This Week</option>
                            <option value="{{last_week}}">Last Week</option>
                        </optgroup>
                        <optgroup label="Month">
                            <option value="{{this_month}}">This Month</option>
                            <option value="{{last_month}}">Last Month</option>
                        </optgroup>
                        <optgroup label="Quarter">
                            <option value="{{this_quarter}}">This Quarter</option>
                            <option value="{{last_quarter}}">Last Quarter</option>
                        </optgroup>
                        <optgroup label="Year">
                            <option value="{{this_year}}">This Year</option>
                            <option value="{{last_year}}">Last Year</option>
                        </optgroup>`;
                    return `<div class="qb-date-wrap">
                        <select class="form-select form-select-sm qb-date-preset">${presetOpts}</select>
                        <div class="qb-date-custom-wrap">
                            <input type="text" class="form-control form-control-sm qb-date-from" name="${name}_1" placeholder="YYYY-MM-DD">
                            <span class="qb-date-sep">to</span>
                            <input type="text" class="form-control form-control-sm qb-date-to" name="${name}_2" placeholder="YYYY-MM-DD">
                        </div>
                    </div>`;
                };
                filter.valueGetter = function(rule){
                    const $w = rule.$el.find('.qb-date-wrap');
                    const preset = $w.find('.qb-date-preset').val();
                    if(preset) return preset;
                    const isBetween = rule.operator && rule.operator.type === 'between';
                    if(isBetween){
                        const from = $w.find('.qb-date-from').val() || '';
                        const to = $w.find('.qb-date-to').val() || '';
                        return [from, to];
                    }
                    return $w.find('.qb-date-from').val() || '';
                };
                filter.valueSetter = function(rule, value){
                    const $w = rule.$el.find('.qb-date-wrap');
                    if(typeof value === 'string' && value.startsWith('{{')){
                        $w.find('.qb-date-preset').val(value).trigger('change');
                    } else if(Array.isArray(value)){
                        $w.find('.qb-date-preset').val('');
                        $w.find('.qb-date-from').val(value[0] || '');
                        $w.find('.qb-date-to').val(value[1] || '');
                        toggleDateCustom($w, rule);
                    } else {
                        $w.find('.qb-date-preset').val('');
                        $w.find('.qb-date-from').val(value || '');
                        toggleDateCustom($w, rule);
                    }
                };
            }

            filters.push(filter);
        }
        return filters;
    }

    // Convert saved where[] conditions → QB rules format
    function savedConditionsToRules(){
        const savedWhere = <?= json_encode($ds['where'] ?? []) ?>;
        const savedLogic = '<?= esc($ds['cond_logic'] ?? 'AND') ?>';
        if(!savedWhere.length) return null;

        const rules = [];
        savedWhere.forEach(function(w){
            let qbOp = opMap[w.operator] || 'equal';
            let val = w.value;

            // Date preset values — use 'equal' operator (backend resolves to BETWEEN)
            if(typeof val === 'string' && val.match(/^\{\{.+\}\}$/)){
                qbOp = 'equal'; // Any operator works, preset overrides to BETWEEN on backend
                // val stays as the preset token
            }
            // BETWEEN: convert "start..end" to array
            else if(qbOp === 'between' && typeof val === 'string'){
                if(val.includes('..')){
                    val = val.split('..').map(s => s.trim());
                } else if(val.includes(',')){
                    val = val.split(',').map(s => s.trim());
                }
            }

            // IN/NOT IN: convert comma string to array
            if((qbOp === 'in' || qbOp === 'not_in') && typeof val === 'string'){
                val = val.split(',').map(s => s.trim());
            }

            rules.push({ id: w.field, operator: qbOp, value: val });
        });

        return { condition: savedLogic, rules: rules };
    }

    // Helper: toggle date custom inputs visibility
    function toggleDateCustom($w, rule, isBetween){
        if(typeof isBetween === 'undefined'){
            const $rule = $w.closest('.rule-container');
            isBetween = $rule.find('.rule-operator-container select').val() === 'between';
        }
        const hasPreset = $w.find('.qb-date-preset').val();
        $w.find('.qb-date-custom-wrap').toggle(!hasPreset);
        $w.find('.qb-date-to, .qb-date-sep').toggle(!hasPreset && isBetween);
    }

    function initQueryBuilder(){
        const filters = buildQbFilters();
        if(!filters.length){
            $('#queryBuilder').hide();
            $('#qbNoDataset').show();
            return;
        }

        $('#queryBuilder').show();
        $('#qbNoDataset').hide();

        // Destroy existing instance
        if(qbInitialized){
            $('#queryBuilder').queryBuilder('destroy');
        }

        const savedRules = qbInitialized ? null : savedConditionsToRules();

        const qbConfig = {
            filters: filters,
            rules: savedRules || { condition: 'AND', rules: [] },
            allow_empty: true,
            display_empty_filter: true,
            display_errors: false,
            select_placeholder: '-- Choose field --',
            icons: {
                add_group: 'fa-solid fa-folder-plus',
                add_rule: 'fa-solid fa-plus',
                remove_group: 'fa-solid fa-trash-can',
                remove_rule: 'fa-solid fa-trash-can',
                error: 'fa-solid fa-triangle-exclamation',
            },
            lang: {
                add_rule: 'Rule',
                add_group: 'Group',
                delete_rule: 'Remove',
                delete_group: 'Remove',
                conditions: { AND: 'AND', OR: 'OR' },
                operators: {
                    equal: 'equals',
                    not_equal: 'not equals',
                    greater: 'greater than',
                    greater_or_equal: 'greater or equal',
                    less: 'less than',
                    less_or_equal: 'less or equal',
                    in: 'in list',
                    not_in: 'not in list',
                    contains: 'contains',
                    not_contains: 'not contains',
                    between: 'between',
                    is_null: 'is empty',
                    is_not_null: 'is not empty',
                },
            },
            operators: [
                { type: 'equal',            nb_inputs: 1, multiple: false, apply_to: ['string','number','datetime'] },
                { type: 'not_equal',        nb_inputs: 1, multiple: false, apply_to: ['string','number','datetime'] },
                { type: 'greater',          nb_inputs: 1, multiple: false, apply_to: ['number','datetime'] },
                { type: 'greater_or_equal', nb_inputs: 1, multiple: false, apply_to: ['number','datetime'] },
                { type: 'less',             nb_inputs: 1, multiple: false, apply_to: ['number','datetime'] },
                { type: 'less_or_equal',    nb_inputs: 1, multiple: false, apply_to: ['number','datetime'] },
                { type: 'in',               nb_inputs: 1, multiple: false, apply_to: ['string','number'] },
                { type: 'not_in',           nb_inputs: 1, multiple: false, apply_to: ['string','number'] },
                { type: 'contains',         nb_inputs: 1, multiple: false, apply_to: ['string'] },
                { type: 'not_contains',     nb_inputs: 1, multiple: false, apply_to: ['string'] },
                { type: 'between',          nb_inputs: 2, multiple: false, apply_to: ['number','datetime'] },
                { type: 'is_null',          nb_inputs: 0, multiple: false, apply_to: ['string','number','datetime'] },
                { type: 'is_not_null',      nb_inputs: 0, multiple: false, apply_to: ['string','number','datetime'] },
            ],
        };

        $('#queryBuilder').queryBuilder(qbConfig);
        qbInitialized = true;

        // Toggle custom date inputs based on preset selection and operator
        $('#queryBuilder').on('change', '.qb-date-preset', function(){
            const $w = $(this).closest('.qb-date-wrap');
            const $cw = $w.find('.qb-date-custom-wrap');
            if($(this).val()){
                $cw.hide();
                $w.find('.qb-date-from, .qb-date-to').val('');
            } else {
                $cw.show();
                // Check if between operator — show/hide "to" field
                const $rule = $(this).closest('.rule-container');
                const isBetween = $rule.find('.rule-operator-container select').val() === 'between';
                $w.find('.qb-date-to, .qb-date-sep').toggle(isBetween);
                $w.find('.qb-date-from').focus();
            }
        });

        // When operator changes on a date rule, toggle the "to" field
        $('#queryBuilder').on('change', '.rule-operator-container select', function(){
            const $rule = $(this).closest('.rule-container');
            const $w = $rule.find('.qb-date-wrap');
            if($w.length) toggleDateCustom($w, null, $(this).val() === 'between');
        });

        // Init state for existing rules
        $('#queryBuilder').find('.qb-date-wrap').each(function(){
            const $w = $(this);
            const $rule = $w.closest('.rule-container');
            const isBetween = $rule.find('.rule-operator-container select').val() === 'between';
            if($w.find('.qb-date-preset').val()){
                $w.find('.qb-date-custom-wrap').hide();
            } else {
                $w.find('.qb-date-custom-wrap').show();
                $w.find('.qb-date-to, .qb-date-sep').toggle(isBetween);
            }
        });
    }

    // Convert QB rules → flat where array for backend
    function qbRulesToConditions(){
        if(!qbInitialized) return { where: [], logic: 'AND' };

        const result = $('#queryBuilder').queryBuilder('getRules', { allow_invalid: true });
        if(!result || !result.rules || !result.rules.length){
            return { where: [], logic: 'AND' };
        }

        // Flatten rules (QB supports nested groups, we flatten to our format)
        const conditions = [];
        function flattenRules(group){
            (group.rules || []).forEach(function(rule){
                if(rule.rules){
                    // Nested group — flatten recursively
                    flattenRules(rule);
                } else {
                    const op = opMapReverse[rule.operator] || '=';
                    let val = rule.value;

                    // BETWEEN: join as "start..end"
                    if(op === 'BETWEEN' && Array.isArray(val)){
                        val = val.join('..');
                    }
                    // IN/NOT IN: join as comma string
                    if((op === 'IN' || op === 'NOT IN') && Array.isArray(val)){
                        val = val.join(',');
                    }

                    conditions.push({ field: rule.id, operator: op, value: val ?? '' });
                }
            });
        }
        flattenRules(result);

        return { where: conditions, logic: result.condition || 'AND' };
    }

    // ══════════ AGGREGATION BUILDER (Summary Cards) ══════════
    const aggFunctions = ['COUNT', 'SUM', 'AVG', 'MIN', 'MAX', 'COUNT_DISTINCT'];

    function buildFieldOptions(selectedVal){
        let html = '<option value="*">* (All Records)</option>';
        for(const [key, meta] of Object.entries(currentFields)){
            const sel = (key === selectedVal) ? 'selected' : '';
            html += `<option value="${key}" ${sel}>${meta.label}</option>`;
        }
        return html;
    }

    function addAggRow(data){
        data = data || {};
        const idx = $('#aggRowsWrap .agg-row').length;
        const fnVal = data.fn || 'COUNT';
        const fieldVal = data.field || '*';
        const aliasVal = data.alias || '';
        const labelVal = data.label || '';
        const formatVal = data.format || 'number';
        const clickVal = data.click_url || '';
        const condField = data.cond_field || '';
        const condOp = data.cond_op || '=';
        const condValue = data.cond_value || '';
        const hasCond = !!(condField);

        const fnLabels = {COUNT:'Count',SUM:'Total',AVG:'Average',MIN:'Minimum',MAX:'Maximum',COUNT_DISTINCT:'Count Unique'};
        const fnOptions = aggFunctions.map(f => `<option value="${f}" ${f===fnVal?'selected':''}>${fnLabels[f]||f}</option>`).join('');
        const formatOptions = `<option value="number" ${formatVal==='number'?'selected':''}>Number</option>
            <option value="currency" ${formatVal==='currency'?'selected':''}>Currency ($)</option>
            <option value="percent" ${formatVal==='percent'?'selected':''}>Percent (%)</option>`;

        const html = `<div class="agg-row" data-idx="${idx}">
            <div class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-0">Show me the</label>
                    <select class="form-select form-select-sm agg-fn">${fnOptions}</select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">of</label>
                    <select class="form-select form-select-sm agg-field">${buildFieldOptions(fieldVal)}</select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">Display Label</label>
                    <input type="text" class="form-control form-control-sm agg-label" value="${$('<span>').text(labelVal).html()}" placeholder="e.g. Total Leads">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Format As</label>
                    <select class="form-select form-select-sm agg-format">${formatOptions}</select>
                </div>
                <div class="col-md-1">
                    <input type="hidden" class="agg-alias" value="${aliasVal}">
                    <button type="button" class="btn btn-sm btn-text-danger remove-agg-row" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                </div>
            </div>
            <!-- Conditional toggle -->
            <div class="d-flex align-items-center gap-2 mt-2">
                <div class="form-check form-check-sm mb-0">
                    <input type="checkbox" class="form-check-input agg-cond-toggle" ${hasCond?'checked':''}>
                    <label class="form-check-label" style="font-size:.72rem">Only count records where a field matches a value</label>
                </div>
                <input type="text" class="form-control form-control-sm agg-click-url" value="${$('<span>').text(clickVal).html()}" placeholder="Click URL (optional)" style="max-width:200px;font-size:.72rem">
            </div>
            <!-- Conditional fields -->
            <div class="agg-cond-wrap" style="${hasCond?'':'display:none'}">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-0">Where field</label>
                        <select class="form-select form-select-sm agg-cond-field">${buildFieldOptions(condField)}</select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-0">Condition</label>
                        <select class="form-select form-select-sm agg-cond-op">
                            <option value="=" ${condOp==='='?'selected':''}>equals</option>
                            <option value="!=" ${condOp==='!='?'selected':''}>is not</option>
                            <option value=">" ${condOp==='>'?'selected':''}>greater than</option>
                            <option value="<" ${condOp==='<'?'selected':''}>less than</option>
                            <option value="IN" ${condOp==='IN'?'selected':''}>is one of</option>
                            <option value="LIKE" ${condOp==='LIKE'?'selected':''}>contains</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small mb-0">Value</label>
                        <input type="text" class="form-control form-control-sm agg-cond-value" value="${$('<span>').text(condValue).html()}" placeholder="e.g. Open">
                    </div>
                </div>
            </div>
        </div>`;

        $('#aggRowsWrap').append(html);
        $('#noCondMsg').hide();
    }

    function refreshAggFieldDropdowns(){
        $('#aggRowsWrap .agg-field, #aggRowsWrap .agg-cond-field').each(function(){
            const $sel = $(this);
            const curVal = $sel.val();
            $sel.html(buildFieldOptions(curVal));
            if(curVal) $sel.val(curVal);
        });
    }

    // Build SELECT expression from aggregation rows
    function buildAggSelect(){
        const parts = [];
        $('#aggRowsWrap .agg-row').each(function(){
            const fn = $(this).find('.agg-fn').val();
            const field = $(this).find('.agg-field').val();
            const alias = $(this).find('.agg-alias').val().trim();
            if(!alias) return;

            const hasCond = $(this).find('.agg-cond-toggle').is(':checked');
            const condField = $(this).find('.agg-cond-field').val();
            const condOp = $(this).find('.agg-cond-op').val();
            const condValue = $(this).find('.agg-cond-value').val().trim();

            let expr = '';
            if(fn === 'COUNT_DISTINCT'){
                if(hasCond && condField && condValue){
                    expr = `COUNT(DISTINCT IF(${condField} ${condOp} '${condValue}', ${field === '*' ? '1' : field}, NULL))`;
                } else {
                    expr = `COUNT(DISTINCT ${field})`;
                }
            } else if(hasCond && condField && condValue){
                // Conditional aggregation: SUM(IF(field op 'value', 1, 0))
                if(fn === 'COUNT'){
                    expr = `SUM(IF(${condField} ${condOp} '${condValue}', 1, 0))`;
                } else {
                    const valField = field === '*' ? '1' : field;
                    expr = `${fn}(IF(${condField} ${condOp} '${condValue}', ${valField}, NULL))`;
                }
            } else {
                expr = `${fn}(${field})`;
            }

            parts.push(`${expr} AS ${alias}`);
        });
        return parts.join(', ');
    }

    // Collect aggregation rows data for config_json
    function collectAggData(){
        const items = [];
        $('#aggRowsWrap .agg-row').each(function(){
            const item = {
                fn: $(this).find('.agg-fn').val(),
                field: $(this).find('.agg-field').val(),
                alias: $(this).find('.agg-alias').val().trim(),
                label: $(this).find('.agg-label').val().trim(),
                format: $(this).find('.agg-format').val(),
                click_url: $(this).find('.agg-click-url').val().trim(),
            };
            if($(this).find('.agg-cond-toggle').is(':checked')){
                item.cond_field = $(this).find('.agg-cond-field').val();
                item.cond_op = $(this).find('.agg-cond-op').val();
                item.cond_value = $(this).find('.agg-cond-value').val().trim();
            }
            if(item.alias) items.push(item);
        });
        return items;
    }

    // Toggle conditional
    $(document).on('change', '.agg-cond-toggle', function(){
        $(this).closest('.agg-row').find('.agg-cond-wrap').toggle(this.checked);
    });

    // Remove agg row
    $(document).on('click', '.remove-agg-row', function(){ $(this).closest('.agg-row').remove(); });

    // Add agg row button
    $('#addAggRow').on('click', function(){ addAggRow(); });

    // ══════════ EVENTS ══════════

    $('#datasetSelect').on('change', function(){ loadDatasetFields(this.value); });

    $('#widgetType').on('change', function(){ showActiveWidgetCfg(); updateWidgetTypeHelp(); });

    $('input[name="cfg_summary_mode"]').on('change', function(){
        // Mode change doesn't need UI toggle since we use a unified agg builder
    });

    $(document).on('click', '.remove-row', function(){ $(this).closest('.rule-row').remove(); });

    $('#accessGroups').select2({
        placeholder: $('#accessGroups').data('placeholder') || 'Select teams',
        width: '100%',
        closeOnSelect: false
    });

    // Select2 for user search
    $('#accessUsers').select2({
        ajax: {
            url: '<?= site_url("master/dashboard-widgets/search-users") ?>',
            dataType: 'json', delay: 300,
            data: function(params){ return {q: params.term}; },
            processResults: function(data){ return {results: data.results}; }
        },
        minimumInputLength: 2,
        placeholder: $('#accessUsers').data('placeholder') || 'Search users...',
        allowClear: true,
        width: '100%',
        closeOnSelect: false
    });

    // Preview
    $('#btnPreview').on('click', function(){
        $('#livePreviewBox').html('<div class="text-center py-2"><span class="spinner-border spinner-border-sm"></span></div>');
        $.post('<?= site_url("master/dashboard-widgets/preview") ?>', {
            widget_id: <?= (int)($widget['id'] ?? 0) ?>, [csrfName]: csrfHash
        }, function(res){
            csrfHash = res.csrf_token_value;
            $('#livePreviewBox').html(res.html || '<div class="text-muted small">No preview</div>');
        }, 'json');
    });

    // ══════════ SUBMIT ══════════
    $('#widgetForm').on('change input', 'input, select, textarea', function(){
        isDirty = true;
    });

    window.addEventListener('beforeunload', function(e){
        if(isDirty && !isSubmitting){
            e.preventDefault();
            e.returnValue = '';
        }
    });

    $('#widgetForm').on('submit', function(e){
        e.preventDefault();
        isSubmitting = true;

        if(!validateStep(1)) { isSubmitting = false; goToStep(1); return; }

        const fd = new FormData(this);
        fd.append(csrfName, csrfHash);
        const wt = $('#widgetType').val();

        // Extract conditions from QueryBuilder
        const qbData = qbRulesToConditions();
        fd.set('cond_logic', qbData.logic);
        // Remove any existing cond fields (FormData may have none, but be safe)
        fd.delete('cond_field[]');
        fd.delete('cond_op[]');
        fd.delete('cond_value[]');
        qbData.where.forEach(function(w){
            fd.append('cond_field[]', w.field);
            fd.append('cond_op[]', w.operator);
            fd.append('cond_value[]', w.value);
        });

        // Table type: build ds_select from checked columns
        if(wt === 'table'){
            const cols = [];
            $('.tbl-col-check:checked').each(function(){ cols.push($(this).val()); });
            fd.set('ds_select', cols.join(', ') || '*');
        }

        // Chart type: auto-build group_by + select + order
        if(wt === 'chart'){
            const labelField = $('#chartLabelField').val();
            const aggSelect  = $('#chartAggSelect').val() || 'COUNT(*) AS value';
            if(labelField){
                fd.set('ds_select', labelField + ' AS label, ' + aggSelect);
                fd.set('ds_group_by', labelField);
                fd.set('ds_order_field', labelField);
                fd.set('cfg_label_field', 'label');
                fd.set('cfg_value_field', 'value');
            }
        }

        // Summary card type: build from visual aggregation builder
        if(wt === 'summary_card'){
            const aggSelect = buildAggSelect();
            if(!aggSelect){
                isSubmitting = false;
                showFormAlert('Please add at least one metric in Step 2.');
                goToStep(2);
                return;
            }
            fd.set('ds_select', aggSelect);

            // Build items for config_json
            const aggItems = collectAggData();
            const mode = $('input[name="cfg_summary_mode"]:checked').val() || 'single';

            if(mode === 'single' && aggItems.length > 0){
                fd.set('cfg_value_field', aggItems[0].alias);
                fd.set('cfg_label', aggItems[0].label);
                fd.set('cfg_format', aggItems[0].format);
            }

            // Always send items for multi mode or for storage
            aggItems.forEach(function(item, i){
                fd.append('multi_value_field[]', item.alias);
                fd.append('multi_label[]', item.label);
                fd.append('multi_click_url[]', item.click_url || '');
                fd.append('multi_format[]', item.format);
            });

            // Store aggregation config for re-editing
            fd.set('cfg_agg_rows', JSON.stringify(aggItems));
        }

        $.ajax({
            url: '<?= $action ?>',
            type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error === 'No'){
                    isDirty = false;
                    window.location.href = '<?= site_url("master/dashboard-widgets") ?>?dashboard_id=' + $('[name=dashboard_id]').val();
                } else {
                    isSubmitting = false;
                    showFormAlert(res.message || Object.values(res.errors || {}).join('<br>') || 'Unable to save the widget right now.');
                }
            },
            error: function(xhr){
                isSubmitting = false;
                const res = xhr.responseJSON || {};
                csrfHash = res.csrf_token_value || csrfHash;
                showFormAlert(res.message || Object.values(res.errors || {}).join('<br>') || 'Unable to save the widget right now.');
            }
        });
    });

    // ══════════ INIT ══════════
    const initDs = '<?= esc($currentDataset) ?>';
    if(initDs) loadDatasetFields(initDs);

    // Restore aggregation rows from saved config (edit mode)
    <?php
    $aggRows = $cfg['agg_rows'] ?? [];
    // Backwards compatibility: if no agg_rows but we have old select expression, build from items
    if (empty($aggRows) && !empty($cfg['items'])) {
        foreach ($cfg['items'] as $item) {
            $aggRows[] = [
                'fn' => 'COUNT', 'field' => '*',
                'alias' => $item['value_field'] ?? '',
                'label' => $item['label'] ?? '',
                'format' => $item['format'] ?? 'number',
                'click_url' => $item['click_url'] ?? '',
            ];
        }
    }
    // Single mode backward compat
    if (empty($aggRows) && !empty($cfg['value_field'])) {
        $aggRows[] = [
            'fn' => 'COUNT', 'field' => '*',
            'alias' => $cfg['value_field'] ?? 'value',
            'label' => $cfg['label'] ?? '',
            'format' => $cfg['format'] ?? 'number',
        ];
    }
    ?>
    <?php if (!empty($aggRows)): ?>
    const savedAggRows = <?= json_encode($aggRows) ?>;
    savedAggRows.forEach(function(r){ addAggRow(r); });
    <?php else: ?>
    // Add one default row for new widgets
    <?php if (!$isEdit): ?>
    addAggRow({ fn: 'COUNT', field: '*', alias: 'total', label: 'Total', format: 'number' });
    <?php endif; ?>
    <?php endif; ?>

    showActiveWidgetCfg();
    updateWidgetTypeHelp();

    // ══════════ AUTO-GENERATE ALIAS ══════════
    $(document).on('input', '.agg-label', function(){
        const label = $(this).val().trim();
        const alias = label.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') || '';
        $(this).closest('.agg-row').find('.agg-alias').val(alias);
    });

    // ══════════ ICON PICKER ══════════
    const commonIcons = [
        'fa-solid fa-chart-bar','fa-solid fa-chart-pie','fa-solid fa-chart-line','fa-solid fa-chart-area',
        'fa-solid fa-table','fa-solid fa-table-cells','fa-solid fa-list','fa-solid fa-list-check',
        'fa-solid fa-square-poll-vertical','fa-solid fa-square-poll-horizontal',
        'fa-solid fa-users','fa-solid fa-user','fa-solid fa-user-plus','fa-solid fa-user-check',
        'fa-solid fa-briefcase','fa-solid fa-building','fa-solid fa-city',
        'fa-solid fa-dollar-sign','fa-solid fa-coins','fa-solid fa-money-bill',
        'fa-solid fa-trophy','fa-solid fa-medal','fa-solid fa-star','fa-solid fa-crown',
        'fa-solid fa-bolt','fa-solid fa-fire','fa-solid fa-rocket','fa-solid fa-gauge-high',
        'fa-solid fa-sun','fa-solid fa-solar-panel','fa-solid fa-plug','fa-solid fa-battery-full',
        'fa-solid fa-phone','fa-solid fa-envelope','fa-solid fa-bell','fa-solid fa-calendar',
        'fa-solid fa-calendar-check','fa-solid fa-calendar-days','fa-solid fa-clock',
        'fa-solid fa-circle-check','fa-solid fa-circle-xmark','fa-solid fa-triangle-exclamation',
        'fa-solid fa-flag','fa-solid fa-tag','fa-solid fa-tags','fa-solid fa-bookmark',
        'fa-solid fa-file','fa-solid fa-file-lines','fa-solid fa-file-shield','fa-solid fa-file-invoice',
        'fa-solid fa-folder','fa-solid fa-folder-open','fa-solid fa-box','fa-solid fa-cube',
        'fa-solid fa-arrow-trend-up','fa-solid fa-arrow-trend-down','fa-solid fa-arrows-rotate',
        'fa-solid fa-filter','fa-solid fa-magnifying-glass','fa-solid fa-gear','fa-solid fa-wrench',
        'fa-solid fa-shield','fa-solid fa-lock','fa-solid fa-key','fa-solid fa-fingerprint',
        'fa-solid fa-cloud-arrow-up','fa-solid fa-cloud-arrow-down','fa-solid fa-download',
        'fa-solid fa-receipt','fa-solid fa-hourglass-half','fa-solid fa-temperature-half',
        'fa-solid fa-eye','fa-solid fa-bullseye','fa-solid fa-crosshairs','fa-solid fa-location-dot',
        'fa-solid fa-map','fa-solid fa-globe','fa-solid fa-house','fa-solid fa-warehouse',
        'fa-solid fa-truck','fa-solid fa-handshake','fa-solid fa-thumbs-up','fa-solid fa-heart',
        'fa-solid fa-lightbulb','fa-solid fa-palette','fa-solid fa-wand-magic-sparkles',
    ];

    function renderIconGrid(filter){
        const $grid = $('#iconGrid');
        $grid.empty();
        const q = (filter || '').toLowerCase();
        commonIcons.forEach(function(ic){
            if(q && !ic.toLowerCase().includes(q)) return;
            const $btn = $(`<button type="button" class="btn btn-sm btn-outline-secondary p-1" style="width:32px;height:32px;font-size:.8rem" title="${ic}"><i class="${ic}"></i></button>`);
            $btn.on('click', function(){
                $('#iconInput').val(ic);
                $('#iconPreviewBox').html(`<i class="${ic}"></i>`);
                $('#iconPickerPanel').hide();
            });
            $grid.append($btn);
        });
        if(!$grid.children().length){
            $grid.html('<div class="text-muted small text-center py-2">No icons match</div>');
        }
    }

    $('#openIconPicker, #iconInput').on('click', function(e){
        e.stopPropagation();
        const $panel = $('#iconPickerPanel');
        $panel.toggle();
        if($panel.is(':visible')){
            renderIconGrid('');
            $('#iconSearch').val('').focus();
        }
    });
    $('#iconSearch').on('input', function(){ renderIconGrid($(this).val()); });
    $('#iconPickerPanel').on('click', function(e){ e.stopPropagation(); });
    $(document).on('click', function(){ $('#iconPickerPanel').hide(); });
});
</script>

<?php echo $this->endSection();?>
