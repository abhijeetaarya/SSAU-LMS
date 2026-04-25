<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $isEdit = ($mode === 'edit'); ?>

<style>
.mt-card { border:1px solid #e5e7eb; border-radius:10px; background:#fff; overflow:hidden; margin-bottom:16px; }
.mt-card-head { padding:10px 20px; background:#f8fafc; border-bottom:1px solid #e5e7eb; }
.mt-card-head h6 { font-size:.85rem; font-weight:700; margin:0; color:#0f172a; }
.mt-card-body { padding:16px 20px; }
.mt-label { font-size:.75rem; font-weight:600; color:#475467; margin-bottom:4px; }
.mt-input { border-radius:6px; font-size:.85rem; }
.mt-hint { font-size:.7rem; color:#94a3b8; margin-top:2px; }
.cke_chrome { border-radius:8px !important; border-color:#d0d5dd !important; }
.att-item { display:flex; align-items:center; gap:8px; padding:6px 10px; background:#f8fafc; border-radius:6px; margin:4px 0; font-size:.8rem; }
.att-item a { color:#1d4ed8; text-decoration:none; flex:1; }
.att-item a:hover { text-decoration:underline; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <div style="margin:0 auto;">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0"><?= $isEdit ? 'Edit Template' : 'New Template' ?></h5>
                <small class="text-muted"><?= esc($ctx['title']) ?></small>
            </div>
            <a href="<?= site_url("mail-templates/{$tab}") ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:6px"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" style="border-radius:8px">
            <ul class="mb-0 small"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" action="<?= $isEdit ? site_url("mail-templates/edit/{$row['id']}") : site_url("mail-templates/{$tab}/create") ?>">
            <?= csrf_field() ?>

            <!-- Basic Info -->
            <div class="mt-card">
                <div class="mt-card-head"><h6><i class="far fa-file-alt me-2" style="color:#696cff"></i>Template Info</h6></div>
                <div class="mt-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="mt-label">Name <span class="text-danger">*</span></label>
                            <input name="name" id="name" class="form-control mt-input" value="<?= esc(old('name') ?? $row['name']) ?>" placeholder="Solar Proposal Email">
                        </div>
                        <div class="col-md-4">
                            <label class="mt-label">Code <span class="text-danger">*</span></label>
                            <input name="code" id="code" class="form-control mt-input" value="<?= esc(old('code') ?? $row['code']) ?>" placeholder="SOLAR_PROPOSAL">
                            <div class="mt-hint">Unique per scope. Uppercase + underscore.</div>
                        </div>
                        <div class="col-md-2">
                            <label class="mt-label">Send To</label>
                            <?php $sendToType = old('send_to_type') ?? ($row['send_to_type'] ?? 'customer'); ?>
                            <select name="send_to_type" id="send_to_type" class="form-select mt-input">
                                <option value="customer" <?= $sendToType === 'customer' ? 'selected' : '' ?>>Customer</option>
                                <option value="customer_sales_rep" <?= $sendToType === 'customer_sales_rep' ? 'selected' : '' ?>>Customer + Rep</option>
                                <option value="sales_rep" <?= $sendToType === 'sales_rep' ? 'selected' : '' ?>>Sales Rep</option>
                                <option value="other" <?= $sendToType === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="mt-label">Status</label>
                            <?php $active = (int)(old('is_active') ?? $row['is_active'] ?? 1); ?>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
                                <label class="form-check-label small"><?= $active ? 'Active' : 'Inactive' ?></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recipients -->
            <div class="mt-card">
                <div class="mt-card-head"><h6><i class="far fa-envelope me-2" style="color:#f59e0b"></i>Recipients</h6></div>
                <div class="mt-card-body">
                    <div class="row g-3">
                        <div class="col-md-4" id="other_to_wrap" style="<?= $sendToType === 'other' ? '' : 'display:none' ?>">
                            <label class="mt-label">Other To Email(s)</label>
                            <input type="text" name="other_to_emails" class="form-control mt-input" value="<?= esc(old('other_to_emails') ?? ($row['other_to_emails'] ?? '')) ?>" placeholder="other@example.com">
                            <div class="mt-hint">Comma separated</div>
                        </div>
                        <div class="col-md-4">
                            <label class="mt-label">Default CC</label>
                            <input type="text" name="cc_emails" class="form-control mt-input" value="<?= esc(old('cc_emails') ?? ($row['cc_emails'] ?? '')) ?>" placeholder="cc@example.com">
                        </div>
                        <div class="col-md-4">
                            <label class="mt-label">Default BCC</label>
                            <input type="text" name="bcc_emails" class="form-control mt-input" value="<?= esc(old('bcc_emails') ?? ($row['bcc_emails'] ?? '')) ?>" placeholder="bcc@example.com">
                        </div>
                        <div class="col-md-4">
                            <label class="mt-label">Document Categories</label>
                            <select name="document_category_ids[]" class="form-select mt-input select2" multiple>
                                <?php foreach ($documentCategories ?? [] as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= in_array((int)$cat['id'], array_map('intval', $selectedCategoryIds ?? [])) ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-hint">Auto-attach documents from these categories</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (($tab ?? '') !== 'system'): ?>
            <!-- Share with User Groups -->
            <div class="mt-card">
                <div class="mt-card-head"><h6><i class="fas fa-users me-2" style="color:#10b981"></i>Share with User Groups</h6></div>
                <div class="mt-card-body">
                    <p class="text-muted" style="font-size:.78rem;margin-bottom:10px">Select which user groups can see and use this template. Leave empty to make it available to all groups.</p>
                    <div class="row g-2">
                        <?php
                        $selGroups = old('shared_groups') ?? ($selectedGroups ?? []);
                        foreach ($allGroups ?? [] as $grp):
                            $gName = $grp['name'] ?? '';
                            $isChecked = in_array($gName, $selGroups, true);
                        ?>
                        <div class="col-6 col-md-3">
                            <label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1px solid <?= $isChecked ? 'var(--bs-primary, #8c57ff)' : '#e5e7eb' ?>;background:<?= $isChecked ? 'var(--bs-primary-bg-subtle, #ede4ff)' : '#fff' ?>;font-size:.82rem;transition:all .15s">
                                <input type="checkbox" name="shared_groups[]" value="<?= esc($gName) ?>" class="form-check-input" <?= $isChecked ? 'checked' : '' ?> style="margin:0"
                                    onchange="this.closest('label').style.borderColor=this.checked?'var(--bs-primary,#8c57ff)':'#e5e7eb';this.closest('label').style.background=this.checked?'var(--bs-primary-bg-subtle,#ede4ff)':'#fff'">
                                <span class="fw-semibold"><?= esc(ucfirst($gName)) ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Subject + Placeholders -->
            <div class="mt-card">
                <div class="mt-card-head">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6><i class="fas fa-heading me-2" style="color:#8b5cf6"></i>Subject & Placeholders</h6>
                        <div class="input-group input-group-sm" style="max-width:360px">
                            <select class="form-select" id="ph_select" style="font-size:.78rem"><option value="">Insert placeholder...</option></select>
                            <button class="btn btn-outline-secondary btn-sm" type="button" id="btnInsertSubject" title="Insert into Subject">Subject</button>
                            <button class="btn btn-outline-secondary btn-sm" type="button" id="btnInsertHtml" title="Insert into HTML body">HTML</button>
                        </div>
                    </div>
                </div>
                <div class="mt-card-body">
                    <label class="mt-label">Subject <span class="text-danger">*</span></label>
                    <input name="subject" id="subject" class="form-control mt-input" value="<?= esc(old('subject') ?? $row['subject']) ?>" placeholder="Welcome {lead.name} - Your Solar Quotation">
                </div>
            </div>

            <!-- HTML Body -->
            <div class="mt-card">
                <div class="mt-card-head"><h6><i class="fas fa-code me-2" style="color:#0d9488"></i>Email Body (HTML)</h6></div>
                <div class="mt-card-body">
                    <textarea name="body_html" id="body_html" rows="20" class="form-control" placeholder="<p>Hi {lead.name}...</p>"><?= esc(old('body_html') ?? ($row['body_html'] ?? '')) ?></textarea>
                </div>
            </div>

            <!-- Text Body + Meta -->
            <div class="mt-card">
                <div class="mt-card-head"><h6><i class="fas fa-align-left me-2" style="color:#64748b"></i>Text Body & Meta</h6></div>
                <div class="mt-card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="mt-label mb-0">Text Body</label>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-xs btn-outline-primary" type="button" id="btnGenText" style="font-size:.7rem;border-radius:4px">Generate from HTML</button>
                                    <button class="btn btn-xs btn-outline-secondary" type="button" id="btnClearText" style="font-size:.7rem;border-radius:4px">Clear</button>
                                </div>
                            </div>
                            <textarea name="body_text" id="body_text" rows="8" class="form-control mt-input" placeholder="Plain text version..."><?= esc(old('body_text') ?? ($row['body_text'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="mt-label mb-0">Meta JSON</label>
                                <button type="button" class="btn btn-xs btn-outline-primary" id="btnGenMeta" style="font-size:.7rem;border-radius:4px">Generate</button>
                            </div>
                            <textarea name="meta_json" id="meta_json" rows="8" class="form-control mt-input" style="font-family:monospace;font-size:.78rem"><?= esc(old('meta_json') ?? ($row['meta_json'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attachments -->
            <div class="mt-card">
                <div class="mt-card-head"><h6><i class="fas fa-paperclip me-2" style="color:#f59e0b"></i>Default Attachments</h6></div>
                <div class="mt-card-body">
                    <input type="file" name="default_attachments[]" class="form-control mt-input mb-2" multiple>
                    <div class="mt-hint mb-2">Upload default files to attach with every email from this template.</div>
                    <?php if (!empty($attachments)): ?>
                    <div class="mt-2">
                        <label class="mt-label">Existing Attachments</label>
                        <?php foreach ($attachments as $att): ?>
                        <div class="att-item">
                            <input type="checkbox" name="delete_attachment_ids[]" value="<?= (int)$att['id'] ?>" id="att_<?= (int)$att['id'] ?>">
                            <a href="<?= esc($att['file_path'] ?? '#') ?>" target="_blank"><?= esc($att['file_name']) ?></a>
                            <label for="att_<?= (int)$att['id'] ?>" class="text-danger small" style="cursor:pointer;flex-shrink:0">Remove</label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="d-flex gap-2 mb-4">
                <button class="btn btn-primary" type="submit" style="border-radius:8px;padding:8px 24px"><i class="fas fa-save me-1"></i><?= $isEdit ? 'Update' : 'Create' ?></button>
                <?php if ($isEdit): ?>
                <a class="btn btn-outline-secondary" href="<?= site_url("mail-templates/preview/{$row['id']}") ?>" style="border-radius:8px"><i class="far fa-eye me-1"></i>Preview</a>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= site_url("mail-templates/{$tab}") ?>" style="border-radius:8px">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/ckeditor/ckeditor.js') ?>"></script>
<script>
(function(){
    var PLACEHOLDERS = [];

    function byId(id){ return document.getElementById(id); }
    function debounce(fn,ms){ var t; return function(){ clearTimeout(t); var a=arguments,c=this; t=setTimeout(function(){fn.apply(c,a)},ms); }; }
    function insertAtCursor(el,txt){ if(!el||!txt) return; el.focus(); var s=el.selectionStart,e=el.selectionEnd,v=el.value; el.value=v.slice(0,s)+txt+v.slice(e); el.selectionStart=el.selectionEnd=s+txt.length; }

    function htmlToText(html){
        if(!html) return '';
        html=html.replace(/<!--\[if[\s\S]*?<!\[endif\]-->/gi,'');
        var d=document.createElement('div'); d.innerHTML=html;
        ['style','script','head','meta','link','title'].forEach(function(t){ d.querySelectorAll(t).forEach(function(n){n.remove()}); });
        d.querySelectorAll('a[href]').forEach(function(a){ a.replaceWith(document.createTextNode((a.textContent||'')+': '+a.href)); });
        d.querySelectorAll('br').forEach(function(b){ b.replaceWith(document.createTextNode('\n')); });
        d.querySelectorAll('p,div,tr,li,h1,h2,h3,h4,h5,h6').forEach(function(b){ b.appendChild(document.createTextNode('\n')); });
        return (d.textContent||'').replace(/[ \t]+/g,' ').replace(/\n{3,}/g,'\n\n').trim();
    }

    function extractPlaceholders(s){ var r=/\{([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)\}/g,o=[],m; while((m=r.exec(s))!==null)o.push(m[1]); return [...new Set(o)]; }
    function groupPlaceholders(list){ var m={}; list.forEach(function(p){ var g=p.split('.')[0]; (m[g]=m[g]||[]).push(p); }); return m; }

    function syncMeta(editor){
        var mt=byId('meta_json'); if(!mt) return;
        var all=[].concat(extractPlaceholders(byId('subject')?.value||''), extractPlaceholders(byId('body_text')?.value||''), extractPlaceholders(editor?.getData?editor.getData():''));
        mt.value=JSON.stringify({placeholders:groupPlaceholders([...new Set(all)])},null,2);
    }

    function fetchPlaceholders(cb){
        $.getJSON('<?= site_url("placeholders") ?>', function(r){ cb(null, r.data||[]); }).fail(function(e){ cb(e); });
    }

    function renderPhSelect(list){
        var s=byId('ph_select'); if(!s) return;
        s.innerHTML='<option value="">Insert placeholder...</option>';
        var groups={}; list.forEach(function(p){ var g=p.group||'general'; (groups[g]=groups[g]||[]).push(p); });
        Object.keys(groups).sort().forEach(function(g){
            var og=document.createElement('optgroup'); og.label=g.toUpperCase();
            groups[g].forEach(function(p){ var o=document.createElement('option'); o.value=p.placeholder; o.textContent=p.placeholder+' — '+p.label; og.appendChild(o); });
            s.appendChild(og);
        });
    }

    function boot(){
        fetchPlaceholders(function(err,list){
            if(!err) renderPhSelect(list);

            // CKEditor
            if(window.CKEDITOR && byId('body_html')){
                CKEDITOR.replace('body_html',{
                    height:320,
                    toolbar:[
                        {name:'styles',items:['Format','FontSize']},
                        {name:'basicstyles',items:['Bold','Italic','Underline','Strike','-','RemoveFormat']},
                        {name:'colors',items:['TextColor','BGColor']},
                        {name:'paragraph',items:['NumberedList','BulletedList','JustifyLeft','JustifyCenter','JustifyRight']},
                        {name:'links',items:['Link','Unlink']},
                        {name:'insert',items:['Image','Table','HorizontalRule']},
                        {name:'tools',items:['Maximize','Source']},
                        {name:'clipboard',items:['Undo','Redo']}
                    ],
                    contentsCss:['body{font-family:Arial,sans-serif;font-size:13px;color:#334155;line-height:1.6;padding:12px;}'],
                    allowedContent:true
                });

                CKEDITOR.on('instanceReady',function(evt){
                    if(!evt||evt.editor.name!=='body_html') return;
                    var ed=evt.editor, textTa=byId('body_text'), userTouched=false;
                    if(textTa) textTa.addEventListener('input',function(){userTouched=true;});

                    var autoSync=debounce(function(){ if(!userTouched&&textTa) textTa.value=htmlToText(ed.getData()); },600);
                    var metaSync=debounce(function(){syncMeta(ed);},600);
                    ed.on('change',function(){autoSync();metaSync();});

                    byId('btnGenText')?.addEventListener('click',function(){ if(textTa){textTa.value=htmlToText(ed.getData());userTouched=false;} });
                    byId('btnClearText')?.addEventListener('click',function(){ if(textTa){textTa.value='';userTouched=true;} });
                    byId('btnGenMeta')?.addEventListener('click',function(){syncMeta(ed);});
                    byId('btnInsertHtml')?.addEventListener('click',function(){ var p=byId('ph_select')?.value; if(p){ed.insertText(p);} });
                    byId('btnInsertSubject')?.addEventListener('click',function(){ var p=byId('ph_select')?.value; if(p) insertAtCursor(byId('subject'),p); });

                    if(textTa&&!textTa.value.trim()){userTouched=false;textTa.value=htmlToText(ed.getData());}
                    syncMeta(ed);

                    var form=byId('body_html')?.closest('form');
                    if(form) form.addEventListener('submit',function(){CKEDITOR.instances.body_html?.updateElement();syncMeta(ed);});
                });
            }
        });

        // Auto-code from name
        var nameInp=byId('name'),codeInp=byId('code');
        if(nameInp&&codeInp){
            var origCode=(codeInp.value||'').trim(), touched=false;
            codeInp.addEventListener('input',function(){touched=true;});
            nameInp.addEventListener('input',function(){
                if(touched) return;
                codeInp.value=nameInp.value.trim().replace(/&/g,'_AND_').replace(/[^a-zA-Z0-9]+/g,'_').replace(/^_|_$/g,'').toUpperCase();
            });
        }

        // Send-to toggle
        var st=byId('send_to_type'),ow=byId('other_to_wrap');
        if(st&&ow){ st.addEventListener('change',function(){ow.style.display=st.value==='other'?'':'none';}); }

        // Select2
        if($.fn.select2) $('.select2').select2({width:'100%',placeholder:'Select categories',allowClear:true});
    }

    document.readyState==='loading'?document.addEventListener('DOMContentLoaded',boot):boot();
})();
</script>

<?= $this->endSection() ?>
