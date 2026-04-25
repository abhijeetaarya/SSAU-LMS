<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php
$pd = $payment ?? [];
$pocketCost  = (float)($pd['pocket_cost'] ?? 0);
$totalSale   = (float)($pd['total_sale_price'] ?? 0);
$stcPrice    = (float)($pd['stc_price'] ?? 0);
$batStcPrice = (float)($pd['battery_stc_price'] ?? 0);
$noStc       = (int)($pd['no_stc'] ?? 0);
$stcRate     = (float)($pd['stc_rate'] ?? 0);
$noBatStc    = (int)($pd['no_battery_stc'] ?? 0);
$batStcRate  = (float)($pd['battery_stc_rate'] ?? 0);
$finApplied  = ($pd['finance_applied'] ?? 'No') === 'Yes';
$finAmount   = (float)($pd['financed_amount'] ?? 0) + (float)($pd['finance_fee'] ?? 0);
$balanceDue  = (float)($pd['balance_form_customer'] ?? 0);
$rebateRows  = $pd['arRebates'] ?? [];
$costRows    = $pd['arAllCostData'] ?? [];
$payRows     = $pd['arPayments'] ?? [];
$afterSaleCosts = array_filter($costRows, fn($c) => ($c['before_sale'] ?? 1) == 0);

// Group products and build system description
$grouped = ['Panel' => [], 'Inverter' => [], 'Battery' => []];
$pvSize = 0; $btySize = 0;
foreach($products as $p){
    $pid = (int)($p['pid'] ?? 0);
    $type = match($pid){ 1 => 'Panel', 2 => 'Inverter', 3 => 'Battery', default => 'Other' };
    $grouped[$type][] = $p;
    if($pid === 1) $pvSize += (float)($p['system_size'] ?? 0);
    if($pid === 3) $btySize += (float)($p['system_size'] ?? 0);
}
$sysDesc = 'Total system cost inc. GST';
if($pvSize > 0 && $btySize > 0) {
    $sysDesc = round($pvSize, 1) . 'kW Solar system with ' . round($btySize, 1) . 'kWh battery storage';
} elseif($pvSize > 0) {
    $sysDesc = round($pvSize, 1) . 'kW Solar system';
} elseif($btySize > 0) {
    $sysDesc = round($btySize, 1) . 'kWh Battery storage';
}
?>
<style>
.inv-toolbar{max-width:860px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:8px 0}
.inv-toolbar-left{font-size:.88rem;font-weight:700;color:#0f172a}
.inv-toolbar-left small{display:block;font-size:.74rem;font-weight:400;color:#94a3b8}
.inv-toolbar-right{display:flex;gap:6px}
/* A4 Preview */
.inv-a4{max-width:860px;margin:0 auto;background:#fff;box-shadow:0 0 16px rgba(0,0,0,.06);border:1px solid #e2e8f0;border-top:6px solid #1e3a5f;border-radius:0 0 6px 6px;padding:0;font-family:Helvetica,Arial,sans-serif;font-size:11px;color:#1a1a2e;line-height:1.35}
.inv-a4 table{width:100%;border-spacing:0;border-collapse:collapse}
.inv-a4 td,.inv-a4 th{vertical-align:top}
.inv-a4 p{font-size:11px;margin:0 0 2px;line-height:1.4}
.inv-a4 b{font-weight:700}
.inv-inner{padding:28px 32px}
/* Editable fields */
.inv-a4 input.inv-edit,.inv-a4 textarea.inv-edit{border:none;border-bottom:1px dashed #cbd5e1;font-family:inherit;font-size:11px;padding:2px 0;outline:none;background:transparent;width:100%;resize:none;color:#1e293b}
.inv-a4 input.inv-edit:focus,.inv-a4 textarea.inv-edit:focus{border-bottom-color:#f59e0b;background:#fffbeb}
.inv-a4 .inv-date-edit{width:110px;text-align:right;border:none;border-bottom:1px dashed #cbd5e1;font-family:inherit;font-size:11px;padding:2px 0;outline:none;background:transparent;color:#1e3a5f;font-weight:700}
.inv-a4 .inv-date-edit:focus{border-bottom-color:#f59e0b;background:#fffbeb}
/* Info bar */
.inv-info-bar{display:flex;background:#f1f5f9;border-top:2px solid #1e3a5f;padding:12px 32px;gap:16px;margin-bottom:0}
.inv-info-left{flex:1}
.inv-info-right{text-align:right}
.inv-info-right table{margin-left:auto}
.inv-info-right td{padding:1px 0;font-size:10px}
.inv-info-right .lbl{text-align:right;padding-right:8px;color:#64748b;font-weight:600}
.inv-info-right .val{text-align:right;font-weight:700;color:#1e3a5f}
/* Bill to */
.inv-bill-box{background:#fff;border:1px solid #e2e8f0;padding:10px 12px;border-radius:4px}
.inv-bill-label{font-size:8px;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px}
/* Line items */
.inv-li{border:none;margin-bottom:6px}
.inv-li th{background:#1e3a5f;color:#fff;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:8px 10px}
.inv-li th.r{text-align:right}
.inv-li td{padding:6px 10px;font-size:11px;border-bottom:1px solid #f1f5f9}
.inv-li td.r{text-align:right;font-variant-numeric:tabular-nums;width:130px}
.inv-li .li-main td{font-weight:700;color:#1e293b;font-size:11.5px;border-bottom:1px solid #e2e8f0}
.inv-li .li-ded td{color:#64748b;font-weight:500}
.inv-li .li-ded td.r{color:#64748b}
.inv-li .li-ded-red td.r{color:#dc2626}
.inv-li .li-ded-grn td.r{color:#059669}
.inv-li .li-sub td{font-weight:700;color:#1e293b;font-size:11.5px;background:#f8fafc;border-top:2px solid #cbd5e1;border-bottom:2px solid #cbd5e1}
.inv-li .li-bal td{font-weight:700;font-size:12px;color:#fff;background:#f59e0b;border-top:2px solid #d97706;padding:10px 12px}
.inv-li .li-bal-paid td{background:#059669;border-top-color:#047857}
/* Spec */
.inv-spec{background:#fefce8;border:1px solid #fde68a;border-radius:4px;padding:10px 12px;margin-bottom:10px}
.inv-spec p{font-size:11px}
.inv-spec-title{font-weight:700;font-size:12px;color:#92400e;margin-bottom:6px}
.inv-spec td.lbl{font-weight:700;width:11%;color:#92400e;font-size:10px;padding:2px 4px}
.inv-spec td{font-size:10px;padding:2px 6px}
/* Warning */
.inv-warn{background:#fffbeb;border-left:3px solid #f59e0b;padding:8px 10px;font-size:9px;color:#92400e;line-height:1.5;margin-bottom:10px}
/* Payment options */
.inv-pay-section{border-top:2px dashed #94a3b8;padding-top:12px;margin-top:4px}
.inv-pay-title{font-size:12px;font-weight:700;color:#1e3a5f;margin-bottom:8px}
.inv-pay-opts td{vertical-align:top;font-size:10px;line-height:1.6;padding:0 8px;color:#475569;width:33%}
.inv-pay-opts .po-title{font-size:11px;font-weight:700;color:#1e3a5f;margin-bottom:3px}
/* Footer */
.inv-footer{text-align:center;font-size:9px;color:#94a3b8;padding:10px 0;border-top:1px solid #e2e8f0;margin-top:12px}
.inv-bottom-bar{background:#1e3a5f;height:4px;border-radius:0 0 4px 4px}
/* History */
.inv-history{max-width:860px;margin:16px auto 0}
.inv-hist-row{display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:8px;border:1px solid #e5e7eb;margin-bottom:6px;font-size:.78rem;background:#fff}
.inv-hist-row:hover{border-color:var(--bs-primary)}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

<!-- Toolbar -->
<div class="inv-toolbar">
    <div class="inv-toolbar-left">Customer Invoice<small>Lead #<?= (int)$leadId ?> — <?= esc($custName) ?></small></div>
    <div class="inv-toolbar-right">
        <a href="<?= site_url("salesform/{$leadId}") ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-arrow-left me-1"></i>Back</a>
        <button type="button" class="btn btn-sm btn-outline-primary" id="downloadOnlyBtn" style="border-radius:8px"><i class="fas fa-download me-1"></i>Download</button>
        <button type="button" class="btn btn-sm btn-primary" id="generateInvoiceBtn" style="border-radius:8px"><i class="fas fa-save me-1"></i>Save & Download</button>
        <button type="button" class="btn btn-sm btn-success" id="sendInvoiceBtn" style="border-radius:8px"><i class="fas fa-paper-plane me-1"></i>Send to Customer</button>
    </div>
</div>

<!-- A4 Invoice Preview (WYSIWYG) -->
<div class="inv-a4">

    <!-- Header -->
    <div class="inv-inner" style="padding-bottom:0">
        <table><tr>
            <td style="width:55%">
                <p style="font-size:18px;font-weight:700;color:#1e3a5f;margin-bottom:4px"><?= esc($appConfig->company_name ?? '') ?></p>
                <p style="font-size:9px;color:#64748b;line-height:1.5"><?= esc($appConfig->address ?? '') ?></p>
                <p style="font-size:9px;color:#64748b;line-height:1.5"><?= esc($appConfig->phone_no ?? '') ?><?= !empty($appConfig->email) ? ' | '.esc($appConfig->email) : '' ?></p>
                <?php if(!empty($appConfig->website)):?><p style="font-size:9px;color:#64748b;line-height:1.5"><?= esc($appConfig->website) ?></p><?php endif;?>
                <?php if(!empty($appConfig->abn)):?><p style="font-size:9px;color:#64748b;line-height:1.5">ABN: <?= esc($appConfig->abn) ?></p><?php endif;?>
            </td>
            <td style="width:45%;text-align:right">
                <?php if(!empty($appConfig->logo_url)):?>
                <img src="<?= esc($appConfig->logo_url) ?>" style="width:140px;max-width:100%;margin-bottom:6px"><br>
                <?php endif;?>
                <span style="display:inline-block;background:#f59e0b;color:#fff;font-size:12px;font-weight:700;padding:6px 24px;letter-spacing:1.5px">TAX INVOICE</span>
            </td>
        </tr></table>
    </div>

    <!-- Info bar -->
    <div class="inv-info-bar">
        <div class="inv-info-left">
            <p style="font-size:8px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px">Invoice No.</p>
            <p style="font-size:15px;font-weight:700;color:#1e3a5f"><?= esc($nextNo ?? 'DRAFT') ?></p>
        </div>
        <div class="inv-info-right">
            <table>
                <tr><td class="lbl">Reference:</td><td class="val"><?= esc($lead['ref_no'] ?? $leadId) ?></td></tr>
                <tr><td class="lbl">Invoice date:</td><td class="val"><input type="text" id="invDate" class="inv-date-edit js-date" value="<?= date('Y-m-d') ?>"></td></tr>
                <tr><td class="lbl">Due date:</td><td class="val"><input type="text" id="invDueDate" class="inv-date-edit js-date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></td></tr>
            </table>
        </div>
    </div>

    <!-- Bill To + Line Items -->
    <div class="inv-inner" style="padding-top:16px">

        <!-- Bill To -->
        <table style="margin-bottom:16px"><tr>
            <td style="width:50%">
                <div class="inv-bill-box">
                    <p class="inv-bill-label">Bill to</p>
                    <textarea id="invBillTo" class="inv-edit" rows="1" style="font-weight:700;color:#1e293b"><?= esc($custName) ?></textarea>
                    <textarea id="invBillAddr" class="inv-edit" rows="1" style="color:#64748b"><?= esc($lead['address'] ?? '') ?></textarea>
                    <textarea id="invBillSuburb" class="inv-edit" rows="1" style="color:#64748b"><?= esc(trim(($lead['suburb'] ?? '').' '.($lead['state'] ?? '').' '.($lead['postcode'] ?? ''))) ?></textarea>
                </div>
            </td>
            <td style="width:50%"></td>
        </tr></table>

        <!-- Line Items -->
        <table class="inv-li">
            <tr><th>Description</th><th class="r">Amount (AUD)</th></tr>

            <!-- System cost -->
            <tr class="li-main"><td><?= esc($sysDesc) ?></td><td class="r"><?= number_format($totalSale, 2) ?></td></tr>

            <!-- PV STC -->
            <?php if($stcPrice > 0):?>
            <tr class="li-ded"><td>Less PV STC (<?= $noStc ?> x $<?= number_format($stcRate, 2) ?> /STC)</td><td class="r"><?= number_format($stcPrice, 2) ?></td></tr>
            <?php endif;?>

            <!-- Battery STC -->
            <?php if($batStcPrice > 0):?>
            <tr class="li-ded"><td>Less Battery STC (<?= $noBatStc ?> x $<?= number_format($batStcRate, 2) ?> /STC)</td><td class="r"><?= number_format($batStcPrice, 2) ?></td></tr>
            <?php endif;?>

            <!-- Pocket cost -->
            <tr class="li-sub"><td>Out of the pocket cost (GST inc.)</td><td class="r"><?= number_format($pocketCost, 2) ?></td></tr>

            <!-- Rebates -->
            <?php foreach($rebateRows as $reb):?>
            <tr class="li-ded li-ded-red"><td><?= esc($reb['rebate_label'] ?? 'Rebate') ?></td><td class="r">(<?= number_format((float)($reb['rebate_amount'] ?? 0), 2) ?>)</td></tr>
            <?php endforeach;?>

            <!-- Finance -->
            <?php if($finApplied && $finAmount > 0):?>
            <tr class="li-ded li-ded-red"><td>Less Finance</td><td class="r">(<?= number_format($finAmount, 2) ?>)</td></tr>
            <?php endif;?>

            <!-- After-sale adjustments -->
            <?php foreach($afterSaleCosts as $cost):
                $isDisc = ($cost['type'] ?? '') === 'discount';
            ?>
            <tr class="li-ded <?= $isDisc ? 'li-ded-red' : 'li-ded-grn' ?>"><td><?= esc($cost['reason'] ?? ($isDisc ? 'Discount' : 'Additional charge')) ?></td><td class="r"><?= $isDisc ? '(' : '' ?><?= number_format((float)($cost['cost_inc_gst'] ?? 0), 2) ?><?= $isDisc ? ')' : '' ?></td></tr>
            <?php endforeach;?>

            <!-- Payments -->
            <?php foreach($payRows as $p):
                $pAmt    = (float)($p['payment_amount'] ?? 0);
                $pDate   = !empty($p['payment_date']) ? date('d-M-Y', strtotime($p['payment_date'])) : '';
                $pMethod = $p['payment_method'] ?? '';
                $pType   = strtolower($p['payment_type'] ?? '');
                $pTypeId = (int)($p['payment_type_id'] ?? 0);
                if($pTypeId === 6)                          $desc = 'Refund'.($pDate ? " on {$pDate}" : '').($pMethod ? " by {$pMethod}" : '');
                elseif(strpos($pType,'deposit') !== false)  $desc = 'Less deposit paid'.($pDate ? " on {$pDate}" : '').($pMethod ? " by {$pMethod}" : '');
                else                                        $desc = 'Less Paid'.($pDate ? " on {$pDate}" : '').($pMethod ? " by {$pMethod}" : '');
            ?>
            <tr class="li-ded <?= $pTypeId === 6 ? 'li-ded-grn' : 'li-ded-red' ?>"><td><?= esc($desc) ?></td><td class="r"><?= $pTypeId === 6 ? '' : '(' ?><?= number_format($pAmt, 2) ?><?= $pTypeId === 6 ? '' : ')' ?></td></tr>
            <?php endforeach;?>

            <!-- Balance due -->
            <tr class="li-bal <?= $balanceDue <= 0 ? 'li-bal-paid' : '' ?>"><td>Balance due (inc GST)*</td><td class="r">$ <?= number_format($balanceDue, 2) ?></td></tr>
        </table>

        <!-- Warning -->
        <div class="inv-warn">
            * In case of pending payments:<br>
            1. System warranty will not commence<br>
            2. Grid connection application to your electricity retailer will be on hold
        </div>

        <!-- System Specification -->
        <div class="inv-spec">
            <p class="inv-spec-title">Solar System Specification</p>
            <?php foreach($grouped as $type => $items): if(empty($items)) continue;
                foreach($items as $idx => $p):
            ?>
            <table><tr>
                <td class="lbl"><?= count($items) > 1 ? $type.' '.($idx+1).':' : $type.':' ?></td>
                <td><?= esc($p['brand'] ?? '') ?></td>
                <td><?= esc($p['model'] ?? '') ?></td>
                <td><?= esc($p['product_no'] ?? '') ?> x <?= esc($p['size'] ?? '') ?> <?= esc($p['product_unit'] ?? '') ?></td>
            </tr></table>
            <?php endforeach; endforeach; ?>
        </div>

        <!-- Payment Options -->
        <div class="inv-pay-section">
            <p class="inv-pay-title">Payment Options</p>
            <table class="inv-pay-opts"><tr>
                <td>
                    <p class="po-title">Bank Deposit</p>
                    <p><b>Pay using EFT:</b><br>
                    Name: <?= esc($appConfig->acc_name ?? $appConfig->company_name ?? '') ?><br>
                    <?php if(!empty($appConfig->bsb)):?>BSB: <?= esc($appConfig->bsb) ?><br><?php endif;?>
                    <?php if(!empty($appConfig->acc_no)):?>AC#: <?= esc($appConfig->acc_no) ?><br><?php endif;?>
                    Ref#: <?= esc($leadId) ?></p>
                </td>
                <td>
                    <p class="po-title">Mail to</p>
                    <p><b>Cheques payable to:</b><br>
                    <?= esc($appConfig->company_name ?? '') ?><br>
                    <b>Address:</b><br>
                    <?= esc($appConfig->address ?? '') ?></p>
                </td>
                <td>
                    <p class="po-title">Credit Card</p>
                    <p>Call us on <?= esc($appConfig->phone_no ?? '') ?><br>
                    <?php if(!empty($appConfig->website)):?>or pay online<br><a href="<?= esc($appConfig->website) ?>" target="_blank" style="color:#2563eb;font-size:9px"><?= esc($appConfig->website) ?></a><?php endif;?>
                    </p>
                </td>
            </tr></table>
        </div>

        <!-- Footer -->
        <p class="inv-footer">Thank you for choosing <?= esc($appConfig->company_name ?? '') ?></p>

    </div><!-- /inv-inner -->

    <!-- Bottom bar -->
    <div class="inv-bottom-bar"></div>

</div><!-- /inv-a4 -->

<!-- Invoice History -->
<?php if(!empty($invoices)):?>
<div class="inv-history">
    <h6 style="font-size:.84rem;font-weight:700;margin-bottom:8px"><i class="fas fa-history me-1 text-muted"></i>Previous Invoices</h6>
    <?php foreach($invoices as $inv):?>
    <div class="inv-hist-row">
        <i class="fas fa-file-pdf" style="color:#dc2626"></i>
        <div style="flex:1"><strong><?= esc($inv['invoice_no'] ?? '') ?></strong><span class="text-muted ms-2" style="font-size:.72rem"><?= !empty($inv['invoice_date']) ? date('d M Y', strtotime($inv['invoice_date'])) : '' ?></span></div>
        <span style="font-weight:700;font-size:.82rem">$<?= number_format((float)($inv['total_amount'] ?? 0), 2) ?></span>
        <span class="text-muted" style="font-size:.7rem">by <?= esc($inv['sent_by_name'] ?? '') ?></span>
        <?php if(!empty($inv['invoice_file'])):?>
        <a href="<?= esc($inv['invoice_file']) ?>" target="_blank" class="btn btn-xs btn-outline-primary" style="border-radius:6px"><i class="fas fa-download"></i></a>
        <?php endif;?>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

</div><!-- /container -->

<!-- Hidden download form -->
<form id="downloadForm" method="POST" action="<?= site_url("invoice/{$leadId}/download") ?>" target="_blank" style="display:none">
    <?= csrf_field() ?>
    <input type="hidden" name="bill_to" id="dlBillTo">
    <input type="hidden" name="invoice_date" id="dlDate">
    <input type="hidden" name="due_date" id="dlDueDate">
</form>

<script>
$(function(){
    $('.js-date').each(function(){ flatpickr(this, {dateFormat:'Y-m-d', allowInput:true}); });

    function getData(){
        return { bill_to:$('#invBillTo').val().trim(), invoice_date:$('#invDate').val().trim(), due_date:$('#invDueDate').val().trim() };
    }
    function valid(d){
        if(!d.bill_to){$.alert({title:'Required',content:'Please enter Bill To.',type:'orange'});return false;}
        if(!d.invoice_date){$.alert({title:'Required',content:'Please select Invoice Date.',type:'orange'});return false;}
        return true;
    }

    $('#downloadOnlyBtn').on('click',function(){
        var d=getData();if(!valid(d))return;
        $('#dlBillTo').val(d.bill_to);$('#dlDate').val(d.invoice_date);$('#dlDueDate').val(d.due_date);
        $('#downloadForm').submit();
    });

    // Send to customer — generates PDF, saves, emails to customer
    $('#sendInvoiceBtn').on('click',function(){
        var d=getData();if(!valid(d))return;
        var $btn=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Sending...');
        appAjax({url:'<?= site_url("invoice/{$leadId}/send") ?>',data:d,
            onSuccess:function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-paper-plane me-1"></i>Send to Customer');
                if(r.error==='No'){
                    $.confirm({title:'<i class="fas fa-check-circle text-success me-2"></i>Invoice Sent',
                        content:'<strong>'+r.invoice_no+'</strong> has been emailed to <strong>'+(r.sent_to||'customer')+'</strong>.',type:'green',
                        buttons:{reload:{text:'Refresh',btnClass:'btn-success',action:function(){location.reload();}},close:{text:'Close'}}
                    });
                } else { $.alert({title:'Error',content:r.message,type:'red'}); }
            },
            onError:function(){$btn.prop('disabled',false).html('<i class="fas fa-paper-plane me-1"></i>Send to Customer');}
        });
    });

    $('#generateInvoiceBtn').on('click',function(){
        var d=getData();if(!valid(d))return;
        var $btn=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        appAjax({url:'<?= site_url("invoice/{$leadId}/generate") ?>',data:d,
            onSuccess:function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i>Save & Download');
                if(r.error==='No'){
                    if(r.file_url) window.open(r.file_url,'_blank');
                    $.confirm({title:'<i class="fas fa-check-circle text-success me-2"></i>Invoice Saved',
                        content:'<strong>'+r.invoice_no+'</strong> saved and available on customer portal.',type:'green',
                        buttons:{reload:{text:'Refresh',btnClass:'btn-success',action:function(){location.reload();}},close:{text:'Close'}}
                    });
                } else { $.alert({title:'Error',content:r.message,type:'red'}); }
            },
            onError:function(){$btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i>Save & Download');}
        });
    });
});
</script>
<?= $this->endSection() ?>
