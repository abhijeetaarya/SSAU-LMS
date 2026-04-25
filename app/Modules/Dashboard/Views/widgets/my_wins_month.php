<?php
/**
 * My Wins This Month Widget — light pastel cards, auto-fit grid
 *
 * Shows closed deals count, total kW sold, panel/battery breakdown, with previous month comparison.
 */
$thisMonth = $data['this_month'] ?? ['deals' => 0, 'total_kw' => 0, 'panel_kw' => 0, 'battery_kw' => 0];
$lastMonth = $data['last_month'] ?? ['deals' => 0, 'total_kw' => 0, 'panel_kw' => 0, 'battery_kw' => 0];
$dealsDiff = $data['deals_diff'] ?? null;
$kwDiff    = $data['kw_diff'] ?? null;
$salesUrl  = $data['sales_url'] ?? '#';
$widgetId  = $widget['id'];

$trendHtml = function(?float $diff): string {
    if ($diff === null) return '';
    $up    = $diff >= 0;
    $icon  = $up ? 'fa-arrow-up' : 'fa-arrow-down';
    $color = $up ? '#059669' : '#dc2626';
    $bg    = $up ? '#d1fae5' : '#fee2e2';
    return '<div style="margin-top:5px"><span style="font-size:.6rem;font-weight:600;color:'.$color.';background:'.$bg.';padding:2px 6px;border-radius:10px"><i class="fas '.$icon.'" style="font-size:.5rem"></i> '.abs($diff).'%</span> <span style="font-size:.55rem;color:#667085">vs last month</span></div>';
};

$cards = [
    [
        'value'   => number_format($thisMonth['deals']),
        'label'   => 'Deals Won',
        'icon'    => 'fas fa-trophy',
        'trend'   => $trendHtml($dealsDiff),
        'sub'     => 'Last month: ' . number_format($lastMonth['deals']),
        'bg'      => '#ecfdf5',
        'border'  => '#a7f3d0',
        'text'    => '#065f46',
        'iconClr' => '#10b981',
        'url'     => $salesUrl,
    ],
    [
        'value'   => number_format($thisMonth['total_kw'], 1),
        'label'   => 'Total kW Sold',
        'icon'    => 'fas fa-bolt',
        'trend'   => $trendHtml($kwDiff),
        'sub'     => '',
        'bg'      => '#eff6ff',
        'border'  => '#bfdbfe',
        'text'    => '#1e40af',
        'iconClr' => '#3b82f6',
        'url'     => '',
    ],
    [
        'value'   => number_format($thisMonth['panel_kw'], 1),
        'label'   => 'Panel kW',
        'icon'    => 'fas fa-solar-panel',
        'trend'   => '',
        'sub'     => '',
        'bg'      => '#fffbeb',
        'border'  => '#fde68a',
        'text'    => '#92400e',
        'iconClr' => '#f59e0b',
        'url'     => '',
    ],
    [
        'value'   => number_format($thisMonth['battery_kw'], 1),
        'label'   => 'Battery kW',
        'icon'    => 'fas fa-car-battery',
        'trend'   => '',
        'sub'     => '',
        'bg'      => '#f5f3ff',
        'border'  => '#c4b5fd',
        'text'    => '#5b21b6',
        'iconClr' => '#8b5cf6',
        'url'     => '',
    ],
];
?>

<style>
#mwm-<?= $widgetId ?> .mwm-grid {
    display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr));
    gap:8px; padding:8px; height:auto; align-content:stretch;
}
#mwm-<?= $widgetId ?> .mwm-card {
    border-radius:10px; padding:14px 12px; position:relative; overflow:hidden;
    display:flex; flex-direction:column; justify-content:center;
    transition:transform .15s, box-shadow .15s;
}
#mwm-<?= $widgetId ?> .mwm-card:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,.08); }
#mwm-<?= $widgetId ?> .mwm-card-icon {
    position:absolute; right:8px; bottom:6px; font-size:1.5rem; opacity:.15;
}
#mwm-<?= $widgetId ?> .mwm-card-value { font-size:1.5rem; font-weight:800; line-height:1; margin-bottom:3px; }
#mwm-<?= $widgetId ?> .mwm-card-label { font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.3px; }
#mwm-<?= $widgetId ?> .mwm-card-sub { font-size:.58rem; opacity:.6; margin-top:3px; }
#mwm-<?= $widgetId ?> .mwm-footer {
    display:flex; justify-content:space-between; align-items:center;
    padding:.4rem 8px 4px; font-size:.7rem; color:#667085;
}
@media(max-width:575px){
    #mwm-<?= $widgetId ?> .mwm-grid { grid-template-columns:1fr 1fr; gap:6px; }
    #mwm-<?= $widgetId ?> .mwm-card { padding:10px 8px; }
    #mwm-<?= $widgetId ?> .mwm-card-value { font-size:1.2rem; }
}
</style>

<div id="mwm-<?= $widgetId ?>">
    <div class="mwm-grid">
        <?php foreach ($cards as $c): ?>
        <div class="mwm-card"
             style="background:<?= $c['bg'] ?>; border:1px solid <?= $c['border'] ?>; color:<?= $c['text'] ?><?= $c['url'] ? ';cursor:pointer' : '' ?>"
             <?= $c['url'] ? 'onclick="window.open(\'' . esc($c['url']) . '\',\'_blank\')"' : '' ?>>
            <i class="mwm-card-icon <?= esc($c['icon']) ?>" style="color:<?= $c['iconClr'] ?>"></i>
            <div class="mwm-card-value"><?= $c['value'] ?></div>
            <div class="mwm-card-label"><?= esc($c['label']) ?></div>
            <?= $c['trend'] ?>
            <?php if ($c['sub']): ?>
            <div class="mwm-card-sub"><?= esc($c['sub']) ?></div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="mwm-footer">
        <span><?= date('F Y') ?></span>
        <a href="<?= esc($salesUrl) ?>" target="_blank" style="color:#3b82f6;text-decoration:none">
            View all sales <i class="fas fa-arrow-right" style="font-size:.55rem"></i>
        </a>
    </div>
</div>
