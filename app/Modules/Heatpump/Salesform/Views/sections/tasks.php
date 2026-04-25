<?php $l = $lead; ?>

<?php if (!empty($leadTasks)): ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered" style="font-size:.78rem">
        <thead class="table-light"><tr><th style="width:30px"></th><th>Task</th><th>Status</th><th>Completed</th></tr></thead>
        <tbody>
            <?php foreach ($leadTasks as $t): ?>
            <tr>
                <td class="text-center">
                    <input type="checkbox" class="form-check-input task-complete-check" data-id="<?= (int)$t['id'] ?>" <?= (int)$t['is_completed'] ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                </td>
                <td><?= esc($t['task_name'] ?? '') ?></td>
                <td>
                    <?php if ((int)$t['is_completed']): ?>
                    <span class="badge bg-success">Done</span>
                    <?php else: ?>
                    <span class="badge bg-warning">Pending</span>
                    <?php endif; ?>
                </td>
                <td><?= !empty($t['completed_at']) ? datetime_display($t['completed_at']) : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="text-muted small">No tasks assigned.</div>
<?php endif; ?>
