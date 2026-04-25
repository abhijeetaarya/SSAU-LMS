<?php
/**
 * @var int   $lead_id
 * @var array $logs
 */
?>

<div class="lead-task-log-wrapper">

    <div class="lead-task-log-header-card card">
        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="title">Task activity log</div>
                <div class="subtitle">
                    Lead #<?= (int) $lead_id; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($logs)): ?>

        <div class="alert alert-light border small mb-0">
            No task activity recorded yet for this lead.
        </div>

    <?php else: ?>

        <ul class="lead-task-log-list">
            <?php foreach ($logs as $log): ?>
                <?php
                $from = $log['old_status'] !== null && $log['old_status'] !== ''
                    ? $log['old_status']
                    : '–';
                $to   = $log['new_status'] !== null && $log['new_status'] !== ''
                    ? $log['new_status']
                    : '–';

                $actor = $log['actor_name'] ?? '';
                if ($actor === '' && !empty($log['log_by'])) {
                    $actor = 'User #' . (int) $log['log_by'];
                }
                if ($actor === '') {
                    $actor = 'System';
                }

                $when = date('d M Y H:i', strtotime($log['log_at']));
                $taskName = $log['task_name'] ?: ('Task ID ' . (int) $log['task_id']);
                ?>
                <li class="lead-task-log-item">
                    <div class="lead-task-log-dot"></div>

                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="lead-task-log-task">
                                <?= esc($taskName); ?>
                                <span class="lead-task-log-task-label">
                                    (Lead Task #<?= (int) $log['lead_task_id']; ?>)
                                </span>
                            </div>

                            <div class="lead-task-log-action">
                                <?= esc(ucfirst($log['action'])); ?>
                                <span class="lead-task-log-status">
                                    (<?= esc($from); ?> → <?= esc($to); ?>)
                                </span>
                            </div>

                            <?php if (!empty($log['log_note'])): ?>
                                <div class="lead-task-log-note">
                                    <?= esc($log['log_note']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="lead-task-log-meta">
                            <span><?= esc($when); ?></span>
                            <span>By <?= esc($actor); ?></span>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php endif; ?>

</div>