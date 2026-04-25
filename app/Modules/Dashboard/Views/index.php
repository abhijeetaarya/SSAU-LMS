<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php if (empty($dashboard)): ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="db-empty">
        <div class="db-empty-inner">
            <div class="db-empty-icon"><i class="fa fa-tachometer-alt"></i></div>
            <h4 class="fw-bold mb-1" style="color:var(--bs-heading-color)">Dashboard Coming Soon</h4>
            <p class="text-muted small">We're building the dashboard. Stay tuned!</p>
        </div>
    </div>
</div>
<?php else: ?>

<!-- GridStack CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/gridstack@10.3.1/dist/gridstack.min.css">
<style>
/* ── Dashboard page ── */
.db-header{padding:.5rem 0;}
.db-header h5{font-size:1.05rem;font-weight:700;margin:0;color:var(--bs-heading-color);}
.db-header .btn-label-secondary{border-radius:8px;}
.db-header .btn-icon{border-radius:8px;border:1px solid var(--bs-primary-border-subtle, #ddcdff);color:var(--bs-primary, #8c57ff);}
.db-header .btn-icon:hover{background:var(--bs-primary-bg-subtle, #ede4ff);color:var(--bs-primary, #8c57ff);}

/* ── Dashboard tab switcher ── */
.db-tabs{
    display:inline-flex;align-items:center;gap:2px;
    background:var(--bs-gray-100, #f1f5f9);
    border:1px solid var(--bs-border-color, #e5e7eb);
    border-radius:10px;padding:3px;
}
.db-tab{
    font-size:.78rem;font-weight:600;padding:.3rem .85rem;border-radius:8px;
    color:var(--bs-secondary-color, #667085);text-decoration:none;
    transition:all .2s;white-space:nowrap;line-height:1.4;
}
.db-tab:hover{color:var(--bs-primary, #8c57ff);background:var(--bs-card-bg, #fff);}
.db-tab.active{
    background:var(--bs-primary, #8c57ff);color:#fff;
    box-shadow:0 2px 6px rgba(var(--bs-primary-rgb, 140,87,255),.25);
}
.db-tab.active:hover{color:#fff;}

/* ── GridStack widget cards ── */
.grid-stack{min-height:100px;}
.grid-stack-item-content{
    border-radius:10px;overflow:hidden;
    background:var(--bs-card-bg, #fff);
    border:1px solid var(--bs-primary-border-subtle, #ddcdff);
    box-shadow:0 2px 8px rgba(var(--bs-primary-rgb, 140,87,255),.06);
    display:flex;flex-direction:column;
    transition:box-shadow .2s, border-color .2s;
}
.grid-stack-item-content:hover{
    box-shadow:0 4px 18px rgba(var(--bs-primary-rgb, 140,87,255),.12);
    border-color:var(--bs-primary, #8c57ff);
}
.grid-stack > .grid-stack-item > .grid-stack-item-content{inset:3px;}

/* ── Widget header ── */
.gs-item-head{
    display:flex;align-items:center;justify-content:space-between;
    padding:.5rem .75rem;cursor:move;min-height:36px;flex-shrink:0;
    background:var(--bs-primary, #8c57ff);
}
.gs-item-head .gs-title{
    font-size:.78rem;font-weight:700;color:#fff;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin:0;
}
.gs-item-head .gs-actions{display:flex;gap:2px;flex-shrink:0;}
.gs-item-head .gs-actions .btn{
    width:24px;height:24px;padding:0;
    display:inline-flex;align-items:center;justify-content:center;
    font-size:.68rem;border-radius:6px;
    color:rgba(255,255,255,.7);border:none;background:none;
}
.gs-item-head .gs-actions .btn:hover{
    background:rgba(255,255,255,.18);color:#fff;
}

/* ── Widget body ── */
.gs-item-body{flex:1;overflow:auto;padding:.6rem .75rem;background:var(--bs-card-bg, #fff);}
.gs-item-body .widget-skeleton{padding:.5rem 0;}
/* Summary card: gradient fills the full widget body */
.gs-item-body:has(.sc-anim-card:only-child){padding:0;}
.gs-item-body:has(.ms-anim-grid){padding:6px;}

/* ── Resize handle ── */
.grid-stack-item > .ui-resizable-se{
    width:14px !important;height:14px !important;right:3px !important;bottom:3px !important;
    background:none !important;
    border-right:2px solid var(--bs-primary-border-subtle, #ddcdff);
    border-bottom:2px solid var(--bs-primary-border-subtle, #ddcdff);
    border-radius:0 0 4px 0;opacity:0;transition:opacity .2s;
}
.grid-stack-item:hover > .ui-resizable-se{opacity:.7;}

/* ── Drag placeholder ── */
.grid-stack-placeholder > .placeholder-content{
    border:2px dashed var(--bs-primary, #8c57ff) !important;
    border-radius:10px;
    background:rgba(var(--bs-primary-rgb, 140,87,255),.04) !important;
}

/* ── Legacy summary compact (compat) ── */
.summary-card-compact{display:flex;align-items:center;gap:.6rem;height:100%;}
.summary-card-compact .sc-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;}
.summary-card-compact .sc-value{font-size:1.4rem;font-weight:800;line-height:1.1;color:var(--bs-heading-color, #101828);}
.summary-card-compact .sc-label{font-size:.72rem;color:var(--bs-secondary-color, #667085);line-height:1.2;margin-top:1px;}
.summary-card-compact .sc-trend{font-size:.68rem;margin-top:2px;}

/* ══════════ Animated gradient card (quotation dashboard style) ══════════ */
.sc-anim-card{
    position:relative;border-radius:0 0 10px 10px;padding:16px 14px;color:#fff;
    overflow:hidden;height:100%;display:flex;flex-direction:column;justify-content:center;
    background:radial-gradient(178% 106% at 26% 106%,var(--sc-glow) 0%,rgba(255,255,255,0) 72%),var(--sc-bg);
    box-shadow:inset 0 0 40px rgba(255,255,255,.03);
}
.sc-anim-card .sc-ic{
    width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,.2);
    display:flex;align-items:center;justify-content:center;font-size:.8rem;
    margin-bottom:10px;backdrop-filter:blur(4px);position:relative;z-index:2;
}
.sc-anim-card .sc-v{font-size:1.8rem;font-weight:800;line-height:1;margin-bottom:4px;position:relative;z-index:2;}
.sc-anim-card .sc-l{font-size:.72rem;font-weight:500;opacity:.85;position:relative;z-index:2;white-space:nowrap;}
.sc-anim-card .sc-t{font-size:.66rem;margin-top:6px;position:relative;z-index:2;display:flex;align-items:center;gap:3px;}
.sc-anim-card .sc-t.up{color:rgba(255,255,255,.9);}
.sc-anim-card .sc-t.dn{color:rgba(255,200,200,.9);}
.sc-anim-card .sc-t i{font-size:.55rem;}
.sc-anim-card .sc-t span{opacity:.6;}

/* Animated elements */
.sc-anim-card .sc-a{position:absolute;pointer-events:none;z-index:1;}
.sc-orb{width:45px;height:45px;border-radius:50%;background:rgba(255,255,255,.12);right:-8px;top:-8px;animation:scFloat 6s ease-in-out infinite;}
.sc-orb-glow{width:45px;height:45px;border-radius:50%;background:rgba(255,255,255,.06);right:-8px;top:-8px;animation:scPulse 2s infinite;}
.sc-orb-sm{width:20px;height:20px;border-radius:50%;background:rgba(255,255,255,.08);right:32px;top:8px;animation:scFloat 8s ease-in-out infinite reverse;}
.sc-float-icon{right:10px;bottom:8px;font-size:2.4rem;opacity:.08;animation:scIconFloat 4s ease-in-out infinite;}
.sc-sparkle{width:3px;height:3px;border-radius:50%;background:#fff;animation:scSparkle 3s infinite;}
.sc-sp1{right:20px;top:12px;}
.sc-sp2{right:50px;bottom:20px;animation-delay:1s;}

@keyframes scFloat{0%,100%{transform:translate(0,0) scale(1);}50%{transform:translate(-5px,7px) scale(1.1);}}
@keyframes scPulse{0%{transform:scale(1);opacity:.12;}100%{transform:scale(1.4);opacity:0;}}
@keyframes scIconFloat{0%,100%{transform:translateY(0) rotate(0deg);}50%{transform:translateY(-4px) rotate(4deg);}}
@keyframes scSparkle{0%,100%{opacity:0;transform:scale(0);}50%{opacity:.5;transform:scale(1);}}

/* Multi-summary grid */
.ms-anim-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(130px, 1fr));
    gap:8px;height:100%;align-content:stretch;
}
.ms-anim-grid .sc-mini{
    padding:14px 12px;border-radius:10px;min-height:0;
    display:flex;flex-direction:column;justify-content:center;
}
.ms-anim-grid .sc-mini .sc-v{font-size:1.4rem;margin-bottom:2px;}
.ms-anim-grid .sc-mini .sc-l{font-size:.66rem;}
.ms-anim-grid .sc-mini .sc-float-icon{font-size:1.6rem;right:6px;bottom:4px;}
.ms-anim-grid .sc-mini .sc-orb{width:35px;height:35px;}
.ms-anim-grid .sc-mini .sc-orb-glow{width:35px;height:35px;}

/* Chart/table widget body spacing */
.gs-item-body canvas,.gs-item-body .apexcharts-canvas{width:100% !important;}
.gs-item-body .table-responsive{margin:0 -.75rem;width:calc(100% + 1.5rem);}

@media(max-width:575px){
    .ms-anim-grid{grid-template-columns:1fr 1fr;gap:6px;}
    .ms-anim-grid .sc-mini{padding:10px 8px;}
    .ms-anim-grid .sc-mini .sc-v{font-size:1.1rem;}
    .sc-anim-card .sc-v{font-size:1.4rem;}
    .sc-anim-card .sc-ic{width:26px;height:26px;font-size:.7rem;}
}

/* ── Filter bar ── */
.filter-bar{
    padding:.5rem .85rem;border-radius:10px;
    background:var(--bs-card-bg, #fff);
    border:1px solid var(--bs-primary-border-subtle, #ddcdff);
    box-shadow:0 2px 6px rgba(var(--bs-primary-rgb, 140,87,255),.04);
}
.filter-bar .form-label{font-size:.7rem;margin-bottom:2px;color:var(--bs-secondary-color, #667085);font-weight:600;}
.filter-bar .form-control-sm,.filter-bar .form-select-sm{font-size:.75rem;padding:.2rem .5rem;height:28px;border-radius:7px;border-color:var(--bs-primary-border-subtle, #ddcdff);}
.filter-bar .form-control-sm:focus,.filter-bar .form-select-sm:focus{border-color:var(--bs-primary, #8c57ff);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb, 140,87,255),.08);}
.filter-bar .btn-sm{font-size:.72rem;padding:.2rem .6rem;height:28px;border-radius:7px;}
.filter-bar .btn-primary{background:var(--bs-primary, #8c57ff);border:none;}
.filter-bar .btn-primary:hover{box-shadow:0 2px 8px rgba(var(--bs-primary-rgb, 140,87,255),.25);}

/* ── Resize dropdown ── */
.resize-dropdown{min-width:180px;padding:.5rem;border-radius:10px;border:1px solid var(--bs-primary-border-subtle, #ddcdff);box-shadow:0 8px 24px rgba(0,0,0,.1);}
.resize-dropdown label{font-size:.7rem;color:var(--bs-secondary-color, #667085);margin-bottom:2px;font-weight:600;}
.resize-dropdown select{font-size:.75rem;padding:.2rem .4rem;border-radius:6px;}
.resize-dropdown .dropdown-item{border-radius:6px;font-size:.78rem;}
.resize-dropdown .dropdown-item:hover{background:var(--bs-primary-bg-subtle, #ede4ff);color:var(--bs-primary, #8c57ff);}

/* ── Tables inside widgets ── */
.gs-item-body .table{font-size:.82rem;margin-bottom:0;}
.gs-item-body .table thead th,
.gs-item-body .table thead tr th{
    font-size:.68rem !important;font-weight:700 !important;text-transform:uppercase !important;letter-spacing:.3px;
    color:#fff !important;background:var(--bs-primary, #8c57ff) !important;background-color:var(--bs-primary, #8c57ff) !important;
    border-bottom:none !important;border-block-end-color:var(--bs-primary, #8c57ff) !important;
    padding:.45rem .6rem !important;white-space:nowrap;
}
.gs-item-body .table thead th:first-child{border-radius:6px 0 0 0;}
.gs-item-body .table thead th:last-child{border-radius:0 6px 0 0;}
.gs-item-body .table tbody td{padding:.4rem .6rem;border-bottom:1px solid var(--bs-gray-100, #f1f5f9);color:var(--bs-body-color);}
.gs-item-body .table tbody tr:hover{background:var(--bs-primary-bg-subtle, #ede4ff);}

/* ── Widget Catalog Offcanvas ── */
.widget-catalog-card{
    border:1px solid var(--bs-primary-border-subtle, #ddcdff);border-radius:10px;padding:.75rem;
    cursor:pointer;transition:all .2s;background:var(--bs-card-bg, #fff);
}
.widget-catalog-card:hover{
    border-color:var(--bs-primary, #8c57ff);
    box-shadow:0 4px 14px rgba(var(--bs-primary-rgb, 140,87,255),.12);
    transform:translateY(-1px);
}
.widget-catalog-card .wc-icon{
    width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;
    font-size:.85rem;flex-shrink:0;
}
.widget-catalog-card .wc-title{font-size:.82rem;font-weight:600;color:var(--bs-heading-color);margin:0;}
.widget-catalog-card .wc-type{font-size:.65rem;text-transform:uppercase;letter-spacing:.3px;font-weight:600;}
.widget-catalog-empty{text-align:center;padding:2rem 1rem;color:var(--bs-secondary-color, #667085);}
.widget-catalog-empty i{font-size:2rem;opacity:.4;margin-bottom:.5rem;display:block;}
[data-bs-theme=dark] .widget-catalog-card{background:var(--bs-tertiary-bg, #403c5a);border-color:var(--bs-gray-300, #686480);}
[data-bs-theme=dark] .widget-catalog-card:hover{border-color:var(--bs-primary, #8c57ff);}

/* ── Empty state ── */
.db-empty{display:flex;align-items:center;justify-content:center;min-height:60vh;}
.db-empty-inner{text-align:center;max-width:320px;}
.db-empty-icon{width:64px;height:64px;border-radius:16px;background:var(--bs-primary, #8c57ff);display:inline-flex;align-items:center;justify-content:center;margin-bottom:1rem;}
.db-empty-icon i{font-size:1.5rem;color:#fff;}

/* ── Dark mode ── */
[data-bs-theme=dark] .grid-stack-item-content{background:var(--bs-body-bg, #28243d);}
[data-bs-theme=dark] .gs-item-head{background:color-mix(in sRGB, var(--bs-primary, #8c57ff) 85%, #000);}
[data-bs-theme=dark] .gs-item-body{background:var(--bs-body-bg, #28243d);}
[data-bs-theme=dark] .filter-bar{background:var(--bs-body-bg, #28243d);border-color:var(--bs-gray-300, #686480);}
[data-bs-theme=dark] .filter-bar .form-control-sm,[data-bs-theme=dark] .filter-bar .form-select-sm{background:var(--bs-tertiary-bg, #403c5a);border-color:var(--bs-gray-300, #686480);color:var(--bs-body-color);}
[data-bs-theme=dark] .resize-dropdown{background:var(--bs-body-bg, #28243d);border-color:var(--bs-gray-300, #686480);}
[data-bs-theme=dark] .resize-dropdown select{background:var(--bs-tertiary-bg, #403c5a);border-color:var(--bs-gray-300, #686480);color:var(--bs-body-color);}
[data-bs-theme=dark] .summary-card-compact .sc-value{color:var(--bs-heading-color, #e7e3fc);}
[data-bs-theme=dark] .db-header .btn-icon{border-color:var(--bs-gray-300, #686480);}
[data-bs-theme=dark] .db-header .btn-icon:hover{background:var(--bs-primary-bg-subtle, #403468);}
[data-bs-theme=dark] .db-tabs{background:var(--bs-tertiary-bg, #403c5a);border-color:var(--bs-gray-300, #686480);}
[data-bs-theme=dark] .db-tab{color:var(--bs-body-color);}
[data-bs-theme=dark] .db-tab:hover{background:var(--bs-body-bg, #28243d);color:var(--bs-primary, #8c57ff);}
[data-bs-theme=dark] .db-tab.active{background:var(--bs-primary, #8c57ff);color:#fff;}
</style>

<div class="container-xxl flex-grow-1 container-p-y pt-2">

    <!-- Header -->
    <div class="db-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <?php if (count($dashboards) > 1): ?>
            <div class="db-tabs">
                <?php foreach ($dashboards as $d): ?>
                <a class="db-tab <?= $d['id'] == $dashboard['id'] ? 'active' : '' ?>"
                   href="<?= site_url('dashboard?board=' . $d['slug']) ?>">
                    <?= esc($d['title']) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <h5><?= esc($dashboard['title']) ?></h5>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-1">
            <button class="btn btn-sm btn-primary py-1 px-2" id="addWidgetBtn" title="Add Widget" style="font-size:.72rem;height:28px;border-radius:8px">
                <i class="fa-solid fa-plus me-1" style="font-size:.65rem"></i>Add Widget
            </button>
            <button class="btn btn-sm btn-icon btn-label-secondary py-1" id="refreshAll" title="Refresh All" style="width:28px;height:28px">
                <i class="fa fa-sync-alt" style="font-size:.7rem"></i>
            </button>
            <button class="btn btn-sm btn-icon btn-label-secondary py-1" id="lockToggle" title="Lock/Unlock layout" style="width:28px;height:28px">
                <i class="fa fa-lock-open" style="font-size:.7rem" id="lockIcon"></i>
            </button>
        </div>
    </div>

    <!-- Global Filters -->
    <?php if (!empty($globalFilters)): ?>
    <div class="filter-bar mb-3">
        <form id="globalFilterForm" class="d-flex flex-wrap align-items-end gap-2">
            <?php foreach ($globalFilters as $gf): ?>
            <div>
                <label class="form-label d-block"><?= esc($gf['filter_label'] ?? $gf['filter_key']) ?></label>
                <?php $fType = $gf['filter_type'] ?? 'select'; ?>
                <?php if ($fType === 'date_range'): ?>
                    <input type="text" name="gf_<?= esc($gf['filter_key']) ?>" class="form-control form-control-sm flatpickr-range" placeholder="Date range" value="<?= esc($gf['default_value'] ?? '') ?>" style="width:170px">
                <?php elseif ($fType === 'period'): ?>
                    <select name="gf_<?= esc($gf['filter_key']) ?>" class="form-select form-select-sm" style="width:120px">
                        <option value="">All</option>
                        <option value="today">Today</option>
                        <option value="this_week">This Week</option>
                        <option value="this_month" <?= ($gf['default_value'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="last_4_weeks" <?= ($gf['default_value'] ?? '') === 'last_4_weeks' ? 'selected' : '' ?>>Last 4 Weeks</option>
                        <option value="this_year" <?= ($gf['default_value'] ?? '') === 'this_year' ? 'selected' : '' ?>>This Year</option>
                    </select>
                <?php elseif ($fType === 'select'): ?>
                    <?php
                        $options = $gf['filter_options'] ?? [];
                        if (is_string($options)) {
                            $options = json_decode($options, true) ?? [];
                        }
                    ?>
                    <select name="gf_<?= esc($gf['filter_key']) ?>" class="form-select form-select-sm" style="width:150px">
                        <option value="">All</option>
                        <?php foreach ($options as $value => $label): ?>
                            <?php
                                if (is_array($label)) {
                                    $value = $label['value'] ?? $value;
                                    $label = $label['label'] ?? $value;
                                }
                            ?>
                            <option value="<?= esc((string) $value) ?>" <?= (string) ($gf['default_value'] ?? '') === (string) $value ? 'selected' : '' ?>>
                                <?= esc((string) $label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="text" name="gf_<?= esc($gf['filter_key']) ?>" class="form-control form-control-sm" value="<?= esc($gf['default_value'] ?? '') ?>" style="width:130px">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <div class="d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-filter me-1"></i>Apply</button>
                <button type="reset" class="btn btn-sm btn-label-secondary" id="resetGlobalFilters">Reset</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Widgets Grid (GridStack) -->
    <?php if (empty($widgets)): ?>
        <div class="text-center text-muted py-5" id="emptyWidgetsMsg">
            <i class="fa-solid fa-puzzle-piece fa-2x d-block mb-2 opacity-50"></i>
            <p class="small mb-2">No widgets on this dashboard yet.</p>
            <button class="btn btn-sm btn-primary add-widget-trigger" style="font-size:.78rem">
                <i class="fa-solid fa-plus me-1"></i>Add Widget
            </button>
        </div>
        <div class="grid-stack" id="widgetsGrid"></div>
    <?php else: ?>
        <div class="grid-stack" id="widgetsGrid">
            <?php
            // Convert bootstrap col to gridstack columns (12-col grid)
            $colToGs = function(string $w): int {
                if (preg_match('/col-(?:md|lg|xl)-(\d+)/', $w, $m)) return (int)$m[1];
                return 4;
            };
            // Smart defaults per widget type
            $defaultSizes = [
                'summary_card'         => ['w' => 3, 'h' => 2],
                'multi_summary_card'   => ['w' => 12, 'h' => 2],
                'chart'                => ['w' => 6, 'h' => 4],
                'table'                => ['w' => 6, 'h' => 4],
                'sales_matrix'         => ['w' => 12, 'h' => 5],
                'my_day_action_queue'  => ['w' => 8, 'h' => 7],
                'stale_leads_alert'    => ['w' => 6, 'h' => 5],
                'sales_pipeline_card'  => ['w' => 12, 'h' => 5],
                'my_wins_month'        => ['w' => 6, 'h' => 4],
                'vendor_lead_action_hub' => ['w' => 12, 'h' => 7],
            ];
            $heightToGs = function(string $h, string $type = '') use ($defaultSizes): int {
                if ($h === 'auto' || $h === '' || $h === '0') {
                    return $defaultSizes[$type]['h'] ?? 3;
                }
                if (ctype_digit($h)) return max(1, (int)$h);
                $px = (int)$h;
                return max(1, (int) round($px / 80));
            };
            $x = 0; $y = 0;
            foreach ($widgets as $i => $w):
                $wType = $w['widget_type'] ?? '';
                $gsW = $colToGs($w['width'] ?? ('col-md-' . ($defaultSizes[$wType]['w'] ?? 4)));
                $gsH = $heightToGs($w['_gs_h'] ?? $w['min_height'] ?? 'auto', $wType);
                $hasUserPos = isset($w['_gs_x']) && isset($w['_gs_y']);
                if ($hasUserPos) {
                    $gsX = (int) $w['_gs_x'];
                    $gsY = (int) $w['_gs_y'];
                } else {
                    if ($x + $gsW > 12) { $x = 0; }
                    $gsX = $x;
                    $gsY = null; // let GridStack auto-place vertically
                }
            ?>
            <div class="grid-stack-item"
                 gs-id="<?= $w['id'] ?>"
                 gs-w="<?= $gsW ?>"
                 gs-h="<?= $gsH ?>"
                 gs-x="<?= $gsX ?>"
                 <?php if ($gsY !== null): ?>gs-y="<?= $gsY ?>"<?php endif; ?>
                 gs-min-w="2"
                 gs-min-h="1">
                <div class="grid-stack-item-content">
                    <div class="gs-item-head">
                        <p class="gs-title"><?= esc($w['title']) ?></p>
                        <div class="gs-actions">
                            <button class="btn refresh-widget" data-wid="<?= $w['id'] ?>" title="Refresh"><i class="fa fa-sync-alt"></i></button>
                            <div class="dropdown">
                                <button class="btn" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-v"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end resize-dropdown">
                                    <li class="mb-2">
                                        <label class="d-block">Width</label>
                                        <select class="form-select form-select-sm resize-w" data-wid="<?= $w['id'] ?>">
                                            <option value="2" <?= $gsW==2?'selected':'' ?>>2 - Tiny</option>
                                            <option value="3" <?= $gsW==3?'selected':'' ?>>3 - Quarter</option>
                                            <option value="4" <?= $gsW==4?'selected':'' ?>>4 - Third</option>
                                            <option value="5" <?= $gsW==5?'selected':'' ?>>5</option>
                                            <option value="6" <?= $gsW==6?'selected':'' ?>>6 - Half</option>
                                            <option value="8" <?= $gsW==8?'selected':'' ?>>8 - Two thirds</option>
                                            <option value="9" <?= $gsW==9?'selected':'' ?>>9 - Three quarters</option>
                                            <option value="12" <?= $gsW==12?'selected':'' ?>>12 - Full</option>
                                        </select>
                                    </li>
                                    <li class="mb-2">
                                        <label class="d-block">Height</label>
                                        <select class="form-select form-select-sm resize-h" data-wid="<?= $w['id'] ?>">
                                            <option value="1" <?= $gsH==1?'selected':'' ?>>1 - Compact</option>
                                            <option value="2" <?= $gsH==2?'selected':'' ?>>2 - Small</option>
                                            <option value="3" <?= $gsH==3?'selected':'' ?>>3 - Medium</option>
                                            <option value="4" <?= $gsH==4?'selected':'' ?>>4 - Large</option>
                                            <option value="5" <?= $gsH==5?'selected':'' ?>>5 - XL</option>
                                        </select>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li><a class="dropdown-item small refresh-widget" data-wid="<?= $w['id'] ?>" href="javascript:void(0)"><i class="fa fa-sync-alt me-2"></i>Refresh</a></li>
                                    <li><a class="dropdown-item small hide-widget" data-wid="<?= $w['id'] ?>" href="javascript:void(0)"><i class="fa fa-eye-slash me-2"></i>Hide</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="gs-item-body" id="widget-body-<?= $w['id'] ?>">
                        <div class="widget-skeleton">
                            <div class="placeholder-glow">
                                <span class="placeholder col-7 placeholder-sm"></span>
                                <span class="placeholder col-4 placeholder-sm"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php if (!$hasUserPos) { $x += $gsW; } endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Widget Catalog Offcanvas -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="widgetCatalog" style="width:380px">
        <div class="offcanvas-header py-3" style="background:var(--bs-primary, #8c57ff)">
            <h6 class="offcanvas-title text-white mb-0"><i class="fa-solid fa-puzzle-piece me-2"></i>Widget Catalog</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-3">
            <div id="catalogList">
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <p class="small text-muted mt-2 mb-0">Loading widgets...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if (!empty($dashboard)): ?>
<!-- GridStack JS -->
<script src="https://cdn.jsdelivr.net/npm/gridstack@10.3.1/dist/gridstack-all.js"></script>
<script>
$(function(){
    const dashboardId = <?= (int)$dashboard['id'] ?>;
    const loadUrl     = '<?= site_url($dashBaseUrl ?? "dashboard") . "/load-widget" ?>';
    const layoutUrl   = '<?= site_url($dashBaseUrl ?? "dashboard") . "/save-layout" ?>';
    const toggleUrl   = '<?= site_url($dashBaseUrl ?? "dashboard") . "/toggle-widget" ?>';

    // ── Init GridStack ──
    const grid = GridStack.init({
        column: 12,
        cellHeight: 70,
        margin: 6,
        animate: true,
        float: false,
        draggable: { handle: '.gs-item-head' },
        resizable: { handles: 'se' },
    });

    let isLocked = false;

    // Flatpickr
    if($('.flatpickr-range').length) {
        $('.flatpickr-range').flatpickr({ mode:'range', dateFormat:'Y-m-d', allowInput: true });
    }

    // ── Filters ──
    function getGlobalFilters(){
        const f = {};
        $('#globalFilterForm').serializeArray().forEach(item => {
            const key = item.name.replace('gf_','');
            if(item.value) f[key] = item.value;
        });
        return f;
    }

    // ── Load widget AJAX (exposed globally so widget inline scripts can call it) ──
    window.loadWidget = function(widgetId, extraFilters){
        const $body = $('#widget-body-' + widgetId);
        $body.html('<div class="widget-skeleton"><div class="placeholder-glow"><span class="placeholder col-7 placeholder-sm"></span><span class="placeholder col-4 placeholder-sm"></span></div></div>');

        const filters = Object.assign({}, getGlobalFilters(), extraFilters || {});

        $.ajax({
            url: loadUrl,
            type: 'POST',
            data: { widget_id: widgetId, filters: filters, [csrfName]: csrfHash },
            dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error === 'No'){
                    $body.html(res.html);
                } else {
                    $body.html('<div class="text-danger small"><i class="fa fa-exclamation-triangle me-1"></i>' + (res.message||'Error') + '</div>');
                }
            },
            error: function(){
                $body.html('<div class="text-danger small"><i class="fa fa-exclamation-triangle me-1"></i>Failed to load</div>');
            }
        });
    }

    function loadAllWidgets(){
        document.querySelectorAll('.grid-stack-item').forEach(el => {
            const wid = el.getAttribute('gs-id');
            if(wid) loadWidget(wid);
        });
    }

    loadAllWidgets();

    // ── Auto refresh ──
    <?php foreach ($widgets as $w): ?>
    <?php if (($w['refresh_interval'] ?? 0) > 0): ?>
    setInterval(function(){ loadWidget(<?= $w['id'] ?>); }, <?= (int)$w['refresh_interval'] * 1000 ?>);
    <?php endif; ?>
    <?php endforeach; ?>

    // ── Manual refresh ──
    $(document).on('click', '.refresh-widget', function(e){
        e.preventDefault();
        e.stopPropagation();
        loadWidget($(this).data('wid'));
    });

    $('#refreshAll').on('click', loadAllWidgets);

    // ── Filter submit ──
    $('#globalFilterForm').on('submit', function(e){ e.preventDefault(); loadAllWidgets(); });
    $('#resetGlobalFilters').on('click', function(){ setTimeout(loadAllWidgets, 50); });

    // ── Save layout on change (skip initial load) ──
    let layoutReady = false;
    let skipNextSave = false;
    setTimeout(function(){ layoutReady = true; }, 1500);

    function saveLayout(){
        if(!layoutReady || skipNextSave) { skipNextSave = false; return; }
        const items = [];
        grid.getGridItems().forEach((el, i) => {
            const node = el.gridstackNode;
            if(!node) return;
            items.push({
                widget_id: node.id,
                sort_order: i,
                width: 'col-md-' + node.w,
                height: String(node.h),
                gs_x: node.x ?? 0,
                gs_y: node.y ?? 0,
            });
        });
        $.post(layoutUrl, { dashboard_id: dashboardId, items: items, [csrfName]: csrfHash },
            function(res){ csrfHash = res.csrf_token_value; }, 'json');
    }

    grid.on('change', saveLayout);

    // ── Resize via dropdown ──
    $(document).on('change', '.resize-w', function(e){
        e.stopPropagation();
        const wid = $(this).data('wid');
        const newW = parseInt(this.value);
        const el = document.querySelector(`.grid-stack-item[gs-id="${wid}"]`);
        if(el) grid.update(el, { w: newW });
    });
    $(document).on('change', '.resize-h', function(e){
        e.stopPropagation();
        const wid = $(this).data('wid');
        const newH = parseInt(this.value);
        const el = document.querySelector(`.grid-stack-item[gs-id="${wid}"]`);
        if(el) grid.update(el, { h: newH });
    });

    // ── Hide widget ──
    $(document).on('click', '.hide-widget', function(e){
        e.preventDefault();
        const wid = $(this).data('wid');
        $.post(toggleUrl, { dashboard_id: dashboardId, widget_id: wid, hidden: 1, [csrfName]: csrfHash },
            function(res){ csrfHash = res.csrf_token_value; }, 'json');
        skipNextSave = true;
        const el = document.querySelector(`.grid-stack-item[gs-id="${wid}"]`);
        if(el) grid.removeWidget(el);
    });

    // ── Lock/Unlock ──
    $('#lockToggle').on('click', function(){
        isLocked = !isLocked;
        if(isLocked){
            grid.disable();
            $('#lockIcon').removeClass('fa-lock-open').addClass('fa-lock');
        } else {
            grid.enable();
            $('#lockIcon').removeClass('fa-lock').addClass('fa-lock-open');
        }
    });

    // Prevent dropdown from closing on select change
    $(document).on('click', '.resize-dropdown', function(e){ e.stopPropagation(); });

    // ── Widget Catalog ──
    const catalogUrl = '<?= site_url($dashBaseUrl ?? "dashboard") . "/available-widgets" ?>';
    const addWidgetUrl = '<?= site_url($dashBaseUrl ?? "dashboard") . "/add-widget" ?>';
    const catalogOffcanvas = new bootstrap.Offcanvas('#widgetCatalog');

    const typeColors = {
        summary_card: { bg: 'bg-label-success', color: '#28c76f' },
        multi_summary_card: { bg: 'bg-label-info', color: '#00bad1' },
        chart: { bg: 'bg-label-primary', color: '#8c57ff' },
        table: { bg: 'bg-label-warning', color: '#ff9f43' },
        sales_matrix: { bg: 'bg-label-danger', color: '#ea5455' },
    };

    const defaultSizes = {
        summary_card: { w: 3, h: 2 },
        multi_summary_card: { w: 12, h: 2 },
        chart: { w: 6, h: 4 },
        table: { w: 6, h: 4 },
        sales_matrix: { w: 12, h: 5 },
    };

    function typeLabel(t) {
        return (t || 'widget').replace(/_/g, ' ');
    }

    $('#addWidgetBtn, .add-widget-trigger').on('click', function(){
        loadCatalog();
        catalogOffcanvas.show();
    });

    function loadCatalog(){
        const $list = $('#catalogList');
        $list.html('<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div><p class="small text-muted mt-2 mb-0">Loading...</p></div>');

        $.getJSON(catalogUrl, { dashboard_id: dashboardId }, function(res){
            if(!res.status || !res.widgets.length){
                $list.html('<div class="widget-catalog-empty"><i class="fa-solid fa-puzzle-piece"></i><p class="small mb-0">All widgets are already on your dashboard.</p></div>');
                return;
            }

            let html = '';
            res.widgets.forEach(function(w){
                const tc = typeColors[w.widget_type] || { bg: 'bg-label-secondary', color: '#a8aaae' };
                const icon = w.icon || 'fa-solid fa-chart-pie';
                const iconColor = w.color || tc.color;
                html += `<div class="widget-catalog-card d-flex align-items-center gap-3 mb-2 add-catalog-widget" data-wid="${w.id}" data-type="${w.widget_type}" data-width="${w.width}">
                    <div class="wc-icon" style="background:${iconColor}15;color:${iconColor}">
                        <i class="${icon}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <p class="wc-title">${$('<span>').text(w.title).html()}</p>
                        <span class="badge ${tc.bg} wc-type">${typeLabel(w.widget_type)}</span>
                        ${w.chart_type ? `<span class="badge bg-label-secondary wc-type ms-1">${w.chart_type}</span>` : ''}
                    </div>
                    <i class="fa-solid fa-circle-plus text-primary" style="font-size:1.2rem;opacity:.6"></i>
                </div>`;
            });
            $list.html(html);
        });
    }

    $(document).on('click', '.add-catalog-widget', function(){
        const $card = $(this);
        const wid = $card.data('wid');
        const wType = $card.data('type') || '';
        const wWidth = $card.data('width') || '';

        // Disable card while adding
        $card.css({ opacity: .5, pointerEvents: 'none' });

        $.ajax({
            url: addWidgetUrl,
            type: 'POST',
            data: { dashboard_id: dashboardId, widget_id: wid, [csrfName]: csrfHash },
            dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error === 'No'){
                    // Add widget to grid
                    const sizes = defaultSizes[wType] || { w: 4, h: 3 };
                    // Parse width from col class
                    let gsW = sizes.w;
                    if(wWidth){
                        const m = wWidth.match(/col-(?:md|lg|xl)-(\d+)/);
                        if(m) gsW = parseInt(m[1]);
                    }

                    const widgetHtml = `<div class="grid-stack-item-content">
                        <div class="gs-item-head">
                            <p class="gs-title">${$card.find('.wc-title').text()}</p>
                            <div class="gs-actions">
                                <button class="btn refresh-widget" data-wid="${wid}" title="Refresh"><i class="fa fa-sync-alt"></i></button>
                                <div class="dropdown">
                                    <button class="btn" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end resize-dropdown">
                                        <li class="mb-2"><label class="d-block">Width</label>
                                            <select class="form-select form-select-sm resize-w" data-wid="${wid}">
                                                <option value="2">2 - Tiny</option><option value="3">3 - Quarter</option>
                                                <option value="4">4 - Third</option><option value="6" selected>6 - Half</option>
                                                <option value="8">8 - Two thirds</option><option value="12">12 - Full</option>
                                            </select></li>
                                        <li class="mb-2"><label class="d-block">Height</label>
                                            <select class="form-select form-select-sm resize-h" data-wid="${wid}">
                                                <option value="2">2 - Small</option><option value="3" selected>3 - Medium</option>
                                                <option value="4">4 - Large</option><option value="5">5 - XL</option>
                                            </select></li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><a class="dropdown-item small refresh-widget" data-wid="${wid}" href="javascript:void(0)"><i class="fa fa-sync-alt me-2"></i>Refresh</a></li>
                                        <li><a class="dropdown-item small hide-widget" data-wid="${wid}" href="javascript:void(0)"><i class="fa fa-eye-slash me-2"></i>Hide</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="gs-item-body" id="widget-body-${wid}">
                            <div class="widget-skeleton"><div class="placeholder-glow"><span class="placeholder col-7 placeholder-sm"></span><span class="placeholder col-4 placeholder-sm"></span></div></div>
                        </div>
                    </div>`;

                    // Hide empty state if present
                    $('#emptyWidgetsMsg').slideUp(200);

                    grid.addWidget({ id: String(wid), w: gsW, h: sizes.h, content: widgetHtml });

                    // Load widget content
                    loadWidget(wid);

                    // Remove from catalog
                    $card.slideUp(200, function(){ $(this).remove(); });

                    // Check if catalog is now empty
                    setTimeout(function(){
                        if($('#catalogList .add-catalog-widget').length === 0){
                            $('#catalogList').html('<div class="widget-catalog-empty"><i class="fa-solid fa-puzzle-piece"></i><p class="small mb-0">All widgets are already on your dashboard.</p></div>');
                        }
                    }, 300);
                } else {
                    $card.css({ opacity: 1, pointerEvents: '' });
                    alert(res.message || 'Failed to add widget');
                }
            },
            error: function(){
                $card.css({ opacity: 1, pointerEvents: '' });
            }
        });
    });
});
</script>
<?php endif; ?>

<?php echo $this->endSection();?>
