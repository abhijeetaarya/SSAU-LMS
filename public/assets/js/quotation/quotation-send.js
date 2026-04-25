/**
 * Quotation Module - Send Form JS
 * Channel toggle, character counter, placeholder insertion, email preview, submit
 */
(function () {
    'use strict';

    // ── Document Ready ──────────────────────────────────────
    $(document).ready(function () {

        // ── Channel Toggle ──────────────────────────────────
        $('input[name="channel"]').on('change', function () {
            var channel = $(this).val();

            if (channel === 'email') {
                $('#emailSection').slideDown(200);
                $('#smsSection').slideUp(200);
            } else if (channel === 'sms') {
                $('#emailSection').slideUp(200);
                $('#smsSection').slideDown(200);
            } else if (channel === 'both') {
                $('#emailSection').slideDown(200);
                $('#smsSection').slideDown(200);
            }
        });

        // Trigger initial state
        $('input[name="channel"]:checked').trigger('change');

        // ── SMS Character Counter ───────────────────────────
        $('#smsBody').on('input', function () {
            var len    = $(this).val().length;
            var parts  = Math.ceil(len / 160) || 1;
            var maxLen = parts * 160;
            $('#smsCharCount').text(len + '/' + maxLen + ' chars (' + parts + ' SMS)');

            if (len > 320) {
                $('#smsCharCount').addClass('text-danger').removeClass('text-muted');
            } else {
                $('#smsCharCount').removeClass('text-danger').addClass('text-muted');
            }
        });

        // ── Placeholder Insertion ───────────────────────────
        $(document).on('click', '.btn-insert-placeholder', function () {
            var placeholder = $(this).data('placeholder');
            var target      = $(this).data('target') || 'emailBody';
            var $field      = $('#' + target);

            if (!$field.length || !placeholder) return;

            var cursorPos = $field[0].selectionStart || $field.val().length;
            var textBefore = $field.val().substring(0, cursorPos);
            var textAfter  = $field.val().substring(cursorPos);

            $field.val(textBefore + placeholder + textAfter);

            // Move cursor after inserted placeholder
            var newPos = cursorPos + placeholder.length;
            $field[0].setSelectionRange(newPos, newPos);
            $field.trigger('input').focus();
        });

        // ── Email Preview Toggle ────────────────────────────
        $('#btnTogglePreview').on('click', function () {
            var $preview = $('#emailPreview');

            if ($preview.is(':visible')) {
                $preview.slideUp(200);
                $(this).text('Show Preview');
                return;
            }

            // Build preview with placeholder replacement
            var body = $('#emailBody').val() || '';
            var quotationData = window.quotationData || {};

            body = body.replace(/\{customer_name\}/g,  escHtml(quotationData.customer_name  || ''));
            body = body.replace(/\{quotation_no\}/g,   escHtml(quotationData.quotation_no   || ''));
            body = body.replace(/\{quotation_link\}/g, escHtml(quotationData.quotation_link  || ''));
            body = body.replace(/\{total_amount\}/g,   escHtml(quotationData.total_amount    || ''));
            body = body.replace(/\{expiry_date\}/g,    escHtml(quotationData.expiry_date     || ''));

            // Convert newlines to <br> for display
            var previewHtml = body.replace(/\n/g, '<br>');
            $preview.html(previewHtml).slideDown(200);
            $(this).text('Hide Preview');
        });

        // ── Form Submit ─────────────────────────────────────
        $('#sendForm').on('submit', function (e) {
            e.preventDefault();
            INV.clearErrors();

            var $btn = $('#btnSend');
            INV.btnLoading($btn, true);

            var formData    = new FormData(this);
            var quotationId = $('#quotation_id').val();

            INV.postForm(base_url + 'quotation/' + quotationId + '/send', formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg, 'success');
                        setTimeout(function () {
                            window.location.href = base_url + 'quotation/' + quotationId + '/view';
                        }, 1000);
                    } else {
                        INV.toast(res.msg, 'error');
                        if (res.errors) INV.showErrors(res.errors);
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });
    });

})();
