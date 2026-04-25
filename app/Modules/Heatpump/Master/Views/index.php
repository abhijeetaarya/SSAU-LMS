<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('hp/dashboard') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-sliders-h text-danger me-2"></i>HP Settings
        </h5>
        <?php if (auth()->user()->inGroup('superadmin')): ?>
        <a href="<?= base_url('hp/master/sync-permissions') ?>" class="btn btn-sm btn-outline-primary"
           onclick="return confirm('This will add all heatpump permissions to superadmin & manager groups. Continue?')">
            <i class="fas fa-sync me-1"></i> Sync HP Permissions
        </a>
        <?php endif; ?>
    </div>

    <?php if (session('message')): ?>
    <div class="alert alert-success alert-dismissible fade show small">
        <i class="fas fa-check-circle me-1"></i> <?= esc(session('message')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- App Setting -->
    <h6 class="fw-bold text-muted mb-2" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.5px">
        <i class="fas fa-shield-alt me-1"></i> App Setting
    </h6>
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('hp/master/sidebar-menu') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-bars text-danger mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Sidebar Menu</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Manage HP sidebar order & role visibility</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('hp/master/leads-view') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-table-columns text-primary mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Leads List View</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Configure lead columns per role</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('hp/master/lead-actions') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-bolt text-warning mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Leads List Action</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Configure lead row & toolbar actions per role</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('hp/master/search-fields') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-search text-info mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Advance Search Fields</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Manage lead advance search field definitions</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('hp/master/salesform-access') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-file-shield text-success mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Salesform Access</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Manage salesform section access per role</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('master/dashboard-widgets') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-th-large text-secondary mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Dashboard Widgets</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Manage dashboard widgets & access</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Access & Permissions -->
    <h6 class="fw-bold text-muted mb-2" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.5px">
        <i class="fas fa-user-shield me-1"></i> Access & Permissions
    </h6>
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('acl/groups') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-users text-warning mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Groups & Roles</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Manage user groups & permission matrix</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('acl/permissions') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-key text-info mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">Permissions</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">View & manage all permissions</p>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="<?= base_url('acl/users') ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-user-cog text-success mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-1" style="font-size:.85rem">User Permissions</h6>
                    <p class="text-muted mb-0" style="font-size:.7rem">Grant/revoke permissions per user</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Master Data -->
    <h6 class="fw-bold text-muted mb-2" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.5px">
        <i class="fas fa-database me-1"></i> Master Data
    </h6>
    <div class="row g-3">
        <?php foreach ($cards as $card): ?>
        <div class="col-md-3 col-sm-6">
            <a href="<?= esc($card['url']) ?>" class="card shadow-sm text-decoration-none h-100" style="transition:transform .15s">
                <div class="card-body text-center py-4">
                    <i class="fas fa-cog text-primary mb-2" style="font-size:1.5rem"></i>
                    <h6 class="fw-bold mb-0" style="font-size:.85rem"><?= esc($card['title']) ?></h6>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php echo $this->endSection(); ?>
