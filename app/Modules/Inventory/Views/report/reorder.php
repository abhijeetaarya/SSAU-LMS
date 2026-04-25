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
                    <h5><i class="fa fa-cart-shopping me-1"></i> Reorder Report</h5>
                    <small class="text-muted">Products below reorder level requiring restocking</small>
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

            <!-- DataTable -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table id="reorderTable" class="table table-xs table-striped table-bordered inv-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end">Available Stock</th>
                                    <th class="text-end">Reorder Level</th>
                                    <th class="text-end">Deficit</th>
                                    <th class="text-end">Suggested Order Qty</th>
                                    <th class="text-center">Severity</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reportData)): ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <?php
                                        $available = (int)($row['available'] ?? 0);
                                        $reorder   = (int)($row['reorder_level'] ?? 0);
                                        $deficit   = max(0, $reorder - $available);
                                        $suggested = (int)($row['suggested_qty'] ?? $deficit);

                                        // Severity: critical if stock is 0 or <= 25% of reorder, warning if below reorder
                                        $severity = '';
                                        $sevClass = '';
                                        if ($available <= 0) {
                                            $severity = 'Critical';
                                            $sevClass = 'inv-severity-critical';
                                        } elseif ($available <= ($reorder * 0.25)) {
                                            $severity = 'Critical';
                                            $sevClass = 'inv-severity-critical';
                                        } elseif ($available < $reorder) {
                                            $severity = 'Warning';
                                            $sevClass = 'inv-severity-warning';
                                        } else {
                                            $severity = 'OK';
                                            $sevClass = '';
                                        }
                                    ?>
                                    <tr class="<?php echo $sevClass; ?>">
                                        <td><?php echo esc($row['product_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['brand_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['size_name'] ?? '-'); ?></td>
                                        <td><?php echo esc($row['model_name'] ?? '-'); ?></td>
                                        <td class="text-end fw-semibold <?php echo ($available <= 0) ? 'text-danger' : ''; ?>"><?php echo $available; ?></td>
                                        <td class="text-end"><?php echo $reorder; ?></td>
                                        <td class="text-end text-danger fw-semibold"><?php echo $deficit > 0 ? $deficit : '-'; ?></td>
                                        <td class="text-end fw-semibold"><?php echo $suggested > 0 ? $suggested : '-'; ?></td>
                                        <td class="text-center">
                                            <?php if ($severity === 'Critical'): ?>
                                            <span class="inv-badge inv-badge-unpaid"><i class="fa fa-exclamation-triangle me-1"></i>Critical</span>
                                            <?php elseif ($severity === 'Warning'): ?>
                                            <span class="inv-badge inv-badge-partial"><i class="fa fa-exclamation-circle me-1"></i>Warning</span>
                                            <?php else: ?>
                                            <span class="inv-badge inv-badge-paid">OK</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">No products below reorder level. All stock levels are sufficient.</td></tr>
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

    if ($('#reorderTable tbody tr').length > 1 || ($('#reorderTable tbody tr').length === 1 && !$('#reorderTable tbody tr td[colspan]').length)) {
        $('#reorderTable').DataTable({
            pageLength: 25,
            order: [[6, 'desc']],
            language: { emptyTable: 'No products below reorder level.' }
        });
    }

    $('#btnExport').on('click', function () {
        var params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = "<?php echo site_url('inventory/report/reorder'); ?>?" + params.toString();
    });

})();
</script>

<?php echo $this->endSection();?>
