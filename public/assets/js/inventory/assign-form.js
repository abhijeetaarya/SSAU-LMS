/**
 * Inventory - Stock Assignment Form JS
 * Customer search, product rows, cascading dropdowns, availability check
 */
(function () {
    'use strict';

    var searchTimer = null;
    var rowCounter  = 0;

    $(document).ready(function () {

        // ── Customer Search with Debounce ────────────────
        $('#searchKeyword').on('input', function () {
            clearTimeout(searchTimer);
            var keyword = $.trim($(this).val());

            if (keyword.length < 2) {
                $('#searchResults').hide().html('');
                return;
            }

            searchTimer = setTimeout(function () {
                $('#searchSpinner').show();
                $('#searchResults').hide();

                INV.post(searchCustomerUrl, { keyword: keyword }, {
                    success: function (res) {
                        var data = res.data || [];
                        var html = '';

                        if (!data.length) {
                            html = '<div class="text-muted p-3">No customers found.</div>';
                        }

                        data.forEach(function (c) {
                            var statusBadge = c.product_assigned > 0
                                ? '<span class="badge bg-info ms-1">Assigned: ' + c.product_assigned + '</span>'
                                : '';

                            html += '<div class="inv-search-item" data-id="' + c.id + '">' +
                                '<div class="d-flex justify-content-between align-items-start">' +
                                '<div><strong>' + escHtml(c.ref_no) + '</strong> - ' +
                                escHtml(c.first_name + ' ' + c.last_name) + statusBadge + '</div></div>' +
                                '<small class="text-muted">' + escHtml(c.phone_no || '') +
                                ' | ' + escHtml(c.address || '') + '</small></div>';
                        });

                        $('#searchResults').html(html).show();
                        $('#searchSpinner').hide();
                    },
                    error: function () {
                        $('#searchSpinner').hide();
                    }
                });
            }, 400);
        });

        // ── Select Customer from Search Results ──────────
        $(document).on('click', '.inv-search-item', function () {
            var leadId = $(this).data('id');
            var name   = $(this).find('strong').text();

            // Assign-by-customer page
            if ($('#assignForm').length) {
                $('#leadId').val(leadId);
                $('#searchResults').hide().html('');
                $('#searchKeyword').val(name);
                $('#searchSection').hide();
                $('#customerSection').show();

                loadCustomerInfo(leadId);
                loadCustomerProducts(leadId);
            }

            // Assign-by-product page
            if ($('#productAssignForm').length) {
                $('#leadId').val(leadId);
                $('#searchResults').hide().html('');
                $('#searchKeyword').val('');
                $('#selectedCustomerName').text($(this).find('strong').parent().text());
                $('#selectedCustomerRef').text('');
                $('#selectedCustomer').show();
            }
        });

        // ── Change Customer (assign-by-customer) ─────────
        $('#btnChangeCustomer').on('click', function () {
            $('#customerSection').hide();
            $('#searchSection').show();
            $('#leadId').val('');
            $('#searchKeyword').val('').focus();
            $('#productsTableWrap').hide();
            $('#noProducts').hide();
            $('#productsBody').html('');
        });

        // ── Clear Customer (assign-by-product) ───────────
        $('#btnClearCustomer').on('click', function () {
            $('#leadId').val('');
            $('#selectedCustomer').hide();
            $('#selectedCustomerName, #selectedCustomerRef').text('');
            $('#searchKeyword').val('').focus();
        });

        // ── Load Customer Info Card ──────────────────────
        function loadCustomerInfo(leadId) {
            INV.post(searchCustomerUrl, { keyword: '', lead_id: leadId }, {
                success: function (res) {
                    var data = (res.data || [])[0];
                    if (!data) return;

                    var html = '<div class="row g-2">' +
                        '<div class="col-6 col-md-3"><div class="cust-ref">Ref No</div><div class="cust-name">' + escHtml(data.ref_no || '-') + '</div></div>' +
                        '<div class="col-6 col-md-3"><div class="cust-ref">Name</div><div class="cust-name">' + escHtml(data.first_name + ' ' + data.last_name) + '</div></div>' +
                        '<div class="col-6 col-md-3"><div class="cust-ref">Contact</div><div class="cust-name">' + escHtml(data.phone_no || '-') + '</div></div>' +
                        '<div class="col-6 col-md-3"><div class="cust-ref">Status</div><div class="cust-name">' + escHtml(data.status || '-') + '</div></div>' +
                        '<div class="col-12"><div class="cust-ref">Address</div><div class="cust-detail">' + escHtml(data.address || '-') + '</div></div>' +
                        '</div>';

                    $('#customerInfoCard').html(html);
                }
            });
        }

        // ── Load Customer Products ───────────────────────
        function loadCustomerProducts(leadId) {
            $('#productsSpinner').show();
            $('#productsTableWrap, #noProducts').hide();
            $('#productsBody').html('');

            INV.post(customerProductsUrl + '/' + leadId, {}, {
                success: function (res) {
                    $('#productsSpinner').hide();
                    var items = res.data || [];

                    if (!items.length) {
                        $('#noProducts').show();
                        return;
                    }

                    var html = '';
                    items.forEach(function (p, idx) {
                        var n = idx + 1;
                        var availBadge = p.available_qty > 0
                            ? '<span class="inv-badge inv-badge-instock">' + p.available_qty + '</span>'
                            : '<span class="inv-badge inv-badge-outofstock">0</span>';

                        var rowClass = p.balance_qty <= 0 ? ' class="table-success"' : '';

                        html += '<tr' + rowClass + '>' +
                            '<td data-label="Product">' + escHtml(p.product_name || '') + '</td>' +
                            '<td data-label="Brand">' + escHtml(p.brand || '') + '</td>' +
                            '<td data-label="Size">' + escHtml(p.size || '') + '</td>' +
                            '<td data-label="Model">' + escHtml(p.model || '') + '</td>' +
                            '<td data-label="Sold Qty" class="text-end">' + p.sold_qty + '</td>' +
                            '<td data-label="Assigned" class="text-end">' + p.assigned_qty + '</td>' +
                            '<td data-label="Balance" class="text-end fw-bold">' + p.balance_qty + '</td>' +
                            '<td data-label="Available" class="text-end">' + availBadge + '</td>' +
                            '<td data-label="Assign Qty">' +
                            '<input type="hidden" name="product_id_' + n + '" value="' + p.product_id + '">' +
                            '<input type="hidden" name="brand_id_' + n + '" value="' + p.brand_id + '">' +
                            '<input type="hidden" name="size_id_' + n + '" value="' + p.size_id + '">' +
                            '<input type="hidden" name="model_id_' + n + '" value="' + p.model_id + '">';

                        if (p.balance_qty > 0) {
                            var maxQty = Math.min(p.balance_qty, p.available_qty);
                            html += '<input type="number" name="qty_' + n + '" class="form-control form-control-sm inv-input inp-assign-qty" ' +
                                'min="0" max="' + maxQty + '" value="' + (maxQty > 0 ? maxQty : 0) + '">';
                        } else {
                            html += '<span class="text-success"><i class="fa fa-check"></i></span>';
                        }

                        html += '</td></tr>';
                        rowCounter = n;
                    });

                    $('#productsBody').html(html);
                    $('#productsTableWrap').show();
                },
                error: function () {
                    $('#productsSpinner').hide();
                    INV.toast('Failed to load customer products.', 'error');
                }
            });
        }

        // ── Pre-loaded Customer (when lead_id is provided) ──
        if (typeof preloadedCustomer !== 'undefined' && preloadedCustomer) {
            $('#searchSection').hide();
            $('#customerSection').show();

            var c = preloadedCustomer;
            var html = '<div class="row g-2">' +
                '<div class="col-6 col-md-3"><div class="cust-ref">Ref No</div><div class="cust-name">' + escHtml(c.ref_no || '-') + '</div></div>' +
                '<div class="col-6 col-md-3"><div class="cust-ref">Name</div><div class="cust-name">' + escHtml((c.first_name || '') + ' ' + (c.last_name || '')) + '</div></div>' +
                '<div class="col-6 col-md-3"><div class="cust-ref">Contact</div><div class="cust-name">' + escHtml(c.phone_no || '-') + '</div></div>' +
                '<div class="col-6 col-md-3"><div class="cust-ref">Status</div><div class="cust-name">' + escHtml(c.status || '-') + '</div></div>' +
                '<div class="col-12"><div class="cust-ref">Address</div><div class="cust-detail">' + escHtml(c.address || '-') + '</div></div>' +
                '</div>';
            $('#customerInfoCard').html(html);
        }

        if (typeof preloadedProducts !== 'undefined' && preloadedProducts && preloadedProducts.length) {
            var leadId = $('#leadId').val();
            if (leadId) {
                loadCustomerProducts(leadId);
            }
        }

        // ── Build Product Options HTML ───────────────────
        function buildProductOptions() {
            var html = '<option value="">--- Select ---</option>';
            (typeof products !== 'undefined' ? products : []).forEach(function (p) {
                html += '<option value="' + p.id + '">' + escHtml(p.name) + '</option>';
            });
            return html;
        }

        // ── Add Product Row (assign-by-customer & edit page) ─
        function addProductRow(targetBody) {
            rowCounter++;
            var n = rowCounter;

            var html = '<tr class="inv-product-row" id="addRow_' + n + '">' +
                '<td data-label="#">' + n + '</td>' +
                '<td data-label="Product"><select name="add_product_id_' + n + '" class="form-select form-select-sm inv-input sel-product" data-row="' + n + '">' + buildProductOptions() + '</select></td>' +
                '<td data-label="Brand"><select name="add_brand_id_' + n + '" class="form-select form-select-sm inv-input sel-brand" data-row="' + n + '" disabled><option value="">-</option></select></td>' +
                '<td data-label="Size"><select name="add_size_id_' + n + '" class="form-select form-select-sm inv-input sel-size" data-row="' + n + '" disabled><option value="">-</option></select></td>' +
                '<td data-label="Model"><select name="add_model_id_' + n + '" class="form-select form-select-sm inv-input sel-model" data-row="' + n + '" disabled><option value="">-</option></select></td>' +
                '<td data-label="Available" class="text-end"><span class="avail-badge" data-row="' + n + '">-</span></td>' +
                '<td data-label="Qty"><input type="number" name="add_qty_' + n + '" class="form-control form-control-sm inv-input" min="1" value="1"></td>' +
                '<td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" data-row="' + n + '"><i class="fa fa-times"></i></button></td>' +
                '</tr>';

            $(targetBody).append(html);
        }

        // Add row buttons
        $('#btnAddProductRow').on('click', function () {
            addProductRow('#addProductBody');
        });

        $('#btnAddRow').on('click', function () {
            addProductRow('#addRowBody');
        });

        // Remove row
        $(document).on('click', '.btn-remove-row', function () {
            var rowNum = $(this).data('row');
            $('#addRow_' + rowNum).remove();
        });

        // ── Cascading Dropdowns for Dynamic Rows ─────────
        $(document).on('change', '.sel-product', function () {
            var row = $(this).data('row');
            var $tr = $('#addRow_' + row);
            var $brand = $tr.find('.sel-brand');
            var $size  = $tr.find('.sel-size');
            var $model = $tr.find('.sel-model');

            $size.html('<option value="">-</option>').prop('disabled', true);
            $model.html('<option value="">-</option>').prop('disabled', true);
            $tr.find('.avail-badge').text('-');

            INV.loadBrands($(this).val(), $brand, function () {
                $brand.prop('disabled', false);
            });
        });

        $(document).on('change', '.sel-brand', function () {
            var row = $(this).data('row');
            var $tr = $('#addRow_' + row);
            var $size  = $tr.find('.sel-size');
            var $model = $tr.find('.sel-model');
            var pid = $tr.find('.sel-product').val();

            $model.html('<option value="">-</option>').prop('disabled', true);
            $tr.find('.avail-badge').text('-');

            INV.loadSizes(pid, $(this).val(), $size, function () {
                $size.prop('disabled', false);
            });
        });

        $(document).on('change', '.sel-size', function () {
            var row = $(this).data('row');
            var $tr = $('#addRow_' + row);
            var $model = $tr.find('.sel-model');
            var pid = $tr.find('.sel-product').val();
            var bid = $tr.find('.sel-brand').val();

            $tr.find('.avail-badge').text('-');

            INV.loadModels(pid, bid, $(this).val(), $model, function () {
                $model.prop('disabled', false);
            });
        });

        $(document).on('change', '.sel-model', function () {
            var row = $(this).data('row');
            var $tr = $('#addRow_' + row);
            var pid = $tr.find('.sel-product').val();
            var bid = $tr.find('.sel-brand').val();
            var sid = $tr.find('.sel-size').val();
            var mid = $(this).val();

            if (pid && bid && sid && mid) {
                INV.checkAvailability(pid, bid, sid, mid, function (avail) {
                    var badge = avail > 0
                        ? '<span class="inv-badge inv-badge-instock">' + avail + '</span>'
                        : '<span class="inv-badge inv-badge-outofstock">0</span>';
                    $tr.find('.avail-badge').html(badge);
                });
            }
        });

        // ── Cascading for Assign-by-Product Page ─────────
        $('#product_id').on('change', function () {
            INV.loadBrands($(this).val(), $('#brand_id'), function () {
                $('#brand_id').prop('disabled', false);
            });
            $('#size_id, #model_id').html('<option value="">-</option>').prop('disabled', true);
            $('#availabilityInfo').hide();
        });

        $('#brand_id').on('change', function () {
            INV.loadSizes($('#product_id').val(), $(this).val(), $('#size_id'), function () {
                $('#size_id').prop('disabled', false);
            });
            $('#model_id').html('<option value="">-</option>').prop('disabled', true);
            $('#availabilityInfo').hide();
        });

        $('#size_id').on('change', function () {
            INV.loadModels($('#product_id').val(), $('#brand_id').val(), $(this).val(), $('#model_id'), function () {
                $('#model_id').prop('disabled', false);
            });
            $('#availabilityInfo').hide();
        });

        $('#model_id').on('change', function () {
            var pid = $('#product_id').val();
            var bid = $('#brand_id').val();
            var sid = $('#size_id').val();
            var mid = $(this).val();

            if (pid && bid && sid && mid) {
                INV.checkAvailability(pid, bid, sid, mid, function (avail) {
                    var $badge = $('#availableQtyBadge');
                    $badge.text(avail)
                        .removeClass('inv-badge-instock inv-badge-outofstock')
                        .addClass(avail > 0 ? 'inv-badge-instock' : 'inv-badge-outofstock');
                    $('#availabilityInfo').show();
                    $('#qtyHint').text('Max available: ' + avail);
                });
            }
        });

        // ── Assign Form Submit (assign-by-customer) ──────
        $('#assignForm').on('submit', function (e) {
            e.preventDefault();

            var leadId = $('#leadId').val();
            if (!leadId) {
                INV.toast('Please select a customer first.', 'warning');
                return;
            }

            // Validate at least one quantity > 0
            var hasQty = false;
            $(this).find('.inp-assign-qty, [name^="add_qty_"]').each(function () {
                if (parseInt($(this).val()) > 0) {
                    hasQty = true;
                }
            });

            if (!hasQty) {
                INV.toast('Enter at least one quantity to assign.', 'warning');
                return;
            }

            var $btn = $('#btnSubmitAssignment');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);

            INV.postForm(saveAssignmentUrl, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg, 'success');
                        setTimeout(function () {
                            window.location.href = allocatedUrl;
                        }, 1000);
                    } else {
                        INV.toast(res.msg, 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });

        // ── Product Assign Form Submit (assign-by-product) ──
        $('#productAssignForm').on('submit', function (e) {
            e.preventDefault();

            var leadId = $('#leadId').val();
            var pid    = $('#product_id').val();
            var bid    = $('#brand_id').val();
            var sid    = $('#size_id').val();
            var mid    = $('#model_id').val();
            var qty    = $('#quantity').val();

            if (!pid || !bid || !sid || !mid) {
                INV.toast('Please select a complete product (Product, Brand, Size, Model).', 'warning');
                return;
            }

            if (!leadId) {
                INV.toast('Please select a customer.', 'warning');
                return;
            }

            if (!qty || parseInt(qty) < 1) {
                INV.toast('Please enter a valid quantity.', 'warning');
                return;
            }

            var $btn = $('#btnSubmit');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);

            INV.postForm(saveUrl, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg, 'success');
                        setTimeout(function () {
                            window.location.href = allocatedUrl;
                        }, 1000);
                    } else {
                        INV.toast(res.msg, 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });

        // ── Add Assignment Form Submit (edit page) ───────
        $('#addAssignmentForm').on('submit', function (e) {
            e.preventDefault();

            // Validate at least one row with qty > 0
            var hasQty = false;
            $(this).find('[name^="add_qty_"]').each(function () {
                if (parseInt($(this).val()) > 0) {
                    hasQty = true;
                }
            });

            if (!hasQty) {
                INV.toast('Add at least one product row with a quantity.', 'warning');
                return;
            }

            var $btn = $('#btnSaveNew');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);

            INV.postForm(saveAssignmentUrl, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg, 'success');
                        setTimeout(function () {
                            location.reload();
                        }, 1000);
                    } else {
                        INV.toast(res.msg, 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });

        // ── Delete Single Assignment (edit page) ─────────
        $(document).on('click', '.btn-delete-assignment', function () {
            var id   = $(this).data('id');
            var $row = $(this).closest('tr');

            INV.confirm('Delete this assignment?', function () {
                INV.post(deleteAssignmentUrl + '/' + id + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            $row.fadeOut(300, function () { $(this).remove(); });
                            INV.toast(res.msg, 'success');
                        } else {
                            INV.toast(res.msg, 'error');
                        }
                    }
                });
            });
        });
    });
})();
