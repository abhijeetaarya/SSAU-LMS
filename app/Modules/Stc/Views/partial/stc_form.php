<?php
$r  = $row ?? [];
$li = $leadInfo ?? [];
$custName = trim(($li['first_name'] ?? '').' '.($li['last_name'] ?? ''));
$sysType  = $li['system_type'] ?? '';
$defaultGst = ($sysType === 'Commercial') ? 'Yes' : ($r['gst'] ?? 'No');
$defaultStcs = ($stcType === 'panel') ? ($li['no_stc'] ?? '') : ($li['no_battery_stc'] ?? '');
if(!empty($r['no_of_stc'])) $defaultStcs = $r['no_of_stc'];
?>

<?php if(!empty($li)):?>
<div class="mb-3" style="background:#f8fafc;border-radius:8px;padding:8px 12px;border:1px solid #e8ecf1;font-size:.76rem">
    <div class="d-flex gap-3 flex-wrap">
        <div><span style="color:#94a3b8;font-weight:600">LMS ID:</span> <strong>#<?= (int)($li['id'] ?? 0) ?></strong></div>
        <div><span style="color:#94a3b8;font-weight:600">Customer:</span> <strong><?= esc($custName) ?></strong></div>
        <div><span style="color:#94a3b8;font-weight:600">System:</span> <?= esc($sysType ?: '-') ?></div>
        <div><span style="color:#94a3b8;font-weight:600">kW:</span> <?= $stcType === 'panel' ? esc($li['ttl_system_size'] ?? '-') : esc($li['ttl_battery_size'] ?? '-') ?></div>
    </div>
</div>
<?php endif;?>

<form id="stcFormInner">
    <input type="hidden" name="lead_id" value="<?= (int)$leadId ?>">
    <input type="hidden" name="stc_type" value="<?= esc($stcType) ?>">

    <!-- Applied Section -->
    <div class="mb-2" style="font-size:.78rem;font-weight:700;color:#0369a1;border-bottom:1px solid #e0f2fe;padding-bottom:4px"><i class="fas fa-paper-plane me-1"></i>Applied</div>
    <div class="row g-2 mb-3">
        <div class="col-6">
            <label class="form-label fw-semibold" style="font-size:.74rem">Submitted To</label>
            <select name="submitted_to" class="form-select form-select-sm">
                <option value="">-- Select Supplier --</option>
                <?php foreach($suppliers as $s):?>
                <option value="<?= $s['id'] ?>" <?= (($r['submitted_to'] ?? '') == $s['id']) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                <?php endforeach;?>
            </select>
        </div>
        <div class="col-6">
            <label class="form-label fw-semibold" style="font-size:.74rem">Submitted Date</label>
            <input type="text" name="submitted_date" value="<?= esc($r['submitted_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">No. of STCs</label>
            <input type="number" name="no_of_stc" value="<?= esc($defaultStcs) ?>" class="form-control form-control-sm stc-calc">
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">Today's STC Price</label>
            <div class="input-group input-group-sm"><span class="input-group-text">$</span>
            <input type="number" name="todays_stc_price" value="<?= esc($r['todays_stc_price'] ?? '') ?>" class="form-control form-control-sm" step="0.01"></div>
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">STC Price (We Get)</label>
            <div class="input-group input-group-sm"><span class="input-group-text">$</span>
            <input type="number" name="stc_price_we_get" value="<?= esc($r['stc_price_we_get'] ?? '') ?>" class="form-control form-control-sm stc-calc" step="0.01"></div>
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">GST</label>
            <select name="gst" class="form-select form-select-sm stc-calc">
                <option value="No" <?= $defaultGst === 'No' ? 'selected' : '' ?>>No</option>
                <option value="Yes" <?= $defaultGst === 'Yes' ? 'selected' : '' ?>>Yes</option>
            </select>
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">Expected Price</label>
            <div class="input-group input-group-sm"><span class="input-group-text">$</span>
            <input type="text" name="expected_price" value="<?= number_format((float)($r['expected_price'] ?? 0), 2) ?>" class="form-control form-control-sm" readonly style="background:#f3f4f6"></div>
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">PVD Number</label>
            <input type="text" name="pvd_number" value="<?= esc($r['pvd_number'] ?? '') ?>" class="form-control form-control-sm">
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">Bulk Upload ID</label>
            <input type="text" name="bulk_upload_id" value="<?= esc($r['bulk_upload_id'] ?? '') ?>" class="form-control form-control-sm">
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">Audit Fee Paid</label>
            <input type="text" name="audit_fee_paid_date" value="<?= esc($r['audit_fee_paid_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">STC Sold</label>
            <input type="text" name="stc_sold_date" value="<?= esc($r['stc_sold_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
        </div>
    </div>

    <!-- Received Section -->
    <div class="mb-2" style="font-size:.78rem;font-weight:700;color:#059669;border-bottom:1px solid #d1fae5;padding-bottom:4px"><i class="fas fa-check-circle me-1"></i>Received</div>
    <div class="row g-2 mb-3">
        <div class="col-6">
            <label class="form-label fw-semibold" style="font-size:.74rem">Receipt ID</label>
            <input type="text" name="receipt_id" value="<?= esc($r['receipt_id'] ?? '') ?>" class="form-control form-control-sm">
        </div>
        <div class="col-6">
            <label class="form-label fw-semibold" style="font-size:.74rem">Received Date</label>
            <input type="text" name="received_date" value="<?= esc($r['received_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">Total Amount</label>
            <div class="input-group input-group-sm"><span class="input-group-text">$</span>
            <input type="number" name="total_amount" value="<?= esc($r['total_amount'] ?? '') ?>" class="form-control form-control-sm rcv-calc" step="0.01"></div>
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">Amount (excl GST)</label>
            <div class="input-group input-group-sm"><span class="input-group-text">$</span>
            <input type="text" name="amount" value="<?= number_format((float)($r['amount'] ?? 0), 2) ?>" class="form-control form-control-sm" readonly style="background:#f3f4f6"></div>
        </div>
        <div class="col-4">
            <label class="form-label fw-semibold" style="font-size:.74rem">GST Amount</label>
            <div class="input-group input-group-sm"><span class="input-group-text">$</span>
            <input type="text" name="gst_amount" value="<?= number_format((float)($r['gst_amount'] ?? 0), 2) ?>" class="form-control form-control-sm" readonly style="background:#f3f4f6"></div>
        </div>
    </div>

    <!-- Invoice Files -->
    <div class="mb-2" style="font-size:.78rem;font-weight:700;color:#7c3aed;border-bottom:1px solid #e9d5ff;padding-bottom:4px"><i class="fas fa-paperclip me-1"></i>Invoice Files</div>
    <div class="mb-2">
        <input type="file" name="files[]" multiple class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv" id="stcFileInput">
        <div class="form-text" style="font-size:.64rem">PDF, images, documents (max 10MB each)</div>
    </div>
    <?php if(!empty($files)):?>
    <div class="mb-3" id="stcFileList">
        <?php foreach($files as $f):?>
        <div class="d-flex align-items-center gap-2 mb-1" style="font-size:.74rem" data-fid="<?= $f['id'] ?>">
            <i class="fas fa-file text-muted" style="font-size:.7rem"></i>
            <a href="<?= esc($f['fileurl']) ?>" target="_blank" class="text-primary" style="flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($f['filename']) ?></a>
            <button type="button" class="btn btn-xs btn-outline-danger stc-file-del" data-fid="<?= $f['id'] ?>" style="font-size:.58rem;padding:1px 4px"><i class="fas fa-times"></i></button>
        </div>
        <?php endforeach;?>
    </div>
    <?php endif;?>
</form>

<script>
(function(){
    var $f = $('#stcFormInner');
    // Expected price calc
    function calcExp(){
        var n = parseInt($f.find('[name="no_of_stc"]').val())||0;
        var p = parseFloat($f.find('[name="stc_price_we_get"]').val())||0;
        var g = $f.find('[name="gst"]').val()==='Yes' ? 1.1 : 1;
        $f.find('[name="expected_price"]').val((Math.round(n*p*g*100)/100).toFixed(2));
    }
    // Received calc
    function calcRcv(){
        var tot = parseFloat($f.find('[name="total_amount"]').val())||0;
        var isGst = $f.find('[name="gst"]').val()==='Yes';
        var amt = isGst ? Math.round(tot/1.1*100)/100 : tot;
        var gst = isGst ? Math.round((tot-amt)*100)/100 : 0;
        $f.find('[name="amount"]').val(amt.toFixed(2));
        $f.find('[name="gst_amount"]').val(gst.toFixed(2));
    }
    $f.on('input change', '.stc-calc', calcExp);
    $f.on('input change', '.rcv-calc', calcRcv);
})();
</script>
