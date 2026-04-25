<?php
$commissionAmount = (float)($arInfo['commission_amount'] ?? 0);
$salesRepName     = esc($arInfo['sales_rep'] ?? '-');
$payments         = $payments ?? [];
$summary          = $summary ?? ['commission' => $commissionAmount, 'ttl_paid' => 0, 'balance' => 0];
$balance          = (float)$summary['balance'];
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="salesrep_commission">
<div class="card border shadow-none">
	<div class="sf-section-header">
		<div class="sf-section-title">Sales Rep Commission (<?= $salesRepName ?>)</div>
		<div class="d-flex align-items-center gap-2">
			<button type="button" class="ss-pp-btn ss-pp-btn-edit" id="togglePayForm"><i class="fas fa-plus"></i> Pay</button>
		</div>
	</div>
	<div class="card-body p-0">

		<!-- Commission Amount Bar -->
		<div class="sc-amount-bar">
			<div class="sc-amount-group">
				<label>Commission</label>
				<div class="input-group input-group-sm" style="width:180px">
					<span class="input-group-text">$</span>
					<input type="text" name="commission_amount" value="<?= number_format($commissionAmount, 2, '.', '') ?>" class="form-control" id="commissionAmountInput" placeholder="0.00" style="font-weight:700">
					<button type="button" class="btn btn-primary" id="saveCommissionBtn"><i class="fas fa-save"></i></button>
				</div>
			</div>
			<div class="sc-summary-pills">
				<div class="sc-pill sc-pill-paid"><span class="sc-pill-label">Paid</span><span class="sc-pill-val">$ <?= number_format((float)$summary['ttl_paid'], 2) ?></span></div>
				<div class="sc-pill <?= $balance > 0 ? 'sc-pill-bal-due' : 'sc-pill-bal-ok' ?>"><span class="sc-pill-label">Balance</span><span class="sc-pill-val">$ <?= number_format(abs($balance), 2) ?></span></div>
			</div>
		</div>

		<!-- Pay Commission Inline Form (hidden by default) -->
		<div class="ss-pfi" id="payFormWrap" style="display:none">
			<div class="sc-pay-row">
				<div class="pd-pf-fld">
					<label>Amount <span class="text-danger">*</span></label>
					<input type="text" name="cp_amount" class="form-control form-control-sm" placeholder="0.00">
				</div>
				<div class="pd-pf-fld">
					<label>Method <span class="text-danger">*</span></label>
					<select name="cp_method" class="form-select form-select-sm">
						<option value="">Select</option>
						<option value="Cash">Cash</option>
						<option value="Cheque">Cheque</option>
						<option value="Credit Card">Credit Card</option>
						<option value="EFT" selected>EFT</option>
						<option value="STC offset">STC offset</option>
					</select>
				</div>
				<div class="pd-pf-fld">
					<label>Date <span class="text-danger">*</span></label>
					<input type="text" name="cp_date" class="form-control form-control-sm js-cp-date" value="<?= date('d-M-Y') ?>">
				</div>
			</div>
			<input type="hidden" name="cp_action" value="Add">
			<input type="hidden" name="cp_id" value="">
			<div class="pfi-actions">
				<button type="button" class="btn btn-label-secondary" id="cancelPaymentBtn">Cancel</button>
				<button type="button" class="btn btn-primary" id="savePaymentBtn"><i class="fas fa-check me-1"></i>Save Payment</button>
			</div>
		</div>

		<!-- Payment Records -->
		<?php if (!empty($payments)): ?>
		<div class="sc-records">
			<?php $sno = 1; foreach ($payments as $p):
				$methodIcons = ['Cash'=>'fa-money-bill-wave','Cheque'=>'fa-money-check','Credit Card'=>'fa-credit-card','EFT'=>'fa-university','STC offset'=>'fa-solar-panel'];
				$mIcon = $methodIcons[$p['paid_method'] ?? ''] ?? 'fa-dollar-sign';
			?>
			<div class="sc-record">
				<div class="sc-rec-icon"><i class="fas <?= $mIcon ?>"></i></div>
				<div class="sc-rec-body">
					<div class="sc-rec-amount">$ <?= number_format((float)$p['paid_amount'], 2) ?></div>
					<div class="sc-rec-meta">
						<span><?= esc($p['paid_method'] ?? '-') ?></span>
						<span class="sc-dot"></span>
						<span><?= !empty($p['paid_date']) ? date_display($p['paid_date']) : '-' ?></span>
						<span class="sc-dot"></span>
						<span><?= esc($p['added_by_name'] ?? '-') ?></span>
					</div>
				</div>
				<div class="sc-rec-actions">
					<button class="sc-rec-btn edit-payment" data-id="<?= (int)$p['id'] ?>" title="Edit"><i class="fas fa-pen"></i></button>
					<button class="sc-rec-btn sc-rec-btn-del delete-payment" data-id="<?= (int)$p['id'] ?>" title="Delete"><i class="fas fa-trash"></i></button>
				</div>
			</div>
			<?php $sno++; endforeach; ?>
		</div>
		<?php else: ?>
		<div class="sc-empty">
			<i class="fas fa-receipt"></i>
			<span>No commission payments recorded</span>
		</div>
		<?php endif; ?>

	</div>
</div>
</div>
</div>

<style>
/* ── Section Header ── */
#salesrep_commission .sf-section-header{padding:8px 16px;background:var(--bs-card-bg,#fff);border-bottom:1px solid var(--bs-border-color,#e5e7eb);display:flex;align-items:center;justify-content:space-between}
#salesrep_commission .sf-section-title{font-size:.84rem;font-weight:700;color:var(--bs-heading-color,#0f172a)}

/* ── Amount Bar ── */
.sc-amount-bar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:10px 16px;border-bottom:1px solid var(--bs-border-color,#f0f1f3);background:var(--bs-gray-50,#fafbfc)}
.sc-amount-group{display:flex;align-items:center;gap:8px}
.sc-amount-group label{font-size:.68rem;font-weight:600;color:var(--bs-secondary-color,#667085);text-transform:uppercase;letter-spacing:.3px;margin:0;white-space:nowrap}
/* amount input uses Bootstrap input-group */
.sc-summary-pills{display:flex;gap:6px}
.sc-pill{display:flex;flex-direction:column;align-items:center;padding:4px 14px;border-radius:8px;min-width:80px}
.sc-pill-label{font-size:.58rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;opacity:.7}
.sc-pill-val{font-size:.82rem;font-weight:800}
.sc-pill-paid{background:#f0fdf4;color:#16a34a}
.sc-pill-bal-due{background:#fef2f2;color:#dc2626}
.sc-pill-bal-ok{background:#f0fdf4;color:#16a34a}

/* ── Inline Pay Form ── */
.sc-pay-row{display:flex;gap:10px;flex-wrap:wrap;padding:0 0 8px}
.sc-pay-row .pd-pf-fld{flex:1;min-width:120px}
.sc-pay-row .pd-pf-fld label{display:block;font-size:.64rem;font-weight:600;color:var(--bs-secondary-color,#6b7280);text-transform:uppercase;letter-spacing:.3px;margin-bottom:3px}
.sc-pay-row .pd-pf-fld input,.sc-pay-row .pd-pf-fld select{font-size:.78rem;border-radius:6px;border:1px solid var(--bs-border-color,#d4d8e1);padding:5px 8px}

/* ── Payment Records ── */
.sc-records{padding:0}
.sc-record{display:flex;align-items:center;gap:10px;padding:8px 16px;border-bottom:1px solid var(--bs-border-color,#f0f1f3);transition:background .12s}
.sc-record:hover{background:rgba(var(--bs-primary-rgb,105,108,255),.02)}
.sc-record:last-child{border-bottom:none}
.sc-rec-icon{width:30px;height:30px;border-radius:8px;background:var(--bs-gray-50,#f8fafc);border:1px solid var(--bs-border-color,#e5e7eb);display:flex;align-items:center;justify-content:center;font-size:.62rem;color:var(--bs-secondary-color,#667085);flex-shrink:0}
.sc-rec-body{flex:1;min-width:0}
.sc-rec-amount{font-size:.82rem;font-weight:700;color:var(--bs-heading-color,#0f172a)}
.sc-rec-meta{display:flex;align-items:center;gap:5px;font-size:.66rem;color:var(--bs-secondary-color,#94a3b8);flex-wrap:wrap}
.sc-dot{width:3px;height:3px;border-radius:50%;background:var(--bs-border-color,#cbd5e1)}
.sc-rec-actions{display:flex;gap:3px;flex-shrink:0}
.sc-rec-btn{width:24px;height:24px;border-radius:5px;border:1px solid transparent;display:flex;align-items:center;justify-content:center;font-size:.58rem;cursor:pointer;background:none;color:var(--bs-primary,#696cff);opacity:.4;transition:all .12s;padding:0}
.sc-rec-btn:hover{opacity:1;background:rgba(var(--bs-primary-rgb,105,108,255),.06);border-color:rgba(var(--bs-primary-rgb,105,108,255),.15)}
.sc-rec-btn-del{color:#ef4444}
.sc-rec-btn-del:hover{background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.15)}

/* ── Empty State ── */
.sc-empty{display:flex;align-items:center;justify-content:center;gap:8px;padding:20px 16px;color:var(--bs-secondary-color,#94a3b8);font-size:.76rem}
.sc-empty i{font-size:1rem;opacity:.25}

/* ── Reuse supplier/installer inline form styles ── */
#salesrep_commission .ss-pfi{padding:12px 16px;border-bottom:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-gray-50,#fafbfc)}
#salesrep_commission .pfi-actions{display:flex;gap:6px;justify-content:flex-end;padding-top:8px}
#salesrep_commission .pfi-actions .btn{font-size:.72rem;padding:4px 14px;border-radius:6px}
#salesrep_commission .ss-pp-btn{font-size:.64rem;font-weight:600;padding:3px 10px;border-radius:6px;border:1px solid var(--bs-border-color,#d4d8e1);background:var(--bs-card-bg,#fff);color:var(--bs-heading-color,#344054);cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:4px}
#salesrep_commission .ss-pp-btn:hover{border-color:var(--bs-primary,#696cff);color:var(--bs-primary,#696cff);background:rgba(var(--bs-primary-rgb,105,108,255),.04)}

/* ── Responsive ── */
@media(max-width:575.98px){
	.sc-amount-bar{flex-direction:column;align-items:stretch}
	.sc-summary-pills{justify-content:center}
	.sc-pay-row{flex-direction:column}
	.sc-pay-row .pd-pf-fld{min-width:100%}
	.sc-rec-meta{font-size:.6rem}
}
</style>

<script>
(function(){
	var $s = $('#salesrep_commission');
	var LEAD_ID = $s.closest('[data-lead-id]').data('lead-id') || <?= (int)($arInfo['lead_id'] ?? 0) ?>;

	function reload(){
		if(typeof SALES!=='undefined'&&typeof loadSection==='function'){SALES.cache['salesrep_commission']=null;SALES.loaded.delete('salesrep_commission');loadSection('salesrep_commission');}
	}

	/* Toggle pay form */
	$s.find('#togglePayForm').on('click',function(){
		var $c=$s.find('#payFormWrap');
		if($c.is(':visible')){
			$c.hide();
		}else{
			$c.show();
			$s.find('[name="cp_action"]').val('Add');
			$s.find('[name="cp_id"]').val('');
			$s.find('[name="cp_amount"]').val('');
			$s.find('[name="cp_method"]').val('EFT');
			$s.find('.js-cp-date').each(function(){
				if(!this._flatpickr) flatpickr(this,{dateFormat:'d-M-Y',allowInput:true,defaultDate:new Date()});
				else this._flatpickr.setDate(new Date());
			});
		}
	});
	$s.find('#cancelPaymentBtn').on('click',function(){$s.find('#payFormWrap').hide();});

	/* Save commission amount */
	$s.find('#saveCommissionBtn').on('click',function(){
		var $btn=$(this).prop('disabled',true);
		appAjax({url:'<?=site_url("salesform-api/save_commission")?>',data:{lead_id:LEAD_ID,commission_amount:$s.find('#commissionAmountInput').val()},
			onSuccess:function(r){$btn.prop('disabled',false);if(r.error==='No'){show_success_alert(r.message);reload();}else show_error_alert(r.message);}
		});
	});

	/* Save payment */
	$s.find('#savePaymentBtn').on('click',function(){
		var $btn=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
		appAjax({url:'<?=site_url("salesform-api/save_commission_payment")?>',
			data:{lead_id:LEAD_ID,paid_amount:$s.find('[name="cp_amount"]').val(),paid_method:$s.find('[name="cp_method"]').val(),paid_date:$s.find('[name="cp_date"]').val(),action:$s.find('[name="cp_action"]').val(),id:$s.find('[name="cp_id"]').val()},
			onSuccess:function(r){$btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save Payment');if(r.error==='No'){show_success_alert(r.message);reload();}else show_error_alert(r.message);}
		});
	});

	/* Edit payment */
	$s.on('click','.edit-payment',function(e){
		e.preventDefault();
		e.stopPropagation();
		var id=$(this).data('id');
		appAjax({url:'<?=site_url("salesform-api/get_commission_payment")?>',data:{id:id},
			onSuccess:function(r){
				if(r.error!=='No') return;
				$s.find('#payFormWrap').show();
				$s.find('[name="cp_action"]').val('Edit');
				$s.find('[name="cp_id"]').val(r.id);
				$s.find('[name="cp_amount"]').val(r.paid_amount);
				$s.find('[name="cp_method"]').val(r.paid_method);
				var el=$s.find('.js-cp-date')[0];
				if(el){
					if(!el._flatpickr) flatpickr(el,{dateFormat:'d-M-Y',allowInput:true});
					if(el._flatpickr) el._flatpickr.setDate(r.paid_date,true);
				}
			}
		});
	});

	/* Delete payment */
	$s.on('click','.delete-payment',function(e){
		e.preventDefault();
		e.stopPropagation();
		var id=$(this).data('id');
		$.confirm({title:'Delete Payment',content:'Remove this commission payment?',type:'red',columnClass:'col-md-4 col-lg-3',
			buttons:{confirm:{text:'<i class="fas fa-trash me-1"></i>Delete',btnClass:'btn-danger',action:function(){
				appAjax({url:'<?=site_url("salesform-api/delete_commission_payment")?>',data:{id:id},onSuccess:function(r){if(r.error==='No'){show_success_alert(r.message);reload();}else show_error_alert(r.message);}});
			}},cancel:{text:'Cancel'}}
		});
	});

	/* Read-only lock */
	if($s.closest('.sf-section').data('can-edit')!='1'){$s.find('input,select').prop('disabled',true);$s.find('#saveCommissionBtn,#togglePayForm,.edit-payment,.delete-payment').hide();}
})();
</script>

