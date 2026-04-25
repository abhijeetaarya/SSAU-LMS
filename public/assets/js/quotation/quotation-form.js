/**
 * Quotation Module - Create/Edit Form JS
 * Lead search, dynamic item rows, cascading products, pricing, form submit
 */
(function () {
    'use strict';

    var rowCounter  = 0;
    var searchTimer = null;

    // ── Document Ready ──────────────────────────────────────
    $(document).ready(function () {

        // Count existing rows (edit mode)
        rowCounter = $('#itemRows .item-row').length;

        // ── Lead Search (debounced) ─────────────────────────
        $('#searchKeyword').on('input', function () {
            var keyword = $.trim($(this).val());
            clearTimeout(searchTimer);

            if (keyword.length < 2) {
                $('#leadSearchResults').hide().empty();
                return;
            }

            searchTimer = setTimeout(function () {
                INV.post(base_url + 'quotation/search-leads', { keyword: keyword }, {
                    success: function (res) {
                        if (res.error !== 'No' || !res.data || !res.data.length) {
                            $('#leadSearchResults').html('<div class="dropdown-item text-muted">No results found</div>').show();
                            return;
                        }

                        var html = '';
                        $.each(res.data, function (i, lead) {
                            html += '<a href="#" class="dropdown-item lead-result" data-lead=\'' + JSON.stringify(lead) + '\'>';
                            html += '<div class="fw-semibold">' + escHtml(lead.customer_name || '') + '</div>';
                            html += '<small class="text-muted">';
                            html += escHtml(lead.ref_no || '') + ' | ' + escHtml(lead.phone_no || '') + ' | ' + escHtml(lead.address || '');
                            html += '</small></a>';
                        });

                        $('#leadSearchResults').html(html).show();
                    }
                });
            }, 400);
        });

        // Close search results on outside click
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#searchKeyword, #leadSearchResults').length) {
                $('#leadSearchResults').hide();
            }
        });

        // ── Select Lead from Results ────────────────────────
        $(document).on('click', '.lead-result', function (e) {
            e.preventDefault();
            var lead = $(this).data('lead');
            if (typeof lead === 'string') { lead = JSON.parse(lead); }

            $('#lead_id').val(lead.id);
            $('#searchKeyword').val(lead.customer_name);
            $('#leadSearchResults').hide();

            // Fill customer fields
            $('#customer_name').val(lead.customer_name || '');
            $('#customer_email').val(lead.email || '');
            $('#customer_phone').val(lead.phone_no || '');
            $('#customer_address').val(lead.address || '');
            $('#ref_no_display').text(lead.ref_no || '');

            // Load lead products (system info)
            loadLeadProducts(lead.id);
        });

        // ── Add Item Row ────────────────────────────────────
        $('#btnAddItem').on('click', function () {
            addItemRow();
        });

        // ── Remove Item Row ─────────────────────────────────
        $(document).on('click', '.btn-remove-item', function () {
            if ($('#itemRows .item-row').length <= 1) {
                INV.toast('At least one item row is required.', 'warning');
                return;
            }
            $(this).closest('.item-row').fadeOut(200, function () {
                $(this).remove();
                recalculateTotals();
            });
        });

        // ── Item Type Change ────────────────────────────────
        $(document).on('change', '.sel-item-type', function () {
            var $row  = $(this).closest('.item-row');
            var type  = $(this).val();

            if (type === 'Product') {
                $row.find('.product-select-group').show();
                $row.find('.manual-desc-group').hide();
            } else {
                $row.find('.product-select-group').hide();
                $row.find('.manual-desc-group').show();
                // Clear product selects
                $row.find('.sel-product, .sel-brand, .sel-size, .sel-model').val('');
            }
        });

        // ── Cascading Product Selects ───────────────────────
        $(document).on('change', '.item-row .sel-product', function () {
            var $row = $(this).closest('.item-row');
            var pid  = $(this).val();
            INV.loadBrands(pid, $row.find('.sel-brand'));
            $row.find('.sel-size, .sel-model').html('<option value="">-</option>');
        });

        $(document).on('change', '.item-row .sel-brand', function () {
            var $row = $(this).closest('.item-row');
            INV.loadSizes($row.find('.sel-product').val(), $(this).val(), $row.find('.sel-size'));
            $row.find('.sel-model').html('<option value="">-</option>');
        });

        $(document).on('change', '.item-row .sel-size', function () {
            var $row = $(this).closest('.item-row');
            INV.loadModels(
                $row.find('.sel-product').val(),
                $row.find('.sel-brand').val(),
                $(this).val(),
                $row.find('.sel-model')
            );
        });

        // Auto-fill description from product selections
        $(document).on('change', '.item-row .sel-model', function () {
            var $row = $(this).closest('.item-row');
            var brand = $row.find('.sel-brand option:selected').text();
            var model = $row.find('.sel-model option:selected').text();
            var size  = $row.find('.sel-size option:selected').text();

            if (brand && brand !== 'Select Brand' && model && model !== 'Select Model') {
                var desc = brand;
                if (size && size !== 'Select Size' && size !== '-') desc += ' ' + size;
                if (model !== brand) desc += ' ' + model;
                $row.find('.inp-description').val(desc);
            }
        });

        // ── Price Calculation ───────────────────────────────
        $(document).on('input change', '.item-row .inp-qty, .item-row .inp-unit-price', function () {
            var $row      = $(this).closest('.item-row');
            var qty       = parseFloat($row.find('.inp-qty').val()) || 0;
            var unitPrice = parseFloat($row.find('.inp-unit-price').val()) || 0;
            var lineTotal = qty * unitPrice;
            $row.find('.inp-line-total').val(lineTotal.toFixed(2));
            recalculateTotals();
        });

        // ── Finance Toggle ──────────────────────────────────
        $('#financeToggle').on('change', function () {
            if ($(this).is(':checked')) {
                $('#financeFields').slideDown(200);
            } else {
                $('#financeFields').slideUp(200);
            }
        });

        // ── T&C Select Preview ──────────────────────────────
        $('#tncSelect').on('change', function () {
            var $option = $(this).find('option:selected');
            var content = $option.data('content') || '';
            if (content) {
                $('#tncPreview').html(content).show();
            } else {
                $('#tncPreview').hide().empty();
            }
        });

        // ── Form Submit ─────────────────────────────────────
        $('#quotationForm').on('submit', function (e) {
            e.preventDefault();
            submitForm('draft');
        });

        $('#btnSaveDraft').on('click', function (e) {
            e.preventDefault();
            submitForm('draft');
        });

        $('#btnSaveAndSend').on('click', function (e) {
            e.preventDefault();
            submitForm('send');
        });

        // ── Init: recalculate totals for edit mode ──────────
        if (rowCounter > 0) {
            recalculateTotals();
        }
    });

    // ── Load Lead Products ──────────────────────────────────
    function loadLeadProducts(leadId) {
        INV.post(base_url + 'quotation/lead-products/' + leadId, {}, {
            success: function (res) {
                if (res.error !== 'No') return;

                // Populate system size if available
                if (res.data && res.data.system_size_kw) {
                    $('#system_size_kw').val(res.data.system_size_kw);
                }

                // Auto-add product items if provided
                if (res.data && res.data.products && res.data.products.length) {
                    $.each(res.data.products, function (i, product) {
                        addItemRow(product);
                    });
                    recalculateTotals();
                }
            }
        });
    }

    // ── Add Item Row ────────────────────────────────────────
    function addItemRow(prefill) {
        rowCounter++;
        var n = rowCounter;

        var $template = $('#itemRowTemplate');
        var html;

        if ($template.length) {
            // Clone from template
            html = $template.html().replace(/__N__/g, n);
        } else {
            // Fallback: build row manually
            html = buildItemRowHtml(n);
        }

        var $row = $(html);
        $('#itemRows').append($row);

        // Prefill if data provided
        if (prefill) {
            $row.find('.sel-item-type').val(prefill.type || 'Product').trigger('change');
            $row.find('.inp-description').val(prefill.description || '');
            $row.find('.inp-qty').val(prefill.qty || 1);
            $row.find('.inp-unit-price').val(prefill.unit_price || '');
            $row.find('.inp-line-total').val(prefill.line_total || '0.00');

            // Load cascading selects if product type
            if (prefill.product_id) {
                $row.find('.sel-product').val(prefill.product_id);
                if (prefill.brand_id) {
                    INV.loadBrands(prefill.product_id, $row.find('.sel-brand'), function () {
                        $row.find('.sel-brand').val(prefill.brand_id);
                        if (prefill.size_id) {
                            INV.loadSizes(prefill.product_id, prefill.brand_id, $row.find('.sel-size'), function () {
                                $row.find('.sel-size').val(prefill.size_id);
                                if (prefill.model_id) {
                                    INV.loadModels(prefill.product_id, prefill.brand_id, prefill.size_id, $row.find('.sel-model'), function () {
                                        $row.find('.sel-model').val(prefill.model_id);
                                    });
                                }
                            });
                        }
                    });
                }
            }
        }

        return $row;
    }

    // ── Fallback Row HTML Builder ────────────────────────────
    function buildItemRowHtml(n) {
        var productOptions = '';
        if (typeof window.productsData !== 'undefined') {
            $.each(window.productsData, function (pid, p) {
                productOptions += '<option value="' + pid + '">' + escHtml(p.name) + '</option>';
            });
        }

        return '<div class="item-row border rounded p-2 mb-2" data-row="' + n + '">' +
            '<div class="row g-2">' +

            // Item type
            '<div class="col-6 col-md-1">' +
                '<select name="items[' + n + '][type]" class="form-select form-select-sm sel-item-type">' +
                '<option value="Product">Product</option>' +
                '<option value="Extra">Extra</option>' +
                '<option value="Discount">Discount</option>' +
                '<option value="Grant">Grant</option>' +
                '</select></div>' +

            // Product cascading selects
            '<div class="col-12 col-md-4 product-select-group">' +
                '<div class="row g-1">' +
                '<div class="col-3"><select name="items[' + n + '][product_id]" class="form-select form-select-sm sel-product"><option value="">Product</option>' + productOptions + '</select></div>' +
                '<div class="col-3"><select name="items[' + n + '][brand_id]" class="form-select form-select-sm sel-brand"><option value="">Brand</option></select></div>' +
                '<div class="col-3"><select name="items[' + n + '][size_id]" class="form-select form-select-sm sel-size"><option value="">Size</option></select></div>' +
                '<div class="col-3"><select name="items[' + n + '][model_id]" class="form-select form-select-sm sel-model"><option value="">Model</option></select></div>' +
                '</div></div>' +

            // Manual description (hidden for Product type)
            '<div class="col-12 col-md-4 manual-desc-group" style="display:none">' +
                '<input type="text" name="items[' + n + '][manual_desc]" class="form-control form-control-sm" placeholder="Description">' +
                '</div>' +

            // Description (auto-filled or manual)
            '<div class="col-12 col-md-2">' +
                '<input type="text" name="items[' + n + '][description]" class="form-control form-control-sm inp-description" placeholder="Description">' +
                '</div>' +

            // Qty
            '<div class="col-4 col-md-1">' +
                '<input type="number" name="items[' + n + '][qty]" class="form-control form-control-sm inp-qty" min="0.01" step="0.01" value="1" placeholder="Qty">' +
                '</div>' +

            // Unit price
            '<div class="col-4 col-md-1">' +
                '<input type="number" step="0.01" name="items[' + n + '][unit_price]" class="form-control form-control-sm inp-unit-price" min="0" placeholder="Price">' +
                '</div>' +

            // Line total
            '<div class="col-4 col-md-1">' +
                '<input type="text" class="form-control form-control-sm inp-line-total" readonly value="0.00">' +
                '</div>' +

            // Remove button
            '<div class="col-auto col-md-1 d-flex align-items-end">' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-item w-100"><i class="ri ri-close-line"></i></button>' +
                '</div>' +

            // Hidden fields
            '<input type="hidden" name="items[' + n + '][line_total]" class="inp-line-total-hidden">' +
            '</div></div>';
    }

    // ── Recalculate Totals ──────────────────────────────────
    function recalculateTotals() {
        var subtotal  = 0;
        var discounts = 0;
        var extras    = 0;
        var grants    = 0;

        $('#itemRows .item-row').each(function () {
            var type      = $(this).find('.sel-item-type').val();
            var qty       = parseFloat($(this).find('.inp-qty').val()) || 0;
            var unitPrice = parseFloat($(this).find('.inp-unit-price').val()) || 0;
            var lineTotal = qty * unitPrice;

            // Update line total display
            $(this).find('.inp-line-total').val(lineTotal.toFixed(2));
            $(this).find('.inp-line-total-hidden').val(lineTotal.toFixed(2));

            switch (type) {
                case 'Product':
                    subtotal += lineTotal;
                    break;
                case 'Extra':
                    extras += lineTotal;
                    break;
                case 'Discount':
                    discounts += lineTotal;
                    break;
                case 'Grant':
                    grants += lineTotal;
                    break;
                default:
                    subtotal += lineTotal;
            }
        });

        var gstRate  = parseFloat($('#gst_rate').val()) || 10;
        var preTax   = subtotal + extras - discounts;
        var taxAmt   = preTax * (gstRate / 100);
        var total    = preTax + taxAmt;
        var netPay   = total - grants;

        $('#displaySubtotal').text(INV.formatCurrency(subtotal));
        $('#displayExtras').text(INV.formatCurrency(extras));
        $('#displayDiscount').text(INV.formatCurrency(discounts));
        $('#displayTax').text(INV.formatCurrency(taxAmt));
        $('#displayTotal').text(INV.formatCurrency(total));
        $('#displayGrant').text(INV.formatCurrency(grants));
        $('#displayNetPayable').text(INV.formatCurrency(netPay));

        // Update hidden fields for submission
        $('#subtotal').val(subtotal.toFixed(2));
        $('#discount_amount').val(discounts.toFixed(2));
        $('#extras_amount').val(extras.toFixed(2));
        $('#tax_amount').val(taxAmt.toFixed(2));
        $('#total_amount').val(total.toFixed(2));
        $('#grant_amount').val(grants.toFixed(2));
        $('#net_payable').val(netPay.toFixed(2));
    }

    // ── Form Submit ─────────────────────────────────────────
    function submitForm(action) {
        INV.clearErrors();

        var $btn = (action === 'send') ? $('#btnSaveAndSend') : $('#btnSaveDraft');
        INV.btnLoading($btn, true);

        var formData = new FormData($('#quotationForm')[0]);
        formData.append('submit_action', action);

        // Collect item rows data
        var items = [];
        $('#itemRows .item-row').each(function (idx) {
            var $row = $(this);
            items.push({
                type:        $row.find('.sel-item-type').val() || 'Product',
                product_id:  $row.find('.sel-product').val() || '',
                brand_id:    $row.find('.sel-brand').val() || '',
                size_id:     $row.find('.sel-size').val() || '',
                model_id:    $row.find('.sel-model').val() || '',
                description: $row.find('.inp-description').val() || '',
                qty:         $row.find('.inp-qty').val() || 0,
                unit_price:  $row.find('.inp-unit-price').val() || 0,
                line_total:  $row.find('.inp-line-total').val() || 0,
                sort_order:  idx + 1
            });
        });
        formData.append('products_data', JSON.stringify(items));

        var isEdit      = ($('#form_action').val() === 'edit');
        var quotationId = $('#quotation_id').val();
        var url         = isEdit
            ? base_url + 'quotation/' + quotationId + '/update'
            : base_url + 'quotation/store';

        INV.postForm(url, formData, {
            success: function (res) {
                if (res.error === 'No') {
                    INV.toast(res.msg, 'success');
                    var newId = res.id || quotationId;
                    setTimeout(function () {
                        if (action === 'send') {
                            window.location.href = base_url + 'quotation/' + newId + '/send';
                        } else {
                            window.location.href = base_url + 'quotation/' + newId + '/view';
                        }
                    }, 800);
                } else {
                    INV.toast(res.msg, 'error');
                    if (res.errors) INV.showErrors(res.errors);
                }
            },
            complete: function () {
                INV.btnLoading($btn, false);
            }
        });
    }

})();
