<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row g-6">
		<div class="col-xl-12">
			<div class="container-fluid">
				<h4 class="mb-3"><?= esc($meta['title']); ?></h4>

				<?php if (session('message')): ?>
					<div class="alert alert-success"><?= esc(session('message')); ?></div>
				<?php endif; ?>

				<?php if (!empty($errors)): ?>
					<div class="alert alert-danger">
						<ul class="mb-0">
						<?php foreach ($errors as $err): ?>
							<li><?= esc($err); ?></li>
						<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<div class="row">
					<div class="col-md-4">
						<div class="card mb-3">
							<div class="card-header">Edit <?= esc($meta['title']); ?></div>
							<div class="card-body">
								<form method="post" action="<?= site_url('master-setting/'.$key.'/save/'.$row[$meta['primaryKey']]); ?>">
									<?= csrf_field(); ?>
									<?php foreach ($meta['fields'] as $fieldName => $fieldMeta): ?>
										<?php
										$type  = $fieldMeta['type'] ?? 'text';
										$value = $row[$fieldName] ?? '';
										?>
										<div class="mb-3">
											<label class="form-label"><?= esc($fieldMeta['label']); ?></label>
											<?php if ($type === 'select'): ?>
												<select name="<?= esc($fieldName); ?>" class="form-select">
													<?php foreach ($fieldMeta['options'] as $optValue => $optLabel): ?>
														<option value="<?= esc($optValue); ?>"
															<?= $value == $optValue ? 'selected' : ''; ?>>
															<?= esc($optLabel); ?>
														</option>
													<?php endforeach; ?>
												</select>
											<?php else: ?>
												<input type="text" name="<?= esc($fieldName); ?>"
													   class="form-control"
													   value="<?= esc($value); ?>">
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
									<button type="submit" class="btn btn-primary">Update</button>
								</form>
							</div>
						</div>
					</div>

					<div class="col-md-8">
						<div class="card mb-3">
							<div class="card-header">List</div>
							<div class="card-body table-responsive">
								<table class="table table-sm table-striped">
									<thead>
										<tr>
											<?php foreach ($meta['list'] as $col): ?>
												<th><?= esc(ucwords(str_replace('_', ' ', $col))); ?></th>
											<?php endforeach; ?>
											<th width="120">Action</th>
										</tr>
									</thead>
									<tbody>
									<?php if (!empty($rows)): ?>
										<?php foreach ($rows as $row): ?>
											<tr>
												<?php foreach ($meta['list'] as $col): ?>
													<td><?= esc($row[$col] ?? ''); ?></td>
												<?php endforeach; ?>
												<td>
													<a href="<?= site_url('master-setting/'.$key.'/edit/'.$row[$meta['primaryKey']]); ?>"
													   class="btn btn-sm btn-outline-primary">Edit</a>
													<a href="<?= site_url('master-setting/'.$key.'/delete/'.$row[$meta['primaryKey']]); ?>"
													   class="btn btn-sm btn-outline-danger"
													   onclick="return confirm('Delete this record?');">Delete</a>
												</td>
											</tr>
										<?php endforeach; ?>
									<?php else: ?>
										<tr><td colspan="<?= count($meta['list']) + 1; ?>">No records found.</td></tr>
									<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php echo $this->endSection();?>