<?php
$selectedId = (int) $lead_task['id'];

$defaultReminder = '';
$isPublicCurrent = 0;

if (!empty($currentReminder['reminder_at'] ?? null)) {
    $defaultReminder = date('d-M-Y H:i', strtotime($currentReminder['reminder_at']));
    $isPublicCurrent = (int)($currentReminder['is_public'] ?? 0);
}
?>

<div class="reminder-wrapper">

    <!-- Selected Task Summary -->
    <div class="reminder-header-card card">
        <div class="card-body py-2 px-3">
            <div class="title"><?= esc($lead_task['task_name']); ?></div>
            <div class="subtitle">
                LMSID #<?= (int) $lead_id; ?>
            </div>
            <?php if (!empty($lead_task['task_desc'])): ?>
                <div class="mt-1 small text-muted">
                    <?= esc($lead_task['task_desc']); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

	<?php echo form_open('salesform-api/task-reminder-save','id="offcanvas_form"'); ?>
	<?= csrf_field() ?>
        <input type="hidden" name="lead_id" value="<?= (int) $lead_id; ?>">
        <input type="hidden" name="lead_task_id" value="<?= (int) $lead_task['id']; ?>">
        <div class="mb-3">
            <label class="form-label small mb-1">Your reminder date &amp; time</label>
            <input type="text" name="reminder_at" value="<?= esc($defaultReminder); ?>" class="form-control form-control-sm js-date"  placeholder="Select reminder date & time">
        </div>
		<div class="mb-3">
			<label class="form-label small mb-1">Remarks (optional)</label>
			<textarea name="remarks"
				class="form-control form-control-sm"
				rows="2"
				placeholder="Add any notes about this reminder">
				<?= esc($currentReminder['remarks'] ?? ''); ?>
			</textarea>
		</div>
        <div class="mb-3">
            <label class="form-label small mb-1">Visibility</label>
            <div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input"
                           type="radio"
                           name="visibility"
                           id="rem_vis_private"
                           value="private"
                           <?= $isPublicCurrent ? '' : 'checked'; ?>>
                    <label class="form-check-label small" for="rem_vis_private">
                        Private
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input"
                           type="radio"
                           name="visibility"
                           id="rem_vis_public"
                           value="public"
                           <?= $isPublicCurrent ? 'checked' : ''; ?>>
                    <label class="form-check-label small" for="rem_vis_public">
                        Public
                    </label>
                </div>
            </div>
            <div class="form-text small">
                <strong>Private:</strong> Only you can see this reminder.<br>
                <strong>Public:</strong> Visible to all users whose group is mapped to this task.
            </div>
        </div>
		<!-- Reminders for this task (visible to you) -->
		<div class="mb-3">
			<div class="fw-semibold mb-1">Reminders set for this task</div>

			<?php if (empty($taskReminders)): ?>
				<div class="alert alert-light border small mb-0">
					No reminders set yet for this task.
				</div>
			<?php else: ?>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0">
						<thead class="table-light">
							<tr>
								<th>User</th>
								<th>Reminder at</th>
								<th>Visibility</th>
								<th>Remarks</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($taskReminders as $r): ?>
							<?php
							$when    = date('d M Y H:i', strtotime($r['reminder_at']));
							$actor   = $r['actor_name'] ?? ('User #' . (int)$r['user_id']);
							$isPublic= (int)$r['is_public'] === 1;
							$remarks = trim((string)($r['remarks'] ?? ''));
							?>
							<tr>
								<td class="small"><?= esc($actor); ?></td>
								<td class="small"><?= esc($when); ?></td>
								<td class="small">
									<?php if ($isPublic): ?>
										<span class="badge badge-public">Public</span>
									<?php else: ?>
										<span class="badge badge-private">Private</span>
									<?php endif; ?>
								</td>
								<td class="small">
									<?php if ($remarks): ?>
										<?= esc($remarks); ?>
									<?php else: ?>
										<span class="text-secondary">—</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
    <?php echo form_close(); ?>
	
</div>