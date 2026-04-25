<?php
/**
 * Stale Leads Alert Widget — light pastel cards, auto-fit grid
 *
 * Buckets open leads by days since last interaction:
 * Hot (<3d), Warm (3-7d), Cooling (7-14d), Cold (14+d)
 */
$buckets   = $data['buckets'] ?? [];
$totalOpen = $data['total_open'] ?? 0;
$leadsUrl  = $data['leads_url'] ?? '#';
$widgetId  = $widget['id'];

$cards = [
    'hot'     => ['bg'=>'#ecfdf5','border'=>'#a7f3d0','text'=>'#065f46','icon'=>'fas fa-fire','iconColor'=>'#10b981'],
    'warm'    => ['bg'=>'#fffbeb','border'=>'#fde68a','text'=>'#92400e','icon'=>'fas fa-temperature-half','iconColor'=>'#f59e0b'],
    'cooling' => ['bg'=>'#fff7ed','border'=>'#fed7aa','text'=>'#9a3412','icon'=>'fas fa-temperature-three-quarters','iconColor'=>'#f97316'],
    'cold'    => ['bg'=>'#fef2f2','border'=>'#fecaca','text'=>'#991b1b','icon'=>'fas fa-snowflake','iconColor'=>'#ef4444'],
];
?>

<style>
#sla-<?= $widgetId ?> .sla-grid {
    display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr));
    gap:8px; padding:8px; height:auto; align-content:stretch;
}
#sla-<?= $widgetId ?> .sla-card {
    border-radius:10px; padding:14px 12px; cursor:pointer; position:relative; overflow:hidden;
    display:flex; flex-direction:column; justify-content:center;
    transition:transform .15s, box-shadow .15s;
}
#sla-<?= $widgetId ?> .sla-card:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,.08); }
#sla-<?= $widgetId ?> .sla-card-icon {
    position:absolute; right:8px; bottom:6px; font-size:1.5rem; opacity:.15;
}
#sla-<?= $widgetId ?> .sla-card-count { font-size:1.5rem; font-weight:800; line-height:1; margin-bottom:3px; }
#sla-<?= $widgetId ?> .sla-card-label { font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.3px; }
#sla-<?= $widgetId ?> .sla-card-range { font-size:.6rem; opacity:.65; margin-top:2px; }
@media(max-width:575px){
    #sla-<?= $widgetId ?> .sla-grid { grid-template-columns:1fr 1fr; gap:6px; }
    #sla-<?= $widgetId ?> .sla-card { padding:10px 8px; }
    #sla-<?= $widgetId ?> .sla-card-count { font-size:1.2rem; }
}
</style>

<div id="sla-<?= $widgetId ?>">
    <div class="sla-grid">
        <?php foreach ($buckets as $key => $bucket):
            $c = $cards[$key] ?? $cards['hot'];
        ?>
        <div class="sla-card sla-bucket-card"
             data-bucket="<?= $key ?>" data-wid="<?= $widgetId ?>"
             style="background:<?= $c['bg'] ?>; border:1px solid <?= $c['border'] ?>; color:<?= $c['text'] ?>">
            <i class="sla-card-icon <?= $c['icon'] ?>" style="color:<?= $c['iconColor'] ?>"></i>
            <div class="sla-card-count"><?= number_format($bucket['count']) ?></div>
            <div class="sla-card-label"><?= esc($bucket['label']) ?></div>
            <div class="sla-card-range"><?= esc($bucket['range']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Drill-down panels -->
    <div id="sla-panels-<?= $widgetId ?>">
    <?php foreach ($buckets as $key => $bucket): ?>
    <div class="sla-detail" id="sla-detail-<?= $widgetId ?>-<?= $key ?>" style="display:none;padding:.5rem .75rem .75rem">
        <div style="font-size:.72rem;font-weight:600;color:#475467;padding:.4rem 0;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center">
            <span><i class="fas fa-list me-1"></i> <?= esc($bucket['label']) ?> Leads (<?= $bucket['count'] ?>)</span>
            <?php if ($bucket['count'] > 5): ?>
                <a href="<?= esc($leadsUrl) ?>?feedback=Open" style="font-size:.7rem">View all &rarr;</a>
            <?php endif; ?>
        </div>
        <?php if (empty($bucket['leads'])): ?>
            <div class="text-muted text-center py-2" style="font-size:.78rem">No leads in this bucket</div>
        <?php else: ?>
            <?php foreach ($bucket['leads'] as $lead): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:.35rem 0;border-bottom:1px solid #f2f4f7;font-size:.78rem">
                <div>
                    <span style="font-weight:500;color:#101828"><?= esc($lead['customer_name']) ?></span>
                    <span style="font-size:.7rem;color:#667085">&middot; <?= $lead['days_stale'] ?> day<?= $lead['days_stale'] !== 1 ? 's' : '' ?> ago</span>
                </div>
                <a href="<?= esc($lead['click_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary" style="padding:2px 8px;font-size:.68rem;border-radius:4px">
                    <i class="fas fa-external-link-alt me-1"></i>Open
                </a>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<script>
(function(){
    const wid = '<?= $widgetId ?>';
    $(document).off('click', `.sla-bucket-card[data-wid="${wid}"]`)
               .on('click', `.sla-bucket-card[data-wid="${wid}"]`, function(){
        const bucket = $(this).data('bucket');
        const $panel = $(`#sla-detail-${wid}-${bucket}`);
        const wasVisible = $panel.is(':visible');

        $(`#sla-panels-${wid} .sla-detail`).slideUp(150);
        $(`.sla-bucket-card[data-wid="${wid}"]`).css('outline','none');

        if (!wasVisible) {
            $panel.slideDown(200);
            $(this).css('outline','2px solid currentColor');
        }
    });
})();
</script>
