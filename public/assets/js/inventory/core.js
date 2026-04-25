/**
 * Inventory Module - Core JS
 * Shared utilities: CSRF injection, AJAX helpers, toasts, currency formatting
 */
(function () {
    'use strict';

    // ── CSRF Setup ───────────────────────────────────────
    window.INV = window.INV || {};

    INV.csrfData = function () {
        return {
            [csrfName]: csrfHash
        };
    };

    INV.updateCsrf = function (data) {
        if (data && data.csrf_token_name && data.csrf_token_value) {
            csrfName = data.csrf_token_name;
            csrfHash = data.csrf_token_value;
            $('meta[name="csrf-token-name"]').attr('content', csrfName);
            $('meta[name="csrf-token-value"]').attr('content', csrfHash);
        }
    };

    // ── AJAX POST Helper ─────────────────────────────────
    INV.post = function (url, data, options) {
        data = data || {};
        Object.assign(data, INV.csrfData());

        var defaults = {
            url: url,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                INV.updateCsrf(res);
                if (options && options.success) options.success(res);
            },
            error: function (xhr) {
                if (options && options.error) {
                    options.error(xhr);
                } else {
                    INV.toast('Request failed. Please try again.', 'error');
                }
            },
            complete: function () {
                if (options && options.complete) options.complete();
            }
        };

        return $.ajax(defaults);
    };

    // ── FormData POST Helper ─────────────────────────────
    INV.postForm = function (url, formData, options) {
        formData.append(csrfName, csrfHash);

        return $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                INV.updateCsrf(res);
                if (options && options.success) options.success(res);
            },
            error: function (xhr) {
                if (options && options.error) {
                    options.error(xhr);
                } else {
                    INV.toast('Request failed.', 'error');
                }
            },
            complete: function () {
                if (options && options.complete) options.complete();
            }
        });
    };

    // ── Toast Notifications ──────────────────────────────
    INV.toast = function (message, type) {
        type = type || 'info';
        var bgClass = {
            success: 'bg-success',
            error: 'bg-danger',
            warning: 'bg-warning',
            info: 'bg-info'
        }[type] || 'bg-info';

        var toastHtml = '<div class="toast align-items-center text-white ' + bgClass + ' border-0" role="alert">' +
            '<div class="d-flex"><div class="toast-body">' + message + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
            '</div></div>';

        var $container = $('#inv-toast-container');
        if (!$container.length) {
            $container = $('<div id="inv-toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index:9999"></div>');
            $('body').append($container);
        }

        var $toast = $(toastHtml);
        $container.append($toast);
        var toast = new bootstrap.Toast($toast[0], { delay: 4000 });
        toast.show();

        $toast[0].addEventListener('hidden.bs.toast', function () {
            $toast.remove();
        });
    };

    // ── Confirm Dialog ───────────────────────────────────
    INV.confirm = function (message, onConfirm, title) {
        $.confirm({
            title: title || 'Confirm',
            content: message,
            type: 'blue',
            theme: 'modern',
            animation: 'scale',
            buttons: {
                confirm: {
                    text: 'Yes',
                    btnClass: 'btn-primary',
                    action: onConfirm
                },
                cancel: {
                    text: 'Cancel'
                }
            }
        });
    };

    // ── Currency Formatter ───────────────────────────────
    INV.formatCurrency = function (value) {
        var num = parseFloat(value) || 0;
        return new Intl.NumberFormat('en-AU', {
            style: 'currency',
            currency: 'AUD',
            minimumFractionDigits: 2
        }).format(num);
    };

    INV.formatNumber = function (value) {
        var num = parseInt(value) || 0;
        return new Intl.NumberFormat('en-AU').format(num);
    };

    // ── Button Loading State ─────────────────────────────
    INV.btnLoading = function ($btn, loading) {
        if (loading) {
            $btn.data('original-text', $btn.html());
            $btn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-1"></span>Loading...'
            );
        } else {
            $btn.prop('disabled', false).html($btn.data('original-text'));
        }
    };

    // ── Clear Validation Errors ──────────────────────────
    INV.clearErrors = function () {
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    };

    INV.showErrors = function (errors) {
        INV.clearErrors();
        if (!errors || typeof errors !== 'object') return;

        $.each(errors, function (field, msg) {
            var $input = $('[name="' + field + '"]');
            if ($input.length) {
                $input.addClass('is-invalid');
                $input.siblings('.invalid-feedback').text(msg);
            }
        });
    };

    // ── Payment Status Badge ─────────────────────────────
    INV.paymentBadge = function (status) {
        var cls = {
            'Paid': 'bg-label-success',
            'Partial paid': 'bg-label-warning',
            'Unpaid': 'bg-label-danger'
        }[status] || 'bg-label-secondary';

        return '<span class="badge ' + cls + '">' + escHtml(status || 'Unknown') + '</span>';
    };

    // ── Product Availability Badge ───────────────────────
    INV.availabilityBadge = function (available, reorder) {
        if (available <= 0) {
            return '<span class="badge bg-label-danger">Out of Stock</span>';
        }
        if (reorder > 0 && available <= reorder) {
            return '<span class="badge bg-label-warning">Low Stock</span>';
        }
        return '<span class="badge bg-label-success">In Stock</span>';
    };

    // ── Cascading Product Dropdowns ──────────────────────
    INV.loadBrands = function (productId, $target, callback) {
        if (!productId) { $target.html('<option value="">Select Brand</option>'); return; }
        INV.post(base_url + 'inventory/product-cascading', { type: 'brands', product_id: productId }, {
            success: function (res) {
                var html = '<option value="">Select Brand</option>';
                (res.data || []).forEach(function (b) {
                    html += '<option value="' + b.id + '">' + escHtml(b.name) + '</option>';
                });
                $target.html(html);
                if (callback) callback(res.data);
            }
        });
    };

    INV.loadSizes = function (productId, brandId, $target, callback) {
        if (!brandId) { $target.html('<option value="">Select Size</option>'); return; }
        INV.post(base_url + 'inventory/product-cascading', { type: 'sizes', product_id: productId, brand_id: brandId }, {
            success: function (res) {
                var html = '<option value="">Select Size</option>';
                (res.data || []).forEach(function (s) {
                    html += '<option value="' + s.id + '">' + escHtml(s.name) + '</option>';
                });
                $target.html(html);
                if (callback) callback(res.data);
            }
        });
    };

    INV.loadModels = function (productId, brandId, sizeId, $target, callback) {
        if (!sizeId) { $target.html('<option value="">Select Model</option>'); return; }
        INV.post(base_url + 'inventory/product-cascading', { type: 'models', product_id: productId, brand_id: brandId, size_id: sizeId }, {
            success: function (res) {
                var html = '<option value="">Select Model</option>';
                (res.data || []).forEach(function (m) {
                    html += '<option value="' + m.id + '">' + escHtml(m.name) + '</option>';
                });
                $target.html(html);
                if (callback) callback(res.data);
            }
        });
    };

    // ── Check Available Quantity ──────────────────────────
    INV.checkAvailability = function (pid, bid, sid, mid, callback) {
        INV.post(base_url + 'inventory/available-quantity', {
            product_id: pid, brand_id: bid, size_id: sid, model_id: mid
        }, {
            success: function (res) {
                callback(parseInt(res.available) || 0);
            }
        });
    };

})();
