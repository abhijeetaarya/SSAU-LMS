<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.ec-page{margin:0 auto;}
.ec-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.ec-card-head{padding:10px 16px;background:var(--bs-primary,#8c57ff);color:#fff;display:flex;align-items:center;gap:8px;}
.ec-card-head i{font-size:.82rem;opacity:.7;}
.ec-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.ec-card-body{padding:14px 16px;}
.ec-lbl{font-size:.72rem;font-weight:600;color:var(--bs-secondary-color,#667085);margin-bottom:3px;text-transform:uppercase;letter-spacing:.3px;}
.ec-input{border-radius:8px;font-size:.84rem;border-color:var(--bs-primary-border-subtle,#ddcdff);}
.ec-input:focus{border-color:var(--bs-primary,#8c57ff);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.08);}
.ec-lead{display:flex;align-items:center;gap:12px;padding:12px 16px;background:var(--bs-primary-bg-subtle,#ede4ff);border-radius:8px;}
.ec-lead-av{width:42px;height:42px;border-radius:10px;background:var(--bs-primary,#8c57ff);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.88rem;}
.ec-lead-name{font-weight:700;font-size:.9rem;color:var(--bs-heading-color);}
.ec-lead-meta{font-size:.74rem;color:var(--bs-secondary-color,#667085);}
.ec-att-list{display:flex;flex-direction:column;gap:4px;max-height:200px;overflow-y:auto;}
.ec-att-item{display:flex;align-items:center;gap:8px;padding:5px 10px;background:var(--bs-gray-100,#f8fafc);border-radius:6px;font-size:.8rem;}
.ec-att-item label{cursor:pointer;margin:0;flex:1;display:flex;align-items:center;gap:6px;}
.ec-tag{display:inline-block;padding:1px 6px;border-radius:4px;font-size:.6rem;font-weight:600;background:var(--bs-primary-bg-subtle,#ede4ff);color:var(--bs-primary,#8c57ff);}
.ec-actions{display:flex;gap:8px;justify-content:flex-end;align-items:center;flex-wrap:wrap;}
.ec-btn{padding:8px 20px;border-radius:8px;font-size:.82rem;font-weight:600;border:none;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:5px;}
.ec-btn:hover{transform:translateY(-1px);}
.ec-btn-send{background:var(--bs-primary,#8c57ff);color:#fff;}
.ec-btn-send:hover{box-shadow:0 4px 14px rgba(var(--bs-primary-rgb,140,87,255),.3);}
.ec-btn-cancel{background:var(--bs-gray-100,#f1f5f9);color:var(--bs-body-color);border:1px solid var(--bs-gray-300,#e5e7eb);}
.ec-channel{display:flex;gap:6px;}
.ec-channel label{display:flex;align-items:center;gap:4px;padding:5px 12px;border-radius:50px;border:1.5px solid var(--bs-gray-300,#e5e7eb);font-size:.76rem;font-weight:600;cursor:pointer;transition:all .15s;}
.ec-channel input{display:none;}
.ec-channel input:checked + span{color:var(--bs-primary,#8c57ff);}
.ec-channel label:has(input:checked){border-color:var(--bs-primary,#8c57ff);background:var(--bs-primary-bg-subtle,#ede4ff);}
.cke_chrome{border-radius:8px !important;border-color:var(--bs-primary-border-subtle,#ddcdff) !important;}
@media(max-width:575px){.ec-page{padding:0 4px;}.ec-card-body{padding:10px 12px;}.ec-actions{flex-direction:column;}.ec-btn{width:100%;justify-content:center;}}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="ec-page">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Send email to lead</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url("email/{$lead_id}/history") ?>" class="ec-btn ec-btn-cancel"><i class="fas fa-history"></i> History</a>
            <a href="<?= site_url("salesform/{$lead_id}") ?>" class="ec-btn ec-btn-cancel"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <!-- Lead Info -->
    <div class="ec-lead mb-3">
        <div class="ec-lead-av"><?= strtoupper(substr($lead['first_name'] ?? '', 0, 1) . substr($lead['last_name'] ?? '', 0, 1)) ?></div>
        <div>
            <div class="ec-lead-name"><?= esc($lead['customer_name'] ?? '') ?></div>
            <div class="ec-lead-meta">
                <?php if(!empty($lead['email'])):?><i class="fas fa-envelope me-1"></i><?= esc($lead['email']) ?> &nbsp;<?php endif;?>
                <?php if(!empty($lead['phone_no'])):?><i class="fas fa-phone-alt me-1"></i><?= esc($lead['phone_no']) ?><?php endif;?>
                <?php if(!empty($lead['sales_rep'])):?> &nbsp;<i class="fas fa-user-tie me-1"></i><?= esc($lead['sales_rep']) ?><?php endif;?>
            </div>
        </div>
    </div>

    <?php if (!empty($isRepo)): ?>
    <!-- Repository Link Info -->
    <div class="ec-card">
        <div class="ec-card-head" style="background:#0d9488"><i class="fas fa-share-alt"></i><h6>Document Repository Link</h6></div>
        <div class="ec-card-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <input type="text" class="form-control ec-input flex-grow-1" id="repoLinkInput" value="<?= esc($repoLink ?? '') ?>" readonly style="background:var(--bs-gray-100,#f8fafc)">
                <button type="button" class="ec-btn ec-btn-cancel" onclick="navigator.clipboard.writeText($('#repoLinkInput').val());show_success_alert('Copied','Link copied')"><i class="fas fa-copy"></i> Copy</button>
            </div>
            <div class="mt-2" style="font-size:.74rem;color:var(--bs-secondary-color)">
                <i class="fas fa-info-circle me-1"></i>This link gives the customer access to their shared documents. You can include it in your email using the placeholder <code>{leads.shareddocument_url}</code>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <form id="emailForm">
        <?= csrf_field() ?>
        <input type="hidden" name="lead_id" value="<?= $lead_id ?>">

        <!-- Template Selector -->
        <div class="ec-card">
            <div class="ec-card-head"><i class="fas fa-file-alt"></i><h6>Select Template</h6></div>
            <div class="ec-card-body">
                <select id="templateSelect" class="form-select ec-input">
                    <option value="">— Start from blank or choose a template —</option>
                    <?php
                    $currentSource = '';
                    foreach ($templates as $t):
                        $src = $t['_source'] ?? 'common';
                        if ($src !== $currentSource):
                            if ($currentSource !== '') echo '</optgroup>';
                            $currentSource = $src;
                            echo '<optgroup label="' . ($src === 'my' ? 'My Templates' : 'Common Templates') . '">';
                        endif;
                    ?>
                    <option value="<?= (int)$t['id'] ?>" <?= ((int)$t['id'] === ($preSelectTemplate ?? 0)) ? 'selected' : '' ?>><?= esc($t['name']) ?> (<?= esc($t['code']) ?>)</option>
                    <?php endforeach; if ($currentSource !== '') echo '</optgroup>'; ?>
                </select>
            </div>
        </div>

        <!-- Compose -->
        <div class="ec-card">
            <div class="ec-card-head"><i class="fas fa-pen"></i><h6>Compose</h6></div>
            <div class="ec-card-body">
                <div class="row g-2 mb-3">
                    <div class="col-12">
                        <label class="ec-lbl">To <span class="text-danger">*</span></label>
                        <input type="text" name="to" id="emailTo" class="form-control ec-input" value="<?= esc($lead['email'] ?? '') ?>" placeholder="email@example.com (comma separated for multiple)">
                    </div>
                    <div class="col-md-6">
                        <label class="ec-lbl">CC</label>
                        <input type="text" name="cc" id="emailCc" class="form-control ec-input" value="" placeholder="cc@example.com">
                    </div>
                    <div class="col-md-6">
                        <label class="ec-lbl">BCC</label>
                        <input type="text" name="bcc" id="emailBcc" class="form-control ec-input" value="" placeholder="bcc@example.com">
                    </div>
                </div>

                <?php if ($canSendAs && !empty($salesReps)): ?>
                <div class="mb-3">
                    <label class="ec-lbl">Send on Behalf of</label>
                    <select name="on_behalf_of" class="form-select ec-input" style="max-width:300px">
                        <option value="0">— Myself —</option>
                        <?php foreach ($salesReps as $rep): ?>
                        <option value="<?= (int)$rep['id'] ?>" <?= ((int)($lead['sales_rep_id'] ?? 0) === (int)$rep['id']) ? 'selected' : '' ?>><?= esc($rep['alias_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="ec-lbl">Subject <span class="text-danger">*</span></label>
                    <input type="text" name="subject" id="emailSubject" class="form-control ec-input" placeholder="Email subject">
                </div>

                <div class="mb-2">
                    <label class="ec-lbl">Body <span class="text-danger">*</span></label>
                    <textarea name="body_html" id="emailBody" style="min-height:300px"></textarea>
                </div>
            </div>
        </div>

        <!-- Attachments -->
        <div class="ec-card">
            <div class="ec-card-head"><i class="fas fa-paperclip"></i><h6>Attachments</h6></div>
            <div class="ec-card-body">
                <div class="row g-3">
                    <?php if (!empty($leadFiles)): ?>
                    <div class="col-md-6">
                        <div class="ec-lbl mb-2">Lead Documents</div>
                        <div class="ec-att-list">
                            <?php foreach ($leadFiles as $f): ?>
                            <div class="ec-att-item">
                                <label><input type="checkbox" name="lead_files[]" value="<?= (int)$f['id'] ?>" class="form-check-input" style="margin:0" <?= !empty($isRepo) ? 'checked' : '' ?>>
                                <span><?= esc($f['file_name'] ?? $f['document_name'] ?? 'File') ?></span></label>
                                <span class="ec-tag">Lead</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($productDocs)): ?>
                    <div class="col-md-6">
                        <div class="ec-lbl mb-2">Product Documents</div>
                        <div class="ec-att-list">
                            <?php foreach ($productDocs as $d): ?>
                            <div class="ec-att-item">
                                <label><input type="checkbox" name="product_docs[]" value="<?= (int)$d['id'] ?>" class="form-check-input" style="margin:0">
                                <span><?= esc($d['doc_type'] ?? 'Doc') ?> — <?= esc($d['product_label'] ?? '') ?></span></label>
                                <span class="ec-tag">Product</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-12" id="tplAttachWrap" style="display:none">
                        <div class="ec-lbl mb-2">Template Attachments</div>
                        <div class="ec-att-list" id="tplAttachList"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Send Bar -->
        <div class="ec-card">
            <div class="ec-card-body">
                <div class="ec-actions">
                    <div class="ec-channel">
                        <label><input type="radio" name="channel" value="email" checked><span><i class="fas fa-envelope me-1"></i>Email Only</span></label>
                        <label><input type="radio" name="channel" value="both"><span><i class="fas fa-sms me-1"></i>Email + SMS</span></label>
                    </div>
                    <div class="d-flex gap-2 ms-auto">
                        <a href="<?= site_url("salesform/{$lead_id}") ?>" class="ec-btn ec-btn-cancel">Cancel</a>
                        <button type="button" id="sendBtn" class="ec-btn ec-btn-send"><i class="fas fa-paper-plane"></i> Send Email</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>
</div>

<script src="<?= base_url('public/assets/vendor/ckeditor/ckeditor.js') ?>"></script>
<script>
$(function(){
    // CKEditor
    var editor;
    if(typeof CKEDITOR !== 'undefined'){
        editor = CKEDITOR.replace('emailBody', {
            height: 300,
            removePlugins: 'elementspath',
            resize_enabled: false,
            toolbar: [
                {name:'basic', items:['Bold','Italic','Underline','Strike','-','RemoveFormat']},
                {name:'para', items:['NumberedList','BulletedList','-','JustifyLeft','JustifyCenter','JustifyRight']},
                {name:'links', items:['Link','Unlink']},
                {name:'insert', items:['Image','Table','HorizontalRule']},
                {name:'styles', items:['Format','FontSize']},
                {name:'colors', items:['TextColor','BGColor']},
                {name:'tools', items:['Maximize','Source']}
            ]
        });
    }

    function getBody(){
        return editor ? editor.getData() : $('#emailBody').val();
    }
    function setBody(html){
        if(editor) editor.setData(html); else $('#emailBody').val(html);
    }

    // Auto-load pre-selected template (e.g. repository context)
    <?php if (!empty($preSelectTemplate)): ?>
    setTimeout(function(){ $('#templateSelect').trigger('change'); }, 500);
    <?php endif; ?>

    // Template selector
    $('#templateSelect').on('change', function(){
        var tid = $(this).val();
        if(!tid) return;
        $.ajax({
            url: '<?= site_url("email/load-template") ?>',
            type: 'POST',
            data: {template_id: tid, lead_id: <?= $lead_id ?>, [csrfName]: csrfHash},
            dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error === 'No'){
                    $('#emailSubject').val(res.subject);
                    setBody(res.body_html);
                    if(res.cc_emails) $('#emailCc').val(res.cc_emails);
                    if(res.bcc_emails) $('#emailBcc').val(res.bcc_emails);
                    // Template attachments
                    if(res.attachments && res.attachments.length){
                        var html = '';
                        res.attachments.forEach(function(a){
                            html += '<div class="ec-att-item"><label><input type="checkbox" name="tpl_attachments[]" value="'+a.id+'" class="form-check-input" style="margin:0" checked><span>'+escHtml(a.file_name)+'</span></label><span class="ec-tag">Template</span></div>';
                        });
                        $('#tplAttachList').html(html);
                        $('#tplAttachWrap').show();
                    } else {
                        $('#tplAttachWrap').hide();
                    }
                }
            }
        });
    });

    // Send
    $('#sendBtn').on('click', function(){
        var $btn = $(this);
        var to = $('#emailTo').val().trim();
        var subject = $('#emailSubject').val().trim();
        var body = getBody().trim();

        if(!to){$.alert('Please enter a recipient email.');return;}
        if(!subject){$.alert('Please enter a subject.');return;}
        if(!body){$.alert('Please enter email body.');return;}

        $.confirm({
            title: 'Send Email?',
            content: 'Send to: <strong>' + escHtml(to) + '</strong>',
            buttons: {
                send: {
                    text: '<i class="fas fa-paper-plane me-1"></i> Send',
                    btnClass: 'btn-primary',
                    action: function(){
                        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending...');
                        // Sync CKEditor
                        if(editor) editor.updateElement();
                        var fd = new FormData(document.getElementById('emailForm'));
                        fd.set('body_html', getBody());

                        $.ajax({
                            url: '<?= site_url("email/{$lead_id}/send") ?>',
                            type: 'POST',
                            data: fd,
                            processData: false,
                            contentType: false,
                            dataType: 'json',
                            success: function(res){
                                csrfHash = res.csrf_token_value;
                                $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Send Email');
                                if(res.error === 'No'){
                                    show_success_alert('Sent', res.message);
                                    setTimeout(function(){ window.location.href = '<?= site_url("salesform/{$lead_id}") ?>'; }, 1500);
                                } else {
                                    showAjaxError('Error', res.message);
                                }
                            },
                            error: function(){
                                $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Send Email');
                                showAjaxError('Error', 'Failed to send email.');
                            }
                        });
                    }
                },
                cancel: {text: 'Cancel'}
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
