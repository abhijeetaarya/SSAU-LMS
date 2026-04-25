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
                    <h5><i class="fa fa-rotate-left me-1"></i> Return Analysis</h5>
                    <small class="text-muted">Return trends, reasons, and condition analysis</small>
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
                <form id="returnFilterForm">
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

            <!-- Summary Cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1">Total Returns</div>
                            <h4 class="mb-0"><?php echo esc($summary['total_returns'] ?? '--'); ?></h4>
                        </div>
                    </div>
                </div>
                <?php
                    $reasons = $summary['by_reason'] ?? [];
                    $reasonColors = ['defective' => 'danger', 'damaged' => 'warning', 'wrong_item' => 'info', 'customer_request' => 'secondary', 'other' => 'dark'];
                ?>
                <?php foreach ($reasons as $reason => $count): ?>
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body p-3 text-center">
                            <div class="text-muted small mb-1"><?php echo esc(ucfirst(str_replace('_', ' ', $reason))); ?></div>
                            <h4 class="mb-0 text-<?php echo $reasonColors[$reason] ?? 'secondary'; ?>"><?php echo esc($count); ?></h4>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="returnTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Customer</th>
                                    <th class="text-end">Qty</th>
                                    <th>Reason</th>
                                    <th>Condition</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reportData)): ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo esc($row['return_date'] ?? $row['created_at'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['product_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['customer_name'] ?? '-'); ?></td>
                                        <td class="text-end"><?php echo esc($row['quantity'] ?? 0); ?></td>
                                        <td>
                                            <?php
                                                $r = $row['reason'] ?? '-';
                                                $rc = $reasonColors[$r] ?? 'secondary';
                                            ?>
                                            <span class="inv-badge inv-badge-<?php echo $rc; ?>"><?php echo esc(ucfirst(str_replace('_', ' ', $r))); ?></span>
                                        </td>
                                        <td>
                                            <?php
                                                $cond = $row['condition'] ?? '-';
                                                $condMap = ['good' => 'paid', 'damaged' => 'unpaid', 'defective' => 'unpaid', 'repairable' => 'partial'];
                                                $condCls = $condMap[$cond] ?? 'secondary';
                                            ?>
                                            <span class="inv-badge inv-badge-<?php echo $condCls; ?>"><?php echo esc(ucfirst($cond)); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                                $st = $row['status'] ?? '-';
                                                $stMap = ['pending' => 'partial', 'approved' => 'paid', 'rejected' => 'unpaid', 'restocked' => 'info'];
                                                $stCls = $stMap[$st] ?? 'secondary';
                                            ?>
                                            <span class="inv-badge inv-badge-<?php echo $stCls; ?>"><?php echo esc(ucfirst($st)); ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No return data found. Apply filters to generate the report.</td></tr>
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

    if ($('#returnTable tbody tr').length > 1 || ($('#returnTable tbody tr').length === 1 && !$('#returnTable tbody tr td[colspan]').length)) {
        $('#returnTable').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            language: { emptyTable: 'No data available.' }
        });
    }

    $('#btnApplyFilter').on('click', function () {
        var params = new URLSearchParams();
        if ($('#filterDateFrom').val()) params.append('date_from', $('#filterDateFrom').val());
        if ($('#filterDateTo').val()) params.append('date_to', $('#filterDateTo').val());
        window.location.href = "<?php echo site_url('inventory/report/return-analysis'); ?>?" + params.toString();
    });

    $('#btnResetFilter').on('click', function () {
        window.location.href = "<?php echo site_url('inventory/report/return-analysis'); ?>";
    });

    $('#btnExport').on('click', function () {
        var params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = "<?php echo site_url('inventory/report/return-analysis'); ?>?" + params.toString();
    });

})();
</script>

<?php echo $this->endSection();?>
