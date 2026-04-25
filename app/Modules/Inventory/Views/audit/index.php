<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-clock-rotate-left me-2"></i><?php echo esc($title ?? 'Audit Log'); ?></h5>
            <small class="text-muted"><?php echo esc($sub_title ?? 'Track all inventory actions and changes'); ?></small>
        </div>
        <div>
            <a href="<?php echo site_url('inventory'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="inv-filter-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="inv-lbl">Entity Type</label>
                <select id="filterEntityType" class="form-select form-select-sm inv-input">
                    <option value="">All Types</option>
                    <option value="order">Order</option>
                    <option value="assignment">Assignment</option>
                    <option value="return">Return</option>
                    <option value="adjustment">Adjustment</option>
                    <option value="transfer">Transfer</option>
                    <option value="payment">Payment</option>
                    <option value="packing_slip">Packing Slip</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="inv-lbl">Date From</label>
                <input type="text" id="filterDateFrom" class="form-control form-control-sm inv-input js-date" placeholder="From" autocomplete="off" />
            </div>
            <div class="col-6 col-md-2">
                <label class="inv-lbl">Date To</label>
                <input type="text" id="filterDateTo" class="form-control form-control-sm inv-input js-date" placeholder="To" autocomplete="off" />
            </div>
            <div class="col-6 col-md-2 col-lg-1">
                <button type="button" id="btnApplyFilters" class="btn btn-sm btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Apply
                </button>
            </div>
            <div class="col-6 col-md-2 col-lg-1">
                <button type="button" id="btnResetFilters" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="fas fa-times me-1"></i>Reset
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
                            <th style="width:35px">#</th>
                            <th>Date/Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity Type</th>
                            <th>Entity ID</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Metadata Detail Modal -->
<div class="modal fade" id="metadataModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-code me-2"></i>Metadata Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <pre id="metadataContent" class="p-3 rounded" style="background:#f8fafc;font-size:.82rem;max-height:400px;overflow:auto;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
var auditListUrl = "<?php echo site_url('inventory/audit-log/list'); ?>";
</script>
<script src="<?php echo base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/vendor/libs/flatpickr/flatpickr.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/audit-log.js'); ?>"></script>
<script>
(function () {
    'use strict';

    $(document).ready(function () {
        /* Flatpickr date pickers */
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#filterDateFrom', { dateFormat: 'Y-m-d', allowInput: true });
            flatpickr('#filterDateTo',   { dateFormat: 'Y-m-d', allowInput: true });
        }

        /* Reset button */
        $('#btnResetFilters').on('click', function () {
            $('#filterEntityType').val('');
            var fpFrom = document.getElementById('filterDateFrom')._flatpickr;
            var fpTo   = document.getElementById('filterDateTo')._flatpickr;
            if (fpFrom) fpFrom.clear();
            if (fpTo)   fpTo.clear();
            /* Trigger reload via the existing audit-log.js filter handler */
            $('#btnApplyFilters').trigger('click');
        });
    });
})();
</script>

<?php echo $this->endSection();?>
