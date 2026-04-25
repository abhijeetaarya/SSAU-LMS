<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<style>
#stcTable_wrapper .dataTables_length,#stcTable_wrapper .dataTables_filter{display:none;}
#stcTable{border-collapse:separate;border-spacing:0;}
#stcTable thead th{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;padding:10px 12px;border-bottom:1px solid #f1f5f9;background:transparent;}
#stcTable tbody td{padding:10px 12px;vertical-align:middle;border-bottom:1px solid #f5f7fa;font-size:.8rem;color:#334155;}
#stcTable tbody tr:hover{background:#fafaff;}
.dataTables_info{font-size:.76rem;color:#94a3b8;padding:12px 14px !important;}
.dataTables_paginate{padding:8px 14px !important;}
.dataTables_paginate .paginate_button{font-size:.78rem !important;padding:5px 12px !important;border-radius:8px !important;margin:0 2px;}
.stc-kpis{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-bottom:12px;}
@media(max-width:900px){.stc-kpis{grid-template-columns:repeat(3,1fr);}}
@media(max-width:600px){.stc-kpis{grid-template-columns:repeat(2,1fr);}}
.stc-kpi{padding:10px 14px;border-radius:10px;background:#fff;border:1px solid #f0f1f3;}
.stc-kpi-label{font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;}
.stc-kpi-value{font-size:1.05rem;font-weight:800;color:#0f172a;margin-top:1px;}
.stc-filter-panel{display:none;padding:14px 16px;background:#fff;border:1px solid #f0f1f3;border-radius:12px;margin-bottom:12px;}
.stc-filter-panel.show{display:block;}
.stc-filter-row{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;}
.stc-filter-row > div{min-width:0;}
.stc-filter-row label{display:block;font-size:.68rem;font-weight:600;color:#64748b;margin-bottom:2px;}
/* Inline edit */
.stc-inline-edit{cursor:pointer;border-bottom:1px dashed #cbd5e1;padding-bottom:1px;}
.stc-inline-edit:hover{color:#2563eb;border-color:#2563eb;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-1 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0" style="font-size:1.15rem"><i class="fas fa-sun me-2" style="color:#f59e0b"></i>STC Management</h4>
            <small class="text-muted" id="stcSubtitle"><?= $defaultType === 'battery' ? 'Battery' : 'Panel' ?> STCs</small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary" id="toggleFilters" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-sliders-h me-1"></i>Filters</button>
            <a href="<?= site_url('stc/export?stc_type=' . ($defaultType ?? 'panel')) ?>" class="btn btn-outline-success" id="exportBtn" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-file-excel me-1"></i>Export</a>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" id="stcTabs" style="border:none;gap:4px">
        <li class="nav-item"><a class="nav-link <?= ($defaultType ?? 'panel') === 'panel' ? 'active' : '' ?>" data-bs-toggle="tab" href="#tp" data-type="panel" style="border-radius:8px;font-size:.82rem;font-weight:600;padding:6px 16px"><i class="fas fa-solar-panel me-1"></i>Panel STC</a></li>
        <li class="nav-item"><a class="nav-link <?= ($defaultType ?? 'panel') === 'battery' ? 'active' : '' ?>" data-bs-toggle="tab" href="#tb" data-type="battery" style="border-radius:8px;font-size:.82rem;font-weight:600;padding:6px 16px"><i class="fas fa-battery-three-quarters me-1"></i>Battery STC</a></li>
    </ul>

    <!-- KPIs -->
    <div class="stc-kpis">
        <div class="stc-kpi"><div class="stc-kpi-label">Total Records</div><div class="stc-kpi-value" id="kpiCount">0</div></div>
        <div class="stc-kpi"><div class="stc-kpi-label">Total STCs</div><div class="stc-kpi-value" style="color:#7c3aed" id="kpiStcs">0</div></div>
        <div class="stc-kpi"><div class="stc-kpi-label">Expected</div><div class="stc-kpi-value" style="color:#2563eb" id="kpiExpected">$0</div></div>
        <div class="stc-kpi"><div class="stc-kpi-label">Received</div><div class="stc-kpi-value" style="color:#059669" id="kpiReceived">$0</div></div>
        <div class="stc-kpi"><div class="stc-kpi-label">Balance</div><div class="stc-kpi-value" style="color:#dc2626" id="kpiBalance">$0</div></div>
    </div>

    <!-- Filter Panel -->
    <div class="stc-filter-panel" id="filterPanel">
        <div class="stc-filter-row mb-2">
            <div style="flex:1;min-width:160px"><label>Supplier</label><select id="fSupplier" class="form-select form-select-sm" multiple>
                <?php foreach($suppliers as $s):?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach;?>
            </select></div>
            <div style="flex:1;min-width:140px"><label>State</label><select id="fState" class="form-select form-select-sm" multiple>
                <?php foreach($states as $st):?><option value="<?= $st ?>"><?= $st ?></option><?php endforeach;?>
            </select></div>
            <div style="width:140px"><label>Partially Received</label><select id="fPartial" class="form-select form-select-sm"><option value="">All</option><option value="1">Yes</option></select></div>
        </div>
        <div class="stc-filter-row mb-2">
            <div style="width:110px"><label>Sale From</label><input type="text" id="fSaleFrom" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Sale To</label><input type="text" id="fSaleTo" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Install From</label><input type="text" id="fInstFrom" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Install To</label><input type="text" id="fInstTo" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Submitted From</label><input type="text" id="fSubFrom" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Submitted To</label><input type="text" id="fSubTo" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Received From</label><input type="text" id="fRcvFrom" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
            <div style="width:110px"><label>Received To</label><input type="text" id="fRcvTo" class="form-control form-control-sm js-date-filter" autocomplete="off"></div>
        </div>
        <div class="d-flex gap-1">
            <button type="button" class="btn btn-sm btn-primary" id="applyFilters" style="border-radius:6px"><i class="fas fa-check me-1"></i>Apply</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearFilters" style="border-radius:6px">Clear</button>
        </div>
    </div>

    <!-- DataTable -->
    <div class="card" style="border:none;box-shadow:0 1px 3px rgba(0,0,0,.04);border-radius:12px;overflow:hidden">
        <div class="card-body" style="padding:0">
            <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-bottom:1px solid #f5f7fa">
                <div class="text-muted" style="font-size:.78rem" id="stcRecordCount"></div>
                <div><input type="text" id="stcSearchBox" class="form-control form-control-sm" placeholder="Search..." style="width:220px;border-radius:8px;font-size:.8rem;border:1px solid #e5e7eb"></div>
            </div>
            <table id="stcTable" class="table table-hover mb-0" style="width:100%">
                <thead><tr>
                    <th style="width:28px">#</th>
                    <th>Lead / Customer</th>
                    <th>kW</th>
                    <th>Submitted To</th>
                    <th>STCs</th>
                    <th>Submitted</th>
                    <th>Receipt / Received</th>
                    <th>Expected</th>
                    <th>Received</th>
                    <th>PVD / Bulk ID</th>
                    <th>Audit / Sold</th>
                    <th style="width:70px"></th>
                </tr></thead>
            </table>
        </div>
    </div>
</div>

<!-- STC Form Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="true" tabindex="-1" id="stcOc" style="width:580px">
    <div class="offcanvas-header" style="background:#f8fafc;border-bottom:1px solid #e8ecf1;padding:12px 16px">
        <h6 class="offcanvas-title fw-bold" id="stcOcTitle" style="font-size:.88rem">STC Details</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="stcOcBody" style="padding:14px 16px">
        <div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>
    </div>
    <div class="offcanvas-footer text-end p-3 border-top" style="background:#f8fafc">
        <button type="button" class="btn btn-sm btn-outline-secondary px-3 me-1" data-bs-dismiss="offcanvas" style="border-radius:8px">Cancel</button>
        <button type="button" class="btn btn-sm btn-primary px-4" id="stcSaveBtn" style="border-radius:8px;font-weight:600"><i class="fas fa-check me-1"></i>Save</button>
    </div>
</div>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function(){
    var currentType = '<?= esc($defaultType ?? 'panel') ?>';
    var BASE = '<?= site_url() ?>';

    // Select2
    $('#fSupplier,#fState').select2({theme:'bootstrap-5',placeholder:'All',allowClear:true,width:'100%'});
    // Date pickers
    $('.js-date-filter').each(function(){ flatpickr(this,{dateFormat:'Y-m-d',allowInput:true}); });

    // Toggle filters
    $('#toggleFilters').on('click',function(){ $('#filterPanel').toggleClass('show'); });

    // Tabs
    $('#stcTabs a[data-bs-toggle="tab"]').on('shown.bs.tab',function(){
        currentType = $(this).data('type');
        $('#stcSubtitle').text(currentType==='battery'?'Battery STCs':'Panel STCs');
        dt.ajax.reload();
        loadSummary();
        updateExportLink();
    });

    // DataTable
    var dt = $('#stcTable').DataTable({
        processing:true, serverSide:true, pageLength:25, order:[[5,'desc']],
        ajax:{ url:BASE+'stc/datatable', type:'POST',
            data:function(d){
                d.stc_type = currentType;
                d.filter_suppliers = ($('#fSupplier').val()||[]).join(',');
                d.filter_states = ($('#fState').val()||[]).join(',');
                d.filter_partial = $('#fPartial').val();
                d.filter_sale_date_from = $('#fSaleFrom').val();
                d.filter_sale_date_to = $('#fSaleTo').val();
                d.filter_install_date_from = $('#fInstFrom').val();
                d.filter_install_date_to = $('#fInstTo').val();
                d.filter_submitted_date_from = $('#fSubFrom').val();
                d.filter_submitted_date_to = $('#fSubTo').val();
                d.filter_received_date_from = $('#fRcvFrom').val();
                d.filter_received_date_to = $('#fRcvTo').val();
            }
        },
        columns:[
            {data:null, orderable:false, render:function(d,t,r,m){return m.row+m.settings._iDisplayStart+1;}},
            {data:null, render:function(d){
                return '<div style="font-weight:700;color:#0f172a">#'+d.lead_id+'</div>'+
                       '<div style="font-size:.72rem;color:#64748b">'+escHtml(d.customer)+'</div>'+
                       '<div style="font-size:.66rem;color:#94a3b8">'+escHtml(d.suburb)+' '+escHtml(d.state)+'</div>';
            }},
            {data:'kw', render:function(d){return '<span style="font-weight:700;color:#f59e0b">'+parseFloat(d).toFixed(1)+' kW</span>';}},
            {data:'submitted_to'},
            {data:'no_of_stc', render:function(d){return '<span style="font-weight:700">'+d+'</span>';}},
            {data:'submitted_date', render:function(d){return d?fmtDate(d):'-';}},
            {data:null, render:function(d){
                var h = d.receipt_id ? '<div style="font-weight:600">'+escHtml(d.receipt_id)+'</div>' : '';
                h += d.received_date ? '<div style="font-size:.7rem;color:#059669">'+fmtDate(d.received_date)+'</div>' : '<div style="font-size:.7rem;color:#94a3b8">-</div>';
                return h;
            }},
            {data:'expected_price', render:function(d){return '<span style="font-weight:700;color:#2563eb">$'+parseFloat(d).toFixed(2)+'</span>';}},
            {data:'total_amount', render:function(d){return d>0?'<span style="font-weight:700;color:#059669">$'+parseFloat(d).toFixed(2)+'</span>':'<span style="color:#94a3b8">-</span>';}},
            {data:null, orderable:false, render:function(d){
                var h = '';
                h += '<span class="stc-inline-edit" data-id="'+d.id+'" data-field="pvd_number" data-val="'+escAttr(d.pvd_number)+'" title="Click to edit PVD">'+(d.pvd_number||'<i class="fas fa-pen" style="font-size:.58rem;color:#cbd5e1"></i>')+'</span>';
                h += '<br><span class="stc-inline-edit" data-id="'+d.id+'" data-field="bulk_upload_id" data-val="'+escAttr(d.bulk_upload_id)+'" title="Click to edit Bulk ID" style="font-size:.72rem;color:#64748b">'+(d.bulk_upload_id||'<i class="fas fa-pen" style="font-size:.58rem;color:#cbd5e1"></i>')+'</span>';
                return h;
            }},
            {data:null, orderable:false, render:function(d){
                var h = '<span class="stc-inline-edit" data-id="'+d.id+'" data-field="audit_fee_paid_date" data-val="'+escAttr(d.audit_fee_paid_date)+'" data-type="date" title="Audit Fee Paid">'+(d.audit_fee_paid_date?fmtDate(d.audit_fee_paid_date):'<i class="fas fa-calendar-plus" style="font-size:.6rem;color:#cbd5e1"></i>')+'</span>';
                h += '<br><span class="stc-inline-edit" data-id="'+d.id+'" data-field="stc_sold_date" data-val="'+escAttr(d.stc_sold_date)+'" data-type="date" title="STC Sold" style="font-size:.72rem;color:#64748b">'+(d.stc_sold_date?fmtDate(d.stc_sold_date):'<i class="fas fa-calendar-plus" style="font-size:.6rem;color:#cbd5e1"></i>')+'</span>';
                return h;
            }},
            {data:null, orderable:false, render:function(d){
                return '<div class="d-flex gap-1 justify-content-center">'+
                    '<button class="btn btn-xs btn-outline-primary stc-edit-btn" data-id="'+d.id+'" data-lid="'+d.lead_id+'" title="Edit" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-pen"></i></button>'+
                    '<button class="btn btn-xs btn-outline-danger stc-del-btn" data-id="'+d.id+'" title="Delete" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-trash"></i></button>'+
                '</div>';
            }}
        ],
        drawCallback:function(s){
            $('#stcRecordCount').text(s._iRecordsDisplay+' records');
        },
        language:{emptyTable:'No STC records found',zeroRecords:'No matching records'}
    });

    // Search
    var sT;
    $('#stcSearchBox').on('input',function(){clearTimeout(sT);var v=$(this).val();sT=setTimeout(function(){dt.search(v).draw();},400);});

    // Summary
    function loadSummary(){
        var fd = {stc_type:currentType};
        // pass filters
        fd.filter_suppliers = ($('#fSupplier').val()||[]).join(',');
        fd.filter_states = ($('#fState').val()||[]).join(',');
        fd.filter_partial = $('#fPartial').val();
        fd.filter_sale_date_from=$('#fSaleFrom').val();fd.filter_sale_date_to=$('#fSaleTo').val();
        fd.filter_submitted_date_from=$('#fSubFrom').val();fd.filter_submitted_date_to=$('#fSubTo').val();
        fd.filter_received_date_from=$('#fRcvFrom').val();fd.filter_received_date_to=$('#fRcvTo').val();
        $.post(BASE+'stc/summary',fd,function(r){
            if(r.error!=='No')return;var s=r.summary;
            $('#kpiCount').text(s.cnt);
            $('#kpiStcs').text(parseInt(s.total_stcs).toLocaleString());
            $('#kpiExpected').text('$'+parseFloat(s.total_expected).toFixed(2));
            $('#kpiReceived').text('$'+parseFloat(s.total_received).toFixed(2));
            $('#kpiBalance').text('$'+parseFloat(s.balance).toFixed(2));
        },'json');
    }
    loadSummary();

    function updateExportLink(){
        var p='stc_type='+currentType;
        p+='&filter_suppliers='+encodeURIComponent(($('#fSupplier').val()||[]).join(','));
        p+='&filter_states='+encodeURIComponent(($('#fState').val()||[]).join(','));
        p+='&filter_partial='+($('#fPartial').val()||'');
        p+='&filter_sale_date_from='+($('#fSaleFrom').val()||'')+'&filter_sale_date_to='+($('#fSaleTo').val()||'');
        p+='&filter_submitted_date_from='+($('#fSubFrom').val()||'')+'&filter_submitted_date_to='+($('#fSubTo').val()||'');
        p+='&filter_received_date_from='+($('#fRcvFrom').val()||'')+'&filter_received_date_to='+($('#fRcvTo').val()||'');
        $('#exportBtn').attr('href',BASE+'stc/export?'+p);
    }

    // Filters
    $('#applyFilters').on('click',function(){dt.ajax.reload();loadSummary();updateExportLink();});
    $('#clearFilters').on('click',function(){
        $('#fSupplier,#fState').val(null).trigger('change');
        $('#fPartial').val('');
        $('.js-date-filter').each(function(){if(this._flatpickr)this._flatpickr.clear();$(this).val('');});
        dt.ajax.reload();loadSummary();updateExportLink();
    });

    // Offcanvas helpers
    var BS = window.bootstrap || {};
    function showOc(){ if(BS.Offcanvas) BS.Offcanvas.getOrCreateInstance(document.getElementById('stcOc')).show(); }
    function hideOc(){ if(BS.Offcanvas){ var i=BS.Offcanvas.getInstance(document.getElementById('stcOc')); if(i)i.hide(); } }

    // Edit STC
    $(document).on('click','.stc-edit-btn',function(){
        var id=$(this).data('id'),lid=$(this).data('lid');
        $('#stcOcTitle').text('Edit STC — #'+lid);
        $('#stcOcBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>');
        showOc();
        $.post(BASE+'stc/form',{id:id,stc_type:currentType},function(html){
            $('#stcOcBody').html(html);
            $('#stcOcBody .js-date').each(function(){flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});
        },'html');
    });

    // Save STC
    $(document).on('click','#stcSaveBtn',function(){
        var $btn=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        var $form=$('#stcOcBody #stcFormInner');
        if(!$form.length){$btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');return;}

        // Upload files first if any
        var fileInput = document.getElementById('stcFileInput');
        var hasFiles = fileInput && fileInput.files.length > 0;

        var fd = $form.serialize();
        appAjax({url:BASE+'stc/save', data:fd, onSuccess:function(r){
            if(r.error==='No'){
                // Upload files if any
                if(hasFiles){
                    var formData = new FormData();
                    formData.append('lead_id', $form.find('[name="lead_id"]').val());
                    formData.append('stc_type', $form.find('[name="stc_type"]').val());
                    for(var i=0;i<fileInput.files.length;i++){
                        formData.append('files[]', fileInput.files[i]);
                    }
                    $.ajax({url:BASE+'stc/upload-invoice',type:'POST',data:formData,processData:false,contentType:false,dataType:'json',
                        complete:function(){
                            $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
                            hideOc();dt.ajax.reload();loadSummary();
                            if(typeof show_success_alert==='function')show_success_alert('Saved',r.message);
                        }
                    });
                } else {
                    $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
                    hideOc();dt.ajax.reload();loadSummary();
                    if(typeof show_success_alert==='function')show_success_alert('Saved',r.message);
                }
            } else {
                $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
                if(typeof $.alert==='function')$.alert({title:'Error',content:r.message,type:'red'});
            }
        }});
    });

    // Delete STC
    $(document).on('click','.stc-del-btn',function(){
        var id=$(this).data('id');
        $.confirm({title:'Delete STC',content:'Are you sure you want to delete this STC record?',type:'red',buttons:{
            confirm:{text:'Yes, Delete',btnClass:'btn-danger',action:function(){
                appAjax({url:BASE+'stc/delete',data:{id:id},onSuccess:function(r){
                    if(r.error==='No'){dt.ajax.reload();loadSummary();}
                }});
            }},cancel:{text:'No',btnClass:'btn-secondary'}
        }});
    });

    // Delete file
    $(document).on('click','.stc-file-del',function(){
        var fid=$(this).data('fid'),$row=$(this).closest('[data-fid]');
        $.confirm({title:'Delete File',content:'Remove this file?',type:'red',buttons:{
            confirm:{text:'Delete',btnClass:'btn-danger',action:function(){
                appAjax({url:BASE+'stc/delete-file',data:{id:fid},onSuccess:function(r){
                    if(r.error==='No')$row.fadeOut(200,function(){$row.remove();});
                }});
            }},cancel:function(){}}
        });
    });

    // Inline edit
    $(document).on('click','.stc-inline-edit',function(e){
        e.stopPropagation();
        var $el=$(this), id=$el.data('id'), field=$el.data('field'), val=$el.data('val')||'', isDate=$el.data('type')==='date';

        if($el.find('input').length) return; // already editing

        var origHtml = $el.html();
        var inputHtml = isDate
            ? '<input type="text" class="form-control form-control-sm stc-inline-input" value="'+escAttr(val)+'" style="width:110px;font-size:.76rem;display:inline-block" autocomplete="off">'
            : '<input type="text" class="form-control form-control-sm stc-inline-input" value="'+escAttr(val)+'" style="width:100px;font-size:.76rem;display:inline-block">';
        $el.html(inputHtml);
        var $inp = $el.find('input').focus().select();

        if(isDate) flatpickr($inp[0],{dateFormat:'Y-m-d',allowInput:true});

        function save(){
            var newVal = $inp.val().trim();
            if(newVal === val){ $el.html(origHtml); return; }
            appAjax({url:BASE+'stc/update-field',data:{id:id,field:field,value:newVal},onSuccess:function(r){
                if(r.error==='No'){
                    $el.data('val',newVal);
                    if(isDate){
                        $el.html(newVal?fmtDate(newVal):'<i class="fas fa-calendar-plus" style="font-size:.6rem;color:#cbd5e1"></i>');
                    } else {
                        $el.html(newVal||'<i class="fas fa-pen" style="font-size:.58rem;color:#cbd5e1"></i>');
                    }
                } else { $el.html(origHtml); }
            }});
        }
        $inp.on('blur',save).on('keydown',function(ev){if(ev.key==='Enter')save();if(ev.key==='Escape'){$el.html(origHtml);}});
    });

    // Helpers
    function fmtDate(d){if(!d)return'-';var p=d.split('-');return p.length===3?p[2]+' '+['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][parseInt(p[1])]+' '+p[0]:d;}
    function escHtml(s){return $('<span>').text(s||'').html();}
    function escAttr(s){return (s||'').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
});
</script>
<?= $this->endSection() ?>
