<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-cubes me-2 text-primary"></i><?php echo esc($title ?? 'Available Stock'); ?></h5>
            <small class="text-muted"><?php echo esc($sub_title ?? 'Full view of product-wise stock availability'); ?></small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="btnRefresh" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-sync-alt me-1"></i>Refresh
            </button>
            <a href="<?php echo site_url('inventory'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Summary Pills -->
    <div class="inv-summary-strip" id="summaryStrip">
        <span class="inv-summary-pill"><i class="fas fa-cube text-primary me-1"></i>Products: <b id="pillTotal" class="ms-1">--</b></span>
        <span class="inv-summary-pill"><i class="fas fa-check-circle text-success me-1"></i>In Stock: <b id="pillInStock" class="ms-1">--</b></span>
        <span class="inv-summary-pill"><i class="fas fa-exclamation-triangle text-warning me-1"></i>Low Stock: <b id="pillLow" class="ms-1">--</b></span>
        <span class="inv-summary-pill"><i class="fas fa-times-circle text-danger me-1"></i>Out of Stock: <b id="pillOut" class="ms-1">--</b></span>
        <span class="inv-summary-pill"><i class="fas fa-boxes-stacked text-info me-1"></i>Available Qty: <b id="pillAvailQty" class="ms-1">--</b></span>
    </div>

    <!-- Filter Row -->
    <div class="inv-filter-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small mb-1">Product</label>
                <select id="filterProduct" class="form-select form-select-sm">
                    <option value="">All Products</option>
                    <?php foreach ($products ?? [] as $p): ?>
                    <option value="<?php echo esc($p['name']); ?>"><?php echo esc($p['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small mb-1">Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="In Stock">In Stock</option>
                    <option value="Low">Low Stock</option>
                    <option value="Out of Stock">Out of Stock</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Stock Table -->
    <div class="card shadow-sm rounded-3 inv-table-wrap">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-2">
            <h6 class="mb-0 fw-semibold"><i class="fas fa-table me-2 text-primary"></i>Stock Availability</h6>
            <span class="badge bg-label-primary" id="badgeCount">0 products</span>
        </div>
        <div class="card-body pt-2">
            <div class="table-responsive">
                <table id="tblAvailableStock" class="table table-sm table-hover inv-table align-middle w-100">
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
                            <th class="text-end">Returned</th>
                            <th class="text-end">Allocated</th>
                            <th class="text-end">Available</th>
                            <th class="text-end">Total Stock</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php echo $phptojs ?? ''; ?>
<script src="<?php echo base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script>
(function () {
    'use strict';

    function escHtml(str) {
        if (!str) return '';
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    function statusBadge(avail) {
        avail = parseInt(avail) || 0;
        if (avail <= 0) return '<span class="badge bg-label-danger">Out of Stock</span>';
        if (avail <= 5)  return '<span class="badge bg-label-warning">Low</span>';
        return '<span class="badge bg-label-success">In Stock</span>';
    }

    function statusText(avail) {
        avail = parseInt(avail) || 0;
        if (avail <= 0) return 'Out of Stock';
        if (avail <= 5)  return 'Low';
        return 'In Stock';
    }

    var allRows = [];
    var availableDt = null;

    function updateSummary(rows) {
        var inStock = 0, low = 0, out = 0, totalAvail = 0;
        rows.forEach(function (r) {
            var avail = parseInt(r.available_quantity) || 0;
            totalAvail += avail;
            if (avail <= 0) out++;
            else if (avail <= 5) low++;
            else inStock++;
        });
        $('#pillTotal').text(rows.length);
        $('#pillInStock').text(inStock);
        $('#pillLow').text(low);
        $('#pillOut').text(out);
        $('#pillAvailQty').text(INV.formatNumber(totalAvail));
        $('#badgeCount').text(rows.length + ' product' + (rows.length !== 1 ? 's' : ''));
    }

    function buildTable(rows) {
        if (availableDt) {
            availableDt.destroy();
            $('#tblAvailableStock').empty();
        }

        try { localStorage.removeItem('DataTables_tblAvailableStock_' + window.location.pathname); } catch(e) {}

        availableDt = $('#tblAvailableStock').DataTable({
            data: rows,
            columns: [
                {
                    data: null, orderable: false, searchable: false,
                    className: 'text-center', width: '35px',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                { data: 'product', render: function(d) { return escHtml(d || ''); } },
                { data: 'brand', render: function(d) { return escHtml(d || ''); } },
                { data: 'size', render: function(d) { return escHtml(d || ''); } },
                { data: 'model', render: function(d) { return escHtml(d || ''); } },
                { data: 'total_quantity', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                { data: 'total_assigned', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                { data: 'total_installed', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                { data: 'return_quantity', className: 'text-end', render: function(d) { return INV.formatNumber(d || 0); } },
                { data: 'current_assigned', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                {
                    data: 'available_quantity', className: 'text-end fw-semibold',
                    render: function(d) { return INV.formatNumber(d); }
                },
                { data: 'total_stock', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                {
                    data: 'available_quantity', orderable: true, className: 'text-center',
                    render: function(d) { return statusBadge(d); }
                }
            ],
            order: [[1, 'asc']],
            pageLength: 50,
            stateSave: false,
            responsive: true,
            autoWidth: false,
            destroy: true,
            dom:
                '<"inv-dt-toolbar"<"inv-dt-toolbar-left"f><"inv-dt-toolbar-right"p>>' +
                'rt' +
                '<"inv-dt-toolbar"<"inv-dt-toolbar-left"i><"inv-dt-toolbar-right"p>>',
            createdRow: function (row, data) {
                var avail = parseInt(data.available_quantity) || 0;
                if (avail <= 0) {
                    $(row).css('background-color', 'rgba(220,53,69,.05)');
                } else if (avail <= 5) {
                    $(row).css('background-color', 'rgba(245,158,11,.05)');
                }
            },
            language: {
                emptyTable: 'No stock data available yet. Add your first invoice to get started.',
                info: 'Showing _START_-_END_ of _TOTAL_',
                search: '',
                searchPlaceholder: 'Search...',
                paginate: { first: '&laquo;', last: '&raquo;', previous: '&lsaquo;', next: '&rsaquo;' }
            },
            initComplete: function () {
                var exportHtml =
                    '<div class="dropdown d-inline-block">' +
                    '  <button class="inv-dt-export-btn dropdown-toggle" data-bs-toggle="dropdown">' +
                    '    <i class="fas fa-download me-1"></i>Export' +
                    '  </button>' +
                    '  <ul class="dropdown-menu dropdown-menu-end">' +
                    '    <li><a class="dropdown-item inv-dt-export-item" href="#" data-type="excel"><i class="fas fa-file-excel text-success me-2"></i>Excel</a></li>' +
                    '    <li><a class="dropdown-item inv-dt-export-item" href="#" data-type="csv"><i class="fas fa-file-csv text-secondary me-2"></i>CSV</a></li>' +
                    '  </ul>' +
                    '</div>';
                $(this).closest('.inv-table-wrap').find('.inv-dt-toolbar-left').first().prepend(exportHtml);

                var dtApi = this.api();
                $(this).closest('.inv-table-wrap').on('click', '.inv-dt-export-item', function (e) {
                    e.preventDefault();
                    var type = $(this).data('type');
                    if (type === 'excel') {
                        $.fn.dataTable.ext.buttons.excelHtml5.action.call(dtApi.button(), e, dtApi, dtApi.button(), { exportOptions: { columns: ':visible' } });
                    } else {
                        $.fn.dataTable.ext.buttons.csvHtml5.action.call(dtApi.button(), e, dtApi, dtApi.button(), { exportOptions: { columns: ':visible' } });
                    }
                });
            }
        });

        updateSummary(rows);
    }

    function applyFilters() {
        var product = $('#filterProduct').val();
        var status  = $('#filterStatus').val();

        var filtered = allRows.filter(function (r) {
            if (product && r.product !== product) return false;
            if (status && statusText(r.available_quantity) !== status) return false;
            return true;
        });

        buildTable(filtered);
    }

    function loadData() {
        INV.post(base_url + 'inventory/product-wise-availability', {}, {
            success: function (res) {
                if (res.error !== 'No') return;
                allRows = res.data || [];
                applyFilters();
            }
        });
    }

    $(document).ready(function () {
        loadData();

        $('#filterProduct, #filterStatus').on('change', function () {
            applyFilters();
        });

        $('#btnResetFilter').on('click', function () {
            $('#filterProduct').val('');
            $('#filterStatus').val('');
            applyFilters();
        });

        $('#btnRefresh').on('click', function () {
            loadData();
        });
    });
})();
</script>

<?php echo $this->endSection();?>
