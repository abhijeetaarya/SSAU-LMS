<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-boxes-packing me-2 text-success"></i>Assign by Product</h5>
            <small class="text-muted">Select products first, then assign to a customer</small>
        </div>
        <a href="<?php echo site_url('inventory/allocated'); ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Back to Allocated
        </a>
    </div>

    <form id="productAssignForm" autocomplete="off">

        <!-- Select Products -->
        <div class="inv-form-card">
            <div class="inv-form-card-head">
                <i class="fas fa-cubes me-1"></i> Select Products
                <button type="button" id="btnAddProductRow" class="btn btn-sm btn-outline-light ms-auto">
                    <i class="fas fa-plus me-1"></i> Add Row
                </button>
            </div>
            <div class="inv-form-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 inv-product-rows" id="productSelectTable">
                        <thead>
                            <tr>
                                <th style="width:40px">#</th>
                                <th>Product <span class="text-danger">*</span></th>
                                <th>Brand <span class="text-danger">*</span></th>
                                <th>Size <span class="text-danger">*</span></th>
                                <th>Model <span class="text-danger">*</span></th>
                                <th class="text-end" style="width:90px">Available</th>
                                <th style="width:90px">Assign Qty <span class="text-danger">*</span></th>
                                <th style="width:40px"></th>
                            </tr>
                        </thead>
                        <tbody id="productSelectBody">
                            <!-- Dynamic rows added by JS -->
                        </tbody>
                    </table>
                </div>
                <div class="p-2 text-muted small text-center" id="noProductRows">
                    Click <strong>Add Row</strong> to add products for assignment.
                </div>
            </div>
        </div>

        <!-- Select Customer -->
        <div class="inv-form-card">
            <div class="inv-form-card-head">
                <i class="fas fa-user me-1"></i> Select Customer
            </div>
            <div class="inv-form-card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="inv-lbl">Search Customer</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="searchKeyword" class="form-control form-control-sm inv-input"
                                   placeholder="Ref No, Name, Contact..." />
                            <button type="button" id="btnSearchGo" class="btn btn-primary">
                                <i class="fas fa-magnifying-glass me-1"></i> Go
                            </button>
                        </div>
                    </div>
                </div>

                <div id="searchSpinner" class="text-center py-2" style="display:none;">
                    <span class="spinner-border spinner-border-sm me-1"></span> Searching...
                </div>

                <!-- Search Results -->
                <div id="searchResults" class="inv-search-results mt-3" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:40px">#</th>
                                    <th style="width:50px">Select</th>
                                    <th>LMS ID</th>
                                    <th>Customer</th>
                                    <th>Address</th>
                                    <th>Contact</th>
                                    <th>Sales Rep</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="searchResultsBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Selected Customer -->
                <div id="selectedCustomer" class="mt-3" style="display:none;">
                    <div class="inv-customer-card d-flex justify-content-between align-items-center">
                        <div>
                            <span class="cust-name" id="selectedCustomerName"></span>
                            <span class="cust-ref ms-2" id="selectedCustomerRef"></span>
                        </div>
                        <button type="button" id="btnClearCustomer" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-xmark"></i>
                        </button>
                    </div>
                    <input type="hidden" name="lead_id" id="leadId" value="" />
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="text-end mb-3">
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" id="btnSubmit" class="btn btn-primary" disabled>
                <i class="fas fa-check me-1"></i> Assign Stock
            </button>
        </div>

    </form>

</div>

<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<?php echo $phptojs ?? ''; ?>

<script>
(function () {
    'use strict';

    var products          = <?php echo json_encode($products ?? []); ?>;
    var searchCustomerUrl = "<?php echo site_url('inventory/search-customers'); ?>";
    var availableQtyUrl   = "<?php echo site_url('inventory/available-quantity'); ?>";
    var saveUrl           = "<?php echo site_url('inventory/assign/product/save'); ?>";
    var allocatedUrl      = "<?php echo site_url('inventory/allocated'); ?>";

    var rowIndex = 0;

    function escHtml(str) {
        if (!str) return '';
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    // ── Build product options from flat array ──
    function buildProductOptions() {
        var opts = '<option value="">-- Product --</option>';
        for (var i = 0; i < products.length; i++) {
            opts += '<option value="' + products[i].id + '">' + escHtml(products[i].name) + '</option>';
        }
        return opts;
    }

    // ── Cascading bindings per row ──
    function bindCascading(idx) {
        var prefix = '#row_';

        $(prefix + 'product_' + idx).on('change', function () {
            var pid = $(this).val();
            var $brand = $(prefix + 'brand_' + idx).prop('disabled', true).html('<option value="">-- Brand --</option>');
            $(prefix + 'size_' + idx).prop('disabled', true).html('<option value="">-- Size --</option>');
            $(prefix + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(prefix + 'available_' + idx).text('-');
            if (!pid) return;
            INV.loadBrands(pid, $brand, function () { $brand.prop('disabled', false); });
        });

        $(prefix + 'brand_' + idx).on('change', function () {
            var bid = $(this).val();
            var $size = $(prefix + 'size_' + idx).prop('disabled', true).html('<option value="">-- Size --</option>');
            $(prefix + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(prefix + 'available_' + idx).text('-');
            if (!bid) return;
            INV.loadSizes($(prefix + 'product_' + idx).val(), bid, $size, function () { $size.prop('disabled', false); });
        });

        $(prefix + 'size_' + idx).on('change', function () {
            var sid = $(this).val();
            var $model = $(prefix + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(prefix + 'available_' + idx).text('-');
            if (!sid) return;
            INV.loadModels($(prefix + 'product_' + idx).val(), $(prefix + 'brand_' + idx).val(), sid, $model, function () { $model.prop('disabled', false); });
        });

        $(prefix + 'model_' + idx).on('change', function () {
            var mid = $(this).val();
            if (!mid) { $(prefix + 'available_' + idx).text('-'); return; }
            INV.checkAvailability(
                $(prefix + 'product_' + idx).val(),
                $(prefix + 'brand_' + idx).val(),
                $(prefix + 'size_' + idx).val(),
                mid,
                function (qty) {
                    $(prefix + 'available_' + idx).text(INV.formatNumber(qty));
                }
            );
        });
    }

    // ── Add Row ──
    $('#btnAddProductRow').on('click', function () {
        rowIndex++;
        var idx = rowIndex;
        $('#noProductRows').hide();
        var row = '<tr id="productRow_' + idx + '">';
        row += '<td class="text-center">' + idx + '</td>';
        row += '<td><select name="rows[' + idx + '][product_id]" id="row_product_' + idx + '" class="form-select form-select-sm inv-input">' + buildProductOptions() + '</select></td>';
        row += '<td><select name="rows[' + idx + '][brand_id]" id="row_brand_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Brand --</option></select></td>';
        row += '<td><select name="rows[' + idx + '][size_id]" id="row_size_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Size --</option></select></td>';
        row += '<td><select name="rows[' + idx + '][model_id]" id="row_model_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Model --</option></select></td>';
        row += '<td class="text-end fw-semibold" id="row_available_' + idx + '">-</td>';
        row += '<td><input type="number" name="rows[' + idx + '][quantity]" class="form-control form-control-sm inv-input text-center" min="1" value="1" /></td>';
        row += '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" data-idx="' + idx + '"><i class="fas fa-xmark"></i></button></td>';
        row += '</tr>';
        $('#productSelectBody').append(row);
        bindCascading(idx);
    });

    $(document).on('click', '.btn-remove-row', function () {
        $('#productRow_' + $(this).data('idx')).remove();
        if ($('#productSelectBody tr').length === 0) $('#noProductRows').show();
    });

    // ── Customer Search ──
    function searchCustomers() {
        var keyword = $.trim($('#searchKeyword').val());
        if (keyword.length < 2) { INV.toast('Please enter at least 2 characters.', 'warning'); return; }
        $('#searchResults').hide();
        $('#searchSpinner').show();
        INV.post(searchCustomerUrl, { keyword: keyword }, {
            success: function (res) {
                $('#searchSpinner').hide();
                var rows = res.data || [];
                if (!rows.length) {
                    $('#searchResultsBody').html('<tr><td colspan="8" class="text-center text-muted py-3">No customers found.</td></tr>');
                } else {
                    var html = '';
                    for (var i = 0; i < rows.length; i++) {
                        var c = rows[i];
                        html += '<tr class="inv-search-item">';
                        html += '<td>' + (i + 1) + '</td>';
                        html += '<td class="text-center"><input type="radio" name="select_customer" class="form-check-input customer-radio" value="' + (c.lead_id || c.id) + '" data-name="' + escHtml(c.customer_name || '') + '" data-ref="' + escHtml(c.ref_no || c.lms_id || '') + '" /></td>';
                        html += '<td>' + escHtml(c.ref_no || c.lms_id || '-') + '</td>';
                        html += '<td>' + escHtml(c.customer_name || '-') + '</td>';
                        html += '<td><small>' + escHtml(c.address || '-') + '</small></td>';
                        html += '<td>' + escHtml(c.phone_no || c.contact || '-') + '</td>';
                        html += '<td>' + escHtml(c.sales_rep || '-') + '</td>';
                        html += '<td>' + escHtml(c.status || '-') + '</td>';
                        html += '</tr>';
                    }
                    $('#searchResultsBody').html(html);
                }
                $('#searchResults').show();
            },
            error: function () {
                $('#searchSpinner').hide();
                INV.toast('Search failed.', 'error');
            }
        });
    }

    $('#btnSearchGo').on('click', searchCustomers);
    $('#searchKeyword').on('keypress', function (e) {
        if (e.which === 13) { e.preventDefault(); searchCustomers(); }
    });

    // ── Customer Select / Clear ──
    $(document).on('change', '.customer-radio', function () {
        var name = $(this).data('name');
        var ref  = $(this).data('ref');
        $('#leadId').val($(this).val());
        $('#selectedCustomerName').text(name);
        $('#selectedCustomerRef').text(ref);
        $('#selectedCustomer').show();
        $('#searchResults').hide();
        $('#btnSubmit').prop('disabled', false);
    });

    $('#btnClearCustomer').on('click', function () {
        $('#leadId').val('');
        $('#selectedCustomer').hide();
        $('#searchResults').show();
        $('#btnSubmit').prop('disabled', true);
    });

    // ── Submit ──
    $('#productAssignForm').on('submit', function (e) {
        e.preventDefault();
        if (!$('#leadId').val()) { INV.toast('Please select a customer.', 'warning'); return; }
        if ($('#productSelectBody tr').length === 0) { INV.toast('Please add at least one product.', 'warning'); return; }

        var $btn = $('#btnSubmit');
        INV.btnLoading($btn, true);

        INV.postForm(saveUrl, new FormData(this), {
            success: function (res) {
                if (res.error === 'No') {
                    INV.toast(res.msg || 'Stock assigned successfully.', 'success');
                    setTimeout(function () { window.location.href = allocatedUrl; }, 1000);
                } else {
                    INV.toast(res.msg || 'Failed to assign stock.', 'error');
                }
            },
            complete: function () {
                INV.btnLoading($btn, false);
            }
        });
    });

})();
</script>

<?php echo $this->endSection();?>
