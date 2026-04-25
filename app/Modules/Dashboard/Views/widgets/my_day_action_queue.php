<?php
/**
 * My Day — Action Queue Widget
 *
 * Unified list of today's follow-ups and tasks, sorted by priority.
 * Includes: address (Google Maps), call, open lead, quick follow-up actions.
 */
$items         = $data['items'] ?? [];
$followupCount = $data['followup_count'] ?? 0;
$taskCount     = $data['task_count'] ?? 0;
$total         = $data['total'] ?? 0;
$widgetId      = $widget['id'];

$priorityMap = [
    1 => ['label' => 'High',   'color' => '#dc2626', 'bg' => '#fef2f2', 'icon' => 'fas fa-arrow-up'],
    2 => ['label' => 'Medium', 'color' => '#d97706', 'bg' => '#fffbeb', 'icon' => 'fas fa-minus'],
    3 => ['label' => 'Low',    'color' => '#059669', 'bg' => '#ecfdf5', 'icon' => 'fas fa-arrow-down'],
];

$statusColors = [
    'Open'      => '#3b82f6',
    'Follow up' => '#f59e0b',
    'Close'     => '#6b7280',
];
?>

<style>
#mdaq-<?= $widgetId ?> .mdaq-header {
    display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem;
    padding:.6rem .75rem; background:#f9fafb; border-bottom:1px solid #e5e7eb;
}
#mdaq-<?= $widgetId ?> .mdaq-badge {
    display:inline-flex; align-items:center; gap:4px; padding:2px 8px;
    border-radius:10px; font-size:.65rem; font-weight:600;
}
#mdaq-<?= $widgetId ?> .mdaq-list { max-height:400px; overflow-y:auto; }
#mdaq-<?= $widgetId ?> .mdaq-row {
    display:flex; align-items:center; gap:.5rem; padding:.55rem .75rem;
    border-bottom:1px solid #f2f4f7; font-size:.78rem; transition:background .1s;
}
#mdaq-<?= $widgetId ?> .mdaq-row:last-child { border:none; }
#mdaq-<?= $widgetId ?> .mdaq-row:hover { background:#f9fafb; }
#mdaq-<?= $widgetId ?> .mdaq-prio {
    width:22px; height:22px; border-radius:4px; display:inline-flex;
    align-items:center; justify-content:center; font-size:.55rem; flex-shrink:0;
}
#mdaq-<?= $widgetId ?> .mdaq-customer {
    font-weight:600; color:#101828; white-space:nowrap; overflow:hidden;
    text-overflow:ellipsis; min-width:0;
}
#mdaq-<?= $widgetId ?> .mdaq-type {
    font-size:.65rem; font-weight:600; padding:1px 6px; border-radius:8px; white-space:nowrap;
}
#mdaq-<?= $widgetId ?> .mdaq-type-followup { background:#eff6ff; color:#1d4ed8; }
#mdaq-<?= $widgetId ?> .mdaq-type-task { background:#f5f3ff; color:#6d28d9; }
#mdaq-<?= $widgetId ?> .mdaq-meta { font-size:.7rem; color:#667085; white-space:nowrap; }
#mdaq-<?= $widgetId ?> .mdaq-status {
    font-size:.62rem; font-weight:600; padding:1px 6px; border-radius:8px; white-space:nowrap;
    border:1px solid currentColor;
}
#mdaq-<?= $widgetId ?> .mdaq-actions { display:flex; gap:3px; flex-shrink:0; }
#mdaq-<?= $widgetId ?> .mdaq-act {
    width:24px; height:24px; border-radius:5px; display:inline-flex;
    align-items:center; justify-content:center; font-size:.65rem;
    border:1px solid #e5e7eb; background:#fff; color:#475467; cursor:pointer;
    transition:all .12s; text-decoration:none;
}
#mdaq-<?= $widgetId ?> .mdaq-act:hover { background:#f2f4f7; color:#101828; }
#mdaq-<?= $widgetId ?> .mdaq-act.act-call { color:#059669; border-color:#a7f3d0; }
#mdaq-<?= $widgetId ?> .mdaq-act.act-call:hover { background:#ecfdf5; }
#mdaq-<?= $widgetId ?> .mdaq-act.act-map { color:#2563eb; border-color:#93c5fd; }
#mdaq-<?= $widgetId ?> .mdaq-act.act-map:hover { background:#eff6ff; }
#mdaq-<?= $widgetId ?> .mdaq-act.act-fu { color:#d97706; border-color:#fde68a; }
#mdaq-<?= $widgetId ?> .mdaq-act.act-fu:hover { background:#fffbeb; }
/* Quick action dropdown */
#mdaq-<?= $widgetId ?> .mdaq-fu-wrap { position:relative; display:inline-block; }
#mdaq-<?= $widgetId ?> .mdaq-fu-drop {
    display:none; position:fixed; min-width:180px;
    background:#fff; border:1px solid #e5e7eb; border-radius:8px;
    box-shadow:0 4px 12px rgba(0,0,0,.12); z-index:9999; padding:4px 0;
}
#mdaq-<?= $widgetId ?> .mdaq-fu-drop.show { display:block; }
#mdaq-<?= $widgetId ?> .mdaq-fu-item {
    display:flex; align-items:center; gap:8px; padding:7px 12px; font-size:.75rem;
    color:#344054; cursor:pointer; border:none; background:none; width:100%; text-align:left;
    transition:background .1s; white-space:nowrap;
}
#mdaq-<?= $widgetId ?> .mdaq-fu-item:hover { background:#f9fafb; }
#mdaq-<?= $widgetId ?> .mdaq-fu-item i { width:14px; text-align:center; font-size:.68rem; }
#mdaq-<?= $widgetId ?> .mdaq-fu-sep { height:1px; background:#f2f4f7; margin:4px 0; }
#mdaq-<?= $widgetId ?> .mdaq-empty { text-align:center; padding:2rem .75rem; color:#667085; font-size:.8rem; }
#mdaq-<?= $widgetId ?> .mdaq-empty i { font-size:1.8rem; opacity:.25; display:block; margin-bottom:.5rem; }
</style>

<div id="mdaq-<?= $widgetId ?>">
    <!-- Header -->
    <div class="mdaq-header">
        <div style="font-size:.78rem; font-weight:600; color:#101828">
            <i class="fas fa-calendar-day me-1 text-primary"></i> Today — <?= date('D, d M') ?>
        </div>
        <div class="d-flex gap-2">
            <span class="mdaq-badge" style="background:#eff6ff; color:#1d4ed8">
                <i class="fas fa-phone-alt" style="font-size:.55rem"></i> <?= $followupCount ?> follow-up<?= $followupCount !== 1 ? 's' : '' ?>
            </span>
            <span class="mdaq-badge" style="background:#f5f3ff; color:#6d28d9">
                <i class="fas fa-tasks" style="font-size:.55rem"></i> <?= $taskCount ?> task<?= $taskCount !== 1 ? 's' : '' ?>
            </span>
        </div>
    </div>

    <?php if (empty($items)): ?>
    <div class="mdaq-empty">
        <i class="fas fa-check-circle"></i>
        All clear! No follow-ups or tasks due today.
    </div>
    <?php else: ?>
    <div class="mdaq-list">
        <?php foreach ($items as $item):
            $prio     = $priorityMap[(int)($item['priority'] ?? 2)] ?? $priorityMap[2];
            $isTask   = ($item['item_type'] === 'task');
            $phone    = $item['mobile_no'] ?: ($item['phone_no'] ?: '');
            $phoneTel = preg_replace('/[^0-9+]/', '', $phone);
            $dueTime  = $item['due_time'] ? date('g:i A', strtotime($item['due_time'])) : '';
            $stColor  = $statusColors[$item['lead_status']] ?? '#6b7280';

            // Build address for Google Maps
            $addrParts = array_filter([
                $item['address'] ?? '', $item['suburb'] ?? '',
                $item['state'] ?? '', $item['postcode'] ?? ''
            ]);
            $fullAddr  = implode(', ', $addrParts);
            $mapUrl    = $fullAddr ? 'https://www.google.com/maps/search/' . urlencode($fullAddr) : '';
        ?>
        <div class="mdaq-row">
            <!-- Priority -->
            <span class="mdaq-prio" style="background:<?= $prio['bg'] ?>; color:<?= $prio['color'] ?>" title="<?= $prio['label'] ?> priority">
                <i class="<?= $prio['icon'] ?>"></i>
            </span>

            <!-- Customer -->
            <span class="mdaq-customer flex-grow-1" title="<?= esc($item['customer_name']) ?>">
                <?= esc($item['customer_name'] ?: 'Unknown') ?>
            </span>

            <!-- Type badge -->
            <span class="mdaq-type <?= $isTask ? 'mdaq-type-task' : 'mdaq-type-followup' ?>">
                <?php if ($isTask): ?>
                    <i class="fas fa-tasks" style="font-size:.5rem"></i> <?= esc($item['sub_type'] ?: 'Task') ?>
                <?php else: ?>
                    <i class="fas fa-phone-alt" style="font-size:.5rem"></i> <?= esc($item['sub_type'] ?: 'Follow up') ?>
                <?php endif; ?>
            </span>

            <!-- Time -->
            <?php if ($dueTime): ?>
            <span class="mdaq-meta"><i class="far fa-clock me-1"></i><?= $dueTime ?></span>
            <?php endif; ?>

            <!-- Lead status -->
            <span class="mdaq-status" style="color:<?= $stColor ?>">
                <?= esc($item['lead_status'] ?? 'Open') ?>
            </span>

            <!-- Actions -->
            <div class="mdaq-actions">
                <?php if ($mapUrl): ?>
                <a href="<?= esc($mapUrl) ?>" target="_blank" class="mdaq-act act-map" title="<?= esc($fullAddr) ?>"><i class="fas fa-map-marker-alt"></i></a>
                <?php endif; ?>
                <?php if ($phoneTel): ?>
                <a href="tel:<?= esc($phoneTel) ?>" class="mdaq-act act-call" title="Call <?= esc($phone) ?>"><i class="fas fa-phone-alt"></i></a>
                <?php endif; ?>
                <?php if (!$isTask): ?>
                <div class="mdaq-fu-wrap">
                    <button class="mdaq-act act-fu mdaq-fu-toggle" type="button" title="Quick follow-up"><i class="fas fa-reply"></i></button>
                    <div class="mdaq-fu-drop">
                        <button class="mdaq-fu-item mdaq-quick-action" data-lead="<?= (int)$item['lead_id'] ?>" data-action="no_answer">
                            <i class="fas fa-phone-slash" style="color:#dc2626"></i> No Answer — retry tomorrow
                        </button>
                        <button class="mdaq-fu-item mdaq-quick-action" data-lead="<?= (int)$item['lead_id'] ?>" data-action="tomorrow">
                            <i class="fas fa-clock" style="color:#d97706"></i> Snooze to tomorrow
                        </button>
                        <button class="mdaq-fu-item mdaq-quick-action" data-lead="<?= (int)$item['lead_id'] ?>" data-action="next_week">
                            <i class="fas fa-calendar-week" style="color:#2563eb"></i> Snooze to next week
                        </button>
                        <div class="mdaq-fu-sep"></div>
                        <a class="mdaq-fu-item" href="<?= site_url('followup/queue') ?>">
                            <i class="fas fa-edit" style="color:#7c3aed"></i> Full follow-up form
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                <a href="<?= site_url('salesform/' . (int)$item['lead_id']) ?>" target="_blank" class="mdaq-act" title="Open lead"><i class="fas fa-external-link-alt"></i></a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
(function(){
    const wid   = '<?= $widgetId ?>';
    const $root = $(`#mdaq-${wid}`);

    // Toggle follow-up dropdown (fixed position to escape overflow:hidden)
    $root.off('click', '.mdaq-fu-toggle').on('click', '.mdaq-fu-toggle', function(e){
        e.stopPropagation();
        const $drop = $(this).next('.mdaq-fu-drop');
        const wasOpen = $drop.hasClass('show');
        $root.find('.mdaq-fu-drop.show').removeClass('show');
        if(!wasOpen){
            const rect = this.getBoundingClientRect();
            $drop.css({ top: rect.bottom + 4, left: rect.right - $drop.outerWidth() }).addClass('show');
            // Re-adjust if off-screen left
            const dl = parseFloat($drop.css('left'));
            if(dl < 4) $drop.css('left', 4);
        }
    });
    $(document).on('click', function(){ $root.find('.mdaq-fu-drop.show').removeClass('show'); });

    // Quick follow-up actions (no_answer, tomorrow, next_week)
    $root.off('click', '.mdaq-quick-action').on('click', '.mdaq-quick-action', function(e){
        e.preventDefault();
        const $btn    = $(this);
        const leadId  = $btn.data('lead');
        const action  = $btn.data('action');
        const origHtml = $btn.html();

        // Close dropdown
        $btn.closest('.mdaq-fu-drop').removeClass('show');

        // Disable row
        const $row = $btn.closest('.mdaq-row');
        $row.css('opacity', '.5').css('pointer-events', 'none');

        $.ajax({
            url: '<?= site_url("followup/quick") ?>',
            type: 'POST',
            data: { lead_id: leadId, action: action, [csrfName]: csrfHash },
            dataType: 'json',
            success: function(res){
                if(res.csrf_token_value) csrfHash = res.csrf_token_value;
                if(res.ok){
                    // Fade out the row and reload widget
                    $row.slideUp(200, function(){
                        if(typeof loadWidget === 'function') loadWidget(wid);
                    });
                } else {
                    $row.css('opacity', '1').css('pointer-events', '');
                    if(typeof showAjaxError === 'function') showAjaxError('Error', res.msg || 'Failed');
                    else alert(res.msg || 'Failed');
                }
            },
            error: function(){
                $row.css('opacity', '1').css('pointer-events', '');
                alert('Request failed');
            }
        });
    });
})();
</script>
