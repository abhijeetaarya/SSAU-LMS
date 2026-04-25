<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="pre_approval">
<div class="card border shadow-sm">
	<div class="sf-section-header">
		<div class="sf-section-title">Pre-Approval</div>
	</div>
	<div class="card-body sf-fields">
		<div class="sf-row-4">
			<div class="sf-field">
				<label>Is applied? <span class="text-danger">*</span></label>
				<select name="pre_approval_applied" id="pre_applied_select" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<option value="Yes" <?= (!empty($arInfo) && $arInfo['pre_approval_applied'] == 'Yes') ? 'selected' : '' ?>>Yes</option>
					<option value="No" <?= (!empty($arInfo) && $arInfo['pre_approval_applied'] == 'No') ? 'selected' : '' ?>>No</option>
				</select>
				<div class="invalid-feedback d-block" data-field="pre_approval_applied"></div>
			</div>
			<div class="sf-field pre-approval-dependent">
				<label>Pre-approval No.</label>
				<input type="text" name="pre_approval_no" id="pre_approval_no" value="<?= esc($arInfo['pre_approval_no'] ?? '') ?>" class="form-control form-control-sm">
				<div class="invalid-feedback d-block" data-field="pre_approval_no"></div>
			</div>
			<div class="sf-field pre-approval-dependent">
				<label>Applied date</label>
				<input type="text" name="pre_approval_apply_date" id="pre_approval_apply_date" value="<?= esc($arInfo['pre_approval_apply_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
				<div class="invalid-feedback d-block" data-field="pre_approval_apply_date"></div>
			</div>
			<div class="sf-field pre-approval-dependent">
				<label>Valid upto</label>
				<input type="text" name="pre_approval_expiry_date" id="pre_approval_expiry_date" value="<?= esc($arInfo['pre_approval_expiry_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off" readonly>
				<div class="invalid-feedback d-block" data-field="pre_approval_expiry_date"></div>
			</div>
		</div>
		<div class="sf-row-4">
			<div class="sf-field pre-approval-dependent">
				<label>Approved size</label>
				<input type="text" name="pre_approval_approved_size" id="pre_approval_approved_size" value="<?= esc($arInfo['pre_approval_approved_size'] ?? '') ?>" class="form-control form-control-sm">
				<div class="invalid-feedback d-block" data-field="pre_approval_approved_size"></div>
			</div>
			<div class="sf-field pre-approval-dependent">
				<label>Export limit</label>
				<select name="pre_approval_export_limit" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<option value="Yes" <?= (!empty($arInfo) && $arInfo['pre_approval_export_limit'] == 'Yes') ? 'selected' : '' ?>>Yes</option>
					<option value="No" <?= (!empty($arInfo) && $arInfo['pre_approval_export_limit'] == 'No') ? 'selected' : '' ?>>No</option>
				</select>
				<div class="invalid-feedback d-block" data-field="pre_approval_export_limit"></div>
			</div>
			<div class="sf-field pre-approval-dependent">
				<label>Applied by</label>
				<select name="pre_approval_applied_by" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<?php foreach($arOfficeUsers ?? [] as $user): ?>
					<option value="<?= $user['id'] ?>" <?= (!empty($arInfo) && $arInfo['pre_approval_applied_by'] == $user['id']) ? 'selected' : '' ?>><?= esc($user['name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="pre_approval_applied_by"></div>
			</div>
		</div>
	</div>
</div>
</div>
</div>
<script>
(function(){
	var wrap = document.getElementById('pre_approval');
	var sel  = document.getElementById('pre_applied_select');
	var appliedEl = document.getElementById('pre_approval_apply_date');
	var expiryEl  = document.getElementById('pre_approval_expiry_date');
	var isAutoSync = false, expiryEdited = false;

	function isApplied(){ return sel && sel.value === 'Yes'; }

	function setDepState(){
		var on = isApplied();
		var deps = wrap.querySelectorAll('.pre-approval-dependent input,.pre-approval-dependent select,.pre-approval-dependent textarea');
		for(var i=0;i<deps.length;i++) deps[i].disabled = !on;
		var cols = wrap.querySelectorAll('.pre-approval-dependent');
		for(var j=0;j<cols.length;j++){cols[j].style.opacity=on?'1':'0.5';cols[j].style.pointerEvents=on?'auto':'none';}
	}

	function pad2(n){return(n<10?'0':'')+n;}
	function fmtYMD(d){return d.getFullYear()+'-'+pad2(d.getMonth()+1)+'-'+pad2(d.getDate());}
	function parseDate(v){if(!v)return null;var m=/^(\d{4})-(\d{2})-(\d{2})$/.exec(v);if(m){var d=new Date(+m[1],m[2]-1,+m[3]);if(!isNaN(d))return d;}var d2=new Date(v);return isNaN(d2)?null:d2;}

	function syncExpiry(force){
		if(!appliedEl||!expiryEl||!isApplied())return;
		if(!force&&expiryEdited)return;
		var d=parseDate(appliedEl.value);if(!d)return;
		var exp=new Date(d.getFullYear()+1,d.getMonth(),d.getDate());
		isAutoSync=true;expiryEl.value=fmtYMD(exp);
		if(expiryEl._flatpickr)expiryEl._flatpickr.setDate(fmtYMD(exp),true,'Y-m-d');
		setTimeout(function(){isAutoSync=false;},0);
	}

	if(expiryEl){expiryEl.addEventListener('input',function(){if(!isAutoSync)expiryEdited=true;});expiryEl.addEventListener('change',function(){if(!isAutoSync)expiryEdited=true;});}
	if(appliedEl){['input','change','blur'].forEach(function(e){appliedEl.addEventListener(e,function(){syncExpiry(false);});});}
	if(sel){sel.addEventListener('change',function(){setDepState();if(isApplied()){expiryEdited=false;syncExpiry(true);}});}

	setDepState();syncExpiry(true);
})();
</script>
