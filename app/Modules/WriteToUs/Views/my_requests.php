<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.wr-page{margin:0 auto;}
.wr-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.wr-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:8px;}
.wr-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.wr-task{padding:12px 16px;border-bottom:1px solid var(--bs-gray-100);transition:background .1s;cursor:pointer;}
.wr-task:hover{background:var(--bs-primary-bg-subtle);}
.wr-task:last-child{border-bottom:none;}
.wr-task-top{display:flex;justify-content:space-between;align-items:start;gap:8px;margin-bottom:4px;}
.wr-task-title{font-weight:700;font-size:.86rem;color:var(--bs-heading-color);}
.wr-task-desc{font-size:.76rem;color:var(--bs-secondary-color);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:6px;}
.wr-task-meta{display:flex;gap:8px;flex-wrap:wrap;font-size:.68rem;color:var(--bs-secondary-color);}
.wr-badge{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:50px;font-size:.64rem;font-weight:700;}
.wr-p-Critical{background:#fef2f2;color:#dc2626;}
.wr-p-High{background:#fee2e2;color:#991b1b;}
.wr-p-Medium{background:#fef3c7;color:#92400e;}
.wr-p-Low{background:#eff6ff;color:#1d4ed8;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="wr-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5><small class="text-muted">Your submitted requests</small></div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" style="border-radius:8px" id="newRequestBtn"><i class="fas fa-plus me-1"></i>New Request</button>
            <?php if (!empty($isAdmin)): ?>
            <a href="<?= site_url('write-to-us/board') ?>" class="btn btn-sm btn-outline-primary" style="border-radius:8px" data-bs-toggle="tooltip" title="Open kanban board to manage all requests"><i class="fas fa-columns me-1"></i>Task Board</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Request list -->
    <div class="wr-card">
        <div class="wr-card-head"><h6><i class="fas fa-list me-2" style="opacity:.7"></i>My Requests (<?= count($tasks) ?>)</h6></div>
        <?php if(empty($tasks)):?>
        <div class="text-center py-4"><i class="fas fa-inbox" style="font-size:2rem;opacity:.1;display:block;margin-bottom:6px"></i><div style="font-size:.84rem;font-weight:600">No requests yet</div></div>
        <?php else: foreach($tasks as $t): ?>
        <div class="wr-task" data-tid="<?= $t['id'] ?>">
            <div class="wr-task-top">
                <span class="wr-task-title"><?= esc($t['title']) ?></span>
                <div class="d-flex gap-1">
                    <span class="wr-badge wr-p-<?= esc($t['priority']) ?>"><?= esc($t['priority']) ?></span>
                    <span class="wr-badge" style="background:<?= esc($t['status_color'] ?? '#64748b') ?>20;color:<?= esc($t['status_color'] ?? '#64748b') ?>"><?= esc($t['status_name'] ?? '-') ?></span>
                </div>
            </div>
            <div class="wr-task-desc"><?= esc(mb_substr($t['description'] ?? '', 0, 120)) ?></div>
            <div class="wr-task-meta">
                <?php if(!empty($t['category_name'])):?><span><i class="<?= esc($t['category_icon'] ?? 'fas fa-tag') ?>" style="color:<?= esc($t['category_color'] ?? '#64748b') ?>"></i> <?= esc($t['category_name']) ?></span><?php endif;?>
                <span><i class="far fa-clock"></i> <?= date('d M Y H:i', strtotime($t['created_at'])) ?></span>
                <?php if((int)($t['reply_count'] ?? 0)):?><span><i class="fas fa-reply"></i> <?= (int)$t['reply_count'] ?> replies</span><?php endif;?>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>

</div>
</div>

<!-- Detail offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="taskDetailOC" style="width:500px">
    <div class="offcanvas-header" style="background:var(--bs-primary);color:#fff;padding:12px 16px">
        <h5 class="offcanvas-title fw-bold" style="font-size:.9rem" id="taskDetailTitle">Request Detail</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="taskDetailBody" style="padding:14px"></div>
</div>

<script>
$(function(){
    var categories = <?= json_encode($categories) ?>;

    // New request
    $('#newRequestBtn').on('click', function(){
        var catHtml = '<option value="">Select category</option>';
        categories.forEach(function(c){ catHtml += '<option value="'+c.id+'">'+escHtml(c.name)+'</option>'; });

        $.confirm({
            title:'Submit a Request',columnClass:'col-md-6 col-md-offset-3',
            content:'<div class="mb-2"><label class="form-label small fw-semibold">Title <span class="text-danger">*</span></label><input type="text" class="form-control form-control-sm wr-title" placeholder="Brief summary"></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Category</label><select class="form-select form-select-sm wr-cat">'+catHtml+'</select></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Priority</label><select class="form-select form-select-sm wr-priority"><option value="Medium">Medium</option><option value="Low">Low</option><option value="High">High</option><option value="Critical">Critical</option></select></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Description <span class="text-danger">*</span></label><textarea class="form-control form-control-sm wr-desc" rows="4" placeholder="Describe your request in detail..."></textarea></div>'+
                '<div class="mb-2"><label class="form-label small fw-semibold">Attachment</label><input type="file" class="form-control form-control-sm wr-file"></div>',
            buttons:{
                submit:{text:'<i class="fas fa-paper-plane me-1"></i>Submit',btnClass:'btn-primary',action:function(){
                    var jc=this,title=jc.$content.find('.wr-title').val().trim(),desc=jc.$content.find('.wr-desc').val().trim();
                    if(!title||!desc){alert('Title and description required.');return false;}
                    var fd=new FormData();
                    fd.append('title',title);fd.append('description',desc);
                    fd.append('priority',jc.$content.find('.wr-priority').val());
                    fd.append('category_id',jc.$content.find('.wr-cat').val());
                    var fileInput=jc.$content.find('.wr-file')[0];
                    if(fileInput&&fileInput.files[0])fd.append('attachment',fileInput.files[0]);
                    $.ajax({url:'<?= site_url("write-to-us/store") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
                        success:function(r){if(r.error==='No'){if(typeof show_success_alert==='function')show_success_alert('Submitted',r.message);setTimeout(function(){location.reload();},800);}else{alert(r.message);}}
                    });
                }},
                cancel:{text:'Cancel'}
            }
        });
    });

    // Click task → show detail in offcanvas
    $(document).on('click','.wr-task',function(){
        var tid=$(this).data('tid');
        $('#taskDetailBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Loading...</div>');
        var oc=bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('taskDetailOC'));
        oc.show();

        $.getJSON('<?= site_url("write-to-us/detail/") ?>'+tid, function(res){
            if(res.error!=='No'){$('#taskDetailBody').html('<div class="text-danger">Failed to load</div>');return;}
            var t=res.task, replies=res.replies, files=res.files;
            var html='<div style="margin-bottom:14px">';
            html+='<div style="font-weight:700;font-size:.92rem;color:var(--bs-heading-color);margin-bottom:4px">'+escHtml(t.title)+'</div>';
            html+='<div class="d-flex gap-1 flex-wrap mb-2"><span class="wr-badge wr-p-'+escHtml(t.priority)+'">'+escHtml(t.priority)+'</span>';
            html+='<span class="wr-badge" style="background:'+escHtml(t.status_color||'#64748b')+'20;color:'+escHtml(t.status_color||'#64748b')+'">'+escHtml(t.status_name||'-')+'</span>';
            if(t.category_name)html+='<span class="wr-badge" style="background:'+escHtml(t.category_color||'#64748b')+'20;color:'+escHtml(t.category_color||'#64748b')+'">'+escHtml(t.category_name)+'</span>';
            html+='</div>';
            html+='<div style="font-size:.82rem;color:var(--bs-body-color);white-space:pre-wrap;margin-bottom:10px">'+escHtml(t.description)+'</div>';
            html+='<div style="font-size:.7rem;color:var(--bs-secondary-color)"><i class="fas fa-user me-1"></i>'+escHtml(t.created_by_name||'')+'&nbsp;&nbsp;<i class="far fa-clock me-1"></i>'+escHtml(t.created_at||'')+'</div>';
            html+='</div>';

            // Files
            if(files&&files.length){
                html+='<div style="font-size:.76rem;font-weight:700;margin-bottom:4px">Attachments</div>';
                files.forEach(function(f){html+='<a href="'+escHtml(f.fileurl)+'" target="_blank" style="display:block;font-size:.78rem;color:var(--bs-primary);margin-bottom:3px"><i class="fas fa-paperclip me-1"></i>'+escHtml(f.filename)+'</a>';});
                html+='<hr style="border-color:var(--bs-gray-200);margin:10px 0">';
            }

            // Replies
            html+='<div style="font-size:.76rem;font-weight:700;margin-bottom:6px">Conversation ('+replies.length+')</div>';
            if(replies.length){
                replies.forEach(function(r){
                    html+='<div style="padding:8px 10px;background:var(--bs-gray-50);border-radius:6px;margin-bottom:6px;border-left:3px solid var(--bs-primary)">';
                    html+='<div style="font-size:.74rem;font-weight:600;color:var(--bs-heading-color)">'+escHtml(r.reply_by_name||'')+'<span style="font-size:.64rem;color:var(--bs-secondary-color);margin-left:6px">'+escHtml(r.reply_on||'')+'</span></div>';
                    html+='<div style="font-size:.82rem;color:var(--bs-body-color);margin-top:2px;white-space:pre-wrap">'+escHtml(r.reply)+'</div></div>';
                });
            } else {
                html+='<div style="font-size:.78rem;color:var(--bs-secondary-color)">No replies yet</div>';
            }

            // Reply form (if not closed)
            if(!parseInt(t.is_closed||0)){
                html+='<div style="margin-top:12px;padding:10px;background:var(--bs-gray-50);border-radius:8px">';
                html+='<textarea class="form-control form-control-sm oc-reply" rows="2" style="border-radius:6px;font-size:.82rem" placeholder="Add a reply..."></textarea>';
                html+='<button type="button" class="btn btn-sm btn-primary mt-2 oc-reply-btn" data-tid="'+tid+'" style="border-radius:6px"><i class="fas fa-reply me-1"></i>Reply</button>';
                html+='</div>';
            }

            $('#taskDetailTitle').text('#'+tid+' — '+t.title);
            $('#taskDetailBody').html(html);
        });
    });

    // Reply from offcanvas
    $(document).on('click','.oc-reply-btn',function(){
        var tid=$(this).data('tid'),reply=$('.oc-reply').val().trim();
        if(!reply){alert('Reply required.');return;}
        var $b=$(this).prop('disabled',true);
        $.ajax({url:'<?= site_url("write-to-us/reply") ?>',type:'POST',data:{task_id:tid,reply:reply},dataType:'json',
            success:function(r){$b.prop('disabled',false);if(r.error==='No'){$('.wr-task[data-tid="'+tid+'"]').trigger('click');}else alert(r.message);}
        });
    });
});
</script>

<?= $this->endSection() ?>
