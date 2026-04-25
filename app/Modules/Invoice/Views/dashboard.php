<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<style>
/* Clean list-style DataTable */
#invTable_wrapper .dataTables_length,#invTable_wrapper .dataTables_filter{display:none;}
#invTable{border-collapse:separate;border-spacing:0;}
#invTable thead th{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;padding:12px 14px;border-bottom:1px solid #f1f5f9;background:transparent;}
#invTable tbody td{padding:14px;vertical-align:middle;border-bottom:1px solid #f5f7fa;font-size:.82rem;color:#334155;}
#invTable tbody tr:hover{background:#fafaff;}
#invTable .btn-action{width:30px;height:30px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;font-size:.7rem;border:none;cursor:pointer;transition:all .15s;}
#invTable .btn-action:hover{transform:translateY(-1px);box-shadow:0 2px 8px rgba(0,0,0,.1);}

.dataTables_info{font-size:.76rem;color:#94a3b8;padding:12px 14px !important;}
.dataTables_paginate{padding:8px 14px !important;}
.dataTables_paginate .paginate_button{font-size:.78rem !important;padding:5px 12px !important;border-radius:8px !important;margin:0 2px;}

/* KPI row */
.inv-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:12px;}
@media(max-width:767px){.inv-kpis{grid-template-columns:repeat(2,1fr);}}
.inv-kpi{padding:10px 14px;border-radius:10px;background:#fff;border:1px solid #f0f1f3;}
.inv-kpi-label{font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;}
.inv-kpi-value{font-size:1.05rem;font-weight:800;color:#0f172a;margin-top:1px;}

/* Filter panel */
.inv-filter-panel{display:none;padding:14px 16px;background:#fff;border:1px solid #f0f1f3;border-radius:12px;margin-bottom:12px;}
.inv-filter-panel.show{display:block;}
.inv-filter-row{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;}
.inv-filter-row > div{min-width:0;}
.inv-filter-row label{display:block;font-size:.68rem;font-weight:600;color:#64748b;margin-bottom:2px;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-1 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0" style="font-size:1.15rem">Invoices</h4>
            <small class="text-muted" id="invSubtitle">Supplier invoices</small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary" id="toggleFilters" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-sliders-h me-1"></i>Filters</button>
            <button type="button" class="btn btn-primary" id="addInvoiceBtn" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-plus me-1"></i>Add Invoice</button>
            <a href="<?= site_url('invoice/export?type=supplier') ?>" class="btn btn-outline-success" id="exportBtn" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-file-excel me-1"></i>Export</a>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" id="invTabs" style="border:none;gap:4px">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#t1" data-type="supplier" style="border-radius:8px;font-size:.82rem;font-weight:600;padding:6px 16px"><i class="fas fa-boxes me-1"></i>Supplier</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#t2" data-type="installer" style="border-radius:8px;font-size:.82rem;font-weight:600;padding:6px 16px"><i class="fas fa-hard-hat me-1"></i>Installer</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#t3" data-type="extras" style="border-radius:8px;font-size:.82rem;font-weight:600;padding:6px 16px"><i class="fas fa-tools me-1"></i>Extras</a></li>
    </ul>

    <!-- KPIs -->
    <div class="inv-kpis">
        <div class="inv-kpi"><div class="inv-kpi-label">Total Invoices</div><div class="inv-kpi-value" id="kpiCount">0</div></div>
        <div class="inv-kpi"><div class="inv-kpi-label">Total Amount</div><div class="inv-kpi-value" style="color:#2563eb" id="kpiTotal">$0</div></div>
        <div class="inv-kpi"><div class="inv-kpi-label">Total Paid</div><div class="inv-kpi-value" style="color:#059669" id="kpiPaid">$0</div></div>
        <div class="inv-kpi"><div class="inv-kpi-label">Total Balance</div><div class="inv-kpi-value" style="color:#dc2626" id="kpiBalance">$0</div></div>
    </div>

    <!-- Filter Panel (hidden by default) -->
    <div class="inv-filter-panel" id="filterPanel">
        <div class="inv-filter-row">
            <div style="flex:1;min-width:150px"><label>Vendor</label><select id="fVendor" class="form-select form-select-sm" multiple></select></div>
            <div style="flex:1;min-width:140px"><label>Status</label><select id="fStatus" class="form-select form-select-sm" multiple><option value="New">New</option><option value="Partial Paid">Partial Paid</option><option value="Paid">Paid</option><option value="Overdue">Overdue</option></select></div>
            <div style="width:100px"><label>Verified</label><select id="fVerified" class="form-select form-select-sm"><option value="">All</option><option value="1">Yes</option><option value="0">No</option></select></div>
            <div style="width:120px"><label>Date Type</label><select id="fDateType" class="form-select form-select-sm"><option value="invoice_date">Invoice</option><option value="due_date">Due</option><option value="paid_date">Paid</option></select></div>
            <div style="width:120px"><label>From</label><input type="text" id="fDateFrom" class="form-control form-control-sm js-date-filter" placeholder="From" autocomplete="off"></div>
            <div style="width:120px"><label>To</label><input type="text" id="fDateTo" class="form-control form-control-sm js-date-filter" placeholder="To" autocomplete="off"></div>
            <div class="d-flex gap-1 align-items-end">
                <button type="button" class="btn btn-sm btn-primary" id="applyFilters" style="border-radius:6px"><i class="fas fa-check me-1"></i>Apply</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearFilters" style="border-radius:6px">Clear</button>
            </div>
        </div>
    </div>

    <!-- DataTable Card -->
    <div class="card" style="border:none;box-shadow:0 1px 3px rgba(0,0,0,.04);border-radius:12px;overflow:hidden">
        <div class="card-body" style="padding:0">
            <!-- Search bar inside card -->
            <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-bottom:1px solid #f5f7fa">
                <div class="text-muted" style="font-size:.78rem" id="invRecordCount"></div>
                <div><input type="text" id="invSearchBox" class="form-control form-control-sm" placeholder="Search invoices..." style="width:220px;border-radius:8px;font-size:.8rem;border:1px solid #e5e7eb"></div>
            </div>
            <table id="invTable" class="table table-hover mb-0" style="width:100%">
                <thead><tr>
                    <th style="width:30px">#</th>
                    <th>Lead / Customer</th>
                    <th>Vendor</th>
                    <th>Invoice</th>
                    <th>Amount</th>
                    <th>Paid / Balance</th>
                    <th>Status</th>
                    <th>Added / Paid</th>
                    <th style="width:100px"></th>
                </tr></thead>
            </table>
        </div>
    </div>
</div>

<!-- Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="false" tabindex="-1" id="invOffcanvas" style="width:60%">
    <div class="offcanvas-header" style="background:#f8fafc;border-bottom:1px solid #e5e7eb;padding:12px 16px">
        <h5 class="offcanvas-title fw-bold" style="font-size:.9rem" id="invOcTitle">Invoice</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="invOcBody"></div>
    <div class="offcanvas-footer text-center p-3 border-top" id="invOcFooter" style="display:none">
        <button type="submit" class="btn btn-primary btn-sm px-4" id="invOcSubmit" style="border-radius:8px">Save</button>
        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="offcanvas" style="border-radius:8px">Cancel</button>
    </div>
</div>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
var currentType='supplier', dt;
var vendors={
    supplier:<?= json_encode(array_map(fn($s)=>['id'=>$s['id'],'name'=>$s['name']],$suppliers)) ?>,
    installer:<?= json_encode(array_map(fn($i)=>['id'=>$i['id'],'name'=>$i['alias_name']],$installers)) ?>,
    extras:<?= json_encode(array_map(fn($e)=>['id'=>$e['id'],'name'=>$e['name']],$extras)) ?>
};
var typeLabels = {supplier:'Supplier invoices',installer:'Installer invoices',extras:'Extras invoices'};

$(function(){
    $('.js-date-filter').each(function(){flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});
    $('#fVendor').select2({theme:'bootstrap-5',placeholder:'All vendors',allowClear:true,width:'100%'});
    $('#fStatus').select2({theme:'bootstrap-5',placeholder:'All statuses',allowClear:true,width:'100%'});

    // Toggle filter panel
    $('#toggleFilters').on('click',function(){
        $('#filterPanel').toggleClass('show');
        $(this).toggleClass('active btn-primary btn-outline-secondary');
    });

    // Custom search box
    $('#invSearchBox').on('keyup',function(){ dt.search(this.value).draw(); });

    dt=$('#invTable').DataTable({
        processing:true,serverSide:true,pageLength:25,scrollX:true,autoWidth:false,
        dom:'<"d-none"f>rtip',
        ajax:{url:'<?= site_url("invoice/datatable") ?>',type:'POST',data:function(d){
            d.invoice_for=currentType;
            d.filter_vendors=($('#fVendor').val()||[]).join(',');
            d.filter_statuses=($('#fStatus').val()||[]).join(',');
            d.filter_verified=$('#fVerified').val();
            d.filter_date_type=$('#fDateType').val();
            d.filter_date_from=$('#fDateFrom').val();
            d.filter_date_to=$('#fDateTo').val();
        }},
        columns:[
            {data:null, orderable:false, className:'text-muted', render:function(d,t,r,m){ return m.row+m.settings._iDisplayStart+1; }},
            {data:null, render:function(d){
                var ic = d.has_files ? ' <i class="fas fa-paperclip" style="font-size:.55rem;color:#06b6d4"></i>' : '';
                ic += d.is_verified ? ' <i class="fas fa-check-circle" style="font-size:.55rem;color:#10b981"></i>' : '';
                return '<a href="<?= site_url("salesform/") ?>'+d.lead_id+'" target="_blank" class="fw-bold text-primary">#'+d.lead_id+'</a>'
                    + '<div class="fw-semibold" style="font-size:.82rem">'+escHtml(d.customer)+ic+'</div>';
            }},
            {data:'vendor'},
            {data:null, render:function(d){
                var id=d.invoice_date?new Date(d.invoice_date).toLocaleDateString('en-AU',{day:'2-digit',month:'short',year:'numeric'}):'';
                var dd=d.due_date?new Date(d.due_date).toLocaleDateString('en-AU',{day:'2-digit',month:'short',year:'numeric'}):'';
                return '<div class="fw-semibold">'+escHtml(d.invoice_no||'-')+'</div>'
                    + (id?'<div style="font-size:.68rem;color:#64748b">'+id+(dd?' — '+dd:'')+'</div>':'');
            }},
            {data:null, className:'text-end', render:function(d){
                var a=parseFloat(d.invoice_amt)||0, g=parseFloat(d.gst_amt)||0;
                return '<div class="fw-semibold">$'+a.toFixed(2)+'</div>'+(g>0?'<div style="font-size:.66rem;color:#64748b">GST $'+g.toFixed(2)+'</div>':'');
            }},
            {data:null, className:'text-end', render:function(d){
                var p=parseFloat(d.paid_amount)||0, b=parseFloat(d.balance)||0;
                var h=''; if(p>0) h+='<div class="text-success fw-semibold">$'+p.toFixed(2)+'</div>';
                if(b>0) h+='<div class="text-danger fw-bold">$'+b.toFixed(2)+'</div>';
                return h||'<span class="text-muted">-</span>';
            }},
            {data:null, render:function(d){
                var c={'New':'background:#ecfdf5;color:#059669','Partial Paid':'background:#eff6ff;color:#2563eb','Paid':'background:#fef2f2;color:#dc2626','Overdue':'background:#fefce8;color:#92400e'};
                return '<span style="display:inline-block;padding:3px 10px;border-radius:50px;font-size:.68rem;font-weight:600;white-space:nowrap;'+(c[d.status]||'background:#f1f5f9;color:#64748b')+'">'+d.status+'</span>';
            }},
            {data:null, render:function(d){
                var h='<div style="font-size:.74rem">'+escHtml(d.created_by||'-')+'</div>';
                if(d.created_at) h+='<div style="font-size:.64rem;color:#94a3b8">'+new Date(d.created_at).toLocaleDateString('en-AU',{day:'2-digit',month:'short'})+'</div>';
                if(d.paid_by_html) h+='<div style="margin-top:3px;padding-top:3px;border-top:1px dashed #eee;font-size:.68rem">'+d.paid_by_html+'</div>';
                return h;
            }},
            {data:null, orderable:false, render:function(d){
                var h='<div class="d-flex gap-1">';
                if(d.is_verified){
                    if(d.status!=='Paid') h+='<span class="btn-action" style="background:#fff7ed;color:#f59e0b" onclick="editInv('+d.id+')" title="Edit"><i class="fas fa-pencil-alt"></i></span>';
                    h+='<span class="btn-action" style="background:#ecfdf5;color:#059669" onclick="payInv('+d.id+')" title="Pay"><i class="fas fa-dollar-sign"></i></span>';
                    h+='<span class="btn-action" style="background:#eff6ff;color:#3b82f6" onclick="verifyInv('+d.id+',0)" title="Unverify"><i class="fas fa-lock-open"></i></span>';
                    if(d.status!=='Paid') h+='<span class="btn-action" style="background:#fef2f2;color:#ef4444" onclick="delInv('+d.id+')" title="Delete"><i class="fas fa-trash"></i></span>';
                } else {
                    h+='<span class="btn-action" style="background:#ecfdf5;color:#059669" onclick="verifyInv('+d.id+',1)" title="Verify"><i class="fas fa-check"></i></span>';
                    h+='<span class="btn-action" style="background:#fef2f2;color:#ef4444" onclick="delInv('+d.id+')" title="Delete"><i class="fas fa-trash"></i></span>';
                }
                return h+'</div>';
            }}
        ],
        order:[[0,'desc']],
        drawCallback:function(s){
            loadSummary();
            var info = s._iRecordsDisplay || 0;
            $('#invRecordCount').text(info+' invoice'+(info!==1?'s':''));
        }
    });

    function populateVendors(){
        var list=vendors[currentType]||[];
        var html='';list.forEach(function(v){html+='<option value="'+v.id+'">'+escHtml(v.name)+'</option>';});
        $('#fVendor').html(html).val(null).trigger('change');
    }
    populateVendors();

    $('#invTabs .nav-link').on('shown.bs.tab',function(){
        currentType=$(this).data('type');
        $('#invSubtitle').text(typeLabels[currentType]||'');
        updateExportLink();populateVendors();clearAllFilters();dt.ajax.reload();
    });

    function updateExportLink(){
        var p='type='+currentType;
        var fv=$('#fVendor').val()||[];if(fv.length)p+='&vendors='+fv.join(',');
        var fs=$('#fStatus').val()||[];if(fs.length)p+='&statuses='+encodeURIComponent(fs.join(','));
        if($('#fVerified').val()!=='')p+='&verified='+$('#fVerified').val();
        if($('#fDateFrom').val())p+='&date_type='+$('#fDateType').val()+'&date_from='+$('#fDateFrom').val();
        if($('#fDateTo').val())p+='&date_to='+$('#fDateTo').val();
        $('#exportBtn').attr('href','<?= site_url("invoice/export") ?>?'+p);
    }

    $('#applyFilters').on('click',function(){dt.ajax.reload();loadSummary();updateExportLink();});
    $('#clearFilters').on('click',function(){clearAllFilters();dt.ajax.reload();loadSummary();updateExportLink();});
    function clearAllFilters(){
        $('#fVendor').val(null).trigger('change');$('#fStatus').val(null).trigger('change');
        $('#fVerified').val('');$('#fDateType').val('invoice_date');
        $('#fDateFrom').val('');$('#fDateTo').val('');
        if($('#fDateFrom')[0]._flatpickr)$('#fDateFrom')[0]._flatpickr.clear();
        if($('#fDateTo')[0]._flatpickr)$('#fDateTo')[0]._flatpickr.clear();
    }

    function loadSummary(){
        $.post('<?= site_url("invoice/summary") ?>',{invoice_for:currentType},function(r){
            if(r.error!=='No')return;var s=r.summary;
            $('#kpiCount').text(s.cnt);$('#kpiTotal').text('$'+parseFloat(s.total).toFixed(2));
            $('#kpiPaid').text('$'+parseFloat(s.paid).toFixed(2));$('#kpiBalance').text('$'+parseFloat(s.balance).toFixed(2));
        },'json');
    }

    function openOc(title,url,postData,showFooter){
        $('#invOcTitle').text(title);$('#invOcBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>');
        $('#invOcFooter').toggle(!!showFooter);
        new bootstrap.Offcanvas(document.getElementById('invOffcanvas')).show();
        $.post(url,postData,function(html){$('#invOcBody').html(html);$('#invOcBody .js-date').each(function(){flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});},'html');
    }

    // Global functions for inline onclick
    window.editInv=function(id){openOc('Edit Invoice','<?= site_url("invoice/form") ?>',{id:id,invoice_for:currentType},true);};
    window.payInv=function(id){openOc('Payments','<?= site_url("invoice/payment-form") ?>',{id:id},false);};
    window.verifyInv=function(id,v){appAjax({url:'<?= site_url("invoice/verify") ?>',data:{id:id,verified:v},onSuccess:function(r){if(r.error==='No')dt.ajax.reload();}});};
    window.delInv=function(id){$.confirm({title:'Delete Invoice',content:'Delete this invoice and all payments?',type:'red',buttons:{confirm:{text:'Delete',btnClass:'btn-danger',action:function(){appAjax({url:'<?= site_url("invoice/delete") ?>',data:{id:id},onSuccess:function(r){if(r.error==='No')dt.ajax.reload();}});}},cancel:function(){}}});};

    $('#addInvoiceBtn').on('click',function(){openOc('Add '+currentType.charAt(0).toUpperCase()+currentType.slice(1)+' Invoice','<?= site_url("invoice/form") ?>',{invoice_for:currentType},true);});

    // Save with FormData
    $(document).on('click','#invOcSubmit',function(){
        var $form=$('#invOcBody form');if(!$form.length)return;
        var $btn=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        var fd=new FormData($form[0]);
        $('#invOcBody .invalid-feedback').remove();$('#invOcBody .is-invalid').removeClass('is-invalid');
        $.ajax({url:'<?= site_url("invoice/save") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
            success:function(r){$btn.prop('disabled',false).html('Save');
                if(r.error==='No'){bootstrap.Offcanvas.getInstance(document.getElementById('invOffcanvas'))?.hide();dt.ajax.reload();if(typeof show_success_alert==='function')show_success_alert('Saved',r.message);}
                else if(r.errors){Object.keys(r.errors).forEach(function(f){var $el=$('#invOcBody [name="'+f+'"]');if($el.length){$el.addClass('is-invalid');$el.closest('div').append('<div class="invalid-feedback d-block" style="font-size:.72rem">'+escHtml(r.errors[f])+'</div>');}});$.alert({title:'Validation',content:r.message,type:'orange'});}
                else{$.alert({title:'Error',content:r.message,type:'red'});}
            },error:function(){$btn.prop('disabled',false).html('Save');}
        });
    });

    // Payment handlers
    $(document).on('click','#recPayBtn',function(){var $form=$('#paymentRecForm');var $btn=$(this).prop('disabled',true);
        appAjax({url:'<?= site_url("invoice/record-payment") ?>',data:$form.serialize(),onSuccess:function(r){$btn.prop('disabled',false);
            if(r.error==='No'){var iid=$form.find('[name="invoice_id"]').val();$.post('<?= site_url("invoice/payment-form") ?>',{id:iid},function(html){$('#invOcBody').html(html);$('#invOcBody .js-date').each(function(){flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});},'html');dt.ajax.reload();}
            else{$.alert({title:'Error',content:r.message,type:'red'});}}});
    });
    $(document).on('click','.del-pay-btn',function(){var pid=$(this).data('id'),iid=$(this).data('iid');
        $.confirm({title:'Delete Payment',content:'Remove?',type:'red',buttons:{confirm:{text:'Delete',btnClass:'btn-danger',action:function(){appAjax({url:'<?= site_url("invoice/delete-payment") ?>',data:{id:pid,invoice_id:iid},onSuccess:function(r){if(r.error==='No'){$.post('<?= site_url("invoice/payment-form") ?>',{id:iid},function(html){$('#invOcBody').html(html);},'html');dt.ajax.reload();}}});}},cancel:function(){}}});
    });

    // File delete
    $(document).on('click','.inv-file-del',function(){var fid=$(this).data('fid'),$el=$(this).closest('.d-flex');
        $.confirm({title:'Delete File',content:'Remove?',type:'red',buttons:{confirm:{text:'Delete',btnClass:'btn-danger',action:function(){appAjax({url:'<?= site_url("invoice/delete-file") ?>',data:{id:fid},onSuccess:function(r){if(r.error==='No')$el.fadeOut(200,function(){$el.remove();});}});}},cancel:function(){}}});
    });

    // Copy address
    $(document).on('click','.inv-copy-addr',function(e){e.stopPropagation();
        var txt=$(this).data('addr');if(txt)navigator.clipboard.writeText(txt).then(function(){if(typeof show_success_alert==='function')show_success_alert('Copied','Address copied.');});
    });

    // Lead search
    var lsT;
    $(document).on('input','#invLeadSearch',function(){var q=$(this).val().trim(),$r=$('#invLeadResults');clearTimeout(lsT);if(q.length<2){$r.hide();return;}
        lsT=setTimeout(function(){$.getJSON('<?= site_url("invoice/search-lead") ?>',{q:q},function(rows){
            if(!rows.length){$r.html('<div style="padding:8px;font-size:.78rem;color:#94a3b8;text-align:center">No results</div>').show();return;}
            var h='';rows.forEach(function(r){var nm=((r.first_name||'')+' '+(r.last_name||'')).trim();var ph=r.phone_no||r.mobile_no||'';
                h+='<div class="inv-lead-row" data-id="'+r.id+'" data-label="#'+r.id+' — '+escHtml(nm)+'" style="padding:6px 10px;cursor:pointer;border-bottom:1px solid #f3f4f6;font-size:.78rem"><span style="font-weight:700">#'+r.id+'</span> '+escHtml(nm)+(ph?' <span style="color:#94a3b8;font-size:.7rem">'+escHtml(ph)+'</span>':'')+'</div>';});
            $r.html(h).show();});},250);
    });
    $(document).on('click','.inv-lead-row',function(){$('#invLeadId').val($(this).data('id'));$('#invLeadSearch').val($(this).data('label'));$('#invLeadResults').hide();});
    $(document).on('click',function(e){if(!$(e.target).closest('#invLeadSearch,#invLeadResults').length)$('#invLeadResults').hide();});

    loadSummary();
});
</script>
<?= $this->endSection() ?>
