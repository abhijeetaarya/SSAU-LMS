<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.audit-payload { max-width: 420px; white-space: pre-wrap; word-break: break-all; }
.pagination-info { font-size: 13px; color: #6c757d; }
</style>
<div class="container-fluid py-3">
	<div class="d-flex justify-content-between align-items-center mb-3">
		<div>
			<h4 class="mb-0">ACL Audit Logs</h4>
			<div class="text-muted"><?= number_format($total ?? 0) ?> total actions</div>
		</div>
		<a class="btn btn-outline-danger btn-sm" href="<?= site_url(\App\Services\AppSwitcherService::current() === 'heatpump' ? 'hp/master' : 'master') ?>">Back</a>
	</div>
	<div class="card">
		<div class="table-responsive">
			<table class="table table-sm table-striped table-hover mb-0">
				<thead class="table-light">
					<tr>
						<th style="width:60px">#</th>
						<th style="width:160px">When</th>
						<th>Actor</th>
						<th>Action</th>
						<th>Target</th>
						<th>Payload</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($logs)): ?>
					<tr>
						<td colspan="6" class="text-center text-muted py-4">No audit logs found.</td>
					</tr>
					<?php else: ?>
					<?php foreach ($logs as $l): ?>
					<tr>
						<td class="text-muted"><?= esc($l->id) ?></td>
						<td><?= esc(datetime_display($l->created_at)) ?></td>
						<td><?= esc($l->actor_name ?? $l->actor_id) ?></td>
						<td><span class="acl-code"><?= esc($l->action) ?></span></td>
						<td><?= esc($l->target_name ?? $l->target_user_id ?? '-') ?></td>
						<td class="audit-payload">
							<span class="acl-code"><?= esc($l->payload ?? '') ?></span>
						</td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if (($lastPage ?? 1) > 1): ?>
		<?php
			$page = $currentPage ?? 1;
			$last = $lastPage ?? 1;
			$from = (($page - 1) * ($perPage ?? 50)) + 1;
			$to   = min($page * ($perPage ?? 50), $total ?? 0);

			// Build visible page range (max 7 page buttons)
			$range = 3;
			$start = max(1, $page - $range);
			$end   = min($last, $page + $range);

			// Adjust edges so we always show up to 7
			if ($end - $start < $range * 2) {
				if ($start === 1) $end = min($last, $start + ($range * 2));
				elseif ($end === $last) $start = max(1, $end - ($range * 2));
			}

			$baseUrl = current_url();
		?>
		<div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
			<div class="pagination-info">
				Showing <b><?= $from ?></b>&ndash;<b><?= $to ?></b> of <b><?= number_format($total) ?></b>
			</div>
			<nav>
				<ul class="pagination pagination-sm mb-0">
					<!-- First -->
					<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
						<a class="page-link" href="<?= $baseUrl ?>?page=1" title="First">&laquo;</a>
					</li>
					<!-- Prev -->
					<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
						<a class="page-link" href="<?= $baseUrl ?>?page=<?= $page - 1 ?>" title="Previous">&lsaquo;</a>
					</li>

					<?php if ($start > 1): ?>
					<li class="page-item disabled"><span class="page-link">&hellip;</span></li>
					<?php endif; ?>

					<?php for ($i = $start; $i <= $end; $i++): ?>
					<li class="page-item <?= $i === $page ? 'active' : '' ?>">
						<a class="page-link" href="<?= $baseUrl ?>?page=<?= $i ?>"><?= $i ?></a>
					</li>
					<?php endfor; ?>

					<?php if ($end < $last): ?>
					<li class="page-item disabled"><span class="page-link">&hellip;</span></li>
					<?php endif; ?>

					<!-- Next -->
					<li class="page-item <?= $page >= $last ? 'disabled' : '' ?>">
						<a class="page-link" href="<?= $baseUrl ?>?page=<?= $page + 1 ?>" title="Next">&rsaquo;</a>
					</li>
					<!-- Last -->
					<li class="page-item <?= $page >= $last ? 'disabled' : '' ?>">
						<a class="page-link" href="<?= $baseUrl ?>?page=<?= $last ?>" title="Last">&raquo;</a>
					</li>
				</ul>
			</nav>
		</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>
