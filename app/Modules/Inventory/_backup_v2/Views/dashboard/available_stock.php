<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5><?= esc($title) ?></h5>
            <small class="text-muted"><?= esc($sub_title ?? 'Available Stock') ?></small>
        </div>
        <div>
            <a href="<?= site_url('inventory') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Row -->
    <div class="inv-filter-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small mb-1">Product</label>
                <select id="filterProduct" class="form-select form-select-sm">
                    <option value="">All Products</option>
                    <?php foreach ($products ?? [] as $pid => $p): ?>
                    <option value="<?= esc($pid) ?>"><?= esc($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small mb-1">Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="in_stock">In Stock</option>
                    <option value="low">Low Stock</option>
                    <option value="out">Out of Stock</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <button type="button" id="btnFilter" class="btn btn-sm btn-outline-primary w-100">
                    <i class="fas fa-filter me-1"></i>Filter
                </button>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="fas fa-times me-1"></i>Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Stock Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tblAvailableStock" class="table table-sm table-hover inv-table inv-table-responsive align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width:35px">#</th>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Size</th>
                            <th>Model</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Assigned</th>
                            <th class="text-end">Installed</th>
                            <th class="text-end">Allocated</th>
                            <th class="text-end">Available</th>
                            <th class="text-end">Total Stock</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') ?>"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js') ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/core.js') ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/dashboard.js') ?>"></script>

<?php echo $this->endSection();?>
