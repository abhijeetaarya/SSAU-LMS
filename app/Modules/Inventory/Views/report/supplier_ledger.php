<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-building me-1"></i> Supplier Ledger</h5>
                    <small class="text-muted">Supplier purchase orders, payments, and outstanding balances</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?php echo site_url('inventory/report'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to Reports
                    </a>
                    <button type="button" id="btnExport" class="btn btn-sm btn-outline-success">
                        <i class="fa fa-file-excel me-1"></i> Export
                    </button>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="inv-filter-card">
                <form id="ledgerFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-3">
                            <label class="inv-lbl">Supplier</label>
                            <select name="filter_supplier" id="filterSupplier" class="form-select form-select-sm inv-input">
                                <option value="">All Suppliers</option>
                                <?php foreach ($suppliers ?? [] as $s): ?>
                                <option value="<?php echo esc($s['id']); ?>" <?php echo (($filters['supplier'] ?? '') == $s['id']) ? 'selected' : ''; ?>><?php echo esc($s['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Date From</label>
                            <input type="text" name="filter_date_from" id="filterDateFrom" class="form-control form-control-sm inv-input js-flatpickr"
                                   placeholder="From date" value="<?php echo esc($filters['date_from'] ?? ''); ?>" />
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Date To</label>
                            <input type="text" name="filter_date_to" id="filterDateTo" class="form-control form-control-sm inv-input js-flatpickr"
                                   placeholder="To date" value="<?php echo esc($filters['date_to'] ?? ''); ?>" />
                        </div>
                        <div class="col-3 col-md-2 col-lg-1">
                            <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fa fa-filter me-1"></i> Apply
                            </button>
                        </div>
                        <div class="col-3 col-md-2 col-lg-1">
                            <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="fa fa-times me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Total Orders</div>
                            <h5 class="mb-0" id="sumOrders"><?php echo esc($summary['total_orders'] ?? '--'); ?></h5>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Total Amount</div>
                            <h5 class="mb-0 text-primary">$<?php echo number_format((float)($summary['total_amount'] ?? 0), 2); ?></h5>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Total Paid</div>
                            <h5 class="mb-0 text-success">$<?php echo number_format((float)($summary['total_paid'] ?? 0), 2); ?></h5>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Balance Due</div>
                            <h5 class="mb-0 text-danger">$<?php echo number_format((float)($summary['balance'] ?? 0), 2); ?></h5>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="ledgerTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Invoice No</th>
                                    <th>Supplier</th>
                                    <th class="text-end">Order Amount</th>
                                    <th class="text-end">Paid Amount</th>
                                    <th class="text-end">Balance</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reportData)): ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo esc($row['invoice_date'] ?? $row['date'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['invoice_no'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['supplier_name'] ?? '-'); ?></td>
                                        <td class="text-end">$<?php echo number_format((float)($row['total_amount'] ?? 0), 2); ?></td>
                                        <td class="text-end text-success">$<?php echo number_format((float)($row['paid_amount'] ?? 0), 2); ?></td>
                                        <td class="text-end fw-semibold <?php echo (($row['balance'] ?? 0) > 0) ? 'text-danger' : ''; ?>">
                                            $<?php echo number_format((float)($row['balance'] ?? 0), 2); ?>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                                $ps = $row['payment_status'] ?? 'Unpaid';
                                                if ($ps === 'Paid') echo '<span class="inv-badge inv-badge-paid">Paid</span>';
                                                elseif ($ps === 'Partial paid') echo '<span class="inv-badge inv-badge-partial">Partial</span>';
                                                else echo '<span class="inv-badge inv-badge-unpaid">Unpaid</span>';
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No ledger data found. Select a supplier or apply filters.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js");?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    flatpickr('.js-flatpickr', { dateFormat: 'Y-m-d', allowInput: true });

    if ($('#ledgerTable tbody tr').length > 1 || ($('#ledgerTable tbody tr').length === 1 && !$('#ledgerTable tbody tr td[colspan]').length)) {
        $('#ledgerTable').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            language: { emptyTable: 'No data available.' }
        });
    }

    $('#btnApplyFilter').on('click', function () {
        var params = new URLSearchParams();
        if ($('#filterSupplier').val()) params.append('supplier', $('#filterSupplier').val());
        if ($('#filterDateFrom').val()) params.append('date_from', $('#filterDateFrom').val());
        if ($('#filterDateTo').val()) params.append('date_to', $('#filterDateTo').val());
        window.location.href = "<?php echo site_url('inventory/report/supplier-ledger'); ?>?" + params.toString();
    });

    $('#btnResetFilter').on('click', function () {
        window.location.href = "<?php echo site_url('inventory/report/supplier-ledger'); ?>";
    });

    $('#btnExport').on('click', function () {
        var params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = "<?php echo site_url('inventory/report/supplier-ledger'); ?>?" + params.toString();
    });

})();
</script>

<?php echo $this->endSection();?>
