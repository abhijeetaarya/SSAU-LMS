<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5><?= esc($title) ?></h5>
            <small class="text-muted"><?= esc($sub_title ?? 'Audit Trail') ?></small>
        </div>
        <div>
            <a href="<?= site_url('inventory') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="inv-filter-card">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="inv-lbl">Entity Type</label>
                <select id="filterEntityType" class="form-select form-select-sm inv-input">
                    <option value="">All Types</option>
                    <option value="invoice">Invoice</option>
                    <option value="stock_assigned">Stock Assigned</option>
                    <option value="stock_return">Stock Return</option>
                    <option value="packingslip">Packing Slip</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="inv-lbl">Date From</label>
                <input type="text" id="filterDateFrom" class="form-control form-control-sm inv-input js-date" placeholder="From" />
            </div>
            <div class="col-6 col-md-2">
                <label class="inv-lbl">Date To</label>
                <input type="text" id="filterDateTo" class="form-control form-control-sm inv-input js-date" placeholder="To" />
            </div>
            <div class="col-6 col-md-3">
                <label class="inv-lbl">User</label>
                <select id="filterUser" class="form-select form-select-sm inv-input">
                    <option value="">All Users</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <button type="button" id="btnApplyFilters" class="btn btn-sm btn-primary w-100">
                    <i class="fa fa-filter me-1"></i> Filter
                </button>
            </div>
        </div>
    </div>

    <!-- DataTable -->
    <div class="inv-form-card">
        <div class="inv-form-card-body p-0">
            <div class="table-responsive">
                <table id="auditTable" class="table table-sm table-striped mb-0 inv-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Action</th>
                            <th>Entity Type</th>
                            <th>Entity ID</th>
                            <th>Lead ID</th>
                            <th>Quantity</th>
                            <th>User</th>
                            <th>Date/Time</th>
                            <th>Metadata</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Metadata Detail Modal -->
<div class="modal fade" id="metadataModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Metadata Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre id="metadataContent" class="p-3 rounded" style="background:#f8fafc;font-size:.82rem;max-height:400px;overflow:auto;"></pre>
            </div>
        </div>
    </div>
</div>

<script>
var auditListUrl = "<?= site_url('inventory/audit-log/list') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/audit-log.js'); ?>"></script>

<?php echo $this->endSection();?>
