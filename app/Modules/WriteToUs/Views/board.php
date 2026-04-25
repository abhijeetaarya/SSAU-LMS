<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.wb-page{margin:0 auto;}
.wb-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;}
.wb-kanban{display:flex;gap:10px;overflow-x:auto;padding:4px 0 16px;min-height:calc(100vh - 220px);-webkit-overflow-scrolling:touch;scrollbar-width:thin;}
.wb-col{flex:0 0 280px;min-width:280px;border-radius:12px;display:flex;flex-direction:column;background:var(--bs-card-bg,#fff);border:1px solid var(--bs-gray-200);box-shadow:0 2px 6px rgba(0,0,0,.03);max-height:calc(100vh - 230px);}
.wb-col-head{padding:0;position:sticky;top:0;z-index:1;}
.wb-col-bar{height:4px;border-radius:12px 12px 0 0;}
.wb-col-info{padding:10px 12px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--bs-gray-100);}
.wb-col-title{font-weight:700;font-size:.82rem;color:var(--bs-heading-color);}
.wb-col-count{font-size:.66rem;padding:2px 10px;border-radius:50px;font-weight:800;color:#fff;min-width:22px;text-align:center;}
.wb-col-body{flex:1;overflow-y:auto;padding:8px;scrollbar-width:thin;}

/* Cards */
.wb-card{background:var(--bs-card-bg,#fff);border:1px solid var(--bs-gray-200);border-radius:8px;padding:10px;margin-bottom:6px;cursor:<?= !empty($isAdmin) ? 'grab' : 'pointer' ?>;transition:all .2s;position:relative;overflow:hidden;}
.wb-card:hover{border-color:var(--bs-primary);box-shadow:0 4px 14px rgba(var(--bs-primary-rgb),.08);}
.wb-card-bar{position:absolute;left:0;top:0;bottom:0;width:3px;}
.wb-card-title{font-weight:700;font-size:.8rem;color:var(--bs-heading-color);margin-bottom:3px;padding-left:6px;}
.wb-card-desc{font-size:.72rem;color:var(--bs-secondary-color);padding-left:6px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:6px;}
.wb-card-tags{display:flex;gap:3px;flex-wrap:wrap;padding-left:6px;margin-bottom:6px;}
.wb-card-footer{display:flex;justify-content:space-between;align-items:center;padding:6px 6px 0;border-top:1px solid var(--bs-gray-100);font-size:.66rem;color:var(--bs-secondary-color);}
.wb-card-overlay{position:absolute;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(2px);display:flex;align-items:center;justify-content:center;gap:5px;opacity:0;transition:opacity .2s;z-index:2;border-radius:8px;}
.wb-card:hover .wb-card-overlay{opacity:1;}
.wb-act{width:30px;height:30px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:.68rem;border:none;cursor:pointer;color:#fff;box-shadow:0 2px 6px rgba(0,0,0,.2);transition:all .15s;}
.wb-act:hover{transform:scale(1.1);color:#fff;}
.wb-badge{display:inline-flex;align-items:center;gap:2px;padding:2px 6px;border-radius:4px;font-size:.6rem;font-weight:700;}
.wb-p-Critical{background:#fef2f2;color:#dc2626;}
.wb-p-High{background:#fee2e2;color:#991b1b;}
.wb-p-Medium{background:#fef3c7;color:#92400e;}
.wb-p-Low{background:#eff6ff;color:#1d4ed8;}

/* Drag states */
.wb-card.sortable-ghost{opacity:.3;border:2px dashed var(--bs-primary);}
.wb-card.sortable-drag{box-shadow:0 10px 28px rgba(0,0,0,.15);transform:rotate(2deg);z-index:999;}
.wb-card.sortable-chosen{cursor:grabbing;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="wb-page">

    <div class="wb-head">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted"><?= !empty($isAdmin) ? 'Drag cards to update status — all requests' : 'Your submitted requests' ?></small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" style="border-radius:8px" id="boardNewBtn" data-bs-toggle="tooltip" title="Create a new request"><i class="fas fa-plus me-1"></i>New Request</button>
            <?php if (!empty($isAdmin)): ?>
            <a href="<?= site_url('write-to-us/settings') ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px" data-bs-toggle="tooltip" title="Manage labels & categories"><i class="fas fa-cog"></i></a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kanban -->
    <div class="wb-kanban">
        <?php
        $pColors = ['Critical'=>'#dc2626','High'=>'#991b1b','Medium'=>'#92400e','Low'=>'#1d4ed8'];
        foreach ($boardData as $col):
            $lbl = $col['label'];
            $tasks = $col['tasks'];
        ?>
        <div class="wb-col">
            <div class="wb-col-head">
                <div class="wb-col-bar" style="background:<?= esc($lbl['color']) ?>"></div>
                <div class="wb-col-info">
                    <div class="wb-col-title"><?= esc($lbl['label_name']) ?></div>
                    <span class="wb-col-count" style="background:<?= esc($lbl['color']) ?>"><?= $col['count'] ?></span>
                </div>
            </div>
            <div class="wb-col-body" data-status="<?= $lbl['id'] ?>">
                <?php if(empty($tasks)):?>
                <div class="text-center text-muted py-3" style="font-size:.74rem"><i class="fas fa-inbox" style="opacity:.2;display:block;font-size:1rem;margin-bottom:4px"></i>Empty</div>
                <?php else: foreach($tasks as $t):
                    $pColor = $pColors[$t['priority']] ?? '#64748b';
                ?>
                <div class="wb-card" data-id="<?= $t['id'] ?>">
                    <div class="wb-card-bar" style="background:<?= $pColor ?>"></div>
                    <div class="wb-card-overlay">
                        <button type="button" class="wb-act wb-detail-btn" style="background:var(--bs-primary)" data-tid="<?= $t['id'] ?>" data-bs-toggle="tooltip" title="View detail & reply"><i class="fas fa-comments"></i></button>
                        <button type="button" class="wb-act wb-reply-btn" style="background:#3b82f6" data-tid="<?= $t['id'] ?>" data-bs-toggle="tooltip" title="Quick reply"><i class="fas fa-reply"></i></button>
                    </div>
                    <div class="wb-card-title"><?= esc($t['title']) ?></div>
                    <div class="wb-card-desc"><?= esc(mb_substr($t['description'] ?? '', 0, 80)) ?></div>
                    <div class="wb-card-tags">
                        <span class="wb-badge wb-p-<?= esc($t['priority']) ?>"><?= esc($t['priority']) ?></span>
                        <?php if(!empty($t['category_name'])):?><span class="wb-badge" style="background:<?= esc($t['category_color'] ?? '#64748b') ?>20;color:<?= esc($t['category_color'] ?? '#64748b') ?>"><?= esc($t['category_name']) ?></span><?php endif;?>
                        <?php if((int)($t['reply_count']??0)):?><span class="wb-badge" style="background:var(--bs-gray-100);color:var(--bs-secondary-color)"><i class="fas fa-reply" style="font-size:.5rem"></i> <?= (int)$t['reply_count'] ?></span><?php endif;?>
                    </div>
                    <div class="wb-card-footer">
                        <span><i class="fas fa-user me-1"></i><?= esc($t['created_by_name'] ?? '') ?></span>
                        <span><i class="far fa-clock me-1"></i><?= date('d M', strtotime($t['created_at'])) ?></span>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>
</div>

<!-- Detail offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="taskOC" style="width:500px">
    <div class="offcanvas-header" style="background:var(--bs-primary);color:#fff;padding:12px 16px">
        <h5 class="offcanvas-title fw-bold" style="font-size:.9rem" id="taskOCTitle">Request Detail</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="taskOCBody" style="padding:14px"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
$(function(){
    // Init tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el){new bootstrap.Tooltip(el,{trigger:'hover',delay:{show:300,hide:0}});});

    var isAdmin = <?= !empty($isAdmin) ? 'true' : 'false' ?>;

    // ── Drag & Drop (admin only) ──
    document.querySelectorAll('.wb-col-body').forEach(function(col){
        new Sortable(col,{
            group:'wb-tasks',animation:200,ghostClass:'sortable-ghost',dragClass:'sortable-drag',chosenClass:'sortable-chosen',
            filter:'.wb-act',preventOnFilter:false,
            disabled: !isAdmin,
            onEnd:function(evt){
                var tid=$(evt.item).data('id'), newStatus=$(evt.to).data('status'), pos=evt.newIndex;
                if(!tid||!newStatus)return;
                updateCounts();
                $.ajax({url:'<?= site_url("write-to-us/move") ?>',type:'POST',data:{task_id:tid,status:newStatus,position:pos},dataType:'json',
                    success:function(r){if(r.error==='No'){showToast('Status updated','success');}else{showToast(r.message,'error');setTimeout(function(){location.reload();},1000);}}
                });
            }
        });
    });

    function updateCounts(){
        document.querySelectorAll('.wb-col').forEach(function(col){
            col.querySelector('.wb-col-count').textContent=col.querySelectorAll('.wb-card').length;
        });
    }
    function showToast(m,t){if(t==='success'&&typeof show_success_alert==='function')show_success_alert('Done',m);else if(typeof showAjaxError==='function')showAjaxError('Error',m);else alert(m);}

    // ── Detail offcanvas ──
    function loadDetail(tid){
        $('#taskOCBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>');
        var oc=bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('taskOC'));oc.show();
        $.getJSON('<?= site_url("write-to-us/detail/") ?>'+tid,function(res){
            if(res.error!=='No')return;
            var t=res.task,replies=res.replies,files=res.files;
            var h='<div style="margin-bottom:12px"><div style="font-weight:700;font-size:.92rem;color:var(--bs-heading-color);margin-bottom:6px">'+escHtml(t.title)+'</div>';
            h+='<div class="d-flex gap-1 flex-wrap mb-2"><span class="wb-badge wb-p-'+escHtml(t.priority)+'">'+escHtml(t.priority)+'</span>';
            h+='<span class="wb-badge" style="background:'+escHtml(t.status_color||'#64748b')+'20;color:'+escHtml(t.status_color||'#64748b')+'">'+escHtml(t.status_name||'')+'</span>';
            if(t.category_name)h+='<span class="wb-badge" style="background:'+escHtml(t.category_color||'#64748b')+'20;color:'+escHtml(t.category_color||'#64748b')+'">'+escHtml(t.category_name)+'</span>';
            h+='</div><div style="font-size:.82rem;white-space:pre-wrap;margin-bottom:8px">'+escHtml(t.description)+'</div>';
            h+='<div style="font-size:.7rem;color:var(--bs-secondary-color)"><i class="fas fa-user me-1"></i>'+escHtml(t.created_by_name||'')+'&nbsp;<i class="far fa-clock me-1"></i>'+escHtml(t.created_at||'')+'</div></div>';
            // Files
            if(files&&files.length){
                h+='<div style="font-size:.76rem;font-weight:700;margin-bottom:4px">Attachments</div>';
                files.forEach(function(f){h+='<a href="'+escHtml(f.fileurl)+'" target="_blank" style="display:flex;align-items:center;gap:4px;font-size:.78rem;color:var(--bs-primary);margin-bottom:3px;text-decoration:none;padding:4px 8px;background:var(--bs-gray-50);border-radius:6px"><i class="fas fa-paperclip"></i>'+escHtml(f.filename)+'</a>';});
                h+='<hr style="margin:8px 0">';
            }
            // Replies
            h+='<div style="font-size:.76rem;font-weight:700;margin-bottom:6px">Conversation ('+replies.length+')</div>';
            if(!replies.length) h+='<div style="font-size:.78rem;color:var(--bs-secondary-color)">No replies yet</div>';
            replies.forEach(function(r){h+='<div style="padding:8px 10px;background:var(--bs-gray-50);border-radius:6px;margin-bottom:5px;border-left:3px solid var(--bs-primary)"><div style="font-size:.74rem;font-weight:600">'+escHtml(r.reply_by_name||'')+'<span style="font-size:.62rem;color:var(--bs-secondary-color);margin-left:4px">'+escHtml(r.reply_on||'')+'</span></div><div style="font-size:.82rem;margin-top:2px;white-space:pre-wrap">'+escHtml(r.reply)+'</div></div>';});
            // Reply form with file upload
            if(!parseInt(t.is_closed||0)){
                h+='<div style="margin-top:10px;padding:10px;background:var(--bs-gray-50);border-radius:8px">';
                h+='<textarea class="form-control form-control-sm oc-reply" rows="2" style="border-radius:6px;font-size:.82rem" placeholder="Type your reply..."></textarea>';
                h+='<div class="d-flex gap-2 mt-2 align-items-center">';
                h+='<input type="file" class="form-control form-control-sm oc-reply-file" style="font-size:.74rem;border-radius:6px;max-width:200px">';
                h+='<button type="button" class="btn btn-sm btn-primary oc-reply-send" data-tid="'+tid+'" style="border-radius:6px"><i class="fas fa-reply me-1"></i>Reply</button>';
                h+='</div></div>';
            }
            $('#taskOCTitle').text('#'+tid+' — '+t.title);$('#taskOCBody').html(h);
        });
    }

    $(document).on('click','.wb-detail-btn',function(e){e.preventDefault();e.stopPropagation();loadDetail($(this).data('tid'));});

    // Quick reply with file upload
    $(document).on('click','.wb-reply-btn',function(e){
        e.preventDefault();e.stopPropagation();var tid=$(this).data('tid');
        $.confirm({title:'Reply',columnClass:'col-md-5 col-md-offset-3',
            content:'<div class="mb-2"><textarea class="form-control qr-text" rows="3" placeholder="Your reply..."></textarea></div>'+
                    '<div><label class="form-label small">Attachment (optional)</label><input type="file" class="form-control form-control-sm qr-file"></div>',
            buttons:{send:{text:'<i class="fas fa-reply me-1"></i>Send',btnClass:'btn-primary',action:function(){
                var jc=this,r=jc.$content.find('.qr-text').val().trim();if(!r){alert('Reply required.');return false;}
                var fd=new FormData();fd.append('task_id',tid);fd.append('reply',r);
                var fi=jc.$content.find('.qr-file')[0];
                if(fi&&fi.files[0])fd.append('file',fi.files[0]);
                // Send reply
                $.ajax({url:'<?= site_url("write-to-us/reply") ?>',type:'POST',data:{task_id:tid,reply:r},dataType:'json',
                    success:function(res){
                        if(res.error==='No'){
                            showToast('Reply sent','success');
                            // Upload file if present
                            if(fi&&fi.files[0]){
                                var fd2=new FormData();fd2.append('task_id',tid);fd2.append('file',fi.files[0]);
                                $.ajax({url:'<?= site_url("write-to-us/upload") ?>',type:'POST',data:fd2,processData:false,contentType:false,dataType:'json'});
                            }
                        } else alert(res.message);
                    }
                });
            }},cancel:{}}
        });
    });

    // Reply from offcanvas with file upload
    $(document).on('click','.oc-reply-send',function(){
        var tid=$(this).data('tid'),r=$('.oc-reply').val().trim();if(!r){alert('Reply required.');return;}
        var $b=$(this).prop('disabled',true);
        var fileInput=$('.oc-reply-file')[0];

        $.ajax({url:'<?= site_url("write-to-us/reply") ?>',type:'POST',data:{task_id:tid,reply:r},dataType:'json',
            success:function(res){
                $b.prop('disabled',false);
                if(res.error==='No'){
                    // Upload file if present
                    if(fileInput&&fileInput.files[0]){
                        var fd=new FormData();fd.append('task_id',tid);fd.append('file',fileInput.files[0]);
                        $.ajax({url:'<?= site_url("write-to-us/upload") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
                            success:function(){loadDetail(tid);}});
                    } else {
                        loadDetail(tid);
                    }
                } else alert(res.message);
            }
        });
    });

    // ── New Request from board ──
    var categories = <?= json_encode($categories) ?>;
    $('#boardNewBtn').on('click', function(){
        var catHtml = '<option value="">Select category</option>';
        categories.forEach(function(c){ catHtml += '<option value="'+c.id+'">'+escHtml(c.name)+'</option>'; });

        $.confirm({
            title:'Create Request',columnClass:'col-md-6 col-md-offset-3',
            content:'<div class="mb-2"><label class="form-label small fw-semibold">Title <span class="text-danger">*</span></label><input type="text" class="form-control form-control-sm wr-title" placeholder="Brief summary"></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Category</label><select class="form-select form-select-sm wr-cat">'+catHtml+'</select></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Priority</label><select class="form-select form-select-sm wr-priority"><option value="Medium">Medium</option><option value="Low">Low</option><option value="High">High</option><option value="Critical">Critical</option></select></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Description <span class="text-danger">*</span></label><textarea class="form-control form-control-sm wr-desc" rows="4" placeholder="Describe in detail..."></textarea></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Attachment</label><input type="file" class="form-control form-control-sm wr-file"></div>',
            buttons:{
                submit:{text:'<i class="fas fa-paper-plane me-1"></i>Submit',btnClass:'btn-primary',action:function(){
                    var jc=this,title=jc.$content.find('.wr-title').val().trim(),desc=jc.$content.find('.wr-desc').val().trim();
                    if(!title||!desc){alert('Title and description required.');return false;}
                    var fd=new FormData();
                    fd.append('title',title);fd.append('description',desc);
                    fd.append('priority',jc.$content.find('.wr-priority').val());
                    fd.append('category_id',jc.$content.find('.wr-cat').val());
                    var fi=jc.$content.find('.wr-file')[0];
                    if(fi&&fi.files[0])fd.append('attachment',fi.files[0]);
                    $.ajax({url:'<?= site_url("write-to-us/store") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
                        success:function(r){if(r.error==='No'){showToast('Request created','success');setTimeout(function(){location.reload();},800);}else alert(r.message);}
                    });
                }},
                cancel:{text:'Cancel'}
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
