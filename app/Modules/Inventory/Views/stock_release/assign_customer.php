<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa-solid fa-user-plus me-2"></i>Assign by Customer</h5>
                    <small class="text-muted">Search for a customer, then assign products from available stock</small>
                </div>
                <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Allocated
                </a>
            </div>

            <form id="assignForm" autocomplete="off">

                <!-- Step 1: Customer Search -->
                <div class="inv-form-card" id="searchSection">
                    <div class="inv-form-card-head">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Step 1: Search Customer
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-6 col-lg-5">
                                <label class="inv-lbl">Search by Ref No, Name, Contact or Address</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="searchKeyword" class="form-control form-control-sm inv-input"
                                           placeholder="Start typing to search..." />
                                    <button type="button" id="btnSearchGo" class="btn btn-primary">
                                        <i class="fa-solid fa-magnifying-glass me-1"></i> Go
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Search spinner -->
                        <div id="searchSpinner" class="text-center py-3" style="display:none;">
                            <span class="spinner-border spinner-border-sm me-1"></span> Searching...
                        </div>

                        <!-- Search results table -->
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
                    </div>
                </div>

                <!-- Step 2: Product Assignment (shown after customer select) -->
                <div id="customerSection" style="display:none;">

                    <!-- Customer Info Card -->
                    <div class="inv-form-card">
                        <div class="inv-form-card-head">
                            <i class="fa-solid fa-user me-1"></i> Customer Details
                            <button type="button" id="btnChangeCustomer" class="btn btn-sm btn-outline-light ms-auto">
                                <i class="fa-solid fa-right-left me-1"></i> Change
                            </button>
                        </div>
                        <div class="inv-form-card-body">
                            <div class="inv-customer-card" id="customerInfoCard">
                                <!-- Populated by JS -->
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="lead_id" id="leadId" value="<?= esc($leadId ?? '') ?>" />

                    <!-- Installation Details -->
                    <div class="inv-form-card" id="installDetailSection" style="display:none;">
                        <div class="inv-form-card-head">
                            <i class="fa-solid fa-house-chimney me-1"></i> Installation Details
                        </div>
                        <div class="inv-form-card-body">
                            <div class="row g-3">
                                <div class="col-6 col-md-2">
                                    <div class="inv-lbl">Roof Type</div>
                                    <div class="fw-semibold" id="instRoofType">-</div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="inv-lbl">Storeys</div>
                                    <div class="fw-semibold" id="instStoreys">-</div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="inv-lbl">Surface</div>
                                    <div class="fw-semibold" id="instSurface">-</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="inv-lbl">Install Site</div>
                                    <div class="fw-semibold" id="instSite">-</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="inv-lbl">Switchboard</div>
                                    <div class="fw-semibold" id="instSwitchboard">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Existing Products Needing Assignment -->
                    <div class="inv-form-card">
                        <div class="inv-form-card-head">
                            <i class="fa-solid fa-cubes me-1"></i> Step 2: Product Assignment
                        </div>
                        <div class="inv-form-card-body p-0">
                            <div id="productsSpinner" class="text-center py-3" style="display:none;">
                                <span class="spinner-border spinner-border-sm me-1"></span> Loading products...
                            </div>
                            <div id="noProducts" class="text-muted text-center py-3" style="display:none;">
                                All products for this customer are already assigned.
                            </div>
                            <div class="inv-table-responsive" id="productsTableWrap" style="display:none;">
                                <table class="table table-sm table-bordered mb-0 inv-product-rows" id="productsTable">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Brand</th>
                                            <th>Size</th>
                                            <th>Model</th>
                                            <th class="text-end">Sold Qty</th>
                                            <th class="text-end">Assigned</th>
                                            <th class="text-end">Balance</th>
                                            <th class="text-end">Available</th>
                                            <th style="width:90px">Assign Qty</th>
                                            <th style="width:60px">Error</th>
                                        </tr>
                                    </thead>
                                    <tbody id="productsBody">
                                        <!-- Populated by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Add Additional Products -->
                    <div class="inv-form-card">
                        <div class="inv-form-card-head">
                            <i class="fa-solid fa-circle-plus me-1"></i> Add Additional Products
                            <button type="button" id="btnAddProductRow" class="btn btn-sm btn-outline-light ms-auto">
                                <i class="fa-solid fa-plus me-1"></i> Add Row
                            </button>
                        </div>
                        <div class="inv-form-card-body p-0">
                            <div class="inv-table-responsive">
                                <table class="table table-sm table-bordered mb-0 inv-product-rows" id="addProductTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product</th>
                                            <th>Brand</th>
                                            <th>Size</th>
                                            <th>Model</th>
                                            <th class="text-end">Available</th>
                                            <th style="width:90px">Qty</th>
                                            <th style="width:40px"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="addProductBody">
                                        <!-- Dynamic rows added by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="text-end mb-3">
                        <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-outline-secondary me-2">Cancel</a>
                        <button type="submit" id="btnSubmitAssignment" class="btn btn-primary" disabled>
                            <i class="fa-solid fa-check me-1"></i> Assign Stock
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>

<?php echo $phptojs ?? ''; ?>

<script>
var products            = <?= json_encode($products ?? []) ?>;
var searchCustomerUrl   = "<?= site_url('inventory/search-customers') ?>";
var customerProductsUrl = "<?= site_url('inventory/customer-products') ?>";
var availableQtyUrl     = "<?= site_url('inventory/available-quantity') ?>";
var saveAssignmentUrl   = "<?= site_url('inventory/assign/customer/save') ?>";
var cascadingUrl        = "<?= site_url('inventory/product-cascading') ?>";
var allocatedUrl        = "<?= site_url('inventory/allocated') ?>";

var preloadedCustomer = <?= json_encode($customer ?? null) ?>;
var preloadedProducts = <?= json_encode($customerProducts ?? null) ?>;

$(document).ready(function () {
    var csrfName = $('meta[name="csrf-token-name"]').attr('content');
    var csrfHash = $('meta[name="csrf-token-value"]').attr('content');
    var addRowIndex = 0;

    // ── Customer Search ──
    function searchCustomers() {
        var keyword = $.trim($('#searchKeyword').val());
        if (keyword.length < 2) {
            toastr.warning('Please enter at least 2 characters.');
            return;
        }
        $('#searchResults').hide();
        $('#searchSpinner').show();
        var data = {};
        data[csrfName] = csrfHash;
        data.keyword = keyword;
        $.post(searchCustomerUrl, data, function (res) {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            $('#searchSpinner').hide();
            var rows = res.data || [];
            if (!rows.length) {
                $('#searchResultsBody').html('<tr><td colspan="8" class="text-center text-muted py-3">No customers found.</td></tr>');
            } else {
                var html = '';
                $.each(rows, function (i, c) {
                    var warn = '';
                    if (c.already_assigned) {
                        warn = ' <span class="inv-badge inv-badge-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i>Already Assigned</span>';
                    }
                    html += '<tr class="inv-search-item' + (c.already_assigned ? ' table-warning' : '') + '">';
                    html += '<td>' + (i + 1) + '</td>';
                    html += '<td class="text-center"><input type="radio" name="select_customer" class="form-check-input customer-radio" value="' + c.lead_id + '" data-customer=\'' + JSON.stringify(c).replace(/'/g, '&#39;') + '\' /></td>';
                    html += '<td>' + (c.lms_id || '-') + '</td>';
                    html += '<td>' + (c.customer_name || '-') + warn + '</td>';
                    html += '<td><small>' + (c.address || '-') + '</small></td>';
                    html += '<td>' + (c.contact || '-') + '</td>';
                    html += '<td>' + (c.sales_rep || '-') + '</td>';
                    html += '<td>' + (c.status || '-') + '</td>';
                    html += '</tr>';
                });
                $('#searchResultsBody').html(html);
            }
            $('#searchResults').show();
        }, 'json').fail(function () {
            $('#searchSpinner').hide();
            toastr.error('Search failed. Please try again.');
        });
    }

    $('#btnSearchGo').on('click', searchCustomers);
    $('#searchKeyword').on('keypress', function (e) {
        if (e.which === 13) { e.preventDefault(); searchCustomers(); }
    });

    // ── Customer Select ──
    $(document).on('change', '.customer-radio', function () {
        var c = $(this).data('customer');
        selectCustomer(c);
    });

    function selectCustomer(c) {
        $('#leadId').val(c.lead_id);
        var cardHtml = '<div class="row g-2">';
        cardHtml += '<div class="col-12 col-md-4"><div class="cust-ref">Customer</div><div class="cust-name">' + (c.customer_name || '-') + '</div></div>';
        cardHtml += '<div class="col-6 col-md-3"><div class="cust-ref">Contact</div><div class="cust-detail"><i class="fa-solid fa-phone me-1"></i>' + (c.contact || '-') + '</div></div>';
        cardHtml += '<div class="col-6 col-md-2"><div class="cust-ref">LMS ID</div><div class="cust-detail">' + (c.lms_id || '-') + '</div></div>';
        cardHtml += '<div class="col-12 col-md-3"><div class="cust-ref">Address</div><div class="cust-detail"><i class="fa-solid fa-location-dot me-1"></i>' + (c.address || '-') + '</div></div>';
        cardHtml += '</div>';
        $('#customerInfoCard').html(cardHtml);

        // Installation details
        if (c.roof_type || c.storeys || c.surface || c.install_site || c.switchboard) {
            $('#instRoofType').text(c.roof_type || '-');
            $('#instStoreys').text(c.storeys || '-');
            $('#instSurface').text(c.surface || '-');
            $('#instSite').text(c.install_site || '-');
            $('#instSwitchboard').text(c.switchboard || '-');
            $('#installDetailSection').show();
        } else {
            $('#installDetailSection').hide();
        }

        $('#searchSection').slideUp(200);
        $('#customerSection').slideDown(200);
        loadCustomerProducts(c.lead_id);
    }

    // ── Change Customer ──
    $('#btnChangeCustomer').on('click', function () {
        $('#customerSection').slideUp(200);
        $('#searchSection').slideDown(200);
        $('#productsTableWrap, #noProducts').hide();
        $('#productsBody').empty();
        $('#addProductBody').empty();
        addRowIndex = 0;
        $('#btnSubmitAssignment').prop('disabled', true);
    });

    // ── Load Customer Products ──
    function loadCustomerProducts(leadId) {
        $('#productsSpinner').show();
        $('#productsTableWrap, #noProducts').hide();
        var data = {};
        data[csrfName] = csrfHash;
        $.post(customerProductsUrl + '/' + leadId, data, function (res) {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            $('#productsSpinner').hide();
            var rows = res.data || [];
            if (!rows.length) {
                $('#noProducts').show();
            } else {
                var html = '';
                $.each(rows, function (i, p) {
                    html += '<tr>';
                    html += '<td>' + (p.product_name || '-') + '</td>';
                    html += '<td>' + (p.brand_name || '-') + '</td>';
                    html += '<td>' + (p.size_name || '-') + '</td>';
                    html += '<td>' + (p.model_name || '-') + '</td>';
                    html += '<td class="text-end">' + (p.sold_qty || 0) + '</td>';
                    html += '<td class="text-end">' + (p.assigned_qty || 0) + '</td>';
                    html += '<td class="text-end fw-semibold">' + (p.balance || 0) + '</td>';
                    html += '<td class="text-end">' + (p.available_qty || 0) + '</td>';
                    html += '<td><input type="number" name="existing_qty[' + i + ']" class="form-control form-control-sm inv-input text-center" min="0" max="' + (p.available_qty || 0) + '" value="' + (p.balance || 0) + '" />';
                    html += '<input type="hidden" name="existing_product_id[' + i + ']" value="' + (p.product_id || '') + '" />';
                    html += '<input type="hidden" name="existing_brand_id[' + i + ']" value="' + (p.brand_id || '') + '" />';
                    html += '<input type="hidden" name="existing_size_id[' + i + ']" value="' + (p.size_id || '') + '" />';
                    html += '<input type="hidden" name="existing_model_id[' + i + ']" value="' + (p.model_id || '') + '" />';
                    html += '</td>';
                    html += '<td><span id="error_' + i + '" class="text-danger small"></span></td>';
                    html += '</tr>';
                });
                $('#productsBody').html(html);
                $('#productsTableWrap').show();
            }
            $('#btnSubmitAssignment').prop('disabled', false);
        }, 'json').fail(function () {
            $('#productsSpinner').hide();
            toastr.error('Failed to load products.');
        });
    }

    // ── Cascading Dropdowns for Add Row ──
    function buildProductOptions() {
        var opts = '<option value="">-- Product --</option>';
        $.each(products, function (pid, p) {
            opts += '<option value="' + pid + '">' + (p.name || p) + '</option>';
        });
        return opts;
    }

    function bindCascading(idx) {
        var prefix = '#add_';
        $(prefix + 'product_' + idx).on('change', function () {
            var pid = $(this).val();
            var $brand = $(prefix + 'brand_' + idx).prop('disabled', true).html('<option value="">-- Brand --</option>');
            $(prefix + 'size_' + idx).prop('disabled', true).html('<option value="">-- Size --</option>');
            $(prefix + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(prefix + 'available_' + idx).text('-');
            if (!pid) return;
            var d = {}; d[csrfName] = csrfHash; d.product_id = pid; d.type = 'brand';
            $.post(cascadingUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $.each(r.data || [], function (i, v) { $brand.append('<option value="' + v.id + '">' + v.name + '</option>'); });
                $brand.prop('disabled', false);
            }, 'json');
        });
        $(prefix + 'brand_' + idx).on('change', function () {
            var bid = $(this).val();
            var $size = $(prefix + 'size_' + idx).prop('disabled', true).html('<option value="">-- Size --</option>');
            $(prefix + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(prefix + 'available_' + idx).text('-');
            if (!bid) return;
            var d = {}; d[csrfName] = csrfHash; d.brand_id = bid; d.product_id = $(prefix + 'product_' + idx).val(); d.type = 'size';
            $.post(cascadingUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $.each(r.data || [], function (i, v) { $size.append('<option value="' + v.id + '">' + v.name + '</option>'); });
                $size.prop('disabled', false);
            }, 'json');
        });
        $(prefix + 'size_' + idx).on('change', function () {
            var sid = $(this).val();
            var $model = $(prefix + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(prefix + 'available_' + idx).text('-');
            if (!sid) return;
            var d = {}; d[csrfName] = csrfHash; d.size_id = sid; d.brand_id = $(prefix + 'brand_' + idx).val(); d.product_id = $(prefix + 'product_' + idx).val(); d.type = 'model';
            $.post(cascadingUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $.each(r.data || [], function (i, v) { $model.append('<option value="' + v.id + '">' + v.name + '</option>'); });
                $model.prop('disabled', false);
            }, 'json');
        });
        $(prefix + 'model_' + idx).on('change', function () {
            var modelId = $(this).val();
            if (!modelId) { $(prefix + 'available_' + idx).text('-'); return; }
            var d = {}; d[csrfName] = csrfHash;
            d.product_id = $(prefix + 'product_' + idx).val();
            d.brand_id   = $(prefix + 'brand_' + idx).val();
            d.size_id    = $(prefix + 'size_' + idx).val();
            d.model_id   = modelId;
            $.post(availableQtyUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $(prefix + 'available_' + idx).text(r.available_qty ?? 0);
            }, 'json');
        });
    }

    // ── Add / Remove Row ──
    $('#btnAddProductRow').on('click', function () {
        addRowIndex++;
        var idx = addRowIndex;
        var row = '<tr id="addRow_' + idx + '">';
        row += '<td>' + idx + '</td>';
        row += '<td><select name="add_product_id[' + idx + ']" id="add_product_' + idx + '" class="form-select form-select-sm inv-input">' + buildProductOptions() + '</select></td>';
        row += '<td><select name="add_brand_id[' + idx + ']" id="add_brand_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Brand --</option></select></td>';
        row += '<td><select name="add_size_id[' + idx + ']" id="add_size_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Size --</option></select></td>';
        row += '<td><select name="add_model_id[' + idx + ']" id="add_model_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Model --</option></select></td>';
        row += '<td class="text-end" id="add_available_' + idx + '">-</td>';
        row += '<td><input type="number" name="add_qty[' + idx + ']" class="form-control form-control-sm inv-input text-center" min="1" value="1" /></td>';
        row += '<td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" data-idx="' + idx + '"><i class="fa-solid fa-xmark"></i></button></td>';
        row += '</tr>';
        $('#addProductBody').append(row);
        bindCascading(idx);
    });

    $(document).on('click', '.btn-remove-row', function () {
        var idx = $(this).data('idx');
        $('#addRow_' + idx).remove();
    });

    // ── Submit Form ──
    $('#assignForm').on('submit', function (e) {
        e.preventDefault();
        $('.text-danger.small').text('');
        var formData = new FormData(this);
        formData.append(csrfName, csrfHash);
        $('#btnSubmitAssignment').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
        $.ajax({
            url: saveAssignmentUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                if (res.status === 'success') {
                    toastr.success(res.message || 'Stock assigned successfully.');
                    setTimeout(function () { window.location.href = allocatedUrl; }, 1000);
                } else {
                    if (res.errors && typeof res.errors === 'object') {
                        $.each(res.errors, function (index, value) {
                            $('#error_' + index).html(value);
                        });
                    }
                    toastr.error(res.message || 'Validation failed.');
                    $('#btnSubmitAssignment').prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i> Assign Stock');
                }
            },
            error: function () {
                toastr.error('An error occurred. Please try again.');
                $('#btnSubmitAssignment').prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i> Assign Stock');
            }
        });
    });

    // ── Preload customer if editing ──
    if (preloadedCustomer) {
        selectCustomer(preloadedCustomer);
    }
});
</script>

<script src="<?= base_url('public/assets/js/inventory/assign-form.js'); ?>"></script>

<?php echo $this->endSection();?>
