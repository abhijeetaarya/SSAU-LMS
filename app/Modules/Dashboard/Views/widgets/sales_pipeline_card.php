<?php
/**
 * Sales Pipeline Card Widget
 *
 * Visual funnel showing lead counts per case status with kW totals
 * and stage-to-stage conversion percentages.
 *
 * $data = ['stages' => [...], 'grand_total' => int, 'grand_kw' => float]
 */
$stages        = $data['stages'] ?? [];
$grandTotal    = $data['grand_total'] ?? 0;
$grandKw       = $data['grand_kw'] ?? 0;
$widgetId      = $widget['id'];
$activePeriod  = $filters['period'] ?? 'this_month';
$activeDateRange = $filters['date_range'] ?? '';
$isCustom      = ($activePeriod === 'custom' && $activeDateRange !== '');
?>

<style>
#spc-<?= $widgetId ?> .spc-filter {
    display: flex; align-items: center; gap: .5rem; flex-wrap: wrap;
    padding: .5rem .75rem; background: #f9fafb; border-bottom: 1px solid #e5e7eb;
}
#spc-<?= $widgetId ?> .spc-filter select,
#spc-<?= $widgetId ?> .spc-filter input { font-size: .78rem; height: 32px; border-radius: 6px; }
#spc-<?= $widgetId ?> .spc-filter select { max-width: 160px; }
#spc-<?= $widgetId ?> .spc-filter input { max-width: 210px; }
#spc-<?= $widgetId ?> .spc-filter .btn { font-size: .75rem; height: 32px; padding: 0 14px; border-radius: 6px; }
#spc-<?= $widgetId ?> .spc-summary {
    display: flex; gap: 1rem; padding: .75rem; flex-wrap: wrap;
}
#spc-<?= $widgetId ?> .spc-stat {
    font-size: .72rem; color: #667085; font-weight: 500;
}
#spc-<?= $widgetId ?> .spc-stat strong { font-size: 1.1rem; color: #101828; display: block; }
#spc-<?= $widgetId ?> .spc-funnel {
    display: flex; align-items: stretch; gap: 0; padding: 0 .75rem .75rem;
    overflow-x: auto;
}
#spc-<?= $widgetId ?> .spc-stage {
    flex: 1; min-width: 110px; text-align: center; position: relative;
    padding: .75rem .5rem; border-radius: .5rem;
    background: #fff; border: 1px solid #e5e7eb;
    transition: transform .15s, box-shadow .15s;
}
#spc-<?= $widgetId ?> .spc-stage:hover {
    transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,.08);
}
#spc-<?= $widgetId ?> .spc-stage-bar {
    height: 4px; border-radius: 2px; margin-bottom: .5rem;
}
#spc-<?= $widgetId ?> .spc-stage-count {
    font-size: 1.35rem; font-weight: 700; color: #101828; line-height: 1.2;
}
#spc-<?= $widgetId ?> .spc-stage-label {
    font-size: .7rem; font-weight: 600; color: #475467; text-transform: uppercase;
    letter-spacing: .3px; margin-top: 2px;
}
#spc-<?= $widgetId ?> .spc-stage-kw {
    font-size: .68rem; color: #667085; margin-top: 6px; line-height: 1.4;
}
#spc-<?= $widgetId ?> .spc-stage-kw .spc-kw-row { display:flex; justify-content:center; align-items:center; gap:3px; }
#spc-<?= $widgetId ?> .spc-stage-kw .spc-kw-icon { font-size:.55rem; }
#spc-<?= $widgetId ?> .spc-arrow {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    min-width: 36px; color: #d0d5dd; font-size: .6rem;
}
#spc-<?= $widgetId ?> .spc-arrow i { font-size: .85rem; color: #d0d5dd; }
#spc-<?= $widgetId ?> .spc-conv {
    font-size: .65rem; font-weight: 600; color: #475467;
    background: #f2f4f7; border-radius: 10px; padding: 1px 6px; margin-top: 2px;
    white-space: nowrap;
}
</style>

<div id="spc-<?= $widgetId ?>">
    <!-- Filter -->
    <div class="spc-filter">
        <select class="form-select form-select-sm spc-period" data-wid="<?= $widgetId ?>">
            <option value="" <?= $activePeriod === '' ? 'selected' : '' ?>>All Time</option>
            <option value="today" <?= $activePeriod === 'today' ? 'selected' : '' ?>>Today</option>
            <option value="this_week" <?= $activePeriod === 'this_week' ? 'selected' : '' ?>>This Week</option>
            <option value="last_week" <?= $activePeriod === 'last_week' ? 'selected' : '' ?>>Last Week</option>
            <option value="this_month" <?= $activePeriod === 'this_month' ? 'selected' : '' ?>>This Month</option>
            <option value="last_month" <?= $activePeriod === 'last_month' ? 'selected' : '' ?>>Last Month</option>
            <option value="this_year" <?= $activePeriod === 'this_year' ? 'selected' : '' ?>>This Year</option>
            <option value="last_year" <?= $activePeriod === 'last_year' ? 'selected' : '' ?>>Last Year</option>
            <option value="custom" <?= $activePeriod === 'custom' ? 'selected' : '' ?>>Custom Range</option>
        </select>
        <input type="text" class="form-control form-control-sm spc-daterange" data-wid="<?= $widgetId ?>"
               placeholder="Start — End" value="<?= esc($activeDateRange) ?>"
               style="<?= $activePeriod === 'custom' ? '' : 'display:none' ?>">
        <button class="btn btn-sm btn-primary spc-apply" data-wid="<?= $widgetId ?>">
            <i class="fas fa-sync-alt me-1"></i> Apply
        </button>
    </div>

    <!-- Summary -->
    <div class="spc-summary">
        <div class="spc-stat">
            Total Leads
            <strong><?= number_format($grandTotal) ?></strong>
        </div>
        <div class="spc-stat">
            Total kW
            <strong><?= number_format($grandKw, 1) ?></strong>
        </div>
    </div>

    <!-- Pipeline Funnel -->
    <div class="spc-funnel">
        <?php foreach ($stages as $i => $stage): ?>
            <?php if ($i > 0): ?>
            <div class="spc-arrow">
                <i class="fas fa-chevron-right"></i>
                <?php if ($stage['conversion'] !== null): ?>
                    <span class="spc-conv"><?= $stage['conversion'] ?>%</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="spc-stage">
                <div class="spc-stage-bar" style="background:<?= esc($stage['color_code']) ?>"></div>
                <div class="spc-stage-count"><?= number_format($stage['lead_count']) ?></div>
                <div class="spc-stage-label"><?= esc($stage['status_name']) ?></div>
                <div class="spc-stage-kw">
                    <div class="spc-kw-row">
                        <i class="fas fa-solar-panel spc-kw-icon" style="color:#f59e0b"></i>
                        <span><?= number_format($stage['panel_kw'], 1) ?> kW</span>
                    </div>
                    <div class="spc-kw-row">
                        <i class="fas fa-car-battery spc-kw-icon" style="color:#8b5cf6"></i>
                        <span><?= number_format($stage['battery_kw'], 1) ?> kW</span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function(){
    const wid = '<?= $widgetId ?>';

    // Toggle custom date range input
    $(document).off('change', `.spc-period[data-wid="${wid}"]`)
               .on('change', `.spc-period[data-wid="${wid}"]`, function(){
        const $dr = $(`.spc-daterange[data-wid="${wid}"]`);
        if($(this).val() === 'custom'){
            $dr.show();
            if($dr.data('flatpickr-init') !== true && typeof flatpickr === 'function'){
                flatpickr($dr[0], { mode:'range', dateFormat:'Y-m-d', allowInput:true });
                $dr.data('flatpickr-init', true);
            }
        } else {
            $dr.hide();
        }
    });

    // Apply filter
    $(document).off('click', `.spc-apply[data-wid="${wid}"]`)
               .on('click', `.spc-apply[data-wid="${wid}"]`, function(){
        const period = $(`.spc-period[data-wid="${wid}"]`).val();
        const params = { period: period };
        if(period === 'custom'){
            params.date_range = $(`.spc-daterange[data-wid="${wid}"]`).val();
        }
        if(typeof loadWidget === 'function'){
            loadWidget(wid, params);
        }
    });

    // Init flatpickr if custom is already selected on load
    if($(`.spc-period[data-wid="${wid}"]`).val() === 'custom'){
        const $dr = $(`.spc-daterange[data-wid="${wid}"]`);
        $dr.show();
        if(typeof flatpickr === 'function'){
            flatpickr($dr[0], { mode:'range', dateFormat:'Y-m-d', allowInput:true });
            $dr.data('flatpickr-init', true);
        }
    }
})();
</script>
