<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">
            <a href="<?= site_url('consent-master/forms/' . $form['id']) ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-code-branch text-primary me-1"></i> Versions
            <small class="text-muted fw-normal ms-1">&mdash; <?= esc($form['title'] ?? '') ?></small>
        </h5>
        <a href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/create') ?>" class="btn btn-sm btn-primary waves-effect">
            <i class="fas fa-plus me-1"></i> Create New Draft
        </a>
    </div>

    <?php if (!empty(session('success'))): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty(session('error'))): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-1"></i> <?= esc(session('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3" style="width:100px;font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Version</th>
                            <th style="width:120px;font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Status</th>
                            <th style="width:80px;font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Used</th>
                            <th class="pe-3" style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($versions)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="fas fa-code-branch fa-2x d-block mb-2 opacity-50"></i>
                                No versions yet. Click <strong>Create New Draft</strong> to start.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($versions as $v): ?>
                        <?php
                            $st    = strtolower((string) ($v['status'] ?? ''));
                            $badge = ($st === 'published') ? 'success' : (($st === 'draft') ? 'warning' : 'secondary');
                            $label = ($st === 'published') ? 'LIVE' : strtoupper($st);
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold" style="font-size:.85rem;">v<?= (int) $v['version'] ?></td>
                            <td><span class="badge bg-<?= $badge ?>" style="font-size:.7rem;"><?= esc($label) ?></span></td>
                            <td style="font-size:.85rem;">
                                <span class="text-muted"><?= (int) ($v['used_count'] ?? 0) ?></span>
                            </td>
                            <td>
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary waves-effect"
                                       href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $v['id'] . '/preview') ?>">
                                        <i class="fas fa-eye me-1"></i> Preview
                                    </a>
                                    <?php if ($st === 'draft'): ?>
                                    <a class="btn btn-sm btn-primary waves-effect"
                                       href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $v['id'] . '/edit') ?>">
                                        <i class="fas fa-pencil-alt me-1"></i> Edit
                                    </a>
                                    <form method="post" class="d-inline"
                                          action="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $v['id'] . '/publish') ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-success waves-effect">
                                            <i class="fas fa-rocket me-1"></i> Make Live
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <span class="text-muted ms-2" style="font-size:.8rem;"><i class="fas fa-lock me-1"></i> Read-only</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-2">
        <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i>
            Drafts are editable. Live and archived versions are read-only. Publishing does not affect already-sent consents.
        </small>
    </div>
</div>

<?= $this->endSection() ?>
