<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<?php
	$userName    = esc($user->alias_name ?? ('#'.$user->id));
	$totalPerms  = count($permissions);
	$directCount = count($direct);
	$deniedCount = count($denied);
	$effectiveCount = count($effective);
?>

<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.pill { border-radius: 999px; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
.toolbar-card { border: 1px solid #e9ecef; border-radius: 12px; }
.module-tab { border-radius: 8px !important; font-size: 13px; padding: 6px 14px; }
.module-tab.active { font-weight: 600; }
.perm-card { border: 1px solid #eee; border-radius: 10px; padding: 10px 12px; transition: border-color .15s, box-shadow .15s; }
.perm-card:hover { border-color: #c5cad0; box-shadow: 0 1px 4px rgba(0,0,0,.04); }
.perm-card.has-allow { border-left: 3px solid #28a745; }
.perm-card.has-deny { border-left: 3px solid #dc3545; }
.perm-muted { font-size: 12px; color: #6c757d; }
.progress-thin { height: 6px; border-radius: 3px; }
.sticky-actions {
	position: sticky; bottom: 0; background: rgba(255,255,255,.97);
	border-top: 1px solid #e9ecef; padding: 14px 12px; z-index: 10;
	backdrop-filter: blur(4px);
}
.cmp-card { border-radius: 10px; }
.cmp-card .badge { font-size: 11px; }
.legend-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; }
</style>

<div class="container-fluid py-3">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h4 class="mb-1">
				User Permissions: <span class="badge bg-dark pill"><?= $userName ?></span>
			</h4>
			<div class="text-muted">
				Fine-tune this user's access. Assign a <b>group</b> for base permissions,
				<b>allow</b> extra permissions directly, or <b>deny</b> specific ones.
				Deny always overrides both group and direct allow.
			</div>
		</div>
		<a class="btn btn-sm btn-outline-danger" href="javascript:history.back()">
			<i class="fas fa-arrow-left me-1"></i>Back
		</a>
	</div>

	<!-- Stats Row -->
	<div class="row g-3 mb-3">
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px"><i class="fas fa-users me-1"></i>Group</div>
					<h5 class="mb-0 mt-1"><?= esc($currentGroup ?: 'None') ?></h5>
					<div class="text-muted" style="font-size:12px">Inherited base permissions</div>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px"><i class="fas fa-user-plus text-success me-1"></i>Direct Allow</div>
					<h5 class="mb-0 mt-1" id="statDirect"><?= $directCount ?></h5>
					<div class="text-muted" style="font-size:12px">Extra permissions granted</div>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px"><i class="fas fa-user-slash text-danger me-1"></i>Denied</div>
					<h5 class="mb-0 mt-1 <?= $deniedCount > 0 ? 'text-danger' : '' ?>" id="statDenied"><?= $deniedCount ?></h5>
					<div class="text-muted" style="font-size:12px">Explicitly blocked</div>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px"><i class="fas fa-check-circle text-success me-1"></i>Effective</div>
					<h5 class="mb-0 mt-1" id="statEffective"><?= $effectiveCount ?></h5>
					<div class="progress progress-thin mt-1">
						<div class="progress-bar bg-success" id="effectiveProgress"
							 style="width: <?= $totalPerms > 0 ? round(($effectiveCount / $totalPerms) * 100) : 0 ?>%"></div>
					</div>
					<div class="text-muted" style="font-size:12px"><?= $effectiveCount ?> / <?= $totalPerms ?> total</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Group Selector -->
	<div class="card border mb-3">
		<div class="card-body py-2 d-flex align-items-center gap-3 flex-wrap">
			<div class="d-flex align-items-center gap-2">
				<label class="text-muted" style="font-size:13px; white-space:nowrap"><i class="fas fa-layer-group me-1"></i>Assign Group:</label>
				<select class="form-select form-select-sm" id="userGroup" style="width:220px">
					<option value="">No group</option>
					<?php foreach ($groups as $key => $meta): ?>
					<?php if (($meta['status'] ?? 'active') === 'active'): ?>
					<option value="<?= esc($key) ?>" <?= $currentGroup === $key ? 'selected' : '' ?>>
						<?= esc($meta['title'] ?? $key) ?> (<?= esc($key) ?>)
					</option>
					<?php endif; ?>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="text-muted" style="font-size:12px">
				<i class="fas fa-info-circle me-1"></i>
				Changing the group updates inherited permissions. Direct allow &amp; deny overrides are preserved.
			</div>
		</div>
	</div>

	<!-- Toolbar -->
	<div class="card toolbar-card mb-3">
		<div class="card-body d-flex gap-2 flex-wrap align-items-center py-2">
			<div class="position-relative flex-grow-1" style="max-width: 340px;">
				<i class="fas fa-search position-absolute" style="left:10px; top:50%; transform:translateY(-50%); color:#adb5bd;"></i>
				<input class="form-control form-control-sm" id="userPermSearch"
					   placeholder="Filter permissions (e.g. leads.view)"
					   style="padding-left:32px;">
			</div>
			<div class="vr d-none d-md-block"></div>
			<button class="btn btn-sm btn-outline-success" id="selectAllUserModule" type="button">
				<i class="fas fa-check-square me-1"></i>Allow All
			</button>
			<button class="btn btn-sm btn-outline-secondary" id="clearAllUserModule" type="button">
				<i class="far fa-square me-1"></i>Clear All
			</button>
			<div class="vr d-none d-md-block"></div>
			<span class="badge bg-success pill" id="userSelectedCount">0 allow</span>
			<span class="badge bg-danger pill" id="userDeniedCount">0 deny</span>
			<button class="btn btn-sm btn-primary ms-auto" id="saveUserAclBtn" type="button">
				<i class="fas fa-save me-1"></i>Save
			</button>
		</div>
	</div>

	<!-- Module Tabs -->
	<ul class="nav nav-pills gap-1 mb-3 flex-wrap" id="userModuleTabs">
		<?php $first = true; foreach ($buckets as $module => $items): ?>
		<li class="nav-item">
			<button class="nav-link module-tab <?= $first ? 'active' : '' ?>" data-module="<?= esc($module) ?>" type="button">
				<?= esc(ucfirst($module)) ?> <span class="badge bg-secondary pill ms-1"><?= count($items) ?></span>
			</button>
		</li>
		<?php $first = false; endforeach; ?>
	</ul>

	<!-- Permission Panels -->
	<div id="userPanels">
		<?php $first = true; foreach ($buckets as $module => $items): ?>
		<div class="card border user-panel <?= $first ? '' : 'd-none' ?>" data-module="<?= esc($module) ?>">
			<div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center">
				<div>
					<b class="text-capitalize"><?= esc($module) ?></b>
					<span class="text-muted ms-1" style="font-size:13px">&mdash; <?= count($items) ?> permissions</span>
				</div>
				<div class="d-flex gap-2" style="font-size:12px">
					<span><span class="legend-dot bg-success"></span> Allow = grant directly</span>
					<span><span class="legend-dot bg-danger"></span> Deny = block even if group allows</span>
				</div>
			</div>
			<div class="card-body">
				<div class="row g-2">
					<?php foreach ($items as $name => $meta):
						$isAllowed = in_array($name, $direct ?? [], true);
						$isDenied  = in_array($name, $denied ?? [], true);
						$cardClass = $isDenied ? 'has-deny' : ($isAllowed ? 'has-allow' : '');
					?>
					<div class="col-md-6 user-perm-row" data-text="<?= esc(strtolower($name . ' ' . ($meta['description'] ?? ''))) ?>">
						<div class="perm-card <?= $cardClass ?>">
							<div class="d-flex justify-content-between align-items-start">
								<div class="flex-grow-1 me-2">
									<div class="acl-code"><b><?= esc($name) ?></b></div>
									<?php if (!empty($meta['description'])): ?>
									<div class="perm-muted"><?= esc($meta['description']) ?></div>
									<?php endif; ?>
								</div>
								<div class="d-flex gap-3 flex-shrink-0">
									<div class="form-check">
										<input class="form-check-input allow" type="checkbox"
											   value="<?= esc($name) ?>" id="allow_<?= esc(str_replace('.', '_', $name)) ?>"
											   <?= $isAllowed ? 'checked' : '' ?>>
										<label class="form-check-label text-success" for="allow_<?= esc(str_replace('.', '_', $name)) ?>"
											   style="font-size:12px">Allow</label>
									</div>
									<div class="form-check">
										<input class="form-check-input deny" type="checkbox"
											   value="<?= esc($name) ?>" id="deny_<?= esc(str_replace('.', '_', $name)) ?>"
											   <?= $isDenied ? 'checked' : '' ?>>
										<label class="form-check-label text-danger" for="deny_<?= esc(str_replace('.', '_', $name)) ?>"
											   style="font-size:12px">Deny</label>
									</div>
								</div>
							</div>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="sticky-actions d-flex justify-content-between align-items-center">
				<div class="text-muted" style="font-size:13px">
					<span class="module-allow-count" data-module="<?= esc($module) ?>">0</span> allow,
					<span class="module-deny-count" data-module="<?= esc($module) ?>">0</span> deny in <b><?= esc(ucfirst($module)) ?></b>
				</div>
				<button class="btn btn-primary saveUserAclBtn" type="button">
					<i class="fas fa-save me-1"></i>Save
				</button>
			</div>
		</div>
		<?php $first = false; endforeach; ?>
	</div>

	<!-- Effective Permissions Compare -->
	<div class="card border mt-3">
		<div class="card-header bg-transparent py-2">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<i class="fas fa-balance-scale me-1"></i>
					<b>Permission Breakdown</b>
				</div>
				<div class="text-muted" style="font-size:12px">
					Shows how the final effective permissions are calculated for this user
				</div>
			</div>
		</div>
		<div class="card-body">
			<div class="row g-3">
				<div class="col-md-3">
					<div class="cmp-card border rounded p-2 h-100">
						<div class="fw-semibold mb-2" style="font-size:13px">
							<i class="fas fa-users text-secondary me-1"></i>From Group
						</div>
						<div class="text-muted mb-2" style="font-size:11px">
							Inherited from the assigned group's matrix
						</div>
						<div class="d-flex flex-wrap gap-1" id="cmpGroupOnly">
							<?php foreach (($cmp['groupOnly'] ?? []) as $p): ?>
							<span class="badge bg-secondary pill"><?= esc($p) ?></span>
							<?php endforeach; ?>
							<?php if (empty($cmp['groupOnly'])): ?>
							<span class="text-muted" style="font-size:12px">None</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="cmp-card border rounded p-2 h-100">
						<div class="fw-semibold mb-2" style="font-size:13px">
							<i class="fas fa-plus-circle text-info me-1"></i>Direct Allow
						</div>
						<div class="text-muted mb-2" style="font-size:11px">
							Extra permissions granted specifically to this user
						</div>
						<div class="d-flex flex-wrap gap-1" id="cmpDirect">
							<?php foreach (($cmp['direct'] ?? []) as $p): ?>
							<span class="badge bg-info text-dark pill"><?= esc($p) ?></span>
							<?php endforeach; ?>
							<?php if (empty($cmp['direct'])): ?>
							<span class="text-muted" style="font-size:12px">None</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="cmp-card border rounded p-2 h-100 <?= !empty($cmp['denied']) ? 'border-danger' : '' ?>">
						<div class="fw-semibold mb-2 text-danger" style="font-size:13px">
							<i class="fas fa-minus-circle me-1"></i>Denied
						</div>
						<div class="text-muted mb-2" style="font-size:11px">
							Blocked regardless of group or direct allow
						</div>
						<div class="d-flex flex-wrap gap-1" id="cmpDenied">
							<?php foreach (($cmp['denied'] ?? []) as $p): ?>
							<span class="badge bg-danger pill"><?= esc($p) ?></span>
							<?php endforeach; ?>
							<?php if (empty($cmp['denied'])): ?>
							<span class="text-muted" style="font-size:12px">None</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="cmp-card border rounded p-2 h-100 border-success">
						<div class="fw-semibold mb-2 text-success" style="font-size:13px">
							<i class="fas fa-check-circle me-1"></i>Final Effective
						</div>
						<div class="text-muted mb-2" style="font-size:11px">
							(Group + Allow) &minus; Denied = what the user can actually access
						</div>
						<div class="d-flex flex-wrap gap-1" id="cmpFinal">
							<?php foreach (($cmp['final'] ?? []) as $p): ?>
							<span class="badge bg-success pill"><?= esc($p) ?></span>
							<?php endforeach; ?>
							<?php if (empty($cmp['final'])): ?>
							<span class="text-muted" style="font-size:12px">None</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
let activeUserModule = $('#userModuleTabs .nav-link.active').data('module') || '';
const totalPerms = <?= $totalPerms ?>;

// --- Search ---
function applyUserSearch(){
	var q = ($('#userPermSearch').val() || '').toLowerCase();
	var panel = $('.user-panel[data-module="'+activeUserModule+'"]');
	panel.find('.user-perm-row').each(function(){
		var t = ($(this).data('text') || '');
		$(this).toggle(t.indexOf(q) !== -1);
	});
}

// --- Counts ---
function updateUserCounts(){
	// Per-module counts
	var panel = $('.user-panel[data-module="'+activeUserModule+'"]');
	var modAllow = panel.find('.allow:checked').length;
	var modDeny  = panel.find('.deny:checked').length;

	$('.module-allow-count[data-module="'+activeUserModule+'"]').text(modAllow);
	$('.module-deny-count[data-module="'+activeUserModule+'"]').text(modDeny);

	// Global counts
	var totalAllow = $('.allow:checked').length;
	var totalDeny  = $('.deny:checked').length;

	$('#userSelectedCount').text(totalAllow + ' allow');
	$('#userDeniedCount').text(totalDeny + ' deny');

	$('#statDirect').text(totalAllow);
	$('#statDenied').text(totalDeny).toggleClass('text-danger', totalDeny > 0);
}

// --- Card highlight ---
function updateCardState(card){
	var allow = card.find('.allow').is(':checked');
	var deny  = card.find('.deny').is(':checked');
	card.removeClass('has-allow has-deny');
	if (deny) card.addClass('has-deny');
	else if (allow) card.addClass('has-allow');
}

// --- Tab switch ---
$('#userModuleTabs').on('click', '.nav-link', function(){
	$('#userModuleTabs .nav-link').removeClass('active');
	$(this).addClass('active');
	activeUserModule = $(this).data('module');
	$('.user-panel').addClass('d-none');
	$('.user-panel[data-module="'+activeUserModule+'"]').removeClass('d-none');
	$('#userPermSearch').val('');
	applyUserSearch();
	updateUserCounts();
});

$('#userPermSearch').on('input', function(){ applyUserSearch(); });

// --- Deny wins: uncheck allow ---
$(document).on('change', '.deny', function(){
	if (this.checked) {
		var perm = this.value;
		$(this).closest('.perm-card').find('.allow[value="'+perm+'"]').prop('checked', false);
	}
	updateCardState($(this).closest('.perm-card'));
	updateUserCounts();
});

// --- Allow: uncheck deny ---
$(document).on('change', '.allow', function(){
	if (this.checked) {
		var perm = this.value;
		$(this).closest('.perm-card').find('.deny[value="'+perm+'"]').prop('checked', false);
	}
	updateCardState($(this).closest('.perm-card'));
	updateUserCounts();
});

// --- Select / Clear all ---
$('#selectAllUserModule').on('click', function(){
	var panel = $('.user-panel[data-module="'+activeUserModule+'"]');
	panel.find('.user-perm-row:visible').each(function(){
		var card = $(this).find('.perm-card');
		card.find('.deny').prop('checked', false);
		card.find('.allow').prop('checked', true);
		updateCardState(card);
	});
	updateUserCounts();
});

$('#clearAllUserModule').on('click', function(){
	var panel = $('.user-panel[data-module="'+activeUserModule+'"]');
	panel.find('.perm-card').each(function(){
		$(this).find('.allow, .deny').prop('checked', false);
		updateCardState($(this));
	});
	updateUserCounts();
});

// --- Render compare badges ---
function renderBadges(selector, list, cls){
	var box = $(selector);
	box.empty();
	if (!list || !list.length) {
		box.html('<span class="text-muted" style="font-size:12px">None</span>');
		return;
	}
	(list || []).forEach(function(p){
		box.append('<span class="badge ' + cls + ' pill">' + p + '</span> ');
	});
}

function renderCompare(cmp){
	renderBadges('#cmpGroupOnly', cmp.groupOnly, 'bg-secondary');
	renderBadges('#cmpDirect',    cmp.direct,    'bg-info text-dark');
	renderBadges('#cmpDenied',    cmp.denied,    'bg-danger');
	renderBadges('#cmpFinal',     cmp.final,     'bg-success');

	// Update stats
	var eff = (cmp.final || []).length;
	$('#statEffective').text(eff);
	var pct = totalPerms > 0 ? Math.round((eff / totalPerms) * 100) : 0;
	$('#effectiveProgress').css('width', pct + '%');
}

// --- Save ---
$(document).on('click', '#saveUserAclBtn, .saveUserAclBtn', function(){
	var $btn = $(this);
	var origHtml = $btn.html();
	$btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');

	var allow = $('.allow:checked').map(function(){ return this.value; }).get();
	var deny  = $('.deny:checked').map(function(){ return this.value; }).get();
	var group = $('#userGroup').val();

	$.ajax({
		url: '<?= site_url("acl/user/" . $user->id . "/ajax") ?>',
		type: 'POST',
		dataType: 'json',
		data: {
			group: group,
			permissions: allow,
			denied: deny,
			'<?= csrf_token() ?>': '<?= csrf_hash() ?>'
		},
		traditional: true,
		success: function(res){
			if (res.ok) {
				show_success_alert('Permissions saved successfully.');
				if (res.cmp) renderCompare(res.cmp);
			} else {
				show_error_alert(res.message || 'Save failed.');
			}
		},
		error: function(xhr){
			show_error_alert('Save failed. Please try again.');
			console.log(xhr.responseText);
		},
		complete: function(){
			$('#saveUserAclBtn, .saveUserAclBtn').prop('disabled', false).html('<i class="fas fa-save me-1"></i>Save');
		}
	});
});

// --- Init ---
activeUserModule = $('#userModuleTabs .nav-link.active').data('module') || activeUserModule;
updateUserCounts();
</script>

<?= $this->endSection() ?>
