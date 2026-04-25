<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $q = $arLeadInfo ?? []; $docs = $arDocuments ?? []; ?>

<style>
.sq-page { max-width:900px; margin:0 auto; }
.sq-card { border:1px solid #e5e7eb; border-radius:10px; background:#fff; overflow:hidden; margin-bottom:16px; }
.sq-card-head { padding:12px 20px; background:#f8fafc; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; }
.sq-card-head h6 { font-size:.85rem; font-weight:700; margin:0; color:#0f172a; }
.sq-card-body { padding:16px 20px; }
.sq-label { font-size:.75rem; font-weight:600; color:#475467; margin-bottom:4px; display:block; }
.sq-val { font-size:.82rem; color:#0f172a; font-weight:500; }
.sq-muted { font-size:.78rem; color:#94a3b8; }
.sq-input { border-radius:8px; font-size:.85rem; border:1px solid #d0d5dd; transition:border-color .15s; }
.sq-input:focus { border-color:#696cff; box-shadow:0 0 0 3px rgba(105,108,255,.1); }
.sq-info-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; }
.sq-info-cell { padding:10px 16px; border-bottom:1px solid #f2f4f7; }
.sq-info-cell:nth-child(odd) { border-right:1px solid #f2f4f7; }
.sq-info-cell .sq-label { margin-bottom:2px; font-size:.7rem; }
.cke_chrome { border-radius:8px !important; border-color:#d0d5dd !important; }
.cke_top { border-radius:8px 8px 0 0 !important; background:#f8fafc !important; }
.doc-row { display:flex; align-items:center; gap:8px; padding:6px 10px; border-radius:6px; margin:2px 0; font-size:.8rem; transition:background .1s; }
.doc-row:hover { background:#f8fafc; }
.doc-row input[type=checkbox] { width:16px; height:16px; border-radius:4px; accent-color:#696cff; flex-shrink:0; }
.doc-row a { color:#344054; text-decoration:none; flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.doc-row a:hover { color:#696cff; }
.doc-row .doc-badge { font-size:.65rem; font-weight:600; padding:2px 6px; border-radius:4px; flex-shrink:0; }
.doc-badge-warranty { background:#eff8ff; color:#175cd3; }
.doc-badge-datasheet { background:#f0fdf4; color:#15803d; }
.doc-badge-manual { background:#fefce8; color:#854d0e; }
.doc-badge-cert { background:#fdf4ff; color:#7e22ce; }
.doc-badge-img { background:#fef3f2; color:#b42318; }
.doc-section-title { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#94a3b8; padding:10px 10px 4px; }
.sq-send-bar { padding:16px 20px; background:#f8fafc; border-top:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.sq-send-btn { padding:10px 28px; border-radius:8px; font-size:.85rem; font-weight:700; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:all .15s; }
.sq-send-btn-primary { background:#12b76a; color:#fff; }
.sq-send-btn-primary:hover { background:#0a9956; }
.sq-send-btn-outline { background:#fff; color:#475467; border:1px solid #d0d5dd; }
.sq-send-btn-outline:hover { background:#f9fafb; }
.sq-channel-opt { display:flex; gap:6px; }
.sq-channel-opt label { display:flex; align-items:center; gap:4px; padding:6px 14px; border-radius:8px; font-size:.78rem; font-weight:500; border:1px solid #e5e7eb; cursor:pointer; transition:all .12s; color:#475467; }
.sq-channel-opt label:hover { border-color:#696cff; }
.sq-channel-opt input:checked + label { background:#eff4ff; border-color:#696cff; color:#696cff; font-weight:600; }
.sq-channel-opt input { display:none; }
@media (max-width:767px) {
    .sq-info-grid { grid-template-columns:1fr; }
    .sq-info-cell:nth-child(odd) { border-right:none; }
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="sq-page">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1" style="font-size:1.1rem"><i class="far fa-paper-plane me-2" style="color:#12b76a"></i>Send Quotation</h5>
            <div class="sq-muted"><?= esc($q['quotation_no'] ?? '') ?> &middot; <?= esc($q['customer_name'] ?? '') ?></div>
        </div>
        <a href="<?= site_url("quotation/{$lead_id}") ?>" class="sq-send-btn sq-send-btn-outline">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <form id="sendMailForm">
        <input type="hidden" name="lead_id" value="<?= esc($lead_id) ?>">

        <!-- Lead Info -->
        <div class="sq-card">
            <div class="sq-card-head">
                <h6><i class="far fa-user me-2" style="color:#696cff"></i>Customer</h6>
            </div>
            <div class="sq-info-grid">
                <div class="sq-info-cell"><div class="sq-label">Name</div><div class="sq-val"><?= esc($q['customer_name'] ?? '-') ?></div></div>
                <div class="sq-info-cell"><div class="sq-label">Email</div><div class="sq-val"><?= esc($q['email'] ?? '-') ?></div></div>
                <div class="sq-info-cell"><div class="sq-label">Phone</div><div class="sq-val"><?= esc($q['contact_no'] ?? $q['phone_no'] ?? '-') ?></div></div>
                <div class="sq-info-cell"><div class="sq-label">Sales Rep</div><div class="sq-val"><?= esc($q['sales_rep'] ?? '-') ?> <span class="sq-muted">(<?= esc($q['sales_rep_email'] ?? '') ?>)</span></div></div>
                <div class="sq-info-cell" style="grid-column:1/-1;border-right:none"><div class="sq-label">Address</div><div class="sq-val"><?= esc($q['customer_address'] ?? '-') ?></div></div>
            </div>
        </div>

        <!-- Email Compose -->
        <div class="sq-card">
            <div class="sq-card-head">
                <h6><i class="far fa-envelope me-2" style="color:#f59e0b"></i>Compose</h6>
            </div>
            <div class="sq-card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="sq-label">To <span class="text-danger">*</span></label>
                        <input type="text" name="to_list" class="form-control sq-input" value="<?= esc($to_list ?? '') ?>">
                        <span class="text-danger small" id="error_to_list"></span>
                    </div>
                    <div class="col-md-6">
                        <label class="sq-label">CC</label>
                        <input type="text" name="cc_list" class="form-control sq-input" value="<?= esc($cc_list ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="sq-label">Subject <span class="text-danger">*</span></label>
                    <input type="text" name="subject_line" class="form-control sq-input" value="<?= esc($subject_line ?? '') ?>">
                    <span class="text-danger small" id="error_subject_line"></span>
                </div>
                <div class="mb-3">
                    <label class="sq-label">Message <span class="text-danger">*</span></label>
                    <textarea name="mail_body" id="mailBody"><?= $mail_body ?? '' ?></textarea>
                    <span class="text-danger small" id="error_mail_body"></span>
                </div>
            </div>
        </div>

        <!-- Documents -->
        <?php $hasAnyDocs = !empty($docs['products']) || !empty($docs['lead_files']); ?>
        <?php if ($hasAnyDocs): ?>
        <div class="sq-card">
            <div class="sq-card-head">
                <h6><i class="fas fa-paperclip me-2" style="color:#8b5cf6"></i>Attachments</h6>
                <span class="sq-muted">Select documents to attach</span>
            </div>
            <div class="sq-card-body" style="padding:8px 12px;max-height:350px;overflow-y:auto;">
                <?php
                $badgeMap = [
                    'Warranty'      => 'doc-badge-warranty',
                    'Datasheet'     => 'doc-badge-datasheet',
                    'Manual'        => 'doc-badge-manual',
                    'Certificate'   => 'doc-badge-cert',
                    'Product image' => 'doc-badge-img',
                ];
                ?>
                <?php if (!empty($docs['products'])): ?>
                    <?php foreach ($docs['products'] as $product): ?>
                    <?php if (!empty($product['docs'])): ?>
                    <div class="doc-section-title"><?= esc($product['brand'] ?? '') ?> &middot; <?= esc($product['model'] ?? '') ?></div>
                    <?php foreach ($product['docs'] as $doc): ?>
                    <div class="doc-row">
                        <input type="checkbox" name="files[]" value="<?= esc($doc['fileurl'] ?? '') ?>|<?= esc($doc['doc_type'] ?? '') ?>">
                        <span class="doc-badge <?= $badgeMap[$doc['doc_type']] ?? 'doc-badge-warranty' ?>"><?= esc($doc['doc_type'] ?? 'Doc') ?></span>
                        <a href="<?= esc($doc['fileurl'] ?? '#') ?>" target="_blank"><?= esc($doc['document_name'] ?? $doc['doc_type'] ?? 'Document') ?></a>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($docs['lead_files'])): ?>
                    <div class="doc-section-title">Lead Documents</div>
                    <?php foreach ($docs['lead_files'] as $file): ?>
                    <div class="doc-row">
                        <input type="checkbox" name="files[]" value="<?= esc($file['fileurl'] ?? '') ?>|<?= esc($file['doc_type'] ?? 'file') ?>">
                        <span class="doc-badge doc-badge-warranty"><?= esc($file['doc_type'] ?? 'File') ?></span>
                        <a href="<?= esc($file['fileurl'] ?? '#') ?>" target="_blank"><?= esc($file['document_name'] ?? 'File') ?></a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Send Bar -->
        <div class="sq-card">
            <div class="sq-send-bar">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="sq-channel-opt">
                        <input type="radio" name="channel" value="email" id="chEmail" checked>
                        <label for="chEmail"><i class="far fa-envelope"></i> Email</label>
                        <input type="radio" name="channel" value="both" id="chBoth">
                        <label for="chBoth"><i class="fas fa-paper-plane"></i> Email + SMS</label>
                    </div>
                    <input type="file" name="extra_files[]" multiple class="form-control sq-input" style="max-width:240px;height:36px;font-size:.78rem;" title="Extra attachments">
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= site_url("quotation/{$lead_id}") ?>" class="sq-send-btn sq-send-btn-outline">Cancel</a>
                    <button type="submit" class="sq-send-btn sq-send-btn-primary" id="sendBtn">
                        <i class="far fa-paper-plane"></i> Send
                    </button>
                </div>
            </div>
        </div>
    </form>

</div>
</div>

<script src="<?= base_url('public/assets/vendor/ckeditor/ckeditor.js') ?>"></script>
<script>
$(function(){
    CKEDITOR.replace('mailBody', {
        height: 300,
        removePlugins: 'elementspath',
        toolbar: [
            { name:'styles',     items:['Format','Font','FontSize'] },
            { name:'basicstyles',items:['Bold','Italic','Underline','Strike','-','RemoveFormat'] },
            { name:'colors',     items:['TextColor','BGColor'] },
            { name:'paragraph',  items:['NumberedList','BulletedList','-','Outdent','Indent','-','Blockquote','JustifyLeft','JustifyCenter','JustifyRight'] },
            { name:'links',      items:['Link','Unlink'] },
            { name:'insert',     items:['Image','Table','HorizontalRule'] },
            { name:'tools',      items:['Maximize','Source'] },
            { name:'clipboard',  items:['Undo','Redo'] },
        ],
        contentsCss: ['body{font-family:Arial,sans-serif;font-size:13px;color:#334155;line-height:1.6;padding:12px;}'],
        allowedContent: true,
    });

    $('#sendMailForm').on('submit', function(e){
        e.preventDefault();
        $('.text-danger.small').html('');
        if(CKEDITOR.instances.mailBody) CKEDITOR.instances.mailBody.updateElement();

        const to = $('[name="to_list"]').val();
        if(!to){ $('#error_to_list').text('To is required'); return; }

        $.confirm({
            theme:'modern', icon:'far fa-paper-plane', type:'green', animation:'scale',
            title:'Ready to send',
            content:'<div style="font-size:.9rem">Sending to <strong>'+escHtml(to)+'</strong></div>',
            buttons:{
                send:{ text:'Send Now', btnClass:'btn-success', action:function(){
                    if(CKEDITOR.instances.mailBody) CKEDITOR.instances.mailBody.updateElement();
                    const fd = new FormData(document.getElementById('sendMailForm'));
                    fd.append(csrfName, csrfHash);

                    $('#sendBtn').prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending...');

                    $.ajax({
                        url:'<?= site_url("quotation/send/{$lead_id}") ?>',
                        type:'POST', data:fd, processData:false, contentType:false, dataType:'json',
                        success:function(res){
                            csrfHash = res.csrf_token_value;
                            $('#sendBtn').prop('disabled',false).html('<i class="far fa-paper-plane me-1"></i> Send');
                            if(res.error === 'No'){
                                show_success_alert('Sent!', res.message);
                            } else {
                                if(res.errors) $.each(res.errors, function(k,v){ $('#error_'+k).text(v); });
                                showAjaxError('Error', res.message);
                            }
                        },
                        error:function(){
                            $('#sendBtn').prop('disabled',false).html('<i class="far fa-paper-plane me-1"></i> Send');
                            showAjaxError('Error','Request failed');
                        }
                    });
                }},
                cancel:function(){}
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
