<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.ad-page{margin:0 auto;}
.ad-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.ad-card-head{padding:10px 16px;background:var(--bs-primary,#8c57ff);color:#fff;display:flex;align-items:center;gap:8px;}
.ad-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.ad-lead{display:flex;align-items:center;gap:12px;padding:12px 16px;background:var(--bs-primary-bg-subtle,#ede4ff);border-radius:8px;margin-bottom:14px;}
.ad-lead-av{width:42px;height:42px;border-radius:10px;background:var(--bs-primary,#8c57ff);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.88rem;}
.ad-lead-name{font-weight:700;font-size:.9rem;color:var(--bs-heading-color);}
.ad-lead-meta{font-size:.74rem;color:var(--bs-secondary-color,#667085);}

/* Thread */
.ad-thread{padding:0 16px 16px;}
.ad-attn{margin-bottom:16px;}
.ad-attn-head{display:flex;gap:10px;align-items:flex-start;padding:12px;background:var(--bs-gray-100,#f8fafc);border-radius:10px;border-left:4px solid #ef4444;}
.ad-attn-head.closed{border-left-color:#94a3b8;opacity:.7;}
.ad-attn-av{width:36px;height:36px;border-radius:50%;background:#ef4444;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;flex-shrink:0;}
.ad-attn-title{font-weight:700;font-size:.86rem;color:var(--bs-heading-color);}
.ad-attn-desc{font-size:.82rem;color:var(--bs-body-color);margin-top:4px;white-space:pre-wrap;}
.ad-attn-meta{font-size:.68rem;color:var(--bs-secondary-color);margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;}
.ad-attn-actions{display:flex;gap:4px;margin-top:8px;}
.ad-btn{padding:4px 12px;border-radius:7px;font-size:.72rem;font-weight:600;border:none;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:4px;}
.ad-btn:hover{transform:translateY(-1px);}
.ad-btn-reply{background:var(--bs-primary,#8c57ff);color:#fff;}
.ad-btn-close{background:#10b981;color:#fff;}
.ad-btn-reopen{background:#f59e0b;color:#fff;}

/* Replies */
.ad-reply{margin-left:46px;margin-top:8px;padding:10px 12px;background:var(--bs-info-bg-subtle,#e0f2fe);border-radius:8px;border-left:3px solid var(--bs-info,#16b1ff);}
.ad-reply-name{font-weight:600;font-size:.8rem;color:var(--bs-heading-color);}
.ad-reply-text{font-size:.82rem;color:var(--bs-body-color);margin-top:3px;white-space:pre-wrap;}
.ad-reply-meta{font-size:.66rem;color:var(--bs-secondary-color);margin-top:3px;}
.ad-reply-att{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:6px;background:var(--bs-primary-bg-subtle,#ede4ff);color:var(--bs-primary,#8c57ff);font-size:.7rem;font-weight:600;text-decoration:none;margin-top:4px;}
.ad-reply-att:hover{opacity:.8;}

/* Closed banner */
.ad-closed-bar{margin-left:46px;margin-top:8px;padding:8px 12px;background:#fef2f2;border-radius:8px;font-size:.78rem;color:#991b1b;display:flex;align-items:center;gap:6px;}

/* New attention form */
.ad-new-form{padding:12px 16px;border-top:1px solid var(--bs-gray-200,#e5e7eb);background:var(--bs-gray-50,#f9fafb);}
.ad-new-form textarea,.ad-new-form input{border-radius:8px;font-size:.84rem;border-color:var(--bs-primary-border-subtle,#ddcdff);}
.ad-new-form textarea:focus,.ad-new-form input:focus{border-color:var(--bs-primary,#8c57ff);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.08);}

@media(max-width:575px){.ad-reply{margin-left:20px;}.ad-closed-bar{margin-left:20px;}.ad-attn-head{flex-wrap:wrap;}}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="ad-page">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Conversation thread</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('attention') ?>" class="ad-btn" style="background:var(--bs-gray-100,#f1f5f9);color:var(--bs-body-color);border:1px solid var(--bs-gray-300,#e5e7eb)"><i class="fas fa-list"></i> All</a>
            <a href="<?= site_url("salesform/{$lead_id}") ?>" class="ad-btn" style="background:var(--bs-gray-100,#f1f5f9);color:var(--bs-body-color);border:1px solid var(--bs-gray-300,#e5e7eb)"><i class="fas fa-arrow-left"></i> Salesform</a>
        </div>
    </div>

    <!-- Lead Info -->
    <?php $initials = strtoupper(substr($lead['first_name'] ?? '', 0, 1) . substr($lead['last_name'] ?? '', 0, 1)); ?>
    <div class="ad-lead">
        <div class="ad-lead-av"><?= $initials ?></div>
        <div>
            <div class="ad-lead-name"><?= esc(trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''))) ?></div>
            <div class="ad-lead-meta">
                <?php if(!empty($lead['email'])):?><i class="fas fa-envelope me-1"></i><?= esc($lead['email']) ?> &nbsp;<?php endif;?>
                <?php if(!empty($lead['phone_no'])):?><i class="fas fa-phone-alt me-1"></i><?= esc($lead['phone_no']) ?> &nbsp;<?php endif;?>
                <?php if(!empty($lead['sales_rep'])):?><i class="fas fa-user-tie me-1"></i><?= esc($lead['sales_rep']) ?><?php endif;?>
            </div>
        </div>
    </div>

    <!-- Create New (office only) -->
    <?php if ($isOffice): ?>
    <div class="ad-card">
        <div class="ad-card-head"><i class="fas fa-plus" style="opacity:.7"></i><h6>New Attention Request</h6></div>
        <div class="ad-new-form">
            <div class="mb-2">
                <input type="text" id="newTitle" class="form-control form-control-sm" placeholder="Subject — What do you need from the sales rep?">
            </div>
            <div class="mb-2">
                <textarea id="newDesc" class="form-control form-control-sm" rows="2" placeholder="Describe what information you need..."></textarea>
            </div>
            <button class="ad-btn ad-btn-reply" id="createAttnBtn"><i class="fas fa-paper-plane"></i> Send Request</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Thread -->
    <div class="ad-card">
        <div class="ad-card-head"><i class="fas fa-comments" style="opacity:.7"></i><h6>Conversation (<?= count($attentions) ?>)</h6></div>
        <?php if (empty($attentions)): ?>
        <div class="text-center py-4">
            <i class="fas fa-comments" style="font-size:1.8rem;opacity:.12;display:block;margin-bottom:6px"></i>
            <div style="font-size:.84rem;font-weight:600;color:var(--bs-heading-color)">No attention requests yet</div>
        </div>
        <?php else: ?>
        <div class="ad-thread mt-3">
            <?php foreach ($attentions as $a):
                $isOpen = (int)($a['is_active'] ?? 0) === 1;
                $creatorInitial = strtoupper(substr($a['added_by_name'] ?? '', 0, 1));
            ?>
            <div class="ad-attn">
                <div class="ad-attn-head <?= $isOpen ? '' : 'closed' ?>">
                    <div class="ad-attn-av" style="<?= $isOpen ? '' : 'background:#94a3b8' ?>"><?= $creatorInitial ?></div>
                    <div style="flex:1;min-width:0">
                        <div class="ad-attn-title"><?= esc($a['title'] ?? '') ?></div>
                        <div class="ad-attn-desc"><?= esc($a['description'] ?? '') ?></div>
                        <div class="ad-attn-meta">
                            <span><i class="fas fa-user-edit me-1"></i><?= esc($a['added_by_name'] ?? '') ?></span>
                            <span><i class="far fa-clock me-1"></i><?= !empty($a['added_on']) ? date('d M Y, h:i A', strtotime($a['added_on'])) : '' ?></span>
                            <span class="at-badge <?= $isOpen ? 'at-badge-open' : 'at-badge-closed' ?>" style="display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:6px;font-size:.64rem;font-weight:600;<?= $isOpen ? 'background:#fef2f2;color:#dc2626' : 'background:#f1f5f9;color:#64748b' ?>"><?= $isOpen ? 'Open' : 'Closed' ?></span>
                        </div>
                        <?php if ($isOpen): ?>
                        <div class="ad-attn-actions">
                            <button class="ad-btn ad-btn-reply reply-btn" data-id="<?= $a['id'] ?>"><i class="fas fa-reply"></i> Reply</button>
                            <?php if ($isOffice): ?>
                            <button class="ad-btn ad-btn-close close-btn" data-id="<?= $a['id'] ?>"><i class="fas fa-check"></i> Close</button>
                            <?php endif; ?>
                        </div>
                        <?php elseif ($isOffice): ?>
                        <div class="ad-attn-actions">
                            <button class="ad-btn ad-btn-reopen reopen-btn" data-id="<?= $a['id'] ?>"><i class="fas fa-redo"></i> Reopen</button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Replies -->
                <?php foreach (($a['replies'] ?? []) as $r): ?>
                <div class="ad-reply">
                    <div class="ad-reply-name"><?= esc($r['reply_by_name'] ?? '') ?></div>
                    <div class="ad-reply-text"><?= esc($r['reply'] ?? '') ?></div>
                    <div class="ad-reply-meta"><i class="far fa-clock me-1"></i><?= !empty($r['reply_on']) ? date('d M Y, h:i A', strtotime($r['reply_on'])) : '' ?></div>
                    <?php if (!empty($r['attachment_url'])): ?>
                    <a href="<?= esc($r['attachment_url']) ?>" target="_blank" class="ad-reply-att"><i class="fas fa-paperclip"></i> <?= esc($r['attachment_name'] ?? 'Attachment') ?></a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <!-- Closed banner -->
                <?php if (!$isOpen && !empty($a['closing_date'])): ?>
                <div class="ad-closed-bar">
                    <i class="fas fa-lock"></i>
                    Closed on <?= date('d M Y, h:i A', strtotime($a['closing_date'])) ?>
                    <?php if (!empty($a['close_reason'])): ?> — <?= esc($a['close_reason']) ?><?php endif; ?>
                    <?php if (!empty($a['reopened_at'])): ?><span class="ms-2" style="color:#b45309"><i class="fas fa-redo me-1"></i>Reopened <?= date('d M Y', strtotime($a['reopened_at'])) ?></span><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>
</div>

<script>
$(function(){
    var leadId = <?= $lead_id ?>;

    // Create
    $('#createAttnBtn').on('click', function(){
        var title = $('#newTitle').val().trim();
        var desc  = $('#newDesc').val().trim();
        if(!title || !desc){$.alert('Subject and description are required.');return;}
        var $btn = $(this).prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending...');
        appAjax({url:'<?= site_url("attention/create") ?>',data:{lead_id:leadId,title:title,description:desc},
            onSuccess:function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-paper-plane"></i> Send Request');
                if(r.error==='No'){show_success_alert('Sent',r.message);setTimeout(function(){location.reload();},800);}
                else showAjaxError('Error',r.message);
            }
        });
    });

    // Reply
    $(document).on('click','.reply-btn',function(){
        var aid = $(this).data('id');
        $.confirm({
            title:'Reply',columnClass:'col-md-6 col-md-offset-3',
            content:'<form><div class="mb-2"><textarea name="reply" class="form-control" rows="3" placeholder="Your reply..."></textarea></div><div><label class="form-label small">Attachment (optional)</label><input type="file" name="attachment" class="form-control form-control-sm"></div></form>',
            buttons:{
                send:{text:'<i class="fas fa-reply me-1"></i>Send Reply',btnClass:'btn-primary',
                    action:function(){
                        var reply = this.$content.find('[name="reply"]').val().trim();
                        if(!reply){$.alert('Reply is required.');return false;}
                        var fd = new FormData();
                        fd.append('attention_id',aid);fd.append('reply',reply);
                        fd.append(csrfName,csrfHash);
                        var fileInput = this.$content.find('[name="attachment"]')[0];
                        if(fileInput && fileInput.files[0]) fd.append('attachment',fileInput.files[0]);
                        $.ajax({url:'<?= site_url("attention/reply") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
                            success:function(r){csrfHash=r.csrf_token_value;if(r.error==='No'){show_success_alert('Done',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}
                        });
                    }
                },
                cancel:{text:'Cancel'}
            }
        });
    });

    // Close
    $(document).on('click','.close-btn',function(){
        var aid = $(this).data('id');
        $.confirm({
            title:'Close Attention',columnClass:'col-md-6 col-md-offset-3',
            content:'<form><div class="mb-2"><textarea name="reason" class="form-control" rows="2" placeholder="Closing reason (optional)"></textarea></div></form>',
            buttons:{
                close:{text:'<i class="fas fa-check me-1"></i>Close',btnClass:'btn-success',
                    action:function(){
                        var reason = this.$content.find('[name="reason"]').val().trim();
                        appAjax({url:'<?= site_url("attention/close") ?>',data:{attention_id:aid,close_reason:reason},
                            onSuccess:function(r){if(r.error==='No'){show_success_alert('Closed',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}
                        });
                    }
                },
                cancel:{text:'Cancel'}
            }
        });
    });

    // Reopen
    $(document).on('click','.reopen-btn',function(){
        var aid = $(this).data('id');
        $.confirm({
            title:'Reopen Attention?',content:'Are you sure you want to reopen this attention request?',
            buttons:{
                reopen:{text:'<i class="fas fa-redo me-1"></i>Reopen',btnClass:'btn-warning',
                    action:function(){
                        appAjax({url:'<?= site_url("attention/reopen") ?>',data:{attention_id:aid},
                            onSuccess:function(r){if(r.error==='No'){show_success_alert('Reopened',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}
                        });
                    }
                },
                cancel:{text:'Cancel'}
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
