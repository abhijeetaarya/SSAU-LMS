<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('app-setting/tnc-history/' . esc($type)) ?>" class="text-muted me-2">
                <i class="fas fa-arrow-left"></i>
            </a>
            <i class="fas fa-file-contract text-primary me-1"></i>
            <?= esc($type) ?> T&amp;C &mdash; Version <?= esc($version['version_no']) ?>
        </h5>
        <?php if ((int) $version['status'] === 1) : ?>
            <span class="badge bg-success">Active</span>
        <?php else : ?>
            <span class="badge bg-secondary">Archived</span>
        <?php endif; ?>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="row small">
                <div class="col-md-4">
                    <span class="text-muted">Version:</span>
                    <span class="fw-semibold ms-1">v<?= esc($version['version_no']) ?></span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted">Created By:</span>
                    <span class="fw-semibold ms-1"><?= esc($version['created_by_name'] ?? '—') ?: '—' ?></span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted">Created At:</span>
                    <span class="fw-semibold ms-1"><?= esc($version['created_at'] ?? '—') ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0"><i class="fas fa-eye me-2 text-muted"></i>Preview (read-only)</h6>
        </div>
        <div class="card-body">
            <?= $version['tnc'] ?>
        </div>
        <div class="card-footer text-center bg-light py-3">
            <a href="<?= base_url('app-setting/tnc-history/' . esc($type)) ?>" class="btn btn-outline-secondary waves-effect">
                <i class="fas fa-arrow-left me-1"></i> Back to History
            </a>
        </div>
    </div>

</div>

<?php echo $this->endSection();?>
