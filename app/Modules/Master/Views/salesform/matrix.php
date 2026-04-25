<?= $this->extend('template/index'); ?>
<?= $this->section('content'); ?>

<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
.pill { border-radius: 999px; }
.toolbar-card { border: 1px solid #e9ecef; border-radius: 12px; }
.mode-badge { font-size: 11px; letter-spacing: .3px; }
.perm-radio { cursor: pointer; width: 18px; height: 18px; }
.type-section td { background: #f8f9fa; font-size: 12px; letter-spacing: .5px; }
.action-row { background-color: #fffef0; }
.legend-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; }
</style>

<div class="container-xxl py-3">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h4 class="mb-1">Salesform Access Control</h4>
			<div class="text-muted">
				Control which sections and actions each role can access in the salesform.
				Set <b>role-level rules</b>, apply <b>user-specific overrides</b>, or preview the <b>effective result</b>.
			</div>
		</div>
		<div class="d-flex gap-2 flex-wrap">
			<a href="<?= base_url('salesform-access/conditions-ui') ?>" class="btn btn-sm btn-outline-info">
				<i class="fas fa-filter me-1"></i>Conditions
			</a>
			<a href="<?= base_url('master') ?>" class="btn btn-sm btn-outline-danger">
				<i class="fas fa-arrow-left me-1"></i>Back
			</a>
		</div>
	</div>

	<!-- Legend -->
	<div class="row g-3 mb-3">
		<div class="col-md-8">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px">Permission Levels</div>
					<div class="d-flex gap-3 flex-wrap" style="font-size:13px">
						<span><span class="legend-dot bg-danger"></span> <b>No Access</b> &mdash; section/action is hidden or blocked</span>
						<span><span class="legend-dot bg-warning"></span> <b>Read Only</b> &mdash; can view data but cannot make changes</span>
						<span><span class="legend-dot bg-success"></span> <b>Write</b> &mdash; full access to view and modify</span>
					</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px">How It Works</div>
					<div style="font-size:13px">
						User overrides take priority over role rules.
						Conditions can further restrict access (e.g. read-only after approval).
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Toolbar -->
	<div class="card toolbar-card mb-3">
		<div class="card-body d-flex gap-2 flex-wrap align-items-center py-2">

			<div class="d-flex align-items-center gap-2">
				<label class="text-muted" style="font-size:12px; white-space:nowrap">Mode:</label>
				<select id="mode" class="form-select form-select-sm" style="width:170px;">
					<option value="role" selected>Role Rules</option>
					<option value="user">User Overrides</option>
					<option value="effective">Effective Preview</option>
				</select>
			</div>

			<div class="vr d-none d-md-block"></div>

			<div class="d-flex align-items-center gap-2">
				<label class="text-muted" style="font-size:12px; white-space:nowrap">Group:</label>
				<select id="roleId" class="form-select form-select-sm" style="width:180px;">
					<option value="">Select user group...</option>
					<?php foreach (($arGroups ?? []) as $group): ?>
					<option value="<?= esc($group['id']); ?>">
						<?= esc(ucfirst($group['display_name'])); ?>
					</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div id="userIdWrap" class="d-flex align-items-center gap-2" style="display:none !important;">
				<label class="text-muted" style="font-size:12px; white-space:nowrap">User ID:</label>
				<input id="userId" class="form-control form-control-sm" style="width:120px;" placeholder="e.g. 42">
			</div>

			<div class="vr d-none d-md-block"></div>

			<button id="btnLoad" class="btn btn-sm btn-outline-primary">
				<i class="fas fa-sync-alt me-1"></i>Load
			</button>
			<button id="btnSave" class="btn btn-sm btn-primary">
				<i class="fas fa-save me-1"></i>Save
			</button>

			<span class="badge pill ms-auto mode-badge" id="modeBadge">
				<i class="fas fa-shield-alt me-1"></i>Role Rules
			</span>
		</div>
	</div>

	<!-- Matrix Table -->
	<div class="card border">
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead class="table-light" id="thead"></thead>
				<tbody id="tbody">
					<tr>
						<td colspan="6" class="text-center text-muted py-4">
							<i class="fas fa-hand-pointer me-1"></i>Select a user group and click <b>Load</b> to begin.
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<div class="card-footer bg-transparent">
			<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
				<div class="small text-muted">
					<i class="fas fa-info-circle me-1"></i>
					<b>Actions</b> (highlighted rows): Read = view logs/status, Write = execute the action.
					Conditional rules may further restrict permissions at runtime.
				</div>
				<div id="statSummary" class="d-flex gap-2"></div>
			</div>
		</div>
	</div>
</div>

<script>
const urlResources   = "<?= site_url('salesform-access/resources') ?>";
const urlRoleRules   = "<?= site_url('salesform-access/role-rules') ?>";
const urlRoleSave    = "<?= site_url('salesform-access/role-save') ?>";
const urlUserRules   = "<?= site_url('salesform-access/user-overrides') ?>";
const urlUserSave    = "<?= site_url('salesform-access/user-save') ?>";
const urlEffective   = "<?= site_url('salesform-access/effective') ?>";

let RES = [];
let MAP = {};
let EFF = {};

function permLabel(v){
	v = (v===null || typeof v==='undefined') ? null : parseInt(v,10);
	if (v === null || v === -1) return 'Not set';
	if (v === 0) return 'No Access';
	if (v === 1) return 'Read';
	if (v === 2) return 'Write';
	return String(v);
}

function badgeForPerm(v){
	v = (v===null || typeof v==='undefined') ? null : parseInt(v,10);
	if (v === null) return '<span class="badge bg-label-secondary">Not set</span>';
	if (v === 0)    return '<span class="badge bg-label-danger">No Access</span>';
	if (v === 1)    return '<span class="badge bg-label-warning">Read</span>';
	if (v === 2)    return '<span class="badge bg-label-success">Write</span>';
	return '<span class="badge bg-label-secondary">' + v + '</span>';
}

function sourceBadge(src){
	if (src === 'user') return '<span class="badge bg-label-primary">USER</span>';
	return '<span class="badge bg-label-secondary">ROLE</span>';
}

function permRadio(resourceId, perm){
	const name = 'perm_' + resourceId;
	return '<td class="text-center">' +
		'<input type="radio" class="perm-radio" name="' + name + '" value="' + perm + '"' +
		((MAP[resourceId]??0)===perm ? ' checked' : '') + '>' +
		'</td>';
}

function permRadioUser(resourceId, perm){
	const name = 'perm_' + resourceId;
	const cur  = (typeof MAP[resourceId] === 'undefined') ? -1 : MAP[resourceId];
	return '<td class="text-center">' +
		'<input type="radio" class="perm-radio" name="' + name + '" value="' + perm + '"' +
		(cur===perm ? ' checked' : '') + '>' +
		'</td>';
}

function updateModeBadge(){
	var mode = document.getElementById('mode').value;
	var badge = document.getElementById('modeBadge');
	if (mode === 'role') {
		badge.className = 'badge pill ms-auto mode-badge bg-primary';
		badge.innerHTML = '<i class="fas fa-shield-alt me-1"></i>Role Rules';
	} else if (mode === 'user') {
		badge.className = 'badge pill ms-auto mode-badge bg-info';
		badge.innerHTML = '<i class="fas fa-user me-1"></i>User Overrides';
	} else {
		badge.className = 'badge pill ms-auto mode-badge bg-success';
		badge.innerHTML = '<i class="fas fa-eye me-1"></i>Effective Preview';
	}
}

function updateStats(){
	var mode = document.getElementById('mode').value;
	var $el = document.getElementById('statSummary');

	if (mode === 'effective') {
		var noAccess = 0, read = 0, write = 0;
		Object.values(EFF).forEach(function(r){
			var p = parseInt(r.effective_perm, 10);
			if (p === 0) noAccess++;
			else if (p === 1) read++;
			else if (p === 2) write++;
		});
		$el.innerHTML =
			'<span class="badge bg-label-danger stat-pill rounded-pill">' + noAccess + ' No Access</span>' +
			'<span class="badge bg-label-warning stat-pill rounded-pill">' + read + ' Read</span>' +
			'<span class="badge bg-label-success stat-pill rounded-pill">' + write + ' Write</span>';
	} else {
		var total = RES.length;
		var set = Object.keys(MAP).length;
		$el.innerHTML =
			'<span class="badge bg-label-secondary stat-pill rounded-pill">' + set + ' / ' + total + ' configured</span>';
	}
}

function renderHead(){
	const mode = document.getElementById('mode').value;
	const th = document.getElementById('thead');

	if (mode === 'effective'){
		th.innerHTML =
			'<tr>' +
			'<th style="width:260px">Resource</th>' +
			'<th style="width:130px">Role</th>' +
			'<th style="width:150px">User Override</th>' +
			'<th style="width:140px">Effective</th>' +
			'<th style="width:120px">Source</th>' +
			'<th style="width:220px">Type</th>' +
			'</tr>';
		return;
	}

	const isUser = (mode === 'user');
	th.innerHTML =
		'<tr>' +
		'<th style="width:260px">Resource</th>' +
		(isUser ? '<th class="text-center" style="width:140px">Not set</th>' : '') +
		'<th class="text-center" style="width:120px"><span class="badge bg-label-danger">No Access</span></th>' +
		'<th class="text-center" style="width:120px"><span class="badge bg-label-warning">Read</span></th>' +
		'<th class="text-center" style="width:120px"><span class="badge bg-label-success">Write</span></th>' +
		'<th style="width:220px">Type</th>' +
		'</tr>';
}

function render(){
	renderHead();

	const mode = document.getElementById('mode').value;
	const $tb = document.getElementById('tbody');

	let html = '';
	let lastType = '';

	RES.forEach(function(r){
		if (lastType !== r.resource_type) {
			var colSpan = (mode === 'effective') ? 6 : ((mode === 'user') ? 6 : 5);
			html += '<tr class="type-section"><td colspan="' + colSpan + '" class="fw-semibold text-uppercase pt-3">' +
				'<i class="fas fa-folder-open me-1"></i>' + r.resource_type + '</td></tr>';
			lastType = r.resource_type;
		}

		var isAction = (r.resource_type === 'action');

		if (mode === 'effective'){
			var row = EFF[r.id] || {role_perm:0,user_perm:null,effective_perm:0,source:'role'};
			html += '<tr data-id="' + r.id + '"' + (isAction ? ' class="action-row"' : '') + '>' +
				'<td class="fw-semibold">' + (r.label ?? r.resource_key) + '</td>' +
				'<td>' + badgeForPerm(row.role_perm) + '</td>' +
				'<td>' + badgeForPerm(row.user_perm === null ? null : row.user_perm) + '</td>' +
				'<td><span class="badge bg-primary">' + permLabel(row.effective_perm) + '</span></td>' +
				'<td>' + sourceBadge(row.source) + '</td>' +
				'<td>' +
				'<span class="badge bg-label-secondary">' + r.resource_type + '</span> ' +
				'<span class="acl-code text-muted">' + r.resource_key + '</span>' +
				'</td></tr>';
			return;
		}

		if (mode === 'role'){
			html += '<tr data-id="' + r.id + '"' + (isAction ? ' class="action-row"' : '') + '>' +
				'<td class="fw-semibold">' + (r.label ?? r.resource_key) + '</td>' +
				permRadio(r.id, 0) +
				permRadio(r.id, 1) +
				permRadio(r.id, 2) +
				'<td>' +
				'<span class="badge bg-label-secondary">' + r.resource_type + '</span> ' +
				'<span class="acl-code text-muted">' + r.resource_key + '</span>' +
				'</td></tr>';
			return;
		}

		// user mode
		html += '<tr data-id="' + r.id + '"' + (isAction ? ' class="action-row"' : '') + '>' +
			'<td class="fw-semibold">' + (r.label ?? r.resource_key) + '</td>' +
			permRadioUser(r.id, -1) +
			permRadioUser(r.id, 0) +
			permRadioUser(r.id, 1) +
			permRadioUser(r.id, 2) +
			'<td>' +
			'<span class="badge bg-label-secondary">' + r.resource_type + '</span> ' +
			'<span class="acl-code text-muted">' + r.resource_key + '</span>' +
			'</td></tr>';
	});

	$tb.innerHTML = html || '<tr><td colspan="6" class="text-center text-muted py-4">No resources found.</td></tr>';
	updateStats();
}

async function loadResources(){
	const res = await fetch(urlResources).then(r=>r.json());
	RES = res.rows || [];
}

async function loadRules(){
	const mode = document.getElementById('mode').value;
	const roleId = document.getElementById('roleId').value;
	const userId = document.getElementById('userId').value;

	if (!roleId) { show_error_alert('Please select a user group first.'); return; }

	MAP = {};
	EFF = {};

	if (mode === 'role') {
		const res = await fetch(urlRoleRules + '?role_id=' + encodeURIComponent(roleId)).then(r=>r.json());
		MAP = res.map || {};
		return;
	}

	if (!userId) { show_error_alert('Please enter a User ID.'); return; }

	if (mode === 'user') {
		const res = await fetch(urlUserRules + '?user_id=' + encodeURIComponent(userId)).then(r=>r.json());
		MAP = res.map || {};
		return;
	}

	// effective
	const res = await fetch(urlEffective + '?role_id=' + encodeURIComponent(roleId) + '&user_id=' + encodeURIComponent(userId))
				.then(r=>r.json());

	(res.rows || []).forEach(function(row){
		EFF[row.resource_id] = {
			role_perm: parseInt(row.role_perm ?? 0, 10),
			user_perm: (row.user_perm === null || typeof row.user_perm === 'undefined') ? null : parseInt(row.user_perm,10),
			effective_perm: parseInt(row.effective_perm ?? 0, 10),
			source: row.source || 'role'
		};
	});
}

function collectRules(){
	const rules = {};
	document.querySelectorAll('#tbody tr[data-id]').forEach(function(tr){
		const id = tr.getAttribute('data-id');
		const checked = tr.querySelector('input[type=radio]:checked');
		if (!checked) return;
		rules[id] = parseInt(checked.value, 10);
	});
	return rules;
}

async function saveRules(){
	const mode = document.getElementById('mode').value;

	if (mode === 'effective') {
		$.alert({
			title: 'Read Only',
			content: 'Effective Preview is read-only. Switch to <b>Role Rules</b> or <b>User Overrides</b> mode to make changes.',
			type: 'blue'
		});
		return;
	}

	const roleId = document.getElementById('roleId').value;
	const userId = document.getElementById('userId').value;
	if (!roleId) { show_error_alert('Please select a user group first.'); return; }
	if (mode === 'user' && !userId) {
		show_error_alert('Please enter a User ID.');
		return;
	}

	var $btn = $('#btnSave');
	$btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');

	const rules = collectRules();
	const fd = new FormData();
	fd.append('rules', JSON.stringify(rules));

	let url = '';
	if (mode === 'role') {
		url = urlRoleSave;
		fd.append('role_id', roleId);
	} else {
		url = urlUserSave;
		fd.append('user_id', userId);
	}

	try {
		const res = await fetch(url, {method:'POST', body:fd}).then(r=>r.json());
		if (res.ok) show_success_alert('Access rules saved successfully.');
		else show_error_alert('Save failed. Please try again.');
	} catch(e) {
		show_error_alert('Network error. Please try again.');
	} finally {
		$btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i>Save');
	}
}

document.getElementById('mode').addEventListener('change', async function(){
	const mode = this.value;

	document.getElementById('userIdWrap').style.display = (mode !== 'role') ? 'flex' : 'none';
	document.getElementById('btnSave').style.display = (mode === 'effective') ? 'none' : '';

	updateModeBadge();

	// Auto-reload if we have the required inputs
	var roleId = document.getElementById('roleId').value;
	if (roleId) {
		if (mode === 'role' || document.getElementById('userId').value) {
			await loadRules();
		}
	}
	render();
});

document.getElementById('btnLoad').addEventListener('click', async function(){
	await loadRules();
	render();
});

document.getElementById('btnSave').addEventListener('click', saveRules);

(async function init(){
	await loadResources();
	updateModeBadge();
	render();
})();
</script>

<?= $this->endSection(); ?>
