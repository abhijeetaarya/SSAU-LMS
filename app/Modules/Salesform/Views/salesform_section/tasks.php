<?php
/**
 * @var array $tasksOpen
 * @var array $tasksClosed
 * @var int   $lead_id
 * @var bool  $canEdit
 * @var array $phptojs
 */

$today = date('Y-m-d');
?>

<div class="sf-section sales-task-board" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
	<div class="mb-3" id="tasks">
		<div class="card border shadow-none">
			<div class="sf-section-header d-flex align-items-center justify-content-between">
				<div class="sf-section-title">
					Tasks
				</div>
				<div>
					<button type="button"
							class="btn btn-sm btn-warning js-lead-task-log" data-bs-toggle="tooltip" title="View complete task activity log">
						<i class="fa-solid fa-clock-rotate-left me-1"></i>
						Activity Log
					</button>
				</div>
			</div>
			<div class="card-body p-1">
				<div class="sf-subcard mb-3">
					<div class="sf-subtitle">
						Open task<?= count($tasksOpen) === 1 ? '' : 's'; ?> ( <?= count($tasksOpen); ?> )
					</div>
					<?php if (empty($tasksOpen)): ?>
					<div class="alert alert-success mb-0 small">
						All caught up – no open tasks for this lead.
					</div>
					<?php else: ?>
					<div class="row g-3">
						<?php foreach ($tasksOpen as $t): ?>
							<?php
							$isOverdue = !empty($t['due_date'])
								&& in_array($t['status'], ['pending', 'in_progress'], true)
								&& $t['due_date'] < $today;
							?>
							<div class="col-12 col-md-6 col-xl-4">
								<div class="task-card<?= $isOverdue ? ' task-card-overdue' : ''; ?> position-relative"
									 data-lt-id="<?= (int) $t['id']; ?>">

									<div class="task-card-strip <?= $isOverdue ? 'task-card-strip-overdue' : ''; ?>"></div>

									<div class="task-card-body">
										<div class="task-card-header">
											<div>
												<div class="task-title">
													<?= esc($t['task_name']); ?>
												</div>
												<?php if (!empty($t['task_desc'])): ?>
													<div class="task-desc">
														<?= esc($t['task_desc']); ?>
													</div>
												<?php endif; ?>
											</div>

											<?php if ($canEdit): ?>
											<div class="task-actions">
												<!-- Complete -->
												<button type="button"
														class="btn btn-outline-success btn-sm btn-icon js-task-complete"
														title="Mark as completed">
													<i class="fa-solid fa-check-to-slot"></i>
												</button>

												<?php $hasReminder = !empty($t['has_reminder']); ?>

												<button type="button"
														class="btn btn-outline-secondary btn-sm btn-icon js-task-reminder <?= $hasReminder ? 'task-has-reminder' : ''; ?>"
														title="<?= $hasReminder ? 'Reminder set' : 'Add reminder'; ?>">
													<i class="fa-regular fa-bell"></i>
												</button>
												
												<!-- Log -->
												<div class="btn btn-outline-secondary btn-sm btn-icon js-task-log" title="View Task Log">
													<i class="fa-solid fa-clock-rotate-left"></i>
												</div>
												
											</div>
											<?php endif; ?>
										</div>

										<div class="d-flex align-items-center justify-content-between mt-2">
											<div class="task-meta">
												<?php if (!empty($t['due_date'])): ?>
												<span>
													Due <?= esc(date('d M Y', strtotime($t['due_date']))); ?>
												</span>
												<?php endif; ?>

												<?php if (!empty($t['created_at'])): ?>
												<span>
													Added <?= esc(date('d M Y', strtotime($t['created_at']))); ?>
												</span>
												<?php endif; ?>
											</div>

											<div>
												<?php if ($isOverdue): ?>
												<span class="task-status-badge task-status-badge-overdue">
													Overdue
												</span>
												<?php elseif ($t['status'] === 'in_progress'): ?>
												<span class="task-status-badge">
													In progress
												</span>
												<?php else: ?>
													<span class="pill-muted">
														Pending
													</span>
												<?php endif; ?>
											</div>
										</div>

									</div> <!-- /body -->
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<?php endif; ?>
				</div>
			</div>
			<div class="card-body p-1">
				<div class="sf-subcard mb-3">
					<div class="sf-subtitle">
						Closed task<?= count($tasksClosed) === 1 ? '' : 's'; ?> ( <?= count($tasksClosed); ?> )
					</div>
					<?php if (empty($tasksClosed)): ?>
					<div class="alert alert-light border mb-0 small">
						No closed tasks yet. Once you complete tasks they’ll appear here.
					</div>
					<?php else: ?>
						<div class="row g-3">
						<?php foreach ($tasksClosed as $t): ?>
						<div class="col-12 col-md-6 col-xl-4">
							<div class="task-card task-card-closed position-relative"
								 data-lt-id="<?= (int) $t['id']; ?>">

								<div class="task-card-strip"></div>

								<div class="task-card-body">
									<div class="task-card-header">
										<div>
											<div class="task-title">
												<?= esc($t['task_name']); ?>
											</div>
										</div>

										<div class="task-actions">
											<span class="task-status-badge me-1">
												<?= esc(ucwords(str_replace('_', ' ', $t['status']))); ?>
											</span>

											<?php if ($canEdit): ?>
												<!-- View log -->
												<button type="button"
														class="btn btn-outline-secondary btn-sm btn-icon js-task-log"
														title="View Task Log">
													<i class="fa-solid fa-clock-rotate-left"></i>
												</button>

												<!-- Reopen -->
												<button type="button"
														class="btn btn-outline-primary btn-sm btn-icon js-task-reopen"
														title="Re-open Task">
													<i class="fa-solid fa-rotate-left"></i>
												</button>
											<?php endif; ?>
										</div>
									</div>

									<div class="task-meta mt-1">
										<?php if (!empty($t['completed_on'])): ?>
											<span>
												Completed by <?= esc($t['completed_by']); ?> on <?= esc(date('d M Y', strtotime($t['completed_on']))); ?>
											</span>
										<?php endif; ?>

										<?php if (!empty($t['due_date'])): ?>
											<span>
												Due <?= esc(date('d M Y', strtotime($t['due_date']))); ?>
											</span>
										<?php endif; ?>
									</div>
								</div> <!-- /body -->
							</div>
						</div>
						<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>
