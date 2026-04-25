<?php
$isOfficeStaff = in_array(auth()->user()->getGroups()[0] ?? '', ['superadmin','manager','admin','account','installer'], true);
$quotationSentOn = (string) ($arInfo['quotation_sent_on'] ?? '');
$showCustomerPortal = $quotationSentOn !== '' && $quotationSentOn !== '0000-00-00';
$customerPortalUrl = $showCustomerPortal && !empty($lead_id) ? site_url('customer/portal/' . encrypt_url((int) $lead_id)) : '';
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div id="customer_detail" class="mb-3">
<div class="card border shadow-sm">
	<div class="sf-section-header">
		<div class="sf-section-title">Customer Details</div>
		<div class="ms-auto d-flex gap-1">
			<button type="button" class="btn btn-outline-secondary btn-sm js-copy-name" data-bs-toggle="tooltip" title="Copy name"><i class="fas fa-copy"></i></button>
			<?php if ($showCustomerPortal): ?>
			<a href="<?= esc($customerPortalUrl) ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="Open customer portal">
				<i class="fas fa-globe me-1"></i>Customer Portal
			</a>
			<?php endif; ?>
			<button type="button" class="btn btn-success btn-sm alternate_contact" data-action="Add" data-id="" data-bs-toggle="tooltip" title="Alternate contacts"><i class="fas fa-user-plus me-1"></i>Alt. Contact</button>
		</div>
	</div>
	<div class="card-body sf-fields">
		<!-- Row 1: Title, Name, Address, Suburb, State -->
		<div class="sf-row-6">
			<div class="sf-field sf-col-1">
				<label>Title</label>
				<select name="title" class="form-select form-select-sm">
					<option value="">-</option>
					<?php foreach($arTitles as $title): ?>
					<option value="<?= $title['id'] ?>" <?= (!empty($arInfo) && $arInfo['title'] == $title['id']) ? 'selected' : '' ?>><?= esc($title['name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="title"></div>
			</div>
			<div class="sf-field sf-col-2">
				<label>First name</label>
				<input type="text" name="first_name" value="<?= esc($arInfo['first_name'] ?? '') ?>" class="form-control form-control-sm" placeholder="First name">
				<div class="invalid-feedback d-block" data-field="first_name"></div>
			</div>
			<div class="sf-field sf-col-2">
				<label>Last name</label>
				<input type="text" name="last_name" value="<?= esc($arInfo['last_name'] ?? '') ?>" class="form-control form-control-sm" placeholder="Last name">
				<div class="invalid-feedback d-block" data-field="last_name"></div>
			</div>
			<div class="sf-field sf-col-3">
				<label>Address</label>
				<input type="text" name="address" value="<?= esc($arInfo['address'] ?? '') ?>" class="form-control form-control-sm js-address" placeholder="Street address" autocomplete="off">
				<div class="invalid-feedback d-block" data-field="address"></div>
			</div>
			<div class="sf-field sf-col-2">
				<label>Suburb</label>
				<input type="text" name="suburb" value="<?= esc($arInfo['suburb'] ?? '') ?>" class="form-control form-control-sm" placeholder="Suburb">
				<div class="invalid-feedback d-block" data-field="suburb"></div>
			</div>
			<div class="sf-field sf-col-1">
				<label>State</label>
				<select name="state" class="form-select form-select-sm">
					<option value="">-</option>
					<?php foreach($arStates as $state): ?>
					<option value="<?= $state['id'] ?>" <?= (!empty($arInfo) && ($arInfo['state'] ?? '') == $state['id']) ? 'selected' : '' ?>><?= esc($state['name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="state"></div>
			</div>
		</div>

		<!-- Row 2: Postcode, Phones, Email -->
		<div class="sf-row-4">
			<div class="sf-field">
				<label>Postcode</label>
				<input type="text" name="postcode" value="<?= esc($arInfo['postcode'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="0000">
				<div class="invalid-feedback d-block" data-field="postcode"></div>
			</div>
			<div class="sf-field">
				<label>Home phone</label>
				<input type="text" name="phone_no" value="<?= esc($arInfo['phone_no'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="Home phone">
				<div class="invalid-feedback d-block" data-field="phone_no"></div>
			</div>
			<div class="sf-field">
				<label>Mobile phone</label>
				<input type="text" name="mobile_no" value="<?= esc($arInfo['mobile_no'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="Mobile phone">
				<div class="invalid-feedback d-block" data-field="mobile_no"></div>
			</div>
			<div class="sf-field">
				<label>Email</label>
				<input type="email" name="email" value="<?= esc($arInfo['email'] ?? '') ?>" class="form-control form-control-sm" placeholder="Email address">
				<div class="invalid-feedback d-block" data-field="email"></div>
			</div>
		</div>

		<!-- Alternate contacts -->
		<div id="alternate_contact_detail"></div>

		<!-- Install address toggle -->
		<div class="d-flex align-items-center gap-3 mt-2 mb-2 flex-wrap">
			<div class="d-flex align-items-center gap-2">
				<label class="sf-field-label-inline">Install address different?</label>
				<select class="form-select form-select-sm" id="install_diff_select" name="install_address_different" style="width:110px;font-size:.78rem">
					<option value="No" <?= (!empty($arInfo) && ($arInfo['install_address_different'] ?? 'No') === 'No') ? 'selected' : '' ?>>No (Same)</option>
					<option value="Yes" <?= (!empty($arInfo) && ($arInfo['install_address_different'] ?? 'No') === 'Yes') ? 'selected' : '' ?>>Yes</option>
				</select>
			</div>
			<button type="button" class="btn btn-xs btn-outline-secondary js-copy-address" data-bs-toggle="tooltip" title="Copy address"><i class="fas fa-copy me-1"></i>Copy</button>
		</div>

		<div class="d-none" id="install_address_wrap">
			<div class="sf-row-4">
				<div class="sf-field" style="grid-column:span 2">
					<label>Install address</label>
					<input type="text" name="install_address" value="<?= esc($arInfo['install_address'] ?? '') ?>" class="form-control form-control-sm js-address" placeholder="Street address" autocomplete="off">
					<div class="invalid-feedback d-block" data-field="install_address"></div>
				</div>
				<div class="sf-field">
					<label>Suburb</label>
					<input type="text" name="install_suburb" value="<?= esc($arInfo['install_suburb'] ?? '') ?>" class="form-control form-control-sm" placeholder="Suburb">
					<div class="invalid-feedback d-block" data-field="install_suburb"></div>
				</div>
				<div class="sf-field">
					<label>State</label>
					<select name="install_state" class="form-select form-select-sm">
						<option value="">-</option>
						<?php foreach($arStates as $state): ?>
						<option value="<?= $state['id'] ?>" <?= (!empty($arInfo) && ($arInfo['install_state'] ?? '') == $state['id']) ? 'selected' : '' ?>><?= esc($state['name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<div class="sf-row-4" style="margin-top:-4px">
				<div class="sf-field">
					<label>Postcode</label>
					<input type="text" name="install_postcode" value="<?= esc($arInfo['install_postcode'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="0000">
				</div>
			</div>
		</div>

		<!-- Options: System Type / Rebate / Existing System -->
		<div class="row g-2">
			<div class="col-12 col-lg-4">
				<div class="sf-opt-card">
					<div class="sf-opt-head"><span>System Type</span><span class="sf-opt-badge" id="sys_badge"><?= esc($arInfo['system_type'] ?? 'Residential') ?></span></div>
					<div class="sf-opt-row">
						<label class="sf-opt"><input type="radio" name="system_type" value="Residential" <?= (empty($arInfo) || ($arInfo['system_type'] ?? '') === 'Residential') ? 'checked' : '' ?>><span><i class="fas fa-home"></i> Residential</span></label>
						<label class="sf-opt"><input type="radio" name="system_type" value="Commercial" <?= (!empty($arInfo) && $arInfo['system_type'] === 'Commercial') ? 'checked' : '' ?>><span><i class="fas fa-building"></i> Commercial</span></label>
					</div>
				</div>
				<div class="<?= (!empty($arInfo) && $arInfo['system_type'] === 'Commercial') ? '' : 'd-none' ?>" id="business_fields_card">
					<div class="sf-opt-expand"><div class="sf-row-2">
						<div class="sf-field"><label>Business Name</label><input type="text" name="business_name" value="<?= esc($arInfo['business_name'] ?? '') ?>" class="form-control form-control-sm"></div>
						<div class="sf-field"><label>Trading As</label><input type="text" name="trading_as" value="<?= esc($arInfo['trading_as'] ?? '') ?>" class="form-control form-control-sm"></div>
						<div class="sf-field"><label>ABN</label><input type="text" name="abn" value="<?= esc($arInfo['abn'] ?? '') ?>" class="form-control form-control-sm"></div>
						<div class="sf-field"><label>Business Type</label><select name="business_type" class="form-select form-select-sm"><option value="">Select</option><?php foreach($arBusinessType as $bt): ?><option value="<?= $bt['id'] ?>" <?= (!empty($arInfo) && $arInfo['business_type'] == $bt['id']) ? 'selected' : '' ?>><?= esc($bt['name']) ?></option><?php endforeach; ?></select></div>
					</div></div>
				</div>
			</div>
			<div class="col-12 col-lg-4">
				<div class="sf-opt-card">
					<div class="sf-opt-head"><span>Rebate Customer?</span><span class="sf-opt-badge" id="reb_badge" style="<?= (!empty($arInfo) && $arInfo['rebate_applied'] === 'Yes') ? 'background:#d1fae5;color:#065f46' : '' ?>"><?= esc($arInfo['rebate_applied'] ?? 'No') ?></span></div>
					<div class="sf-opt-row">
						<label class="sf-opt"><input type="radio" name="rebate_applied" value="Yes" <?= (!empty($arInfo) && $arInfo['rebate_applied'] === 'Yes') ? 'checked' : '' ?>><span><i class="fas fa-check-circle"></i> Yes</span></label>
						<label class="sf-opt"><input type="radio" name="rebate_applied" value="No" <?= (empty($arInfo) || ($arInfo['rebate_applied'] ?? 'No') === 'No') ? 'checked' : '' ?>><span><i class="fas fa-times-circle"></i> No</span></label>
					</div>
				</div>
				<div class="<?= (!empty($arInfo) && $arInfo['rebate_applied'] === 'Yes') ? '' : 'd-none' ?>" id="rebate_fields_card">
					<div class="sf-opt-expand"><div class="sf-row-2">
						<div class="sf-field"><label>Rebate Type</label><select name="solar_rebate" class="form-select form-select-sm"><option value="">Select</option><?php foreach($arSolarRebate as $v): ?><option value="<?= $v['id'] ?>" <?= (!empty($arInfo) && $arInfo['solar_rebate'] == $v['id']) ? 'selected' : '' ?>><?= esc($v['rebate_type']) ?></option><?php endforeach; ?></select></div>
						<div class="sf-field"><label>Solar VIC ID</label><input type="text" name="solar_vic_id" value="<?= esc($arInfo['solar_vic_id'] ?? '') ?>" class="form-control form-control-sm"></div>
						<div class="sf-field"><label>Date Uploaded <?php if($isOfficeStaff):?><button type="button" class="btn btn-xs btn-outline-primary ms-1" id="send_rebate_update_sms" data-bs-toggle="tooltip" title="SMS to rep" style="padding:0 4px;font-size:.56rem;line-height:1.2;border-radius:3px"><i class="fas fa-sms"></i></button><?php endif;?></label><input type="text" name="date_uploaded" value="<?= !empty($arInfo['date_uploaded']) ? date_display($arInfo['date_uploaded']) : '' ?>" class="form-control form-control-sm js-date"></div>
						<div class="sf-field"><label>Approved Date</label><input type="text" name="rebate_approved_date" value="<?= !empty($arInfo['rebate_approved_date']) ? date_display($arInfo['rebate_approved_date']) : '' ?>" class="form-control form-control-sm js-date"></div>
						<div class="sf-field"><label>Expiry Date</label><input type="text" name="rebate_expiry_date" value="<?= !empty($arInfo['rebate_expiry_date']) ? date_display($arInfo['rebate_expiry_date']) : '' ?>" class="form-control form-control-sm js-date"></div>
						<div class="sf-field"><label>SolarVIC Status <?php if($isOfficeStaff):?><button type="button" class="btn btn-xs btn-outline-primary ms-1" id="send_rebate_status_sms" data-bs-toggle="tooltip" title="SMS to rep" style="padding:0 4px;font-size:.56rem;line-height:1.2;border-radius:3px"><i class="fas fa-sms"></i></button><?php endif;?></label><select name="solarvic_status" class="form-select form-select-sm"><option value="">Select</option><?php foreach($arSolarVICStatus as $v): ?><option value="<?= $v['id'] ?>" <?= (!empty($arInfo) && $arInfo['solarvic_status'] == $v['id']) ? 'selected' : '' ?>><?= esc($v['solarvic_status']) ?></option><?php endforeach; ?></select></div>
					</div></div>
				</div>
			</div>
			<div class="col-12 col-lg-4">
				<div class="sf-opt-card">
					<div class="sf-opt-head"><span>Existing System?</span><span class="sf-opt-badge" id="existing_sys_badge"><?= esc($arInfo['is_existing_system'] ?? 'No') ?></span></div>
					<div class="sf-opt-row">
						<label class="sf-opt"><input type="radio" name="is_existing_system" value="Yes" <?= (!empty($arInfo) && ($arInfo['is_existing_system'] ?? '') === 'Yes') ? 'checked' : '' ?>><span><i class="fas fa-check-circle"></i> Yes</span></label>
						<label class="sf-opt"><input type="radio" name="is_existing_system" value="No" <?= (empty($arInfo) || ($arInfo['is_existing_system'] ?? 'No') === 'No') ? 'checked' : '' ?>><span><i class="fas fa-times-circle"></i> No</span></label>
					</div>
				</div>
				<div class="<?= (!empty($arInfo) && ($arInfo['is_existing_system'] ?? '') === 'Yes') ? '' : 'd-none' ?>" id="existing_system_fields_card">
					<div class="sf-opt-expand"><div class="sf-row-2">
						<div class="sf-field"><label>System Size (kW)</label><input type="text" name="existing_system_size" value="<?= esc($arInfo['existing_system_size'] ?? '') ?>" class="form-control form-control-sm only-number"></div>
						<div class="sf-field"><label>No. of Panels</label><input type="text" name="existing_no_panels" value="<?= esc($arInfo['existing_no_panels'] ?? '') ?>" class="form-control form-control-sm only-number"></div>
						<div class="sf-field"><label>Inverter Size (kW)</label><input type="text" name="existing_inverter_size" value="<?= esc($arInfo['existing_inverter_size'] ?? '') ?>" class="form-control form-control-sm only-number"></div>
						<div class="sf-field"><label>Battery Size (kWh)</label><input type="text" name="existing_battery_size" value="<?= esc($arInfo['existing_battery_size'] ?? '') ?>" class="form-control form-control-sm only-number"></div>
						<div class="sf-field" style="grid-column:1/-1"><label>Old System Action</label><select name="old_system_action" class="form-select form-select-sm"><option value="">Select</option><option value="Keep existing system" <?= (!empty($arInfo) && $arInfo['old_system_action'] === 'Keep existing system') ? 'selected' : '' ?>>Keep existing</option><option value="Remove existing system" <?= (!empty($arInfo) && $arInfo['old_system_action'] === 'Remove existing system') ? 'selected' : '' ?>>Remove existing</option></select></div>
					</div></div>
				</div>
			</div>
		</div>
		<!-- Tags -->
		<div class="mt-2" style="border-top:1px solid #f1f5f9;padding-top:10px">
			<div class="d-flex align-items-center gap-2 flex-wrap">
				<label style="font-size:.74rem;font-weight:600;color:#64748b;flex-shrink:0"><i class="fas fa-tags me-1" style="color:#6366f1"></i>Tags</label>
				<div id="sfTagBadges" class="d-flex gap-1 flex-wrap"></div>
				<select id="sfTagSelect" class="form-select form-select-sm" multiple style="width:200px;font-size:.76rem"></select>
			</div>
		</div>

	</div>
</div>
</div>
</div>

<script>
(function(){
	const $  = (sel) => document.querySelector(sel);
	const $$ = (sel) => Array.from(document.querySelectorAll(sel));
	function toggleBusiness(){
		const v = document.querySelector('input[name="system_type"]:checked')?.value || 'Residential';
		$('#business_fields_card')?.classList.toggle('d-none', v !== 'Commercial');
		const el=$('#sys_badge'); if(el) el.textContent=v;
	}
	function toggleRebate(){
		const v = document.querySelector('input[name="rebate_applied"]:checked')?.value || 'No';
		$('#rebate_fields_card')?.classList.toggle('d-none', v !== 'Yes');
		const el=$('#reb_badge');if(el){el.textContent=v;el.style.background=v==='Yes'?'#d1fae5':'';el.style.color=v==='Yes'?'#065f46':'';}
	}
	function toggleExisting(){
		const v = document.querySelector('input[name="is_existing_system"]:checked')?.value || 'No';
		$('#existing_system_fields_card')?.classList.toggle('d-none', v !== 'Yes');
		const el=$('#existing_sys_badge');if(el){el.textContent=v;el.style.background=v==='Yes'?'#d1fae5':'';el.style.color=v==='Yes'?'#065f46':'';}
	}
	function copyAddress(){
		['address','suburb','state','postcode'].forEach(k=>{const f=document.querySelector('[name="'+k+'"]'),t=document.querySelector('[name="install_'+k+'"]');if(f&&t){t.value=f.value;t.dispatchEvent(new Event('change',{bubbles:true}));}});
	}
	function toggleInstall(){
		const diff=($('#install_diff_select')?.value||'No')==='Yes';
		$('#install_address_wrap')?.classList.toggle('d-none',!diff);
		if(!diff) copyAddress();
	}
	function bindLiveCopy(){
		['address','suburb','state','postcode'].forEach(n=>{const el=document.querySelector('[name="'+n+'"]');if(!el)return;const h=()=>{if(($('#install_diff_select')?.value||'No')!=='Yes')copyAddress();};el.addEventListener('input',h);el.addEventListener('change',h);});
	}
	$$('input[name="system_type"]').forEach(el=>el.addEventListener('change',toggleBusiness));
	$$('input[name="rebate_applied"]').forEach(el=>el.addEventListener('change',toggleRebate));
	$$('input[name="is_existing_system"]').forEach(el=>el.addEventListener('change',toggleExisting));
	$('#install_diff_select')?.addEventListener('change',toggleInstall);
	bindLiveCopy();toggleBusiness();toggleRebate();toggleExisting();toggleInstall();
})();
</script>

<!-- Tag Select2 -->
<script>
setTimeout(function(){
    var J = jQuery;
    var BASE = '<?= site_url() ?>';
    var LEAD = <?= (int)($lead_id ?? 0) ?>;
    var $sel = J('#sfTagSelect');
    var $badges = J('#sfTagBadges');
    var syncing = false;

    if(!$sel.length || !LEAD) return;

    // Ensure the select is not disabled (lock system may have disabled it)
    $sel.prop('disabled', false);

    // Init Select2
    try {
        $sel.select2({
            placeholder: 'Add tags...',
            allowClear: true,
            tags: true,
            width: '220px',
            templateResult: function(d){
                if(!d.id) return d.text;
                var el = d.element ? J(d.element) : null;
                var color = el ? (el.data('color')||'#6366f1') : '#6366f1';
                var icon  = el ? (el.data('icon')||'') : '';
                var iconH = icon ? '<i class="fas '+icon+'" style="font-size:.6rem;margin-right:3px"></i>' : '';
                return J('<span style="display:inline-flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:50%;background:'+color+';display:inline-block"></span>'+iconH+J('<i>').text(d.text).html()+'</span>');
            },
            createTag: function(params){
                var term = J.trim(params.term);
                if(!term) return null;
                return { id: 'new:'+term, text: term, newTag: true };
            }
        });
        $sel.prop('disabled', false);
    } catch(e){ console.error('Tag Select2 init error:', e); return; }

    // Load visible tags + current lead tags
    J.when(
        J.getJSON(BASE+'master/tags/visible'),
        J.getJSON(BASE+'master/tags/lead-tags?lead_id='+LEAD)
    ).done(function(visRes, leadRes){
        var visTags  = visRes[0] || [];
        var leadTags = leadRes[0] || [];
        var leadTagIds = leadTags.map(function(t){ return String(t.id); });

        syncing = true;
        $sel.empty();
        visTags.forEach(function(t){
            var opt = new Option(t.name, t.id, false, leadTagIds.indexOf(String(t.id)) !== -1);
            J(opt).data('color', t.color||'#6366f1').data('icon', t.icon||'');
            $sel.append(opt);
        });
        $sel.trigger('change.select2');
        syncing = false;
        renderBadges(leadTags);
        $sel.prop('disabled', false);
    }).fail(function(xhr){
        console.error('Tag load failed:', xhr.status, xhr.responseText);
    });

    function renderBadges(tags){
        var html = '';
        tags.forEach(function(t){
            var icon = t.icon ? '<i class="fas '+t.icon+'" style="font-size:.58rem"></i> ' : '';
            html += '<span style="display:inline-flex;align-items:center;gap:3px;padding:2px 10px;border-radius:50px;font-size:.68rem;font-weight:600;color:#fff;background:'+(t.color||'#6366f1')+'">'
                  + icon + J('<i>').text(t.name).html()
                  + '<i class="fas fa-times sf-tag-remove" data-id="'+t.id+'" style="font-size:.55rem;margin-left:4px;cursor:pointer;opacity:.7"></i>'
                  + '</span>';
        });
        $badges.html(html);
    }

    // On change — sync tags
    $sel.on('change', function(){
        if(syncing) return;
        var vals = J(this).val() || [];
        var newTags = vals.filter(function(v){ return String(v).startsWith('new:'); });
        var existingIds = vals.filter(function(v){ return !String(v).startsWith('new:'); });

        // Create new freeform tags first, then sync all
        var creates = newTags.map(function(v){
            return J.post(BASE+'master/tags/create-quick', {name:v.replace('new:',''), lead_id:LEAD});
        });

        J.when.apply(J, creates.length ? creates : [J.Deferred().resolve()]).done(function(){
            var args = creates.length === 1 ? [arguments] : (creates.length > 1 ? Array.from(arguments) : []);
            args.forEach(function(r){
                var resp = Array.isArray(r) ? r[0] : r;
                if(resp && resp.tag) existingIds.push(String(resp.tag.id));
            });
            appAjax({url:BASE+'master/tags/apply', data:{lead_id:LEAD, tag_ids:existingIds}, onSuccess:function(){
                refreshTags();
            }});
        });
    });

    // Remove tag via badge X
    J(document).on('click', '.sf-tag-remove', function(){
        var tagId = J(this).data('id');
        appAjax({url:BASE+'master/tags/remove', data:{lead_id:LEAD, tag_id:tagId}, onSuccess:function(){
            refreshTags();
        }});
    });

    function refreshTags(){
        J.getJSON(BASE+'master/tags/lead-tags?lead_id='+LEAD, function(tags){
            renderBadges(tags);
            syncing = true;
            var curIds = tags.map(function(t){return String(t.id);});
            $sel.val(curIds).trigger('change.select2');
            syncing = false;
        });
    }
}, 300);
</script>
