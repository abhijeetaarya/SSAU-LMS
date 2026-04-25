<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<?php
    $isEdit  = ($action ?? 'Add') === 'Edit';
    $invoice = $idata ?? [];
    $products = $pdata ?? [];
    $existingFiles = $files ?? [];
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><?php echo esc($title); ?></h5>
                    <small class="text-muted"><?php echo $isEdit ? 'Update existing invoice' : 'Create a new supplier invoice'; ?></small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/invoice'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <!-- Invoice Form -->
            <form id="invoiceForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="<?php echo esc($action); ?>" />
                <input type="hidden" name="id" id="invoiceId" value="<?php echo esc($id ?? ''); ?>" />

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
                                    <option value="<?php echo esc($s['id']); ?>" <?php echo ($isEdit && ($invoice['supplier_id'] ?? '') == $s['id']) ? 'selected' : ''; ?>><?php echo esc($s['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12 col-md-4 col-lg">
                                <label class="inv-lbl">Warehouse <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select form-select-sm inv-input" required>
                                    <option value="">--- Select Warehouse ---</option>
                                    <?php foreach ($warehouses ?? [] as $w): ?>
                                    <option value="<?php echo esc($w['id']); ?>" <?php echo ($isEdit && ($invoice['warehouse_id'] ?? '') == $w['id']) ? 'selected' : ''; ?>><?php echo esc($w['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12 col-md-4 col-lg">
                                <label class="inv-lbl">Invoice No <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_no" id="invoice_no" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($invoice['invoice_no'] ?? ''); ?>" placeholder="Invoice number" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg">
                                <label class="inv-lbl">Invoice Date <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_date" id="invoice_date" class="form-control form-control-sm inv-input js-date"
                                       value="<?php echo esc($invoice['invoice_date'] ?? ''); ?>" placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg">
                                <label class="inv-lbl">Stock In Date <span class="text-danger">*</span></label>
                                <input type="text" name="stock_in_date" id="stock_in_date" class="form-control form-control-sm inv-input js-date"
                                       value="<?php echo esc($invoice['stock_in_date'] ?? ''); ?>" placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Product Lines -->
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

                <!-- Card 3: Files & Notes -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-paperclip"></i> Files & Notes
                    </div>
                    <div class="inv-form-card-body">
                        <?php if ($isEdit && !empty($existingFiles)): ?>
                        <div class="mb-3" id="existingFilesList">
                            <label class="inv-lbl">Existing Files</label>
                            <?php foreach ($existingFiles as $file): ?>
                            <div class="d-flex align-items-center gap-2 p-2 mb-1 rounded" style="background:#f3f4f6" data-file-id="<?php echo esc($file['id']); ?>">
                                <i class="fa fa-file text-muted"></i>
                                <a href="<?php echo esc($file['fileurl'] ?? '#'); ?>" target="_blank" class="text-decoration-none flex-grow-1"><?php echo esc($file['filename']); ?></a>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-file" data-id="<?php echo esc($file['id']); ?>" title="Remove file">
                                    <i class="fa fa-times"></i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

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
                                      placeholder="Optional remarks"><?php echo esc($invoice['remarks'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Submit / Cancel -->
                <div class="inv-action-group justify-content-end mt-2">
                    <a href="<?php echo site_url('inventory/invoice'); ?>" class="btn btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back
                    </a>
                    <button type="submit" id="btnSubmit" class="btn btn-primary">
                        <i class="fa fa-save me-1"></i> <?php echo $isEdit ? 'Update Invoice' : 'Save Invoice'; ?>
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

    var formAction = "<?php echo esc($action); ?>";
    var invoiceId  = "<?php echo esc($id ?? ''); ?>";

    var storeUrl         = "<?php echo site_url('inventory/invoice/store'); ?>";
    var updateUrl        = "<?php echo site_url('inventory/invoice/' . ($id ?: '0') . '/update'); ?>";
    var deleteProductUrl = "<?php echo site_url('inventory/invoice/product'); ?>";
    var deleteFileUrl    = "<?php echo site_url('inventory/invoice/file'); ?>";
    var listUrl          = "<?php echo site_url('inventory/invoice'); ?>";

    var products    = window.products || [];
    var rowCounter  = 0;
    var selectedFiles = [];

    /* ── Existing product data for edit mode ──── */
    var existingProducts = <?php echo json_encode($products); ?>;

    $(document).ready(function () {
        initDatePickers();
        initFileUpload();
        initProductRows();
        initFormSubmit();
        initFileDelete();
        initExistingProductDelete();

        /* Populate existing products in edit mode */
        if (formAction === 'Edit' && existingProducts && existingProducts.length) {
            $.each(existingProducts, function (i, p) {
                addProductRow(p);
            });
            recalcTotals();
        } else {
            addProductRow();
        }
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
            var files = e.originalEvent.dataTransfer.files;
            handleFiles(files);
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

    /* ── Product Rows ────────────────────────────── */
    function initProductRows() {
        $('#btnAddRow').on('click', function () { addProductRow(); });

        $(document).on('change', '.sel-product', function () {
            var $row = $(this).closest('.inv-product-row');
            var productId = $(this).val();
            populateBrands($row, productId, '');
            $row.find('.sel-size, .sel-model').html('<option value="">-</option>');
        });

        $(document).on('change', '.sel-brand', function () {
            var $row = $(this).closest('.inv-product-row');
            var productId = $row.find('.sel-product').val();
            var brandId = $(this).val();
            populateSizes($row, productId, brandId, '');
            $row.find('.sel-model').html('<option value="">-</option>');
        });

        $(document).on('change', '.sel-size', function () {
            var $row = $(this).closest('.inv-product-row');
            var productId = $row.find('.sel-product').val();
            var brandId = $row.find('.sel-brand').val();
            var sizeId = $(this).val();
            populateModels($row, productId, brandId, sizeId, '');
        });

        $(document).on('input change', '.inp-qty, .inp-unit-price, .inp-gst', function () {
            var $row = $(this).closest('.inv-product-row');
            calcRowTotal($row);
            recalcTotals();
        });

        $(document).on('click', '.btn-remove-row', function () {
            var $row = $(this).closest('.inv-product-row');
            var itemId = $row.data('item-id');

            if (itemId) {
                if (!confirm('Remove this saved product line? This cannot be undone.')) return;
                var data = {};
                data[csrfName] = csrfHash;
                $.ajax({
                    url: deleteProductUrl + '/' + itemId + '/delete',
                    type: 'POST',
                    data: data,
                    dataType: 'json',
                    success: function (res) {
                        if (res.csrfHash) csrfHash = res.csrfHash;
                        if (res.error === 'No') {
                            $row.remove();
                            renumberRows();
                            recalcTotals();
                            if (typeof INV !== 'undefined') INV.toast('Product removed.', 'success');
                        } else {
                            if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to remove.', 'error');
                        }
                    }
                });
            } else {
                $row.remove();
                renumberRows();
                recalcTotals();
            }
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

        var html = '<tr class="inv-product-row" data-row="' + n + '" data-item-id="' + (data.id || '') + '">'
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

        /* Populate cascading dropdowns for edit mode */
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
        var total = qty * price;
        $row.find('.inp-line-total').val('$' + total.toFixed(2));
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
            if (gst == '1') {
                gstTotal += lineTotal * 0.10;
            }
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
        $('#invoiceForm').on('submit', function (e) {
            e.preventDefault();

            /* Clear previous errors */
            $('#invoiceForm .is-invalid').removeClass('is-invalid');
            $('#invoiceForm .invalid-feedback').html('');

            /* Validate at least one product row */
            if ($('#productRowsBody .inv-product-row').length === 0) {
                if (typeof INV !== 'undefined') INV.toast('Please add at least one product row.', 'warning');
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

            var url = formAction === 'Edit' ? updateUrl : storeUrl;

            $.ajax({
                url: url,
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
                        if (res.errors) showValidationErrors(res.errors);
                        if (res.msg) {
                            if (typeof INV !== 'undefined') INV.toast(res.msg, 'error');
                        }
                    }
                },
                error: function (xhr) {
                    if (typeof INV !== 'undefined') INV.toast('An error occurred. Please try again.', 'error');
                },
                complete: function () {
                    $btn.prop('disabled', false).html('<i class="fa fa-save me-1"></i> ' + (formAction === 'Edit' ? 'Update Invoice' : 'Save Invoice'));
                }
            });
        });
    }

    /* ── File Delete (existing) ──────────────────── */
    function initFileDelete() {
        $(document).on('click', '.btn-delete-file', function () {
            var $el = $(this);
            var fileId = $el.data('id');
            if (!confirm('Delete this file? This cannot be undone.')) return;

            var data = {};
            data[csrfName] = csrfHash;

            $.ajax({
                url: deleteFileUrl + '/' + fileId + '/delete',
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function (res) {
                    if (res.csrfHash) csrfHash = res.csrfHash;
                    if (res.error === 'No') {
                        $el.closest('[data-file-id]').fadeOut(200, function () { $(this).remove(); });
                        if (typeof INV !== 'undefined') INV.toast('File deleted.', 'success');
                    } else {
                        if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to delete file.', 'error');
                    }
                }
            });
        });
    }

    /* ── Product Row Delete (existing saved) ─────── */
    function initExistingProductDelete() {
        /* Handled inside btn-remove-row click in initProductRows */
    }

    /* ── Validation Errors ───────────────────────── */
    function showValidationErrors(errors) {
        $.each(errors, function (field, msg) {
            var $input = $('#invoiceForm [name="' + field + '"]');
            if ($input.length) {
                $input.addClass('is-invalid');
                $input.siblings('.invalid-feedback').html(msg);
            }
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
