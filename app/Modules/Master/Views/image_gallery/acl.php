<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-fluid py-3">
	<div class="d-flex align-items-center justify-content-between mb-3">
		<div>
			<h4 class="mb-0">Folder ACL</h4>
			<div class="text-muted small">Folder: <b><?= esc($folder['name']) ?></b> (#<?= (int)$folder['id'] ?>)</div>
		</div>
		<a class="btn btn-sm btn-outline-secondary" href="<?= site_url('master/image-gallery/folders') ?>">Back</a>
	</div>
	<?php if (session()->getFlashdata('msg')): ?>
	<div class="alert alert-success"><?= esc(session()->getFlashdata('msg')) ?></div>
	<?php endif; ?>
	<div class="row g-3">
		<div class="col-lg-6">
			<div class="card shadow-sm">
				<div class="card-header bg-light">
					<div class="fw-semibold">Group ACL</div>
					<div class="text-muted small">Users inherit permissions from their group(s).</div>
				</div>
				<div class="card-body">
					<form method="post" action="<?= site_url('master/image-gallery/folder/'.$folder['id'].'/acl/group') ?>" class="border rounded p-3 mb-3">
					<?= csrf_field() ?>

					<div class="row g-2 align-items-end">
						<div class="col-12">
							<label class="form-label">Group</label>
							<select name="group_ids[]" class="form-select" multiple size="8" required>
							  <?php foreach ($groups as $g): ?>
								<option value="<?= (int)$g['id'] ?>">
								  <?= esc($g['display_name']) ?>
								</option>
							  <?php endforeach; ?>
							</select>
						</div>

						<div class="col-12">
							<label class="form-label">Permissions</label>
							<div class="d-flex flex-wrap gap-3">
								<label class="form-check">
									<input class="form-check-input" type="checkbox" name="can_view" value="1">
									<span class="form-check-label">View</span>
								</label>
								<label class="form-check">
									<input class="form-check-input" type="checkbox" name="can_upload" value="1">
									<span class="form-check-label">Upload</span>
								</label>
								<label class="form-check">
									<input class="form-check-input" type="checkbox" name="can_download" value="1">
									<span class="form-check-label">Download</span>
								</label>
								<label class="form-check">
									<input class="form-check-input" type="checkbox" name="can_delete" value="1">
									<span class="form-check-label">Delete</span>
								</label>
							</div>
						</div>

						<div class="col-12">
							<button class="btn btn-primary btn-sm">Save Group ACL</button>
						</div>
					</div>
					</form>

					<div class="table-responsive">
						<table class="table table-sm table-striped align-middle mb-0">
							<thead class="table-light">
							  <tr>
								<th>Group</th>
								<th>View</th>
								<th>Upload</th>
								<th>Download</th>
								<th>Delete</th>
								<th class="text-end">Action</th>
							  </tr>
							</thead>
							<tbody>
							  <?php foreach ($groupRows as $g): ?>
								<tr>
								  <td><?= esc($g['group_name'] ?? ('Group #'.(int)$g['group_id'])) ?></td>
								  <td><?= (int)$g['can_view'] ? 'Yes' : 'No' ?></td>
								  <td><?= (int)$g['can_upload'] ? 'Yes' : 'No' ?></td>
								  <td><?= (int)$g['can_download'] ? 'Yes' : 'No' ?></td>
								  <td><?= (int)$g['can_delete'] ? 'Yes' : 'No' ?></td>
								  <td class="text-end">
									<form method="post"
										  action="<?= site_url('master/image-gallery/folder/'.$folder['id'].'/acl/group/delete/'.(int)$g['id']) ?>"
										  class="d-inline">
									  <?= csrf_field() ?>
									  <button type="submit"
											  class="btn btn-sm btn-outline-danger"
											  onclick="return confirm('Remove this group access?')">
										Remove
									  </button>
									</form>
								  </td>
								</tr>
							  <?php endforeach; ?>

							  <?php if (empty($groupRows)): ?>
								<tr><td colspan="6" class="text-center text-muted py-3">No group ACL rules.</td></tr>
							  <?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>

		<!-- ================= User ACL ================= -->
		<div class="col-lg-6">
			<div class="card shadow-sm">
				<div class="card-header bg-light">
					<div class="fw-semibold">User Override ACL</div>
					<div class="text-muted small">
						Overrides group ACL. <b>Deny</b> blocks access even if group allows.
					</div>
				</div>
				<div class="card-body">
					<form method="post" action="<?= site_url('master/image-gallery/folder/'.$folder['id'].'/acl/user') ?>" class="border rounded p-3 mb-3">
					<?= csrf_field() ?>
						<div class="row g-2 align-items-end">
							<div class="col-12">
								<label class="form-label">User ID</label>
								<select name="user_id" class="form-select" required>
									<option value="">— Select User —</option>
									<?php foreach ($users as $u): ?>
										<option value="<?= (int)$u['id'] ?>">
											<?= esc($u['alias_name']) ?> — <?= esc($u['email']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12">
								<label class="form-label">Mode</label>
								<select name="mode" class="form-select">
									<option value="allow">allow</option>
									<option value="deny">deny (block all)</option>
								</select>
							</div>
							<div class="col-12">
								<label class="form-label">Permissions (used when mode=allow)</label>
								<div class="d-flex flex-wrap gap-3">
									<label class="form-check">
										<input class="form-check-input" type="checkbox" name="can_view" value="1">
										<span class="form-check-label">View</span>
									</label>
									<label class="form-check">
										<input class="form-check-input" type="checkbox" name="can_upload" value="1">
										<span class="form-check-label">Upload</span>
									</label>
									<label class="form-check">
										<input class="form-check-input" type="checkbox" name="can_download" value="1">
										<span class="form-check-label">Download</span>
									</label>
									<label class="form-check">
										<input class="form-check-input" type="checkbox" name="can_delete" value="1">
										<span class="form-check-label">Delete</span>
									</label>
								</div>
							</div>

							<div class="col-12">
								<button class="btn btn-primary btn-sm">Save User ACL</button>
							</div>
						</div>
					</form>

					<div class="table-responsive">
						<table class="table table-sm table-striped align-middle mb-0">
							<thead class="table-light">
							  <tr>
								<th>User</th>
								<th>Mode</th>
								<th>View</th>
								<th>Upload</th>
								<th>Download</th>
								<th>Delete</th>
								<th class="text-end">Action</th>
							  </tr>
							</thead>
							<tbody>
							  <?php foreach ($userRows as $u): ?>
								<tr>
								  <td><?= esc($u['user_name'] ?? ($u['alias_name'] ?? ('User #'.(int)$u['user_id']))) ?></td>
								  <td>
									<span class="badge <?= (($u['mode'] ?? '') === 'deny') ? 'bg-danger' : 'bg-success' ?>">
									  <?= esc($u['mode'] ?? 'allow') ?>
									</span>
								  </td>
								  <td><?= (int)$u['can_view'] ? 'Yes' : 'No' ?></td>
								  <td><?= (int)$u['can_upload'] ? 'Yes' : 'No' ?></td>
								  <td><?= (int)$u['can_download'] ? 'Yes' : 'No' ?></td>
								  <td><?= (int)$u['can_delete'] ? 'Yes' : 'No' ?></td>
								  <td class="text-end">
									<form method="post"
										  action="<?= site_url('master/image-gallery/folder/'.$folder['id'].'/acl/user/delete/'.(int)$u['id']) ?>"
										  class="d-inline">
									  <?= csrf_field() ?>
									  <button type="submit"
											  class="btn btn-sm btn-outline-danger"
											  onclick="return confirm('Remove this user access?')">
										Remove
									  </button>
									</form>
								  </td>
								</tr>
							  <?php endforeach; ?>

							  <?php if (empty($userRows)): ?>
								<tr><td colspan="7" class="text-center text-muted py-3">No user overrides.</td></tr>
							  <?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php echo $this->endSection(); ?>
