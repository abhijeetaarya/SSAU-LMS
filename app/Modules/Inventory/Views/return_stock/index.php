<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-rotate-left me-2 text-warning"></i><?php echo esc($title ?? 'Return Stock'); ?></h5>
            <small class="text-muted">View and manage stock returns from customers</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="btn btn-sm btn-outline-info">
                <i class="fas fa-share-from-square me-1"></i>Allocated Stock
            </a>
            <a href="<?php echo site_url('inventory'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Info Card -->
    <div class="alert alert-info d-flex align-items-start mb-3" role="alert">
        <i class="fas fa-circle-info me-2 mt-1"></i>
        <div>
            <strong>How returns work:</strong> Returns are initiated from the
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="alert-link">Allocated Stock</a> page.
            Find the customer's allocation and use the <i class="fas fa-right-left"></i> <strong>Return</strong>
            action button to process a stock return. All processed returns are listed below.
        </div>
    </div>

    <!-- Returns DataTable -->
    <div class="card shadow-sm rounded-3">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-2">
            <h6 class="mb-0 fw-semibold"><i class="fas fa-table me-2 text-warning"></i>Stock Returns</h6>
            <span class="badge bg-label-warning" id="badgeCount">--</span>
        </div>
        <div class="card-body pt-2">
            <div class="table-responsive text-nowrap">
                <table id="returnTable" class="table table-sm table-hover inv-table align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width:35px">#</th>
                            <th>Ref No</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th class="text-end">Qty</th>
                            <th>Reason</th>
                            <th>Condition</th>
                            <th>Received By</th>
                            <th>Date</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    function escHtml(str) {
        if (!str) return '';
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    $(document).ready(function () {
        var dt = $('#returnTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "<?php echo site_url('inventory/return/list'); ?>",
                type: 'POST',
                data: function (d) {
                    Object.assign(d, INV.csrfData());
                },
                dataSrc: function (json) {
                    INV.updateCsrf(json);
                    $('#badgeCount').text((json.recordsFiltered || 0) + ' return' + ((json.recordsFiltered || 0) !== 1 ? 's' : ''));
                    return json.data || [];
                }
            },
            columns: [
                {
                    data: null, orderable: false, searchable: false,
                    className: 'text-center', width: '35px',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'ref_no',
                    render: function (d) {
                        return '<span class="fw-semibold text-primary">' + escHtml(d || '-') + '</span>';
                    }
                },
                { data: 'customer_name', defaultContent: '-' },
                { data: 'product_desc', defaultContent: '-' },
                { data: 'quantity', className: 'text-end fw-semibold', render: function(d) { return INV.formatNumber(d); } },
                {
                    data: 'return_reason', defaultContent: '-',
                    render: function(d) {
                        var labels = {
                            'wrong_product': 'Wrong Product',
                            'excess': 'Excess Stock',
                            'damaged': 'Damaged',
                            'defective': 'Defective',
                            'customer_cancelled': 'Customer Cancelled',
                            'other': 'Other'
                        };
                        return escHtml(labels[d] || d || '-');
                    }
                },
                {
                    data: 'condition', className: 'text-center',
                    render: function(d) {
                        if (d === 'good') return '<span class="badge bg-label-success">Good</span>';
                        if (d === 'damaged') return '<span class="badge bg-label-warning">Damaged</span>';
                        if (d === 'defective') return '<span class="badge bg-label-danger">Defective</span>';
                        return escHtml(d || '-');
                    }
                },
                { data: 'received_by', defaultContent: '-' },
                { data: 'received_date', defaultContent: '-' },
                {
                    data: 'status', className: 'text-center',
                    render: function (d) {
                        if (d === 'completed' || d === 'approved') return '<span class="inv-badge inv-badge-completed">Approved</span>';
                        if (d === 'pending') return '<span class="inv-badge inv-badge-inprogress">Pending</span>';
                        if (d === 'rejected') return '<span class="inv-badge inv-badge-unpaid">Rejected</span>';
                        return '<span class="inv-badge">' + escHtml(d || '-') + '</span>';
                    }
                }
            ],
            order: [[8, 'desc']],
            pageLength: 25,
            responsive: true,
            language: {
                emptyTable: 'No stock returns recorded yet.',
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...'
            }
        });
    });
})();
</script>

<?php echo $this->endSection();?>
