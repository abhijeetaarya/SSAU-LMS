<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('app-setting') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-history text-primary me-1"></i> <?= esc($type) ?> Terms &amp; Conditions &mdash; Version History
        </h5>
    </div>

    <div class="card">
        <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center">
            <h6 class="mb-0"><i class="fas fa-list me-2 text-muted"></i>All Versions</h6>
            <span class="text-muted small"><?= count($versions) ?> version<?= count($versions) === 1 ? '' : 's' ?></span>
        </div>
        <div class="card-body p-0">

            <?php if (empty($versions)) : ?>
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                    No versions yet.
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:90px;">Version</th>
                                <th style="width:110px;">Status</th>
                                <th>Created By</th>
                                <th style="width:200px;">Created At</th>
                                <th style="width:130px;" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($versions as $v) : ?>
                                <tr>
                                    <td><span class="fw-semibold">v<?= esc($v['version_no']) ?></span></td>
                                    <td>
                                        <?php if ((int) $v['status'] === 1) : ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else : ?>
                                            <span class="badge bg-secondary">Archived</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($v['created_by_name'] ?? '—') ?: '—' ?></td>
                                    <td><?= esc($v['created_at'] ?? '—') ?></td>
                                    <td class="text-end">
                                        <a href="<?= base_url('app-setting/tnc-version/' . (int) $v['id']) ?>"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye me-1"></i> Preview
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>
        <div class="card-footer text-center bg-light py-3">
            <a href="<?= base_url('app-setting') ?>" class="btn btn-outline-secondary waves-effect">
                <i class="fas fa-arrow-left me-1"></i> Back to App Settings
            </a>
        </div>
    </div>

</div>

<?php echo $this->endSection();?>
