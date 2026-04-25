<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.group-card { transition: border-color .15s; }
.group-card:hover { border-color: #adb5bd !important; }
.group-card.inactive { opacity: .6; }
.group-card.inactive:hover { opacity: .85; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
.group-desc { font-size: 13px; color: #6c757d; min-height: 20px; }
.jconfirm .form-label { font-weight: 500; margin-bottom: 4px; }
.jconfirm .form-text { font-size: 12px; }
</style>

<div class="container-fluid py-3">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h4 class="mb-0">Groups</h4>
			<div class="text-muted"><?= count($groups) ?> groups</div>
		</div>
		<div class="d-flex gap-2 flex-wrap">
			<button class="btn btn-sm btn-outline-primary" id="addGroupBtn" type="button">
				<i class="fas fa-plus me-1"></i>Add Group
			</button>
			<button class="btn btn-sm btn-outline-primary" id="cloneRoleBtn" type="button">
				<i class="fas fa-copy me-1"></i>Clone Role
			</button>
			<form method="post" action="<?= site_url('acl/tools/sync-permissions') ?>" class="d-inline">
				<?= csrf_field() ?>
				<button class="btn btn-sm btn-outline-dark">
					<i class="fas fa-redo me-1"></i>Sync Permissions
				</button>
			</form>
			<a class="btn btn-sm btn-outline-danger" href="<?= site_url(\App\Services\AppSwitcherService::current() === 'heatpump' ? 'hp/master' : 'master') ?>">Back</a>
		</div>
	</div>

	<!-- Groups Grid -->
	<?php if (empty($groups)): ?>
	<div class="card">
		<div class="card-body text-center text-muted py-5">
			No groups yet. Click <b>Add Group</b> to create one.
		</div>
	</div>
	<?php else: ?>
	<div class="row g-3">
		<?php foreach ($groups as $key => $meta):
			$permCount  = count($matrix[$key] ?? []);
			$userCount  = $userCounts[$key] ?? 0;
			$isInactive = ($meta['status'] ?? 'active') === 'inactive';
		?>
		<div class="col-md-6 col-xl-4">
			<div class="card group-card h-100 border <?= $isInactive ? 'inactive' : '' ?>">
				<div class="card-body pb-2">
					<div class="d-flex justify-content-between align-items-start mb-2">
						<div>
							<h6 class="mb-0">
								<?= esc($meta['title'] ?? ucfirst($key)) ?>
								<?php if ($isInactive): ?>
								<span class="badge bg-label-warning stat-pill rounded-pill ms-1">Inactive</span>
								<?php endif; ?>
							</h6>
							<span class="acl-code text-muted"><?= esc($key) ?></span>
						</div>
						<div class="d-flex gap-1">
							<span class="badge bg-label-primary stat-pill rounded-pill" title="Permissions">
								<?= $permCount ?> perm<?= $permCount !== 1 ? 's' : '' ?>
							</span>
							<span class="badge bg-label-<?= $userCount > 0 ? 'success' : 'secondary' ?> stat-pill rounded-pill" title="Users assigned">
								<?= $userCount ?> user<?= $userCount !== 1 ? 's' : '' ?>
							</span>
						</div>
					</div>
					<div class="group-desc">
						<?= esc($meta['description'] ?? '') ?>
					</div>
				</div>
				<div class="card-footer bg-transparent border-top-0 pt-0 d-flex justify-content-end gap-2">
					<a class="btn btn-sm btn-outline-primary" href="<?= site_url('acl/matrix/' . $key) ?>">
						<i class="fas fa-cog me-1"></i>Matrix
					</a>
					<?php if ($isInactive): ?>
					<form method="post" action="<?= site_url('acl/groups/restore') ?>" class="js-restore-group-form m-0">
						<?= csrf_field() ?>
						<input type="hidden" name="group" value="<?= esc($key) ?>">
						<button type="button" class="btn btn-sm btn-outline-success js-restore-group-btn"
								data-group="<?= esc($key) ?>">
							<i class="fas fa-redo me-1"></i>Restore
						</button>
					</form>
					<?php else: ?>
					<form method="post" action="<?= site_url('acl/groups/delete') ?>" class="js-delete-group-form m-0">
						<?= csrf_field() ?>
						<input type="hidden" name="group" value="<?= esc($key) ?>">
						<button type="button" class="btn btn-sm btn-outline-danger js-delete-group-btn"
								data-group="<?= esc($key) ?>"
								data-users="<?= $userCount ?>">
							<i class="fas fa-trash me-1"></i>Deactivate
						</button>
					</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>

<script>
$(function () {
	// --- Flash messages ---
	<?php if (session('success')): ?>
	show_success_alert(<?= json_encode(session('success')) ?>);
	<?php endif; ?>
	<?php if (session('error')): ?>
	show_error_alert(<?= json_encode(session('error')) ?>);
	<?php endif; ?>
	<?php if (session('errors') && is_array(session('errors'))): ?>
	show_error_alert(<?= json_encode(implode('<br>', session('errors'))) ?>);
	<?php endif; ?>

	// --- Add Group (jQuery Confirm) ---
	$('#addGroupBtn').on('click', function () {
		$.confirm({
			title: 'Add Group',
			type: 'blue',
			columnClass: 'medium',
			content: '' +
				'<form id="jcAddGroupForm">' +
				'<div class="mb-3">' +
				'  <label class="form-label">Group Key</label>' +
				'  <input class="form-control jc-group" name="group" placeholder="e.g. agent" required pattern="[a-zA-Z0-9_]+">' +
				'  <div class="form-text">Letters, numbers, underscores only.</div>' +
				'</div>' +
				'<div class="mb-3">' +
				'  <label class="form-label">Title</label>' +
				'  <input class="form-control jc-title" name="title" placeholder="e.g. Agent" required>' +
				'</div>' +
				'<div>' +
				'  <label class="form-label">Description <span class="text-muted">(optional)</span></label>' +
				'  <input class="form-control jc-desc" name="description" placeholder="What this role is for">' +
				'</div>' +
				'</form>',
			buttons: {
				create: {
					text: 'Create Group',
					btnClass: 'btn-primary',
					action: function () {
						var groupVal = this.$content.find('.jc-group').val().trim();
						var titleVal = this.$content.find('.jc-title').val().trim();
						var descVal  = this.$content.find('.jc-desc').val().trim();

						if (!groupVal) {
							show_error_alert('Group key is required.');
							return false;
						}
						if (!/^[a-zA-Z0-9_]+$/.test(groupVal)) {
							show_error_alert('Group key may only contain letters, numbers, and underscores.');
							return false;
						}
						if (!titleVal) {
							show_error_alert('Title is required.');
							return false;
						}

						// Submit via hidden form
						var $f = $('<form method="post" action="<?= site_url("acl/groups/create") ?>"></form>');
						$f.append('<?= csrf_field() ?>');
						$f.append($('<input type="hidden" name="group">').val(groupVal));
						$f.append($('<input type="hidden" name="title">').val(titleVal));
						$f.append($('<input type="hidden" name="description">').val(descVal));
						$f.appendTo('body').submit();
					}
				},
				cancel: {
					text: 'Cancel'
				}
			},
			onContentReady: function () {
				this.$content.find('.jc-group').focus();
			}
		});
	});

	// --- Clone Role (jQuery Confirm) ---
	$('#cloneRoleBtn').on('click', function () {
		var groupOptions = '<option value="">Select source...</option>';
		<?php foreach ($groups as $key => $meta): ?>
		<?php if (($meta['status'] ?? 'active') === 'active'): ?>
		groupOptions += '<option value="<?= esc($key) ?>"><?= esc(($meta['title'] ?? $key) . ' (' . $key . ')') ?></option>';
		<?php endif; ?>
		<?php endforeach; ?>

		$.confirm({
			title: 'Clone Role',
			type: 'blue',
			columnClass: 'medium',
			content: '' +
				'<form id="jcCloneForm">' +
				'<div class="mb-3">' +
				'  <label class="form-label">Source Group</label>' +
				'  <select class="form-select jc-from">' + groupOptions + '</select>' +
				'</div>' +
				'<div class="mb-3">' +
				'  <label class="form-label">New Group Key</label>' +
				'  <input class="form-control jc-to-group" placeholder="e.g. agent_plus" pattern="[a-zA-Z0-9_]+">' +
				'</div>' +
				'<div>' +
				'  <label class="form-label">New Title <span class="text-muted">(optional)</span></label>' +
				'  <input class="form-control jc-to-title" placeholder="e.g. Agent Plus">' +
				'</div>' +
				'</form>',
			buttons: {
				clone: {
					text: 'Clone',
					btnClass: 'btn-primary',
					action: function () {
						var fromVal    = this.$content.find('.jc-from').val();
						var toGroupVal = this.$content.find('.jc-to-group').val().trim();
						var toTitleVal = this.$content.find('.jc-to-title').val().trim();

						if (!fromVal) {
							show_error_alert('Please select a source group.');
							return false;
						}
						if (!toGroupVal) {
							show_error_alert('New group key is required.');
							return false;
						}
						if (!/^[a-zA-Z0-9_]+$/.test(toGroupVal)) {
							show_error_alert('Group key may only contain letters, numbers, and underscores.');
							return false;
						}

						var $f = $('<form method="post" action="<?= site_url("acl/groups/clone") ?>"></form>');
						$f.append('<?= csrf_field() ?>');
						$f.append($('<input type="hidden" name="from_group">').val(fromVal));
						$f.append($('<input type="hidden" name="to_group">').val(toGroupVal));
						$f.append($('<input type="hidden" name="to_title">').val(toTitleVal));
						$f.appendTo('body').submit();
					}
				},
				cancel: {
					text: 'Cancel'
				}
			}
		});
	});

	// --- Deactivate confirm ---
	$(document).on('click', '.js-delete-group-btn', function () {
		var $form     = $(this).closest('.js-delete-group-form');
		var groupName = $(this).data('group');
		var userCount = $(this).data('users') || 0;

		var msg = 'Are you sure you want to deactivate the group <b>' + groupName + '</b>?';
		if (userCount > 0) {
			msg += '<br><span class="text-warning mt-1 d-inline-block"><b>' + userCount + '</b> user(s) are currently assigned to this group.</span>';
		}
		msg += '<br><small class="text-muted">The group and its permissions matrix will be preserved. You can restore it later.</small>';

		$.confirm({
			title: 'Deactivate Group',
			content: msg,
			type: 'orange',
			typeAnimated: true,
			buttons: {
				confirm: {
					text: 'Yes, Deactivate',
					btnClass: 'btn-warning',
					action: function () {
						$form.submit();
					}
				},
				cancel: {
					text: 'Cancel'
				}
			}
		});
	});

	// --- Restore confirm ---
	$(document).on('click', '.js-restore-group-btn', function () {
		var $form     = $(this).closest('.js-restore-group-form');
		var groupName = $(this).data('group');

		$.confirm({
			title: 'Restore Group',
			content: 'Restore the group <b>' + groupName + '</b> back to active?',
			type: 'green',
			typeAnimated: true,
			buttons: {
				confirm: {
					text: 'Yes, Restore',
					btnClass: 'btn-success',
					action: function () {
						$form.submit();
					}
				},
				cancel: {
					text: 'Cancel'
				}
			}
		});
	});
});
</script>
<?= $this->endSection() ?>
