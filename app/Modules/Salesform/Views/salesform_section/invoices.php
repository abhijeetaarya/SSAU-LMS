<?php
$rows      = $invoices ?? [];
$suppliers = $inv_suppliers ?? [];
$installers= $inv_installers ?? [];
$extras    = $inv_extras ?? [];
$methods   = $inv_methods ?? [];
$leadId    = $lead_id ?? 0;

// Totals
$totalAmt = $totalPaid = $totalBal = 0;
foreach($rows as $r){
    $totalAmt  += (float)($r['total_amount'] ?? 0);
    $totalPaid += (float)($r['paid_amount'] ?? 0);
    $totalBal  += (float)($r['balance_amount'] ?? 0);
}
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="invoice_detail">
<div class="card border shadow-sm">
    <div class="sf-section-header">
        <div class="sf-section-title">Invoices</div>
        <?php if(!empty($canEdit)):?>
        <div class="ms-auto d-flex gap-1">
            <div class="dropdown">
                <button class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown" style="font-size:.76rem"><i class="fas fa-plus me-1"></i>Add Invoice</button>
                <ul class="dropdown-menu dropdown-menu-end" style="font-size:.78rem">
                    <li><a class="dropdown-item sf-inv-add" href="#" data-type="supplier"><i class="fas fa-truck me-2 text-primary"></i>Supplier Invoice</a></li>
                    <li><a class="dropdown-item sf-inv-add" href="#" data-type="installer"><i class="fas fa-hard-hat me-2 text-warning"></i>Installer Invoice</a></li>
                    <li><a class="dropdown-item sf-inv-add" href="#" data-type="extras"><i class="fas fa-puzzle-piece me-2 text-info"></i>Extras Invoice</a></li>
                </ul>
            </div>
        </div>
        <?php endif;?>
    </div>
    <div class="card-body sf-fields" style="padding:12px">

        <!-- KPI Summary -->
        <?php if(!empty($rows)):?>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px">
            <div style="background:#f8fafc;border-radius:8px;padding:8px 12px;text-align:center;border:1px solid #e8ecf1">
                <div style="font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Total</div>
                <div style="font-size:.92rem;font-weight:800;color:#0f172a">$<?= number_format($totalAmt, 2) ?></div>
            </div>
            <div style="background:#f0fdf4;border-radius:8px;padding:8px 12px;text-align:center;border:1px solid #d1fae5">
                <div style="font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Paid</div>
                <div style="font-size:.92rem;font-weight:800;color:#059669">$<?= number_format($totalPaid, 2) ?></div>
            </div>
            <div style="background:<?= $totalBal > 0 ? '#fef2f2' : '#f0fdf4' ?>;border-radius:8px;padding:8px 12px;text-align:center;border:1px solid <?= $totalBal > 0 ? '#fecaca' : '#d1fae5' ?>">
                <div style="font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Balance</div>
                <div style="font-size:.92rem;font-weight:800;color:<?= $totalBal > 0 ? '#dc2626' : '#059669' ?>">$<?= number_format($totalBal, 2) ?></div>
            </div>
        </div>
        <?php endif;?>

        <!-- Invoice List -->
        <?php if(!empty($rows)):?>
        <div style="border:1px solid #e8ecf1;border-radius:8px;overflow:hidden">
            <table class="table table-sm mb-0" style="font-size:.76rem">
                <thead>
                    <tr style="background:#f8fafc">
                        <th style="padding:7px 10px;font-weight:600;color:#64748b;font-size:.68rem">Invoice</th>
                        <th style="padding:7px 10px;font-weight:600;color:#64748b;font-size:.68rem">Type / Vendor</th>
                        <th style="padding:7px 10px;font-weight:600;color:#64748b;font-size:.68rem;text-align:right">Amount</th>
                        <th style="padding:7px 10px;font-weight:600;color:#64748b;font-size:.68rem;text-align:right">Paid</th>
                        <th style="padding:7px 10px;font-weight:600;color:#64748b;font-size:.68rem;text-align:center">Status</th>
                        <th style="padding:7px 10px;font-weight:600;color:#64748b;font-size:.68rem;text-align:center;width:120px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($rows as $r):
                    $vendor = $r['supplier_name'] ?? $r['installer_name'] ?? $r['extras_name'] ?? '-';
                    $type   = ucfirst($r['invoice_for'] ?? 'supplier');
                    $sc = match($r['status'] ?? 'New'){
                        'Paid'=>'background:#ecfdf5;color:#059669',
                        'Partial Paid'=>'background:#eff6ff;color:#2563eb',
                        'Overdue'=>'background:#fef2f2;color:#dc2626',
                        default=>'background:#f1f5f9;color:#64748b'
                    };
                    $bal = (float)($r['balance_amount'] ?? 0);
                ?>
                    <tr style="border-bottom:1px solid #f5f7fa">
                        <td style="padding:8px 10px;vertical-align:middle">
                            <div style="font-weight:700;color:#0f172a"><?= esc($r['invoice_no'] ?? '') ?></div>
                            <div style="font-size:.66rem;color:#94a3b8"><?= !empty($r['invoice_date']) ? date('d M Y', strtotime($r['invoice_date'])) : '' ?><?= !empty($r['due_date']) ? ' &middot; Due: '.date('d M Y', strtotime($r['due_date'])) : '' ?></div>
                        </td>
                        <td style="padding:8px 10px;vertical-align:middle">
                            <span style="font-size:.64rem;font-weight:600;color:#94a3b8;text-transform:uppercase"><?= $type ?></span><br>
                            <span style="font-weight:500;color:#1e293b"><?= esc($vendor) ?></span>
                        </td>
                        <td style="padding:8px 10px;vertical-align:middle;text-align:right;font-weight:700;color:#0f172a">$<?= number_format((float)($r['total_amount'] ?? 0), 2) ?></td>
                        <td style="padding:8px 10px;vertical-align:middle;text-align:right;font-weight:700;color:#059669">$<?= number_format((float)($r['paid_amount'] ?? 0), 2) ?></td>
                        <td style="padding:8px 10px;vertical-align:middle;text-align:center"><span style="padding:3px 10px;border-radius:50px;font-size:.66rem;font-weight:600;<?= $sc ?>"><?= esc($r['status'] ?? 'New') ?></span></td>
                        <td style="padding:8px 10px;vertical-align:middle;text-align:center">
                            <div class="d-flex gap-1 justify-content-center">
                                <?php if($bal > 0):?>
                                <button type="button" class="btn btn-xs btn-outline-success sf-inv-pay" data-id="<?= $r['id'] ?>" title="Record Payment" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-dollar-sign"></i></button>
                                <?php endif;?>
                                <?php if(!empty($canEdit)):?>
                                <button type="button" class="btn btn-xs btn-outline-primary sf-inv-edit" data-id="<?= $r['id'] ?>" data-type="<?= esc($r['invoice_for'] ?? 'supplier') ?>" title="Edit" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-pen"></i></button>
                                <button type="button" class="btn btn-xs btn-outline-info sf-inv-verify" data-id="<?= $r['id'] ?>" data-verified="<?= (int)($r['is_verified'] ?? 0) ?>" title="<?= (int)($r['is_verified'] ?? 0) ? 'Unverify' : 'Verify' ?>" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-<?= (int)($r['is_verified'] ?? 0) ? 'check-double' : 'check' ?>"></i></button>
                                <button type="button" class="btn btn-xs btn-outline-danger sf-inv-del" data-id="<?= $r['id'] ?>" title="Delete" style="font-size:.64rem;padding:2px 6px"><i class="fas fa-trash"></i></button>
                                <?php endif;?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach;?>
                </tbody>
            </table>
        </div>
        <?php else:?>
        <div class="text-center py-4" style="color:#94a3b8;font-size:.82rem">
            <i class="fas fa-file-invoice" style="font-size:1.8rem;opacity:.15;display:block;margin-bottom:6px"></i>
            No invoices found for this lead
        </div>
        <?php endif;?>
    </div>
</div>
</div>
</div>

<!-- Invoice Add/Edit Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="true" tabindex="-1" id="sfInvOc" style="width:520px">
    <div class="offcanvas-header" style="background:#f8fafc;border-bottom:1px solid #e8ecf1;padding:12px 16px">
        <h6 class="offcanvas-title fw-bold" id="sfInvOcTitle" style="font-size:.88rem">Add Invoice</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" style="padding:14px 16px">
        <form id="sfInvForm">
            <input type="hidden" name="id" value="0">
            <input type="hidden" name="lead_id" value="<?= (int)$leadId ?>">
            <input type="hidden" name="invoice_for" id="sfInvType" value="supplier">
            <div class="row g-2">
                <div class="col-6" id="sfInvVendorWrap"></div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem">Invoice No. <span class="text-danger">*</span></label>
                    <input type="text" name="invoice_no" class="form-control form-control-sm" placeholder="Invoice number" required>
                </div>
                <div class="col-4">
                    <label class="form-label fw-semibold" style="font-size:.76rem">Amount <span class="text-danger">*</span></label>
                    <input type="number" name="invoice_amt" class="form-control form-control-sm" step="0.01" placeholder="0.00" required>
                </div>
                <div class="col-4">
                    <label class="form-label fw-semibold" style="font-size:.76rem">GST Applied</label>
                    <div style="padding-top:4px">
                        <label style="cursor:pointer;font-size:.8rem;margin-right:10px"><input type="radio" name="gst_applied" value="Yes" class="form-check-input"> Yes</label>
                        <label style="cursor:pointer;font-size:.8rem"><input type="radio" name="gst_applied" value="No" class="form-check-input" checked> No</label>
                    </div>
                </div>
                <div class="col-4">
                    <label class="form-label fw-semibold" style="font-size:.76rem">GST Amt</label>
                    <input type="text" id="sfInvGstAmt" class="form-control form-control-sm" readonly style="background:#f3f4f6" value="0.00">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem">Invoice Date <span class="text-danger">*</span></label>
                    <input type="text" name="invoice_date" class="form-control form-control-sm sf-inv-date" autocomplete="off" required>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem">Due Date <span class="text-danger">*</span></label>
                    <input type="text" name="due_date" class="form-control form-control-sm sf-inv-date" autocomplete="off" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" style="font-size:.76rem">Comment</label>
                    <textarea name="comment" class="form-control form-control-sm" rows="2" placeholder="Optional"></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" style="font-size:.76rem">Invoice File</label>
                    <input type="file" name="invoice_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                    <div class="form-text" style="font-size:.66rem">PDF, image or document (max 10MB)</div>
                </div>
            </div>
        </form>
    </div>
    <div class="offcanvas-footer text-end p-3 border-top" style="background:#f8fafc">
        <button type="button" class="btn btn-sm btn-outline-secondary px-3 me-1" data-bs-dismiss="offcanvas" style="border-radius:8px">Cancel</button>
        <button type="button" class="btn btn-sm btn-primary px-4" id="sfInvSaveBtn" style="border-radius:8px;font-weight:600"><i class="fas fa-check me-1"></i>Save</button>
    </div>
</div>

<!-- Payment Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="true" tabindex="-1" id="sfInvPayOc" style="width:600px">
    <div class="offcanvas-header" style="background:#f0fdf4;border-bottom:1px solid #d1fae5;padding:12px 16px">
        <h6 class="offcanvas-title fw-bold" style="font-size:.88rem;color:#059669"><i class="fas fa-dollar-sign me-1"></i>Payments</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="sfInvPayBody" style="padding:14px 16px">
        <div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>
    </div>
</div>

<script>
(function(){
    var BASE = '<?= site_url() ?>';
    var LEAD = <?= (int)$leadId ?>;

    // Vendor dropdown data
    var vendorData = {
        supplier:  <?= json_encode(array_map(fn($s)=>['id'=>$s['id'],'name'=>$s['name']], $suppliers)) ?>,
        installer: <?= json_encode(array_map(fn($i)=>['id'=>$i['id'],'name'=>$i['alias_name']], $installers)) ?>,
        extras:    <?= json_encode(array_map(fn($e)=>['id'=>$e['id'],'name'=>$e['name']], $extras)) ?>
    };
    var vendorField = {supplier:'supplier_id', installer:'installer_id', extras:'extras_id'};
    var vendorLabel = {supplier:'Supplier', installer:'Installer', extras:'Extras Type'};

    function buildVendorDropdown(type, selectedId){
        var field = vendorField[type]||'supplier_id';
        var label = vendorLabel[type]||'Vendor';
        var opts  = vendorData[type]||[];
        var html  = '<label class="form-label fw-semibold" style="font-size:.76rem">'+label+' <span class="text-danger">*</span></label>';
        html += '<select name="'+field+'" class="form-select form-select-sm" required><option value="">-- Select --</option>';
        opts.forEach(function(o){ html += '<option value="'+o.id+'"'+(o.id==selectedId?' selected':'')+'>'+$('<span>').text(o.name).html()+'</option>'; });
        html += '</select>';
        return html;
    }

    // GST calc
    $(document).on('input change', '#sfInvForm [name="invoice_amt"], #sfInvForm [name="gst_applied"]', function(){
        var amt = parseFloat($('#sfInvForm [name="invoice_amt"]').val())||0;
        var isGst = $('#sfInvForm [name="gst_applied"]:checked').val()==='Yes';
        $('#sfInvGstAmt').val(isGst ? (Math.round(amt/11*100)/100).toFixed(2) : '0.00');
    });

    var BS = window.bootstrap || {};
    function showOc(id){
        var el = document.getElementById(id);
        if(BS.Offcanvas){ BS.Offcanvas.getOrCreateInstance(el).show(); }
        else { $(el).addClass('show'); $('body').addClass('offcanvas-backdrop'); }
    }
    function hideOc(id){
        var el = document.getElementById(id);
        if(BS.Offcanvas){ var i=BS.Offcanvas.getInstance(el); if(i)i.hide(); }
        else { $(el).removeClass('show'); }
    }
    function initDates(){ setTimeout(function(){ $('.sf-inv-date').each(function(){ if(!this._flatpickr) flatpickr(this, {dateFormat:'Y-m-d', allowInput:true}); }); }, 200); }

    // Add invoice
    $(document).on('click', '.sf-inv-add', function(e){
        e.preventDefault();
        var type = $(this).data('type');
        var $form = $('#sfInvForm')[0];
        $form.reset();
        $($form).find('[name="id"]').val(0);
        $('#sfInvType').val(type);
        $('#sfInvOcTitle').text('Add '+type.charAt(0).toUpperCase()+type.slice(1)+' Invoice');
        $('#sfInvVendorWrap').html(buildVendorDropdown(type, ''));
        $('#sfInvGstAmt').val('0.00');
        $('#sfInvForm .is-invalid').removeClass('is-invalid');
        $('#sfInvForm .invalid-feedback').remove();
        showOc('sfInvOc');
        initDates();
    });

    // Edit invoice
    $(document).on('click', '.sf-inv-edit', function(){
        var id   = $(this).data('id');
        var type = $(this).data('type');
        var $form = $('#sfInvForm');
        $form[0].reset();
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').remove();
        $('#sfInvType').val(type);
        $('#sfInvOcTitle').text('Edit Invoice');
        $.post(BASE+'invoice/form', {id:id, invoice_for:type}, function(html){
            var $tmp = $('<div>').html(html);
            var row = {};
            $tmp.find('input, select, textarea').each(function(){ row[this.name] = $(this).val(); });
            $form.find('[name="id"]').val(row.id||0);
            $form.find('[name="invoice_no"]').val(row.invoice_no||'');
            $form.find('[name="invoice_amt"]').val(row.invoice_amt||'');
            $form.find('[name="gst_applied"][value="'+(row.gst_applied||'No')+'"]').prop('checked',true);
            $form.find('[name="invoice_date"]').val(row.invoice_date||'');
            $form.find('[name="due_date"]').val(row.due_date||'');
            $form.find('[name="comment"]').val(row.comment||'');
            var selId = row[vendorField[type]]||'';
            $('#sfInvVendorWrap').html(buildVendorDropdown(type, selId));
            var amt = parseFloat(row.invoice_amt)||0;
            var isGst = (row.gst_applied||'No')==='Yes';
            $('#sfInvGstAmt').val(isGst ? (Math.round(amt/11*100)/100).toFixed(2) : '0.00');
            showOc('sfInvOc');
            initDates();
        }, 'html');
    });

    // Save invoice
    $(document).on('click', '#sfInvSaveBtn', function(){
        var $btn = $(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        var $form = $('#sfInvForm');
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').remove();
        var fd = new FormData($form[0]);
        $.ajax({
            url: BASE+'invoice/save', type:'POST', data:fd, processData:false, contentType:false, dataType:'json',
            success: function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
                if(r.error==='No'){
                    hideOc('sfInvOc');
                    reloadSection();
                    if(typeof show_success_alert==='function') show_success_alert('Saved', r.message);
                } else if(r.errors){
                    Object.keys(r.errors).forEach(function(f){
                        var $el = $form.find('[name="'+f+'"]');
                        if($el.length){ $el.addClass('is-invalid'); $el.closest('div').append('<div class="invalid-feedback d-block" style="font-size:.72rem">'+r.errors[f]+'</div>'); }
                    });
                    if(typeof $.alert==='function') $.alert({title:'Validation',content:r.message,type:'orange'});
                } else {
                    if(typeof $.alert==='function') $.alert({title:'Error',content:r.message,type:'red'});
                }
            },
            error: function(){ $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save'); }
        });
    });

    // Payment offcanvas
    $(document).on('click', '.sf-inv-pay', function(){
        var id = $(this).data('id');
        $('#sfInvPayBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>');
        showOc('sfInvPayOc');
        $.post(BASE+'invoice/payment-form', {id:id}, function(html){
            $('#sfInvPayBody').html(html);
            $('#sfInvPayBody .js-date').each(function(){ flatpickr(this, {dateFormat:'Y-m-d', allowInput:true}); });
        }, 'html');
    });

    // Record payment (inside offcanvas)
    $(document).on('click', '#sfInvPayBody #recPayBtn', function(){
        var $form = $('#sfInvPayBody #paymentRecForm');
        var $btn  = $(this).prop('disabled',true);
        appAjax({
            url: BASE+'invoice/record-payment',
            data: $form.serialize(),
            onSuccess: function(r){
                $btn.prop('disabled',false);
                if(r.error==='No'){
                    var iid = $form.find('[name="invoice_id"]').val();
                    $.post(BASE+'invoice/payment-form', {id:iid}, function(html){
                        $('#sfInvPayBody').html(html);
                        $('#sfInvPayBody .js-date').each(function(){ flatpickr(this, {dateFormat:'Y-m-d', allowInput:true}); });
                    }, 'html');
                    reloadSection();
                } else {
                    if(typeof $.alert==='function') $.alert({title:'Error',content:r.message,type:'red'});
                }
            }
        });
    });

    // Delete payment (inside offcanvas)
    $(document).on('click', '#sfInvPayBody .del-pay-btn', function(){
        var pid = $(this).data('id'), iid = $(this).data('iid');
        $.confirm({title:'Delete Payment',content:'Are you sure you want to remove this payment?',type:'red',buttons:{
            confirm:{text:'Yes, Delete',btnClass:'btn-danger',action:function(){
                appAjax({url:BASE+'invoice/delete-payment', data:{id:pid,invoice_id:iid}, onSuccess:function(r){
                    if(r.error==='No'){
                        $.post(BASE+'invoice/payment-form', {id:iid}, function(html){ $('#sfInvPayBody').html(html); }, 'html');
                        reloadSection();
                    }
                }});
            }},cancel:{text:'No',btnClass:'btn-secondary'}}
        });
    });

    // Verify with confirm
    $(document).on('click', '.sf-inv-verify', function(){
        var id = $(this).data('id'), v = $(this).data('verified') ? 0 : 1;
        var action = v ? 'verify' : 'unverify';
        $.confirm({
            title: v ? 'Verify Invoice' : 'Unverify Invoice',
            content: 'Are you sure you want to <strong>' + action + '</strong> this invoice?',
            type: v ? 'green' : 'orange',
            buttons: {
                confirm: {text: 'Yes, ' + action.charAt(0).toUpperCase() + action.slice(1), btnClass: v ? 'btn-success' : 'btn-warning', action: function(){
                    appAjax({url:BASE+'invoice/verify', data:{id:id,verified:v}, onSuccess:function(r){
                        if(r.error==='No') reloadSection();
                    }});
                }},
                cancel: {text:'No', btnClass:'btn-secondary'}
            }
        });
    });

    // Delete invoice with confirm
    $(document).on('click', '.sf-inv-del', function(){
        var id = $(this).data('id');
        $.confirm({
            title:'Delete Invoice',
            content:'Are you sure you want to delete this invoice and all its payments? This action cannot be undone.',
            type:'red',
            buttons:{
                confirm:{text:'Yes, Delete',btnClass:'btn-danger',action:function(){
                    appAjax({url:BASE+'invoice/delete', data:{id:id}, onSuccess:function(r){
                        if(r.error==='No') reloadSection();
                    }});
                }},
                cancel:{text:'No',btnClass:'btn-secondary'}
            }
        });
    });

    function reloadSection(){
        if(typeof SALES!=='undefined' && typeof loadSection==='function'){
            SALES.cache['invoice_detail'] = null;
            SALES.loaded.delete('invoice_detail');
            loadSection('invoice_detail');
        }
    }
})();
</script>
