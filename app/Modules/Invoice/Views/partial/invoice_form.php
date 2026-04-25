<form id="invoiceForm">
<input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
<input type="hidden" name="invoice_for" value="<?= esc($type) ?>">

<div class="row g-3">
    <!-- Row 1: Lead + Vendor -->
    <div class="col-md-4">
        <label class="form-label fw-semibold" style="font-size:.78rem">Lead <span class="text-danger">*</span></label>
        <input type="hidden" name="lead_id" id="invLeadId" value="<?= esc($row['lead_id'] ?? '') ?>">
        <div class="position-relative">
            <input type="text" id="invLeadSearch" class="form-control form-control-sm" placeholder="Search name, phone, LMS ID..." autocomplete="off"
                   value="<?= !empty($row['lead_id']) ? '#'.$row['lead_id'] : '' ?>">
            <div id="invLeadResults" style="display:none;position:absolute;top:100%;left:0;right:0;z-index:1060;background:#fff;border:1px solid #e2e8f0;border-radius:8px;box-shadow:0 8px 30px rgba(0,0,0,.12);max-height:240px;overflow-y:auto;margin-top:2px"></div>
        </div>
    </div>

    <?php if($type === 'supplier'):?>
    <div class="col-md-4">
        <label class="form-label fw-semibold" style="font-size:.78rem">Supplier <span class="text-danger">*</span></label>
        <select name="supplier_id" class="form-select form-select-sm">
            <option value="">-- Select --</option>
            <?php foreach($suppliers as $s):?>
            <option value="<?= $s['id'] ?>" <?= (($row['supplier_id'] ?? '') == $s['id']) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
            <?php endforeach;?>
        </select>
    </div>
    <?php elseif($type === 'installer'):?>
    <div class="col-md-4">
        <label class="form-label fw-semibold" style="font-size:.78rem">Installer <span class="text-danger">*</span></label>
        <select name="installer_id" class="form-select form-select-sm">
            <option value="">-- Select --</option>
            <?php foreach($installers as $i):?>
            <option value="<?= $i['id'] ?>" <?= (($row['installer_id'] ?? '') == $i['id']) ? 'selected' : '' ?>><?= esc($i['alias_name']) ?></option>
            <?php endforeach;?>
        </select>
    </div>
    <?php else:?>
    <div class="col-md-4">
        <label class="form-label fw-semibold" style="font-size:.78rem">Extras Type <span class="text-danger">*</span></label>
        <select name="extras_id" class="form-select form-select-sm">
            <option value="">-- Select --</option>
            <?php foreach($extras as $e):?>
            <option value="<?= $e['id'] ?>" <?= (($row['extras_id'] ?? '') == $e['id']) ? 'selected' : '' ?>><?= esc($e['name']) ?></option>
            <?php endforeach;?>
        </select>
    </div>
    <?php endif;?>

    <!-- Row 2: Invoice No, Amount, GST, GST Amt -->
    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.78rem">Invoice No. <span class="text-danger">*</span></label>
        <input type="text" name="invoice_no" value="<?= esc($row['invoice_no'] ?? '') ?>" class="form-control form-control-sm" placeholder="Invoice number" required>
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.78rem">Invoice Amount <span class="text-danger">*</span></label>
        <input type="number" name="invoice_amt" value="<?= esc($row['invoice_amt'] ?? '') ?>" class="form-control form-control-sm" step="0.01" placeholder="0.00" required>
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.78rem">GST Applied</label>
        <div style="padding-top:4px">
            <label style="cursor:pointer;font-size:.82rem;margin-right:12px">
                <input type="radio" name="gst_applied" value="Yes" class="form-check-input" <?= (($row['gst_applied'] ?? '') === 'Yes') ? 'checked' : '' ?>> Yes
            </label>
            <label style="cursor:pointer;font-size:.82rem">
                <input type="radio" name="gst_applied" value="No" class="form-check-input" <?= (($row['gst_applied'] ?? 'No') === 'No') ? 'checked' : '' ?>> No
            </label>
        </div>
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.78rem">GST Amt</label>
        <input type="text" name="gst_amt_display" id="invGstAmt" class="form-control form-control-sm" value="<?= number_format((float)($row['gst_amt'] ?? 0), 2) ?>" readonly style="background:#f3f4f6">
    </div>

    <!-- Row 3: Dates -->
    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.78rem">Invoice Date</label>
        <input type="text" name="invoice_date" value="<?= esc($row['invoice_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off" required>
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.78rem">Due Date <span class="text-danger">*</span></label>
        <input type="text" name="due_date" value="<?= esc($row['due_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off" required>
    </div>

    <!-- Row 4: Comment + File -->
    <div class="col-md-6">
        <label class="form-label fw-semibold" style="font-size:.78rem">Comment</label>
        <textarea name="comment" class="form-control form-control-sm" rows="2" placeholder="Optional comment"><?= esc($row['comment'] ?? '') ?></textarea>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold" style="font-size:.78rem">Invoice File</label>
        <input type="file" name="invoice_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
        <div class="form-text" style="font-size:.66rem">PDF, image or document (max 10MB)</div>
        <?php if(!empty($row['id'])):
            $files = db_connect()->table('tbl_invoice_files')->where('invoice_id', (int)$row['id'])->orderBy('id','DESC')->get()->getResultArray();
            if(!empty($files)):
        ?>
        <div class="mt-2">
            <?php foreach($files as $f):?>
            <div class="d-flex align-items-center gap-2 mb-1" style="font-size:.74rem">
                <a href="<?= esc($f['fileurl']) ?>" target="_blank" class="text-primary"><i class="fas fa-file me-1"></i><?= esc($f['filename']) ?></a>
                <button type="button" class="btn btn-xs btn-outline-danger inv-file-del" data-fid="<?= $f['id'] ?>" style="font-size:.6rem;padding:1px 4px"><i class="fas fa-times"></i></button>
            </div>
            <?php endforeach;?>
        </div>
        <?php endif; endif;?>
    </div>
</div>
</form>
<script>
(function(){
    function calc(){
        var amt = parseFloat($('[name="invoice_amt"]').val()) || 0;
        var isGst = $('[name="gst_applied"]:checked').val() === 'Yes';
        var gst = isGst ? Math.round(amt / 11 * 100) / 100 : 0;
        $('#invGstAmt').val(gst.toFixed(2));
    }
    $(document).on('input change', '[name="invoice_amt"]', calc);
    $(document).on('change', '[name="gst_applied"]', calc);
    calc();
})();
</script>
