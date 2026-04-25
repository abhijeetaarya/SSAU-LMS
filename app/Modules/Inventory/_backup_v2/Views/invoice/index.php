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
                    <h5><?php echo esc($title); ?></h5>
                    <small class="text-muted"><?php echo esc($sub_title ?? 'Supplier Invoices'); ?></small>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if (!empty($canCreate)): ?>
                    <a href="<?= site_url('inventory/invoice/create') ?>" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus me-1"></i> Add Stock
                    </a>
                    <a href="<?= site_url('inventory/invoice/individual') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-user-plus me-1"></i> Individual Stock
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="inv-filter-card">
                <form id="invoiceFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Supplier</label>
                            <select name="filter_supplier" id="filterSupplier" class="form-select form-select-sm inv-input">
                                <option value="">All Suppliers</option>
                                <?php foreach ($suppliers ?? [] as $s): ?>
                                <option value="<?= esc($s['id']) ?>"><?= esc($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Payment Status</label>
                            <select name="filter_payment_status" id="filterPaymentStatus" class="form-select form-select-sm inv-input">
                                <option value="">All</option>
                                <option value="Paid">Paid</option>
                                <option value="Partial paid">Partial</option>
                                <option value="Unpaid">Unpaid</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fa fa-filter me-1"></i> Apply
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

            <!-- Summary Strip -->
            <div class="inv-summary-strip" id="invoiceSummaryStrip">
                <div class="inv-summary-pill">
                    <span class="text-muted">Total Invoices:</span>
                    <b id="sumTotalInvoices">-</b>
                </div>
                <div class="inv-summary-pill">
                    <span class="text-muted">Total Amount:</span>
                    <b id="sumTotalAmount">-</b>
                </div>
                <div class="inv-summary-pill">
                    <span class="text-muted">Total Paid:</span>
                    <b class="text-success" id="sumTotalPaid">-</b>
                </div>
                <div class="inv-summary-pill">
                    <span class="text-muted">Balance:</span>
                    <b class="text-danger" id="sumBalance">-</b>
                </div>
            </div>

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="invoiceTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Action</th>
                                    <th>Supplier</th>
                                    <th>Invoice No</th>
                                    <th>Invoice Date</th>
                                    <th>Stock In</th>
                                    <th>Amount</th>
                                    <th>Paid</th>
                                    <th>Status</th>
                                    <th>Added By</th>
                                    <th>Added On</th>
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
var canEdit    = <?= json_encode(!empty($canEdit)) ?>;
var canDelete  = <?= json_encode(!empty($canDelete)) ?>;
var canPayment = <?= json_encode(!empty($canPayment)) ?>;
</script>
<script src="<?= base_url('public/assets/js/inventory/invoice-list.js'); ?>"></script>

<?php echo $this->endSection();?>
