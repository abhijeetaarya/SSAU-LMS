/**
 * Inventory - Return Stock JS
 * Form validation, qty enforcement, flatpickr/timepicker init, submission
 */
(function () {
    'use strict';

    $(document).ready(function () {

        // ── Init Date / Time Pickers ────────────────────────
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#receivedDate', {
                dateFormat: 'Y-m-d',
                defaultDate: 'today'
            });
        }

        if ($.fn.timepicker) {
            $('#receivedTime').timepicker({
                timeFormat: 'HH:mm',
                interval: 15,
                defaultTime: new Date().toLocaleTimeString('en-US', {
                    hour12: false,
                    hour: '2-digit',
                    minute: '2-digit'
                }),
                dynamic: true,
                dropdown: true,
                scrollbar: true
            });
        }

        // ── Return Qty Validation ───────────────────────────
        $(document).on('input', '.return-qty-input', function () {
            var max = parseInt($(this).data('max')) || 0;
            var val = parseInt($(this).val()) || 0;

            if (val > max) {
                $(this).val(max);
                INV.toast('Maximum returnable quantity is ' + max, 'warning');
            }
            if (val < 0) {
                $(this).val(0);
            }
        });

        // ── Form Submit ─────────────────────────────────────
        $('#returnForm').on('submit', function (e) {
            e.preventDefault();

            // Validate at least one qty > 0
            var hasQty = false;
            $('.return-qty-input').each(function () {
                if (parseInt($(this).val()) > 0) {
                    hasQty = true;
                    return false; // break
                }
            });

            if (!hasQty) {
                INV.toast('Enter at least one return quantity.', 'warning');
                return;
            }

            // Validate received_by
            var receivedBy = $.trim($('#receivedBy').val());
            if (!receivedBy) {
                INV.toast('Received By name is required.', 'warning');
                $('#receivedBy').focus();
                return;
            }

            var $btn = $('#btnSubmitReturn');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);

            INV.postForm(saveReturnUrl, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Stock returned successfully.', 'success');
                        setTimeout(function () {
                            window.location.href = allocatedUrl;
                        }, 1000);
                    } else {
                        INV.toast(res.msg || 'Failed to return stock.', 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });
    });
})();
