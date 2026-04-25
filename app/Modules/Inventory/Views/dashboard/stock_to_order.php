<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-cart-shopping me-2"></i><?php echo esc($title ?? 'Stock to Order'); ?></h5>
            <small class="text-muted"><?php echo esc($sub_title ?? 'Products below their reorder threshold'); ?></small>
        </div>
        <div>
            <a href="<?php echo site_url('inventory'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Severity Legend -->
    <div class="inv-filter-card mb-3">
        <div class="d-flex flex-wrap gap-3 align-items-center">
            <span class="text-muted small me-1"><i class="fas fa-info-circle me-1"></i>Products below their reorder threshold are listed here. Severity is based on the shortfall percentage.</span>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <span class="inv-badge inv-badge-unpaid"><i class="fas fa-circle-xmark me-1"></i>Critical (Available = 0)</span>
            <span class="inv-badge inv-badge-partial"><i class="fas fa-exclamation-triangle me-1"></i>Warning (Available &lt; Reorder)</span>
        </div>
    </div>

    <!-- Reorder Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($stockToOrder)): ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered inv-table inv-table-responsive mb-0">
                    <thead>
                        <tr>
                            <th style="width:35px">#</th>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Size</th>
                            <th>Model</th>
                            <th class="text-end">Available Stock</th>
                            <th class="text-end">Reorder Level</th>
                            <th class="text-end">Shortfall</th>
                            <th>Severity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $n = 1; foreach ($stockToOrder as $item): ?>
                        <?php
                            $available    = (int)($item['available'] ?? 0);
                            $reorderLevel = (int)($item['reorder_level'] ?? 0);
                            $shortfall    = $reorderLevel - $available;

                            if ($available === 0) {
                                $severityClass = 'inv-severity-critical';
                                $severityBadge = '<span class="inv-badge inv-badge-unpaid"><i class="fas fa-circle-xmark me-1"></i>Critical</span>';
                            } elseif ($available < $reorderLevel) {
                                $severityClass = 'inv-severity-warning';
                                $severityBadge = '<span class="inv-badge inv-badge-partial"><i class="fas fa-exclamation-triangle me-1"></i>Warning</span>';
                            } else {
                                $severityClass = '';
                                $severityBadge = '<span class="inv-badge inv-badge-paid">OK</span>';
                            }
                        ?>
                        <tr class="<?php echo $severityClass; ?>">
                            <td data-label="#"><?php echo $n++; ?></td>
                            <td data-label="Product"><?php echo esc($item['product_name'] ?? '-'); ?></td>
                            <td data-label="Brand"><?php echo esc($item['brand_name'] ?? '-'); ?></td>
                            <td data-label="Size"><?php echo esc($item['size_name'] ?? '-'); ?></td>
                            <td data-label="Model"><?php echo esc($item['model_name'] ?? '-'); ?></td>
                            <td data-label="Available Stock" class="text-end fw-semibold"><?php echo $available; ?></td>
                            <td data-label="Reorder Level" class="text-end"><?php echo $reorderLevel; ?></td>
                            <td data-label="Shortfall" class="text-end fw-bold"><?php echo $shortfall; ?></td>
                            <td data-label="Severity"><?php echo $severityBadge; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <div class="stat-icon bg-label-success d-inline-flex mb-3" style="width:60px;height:60px;border-radius:16px;font-size:1.5rem;">
                    <i class="fas fa-check"></i>
                </div>
                <h5 class="mb-1">All Stocked Up</h5>
                <p class="text-muted mb-0">All products are adequately stocked. No items are below their reorder threshold.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php echo $phptojs ?? ''; ?>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<?php echo $this->endSection();?>
