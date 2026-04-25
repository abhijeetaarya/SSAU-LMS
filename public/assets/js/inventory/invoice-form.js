/**
 * Inventory - Invoice Form JS
 * Dynamic product rows, cascading dropdowns, totals calculation, file upload
 */
(function () {
    'use strict';

    var rowCounter = 0;
    var GST_RATE   = 0.10;
    var urls       = window.invoiceUrls || {};

    // ── Initialize ──────────────────────────────────
    $(document).ready(function () {
        initDatePickers();
        initProductRows();
        initFileUpload();
        initFormSubmit();
        initExistingFileDelete();
        // Edit mode: pre-populate product rows
        if (window.invoiceData && window.invoiceData.products && window.invoiceData.products.length) {
            populateExistingRows(window.invoiceData.products);
        } else {
            addProductRow();
        }
    });

    // ── Date Pickers ────────────────────────────────
    function initDatePickers() {
        if (typeof flatpickr === 'undefined') return;
        flatpickr('#invoice_date', {
            dateFormat: 'Y-m-d',
            defaultDate: $('#invoice_date').val() || 'today'
        });
        flatpickr('#stock_in_date', {
            dateFormat: 'Y-m-d',
            defaultDate: $('#stock_in_date').val() || 'today'
        });
    }

    // ── Product Row Events ──────────────────────────
    function initProductRows() {
        var $body = $('#productRowsBody');

        // Add row
        $('#btnAddRow').on('click', function () {
            addProductRow();
        });

        // Remove row (handles both new and existing saved rows)
        $body.on('click', '.btn-remove-row', function () {
            var $row  = $(this).closest('.inv-product-row');
            var sopId = $row.find('.inp-sop-id').val();

            if ($body.find('.inv-product-row').length <= 1) {
                INV.toast('At least one product row is required.', 'warning');
                return;
            }

            // Existing saved row in edit mode: confirm and delete via API
            if (sopId && sopId !== '0' && window.formAction === 'Edit') {
                INV.confirm('Delete this product line from the invoice?', function () {
                    INV.post(urls.deleteProduct + '/' + sopId + '/delete', {}, {
                        success: function (res) {
                            if (res.error === 'No') {
                                $row.fadeOut(300, function () {
                                    $(this).remove();
                                    renumberRows();
                                    recalculateTotals();
                                });
                                INV.toast('Product line deleted.', 'success');
                            } else {
                                INV.toast(res.msg || 'Failed to delete product.', 'error');
                            }
                        }
                    });
                });
                return;
            }

            // New row: just remove
            $row.remove();
            renumberRows();
            recalculateTotals();
        });

        // Cascading: Product -> Brand
        $body.on('change', '.sel-product', function () {
            var $row = $(this).closest('.inv-product-row');
            var pid  = $(this).val();
            INV.loadBrands(pid, $row.find('.sel-brand'));
            $row.find('.sel-size').html('<option value="">Select Size</option>');
            $row.find('.sel-model').html('<option value="">Select Model</option>');
        });

        // Cascading: Brand -> Size
        $body.on('change', '.sel-brand', function () {
            var $row = $(this).closest('.inv-product-row');
            INV.loadSizes($row.find('.sel-product').val(), $(this).val(), $row.find('.sel-size'));
            $row.find('.sel-model').html('<option value="">Select Model</option>');
        });

        // Cascading: Size -> Model
        $body.on('change', '.sel-size', function () {
            var $row = $(this).closest('.inv-product-row');
            INV.loadModels(
                $row.find('.sel-product').val(),
                $row.find('.sel-brand').val(),
                $(this).val(),
                $row.find('.sel-model')
            );
        });

        // Price / qty / GST change
        $body.on('input change', '.inp-qty, .inp-price, .chk-gst', function () {
            var $row = $(this).closest('.inv-product-row');
            calculateRowTotal($row);
            recalculateTotals();
        });
    }

    // ── Add Product Row ─────────────────────────────
    function addProductRow(data) {
        rowCounter++;
        var n = rowCounter;
        var d = data || {};

        var html = '<tr class="inv-product-row" data-row="' + n + '">'
            + '<td data-label="#">' + n + '</td>'
            + '<td data-label="Product">'
            +   '<input type="hidden" name="sop_id_' + n + '" class="inp-sop-id" value="' + (d.sop_id || '0') + '">'
            +   '<select name="product_id_' + n + '" class="form-select form-select-sm sel-product" required>'
            +   '<option value="">Select Product</option>' + buildProductOptions(d.product_id) + '</select></td>'
            + '<td data-label="Brand">'
            +   '<select name="brand_id_' + n + '" class="form-select form-select-sm sel-brand" required>'
            +   '<option value="">Select Brand</option></select></td>'
            + '<td data-label="Size">'
            +   '<select name="size_id_' + n + '" class="form-select form-select-sm sel-size" required>'
            +   '<option value="">Select Size</option></select></td>'
            + '<td data-label="Model">'
            +   '<select name="model_id_' + n + '" class="form-select form-select-sm sel-model" required>'
            +   '<option value="">Select Model</option></select></td>'
            + '<td data-label="Qty">'
            +   '<input type="number" name="quantity_' + n + '" class="form-control form-control-sm inp-qty" '
            +   'min="1" value="' + (d.quantity || '') + '" placeholder="Qty" required></td>'
            + '<td data-label="Unit Price">'
            +   '<input type="number" step="0.01" name="unit_price_' + n + '" class="form-control form-control-sm inp-price" '
            +   'min="0.01" value="' + (d.unit_price || '') + '" placeholder="Price" required></td>'
            + '<td data-label="GST" class="text-center">'
            +   '<div class="form-check d-inline-block">'
            +     '<input type="checkbox" name="gst_applied_' + n + '" class="form-check-input chk-gst" value="1" '
            +     ((!d.hasOwnProperty('gst_applied') || d.gst_applied == 1) ? 'checked' : '') + '>'
            +   '</div></td>'
            + '<td data-label="Line Total">'
            +   '<input type="text" class="form-control form-control-sm inp-total" readonly value="0.00"></td>'
            + '<td>'
            +   '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" title="Remove"><i class="fa fa-times"></i></button></td>'
            + '</tr>';

        $('#productRowsBody').append(html);
        return n;
    }

    // ── Build Product <option>s ─────────────────────
    function buildProductOptions(selectedId) {
        var html = '';
        var products = window.productsData || {};
        $.each(products, function (pid, p) {
            var sel = (selectedId && String(pid) === String(selectedId)) ? ' selected' : '';
            html += '<option value="' + escHtml(pid) + '"' + sel + '>' + escHtml(p.name) + '</option>';
        });
        return html;
    }

    // ── Populate Existing Rows (Edit Mode) ──────────
    function populateExistingRows(products) {
        $.each(products, function (i, p) {
            var rowNum = addProductRow({
                sop_id:      p.id || p.sop_id || 0,
                product_id:  p.product_id,
                quantity:    p.quantity,
                unit_price:  p.unit_price,
                gst_applied: p.gst_applied
            });

            var $row = $('[data-row="' + rowNum + '"]');

            // Load cascading dropdowns sequentially
            if (p.product_id) {
                INV.loadBrands(p.product_id, $row.find('.sel-brand'), function () {
                    if (p.brand_id) {
                        $row.find('.sel-brand').val(p.brand_id);
                        INV.loadSizes(p.product_id, p.brand_id, $row.find('.sel-size'), function () {
                            if (p.size_id) {
                                $row.find('.sel-size').val(p.size_id);
                                INV.loadModels(p.product_id, p.brand_id, p.size_id, $row.find('.sel-model'), function () {
                                    if (p.model_id) {
                                        $row.find('.sel-model').val(p.model_id);
                                    }
                                });
                            }
                        });
                    }
                });
            }

            calculateRowTotal($row);
        });

        recalculateTotals();
    }

    // ── Row Numbering ───────────────────────────────
    function renumberRows() {
        $('#productRowsBody .inv-product-row').each(function (i) {
            $(this).find('td:first').text(i + 1);
        });
    }

    // ── Price Calculation ───────────────────────────
    function calculateRowTotal($row) {
        var qty   = parseInt($row.find('.inp-qty').val()) || 0;
        var price = parseFloat($row.find('.inp-price').val()) || 0;
        var total = qty * price;
        $row.find('.inp-total').val(total.toFixed(2));
    }

    function recalculateTotals() {
        var invoiceAmount = 0;
        var gstAmount     = 0;

        $('#productRowsBody .inv-product-row').each(function () {
            var qty    = parseInt($(this).find('.inp-qty').val()) || 0;
            var price  = parseFloat($(this).find('.inp-price').val()) || 0;
            var line   = qty * price;
            var hasGst = $(this).find('.chk-gst').is(':checked');

            invoiceAmount += line;
            if (hasGst) {
                gstAmount += line * GST_RATE;
            }
        });

        var totalAmount = invoiceAmount + gstAmount;

        $('#invoice_amount').val(invoiceAmount.toFixed(2));
        $('#gst_amount').val(gstAmount.toFixed(2));
        $('#total_amount').val(totalAmount.toFixed(2));

        $('#dispInvoiceAmount').text(INV.formatCurrency(invoiceAmount));
        $('#dispGstAmount').text(INV.formatCurrency(gstAmount));
        $('#dispTotalAmount').text(INV.formatCurrency(totalAmount));
    }

    // ── Form Submission ─────────────────────────────
    function initFormSubmit() {
        $('#invoiceForm').on('submit', function (e) {
            e.preventDefault();

            // Validate at least one product row
            if ($('#productRowsBody .inv-product-row').length === 0) {
                INV.toast('Please add at least one product row.', 'warning');
                return;
            }

            // Validate required fields
            var valid = true;
            INV.clearErrors();

            $('#invoiceForm [required]').each(function () {
                if (!$(this).val()) {
                    $(this).addClass('is-invalid');
                    valid = false;
                }
            });

            if (!valid) {
                INV.toast('Please fill in all required fields.', 'warning');
                return;
            }

            var $btn = $('#btnSubmit');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);
            var isEdit   = (window.formAction === 'Edit');
            var url      = isEdit ? urls.update : urls.store;

            INV.postForm(url, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Invoice saved successfully.', 'success');
                        setTimeout(function () {
                            window.location.href = urls.list;
                        }, 1000);
                    } else {
                        INV.toast(res.msg || 'Failed to save invoice.', 'error');
                        if (res.errors) INV.showErrors(res.errors);
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });
    }

    // ── File Upload (Drag & Drop) ───────────────────
    function initFileUpload() {
        var $zone  = $('#fileDropZone');
        var $input = $('#fileInput');

        if (!$zone.length) return;

        $zone.on('click', function () {
            $input.trigger('click');
        });

        $zone.on('dragover dragenter', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragover');
        });

        $zone.on('dragleave', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
        });

        $zone.on('drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
            var files = e.originalEvent.dataTransfer.files;
            $input[0].files = files;
            showFilePreview(files);
        });

        $input.on('change', function () {
            showFilePreview(this.files);
        });
    }

    function showFilePreview(files) {
        var $list = $('#filePreviewList');
        $list.empty();
        if (!files || !files.length) return;

        for (var i = 0; i < files.length; i++) {
            var f = files[i];
            var sizeKb = (f.size / 1024).toFixed(1);
            $list.append(
                '<div class="d-flex align-items-center gap-2 p-1 mb-1 small">'
                + '<i class="fa fa-file-o text-muted"></i> '
                + '<span>' + escHtml(f.name) + '</span> '
                + '<span class="text-muted">(' + sizeKb + ' KB)</span>'
                + '</div>'
            );
        }
    }

    // ── Delete Existing File ────────────────────────
    function initExistingFileDelete() {
        $(document).on('click', '.btn-delete-file', function () {
            var fileId = $(this).data('id');
            var $item  = $(this).closest('[data-file-id]');

            INV.confirm('Delete this file?', function () {
                INV.post(urls.deleteFile + '/' + fileId + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            $item.fadeOut(300, function () { $(this).remove(); });
                            INV.toast('File deleted.', 'success');
                        } else {
                            INV.toast(res.msg || 'Failed to delete file.', 'error');
                        }
                    }
                });
            });
        });
    }

})();
