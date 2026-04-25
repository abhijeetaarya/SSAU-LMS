
<?php
// Pre-load feedbacks for all tickets in one query
$allTicketIds = array_column($tickets, 'id');
$allFeedback = [];
if (!empty($allTicketIds)) {
    $feedbackModel = new \Modules\Complaint\Models\TicketFeedbackModel();
    foreach ($allTicketIds as $tid) {
        $allFeedback[(int)$tid] = $feedbackModel->forTicket((int)$tid);
    }
}
$isOfficeUser = !empty($isOffice);
?>

<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div id="complaint_section" class="mb-3">
    <div class="card border shadow-sm">
        <div class="sf-section-header">
            <div class="sf-section-title">Complaints</div>
            <?php if ($isOfficeUser): ?>
            <div class="ms-auto d-flex gap-1">
                <a href="<?= site_url("complaint/create/{$lead_id}") ?>" target="_blank" class="btn btn-success btn-sm" data-bs-toggle="tooltip" title="Create a new complaint for this lead"><i class="fas fa-plus me-1"></i>New</a>
                <a href="<?= site_url("complaint?q=" . urlencode($arInfo['first_name'] ?? '')) ?>" target="_blank" class="btn btn-info btn-sm" data-bs-toggle="tooltip" title="View all complaints in full module"><i class="fas fa-external-link-alt"></i></a>
            </div>
            <?php endif; ?>
        </div>
        <div class="card-body">

            <?php
            $openCount = 0; $closedCount = 0;
            foreach ($tickets as $t) { if ((int)($t['is_closed'] ?? 0)) $closedCount++; else $openCount++; }
            ?>
            <div class="cmp-stats">
                <span class="cmp-stat cmp-stat-total"><i class="fas fa-headset"></i><?= count($tickets) ?> Total</span>
                <span class="cmp-stat cmp-stat-open"><i class="fas fa-folder-open"></i><?= $openCount ?> Open</span>
                <span class="cmp-stat cmp-stat-closed"><i class="fas fa-check-circle"></i><?= $closedCount ?> Closed</span>
            </div>

            <?php if (empty($tickets)): ?>
            <div class="text-center py-3">
                <i class="fas fa-headset" style="font-size:1.6rem;opacity:.1;display:block;margin-bottom:6px"></i>
                <div style="font-size:.82rem;font-weight:600;color:var(--bs-heading-color)">No complaints yet</div>
            </div>
            <?php else: foreach ($tickets as $t):
                $isClosed = (int)($t['is_closed'] ?? 0);
                $slaDue = !empty($t['sla_resolution_due']) ? strtotime($t['sla_resolution_due']) : 0;
                $slaHtml = '';
                if ($slaDue && !$isClosed) {
                    $diff = $slaDue - time();
                    if ($diff < 0 || (int)($t['sla_breached'] ?? 0)) $slaHtml = '<span class="cmp-sla-breach"><i class="fas fa-exclamation-triangle"></i> Breached</span>';
                    elseif ($diff < 7200) $slaHtml = '<span class="cmp-sla-warn"><i class="fas fa-clock"></i> Due soon</span>';
                }
                $tFeedback = $allFeedback[(int)$t['id']] ?? [];
            ?>
            <div class="cmp-ticket">
                <!-- Ticket header -->
                <div class="cmp-ticket-head">
                    <div class="cmp-ticket-top">
                        <div>
                            <span class="cmp-ticket-no">#<?= esc($t['ticket_no'] ?? '') ?></span>
                            <span class="cmp-badge cmp-p-<?= esc($t['priority'] ?? 'Normal') ?>"><?= esc($t['priority'] ?? 'Normal') ?></span>
                            <span class="cmp-badge" style="background:<?= esc($t['status_color'] ?? '#64748b') ?>20;color:<?= esc($t['status_color'] ?? '#64748b') ?>"><?= esc($t['status_name'] ?? '-') ?></span>
                            <?= $slaHtml ?>
                        </div>
                    </div>
                    <div class="cmp-ticket-desc"><strong><?= esc($t['purpose_name'] ?? '') ?></strong> — <?= esc(mb_substr($t['remarks'] ?? '', 0, 100)) ?></div>
                    <div class="cmp-ticket-meta">
                        <span><i class="far fa-clock me-1"></i><?= !empty($t['added_on']) ? date('d M Y H:i', strtotime($t['added_on'])) : '' ?></span>
                        <span><i class="fas fa-user-edit me-1"></i><?= esc($t['added_by_name'] ?? '-') ?></span>
                        <?php if(!empty($t['assigned_to_name'])):?><span><i class="fas fa-user me-1"></i><?= esc($t['assigned_to_name']) ?></span><?php endif;?>
                    </div>
                    <div class="cmp-actions">
                        <a href="<?= site_url("complaint/detail/{$t['id']}") ?>" target="_blank" class="cmp-btn" style="background:var(--bs-primary)"><i class="fas fa-eye"></i> Detail</a>
                        <?php if (!$isClosed): ?>
                        <button type="button" class="cmp-btn cmp-reply-btn" style="background:#3b82f6" data-tid="<?= $t['id'] ?>" data-status-id="<?= (int)($t['status_id'] ?? 0) ?>"><i class="fas fa-reply"></i> Reply</button>
                        <?php if ($isOfficeUser): ?>
                        <button type="button" class="cmp-btn cmp-close-btn" style="background:#10b981" data-tid="<?= $t['id'] ?>"><i class="fas fa-check"></i> Close</button>
                        <?php endif; ?>
                        <?php else: ?>
                        <?php if ($isOfficeUser): ?>
                        <button type="button" class="cmp-btn cmp-reopen-btn" style="background:#f59e0b" data-tid="<?= $t['id'] ?>"><i class="fas fa-redo"></i> Reopen</button>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Replies -->
                <?php if (!empty($tFeedback)): ?>
                <div class="cmp-replies">
                    <?php
                    $visibleCount = min(3, count($tFeedback));
                    $hiddenCount = count($tFeedback) - $visibleCount;
                    $recentFeedback = array_slice($tFeedback, -$visibleCount);
                    ?>
                    <?php if ($hiddenCount > 0): ?>
                    <button type="button" class="cmp-toggle-replies" onclick="$(this).next('.cmp-hidden-replies').toggle();$(this).text($(this).next('.cmp-hidden-replies').is(':visible')?'Hide earlier replies':'Show <?= $hiddenCount ?> earlier replies')">Show <?= $hiddenCount ?> earlier replies</button>
                    <div class="cmp-hidden-replies" style="display:none">
                        <?php foreach (array_slice($tFeedback, 0, $hiddenCount) as $fb): ?>
                        <?php
                            $fbIsCust = (int)($fb['is_customer'] ?? 0);
                            $fbIsInt = (int)($fb['is_internal'] ?? 0);
                            $dotCls = $fbIsCust ? 'customer' : ($fbIsInt ? 'internal' : 'staff');
                            $fbName = $fbIsCust ? ($fb['customer_name'] ?? 'Customer') : ($fb['added_by_name'] ?? 'Staff');
                        ?>
                        <div class="cmp-reply">
                            <div class="cmp-reply-dot <?= $dotCls ?>"></div>
                            <div style="flex:1;min-width:0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="cmp-reply-name"><?= esc($fbName) ?></span>
                                    <?php if($fbIsInt):?><span class="cmp-reply-int">Internal</span><?php endif;?>
                                    <?php if(!empty($fb['status_name'])):?><span class="cmp-reply-status" style="background:<?= esc($fb['status_color'] ?? '#64748b') ?>20;color:<?= esc($fb['status_color'] ?? '#64748b') ?>"><?= esc($fb['status_name']) ?></span><?php endif;?>
                                    <span class="cmp-reply-date"><?= !empty($fb['added_on']) ? date('d M Y, h:i A', strtotime($fb['added_on'])) : '' ?></span>
                                </div>
                                <div class="cmp-reply-text"><?= esc($fb['remarks'] ?? '') ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php foreach ($recentFeedback as $fb): ?>
                    <?php
                        $fbIsCust = (int)($fb['is_customer'] ?? 0);
                        $fbIsInt = (int)($fb['is_internal'] ?? 0);
                        $dotCls = $fbIsCust ? 'customer' : ($fbIsInt ? 'internal' : 'staff');
                        $fbName = $fbIsCust ? ($fb['customer_name'] ?? 'Customer') : ($fb['added_by_name'] ?? 'Staff');
                    ?>
                    <div class="cmp-reply">
                        <div class="cmp-reply-dot <?= $dotCls ?>"></div>
                        <div style="flex:1;min-width:0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="cmp-reply-name"><?= esc($fbName) ?></span>
                                <?php if($fbIsInt):?><span class="cmp-reply-int">Internal</span><?php endif;?>
                                <?php if(!empty($fb['status_name'])):?><span class="cmp-reply-status" style="background:<?= esc($fb['status_color'] ?? '#64748b') ?>20;color:<?= esc($fb['status_color'] ?? '#64748b') ?>"><?= esc($fb['status_name']) ?></span><?php endif;?>
                                <span class="cmp-reply-date"><?= !empty($fb['added_on']) ? date('d M Y, h:i A', strtotime($fb['added_on'])) : '' ?></span>
                            </div>
                            <div class="cmp-reply-text"><?= esc($fb['remarks'] ?? '') ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div>
            <?php endforeach; endif; ?>

        </div>
    </div>
</div>
</div>

<script>
(function(){
    var leadId = <?= (int)$lead_id ?>;
    var isOffice = <?= $isOfficeUser ? 'true' : 'false' ?>;

    function reloadSection(){
        if(window.SALES && window.SALES.cache){
            SALES.cache['customer_complaint'] = null;
            if(SALES.loaded && SALES.loaded.delete) SALES.loaded.delete('customer_complaint');
            if(typeof window.loadSection === 'function') window.loadSection('customer_complaint');
        }
    }

    // Reply
    $(document).on('click', '.cmp-reply-btn', function(e){
        e.preventDefault();e.stopPropagation();
        var tid = $(this).data('tid');
        var currentStatusId = $(this).data('status-id') || '';

        var statusHtml = '';
        if(isOffice){
            statusHtml = '<div class="mb-2"><label class="form-label small fw-semibold">Status</label>' +
                '<select class="form-select form-select-sm cmp-fb-status">' +
                <?php foreach($statuses as $st): ?>
                '<option value="<?= $st['id'] ?>"><?= esc($st['name']) ?></option>' +
                <?php endforeach; ?>
                '</select></div>';
        }

        var dialogHtml = statusHtml +
            '<div class="mb-2"><textarea class="form-control cmp-fb-remarks" rows="3" placeholder="Your reply..."></textarea></div>' +
            '<div class="mb-2"><label class="d-flex align-items-center gap-2 small"><input type="checkbox" class="form-check-input cmp-fb-internal" style="margin:0"><span>Internal note</span></label></div>' +
            '<button type="button" class="btn btn-sm btn-primary cmp-fb-submit"><i class="fas fa-reply me-1"></i>Submit Reply</button>';

        $.confirm({
            title: 'Reply to Ticket',
            columnClass: 'col-md-6 col-md-offset-3',
            content: dialogHtml,
            buttons: { cancel: { text: 'Cancel' } },
            onContentReady: function(){
                var jc = this;
                // Auto-select current status
                if(isOffice && currentStatusId){
                    jc.$content.find('.cmp-fb-status').val(currentStatusId);
                }
                jc.$content.find('.cmp-fb-submit').on('click', function(){
                    var $el = jc.$content;
                    var remarks = $el.find('.cmp-fb-remarks').val().trim();
                    if(!remarks){ alert('Reply is required.'); return; }

                    var postData = {
                        ticket_id: tid,
                        remarks: remarks,
                        status_id: isOffice ? ($el.find('.cmp-fb-status').val() || '') : '',
                        is_internal: $el.find('.cmp-fb-internal').is(':checked') ? 1 : 0
                    };

                    $.ajax({
                        url: '<?= site_url("complaint/feedback") ?>',
                        type: 'POST',
                        data: postData,
                        dataType: 'json',
                        success: function(r){
                            if(r.error === 'No'){
                                jc.close();
                                if(typeof show_success_alert === 'function') show_success_alert('Added', r.message);
                                reloadSection();
                            } else {
                                alert(r.message || 'Error');
                            }
                        },
                        error: function(xhr){ alert('Request failed (HTTP '+xhr.status+')'); }
                    });
                });
            }
        });
    });

    // Close
    $(document).on('click', '.cmp-close-btn', function(e){
        e.preventDefault();e.stopPropagation();
        var tid = $(this).data('tid');
        $.confirm({
            title: 'Close Complaint',
            content: '<textarea name="reason" class="form-control" rows="2" placeholder="Closing reason (optional)"></textarea>',
            buttons: {
                close: { text: '<i class="fas fa-check me-1"></i>Close', btnClass: 'btn-success',
                    action: function(){
                        var reason = this.$content.find('[name="reason"]').val() || '';
                        $.ajax({url:'<?= site_url("complaint/close") ?>',type:'POST',data:{ticket_id:tid,close_reason:reason},dataType:'json',
                            success:function(r){if(r.error==='No'){if(typeof show_success_alert==='function')show_success_alert('Closed',r.message);reloadSection();}else alert(r.message||'Error');}});
                    }
                },
                cancel: {}
            }
        });
    });

    // Reopen
    $(document).on('click', '.cmp-reopen-btn', function(e){
        e.preventDefault();e.stopPropagation();
        var tid = $(this).data('tid');
        $.confirm({
            title: 'Reopen Complaint?', content: 'Are you sure?',
            buttons: {
                reopen: { text: '<i class="fas fa-redo me-1"></i>Reopen', btnClass: 'btn-warning',
                    action: function(){
                        $.ajax({url:'<?= site_url("complaint/reopen") ?>',type:'POST',data:{ticket_id:tid},dataType:'json',
                            success:function(r){if(r.error==='No'){if(typeof show_success_alert==='function')show_success_alert('Reopened',r.message);reloadSection();}else alert(r.message||'Error');}});
                    }
                },
                cancel: {}
            }
        });
    });

})();
</script>
