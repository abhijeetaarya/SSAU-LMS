<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">
            <a href="<?= site_url('consent-master/forms') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-eye text-primary me-1"></i> Preview
            <small class="text-muted fw-normal ms-1">&mdash; <?= esc($form['title'] ?? '') ?> v<?= (int) $ver['version'] ?></small>
        </h5>
        <div class="d-flex align-items-center gap-2">
            <?php
                $st    = strtolower((string) ($ver['status'] ?? ''));
                $badge = ($st === 'published') ? 'success' : (($st === 'draft') ? 'warning' : 'secondary');
                $label = ($st === 'published') ? 'LIVE' : strtoupper($st);
            ?>
            <span class="badge bg-<?= $badge ?>" style="font-size:.75rem;"><?= esc($label) ?></span>
            <?php if ($st === 'draft'): ?>
            <a href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $ver['id'] . '/edit') ?>"
               class="btn btn-sm btn-primary waves-effect">
                <i class="fas fa-pencil-alt me-1"></i> Edit Draft
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0"><i class="fas fa-file-alt me-2 text-muted"></i>Content Preview</h6>
        </div>
        <div class="card-body">
            <?= $ver['html_body'] ?? '' ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
