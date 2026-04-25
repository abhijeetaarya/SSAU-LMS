/**
 * Quotation Module - Dashboard JS
 * Pipeline stats, quotation listing DataTable, status actions
 */
(function () {
    'use strict';

    var quotationDt = null;

    // ── Status Badge Helper ─────────────────────────────────
    function statusBadge(status) {
        var colorMap = {
            'Draft':    'secondary',
            'Sent':     'primary',
            'Viewed':   'info',
            'Approved': 'success',
            'Rejected': 'danger',
            'Expired':  'warning'
        };
        var color = colorMap[status] || 'secondary';
        return '<span class="badge bg-label-' + color + '">' + escHtml(status || 'Unknown') + '</span>';
    }

    // ── Animated Counter ────────────────────────────────────
    function animateCount($el, target) {
        var start = parseInt($el.text().replace(/[^0-9]/g, '')) || 0;
        var end = parseInt(target) || 0;
        if (start === end) { $el.text(end); return; }

        var duration = 600;
        var stepTime = 20;
        var steps = Math.ceil(duration / stepTime);
        var increment = (end - start) / steps;
        var current = start;
        var step = 0;

        var timer = setInterval(function () {
            step++;
            current += increment;
            if (step >= steps) {
                clearInterval(timer);
                current = end;
            }
            $el.text(Math.round(current));
        }, stepTime);
    }

    // ── Load Pipeline Stats ─────────────────────────────────
    function loadPipelineStats() {
        $.getJSON(base_url + 'quotation/pipeline-stats', function (res) {
            INV.updateCsrf(res);
            if (res.error !== 'No') return;
            var d = res.data || {};

            animateCount($('#statDraft'),    d.draft    || 0);
            animateCount($('#statSent'),     d.sent     || 0);
            animateCount($('#statViewed'),   d.viewed   || 0);
            animateCount($('#statApproved'), d.approved || 0);
            animateCount($('#statRejected'), d.rejected || 0);
            animateCount($('#statExpired'),  d.expired  || 0);

            if (d.total_value !== undefined) {
                $('#statTotalValue').text(INV.formatCurrency(d.total_value));
            }
            if (d.conversion_rate !== undefined) {
                $('#statConversionRate').text(parseFloat(d.conversion_rate).toFixed(1) + '%');
            }
        });
    }

    // ── Action Buttons Renderer ─────────────────────────────
    function renderActions(data) {
        var id     = data.id;
        var status = data.status;
        var html   = '<div class="d-flex gap-1 flex-nowrap">';

        // View - always
        html += '<a href="' + base_url + 'quotation/' + id + '/view" class="btn btn-icon btn-text-info btn-sm" title="View"><i class="ri ri-eye-line"></i></a>';

        switch (status) {
            case 'Draft':
                html += '<a href="' + base_url + 'quotation/' + id + '/edit" class="btn btn-icon btn-text-primary btn-sm" title="Edit"><i class="ri ri-pencil-line"></i></a>';
                html += '<a href="' + base_url + 'quotation/' + id + '/send" class="btn btn-icon btn-text-success btn-sm" title="Send"><i class="ri ri-send-plane-line"></i></a>';
                html += '<button class="btn btn-icon btn-text-danger btn-sm btn-delete-quot" data-id="' + id + '" title="Delete"><i class="ri ri-delete-bin-line"></i></button>';
                break;

            case 'Sent':
            case 'Viewed':
                html += '<a href="' + base_url + 'quotation/' + id + '/send" class="btn btn-icon btn-text-success btn-sm" title="Resend"><i class="ri ri-send-plane-line"></i></a>';
                html += '<a href="' + base_url + 'quotation/' + id + '/pdf" class="btn btn-icon btn-text-warning btn-sm" title="Download PDF" target="_blank"><i class="ri ri-file-pdf-2-line"></i></a>';
                break;

            case 'Approved':
                html += '<a href="' + base_url + 'quotation/' + id + '/pdf" class="btn btn-icon btn-text-warning btn-sm" title="Download PDF" target="_blank"><i class="ri ri-file-pdf-2-line"></i></a>';
                html += '<button class="btn btn-icon btn-text-info btn-sm btn-requote" data-id="' + id + '" title="Re-Quote"><i class="ri ri-refresh-line"></i></button>';
                html += '<button class="btn btn-icon btn-text-secondary btn-sm btn-duplicate-quot" data-id="' + id + '" title="Duplicate"><i class="ri ri-file-copy-line"></i></button>';
                break;

            case 'Rejected':
                html += '<button class="btn btn-icon btn-text-primary btn-sm btn-requote" data-id="' + id + '" title="Re-Quote"><i class="ri ri-refresh-line"></i></button>';
                html += '<button class="btn btn-icon btn-text-secondary btn-sm btn-duplicate-quot" data-id="' + id + '" title="Duplicate"><i class="ri ri-file-copy-line"></i></button>';
                break;

            case 'Expired':
                html += '<button class="btn btn-icon btn-text-secondary btn-sm btn-duplicate-quot" data-id="' + id + '" title="Duplicate"><i class="ri ri-file-copy-line"></i></button>';
                break;
        }

        html += '</div>';
        return html;
    }

    // ── Quotation DataTable ─────────────────────────────────
    function initQuotationTable() {
        quotationDt = AppDataTable.init('#tblQuotations', {
            ajax: {
                url: base_url + 'quotation/list',
                type: 'POST',
                data: function (d) {
                    d[csrfName] = csrfHash;
                    d.status    = $('#filterStatus').val();
                    d.date_from = $('#filterDateFrom').val();
                    d.date_to   = $('#filterDateTo').val();
                    return d;
                }
            },
            columns: [
                { data: null, orderable: false, searchable: false, className: 'text-center', width: '35px' },
                { data: null, orderable: false, searchable: false, width: '140px', render: function (data) { return renderActions(data); } },
                { data: 'ref_no',           render: function (d) { return '<span class="fw-semibold">' + escHtml(d || '') + '</span>'; } },
                { data: 'customer_name' },
                { data: 'quotation_no',     render: function (d) { return '<span class="fw-semibold">' + escHtml(d || '') + '</span>'; } },
                { data: 'version',          className: 'text-center' },
                { data: 'system_size_kw',   className: 'text-end', render: function (d) { return d ? parseFloat(d).toFixed(2) + ' kW' : '-'; } },
                { data: 'total_amount',     className: 'text-end', render: function (d) { return INV.formatCurrency(d); } },
                { data: 'status',           render: function (d) { return statusBadge(d); } },
                { data: 'sent_at',          render: function (d) { return d || '-'; } },
                { data: 'created_by_name' },
                { data: 'created_at' }
            ],
            order: [[11, 'desc']],
            drawCallback: function (settings) {
                var json = settings.json;
                INV.updateCsrf(json);
            }
        });

        // ── Filter Handlers ─────────────────────────────────
        $('#filterStatus').on('change', function () {
            quotationDt.ajax.reload();
        });

        // Date filters
        flatpickr('#filterDateFrom', {
            dateFormat: 'Y-m-d',
            onChange: function () { quotationDt.ajax.reload(); }
        });
        flatpickr('#filterDateTo', {
            dateFormat: 'Y-m-d',
            onChange: function () { quotationDt.ajax.reload(); }
        });

        // ── Delete Quotation ────────────────────────────────
        $('#tblQuotations').on('click', '.btn-delete-quot', function () {
            var id = $(this).data('id');
            INV.confirm('Are you sure you want to delete this quotation?', function () {
                INV.post(base_url + 'quotation/' + id + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg, 'success');
                            quotationDt.ajax.reload(null, false);
                            loadPipelineStats();
                        } else {
                            INV.toast(res.msg, 'error');
                        }
                    }
                });
            });
        });

        // ── Duplicate Quotation ─────────────────────────────
        $('#tblQuotations').on('click', '.btn-duplicate-quot', function () {
            var id = $(this).data('id');
            INV.confirm('Duplicate this quotation?', function () {
                INV.post(base_url + 'quotation/' + id + '/duplicate', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg, 'success');
                            window.location.href = base_url + 'quotation/' + res.new_id + '/edit';
                        } else {
                            INV.toast(res.msg, 'error');
                        }
                    }
                });
            });
        });

        // ── Re-Quote ────────────────────────────────────────
        $('#tblQuotations').on('click', '.btn-requote', function () {
            var id = $(this).data('id');
            INV.confirm('Create a new version of this quotation?', function () {
                INV.post(base_url + 'quotation/' + id + '/requote', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg, 'success');
                            window.location.href = base_url + 'quotation/' + res.new_id + '/edit';
                        } else {
                            INV.toast(res.msg, 'error');
                        }
                    }
                });
            });
        });
    }

    // ── Document Ready ──────────────────────────────────────
    $(document).ready(function () {
        loadPipelineStats();
        initQuotationTable();
    });

})();
