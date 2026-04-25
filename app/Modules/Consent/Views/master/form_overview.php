<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">
            <a href="<?= site_url('consent-master/forms') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-file-signature text-primary me-1"></i> <?= esc($form['title'] ?? 'Consent Form') ?>
        </h5>
        <div class="d-flex gap-2">
            <a href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions') ?>" class="btn btn-sm btn-outline-info waves-effect">
                <i class="fas fa-code-branch me-1"></i> All Versions
            </a>
            <a href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/create') ?>" class="btn btn-sm btn-primary waves-effect">
                <i class="fas fa-plus me-1"></i> Create New Draft
            </a>
        </div>
    </div>

    <?php if (!empty(session('success'))): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty(session('error'))): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-1"></i> <?= esc(session('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0"><i class="fas fa-broadcast-tower me-2 text-muted"></i>Live Version</h6>
        </div>
        <div class="card-body">
            <?php if (!empty($liveVersion)): ?>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="badge bg-success me-2" style="font-size:.8rem;">v<?= (int) $liveVersion['version'] ?></span>
                    <span style="font-size:.85rem;color:#475467;">Currently live &mdash; read-only. Create a new draft to make changes.</span>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-secondary waves-effect" href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $liveVersion['id'] . '/preview') ?>">
                        <i class="fas fa-eye me-1"></i> Preview
                    </a>
                    <a class="btn btn-sm btn-primary waves-effect" href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/create') ?>">
                        <i class="fas fa-copy me-1"></i> Clone Live to Draft
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-4 text-muted">
                <i class="fas fa-info-circle fa-2x d-block mb-2 opacity-50"></i>
                No live (published) version yet. Create a new draft, edit it, then click <strong>Make Live</strong>.
            </div>
            <?php endif; ?>
        </div>
        <div class="card-footer bg-white border-top">
            <small class="text-muted">
                <i class="fas fa-lock me-1"></i>
                Customers always see the version that was sent to them. Publishing a new version does not change already-sent consents.
            </small>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
