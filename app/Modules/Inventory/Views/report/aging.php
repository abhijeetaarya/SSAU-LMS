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
                    <h5><i class="fa fa-hourglass-half me-1"></i> Aging Report</h5>
                    <small class="text-muted">Stock aging and slow-moving inventory analysis</small>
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
                <form id="agingFilterForm">
                    <div class="row g-2 align-items-end">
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
                            <label class="inv-lbl">Age Threshold (days)</label>
                            <input type="number" name="filter_threshold" id="filterThreshold" class="form-control form-control-sm inv-input"
                                   placeholder="e.g. 90" min="1" value="<?php echo esc($filters['threshold'] ?? ''); ?>" />
                        </div>
                        <div class="col-6 col-md-2 col-lg-1">
                            <button type="button" id="btnApplyFilter" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fa fa-filter me-1"></i> Apply
                            </button>
                        </div>
                        <div class="col-6 col-md-2 col-lg-1">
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
                        <table id="agingTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th>Warehouse</th>
                                    <th class="text-end">Qty</th>
                                    <th>Received Date</th>
                                    <th class="text-end">Days in Stock</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reportData)): ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <?php
                                        $days = (int)($row['days_in_stock'] ?? 0);
                                        if ($days >= 180) { $ageClass = 'inv-severity-critical'; $ageLabel = 'Critical'; $ageBadge = 'unpaid'; }
                                        elseif ($days >= 90) { $ageClass = 'inv-severity-warning'; $ageLabel = 'Slow Moving'; $ageBadge = 'partial'; }
                                        elseif ($days >= 60) { $ageClass = ''; $ageLabel = 'Aging'; $ageBadge = 'warning'; }
                                        else { $ageClass = ''; $ageLabel = 'Normal'; $ageBadge = 'paid'; }
                                    ?>
                                    <tr class="<?php echo $ageClass; ?>">
                                        <td><?php echo esc($row['product_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['brand_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['size_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['model_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['warehouse_name'] ?? '-'); ?></td>
                                        <td class="text-end"><?php echo esc($row['quantity'] ?? 0); ?></td>
                                        <td><?php echo esc($row['received_date'] ?? '-'); ?></td>
                                        <td class="text-end fw-semibold"><?php echo $days; ?></td>
                                        <td class="text-center">
                                            <span class="inv-badge inv-badge-<?php echo $ageBadge; ?>"><?php echo $ageLabel; ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">No aging data found. Apply filters to generate the report.</td></tr>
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

    if ($('#agingTable tbody tr').length > 1 || ($('#agingTable tbody tr').length === 1 && !$('#agingTable tbody tr td[colspan]').length)) {
        $('#agingTable').DataTable({
            pageLength: 25,
            order: [[7, 'desc']],
            language: { emptyTable: 'No data available.' }
        });
    }

    $('#btnApplyFilter').on('click', function () {
        var params = new URLSearchParams();
        if ($('#filterWarehouse').val()) params.append('warehouse', $('#filterWarehouse').val());
        if ($('#filterThreshold').val()) params.append('threshold', $('#filterThreshold').val());
        window.location.href = "<?php echo site_url('inventory/report/aging'); ?>?" + params.toString();
    });

    $('#btnResetFilter').on('click', function () {
        window.location.href = "<?php echo site_url('inventory/report/aging'); ?>";
    });

    $('#btnExport').on('click', function () {
        var params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = "<?php echo site_url('inventory/report/aging'); ?>?" + params.toString();
    });

})();
</script>

<?php echo $this->endSection();?>
