<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.cs-page{margin:0 auto;}
.cs-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.cs-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;gap:8px;}
.cs-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.cs-card-body{padding:14px 16px;}
.cs-row{display:flex;align-items:center;justify-content:space-between;padding:6px 10px;background:var(--bs-gray-50,#f9fafb);border-radius:6px;margin-bottom:4px;font-size:.84rem;}
.cs-row .cs-name{font-weight:600;color:var(--bs-heading-color);}
.cs-row .cs-acts{display:flex;gap:4px;}
.cs-btn{width:26px;height:26px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;font-size:.65rem;border:none;cursor:pointer;color:#fff;transition:all .15s;}
.cs-btn:hover{transform:scale(1.1);}
.cs-btn-edit{background:var(--bs-primary);}
.cs-btn-del{background:#ef4444;}
.cs-add{display:flex;gap:6px;margin-top:8px;}
.cs-add input,.cs-add select{border-radius:6px;font-size:.82rem;flex:1;}
.cs-color{width:32px;height:32px;border:none;border-radius:6px;cursor:pointer;padding:0;}
.cs-sla-row{display:flex;gap:8px;align-items:center;padding:8px 10px;background:var(--bs-gray-50);border-radius:6px;margin-bottom:4px;}
.cs-sla-row .lbl{font-weight:600;font-size:.82rem;min-width:70px;}
.cs-sla-row input{width:70px;border-radius:6px;font-size:.82rem;text-align:center;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="cs-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Configure complaint system settings</small>
        </div>
        <a href="<?= site_url('complaint') ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>

    <div class="row g-3">
        <!-- Ticket Statuses -->
        <div class="col-lg-6">
            <div class="cs-card">
                <div class="cs-card-head"><i class="fas fa-tags" style="opacity:.7"></i><h6>Ticket Statuses</h6></div>
                <div class="cs-card-body">
                    <?php foreach($ticketStatuses as $ts): ?>
                    <div class="cs-row">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:12px;height:12px;border-radius:3px;background:<?= esc($ts['color']) ?>"></div>
                            <span class="cs-name"><?= esc($ts['name']) ?></span>
                            <?php if((int)$ts['is_default']):?><span style="font-size:.6rem;padding:1px 4px;border-radius:3px;background:var(--bs-primary-bg-subtle);color:var(--bs-primary);font-weight:600">Default</span><?php endif;?>
                            <?php if((int)$ts['is_closed']):?><span style="font-size:.6rem;padding:1px 4px;border-radius:3px;background:#f1f5f9;color:#64748b;font-weight:600">Closed</span><?php endif;?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="cs-add">
                        <input type="text" id="tsName" class="form-control form-control-sm" placeholder="Status name">
                        <input type="color" id="tsColor" class="cs-color" value="#64748b">
                        <button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="addTicketStatus()"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLA Rules -->
        <div class="col-lg-6">
            <div class="cs-card">
                <div class="cs-card-head"><i class="fas fa-stopwatch" style="opacity:.7"></i><h6>SLA Rules (Business Hours)</h6></div>
                <div class="cs-card-body">
                    <?php foreach($slaRules as $sla): ?>
                    <div class="cs-sla-row">
                        <div class="lbl"><?= esc($sla['priority']) ?></div>
                        <span style="font-size:.72rem;color:var(--bs-secondary-color)">Response:</span>
                        <input type="number" class="form-control form-control-sm sla-resp" data-priority="<?= esc($sla['priority']) ?>" value="<?= (int)$sla['response_hours'] ?>">
                        <span style="font-size:.72rem;color:var(--bs-secondary-color)">h | Resolution:</span>
                        <input type="number" class="form-control form-control-sm sla-res" data-priority="<?= esc($sla['priority']) ?>" value="<?= (int)$sla['resolution_hours'] ?>">
                        <span style="font-size:.72rem;color:var(--bs-secondary-color)">h</span>
                        <button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.68rem;padding:2px 8px" onclick="saveSla(this)"><i class="fas fa-save"></i></button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Sources -->
        <div class="col-lg-4">
            <div class="cs-card">
                <div class="cs-card-head"><i class="fas fa-phone-alt" style="opacity:.7"></i><h6>Sources</h6></div>
                <div class="cs-card-body">
                    <?php foreach($sources as $s): if(!(int)$s['status']) continue; ?>
                    <div class="cs-row"><span class="cs-name"><?= esc($s['source']) ?></span><div class="cs-acts"><button class="cs-btn cs-btn-del" onclick="masterDel('source','source',<?= $s['id'] ?>)"><i class="fas fa-times"></i></button></div></div>
                    <?php endforeach; ?>
                    <div class="cs-add"><input type="text" id="srcName" class="form-control form-control-sm" placeholder="New source"><button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="masterAdd('source','source','srcName')"><i class="fas fa-plus"></i></button></div>
                </div>
            </div>
        </div>

        <!-- Purposes -->
        <div class="col-lg-4">
            <div class="cs-card">
                <div class="cs-card-head"><i class="fas fa-tag" style="opacity:.7"></i><h6>Purposes / Categories</h6></div>
                <div class="cs-card-body">
                    <?php foreach($purposes as $p): if(!(int)$p['status']) continue; ?>
                    <div class="cs-row"><span class="cs-name"><?= esc($p['purpose']) ?></span><div class="cs-acts"><button class="cs-btn cs-btn-del" onclick="masterDel('purpose','purpose',<?= $p['id'] ?>)"><i class="fas fa-times"></i></button></div></div>
                    <?php endforeach; ?>
                    <div class="cs-add"><input type="text" id="purName" class="form-control form-control-sm" placeholder="New purpose"><button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="masterAdd('purpose','purpose','purName')"><i class="fas fa-plus"></i></button></div>
                </div>
            </div>
        </div>

        <!-- Warranty Statuses -->
        <div class="col-lg-4">
            <div class="cs-card">
                <div class="cs-card-head"><i class="fas fa-shield-alt" style="opacity:.7"></i><h6>Warranty Statuses</h6></div>
                <div class="cs-card-body">
                    <?php foreach($warrantyStatuses as $ws): if(!(int)$ws['status']) continue; ?>
                    <div class="cs-row"><span class="cs-name"><?= esc($ws['name']) ?></span><div class="cs-acts"><button class="cs-btn cs-btn-del" onclick="masterDel('warranty-status','name',<?= $ws['id'] ?>)"><i class="fas fa-times"></i></button></div></div>
                    <?php endforeach; ?>
                    <div class="cs-add"><input type="text" id="wsName" class="form-control form-control-sm" placeholder="New status"><button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="masterAdd('warranty-status','name','wsName')"><i class="fas fa-plus"></i></button></div>
                </div>
            </div>
        </div>

        <!-- Document Categories -->
        <div class="col-lg-4">
            <div class="cs-card">
                <div class="cs-card-head"><i class="fas fa-folder" style="opacity:.7"></i><h6>Document Categories</h6></div>
                <div class="cs-card-body">
                    <?php foreach($docCategories as $dc): if(!(int)$dc['status']) continue; ?>
                    <div class="cs-row"><span class="cs-name"><?= esc($dc['name']) ?></span><div class="cs-acts"><button class="cs-btn cs-btn-del" onclick="masterDel('doc-category','name',<?= $dc['id'] ?>)"><i class="fas fa-times"></i></button></div></div>
                    <?php endforeach; ?>
                    <div class="cs-add"><input type="text" id="dcName" class="form-control form-control-sm" placeholder="New category"><button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="masterAdd('doc-category','name','dcName')"><i class="fas fa-plus"></i></button></div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<script>
function masterAdd(endpoint, field, inputId){
    var val=$('#'+inputId).val().trim();
    if(!val){$.alert('Value required.');return;}
    var d={action:'add'};d[field]=val;
    appAjax({url:'<?= site_url("complaint/settings/") ?>'+endpoint,data:d,
        onSuccess:function(r){if(r.error==='No'){show_success_alert('Added',r.message);setTimeout(function(){location.reload();},400);}else showAjaxError('Error',r.message);}});
}
function masterDel(endpoint, field, id){
    $.confirm({title:'Delete?',content:'Are you sure?',buttons:{
        yes:{text:'Delete',btnClass:'btn-danger',action:function(){
            appAjax({url:'<?= site_url("complaint/settings/") ?>'+endpoint,data:{action:'delete',id:id},
                onSuccess:function(r){if(r.error==='No')setTimeout(function(){location.reload();},300);}});
        }},cancel:{}}});
}
function addTicketStatus(){
    var name=$('#tsName').val().trim(),color=$('#tsColor').val();
    if(!name){$.alert('Name required.');return;}
    appAjax({url:'<?= site_url("complaint/settings/ticket-status") ?>',data:{action:'add',name:name,color:color},
        onSuccess:function(r){if(r.error==='No')setTimeout(function(){location.reload();},300);}});
}
function saveSla(btn){
    var $row=$(btn).closest('.cs-sla-row');
    var priority=$row.find('.sla-resp').data('priority');
    appAjax({url:'<?= site_url("complaint/settings/sla") ?>',data:{priority:priority,response_hours:$row.find('.sla-resp').val(),resolution_hours:$row.find('.sla-res').val()},
        onSuccess:function(r){if(r.error==='No')show_success_alert('Saved','SLA updated');}});
}
</script>

<?= $this->endSection() ?>
