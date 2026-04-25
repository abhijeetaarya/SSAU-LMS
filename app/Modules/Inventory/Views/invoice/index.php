<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-file-invoice me-2 text-primary"></i><?php echo esc($title ?? 'Supplier Invoices'); ?></h5>
            <small class="text-muted">Manage supplier invoices, stock orders and payments</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if (!empty($canCreate)): ?>
            <a href="<?php echo site_url('inventory/invoice/create'); ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i>Add Stock
            </a>
            <a href="<?php echo site_url('inventory/invoice/create-individual'); ?>" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-user-plus me-1"></i>Individual Stock
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Summary Strip -->
    <div class="inv-summary-strip" id="invoiceSummaryStrip">
        <span class="inv-summary-pill">
            <i class="fas fa-file-invoice text-primary me-1"></i>Invoices: <b id="sumTotalInvoices" class="ms-1">--</b>
        </span>
        <span class="inv-summary-pill">
            <i class="fas fa-coins text-secondary me-1"></i>Total: <b id="sumTotalAmount" class="ms-1">--</b>
        </span>
        <span class="inv-summary-pill">
            <i class="fas fa-check-circle text-success me-1"></i>Paid: <b id="sumTotalPaid" class="text-success ms-1">--</b>
        </span>
        <span class="inv-summary-pill">
            <i class="fas fa-exclamation-circle text-danger me-1"></i>Balance: <b id="sumBalance" class="text-danger ms-1">--</b>
        </span>
    </div>

    <!-- Filter Card -->
    <div class="inv-filter-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="inv-lbl">Supplier</label>
                <select id="filterSupplier" class="form-select form-select-sm inv-input">
                    <option value="">All Suppliers</option>
                    <?php foreach ($suppliers ?? [] as $s): ?>
                    <option value="<?php echo esc($s['id']); ?>"><?php echo esc($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="inv-lbl">Warehouse</label>
                <select id="filterWarehouse" class="form-select form-select-sm inv-input">
                    <option value="">All Warehouses</option>
                    <?php foreach ($warehouses ?? [] as $w): ?>
                    <option value="<?php echo esc($w['id']); ?>"><?php echo esc($w['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="inv-lbl">Payment Status</label>
                <select id="filterPaymentStatus" class="form-select form-select-sm inv-input">
                    <option value="">All</option>
                    <option value="Paid">Paid</option>
                    <option value="Partial paid">Partial</option>
                    <option value="Unpaid">Unpaid</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="inv-lbl">Date From</label>
                <input type="text" id="filterDateFrom" class="form-control form-control-sm inv-input js-date-filter" placeholder="From date" autocomplete="off" />
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="inv-lbl">Date To</label>
                <input type="text" id="filterDateTo" class="form-control form-control-sm inv-input js-date-filter" placeholder="To date" autocomplete="off" />
            </div>
            <div class="col-6 col-md-3 col-lg-auto d-flex gap-2">
                <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-filter me-1"></i>Apply
                </button>
                <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Reset
                </button>
            </div>
        </div>
    </div>

    <!-- DataTable -->
    <div class="card shadow-sm rounded-3 inv-table-wrap">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-2">
            <h6 class="mb-0 fw-semibold"><i class="fas fa-table me-2 text-primary"></i>Invoices</h6>
            <span class="badge bg-label-primary" id="badgeCount">--</span>
        </div>
        <div class="card-body pt-2">
            <div class="table-responsive text-nowrap">
                <table id="invoiceTable" class="table table-sm table-hover inv-table align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width:35px">#</th>
                            <th style="width:40px"></th>
                            <th>Supplier</th>
                            <th>Invoice No</th>
                            <th>Invoice Date</th>
                            <th>Stock In</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                            <th class="text-center">Status</th>
                            <th>Added By</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

</div>

<?php echo $phptojs ?? ''; ?>

<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js");?>"></script>
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
var canEdit    = <?php echo json_encode(!empty($canEdit)); ?>;
var canDelete  = <?php echo json_encode(!empty($canDelete)); ?>;
var canPayment = <?php echo json_encode(!empty($canPayment)); ?>;

(function () {
    'use strict';

    var editBaseUrl    = "<?php echo site_url('inventory/invoice'); ?>";
    var paymentBaseUrl = "<?php echo site_url('inventory/invoice'); ?>";
    var detailBaseUrl  = "<?php echo site_url('inventory/invoice'); ?>";

    var dt = null;

    function escHtml(str) {
        if (!str) return '';
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    /* ── Date Pickers ────────────────────────────── */
    function initDatePickers() {
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.js-date-filter', { dateFormat: 'Y-m-d', allowInput: true });
        }
    }

    /* ── Summary Strip ───────────────────────────── */
    function updateSummary(json) {
        if (!json || !json.summary) return;
        var s = json.summary;
        $('#sumTotalInvoices').text(INV.formatNumber(s.total_invoices));
        $('#sumTotalAmount').text(INV.formatCurrency(s.total_amount));
        $('#sumTotalPaid').text(INV.formatCurrency(s.total_paid));
        $('#sumBalance').text(INV.formatCurrency(s.total_balance));
        $('#badgeCount').text((json.recordsFiltered || 0) + ' invoice' + ((json.recordsFiltered || 0) !== 1 ? 's' : ''));
    }

    /* ── Get Filter Data ─────────────────────────── */
    function getFilterData() {
        return {
            supplier_id:    $('#filterSupplier').val(),
            warehouse_id:   $('#filterWarehouse').val(),
            payment_status: $('#filterPaymentStatus').val(),
            date_from:      $('#filterDateFrom').val(),
            date_to:        $('#filterDateTo').val()
        };
    }

    /* ── DataTable ───────────────────────────────── */
    function initDataTable() {
        dt = $('#invoiceTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "<?php echo site_url('inventory/invoice/list'); ?>",
                type: 'POST',
                data: function (d) {
                    Object.assign(d, INV.csrfData(), getFilterData());
                },
                dataSrc: function (json) {
                    INV.updateCsrf(json);
                    updateSummary(json);
                    return json.data || [];
                }
            },
            columns: [
                {
                    data: null, orderable: false, searchable: false,
                    className: 'text-center', width: '35px',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: null, orderable: false, searchable: false, width: '40px', className: 'text-center',
                    render: function (data) {
                        var items = '';
                        if (canEdit) {
                            items += '<li><a class="dropdown-item" href="' + editBaseUrl + '/' + data.id + '/edit">'
                                  + '<i class="fas fa-pencil me-2 text-primary"></i>Edit</a></li>';
                        }
                        if (canPayment) {
                            items += '<li><a class="dropdown-item" href="' + paymentBaseUrl + '/' + data.id + '/payment">'
                                  + '<i class="fas fa-dollar-sign me-2 text-success"></i>Payment</a></li>';
                        }
                        items += '<li><a class="dropdown-item btn-view-detail" href="javascript:void(0);" data-id="' + data.id + '">'
                              + '<i class="fas fa-eye me-2 text-info"></i>View Detail</a></li>';
                        if (canDelete) {
                            items += '<li><hr class="dropdown-divider"></li>'
                                  + '<li><a class="dropdown-item btn-delete-invoice text-danger" href="javascript:void(0);" data-id="' + data.id + '">'
                                  + '<i class="fas fa-trash me-2"></i>Delete</a></li>';
                        }
                        return '<div class="dropdown">'
                             + '<button class="inv-ctx-btn" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-ellipsis-vertical"></i></button>'
                             + '<ul class="dropdown-menu inv-ctx-menu">' + items + '</ul>'
                             + '</div>';
                    }
                },
                { data: 'supplier_name', render: function(d) { return escHtml(d || '-'); } },
                {
                    data: 'invoice_no',
                    render: function(d, type, row) {
                        var label = escHtml(d || '-');
                        if (parseInt(row.is_individual) === 1) {
                            label += ' <span class="badge bg-label-info ms-1" style="font-size:.6rem">Individual</span>';
                        }
                        return label;
                    }
                },
                { data: 'invoice_date' },
                { data: 'stock_in_date' },
                { data: 'total_products', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                { data: 'total_amount', className: 'text-end', render: function(d) { return INV.formatCurrency(d); } },
                { data: 'paid_amount', className: 'text-end', render: function(d) { return INV.formatCurrency(d); } },
                {
                    data: null, className: 'text-end',
                    render: function(data) {
                        var balance = (parseFloat(data.total_amount) || 0) - (parseFloat(data.paid_amount) || 0);
                        var cls = balance > 0 ? ' text-danger fw-semibold' : '';
                        return '<span class="' + cls + '">' + INV.formatCurrency(balance) + '</span>';
                    }
                },
                {
                    data: 'payment_status', className: 'text-center',
                    render: function(d) {
                        if (d === 'Paid') return '<span class="inv-badge inv-badge-paid">Paid</span>';
                        if (d === 'Partial paid') return '<span class="inv-badge inv-badge-partial">Partial</span>';
                        return '<span class="inv-badge inv-badge-unpaid">Unpaid</span>';
                    }
                },
                { data: 'added_by_name', render: function(d) { return escHtml(d || '-'); } }
            ],
            order: [[4, 'desc']],
            pageLength: 25,
            responsive: false,
            dom:
                '<"inv-dt-toolbar"<"inv-dt-toolbar-left"f><"inv-dt-toolbar-right"p>>' +
                'rt' +
                '<"inv-dt-toolbar"<"inv-dt-toolbar-left"i><"inv-dt-toolbar-right"p>>',
            language: {
                emptyTable: 'No invoices found. Add your first stock order to get started.',
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...',
                info: 'Showing _START_-_END_ of _TOTAL_',
                search: '',
                searchPlaceholder: 'Search...',
                paginate: { first: '&laquo;', last: '&raquo;', previous: '&lsaquo;', next: '&rsaquo;' }
            },
            drawCallback: function () {
                $('[title]').tooltip({ trigger: 'hover', placement: 'top' });
            }
        });
    }

    /* ── Filters ─────────────────────────────────── */
    function initFilters() {
        $('#btnApplyFilter').on('click', function () {
            dt.ajax.reload();
        });

        $('#btnResetFilter').on('click', function () {
            $('#filterSupplier, #filterWarehouse, #filterPaymentStatus').val('');
            $('.js-date-filter').each(function () {
                if (this._flatpickr) this._flatpickr.clear();
                $(this).val('');
            });
            dt.ajax.reload();
        });
    }

    /* ── View Detail (child row expand) ──────────── */
    function initChildRowExpand() {
        $(document).on('click', '.btn-view-detail', function () {
            var $btn = $(this);
            var tr   = $btn.closest('tr');
            var row  = dt.row(tr);
            var id   = $btn.data('id');

            if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
                $btn.find('i').removeClass('fa-eye-slash').addClass('fa-eye');
                return;
            }

            $btn.find('i').removeClass('fa-eye').addClass('fa-spinner fa-spin');

            $.ajax({
                url: detailBaseUrl + '/' + id + '/detail',
                type: 'GET',
                success: function (html) {
                    row.child(html).show();
                    tr.addClass('shown');
                    $btn.find('i').removeClass('fa-spinner fa-spin').addClass('fa-eye-slash');
                },
                error: function () {
                    $btn.find('i').removeClass('fa-spinner fa-spin').addClass('fa-eye');
                    INV.toast('Failed to load detail.', 'error');
                }
            });
        });
    }

    /* ── Delete Invoice ──────────────────────────── */
    function initDeleteHandler() {
        $(document).on('click', '.btn-delete-invoice', function () {
            var invoiceId = $(this).data('id');

            INV.confirm('Are you sure you want to delete this invoice? This cannot be undone.', function () {
                INV.post(base_url + 'inventory/invoice/' + invoiceId + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg || 'Invoice deleted.', 'success');
                            dt.ajax.reload(null, false);
                        } else {
                            INV.toast(res.msg || 'Failed to delete.', 'error');
                        }
                    }
                });
            }, 'Delete Invoice');
        });
    }

    /* ── Init ─────────────────────────────────────── */
    $(document).ready(function () {
        initDatePickers();
        initDataTable();
        initFilters();
        initChildRowExpand();
        initDeleteHandler();
    });

})();
</script>

<?php echo $this->endSection();?>
