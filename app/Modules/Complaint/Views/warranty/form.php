<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.wf-page{max-width:900px;margin:0 auto;}
.wf-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.wf-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;gap:8px;}
.wf-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.wf-card-body{padding:14px 16px;}
.wf-lbl{font-size:.7rem;font-weight:600;color:var(--bs-secondary-color);margin-bottom:3px;text-transform:uppercase;letter-spacing:.3px;}
.wf-input{border-radius:8px;font-size:.84rem;border-color:var(--bs-primary-border-subtle,#ddcdff);}
.wf-input:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.08);}
.wf-prod{padding:8px 12px;background:var(--bs-gray-50);border:1px solid var(--bs-gray-200);border-radius:8px;margin-bottom:6px;font-size:.82rem;}
.wf-doc{display:flex;align-items:center;gap:8px;padding:6px 10px;background:var(--bs-gray-50);border-radius:6px;margin-bottom:4px;font-size:.8rem;}
.wf-doc a{color:var(--bs-primary);text-decoration:none;flex:1;}
.wf-doc-tag{font-size:.66rem;padding:2px 6px;border-radius:4px;background:var(--bs-primary-bg-subtle);color:var(--bs-primary);font-weight:600;}
.wf-inv-row{padding:8px 12px;background:var(--bs-gray-50);border:1px solid var(--bs-gray-200);border-radius:8px;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;}
.wf-inv-row .inv-no{font-weight:700;font-size:.84rem;color:var(--bs-heading-color);}
.wf-inv-row .inv-amt{font-weight:700;color:var(--bs-primary);}
.wf-btn{padding:5px 14px;border-radius:8px;font-size:.74rem;font-weight:600;border:none;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:4px;}
.wf-btn:hover{transform:translateY(-1px);}
</style>

<?php $w = $warranty; ?>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="wf-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted"><?= esc($w['customer_name'] ?? '') ?></small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url("complaint/detail/{$w['tid']}") ?>" class="wf-btn" style="background:var(--bs-gray-100);color:var(--bs-body-color);border:1px solid var(--bs-gray-300)"><i class="fas fa-arrow-left"></i> Ticket</a>
        </div>
    </div>

    <!-- Customer + Product Info -->
    <div class="wf-card">
        <div class="wf-card-head"><i class="fas fa-user" style="opacity:.7"></i><h6>Customer & Product</h6></div>
        <div class="wf-card-body">
            <div class="row g-2 mb-3">
                <div class="col-md-4"><div class="wf-lbl">Customer</div><div style="font-weight:600"><?= esc($w['customer_name']) ?></div></div>
                <div class="col-md-4"><div class="wf-lbl">Address</div><div><?= esc(trim($w['address'].' '.$w['suburb'].' '.$w['state'].' '.$w['postcode'])) ?></div></div>
                <div class="col-md-4"><div class="wf-lbl">Sales Rep</div><div><?= esc($w['sales_rep'] ?? '-') ?></div></div>
            </div>
            <?php if(!empty($w['products'])): ?>
            <div class="wf-lbl mb-1">Products</div>
            <?php foreach($w['products'] as $p): ?>
            <div class="wf-prod"><strong><?= esc($p['product_type'] ?? '') ?></strong> — <?= esc($p['brand_name'] ?? '') ?> <?= esc($p['model_name'] ?? '') ?> (Qty: <?= esc($p['product_no'] ?? 1) ?>)</div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- Warranty Form -->
    <form id="warrantyForm">
        <input type="hidden" name="warranty_id" value="<?= $w['id'] ?>">

        <div class="wf-card">
            <div class="wf-card-head"><i class="fas fa-shield-alt" style="opacity:.7"></i><h6>Warranty Details</h6></div>
            <div class="wf-card-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="wf-lbl">Applied Date</label><input type="text" name="warranty_applied_date" class="form-control wf-input js-date" value="<?= esc($w['warranty_applied_date'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="wf-lbl">Approved Date</label><input type="text" name="warranty_approved_date" class="form-control wf-input js-date" value="<?= esc($w['warranty_approved_date'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="wf-lbl">Status</label>
                        <select name="warranty_status" class="form-select wf-input">
                            <option value="">Select</option>
                            <?php foreach($statuses as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= ((int)($w['warranty_status'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="wf-lbl">Product with Issue</label><input type="text" name="product_have_issue" class="form-control wf-input" value="<?= esc($w['product_have_issue'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="wf-lbl">Claim Ref No</label><input type="text" name="warranty_claim_ref_no" class="form-control wf-input" value="<?= esc($w['warranty_claim_ref_no'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="wf-lbl">Faulty Serial No</label><input type="text" name="faulty_product_serial_no" class="form-control wf-input" value="<?= esc($w['faulty_product_serial_no'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="wf-lbl">New Serial No</label><input type="text" name="new_product_serial_no" class="form-control wf-input" value="<?= esc($w['new_product_serial_no'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="wf-lbl">Replaced On</label><input type="text" name="replaced_on" class="form-control wf-input js-date" value="<?= esc($w['replaced_on'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="wf-lbl">Faulty Picked On</label><input type="text" name="faulty_product_picked_on" class="form-control wf-input js-date" value="<?= esc($w['faulty_product_picked_on'] ?? '') ?>"></div>
                    <div class="col-md-8"><label class="wf-lbl">Replacement Delivery Address</label><textarea name="replacement_deliver_address" class="form-control wf-input" rows="2"><?= esc($w['replacement_deliver_address'] ?? '') ?></textarea></div>
                </div>
                <div class="text-end mt-3">
                    <button type="button" class="wf-btn" style="background:var(--bs-primary);color:#fff" id="saveWarrantyBtn"><i class="fas fa-save"></i> Save</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Documents -->
    <div class="wf-card">
        <div class="wf-card-head"><i class="fas fa-folder-open" style="opacity:.7"></i><h6>Documents (<?= count($w['documents'] ?? []) ?>)</h6></div>
        <div class="wf-card-body">
            <?php foreach(($w['documents'] ?? []) as $d): ?>
            <div class="wf-doc">
                <a href="<?= esc($d['fileurl']) ?>" target="_blank"><?= esc($d['filename']) ?></a>
                <span class="wf-doc-tag"><?= esc($d['doc_type_name'] ?? 'Other') ?></span>
                <span style="font-size:.66rem;color:var(--bs-secondary-color)"><?= esc($d['uploaded_by_name'] ?? '') ?></span>
            </div>
            <?php endforeach; ?>
            <div class="mt-2 d-flex gap-2 flex-wrap align-items-end">
                <div><label class="wf-lbl">Category</label><select id="docType" class="form-select form-select-sm wf-input" style="width:150px">
                    <?php foreach($docCategories as $dc): ?><option value="<?= $dc['id'] ?>"><?= esc($dc['name']) ?></option><?php endforeach; ?>
                </select></div>
                <div><input type="file" id="docFile" class="form-control form-control-sm" style="font-size:.78rem;border-radius:6px"></div>
                <button class="wf-btn" style="background:var(--bs-primary);color:#fff;font-size:.72rem" id="uploadDocBtn"><i class="fas fa-upload"></i> Upload</button>
            </div>
        </div>
    </div>

    <!-- Invoices -->
    <div class="wf-card">
        <div class="wf-card-head"><i class="fas fa-file-invoice-dollar" style="opacity:.7"></i><h6>Invoices (<?= count($w['invoices'] ?? []) ?>)</h6></div>
        <div class="wf-card-body">
            <?php foreach(($w['invoices'] ?? []) as $inv): ?>
            <div class="wf-inv-row">
                <div>
                    <span class="inv-no"><?= esc($inv['invoice_no'] ?? '-') ?></span>
                    <span style="font-size:.72rem;color:var(--bs-secondary-color);margin-left:8px"><?= esc($inv['invoice_date'] ?? '') ?></span>
                </div>
                <div class="inv-amt">$<?= number_format((float)($inv['total_amount'] ?? 0), 2) ?></div>
                <div class="d-flex gap-1">
                    <a href="<?= site_url("complaint/invoice/{$inv['id']}") ?>" class="wf-btn" style="background:var(--bs-primary);color:#fff;font-size:.68rem"><i class="fas fa-eye"></i></a>
                    <a href="<?= site_url("complaint/invoice/download/{$inv['id']}") ?>" class="wf-btn" style="background:#10b981;color:#fff;font-size:.68rem"><i class="fas fa-download"></i></a>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="mt-2" style="padding:10px;background:var(--bs-gray-50);border-radius:8px">
                <div style="font-size:.78rem;font-weight:600;margin-bottom:6px">Add Invoice</div>
                <div class="row g-2">
                    <div class="col-md-3"><label class="wf-lbl">Invoice No</label><input type="text" id="invNo" class="form-control form-control-sm wf-input"></div>
                    <div class="col-md-2"><label class="wf-lbl">Amount</label><input type="number" step="0.01" id="invAmt" class="form-control form-control-sm wf-input"></div>
                    <div class="col-md-2"><label class="wf-lbl">GST</label><input type="number" step="0.01" id="invGst" class="form-control form-control-sm wf-input"></div>
                    <div class="col-md-3"><label class="wf-lbl">Date</label><input type="text" id="invDate" class="form-control form-control-sm wf-input js-date"></div>
                    <div class="col-md-2 d-flex align-items-end"><button class="wf-btn" style="background:var(--bs-primary);color:#fff;width:100%;font-size:.72rem" id="addInvBtn"><i class="fas fa-plus"></i> Add</button></div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<script>
$(function(){
    var wid = <?= (int)$w['id'] ?>;
    var leadId = <?= (int)$w['lead_id'] ?>;

    // Save warranty
    $('#saveWarrantyBtn').on('click',function(){
        var $b=$(this).prop('disabled',true);
        appAjax({url:'<?= site_url("complaint/warranty/save") ?>',data:$('#warrantyForm').serialize(),
            onSuccess:function(r){$b.prop('disabled',false);if(r.error==='No')show_success_alert('Saved',r.message);else showAjaxError('Error',r.message);}});
    });

    // Upload doc
    $('#uploadDocBtn').on('click',function(){
        var file=$('#docFile')[0].files[0];
        if(!file){$.alert('Select a file.');return;}
        var fd=new FormData();fd.append('warranty_id',wid);fd.append('lead_id',leadId);fd.append('doc_type',$('#docType').val());fd.append('file',file);fd.append(csrfName,csrfHash);
        $.ajax({url:'<?= site_url("complaint/warranty/upload-doc") ?>',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
            success:function(r){csrfHash=r.csrf_token_value;if(r.error==='No'){show_success_alert('Uploaded',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}});
    });

    // Add invoice
    $('#addInvBtn').on('click',function(){
        var amt=parseFloat($('#invAmt').val())||0,gst=parseFloat($('#invGst').val())||0;
        appAjax({url:'<?= site_url("complaint/invoice/save") ?>',
            data:{warranty_id:wid,invoice_no:$('#invNo').val(),invoice_amount:amt,gst_amount:gst,total_amount:(amt+gst).toFixed(2),invoice_date:$('#invDate').val()},
            onSuccess:function(r){if(r.error==='No'){show_success_alert('Added',r.message);setTimeout(function(){location.reload();},600);}else showAjaxError('Error',r.message);}});
    });
});
</script>

<?= $this->endSection() ?>
