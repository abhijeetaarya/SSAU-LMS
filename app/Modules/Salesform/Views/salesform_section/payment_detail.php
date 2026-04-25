<?php
$pd = $arPaymentDetail ?? [];
$totalSale       = (float)($pd['total_sale_price'] ?? 0);
$netPayable      = (float)($pd['net_payable_by_customer'] ?? 0);
$paidByCust      = (float)($pd['paid_by_customer_net'] ?? $pd['paid_by_customer'] ?? 0);
$balanceCust     = (float)($pd['balance_form_customer'] ?? 0);
$refundAmt       = (float)($pd['refund_amount'] ?? 0);
$rebateApplied   = ($pd['rebate_applied'] ?? 'No') === 'Yes';
$financeApplied  = ($pd['finance_applied'] ?? 'No') === 'Yes';

$rebateAmt  = (float)($pd['rebate_amount'] ?? 0);
$rebateRcvd = (float)($pd['rebate_received'] ?? 0);
$rebateBal  = (float)($pd['rebate_balance_amount'] ?? 0);

$finAmt  = (float)($pd['financed_amount'] ?? 0) + (float)($pd['finance_fee'] ?? 0);
$finRcvd = (float)($pd['finance_received'] ?? 0) + (float)($pd['finance_fee_received'] ?? 0);
$finBal  = (float)($pd['finance_balance'] ?? 0);

// Sum of visible rows for Total row
$sumTotal    = $netPayable + ($rebateApplied ? $rebateAmt : 0) + ($financeApplied ? $finAmt : 0);
$sumReceived = $paidByCust + ($rebateApplied ? $rebateRcvd : 0) + ($financeApplied ? $finRcvd : 0);
$sumBalance  = $balanceCust + ($rebateApplied ? $rebateBal : 0) + ($financeApplied ? $finBal : 0);

$hasAfterSale = !empty($pd['arAfterSaleData']);
$hasPayments  = !empty($pd['arPayments']);
$payCount     = count($pd['arPayments'] ?? []);
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div id="payment_detail" class="mb-3">

<div class="ss-sc">
	<!-- ─── Header (matches ss-sh) ─── -->
	<div class="ss-sh">
		<div>
			<div class="ss-sh-title">Payment Details</div>
			<div class="text-muted"><?= $payCount ?> payment<?= $payCount !== 1 ? 's' : '' ?> recorded</div>
		</div>
		<div class="ss-spills">
			<div class="ss-sp pv"><i class="fas fa-file-invoice-dollar"></i> Sale <b><?= amount_with_currency($sumTotal) ?></b></div>
			<div class="ss-sp <?= $sumBalance > 0 ? 'inv' : 'bty' ?>"><i class="fas fa-wallet"></i> Bal <b><?= amount_with_currency($sumBalance) ?></b></div>
		</div>
	</div>

	<!-- ─── Payment Summary Table ─── -->
	<div class="ss-pricing" style="padding:10px 18px 12px">
		<div class="ss-pp-head" style="margin-bottom:4px;padding-bottom:4px">
			<span class="ss-pp-head-title"><i class="fas fa-chart-pie"></i> Summary</span>
		</div>
		<div class="pd-tbl">
			<div class="pd-tbl-head">
				<span class="pd-tbl-lbl"></span>
				<span class="pd-tbl-col">Total</span>
				<span class="pd-tbl-col">Received</span>
				<span class="pd-tbl-col">Balance</span>
			</div>
			<div class="pd-tbl-row">
				<span class="pd-tbl-lbl"><i class="fas fa-user ss-pp-icon blue"></i>Customer</span>
				<span class="pd-tbl-col"><?= amount_with_currency($netPayable) ?></span>
				<span class="pd-tbl-col pd-green"><?= amount_with_currency($paidByCust) ?></span>
				<span class="pd-tbl-col <?= $balanceCust > 0 ? 'pd-red' : 'pd-green' ?>"><?= amount_with_currency($balanceCust) ?></span>
			</div>
			<?php if($refundAmt > 0):?>
			<div class="pd-tbl-row pd-tbl-refund">
				<span class="pd-tbl-lbl"><i class="fas fa-undo ss-pp-icon red"></i>Refunded</span>
				<span class="pd-tbl-col"></span>
				<span class="pd-tbl-col pd-red">-<?= amount_with_currency($refundAmt) ?></span>
				<span class="pd-tbl-col"></span>
			</div>
			<?php endif;?>
			<?php if($rebateApplied):?>
			<div class="pd-tbl-row">
				<span class="pd-tbl-lbl"><i class="fas fa-leaf ss-pp-icon green"></i>SolarVIC</span>
				<span class="pd-tbl-col"><?= amount_with_currency($rebateAmt) ?></span>
				<span class="pd-tbl-col pd-green"><?= amount_with_currency($rebateRcvd) ?></span>
				<span class="pd-tbl-col <?= $rebateBal > 0 ? 'pd-red' : 'pd-green' ?>"><?= amount_with_currency($rebateBal) ?></span>
			</div>
			<?php endif;?>
			<?php if($financeApplied):?>
			<div class="pd-tbl-row">
				<span class="pd-tbl-lbl"><i class="fas fa-university ss-pp-icon blue"></i>Finance</span>
				<span class="pd-tbl-col"><?= amount_with_currency($finAmt) ?></span>
				<span class="pd-tbl-col pd-green"><?= amount_with_currency($finRcvd) ?></span>
				<span class="pd-tbl-col <?= $finBal > 0 ? 'pd-red' : 'pd-green' ?>"><?= amount_with_currency($finBal) ?></span>
			</div>
			<?php endif;?>
			<div class="pd-tbl-row pd-tbl-total">
				<span class="pd-tbl-lbl"><i class="fas fa-wallet ss-pp-icon"></i>Total</span>
				<span class="pd-tbl-col"><?= amount_with_currency($sumTotal) ?></span>
				<span class="pd-tbl-col pd-green"><?= amount_with_currency($sumReceived) ?></span>
				<span class="pd-tbl-col <?= $sumBalance > 0 ? 'pd-red' : 'pd-green' ?>"><?= amount_with_currency($sumBalance) ?></span>
			</div>
		</div>
	</div>

	<!-- ─── After Sale Costs ─── -->
	<div class="ss-pricing" style="padding:10px 18px 12px;background:linear-gradient(180deg,#fffdf5,#fef9e7);border-top-color:#fde68a">
		<div class="ss-pp-head" style="margin-bottom:4px;padding-bottom:4px">
			<span class="ss-pp-head-title"><i class="fas fa-sliders-h"></i> After Sale Costs</span>
			<?php if(!empty($canEdit)):?>
			<div class="ss-pp-actions">
				<button type="button" class="ss-pp-btn ss-pp-btn-edit after_sale_cost_inline" data-bs-toggle="tooltip" title="Add/update after-sale costs"><i class="fas fa-plus"></i> Add</button>
			</div>
			<?php endif;?>
		</div>
		<?php if($hasAfterSale):?>
		<?php foreach($pd['arAfterSaleData'] as $row):
			$isDiscount = strtolower($row['type']) === 'discount';
		?>
		<div class="ss-pp-row">
			<span class="l">
				<i class="fas <?= $isDiscount ? 'fa-tag' : 'fa-plus-circle' ?> ss-pp-icon <?= $isDiscount ? 'red' : 'blue' ?>"></i>
				<?= esc($row['reason'] ?? $row['type']) ?>
				<?php if(!empty($row['last_updated_by'])):?>
				<span class="pd-by"><?= esc($row['last_updated_by']) ?></span>
				<?php endif;?>
			</span>
			<span class="r <?= $isDiscount ? 'red' : '' ?>"><?= $isDiscount ? '-' : '+' ?><?= amount_with_currency($row['cost_inc_gst'] ?? 0) ?></span>
		</div>
		<?php endforeach;?>
		<?php else:?>
		<div class="ss-pp-empty"><i class="fas fa-sliders-h"></i><span>No after-sale adjustments</span></div>
		<?php endif;?>
		<!-- Inline after-sale form -->
		<div class="ss-pfi" id="pd_after_sale_form"></div>
	</div>

	<!-- ─── Payment Records ─── -->
	<div class="ss-pricing" style="padding:10px 18px 12px">
		<div class="ss-pp-head" style="margin-bottom:4px;padding-bottom:4px">
			<span class="ss-pp-head-title"><i class="fas fa-credit-card"></i> Payments</span>
			<?php if(!empty($canEdit)):?>
			<div class="ss-pp-actions">
				<button type="button" class="ss-pp-btn ss-pp-btn-edit payment_action_inline" data-action="Add" data-id="" data-bs-toggle="tooltip" title="Record a new payment"><i class="fas fa-plus"></i> Add</button>
				<button type="button" class="ss-pp-btn ss-pp-btn-refund payment_action_inline" data-action="Refund" data-id="" data-bs-toggle="tooltip" title="Process a refund"><i class="fas fa-undo"></i> Refund</button>
			</div>
			<?php endif;?>
		</div>
		<?php if($hasPayments):?>
		<div class="pd-pay-list">
			<?php foreach($pd['arPayments'] as $p):
				$pType = strtolower($p['payment_type'] ?? '');
				$pTypeId = (int)($p['payment_type_id'] ?? 0);
				$isRefund = ($pTypeId === 6 || strpos($pType,'refund') !== false);
				$pIcon = 'fa-money-bill-wave';
				$pIconClass = 'pd-ic-cash';
				if($isRefund){ $pIcon = 'fa-undo'; $pIconClass = 'pd-ic-refund'; }
				elseif(strpos($pType,'finance') !== false){ $pIcon = 'fa-university'; $pIconClass = 'pd-ic-fin'; }
				elseif(strpos($pType,'rebate') !== false){ $pIcon = 'fa-leaf'; $pIconClass = 'pd-ic-reb'; }
				elseif(strpos($pType,'card') !== false){ $pIcon = 'fa-credit-card'; $pIconClass = 'pd-ic-card'; }
			?>
			<div class="ss-pr pd-pr <?= $isRefund ? 'pd-pr-refund' : '' ?>" data-id="<?= $p['id'] ?>">
				<div class="ss-pi <?= $pIconClass ?>"><i class="fas <?= $pIcon ?>"></i></div>
				<div class="ss-pt">
					<span class="pn"><?= $isRefund ? '-' : '' ?><?= amount_with_currency($p['payment_amount'] ?? 0) ?></span>
					<span class="sep">|</span>
					<span class="pm">
						<b><?= esc($p['payment_type'] ?? '') ?></b>
						<?php if(!empty($p['payment_method'])):?>
						&middot; <?= esc($p['payment_method']) ?>
						<?php endif;?>
						<?php if(!empty($p['payment_date'])):?>
						&middot; <?= date_display($p['payment_date']) ?>
						<?php endif;?>
						<?php if(!empty($p['added_by'])):?>
						&middot; <?= esc($p['added_by']) ?>
						<?php endif;?>
					</span>
				</div>
				<div class="ss-ps">
					<?php if(!empty($p['payment_evidence'])):?>
					<a href="<?= esc($p['payment_evidence']) ?>" target="_blank" class="pd-ev-link" title="View evidence"><i class="fas fa-file-alt"></i></a>
					<?php endif;?>
				</div>
				<?php if(!empty($canEdit)):?>
				<div class="ss-pa">
					<button class="btn btn-outline-primary btn-sm payment_action_inline" data-action="Edit" data-id="<?= $p['id'] ?>" title="Edit"><i class="fas fa-pen"></i></button>
					<button class="btn btn-outline-danger btn-sm delete_payment" title="Delete"><i class="fas fa-trash-alt"></i></button>
				</div>
				<?php endif;?>
			</div>
			<?php endforeach;?>
		</div>
		<?php else:?>
		<div class="ss-pp-empty"><i class="fas fa-receipt"></i><span>No payment records yet</span></div>
		<?php endif;?>
		<!-- Inline payment form -->
		<div class="ss-pfi" id="pd_payment_form"></div>
	</div>

	<!-- ─── Invoice History (loaded via AJAX) ─── -->
	<div id="invoiceHistory"></div>
</div>

</div>
</div>

<style>
/* ─── Payment Summary Table ─── */
.pd-tbl{margin-bottom:2px}
.pd-tbl-head,.pd-tbl-row{display:grid;grid-template-columns:90px 1fr 1fr 1fr;gap:4px;align-items:center;padding:4px 0}
.pd-tbl-head{font-size:.6rem;font-weight:700;text-transform:uppercase;letter-spacing:.3px;color:var(--bs-secondary-color,#6b7280);border-bottom:1px solid var(--bs-border-color,#ececf3);padding-bottom:5px;margin-bottom:2px}
.pd-tbl-head .pd-tbl-col{text-align:right}
.pd-tbl-row{font-size:.74rem}
.pd-tbl-row:not(:last-child){border-bottom:1px solid rgba(0,0,0,.04)}
.pd-tbl-lbl{font-weight:500;color:var(--bs-secondary-color,#6b7280);display:flex;align-items:center;gap:5px;white-space:nowrap;overflow:hidden}
.pd-tbl-col{text-align:right;font-weight:700;color:var(--bs-heading-color,#1a2332);font-variant-numeric:tabular-nums;font-size:.74rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pd-green{color:#059669!important}
.pd-red{color:#ef4444!important}
.pd-tbl-total{border-top:2px solid var(--bs-border-color,#e0e0eb);margin-top:4px;padding-top:6px;font-size:.82rem}
.pd-tbl-total .pd-tbl-lbl{font-weight:800;color:var(--bs-heading-color,#1a2332)}
.pd-tbl-total .pd-tbl-col{font-weight:800;font-size:.82rem}
.pd-tbl-total .ss-pp-icon{opacity:1;color:var(--bs-primary,#696cff)}

/* ─── Payment record rows (ss-pr style) ─── */
.pd-pr .ss-pt .pn{color:var(--bs-primary,#696cff)}
.pd-ic-cash{background:#dcfce7;color:#15803d}
.pd-ic-fin{background:#dbeafe;color:#1d4ed8}
.pd-ic-reb{background:#fef3c7;color:#b45309}
.pd-ic-card{background:#ede9fe;color:#7c3aed}
.pd-ic-refund{background:#fef2f2;color:#dc2626}
.pd-pr-refund{border-color:#fecaca;background:#fffbfb}
.pd-pr-refund .pn{color:#ef4444!important}
.pd-tbl-refund .pd-tbl-lbl{font-size:.66rem;font-style:italic}
.ss-pp-btn-refund{background:rgba(239,68,68,.08);color:#ef4444;border-color:rgba(239,68,68,.15)}
.ss-pp-btn-refund:hover{background:rgba(239,68,68,.15);border-color:rgba(239,68,68,.25)}
.pd-by{font-size:.6rem;color:var(--bs-secondary-color,#9ca3af);margin-left:4px}
.pd-ev-link{font-size:.68rem;color:var(--bs-secondary-color,#667085);transition:color .12s}
.pd-ev-link:hover{color:var(--bs-primary,#696cff)}

/* ─── Dark mode ─── */
[data-bs-theme=dark] .pd-tbl-head{border-bottom-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .pd-tbl-row:not(:last-child){border-bottom-color:rgba(255,255,255,.04)}
[data-bs-theme=dark] .pd-tbl-total{border-top-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .pd-tbl-lbl{color:var(--bs-secondary-color,#a09dba)}
[data-bs-theme=dark] .pd-tbl-col{color:var(--bs-body-color,#cbc8e2)}
[data-bs-theme=dark] .pd-tbl-total .pd-tbl-lbl{color:var(--bs-heading-color,#e7e3fc)}
[data-bs-theme=dark] .pd-green{color:#34d399!important}
[data-bs-theme=dark] .pd-red{color:#fca5a5!important}
[data-bs-theme=dark] .pd-ic-cash{background:rgba(22,163,74,.15);color:#4ade80}
[data-bs-theme=dark] .pd-ic-fin{background:rgba(59,130,246,.15);color:#93c5fd}
[data-bs-theme=dark] .pd-ic-reb{background:rgba(245,158,11,.15);color:#fbbf24}
[data-bs-theme=dark] .pd-ic-card{background:rgba(124,58,237,.15);color:#c4b5fd}
[data-bs-theme=dark] .pd-ic-refund{background:rgba(239,68,68,.15);color:#fca5a5}
[data-bs-theme=dark] .pd-pr-refund{border-color:rgba(239,68,68,.2);background:rgba(239,68,68,.04)}
[data-bs-theme=dark] #payment_detail .ss-pricing[style*="fffdf5"]{background:linear-gradient(180deg,rgba(251,191,36,.06),rgba(251,191,36,.03))!important;border-top-color:rgba(251,191,36,.2)!important}

/* ─── Mobile ─── */
@media(max-width:480px){
  .pd-tbl-head{display:none}
  .pd-tbl-row{display:grid;grid-template-columns:1fr;gap:0;padding:8px 0}
  .pd-tbl-row .pd-tbl-lbl{font-size:.7rem;font-weight:700;margin-bottom:6px}
  .pd-tbl-row .pd-tbl-col{display:flex;justify-content:space-between;align-items:center;text-align:right;font-size:.68rem;padding:2px 0;overflow:visible}
  .pd-tbl-row .pd-tbl-col::before{font-size:.56rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;color:var(--bs-secondary-color,#9ca3af);text-align:left}
  .pd-tbl-row .pd-tbl-col:nth-child(2)::before{content:'Total'}
  .pd-tbl-row .pd-tbl-col:nth-child(3)::before{content:'Received'}
  .pd-tbl-row .pd-tbl-col:nth-child(4)::before{content:'Balance'}
  .pd-tbl-total{margin-top:2px;padding-top:8px;border-top:2px solid var(--bs-border-color,#e0e0eb)!important}
  .pd-tbl-total .pd-tbl-col{font-size:.72rem;font-weight:800}
  .pd-by{display:none}
  #payment_detail .ss-pricing{padding:8px 12px 10px!important}
}
</style>

<script>
(function(){
	var LEAD_ID = <?= (int)($pd['lead_id'] ?? 0) ?>;
	if(!LEAD_ID) return;

	/* ── Inline After Sale Form ── */
	$(document).off('click.pdAfterSale').on('click.pdAfterSale', '.after_sale_cost_inline', function(e){
		e.preventDefault();
		var $c = $('#pd_after_sale_form');
		if($c.hasClass('show')){ $c.removeClass('show').hide().empty(); return; }
		$('#pd_payment_form').removeClass('show').hide().empty();
		$c.html('<div class="text-muted small text-center py-2"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</div>').addClass('show').show();
		$.ajax({type:'POST', url:"<?= site_url('salesform-api/after_sale_pricing_form') ?>", data:{lead_id:LEAD_ID}})
		.done(function(html){
			$c.html(html+'<div class="pfi-actions"><button type="button" class="btn btn-label-secondary pd-cancel-as">Cancel</button><button type="button" class="btn btn-primary pd-save-as"><i class="fas fa-check me-1"></i>Save</button></div>');
		}).fail(function(){ $c.html('<div class="alert alert-danger small mb-0">Failed to load form.</div>'); });
	});

	$(document).off('click.pdAsCancel').on('click.pdAsCancel', '.pd-cancel-as', function(){
		$('#pd_after_sale_form').removeClass('show').hide().empty();
	});

	$(document).off('click.pdAsSave').on('click.pdAsSave', '.pd-save-as', function(){
		var $b=$(this), $f=$('#pd_after_sale_form').find('form');
		if(!$f.length) return;
		$b.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
		$.ajax({type:'POST', url:$f.attr('action'), data:$f.serialize()})
		.done(function(r){
			if(typeof r==='string') try{r=JSON.parse(r);}catch(e){}
			if(r.error==='No'){
				$('#pd_after_sale_form').removeClass('show').hide().empty();
				SALES.cache['payment_detail']=null; SALES.loaded.delete('payment_detail'); loadSection('payment_detail');
			} else {
				if(r.errors){$f.find('.invalid-feedback').text('');$.each(r.errors,function(k,v){$f.find('[data-field="'+k+'"]').text(v);});}
				if(r.message) show_error_alert(r.message);
				$b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
			}
		}).fail(function(){ show_error_alert('Something went wrong.'); $b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save'); });
	});

	/* ── Inline Payment Form ── */
	$(document).off('click.pdPayment').on('click.pdPayment', '.payment_action_inline', function(e){
		e.preventDefault();
		var action=$(this).data('action')||'Add', id=$(this).data('id')||'';
		var $c=$('#pd_payment_form');
		// Toggle close if clicking same action again
		if((action==='Add'||action==='Refund') && $c.hasClass('show') && $c.data('formAction')===action && !$c.data('editId')){
			$c.removeClass('show').hide().empty().removeData('editId').removeData('formAction'); return;
		}
		$('#pd_after_sale_form').removeClass('show').hide().empty();
		$c.data('editId',id||'').data('formAction',action);
		$c.html('<div class="text-muted small text-center py-2"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</div>').addClass('show').show();
		$.ajax({type:'POST', url:"<?= site_url('salesform-api/payment_form') ?>", data:{action:action,lead_id:LEAD_ID,id:id}})
		.done(function(html){
			var isRefund = (action==='Refund');
			var saveLabel = isRefund ? '<i class="fas fa-undo me-1"></i>Process Refund' : '<i class="fas fa-check me-1"></i>Save';
			var saveClass = isRefund ? 'btn btn-danger pd-save-pay' : 'btn btn-primary pd-save-pay';
			$c.html(html+'<div class="pfi-actions"><button type="button" class="btn btn-label-secondary pd-cancel-pay">Cancel</button><button type="button" class="'+saveClass+'">'+saveLabel+'</button></div>');
		}).fail(function(){ $c.html('<div class="alert alert-danger small mb-0">Failed to load form.</div>'); });
	});

	$(document).off('click.pdPayCancel').on('click.pdPayCancel', '.pd-cancel-pay', function(){
		$('#pd_payment_form').removeClass('show').hide().empty().removeData('editId');
	});

	$(document).off('click.pdPaySave').on('click.pdPaySave', '.pd-save-pay', function(){
		var $b=$(this), $c=$('#pd_payment_form'), $f=$c.find('form');
		if(!$f.length) return;
		$b.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
		$.ajax({type:'POST', url:$f.attr('action'), data:new FormData($f[0]), processData:false, contentType:false})
		.done(function(r){
			if(typeof r==='string') try{r=JSON.parse(r);}catch(e){}
			if(r.error==='No'){
				$c.removeClass('show').hide().empty().removeData('editId');
				SALES.cache['payment_detail']=null; SALES.loaded.delete('payment_detail'); loadSection('payment_detail');
			} else {
				if(r.errors){$f.find('.invalid-feedback').text('');$.each(r.errors,function(k,v){$f.find('[data-field="'+k+'"]').text(v);});}
				if(r.message) show_error_alert(r.message);
				$b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
			}
		}).fail(function(){ show_error_alert('Something went wrong.'); $b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save'); });
	});

	/* ── Invoice History ── */
	$.getJSON('<?= site_url("invoice") ?>/'+LEAD_ID+'/history', function(r){
		if(r.error!=='No'||!r.invoices||!r.invoices.length) return;
		var h='<div class="ss-pricing" style="padding:10px 18px 12px">';
		h+='<div class="ss-pp-head" style="margin-bottom:4px;padding-bottom:4px"><span class="ss-pp-head-title" style="font-size:.7rem"><i class="fas fa-file-invoice-dollar"></i> Invoices Shared</span></div>';
		r.invoices.forEach(function(inv){
			var dt=inv.invoice_date?new Date(inv.invoice_date).toLocaleDateString('en-AU',{day:'2-digit',month:'short',year:'numeric'}):'';
			h+='<div class="ss-pr pd-pr" style="padding:5px 10px">';
			h+='<div class="ss-pi pd-ic-fin"><i class="fas fa-file-invoice"></i></div>';
			h+='<div class="ss-pt"><span class="pn">$'+(parseFloat(inv.total_amount||0).toFixed(2))+'</span><span class="sep">|</span>';
			h+='<span class="pm"><b>'+escHtml(inv.invoice_no||'')+'</b>';
			if(dt) h+=' &middot; '+dt;
			if(inv.sent_by_name) h+=' &middot; '+escHtml(inv.sent_by_name);
			h+='</span></div>';
			h+='<div class="ss-ps">';
			if(inv.invoice_file) h+='<a href="'+escHtml(inv.invoice_file)+'" target="_blank" class="pd-ev-link" title="Download"><i class="fas fa-download"></i></a>';
			h+='</div></div>';
		});
		h+='</div>';
		$('#invoiceHistory').html(h);
	});

})();
</script>
