<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-share-from-square me-2 text-info"></i><?php echo esc($title ?? 'Allocated Stock'); ?></h5>
            <small class="text-muted">Manage customer stock assignments, packing slips and returns</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if (!empty($canAssignCustomer)): ?>
            <a href="<?php echo site_url('inventory/assign/customer'); ?>" class="btn btn-sm btn-success">
                <i class="fas fa-user-plus me-1"></i>Assign by Customer
            </a>
            <?php endif; ?>
            <?php if (!empty($canAssignProduct)): ?>
            <a href="<?php echo site_url('inventory/assign/product'); ?>" class="btn btn-sm btn-outline-success">
                <i class="fas fa-boxes-packing me-1"></i>Assign by Product
            </a>
            <?php endif; ?>
            <a href="<?php echo site_url('inventory'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="inv-filter-card mb-3">
        <form id="allocatedFilterForm" autocomplete="off">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="inv-lbl">Ref No / Customer</label>
                    <input type="text" id="filterKeyword" class="form-control form-control-sm inv-input" placeholder="Search..." />
                </div>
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
                    <label class="inv-lbl">Product</label>
                    <select id="filterProduct" class="form-select form-select-sm inv-input">
                        <option value="">All Products</option>
                        <?php foreach ($products ?? [] as $p): ?>
                        <option value="<?php echo esc($p['id']); ?>"><?php echo esc($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="inv-lbl">Brand</label>
                    <select id="filterBrand" class="form-select form-select-sm inv-input" disabled>
                        <option value="">All Brands</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="inv-lbl">Size</label>
                    <select id="filterSize" class="form-select form-select-sm inv-input" disabled>
                        <option value="">All Sizes</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="inv-lbl">Model</label>
                    <select id="filterModel" class="form-select form-select-sm inv-input" disabled>
                        <option value="">All Models</option>
                    </select>
                </div>
            </div>
            <div class="row g-2 mt-1">
                <div class="col-auto">
                    <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-filter me-1"></i>Apply
                    </button>
                </div>
                <div class="col-auto">
                    <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-rotate-right me-1"></i>Reset
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- DataTable -->
    <div class="card shadow-sm rounded-3">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-2">
            <h6 class="mb-0 fw-semibold"><i class="fas fa-table me-2 text-info"></i>Customer Allocations</h6>
            <span class="badge bg-label-info" id="badgeCount">--</span>
        </div>
        <div class="card-body pt-2">
            <div class="table-responsive text-nowrap">
                <table id="allocatedTable" class="table table-sm table-hover inv-table align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width:35px">#</th>
                            <th style="width:130px">Action</th>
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

<?php echo $phptojs ?? ''; ?>

<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
var canEdit   = <?php echo json_encode(!empty($canEdit)); ?>;
var canDelete = <?php echo json_encode(!empty($canDelete)); ?>;
var canReturn = <?php echo json_encode(!empty($canReturn)); ?>;

(function () {
    'use strict';

    var editAssignmentUrl = "<?php echo site_url('inventory/assignment'); ?>";
    var deleteAllUrl      = "<?php echo site_url('inventory/assignment/all'); ?>";
    var returnStockUrl    = "<?php echo site_url('inventory/return'); ?>";
    var packingSlipUrl    = "<?php echo site_url('inventory/packingslip'); ?>";

    var dt = null;

    function escHtml(str) {
        if (!str) return '';
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    /* ── Cascading Filter Dropdowns ──────────────── */
    function initCascadingFilters() {
        $('#filterProduct').on('change', function () {
            var pid = $(this).val();
            $('#filterBrand').prop('disabled', true).html('<option value="">All Brands</option>');
            $('#filterSize').prop('disabled', true).html('<option value="">All Sizes</option>');
            $('#filterModel').prop('disabled', true).html('<option value="">All Models</option>');
            if (!pid) return;
            INV.loadBrands(pid, $('#filterBrand'), function () {
                $('#filterBrand').prop('disabled', false);
            });
        });

        $('#filterBrand').on('change', function () {
            var bid = $(this).val();
            $('#filterSize').prop('disabled', true).html('<option value="">All Sizes</option>');
            $('#filterModel').prop('disabled', true).html('<option value="">All Models</option>');
            if (!bid) return;
            INV.loadSizes($('#filterProduct').val(), bid, $('#filterSize'), function () {
                $('#filterSize').prop('disabled', false);
            });
        });

        $('#filterSize').on('change', function () {
            var sid = $(this).val();
            $('#filterModel').prop('disabled', true).html('<option value="">All Models</option>');
            if (!sid) return;
            INV.loadModels($('#filterProduct').val(), $('#filterBrand').val(), sid, $('#filterModel'), function () {
                $('#filterModel').prop('disabled', false);
            });
        });
    }

    /* ── DataTable ───────────────────────────────── */
    function initDataTable() {
        dt = $('#allocatedTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "<?php echo site_url('inventory/allocated/list'); ?>",
                type: 'POST',
                data: function (d) {
                    Object.assign(d, INV.csrfData());
                    d.filter_keyword  = $('#filterKeyword').val();
                    d.filter_supplier = $('#filterSupplier').val();
                    d.filter_product  = $('#filterProduct').val();
                    d.filter_brand    = $('#filterBrand').val();
                    d.filter_size     = $('#filterSize').val();
                    d.filter_model    = $('#filterModel').val();
                },
                dataSrc: function (json) {
                    INV.updateCsrf(json);
                    $('#badgeCount').text((json.recordsFiltered || 0) + ' record' + ((json.recordsFiltered || 0) !== 1 ? 's' : ''));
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
                    data: null, orderable: false, searchable: false, width: '130px',
                    render: function (data) {
                        var html = '<div class="inv-action-group">';
                        if (canEdit) {
                            html += '<a href="' + editAssignmentUrl + '/' + data.lead_id + '/edit" class="btn btn-xs btn-outline-primary" title="Edit">'
                                 + '<i class="fas fa-pencil"></i></a>';
                        }
                        html += '<a href="' + packingSlipUrl + '/' + data.lead_id + '" class="btn btn-xs btn-outline-info" title="Packing Slip">'
                             + '<i class="fas fa-file-lines"></i></a>';
                        if (canReturn) {
                            html += '<a href="' + returnStockUrl + '/' + data.lead_id + '" class="btn btn-xs btn-outline-warning" title="Return">'
                                 + '<i class="fas fa-right-left"></i></a>';
                        }
                        if (canDelete) {
                            html += '<button type="button" class="btn btn-xs btn-outline-danger btn-delete-all" data-lead-id="' + data.lead_id + '" title="Delete All">'
                                 + '<i class="fas fa-trash"></i></button>';
                        }
                        html += '</div>';
                        return html;
                    }
                },
                {
                    data: 'ref_no',
                    render: function (d) {
                        return '<span class="fw-semibold text-primary">' + escHtml(d || '-') + '</span>';
                    }
                },
                {
                    data: 'customer_name',
                    render: function (d, type, row) {
                        var name = escHtml(d || '-');
                        if (row.phone_no) name += '<br><small class="text-muted">' + escHtml(row.phone_no) + '</small>';
                        return name;
                    }
                },
                { data: 'products_sold', defaultContent: '<span class="text-muted">-</span>' },
                { data: 'products_assigned', defaultContent: '<span class="text-muted">-</span>' },
                { data: 'last_assigned_date', defaultContent: '-' },
                { data: 'assigned_by_name', defaultContent: '-' },
                { data: 'packed_on', defaultContent: '-' },
                { data: 'packed_by', defaultContent: '-' },
                { data: 'received_by', defaultContent: '-' }
            ],
            order: [[6, 'desc']],
            pageLength: 25,
            responsive: false,
            language: {
                emptyTable: 'No allocations found.',
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...'
            },
            createdRow: function (row, data) {
                if (data.has_mismatch === true || data.has_mismatch === 'true' || data.has_mismatch == 1) {
                    $(row).addClass('row-mismatch');
                }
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
            $('#filterKeyword').val('');
            $('#filterSupplier, #filterProduct').val('');
            $('#filterBrand').prop('disabled', true).html('<option value="">All Brands</option>');
            $('#filterSize').prop('disabled', true).html('<option value="">All Sizes</option>');
            $('#filterModel').prop('disabled', true).html('<option value="">All Models</option>');
            dt.ajax.reload();
        });
    }

    /* ── Delete All Assignments ───────────────────── */
    function initDeleteHandler() {
        $(document).on('click', '.btn-delete-all', function () {
            var leadId = $(this).data('lead-id');

            INV.confirm('Are you sure you want to delete ALL assignments for this customer? This cannot be undone.', function () {
                INV.post(deleteAllUrl + '/' + leadId + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg || 'Assignments deleted.', 'success');
                            dt.ajax.reload(null, false);
                        } else {
                            INV.toast(res.msg || 'Failed to delete.', 'error');
                        }
                    }
                });
            }, 'Delete All Assignments');
        });
    }

    /* ── Init ─────────────────────────────────────── */
    $(document).ready(function () {
        initCascadingFilters();
        initDataTable();
        initFilters();
        initDeleteHandler();
    });

})();
</script>

<?php echo $this->endSection();?>
