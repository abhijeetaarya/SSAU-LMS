<?= $this->extend('template/index'); ?>
<?= $this->section('content'); ?>

<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.toolbar-card { border: 1px solid #e9ecef; border-radius: 12px; }
.pill { border-radius: 999px; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
.cond-row td { vertical-align: middle; }
.cond-row.disabled-row { opacity: .55; }
</style>

<div class="container-xxl py-3">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h4 class="mb-1">Salesform Condition Rules</h4>
			<div class="text-muted">
				Define conditional rules that dynamically change access at runtime.
				For example, make pricing <b>read-only after quotation approval</b>,
				or <b>deny access</b> to a section when the lead is locked.
			</div>
		</div>
		<div class="d-flex gap-2 flex-wrap">
			<a href="<?= base_url('salesform-access') ?>" class="btn btn-sm btn-outline-primary">
				<i class="fas fa-shield-alt me-1"></i>Access Matrix
			</a>
			<a href="<?= base_url('master') ?>" class="btn btn-sm btn-outline-danger">
				<i class="fas fa-arrow-left me-1"></i>Back
			</a>
		</div>
	</div>

	<!-- How It Works -->
	<div class="row g-3 mb-3">
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px"><i class="fas fa-ban text-danger me-1"></i>Deny</div>
					<div style="font-size:13px">Completely blocks access. The section/action becomes unavailable regardless of role permissions.</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px"><i class="fas fa-eye text-warning me-1"></i>Read-only</div>
					<div style="font-size:13px">Downgrades Write to Read. Users can view data but cannot make changes when the condition is met.</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px"><i class="fas fa-check-circle text-success me-1"></i>Allow</div>
					<div style="font-size:13px">Keeps the existing permission unchanged. Useful as an explicit pass-through in a rule chain.</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Toolbar -->
	<div class="card toolbar-card mb-3">
		<div class="card-body d-flex gap-2 flex-wrap align-items-center py-2">
			<div class="d-flex align-items-center gap-2">
				<label class="text-muted" style="font-size:12px; white-space:nowrap">Resource:</label>
				<select id="resourceId" class="form-select form-select-sm" style="width:300px;">
					<option value="">Select a section or action...</option>
				</select>
			</div>
			<div class="vr d-none d-md-block"></div>
			<button class="btn btn-sm btn-outline-primary" id="btnLoad">
				<i class="fas fa-sync-alt me-1"></i>Load
			</button>
			<button class="btn btn-sm btn-primary" id="btnAdd">
				<i class="fas fa-plus me-1"></i>Add Condition
			</button>
			<span class="badge bg-dark pill ms-auto" id="condCount">0 conditions</span>
		</div>
	</div>

	<!-- Conditions Table -->
	<div class="card border">
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th style="width:50px">#</th>
						<th style="width:200px">Field</th>
						<th style="width:150px">Operator</th>
						<th style="width:200px">Value</th>
						<th style="width:140px">Effect</th>
						<th>Message</th>
						<th style="width:80px" class="text-center">Active</th>
						<th style="width:80px">Order</th>
						<th style="width:160px">Actions</th>
					</tr>
				</thead>
				<tbody id="tbody">
					<tr>
						<td colspan="9" class="text-center text-muted py-4">
							<i class="fas fa-hand-pointer me-1"></i>Select a resource above and click <b>Load</b> to see its conditions.
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<div class="card-footer bg-transparent">
			<div class="small text-muted">
				<i class="fas fa-info-circle me-1"></i>
				<b>Operators:</b>
				<code>=</code> <code>!=</code> <code>contains</code> <code>starts_with</code> <code>ends_with</code>
				<code>in</code> <code>not_in</code> <code>empty</code> <code>not_empty</code>
				&mdash; For <code>in</code> / <code>not_in</code>, enter comma-separated values.
			</div>
		</div>
	</div>
</div>

<script>
const URL_RESOURCES = "<?= site_url('salesform-access/resources') ?>";
const URL_FIELDS    = "<?= site_url('salesform-access/condition-fields') ?>";
const URL_CONDS     = "<?= site_url('salesform-access/conditions') ?>";
const URL_SAVE      = "<?= site_url('salesform-access/conditions-save') ?>";
const URL_DELETE    = "<?= site_url('salesform-access/conditions-delete') ?>";

let RESOURCES = [];
let FIELDS = [];
let CONDITIONS = [];

function esc(s){
	s = (s===null || typeof s==='undefined') ? '' : String(s);
	return s.replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; });
}

function safeJson(s){ try { return s ? JSON.parse(s) : {}; } catch(e){ return {}; } }

function optionList(list, selected){
	return list.map(function(o){
		return '<option value="' + esc(o.key) + '"' + (o.key===selected?' selected':'') + '>' + esc(o.label) + '</option>';
	}).join('');
}

function opOptions(selected){
	var ops = [
		{key:'=', label:'Equals (=)'},
		{key:'!=', label:'Not Equals (!=)'},
		{key:'contains', label:'Contains'},
		{key:'starts_with', label:'Starts With'},
		{key:'ends_with', label:'Ends With'},
		{key:'in', label:'In (comma list)'},
		{key:'not_in', label:'Not In (comma list)'},
		{key:'empty', label:'Is Empty'},
		{key:'not_empty', label:'Is Not Empty'},
	];
	return optionList(ops, selected || '=');
}

function effectOptions(selected){
	var eff = [
		{key:'deny', label:'Deny'},
		{key:'readonly', label:'Read-only'},
		{key:'allow', label:'Allow'},
	];
	return optionList(eff, selected || 'readonly');
}

function updateCondCount(){
	$('#condCount').text(CONDITIONS.length + ' condition' + (CONDITIONS.length !== 1 ? 's' : ''));
}

function render(){
	var tb = document.getElementById('tbody');

	if (!CONDITIONS.length){
		tb.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">' +
			'<i class="fas fa-inbox me-1"></i>No conditions defined for this resource. Click <b>Add Condition</b> to create one.' +
			'</td></tr>';
		updateCondCount();
		return;
	}

	var html = '';
	CONDITIONS.forEach(function(c, i){
		var cfg = safeJson(c.config_json);
		var effect = cfg.effect || 'readonly';
		var msg = cfg.message || '';
		var isEnabled = parseInt(c.is_enabled||0,10) === 1;
		var isNew = (parseInt(c.id,10) === 0);

		html +=
			'<tr data-id="' + c.id + '" class="cond-row' + (!isEnabled ? ' disabled-row' : '') + '">' +
			'<td class="text-muted">' + (i+1) + (isNew ? ' <span class="badge bg-label-info">new</span>' : '') + '</td>' +
			'<td>' +
			'  <select class="form-select form-select-sm js-field">' +
			     optionList(FIELDS, c.condition_field || '') +
			'  </select>' +
			'</td>' +
			'<td>' +
			'  <select class="form-select form-select-sm js-op">' +
			     opOptions(c.condition_operator || '=') +
			'  </select>' +
			'</td>' +
			'<td>' +
			'  <input type="text" class="form-control form-control-sm js-val" value="' + esc(c.condition_value ?? '') + '">' +
			'  <div class="form-text js-hint" style="display:none; font-size:11px">Comma-separated values.</div>' +
			'</td>' +
			'<td>' +
			'  <select class="form-select form-select-sm js-effect">' +
			     effectOptions(effect) +
			'  </select>' +
			'</td>' +
			'<td>' +
			'  <input type="text" class="form-control form-control-sm js-msg" value="' + esc(msg) + '" placeholder="Shown to user (optional)">' +
			'</td>' +
			'<td class="text-center">' +
			'  <input type="checkbox" class="form-check-input js-enabled"' + (isEnabled ? ' checked' : '') + '>' +
			'</td>' +
			'<td>' +
			'  <input type="number" class="form-control form-control-sm js-order" value="' + esc(c.sort_order ?? 0) + '" style="width:60px">' +
			'</td>' +
			'<td>' +
			'  <div class="d-flex gap-1">' +
			'    <button class="btn btn-sm btn-primary js-save" title="Save"><i class="fas fa-save"></i></button>' +
			'    <button class="btn btn-sm btn-outline-danger js-del" title="Delete"><i class="fas fa-trash"></i></button>' +
			'  </div>' +
			'</td>' +
			'</tr>';
	});

	tb.innerHTML = html;

	document.querySelectorAll('#tbody tr[data-id]').forEach(function(tr){
		var op = tr.querySelector('.js-op');
		var val = tr.querySelector('.js-val');
		var hint = tr.querySelector('.js-hint');

		var refresh = function(){
			var v = op.value;
			var needsValue = !(v === 'empty' || v === 'not_empty');
			val.style.display = needsValue ? '' : 'none';
			hint.style.display = (v === 'in' || v === 'not_in') ? '' : 'none';
		};

		op.addEventListener('change', refresh);
		refresh();

		tr.querySelector('.js-save').addEventListener('click', function(){ saveRow(tr); });
		tr.querySelector('.js-del').addEventListener('click', function(){ delRow(tr); });

		// Toggle disabled-row class on enabled change
		tr.querySelector('.js-enabled').addEventListener('change', function(){
			tr.classList.toggle('disabled-row', !this.checked);
		});
	});

	updateCondCount();
}

async function loadResources(){
	var res = await fetch(URL_RESOURCES).then(function(r){ return r.json(); });
	RESOURCES = res.rows || [];

	var sel = document.getElementById('resourceId');
	sel.innerHTML = '<option value="">Select a section or action...</option>' + RESOURCES.map(function(r){
		var label = r.resource_type.toUpperCase() + ' \u2022 ' + (r.label || r.resource_key) + ' (' + r.resource_key + ')';
		return '<option value="' + r.id + '">' + esc(label) + '</option>';
	}).join('');
}

async function loadFields(){
	var res = await fetch(URL_FIELDS).then(function(r){ return r.json(); });
	FIELDS = res.rows || [];
}

async function loadConditions(){
	var resourceId = document.getElementById('resourceId').value;
	if (!resourceId) { show_error_alert('Please select a resource first.'); return; }

	var res = await fetch(URL_CONDS + '?resource_id=' + encodeURIComponent(resourceId)).then(function(r){ return r.json(); });
	CONDITIONS = (res.rows || []);
	render();
}

function addRow(){
	var resourceId = document.getElementById('resourceId').value;
	if (!resourceId) { show_error_alert('Please select a resource first.'); return; }

	CONDITIONS.unshift({
		id: 0,
		resource_id: parseInt(resourceId,10),
		condition_key: 'rule_' + Date.now(),
		condition_field: (FIELDS[0]?.key || ''),
		condition_operator: '=',
		condition_value: '',
		sort_order: 0,
		config_json: JSON.stringify({effect:'readonly', message:''}),
		is_enabled: 1,
	});

	render();
}

function collect(tr){
	var id = parseInt(tr.getAttribute('data-id'), 10);
	var resourceId = parseInt(document.getElementById('resourceId').value, 10);

	var field = tr.querySelector('.js-field').value;
	var op    = tr.querySelector('.js-op').value;
	var vEl   = tr.querySelector('.js-val');
	var val   = (op==='empty' || op==='not_empty') ? '' : (vEl ? vEl.value : '');

	var effect = tr.querySelector('.js-effect').value;
	var msg    = tr.querySelector('.js-msg').value;

	var enabled = tr.querySelector('.js-enabled').checked ? 1 : 0;
	var order   = parseInt(tr.querySelector('.js-order').value || '0', 10);

	var old = CONDITIONS.find(function(x){ return parseInt(x.id,10) === id; }) || {};
	var condition_key = old.condition_key || ('rule_' + Date.now());

	return {
		id: id,
		resource_id: resourceId,
		condition_key: condition_key,
		condition_field: field,
		condition_operator: op,
		condition_value: val,
		sort_order: order,
		is_enabled: enabled,
		config_json: JSON.stringify({effect: effect, message: msg}),
	};
}

async function saveRow(tr){
	var $btn = $(tr).find('.js-save');
	$btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

	var p = collect(tr);
	var fd = new FormData();
	Object.keys(p).forEach(function(k){ fd.append(k, p[k]); });

	try {
		var res = await fetch(URL_SAVE, {method:'POST', body:fd}).then(function(r){ return r.json(); });
		if (!res.ok) { show_error_alert(res.msg || 'Save failed.'); return; }
		show_success_alert('Condition saved.');
		await loadConditions();
	} catch(e) {
		show_error_alert('Network error.');
	} finally {
		$btn.prop('disabled', false).html('<i class="fas fa-save"></i>');
	}
}

async function delRow(tr){
	var id = parseInt(tr.getAttribute('data-id'), 10);

	// unsaved row — just remove from array
	if (!id){
		CONDITIONS = CONDITIONS.filter(function(x){ return parseInt(x.id,10) !== 0; });
		render();
		return;
	}

	$.confirm({
		title: 'Delete Condition',
		content: 'Are you sure you want to delete this condition rule? This cannot be undone.',
		type: 'red',
		typeAnimated: true,
		buttons: {
			confirm: {
				text: '<i class="fas fa-trash me-1"></i>Yes, Delete',
				btnClass: 'btn-danger',
				action: async function(){
					var fd = new FormData();
					fd.append('id', id);

					try {
						var res = await fetch(URL_DELETE, {method:'POST', body:fd}).then(function(r){ return r.json(); });
						if (!res.ok) { show_error_alert(res.msg || 'Delete failed.'); return; }
						show_success_alert('Condition deleted.');
						await loadConditions();
					} catch(e) {
						show_error_alert('Network error.');
					}
				}
			},
			cancel: { text: 'Cancel' }
		}
	});
}

document.getElementById('btnLoad').addEventListener('click', loadConditions);
document.getElementById('resourceId').addEventListener('change', loadConditions);
document.getElementById('btnAdd').addEventListener('click', addRow);

(async function init(){
	await loadResources();
	await loadFields();
})();
</script>

<?= $this->endSection(); ?>
