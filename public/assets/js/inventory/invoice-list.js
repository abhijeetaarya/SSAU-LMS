/**
 * Inventory - Invoice List JS
 * DataTable, filters, child-row detail, delete
 */
(function () {
    'use strict';

    var dt = null;

    $(document).ready(function () {
        initInvoiceDataTable();
        initFilterHandlers();
        initChildRowExpand();
        initDeleteInvoice();
        initPaymentOffcanvas();
    });

    // ── DataTable ───────────────────────────────────
    function initInvoiceDataTable() {
        dt = AppDataTable.init('#invoiceTable', {
            stateSave: false,
            ajax: {
                url: base_url + 'inventory/invoice/list',
                type: 'POST',
                data: function (d) {
                    d[csrfName] = csrfHash;
                    d.supplier_id      = $('#filterSupplier').val();
                    d.payment_status   = $('#filterPaymentStatus').val();
                    return d;
                }
            },
            columns: [
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    width: '40px',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    width: '120px',
                    render: function (data) {
                        var html = '<div class="inv-action-group">';

                        if (canEdit) {
                            html += '<a href="' + base_url + 'inventory/invoice/' + escHtml(data.id) + '/edit" '
                                  + 'class="btn btn-outline-primary btn-xs" title="Edit">'
                                  + '<i class="fa fa-pencil"></i></a>';
                        }

                        if (canPayment) {
                            html += '<button type="button" class="btn btn-outline-success btn-xs btn-open-payment" '
                                  + 'data-id="' + escHtml(data.id) + '" title="Payment">'
                                  + '<i class="fa fa-money"></i></button>';
                        }

                        html += '<button type="button" class="btn btn-outline-info btn-xs btn-view-detail" '
                              + 'data-id="' + escHtml(data.id) + '" title="Detail">'
                              + '<i class="fa fa-eye"></i></button>';

                        if (canDelete) {
                            html += '<button type="button" class="btn btn-outline-danger btn-xs btn-delete-invoice" '
                                  + 'data-id="' + escHtml(data.id) + '" title="Delete">'
                                  + '<i class="fa fa-trash"></i></button>';
                        }

                        html += '</div>';
                        return html;
                    }
                },
                { data: 'supplier_name' },
                { data: 'invoice_no' },
                { data: 'invoice_date' },
                { data: 'stock_in_date' },
                {
                    data: 'total_amount',
                    className: 'text-end',
                    render: function (data) {
                        return INV.formatCurrency(data);
                    }
                },
                {
                    data: 'paid_amount',
                    className: 'text-end',
                    render: function (data) {
                        return INV.formatCurrency(data);
                    }
                },
                {
                    data: 'payment_status',
                    render: function (data) {
                        return INV.paymentBadge(data);
                    }
                },
                { data: 'added_by_name' },
                { data: 'added_on' }
            ],
            order: [[4, 'desc']],
            drawCallback: function (settings) {
                INV.updateCsrf(settings.json);
                updateSummaryStrip(settings.json);
            }
        });
    }

    // ── Summary Strip ───────────────────────────────
    function updateSummaryStrip(json) {
        if (!json || !json.summary) return;
        var s = json.summary;
        $('#sumTotalInvoices').text(INV.formatNumber(s.total_invoices));
        $('#sumTotalAmount').text(INV.formatCurrency(s.total_amount));
        $('#sumTotalPaid').text(INV.formatCurrency(s.total_paid));
        $('#sumBalance').text(INV.formatCurrency(s.total_balance));
    }

    // ── Filter Handlers ─────────────────────────────
    function initFilterHandlers() {
        $('#filterSupplier, #filterPaymentStatus').on('change', function () {
            if (dt) dt.ajax.reload(null, false);
        });

        $('#btnApplyFilter').on('click', function () {
            if (dt) dt.ajax.reload(null, false);
        });

        $('#btnResetFilter').on('click', function () {
            $('#filterSupplier').val('');
            $('#filterPaymentStatus').val('');
            if (dt) dt.ajax.reload(null, false);
        });
    }

    // ── Child Row Expand ────────────────────────────
    function initChildRowExpand() {
        $(document).on('click', '.btn-view-detail', function () {
            var $btn = $(this);
            var invoiceId = $btn.data('id');
            var $tr = $btn.closest('tr');
            var row = dt.row($tr);

            if (row.child.isShown()) {
                row.child.hide();
                $tr.removeClass('shown');
                return;
            }

            // Show loading
            row.child('<div class="text-center py-3"><span class="spinner-border spinner-border-sm me-1"></span> Loading...</div>').show();
            $tr.addClass('shown');

            $.ajax({
                url: base_url + 'inventory/invoice/' + invoiceId + '/detail',
                type: 'GET',
                dataType: 'html',
                success: function (html) {
                    row.child(html).show();
                },
                error: function () {
                    row.child('<div class="text-center text-danger py-3">Failed to load detail.</div>').show();
                }
            });
        });
    }

    // ── Delete Invoice ──────────────────────────────
    function initDeleteInvoice() {
        $(document).on('click', '.btn-delete-invoice', function () {
            var invoiceId = $(this).data('id');

            INV.confirm('Are you sure you want to delete this invoice? This cannot be undone.', function () {
                INV.post(base_url + 'inventory/invoice/' + invoiceId + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg || 'Invoice deleted.', 'success');
                            if (dt) dt.ajax.reload(null, false);
                        } else {
                            INV.toast(res.msg || 'Failed to delete invoice.', 'error');
                        }
                    }
                });
            }, 'Delete Invoice');
        });
    }

    // ── Payment Offcanvas ────────────────────────────
    function initPaymentOffcanvas() {
        $(document).on('click', '.btn-open-payment', function () {
            var invoiceId = $(this).data('id');
            openPaymentOffcanvas(invoiceId);
        });
    }

})();

/**
 * Open the invoice payment offcanvas panel.
 * Global so the inline delete handler in payment_offcanvas.php can re-open it.
 */
function openPaymentOffcanvas(id) {
    AppOffcanvas.open({
        title: 'Invoice Payment',
        url: base_url + 'inventory/invoice/' + id + '/payment',
        size: '75%',
        submitText: 'Add Payment',
        onSuccess: function (res) {
            if (res.error === 'No') {
                INV.toast(res.msg || 'Payment added.', 'success');
                AppOffcanvas.closeSilently();
                setTimeout(function () { openPaymentOffcanvas(id); }, 300);
                // Reload invoice DataTable if present
                var dtInst = $('#invoiceTable').DataTable();
                if (dtInst) dtInst.ajax.reload(null, false);
            } else {
                if (res.errors) {
                    var $form = $('#offcanvas_form');
                    $form.find('.is-invalid').removeClass('is-invalid');
                    $.each(res.errors, function (field, msg) {
                        $form.find('[name="' + field + '"]').addClass('is-invalid');
                        $form.find('.invalid-feedback[data-field="' + field + '"]').text(msg);
                    });
                }
                if (res.msg) INV.toast(res.msg, 'error');
                return false;
            }
        }
    });
}
