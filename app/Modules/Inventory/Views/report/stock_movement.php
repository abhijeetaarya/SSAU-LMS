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
                    <h5><i class="fa fa-arrows-spin me-1"></i> Stock Movement Report</h5>
                    <small class="text-muted">Track all stock ledger transactions</small>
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
                <form id="movementFilterForm">
                    <div class="row g-2 align-items-end">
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
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Product</label>
                            <select name="filter_product" id="filterProduct" class="form-select form-select-sm inv-input">
                                <option value="">All Products</option>
                                <?php foreach ($products ?? [] as $p): ?>
                                <option value="<?php echo esc($p['id']); ?>" <?php echo (($filters['product'] ?? '') == $p['id']) ? 'selected' : ''; ?>><?php echo esc($p['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Warehouse</label>
                            <select name="filter_warehouse" id="filterWarehouse" class="form-select form-select-sm inv-input">
                                <option value="">All Warehouses</option>
                                <?php foreach ($warehouses ?? [] as $w): ?>
                                <option value="<?php echo esc($w['id']); ?>" <?php echo (($filters['warehouse'] ?? '') == $w['id']) ? 'selected' : ''; ?>><?php echo esc($w['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Transaction Type</label>
                            <select name="filter_type" id="filterType" class="form-select form-select-sm inv-input">
                                <option value="">All Types</option>
                                <option value="purchase" <?php echo (($filters['type'] ?? '') === 'purchase') ? 'selected' : ''; ?>>Purchase</option>
                                <option value="allocation" <?php echo (($filters['type'] ?? '') === 'allocation') ? 'selected' : ''; ?>>Allocation</option>
                                <option value="return" <?php echo (($filters['type'] ?? '') === 'return') ? 'selected' : ''; ?>>Return</option>
                                <option value="adjustment" <?php echo (($filters['type'] ?? '') === 'adjustment') ? 'selected' : ''; ?>>Adjustment</option>
                                <option value="transfer" <?php echo (($filters['type'] ?? '') === 'transfer') ? 'selected' : ''; ?>>Transfer</option>
                            </select>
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

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="movementTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Warehouse</th>
                                    <th>Type</th>
                                    <th class="text-end">In</th>
                                    <th class="text-end">Out</th>
                                    <th class="text-end">Balance</th>
                                    <th>Reference</th>
                                    <th>User</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reportData)): ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo esc($row['created_at'] ?? $row['date'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['product_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['warehouse_name'] ?? '-'); ?></td>
                                        <td>
                                            <?php
                                                $typeColors = ['purchase' => 'success', 'allocation' => 'info', 'return' => 'warning', 'adjustment' => 'secondary', 'transfer' => 'primary'];
                                                $t = $row['type'] ?? '-';
                                                $tc = $typeColors[$t] ?? 'secondary';
                                            ?>
                                            <span class="inv-badge inv-badge-<?php echo $tc; ?>"><?php echo esc(ucfirst($t)); ?></span>
                                        </td>
                                        <td class="text-end text-success"><?php echo ($row['qty_in'] ?? 0) > 0 ? '+' . esc($row['qty_in']) : '-'; ?></td>
                                        <td class="text-end text-danger"><?php echo ($row['qty_out'] ?? 0) > 0 ? '-' . esc($row['qty_out']) : '-'; ?></td>
                                        <td class="text-end fw-semibold"><?php echo esc($row['balance'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['reference'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['user_name'] ?? '-'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">No movement data found. Apply filters to generate the report.</td></tr>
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

    if ($('#movementTable tbody tr').length > 1 || ($('#movementTable tbody tr').length === 1 && !$('#movementTable tbody tr td[colspan]').length)) {
        $('#movementTable').DataTable({
            pageLength: 50,
            order: [[0, 'desc']],
            language: { emptyTable: 'No data available.' }
        });
    }

    $('#btnApplyFilter').on('click', function () {
        var params = new URLSearchParams();
        if ($('#filterDateFrom').val()) params.append('date_from', $('#filterDateFrom').val());
        if ($('#filterDateTo').val()) params.append('date_to', $('#filterDateTo').val());
        if ($('#filterProduct').val()) params.append('product', $('#filterProduct').val());
        if ($('#filterWarehouse').val()) params.append('warehouse', $('#filterWarehouse').val());
        if ($('#filterType').val()) params.append('type', $('#filterType').val());
        window.location.href = "<?php echo site_url('inventory/report/stock-movement'); ?>?" + params.toString();
    });

    $('#btnResetFilter').on('click', function () {
        window.location.href = "<?php echo site_url('inventory/report/stock-movement'); ?>";
    });

    $('#btnExport').on('click', function () {
        var params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = "<?php echo site_url('inventory/report/stock-movement'); ?>?" + params.toString();
    });

})();
</script>

<?php echo $this->endSection();?>
