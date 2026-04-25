/**
 * Inventory - Stock Release (Allocated) List JS
 * DataTable init for allocated stock and mismatch tables
 */
(function () {
    'use strict';

    $(document).ready(function () {

        // ── Allocated Stock DataTable ────────────────────
        if ($('#allocatedTable').length) {
            var dt = AppDataTable.init('#allocatedTable', {
                stateSave: false,
                ajax: {
                    url: allocatedListUrl,
                    type: 'POST',
                    data: function (d) {
                        d[csrfName]       = csrfHash;
                        d.filter_product  = $('#filter_product').val();
                        d.filter_date_from = $('#filter_date_from').val();
                        d.filter_date_to  = $('#filter_date_to').val();
                        d.filter_keyword  = $('#filter_keyword').val();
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
                                html += '<a href="' + editAssignmentUrl + '/' + data.lead_id + '/edit" class="btn btn-outline-primary btn-xs" title="Edit">' +
                                    '<i class="fa fa-pencil"></i></a>';
                            }

                            if (canReturn) {
                                html += '<a href="' + returnStockUrl + '/' + data.lead_id + '/0" class="btn btn-outline-warning btn-xs" title="Return">' +
                                    '<i class="fa fa-undo"></i></a>';
                            }

                            html += '<a href="' + packingSlipUrl + '/' + data.lead_id + '" class="btn btn-outline-info btn-xs" title="Packing Slip">' +
                                '<i class="fa fa-file-pdf-o"></i></a>';

                            if (canDelete) {
                                html += '<button class="btn btn-outline-danger btn-xs btn-delete-all" data-lead="' + data.lead_id + '" title="Delete All">' +
                                    '<i class="fa fa-trash"></i></button>';
                            }

                            html += '</div>';
                            return html;
                        }
                    },
                    { data: 'ref_no' },
                    { data: 'customer_name' },
                    { data: 'products_sold' },
                    { data: 'products_assigned' },
                    { data: 'last_assigned_date' },
                    { data: 'assigned_by_name' },
                    { data: 'packed_on' },
                    { data: 'packed_by' },
                    { data: 'received_by' }
                ],
                order: [[6, 'desc']],
                createdRow: function (row, data) {
                    if (data.has_mismatch) {
                        $(row).addClass('row-mismatch');
                    }
                },
                drawCallback: function (settings) {
                    INV.updateCsrf(settings.json);
                }
            });

            // Filter: Apply
            $('#btnApplyFilter').on('click', function () {
                dt.ajax.reload(null, true);
            });

            // Filter: Reset
            $('#btnResetFilter').on('click', function () {
                $('#allocatedFilterForm')[0].reset();
                dt.ajax.reload(null, true);
            });

            // Delete all assignments for a customer
            $(document).on('click', '.btn-delete-all', function () {
                var leadId = $(this).data('lead');

                INV.confirm('Delete ALL assignments for this customer?', function () {
                    INV.post(deleteAllUrl + '/' + leadId + '/delete', {}, {
                        success: function (res) {
                            if (res.error === 'No') {
                                INV.toast(res.msg, 'success');
                                dt.ajax.reload(null, false);
                            } else {
                                INV.toast(res.msg, 'error');
                            }
                        }
                    });
                });
            });
        }

        // ── Mismatch DataTable ───────────────────────────
        if ($('#mismatchTable').length) {
            AppDataTable.init('#mismatchTable', {
                stateSave: false,
                ajax: {
                    url: mismatchListUrl,
                    type: 'POST',
                    data: function (d) {
                        d[csrfName] = csrfHash;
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
                        render: function (data) {
                            return '<a href="' + returnStockUrl + '/' + data.id + '/0" class="btn btn-sm btn-outline-warning">' +
                                '<i class="fa fa-undo me-1"></i>Return</a>';
                        }
                    },
                    { data: 'ref_no' },
                    { data: 'customer_name' },
                    { data: 'phone_no' },
                    { data: 'address' }
                ],
                drawCallback: function (settings) {
                    INV.updateCsrf(settings.json);
                }
            });
        }
    });
})();
