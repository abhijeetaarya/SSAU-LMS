<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<?php
$groups        = $groups ?? [];
$hasFullAccess = $hasFullAccess ?? false;
$userRoleId    = $userRoleId ?? 0;
?>
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css'); ?>">

<div class="container-xxl flex-grow-1 container-p-y">
<div class="row">
<div class="col-12">
	<div class="card">
		<div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
			<div>
				<h5 class="mb-1"><?= esc($title ?? 'Individual Status') ?></h5>
				<p class="text-muted small mb-0">Manage role-based lead statuses</p>
			</div>
			<div class="d-flex gap-2 align-items-center">
				<select id="filterRole" class="form-select form-select-sm" style="width:180px;">
					<?php if ($hasFullAccess): ?>
					<option value="">All Roles</option>
					<?php endif; ?>
					<?php foreach ($groups as $g): ?>
					<?php if ($hasFullAccess || (int) $g['id'] === $userRoleId): ?>
					<option value="<?= (int) $g['id'] ?>" <?= (!$hasFullAccess && (int) $g['id'] === $userRoleId) ? 'selected' : '' ?>><?= esc($g['display_name']) ?></option>
					<?php endif; ?>
					<?php endforeach; ?>
				</select>
				<button class="btn btn-primary btn-sm" id="btnAdd">
					<i class="ri-add-line me-1"></i> Add Status
				</button>
			</div>
		</div>
		<div class="card-body pt-0">
			<div class="table-responsive">
				<table id="statusTable" class="table table-sm align-middle" style="width:100%;">
					<thead class="table-light">
						<tr>
							<th style="width:50px;">ID</th>
							<th>Role</th>
							<th>Status</th>
							<th>Code</th>
							<th style="width:70px;">Order</th>
							<th style="width:80px;">Active</th>
							<th>Flags</th>
							<th style="width:90px;" class="text-center">Actions</th>
						</tr>
					</thead>
					<tbody></tbody>
				</table>
			</div>
		</div>
	</div>
</div>
</div>
</div>

<!-- ═══════════ Offcanvas Form ═══════════ -->
<div class="offcanvas offcanvas-end" id="statusOffcanvas" tabindex="-1" style="width:420px;">
	<div class="offcanvas-header border-bottom py-3">
		<h6 class="offcanvas-title mb-0" id="offcanvasTitle">Add Status</h6>
		<button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
	</div>
	<div class="offcanvas-body">
		<form id="frmStatus" autocomplete="off">
			<?= csrf_field() ?>
			<input type="hidden" name="id" id="fId" value="0">

			<div class="mb-3">
				<label class="form-label small">Role <span class="text-danger">*</span></label>
				<select name="role_id" id="fRoleId" class="form-select form-select-sm" required>
					<option value="">Select Role</option>
					<?php foreach ($groups as $g): ?>
					<?php if ($hasFullAccess || (int) $g['id'] === $userRoleId): ?>
					<option value="<?= (int) $g['id'] ?>"><?= esc($g['display_name']) ?></option>
					<?php endif; ?>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback" data-field="role_id"></div>
			</div>

			<div class="mb-3">
				<label class="form-label small">Status Name <span class="text-danger">*</span></label>
				<input type="text" name="status_name" id="fName" class="form-control form-control-sm" required maxlength="100">
				<div class="invalid-feedback" data-field="status_name"></div>
			</div>

			<div class="row g-3 mb-3">
				<div class="col-7">
					<label class="form-label small">Code</label>
					<input type="text" name="status_code" id="fCode" class="form-control form-control-sm" maxlength="50" placeholder="auto-generated if empty">
					<div class="invalid-feedback" data-field="status_code"></div>
				</div>
				<div class="col-5">
					<label class="form-label small">Color</label>
					<div class="d-flex align-items-center gap-2">
						<input type="color" name="status_color" id="fColor" class="form-control form-control-color form-control-sm" value="#6c757d" style="width:40px;height:32px;">
						<span class="badge" id="colorPreview" style="background:#6c757d;color:#fff;">Preview</span>
					</div>
				</div>
			</div>

			<div class="row g-3 mb-3">
				<div class="col-6">
					<label class="form-label small">Display Order</label>
					<input type="number" name="display_order" id="fOrder" class="form-control form-control-sm" value="0" min="0">
				</div>
				<div class="col-6">
					<label class="form-label small d-block">Default?</label>
					<div class="form-check form-switch mt-1">
						<input class="form-check-input" type="checkbox" name="is_default" id="fDefault" value="1">
						<label class="form-check-label small" for="fDefault">Set as default for this role</label>
					</div>
				</div>
			</div>

			<div class="mb-3">
				<label class="form-label small d-block">Options</label>
				<div class="d-flex flex-wrap gap-3">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="is_active" id="fActive" value="1" checked>
						<label class="form-check-label small" for="fActive">Active</label>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="allow_remark" id="fRemark" value="1">
						<label class="form-check-label small" for="fRemark">Require Remark</label>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="send_notification" id="fNotify" value="1">
						<label class="form-check-label small" for="fNotify">Send Notification</label>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="is_closure_status" id="fClosure" value="1">
						<label class="form-check-label small" for="fClosure">Closure Status</label>
					</div>
				</div>
			</div>

			<div class="d-flex gap-2 mt-4">
				<button type="submit" class="btn btn-primary btn-sm flex-fill" id="btnSave">
					<i class="ri-save-line me-1"></i> Save
				</button>
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="offcanvas">Cancel</button>
			</div>
		</form>
	</div>
</div>

<!-- ═══════════ Scripts ═══════════ -->
<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script>
$(function(){

	var DT_URL     = '<?= site_url("master/individual-status/datatable") ?>';
	var GET_URL    = '<?= site_url("master/individual-status/get") ?>';
	var SAVE_URL   = '<?= site_url("master/individual-status/save") ?>';
	var TOGGLE_URL = '<?= site_url("master/individual-status/toggle") ?>';

	// ─── DataTable ───
	var dt = $('#statusTable').DataTable({
		processing: true,
		serverSide: true,
		ajax: {
			url: DT_URL,
			type: 'POST',
			data: function(d) {
				d.role_id = $('#filterRole').val() || '';
			}
		},
		columns: [
			{ width: '50px' },
			null,
			null,
			null,
			{ width: '70px', className: 'text-center' },
			{ width: '80px', className: 'text-center' },
			null,
			{ width: '90px', className: 'text-center', orderable: false, searchable: false }
		],
		order: [[4, 'asc']],
		pageLength: 25,
		language: {
			emptyTable: '<div class="text-muted py-3">No statuses found. Click "Add Status" to create one.</div>',
			processing: '<div class="spinner-border spinner-border-sm text-primary"></div>'
		},
		dom: '<"row align-items-center mb-3"<"col-sm-6"l><"col-sm-6"f>>rt<"row align-items-center mt-3"<"col-sm-5"i><"col-sm-7"p>>'
	});

	// Role filter
	$('#filterRole').on('change', function(){ dt.draw(); });

	// ─── Offcanvas ───
	var offcanvasEl = document.getElementById('statusOffcanvas');
	var offcanvas   = new bootstrap.Offcanvas(offcanvasEl);

	function resetForm() {
		$('#frmStatus')[0].reset();
		$('#fId').val(0);
		$('#fColor').val('#6c757d');
		$('#colorPreview').css('background', '#6c757d').text('Preview');
		$('#fActive').prop('checked', true);
		$('#frmStatus .is-invalid').removeClass('is-invalid');
		$('#frmStatus .invalid-feedback').text('');
	}

	// Add button
	$('#btnAdd').on('click', function(){
		resetForm();
		$('#offcanvasTitle').text('Add Status');
		// Pre-select role if filter is active
		var filterRole = $('#filterRole').val();
		if (filterRole) $('#fRoleId').val(filterRole);
		offcanvas.show();
	});

	// Edit button
	$('#statusTable').on('click', '.js-edit', function(){
		var id = $(this).data('id');
		resetForm();
		$('#offcanvasTitle').text('Edit Status');

		$.get(GET_URL + '/' + id, function(res){
			if (res.error !== 'No') { show_error_alert(res.message); return; }
			var d = res.data;
			$('#fId').val(d.id);
			$('#fRoleId').val(d.role_id);
			$('#fName').val(d.status_name);
			$('#fCode').val(d.status_code);
			$('#fColor').val(d.status_color || '#6c757d');
			$('#colorPreview').css('background', d.status_color || '#6c757d').text(d.status_name);
			$('#fOrder').val(d.display_order);
			$('#fDefault').prop('checked', parseInt(d.is_default));
			$('#fActive').prop('checked', parseInt(d.is_active));
			$('#fRemark').prop('checked', parseInt(d.allow_remark));
			$('#fNotify').prop('checked', parseInt(d.send_notification));
			$('#fClosure').prop('checked', parseInt(d.is_closure_status));
			offcanvas.show();
		}, 'json');
	});

	// Toggle
	$('#statusTable').on('click', '.js-toggle', function(){
		var id = $(this).data('id');
		$.confirm({
			title: 'Confirm',
			content: 'Toggle this status active/inactive?',
			type: 'blue',
			buttons: {
				confirm: {
					text: 'Yes',
					btnClass: 'btn-primary',
					action: function(){
						$.post(TOGGLE_URL, { id: id }, function(res){
							if (res.error === 'No') { show_success_alert(res.message); dt.draw(false); }
							else show_error_alert(res.message);
						}, 'json');
					}
				},
				cancel: function(){}
			}
		});
	});

	// Color preview
	$('#fColor').on('input', function(){
		$('#colorPreview').css('background', this.value);
	});
	$('#fName').on('input', function(){
		var name = $(this).val().trim() || 'Preview';
		$('#colorPreview').text(name);
	});

	// ─── Save form ───
	$('#frmStatus').on('submit', function(e){
		e.preventDefault();
		var $form = $(this), $btn = $('#btnSave');

		$form.find('.is-invalid').removeClass('is-invalid');
		$form.find('.invalid-feedback').text('');

		$btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

		$.ajax({
			url: SAVE_URL,
			type: 'POST',
			data: $form.serialize(),
			dataType: 'json',
			success: function(res){
				if (res.error === 'No') {
					show_success_alert(res.message);
					offcanvas.hide();
					dt.draw(false);
				} else {
					if (res.errors && typeof res.errors === 'object') {
						Object.keys(res.errors).forEach(function(field){
							$form.find('[name="'+field+'"]').addClass('is-invalid');
							$form.find('.invalid-feedback[data-field="'+field+'"]').text(res.errors[field]).show();
						});
					}
					show_error_alert(res.message);
				}
			},
			error: function(){ show_error_alert('Something went wrong.'); },
			complete: function(){ $btn.prop('disabled', false).html('<i class="ri-save-line me-1"></i> Save'); }
		});
	});

});
</script>
<?php echo $this->endSection(); ?>
