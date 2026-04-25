/**
 * Inventory Dashboard JS
 * Summary cards + available stock table (standalone dashboard page)
 */
(function () {
    'use strict';

    // ── Load Summary Cards ───────────────────────────────
    function loadSummaryCards() {
        $.getJSON(base_url + 'inventory/dashboard-summary', function (res) {
            INV.updateCsrf(res);
            if (res.error !== 'No') return;
            var d = res.data;
            $('#cardTotalProducts').text(INV.formatNumber(d.total_products));
            $('#cardAvailableNow').text(INV.formatNumber(d.available_now));
            $('#cardAllocated').text(INV.formatNumber(d.allocated));
            $('#cardNeedReorder').text(INV.formatNumber(d.need_reorder));
            $('#cardStockValue').text(INV.formatCurrency(d.stock_value));
            $('#cardPaymentDue').text(INV.formatCurrency(d.payment_due));
        });
    }

    // ── Available Stock Table ─────────────────────────────
    var availableDt = null;

    function loadAvailableStock() {
        INV.post(base_url + 'inventory/product-wise-availability', {}, {
            success: function (res) {
                if (res.error !== 'No') return;

                var rows = res.data || [];

                if (availableDt) {
                    availableDt.destroy();
                    $('#tblAvailableStock').empty();
                }

                // Clear stale saved state
                try { localStorage.removeItem('DataTables_tblAvailableStock_' + window.location.pathname); } catch(e) {}

                availableDt = $('#tblAvailableStock').DataTable({
                    data: rows,
                    columns: [
                        { data: null, orderable: false, searchable: false, className: 'text-center', width: '35px',
                          render: function (data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; }
                        },
                        { data: 'product', render: function(d) { return escHtml(d || ''); } },
                        { data: 'brand', render: function(d) { return escHtml(d || ''); } },
                        { data: 'size', render: function(d) { return escHtml(d || ''); } },
                        { data: 'model', render: function(d) { return escHtml(d || ''); } },
                        { data: 'total_quantity', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                        { data: 'total_assigned', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                        { data: 'total_installed', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                        { data: 'current_assigned', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                        { data: 'available_quantity', className: 'text-end fw-semibold', render: function(d) { return INV.formatNumber(d); } },
                        { data: 'total_stock', className: 'text-end', render: function(d) { return INV.formatNumber(d); } },
                        { data: 'available_quantity', orderable: false, render: function(d) {
                            var avail = parseInt(d) || 0;
                            if (avail <= 0) return '<span class="badge bg-label-danger">Out of Stock</span>';
                            if (avail <= 5) return '<span class="badge bg-label-warning">Low</span>';
                            return '<span class="badge bg-label-success">In Stock</span>';
                        }}
                    ],
                    order: [[1, 'asc']],
                    pageLength: 50,
                    stateSave: false,
                    responsive: false,
                    autoWidth: false,
                    destroy: true,
                    dom:
                        '<"inv-dt-toolbar"<"inv-dt-toolbar-left"f><"inv-dt-toolbar-right"p>>' +
                        'rt' +
                        '<"inv-dt-toolbar"<"inv-dt-toolbar-left"i><"inv-dt-toolbar-right"p>>',
                    language: {
                        emptyTable: 'No stock data available yet. Add your first invoice to get started.',
                        info: 'Showing _START_-_END_ of _TOTAL_',
                        search: '',
                        searchPlaceholder: 'Search...',
                        paginate: { first: '&laquo;', last: '&raquo;', previous: '&lsaquo;', next: '&rsaquo;' }
                    },
                    initComplete: function () {
                        // Inject compact export dropdown into the top toolbar
                        var exportHtml =
                            '<div class="dropdown d-inline-block">' +
                            '  <button class="inv-dt-export-btn dropdown-toggle" data-bs-toggle="dropdown">' +
                            '    <i class="fas fa-download me-1"></i>Export' +
                            '  </button>' +
                            '  <ul class="dropdown-menu dropdown-menu-end">' +
                            '    <li><a class="dropdown-item inv-dt-export-item" href="#" data-type="excel"><i class="fas fa-file-excel text-success me-2"></i>Excel</a></li>' +
                            '    <li><a class="dropdown-item inv-dt-export-item" href="#" data-type="csv"><i class="fas fa-file-csv text-secondary me-2"></i>CSV</a></li>' +
                            '  </ul>' +
                            '</div>';
                        $(this).closest('.inv-table-wrap').find('.inv-dt-toolbar-left').first().prepend(exportHtml);

                        // Handle export clicks
                        var dtApi = this.api();
                        $(this).closest('.inv-table-wrap').on('click', '.inv-dt-export-item', function (e) {
                            e.preventDefault();
                            var type = $(this).data('type');
                            if (type === 'excel') {
                                $.fn.dataTable.ext.buttons.excelHtml5.action.call(dtApi.button(), e, dtApi, dtApi.button(), { exportOptions: { columns: ':visible' } });
                            } else {
                                $.fn.dataTable.ext.buttons.csvHtml5.action.call(dtApi.button(), e, dtApi, dtApi.button(), { exportOptions: { columns: ':visible' } });
                            }
                        });
                    }
                });
            }
        });
    }

    // ── Init ─────────────────────────────────────────────
    $(document).ready(function () {
        loadSummaryCards();
        loadAvailableStock();
    });

})();
