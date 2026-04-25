<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-boxes-stacked me-1"></i> Stock Summary Report</h5>
                    <small class="text-muted">Current inventory levels and valuation</small>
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
                <form id="summaryFilterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Warehouse</label>
                            <select name="filter_warehouse" id="filterWarehouse" class="form-select form-select-sm inv-input">
                                <option value="">All Warehouses</option>
                                <?php foreach ($warehouses ?? [] as $w): ?>
                                <option value="<?php echo esc($w['id']); ?>"><?php echo esc($w['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="inv-lbl">Product Category</label>
                            <select name="filter_category" id="filterCategory" class="form-select form-select-sm inv-input">
                                <option value="">All Categories</option>
                                <?php foreach ($categories ?? [] as $c): ?>
                                <option value="<?php echo esc($c['id']); ?>"><?php echo esc($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-1">
                            <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fa fa-filter me-1"></i> Apply
                            </button>
                        </div>
                        <div class="col-6 col-md-3 col-lg-1">
                            <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="fa fa-times me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Total Products</div>
                            <h4 class="mb-0" id="sumTotalProducts">--</h4>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Total Value</div>
                            <h4 class="mb-0 text-primary" id="sumTotalValue">--</h4>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Low Stock Count</div>
                            <h4 class="mb-0 text-danger" id="sumLowStock">--</h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="stockSummaryTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th>Warehouse</th>
                                    <th class="text-end">Received</th>
                                    <th class="text-end">Assigned</th>
                                    <th class="text-end">Returned</th>
                                    <th class="text-end">Available</th>
                                    <th class="text-end">Unit Cost</th>
                                    <th class="text-end">Total Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reportData)): ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo esc($row['product_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['brand_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['size_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['model_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['warehouse_name'] ?? '-'); ?></td>
                                        <td class="text-end"><?php echo esc($row['received'] ?? 0); ?></td>
                                        <td class="text-end"><?php echo esc($row['assigned'] ?? 0); ?></td>
                                        <td class="text-end"><?php echo esc($row['returned'] ?? 0); ?></td>
                                        <td class="text-end fw-semibold <?php echo (($row['available'] ?? 0) <= 0) ? 'text-danger' : ''; ?>"><?php echo esc($row['available'] ?? 0); ?></td>
                                        <td class="text-end">$<?php echo number_format((float)($row['unit_cost'] ?? 0), 2); ?></td>
                                        <td class="text-end fw-semibold">$<?php echo number_format((float)($row['total_value'] ?? 0), 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="11" class="text-center text-muted py-4">No data available. Apply filters to generate the report.</td></tr>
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
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';

    /* ── Summary Cards ────────────────────── */
    <?php if (!empty($summary)): ?>
    $('#sumTotalProducts').text(<?php echo json_encode($summary['total_products'] ?? '--'); ?>);
    $('#sumTotalValue').text('$' + parseFloat(<?php echo json_encode($summary['total_value'] ?? 0); ?>).toLocaleString('en-AU', {minimumFractionDigits:2}));
    $('#sumLowStock').text(<?php echo json_encode($summary['low_stock'] ?? '--'); ?>);
    <?php endif; ?>

    /* ── Init DataTable (client-side for static data) ── */
    if ($('#stockSummaryTable tbody tr').length > 1 || ($('#stockSummaryTable tbody tr').length === 1 && !$('#stockSummaryTable tbody tr td[colspan]').length)) {
        $('#stockSummaryTable').DataTable({
            pageLength: 25,
            order: [[0, 'asc']],
            language: { emptyTable: 'No data available.' }
        });
    }

    /* ── Filters ──────────────────────────── */
    $('#btnApplyFilter').on('click', function () {
        var params = new URLSearchParams();
        if ($('#filterWarehouse').val()) params.append('warehouse', $('#filterWarehouse').val());
        if ($('#filterCategory').val()) params.append('category', $('#filterCategory').val());
        window.location.href = "<?php echo site_url('inventory/report/stock-summary'); ?>?" + params.toString();
    });

    $('#btnResetFilter').on('click', function () {
        window.location.href = "<?php echo site_url('inventory/report/stock-summary'); ?>";
    });

    /* ── Export ────────────────────────────── */
    $('#btnExport').on('click', function () {
        var params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = "<?php echo site_url('inventory/report/stock-summary'); ?>?" + params.toString();
    });

})();
</script>

<?php echo $this->endSection();?>
