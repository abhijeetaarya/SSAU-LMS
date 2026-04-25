/**
 * Inventory - Audit Log JS
 * DataTable with filters, metadata expand modal
 */
(function () {
    'use strict';

    function escHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    $(document).ready(function () {
        if (!$('#auditTable').length) return;

        // ── Init Date Pickers ───────────────────────────────
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#filterDateFrom', { dateFormat: 'Y-m-d' });
            flatpickr('#filterDateTo',   { dateFormat: 'Y-m-d' });
        }

        // ── Init DataTable ──────────────────────────────────
        var dt = AppDataTable.init('#auditTable', {
            stateSave: false,
            ajax: {
                url: auditListUrl,
                type: 'POST',
                data: function (d) {
                    d[csrfName]    = csrfHash;
                    d.entity_type  = $('#filterEntityType').val();
                    d.date_from    = $('#filterDateFrom').val();
                    d.date_to      = $('#filterDateTo').val();
                    d.user_id      = $('#filterUser').val();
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
                    data: 'action',
                    render: function (data) {
                        var cls = 'bg-label-secondary';
                        if (data && data.indexOf('create') >= 0)   cls = 'bg-label-success';
                        else if (data && data.indexOf('delete') >= 0) cls = 'bg-label-danger';
                        else if (data && data.indexOf('update') >= 0) cls = 'bg-label-info';
                        else if (data && data.indexOf('assign') >= 0) cls = 'bg-label-primary';
                        else if (data && data.indexOf('return') >= 0) cls = 'bg-label-warning';
                        else if (data && data.indexOf('generate') >= 0) cls = 'bg-label-info';
                        else if (data && data.indexOf('payment') >= 0) cls = 'bg-label-success';
                        return '<span class="badge ' + cls + '">' + escHtml(data || '-') + '</span>';
                    }
                },
                {
                    data: 'entity_type',
                    render: function (data) {
                        var map = {
                            'invoice':        '<span class="inv-badge inv-badge-paid">Invoice</span>',
                            'stock_assigned': '<span class="inv-badge inv-badge-inprogress">Assigned</span>',
                            'stock_return':   '<span class="inv-badge inv-badge-partial">Return</span>',
                            'packingslip':    '<span class="inv-badge inv-badge-completed">Packing Slip</span>'
                        };
                        return map[data] || '<span class="inv-badge">' + escHtml((data || '').replace(/_/g, ' ')) + '</span>';
                    }
                },
                { data: 'entity_id', className: 'text-center' },
                {
                    data: 'lead_id',
                    className: 'text-center',
                    render: function (data) { return data ? data : '-'; }
                },
                {
                    data: 'quantity',
                    className: 'text-end',
                    render: function (data) { return data !== null && data !== '' ? data : '-'; }
                },
                { data: 'performed_by_name', render: function (data) { return escHtml(data || '-'); } },
                { data: 'performed_at' },
                {
                    data: 'metadata',
                    orderable: false,
                    searchable: false,
                    render: function (data) {
                        if (!data || data === '{}' || data === 'null') return '-';

                        var raw = typeof data === 'object' ? JSON.stringify(data) : data;
                        var preview = raw.length > 40 ? raw.substring(0, 40) + '...' : raw;

                        return '<button class="btn btn-xs btn-outline-secondary btn-view-meta" '
                            + 'data-meta="' + escHtml(raw) + '" title="View details">'
                            + '<i class="fa fa-code me-1"></i>' + escHtml(preview)
                            + '</button>';
                    }
                }
            ],
            order: [[7, 'desc']],
            drawCallback: function (settings) {
                INV.updateCsrf(settings.json);
            }
        });

        // ── Filter Handlers ─────────────────────────────────
        $('#btnApplyFilters').on('click', function () {
            dt.ajax.reload(null, true);
        });

        $('#filterEntityType, #filterDateFrom, #filterDateTo, #filterUser').on('change', function () {
            dt.ajax.reload(null, true);
        });

        // ── Metadata Expand Modal ───────────────────────────
        $(document).on('click', '.btn-view-meta', function () {
            var raw = $(this).attr('data-meta');
            var formatted;

            try {
                var obj = JSON.parse(raw);
                formatted = JSON.stringify(obj, null, 2);
            } catch (e) {
                formatted = raw;
            }

            $('#metadataContent').text(formatted);
            var modal = new bootstrap.Modal(document.getElementById('metadataModal'));
            modal.show();
        });
    });
})();
