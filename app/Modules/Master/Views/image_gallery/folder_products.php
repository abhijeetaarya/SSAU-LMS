<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<?php
$isFullAccess = $isFullAccess ?? false;
$selected     = is_array($mappedIds ?? null) ? $mappedIds : [];
?>

<div class="container-fluid py-3">
	<div class="d-flex align-items-center justify-content-between mb-3">
		<div>
			<h4 class="mb-0">Folder Products</h4>
			<div class="text-muted small">
				Folder: <b><?= esc($folder['name'] ?? '') ?></b> (#<?= (int)($folder['id'] ?? 0) ?>)
			</div>
		</div>
		<a class="btn btn-sm btn-outline-secondary" href="<?= site_url('master/image-gallery/folders') ?>">Back</a>
	</div>
	<?php if (session()->getFlashdata('msg')): ?>
	<div class="alert alert-success"><?= esc(session()->getFlashdata('msg')) ?></div>
	<?php endif; ?>
	<div class="card shadow-sm">
		<div class="card-body">
			<div class="alert alert-info mb-3">
				<div class="fw-semibold">How dependency works</div>
				<div class="small">
					<b>none</b>: folder always visible (no mapping needed)<br>
					<b>any</b>: visible if any mapped product exists in lead+sid<br>
					<b>all</b>: visible only if all mapped products exist
				</div>
			</div>
			<?php if (($folder['dependency_mode'] ?? 'none') === 'none'): ?>
			<div class="alert alert-warning">
				This folder is <b>dependency_mode = none</b>, so product mapping is not required.
				You can still map products, but it will not affect visibility.
			</div>
			<?php endif; ?>

			<?php if (!$isFullAccess): ?>
			<div class="alert alert-warning">
				You have <b>read-only</b> access. Only Superadmin/Manager can change product mapping.
			</div>
			<?php endif; ?>

			<?php if ($isFullAccess): ?>
			<form method="post" action="<?= site_url('master/image-gallery/folder/'.(int)($folder['id'] ?? 0).'/products') ?>">
			<?= csrf_field() ?>
				<div class="row g-2">
					<?php if (!empty($products)): ?>
					<?php foreach ($products as $p): ?>
					<?php
					$pid     = (int)($p['id'] ?? 0);
					$pname   = (string)($p['name'] ?? '');
					$checked = $pid > 0 && in_array($pid, $selected, true);
					?>
					<div class="col-md-4">
						<div class="form-check border rounded p-2">
							<input class="form-check-input" type="checkbox"
							name="pids[]" value="<?= $pid ?>"
							id="pid<?= $pid ?>" <?= $checked ? 'checked' : '' ?>>
							<label class="form-check-label" for="pid<?= $pid ?>">
							<?= esc($pname) ?> (pid <?= $pid ?>)
							</label>
						</div>
					</div>
					<?php endforeach; ?>
					<?php else: ?>
					<div class="col-12">
						<div class="alert alert-danger mb-0">
							Products list not provided. Please pass <code>$products</code> from controller.
						</div>
					</div>
					<?php endif; ?>
				</div>
				<div class="mt-3">
					<button class="btn btn-primary" type="submit">Save Mapping</button>
					<a class="btn btn-outline-secondary" href="<?= site_url('master/image-gallery/folders') ?>">Cancel</a>
				</div>
			</form>

			<?php else: ?>
			<!-- READ-ONLY MODE -->
			<?php if (!empty($products)): ?>
			<?php
			// Show only mapped products
			$mapped = [];
			foreach ($products as $p) {
				$pid = (int)($p['id'] ?? 0);
				if ($pid > 0 && in_array($pid, $selected, true)) {
					$mapped[] = $p;
				}
			}
			?>

			<?php if (!empty($mapped)): ?>
			<div class="row g-2">
			<?php foreach ($mapped as $p): ?>
			<?php $pid = (int)($p['id'] ?? 0); ?>
			<div class="col-md-4">
				<div class="border rounded p-2 bg-light">
					<div class="fw-semibold"><?= esc($p['name'] ?? '') ?></div>
					<div class="text-muted small">pid <?= $pid ?></div>
				</div>
			</div>
			<?php endforeach; ?>
			</div>
			<?php else: ?>
			<div class="alert alert-secondary mb-0">
				No products are mapped to this folder.
			</div>
			<?php endif; ?>

			<?php else: ?>
			<div class="alert alert-secondary mb-0">
				Products list not provided.
			</div>
			<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php echo $this->endSection(); ?>
