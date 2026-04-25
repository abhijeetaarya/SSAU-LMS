<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0"><?= esc($title ?? 'Task Rules') ?></h5>
        <div class="d-flex gap-2">
            <a href="<?= base_url('tasks') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
                <i class="fa-solid fa-list-check me-1"></i> Task Master
            </a>
            <a href="<?= base_url('tasks/task-rules/create') ?>" class="btn btn-sm btn-primary waves-effect">
                <i class="fa-solid fa-plus me-1"></i> Create Rule
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2">
            <i class="fa-solid fa-circle-check me-1"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2">
            <i class="fa-solid fa-circle-exclamation me-1"></i><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rule</th>
                            <th>Trigger Event</th>
                            <th class="text-center">Status</th>
                            <th>Created</th>
                            <th class="text-center" width="100">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($rules)): ?>
                            <?php foreach ($rules as $r): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium"><?= esc($r['rule_name']) ?></div>
                                        <?php if (! empty($r['description'])): ?>
                                            <small class="text-muted"><?= esc(mb_strimwidth($r['description'], 0, 80, '...')) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $eventLabels = [
                                            'system_type_change' => ['System Type Changed', 'info'],
                                            'rebate_change'      => ['Rebate Changed', 'warning'],
                                            'status_change'      => ['Status Changed', 'primary'],
                                        ];
                                        $ev = $eventLabels[$r['trigger_event']] ?? [esc($r['trigger_event']), 'secondary'];
                                        ?>
                                        <span class="badge bg-label-<?= $ev[1] ?>"><?= $ev[0] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <form action="<?= base_url('tasks/task-rules/delete/' . $r['id'] . '/' . $r['is_active']) ?>"
                                              method="post" class="d-inline"
                                              onsubmit="return confirm('<?= $r['is_active'] ? 'Deactivate' : 'Activate' ?> this rule?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-icon waves-effect <?= $r['is_active'] ? 'btn-text-success' : 'btn-text-secondary' ?>"
                                                    title="<?= $r['is_active'] ? 'Active - Click to deactivate' : 'Inactive - Click to activate' ?>">
                                                <?php if ($r['is_active']): ?>
                                                    <i class="fa-solid fa-toggle-on fa-lg"></i>
                                                <?php else: ?>
                                                    <i class="fa-solid fa-toggle-off fa-lg"></i>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= datetime_display(esc($r['created_at'])) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= base_url('tasks/task-rules/edit/' . $r['id']) ?>"
                                           class="btn btn-sm btn-icon btn-outline-primary waves-effect" title="Edit">
                                            <i class="fa-solid fa-pen-to-square fa-sm"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fa-solid fa-filter-circle-xmark fa-2x mb-2 d-block opacity-50"></i>
                                    No rules found. Click "Create Rule" to get started.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection(); ?>
