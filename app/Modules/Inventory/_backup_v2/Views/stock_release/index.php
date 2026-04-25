<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-select-bs5/select.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">
            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><?= esc($title) ?></h5>
                    <small class="text-muted"><?= esc($sub_title ?? 'Allocated Stock') ?></small>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if (!empty($canAssignCustomer)): ?>
                    <a href="<?= site_url('inventory/assign/customer') ?>" class="btn btn-sm btn-success">
                        <i class="fa fa-share me-1"></i> Assign by Customer
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($canAssignProduct)): ?>
                    <a href="<?= site_url('inventory/assign/product') ?>" class="btn btn-sm btn-outline-success">
                        <i class="fa fa-share-alt me-1"></i> Assign by Product
                    </a>
                    <?php endif; ?>
                    <a href="<?= site_url('inventory') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Dashboard
                    </a>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="inv-filter-card">
                <form id="allocatedFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Product</label>
                            <select name="filter_product" id="filter_product" class="form-select form-select-sm inv-input">
                                <option value="">All Products</option>
                                <?php foreach ($products ?? [] as $pid => $p): ?>
                                <option value="<?= esc($pid) ?>"><?= esc($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Date From</label>
                            <input type="text" name="filter_date_from" id="filter_date_from" class="form-control form-control-sm inv-input js-date" placeholder="From" />
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Date To</label>
                            <input type="text" name="filter_date_to" id="filter_date_to" class="form-control form-control-sm inv-input js-date" placeholder="To" />
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Search</label>
                            <input type="text" name="filter_keyword" id="filter_keyword" class="form-control form-control-sm inv-input" placeholder="Ref / Name" />
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fa fa-filter me-1"></i> Filter
                            </button>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="fa fa-times me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="allocatedTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th style="width:120px">Action</th>
                                    <th>Ref No</th>
                                    <th>Customer</th>
                                    <th>Products Sold</th>
                                    <th>Products Assigned</th>
                                    <th>Assigned Date</th>
                                    <th>Assigned By</th>
                                    <th>Packed On</th>
                                    <th>Packed By</th>
                                    <th>Received By</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script>
var canEdit   = <?= json_encode(!empty($canEdit)) ?>;
var canDelete = <?= json_encode(!empty($canDelete)) ?>;
var canReturn = <?= json_encode(!empty($canReturn)) ?>;
var allocatedListUrl   = "<?= site_url('inventory/allocated/list') ?>";
var editAssignmentUrl  = "<?= site_url('inventory/assignment') ?>";
var deleteAllUrl       = "<?= site_url('inventory/assignment/all') ?>";
var returnStockUrl     = "<?= site_url('inventory/return') ?>";
var packingSlipUrl     = "<?= site_url('inventory/packingslip') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/stock-release.js'); ?>"></script>

<?php echo $this->endSection();?>
