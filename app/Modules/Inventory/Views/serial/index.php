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
                    <h5><i class="fa fa-barcode me-1"></i> Serial Numbers</h5>
                    <small class="text-muted">Track and manage product serial numbers</small>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="inv-filter-card">
                <form id="serialFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-3">
                            <label class="inv-lbl">Serial Number</label>
                            <input type="text" name="filter_serial" id="filterSerial" class="form-control form-control-sm inv-input"
                                   placeholder="Search serial..." />
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Product</label>
                            <select name="filter_product" id="filterProduct" class="form-select form-select-sm inv-input">
                                <option value="">All Products</option>
                                <?php foreach ($products ?? [] as $p): ?>
                                <option value="<?php echo esc($p['id']); ?>"><?php echo esc($p['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Status</label>
                            <select name="filter_status" id="filterStatus" class="form-select form-select-sm inv-input">
                                <option value="">All</option>
                                <option value="in_stock">In Stock</option>
                                <option value="allocated">Allocated</option>
                                <option value="dispatched">Dispatched</option>
                                <option value="installed">Installed</option>
                                <option value="returned">Returned</option>
                                <option value="damaged">Damaged</option>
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
                        <table id="serialTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Serial Number</th>
                                    <th>Product</th>
                                    <th>Brand / Size / Model</th>
                                    <th>Warehouse</th>
                                    <th>Status</th>
                                    <th>Actions</th>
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

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';
    var dt = null;

    $(document).ready(function () {
        initDataTable();
        initFilters();
    });

    function initDataTable() {
        dt = $('#serialTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "<?php echo site_url('inventory/serial/list'); ?>",
                type: 'POST',
                data: function (d) {
                    d[csrfName]      = csrfHash;
                    d.filter_serial  = $('#filterSerial').val();
                    d.filter_product = $('#filterProduct').val();
                    d.filter_status  = $('#filterStatus').val();
                },
                dataSrc: function (json) {
                    if (json.csrfHash) csrfHash = json.csrfHash;
                    return json.data;
                }
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'serial_number' },
                { data: 'product_name' },
                { data: 'variant_info' },
                { data: 'warehouse_name' },
                { data: 'status', className: 'text-center' },
                { data: 'action', orderable: false, searchable: false, className: 'text-center' }
            ],
            columnDefs: [
                {
                    targets: 1,
                    render: function (data) {
                        return '<code class="fw-semibold">' + data + '</code>';
                    }
                },
                {
                    targets: 5,
                    render: function (data) {
                        var map = {
                            in_stock: 'paid', allocated: 'info', dispatched: 'partial',
                            installed: 'success', returned: 'warning', damaged: 'unpaid'
                        };
                        var cls = map[data] || 'secondary';
                        return '<span class="inv-badge inv-badge-' + cls + '">' + (data || '-').replace('_', ' ') + '</span>';
                    }
                },
                {
                    targets: 6,
                    render: function (data, type, row) {
                        return '<a href="<?php echo site_url('inventory/serial'); ?>/' + row.id + '/history" class="btn btn-xs btn-outline-info" title="View History">'
                            + '<i class="fa fa-clock-rotate-left"></i></a>';
                    }
                }
            ],
            order: [[0, 'desc']],
            pageLength: 25,
            language: {
                emptyTable: 'No serial numbers found.',
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...'
            }
        });
    }

    function initFilters() {
        $('#btnApplyFilter').on('click', function () { dt.ajax.reload(); });
        $('#btnResetFilter').on('click', function () {
            $('#serialFilterForm')[0].reset();
            dt.ajax.reload();
        });
    }

})();
</script>

<?php echo $this->endSection();?>
