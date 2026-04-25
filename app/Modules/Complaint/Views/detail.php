<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.cd-page{margin:0 auto;}
.cd-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.cd-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;gap:8px;}
.cd-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.cd-card-body{padding:14px 16px;}
.cd-info-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:8px;}
.cd-info-item{padding:8px 10px;background:var(--bs-gray-50,#f9fafb);border-radius:8px;border:1px solid var(--bs-gray-100,#f1f5f9);}
.cd-info-lbl{font-size:.65rem;font-weight:600;color:var(--bs-secondary-color);text-transform:uppercase;letter-spacing:.3px;}
.cd-info-val{font-size:.84rem;font-weight:600;color:var(--bs-heading-color);}
.cd-priority-badge{padding:3px 10px;border-radius:6px;font-size:.72rem;font-weight:700;}
.cd-status-badge{display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:50px;font-size:.72rem;font-weight:700;}

/* Timeline */
.cd-timeline{position:relative;padding-left:28px;}
.cd-timeline::before{content:'';position:absolute;left:12px;top:0;bottom:0;width:2px;background:var(--bs-gray-200,#e5e7eb);}
.cd-tl-item{position:relative;margin-bottom:14px;}
.cd-tl-dot{position:absolute;left:-22px;top:4px;width:12px;height:12px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 2px var(--bs-gray-300,#d0d5dd);}
.cd-tl-dot.staff{background:var(--bs-primary,#8c57ff);}
.cd-tl-dot.customer{background:#10b981;}
.cd-tl-dot.internal{background:#f59e0b;}
.cd-tl-dot.system{background:#94a3b8;}
.cd-tl-card{padding:10px 14px;background:var(--bs-gray-50,#f9fafb);border-radius:8px;border:1px solid var(--bs-gray-200,#e5e7eb);}
.cd-tl-card.internal{background:#fffbeb;border-color:#fde68a;}
.cd-tl-card.customer{background:#ecfdf5;border-color:#a7f3d0;}
.cd-tl-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;flex-wrap:wrap;gap:4px;}
.cd-tl-name{font-weight:700;font-size:.82rem;color:var(--bs-heading-color);}
.cd-tl-date{font-size:.68rem;color:var(--bs-secondary-color);}
.cd-tl-text{font-size:.82rem;color:var(--bs-body-color);white-space:pre-wrap;}
.cd-tl-att{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:6px;background:var(--bs-primary-bg-subtle,#ede4ff);color:var(--bs-primary);font-size:.7rem;font-weight:600;text-decoration:none;margin-top:4px;}

/* Notes */
.cd-note{padding:8px 12px;background:#fffbeb;border-left:3px solid #f59e0b;border-radius:0 8px 8px 0;margin-bottom:8px;}
.cd-note-head{font-size:.72rem;font-weight:600;color:#92400e;margin-bottom:3px;}
.cd-note-text{font-size:.82rem;color:var(--bs-body-color);}

/* Files */
.cd-file{display:flex;align-items:center;gap:8px;padding:6px 10px;background:var(--bs-gray-50,#f9fafb);border-radius:6px;margin-bottom:4px;}
.cd-file a{color:var(--bs-primary);font-size:.8rem;font-weight:500;text-decoration:none;flex:1;}
.cd-file a:hover{text-decoration:underline;}
.cd-file-meta{font-size:.66rem;color:var(--bs-secondary-color);}

/* SLA bar */
.cd-sla{display:flex;gap:12px;padding:10px 14px;border-radius:8px;margin-bottom:14px;}
.cd-sla.ok{background:#ecfdf5;border:1px solid #a7f3d0;}
.cd-sla.warn{background:#fefce8;border:1px solid #fde68a;}
.cd-sla.breach{background:#fef2f2;border:1px solid #fecaca;}
.cd-sla-item{flex:1;}
.cd-sla-lbl{font-size:.65rem;font-weight:600;color:#64748b;text-transform:uppercase;}
.cd-sla-val{font-size:.82rem;font-weight:700;}

.cd-btn{padding:5px 14px;border-radius:8px;font-size:.74rem;font-weight:600;border:none;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:4px;}
.cd-btn:hover{transform:translateY(-1px);}

@media(max-width:575px){.cd-info-grid{grid-template-columns:1fr 1fr;}.cd-sla{flex-wrap:wrap;}}
</style>

<?php
$t = $ticket;
$isClosed = (int)($t['is_closed'] ?? 0) === 1;
$slaDue = !empty($t['sla_resolution_due']) ? strtotime($t['sla_resolution_due']) : 0;
$slaState = 'ok';
if ($slaDue && !$isClosed) {
    $diff = $slaDue - time();
    if ($diff < 0 || (int)($t['sla_breached'] ?? 0)) $slaState = 'breach';
    elseif ($diff < 7200) $slaState = 'warn';
}
?>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="cd-page">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted"><?= esc($t['customer_name'] ?? '') ?> — <?= esc($t['purpose_name'] ?? '') ?></small>
        </div>
        <div class="d-flex gap-2">
            <?php if (!$isClosed && $isOffice): ?>
            <button class="cd-btn" style="background:#10b981;color:#fff" id="closeBtn"><i class="fas fa-check"></i> Close</button>
            <?php elseif ($isClosed && $isOffice): ?>
            <button class="cd-btn" style="background:#f59e0b;color:#fff" id="reopenBtn"><i class="fas fa-redo"></i> Reopen</button>
            <?php endif; ?>
            <a href="<?= site_url("salesform/{$t['lead_id']}") ?>" class="cd-btn" style="background:var(--bs-gray-100);color:var(--bs-body-color);border:1px solid var(--bs-gray-300)"><i class="fas fa-file-alt"></i> Salesform</a>
            <a href="<?= site_url('complaint') ?>" class="cd-btn" style="background:var(--bs-gray-100);color:var(--bs-body-color);border:1px solid var(--bs-gray-300)"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <!-- SLA Bar -->
    <div class="cd-sla <?= $slaState ?>">
        <div class="cd-sla-item"><div class="cd-sla-lbl">Response Due</div><div class="cd-sla-val"><?= !empty($t['sla_response_due']) ? date('d M Y H:i', strtotime($t['sla_response_due'])) : '-' ?></div></div>
        <div class="cd-sla-item"><div class="cd-sla-lbl">Resolution Due</div><div class="cd-sla-val"><?= !empty($t['sla_resolution_due']) ? date('d M Y H:i', strtotime($t['sla_resolution_due'])) : '-' ?></div></div>
        <div class="cd-sla-item"><div class="cd-sla-lbl">Status</div><div class="cd-sla-val"><?= $slaState === 'breach' ? '<span style="color:#dc2626"><i class="fas fa-exclamation-triangle me-1"></i>SLA BREACHED</span>' : ($slaState === 'warn' ? '<span style="color:#d97706">Due Soon</span>' : ($isClosed ? 'Closed' : '<span style="color:#059669">On Track</span>')) ?></div></div>
    </div>

    <div class="row g-3">
        <!-- Left: Info + Timeline -->
        <div class="col-lg-8">
            <!-- Ticket Info -->
            <div class="cd-card">
                <div class="cd-card-head"><i class="fas fa-info-circle" style="opacity:.7"></i><h6>Ticket Information</h6></div>
                <div class="cd-card-body">
                    <div class="cd-info-grid">
                        <div class="cd-info-item"><div class="cd-info-lbl">Ticket #</div><div class="cd-info-val"><?= esc($t['ticket_no']) ?></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Priority</div><div class="cd-info-val"><span class="ct-priority ct-p-<?= esc($t['priority']) ?>"><?= esc($t['priority']) ?></span></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Status</div><div class="cd-info-val"><span class="cd-status-badge" style="background:<?= esc($t['status_color'] ?? '#64748b') ?>20;color:<?= esc($t['status_color'] ?? '#64748b') ?>"><?= esc($t['status_name'] ?? '-') ?></span></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Source</div><div class="cd-info-val"><?= esc($t['source_name'] ?? '-') ?></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Purpose</div><div class="cd-info-val"><?= esc($t['purpose_name'] ?? '-') ?></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Assigned To</div><div class="cd-info-val"><?= esc($t['assigned_to_name'] ?? 'Unassigned') ?></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Created By</div><div class="cd-info-val"><?= esc($t['added_by_name'] ?? '-') ?></div></div>
                        <div class="cd-info-item"><div class="cd-info-lbl">Created On</div><div class="cd-info-val"><?= !empty($t['added_on']) ? date('d M Y H:i', strtotime($t['added_on'])) : '-' ?></div></div>
                        <?php if(!empty($t['tags'])):?><div class="cd-info-item"><div class="cd-info-lbl">Tags</div><div class="cd-info-val"><?= esc($t['tags']) ?></div></div><?php endif;?>
                    </div>
                    <?php if(!empty($t['remarks'])):?>
                    <div class="mt-3" style="padding:10px;background:var(--bs-gray-50);border-radius:8px;font-size:.84rem;white-space:pre-wrap"><?= esc($t['remarks']) ?></div>
                    <?php endif;?>

                    <?php if(!empty($questions)):?>
                    <div class="mt-3">
                        <div style="font-size:.76rem;font-weight:700;color:var(--bs-heading-color);margin-bottom:6px">Questions & Answers</div>
                        <?php foreach($questions as $q): $ans = $answers[$q['id']] ?? ''; ?>
                        <div style="margin-bottom:6px;padding:6px 10px;background:var(--bs-gray-50);border-radius:6px">
                            <div style="font-size:.76rem;font-weight:600;color:var(--bs-heading-color)"><?= esc($q['question']) ?></div>
                            <div style="font-size:.82rem;color:var(--bs-body-color)"><?= esc($ans) ?: '<span class="text-muted">—</span>' ?></div>
                        </div>
                        <?php endforeach;?>
                    </div>
                    <?php endif;?>

                    <?php if(!empty($portalLink)):?>
                    <div class="mt-3 d-flex align-items-center gap-2 flex-wrap">
                        <span style="font-size:.72rem;font-weight:600;color:var(--bs-secondary-color)">Customer Portal:</span>
                        <input type="text" class="form-control form-control-sm" style="max-width:300px;font-size:.76rem;border-radius:6px" value="<?= esc($portalLink) ?>" readonly id="portalLinkInput">
                        <button class="cd-btn" style="background:var(--bs-primary);color:#fff;font-size:.7rem" onclick="navigator.clipboard.writeText($('#portalLinkInput').val());show_success_alert('Copied','Link copied')"><i class="fas fa-copy"></i></button>
                    </div>
                    <?php endif;?>
                </div>
            </div>

            <!-- Feedback Timeline -->
            <div class="cd-card">
                <div class="cd-card-head"><i class="fas fa-comments" style="opacity:.7"></i><h6>Conversation (<?= count($feedback) ?>)</h6></div>
                <div class="cd-card-body">
                    <?php if(empty($feedback)):?>
                    <div class="text-center py-3 text-muted" style="font-size:.84rem">No feedback yet</div>
                    <?php else:?>
                    <div class="cd-timeline">
                        <?php foreach($feedback as $f):
                            $isCust = (int)($f['is_customer'] ?? 0);
                            $isInternal = (int)($f['is_internal'] ?? 0);
                            $dotCls = $isCust ? 'customer' : ($isInternal ? 'internal' : 'staff');
                            $cardCls = $isCust ? 'customer' : ($isInternal ? 'internal' : '');
                            $name = $isCust ? ($f['customer_name'] ?? 'Customer') : ($f['added_by_name'] ?? 'Staff');
                        ?>
                        <div class="cd-tl-item">
                            <div class="cd-tl-dot <?= $dotCls ?>"></div>
                            <div class="cd-tl-card <?= $cardCls ?>">
                                <div class="cd-tl-head">
                                    <div>
                                        <span class="cd-tl-name"><?= esc($name) ?></span>
                                        <?php if($isInternal):?><span style="font-size:.62rem;padding:1px 6px;border-radius:4px;background:#fef3c7;color:#92400e;font-weight:600;margin-left:4px">Internal</span><?php endif;?>
                                        <?php if(!empty($f['status_name'])):?><span class="cd-status-badge" style="background:<?= esc($f['status_color'] ?? '#64748b') ?>20;color:<?= esc($f['status_color'] ?? '#64748b') ?>;font-size:.62rem;margin-left:4px"><?= esc($f['status_name']) ?></span><?php endif;?>
                                    </div>
                                    <span class="cd-tl-date"><?= !empty($f['added_on']) ? date('d M Y, h:i A', strtotime($f['added_on'])) : '' ?></span>
                                </div>
                                <div class="cd-tl-text"><?= esc($f['remarks'] ?? '') ?></div>
                            </div>
                        </div>
                        <?php endforeach;?>
                    </div>
                    <?php endif;?>

                    <!-- Add Feedback Form -->
                    <?php if (!$isClosed): ?>
                    <div class="mt-3" style="padding:12px;background:var(--bs-gray-50);border-radius:8px;border:1px solid var(--bs-gray-200)">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <select id="fbStatus" class="form-select form-select-sm" style="border-radius:6px;font-size:.8rem">
                                    <option value="">Update status (optional)</option>
                                    <?php foreach($statuses as $st):?>
                                    <option value="<?= $st['id'] ?>"><?= esc($st['name']) ?></option>
                                    <?php endforeach;?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="text" id="fbFollowup" class="form-control form-control-sm js-date" style="border-radius:6px;font-size:.8rem" placeholder="Follow-up date">
                            </div>
                            <div class="col-md-4">
                                <label class="d-flex align-items-center gap-2" style="font-size:.78rem;cursor:pointer">
                                    <input type="checkbox" id="fbInternal" class="form-check-input" style="margin:0">
                                    <span>Internal note (hidden from customer)</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <textarea id="fbRemarks" class="form-control form-control-sm" rows="2" style="border-radius:6px;font-size:.84rem" placeholder="Add feedback or update..."></textarea>
                            </div>
                            <div class="col-12 text-end">
                                <button class="cd-btn" style="background:var(--bs-primary);color:#fff" id="addFeedbackBtn"><i class="fas fa-reply"></i> Add Feedback</button>
                            </div>
                        </div>
                    </div>
                    <?php endif;?>
                </div>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="col-lg-4">
            <!-- Customer -->
            <div class="cd-card">
                <div class="cd-card-head"><i class="fas fa-user" style="opacity:.7"></i><h6>Customer</h6></div>
                <div class="cd-card-body">
                    <div style="font-weight:700;font-size:.88rem;color:var(--bs-heading-color)"><?= esc($t['customer_name'] ?? '') ?></div>
                    <div style="font-size:.76rem;color:var(--bs-secondary-color);margin-top:4px">
                        <?php if(!empty($t['email'])):?><div><i class="fas fa-envelope me-1"></i><?= esc($t['email']) ?></div><?php endif;?>
                        <?php if(!empty($t['phone_no'])):?><div><i class="fas fa-phone-alt me-1"></i><?= esc($t['phone_no']) ?></div><?php endif;?>
                        <?php if(!empty($t['address'])):?><div><i class="fas fa-map-marker-alt me-1"></i><?= esc($t['address'].' '.$t['suburb'].' '.$t['state'].' '.$t['postcode']) ?></div><?php endif;?>
                        <?php if(!empty($t['sales_rep'])):?><div><i class="fas fa-user-tie me-1"></i><?= esc($t['sales_rep']) ?></div><?php endif;?>
                    </div>
                </div>
            </div>

            <!-- Files -->
            <div class="cd-card">
                <div class="cd-card-head"><i class="fas fa-paperclip" style="opacity:.7"></i><h6>Files (<?= count($files) ?>)</h6></div>
                <div class="cd-card-body">
                    <?php foreach($files as $f):?>
                    <div class="cd-file">
                        <a href="<?= esc($f['fileurl']) ?>" target="_blank"><?= esc($f['filename']) ?></a>
                        <div class="cd-file-meta"><?= esc($f['uploaded_by_name'] ?? '') ?></div>
                    </div>
                    <?php endforeach;?>
                    <?php if(!$isClosed):?>
                    <div class="mt-2">
                        <input type="file" id="fileUpload" class="form-control form-control-sm" style="font-size:.78rem;border-radius:6px">
                        <button class="cd-btn mt-1" style="background:var(--bs-primary);color:#fff;font-size:.7rem;width:100%" id="uploadBtn"><i class="fas fa-upload"></i> Upload</button>
                    </div>
                    <?php endif;?>
                </div>
            </div>

            <!-- Internal Notes -->
            <?php if ($isOffice): ?>
            <div class="cd-card">
                <div class="cd-card-head" style="background:#d97706"><i class="fas fa-lock" style="opacity:.7"></i><h6>Internal Notes</h6></div>
                <div class="cd-card-body">
                    <?php foreach($notes as $n):?>
                    <div class="cd-note">
                        <div class="cd-note-head"><?= esc($n['added_by_name'] ?? '') ?> — <?= date('d M Y H:i', strtotime($n['added_on'])) ?></div>
                        <div class="cd-note-text"><?= esc($n['note']) ?></div>
                    </div>
                    <?php endforeach;?>
                    <textarea id="noteText" class="form-control form-control-sm" rows="2" style="font-size:.82rem;border-radius:6px" placeholder="Private note..."></textarea>
                    <button class="cd-btn mt-1" style="background:#d97706;color:#fff;font-size:.7rem;width:100%" id="addNoteBtn"><i class="fas fa-sticky-note"></i> Add Note</button>
                </div>
            </div>
            <?php endif;?>

            <!-- Activity Log -->
            <div class="cd-card">
                <div class="cd-card-head" style="background:#64748b"><i class="fas fa-history" style="opacity:.7"></i><h6>Activity Log</h6></div>
                <div class="cd-card-body" style="max-height:250px;overflow-y:auto">
                    <?php foreach($activity as $a):?>
                    <div style="font-size:.72rem;padding:4px 0;border-bottom:1px solid var(--bs-gray-100);color:var(--bs-secondary-color)">
                        <strong><?= esc($a['user_name'] ?? 'System') ?></strong> <?= esc($a['action']) ?>
                        <?php if(!empty($a['field_name'])):?> <code><?= esc($a['field_name']) ?></code><?php endif;?>
                        <span class="float-end"><?= date('d M H:i', strtotime($a['created_at'])) ?></span>
                    </div>
                    <?php endforeach;?>
                    <?php if(empty($activity)):?><div class="text-muted text-center" style="font-size:.78rem">No activity</div><?php endif;?>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<script>
$(function(){
    var tid = <?= (int)$t['id'] ?>;

    // Add feedback
    $('#addFeedbackBtn').on('click',function(){
        var remarks = $('#fbRemarks').val().trim();
        if(!remarks){$.alert('Feedback is required.');return;}
        var $b=$(this).prop('disabled',true);
        appAjax({url:'<?= site_url("complaint/feedback") ?>',
            data:{ticket_id:tid,remarks:remarks,status_id:$('#fbStatus').val(),is_internal:$('#fbInternal').is(':checked')?1:0,followup_date:$('#fbFollowup').val()},
            onSuccess:function(r){$b.prop('disabled',false);if(r.error==='No'){show_success_alert('Added',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}
        });
    });

    // Add note
    $('#addNoteBtn').on('click',function(){
        var note=$('#noteText').val().trim();
        if(!note){$.alert('Note is required.');return;}
        appAjax({url:'<?= site_url("complaint/note") ?>',data:{ticket_id:tid,note:note},
            onSuccess:function(r){if(r.error==='No'){show_success_alert('Added',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}
        });
    });

    // Upload file
    $('#uploadBtn').on('click',function(){
        var file=$('#fileUpload')[0].files[0];
        if(!file){$.alert('Select a file.');return;}
        var fd=new FormData();fd.append('ticket_id',tid);fd.append('file',file);fd.append(csrfName,csrfHash);
        $.ajax({url:'<?= site_url("complaint/upload-file") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
            success:function(r){csrfHash=r.csrf_token_value;if(r.error==='No'){show_success_alert('Uploaded',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}
        });
    });

    // Close
    $('#closeBtn').on('click',function(){
        $.confirm({title:'Close Ticket',content:'<textarea name="reason" class="form-control" rows="2" placeholder="Closing reason (optional)"></textarea>',
            buttons:{close:{text:'Close',btnClass:'btn-success',action:function(){
                appAjax({url:'<?= site_url("complaint/close") ?>',data:{ticket_id:tid,close_reason:this.$content.find('[name=reason]').val()},
                    onSuccess:function(r){if(r.error==='No'){show_success_alert('Closed',r.message);setTimeout(function(){location.reload();},600);}}});
            }},cancel:{}}
        });
    });

    // Reopen
    $('#reopenBtn').on('click',function(){
        $.confirm({title:'Reopen Ticket?',content:'Are you sure?',
            buttons:{reopen:{text:'Reopen',btnClass:'btn-warning',action:function(){
                appAjax({url:'<?= site_url("complaint/reopen") ?>',data:{ticket_id:tid},
                    onSuccess:function(r){if(r.error==='No'){show_success_alert('Reopened',r.message);setTimeout(function(){location.reload();},600);}}});
            }},cancel:{}}
        });
    });
});
</script>

<?= $this->endSection() ?>
