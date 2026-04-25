<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-chart-bar me-1"></i> Inventory Reports</h5>
                    <small class="text-muted">Comprehensive reporting and analytics</small>
                </div>
            </div>

            <!-- Report Cards Grid -->
            <div class="row g-3">

                <!-- Stock Summary -->
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card h-100 inv-form-card" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('inventory/report/stock-summary'); ?>'">
                        <div class="card-body text-center p-4">
                            <div class="rounded-circle bg-label-primary d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;">
                                <i class="fa fa-boxes-stacked fa-lg"></i>
                            </div>
                            <h6 class="mb-1">Stock Summary</h6>
                            <p class="text-muted small mb-3">Current stock levels, values, and availability across all warehouses.</p>
                            <a href="<?php echo site_url('inventory/report/stock-summary'); ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-eye me-1"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Stock Movement -->
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card h-100 inv-form-card" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('inventory/report/stock-movement'); ?>'">
                        <div class="card-body text-center p-4">
                            <div class="rounded-circle bg-label-info d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;">
                                <i class="fa fa-arrows-spin fa-lg"></i>
                            </div>
                            <h6 class="mb-1">Stock Movement</h6>
                            <p class="text-muted small mb-3">Track all stock inflows, outflows, and balance changes over time.</p>
                            <a href="<?php echo site_url('inventory/report/stock-movement'); ?>" class="btn btn-sm btn-outline-info">
                                <i class="fa fa-eye me-1"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Supplier Ledger -->
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card h-100 inv-form-card" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('inventory/report/supplier-ledger'); ?>'">
                        <div class="card-body text-center p-4">
                            <div class="rounded-circle bg-label-success d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;">
                                <i class="fa fa-building fa-lg"></i>
                            </div>
                            <h6 class="mb-1">Supplier Ledger</h6>
                            <p class="text-muted small mb-3">Supplier-wise purchase orders, payments, and outstanding balances.</p>
                            <a href="<?php echo site_url('inventory/report/supplier-ledger'); ?>" class="btn btn-sm btn-outline-success">
                                <i class="fa fa-eye me-1"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Reorder Report -->
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card h-100 inv-form-card" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('inventory/report/reorder'); ?>'">
                        <div class="card-body text-center p-4">
                            <div class="rounded-circle bg-label-warning d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;">
                                <i class="fa fa-cart-shopping fa-lg"></i>
                            </div>
                            <h6 class="mb-1">Reorder Report</h6>
                            <p class="text-muted small mb-3">Products below reorder level requiring restocking action.</p>
                            <a href="<?php echo site_url('inventory/report/reorder'); ?>" class="btn btn-sm btn-outline-warning">
                                <i class="fa fa-eye me-1"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Aging Report -->
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card h-100 inv-form-card" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('inventory/report/aging'); ?>'">
                        <div class="card-body text-center p-4">
                            <div class="rounded-circle bg-label-danger d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;">
                                <i class="fa fa-hourglass-half fa-lg"></i>
                            </div>
                            <h6 class="mb-1">Aging Report</h6>
                            <p class="text-muted small mb-3">Identify slow-moving and long-held inventory items.</p>
                            <a href="<?php echo site_url('inventory/report/aging'); ?>" class="btn btn-sm btn-outline-danger">
                                <i class="fa fa-eye me-1"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Return Analysis -->
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="card h-100 inv-form-card" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('inventory/report/return-analysis'); ?>'">
                        <div class="card-body text-center p-4">
                            <div class="rounded-circle bg-label-secondary d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px;">
                                <i class="fa fa-rotate-left fa-lg"></i>
                            </div>
                            <h6 class="mb-1">Return Analysis</h6>
                            <p class="text-muted small mb-3">Analyze return trends, reasons, and product condition data.</p>
                            <a href="<?php echo site_url('inventory/report/return-analysis'); ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fa fa-eye me-1"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<?php echo $this->endSection();?>
