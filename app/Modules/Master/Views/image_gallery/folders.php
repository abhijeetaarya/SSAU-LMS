<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<div class="container-fluid py-3">
	<div class="d-flex align-items-center justify-content-between mb-3">
		<h4 class="mb-0">Gallery Folders</h4>
		<?php $isFullAccess = $isFullAccess ?? false; ?>
		<?php if ($isFullAccess): ?>
		<a class="btn btn-sm btn-primary" href="<?= site_url('master/image-gallery/folder/create') ?>">
			+ Create Folder
		</a>
		<?php endif; ?>
	</div>
	<?php if (session()->getFlashdata('msg')): ?>
	<div class="alert alert-success"><?= esc(session()->getFlashdata('msg')) ?></div>
	<?php endif; ?>

	<div class="card shadow-sm">
		<div class="table-responsive">
			<table class="table table-hover table-striped mb-0 align-middle">
				<thead class="table-light">
					<tr>
						<th style="width:80px;">ID</th>
						<th>Folder</th>
						<th style="width:140px;">Dependency</th>
						<th style="width:120px;">Status</th>
						<th style="width:260px;" class="text-end">Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($rows as $r): ?>
					<tr>
						<td><?= (int)$r['id'] ?></td>
						<td>
							<div class="fw-semibold"><?= esc($r['name']) ?></div>
							<div class="text-muted small">
							<?= esc($r['description'] ?? '') ?>
							<?php if (!empty($r['parent_id'])): ?>
								<span class="ms-2 badge bg-secondary">Subfolder of #<?= (int)$r['parent_id'] ?></span>
							<?php endif; ?>
							</div>
						</td>
						<td>
							<span class="badge bg-info text-dark">
								<?= esc($r['dependency_mode'] ?? 'none') ?>
							</span>
						</td>
						<td>
							<?php if ((int)$r['status'] === 1): ?>
							<span class="badge bg-success">Active</span>
							<?php else: ?>
							<span class="badge bg-danger">Inactive</span>
							<?php endif; ?>
						</td>
						<td class="text-end">
							<?php if ($isFullAccess): ?>
							<a class="btn btn-sm btn-outline-secondary"
							href="<?= site_url('master/image-gallery/folder/'.$r['id'].'/edit') ?>">Edit</a>

							<form method="post" action="<?= site_url('master/image-gallery/folder/'.$r['id'].'/toggle') ?>" class="d-inline">
							<?= csrf_field() ?>
							<button class="btn btn-sm btn-outline-warning" type="submit"
							onclick="return confirm('Are you sure you want to <?= ((int)$r['status']===1?'disable':'enable') ?> this folder?')">
							<?= ((int)$r['status']===1?'Disable':'Enable') ?>
							</button>
							</form>

							<a class="btn btn-sm btn-outline-primary"
							href="<?= site_url('master/image-gallery/folder/'.$r['id'].'/products') ?>">Products</a>

							<a class="btn btn-sm btn-outline-dark"
							href="<?= site_url('master/image-gallery/folder/'.$r['id'].'/acl') ?>">ACL</a>
							<?php else: ?>
								<span class="text-muted small">No actions</span>
							<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
					<?php if (empty($rows)): ?>
					<tr><td colspan="5" class="text-center text-muted py-4">No folders created.</td></tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php echo $this->endSection(); ?>
