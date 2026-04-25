<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<style>
.auto-card{background:#fff;border:1px solid #f0f1f3;border-radius:12px;padding:16px;margin-bottom:10px;transition:all .15s;}
.auto-card:hover{box-shadow:0 2px 12px rgba(0,0,0,.06);}
.auto-card.inactive{opacity:.5;}
.auto-trigger{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:6px;background:#eff6ff;color:#2563eb;font-size:.72rem;font-weight:600;}
.auto-action-pill{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:50px;font-size:.66rem;font-weight:600;background:#f1f5f9;color:#475569;margin:1px 2px;}
.auto-stat{font-size:.68rem;color:#94a3b8;}
.auto-stat strong{color:#334155;}
/* Builder */
.ab-step{margin-bottom:16px;padding:14px;border-radius:10px;border:1px solid #e8ecf1;background:#fafbfc;}
.ab-step-title{font-size:.82rem;font-weight:700;margin-bottom:10px;display:flex;align-items:center;gap:8px;}
.ab-step-title i{width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:.7rem;color:#fff;}
.cond-row,.action-row{display:flex;gap:8px;align-items:center;margin-bottom:6px;padding:8px;background:#fff;border-radius:8px;border:1px solid #f0f1f3;}
.cond-row .form-select,.cond-row .form-control,.action-row .form-select,.action-row .form-control{font-size:.76rem;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h4 class="fw-bold mb-0" style="font-size:1.15rem"><i class="fas fa-robot me-2" style="color:#8b5cf6"></i>Automations</h4>
            <small class="text-muted">When triggers fire, conditions are checked, then actions execute automatically</small>
        </div>
        <button class="btn btn-primary" id="addAutoBtn" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-plus me-1"></i>New Automation</button>
    </div>

    <!-- List -->
    <div id="autoList">
    <?php if(empty($automations)):?>
        <div class="text-center py-5 text-muted"><i class="fas fa-robot" style="font-size:2rem;opacity:.15;display:block;margin-bottom:8px"></i>No automations yet. Create your first one!</div>
    <?php endif;?>
    <?php foreach($automations as $a):
        $actions = json_decode($a['actions'] ?? '[]', true) ?: [];
        $triggerCfg = json_decode($a['trigger_config'] ?? '{}', true) ?: [];
    ?>
    <div class="auto-card <?= !(int)$a['is_active'] ? 'inactive' : '' ?>">
        <div class="d-flex align-items-start gap-3">
            <div class="form-check form-switch mt-1">
                <input class="form-check-input auto-toggle" type="checkbox" data-id="<?= $a['id'] ?>" <?= (int)$a['is_active'] ? 'checked' : '' ?>>
            </div>
            <div style="flex:1;min-width:0">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <strong style="font-size:.88rem;color:#0f172a"><?= esc($a['name']) ?></strong>
                    <span class="auto-trigger"><i class="fas fa-bolt" style="font-size:.6rem"></i><?= esc($a['trigger_event']) ?></span>
                    <?php if(!empty($triggerCfg['from']) || !empty($triggerCfg['to'])):?>
                    <span style="font-size:.66rem;color:#94a3b8"><?= esc($triggerCfg['from'] ?? '*') ?> → <?= esc($triggerCfg['to'] ?? '*') ?></span>
                    <?php endif;?>
                    <?php if((int)$a['run_once_per_lead']):?>
                    <span style="font-size:.62rem;background:#fef3c7;color:#92400e;padding:1px 6px;border-radius:4px;font-weight:600">ONCE</span>
                    <?php endif;?>
                </div>
                <?php if($a['description']):?><div style="font-size:.74rem;color:#64748b;margin-bottom:4px"><?= esc($a['description']) ?></div><?php endif;?>
                <div class="d-flex flex-wrap gap-0">
                    <?php
                    $actionIcons = ['send_email'=>'fa-envelope','send_sms'=>'fa-sms','send_sms_email'=>'fa-paper-plane','add_tag'=>'fa-tag','remove_tag'=>'fa-tag','update_field'=>'fa-edit','create_notification'=>'fa-bell'];
                    foreach($actions as $act):
                        $aType = $act['type'] ?? '';
                        $aIcon = $actionIcons[$aType] ?? 'fa-cog';
                    ?>
                    <span class="auto-action-pill"><i class="fas <?= $aIcon ?>" style="font-size:.56rem"></i><?= esc(str_replace('_',' ',ucfirst($aType))) ?></span>
                    <?php endforeach;?>
                </div>
                <div class="auto-stat mt-1">
                    Runs: <strong><?= (int)$a['run_count'] ?></strong> &middot;
                    Last: <strong><?= $a['last_run'] ? date('d M Y H:i', strtotime($a['last_run'])) : 'Never' ?></strong> &middot;
                    By: <?= esc($a['created_by_name'] ?? 'System') ?>
                </div>
            </div>
            <div class="d-flex gap-1">
                <button class="btn btn-xs btn-outline-info auto-logs" data-id="<?= $a['id'] ?>" title="Logs" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-history"></i></button>
                <button class="btn btn-xs btn-outline-primary auto-edit" data-auto='<?= esc(json_encode($a), 'attr') ?>' title="Edit" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-pen"></i></button>
                <button class="btn btn-xs btn-outline-secondary auto-dup" data-id="<?= $a['id'] ?>" title="Duplicate" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-copy"></i></button>
                <button class="btn btn-xs btn-outline-danger auto-del" data-id="<?= $a['id'] ?>" title="Delete" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>
    <?php endforeach;?>
    </div>
</div>

<!-- Builder Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="true" tabindex="-1" id="autoOc" style="width:620px">
    <div class="offcanvas-header" style="background:#f8fafc;border-bottom:1px solid #e8ecf1;padding:12px 16px">
        <h6 class="offcanvas-title fw-bold" id="autoOcTitle" style="font-size:.88rem"><i class="fas fa-robot me-2" style="color:#8b5cf6"></i>New Automation</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" style="padding:14px 16px" id="autoOcBody">
        <form id="autoForm">
        <input type="hidden" name="id" value="0">

        <!-- Name -->
        <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:.76rem">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Welcome email on sale" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:.76rem">Description</label>
            <input type="text" name="description" class="form-control form-control-sm" placeholder="Optional description">
        </div>

        <!-- WHEN (Trigger) -->
        <div class="ab-step">
            <div class="ab-step-title"><i style="background:#3b82f6"><span class="fas fa-bolt"></span></i> WHEN (Trigger)</div>
            <select name="trigger_event" class="form-select form-select-sm" id="abTrigger" required>
                <option value="">Select trigger...</option>
            </select>
            <div id="abTriggerConfig" class="mt-2" style="display:none"></div>
        </div>

        <!-- IF (Conditions) -->
        <div class="ab-step">
            <div class="ab-step-title"><i style="background:#f59e0b"><span class="fas fa-filter"></span></i> IF (Conditions) <span style="font-size:.68rem;font-weight:400;color:#94a3b8">— optional</span></div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <span style="font-size:.74rem;color:#64748b">Match:</span>
                <div class="btn-group btn-group-sm">
                    <input type="radio" class="btn-check" name="cond_match" id="condAnd" value="AND" checked>
                    <label class="btn btn-outline-primary btn-xs" for="condAnd">ALL</label>
                    <input type="radio" class="btn-check" name="cond_match" id="condOr" value="OR">
                    <label class="btn btn-outline-primary btn-xs" for="condOr">ANY</label>
                </div>
            </div>
            <div id="abConditions"></div>
            <button type="button" class="btn btn-xs btn-outline-primary mt-1" id="abAddCond"><i class="fas fa-plus me-1"></i>Add Condition</button>
        </div>

        <!-- THEN (Actions) -->
        <div class="ab-step">
            <div class="ab-step-title"><i style="background:#059669"><span class="fas fa-play"></span></i> THEN (Actions)</div>
            <div id="abActions"></div>
            <button type="button" class="btn btn-xs btn-outline-success mt-1" id="abAddAction"><i class="fas fa-plus me-1"></i>Add Action</button>
        </div>

        <!-- Options -->
        <div class="d-flex gap-3 mb-3">
            <label style="font-size:.78rem;cursor:pointer"><input type="checkbox" name="run_once_per_lead" value="1" class="form-check-input me-1">Run once per lead</label>
            <div style="width:100px">
                <label class="form-label" style="font-size:.68rem;margin-bottom:2px">Priority</label>
                <input type="number" name="priority" class="form-control form-control-sm" value="10" min="1" max="99">
            </div>
        </div>
        </form>
    </div>
    <div class="offcanvas-footer text-end p-3 border-top" style="background:#f8fafc">
        <button type="button" class="btn btn-sm btn-outline-secondary px-3 me-1" data-bs-dismiss="offcanvas" style="border-radius:8px">Cancel</button>
        <button type="button" class="btn btn-sm btn-primary px-4" id="autoSaveBtn" style="border-radius:8px;font-weight:600"><i class="fas fa-check me-1"></i>Save</button>
    </div>
</div>

<!-- Logs Modal -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="logsOc" style="width:550px">
    <div class="offcanvas-header" style="background:#f8fafc;border-bottom:1px solid #e8ecf1;padding:12px 16px">
        <h6 class="offcanvas-title fw-bold" style="font-size:.88rem"><i class="fas fa-history me-1"></i>Execution Logs</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="logsOcBody" style="padding:14px 16px;font-size:.78rem"></div>
</div>

<script>
$(function(){
    var BASE = '<?= site_url() ?>';
    var BS = window.bootstrap || {};
    var FD = null; // form data (triggers, fields, tags, templates)

    function showOc(id){ if(BS.Offcanvas) BS.Offcanvas.getOrCreateInstance(document.getElementById(id)).show(); }
    function hideOc(id){ if(BS.Offcanvas){ var i=BS.Offcanvas.getInstance(document.getElementById(id)); if(i)i.hide(); } }

    // Load form data
    $.getJSON(BASE+'master/automations/form-data', function(d){ FD = d; populateTriggers(); });

    function populateTriggers(){
        if(!FD) return;
        var html = '<option value="">Select trigger...</option>';
        FD.triggers.forEach(function(t){
            html += '<option value="'+t.event+'" data-config="'+(t.has_config?'1':'0')+'">'+$('<i>').text(t.label).html()+'</option>';
        });
        $('#abTrigger').html(html);
    }

    // Trigger change — show config
    $('#abTrigger').on('change', function(){
        var ev = $(this).val();
        var trig = FD.triggers.find(function(t){ return t.event === ev; });
        var $cfg = $('#abTriggerConfig');
        if(!trig || !trig.has_config){ $cfg.hide().html(''); return; }
        var html = '<div class="row g-2">';
        if(trig.config_fields.indexOf('field') !== -1) html += '<div class="col-4"><label style="font-size:.68rem">Field</label><input type="text" class="form-control form-control-sm" id="tcField" placeholder="e.g. feedback"></div>';
        if(trig.config_fields.indexOf('from') !== -1) html += '<div class="col-4"><label style="font-size:.68rem">From (* = any)</label><input type="text" class="form-control form-control-sm" id="tcFrom" placeholder="*"></div>';
        if(trig.config_fields.indexOf('to') !== -1) html += '<div class="col-4"><label style="font-size:.68rem">To (* = any)</label><input type="text" class="form-control form-control-sm" id="tcTo" placeholder="Close"></div>';
        if(trig.config_fields.indexOf('tag_id') !== -1){
            html += '<div class="col-6"><label style="font-size:.68rem">Tag</label><select class="form-select form-select-sm" id="tcTagId"><option value="">Any</option>';
            (FD.tags||[]).forEach(function(t){ html += '<option value="'+t.id+'">'+$('<i>').text(t.name).html()+'</option>'; });
            html += '</select></div>';
        }
        html += '</div>';
        $cfg.html(html).show();
    });

    // Add condition row
    var condIdx = 0;
    $('#abAddCond').on('click', function(){ addCondRow(); });
    function addCondRow(data){
        data = data || {};
        var idx = condIdx++;
        var html = '<div class="cond-row" data-idx="'+idx+'">';
        html += '<select class="form-select" style="width:140px" data-role="cond-field"><option value="">Field...</option>';
        (FD.fields||[]).forEach(function(f){ html += '<option value="'+f.key+'"'+(data.field===f.key?' selected':'')+'>'+$('<i>').text(f.label).html()+'</option>'; });
        html += '</select>';
        html += '<select class="form-select" style="width:110px" data-role="cond-op"><option value="">Op...</option>';
        (FD.operators||[]).forEach(function(o){ html += '<option value="'+o+'"'+(data.operator===o?' selected':'')+'>'+o+'</option>'; });
        html += '</select>';
        html += '<input type="text" class="form-control" data-role="cond-val" placeholder="Value" value="'+$('<i>').text(data.value||'').html()+'" style="flex:1">';
        html += '<button type="button" class="btn btn-xs btn-outline-danger cond-del" style="flex-shrink:0"><i class="fas fa-times"></i></button>';
        html += '</div>';
        $('#abConditions').append(html);
    }
    $(document).on('click', '.cond-del', function(){ $(this).closest('.cond-row').remove(); });

    // Add action row
    var actIdx = 0;
    $('#abAddAction').on('click', function(){ addActionRow(); });
    function addActionRow(data){
        data = data || {};
        var idx = actIdx++;
        var html = '<div class="action-row" data-idx="'+idx+'">';
        html += '<select class="form-select" style="width:150px" data-role="act-type" data-idx="'+idx+'"><option value="">Action...</option>';
        html += '<option value="send_email"'+(data.type==='send_email'?' selected':'')+'>Send Email</option>';
        html += '<option value="send_sms"'+(data.type==='send_sms'?' selected':'')+'>Send SMS</option>';
        html += '<option value="send_sms_email"'+(data.type==='send_sms_email'?' selected':'')+'>Send SMS + Email</option>';
        html += '<option value="add_tag"'+(data.type==='add_tag'?' selected':'')+'>Add Tag</option>';
        html += '<option value="remove_tag"'+(data.type==='remove_tag'?' selected':'')+'>Remove Tag</option>';
        html += '<option value="update_field"'+(data.type==='update_field'?' selected':'')+'>Update Field</option>';
        html += '<option value="create_notification"'+(data.type==='create_notification'?' selected':'')+'>Notification</option>';
        html += '</select>';
        html += '<div class="flex-fill" data-role="act-config-'+idx+'"></div>';
        html += '<button type="button" class="btn btn-xs btn-outline-danger act-del" style="flex-shrink:0"><i class="fas fa-times"></i></button>';
        html += '</div>';
        $('#abActions').append(html);
        if(data.type) renderActionConfig(idx, data.type, data);
    }
    $(document).on('click', '.act-del', function(){ $(this).closest('.action-row').remove(); });

    // Action type change
    $(document).on('change', '[data-role="act-type"]', function(){
        var idx = $(this).data('idx');
        renderActionConfig(idx, $(this).val(), {});
    });

    function renderActionConfig(idx, type, data){
        var $wrap = $('[data-role="act-config-'+idx+'"]');
        var html = '';
        if(type === 'send_email'){
            html = '<select class="form-select form-select-sm" data-role="act-template"><option value="">Email Template...</option>';
            (FD.mail_templates||[]).forEach(function(t){ html += '<option value="'+t.template_code+'"'+(data.template_code===t.template_code?' selected':'')+'>'+$('<i>').text(t.name).html()+'</option>'; });
            html += '</select>';
        } else if(type === 'send_sms'){
            html = '<select class="form-select form-select-sm" data-role="act-sms-template"><option value="">SMS Template...</option>';
            (FD.sms_templates||[]).forEach(function(t){ html += '<option value="'+t.template_code+'"'+(data.template_code===t.template_code?' selected':'')+'>'+$('<i>').text(t.name).html()+'</option>'; });
            html += '</select>';
        } else if(type === 'send_sms_email'){
            html = '<div class="d-flex gap-1 flex-wrap">';
            html += '<select class="form-select form-select-sm" data-role="act-template" style="flex:1;min-width:120px"><option value="">Email Template...</option>';
            (FD.mail_templates||[]).forEach(function(t){ html += '<option value="'+t.template_code+'"'+(data.email_template_code===t.template_code?' selected':'')+'>'+$('<i>').text(t.name).html()+'</option>'; });
            html += '</select>';
            html += '<select class="form-select form-select-sm" data-role="act-sms-template" style="flex:1;min-width:120px"><option value="">SMS Template...</option>';
            (FD.sms_templates||[]).forEach(function(t){ html += '<option value="'+t.template_code+'"'+(data.sms_template_code===t.template_code?' selected':'')+'>'+$('<i>').text(t.name).html()+'</option>'; });
            html += '</select></div>';
        } else if(type === 'add_tag' || type === 'remove_tag'){
            html = '<select class="form-select form-select-sm" data-role="act-tag"><option value="">Tag...</option>';
            (FD.tags||[]).forEach(function(t){ html += '<option value="'+t.id+'"'+(String(data.tag_id)===String(t.id)?' selected':'')+'>'+$('<i>').text(t.name).html()+'</option>'; });
            html += '</select>';
        } else if(type === 'update_field'){
            html = '<div class="d-flex gap-1">';
            html += '<select class="form-select form-select-sm" data-role="act-field" style="width:120px"><option value="">Field...</option>';
            (FD.fields||[]).forEach(function(f){ html += '<option value="'+f.key+'"'+(data.field===f.key?' selected':'')+'>'+$('<i>').text(f.label).html()+'</option>'; });
            html += '</select>';
            html += '<input type="text" class="form-control form-control-sm" data-role="act-value" placeholder="New value" value="'+$('<i>').text(data.value||'').html()+'">';
            html += '</div>';
        } else if(type === 'create_notification'){
            html = '<input type="text" class="form-control form-control-sm" data-role="act-message" placeholder="Notification message (use {name}, {lead_id})" value="'+$('<i>').text(data.message||'').html()+'">';
        }
        $wrap.html(html);
    }

    // Collect form data
    function collectFormData(){
        var $f = $('#autoForm');
        var data = {
            id: $f.find('[name="id"]').val(),
            name: $f.find('[name="name"]').val(),
            description: $f.find('[name="description"]').val(),
            trigger_event: $f.find('[name="trigger_event"]').val(),
            run_once_per_lead: $f.find('[name="run_once_per_lead"]').is(':checked') ? 1 : 0,
            priority: $f.find('[name="priority"]').val(),
        };
        // Trigger config
        var tc = {};
        if($('#tcField').length) tc.field = $('#tcField').val();
        if($('#tcFrom').length) tc.from = $('#tcFrom').val();
        if($('#tcTo').length) tc.to = $('#tcTo').val();
        if($('#tcTagId').length && $('#tcTagId').val()) tc.tag_id = $('#tcTagId').val();
        data.trigger_config = JSON.stringify(tc);
        // Conditions
        var conds = [];
        $('#abConditions .cond-row').each(function(){
            var f = $(this).find('[data-role="cond-field"]').val();
            var o = $(this).find('[data-role="cond-op"]').val();
            var v = $(this).find('[data-role="cond-val"]').val();
            if(f && o) conds.push({field:f, operator:o, value:v});
        });
        data.conditions = JSON.stringify({condition: $('[name="cond_match"]:checked').val()||'AND', rules:conds});
        // Actions
        var acts = [];
        $('#abActions .action-row').each(function(){
            var type = $(this).find('[data-role="act-type"]').val();
            if(!type) return;
            var act = {type:type};
            if(type==='send_email') act.template_code = $(this).find('[data-role="act-template"]').val();
            if(type==='send_sms') act.template_code = $(this).find('[data-role="act-sms-template"]').val();
            if(type==='send_sms_email'){ act.email_template_code = $(this).find('[data-role="act-template"]').val(); act.sms_template_code = $(this).find('[data-role="act-sms-template"]').val(); }
            if(type==='add_tag'||type==='remove_tag') act.tag_id = $(this).find('[data-role="act-tag"]').val();
            if(type==='update_field'){ act.field = $(this).find('[data-role="act-field"]').val(); act.value = $(this).find('[data-role="act-value"]').val(); }
            if(type==='create_notification') act.message = $(this).find('[data-role="act-message"]').val();
            acts.push(act);
        });
        data.actions = JSON.stringify(acts);
        return data;
    }

    // New
    $('#addAutoBtn').on('click', function(){
        resetForm();
        $('#autoOcTitle').html('<i class="fas fa-robot me-2" style="color:#8b5cf6"></i>New Automation');
        showOc('autoOc');
    });

    function resetForm(){
        $('#autoForm')[0].reset();
        $('#autoForm [name="id"]').val(0);
        $('#abTriggerConfig').hide().html('');
        $('#abConditions').html('');
        $('#abActions').html('');
        condIdx = 0; actIdx = 0;
    }

    // Edit
    $(document).on('click', '.auto-edit', function(){
        resetForm();
        var a = $(this).data('auto');
        if(typeof a === 'string') a = JSON.parse(a);
        $('#autoForm [name="id"]').val(a.id);
        $('#autoForm [name="name"]').val(a.name);
        $('#autoForm [name="description"]').val(a.description||'');
        $('#autoForm [name="trigger_event"]').val(a.trigger_event).trigger('change');
        $('#autoForm [name="priority"]').val(a.priority||10);
        if(a.run_once_per_lead) $('#autoForm [name="run_once_per_lead"]').prop('checked', true);
        // Trigger config
        var tc = typeof a.trigger_config === 'string' ? JSON.parse(a.trigger_config||'{}') : (a.trigger_config||{});
        setTimeout(function(){
            if(tc.field) $('#tcField').val(tc.field);
            if(tc.from) $('#tcFrom').val(tc.from);
            if(tc.to) $('#tcTo').val(tc.to);
            if(tc.tag_id) $('#tcTagId').val(tc.tag_id);
        }, 100);
        // Conditions
        var conds = typeof a.conditions === 'string' ? JSON.parse(a.conditions||'{}') : (a.conditions||{});
        if(conds.condition==='OR') $('#condOr').prop('checked',true);
        (conds.rules||[]).forEach(function(r){ addCondRow(r); });
        // Actions
        var acts = typeof a.actions === 'string' ? JSON.parse(a.actions||'[]') : (a.actions||[]);
        acts.forEach(function(act){ addActionRow(act); });

        $('#autoOcTitle').html('<i class="fas fa-robot me-2" style="color:#8b5cf6"></i>Edit Automation');
        showOc('autoOc');
    });

    // Save
    $(document).on('click', '#autoSaveBtn', function(){
        var $btn = $(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        var fd = collectFormData();
        appAjax({url:BASE+'master/automations/save', data:fd, onSuccess:function(r){
            $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
            if(r.error==='No'){ hideOc('autoOc'); location.reload(); }
            else if(typeof $.alert==='function') $.alert({title:'Error',content:r.message,type:'red'});
        }});
    });

    // Toggle
    $(document).on('change', '.auto-toggle', function(){
        appAjax({url:BASE+'master/automations/toggle-status', data:{id:$(this).data('id')}, onSuccess:function(r){
            if(r.error==='No') location.reload();
        }});
    });

    // Delete
    $(document).on('click', '.auto-del', function(){
        var id = $(this).data('id');
        $.confirm({title:'Delete Automation',content:'Delete this automation and all its logs?',type:'red',buttons:{
            confirm:{text:'Yes, Delete',btnClass:'btn-danger',action:function(){
                appAjax({url:BASE+'master/automations/delete',data:{id:id},onSuccess:function(r){if(r.error==='No')location.reload();}});
            }},cancel:{text:'No',btnClass:'btn-secondary'}
        }});
    });

    // Duplicate
    $(document).on('click', '.auto-dup', function(){
        appAjax({url:BASE+'master/automations/duplicate',data:{id:$(this).data('id')},onSuccess:function(r){if(r.error==='No')location.reload();}});
    });

    // Logs
    $(document).on('click', '.auto-logs', function(){
        var id = $(this).data('id');
        $('#logsOcBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>');
        showOc('logsOc');
        $.getJSON(BASE+'master/automations/logs/'+id, function(logs){
            if(!logs.length){ $('#logsOcBody').html('<div class="text-center py-4 text-muted">No logs yet</div>'); return; }
            var html = '';
            logs.forEach(function(l){
                var sc = l.status==='success'?'#059669':(l.status==='partial'?'#f59e0b':'#ef4444');
                html += '<div style="padding:8px;border-bottom:1px solid #f5f7fa">';
                html += '<div class="d-flex justify-content-between"><span><strong style="color:'+sc+'">'+l.status.toUpperCase()+'</strong> — Lead #'+l.lead_id+'</span><span style="color:#94a3b8">'+l.executed_at+'</span></div>';
                if(l.error_message) html += '<div style="color:#ef4444;font-size:.72rem">'+$('<i>').text(l.error_message).html()+'</div>';
                html += '<div style="color:#94a3b8;font-size:.66rem">'+l.execution_time_ms+'ms</div>';
                html += '</div>';
            });
            $('#logsOcBody').html(html);
        });
    });
});
</script>
<?= $this->endSection() ?>
