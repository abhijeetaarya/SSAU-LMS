<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><?php echo esc($title); ?></h5>
                    <small class="text-muted">Direct stock entry assigned to a specific customer</small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/invoice'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <!-- Individual Invoice Form -->
            <form id="individualInvoiceForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="Add" />
                <input type="hidden" name="lead_id" id="lead_id" value="" />

                <!-- Card 1: Invoice Details -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-file-lines"></i> Invoice Details
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4 col-lg">
                                <label class="inv-lbl">Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="supplier_id" class="form-select form-select-sm inv-input" required>
                                    <option value="">--- Select Supplier ---</option>
                                    <?php foreach ($suppliers ?? [] as $s): ?>
                                    <option value="<?php echo esc($s['id']); ?>"><?php echo esc($s['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12 col-md-4 col-lg">
                                <label class="inv-lbl">Warehouse <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select form-select-sm inv-input" required>
                                    <option value="">--- Select Warehouse ---</option>
                                    <?php foreach ($warehouses ?? [] as $w): ?>
                                    <option value="<?php echo esc($w['id']); ?>"><?php echo esc($w['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12 col-md-4 col-lg">
                                <label class="inv-lbl">Invoice No <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_no" id="invoice_no" class="form-control form-control-sm inv-input"
                                       placeholder="Invoice number" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg">
                                <label class="inv-lbl">Invoice Date <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_date" id="invoice_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg">
                                <label class="inv-lbl">Stock In Date <span class="text-danger">*</span></label>
                                <input type="text" name="stock_in_date" id="stock_in_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Customer Search -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-user"></i> Customer
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-6 col-lg-5">
                                <label class="inv-lbl">Search Customer <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="customerSearch" class="form-control inv-input"
                                           placeholder="Type customer name, email or phone..." autocomplete="off" />
                                    <button type="button" id="btnSearchCustomer" class="btn btn-outline-primary">
                                        <i class="fa fa-search me-1"></i> Go
                                    </button>
                                </div>
                                <div class="invalid-feedback d-block" id="error_lead_id" style="display:none!important"></div>
                            </div>
                        </div>

                        <!-- Search Results Table -->
                        <div id="customerResultsWrapper" class="mt-3" style="display:none">
                            <div class="table-responsive inv-search-results">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:40px"></th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Address</th>
                                        </tr>
                                    </thead>
                                    <tbody id="customerResultsBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Selected Customer Card -->
                        <div class="inv-customer-card mt-3" id="selectedCustomerBox" style="display:none">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="cust-name" id="selCustName"></div>
                                    <div class="cust-detail" id="selCustDetail"></div>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-danger" id="btnClearCustomer">
                                    <i class="fa fa-times me-1"></i> Clear
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Product Lines -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-cubes"></i> Products
                        <button type="button" id="btnAddRow" class="btn btn-sm btn-light ms-auto">
                            <i class="fa fa-plus me-1"></i> Add Row
                        </button>
                    </div>
                    <div class="inv-form-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 inv-product-rows" id="productRowsTable">
                                <thead>
                                    <tr>
                                        <th style="width:30px">#</th>
                                        <th>Product</th>
                                        <th>Brand</th>
                                        <th>Size</th>
                                        <th>Model</th>
                                        <th style="width:80px">Qty</th>
                                        <th style="width:100px">Unit Price</th>
                                        <th style="width:80px">GST</th>
                                        <th style="width:110px">Line Total</th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="productRowsBody">
                                    <!-- Dynamic rows inserted by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Totals Bar -->
                <div class="inv-form-card">
                    <div class="inv-form-card-body">
                        <div class="d-flex flex-wrap gap-4 align-items-center justify-content-end">
                            <div class="d-flex align-items-center gap-2">
                                <span class="inv-lbl mb-0">Subtotal:</span>
                                <span class="fw-bold" id="dispSubtotal">$0.00</span>
                                <input type="hidden" name="invoice_amount" id="invoice_amount" value="0" />
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="inv-lbl mb-0">GST (10%):</span>
                                <span class="fw-bold" id="dispGstAmount">$0.00</span>
                                <input type="hidden" name="gst_amount" id="gst_amount" value="0" />
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="inv-lbl mb-0 fw-bold">Total:</span>
                                <span class="fw-bold text-primary fs-5" id="dispTotalAmount">$0.00</span>
                                <input type="hidden" name="total_amount" id="total_amount" value="0" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Files & Notes -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-paperclip"></i> Files & Notes
                    </div>
                    <div class="inv-form-card-body">
                        <div class="inv-file-drop" id="fileDropZone">
                            <i class="fa fa-cloud-upload"></i>
                            <div class="drop-text">Drag & drop files here or click to browse</div>
                            <div class="drop-hint">PDF, JPG, PNG, DOC, XLS (max 10MB each)</div>
                            <input type="file" name="files[]" id="fileInput" multiple class="d-none"
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" />
                        </div>
                        <div id="filePreviewList" class="mt-2"></div>

                        <div class="mt-3">
                            <label class="inv-lbl">Remarks</label>
                            <textarea name="remarks" id="remarks" class="form-control form-control-sm inv-input" rows="3"
                                      placeholder="Optional remarks"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Submit / Cancel -->
                <div class="inv-action-group justify-content-end mt-2">
                    <a href="<?php echo site_url('inventory/invoice'); ?>" class="btn btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back
                    </a>
                    <button type="submit" id="btnSubmit" class="btn btn-primary">
                        <i class="fa fa-save me-1"></i> Save Individual Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php echo $phptojs ?? ''; ?>

<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js");?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';

    var storeUrl            = "<?php echo site_url('inventory/invoice/store-individual'); ?>";
    var listUrl             = "<?php echo site_url('inventory/invoice'); ?>";
    var searchCustomerUrl   = "<?php echo site_url('inventory/search-customers'); ?>";
    var customerProductsUrl = "<?php echo site_url('inventory/customer-products'); ?>";
    var deleteProductUrl    = "<?php echo site_url('inventory/invoice/product'); ?>";

    var products       = window.products || [];
    var rowCounter     = 0;
    var selectedFiles  = [];
    var searchTimer    = null;

    $(document).ready(function () {
        initDatePickers();
        initFileUpload();
        initCustomerSearch();
        initProductRows();
        initFormSubmit();
    });

    /* ── Date Pickers ────────────────────────────── */
    function initDatePickers() {
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.js-date', { dateFormat: 'Y-m-d', allowInput: true });
        }
    }

    /* ── File Upload ─────────────────────────────── */
    function initFileUpload() {
        var $dropZone  = $('#fileDropZone');
        var $fileInput = $('#fileInput');

        $dropZone.on('click', function () { $fileInput.trigger('click'); });

        $dropZone.on('dragover', function (e) {
            e.preventDefault();
            $(this).addClass('dragover');
        }).on('dragleave drop', function (e) {
            e.preventDefault();
            $(this).removeClass('dragover');
        }).on('drop', function (e) {
            handleFiles(e.originalEvent.dataTransfer.files);
        });

        $fileInput.on('change', function () {
            handleFiles(this.files);
            this.value = '';
        });
    }

    function handleFiles(fileList) {
        var $preview = $('#filePreviewList');
        for (var i = 0; i < fileList.length; i++) {
            var file = fileList[i];
            if (file.size > 10 * 1024 * 1024) {
                if (typeof INV !== 'undefined') INV.toast(file.name + ' exceeds 10MB limit.', 'warning');
                continue;
            }
            var idx = selectedFiles.length;
            selectedFiles.push(file);

            var html = '<div class="d-flex align-items-center gap-2 p-2 mb-1 rounded" style="background:#f0f4f8" data-file-idx="' + idx + '">'
                     + '<i class="fa fa-file text-muted"></i>'
                     + '<span class="flex-grow-1" style="font-size:.82rem">' + escHtml(file.name) + ' <small class="text-muted">(' + formatFileSize(file.size) + ')</small></span>'
                     + '<button type="button" class="btn btn-xs btn-outline-danger btn-remove-new-file" data-idx="' + idx + '"><i class="fa fa-times"></i></button>'
                     + '</div>';
            $preview.append(html);
        }
    }

    $(document).on('click', '.btn-remove-new-file', function () {
        var idx = $(this).data('idx');
        selectedFiles[idx] = null;
        $(this).closest('[data-file-idx]').remove();
    });

    /* ── Customer Search ─────────────────────────── */
    function initCustomerSearch() {
        function doSearch() {
            var q = $('#customerSearch').val().trim();
            if (q.length < 2) {
                $('#customerResultsWrapper').hide();
                return;
            }

            var data = { q: q };
            data[csrfName] = csrfHash;

            $.ajax({
                url: searchCustomerUrl,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function (res) {
                    if (res.csrfHash) csrfHash = res.csrfHash;

                    var $body = $('#customerResultsBody').html('');

                    if (!res.customers || !res.customers.length) {
                        $body.html('<tr><td colspan="5" class="text-center text-muted py-3">No customers found</td></tr>');
                        $('#customerResultsWrapper').show();
                        return;
                    }

                    $.each(res.customers, function (i, c) {
                        var html = '<tr class="customer-row" style="cursor:pointer" '
                            + 'data-id="' + c.id + '" '
                            + 'data-name="' + escHtml(c.name) + '" '
                            + 'data-email="' + escHtml(c.email || '') + '" '
                            + 'data-phone="' + escHtml(c.phone || '') + '" '
                            + 'data-address="' + escHtml(c.address || '') + '">'
                            + '<td class="text-center"><input type="radio" name="customer_radio" class="form-check-input" /></td>'
                            + '<td>' + escHtml(c.name) + '</td>'
                            + '<td>' + escHtml(c.email || '-') + '</td>'
                            + '<td>' + escHtml(c.phone || '-') + '</td>'
                            + '<td>' + escHtml(c.address || '-') + '</td>'
                            + '</tr>';
                        $body.append(html);
                    });

                    $('#customerResultsWrapper').show();
                }
            });
        }

        /* Search on Go button or Enter */
        $('#btnSearchCustomer').on('click', doSearch);
        $('#customerSearch').on('keyup', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                doSearch();
            } else {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(doSearch, 400);
            }
        });

        /* Select customer from results */
        $(document).on('click', '.customer-row', function () {
            var $row = $(this);
            $row.find('input[type="radio"]').prop('checked', true);

            var leadId  = $row.data('id');
            var name    = $row.data('name');
            var email   = $row.data('email');
            var phone   = $row.data('phone');
            var address = $row.data('address');

            $('#lead_id').val(leadId);
            $('#selCustName').text(name);
            var detail = [email, phone, address].filter(Boolean).join(' | ');
            $('#selCustDetail').text(detail);
            $('#selectedCustomerBox').slideDown(200);
            $('#error_lead_id').hide().html('');

            /* Load customer products */
            loadCustomerProducts(leadId);
        });

        /* Clear customer */
        $('#btnClearCustomer').on('click', function () {
            $('#lead_id').val('');
            $('#selectedCustomerBox').slideUp(200);
            $('#customerResultsWrapper').hide();
            $('#customerSearch').val('').focus();
            $('#productRowsBody').html('');
            rowCounter = 0;
            recalcTotals();
        });
    }

    /* ── Load Customer Products ──────────────────── */
    function loadCustomerProducts(leadId) {
        var data = {};
        data[csrfName] = csrfHash;

        $.ajax({
            url: customerProductsUrl + '/' + leadId,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;

                /* Clear existing rows */
                $('#productRowsBody').html('');
                rowCounter = 0;

                if (res.products && res.products.length) {
                    $.each(res.products, function (i, p) {
                        addProductRow(p);
                    });
                    recalcTotals();
                } else {
                    addProductRow();
                }
            }
        });
    }

    /* ── Product Rows ────────────────────────────── */
    function initProductRows() {
        $('#btnAddRow').on('click', function () { addProductRow(); });

        $(document).on('change', '.sel-product', function () {
            var $row = $(this).closest('.inv-product-row');
            populateBrands($row, $(this).val(), '');
            $row.find('.sel-size, .sel-model').html('<option value="">-</option>');
        });

        $(document).on('change', '.sel-brand', function () {
            var $row = $(this).closest('.inv-product-row');
            populateSizes($row, $row.find('.sel-product').val(), $(this).val(), '');
            $row.find('.sel-model').html('<option value="">-</option>');
        });

        $(document).on('change', '.sel-size', function () {
            var $row = $(this).closest('.inv-product-row');
            populateModels($row, $row.find('.sel-product').val(), $row.find('.sel-brand').val(), $(this).val(), '');
        });

        $(document).on('input change', '.inp-qty, .inp-unit-price, .inp-gst', function () {
            var $row = $(this).closest('.inv-product-row');
            calcRowTotal($row);
            recalcTotals();
        });

        $(document).on('click', '.btn-remove-row', function () {
            $(this).closest('.inv-product-row').remove();
            renumberRows();
            recalcTotals();
        });
    }

    function addProductRow(data) {
        rowCounter++;
        var n = rowCounter;
        data = data || {};

        var productOptions = '<option value="">-- Select --</option>';
        $.each(products, function (i, p) {
            var sel = (data.product_id && data.product_id == p.id) ? ' selected' : '';
            productOptions += '<option value="' + p.id + '"' + sel + '>' + escHtml(p.name) + '</option>';
        });

        var gstYesChecked = (data.gst && data.gst == 1) ? ' checked' : (!data.product_id ? ' checked' : '');
        var gstNoChecked  = (data.gst !== undefined && data.gst == 0) ? ' checked' : '';

        var html = '<tr class="inv-product-row" data-row="' + n + '">'
            + '<td data-label="#" class="text-center row-num">' + n + '</td>'
            + '<td data-label="Product"><select name="rows[' + n + '][product_id]" class="form-select form-select-sm sel-product">' + productOptions + '</select></td>'
            + '<td data-label="Brand"><select name="rows[' + n + '][brand_id]" class="form-select form-select-sm sel-brand"><option value="">-</option></select></td>'
            + '<td data-label="Size"><select name="rows[' + n + '][size_id]" class="form-select form-select-sm sel-size"><option value="">-</option></select></td>'
            + '<td data-label="Model"><select name="rows[' + n + '][model_id]" class="form-select form-select-sm sel-model"><option value="">-</option></select></td>'
            + '<td data-label="Qty"><input type="number" name="rows[' + n + '][quantity]" class="form-control form-control-sm inp-qty" min="1" step="1" value="' + (data.quantity || '') + '" /></td>'
            + '<td data-label="Unit Price"><input type="number" name="rows[' + n + '][unit_price]" class="form-control form-control-sm inp-unit-price" min="0" step="0.01" value="' + (data.unit_price || '') + '" /></td>'
            + '<td data-label="GST" class="text-center">'
            + '  <div class="d-flex gap-2 align-items-center justify-content-center" style="font-size:.78rem">'
            + '    <label class="mb-0"><input type="radio" name="rows[' + n + '][gst]" value="1" class="inp-gst"' + gstYesChecked + ' /> Yes</label>'
            + '    <label class="mb-0"><input type="radio" name="rows[' + n + '][gst]" value="0" class="inp-gst"' + gstNoChecked + ' /> No</label>'
            + '  </div>'
            + '</td>'
            + '<td data-label="Line Total"><input type="text" class="form-control form-control-sm inp-line-total text-end" readonly value="$0.00" /></td>'
            + '<td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger btn-remove-row" title="Remove"><i class="fa fa-trash"></i></button></td>'
            + '</tr>';

        $('#productRowsBody').append(html);

        /* Populate cascading dropdowns if data provided */
        if (data.product_id) {
            var $row = $('#productRowsBody tr:last');
            populateBrands($row, data.product_id, data.brand_id || '', function () {
                populateSizes($row, data.product_id, data.brand_id || '', data.size_id || '', function () {
                    populateModels($row, data.product_id, data.brand_id || '', data.size_id || '', data.model_id || '');
                });
            });
            calcRowTotal($row);
        }
    }

    /* ── Cascading Dropdowns ─────────────────────── */
    function populateBrands($row, productId, selectedId, callback) {
        var $sel = $row.find('.sel-brand').html('<option value="">-</option>');
        var product = findProduct(productId);
        if (product && product.brands) {
            $.each(product.brands, function (i, b) {
                var sel = (selectedId && selectedId == b.id) ? ' selected' : '';
                $sel.append('<option value="' + b.id + '"' + sel + '>' + escHtml(b.name) + '</option>');
            });
        }
        if (callback) callback();
    }

    function populateSizes($row, productId, brandId, selectedId, callback) {
        var $sel = $row.find('.sel-size').html('<option value="">-</option>');
        var product = findProduct(productId);
        if (product && product.brands) {
            var brand = product.brands.find(function (b) { return b.id == brandId; });
            if (brand && brand.sizes) {
                $.each(brand.sizes, function (i, s) {
                    var sel = (selectedId && selectedId == s.id) ? ' selected' : '';
                    $sel.append('<option value="' + s.id + '"' + sel + '>' + escHtml(s.name) + '</option>');
                });
            }
        }
        if (callback) callback();
    }

    function populateModels($row, productId, brandId, sizeId, selectedId) {
        var $sel = $row.find('.sel-model').html('<option value="">-</option>');
        var product = findProduct(productId);
        if (product && product.brands) {
            var brand = product.brands.find(function (b) { return b.id == brandId; });
            if (brand && brand.sizes) {
                var size = brand.sizes.find(function (s) { return s.id == sizeId; });
                if (size && size.models) {
                    $.each(size.models, function (i, m) {
                        var sel = (selectedId && selectedId == m.id) ? ' selected' : '';
                        $sel.append('<option value="' + m.id + '"' + sel + '>' + escHtml(m.name) + '</option>');
                    });
                }
            }
        }
    }

    function findProduct(productId) {
        return products.find(function (p) { return p.id == productId; });
    }

    /* ── Row Calculations ────────────────────────── */
    function calcRowTotal($row) {
        var qty   = parseFloat($row.find('.inp-qty').val()) || 0;
        var price = parseFloat($row.find('.inp-unit-price').val()) || 0;
        $row.find('.inp-line-total').val('$' + (qty * price).toFixed(2));
    }

    function recalcTotals() {
        var subtotal = 0;
        var gstTotal = 0;

        $('#productRowsBody .inv-product-row').each(function () {
            var qty   = parseFloat($(this).find('.inp-qty').val()) || 0;
            var price = parseFloat($(this).find('.inp-unit-price').val()) || 0;
            var gst   = $(this).find('.inp-gst:checked').val();
            var lineTotal = qty * price;
            subtotal += lineTotal;
            if (gst == '1') gstTotal += lineTotal * 0.10;
        });

        var grandTotal = subtotal + gstTotal;
        $('#dispSubtotal').text('$' + subtotal.toFixed(2));
        $('#dispGstAmount').text('$' + gstTotal.toFixed(2));
        $('#dispTotalAmount').text('$' + grandTotal.toFixed(2));
        $('#invoice_amount').val(subtotal.toFixed(2));
        $('#gst_amount').val(gstTotal.toFixed(2));
        $('#total_amount').val(grandTotal.toFixed(2));
    }

    function renumberRows() {
        $('#productRowsBody .inv-product-row').each(function (i) {
            $(this).find('.row-num').text(i + 1);
        });
    }

    /* ── Form Submit ─────────────────────────────── */
    function initFormSubmit() {
        $('#individualInvoiceForm').on('submit', function (e) {
            e.preventDefault();

            /* Clear previous errors */
            $('#individualInvoiceForm .is-invalid').removeClass('is-invalid');
            $('#individualInvoiceForm .invalid-feedback').html('');

            /* Validate customer selected */
            if (!$('#lead_id').val()) {
                $('#error_lead_id').text('Please select a customer.').css('display', 'block');
                if (typeof INV !== 'undefined') INV.toast('Please select a customer.', 'warning');
                return;
            }

            /* Validate at least one product row */
            if ($('#productRowsBody .inv-product-row').length === 0) {
                if (typeof INV !== 'undefined') INV.toast('Please add at least one product row.', 'warning');
                return;
            }

            /* Validate required fields */
            var valid = true;
            $('#individualInvoiceForm [required]').each(function () {
                if (!$(this).val()) {
                    $(this).addClass('is-invalid');
                    valid = false;
                }
            });
            if (!valid) {
                if (typeof INV !== 'undefined') INV.toast('Please fill in all required fields.', 'warning');
                return;
            }

            var $btn = $('#btnSubmit');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');

            var formData = new FormData(this);
            formData.append(csrfName, csrfHash);

            /* Append selected files */
            $.each(selectedFiles, function (i, file) {
                if (file) formData.append('files[]', file);
            });

            $.ajax({
                url: storeUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (res) {
                    if (res.csrfHash) csrfHash = res.csrfHash;

                    if (res.error === 'No') {
                        if (typeof INV !== 'undefined') INV.toast(res.msg || 'Invoice saved successfully.', 'success');
                        setTimeout(function () {
                            window.location.href = listUrl;
                        }, 1000);
                    } else {
                        if (res.errors) {
                            $.each(res.errors, function (field, msg) {
                                var $input = $('#individualInvoiceForm [name="' + field + '"]');
                                if ($input.length) {
                                    $input.addClass('is-invalid');
                                    $input.siblings('.invalid-feedback').html(msg);
                                }
                            });
                        }
                        if (res.msg) {
                            if (typeof INV !== 'undefined') INV.toast(res.msg, 'error');
                        }
                    }
                },
                error: function () {
                    if (typeof INV !== 'undefined') INV.toast('An error occurred. Please try again.', 'error');
                },
                complete: function () {
                    $btn.prop('disabled', false).html('<i class="fa fa-save me-1"></i> Save Individual Invoice');
                }
            });
        });
    }

    /* ── Helpers ──────────────────────────────────── */
    function escHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

})();
</script>

<?php echo $this->endSection();?>
