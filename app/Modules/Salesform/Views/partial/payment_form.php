<?php
$isRefund = ($action ?? '') === 'Refund';
?>
<?= form_open_multipart('salesform-api/payment_form_post', 'id="pd_payment_frm"') ?>
<input type="hidden" name="action" value="<?= esc($action ?? 'Add') ?>">
<input type="hidden" name="lead_id" value="<?= esc($lead_id) ?>">
<input type="hidden" name="id" value="<?= esc($id ?? '') ?>">
<input type="hidden" name="old_amount" value="<?= esc($rdata['payment_amount'] ?? 0) ?>">

<?php if($isRefund):?>
<!-- Refund mode: type locked to 6 -->
<input type="hidden" name="payment_type" value="6">
<?php endif;?>

<!-- Row 1: Type + Amount + Fee -->
<div class="pd-pf-row">
    <?php if(!$isRefund):?>
    <div class="pd-pf-fld pd-pf-grow">
        <label>Type <span class="text-danger">*</span></label>
        <select name="payment_type">
            <option value="">-- Select --</option>
            <?php foreach($arPaymentType ?? [] as $type):?>
            <option value="<?= $type['id'] ?>" <?= (!empty($rdata) && $rdata['payment_type'] == $type['id']) ? 'selected' : '' ?>><?= esc(humanize($type['payment_type'])) ?></option>
            <?php endforeach;?>
        </select>
        <div class="invalid-feedback d-block pfi-err" data-field="payment_type"></div>
    </div>
    <?php endif;?>
    <div class="pd-pf-fld pd-pf-grow">
        <label><?= $isRefund ? 'Refund amount' : 'Amount' ?> <span class="text-danger">*</span></label>
        <div class="pd-pf-ig"><span>$</span><input type="text" name="payment_amount" value="<?= esc($rdata['payment_amount'] ?? '') ?>" class="numberndecimal" placeholder="0.00"></div>
        <div class="invalid-feedback d-block pfi-err" data-field="payment_amount"></div>
    </div>
    <?php if(!$isRefund):?>
    <div class="pd-pf-fld" id="fee_div" style="display:none">
        <label>Fee</label>
        <div class="pd-pf-ig"><span>$</span><input type="text" name="fee" value="<?= esc($rdata['fee'] ?? '') ?>" class="numberndecimal" placeholder="0.00"></div>
        <div class="invalid-feedback d-block pfi-err" data-field="fee"></div>
    </div>
    <?php endif;?>
</div>

<!-- Row 2: Method + Date -->
<div class="pd-pf-row">
    <div class="pd-pf-fld pd-pf-grow">
        <label>Method <span class="text-danger">*</span></label>
        <select name="payment_method">
            <option value="">-- Select --</option>
            <?php foreach($arPaymentMethod ?? [] as $method):?>
            <option value="<?= $method['id'] ?>" <?= (!empty($rdata) && $rdata['payment_method'] == $method['id']) ? 'selected' : '' ?>><?= esc(humanize($method['payment_method'])) ?></option>
            <?php endforeach;?>
        </select>
        <div class="invalid-feedback d-block pfi-err" data-field="payment_method"></div>
    </div>
    <div class="pd-pf-fld pd-pf-grow">
        <label><?= $isRefund ? 'Refund date' : 'Payment date' ?> <span class="text-danger">*</span></label>
        <input type="text" name="payment_date" value="<?= (!empty($rdata) && !empty($rdata['payment_date'])) ? date_display($rdata['payment_date']) : '' ?>" class="js-flatpickr" placeholder="dd-mm-yyyy" autocomplete="off" readonly>
        <div class="invalid-feedback d-block pfi-err" data-field="payment_date"></div>
    </div>
</div>

<?php if(!$isRefund):?>
<!-- Row 3: Next payment + Evidence (not for refund) -->
<div class="pd-pf-row">
    <div class="pd-pf-fld pd-pf-grow">
        <label>Next payment</label>
        <input type="text" name="next_payment_date" value="<?= (!empty($rdata) && !empty($rdata['next_payment_date'])) ? date_display($rdata['next_payment_date']) : '' ?>" class="js-flatpickr" placeholder="dd-mm-yyyy" autocomplete="off" readonly>
    </div>
    <div class="pd-pf-fld pd-pf-grow">
        <label>Evidence</label>
        <input type="file" name="payment_evidence" accept=".jpg,.jpeg,.png,.pdf">
    </div>
</div>
<?php else:?>
<!-- Row 3: Refund reason + Evidence -->
<div class="pd-pf-row">
    <div class="pd-pf-fld pd-pf-grow">
        <label>Refund reason</label>
        <input type="text" name="refund_reason" value="" placeholder="e.g. Overcharged, cancellation, etc.">
    </div>
    <div class="pd-pf-fld pd-pf-grow">
        <label>Evidence</label>
        <input type="file" name="payment_evidence" accept=".jpg,.jpeg,.png,.pdf">
    </div>
</div>
<?php endif;?>

<!-- Options -->
<?php if(!$isRefund):?>
<div class="pd-pf-opts">
    <label><input type="checkbox" name="send_receipt" value="Yes" class="form-check-input"> Email receipt to customer</label>
    <label><input type="checkbox" name="add_receipt_remarks" value="Yes" class="form-check-input"> Add remarks</label>
</div>
<div id="receipt_remarks" style="display:none;margin-top:4px">
    <textarea name="receipt_remarks" rows="2" placeholder="Receipt remarks..."></textarea>
</div>
<?php endif;?>

<?= form_close() ?>
<?= $phptojs ?? '' ?>

<style>
/* ─── Payment form rows ─── */
.pd-pf-row{display:flex;gap:8px;margin-bottom:8px;align-items:flex-start}
.pd-pf-fld{display:flex;flex-direction:column;gap:2px;min-width:0}
.pd-pf-grow{flex:1}
.pd-pf-fld label{font-size:.6rem;font-weight:700;color:var(--bs-secondary-color,#6b7280);line-height:1;white-space:nowrap}
.pd-pf-fld select,
.pd-pf-fld input[type="text"]{font-size:.72rem;padding:5px 8px;border:1.5px solid var(--bs-border-color,#d4d8e1);border-radius:5px;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#1f2937);width:100%;transition:border-color .15s;box-sizing:border-box}
.pd-pf-fld input[type="file"]{font-size:.64rem;padding:4px 6px;border:1.5px solid var(--bs-border-color,#d4d8e1);border-radius:5px;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#1f2937);width:100%;box-sizing:border-box}
.pd-pf-fld select:focus,
.pd-pf-fld input:focus{border-color:var(--bs-primary,#696cff);outline:none;box-shadow:0 0 0 2px rgba(105,108,255,.1)}

/* $ input group */
.pd-pf-ig{display:flex;align-items:center}
.pd-pf-ig span{font-size:.68rem;padding:5px 8px;background:var(--bs-tertiary-bg,#f3f4f6);border:1.5px solid var(--bs-border-color,#d4d8e1);border-right:none;border-radius:5px 0 0 5px;color:var(--bs-secondary-color,#6b7280);font-weight:600;flex-shrink:0;line-height:1}
.pd-pf-ig input{border-radius:0 5px 5px 0!important;min-width:0}

/* Options */
.pd-pf-opts{display:flex;gap:14px;flex-wrap:wrap;padding:4px 0 2px}
.pd-pf-opts label{font-size:.7rem;font-weight:500;color:var(--bs-secondary-color,#4b5563);display:flex;align-items:center;gap:5px;cursor:pointer;margin:0}
.pd-pf-opts .form-check-input{width:13px;height:13px;margin:0}
#receipt_remarks textarea{width:100%;font-size:.72rem;padding:5px 8px;border:1.5px solid var(--bs-border-color,#d4d8e1);border-radius:5px;resize:vertical;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#1f2937);box-sizing:border-box}

/* ─── Dark mode ─── */
[data-bs-theme=dark] .pd-pf-opts label{color:var(--bs-secondary-color,#a09dba)}

/* ─── Mobile ─── */
@media(max-width:480px){
  .pd-pf-row{flex-direction:column;gap:6px}
}
</style>

<script>
(function($){
    var $wrap = $('#pd_payment_frm').closest('.ss-pfi');
    var isRefund = $('[name="action"]').val() === 'Refund';

    if(!isRefund){
        $wrap.off('change.pftype').on('change.pftype', '[name="payment_type"]', function(){
            $('#fee_div').toggle($(this).val() === '3');
        });
        $wrap.off('change.pfreceipt').on('change.pfreceipt', '[name="add_receipt_remarks"]', function(){
            $('#receipt_remarks').toggle($(this).prop('checked'));
        });
        $wrap.off('keyup.pfamt').on('keyup.pfamt', '[name="payment_amount"]', function(){
            if($('[name="payment_type"]').val() === '3' && typeof arPaymentDetail !== 'undefined'){
                var amt = parseFloat($(this).val()) || 0;
                $('[name="fee"]').val((parseFloat(arPaymentDetail.financed_amount) - amt).toFixed(2));
            }
        });
        if($('[name="payment_type"]').val() === '3') $('#fee_div').show();
    }

    // Init flatpickr date pickers
    $wrap.find('.js-flatpickr').each(function(){
        if(typeof flatpickr !== 'undefined'){
            flatpickr(this, {
                dateFormat: 'd/m/Y',
                allowInput: false,
                disableMobile: true,
                clickOpens: true
            });
        }
    });
})(jQuery);
</script>
