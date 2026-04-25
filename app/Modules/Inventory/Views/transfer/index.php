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
                    <h5><i class="fa fa-right-left me-1"></i> Stock Transfers</h5>
                    <small class="text-muted">Manage inter-warehouse stock transfers</small>
                </div>
                <div>
                    <?php if (!empty($canCreate)): ?>
                    <a href="<?php echo site_url('inventory/transfer/create'); ?>" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus me-1"></i> Create Transfer
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="inv-filter-card">
                <form id="transferFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Status</label>
                            <select name="filter_status" id="filterStatus" class="form-select form-select-sm inv-input">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="in_transit">In Transit</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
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
                        <table id="transferTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Action</th>
                                    <th>Product</th>
                                    <th>From Warehouse</th>
                                    <th>To Warehouse</th>
                                    <th>Qty</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Created By</th>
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

    var csrfName   = '<?php echo csrf_token(); ?>';
    var csrfHash   = '<?php echo csrf_hash(); ?>';
    var canManage  = <?php echo json_encode(!empty($canManage)); ?>;
    var dt = null;

    $(document).ready(function () {
        initDataTable();
        initFilters();
    });

    function initDataTable() {
        dt = $('#transferTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "<?php echo site_url('inventory/transfer/list'); ?>",
                type: 'POST',
                data: function (d) {
                    d[csrfName]     = csrfHash;
                    d.filter_status = $('#filterStatus').val();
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
                { data: 'from_warehouse' },
                { data: 'to_warehouse' },
                { data: 'quantity', className: 'text-end' },
                { data: 'transfer_date' },
                { data: 'status', className: 'text-center' },
                { data: 'created_by_name' }
            ],
            columnDefs: [
                {
                    targets: 1,
                    render: function (data, type, row) {
                        if (!canManage) return '-';
                        var btns = '<div class="inv-action-group">';
                        if (row.status === 'pending' || row.status === 'in_transit') {
                            btns += '<button type="button" class="btn btn-xs btn-outline-success btn-complete" data-id="' + row.id + '" title="Complete"><i class="fa fa-check"></i></button>';
                            btns += '<button type="button" class="btn btn-xs btn-outline-danger btn-cancel" data-id="' + row.id + '" title="Cancel"><i class="fa fa-ban"></i></button>';
                        }
                        btns += '</div>';
                        return btns;
                    }
                },
                {
                    targets: 7,
                    render: function (data) {
                        var map = {
                            pending: '<span class="inv-badge inv-badge-partial">Pending</span>',
                            in_transit: '<span class="inv-badge inv-badge-info">In Transit</span>',
                            completed: '<span class="inv-badge inv-badge-paid">Completed</span>',
                            cancelled: '<span class="inv-badge inv-badge-unpaid">Cancelled</span>'
                        };
                        return map[data] || '<span class="inv-badge inv-badge-secondary">' + (data || '-') + '</span>';
                    }
                }
            ],
            order: [[0, 'desc']],
            pageLength: 25,
            language: {
                emptyTable: 'No transfers found.',
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...'
            }
        });
    }

    function initFilters() {
        $('#btnApplyFilter').on('click', function () { dt.ajax.reload(); });
        $('#btnResetFilter').on('click', function () {
            $('#transferFilterForm')[0].reset();
            dt.ajax.reload();
        });
    }

    /* ── Complete / Cancel ────────────────── */
    function handleTransferAction(id, action) {
        var data = {};
        data[csrfName] = csrfHash;

        $.ajax({
            url: "<?php echo site_url('inventory/transfer'); ?>/" + id + "/" + action,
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

    $(document).on('click', '.btn-complete', function () {
        if (confirm('Complete this transfer?')) handleTransferAction($(this).data('id'), 'complete');
    });

    $(document).on('click', '.btn-cancel', function () {
        if (confirm('Cancel this transfer?')) handleTransferAction($(this).data('id'), 'cancel');
    });

})();
</script>

<?php echo $this->endSection();?>
