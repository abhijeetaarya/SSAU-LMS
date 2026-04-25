<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-sms text-primary me-1"></i> SMS Templates
        </h5>
        <a class="btn btn-sm btn-primary waves-effect" href="<?= site_url('sms-templates/create') ?>">
            <i class="fas fa-plus me-1"></i> Create Template
        </a>
    </div>

    <?php if (session()->getFlashdata('message')): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('message')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-1"></i> <?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-medium mb-1">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="" <?= empty($type) ? 'selected' : '' ?>>All Types</option>
                        <?php if (auth()->user()->can('master.system_sms_template')): ?>
                        <option value="system" <?= ($type === 'system') ? 'selected' : '' ?>>System</option>
                        <?php endif; ?>
                        <?php if (auth()->user()->can('master.common_sms_template')): ?>
                        <option value="common" <?= ($type === 'common') ? 'selected' : '' ?>>Common</option>
                        <?php endif; ?>
                        <option value="individual" <?= ($type === 'individual') ? 'selected' : '' ?>>Individual</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-medium mb-1">Search</label>
                    <input type="text" name="q" class="form-control form-control-sm" value="<?= esc($q ?? '') ?>" placeholder="Search by code or name...">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary waves-effect" type="submit"><i class="fas fa-search me-1"></i> Apply</button>
                    <a class="btn btn-sm btn-outline-secondary waves-effect" href="<?= site_url('sms-templates') ?>"><i class="fas fa-undo me-1"></i> Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3" style="width:50px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">#</th>
                            <th style="width:90px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Type</th>
                            <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Code</th>
                            <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Name</th>
                            <th style="width:80px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Status</th>
                            <th class="text-end pe-3" style="width:120px;font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-sms fa-2x d-block mb-2 opacity-25"></i>
                                No templates found.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($rows as $i => $r): ?>
                        <?php
                            $isSystem = (($r['template_type'] ?? '') === 'system');
                            $typeBadge = $isSystem ? 'danger' : (($r['template_type'] === 'common') ? 'primary' : 'info');
                        ?>
                        <tr>
                            <td class="ps-3 text-muted" style="font-size:.78rem;"><?= (int) $r['id'] ?></td>
                            <td>
                                <span class="badge bg-label-<?= $typeBadge ?>" style="font-size:.68rem;">
                                    <?= esc(ucfirst($r['template_type'] ?? 'common')) ?>
                                </span>
                            </td>
                            <td><code style="font-size:.78rem;"><?= esc($r['code']) ?></code></td>
                            <td style="font-size:.85rem;font-weight:500;"><?= esc($r['name']) ?></td>
                            <td>
                                <?php if ((int) $r['is_active'] === 1): ?>
                                <span class="badge bg-label-success" style="font-size:.68rem;">Active</span>
                                <?php else: ?>
                                <span class="badge bg-label-secondary" style="font-size:.68rem;">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <?php if (!$isSystem): ?>
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary waves-effect" href="<?= site_url('sms-templates/edit/' . $r['id']) ?>" title="Edit">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    <form class="d-inline" method="post" action="<?= site_url('sms-templates/delete/' . $r['id']) ?>" onsubmit="return confirm('Delete this template?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger waves-effect" title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                                <?php else: ?>
                                <span class="text-muted" style="font-size:.75rem;"><i class="fas fa-lock me-1"></i>Locked</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection(); ?>
