<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i><?php echo esc($title ?? 'Inventory Dashboard'); ?></h5>
            <small class="text-muted"><?php echo esc($sub_title ?? 'Overview of stock levels and activity'); ?></small>
        </div>
    </div>

    <!-- Quick Action Buttons -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php if (!empty($canAddStock)): ?>
        <a href="<?php echo site_url('inventory/invoice/create'); ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i>Add Stock
        </a>
        <?php endif; ?>
        <?php if (!empty($canAddIndividual)): ?>
        <a href="<?php echo site_url('inventory/invoice/create-individual'); ?>" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-user-plus me-1"></i>Individual Stock
        </a>
        <?php endif; ?>
        <?php if (!empty($canAssignCustomer)): ?>
        <a href="<?php echo site_url('inventory/assign/customer'); ?>" class="btn btn-sm btn-success">
            <i class="fas fa-share-from-square me-1"></i>Assign by Customer
        </a>
        <?php endif; ?>
        <?php if (!empty($canAssignProduct)): ?>
        <a href="<?php echo site_url('inventory/assign/product'); ?>" class="btn btn-sm btn-outline-success">
            <i class="fas fa-boxes-packing me-1"></i>Assign by Product
        </a>
        <?php endif; ?>
    </div>

    <!-- Summary KPI Cards — 3 per row on desktop, 2 on tablet, 1 on small mobile -->
    <div class="row g-3 mb-4" id="summaryCards">
        <div class="col-6 col-md-4">
            <div class="card inv-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-3">
                    <div class="stat-icon bg-label-primary"><i class="fas fa-cube"></i></div>
                    <div>
                        <div class="stat-value" id="cardTotalProducts"><span class="spinner-border spinner-border-sm"></span></div>
                        <div class="stat-label">Total Products</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card inv-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-3">
                    <div class="stat-icon bg-label-success"><i class="fas fa-check-circle"></i></div>
                    <div>
                        <div class="stat-value text-success" id="cardAvailableNow"><span class="spinner-border spinner-border-sm"></span></div>
                        <div class="stat-label">Available Now</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card inv-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-3">
                    <div class="stat-icon bg-label-info"><i class="fas fa-share-from-square"></i></div>
                    <div>
                        <div class="stat-value text-info" id="cardAllocated"><span class="spinner-border spinner-border-sm"></span></div>
                        <div class="stat-label">Allocated</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card inv-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-3">
                    <div class="stat-icon bg-label-warning"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="stat-value text-warning" id="cardNeedReorder"><span class="spinner-border spinner-border-sm"></span></div>
                        <div class="stat-label">Need Reorder</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card inv-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-3">
                    <div class="stat-icon bg-label-secondary"><i class="fas fa-dollar-sign"></i></div>
                    <div>
                        <div class="stat-value" id="cardStockValue"><span class="spinner-border spinner-border-sm"></span></div>
                        <div class="stat-label">Stock Value</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card inv-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-3">
                    <div class="stat-icon bg-label-danger"><i class="fas fa-credit-card"></i></div>
                    <div>
                        <div class="stat-value text-danger" id="cardPaymentDue"><span class="spinner-border spinner-border-sm"></span></div>
                        <div class="stat-label">Payment Due</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Available Stock Table -->
    <div class="card shadow-sm rounded-3 mb-3 inv-table-wrap">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-semibold"><i class="fas fa-cubes me-2 text-primary"></i>Available Stock</h6>
            <a href="<?php echo site_url('inventory/available-stock'); ?>" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-expand me-1"></i>Full View
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tblAvailableStock" class="table table-sm inv-table align-middle w-100">
                    <thead>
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

    <!-- Quick Navigation Links -->
    <div class="row g-3">
        <?php if (auth()->user()->can('inventory.invoice.view')): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <a href="<?php echo site_url('inventory/invoice'); ?>" class="inv-quick-link">
                <div class="ql-icon bg-label-primary"><i class="fas fa-file-invoice"></i></div>
                <div>
                    <div class="ql-title">Supplier Invoices</div>
                    <div class="ql-desc">Manage purchase invoices &amp; payments</div>
                </div>
            </a>
        </div>
        <?php endif; ?>
        <?php if (auth()->user()->can('inventory.allocated.view')): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="inv-quick-link">
                <div class="ql-icon bg-label-info"><i class="fas fa-share-from-square"></i></div>
                <div>
                    <div class="ql-title">Allocated Stock</div>
                    <div class="ql-desc">View assigned stock &amp; packing slips</div>
                </div>
            </a>
        </div>
        <?php endif; ?>
        <?php if (auth()->user()->can('inventory.mismatch.view')): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <a href="<?php echo site_url('inventory/mismatch'); ?>" class="inv-quick-link">
                <div class="ql-icon bg-label-warning"><i class="fas fa-triangle-exclamation"></i></div>
                <div>
                    <div class="ql-title">Mismatch</div>
                    <div class="ql-desc">Sold vs assigned discrepancies</div>
                </div>
            </a>
        </div>
        <?php endif; ?>
        <div class="col-6 col-md-4 col-xl-3">
            <a href="<?php echo site_url('inventory/stock-to-order'); ?>" class="inv-quick-link">
                <div class="ql-icon bg-label-danger"><i class="fas fa-cart-shopping"></i></div>
                <div>
                    <div class="ql-title">Stock to Order</div>
                    <div class="ql-desc">Products below reorder threshold</div>
                </div>
            </a>
        </div>
    </div>

</div>

<?php echo $phptojs ?? ''; ?>
<script src="<?php echo base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/dashboard.js'); ?>"></script>

<?php echo $this->endSection();?>
