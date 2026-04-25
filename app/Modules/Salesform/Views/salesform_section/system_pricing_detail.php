<?php
$charged   = $arSystemData['charged_to_customer'] ?? 0;
$gstAmt    = $arSystemData['total_gst_cost'] ?? 0;
$noStc     = $arSystemData['no_stc'] ?? 0;
$stcRate   = $arSystemData['stc_rate'] ?? 0;
$stcPrice  = $arSystemData['stc_price'] ?? 0;
$noBtyStc  = $arSystemData['no_battery_stc'] ?? 0;
$btyRate   = $arSystemData['battery_stc_rate'] ?? 0;
$btyPrice  = $arSystemData['battery_stc_price'] ?? 0;
$otherCost = $arSystemData['otherCostData'] ?? [];
$rebateCost= $arSystemData['rebateCostData'] ?? [];
$deposit   = $arSystemData['initial_deposit_amount'] ?? 0;
$depositReq= $arSystemData['initial_deposit_required'] ?? 'No';
$finApplied= $arSystemData['finance_applied'] ?? 'No';
$finAmt    = $arSystemData['financed_amount'] ?? 0;
$finFee    = $arSystemData['finance_fee'] ?? 0;

// Product summary for system description
$ps = $arProductSummary ?? [];
$pvSize  = round((float)($ps['pv_size'] ?? 0), 1);
$btySize = round((float)($ps['battery_size'] ?? 0), 1);
$sysDesc = '';
if($pvSize > 0 && $btySize > 0) {
    $sysDesc = "{$pvSize}kW Solar system with {$btySize}kWh battery storage";
} elseif($pvSize > 0) {
    $sysDesc = "{$pvSize}kW Solar system";
} elseif($btySize > 0) {
    $sysDesc = "{$btySize}kWh Battery storage";
}

// System pricing shows ONLY before-sale items (at time of customer approval)
$discounts = array_filter($otherCost, fn($r) => ($r['type'] ?? '') === 'discount' && ($r['before_sale'] ?? 0) == 1);
$extras    = array_filter($otherCost, fn($r) => ($r['type'] ?? '') === 'extras'   && ($r['before_sale'] ?? 0) == 1);

// Calculate from formula: e = a + b + c + d (before-sale only)
$sumDiscount = 0;
foreach($discounts as $dc) $sumDiscount += (float)($dc['cost_inc_gst'] ?? 0);
$sumRebate = 0;
foreach($rebateCost as $rc) $sumRebate += (float)($rc['rebate_amount'] ?? 0);
$sumExtras = 0;
foreach($extras as $ec) $sumExtras += (float)($ec['cost_inc_gst'] ?? 0);

$pocketCost    = (float)$charged + $sumDiscount + $sumRebate + $sumExtras;
$subTotalIncGst = $pocketCost + (float)$btyPrice + (float)$stcPrice;
$isQuotApproved = ($quotation_approved ?? '') === 'Yes';
?>
<?php if(!empty($charged) || !empty($pocketCost)){ ?>

<!-- (a) Charged to customer — with system description -->
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-receipt ss-pp-icon blue"></i><?= $sysDesc ? esc($sysDesc) : 'Charged to customer' ?></span>
	<span class="r"><?= amount_with_currency($charged) ?></span>
</div>

<!-- (b) Discounts -->
<?php foreach($discounts as $dc){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-tag ss-pp-icon red"></i><?= esc($dc['reason']) ?></span>
	<span class="r"><?= amount_with_currency($dc['cost_inc_gst']) ?></span>
</div>
<?php } ?>

<!-- (c) Rebates -->
<?php if(($rebate_applied ?? '') === 'Yes' && !empty($rebateCost)){ ?>
<?php foreach($rebateCost as $rc){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-hand-holding-dollar ss-pp-icon green"></i><?= esc($rc['rebate_label']) ?></span>
	<span class="r"><?= amount_with_currency($rc['rebate_amount']) ?></span>
</div>
<?php } ?>
<?php } ?>

<!-- (d) Extras -->
<?php foreach($extras as $ec){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-plus-circle ss-pp-icon blue"></i><?= esc($ec['reason']) ?></span>
	<span class="r"><?= amount_with_currency($ec['cost_inc_gst']) ?></span>
</div>
<?php } ?>

<!-- (e) Pocket Cost = a + b + c + d -->
<div class="ss-pp-row total">
	<span class="l"><i class="fas fa-wallet ss-pp-icon"></i>Pocket Cost</span>
	<span class="r"><?= amount_with_currency($pocketCost) ?></span>
</div>

<!-- (f) BTY STC -->
<?php if($noBtyStc > 0){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-car-battery ss-pp-icon green"></i><?= (int)$noBtyStc ?> BTY STC &times; <?= amount_with_currency($btyRate) ?></span>
	<span class="r"><?= amount_with_currency($btyPrice) ?></span>
</div>
<?php } ?>

<!-- (g) PV STC -->
<?php if($noStc > 0){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-solar-panel ss-pp-icon green"></i><?= (int)$noStc ?> PV STC &times; <?= amount_with_currency($stcRate, 0) ?></span>
	<span class="r"><?= amount_with_currency($stcPrice) ?></span>
</div>
<?php } ?>

<!-- (h) Sub total inc GST = e + f + g (with GST inline) -->
<div class="ss-pp-row total">
	<span class="l"><i class="fas fa-calculator ss-pp-icon"></i>Sub Total inc GST<?php if($gstAmt > 0){ ?> <span style="font-weight:500;font-size:.65rem;color:var(--bs-secondary-color,#9ca3af)">(GST <?= amount_with_currency($gstAmt) ?>)</span><?php } ?></span>
	<span class="r"><?= amount_with_currency($subTotalIncGst) ?></span>
</div>

<!-- (j) Finance -->
<?php if($finApplied === 'Yes' && ($finAmt + $finFee) > 0){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-university ss-pp-icon blue"></i>Finance</span>
	<span class="r"><?= amount_with_currency($finAmt + $finFee) ?></span>
</div>
<?php } ?>

<!-- Deposit -->
<?php if($depositReq === 'Yes' && $deposit > 0){ ?>
<div class="ss-pp-row">
	<span class="l"><i class="fas fa-piggy-bank ss-pp-icon"></i>Deposit</span>
	<span class="r"><?= amount_with_currency($deposit) ?></span>
</div>
<?php } ?>

<?php if($isQuotApproved): ?>
<div style="text-align:center;padding:6px 0 2px">
	<span style="font-size:.6rem;font-weight:700;color:#059669;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 10px;border-radius:4px;letter-spacing:.3px"><i class="fas fa-lock me-1"></i>PRICING LOCKED — CUSTOMER APPROVED</span>
</div>
<?php endif; ?>

<?php } else { ?>
<div class="ss-pp-empty">
	<i class="fas fa-calculator"></i>
	<span>No pricing configured yet</span>
</div>
<?php } ?>
