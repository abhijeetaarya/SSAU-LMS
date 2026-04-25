<?php
/**
 * Summary Card Widget — animated gradient card (quotation dashboard style)
 */
$value      = 0;
$trend      = null;
$valueField = $config['value_field'] ?? 'value';
$trendField = $config['trend_field'] ?? null;
$label      = $config['label'] ?? $widget['title'];
$format     = $config['format'] ?? 'number';
$icon       = $widget['icon'] ?? 'fa fa-chart-bar';
$color      = $widget['color'] ?? 'primary';
$clickUrl   = $widget['click_url'] ?? '';

if (!empty($data) && isset($data[0])) {
    $row   = $data[0];
    $value = $row[$valueField] ?? 0;
    if ($trendField && isset($row[$trendField])) {
        $trend = $row[$trendField];
    }
}

$gradients = [
    'primary'   => ['bg'=>'linear-gradient(135deg,#8c57ff,#6d28d9)','glow'=>'rgba(140,87,255,.25)','shadow'=>'rgba(109,40,217,.18)','bg_icon'=>'fas fa-chart-line'],
    'success'   => ['bg'=>'linear-gradient(135deg,#10b981,#059669)','glow'=>'rgba(16,185,129,.25)','shadow'=>'rgba(5,150,105,.18)','bg_icon'=>'fas fa-check-double'],
    'warning'   => ['bg'=>'linear-gradient(135deg,#f59e0b,#d97706)','glow'=>'rgba(245,158,11,.25)','shadow'=>'rgba(217,119,6,.18)','bg_icon'=>'fas fa-exclamation'],
    'danger'    => ['bg'=>'linear-gradient(135deg,#ef4444,#dc2626)','glow'=>'rgba(239,68,68,.25)','shadow'=>'rgba(220,38,38,.18)','bg_icon'=>'fas fa-times'],
    'info'      => ['bg'=>'linear-gradient(135deg,#3b82f6,#1d4ed8)','glow'=>'rgba(59,130,246,.25)','shadow'=>'rgba(29,78,216,.18)','bg_icon'=>'fas fa-info'],
    'secondary' => ['bg'=>'linear-gradient(135deg,#64748b,#475569)','glow'=>'rgba(100,116,139,.25)','shadow'=>'rgba(71,85,105,.18)','bg_icon'=>'fas fa-minus'],
];
$g = $gradients[$color] ?? $gradients['primary'];

switch ($format) {
    case 'currency': $displayValue = '$' . number_format((float)$value, 2); break;
    case 'percent':  $displayValue = number_format((float)$value, 1) . '%'; break;
    default:         $displayValue = number_format((float)$value);
}
?>
<div class="sc-anim-card <?= $clickUrl ? 'cursor-pointer' : '' ?>"
     style="--sc-bg:<?= $g['bg'] ?>;--sc-glow:<?= $g['glow'] ?>;--sc-shadow:<?= $g['shadow'] ?>"
     <?= $clickUrl ? 'onclick="window.location.href=\'' . esc($clickUrl) . '\'"' : '' ?>>
    <!-- Animated elements -->
    <div class="sc-a sc-orb"></div>
    <div class="sc-a sc-orb-glow"></div>
    <div class="sc-a sc-orb-sm"></div>
    <div class="sc-a sc-sparkle sc-sp1"></div>
    <div class="sc-a sc-sparkle sc-sp2"></div>
    <div class="sc-a sc-float-icon"><i class="<?= esc($g['bg_icon']) ?>"></i></div>
    <!-- Content -->
    <div class="sc-ic"><i class="<?= esc($icon) ?>"></i></div>
    <div class="sc-v"><?= $displayValue ?></div>
    <div class="sc-l"><?= esc($label) ?></div>
    <?php if ($trend !== null): ?>
    <div class="sc-t <?= $trend >= 0 ? 'up' : 'dn' ?>">
        <i class="fas fa-arrow-<?= $trend >= 0 ? 'up' : 'down' ?>"></i>
        <?= number_format(abs($trend), 1) ?>%
        <?php if (!empty($config['trend_label'])): ?>
        <span><?= esc($config['trend_label']) ?></span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
