<?php
/**
 * Sales by Status Matrix Widget
 *
 * $data = ['_statuses' => [...], '_rows' => [...]]
 * Statuses come from tbl_case_status, data grouped by status
 */
$statusList = $data['_statuses'] ?? [];
$rows       = $data['_rows'] ?? [];
$widgetId   = $widget['id'];
$config     = $config ?? [];

// Build statuses from DB
$statuses = [];
foreach ($statusList as $s) {
    $statuses[] = [
        'id'    => $s['id'],
        'key'   => $s['case_status'],
        'label' => $s['case_status'],
        'color' => $s['color_code'] ?? '',
    ];
}

// Index data rows by status_name
$byStatus = [];
foreach ($rows as $row) {
    $byStatus[$row['status_name'] ?? ''] = $row;
}

// Helper: get cell value
$cell = function(string $statusKey, string $metric) use ($byStatus) {
    return $byStatus[$statusKey][$metric] ?? 0;
};

// Cancelled/Hold excluded from NET SALE
$excludeFromNet = ['Cancelled', 'Hold'];
$netKeys  = array_filter(array_column($statuses, 'key'), fn($k) => !in_array($k, $excludeFromNet));
$allKeys  = array_column($statuses, 'key');

$sumMetric = function(string $metric, array $keys) use ($cell) {
    $sum = 0;
    foreach ($keys as $k) $sum += (float) $cell($k, $metric);
    return $sum;
};
?>

<style>
#sm-<?= $widgetId ?> {
    font-size: .78rem;
    color: #1f2937;
}
#sm-<?= $widgetId ?> .sm-matrix {
    border: 1px solid #e5e7eb;
    border-radius: 20px;
    background:
        radial-gradient(circle at top right, rgba(124, 58, 237, .08), transparent 24%),
        linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    box-shadow: 0 18px 40px rgba(15, 23, 42, .08);
    overflow: hidden;
}
#sm-<?= $widgetId ?> .sm-matrix-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 18px;
    border-bottom: 1px solid #edf2f7;
}
#sm-<?= $widgetId ?> .sm-head-right {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}
#sm-<?= $widgetId ?> .sm-mini-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 30px;
    padding: 0 12px;
    border-radius: 999px;
    background: rgba(124, 58, 237, .10);
    color: #7c3aed;
    font-size: .72rem;
    font-weight: 700;
}
#sm-<?= $widgetId ?> .sm-toggle-filter {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    border: 1px solid #dbe4ef;
    background: #fff;
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: .18s ease;
}
#sm-<?= $widgetId ?> .sm-toggle-filter:hover,
#sm-<?= $widgetId ?> .sm-toggle-filter.is-open {
    border-color: #c4b5fd;
    color: #7c3aed;
    background: #f8f5ff;
}
#sm-<?= $widgetId ?> .sm-filter {
    background: linear-gradient(180deg, rgba(248,250,252,.96) 0%, rgba(241,245,249,.96) 100%);
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 14px;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.65);
    margin: 0 18px 14px;
    display: none;
}
#sm-<?= $widgetId ?> .sm-filter.is-open {
    display: block;
}
#sm-<?= $widgetId ?> .sm-filter-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
}
#sm-<?= $widgetId ?> .sm-filter-title {
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #64748b;
}
#sm-<?= $widgetId ?> .sm-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 12px;
}
#sm-<?= $widgetId ?> .sm-toolbar-group {
    display: grid;
    gap: 8px;
}
#sm-<?= $widgetId ?> .sm-toolbar-group.type {
    min-width: 320px;
    flex: 1 1 340px;
}
#sm-<?= $widgetId ?> .sm-toolbar-group.range {
    width: 210px;
    flex: 0 0 210px;
}
#sm-<?= $widgetId ?> .sm-radio {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border: 1px solid #dbe4ef;
    border-radius: 14px;
    background: rgba(255,255,255,.92);
    transition: .18s ease;
    box-shadow: 0 1px 0 rgba(255,255,255,.7);
    min-height: 46px;
}
#sm-<?= $widgetId ?> .sm-radio:hover {
    border-color: #c7d6ea;
    background: #fff;
}
#sm-<?= $widgetId ?> .sm-radio .form-check-input {
    margin-top: 0;
    box-shadow: none;
}
#sm-<?= $widgetId ?> .sm-radio .form-check-label {
    font-size: .84rem;
    font-weight: 700;
    color: #243447;
}
#sm-<?= $widgetId ?> .sm-inline-options {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
#sm-<?= $widgetId ?> .sm-period-wrap {
    display: grid;
    gap: 8px;
}
#sm-<?= $widgetId ?> .sm-period-label {
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #64748b;
}
#sm-<?= $widgetId ?> .sm-period {
    border-radius: 14px;
    min-height: 46px;
    border-color: #dbe4ef;
    font-size: .88rem;
    font-weight: 600;
    color: #243447;
    width: 100%;
}
#sm-<?= $widgetId ?> .sm-apply-filter {
    min-height: 46px;
    border-radius: 14px;
    font-size: .92rem;
    letter-spacing: -.01em;
    box-shadow: 0 14px 26px rgba(234, 153, 34, .24);
    transition: transform .18s ease, box-shadow .18s ease;
    width: 160px;
    flex: 0 0 160px;
}
#sm-<?= $widgetId ?> .sm-apply-filter:hover {
    transform: translateY(-1px);
    box-shadow: 0 16px 30px rgba(234, 153, 34, .3);
}
#sm-<?= $widgetId ?> .sm-scroll {
    overflow-x: auto;
    overflow-y: hidden;
    padding: 0 18px 18px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
}
#sm-<?= $widgetId ?> .sm-table {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
    min-width: 820px;
    table-layout: auto;
}
#sm-<?= $widgetId ?> .sm-table th {
    background: linear-gradient(180deg, #149d8f 0%, #0e8d82 100%);
    color: #fff;
    font-weight: 700;
    text-align: center;
    padding: 10px 8px;
    font-size: .72rem;
    border-right: 1px solid rgba(255,255,255,.12);
    border-bottom: 1px solid rgba(255,255,255,.12);
    vertical-align: middle;
    white-space: nowrap;
    line-height: 1.2;
}
#sm-<?= $widgetId ?> .sm-table th:first-child {
    border-left: 0;
}
#sm-<?= $widgetId ?> .sm-table th.th-net {
    background: linear-gradient(180deg, #334155 0%, #273244 100%);
}
#sm-<?= $widgetId ?> .sm-table th.th-total {
    background: linear-gradient(180deg, #475569 0%, #3a475c 100%);
}
#sm-<?= $widgetId ?> .sm-table td {
    text-align: center;
    padding: 9px 8px;
    border-right: 1px solid #dbe4ef;
    border-bottom: 1px solid #dbe4ef;
    font-size: .8rem;
    white-space: nowrap;
    line-height: 1.15;
}
#sm-<?= $widgetId ?> .sm-table .row-label {
    background: linear-gradient(180deg, #12998b 0%, #0d877b 100%);
    color: #fff;
    font-weight: 800;
    text-align: left;
    padding: 12px 12px;
    min-width: 92px;
    font-size: .84rem;
    letter-spacing: .04em;
    vertical-align: middle;
    position: sticky;
    left: 0;
    z-index: 2;
}
#sm-<?= $widgetId ?> .sm-table .sub-label {
    background: linear-gradient(180deg, #effcf7 0%, #ddf7ef 100%);
    color: #0f766e;
    font-weight: 800;
    text-align: center;
    padding: 9px 10px;
    min-width: 62px;
    font-size: .72rem;
    position: sticky;
    left: 92px;
    z-index: 2;
}
#sm-<?= $widgetId ?> .sm-table .data-cell {
    background: #ffffff;
    color: #0f172a;
    font-weight: 700;
}
#sm-<?= $widgetId ?> .sm-table .alt-cell {
    background: #f8fbff;
    color: #334155;
    font-weight: 600;
}
#sm-<?= $widgetId ?> .sm-table .net-cell {
    background: #334155;
    color: #fff;
    font-weight: 800;
}
#sm-<?= $widgetId ?> .sm-table .total-cell {
    background: #475569;
    color: #fff;
    font-weight: 800;
}
#sm-<?= $widgetId ?> .sm-table tbody tr:hover .data-cell,
#sm-<?= $widgetId ?> .sm-table tbody tr:hover .alt-cell {
    background: #eff6ff;
}
@media (max-width: 991.98px) {
    #sm-<?= $widgetId ?> .sm-filter {
        padding: 12px;
    }
    #sm-<?= $widgetId ?> .sm-toolbar-group.type {
        min-width: 100%;
        flex-basis: 100%;
    }
    #sm-<?= $widgetId ?> .sm-toolbar-group.range {
        flex: 1 1 220px;
        width: auto;
    }
    #sm-<?= $widgetId ?> .sm-apply-filter {
        flex: 0 0 180px;
    }
}
@media (max-width: 575.98px) {
    #sm-<?= $widgetId ?> .sm-filter {
        margin: 0 12px 12px;
    }
    #sm-<?= $widgetId ?> .sm-scroll {
        padding: 0 12px 12px;
    }
    #sm-<?= $widgetId ?> .sm-toolbar {
        gap: 10px;
    }
    #sm-<?= $widgetId ?> .sm-inline-options {
        flex-direction: column;
    }
    #sm-<?= $widgetId ?> .sm-toolbar-group.range,
    #sm-<?= $widgetId ?> .sm-apply-filter {
        width: 100%;
        flex-basis: 100%;
    }
    #sm-<?= $widgetId ?> .sm-matrix-head {
        padding: 12px 14px;
    }
    #sm-<?= $widgetId ?> .sm-table {
        min-width: 680px;
    }
    #sm-<?= $widgetId ?> .sm-table th {
        padding: 8px 6px;
        font-size: .68rem;
    }
    #sm-<?= $widgetId ?> .sm-table td {
        padding: 8px 6px;
        font-size: .74rem;
    }
    #sm-<?= $widgetId ?> .sm-table .row-label {
        min-width: 78px;
        padding: 10px 10px;
        font-size: .76rem;
    }
    #sm-<?= $widgetId ?> .sm-table .sub-label {
        left: 78px;
        min-width: 56px;
        padding: 8px 8px;
        font-size: .68rem;
    }
}
</style>

<div id="sm-<?= $widgetId ?>">
        <div class="sm-matrix">
            <div class="sm-matrix-head">
                <div class="fw-bold text-dark">Sales Matrix</div>
                <div class="sm-head-right">
                    <span class="sm-mini-badge"><?= count($statuses) ?> Stages</span>
                    <button type="button" class="sm-toggle-filter" data-wid="<?= $widgetId ?>" aria-expanded="false" title="Show filters">
                        <i class="fas fa-sliders-h"></i>
                    </button>
                </div>
            </div>

            <div class="sm-filter" id="smFilterPanel<?= $widgetId ?>">
            <div class="sm-filter-head">
                <div class="sm-filter-title">Matrix Filter</div>
            </div>

            <div class="sm-toolbar">
                <div class="sm-toolbar-group type">
                    <label class="sm-period-label">Date Type</label>
                    <div class="sm-inline-options">
                        <label class="sm-radio">
                            <input class="form-check-input" type="radio" name="sm_date_<?= $widgetId ?>" value="sale_date" checked data-wid="<?= $widgetId ?>">
                            <span class="form-check-label">Sale Date</span>
                        </label>
                        <label class="sm-radio">
                            <input class="form-check-input" type="radio" name="sm_date_<?= $widgetId ?>" value="install_date" data-wid="<?= $widgetId ?>">
                            <span class="form-check-label">Install Date</span>
                        </label>
                    </div>
                </div>

                <div class="sm-toolbar-group range">
                    <label class="sm-period-label">Range</label>
                    <select class="form-select form-select-sm sm-period" data-wid="<?= $widgetId ?>">
                        <option value="">All Time</option>
                        <option value="this_month" selected>This Month</option>
                        <option value="this_week">This Week</option>
                        <option value="today">Today</option>
                        <option value="this_year">This Year</option>
                    </select>
                </div>

                <button class="btn btn-sm w-100 text-white fw-semibold sm-apply-filter" data-wid="<?= $widgetId ?>" style="background:linear-gradient(135deg,#e8a229,#d4911a);border:none;">
                    Apply Filter
                </button>
            </div>
        </div>
            <div class="sm-scroll">
            <?php if (empty($statuses)): ?>
                <div class="text-muted text-center py-3">No statuses configured in tbl_case_status</div>
            <?php else: ?>
            <table class="sm-table">
                <thead>
                    <tr>
                        <th colspan="2" style="background:#008573"></th>
                        <?php foreach ($statuses as $s): ?>
                        <th><?= esc($s['label']) ?></th>
                        <?php endforeach; ?>
                        <th class="th-net">NET<br>SALE</th>
                        <th class="th-total">TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sections = [
                        ['label' => 'TOTAL',   'sale' => 'sale_count',   'kw' => 'total_kw'],
                        ['label' => 'PANEL',   'sale' => 'panel_sale',   'kw' => 'panel_kw'],
                        ['label' => 'BATTERY', 'sale' => 'battery_sale', 'kw' => 'battery_kw'],
                    ];
                    foreach ($sections as $si => $sec):
                        $saleMetric = $sec['sale'];
                        $kwMetric   = $sec['kw'];
                        $isFirst    = ($si === 0);
                    ?>
                    <!-- <?= $sec['label'] ?> Sale -->
                    <tr>
                        <td rowspan="2" class="row-label"><?= $sec['label'] ?></td>
                        <td class="sub-label">Sale</td>
                        <?php foreach ($statuses as $s): ?>
                        <td class="<?= $isFirst ? 'data-cell' : 'alt-cell' ?>"><?= (int) $cell($s['key'], $saleMetric) ?></td>
                        <?php endforeach; ?>
                        <td class="net-cell"><?= (int) $sumMetric($saleMetric, $netKeys) ?></td>
                        <td class="total-cell"><?= (int) $sumMetric($saleMetric, $allKeys) ?></td>
                    </tr>
                    <!-- <?= $sec['label'] ?> kW -->
                    <tr>
                        <td class="sub-label">kW</td>
                        <?php foreach ($statuses as $s): ?>
                        <td class="<?= $isFirst ? 'alt-cell' : 'data-cell' ?>"><?= number_format((float) $cell($s['key'], $kwMetric), 1) ?></td>
                        <?php endforeach; ?>
                        <td class="net-cell"><?= number_format($sumMetric($kwMetric, $netKeys), 1) ?></td>
                        <td class="total-cell"><?= number_format($sumMetric($kwMetric, $allKeys), 1) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
            </div>
        </div>
</div>

<script>
(function(){
    $(document).off('click', '.sm-apply-filter[data-wid="<?= $widgetId ?>"]')
               .on('click', '.sm-apply-filter[data-wid="<?= $widgetId ?>"]', function(){
        const wid = $(this).data('wid');
        const dateType = $('input[name="sm_date_'+wid+'"]:checked').val() || 'sale_date';
        const period   = $(`.sm-period[data-wid="${wid}"]`).val();
        if(typeof loadWidget === 'function'){
            loadWidget(wid, { date_type: dateType, period: period });
        }
    });

    $(document).off('click', '.sm-toggle-filter[data-wid="<?= $widgetId ?>"]')
               .on('click', '.sm-toggle-filter[data-wid="<?= $widgetId ?>"]', function(){
        const wid = $(this).data('wid');
        const $panel = $('#smFilterPanel' + wid);
        const isOpen = !$panel.hasClass('is-open');
        $panel.toggleClass('is-open', isOpen);
        $(this).toggleClass('is-open', isOpen).attr('aria-expanded', isOpen ? 'true' : 'false');
    });
})();
</script>
