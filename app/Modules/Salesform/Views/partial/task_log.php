<?php
/**
 * @var array $task
 * @var array $logs
 */
?>

<div class="task-log-wrapper">

    <!-- header -->
    <div class="task-log-header-card card">
        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="title"><?= esc($task['task_name']); ?></div>
                <div class="subtitle">
                    Lead #<?= (int) $task['lead_id']; ?>
                    <span class="mx-1">•</span>
                    Task ID <?= (int) $task['id']; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($logs)): ?>

        <div class="alert alert-light border small mb-0">
            No task activity recorded yet.
        </div>

    <?php else: ?>

        <ul class="task-log-list">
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
                ?>
                <li class="task-log-item">
                    <div class="task-log-dot"></div>

                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="task-log-action">
                                <?= esc(ucfirst($log['action'])); ?>
                                <span class="task-log-status">
                                    (<?= esc($from); ?> → <?= esc($to); ?>)
                                </span>
                            </div>

                            <?php if (!empty($log['log_note'])): ?>
                                <div class="task-log-note">
                                    <?= esc($log['log_note']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="task-log-meta">
                            <span><?= esc($when); ?></span>
                            <span>By <?= esc($actor); ?></span>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php endif; ?>

</div>