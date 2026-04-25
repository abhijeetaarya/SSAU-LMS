<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-sliders me-1"></i> Stock Adjustments</h5>
                    <small class="text-muted">View and manage inventory adjustments</small>
                </div>
                <div>
                    <?php if (!empty($canCreate)): ?>
                    <a href="<?php echo site_url('inventory/adjustment/create'); ?>" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus me-1"></i> Create Adjustment
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="inv-filter-card">
                <form id="adjustmentFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Status</label>
                            <select name="filter_status" id="filterStatus" class="form-select form-select-sm inv-input">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Type</label>
                            <select name="filter_type" id="filterType" class="form-select form-select-sm inv-input">
                                <option value="">All</option>
                                <option value="add">Add</option>
                                <option value="deduct">Deduct</option>
                                <option value="correction">Correction</option>
                                <option value="damage">Damage</option>
                                <option value="write_off">Write Off</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-1">
                            <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fa fa-filter me-1"></i> Apply
                            </button>
                        </div>
                        <div class="col-6 col-md-3 col-lg-1">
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
                        <table id="adjustmentTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Action</th>
                                    <th>Product</th>
                                    <th>Warehouse</th>
                                    <th>Type</th>
                                    <th>Qty</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th>Date</th>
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
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName  = '<?php echo csrf_token(); ?>';
    var csrfHash  = '<?php echo csrf_hash(); ?>';
    var canApprove = <?php echo json_encode(!empty($canApprove)); ?>;

    var dt = null;

    $(document).ready(function () {
        initDataTable();
        initFilters();
    });

    function initDataTable() {
        dt = $('#adjustmentTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "<?php echo site_url('inventory/adjustment/list'); ?>",
                type: 'POST',
                data: function (d) {
                    d[csrfName]     = csrfHash;
                    d.filter_status = $('#filterStatus').val();
                    d.filter_type   = $('#filterType').val();
                },
                dataSrc: function (json) {
                    if (json.csrfHash) csrfHash = json.csrfHash;
                    return json.data;
                }
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'action', orderable: false, searchable: false, className: 'text-center' },
                { data: 'product_name' },
                { data: 'warehouse_name' },
                { data: 'type' },
                { data: 'quantity', className: 'text-end' },
                { data: 'reason' },
                { data: 'status', className: 'text-center' },
                { data: 'created_by_name' },
                { data: 'created_at' }
            ],
            columnDefs: [
                {
                    targets: 1,
                    render: function (data, type, row) {
                        if (!canApprove || row.status !== 'pending') return '-';
                        return '<div class="inv-action-group">'
                            + '<button type="button" class="btn btn-xs btn-outline-success btn-approve" data-id="' + row.id + '" title="Approve"><i class="fa fa-check"></i></button>'
                            + '<button type="button" class="btn btn-xs btn-outline-danger btn-reject" data-id="' + row.id + '" title="Reject"><i class="fa fa-times"></i></button>'
                            + '</div>';
                    }
                },
                {
                    targets: 4,
                    render: function (data) {
                        var labels = { add: 'success', deduct: 'danger', correction: 'info', damage: 'warning', write_off: 'secondary' };
                        var label = labels[data] || 'secondary';
                        return '<span class="inv-badge inv-badge-' + label + '">' + (data || '-').replace('_', ' ') + '</span>';
                    }
                },
                {
                    targets: 7,
                    render: function (data) {
                        if (data === 'approved') return '<span class="inv-badge inv-badge-paid">Approved</span>';
                        if (data === 'rejected') return '<span class="inv-badge inv-badge-unpaid">Rejected</span>';
                        return '<span class="inv-badge inv-badge-partial">Pending</span>';
                    }
                }
            ],
            order: [[0, 'desc']],
            pageLength: 25,
            language: {
                emptyTable: 'No adjustments found.',
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...'
            }
        });
    }

    function initFilters() {
        $('#btnApplyFilter').on('click', function () { dt.ajax.reload(); });
        $('#btnResetFilter').on('click', function () {
            $('#adjustmentFilterForm')[0].reset();
            dt.ajax.reload();
        });
    }

    /* ── Approve / Reject ─────────────────── */
    function handleAction(id, action) {
        var data = {};
        data[csrfName] = csrfHash;
        data.action = action;

        $.ajax({
            url: "<?php echo site_url('inventory/adjustment'); ?>/" + id + "/" + action,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Action completed.', 'success');
                    dt.ajax.reload(null, false);
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Action failed.', 'error');
                }
            }
        });
    }

    $(document).on('click', '.btn-approve', function () {
        if (confirm('Approve this adjustment?')) handleAction($(this).data('id'), 'approve');
    });

    $(document).on('click', '.btn-reject', function () {
        if (confirm('Reject this adjustment?')) handleAction($(this).data('id'), 'reject');
    });

})();
</script>

<?php echo $this->endSection();?>
