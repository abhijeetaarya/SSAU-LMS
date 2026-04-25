<?php
$d   = $stcData ?? [];
$sys = $systemStc ?? [];
$defaultStc   = $sys['no_battery_stc'] ?? '';
$custType     = $arInfo['system_type'] ?? '';
$defaultGst   = !empty($d['gst']) ? $d['gst'] : ($custType === 'Commercial' ? 'Yes' : 'No');
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="bty_stc_detail">
<div class="card border shadow-sm">
    <div class="sf-section-header">
        <div class="sf-section-title">
            Battery STC Detail
            <a href="https://www.rec-registry.gov.au/rec-registry/app/calculators/sgu-stc-calculator" target="_blank"
               class="ms-2" style="font-size:.72rem;text-decoration:underline;color:var(--bs-primary)"
               data-bs-toggle="tooltip" title="Open REC Registry STC Calculator">
                Calculate STC <i class="fas fa-external-link-alt ms-1" style="font-size:.6rem"></i>
            </a>
        </div>
        <div class="ms-auto">
            <button type="button" class="btn btn-sm btn-primary" id="btyStcSaveBtn" style="font-size:.72rem;border-radius:6px;padding:3px 12px"><i class="fas fa-save me-1"></i>Save</button>
        </div>
    </div>
    <div class="card-body sf-fields">

        <!-- Applied -->
        <div class="sf-sub-title">Applied</div>
        <div class="sf-row-6">
            <div class="sf-field"><label>Submitted to</label><select id="bty_submitted_to" name="submitted_to" class="form-select form-select-sm"><option value="">-- Select --</option><?php foreach(($suppliers ?? []) as $s): ?><option value="<?= $s['id'] ?>" <?= (!empty($d['submitted_to']) && $d['submitted_to'] == $s['id']) ? 'selected' : '' ?>><?= esc(humanize($s['name'])) ?></option><?php endforeach; ?></select></div>
            <div class="sf-field"><label>Customer type</label><input type="text" id="bty_customer_type" class="form-control form-control-sm" value="<?= esc($custType) ?>" readonly></div>
            <div class="sf-field"><label>Submitted date</label><input type="text" id="bty_submitted_date" name="submitted_date" class="form-control form-control-sm js-date" value="<?= esc($d['submitted_date'] ?? '') ?>" autocomplete="off"></div>
            <div class="sf-field"><label>No. of STCs</label><input type="number" id="bty_no_of_stc" name="no_of_stc" class="form-control form-control-sm bty-stc-calc-trigger" value="<?= esc($d['no_of_stc'] ?? $defaultStc) ?>" step="1" min="0"></div>
            <div class="sf-field"><label>Today's STC price</label><div class="input-group input-group-sm"><span class="input-group-text">$</span><input type="number" id="bty_todays_stc_price" name="todays_stc_price" class="form-control form-control-sm" value="<?= esc($d['todays_stc_price'] ?? '') ?>" step="0.01"></div></div>
            <div class="sf-field"><label>STC price (we get)</label><div class="input-group input-group-sm"><span class="input-group-text">$</span><input type="number" id="bty_stc_price_we_get" name="stc_price_we_get" class="form-control form-control-sm bty-stc-calc-trigger" value="<?= esc($d['stc_price_we_get'] ?? '') ?>" step="0.01"></div></div>
        </div>
        <div class="sf-row-6">
            <div class="sf-field"><label>GST</label><select id="bty_gst" name="gst" class="form-select form-select-sm bty-stc-calc-trigger"><option value="No" <?= $defaultGst === 'No' ? 'selected' : '' ?>>No</option><option value="Yes" <?= $defaultGst === 'Yes' ? 'selected' : '' ?>>Yes</option></select></div>
            <div class="sf-field"><label>Expected price</label><div class="input-group input-group-sm"><span class="input-group-text">$</span><input type="text" id="bty_expected_price" name="expected_price" class="form-control form-control-sm" value="<?= esc($d['expected_price'] ?? '') ?>" readonly></div></div>
            <div class="sf-field"><label>PVD number</label><input type="text" id="bty_pvd_number" name="pvd_number" class="form-control form-control-sm" value="<?= esc($d['pvd_number'] ?? '') ?>"></div>
            <div class="sf-field"><label>Bulk upload ID</label><input type="text" id="bty_bulk_upload_id" name="bulk_upload_id" class="form-control form-control-sm" value="<?= esc($d['bulk_upload_id'] ?? '') ?>"></div>
            <div class="sf-field"><label>Audit fee paid</label><input type="text" id="bty_audit_fee_paid_date" name="audit_fee_paid_date" class="form-control form-control-sm js-date" value="<?= esc($d['audit_fee_paid_date'] ?? '') ?>" autocomplete="off"></div>
            <div class="sf-field"><label>STC Sold</label><input type="text" id="bty_stc_sold_date" name="stc_sold_date" class="form-control form-control-sm js-date" value="<?= esc($d['stc_sold_date'] ?? '') ?>" autocomplete="off"></div>
        </div>

        <!-- Received -->
        <div class="sf-sub-title" style="margin-top:6px">Received</div>
        <div class="sf-row-6">
            <div class="sf-field"><label>Receipt ID</label><input type="text" id="bty_receipt_id" name="receipt_id" class="form-control form-control-sm" value="<?= esc($d['receipt_id'] ?? '') ?>"></div>
            <div class="sf-field"><label>Received date</label><input type="text" id="bty_received_date" name="received_date" class="form-control form-control-sm js-date" value="<?= esc($d['received_date'] ?? '') ?>" autocomplete="off"></div>
            <div class="sf-field"><label>Amount</label><div class="input-group input-group-sm"><span class="input-group-text">$</span><input type="text" id="bty_amount" name="amount" class="form-control form-control-sm" value="<?= esc($d['amount'] ?? '') ?>" readonly></div></div>
            <div class="sf-field"><label>GST amount</label><div class="input-group input-group-sm"><span class="input-group-text">$</span><input type="text" id="bty_gst_amount" name="gst_amount" class="form-control form-control-sm" value="<?= esc($d['gst_amount'] ?? '0') ?>" readonly></div></div>
            <div class="sf-field"><label>Total amount</label><div class="input-group input-group-sm"><span class="input-group-text">$</span><input type="number" id="bty_total_amount" name="total_amount" class="form-control form-control-sm bty-rcv-calc-trigger" value="<?= esc($d['total_amount'] ?? '0') ?>" step="0.01"></div></div>
        </div>

    </div>
</div>
</div>
</div>

<script>
(function(){
    var LEAD_ID=<?= (int)($arInfo['id'] ?? 0) ?>,STC_TYPE='battery',$s=$('#bty_stc_detail');
    function calcExp(){var n=parseFloat($s.find('#bty_no_of_stc').val())||0,p=parseFloat($s.find('#bty_stc_price_we_get').val())||0,g=$s.find('#bty_gst').val()==='Yes'?1.1:1;$s.find('#bty_expected_price').val((n*p*g)?((n*p*g).toFixed(2)):'');}
    function calcRcv(){var t=parseFloat($s.find('#bty_total_amount').val())||0,g=$s.find('#bty_gst').val()==='Yes';if(g&&t>0){var a=t/1.1;$s.find('#bty_amount').val(a.toFixed(2));$s.find('#bty_gst_amount').val((t-a).toFixed(2));}else{$s.find('#bty_amount').val(t?t.toFixed(2):'');$s.find('#bty_gst_amount').val('0.00');}}
    $s.on('input change','.bty-stc-calc-trigger',calcExp);$s.on('input change','.bty-rcv-calc-trigger',calcRcv);
    $s.find('.js-date').each(function(){flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});
    $s.find('#btyStcSaveBtn').on('click',function(){var $b=$(this).prop('disabled',true);
        appAjax({url:BASE_URL+'/salesform-api/save_stc_data',data:{lead_id:LEAD_ID,stc_type:STC_TYPE,submitted_to:$s.find('#bty_submitted_to').val(),customer_type:$s.find('#bty_customer_type').val(),submitted_date:$s.find('#bty_submitted_date').val(),no_of_stc:$s.find('#bty_no_of_stc').val(),todays_stc_price:$s.find('#bty_todays_stc_price').val(),stc_price_we_get:$s.find('#bty_stc_price_we_get').val(),gst:$s.find('#bty_gst').val(),expected_price:$s.find('#bty_expected_price').val(),pvd_number:$s.find('#bty_pvd_number').val(),bulk_upload_id:$s.find('#bty_bulk_upload_id').val(),audit_fee_paid_date:$s.find('#bty_audit_fee_paid_date').val(),stc_sold_date:$s.find('#bty_stc_sold_date').val(),receipt_id:$s.find('#bty_receipt_id').val(),received_date:$s.find('#bty_received_date').val(),amount:$s.find('#bty_amount').val(),gst_amount:$s.find('#bty_gst_amount').val(),total_amount:$s.find('#bty_total_amount').val()},
            onSuccess:function(r){$b.prop('disabled',false);if(r.error==='No'){if(typeof show_success_alert==='function')show_success_alert('Saved',r.message);}else{if(typeof show_error_alert==='function')show_error_alert('Error',r.message);}},onError:function(){$b.prop('disabled',false);}});
    });
    if($s.closest('.sf-section').data('can-edit')!='1'){$s.find('input,select').prop('disabled',true);$s.find('#btyStcSaveBtn').hide();}
    calcExp();calcRcv();
})();
</script>
