<?php
// Keep all systems for history before filtering
$allSystems      = $arSystem ?? [];
$isQuotApproved  = (($arInfo['quotation_status'] ?? '') === 'approved');
$selectedSystem  = (int)($arInfo['selected_system'] ?? 0);
$approvedDate    = $arInfo['quotation_approved_date'] ?? '';
$totalQuoted     = count($allSystems);
$googleSolarEnabled = (($appConfig->google_solar_api_enabled ?? (!empty($appConfig->google_solar_api_key) ? 'Yes' : 'No')) === 'Yes')
    && !empty($appConfig->google_solar_api_key);

if ($isQuotApproved && $selectedSystem > 0 && !empty($arSystem)) {
    $arSystem = array_filter($arSystem, function($sys) use ($selectedSystem) {
        $sid = is_array($sys) ? ($sys['sid'] ?? 0) : ($sys->sid ?? 0);
        return (int)$sid === $selectedSystem;
    });
    $arSystem = array_values($arSystem);
}

// Product type maps
$pidIcon = [1 => 'panel', 2 => 'inverter', 3 => 'battery'];
$pidUnit = [1 => 'kW', 2 => 'kW', 3 => 'kWh'];
$pidFa   = [1 => 'fa-solar-panel', 2 => 'fa-bolt', 3 => 'fa-car-battery'];
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div id="system_specification" class="mb-3">

<?php
// ── Pylon Design Card ──
if (!empty($pylonDesign) && !empty($pylonDesign['designs'])):
	$pylonProject  = $pylonDesign['project'];
	$pylonDesigns  = $pylonDesign['designs'];
	$pylonPrimary  = $pylonDesigns[0]; // sorted by is_primary DESC
	$pylonSummary  = json_decode($pylonPrimary['summary_text'] ?? '{}', true) ?: [];
	$pylonPricing  = json_decode($pylonPrimary['pricing_json'] ?? '{}', true) ?: [];
	$pylonItems    = json_decode($pylonPrimary['line_items_json'] ?? '[]', true) ?: [];
	$pylonTotal    = isset($pylonPricing['total']) ? (float)$pylonPricing['total'] / 100 : 0;
	$pylonIncTax   = !empty($pylonPricing['total_includes_tax']);
	$pylonDcKw     = (float)($pylonSummary['dc_output_kw'] ?? 0);
	$pylonBtyKwh   = (float)($pylonSummary['storage_kwh'] ?? 0);
	$pylonDesc     = $pylonSummary['description'] ?? '';
	$pylonProposal = $pylonSummary['web_proposal_url'] ?? ($pylonProject['web_proposal_url'] ?? '');

	// Extract STC info from line items
	$pylonStcQty = 0; $pylonStcRate = 0; $pylonStcTotal = 0;
	foreach ($pylonItems as $item) {
		if (stripos($item['description'] ?? '', 'STC') !== false && ($item['total_amount'] ?? 0) < 0) {
			$pylonStcQty   = abs((int)($item['quantity'] ?? 0));
			$pylonStcRate  = abs((float)($item['unit_amount'] ?? 0)) / 100;
			$pylonStcTotal = abs((float)($item['total_amount'] ?? 0)) / 100;
		}
	}

	// Available systems for "Apply pricing" dropdown
	$availableSystems = $arSystem ?? [];
?>
<div class="ss-pylon-card mb-3" style="border:1px solid #e0d4f5; border-radius:10px; background:#faf8ff; overflow:hidden;">
	<div class="d-flex justify-content-between align-items-center px-3 py-2" style="background:linear-gradient(135deg,#8c57ff 0%,#6939c6 100%); cursor:pointer;" id="pylonCardToggle">
		<div class="d-flex align-items-center gap-2 text-white">
			<img src="<?= base_url('public/assets/images/pylon-logo.png') ?>" alt="Pylon" style="height:18px; filter:brightness(10);">
			<span class="fw-bold" style="font-size:.9rem;">Pylon Design</span>
			<?php if ($pylonDesc): ?>
			<span style="opacity:.8; font-size:.82rem;">— <?= esc($pylonDesc) ?></span>
			<?php endif; ?>
		</div>
		<i class="fas fa-chevron-right text-white" id="pylonCardArrow" style="transition:transform .2s;"></i>
	</div>
	<div id="pylonCardBody" class="px-3 py-3" style="display:none;"
		<!-- Summary Row -->
		<div class="row g-2 mb-3">
			<div class="col-auto">
				<div style="background:rgba(140,87,255,.08); border-radius:8px; padding:8px 14px; text-align:center;">
					<div style="font-size:1.15rem; font-weight:700; color:#8c57ff;"><?= number_format($pylonDcKw, 1) ?></div>
					<div style="font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#7c3aed; font-weight:600;">kW Solar</div>
				</div>
			</div>
			<?php if ($pylonBtyKwh > 0): ?>
			<div class="col-auto">
				<div style="background:rgba(22,177,255,.08); border-radius:8px; padding:8px 14px; text-align:center;">
					<div style="font-size:1.15rem; font-weight:700; color:#16b1ff;"><?= number_format($pylonBtyKwh, 1) ?></div>
					<div style="font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#0e8fc7; font-weight:600;">kWh Battery</div>
				</div>
			</div>
			<?php endif; ?>
			<div class="col-auto">
				<div style="background:rgba(86,202,0,.08); border-radius:8px; padding:8px 14px; text-align:center;">
					<div style="font-size:1.15rem; font-weight:700; color:#56ca00;">$<?= number_format($pylonTotal, 2) ?></div>
					<div style="font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#449e00; font-weight:600;">Total <?= $pylonIncTax ? 'inc GST' : 'ex GST' ?></div>
				</div>
			</div>
			<?php if ($pylonStcQty > 0): ?>
			<div class="col-auto">
				<div style="background:rgba(255,180,0,.08); border-radius:8px; padding:8px 14px; text-align:center;">
					<div style="font-size:1.15rem; font-weight:700; color:#ffb400;"><?= $pylonStcQty ?></div>
					<div style="font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#c98e00; font-weight:600;">STCs @ $<?= number_format($pylonStcRate, 2) ?></div>
				</div>
			</div>
			<?php endif; ?>
		</div>

		<!-- Line Items Table -->
		<?php if (!empty($pylonItems)): ?>
		<div class="table-responsive mb-3">
			<table class="table table-sm table-bordered mb-0" style="font-size:.85rem;">
				<thead style="background:#f5f0ff;">
					<tr>
						<th style="font-size:.75rem; text-transform:uppercase; letter-spacing:.5px; color:#666;">Description</th>
						<th style="font-size:.75rem; text-transform:uppercase; letter-spacing:.5px; color:#666; width:80px; text-align:center;">Qty</th>
						<th style="font-size:.75rem; text-transform:uppercase; letter-spacing:.5px; color:#666; width:110px; text-align:right;">Amount</th>
						<th style="font-size:.75rem; text-transform:uppercase; letter-spacing:.5px; color:#666; width:90px; text-align:right;">Tax</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($pylonItems as $item):
					$amt = isset($item['total_amount']) ? (float)$item['total_amount'] / 100 : null;
					$tax = isset($item['tax_amount']) ? (float)$item['tax_amount'] / 100 : null;
					$qty = $item['quantity'] ?? null;
					$isNeg = ($amt !== null && $amt < 0);
				?>
					<tr>
						<td><?= esc($item['description'] ?? '—') ?></td>
						<td class="text-center"><?= $qty !== null ? esc($qty) : '—' ?></td>
						<td class="text-end <?= $isNeg ? 'text-danger' : '' ?>"><?= $amt !== null ? ($isNeg ? '-' : '') . '$' . number_format(abs($amt), 2) : '—' ?></td>
						<td class="text-end"><?= $tax !== null ? '$' . number_format(abs($tax), 2) : '—' ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php endif; ?>

		<!-- Action Buttons -->
		<div class="d-flex flex-wrap gap-2">
			<?php if ($pylonProposal): ?>
			<a href="<?= esc($pylonProposal) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
				<i class="fas fa-external-link-alt me-1"></i> Open Proposal
			</a>
			<?php endif; ?>

			<?php if (!empty($availableSystems) && !$isQuotApproved): ?>
			<div class="dropdown">
				<button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
					<i class="fas fa-file-import me-1"></i> Apply Pricing to System
				</button>
				<ul class="dropdown-menu">
					<?php foreach ($availableSystems as $sys):
						$sSid = (int)($sys['sid'] ?? 0);
					?>
					<li><a class="dropdown-item pylon-apply-pricing" href="#" data-sid="<?= $sSid ?>">System <?= $sSid ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<script>
$(function(){
	$('#pylonCardToggle').on('click', function(){
		$('#pylonCardBody').slideToggle(200);
		$('#pylonCardArrow').toggleClass('fa-chevron-right fa-chevron-down');
	});

	$('.pylon-apply-pricing').on('click', function(e){
		e.preventDefault();
		var sid = $(this).data('sid');
		$.confirm({
			title: 'Apply Pylon Pricing',
			content: 'Apply Pylon pricing data to System ' + sid + '? This will overwrite existing pricing fields.',
			type: 'blue',
			buttons: {
				confirm: {
					text: 'Apply',
					btnClass: 'btn-blue',
					action: function(){
						appAjax({
							url: "<?= site_url('salesform-api/apply_pylon_pricing') ?>",
							data: { lead_id: <?= (int)($arInfo['lead_id'] ?? 0) ?>, sid: sid },
							onSuccess: function(resp){
								if (resp.error === 'No') {
									$.confirm({
										title: '<i class="fas fa-check-circle text-success me-1"></i> Success',
										content: resp.message || 'Pricing applied successfully.',
										type: 'green',
										autoClose: 'ok|3000',
										buttons: { ok: { text: 'OK', btnClass: 'btn-success', action: function(){ location.reload(); } } }
									});
								}
							}
						});
					}
				},
				cancel: { text: 'Cancel' }
			}
		});
	});
});
</script>
<?php endif; ?>

<?php if ($isQuotApproved && $selectedSystem > 0 && $totalQuoted > 0): ?>
<!-- ─── Quotation History ─── -->
<div class="ss-qh">
	<div class="ss-qh-head" id="qhToggle">
		<div class="ss-qh-title"><i class="fas fa-clipboard-list"></i> Quotation History <span class="ss-qh-badge"><?= $totalQuoted ?> system<?= $totalQuoted !== 1 ? 's' : '' ?> quoted</span></div>
		<i class="fas fa-chevron-down ss-qh-arrow"></i>
	</div>
	<div class="ss-qh-body" id="qhBody" style="display:none">
		<?php $qNo = 1; foreach($allSystems as $qSys):
			$qSid     = (int)($qSys['sid'] ?? 0);
			$qSummary = $qSys['product_summary'] ?? [];
			$qPv      = round((float)($qSummary['pv_size'] ?? 0), 1);
			$qInv     = round((float)($qSummary['inverter_size'] ?? 0), 1);
			$qBty     = round((float)($qSummary['battery_size'] ?? 0), 1);
			$qProds   = $qSys['products'] ?? [];
			$isSelected = ($qSid === $selectedSystem);

			// Calculate pocket cost for this system
			$qCharged = (float)($qSys['charged_to_customer'] ?? 0);
			$qOther   = $qSys['otherCostData'] ?? [];
			$qRebates = $qSys['rebateCostData'] ?? [];
			$qDisc = 0; $qExt = 0; $qReb = 0;
			foreach($qOther as $c){ if(($c['before_sale'] ?? 0)==1){ if($c['type']==='discount') $qDisc+=(float)$c['cost_inc_gst']; if($c['type']==='extras') $qExt+=(float)$c['cost_inc_gst']; }}
			foreach($qRebates as $r) $qReb += (float)($r['rebate_amount'] ?? 0);
			$qPocket = $qCharged + $qDisc + $qReb + $qExt;
			$qSubTotal = $qPocket + (float)($qSys['stc_price'] ?? 0) + (float)($qSys['battery_stc_price'] ?? 0);
		?>
		<div class="ss-qh-card <?= $isSelected ? 'ss-qh-approved' : '' ?>">
			<div class="ss-qh-card-head">
				<div class="ss-qh-card-title">
					<?php if($isSelected):?>
					<span class="ss-qh-check"><i class="fas fa-check-circle"></i></span>
					<?php else:?>
					<span class="ss-qh-cross"><i class="fas fa-times-circle"></i></span>
					<?php endif;?>
					System #<?= $qNo ?>
					<?php if($isSelected):?><span class="ss-qh-approved-tag">APPROVED</span><?php endif;?>
				</div>
				<div style="display:flex;align-items:center;gap:6px">
					<div class="ss-spills" style="margin:0">
						<?php if($qPv > 0):?><div class="ss-sp pv" style="padding:1px 6px;font-size:.62rem"><i class="fas fa-solar-panel"></i> <b><?= $qPv ?></b> kW</div><?php endif;?>
						<?php if($qInv > 0):?><div class="ss-sp inv" style="padding:1px 6px;font-size:.62rem"><i class="fas fa-bolt"></i> <b><?= $qInv ?></b> kW</div><?php endif;?>
						<?php if($qBty > 0):?><div class="ss-sp bty" style="padding:1px 6px;font-size:.62rem"><i class="fas fa-car-battery"></i> <b><?= $qBty ?></b> kWh</div><?php endif;?>
					</div>
					<button type="button" class="ss-qh-detail-btn" data-target="qhDetail_<?= $qSid ?>"><i class="fas fa-eye"></i> View</button>
				</div>
			</div>
			<div class="ss-qh-card-summary">
				<div class="ss-qh-pricing">
					<span>Pocket: <b><?= amount_with_currency($qPocket) ?></b></span>
					<span class="ss-qh-sep">|</span>
					<span>Sub Total: <b><?= amount_with_currency($qSubTotal) ?></b></span>
					<span class="ss-qh-sep">|</span>
					<span><?= count($qProds) ?> product<?= count($qProds) !== 1 ? 's' : '' ?></span>
				</div>
			</div>
			<!-- Expandable full detail -->
			<div class="ss-qh-detail" id="qhDetail_<?= $qSid ?>" style="display:none">
				<!-- Products -->
				<div class="ss-qh-detail-section">
					<div class="ss-qh-detail-title"><i class="fas fa-box"></i> Products</div>
					<?php if(!empty($qProds)):?>
					<?php foreach($qProds as $qp):
						$qpPid  = (int)($qp['pid'] ?? 0);
						$qpIcon = $pidFa[$qpPid] ?? 'fa-box';
						$qpCls  = $pidIcon[$qpPid] ?? 'panel';
						$qpUnit = $pidUnit[$qpPid] ?? 'kW';
					?>
					<div class="ss-pr" style="margin:0 0 4px;padding:5px 8px">
						<div class="ss-pi <?= $qpCls ?>" style="width:24px;height:24px;font-size:.65rem"><i class="fas <?= $qpIcon ?>"></i></div>
						<div class="ss-pt">
							<span class="pn"><?= esc($qp['product'] ?? $qp['brand'] ?? '') ?></span>
							<span class="sep">|</span>
							<span class="pm"><b><?= esc($qp['brand'] ?? '') ?></b> &middot; <?= esc($qp['size'] ?? '') ?> &middot; <?= esc($qp['model'] ?? '') ?> &middot; Qty: <b><?= esc($qp['product_no'] ?? '') ?></b></span>
						</div>
						<div class="ss-ps" style="flex-shrink:0"><span class="v" style="font-size:.74rem"><?= $qp['system_size'] ?? '' ?></span><span class="u"><?= $qpUnit ?></span></div>
					</div>
					<?php endforeach;?>
					<?php else:?>
					<div class="ss-pp-empty" style="padding:8px 0"><i class="fas fa-box"></i><span>No products</span></div>
					<?php endif;?>
				</div>

				<!-- Pricing breakdown -->
				<div class="ss-qh-detail-section">
					<div class="ss-qh-detail-title"><i class="fas fa-calculator"></i> Pricing</div>
					<?php
						// Before-sale items only
						$qDiscItems = array_filter($qOther, fn($c) => ($c['type'] ?? '') === 'discount' && ($c['before_sale'] ?? 0) == 1);
						$qExtItems  = array_filter($qOther, fn($c) => ($c['type'] ?? '') === 'extras'   && ($c['before_sale'] ?? 0) == 1);
						$qStc    = (float)($qSys['stc_price'] ?? 0);
						$qBtyStc = (float)($qSys['battery_stc_price'] ?? 0);
						$qNoStc  = (int)($qSys['no_stc'] ?? 0);
						$qStcR   = (float)($qSys['stc_rate'] ?? 0);
						$qNoBStc = (int)($qSys['no_battery_stc'] ?? 0);
						$qBStcR  = (float)($qSys['battery_stc_rate'] ?? 0);
						$qGst    = (float)($qSys['total_gst_cost'] ?? 0);
						$qFinApp = ($qSys['finance_applied'] ?? 'No') === 'Yes';
						$qFinAmt = (float)($qSys['financed_amount'] ?? 0) + (float)($qSys['finance_fee'] ?? 0);
					?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-receipt ss-pp-icon blue"></i>Charged to customer</span><span class="r"><?= amount_with_currency($qCharged) ?></span></div>
					<?php foreach($qDiscItems as $dc):?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-tag ss-pp-icon red"></i><?= esc($dc['reason']) ?></span><span class="r"><?= amount_with_currency($dc['cost_inc_gst']) ?></span></div>
					<?php endforeach;?>
					<?php foreach($qRebates as $rc):?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-hand-holding-dollar ss-pp-icon green"></i><?= esc($rc['rebate_label']) ?></span><span class="r"><?= amount_with_currency($rc['rebate_amount']) ?></span></div>
					<?php endforeach;?>
					<?php foreach($qExtItems as $ec):?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-plus-circle ss-pp-icon blue"></i><?= esc($ec['reason']) ?></span><span class="r"><?= amount_with_currency($ec['cost_inc_gst']) ?></span></div>
					<?php endforeach;?>
					<div class="ss-pp-row total"><span class="l"><i class="fas fa-wallet ss-pp-icon"></i>Pocket Cost</span><span class="r"><?= amount_with_currency($qPocket) ?></span></div>
					<?php if($qBtyStc > 0):?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-car-battery ss-pp-icon green"></i><?= $qNoBStc ?> BTY STC &times; <?= amount_with_currency($qBStcR) ?></span><span class="r"><?= amount_with_currency($qBtyStc) ?></span></div>
					<?php endif;?>
					<?php if($qStc > 0):?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-solar-panel ss-pp-icon green"></i><?= $qNoStc ?> PV STC &times; <?= amount_with_currency($qStcR, 0) ?></span><span class="r"><?= amount_with_currency($qStc) ?></span></div>
					<?php endif;?>
					<div class="ss-pp-row total"><span class="l"><i class="fas fa-calculator ss-pp-icon"></i>Sub Total inc GST<?php if($qGst > 0):?> <span style="font-weight:500;font-size:.65rem;color:var(--bs-secondary-color,#9ca3af)">(GST <?= amount_with_currency($qGst) ?>)</span><?php endif;?></span><span class="r"><?= amount_with_currency($qSubTotal) ?></span></div>
					<?php if($qFinApp && $qFinAmt > 0):?>
					<div class="ss-pp-row"><span class="l"><i class="fas fa-university ss-pp-icon blue"></i>Finance</span><span class="r"><?= amount_with_currency($qFinAmt) ?></span></div>
					<?php endif;?>
				</div>
			</div>
		</div>
		<?php $qNo++; endforeach;?>

		<?php if($approvedDate):?>
		<div class="ss-qh-footer">
			<i class="fas fa-calendar-check"></i> Approved on <?= date('d M Y', strtotime($approvedDate)) ?>
		</div>
		<?php endif;?>
	</div>
</div>
<?php endif;?>

<?php if(!empty($arSystem)){ ?>
<?php $sSno=1; foreach($arSystem as $system){
  $sid = is_array($system) ? ($system['sid'] ?? '') : ($system->sid ?? '');
  $uid = 'sys_' . $sid;
  $summary = $system['product_summary'] ?? [];
  $pvSize  = ROUND($summary['pv_size'] ?? 0, 2);
  $invSize = ROUND($summary['inverter_size'] ?? 0, 2);
  $btySize = ROUND($summary['battery_size'] ?? 0, 2);
  $productCount = count($system['products'] ?? []);
?>
<div class="ss-sc">
	<!-- System Header -->
	<div class="ss-sh">
		<div>
			<div class="ss-sh-title">System #<?= esc($sSno) ?></div>
			<div class="text-muted"><?= $productCount ?> product<?= $productCount !== 1 ? 's' : '' ?></div>
		</div>
		<?php if($productCount > 0){ ?>
		<div class="ss-spills">
			<?php if($pvSize > 0){ ?>
			<div class="ss-sp pv"><i class="fas fa-solar-panel"></i> PV <b class="js_total_pv"><?= $pvSize ?></b> kW</div>
			<?php } ?>
			<div class="ss-sp inv"><i class="fas fa-bolt"></i> Inv <b class="js_total_inv"><?= $invSize ?></b> kW</div>
			<div class="ss-sp bty"><i class="fas fa-car-battery"></i> Bty <b class="js_total_bty"><?= $btySize ?></b> kWh</div>
		</div>
		<?php } ?>
		<div class="ss-sh-actions">
			<?php if (!$isQuotApproved): ?>
			<button type="button" class="btn btn-outline-success btn-sm system_product_action"
				data-sid="<?= esc($sid) ?>" data-action="Add"
				data-bs-toggle="tooltip" title="Add or update product">
				<i class="fa-solid fa-plus-minus"></i>
			</button>
			<button type="button" class="btn btn-outline-secondary btn-sm clone_system_action"
				data-sid="<?= esc($sid) ?>"
				data-bs-toggle="tooltip" title="Clone this system">
				<i class="fa-solid fa-clone"></i>
			</button>
			<button type="button" class="btn btn-outline-danger btn-sm delete_system_action"
				data-sid="<?= esc($sid) ?>" data-action="Delete"
				data-bs-toggle="tooltip" title="Delete this system">
				<i class="fa fa-trash"></i>
			</button>
			<?php endif; ?>
			<button type="button" class="btn btn-outline-warning btn-sm system_product_log"
				data-sid="<?= esc($sid) ?>"
				data-bs-toggle="tooltip" title="Product change history">
				<i class="fa-solid fa-timeline"></i>
			</button>
		</div>
	</div>

	<!-- Compact product rows -->
	<div class="ss-pl" id="<?= $uid ?>_products" data-sid="<?= esc($sid) ?>">
		<?php if(!empty($system['products'])){ ?>
		<?php foreach($system['products'] as $product){
			$pid = (int)($product['pid'] ?? 0);
			$iconClass = $pidIcon[$pid] ?? 'panel';
			$iconFa    = $pidFa[$pid] ?? 'fa-box';
			$unit      = $pidUnit[$pid] ?? 'kW';
		?>
		<div class="ss-pr" data-product="<?= esc($product['product'] ?? '') ?>" data-pid="<?= $pid ?>"
			data-row-id="<?= (int)($product['id'] ?? 0) ?>"
			data-pbid="<?= (int)($product['pbid'] ?? 0) ?>"
			data-psid="<?= (int)($product['psid'] ?? 0) ?>"
			data-pmid="<?= (int)($product['pmid'] ?? 0) ?>"
			data-qty="<?= esc($product['product_no'] ?? '') ?>"
			data-syssize="<?= esc($product['system_size'] ?? '') ?>"
			data-sid="<?= esc($sid) ?>">
			<div class="ss-pi <?= $iconClass ?>"><i class="fas <?= $iconFa ?>"></i></div>
			<div class="ss-pt">
				<span class="pn"><?= esc($product['product']) ?></span><span class="sep">|</span>
				<span class="pm"><b><?= esc($product['brand']) ?></b> &middot; <?= esc($product['size']) ?> &middot; <?= esc($product['model']) ?> &middot; Qty: <b><?= esc($product['product_no']) ?></b></span>
			</div>
			<?php if(!empty($product['doc'])){ ?>
			<div class="ss-pd">
				<?php foreach($product['doc'] as $doc){ ?>
				<a href="<?= base_url($doc['fileurl']) ?>" target="_blank" title="<?= esc($doc['doc_type']) ?>"><i class="fas fa-file-pdf"></i></a>
				<?php } ?>
			</div>
			<?php } ?>
			<div class="ss-ps" data-sys-size="<?= $product['system_size'] ?>">
				<span class="v"><?= $product['system_size'] ?></span><span class="u"><?= $unit ?></span>
			</div>
			<?php if (!$isQuotApproved): ?>
			<div class="ss-pa">
				<button class="btn btn-outline-primary btn-sm ss-edit-product" data-row-id="<?= (int)($product['id'] ?? 0) ?>" data-sid="<?= esc($sid) ?>" title="Edit"><i class="fas fa-pen"></i></button>
				<button class="btn btn-outline-danger btn-sm ss-delete-product" data-row-id="<?= (int)($product['id'] ?? 0) ?>" data-sid="<?= esc($sid) ?>" title="Delete"><i class="fas fa-times"></i></button>
			</div>
			<?php endif; ?>
		</div>
		<?php } ?>
		<?php } else { ?>
		<div class="text-muted small p-2 text-center ss-empty-msg">No products added yet.</div>
		<?php } ?>
	</div>

	<!-- Inline product form container (loaded via AJAX) -->
	<div class="ss-pfi" id="<?= $uid ?>_product_form" data-sid="<?= esc($sid) ?>"></div>

	<?php if (!$isQuotApproved): ?>
	<button type="button" class="ss-add-btn system_product_action" data-sid="<?= esc($sid) ?>" data-action="Add">
		<i class="ri-add-circle-line"></i> Add product
	</button>
	<?php endif; ?>

	<!-- Panel Layout -->
	<?php $layouts = $system['panel_layouts'] ?? []; ?>
	<div class="ss-pricing" style="padding:10px 18px 10px;background:transparent;border-top-color:var(--bs-border-color,#ececf3)">
		<div class="ss-pp-head" style="margin-bottom:6px;padding-bottom:4px">
			<span class="ss-pp-head-title"><i class="fas fa-drafting-compass"></i> Panel Layout</span>
			<?php if(!empty($canEdit)):?>
			<div class="ss-pp-actions">
				<?php
				$panelProducts = [];
				$panelTotal = 0;
				foreach (($system['products'] ?? []) as $_p) {
					if ((int)($_p['pid'] ?? 0) === 1) {
						$panelProducts[] = ['brand' => $_p['brand'] ?? '', 'model' => $_p['model'] ?? '', 'size' => $_p['size'] ?? '', 'count' => (int)($_p['product_no'] ?? 0)];
						$panelTotal += (int)($_p['product_no'] ?? 0);
					}
				}
				?>
				<?php if (($appConfig->design_panel_layout ?? 'No') === 'Yes' && !$isQuotApproved): ?>
				<button type="button" class="ss-pp-btn ss-pp-btn-edit js-design-layout" data-lead-id="<?= (int)($arInfo['lead_id'] ?? 0) ?>" data-sid="<?= esc($sid) ?>" data-panels="<?= esc(json_encode($panelProducts)) ?>" data-total="<?= $panelTotal ?>">
					<i class="fas fa-map"></i> Design Layout
				</button>
				<?php endif; ?>
				<?php if (!$isQuotApproved): ?>
				<label class="ss-pp-btn ss-pp-btn-edit" style="cursor:pointer;margin:0">
					<i class="fas fa-upload"></i> Upload
					<input type="file" class="panel-layout-upload" data-sid="<?= esc($sid) ?>" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" style="display:none">
				</label>
				<?php endif; ?>
			</div>
			<?php endif;?>
		</div>
		<div class="ss-panel-layouts" id="<?= $uid ?>_layouts" data-sid="<?= esc($sid) ?>">
			<?php if(!empty($layouts)):?>
			<div class="ss-pl-grid">
				<?php foreach($layouts as $pl):
					$isPdf = strtolower(pathinfo($pl['file_name'] ?? '', PATHINFO_EXTENSION)) === 'pdf';
				?>
				<div class="ss-pl-item" data-id="<?= $pl['id'] ?>">
					<?php if($isPdf):?>
					<a href="<?= esc($pl['file_url']) ?>" target="_blank" class="ss-pl-thumb ss-pl-pdf"><i class="fas fa-file-pdf"></i></a>
					<?php else:?>
					<a href="<?= esc($pl['file_url']) ?>" target="_blank" class="ss-pl-thumb"><img src="<?= esc($pl['file_url']) ?>" alt="Panel Layout"></a>
					<?php endif;?>
					<div class="ss-pl-info">
						<span class="ss-pl-name" title="<?= esc($pl['file_name'] ?? '') ?>"><?= esc($pl['file_name'] ?? '') ?></span>
						<span class="ss-pl-meta"><?= esc($pl['added_by_name'] ?? '') ?><?php if(!empty($pl['created_at'])):?> &middot; <?= date('d M Y', strtotime($pl['created_at'])) ?><?php endif;?></span>
					</div>
					<?php if(!empty($canEdit) && !$isQuotApproved):?>
					<button type="button" class="ss-pl-del delete-panel-layout" data-id="<?= $pl['id'] ?>" title="Delete"><i class="fas fa-trash-alt"></i></button>
					<?php endif;?>
				</div>
				<?php endforeach;?>
			</div>
			<?php else:?>
			<div class="ss-pp-empty" style="padding:12px 0"><i class="fas fa-image"></i><span>No panel layouts uploaded</span></div>
			<?php endif;?>
		</div>
	</div>

	<!-- Inline Pricing -->
	<div class="ss-pricing" id="<?= $uid ?>_pricing" data-sid="<?= esc($sid) ?>">
		<div class="ss-pp-head">
			<span class="ss-pp-head-title"><i class="fas fa-calculator"></i> Pricing</span>
			<div class="ss-pp-actions">
				<?php if(!empty($canEdit) && !$isQuotApproved){ ?>
				<button type="button" class="ss-pp-btn ss-pp-btn-edit update_pricing" data-sid="<?= esc($sid) ?>" data-action="Update" data-bs-toggle="tooltip" title="Edit pricing">
					<i class="fas fa-pen"></i> Edit
				</button>
				<?php } ?>
				<button type="button" class="ss-pp-btn ss-pp-btn-log system_pricing_log" data-sid="<?= esc($sid) ?>" data-bs-toggle="tooltip" title="Pricing change history">
					<i class="fas fa-clock-rotate-left"></i> Log
				</button>
			</div>
		</div>
		<div id="<?= $uid ?>_pricing_detail">
			<div class="text-muted small">Loading pricing...</div>
		</div>
		<!-- Inline pricing edit container (loaded via AJAX) -->
		<div class="ss-ppe" id="<?= $uid ?>_pricing_edit" data-sid="<?= esc($sid) ?>"></div>
	</div>

	<!-- Solar ROI -->
	<?php if ($googleSolarEnabled && !$isQuotApproved): ?>
	<div class="ss-pricing" style="padding:10px 18px;background:transparent;border-top-color:var(--bs-border-color,#ececf3)">
		<div class="ss-pp-head" style="margin-bottom:6px;padding-bottom:4px">
			<span class="ss-pp-head-title"><i class="fas fa-sun text-warning"></i> Solar ROI</span>
			<div class="ss-pp-actions">
				<button type="button" class="ss-pp-btn ss-pp-btn-edit js-fetch-solar" data-lead-id="<?= (int)($arInfo['lead_id'] ?? 0) ?>" data-sid="<?= esc($sid) ?>">
					<i class="fas fa-bolt"></i> Fetch Solar Data
				</button>
			</div>
		</div>
		<div id="<?= $uid ?>_solar_roi" class="solar-roi-result" data-sid="<?= esc($sid) ?>"></div>
	</div>
	<?php endif; ?>
</div>
<?php $sSno++; } ?>

<?php if (!$isQuotApproved): ?>
<div class="ss-add-area">
	<button type="button" class="ss-add-sys" id="add_new_system">
		<i class="ri-add-circle-line"></i> Add new system
	</button>
	<?php if (($appConfig->opensolar_integrated ?? '') === 'Yes'): ?>
	<button type="button" class="ss-add-sys" id="create_opensolar_project">
		<i class="ri-add-circle-line"></i> Create opensolar project
	</button>
	<?php endif; ?>
</div>
<?php endif; ?>

<?php } else { ?>
<?php if (!$isQuotApproved): ?>
<div class="ss-add-area">
	<button type="button" class="ss-add-sys" id="add_new_system" style="width:100%">
		<i class="ri-add-circle-line"></i> Click to add system
	</button>
</div>
<?php endif; ?>
<?php } ?>

</div>
</div>
<script>
window.SystemSpec = (function(){
  var LEAD = window.SF_LEAD_ID;
  var pidIcon = {1:'panel',2:'inverter',3:'battery'};
  var pidFa   = {1:'fa-solar-panel',2:'fa-bolt',3:'fa-car-battery'};

  function loadAllPricing(){
    document.querySelectorAll('.ss-pricing').forEach(function(panel){
      var sid = panel.dataset.sid;
      if(!sid) return;
      var el = panel.querySelector('[id$="_pricing_detail"]');
      if(!el) return;
      $.ajax({type:'POST',url:BASE_URL+'/salesform-api/system_pricing_detail',
        data:{lead_id:LEAD,sid:sid},dataType:'html',
        success:function(r){el.innerHTML=r;}
      });
    });
  }

  function reloadSection(){
    if(typeof SALES==='undefined') return;
    SALES.cache['system_specification']=null;
    SALES.loaded.delete('system_specification');
    loadSection('system_specification');
    SALES.loaded.add('system_specification');
    SALES.cache['installation_detail']=null;
    SALES.loaded.delete('installation_detail');
    loadSection('installation_detail');
    SALES.loaded.add('installation_detail');
  }

  function setOpts($s,list,vk,lk,sel){
    var h='<option value="">--Select--</option>';
    if(list)for(var i=0;i<list.length;i++){
      var s=(sel!=null&&String(sel)===String(list[i][vk]))?' selected':'';
      h+='<option value="'+list[i][vk]+'"'+s+'>'+list[i][lk]+'</option>';
    }
    $s.html(h);
  }

  function recalcEdit($row){
    var pid=$row.find('.pfi-e-pid').val();
    var txt=$row.find('.pfi-e-psid option:selected').text();
    var sz=(txt&&txt!=='--Select--')?parseFloat(txt):0;
    var qty=parseFloat($row.find('.pfi-e-qty').val()||0);
    if(!pid||!sz||!qty){$row.find('.pfi-e-syssize').val('');return;}
    $row.find('.pfi-e-syssize').val(((String(pid)==='1')?(sz*qty)/1000:(sz*qty)).toFixed(2));
  }

  function cancelEditRow($row){
    var orig=$row.data('origHtml');
    if(orig)$row.html(orig);
    $row.removeClass('ss-pr-editing');
  }

  function ensureProductData(sid, cb){
    if(window.arProduct) return cb();
    $.ajax({type:'POST',url:BASE_URL+'/salesform-api/product_form_inline',
      data:{lead_id:LEAD,sid:sid},success:function(){cb();}
    });
  }

  function buildEditForm($row,rowId,sid,pid,pbid,psid,pmid,qty,syssize){
    var ic=pidIcon[pid]||'panel', fa=pidFa[pid]||'fa-box', prodName='';
    $.each(window.arProduct||[],function(k,v){if(String(v.id)===String(pid))prodName=v.name;});

    var pidOpts='<option value="">--Select--</option>';
    $.each(window.arProduct||[],function(k,v){
      pidOpts+='<option value="'+v.id+'"'+(String(v.id)===String(pid)?' selected':'')+'>'+v.name+'</option>';
    });

    $row.html(
      '<div style="width:100%;display:flex;align-items:center;gap:6px;margin-bottom:6px">' +
        '<div class="ss-pi '+ic+'" style="width:24px;height:24px;font-size:.65rem"><i class="fas '+fa+'"></i></div>' +
        '<span style="font-weight:700;font-size:.74rem">Editing: '+prodName+'</span>' +
        '<span style="font-size:.55rem;background:#e0f2fe;color:#0369a1;padding:1px 6px;border-radius:3px;font-weight:600">Unsaved</span>' +
      '</div>' +
      '<div class="pfi-g" style="width:100%">' +
        '<div><label>Product</label><select class="pfi-e-pid">'+pidOpts+'</select></div>' +
        '<div><label>Brand</label><select class="pfi-e-pbid"></select></div>' +
        '<div><label>Size</label><select class="pfi-e-psid"></select></div>' +
        '<div><label>Model</label><select class="pfi-e-pmid"></select></div>' +
        '<div><label>Qty</label><input type="text" class="pfi-e-qty onlynumber" value="'+qty+'"></div>' +
        '<div><label>Sys Size</label><input type="text" class="pfi-e-syssize" readonly value="'+syssize+'" style="background:#f3f4f6;color:#6b7280"></div>' +
      '</div>' +
      '<div style="width:100%;display:flex;gap:4px;justify-content:flex-end;margin-top:6px">' +
        '<button type="button" class="btn btn-outline-secondary btn-sm ss-edit-cancel" style="font-size:.65rem;padding:2px 10px;border-radius:4px">Cancel</button>' +
        '<button type="button" class="btn btn-primary btn-sm ss-edit-save" data-row-id="'+rowId+'" data-sid="'+sid+'" style="font-size:.65rem;padding:2px 10px;border-radius:4px"><i class="fas fa-check me-1"></i>Update</button>' +
      '</div>'
    );

    setOpts($row.find('.pfi-e-pbid'),(pid&&window.arBrands&&window.arBrands[pid])?window.arBrands[pid]:[],'id','brand',pbid);
    setOpts($row.find('.pfi-e-psid'),(pbid&&window.arSize&&window.arSize[pbid])?window.arSize[pbid]:[],'id','size',psid);
    setOpts($row.find('.pfi-e-pmid'),(psid&&window.arModel&&window.arModel[psid])?window.arModel[psid]:[],'id','model',pmid);

    $row.find('.pfi-e-pid').on('change',function(){
      var v=$(this).val();
      setOpts($row.find('.pfi-e-pbid'),(v&&window.arBrands&&window.arBrands[v])?window.arBrands[v]:[],'id','brand',null);
      setOpts($row.find('.pfi-e-psid'),[],'id','size',null);
      setOpts($row.find('.pfi-e-pmid'),[],'id','model',null);
      $row.find('.pfi-e-syssize').val('');
    });
    $row.find('.pfi-e-pbid').on('change',function(){
      var v=$(this).val();
      setOpts($row.find('.pfi-e-psid'),(v&&window.arSize&&window.arSize[v])?window.arSize[v]:[],'id','size',null);
      setOpts($row.find('.pfi-e-pmid'),[],'id','model',null);
      recalcEdit($row);
    });
    $row.find('.pfi-e-psid').on('change',function(){
      var v=$(this).val();
      setOpts($row.find('.pfi-e-pmid'),(v&&window.arModel&&window.arModel[v])?window.arModel[v]:[],'id','model',null);
      recalcEdit($row);
    });
    $row.find('.pfi-e-pmid').on('change',function(){ recalcEdit($row); });
    $row.find('.pfi-e-qty').on('keyup change',function(){ recalcEdit($row); });
  }

  /* ── EDIT product row ── */
  $(document).off('click.ssedit').on('click.ssedit','.ss-edit-product',function(e){
    e.preventDefault(); e.stopPropagation();
    var $row=$(this).closest('.ss-pr');
    var d=$row.data();
    $('.ss-pr-editing').each(function(){cancelEditRow($(this));});
    $row.data('origHtml',$row.html()).addClass('ss-pr-editing');
    ensureProductData(d.sid,function(){
      buildEditForm($row,d.rowId,d.sid,d.pid,d.pbid,d.psid,d.pmid,d.qty,d.syssize);
    });
  });

  /* ── CANCEL edit ── */
  $(document).off('click.sscancel').on('click.sscancel','.ss-edit-cancel',function(e){
    e.preventDefault();
    cancelEditRow($(this).closest('.ss-pr'));
  });

  /* ── SAVE edit ── */
  $(document).off('click.sssave').on('click.sssave','.ss-edit-save',function(e){
    e.preventDefault();
    var $btn=$(this), $row=$btn.closest('.ss-pr');
    if($btn.prop('disabled')) return;
    var rowId=$btn.data('row-id'), sid=$btn.data('sid');

    $btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>...');
    $.ajax({
      type:'POST', url:BASE_URL+'/salesform-api/product_form_post',
      data: $.param({lead_id:LEAD,sid:sid,delete_item:''}) +
            '&erow[]='+rowId+
            '&pid_'+rowId+'='+encodeURIComponent($row.find('.pfi-e-pid').val())+
            '&pbid_'+rowId+'='+encodeURIComponent($row.find('.pfi-e-pbid').val())+
            '&psid_'+rowId+'='+encodeURIComponent($row.find('.pfi-e-psid').val())+
            '&pmid_'+rowId+'='+encodeURIComponent($row.find('.pfi-e-pmid').val())+
            '&product_no_'+rowId+'='+encodeURIComponent($row.find('.pfi-e-qty').val())+
            '&system_size_'+rowId+'='+encodeURIComponent($row.find('.pfi-e-syssize').val()),
      dataType:'json',
      success:function(res){
        if(res&&res.error==='Yes'){
          $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Update');
          if(typeof show_error_alert==='function')show_error_alert('Error',res.message||'Validation failed');
          return;
        }
        reloadSection();
      },
      error:function(){$btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Update');}
    });
  });

  /* ── DELETE product ── */
  $(document).off('click.ssdel').on('click.ssdel','.ss-delete-product',function(e){
    e.preventDefault(); e.stopPropagation();
    var rowId=$(this).data('row-id'), sid=$(this).data('sid');

    $.confirm({
      closeIcon:true, animation:'scale', type:'red',
      title:'Delete this product?',
      content:'This will permanently remove the product.',
      buttons:{
        confirm:{text:'Delete',btnClass:'btn-danger',action:function(){
          $.ajax({
            type:'POST', url:BASE_URL+'/salesform-api/product_form_post',
            data: $.param({lead_id:LEAD, sid:sid, delete_item:String(rowId)}),
            dataType:'json',
            success:function(res){ reloadSection(); }
          });
        }},
        cancel:function(){}
      }
    });
  });

  /* ── Quotation History toggle ── */
  (function(){
    var $qh=$('#qhToggle');
    if(!$qh.length) return;
    var key='ss_qh_open_'+LEAD;
    var isOpen = localStorage.getItem(key)==='1';
    if(isOpen){$('#qhBody').show();$qh.closest('.ss-qh').addClass('open');}
    $qh.on('click',function(){
      var $p=$(this).closest('.ss-qh'),$b=$('#qhBody');
      if($p.hasClass('open')){$b.slideUp(200);$p.removeClass('open');localStorage.setItem(key,'0');}
      else{$b.slideDown(200);$p.addClass('open');localStorage.setItem(key,'1');}
    });
  })();

  /* ── View Detail toggle per system ── */
  $(document).off('click.qhDetail').on('click.qhDetail','.ss-qh-detail-btn',function(){
    var $btn=$(this), target=$btn.data('target'), $detail=$('#'+target);
    if($btn.hasClass('active')){
      $detail.slideUp(200);
      $btn.removeClass('active').html('<i class="fas fa-eye"></i> View');
    } else {
      // Close other open details
      $('.ss-qh-detail-btn.active').each(function(){
        var ot=$(this).data('target');
        $('#'+ot).slideUp(200);
        $(this).removeClass('active').html('<i class="fas fa-eye"></i> View');
      });
      $detail.slideDown(200);
      $btn.addClass('active').html('<i class="fas fa-eye-slash"></i> Hide');
    }
  });

  /* ── Panel Layout upload ── */
  $(document).off('change.plUpload').on('change.plUpload','.panel-layout-upload',function(){
    var $input=$(this), sid=$input.data('sid'), files=this.files;
    if(!files||!files.length) return;

    var fd=new FormData();
    fd.append('lead_id',LEAD);
    fd.append('sid',sid);
    for(var i=0;i<files.length;i++) fd.append('panel_files[]',files[i]);

    var $wrap=$input.closest('.ss-pricing');
    $wrap.find('.ss-pp-btn-edit').html('<i class="fas fa-spinner fa-spin"></i> Uploading...').css('pointer-events','none');

    $.ajax({type:'POST',url:BASE_URL+'/salesform-api/upload_panel_layout',data:fd,processData:false,contentType:false,dataType:'json',
      success:function(r){
        $wrap.find('.ss-pp-btn-edit').html('<i class="fas fa-upload"></i> Upload').css('pointer-events','');
        if(r&&r.error==='No') reloadSection();
        else if(r&&r.message) show_error_alert(r.message);
      },
      error:function(){
        $wrap.find('.ss-pp-btn-edit').html('<i class="fas fa-upload"></i> Upload').css('pointer-events','');
        show_error_alert('Upload failed.');
      }
    });
    $input.val('');
  });

  /* ── Panel Layout delete ── */
  $(document).off('click.plDel').on('click.plDel','.delete-panel-layout',function(e){
    e.preventDefault();e.stopPropagation();
    var id=$(this).data('id');
    $.confirm({closeIcon:true,animation:'scale',type:'red',title:'Delete layout?',content:'Remove this panel layout image?',
      buttons:{confirm:{text:'Delete',btnClass:'btn-danger',action:function(){
        $.ajax({type:'POST',url:BASE_URL+'/salesform-api/delete_panel_layout',data:{lead_id:LEAD,id:id},dataType:'json',
          success:function(r){if(r&&r.error==='No') reloadSection();}
        });
      }},cancel:function(){}}
    });
  });

  function refreshAll(){ loadAllPricing(); }
  return {refreshAll:refreshAll, loadAllPricing:loadAllPricing, reloadSection:reloadSection};
})();
window.SystemSpec.refreshAll();
</script>

<style>
/* ─── Quotation History ─── */
.ss-qh{margin-bottom:12px;border:1px solid var(--bs-border-color,#e2e8f0);border-radius:10px;overflow:hidden;background:var(--bs-body-bg,#fff)}
.ss-qh-head{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;cursor:pointer;background:linear-gradient(135deg,#f0f4ff,#eef2ff);border-bottom:1px solid var(--bs-border-color,#e2e8f0);transition:background .15s}
.ss-qh-head:hover{background:linear-gradient(135deg,#e8ecff,#e0e7ff)}
.ss-qh-title{font-size:.78rem;font-weight:700;color:var(--bs-heading-color,#1e293b);display:flex;align-items:center;gap:6px}
.ss-qh-title i{color:var(--bs-primary,#696cff);font-size:.72rem}
.ss-qh-badge{font-size:.6rem;font-weight:600;background:var(--bs-primary,#696cff);color:#fff;padding:2px 8px;border-radius:10px}
.ss-qh-arrow{font-size:.6rem;color:var(--bs-secondary-color,#94a3b8);transition:transform .2s}
.ss-qh.open .ss-qh-arrow{transform:rotate(180deg)}
.ss-qh-body{padding:10px 14px}

/* History cards */
.ss-qh-card{border:1px solid var(--bs-border-color,#e5e7eb);border-radius:8px;padding:0;margin-bottom:6px;overflow:hidden;transition:border-color .12s}
.ss-qh-card:hover{border-color:var(--bs-border-color,#cbd5e1)}
.ss-qh-approved{border-color:#a7f3d0;background:#f0fdf4}
.ss-qh-card-head{display:flex;align-items:center;justify-content:space-between;padding:8px 12px;gap:8px;flex-wrap:wrap}
.ss-qh-card-title{font-size:.76rem;font-weight:700;color:var(--bs-heading-color,#1e293b);display:flex;align-items:center;gap:5px}
.ss-qh-check{color:#059669;font-size:.7rem}
.ss-qh-cross{color:#d1d5db;font-size:.7rem}
.ss-qh-approved-tag{font-size:.54rem;font-weight:700;background:#059669;color:#fff;padding:1px 7px;border-radius:3px;letter-spacing:.4px;text-transform:uppercase}

.ss-qh-card-body{padding:6px 12px 8px;border-top:1px solid var(--bs-border-color,#f0f1f3)}
.ss-qh-products{display:flex;flex-wrap:wrap;gap:4px;margin-bottom:4px}
.ss-qh-prod{font-size:.64rem;color:var(--bs-body-color,#475569);display:inline-flex;align-items:center;gap:3px;background:var(--bs-tertiary-bg,#f8fafc);padding:2px 7px;border-radius:4px;border:1px solid var(--bs-border-color,#f0f1f3)}
.ss-qh-prod i{font-size:.56rem;color:var(--bs-secondary-color,#94a3b8)}
.ss-qh-pricing{font-size:.66rem;color:var(--bs-secondary-color,#64748b);display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.ss-qh-pricing b{color:var(--bs-heading-color,#1e293b)}
.ss-qh-sep{color:var(--bs-border-color,#d1d5db)}

.ss-qh-card-summary{padding:6px 12px 8px;border-top:1px solid var(--bs-border-color,#f0f1f3)}
.ss-qh-footer{font-size:.66rem;color:#059669;font-weight:600;padding:8px 0 2px;display:flex;align-items:center;gap:5px}

/* View detail button */
.ss-qh-detail-btn{font-size:.6rem;font-weight:600;padding:3px 10px;border-radius:5px;border:1px solid rgba(var(--bs-primary-rgb,105,108,255),.2);background:rgba(var(--bs-primary-rgb,105,108,255),.06);color:var(--bs-primary,#696cff);cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:4px;white-space:nowrap;flex-shrink:0}
.ss-qh-detail-btn:hover{background:rgba(var(--bs-primary-rgb,105,108,255),.14);border-color:rgba(var(--bs-primary-rgb,105,108,255),.3)}
.ss-qh-detail-btn.active{background:var(--bs-primary,#696cff);color:#fff;border-color:var(--bs-primary,#696cff)}

/* Expandable detail panel */
.ss-qh-detail{border-top:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-tertiary-bg,#f8fafc);padding:10px 12px}
.ss-qh-detail-section{margin-bottom:8px}
.ss-qh-detail-section:last-child{margin-bottom:0}
.ss-qh-detail-title{font-size:.66rem;font-weight:700;color:var(--bs-primary,#696cff);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;display:flex;align-items:center;gap:5px;padding-bottom:4px;border-bottom:1px solid var(--bs-border-color,#e5e7eb)}
.ss-qh-detail-title i{font-size:.6rem}
.ss-qh-detail .ss-pr{border-color:var(--bs-border-color,#e5e7eb)}
.ss-qh-detail .ss-pp-row{padding:3px 0;font-size:.72rem}
.ss-qh-detail .ss-pp-row.total{font-size:.78rem;padding:6px 0 3px}

/* Dark mode */
[data-bs-theme=dark] .ss-qh{border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-head{background:linear-gradient(135deg,rgba(105,108,255,.08),rgba(105,108,255,.04));border-bottom-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-head:hover{background:linear-gradient(135deg,rgba(105,108,255,.12),rgba(105,108,255,.06))}
[data-bs-theme=dark] .ss-qh-card{border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-approved{border-color:rgba(16,185,129,.25);background:rgba(16,185,129,.06)}
[data-bs-theme=dark] .ss-qh-card-body{border-top-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-prod{background:var(--bs-tertiary-bg,#383352);border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-detail{background:var(--bs-tertiary-bg,#383352);border-top-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-detail-title{border-bottom-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-card-summary{border-top-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .ss-qh-detail-btn{background:rgba(var(--bs-primary-rgb),.1);border-color:rgba(var(--bs-primary-rgb),.25)}

@media(max-width:576px){
  .ss-qh-card-head{flex-direction:column;align-items:flex-start;gap:4px}
  .ss-qh-pricing{flex-direction:column;gap:2px}
  .ss-qh-sep{display:none}
}

/* ─── Panel Layout Grid ─── */
.ss-pl-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px}
.ss-pl-item{position:relative;border:1px solid var(--bs-border-color,#e5e7eb);border-radius:8px;overflow:hidden;background:var(--bs-body-bg,#fff);transition:border-color .12s}
.ss-pl-item:hover{border-color:var(--bs-primary,#696cff)}
.ss-pl-thumb{display:block;width:100%;height:90px;overflow:hidden;background:#f8fafc;display:flex;align-items:center;justify-content:center}
.ss-pl-thumb img{width:100%;height:100%;object-fit:cover}
.ss-pl-pdf{background:#fef2f2;color:#dc2626;font-size:1.4rem}
.ss-pl-info{padding:6px 8px}
.ss-pl-name{display:block;font-size:.64rem;font-weight:600;color:var(--bs-heading-color,#1e293b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ss-pl-meta{display:block;font-size:.56rem;color:var(--bs-secondary-color,#9ca3af)}
.ss-pl-del{position:absolute;top:4px;right:4px;width:22px;height:22px;border-radius:5px;border:none;background:rgba(239,68,68,.85);color:#fff;font-size:.58rem;cursor:pointer;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .12s}
.ss-pl-item:hover .ss-pl-del{opacity:1}
.ss-pl-del:hover{background:#dc2626}
[data-bs-theme=dark] .ss-pl-item{border-color:var(--bs-border-color,#4a4666);background:var(--bs-body-bg)}
[data-bs-theme=dark] .ss-pl-thumb{background:var(--bs-tertiary-bg,#383352)}
[data-bs-theme=dark] .ss-pl-pdf{background:rgba(239,68,68,.12)}
@media(max-width:480px){.ss-pl-grid{grid-template-columns:repeat(2,1fr);gap:6px}.ss-pl-thumb{height:70px}}
</style>

<?php if (($appConfig->design_panel_layout ?? 'No') === 'Yes'): ?>
<?= view('Modules\Salesform\Views\partial\panel_layout_designer') ?>

<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
$(document).off('click.designLayout').on('click.designLayout','.js-design-layout',function(){
    var $btn = $(this);
    var leadId = $btn.data('lead-id');
    var sid = $btn.data('sid');
    var panels = $btn.data('panels') || [];
    var totalPanels = parseInt($btn.data('total')) || 0;

    // Fetch coordinates then open designer
    $.post(BASE_URL+'/salesform-api/get_lead_coordinates',{lead_id:leadId},function(res){
        PanelDesigner.init({
            leadId: leadId,
            sid: sid,
            lat: parseFloat(res.lat)||0,
            lng: parseFloat(res.lng)||0,
            panels: panels,
            totalPanels: totalPanels,
            saveUrl: BASE_URL+'/salesform-api/save_designed_layout'
        });
        var modalEl = document.getElementById('panelDesignerModal');
        var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    },'json');
});
</script>
<?php endif; /* design_panel_layout === Yes */ ?>

<script>
$(document).off('click.fetchSolar').on('click.fetchSolar','.js-fetch-solar',function(){
    var $btn=$(this),leadId=$btn.data('lead-id'),sid=$btn.data('sid');
    var $result=$btn.closest('.ss-pricing').find('.solar-roi-result');
    $btn.prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Fetching...');
    $result.html('<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Calling Google Solar API...</div>');

    $.post(BASE_URL+'/salesform-api/fetch_solar_roi',{lead_id:leadId,sid:sid},function(res){
        $btn.prop('disabled',false).html('<i class="fas fa-bolt"></i> Fetch Solar Data');
        if(res.error!=='No'){$result.html('<div class="alert alert-warning py-1 small">'+res.message+'</div>');return;}

        var r=res.roi,m=res.metrics;
        var h='<div class="row g-2 mt-2">';
        h+='<div class="col-4 col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted" style="font-size:.6rem">Annual Savings</div><div class="fw-bold text-success">$'+Math.round(r.annual_savings).toLocaleString()+'</div></div></div>';
        h+='<div class="col-4 col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted" style="font-size:.6rem">Payback</div><div class="fw-bold text-primary">'+r.payback_years+' yrs</div></div></div>';
        h+='<div class="col-4 col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted" style="font-size:.6rem">25-Yr Savings</div><div class="fw-bold text-warning">$'+Math.round(r.total_25yr_savings).toLocaleString()+'</div></div></div>';
        h+='<div class="col-4 col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted" style="font-size:.6rem">ROI</div><div class="fw-bold">'+r.roi_pct+'%</div></div></div>';
        h+='<div class="col-4 col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted" style="font-size:.6rem">Generation</div><div class="fw-bold">'+r.annual_ac_kwh.toLocaleString()+' kWh</div></div></div>';
        h+='<div class="col-4 col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted" style="font-size:.6rem">CO\u2082 Offset</div><div class="fw-bold text-success">'+r.co2_offset_tonnes+' t/yr</div></div></div>';
        h+='</div>';

        // Monthly chart
        if(r.monthly_generation){
            h+='<div class="mt-2" style="font-size:.7rem;font-weight:700">Monthly Generation (kWh)</div>';
            h+='<div class="d-flex align-items-end gap-1 mt-1" style="height:80px">';
            var maxG=0;r.monthly_generation.forEach(function(m){if(m.generation>maxG)maxG=m.generation;});
            r.monthly_generation.forEach(function(m){
                var pct=maxG>0?(m.generation/maxG*100):0;
                h+='<div class="text-center flex-fill"><div style="background:#EFAF3D;height:'+pct+'%;min-height:2px;border-radius:2px 2px 0 0"></div><div style="font-size:.5rem;color:#666;margin-top:1px">'+m.month+'</div></div>';
            });
            h+='</div>';
        }

        // Environmental
        if(r.environmental){
            var e=r.environmental;
            h+='<div class="mt-2 d-flex flex-wrap gap-2" style="font-size:.65rem">';
            h+='<span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-leaf me-1"></i>'+e.trees_planted.toLocaleString()+' trees planted</span>';
            h+='<span class="badge bg-info bg-opacity-10 text-info"><i class="fas fa-car me-1"></i>'+e.car_km_avoided.toLocaleString()+' km avoided</span>';
            h+='<span class="badge bg-warning bg-opacity-10 text-dark"><i class="fas fa-plane me-1"></i>'+e.flights_avoided+' flights avoided</span>';
            h+='</div>';
        }

        h+='<div class="text-muted mt-2" style="font-size:.55rem;font-style:italic">Source: Google Solar API | Sunshine: '+m.max_sunshine_hours+' hrs/yr | Max roof panels: '+m.max_panels+'</div>';
        $result.html(h);
    },'json').fail(function(){
        $btn.prop('disabled',false).html('<i class="fas fa-bolt"></i> Fetch Solar Data');
        $result.html('<div class="alert alert-danger py-1 small">Network error</div>');
    });
});
</script>
