<?php
/**
 * Multi Summary Card Widget — animated gradient cards row
 */
$items = $config['items'] ?? [];
$row   = $data[0] ?? [];

$palette = [
    ['bg'=>'linear-gradient(135deg,#3b82f6,#1d4ed8)','glow'=>'rgba(59,130,246,.25)','shadow'=>'rgba(29,78,216,.18)','ic'=>'fas fa-paper-plane'],
    ['bg'=>'linear-gradient(135deg,#f59e0b,#d97706)','glow'=>'rgba(245,158,11,.25)','shadow'=>'rgba(217,119,6,.18)','ic'=>'fas fa-eye'],
    ['bg'=>'linear-gradient(135deg,#10b981,#059669)','glow'=>'rgba(16,185,129,.25)','shadow'=>'rgba(5,150,105,.18)','ic'=>'fas fa-check-double'],
    ['bg'=>'linear-gradient(135deg,#ef4444,#dc2626)','glow'=>'rgba(239,68,68,.25)','shadow'=>'rgba(220,38,38,.18)','ic'=>'fas fa-clock'],
    ['bg'=>'linear-gradient(135deg,#8b5cf6,#6d28d9)','glow'=>'rgba(139,92,246,.25)','shadow'=>'rgba(109,40,217,.18)','ic'=>'fas fa-trophy'],
    ['bg'=>'linear-gradient(135deg,#0d9488,#0f766e)','glow'=>'rgba(13,148,136,.25)','shadow'=>'rgba(15,118,110,.18)','ic'=>'fas fa-chart-area'],
];
?>
<div class="ms-anim-grid">
    <?php foreach ($items as $i => $item):
        $val = $row[$item['value_field']] ?? 0;
        $fmt = $item['format'] ?? 'number';
        switch ($fmt) {
            case 'currency': $display = '$' . number_format((float)$val, 2); break;
            case 'percent':  $display = number_format((float)$val, 1) . '%'; break;
            default:         $display = number_format((float)$val);
        }
        $rawUrl = $item['click_url'] ?? '';
        $url    = $rawUrl ? site_url(ltrim($rawUrl, '/')) : '';
        $label = $item['label'] ?? '';
        $icon  = $item['icon'] ?? '';
        $g     = $palette[$i % count($palette)];
        if (!$icon) $icon = $g['ic'];
    ?>
    <div class="sc-anim-card sc-mini"
         style="--sc-bg:<?= $g['bg'] ?>;--sc-glow:<?= $g['glow'] ?>;--sc-shadow:<?= $g['shadow'] ?><?= $url ? ';cursor:pointer' : '' ?>"
         <?= $url ? 'onclick="window.open(\'' . esc($url) . '\',\'_blank\')"' : '' ?>>
        <div class="sc-a sc-orb" style="animation-delay:<?= $i*.3 ?>s"></div>
        <div class="sc-a sc-orb-glow" style="animation-delay:<?= $i*.2 ?>s"></div>
        <div class="sc-a sc-sparkle sc-sp1" style="animation-delay:<?= $i*.4 ?>s"></div>
        <div class="sc-a sc-float-icon"><i class="<?= esc($icon) ?>"></i></div>
        <div class="sc-v"><?= $display ?></div>
        <div class="sc-l"><?= esc($label) ?></div>
    </div>
    <?php endforeach; ?>
</div>
