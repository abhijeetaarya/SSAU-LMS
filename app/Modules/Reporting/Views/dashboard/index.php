<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Dashboards</h4>
        <button class="btn btn-primary btn-sm" id="btnCreateDashboard">
            <i class="fas fa-plus me-1"></i> New Dashboard
        </button>
    </div>

    <?php if (empty($dashboards)): ?>
        <div class="alert alert-info">No dashboards yet. Create one to get started.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($dashboards as $dash): ?>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= esc($dash['name']) ?></h5>
                            <?php if (!empty($dash['description'])): ?>
                                <p class="card-text text-muted small"><?= esc($dash['description']) ?></p>
                            <?php endif; ?>
                            <div class="mt-2">
                                <?php if ((int)$dash['is_shared']): ?>
                                    <span class="badge bg-info">Shared</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Private</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="<?= site_url('reporting/dashboards/view/' . $dash['slug']) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye me-1"></i> View
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('btnCreateDashboard')?.addEventListener('click', function() {
    AppOffcanvas.open({
        url: '<?= site_url('reporting/dashboards/form') ?>',
        method: 'GET',
        size: 'md',
        onSuccess: () => location.reload()
    });
});
</script>
<?= $this->endSection() ?>
