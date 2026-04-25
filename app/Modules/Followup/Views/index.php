<style>
/* ── Follow-up View ── */
.fu-wrap{max-width:100%;margin:0;padding:0}

/* Header card */
.fu-head{border-radius:10px;border:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-body-bg,#fff)}
.fu-head .card-body{padding:14px 16px}
.fu-name{font-size:1rem;font-weight:700;color:var(--bs-heading-color,#1a2332)}
.fu-meta{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:4px}
.fu-meta .badge{font-size:.68rem;font-weight:600}
.fu-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.fu-actions .btn{font-size:.74rem;padding:4px 12px;font-weight:600;border-radius:7px}
.fu-addr{font-size:.74rem;color:var(--bs-secondary-color,#667085);margin-top:6px}
@media(min-width:992px){.fu-head{position:sticky;top:0;z-index:6}}

/* Summary chips */
.fu-summary{border-radius:10px;border:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-body-bg,#fff)}
.fu-summary .card-body{padding:14px 16px}
.fu-summary-head{display:flex;justify-content:space-between;align-items:center;gap:8px}
.fu-summary-title{font-size:.82rem;font-weight:700;color:var(--bs-heading-color,#1a2332)}
.fu-details-btn{font-size:.7rem;padding:3px 10px;border-radius:6px;font-weight:600}
.fu-chipgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px}
.fu-chip{border:1px solid var(--bs-border-color,#f0f1f3);border-radius:8px;padding:8px 10px;background:var(--bs-tertiary-bg,#f9fafb);display:flex;gap:8px;align-items:flex-start}
.fu-chip i{font-size:.9rem;color:var(--bs-primary,#696cff);margin-top:1px;flex-shrink:0}
.fu-chip .t{font-size:.62rem;color:var(--bs-secondary-color,#667085);text-transform:uppercase;letter-spacing:.3px;font-weight:600}
.fu-chip .v{font-size:.76rem;font-weight:700;color:var(--bs-heading-color,#1a2332);line-height:1.2;word-break:break-word}
.fu-last-int{font-size:.72rem;color:var(--bs-secondary-color,#667085);margin-top:4px}

/* Key-value details */
.fu-divider{height:1px;background:var(--bs-border-color,rgba(0,0,0,.06));margin:10px 0}
.kv{display:grid;grid-template-columns:110px 1fr;gap:4px 10px;font-size:.76rem}
.kv .k{color:var(--bs-secondary-color,#667085);font-weight:500}
.kv .v{font-weight:600;word-break:break-word;color:var(--bs-body-color,#1f2937)}

/* Timeline */
.fu-tl-head{font-size:.7rem;font-weight:700;color:var(--bs-secondary-color,#667085);text-transform:uppercase;letter-spacing:.4px;margin-bottom:8px}
.fu-tl-item{border:1px solid var(--bs-border-color,#f0f1f3);border-radius:8px;padding:10px 12px;margin-bottom:6px;background:var(--bs-body-bg,#fff);transition:border-color .1s}
.fu-tl-item:hover{border-color:var(--bs-border-color,#d4d8e1)}
.fu-tl-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.fu-tl-remarks{font-size:.8rem;font-weight:600;color:var(--bs-heading-color,#1a2332);line-height:1.4}
.fu-tl-badges{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}
.fu-tl-badges .badge{font-size:.64rem;font-weight:600;padding:2px 7px;border-radius:5px}
.fu-tl-status{font-size:.64rem;font-weight:700;padding:3px 8px;border-radius:5px;white-space:nowrap;flex-shrink:0}
.fu-st-open{background:rgba(var(--bs-primary-rgb),.1);color:var(--bs-primary)}
.fu-st-followup{background:rgba(245,158,11,.1);color:#d97706}
.fu-st-appt{background:rgba(6,182,212,.1);color:#0891b2}
.fu-st-close{background:rgba(16,185,129,.1);color:#059669}
.fu-tl-empty{text-align:center;padding:20px;color:var(--bs-secondary-color,#9ca3af);font-size:.8rem}
.fu-tl-empty i{font-size:1.2rem;display:block;margin-bottom:4px;opacity:.3}

/* Add interaction form */
.fu-form{border-radius:10px;border:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-body-bg,#fff)}
.fu-form .card-body{padding:14px 16px}
.fu-form-title{font-size:.82rem;font-weight:700;color:var(--bs-heading-color,#1a2332)}
.fu-form .form-label{font-size:.72rem;font-weight:600;color:var(--bs-heading-color,#1a2332);margin-bottom:3px}
.fu-form .form-control,.fu-form .form-select{font-size:.78rem;padding:5px 10px;border-radius:6px;border:1px solid var(--bs-border-color,#d4d8e1)}
.fu-form .form-control:focus,.fu-form .form-select:focus{border-color:var(--bs-primary);box-shadow:0 0 0 2px rgba(var(--bs-primary-rgb),.08)}
.fu-form .btn-group .btn{font-size:.74rem;padding:5px 0;font-weight:600}
.fu-form .btn-group .btn-check:checked+.btn-outline-secondary{background:var(--bs-primary,#696cff);border-color:var(--bs-primary,#696cff);color:#fff}
.fu-form .btn{border-radius:8px}
.fu-rule-hint{font-size:.64rem;font-weight:600}

/* Responsive */
@media(max-width:576px){
  .fu-chipgrid{grid-template-columns:repeat(2,1fr)}
  .fu-chip{padding:6px 8px}
  .fu-chip .v{font-size:.72rem}
  .kv{grid-template-columns:90px 1fr}
  .fu-tl-top{flex-direction:column;gap:4px}
  .fu-tl-status{align-self:flex-start}
  .fu-actions .btn span.fu-hide-xs{display:none}
}

/* Dark mode */
[data-bs-theme=dark] .fu-chip{background:var(--bs-tertiary-bg,#383352);border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .fu-tl-item{background:var(--bs-body-bg,#25213a);border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .fu-tl-item:hover{border-color:var(--bs-border-color,#5a5680)}
[data-bs-theme=dark] .fu-form .btn-group .btn{border-color:var(--bs-border-color,#4a4666);color:var(--bs-secondary-color,#a09dba)}
</style>

<?php
$leadId   = (int)($lead_id ?? 0);
$name     = trim((string)($arLead['customer_name'] ?? 'Customer'));
$phone    = trim((string)($arLead['phone_no'] ?? ''));
$mobile   = trim((string)($arLead['mobile_no'] ?? ''));
$email    = trim((string)($arLead['email'] ?? ''));
$addr     = trim((string)($arLead['customer_address'] ?? ''));
$vendor   = trim((string)($arLead['vendor'] ?? ''));
$agent    = trim((string)($arLead['agent'] ?? ''));
$salesRep = trim((string)($arLead['sales_rep'] ?? ''));
$source   = trim((string)($arLead['lead_source'] ?? ''));
$subSrc   = trim((string)($arLead['lead_sub_source'] ?? ''));
$cat      = trim((string)($arLead['lead_cat'] ?? ''));
$created  = !empty($arLead['create_date']) ? date_display($arLead['create_date']) : '';
$interAt  = !empty($arLead['interaction_date_time']) ? datetime_display($arLead['interaction_date_time']) : '';
$dialNo   = $mobile ?: $phone;
?>
<div class="fu-wrap">
<!-- Customer Header -->
<div class="fu-head card mb-2">
	<div class="card-body">
		<div class="d-flex justify-content-between align-items-start gap-2">
			<div>
				<div class="fu-name"><?= esc($name) ?></div>
				<div class="fu-meta">
					<span class="badge bg-label-primary">#<?= $leadId ?></span>
					<?php if($created): ?>
					<span class="badge bg-label-secondary"><i class="fas fa-calendar-alt me-1"></i><?= esc($created) ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="fu-actions">
			<?php if($dialNo): ?>
			<a class="btn btn-sm btn-outline-success" href="tel:<?= esc($dialNo) ?>">
				<i class="fas fa-phone me-1"></i><span class="fu-hide-xs"><?= esc($dialNo) ?></span><span class="d-none d-sm-none">Call</span>
			</a>
			<?php endif; ?>
			<?php if($email): ?>
			<a class="btn btn-sm btn-outline-secondary" href="mailto:<?= esc($email) ?>">
				<i class="fas fa-envelope me-1"></i><span class="fu-hide-xs"><?= esc($email) ?></span>
			</a>
			<?php endif; ?>
			<?php if($addr): ?>
			<button type="button" class="btn btn-sm btn-outline-primary" id="fuCopyAddrBtn" data-addr="<?= esc($addr) ?>">
				<i class="fas fa-map-marker-alt me-1"></i><span class="fu-hide-xs">Copy Address</span>
			</button>
			<?php endif; ?>
		</div>
		<?php if($addr): ?>
		<div class="fu-addr"><i class="fas fa-map-pin me-1"></i><?= esc($addr) ?></div>
		<?php endif; ?>
	</div>
</div>

<!-- Customer Summary -->
<div class="fu-summary card mb-2">
	<div class="card-body">
		<div class="fu-summary-head">
			<div class="fu-summary-title">Customer Summary</div>
			<button class="btn btn-sm btn-outline-primary fu-details-btn" type="button" id="fuToggleDetails" data-bs-target="#fuFullDetails">
				<i class="fas fa-eye me-1"></i><span class="fu-toggle-text">More</span>
			</button>
		</div>
		<?php if($interAt): ?>
		<div class="fu-last-int"><i class="fas fa-clock me-1"></i>Last interaction: <?= esc($interAt) ?></div>
		<?php endif; ?>
		<div class="fu-chipgrid">
			<div class="fu-chip"><i class="fas fa-store"></i><div><div class="t">Vendor</div><div class="v"><?= esc($vendor ?: '—') ?></div></div></div>
			<div class="fu-chip"><i class="fas fa-user-tie"></i><div><div class="t">Agent</div><div class="v"><?= esc($agent ?: '—') ?></div></div></div>
			<div class="fu-chip"><i class="fas fa-bullhorn"></i><div><div class="t">Source</div><div class="v"><?= esc($source ?: '—') ?></div></div></div>
			<div class="fu-chip"><i class="fas fa-user-tag"></i><div><div class="t">Sales Rep</div><div class="v"><?= esc($salesRep ?: '—') ?></div></div></div>
			<div class="fu-chip"><i class="fas fa-tag"></i><div><div class="t">Category</div><div class="v"><?= esc($cat ?: '—') ?></div></div></div>
			<div class="fu-chip"><i class="fas fa-sitemap"></i><div><div class="t">Sub Source</div><div class="v"><?= esc($subSrc ?: '—') ?></div></div></div>
		</div>
		<div class="collapse mt-2" id="fuFullDetails">
			<div class="fu-divider"></div>
			<div class="kv">
				<div class="k">Lead ID</div><div class="v"><?= $leadId ?></div>
				<div class="k">Customer</div><div class="v"><?= esc($name ?: '-') ?></div>
				<div class="k">Phone</div><div class="v"><?= esc($phone ?: '-') ?></div>
				<div class="k">Mobile</div><div class="v"><?= esc($mobile ?: '-') ?></div>
				<div class="k">Email</div><div class="v"><?= esc($email ?: '-') ?></div>
				<div class="k">Address</div><div class="v"><?= esc($addr ?: '-') ?></div>
				<div class="k">Created</div><div class="v"><?= esc($created ?: '-') ?></div>
				<div class="k">Interaction</div><div class="v"><?= esc($interAt ?: '-') ?></div>
				<div class="k">Vendor</div><div class="v"><?= esc($vendor ?: '-') ?></div>
				<div class="k">Agent</div><div class="v"><?= esc($agent ?: '-') ?></div>
				<div class="k">Sales Rep</div><div class="v"><?= esc($salesRep ?: '-') ?></div>
				<div class="k">Source</div><div class="v"><?= esc($source ?: '-') ?></div>
				<div class="k">Sub Source</div><div class="v"><?= esc($subSrc ?: '-') ?></div>
				<div class="k">Category</div><div class="v"><?= esc($cat ?: '-') ?></div>
			</div>
		</div>
	</div>
</div>

<!-- Follow-up Timeline -->
<div class="fu-tl-head">Follow-up History</div>
<div class="fu-timeline" id="fuTimeline">
	<?php if (empty($arHistory) || !is_array($arHistory)): ?>
	<div class="fu-tl-empty"><i class="fas fa-comment-slash"></i>No follow-ups yet</div>
	<?php else: ?>
	<?php foreach ($arHistory as $row):
		$st = trim((string)($row['follow_status'] ?? 'Open'));
		$mapOld = ['Appt Booked'=>'Appointment','Appt booked'=>'Appointment','Appt'=>'Appointment','Closed'=>'Close','closed'=>'Close','Followup'=>'Follow up','Follow Up'=>'Follow up'];
		if (isset($mapOld[$st])) $st = $mapOld[$st];
		$stLower = strtolower($st);
		$stCls = match($stLower){ 'close'=>'fu-st-close', 'appointment'=>'fu-st-appt', 'follow up'=>'fu-st-followup', default=>'fu-st-open' };
		$remarks = trim((string)($row['remarks'] ?? ''));
		$addedOn = !empty($row['added_on']) ? datetime_display($row['added_on']) : '-';
		$met = trim((string)($row['met_status'] ?? 'No'));
		$interactionDT = datetime_display($row['interaction_at']);
		$naDate = trim((string)($row['next_action_date'] ?? ''));
		$naTime = trim((string)($row['next_action_time'] ?? ''));
		$nextDT = datetime_display($naDate . ' ' . $naTime);
		$output = trim((string)($row['output'] ?? ''));
		$reason = trim((string)($row['reason'] ?? ''));
	?>
	<div class="fu-tl-item">
		<div class="fu-tl-top">
			<div class="fu-tl-remarks"><?= esc($remarks ?: '—') ?></div>
			<span class="fu-tl-status <?= $stCls ?>"><?= esc($st) ?></span>
		</div>
		<div class="fu-tl-badges">
			<span class="badge bg-label-secondary"><i class="fas fa-handshake me-1"></i>Met: <?= esc($met ?: 'No') ?></span>
			<?php if($interactionDT): ?>
			<span class="badge bg-label-secondary"><i class="fas fa-comments me-1"></i><?= esc($interactionDT) ?></span>
			<?php endif; ?>
			<?php if($stLower !== 'close' && $nextDT): ?>
			<span class="badge bg-label-primary"><i class="fas fa-calendar-check me-1"></i>Next: <?= esc($nextDT) ?></span>
			<?php endif; ?>
			<?php if($stLower === 'close'): ?>
			<?php $outputLabel = trim((string)($row['output_label'] ?? $output)); ?>
			<?php $reasonLabel = trim((string)($row['reason_label'] ?? $reason)); ?>
			<?php if($outputLabel !== ''): ?><span class="badge bg-label-<?= $outputLabel === 'Qualified' ? 'success' : 'secondary' ?>">Output: <?= esc($outputLabel) ?></span><?php endif; ?>
			<?php if($reasonLabel !== ''): ?><span class="badge bg-label-warning">Reason: <?= esc($reasonLabel) ?></span><?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
	<?php endforeach; ?>
	<?php endif; ?>
</div>

<!-- Add Interaction Form -->
<?php if($arLead['feedback'] != "Close"): ?>
<div class="card fu-form mt-2 mb-3">
	<div class="card-body">
		<div class="d-flex justify-content-between align-items-center mb-2">
			<div class="fu-form-title"><i class="fas fa-plus-circle me-1" style="color:var(--bs-primary)"></i>Add Interaction</div>
			<span class="badge bg-label-secondary fu-rule-hint" id="fuRuleHint">Remarks required</span>
		</div>
		<?= form_open('followup/save', 'id="offcanvas_form"') ?>
		<?= csrf_field() ?>
		<input type="hidden" name="lead_id" value="<?= $leadId ?>">
		<div class="row g-2">
			<div class="col-12 col-md-6">
				<label class="form-label">Status <span class="text-danger">*</span></label>
				<select name="follow_status" id="follow_status" class="form-select">
					<option value="Appointment">Appointment booked/Rescheduled</option>
					<option value="Follow up">To be followed up on</option>
					<option value="Close">Close</option>
				</select>
				<div class="invalid-feedback d-block" data-field="follow_status"></div>
			</div>
			<div class="col-12 col-md-6">
				<label class="form-label">Meeting happened?</label>
				<div class="btn-group w-100" role="group">
					<input type="radio" class="btn-check" name="met_status" id="met_no" value="No" checked>
					<label class="btn btn-outline-secondary" for="met_no">No</label>
					<input type="radio" class="btn-check" name="met_status" id="met_yes" value="Yes">
					<label class="btn btn-outline-secondary" for="met_yes">Yes</label>
				</div>
				<div class="invalid-feedback d-block" data-field="met_status"></div>
			</div>
		</div>
		<div class="row g-2 mt-1 d-none" id="block_next">
			<div class="col-6">
				<label class="form-label">Next date <span class="text-danger">*</span></label>
				<input type="text" name="next_action_date" class="form-control js-date" placeholder="Date">
				<div class="invalid-feedback d-block" data-field="next_action_date"></div>
			</div>
			<div class="col-6">
				<label class="form-label">Next time <span class="text-danger">*</span></label>
				<input type="text" name="next_action_time" class="form-control js-time" placeholder="Time">
				<div class="invalid-feedback d-block" data-field="next_action_time"></div>
			</div>
		</div>
		<div class="row g-2 mt-1 d-none" id="block_close">
			<div class="col-12 col-md-6">
				<label class="form-label">Output <span class="text-danger">*</span></label>
				<select name="output" class="form-select">
					<option value="">Select output...</option>
					<option value="1">Qualified</option>
					<option value="2">Not Qualified</option>
				</select>
				<div class="invalid-feedback d-block" data-field="output"></div>
			</div>
			<div class="col-12 col-md-6">
				<label class="form-label">Reason <span class="text-danger">*</span></label>
				<select name="reason" class="form-select">
					<option value="">Select reason...</option>
					<option value="Price">Price</option>
					<option value="No Response">No Response</option>
					<option value="Wrong Number">Wrong Number</option>
				</select>
				<div class="invalid-feedback d-block" data-field="reason"></div>
			</div>
		</div>
		<div class="mt-1">
			<div class="d-flex justify-content-between align-items-center mb-1">
				<label class="form-label mb-0">Remarks <span class="text-danger">*</span></label>
				<select class="form-select form-select-sm" id="template_id" style="width:auto;max-width:220px;font-size:.72rem">
					<option value="">Template...</option>
				</select>
			</div>
			<textarea name="remarks" rows="3" class="form-control" placeholder="What happened? Next step?"></textarea>
			<div class="invalid-feedback d-block" data-field="remarks"></div>
		</div>
		<?= form_close() ?>
	</div>
</div>
<?php endif; ?>
</div>

<?= $phptojs ?>
<script>
(function(){
	let FU_TEMPLATES = [];
	async function loadTemplates(){
		const res = await fetch("<?= site_url('followup/templates'); ?>").then(r=>r.json());
		if(!res.ok) return;
		FU_TEMPLATES = (res.rows||[]).filter(x=>parseInt(x.is_active)==1);
		const sel = document.querySelector('#template_id');
		if(!sel) return;
		sel.innerHTML = '<option value="">Template...</option>' + FU_TEMPLATES.map(t =>
			'<option value="'+t.id+'">'+t.title+'</option>'
		).join('');
	}
	loadTemplates();

	document.addEventListener('change', (e)=>{
		if(e.target.id !== 'template_id') return;
		const t = FU_TEMPLATES.find(x=>String(x.id)===String(e.target.value));
		if(!t) return;
		document.querySelector('[name="remarks"]').value = t.body || '';
		document.querySelector('[name="follow_status"]').value = t.default_status || 'Follow up';
	});

	document.addEventListener('click', function(e){
		const btn = e.target.closest('#fuToggleDetails');
		if (!btn) return;
		const el = document.querySelector(btn.getAttribute('data-bs-target') || '#fuFullDetails');
		if (!el) return;
		bootstrap.Collapse.getOrCreateInstance(el, {toggle:false})[el.classList.contains('show')?'hide':'show']();
	});

	function setBtnState(isOpen){
		const btn = document.getElementById('fuToggleDetails');
		if (!btn) return;
		const icon = btn.querySelector('i');
		const text = btn.querySelector('.fu-toggle-text');
		if (isOpen){ if(icon) icon.className='fas fa-eye-slash me-1'; if(text) text.textContent='Less'; }
		else { if(icon) icon.className='fas fa-eye me-1'; if(text) text.textContent='More'; }
	}
	document.addEventListener('shown.bs.collapse', function(e){ if(e.target.id==='fuFullDetails') setBtnState(true); });
	document.addEventListener('hidden.bs.collapse', function(e){ if(e.target.id==='fuFullDetails') setBtnState(false); });
})();
</script>
<script>
$(document).on('click', '#fuCopyAddrBtn', async function(){
	const addr = $(this).data('addr') || '';
	if (!addr) return;
	try{
		await navigator.clipboard.writeText(addr);
		const $btn = $(this), old = $btn.html();
		$btn.html('<i class="fas fa-check me-1"></i>Copied');
		setTimeout(()=> $btn.html(old), 1200);
	}catch(e){ alert(addr); }
});

$(document).on('change', '[name="output"]', function(){
	const $reason = $('[name="reason"]'), output = $(this).val();
	let opt = '<option value="">Select from list</option>';
	$reason.prop('disabled', true).html(opt);
	if (!output || !arReasons || !arReasons[output]) return;
	opt = '<option value="">Select from list</option>';
	$.each(arReasons[output], function(_, value){
		opt += '<option value="'+value.id+'">'+value.reason+'</option>';
	});
	$reason.html(opt).prop('disabled', false).trigger('change');
});

function applyFollowRules(){
	const st = ($('#follow_status').val()||'').toLowerCase().trim();
	$('#block_next').toggleClass('d-none', st==='close');
	$('#block_close').toggleClass('d-none', st!=='close');
}
$(document).on('change', '#follow_status', applyFollowRules);
applyFollowRules();
</script>
