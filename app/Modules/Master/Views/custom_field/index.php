<?php echo $this->extend('template/index');?>
<?= $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-puzzle-piece text-primary me-1"></i> Custom Fields
            <small class="text-muted fw-normal ms-1">&mdash; <?= esc($module['module_label']); ?></small>
        </h5>
        <a href="<?= site_url('custom-fields/create?module=' . $module['module_key']); ?>" class="btn btn-sm btn-primary waves-effect">
            <i class="fas fa-plus me-1"></i> Add Field
        </a>
    </div>

    <?php if (session('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session('success')); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3" style="width:40px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">#</th>
                            <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Label</th>
                            <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Field Key</th>
                            <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Type</th>
                            <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Stage</th>
                            <th style="width:70px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Required</th>
                            <th style="width:50px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Sort</th>
                            <th style="width:70px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Status</th>
                            <th class="pe-3 text-end" style="width:120px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($fields)): ?>
                        <?php foreach ($fields as $i => $f): ?>
                        <tr>
                            <td class="ps-3 text-muted" style="font-size:.78rem;"><?= $i + 1 ?></td>
                            <td style="font-size:.85rem;font-weight:500;"><?= esc($f['label']) ?></td>
                            <td><code style="font-size:.78rem;"><?= esc($f['name']) ?></code></td>
                            <td>
                                <?php
                                    $typeIcons = [
                                        'text' => 'fa-font', 'textarea' => 'fa-align-left', 'number' => 'fa-hashtag',
                                        'select' => 'fa-list', 'radio' => 'fa-dot-circle', 'checkbox' => 'fa-check-square',
                                        'date' => 'fa-calendar', 'datetime' => 'fa-clock', 'file' => 'fa-paperclip',
                                        'signature' => 'fa-signature', 'terms' => 'fa-file-contract',
                                        'location' => 'fa-map-marker-alt', 'json_table' => 'fa-table',
                                    ];
                                    $typeIcon = $typeIcons[$f['type']] ?? 'fa-code';
                                ?>
                                <span style="font-size:.82rem;"><i class="fas <?= $typeIcon ?> me-1 text-muted" style="font-size:.7rem;"></i><?= esc(ucfirst($f['type'])) ?></span>
                            </td>
                            <td style="font-size:.82rem;color:#667085;"><?= esc($f['stage_id'] ?: '-') ?></td>
                            <td>
                                <?php if ($f['is_required']): ?>
                                <span class="badge bg-label-danger" style="font-size:.68rem;">Yes</span>
                                <?php else: ?>
                                <span class="text-muted" style="font-size:.78rem;">No</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.82rem;color:#667085;"><?= esc($f['sort_order']) ?></td>
                            <td>
                                <?php if ($f['status']): ?>
                                <span class="badge bg-label-success" style="font-size:.68rem;">Active</span>
                                <?php else: ?>
                                <span class="badge bg-label-secondary" style="font-size:.68rem;">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="pe-3 text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= site_url('custom-fields/edit/' . $f['id']); ?>" class="btn btn-sm btn-outline-primary waves-effect" title="Edit">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    <a href="<?= site_url('custom-fields/delete/' . $f['id']); ?>"
                                       class="btn btn-sm btn-outline-danger waves-effect" title="Delete"
                                       onclick="return confirm('Delete this field?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-puzzle-piece fa-2x d-block mb-2 opacity-25"></i>
                                No fields defined yet. Click <strong>Add Field</strong> to get started.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
