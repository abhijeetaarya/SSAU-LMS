<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php
$l = $lead ?? [];
$custName = trim(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? ''));
?>
<style>
.sms-page{margin:0 auto;}
.sms-grid{display:grid;grid-template-columns:1fr 360px;gap:14px;}
@media(max-width:991px){.sms-grid{grid-template-columns:1fr;}}

/* Cards */
.sms-card{background:var(--bs-card-bg,#fff);border:1px solid var(--bs-border-color,#e5e7eb);border-radius:14px;overflow:hidden;}
.sms-card-head{padding:10px 16px;border-bottom:1px solid var(--bs-border-color,#e5e7eb);display:flex;align-items:center;gap:8px;}
.sms-card-head h6{margin:0;font-size:.84rem;font-weight:700;color:var(--bs-heading-color);}
.sms-card-head i{font-size:.85rem;}
.sms-card-body{padding:14px 16px;}

/* Lead info bar */
.sms-lead-bar{display:flex;align-items:center;gap:12px;padding:10px 16px;background:var(--bs-card-bg);border:1px solid var(--bs-border-color);border-radius:12px;margin-bottom:14px;}
.sms-lead-bar .name{font-weight:700;font-size:.92rem;color:var(--bs-heading-color);}
.sms-lead-bar .meta{font-size:.74rem;color:var(--bs-secondary-color);}
.sms-lead-bar .meta span{margin-right:10px;}

/* Recipient chips */
.sms-recip-list{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px;}
.sms-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:50px;font-size:.78rem;font-weight:600;cursor:pointer;transition:all .15s;border:1.5px solid var(--bs-border-color);background:var(--bs-card-bg);color:var(--bs-secondary-color);user-select:none;}
.sms-chip:hover{border-color:var(--bs-primary);}
.sms-chip.active{background:var(--bs-primary);color:#fff;border-color:var(--bs-primary);}
.sms-chip .chip-type{font-size:.62rem;font-weight:400;opacity:.7;}
.sms-chip .chip-check{width:16px;height:16px;border-radius:50%;border:1.5px solid currentColor;display:flex;align-items:center;justify-content:center;font-size:.55rem;flex-shrink:0;}
.sms-chip.active .chip-check{background:#fff;color:var(--bs-primary);}

/* Custom recipient */
.sms-add-phone{display:flex;gap:6px;margin-top:8px;}
.sms-add-phone input{flex:1;border-radius:8px;font-size:.82rem;}
.sms-add-phone button{border-radius:8px;font-size:.78rem;white-space:nowrap;}

/* Template select */
.sms-tpl-select{margin-bottom:12px;}

/* Placeholder inserter */
.sms-ph-wrap{position:relative;display:inline-block;margin-bottom:10px;}
.sms-ph-toggle{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:8px;font-size:.74rem;font-weight:600;cursor:pointer;border:1.5px solid var(--bs-border-color);background:var(--bs-card-bg);color:var(--bs-primary);transition:all .15s;user-select:none;}
.sms-ph-toggle:hover{border-color:var(--bs-primary);background:rgba(var(--bs-primary-rgb),.04);}
.sms-ph-toggle i.arrow{transition:transform .2s;font-size:.55rem;margin-left:2px;}
.sms-ph-toggle.open i.arrow{transform:rotate(180deg);}
.sms-ph-dropdown{display:none;position:absolute;top:calc(100% + 4px);left:0;z-index:1060;width:320px;background:var(--bs-card-bg,#fff);border:1px solid var(--bs-border-color);border-radius:10px;box-shadow:0 10px 40px rgba(0,0,0,.14);overflow:hidden;}
.sms-ph-dropdown.show{display:flex;flex-direction:column;}
.sms-ph-dropdown-head{padding:8px 10px;border-bottom:1px solid var(--bs-border-color);display:flex;align-items:center;gap:8px;flex-shrink:0;}
.sms-ph-dropdown-head span{font-size:.72rem;font-weight:700;color:var(--bs-heading-color);white-space:nowrap;}
.sms-ph-dropdown-head input{flex:1;font-size:.72rem;border-radius:6px;padding:3px 8px;border:1px solid var(--bs-border-color);background:var(--bs-body-bg);color:var(--bs-body-color);}
.sms-ph-dropdown-head input:focus{outline:none;border-color:var(--bs-primary);}
.sms-ph-scroll{max-height:220px;overflow-y:auto;padding:6px 8px;}
.sms-ph-group{margin-bottom:4px;}
.sms-ph-group-label{font-size:.6rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--bs-secondary-color);padding:6px 4px 3px;user-select:none;}
.sms-ph-list{display:flex;flex-direction:column;gap:2px;}
.sms-ph-btn{display:flex;align-items:center;justify-content:space-between;padding:5px 8px;border-radius:6px;font-size:.74rem;font-weight:500;cursor:pointer;border:none;background:transparent;color:var(--bs-body-color);transition:background .1s;text-align:left;width:100%;}
.sms-ph-btn:hover{background:var(--bs-primary);color:#fff;}
.sms-ph-btn code{font-size:.62rem;color:var(--bs-secondary-color);font-weight:400;font-family:monospace;}
.sms-ph-btn:hover code{color:rgba(255,255,255,.6);}
@media(max-width:575px){.sms-ph-dropdown{width:calc(100vw - 50px);left:-10px;}}

/* Message textarea */
.sms-body{width:100%;min-height:140px;border-radius:10px;font-size:.86rem;font-family:'Inter',monospace;padding:12px;resize:vertical;border:1.5px solid var(--bs-border-color);background:var(--bs-body-bg);color:var(--bs-body-color);}
.sms-body:focus{border-color:var(--bs-primary);outline:none;box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb),.1);}

/* Char counter */
.sms-counter{display:flex;align-items:center;justify-content:space-between;margin-top:6px;font-size:.72rem;}
.sms-counter .chars{font-weight:700;}
.sms-counter .chars.warn{color:#d97706;}
.sms-counter .chars.over{color:#dc2626;}
.sms-counter .segs{color:var(--bs-secondary-color);}

/* Action buttons */
.sms-actions{display:flex;gap:8px;margin-top:14px;}
.sms-btn{padding:9px 24px;border-radius:10px;font-size:.84rem;font-weight:700;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:all .15s;}
.sms-btn:hover{transform:translateY(-1px);}
.sms-btn-send{background:var(--bs-primary);color:#fff;box-shadow:0 4px 12px rgba(var(--bs-primary-rgb),.25);}
.sms-btn-send:hover{box-shadow:0 6px 16px rgba(var(--bs-primary-rgb),.35);}
.sms-btn-send:disabled{opacity:.5;cursor:not-allowed;transform:none;}
.sms-btn-save{background:var(--bs-card-bg);color:var(--bs-body-color);border:1px solid var(--bs-border-color);}
.sms-btn-save:hover{background:var(--bs-gray-100,#f2f4f7);}

/* Preview bubble */
.sms-preview-wrap{padding:20px 16px;background:var(--bs-body-bg);min-height:200px;}
.sms-bubble{max-width:280px;margin:0 auto;padding:12px 16px;border-radius:18px 18px 18px 4px;background:#dcf8c6;color:#1a1a1a;font-size:.84rem;line-height:1.5;white-space:pre-wrap;word-break:break-word;box-shadow:0 1px 3px rgba(0,0,0,.08);position:relative;}
.sms-bubble::after{content:'';position:absolute;bottom:0;left:-6px;width:12px;height:12px;background:#dcf8c6;clip-path:polygon(100% 0, 0 100%, 100% 100%);}
.sms-bubble-empty{text-align:center;padding:40px 16px;color:var(--bs-secondary-color);font-size:.82rem;}
.sms-bubble-meta{text-align:right;font-size:.62rem;color:#667085;margin-top:4px;}
[data-bs-theme=dark] .sms-bubble{background:#005c4b;color:#e9edef;}
[data-bs-theme=dark] .sms-bubble::after{background:#005c4b;}

/* Send results */
.sms-result{display:flex;align-items:center;gap:8px;padding:6px 10px;border-radius:8px;font-size:.78rem;margin-bottom:4px;}
.sms-result.ok{background:#f0fdf4;color:#166534;}
.sms-result.fail{background:#fef2f2;color:#991b1b;}

/* History */
.sms-hist-row{padding:8px 12px;border-bottom:1px solid var(--bs-border-color);font-size:.78rem;cursor:pointer;transition:background .1s;}
.sms-hist-row:hover{background:var(--bs-gray-50,#f9fafb);}
.sms-hist-row:last-child{border:none;}
.sms-hist-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:2px;}
.sms-hist-body{color:var(--bs-secondary-color);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.sms-hist-body.expanded{-webkit-line-clamp:unset;}
</style>

<div class="container-xxl flex-grow-1 container-p-y sms-page">

    <!-- Lead info bar -->
    <div class="sms-lead-bar">
        <div>
            <div class="name"><?= esc($custName) ?> <span style="font-size:.76rem;color:var(--bs-secondary-color);font-weight:400">#<?= (int)$l['id'] ?></span></div>
            <div class="meta">
                <?php if(!empty($l['mobile_no'])):?><span><i class="fas fa-mobile-alt me-1"></i><?= esc($l['mobile_no']) ?></span><?php endif;?>
                <?php if(!empty($l['phone_no'])):?><span><i class="fas fa-phone me-1"></i><?= esc($l['phone_no']) ?></span><?php endif;?>
                <?php if(!empty($l['email'])):?><span><i class="fas fa-envelope me-1"></i><?= esc($l['email']) ?></span><?php endif;?>
            </div>
        </div>
        <a href="<?= site_url("salesform/{$l['id']}") ?>" class="ms-auto btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:.76rem">
            <i class="fas fa-arrow-left me-1"></i>Back to Salesform
        </a>
    </div>

    <div class="sms-grid">
        <!-- LEFT: Compose -->
        <div>
            <!-- Recipients -->
            <div class="sms-card mb-3">
                <div class="sms-card-head"><i class="fas fa-users" style="color:var(--bs-primary)"></i><h6>Recipients</h6></div>
                <div class="sms-card-body">
                    <div class="sms-recip-list" id="smsRecipList">
                        <?php foreach($recipients as $i => $r): ?>
                        <div class="sms-chip <?= !empty($r['selected']) ? 'active' : '' ?>"
                             data-phone="<?= esc($r['phone']) ?>" data-idx="<?= $i ?>">
                            <span class="chip-check"><i class="fas fa-check"></i></span>
                            <div>
                                <div><?= esc($r['name']) ?> <span class="chip-type">(<?= esc($r['label']) ?>)</span></div>
                                <div style="font-size:.7rem;opacity:.8"><?= esc($r['phone']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="sms-add-phone">
                        <input type="text" class="form-control form-control-sm" id="smsCustomPhone" placeholder="Add phone number (e.g. 0412345678)">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="smsAddPhone"><i class="fas fa-plus me-1"></i>Add</button>
                    </div>
                </div>
            </div>

            <!-- Template & Compose -->
            <div class="sms-card mb-3">
                <div class="sms-card-head"><i class="fas fa-pen" style="color:#10b981"></i><h6>Compose Message</h6></div>
                <div class="sms-card-body">
                    <!-- Template selector -->
                    <div class="sms-tpl-select">
                        <label class="form-label" style="font-size:.76rem;font-weight:600">Template</label>
                        <select class="form-select form-select-sm" id="smsTplSelect" style="border-radius:8px">
                            <option value="">-- Write custom message --</option>
                            <?php if(!empty($templates['system'])): ?>
                            <optgroup label="System Templates">
                                <?php foreach($templates['system'] as $t): ?>
                                <option value="<?= (int)$t['id'] ?>" data-body="<?= esc($t['body'] ?? '') ?>"><?= esc($t['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                            <?php if(!empty($templates['common'])): ?>
                            <optgroup label="Common Templates">
                                <?php foreach($templates['common'] as $t): ?>
                                <option value="<?= (int)$t['id'] ?>" data-body="<?= esc($t['body'] ?? '') ?>"><?= esc($t['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                            <?php if(!empty($templates['individual'])): ?>
                            <optgroup label="My Templates">
                                <?php foreach($templates['individual'] as $t): ?>
                                <option value="<?= (int)$t['id'] ?>" data-body="<?= esc($t['body'] ?? '') ?>"><?= esc($t['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Placeholder inserter -->
                    <?php if(!empty($placeholders)):
                        // Group placeholders by group_key
                        $phGroups = [];
                        foreach($placeholders as $ph){
                            $g = $ph['group'] ?? 'general';
                            $phGroups[$g][] = $ph;
                        }
                    ?>
                    <div class="sms-ph-wrap">
                        <div class="sms-ph-toggle" id="smsPhToggle">
                            <i class="fas fa-code" style="font-size:.68rem"></i>
                            Insert Placeholder
                            <i class="fas fa-chevron-down arrow"></i>
                        </div>
                        <div class="sms-ph-dropdown" id="smsPhDropdown">
                            <div class="sms-ph-dropdown-head">
                                <span>Placeholders</span>
                                <input type="text" id="smsPhSearch" placeholder="Search...">
                            </div>
                            <div class="sms-ph-scroll">
                                <?php foreach($phGroups as $group => $items): ?>
                                <div class="sms-ph-group" data-group="<?= esc($group) ?>">
                                    <div class="sms-ph-group-label"><?= esc(ucwords(str_replace('_', ' ', $group))) ?></div>
                                    <div class="sms-ph-list">
                                        <?php foreach($items as $ph): ?>
                                        <span class="sms-ph-btn"
                                              data-token="<?= esc($ph['placeholder'] ?? $ph['token'] ?? '') ?>"
                                              data-search="<?= esc(strtolower(($ph['label'] ?? '') . ' ' . ($ph['token'] ?? '') . ' ' . ($ph['description'] ?? ''))) ?>"
                                              title="<?= esc($ph['description'] ?? '') ?>">
                                            <?= esc($ph['label'] ?? $ph['token'] ?? '') ?>
                                            <code><?= esc($ph['placeholder'] ?? $ph['token'] ?? '') ?></code>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif;?>

                    <!-- Message body -->
                    <textarea class="sms-body" id="smsBody" placeholder="Type your SMS message here..."></textarea>

                    <!-- Character counter -->
                    <div class="sms-counter">
                        <span><span class="chars" id="smsCharCount">0</span> / 160 characters</span>
                        <span class="segs" id="smsSmsCount">1 SMS</span>
                    </div>

                    <!-- Actions -->
                    <div class="sms-actions">
                        <button type="button" class="sms-btn sms-btn-send" id="smsSendBtn" disabled>
                            <i class="fas fa-paper-plane"></i>Send SMS
                        </button>
                        <button type="button" class="sms-btn sms-btn-save" id="smsSaveTemplateBtn" title="Save as personal template">
                            <i class="fas fa-bookmark"></i>Save Template
                        </button>
                    </div>

                    <!-- Send results -->
                    <div id="smsSendResults" class="mt-3" style="display:none"></div>
                </div>
            </div>
        </div>

        <!-- RIGHT: Preview + History -->
        <div>
            <!-- Preview -->
            <div class="sms-card mb-3">
                <div class="sms-card-head"><i class="fas fa-eye" style="color:#8b5cf6"></i><h6>Preview</h6></div>
                <div class="sms-preview-wrap" id="smsPreviewWrap">
                    <div class="sms-bubble-empty"><i class="fas fa-sms" style="font-size:1.5rem;opacity:.15;display:block;margin-bottom:6px"></i>Start typing to see preview</div>
                </div>
            </div>

            <!-- History -->
            <div class="sms-card">
                <div class="sms-card-head"><i class="fas fa-history" style="color:#f59e0b"></i><h6>SMS History</h6></div>
                <div style="max-height:400px;overflow-y:auto" id="smsHistoryList">
                    <div class="text-center text-muted py-3" style="font-size:.78rem">Loading...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function(){
    var LEAD_ID = <?= (int)$leadId ?>;
    var previewTimer = null;

    // ── Recipients ──
    $(document).on('click', '.sms-chip', function(){
        $(this).toggleClass('active');
        updateSendBtn();
    });

    $('#smsAddPhone').on('click', function(){
        var phone = $('#smsCustomPhone').val().trim();
        if(!phone) return;
        // Basic AU validation
        if(!/^(?:\+?61|0)[2-478][\d\s\-]{7,10}$/.test(phone.replace(/[\s\-]/g,''))){
            $.alert({title:'Invalid Number',content:'Please enter a valid Australian phone number.',type:'red'});
            return;
        }
        var chip = $('<div class="sms-chip active" data-phone="'+escHtml(phone)+'">' +
            '<span class="chip-check"><i class="fas fa-check"></i></span>' +
            '<div><div>'+escHtml(phone)+' <span class="chip-type">(Custom)</span></div></div>' +
            '<span class="chip-remove" style="margin-left:4px;cursor:pointer;font-size:.7rem;opacity:.7" title="Remove"><i class="fas fa-times"></i></span>' +
            '</div>');
        $('#smsRecipList').append(chip);
        $('#smsCustomPhone').val('');
        updateSendBtn();
    });

    $(document).on('click', '.chip-remove', function(e){
        e.stopPropagation();
        $(this).closest('.sms-chip').remove();
        updateSendBtn();
    });

    // ── Template selector ──
    $('#smsTplSelect').on('change', function(){
        var body = $(this).find(':selected').data('body') || '';
        if(body) $('#smsBody').val(body).trigger('input');
    });

    // ── Placeholder dropdown toggle ──
    $('#smsPhToggle').on('click', function(e){
        e.stopPropagation();
        $(this).toggleClass('open');
        $('#smsPhDropdown').toggleClass('show');
        if($('#smsPhDropdown').hasClass('show')) $('#smsPhSearch').focus();
    });
    // Close on outside click
    $(document).on('click', function(e){
        if(!$(e.target).closest('.sms-ph-wrap').length){
            $('#smsPhToggle').removeClass('open');
            $('#smsPhDropdown').removeClass('show');
        }
    });
    // Search filter
    $('#smsPhSearch').on('input', function(){
        var q = this.value.toLowerCase();
        $('.sms-ph-btn').each(function(){
            var match = !q || ($(this).data('search') || '').indexOf(q) !== -1;
            $(this).toggle(match);
        });
        // Hide empty groups
        $('.sms-ph-group').each(function(){
            var hasVisible = $(this).find('.sms-ph-btn:visible').length > 0;
            $(this).toggle(hasVisible);
        });
    });
    // Insert placeholder at cursor
    $(document).on('click', '.sms-ph-btn', function(){
        var token = $(this).data('token');
        if(!token) return;
        var ta = document.getElementById('smsBody');
        var start = ta.selectionStart, end = ta.selectionEnd;
        var val = ta.value;
        ta.value = val.substring(0, start) + token + val.substring(end);
        ta.selectionStart = ta.selectionEnd = start + token.length;
        ta.focus();
        $(ta).trigger('input');
        // Close dropdown after insert
        $('#smsPhToggle').removeClass('open');
        $('#smsPhDropdown').removeClass('show');
    });

    // ── Character counter + preview ──
    $('#smsBody').on('input', function(){
        var len = this.value.length;
        var segs = Math.ceil(len / 160) || 1;
        var $c = $('#smsCharCount');
        $c.text(len);
        $c.removeClass('warn over');
        if(len > 160) $c.addClass('over');
        else if(len > 140) $c.addClass('warn');
        $('#smsSmsCount').text(segs + ' SMS' + (segs > 1 ? 'es' : ''));
        updateSendBtn();

        // Debounced preview
        clearTimeout(previewTimer);
        previewTimer = setTimeout(loadPreview, 400);
    });

    function loadPreview(){
        var body = $('#smsBody').val().trim();
        if(!body){
            $('#smsPreviewWrap').html('<div class="sms-bubble-empty"><i class="fas fa-sms" style="font-size:1.5rem;opacity:.15;display:block;margin-bottom:6px"></i>Start typing to see preview</div>');
            return;
        }
        $.post('<?= site_url("sms/{$leadId}/preview") ?>', {body: body}, function(r){
            if(r.error === 'No' && r.preview){
                var now = new Date();
                var time = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
                $('#smsPreviewWrap').html(
                    '<div class="sms-bubble">' + escHtml(r.preview) +
                    '<div class="sms-bubble-meta">' + time + '</div></div>'
                );
            }
        }, 'json');
    }

    function updateSendBtn(){
        var hasRecip = $('.sms-chip.active').length > 0;
        var hasBody  = $('#smsBody').val().trim().length > 0;
        $('#smsSendBtn').prop('disabled', !(hasRecip && hasBody));
    }

    // ── Send ──
    $('#smsSendBtn').on('click', function(){
        var $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Sending...');
        var phones = [];
        $('.sms-chip.active').each(function(){ phones.push($(this).data('phone')); });
        var body = $('#smsBody').val().trim();
        var tplId = $('#smsTplSelect').val() || 0;

        $.post('<?= site_url("sms/{$leadId}/send") ?>', {
            body: body,
            recipients: phones,
            template_id: tplId
        }, function(r){
            $btn.html('<i class="fas fa-paper-plane me-1"></i>Send SMS');
            if(r.error === 'No'){
                // Show results
                var html = '<div class="fw-semibold mb-2" style="font-size:.82rem;color:var(--bs-heading-color)">' +
                    '<i class="fas fa-check-circle text-success me-1"></i>' + escHtml(r.message) + '</div>';
                (r.results || []).forEach(function(res){
                    html += '<div class="sms-result '+(res.success ? 'ok' : 'fail')+'">' +
                        '<i class="fas '+(res.success ? 'fa-check-circle' : 'fa-times-circle')+'"></i>' +
                        '<span>'+escHtml(res.phone)+'</span>' +
                        (res.error ? '<span class="ms-auto" style="font-size:.72rem">'+escHtml(res.error)+'</span>' : '') +
                        '</div>';
                });
                $('#smsSendResults').html(html).show();
                loadHistory();

                // Re-enable after delay
                setTimeout(function(){ $btn.prop('disabled', false); }, 2000);
            } else {
                $btn.prop('disabled', false);
                $.alert({title:'Send Failed',content:r.message||'Unable to send SMS.',type:'red'});
            }
        }, 'json').fail(function(){
            $btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i>Send SMS');
            $.alert({title:'Error',content:'Something went wrong. Please try again.',type:'red'});
        });
    });

    // ── Save Template ──
    $('#smsSaveTemplateBtn').on('click', function(){
        var body = $('#smsBody').val().trim();
        if(!body){ $.alert({title:'Empty Message',content:'Write a message first.',type:'orange'}); return; }

        $.confirm({
            title:'<i class="fas fa-bookmark me-2" style="color:var(--bs-primary)"></i>Save as Template',
            content:'<div class="mb-2"><label class="form-label small fw-semibold">Template Name</label><input type="text" class="form-control form-control-sm sms-tpl-name" placeholder="e.g. Appointment Reminder" autofocus></div>',
            columnClass:'col-md-4 col-md-offset-4',
            buttons:{
                save:{text:'<i class="fas fa-save me-1"></i>Save',btnClass:'btn-primary',action:function(){
                    var name = this.$content.find('.sms-tpl-name').val().trim();
                    if(!name){ this.$content.find('.sms-tpl-name').css('borderColor','#ef4444').attr('placeholder','Name is required'); return false; }
                    $.post('<?= site_url("sms/save-template") ?>', {name:name, body:body}, function(r){
                        if(r.error === 'No'){
                            if(typeof show_success_alert === 'function') show_success_alert('Saved', r.message);
                        } else {
                            $.alert({title:'Save Failed',content:r.message||'Unable to save template.',type:'red'});
                        }
                    }, 'json');
                }},
                cancel:{text:'Cancel'}
            }
        });
    });

    // ── History ──
    function loadHistory(){
        $.getJSON('<?= site_url("sms/{$leadId}/history") ?>', function(r){
            if(r.error !== 'No' || !r.logs || !r.logs.length){
                $('#smsHistoryList').html('<div class="text-center text-muted py-3" style="font-size:.78rem">No SMS history</div>');
                return;
            }
            var html = '';
            r.logs.forEach(function(log){
                var dt = log.created_at ? new Date(log.created_at).toLocaleString('en-AU',{day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'}) : '';
                var statusCls = log.status === 'sent' ? 'bg-success' : 'bg-danger';
                html += '<div class="sms-hist-row">' +
                    '<div class="sms-hist-top">' +
                        '<span><i class="fas fa-phone-alt me-1" style="font-size:.65rem;color:var(--bs-secondary-color)"></i>' + escHtml(log.to_phone) + '</span>' +
                        '<span class="badge '+statusCls+'" style="font-size:.6rem">'+escHtml(log.status)+'</span>' +
                    '</div>' +
                    '<div class="sms-hist-body">'+escHtml(log.body || '')+'</div>' +
                    '<div style="font-size:.66rem;color:var(--bs-secondary-color);margin-top:2px">'+escHtml(dt)+' &middot; '+escHtml(log.sent_by || '')+'</div>' +
                '</div>';
            });
            $('#smsHistoryList').html(html);
        });
    }

    // Toggle expand history body
    $(document).on('click', '.sms-hist-row', function(){
        $(this).find('.sms-hist-body').toggleClass('expanded');
    });

    // Init
    loadHistory();
    updateSendBtn();
});
</script>
<?= $this->endSection() ?>
