<?php
/**
 * Inline pricing editor — compact layout.
 * Sections: Base Price, STC, Extras/Discounts/Rebates, Summary, Deposit & Finance.
 */
$sys = $arSystemData ?? [];
$ps  = $arProductSummary ?? [];
$otherCost = !empty($sys['otherCostData']) ? array_group_by($sys['otherCostData'], ['type']) : [];
$extrasData   = $otherCost['extras'] ?? [];
$discountData = $otherCost['discount'] ?? [];
$rebateData   = $sys['rebateCostData'] ?? [];
?>
<div class="ss-ppe-inner">
<form id="inline_pricing_form_<?= $sid ?>" action="<?= site_url('salesform-api/pricing_form_post') ?>" method="post" onsubmit="return false;">
<input type="hidden" name="lead_id" value="<?= esc($lead_id) ?>">
<input type="hidden" name="sid" value="<?= esc($sid) ?>">
<input type="hidden" name="existing_row_delete_ids" value="">
<input type="hidden" name="extras_delete_ids" value="">
<input type="hidden" name="rebate_delete_ids" value="">

<!-- Base Price -->
<div class="pp-sect">
	<div class="pp-sect-title">Base Price</div>
	<div class="pp-field pp-field-amount">
		<label>Charged to customer</label>
		<div class="ig pp-amt-input"><span>$</span><input type="text" name="charged_to_customer" value="<?= esc($sys['charged_to_customer'] ?? '') ?>" class="numberndecimal ppe-calc"></div>
	</div>
</div>
<!-- STC Rebates -->
<?php if(($ps['pv_size'] ?? 0) > 0 || ($ps['battery_size'] ?? 0) > 0){ ?>
<div class="pp-sect">
	<div class="pp-sect-title">STC Rebates</div>
	<?php if(($ps['pv_size'] ?? 0) > 0){ ?>
	<div class="pp-field">
		<label>PV STC</label>
		<div class="pp-stc-row">
			<input type="text" name="no_stc" value="<?= esc($sys['no_stc'] ?? 0) ?>" class="pp-stc-qty ppe-stc-calc">
			<span class="pp-stc-sep">x $</span>
			<input type="text" name="stc_rate" value="<?= esc($stc_rate ?? $sys['stc_rate'] ?? 0) ?>" class="pp-stc-rate ppe-stc-calc">
			<span class="pp-stc-sep">=</span>
			<div class="ig pp-stc-total"><span>$</span><input type="text" name="stc_price" value="<?= esc($sys['stc_price'] ?? 0) ?>" readonly class="computed"></div>
		</div>
	</div>
	<?php } ?>
	<?php if(($ps['battery_size'] ?? 0) > 0){ ?>
	<div class="pp-field">
		<label>Battery STC</label>
		<div class="pp-stc-row">
			<input type="text" name="no_battery_stc" value="<?= esc($sys['no_battery_stc'] ?? 0) ?>" class="pp-stc-qty ppe-bstc-calc">
			<span class="pp-stc-sep">x $</span>
			<input type="text" name="battery_stc_rate" value="<?= esc($battery_stc_rate ?? $sys['battery_stc_rate'] ?? 0) ?>" class="pp-stc-rate ppe-bstc-calc">
			<span class="pp-stc-sep">=</span>
			<div class="ig pp-stc-total"><span>$</span><input type="text" name="battery_stc_price" value="<?= esc($sys['battery_stc_price'] ?? 0) ?>" readonly class="computed"></div>
		</div>
	</div>
	<?php } ?>
</div>
<?php } ?>
<!-- Extras, Discounts & Rebates -->
<div class="pp-sect">
	<div class="pp-sect-title">Extras, Discounts & Rebates</div>
	<div id="ppe_items_<?= $sid ?>">
		<?php $eIdx = 200; foreach($extrasData as $row){ $eIdx++; ?>
		<div class="pp-item" data-type="extras" data-id="<?= $row['id'] ?>">
			<span class="type-badge extras">Extra</span>
			<input type="hidden" name="extras_rows[]" value="<?= $eIdx ?>">
			<input type="hidden" name="extras_action_<?= $eIdx ?>" value="update">
			<input type="hidden" name="extras_id_<?= $eIdx ?>" value="<?= $row['id'] ?>">
			<input type="text" name="extras_reason_<?= $eIdx ?>" value="<?= esc($row['reason'] ?? '') ?>" placeholder="Description" class="pp-item-desc">
			<div class="pp-item-charged">
				<label class="pp-item-chk"><input type="radio" name="charged_to_cust_E<?= $eIdx ?>" value="Yes" <?= ($row['charged_to_customer'] ?? '') === 'Yes' ? 'checked' : '' ?>> Yes</label>
				<label class="pp-item-chk"><input type="radio" name="charged_to_cust_E<?= $eIdx ?>" value="No" <?= ($row['charged_to_customer'] ?? '') === 'No' ? 'checked' : '' ?>> No</label>
			</div>
			<div class="ig pp-item-amt"><span>$</span><input type="text" name="extras_inc_gst_cost_E<?= $eIdx ?>" value="<?= esc($row['cost_inc_gst'] ?? '') ?>" class="ppe-calc"></div>
			<i class="fas fa-trash pp-item-del" data-kind="extras" data-id="<?= $row['id'] ?>"></i>
		</div>
		<?php } ?>
		<?php $dIdx = 100; foreach($discountData as $row){ $dIdx++; ?>
		<div class="pp-item" data-type="discount" data-id="<?= $row['id'] ?>">
			<span class="type-badge discount">Discount</span>
			<input type="hidden" name="discount_rows[]" value="<?= $dIdx ?>">
			<input type="hidden" name="discount_action_<?= $dIdx ?>" value="update">
			<input type="hidden" name="discount_id_<?= $dIdx ?>" value="<?= $row['id'] ?>">
			<input type="text" name="discount_reason_<?= $dIdx ?>" value="<?= esc($row['reason'] ?? '') ?>" placeholder="Description" class="pp-item-desc">
			<div class="pp-item-charged">
				<label class="pp-item-chk"><input type="radio" name="charged_to_cust_D<?= $dIdx ?>" value="Yes" <?= ($row['charged_to_customer'] ?? '') === 'Yes' ? 'checked' : '' ?>> Yes</label>
				<label class="pp-item-chk"><input type="radio" name="charged_to_cust_D<?= $dIdx ?>" value="No" <?= ($row['charged_to_customer'] ?? '') === 'No' ? 'checked' : '' ?>> No</label>
			</div>
			<div class="ig pp-item-amt"><span>$</span><input type="text" name="discount_inc_gst_cost_D<?= $dIdx ?>" value="<?= esc($row['cost_inc_gst'] ?? '') ?>" class="ppe-calc"></div>
			<i class="fas fa-trash pp-item-del" data-kind="discount" data-id="<?= $row['id'] ?>"></i>
		</div>
		<?php } ?>
		<?php if(($rebate_applied ?? '') === 'Yes'){ $rIdx = 300; foreach($rebateData as $row){ $rIdx++; ?>
		<div class="pp-item" data-type="rebate" data-id="<?= $row['id'] ?>">
			<span class="type-badge rebate">Rebate</span>
			<input type="hidden" name="rebates_rows[]" value="<?= $rIdx ?>">
			<input type="hidden" name="rebate_action_<?= $rIdx ?>" value="update">
			<input type="hidden" name="rebate_id_<?= $rIdx ?>" value="<?= $row['id'] ?>">
			<select name="rebate_type_<?= $rIdx ?>" class="pp-item-sel">
				<option value="">--Select--</option>
				<?php foreach($arSolarRebate ?? [] as $rb){ ?>
				<option value="<?= $rb['id'] ?>" data-rebate_amount="<?= $rb['rebate_amount'] ?? 0 ?>" <?= ((string)($row['rebate_type'] ?? '') === (string)$rb['id']) ? 'selected' : '' ?>><?= esc($rb['rebate_type'] ?? $rb['rebate_label'] ?? '') ?></option>
				<?php } ?>
			</select>
			<div class="ig pp-item-amt"><span>$</span><input type="text" name="rebate_amount_R<?= $rIdx ?>" value="<?= esc($row['rebate_amount'] ?? '') ?>" class="ppe-calc"></div>
			<i class="fas fa-trash pp-item-del" data-kind="rebates" data-id="<?= $row['id'] ?>"></i>
		</div>
		<?php } } ?>
	</div>
	<div class="pp-add-row">
		<button type="button" class="btn btn-outline-primary ppe-add-item" data-type="extras" data-sid="<?= $sid ?>"><i class="fas fa-plus me-1"></i>Extra</button>
		<button type="button" class="btn btn-outline-warning ppe-add-item" data-type="discount" data-sid="<?= $sid ?>"><i class="fas fa-plus me-1"></i>Discount</button>
		<?php if(($rebate_applied ?? '') === 'Yes'){ ?>
		<button type="button" class="btn btn-outline-success ppe-add-item" data-type="rebate" data-sid="<?= $sid ?>"><i class="fas fa-plus me-1"></i>Rebate</button>
		<?php } ?>
	</div>
</div>
<!-- Summary -->
<div class="pp-sect pp-summary-sect">
	<div class="pp-sect-title">Summary</div>
	<div class="pp-field pp-field-amount">
		<label>Subtotal inc. GST</label>
		<div class="ig pp-amt-input"><span>$</span><input type="text" name="total_inc_gst_cost" value="<?= esc($sys['total_inc_gst_cost'] ?? '') ?>" readonly class="computed"></div>
	</div>
	<div class="pp-field pp-field-amount">
		<label>Included GST</label>
		<div class="ig pp-amt-input"><span>$</span><input type="text" name="total_gst_cost" value="<?= esc($sys['total_gst_cost'] ?? '') ?>" readonly class="computed"></div>
	</div>
	<div class="pp-field pp-field-amount">
		<label>Out of pocket (inc. GST)</label>
		<div class="ig pp-amt-input"><span>$</span><input type="text" name="pocket_cost" value="<?= esc($sys['pocket_cost'] ?? '') ?>" readonly class="computed"></div>
	</div>
	<div class="pp-field" style="align-items:flex-start">
		<label>Cost comment</label>
		<textarea name="system_cost_comment" rows="2" placeholder="Optional notes..."><?= esc($sys['system_cost_comment'] ?? '') ?></textarea>
	</div>
</div>
<!-- Deposit & Finance -->
<div class="pp-sect">
	<div class="pp-sect-title">Deposit & Finance</div>
	<div class="pp-field pp-deposit-row">
		<label>Deposit required?</label>
		<div class="pp-radio-group">
			<label class="pp-radio"><input type="radio" name="initial_deposit_required" value="Yes" <?= ($sys['initial_deposit_required'] ?? '') === 'Yes' ? 'checked' : '' ?>> Yes</label>
			<label class="pp-radio"><input type="radio" name="initial_deposit_required" value="No" <?= ($sys['initial_deposit_required'] ?? 'No') === 'No' ? 'checked' : '' ?>> No</label>
		</div>
		<div class="ig pp-amt-input ppe-deposit-amt" style="<?= ($sys['initial_deposit_required'] ?? '') !== 'Yes' ? 'display:none' : '' ?>"><span>$</span><input type="text" name="initial_deposit_amount" value="<?= esc($sys['initial_deposit_amount'] ?? '') ?>" class="numberndecimal"></div>
	</div>
	<div class="pp-field">
		<label>Finance applied?</label>
		<div class="pp-radio-group">
			<label class="pp-radio"><input type="radio" name="finance_applied" value="Yes" <?= ($sys['finance_applied'] ?? '') === 'Yes' ? 'checked' : '' ?>> Yes</label>
			<label class="pp-radio"><input type="radio" name="finance_applied" value="No" <?= ($sys['finance_applied'] ?? 'No') === 'No' ? 'checked' : '' ?>> No</label>
		</div>
	</div>
	<div class="fin-grid ppe-fin-block" style="<?= ($sys['finance_applied'] ?? '') !== 'Yes' ? 'display:none' : '' ?>">
		<div class="pp-field"><label>Company</label>
			<select name="finance_company" class="form-control">
				<option value="">--Select--</option>
				<?php foreach($arFinanceCompany ?? [] as $c){ ?>
				<option value="<?= $c['id'] ?>" <?= ((string)($sys['finance_company'] ?? '') === (string)$c['id']) ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
				<?php } ?>
			</select>
		</div>
		<div class="pp-field"><label>Amount</label><div class="ig"><span>$</span><input type="text" name="financed_amount" value="<?= esc($sys['financed_amount'] ?? '') ?>" class="numberndecimal"></div></div>
		<div class="pp-field"><label>Fee</label><div class="ig"><span>$</span><input type="text" name="finance_fee" value="<?= esc($sys['finance_fee'] ?? '') ?>" class="numberndecimal"></div></div>
		<div class="pp-field"><label>Repayment</label><div class="ig"><span>$</span><input type="text" name="finance_installment_amount" value="<?= esc($sys['finance_installment_amount'] ?? '') ?>" class="numberndecimal"></div></div>
		<div class="pp-field"><label>Period</label><input type="text" name="finance_period" value="<?= esc($sys['finance_period'] ?? '') ?>" class="onlynumber" placeholder="e.g. 24"></div>
		<div class="pp-field"><label>Term</label>
			<select name="finance_term" class="form-control">
				<option value="">--Select--</option>
				<?php foreach(['Weekly','Fortnightly','Monthly'] as $t){ ?>
				<option value="<?= $t ?>" <?= ($sys['finance_term'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
				<?php } ?>
			</select>
		</div>
	</div>
</div>
<div class="pfi-actions">
	<button type="button" class="btn btn-outline-secondary ppe-close-btn">Cancel</button>
	<button type="button" class="btn btn-primary ppe-save-btn" data-sid="<?= $sid ?>"><i class="fas fa-check me-1"></i>Save Pricing</button>
</div>
<?php echo form_close(); ?>
</div>

<script>
(function(){
	var SID = <?= (int)$sid ?>;
	var gstPercent = <?= (float)($gst_percent ?? 0) ?>;
	var $wrap = $('#inline_pricing_form_' + SID).closest('.ss-ppe');
	var eIdx = <?= $eIdx ?? 200 ?>, dIdx = <?= $dIdx ?? 100 ?>, rIdx = <?= $rIdx ?? 300 ?>;
	var rebateOpts = <?= json_encode($arSolarRebate ?? []) ?>;
	$wrap.off('.ppe');

	var delIds = { discount: [], extras: [], rebates: [] };
	function syncDel(){
		$wrap.find('[name="existing_row_delete_ids"]').val(delIds.discount.join(','));
		$wrap.find('[name="extras_delete_ids"]').val(delIds.extras.join(','));
		$wrap.find('[name="rebate_delete_ids"]').val(delIds.rebates.join(','));
	}
	function num(v){ v = String(v||'').replace(/,/g,'').trim(); var n = parseFloat(v); return isNaN(n)?0:n; }

	function recalcStc(){
		var n = num($wrap.find('[name="no_stc"]').val());
		var r = num($wrap.find('[name="stc_rate"]').val());
		$wrap.find('[name="stc_price"]').val((n*r).toFixed(2));
		recalcTotals();
	}
	function recalcBstc(){
		var n = num($wrap.find('[name="no_battery_stc"]').val());
		var r = num($wrap.find('[name="battery_stc_rate"]').val());
		$wrap.find('[name="battery_stc_price"]').val((n*r).toFixed(2));
		recalcTotals();
	}
	function recalcTotals(){
		var base = num($wrap.find('[name="charged_to_customer"]').val());
		var stc  = num($wrap.find('[name="stc_price"]').val());
		var bstc = num($wrap.find('[name="battery_stc_price"]').val());
		var extras = 0, discounts = 0, rebates = 0;
		$wrap.find('.pp-item[data-type="extras"]').each(function(){
			var chk = $(this).find('[name^="charged_to_cust_E"]:checked').val();
			if(chk === 'Yes') extras += num($(this).find('[name^="extras_inc_gst_cost_"]').val());
		});
		$wrap.find('.pp-item[data-type="discount"]').each(function(){
			var chk = $(this).find('[name^="charged_to_cust_D"]:checked').val();
			if(chk === 'Yes') discounts += num($(this).find('[name^="discount_inc_gst_cost_"]').val());
		});
		$wrap.find('.pp-item[data-type="rebate"]').each(function(){
			rebates += num($(this).find('[name^="rebate_amount_"]').val());
		});
		var subtotal = base + stc + bstc + rebates + extras - discounts;
		var gst = (gstPercent > 0) ? (subtotal * gstPercent) / (100 + gstPercent) : 0;
		var pocket = subtotal - stc - bstc;
		$wrap.find('[name="total_inc_gst_cost"]').val(subtotal.toFixed(2));
		$wrap.find('[name="total_gst_cost"]').val(gst.toFixed(2));
		$wrap.find('[name="pocket_cost"]').val(pocket.toFixed(2));
	}

	$wrap.on('click.ppe', '.ppe-add-item', function(){
		var type = $(this).data('type');
		var html = '';
		if(type === 'extras'){
			eIdx++;
			html = '<div class="pp-item" data-type="extras">' +
				'<span class="type-badge extras">Extra</span>' +
				'<input type="hidden" name="extras_rows[]" value="'+eIdx+'">' +
				'<input type="hidden" name="extras_action_'+eIdx+'" value="add">' +
				'<input type="text" name="extras_reason_'+eIdx+'" placeholder="Description" class="pp-item-desc">' +
				'<div class="pp-item-charged"><label class="pp-item-chk"><input type="radio" name="charged_to_cust_E'+eIdx+'" value="Yes" checked> Yes</label>' +
				'<label class="pp-item-chk"><input type="radio" name="charged_to_cust_E'+eIdx+'" value="No"> No</label></div>' +
				'<div class="ig pp-item-amt"><span>$</span><input type="text" name="extras_inc_gst_cost_E'+eIdx+'" class="ppe-calc"></div>' +
				'<i class="fas fa-trash pp-item-del" data-kind="extras"></i></div>';
		} else if(type === 'discount'){
			dIdx++;
			html = '<div class="pp-item" data-type="discount">' +
				'<span class="type-badge discount">Discount</span>' +
				'<input type="hidden" name="discount_rows[]" value="'+dIdx+'">' +
				'<input type="hidden" name="discount_action_'+dIdx+'" value="add">' +
				'<input type="text" name="discount_reason_'+dIdx+'" placeholder="Description" class="pp-item-desc">' +
				'<div class="pp-item-charged"><label class="pp-item-chk"><input type="radio" name="charged_to_cust_D'+dIdx+'" value="Yes" checked> Yes</label>' +
				'<label class="pp-item-chk"><input type="radio" name="charged_to_cust_D'+dIdx+'" value="No"> No</label></div>' +
				'<div class="ig pp-item-amt"><span>$</span><input type="text" name="discount_inc_gst_cost_D'+dIdx+'" class="ppe-calc"></div>' +
				'<i class="fas fa-trash pp-item-del" data-kind="discount"></i></div>';
		} else if(type === 'rebate'){
			rIdx++;
			var opts = '<option value="">--Select--</option>';
			for(var i=0;i<rebateOpts.length;i++){
				var rb = rebateOpts[i];
				opts += '<option value="'+(rb.id||'')+'" data-rebate_amount="'+(rb.rebate_amount||0)+'">'+(rb.rebate_type||rb.rebate_label||'')+'</option>';
			}
			html = '<div class="pp-item" data-type="rebate">' +
				'<span class="type-badge rebate">Rebate</span>' +
				'<input type="hidden" name="rebates_rows[]" value="'+rIdx+'">' +
				'<input type="hidden" name="rebate_action_'+rIdx+'" value="add">' +
				'<select name="rebate_type_'+rIdx+'" class="pp-item-sel">'+opts+'</select>' +
				'<div class="ig pp-item-amt"><span>$</span><input type="text" name="rebate_amount_R'+rIdx+'" class="ppe-calc"></div>' +
				'<i class="fas fa-trash pp-item-del" data-kind="rebates"></i></div>';
		}
		$('#ppe_items_' + SID).append(html);
	});

	$wrap.on('click.ppe', '.pp-item-del', function(){
		var $item = $(this).closest('.pp-item');
		var existingId = $item.data('id');
		var kind = $(this).data('kind');
		if(existingId && kind) { delIds[kind].push(existingId); syncDel(); }
		$item.remove();
		recalcTotals();
	});
	$wrap.on('change.ppe', '.pp-item-sel', function(){
		var amt = $(this).find('option:selected').data('rebate_amount') || 0;
		$(this).closest('.pp-item').find('[name^="rebate_amount_"]').val(amt);
		recalcTotals();
	});
	$wrap.on('keyup.ppe change.ppe', '.ppe-calc', function(){ recalcTotals(); });
	$wrap.on('keyup.ppe change.ppe', '.ppe-stc-calc', function(){ recalcStc(); });
	$wrap.on('keyup.ppe change.ppe', '.ppe-bstc-calc', function(){ recalcBstc(); });
	$wrap.on('change.ppe', '[name="initial_deposit_required"]', function(){
		var show = $(this).val() === 'Yes';
		$wrap.find('.ppe-deposit-amt').css('display', show ? 'flex' : 'none');
	});
	$wrap.on('change.ppe', '[name="finance_applied"]', function(){
		$wrap.find('.ppe-fin-block').toggle($(this).val() === 'Yes');
	});
	$wrap.on('click.ppe', '.ppe-close-btn', function(){
		$wrap.removeClass('show').hide().empty();
		$('#sys_' + SID + '_pricing_detail').show();
	});

	var ppeSaving = false;
	$wrap.on('click.ppe', '.ppe-save-btn', function(){
		if(ppeSaving) return;
		ppeSaving = true;
		var $form = $('#inline_pricing_form_' + SID);
		var $btn = $(this);
		$btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
		$.ajax({
			type: 'POST',
			url: $form.attr('action'),
			data: $form.serialize(),
			dataType: 'json',
			success: function(res){
				if(res && typeof res === 'object' && typeof refreshCsrfFromResponse === 'function') refreshCsrfFromResponse(res);
				if(res && res.error === 'Yes'){
					ppeSaving = false;
					$btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Save Pricing');
					if(res.errors){
						$.each(res.errors, function(f, m){
							$form.find('[name="'+f+'"]').addClass('is-invalid');
							$form.find('#error_'+f).text(m);
						});
					}
					if(res.message && typeof show_error_alert === 'function') show_error_alert('Validation', res.message);
					return;
				}
				$wrap.removeClass('show').hide().empty();
				$('#sys_' + SID + '_pricing_detail').show();
				if(typeof window._ppeOnSuccess === 'function') window._ppeOnSuccess(SID);
			},
			error: function(){
				ppeSaving = false;
				$btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Save Pricing');
			}
		});
	});
	recalcTotals();
})();
</script>
