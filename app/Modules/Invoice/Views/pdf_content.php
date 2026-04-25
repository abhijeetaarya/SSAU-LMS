<?php
$cfg = $appConfig;
$pd  = $payment ?? [];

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

$rebateRows     = $pd['arRebates'] ?? [];
$costRows       = $pd['arAllCostData'] ?? [];
$payRows        = $pd['arPayments'] ?? [];
$afterSaleCosts = array_filter($costRows, fn($c) => ($c['before_sale'] ?? 1) == 0);

$grouped = ['Panel' => [], 'Inverter' => [], 'Battery' => []];
$pvSize = 0; $btySize = 0;
if(!empty($products)){
    foreach($products as $p){
        $pid = (int)($p['pid'] ?? 0);
        $type = match($pid){ 1 => 'Panel', 2 => 'Inverter', 3 => 'Battery', default => 'Other' };
        $grouped[$type][] = $p;
        if($pid === 1) $pvSize += (float)($p['system_size'] ?? 0);
        if($pid === 3) $btySize += (float)($p['system_size'] ?? 0);
    }
}
$sysDesc = 'Total system cost inc. GST';
if($pvSize > 0 && $btySize > 0)   $sysDesc = round($pvSize,1).'kW Solar system with '.round($btySize,1).'kWh battery storage';
elseif($pvSize > 0)                $sysDesc = round($pvSize,1).'kW Solar system';
elseif($btySize > 0)               $sysDesc = round($btySize,1).'kWh Battery storage';

$invDate = !empty($invoiceDate) ? date('d M Y', strtotime($invoiceDate)) : '';
$dueDateFmt = !empty($dueDate) ? date('d M Y', strtotime($dueDate)) : '';
?>
<html>
<head>
<style>
body{font-family:Helvetica,Arial,sans-serif;font-size:9.5pt;color:#333;margin:0;padding:0}
table{border-collapse:collapse;border-spacing:0;width:100%}
td,th{vertical-align:top}
p{margin:0 0 1px;line-height:1.35}
</style>
</head>
<body>

<!-- ══════════ TOP COLOR BAR ══════════ -->
<table><tr><td style="background-color:#1e3a5f;height:6px;font-size:1px">&nbsp;</td></tr></table>

<!-- ══════════ HEADER ══════════ -->
<table style="margin-top:12px;margin-bottom:16px">
<tr>
    <td style="width:55%">
        <p style="font-size:18pt;font-weight:bold;color:#1e3a5f;margin-bottom:4px"><?= esc($cfg->company_name ?? '') ?></p>
        <p style="font-size:8.5pt;color:#666;line-height:1.5"><?= esc($cfg->address ?? '') ?></p>
        <p style="font-size:8.5pt;color:#666;line-height:1.5"><?= esc($cfg->phone_no ?? '') ?><?= !empty($cfg->email) ? ' | '.esc($cfg->email) : '' ?></p>
        <?php if(!empty($cfg->website)):?><p style="font-size:8.5pt;color:#666;line-height:1.5"><?= esc($cfg->website) ?></p><?php endif;?>
        <?php if(!empty($cfg->abn)):?><p style="font-size:8.5pt;color:#666;line-height:1.5">ABN: <?= esc($cfg->abn) ?></p><?php endif;?>
    </td>
    <td style="width:45%;text-align:right">
        <?php if(!empty($cfg->logo_url)):?>
        <img src="<?= esc($cfg->logo_url) ?>" style="width:140px;margin-bottom:4px"><br>
        <?php endif;?>
        <table><tr><td style="text-align:right;padding-top:6px"><span style="background-color:#f59e0b;color:#fff;font-size:12pt;font-weight:bold;padding:6px 24px;letter-spacing:1.5px">TAX INVOICE</span></td></tr></table>
    </td>
</tr>
</table>

<!-- ══════════ INVOICE INFO BAR ══════════ -->
<table style="margin-bottom:14px;background-color:#f1f5f9;border-top:2px solid #1e3a5f">
<tr>
    <td style="width:50%;padding:12px 14px">
        <p style="font-size:8pt;color:#64748b;font-weight:bold;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px">Invoice No.</p>
        <p style="font-size:14pt;font-weight:bold;color:#1e3a5f"><?= esc($invoiceNo) ?></p>
    </td>
    <td style="width:50%;padding:12px 14px;text-align:right">
        <table>
            <tr><td style="text-align:right;padding:1px 8px;font-size:8.5pt;color:#64748b">Reference:</td><td style="text-align:right;padding:1px 0;font-size:9pt;font-weight:bold;color:#1e3a5f"><?= esc($lead['ref_no'] ?? $lead['lead_id'] ?? '') ?></td></tr>
            <tr><td style="text-align:right;padding:1px 8px;font-size:8.5pt;color:#64748b">Invoice date:</td><td style="text-align:right;padding:1px 0;font-size:9pt;font-weight:bold;color:#1e3a5f"><?= $invDate ?></td></tr>
            <tr><td style="text-align:right;padding:1px 8px;font-size:8.5pt;color:#64748b">Due date:</td><td style="text-align:right;padding:1px 0;font-size:9pt;font-weight:bold;color:#1e3a5f"><?= $dueDateFmt ?></td></tr>
        </table>
    </td>
</tr>
</table>

<!-- ══════════ BILL TO ══════════ -->
<table style="margin-bottom:16px">
<tr>
    <td style="width:50%;padding:10px 14px;background-color:#fff;border:1px solid #e2e8f0">
        <p style="font-size:7.5pt;color:#94a3b8;font-weight:bold;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px">Bill to</p>
        <p style="font-size:10.5pt;font-weight:bold;color:#1e293b"><?= esc($billTo ?? '') ?></p>
        <p style="font-size:9pt;color:#64748b"><?= esc($billAddress ?? '') ?></p>
    </td>
    <td style="width:50%">&nbsp;</td>
</tr>
</table>

<!-- ══════════ LINE ITEMS ══════════ -->
<table style="margin-bottom:6px">
    <!-- Header -->
    <tr>
        <td style="padding:8px 10px;background-color:#1e3a5f;color:#fff;font-size:8pt;font-weight:bold;text-transform:uppercase;letter-spacing:.5px">Description</td>
        <td style="padding:8px 10px;background-color:#1e3a5f;color:#fff;font-size:8pt;font-weight:bold;text-transform:uppercase;letter-spacing:.5px;text-align:right;width:130px">Amount (AUD)</td>
    </tr>

    <!-- System cost -->
    <tr>
        <td style="padding:8px 10px;font-size:10pt;font-weight:bold;color:#1e293b;border-bottom:1px solid #e2e8f0"><?= esc($sysDesc) ?></td>
        <td style="padding:8px 10px;font-size:10pt;font-weight:bold;color:#1e293b;text-align:right;border-bottom:1px solid #e2e8f0"><?= number_format($totalSale, 2) ?></td>
    </tr>

    <!-- PV STC -->
    <?php if($stcPrice > 0):?>
    <tr>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;border-bottom:1px solid #f1f5f9">Less PV STC (<?= $noStc ?> x $<?= number_format($stcRate, 2) ?> /STC)</td>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;text-align:right;border-bottom:1px solid #f1f5f9"><?= number_format($stcPrice, 2) ?></td>
    </tr>
    <?php endif;?>

    <!-- Battery STC -->
    <?php if($batStcPrice > 0):?>
    <tr>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;border-bottom:1px solid #f1f5f9">Less Battery STC (<?= $noBatStc ?> x $<?= number_format($batStcRate, 2) ?> /STC)</td>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;text-align:right;border-bottom:1px solid #f1f5f9"><?= number_format($batStcPrice, 2) ?></td>
    </tr>
    <?php endif;?>

    <!-- Pocket cost -->
    <tr>
        <td style="padding:8px 10px;font-size:10pt;font-weight:bold;color:#1e293b;background-color:#f8fafc;border-top:2px solid #cbd5e1;border-bottom:2px solid #cbd5e1">Out of the pocket cost (GST inc.)</td>
        <td style="padding:8px 10px;font-size:10pt;font-weight:bold;color:#1e293b;text-align:right;background-color:#f8fafc;border-top:2px solid #cbd5e1;border-bottom:2px solid #cbd5e1"><?= number_format($pocketCost, 2) ?></td>
    </tr>

    <!-- Rebates -->
    <?php foreach($rebateRows as $reb):?>
    <tr>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;border-bottom:1px solid #f1f5f9"><?= esc($reb['rebate_label'] ?? 'Rebate') ?></td>
        <td style="padding:6px 10px;font-size:9pt;color:#dc2626;text-align:right;border-bottom:1px solid #f1f5f9">(<?= number_format((float)($reb['rebate_amount'] ?? 0), 2) ?>)</td>
    </tr>
    <?php endforeach;?>

    <!-- Finance -->
    <?php if($finApplied && $finAmount > 0):?>
    <tr>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;border-bottom:1px solid #f1f5f9">Less Finance</td>
        <td style="padding:6px 10px;font-size:9pt;color:#dc2626;text-align:right;border-bottom:1px solid #f1f5f9">(<?= number_format($finAmount, 2) ?>)</td>
    </tr>
    <?php endif;?>

    <!-- After-sale adjustments -->
    <?php foreach($afterSaleCosts as $cost):
        $isDisc = ($cost['type'] ?? '') === 'discount';
    ?>
    <tr>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;border-bottom:1px solid #f1f5f9"><?= esc($cost['reason'] ?? ($isDisc ? 'Discount' : 'Additional charge')) ?></td>
        <td style="padding:6px 10px;font-size:9pt;color:<?= $isDisc ? '#dc2626' : '#059669' ?>;text-align:right;border-bottom:1px solid #f1f5f9"><?= $isDisc ? '(' : '' ?><?= number_format((float)($cost['cost_inc_gst'] ?? 0), 2) ?><?= $isDisc ? ')' : '' ?></td>
    </tr>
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
    <tr>
        <td style="padding:6px 10px;font-size:9pt;color:#64748b;border-bottom:1px solid #f1f5f9"><?= esc($desc) ?></td>
        <td style="padding:6px 10px;font-size:9pt;color:<?= $pTypeId === 6 ? '#059669' : '#dc2626' ?>;text-align:right;border-bottom:1px solid #f1f5f9"><?= $pTypeId === 6 ? '' : '(' ?><?= number_format($pAmt, 2) ?><?= $pTypeId === 6 ? '' : ')' ?></td>
    </tr>
    <?php endforeach;?>

    <!-- Balance due -->
    <tr>
        <td style="padding:10px 12px;font-size:11pt;font-weight:bold;color:#fff;background-color:<?= $balanceDue > 0 ? '#f59e0b' : '#059669' ?>;border-top:2px solid <?= $balanceDue > 0 ? '#d97706' : '#047857' ?>">Balance due (inc GST)*</td>
        <td style="padding:10px 12px;font-size:11pt;font-weight:bold;color:#fff;text-align:right;background-color:<?= $balanceDue > 0 ? '#f59e0b' : '#059669' ?>;border-top:2px solid <?= $balanceDue > 0 ? '#d97706' : '#047857' ?>">$ <?= number_format($balanceDue, 2) ?></td>
    </tr>
</table>

<!-- ══════════ WARNING ══════════ -->
<table style="margin-bottom:12px"><tr>
<td style="padding:8px 10px;background-color:#fffbeb;border-left:3px solid #f59e0b;font-size:8pt;color:#92400e;line-height:1.5">
    <b>*</b> In case of pending payments:<br>
    1. System warranty will not commence<br>
    2. Grid connection application to your electricity retailer will be on hold
</td>
</tr></table>

<!-- ══════════ SYSTEM SPECIFICATION ══════════ -->
<table style="margin-bottom:12px"><tr>
<td style="padding:10px 12px;background-color:#fefce8;border:1px solid #fde68a">
    <p style="font-size:10.5pt;font-weight:bold;color:#92400e;margin-bottom:6px">Solar System Specification</p>
    <?php foreach($grouped as $type => $items): if(empty($items)) continue;
        foreach($items as $idx => $p):
    ?>
    <table>
    <tr>
        <td style="width:11%;font-weight:bold;font-size:9pt;color:#92400e;padding:2px 4px"><?= count($items) > 1 ? $type.' '.($idx+1).':' : $type.':' ?></td>
        <td style="font-size:9pt;padding:2px 6px;color:#1e293b"><?= esc($p['brand'] ?? '') ?></td>
        <td style="font-size:9pt;padding:2px 6px;color:#475569"><?= esc($p['model'] ?? '') ?></td>
        <td style="font-size:9pt;padding:2px 6px;color:#475569"><?= esc($p['product_no'] ?? '') ?> x <?= esc($p['size'] ?? '') ?> <?= esc($p['product_unit'] ?? '') ?></td>
    </tr>
    </table>
    <?php endforeach; endforeach; ?>
</td>
</tr></table>

<!-- ══════════ PAYMENT OPTIONS ══════════ -->
<table><tr><td style="border-top:2px dashed #94a3b8;font-size:1px;height:1px">&nbsp;</td></tr></table>
<p style="font-size:11pt;font-weight:bold;color:#1e3a5f;margin:10px 0 8px">Payment Options</p>
<table>
<tr>
    <td style="width:33%;padding:0 8px 0 0;vertical-align:top">
        <p style="font-size:9.5pt;font-weight:bold;color:#1e3a5f;margin-bottom:3px">Bank Deposit</p>
        <p style="font-size:8.5pt;color:#475569;line-height:1.6"><b>Pay using EFT:</b><br>
        Name: <?= esc($cfg->acc_name ?? $cfg->company_name ?? '') ?><br>
        <?php if(!empty($cfg->bsb)):?>BSB: <?= esc($cfg->bsb) ?><br><?php endif;?>
        <?php if(!empty($cfg->acc_no)):?>AC#: <?= esc($cfg->acc_no) ?><br><?php endif;?>
        Ref#: <?= esc($invoiceNo) ?></p>
    </td>
    <td style="width:33%;padding:0 8px;vertical-align:top">
        <p style="font-size:9.5pt;font-weight:bold;color:#1e3a5f;margin-bottom:3px">Mail to</p>
        <p style="font-size:8.5pt;color:#475569;line-height:1.6"><b>Cheques payable to:</b><br>
        <?= esc($cfg->company_name ?? '') ?><br>
        <b>Address:</b><br>
        <?= esc($cfg->address ?? '') ?></p>
    </td>
    <td style="width:33%;padding:0 0 0 8px;vertical-align:top">
        <p style="font-size:9.5pt;font-weight:bold;color:#1e3a5f;margin-bottom:3px">Credit Card</p>
        <p style="font-size:8.5pt;color:#475569;line-height:1.6">Call us on <?= esc($cfg->phone_no ?? '') ?><br>
        <?php if(!empty($cfg->website)):?>or pay online<br><a href="<?= esc($cfg->website) ?>" style="color:#2563eb;font-size:8pt"><?= esc($cfg->website) ?></a><?php endif;?>
        </p>
    </td>
</tr>
</table>

<!-- ══════════ FOOTER ══════════ -->
<table style="margin-top:14px"><tr><td style="border-top:1px solid #e2e8f0;padding-top:8px;text-align:center;font-size:8pt;color:#94a3b8">Thank you for choosing <?= esc($cfg->company_name ?? '') ?></td></tr></table>

<!-- Bottom bar -->
<table><tr><td style="background-color:#1e3a5f;height:4px;font-size:1px;margin-top:6px">&nbsp;</td></tr></table>

</body>
</html>
