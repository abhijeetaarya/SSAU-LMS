<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<div class="container-xxl py-3">
	<div class="card">
		<div class="card-header d-flex align-items-center justify-content-between">
			<h5 class="mb-0">OpenSolar Role Mapping (CRM Rep → OpenSolar Role)</h5>
		</div>
		<div class="card-body">
		<?php if (!empty(session('error'))): ?>
			<div class="alert alert-danger"><?= esc(session('error')) ?></div>
		<?php endif; ?>
		<?php if (!empty(session('success'))): ?>
			<div class="alert alert-success"><?= esc(session('success')) ?></div>
		<?php endif; ?>

		<?php if (!empty($error)): ?>
			<div class="alert alert-warning"><?= esc(is_string($error)?$error:json_encode($error)) ?></div>
		<?php endif; ?>

			<form method="post" action="<?= site_url('users/opensolar/role-map/save') ?>" class="row g-3">
			<?= csrf_field() ?>
				<div class="col-md-5">
					<label class="form-label">CRM Rep (users.id)</label>
					<select class="form-select" name="crm_rep_id" required>
					<option value="">Select rep</option>
						<?php foreach ($users as $u): ?>
						<option value="<?= (int)$u['id'] ?>">
						<?= esc(trim(($u['first_name'] ?? '').' '.($u['last_name'] ?? ''))) ?>
						<?= !empty($u['alias_name']) ? '('.esc($u['alias_name']).')' : '' ?>
						<?= ((int)$u['active'] === 1) ? '' : ' [inactive]' ?>
						</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-7">
					<label class="form-label">OpenSolar Role</label>
					<select class="form-select" name="opensolar_role_url" required>
						<option value="">Select OpenSolar role</option>
						<?php foreach ($roles as $r): ?>
						<option value="<?= esc($r['url'] ?? '') ?>">
						<?= esc(($r['first_name'] ?? '').' '.($r['family_name'] ?? '')) ?>
						<?= !empty($r['job_title']) ? ' - '.esc($r['job_title']) : '' ?>
						<?= !empty($r['email']) ? ' ('.esc($r['email']).')' : '' ?>
						</option>
						<?php endforeach; ?>
					</select>
					<div class="form-text">
						Roles loaded from OpenSolar API. :contentReference[oaicite:8]{index=8}
					</div>
				</div>
				<div class="col-12">
					<button class="btn btn-primary">Save Mapping</button>
				</div>
			</form>
		</div>
	</div>
</div>
<?php echo $this->endSection();?>