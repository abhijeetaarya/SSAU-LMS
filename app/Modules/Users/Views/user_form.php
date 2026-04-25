<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<?php
$actorIsVendor = auth()->user()->inGroup('vendor');
$forcedVendorId = auth()->user()->vendor_id;
$isEdit = !empty($user);
$userId = $isEdit ? ($user->id ?? 0) : 0;
?>
<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row gy-6">
		<div class="col-lg-12">
			<div class="card mb-3">
				<div class="card-header">
					<div class="d-flex justify-content-between align-items-center flex-wrap">
						<h5 class="m-0 me-2"><?= esc($title ?? 'Create User'); ?></h5>
						<a href="<?= base_url('users'); ?>" class="btn btn-sm btn-outline-warning">Back</a>
					</div>
				</div>
			</div>
			<?php if (session('errors')): ?>
				<div class="alert alert-danger">
					<ul class="mb-0">
						<?php foreach (session('errors') as $error): ?>
							<li><?= esc($error); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<div class="card">
				<div class="card-body">
					<form action="<?= $action; ?>" method="post" id="user_form" autocomplete="off">
						<?= csrf_field(); ?>
						<input type="hidden" name="id" value="<?= $userId ?>">
						<div class="row mb-3">
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<input type="text" name="first_name" value="<?= old('first_name', $user->first_name ?? '') ?>" class="form-control form-control-sm" placeholder="First name" required>
									<label class="form-label">First name <span class="text-danger">*</span></label>
									<div class="invalid-feedback d-block" data-field="first_name"></div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<input type="text" name="last_name" value="<?= old('last_name', $user->last_name ?? '') ?>" class="form-control form-control-sm" placeholder="Last name" required>
									<label class="form-label">Last name <span class="text-danger">*</span></label>
									<div class="invalid-feedback d-block" data-field="last_name"></div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<input type="text" name="alias_name" value="<?= old('alias_name', $user->alias_name ?? '') ?>" class="form-control form-control-sm" placeholder="Alias name" required data-check-unique="alias_name">
									<label class="form-label">Alias name <span class="text-danger">*</span></label>
									<div class="invalid-feedback d-block" data-field="alias_name"></div>
								</div>
							</div>
						</div>
						<div class="row mb-3">
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<input type="email" name="email" value="<?= old('email', $user->email ?? '') ?>" class="form-control form-control-sm" placeholder="Email" required data-check-unique="email">
									<label class="form-label">Email <span class="text-danger">*</span></label>
									<input type="hidden" name="old_email" value="<?= $user->email ?? '' ?>">
									<div class="invalid-feedback d-block" data-field="email"></div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<input type="text" name="username" value="<?= old('username', $user->username ?? '') ?>" class="form-control form-control-sm" placeholder="Username" required data-check-unique="username" autocomplete="off">
									<label class="form-label">Username <span class="text-danger">*</span></label>
									<small class="text-muted">Letters, numbers and dots only. Min 3 chars.</small>
									<div class="invalid-feedback d-block" data-field="username"></div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<input type="text" name="phone_no" value="<?= old('phone_no', $user->phone_no ?? '') ?>" class="form-control form-control-sm only-decimal" placeholder="Phone No" required>
									<label class="form-label">Phone No <span class="text-danger">*</span></label>
									<div class="invalid-feedback d-block" data-field="phone_no"></div>
								</div>
							</div>
						</div>
						<div class="row mb-3">
							<?php if ($actorIsVendor): ?>
							<input type="hidden" name="vendor_id" value="<?= (int)$forcedVendorId ?>">
							<?php else: ?>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<select name="vendor_id" class="form-select form-control form-control-sm" required>
										<option value="">Select Vendor</option>
										<?php foreach (($vendors ?? []) as $vendor): ?>
										  <option value="<?= esc($vendor['id']); ?>"
											<?= set_select('vendor_id', $vendor['id'], $isEdit && (int)$user->vendor_id === (int)$vendor['id']); ?>>
											<?= esc($vendor['name']); ?>
										  </option>
										<?php endforeach; ?>
									</select>
									<label class="form-label">Vendor <span class="text-danger">*</span></label>
									<div class="invalid-feedback d-block" data-field="vendor_id"></div>
								</div>
							</div>
							<?php endif; ?>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline">
									<?php if ($actorIsVendor): ?>
									<input type="hidden" name="group" value="agent">
									<input type="text" class="form-control form-control-sm" value="Agent" disabled>
									<?php else: ?>
									<?php
									$currentGroup = old('group');
									if (!$currentGroup && !empty($userGroups)) $currentGroup = $userGroups[0];
									?>
									<select name="group" class="form-select form-control form-control-sm" required>
										<option value="">Select Role</option>
										<?php foreach (($groups ?? []) as $g): ?>
										<?php $selected = ($currentGroup === $g['name']); ?>
										<option value="<?= esc($g['name']); ?>" <?= $selected ? 'selected' : ''; ?>>
										<?= esc(ucfirst($g['display_name'])); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<?php endif; ?>
									<label class="form-label">Role / Group <span class="text-danger">*</span></label>
									<div class="invalid-feedback d-block" data-field="group"></div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="form-floating form-floating-outline position-relative">
									<input type="password" name="password" value="" class="form-control form-control-sm" placeholder="Password" id="inputPassword" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
									<label class="form-label">Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
									<span class="position-absolute" style="right:12px;top:50%;transform:translateY(-50%);cursor:pointer;z-index:5;" id="togglePassword">
										<i class="ri-eye-off-line text-muted" id="togglePasswordIcon"></i>
									</span>
									<?php if ($isEdit): ?>
									<small class="text-muted">Leave blank to keep current password.</small>
									<?php else: ?>
									<small class="text-muted">Min 8 characters.</small>
									<?php endif; ?>
									<div class="invalid-feedback d-block" data-field="password"></div>
								</div>
							</div>
						</div>

						<?php if (!empty($availableModules)): ?>
						<div class="row mb-3">
							<div class="col-md-12">
								<label class="form-label fw-bold mb-2"><i class="fas fa-cubes me-1 text-primary"></i> Module Access</label>
								<div class="d-flex flex-wrap gap-3">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" checked disabled>
										<label class="form-check-label">
											<i class="fas fa-sun text-warning me-1"></i> Solar <small class="text-muted">(default)</small>
										</label>
									</div>
									<?php foreach ($availableModules as $key => $mod): ?>
									<div class="form-check">
										<input class="form-check-input" type="checkbox"
											   name="modules[]" value="<?= esc($key) ?>"
											   id="module_<?= esc($key) ?>"
											   <?= in_array($key, $moduleAccess ?? [], true) ? 'checked' : '' ?>>
										<label class="form-check-label" for="module_<?= esc($key) ?>">
											<i class="<?= esc($mod['icon']) ?> me-1"></i> <?= esc($mod['label']) ?>
										</label>
									</div>
									<?php endforeach; ?>
								</div>
								<small class="text-muted d-block mt-1">Select which application modules this user can access.</small>
							</div>
						</div>
						<?php endif; ?>

						<div class="mt-3 text-center">
							<button type="submit" class="btn btn-primary" id="btnSave">
								<?= $isEdit ? 'Update User' : 'Save User' ?>
							</button>
							<a href="<?= site_url('users'); ?>" class="btn btn-outline-danger">Cancel</a>
						</div>
					</form>
				</div>
			</div>
		</div>
    </div>
</div>
<script>
$(function(){

	var isEdit   = <?= $isEdit ? 'true' : 'false' ?>;
	var userId   = <?= (int) $userId ?>;
	var uniqueOk = { username: true, alias_name: true, email: true };

	// ─── Toggle password visibility ───
	$('#togglePassword').on('click', function(){
		var $inp  = $('#inputPassword');
		var $icon = $('#togglePasswordIcon');
		if ($inp.attr('type') === 'password') {
			$inp.attr('type', 'text');
			$icon.removeClass('ri-eye-off-line').addClass('ri-eye-line');
		} else {
			$inp.attr('type', 'password');
			$icon.removeClass('ri-eye-line').addClass('ri-eye-off-line');
		}
	});

	// ─── Inline uniqueness check ───
	function checkUnique(field, value, id) {
		if (!value) return Promise.resolve({ ok: true, message: '' });
		return $.post('<?= base_url("users/check-unique"); ?>', { field: field, value: value, id: id })
			.then(function(res){ return res; });
	}

	function showFieldStatus($input, fieldName, res) {
		var $fb = $input.closest('.form-floating').find('[data-field="' + fieldName + '"]');
		if (res.ok) {
			$input.removeClass('is-invalid').addClass('is-valid');
			$fb.text('').hide();
			uniqueOk[fieldName] = true;
		} else {
			$input.removeClass('is-valid').addClass('is-invalid');
			$fb.text(res.message || fieldName + ' is already taken.').show();
			uniqueOk[fieldName] = false;
		}
	}

	// Attach blur handlers for unique fields
	$('[data-check-unique]').on('blur', function(){
		var $inp  = $(this);
		var field = $inp.data('check-unique');
		var val   = $inp.val().trim();
		if (!val) {
			$inp.removeClass('is-valid is-invalid');
			$inp.closest('.form-floating').find('[data-field="' + field + '"]').text('').hide();
			uniqueOk[field] = true;
			return;
		}
		// For email on edit: skip check if unchanged
		if (field === 'email' && isEdit && val.toLowerCase() === $('input[name="old_email"]').val().toLowerCase()) {
			$inp.removeClass('is-invalid').addClass('is-valid');
			$inp.closest('.form-floating').find('[data-field="email"]').text('').hide();
			uniqueOk.email = true;
			return;
		}
		checkUnique(field, val, userId).then(function(res){
			showFieldStatus($inp, field, res);
		});
	});

	// ─── Form submit ───
	$(document).on('submit', '#user_form', async function(e){
		e.preventDefault();

		// Run all uniqueness checks before submitting
		var fields = ['username', 'alias_name', 'email'];
		var checks = [];
		for (var i = 0; i < fields.length; i++) {
			var $inp = $('input[name="' + fields[i] + '"]');
			var val  = $inp.val().trim();
			if (!val) continue;
			// Skip email check on edit if unchanged
			if (fields[i] === 'email' && isEdit && val.toLowerCase() === $('input[name="old_email"]').val().toLowerCase()) continue;
			checks.push(
				checkUnique(fields[i], val, userId).then((function(f, inp){ return function(res){
					showFieldStatus(inp, f, res);
				}; })(fields[i], $inp))
			);
		}

		await Promise.all(checks);

		// Check all pass
		if (!uniqueOk.username || !uniqueOk.alias_name || !uniqueOk.email) {
			$.alert({
				title: 'Validation Error',
				content: 'Please fix the highlighted fields before submitting.',
				type: 'red'
			});
			return false;
		}

		appFormSubmit({
			form: '#user_form',
			button: '#btnSave',
			onSuccess: function(resp) {
				$.alert({
					title: 'Success',
					content: resp.message || 'User saved successfully.',
					type: 'green',
					buttons: {
						ok: function() {
							window.location.href = '<?= site_url("users"); ?>';
						}
					}
				});
			}
		});
	});

});
</script>
<?php echo $this->endSection();?>
