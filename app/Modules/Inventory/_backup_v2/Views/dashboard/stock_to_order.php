<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5><?= esc($title) ?></h5>
            <small class="text-muted"><?= esc($sub_title ?? 'Stock to Order') ?></small>
        </div>
        <div>
            <a href="<?= site_url('inventory') ?>" class="btn btn-sm btn-outline-secondary">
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
            <span class="inv-badge inv-badge-unpaid">Critical (Shortfall &gt; 50%)</span>
            <span class="inv-badge inv-badge-partial">Warning (Shortfall &gt; 25%)</span>
            <span class="inv-badge inv-badge-low">Low (Below Reorder)</span>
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
                            <th>#</th>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Size</th>
                            <th>Model</th>
                            <th class="text-end">Available</th>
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

                            $pct = $reorderLevel > 0 ? ($shortfall / $reorderLevel) * 100 : 0;
                            if ($pct > 50) {
                                $severityClass = 'inv-severity-critical';
                                $severityBadge = '<span class="inv-badge inv-badge-unpaid">Critical</span>';
                            } elseif ($pct > 25) {
                                $severityClass = 'inv-severity-warning';
                                $severityBadge = '<span class="inv-badge inv-badge-partial">Warning</span>';
                            } else {
                                $severityClass = 'inv-severity-low';
                                $severityBadge = '<span class="inv-badge inv-badge-low">Low</span>';
                            }
                        ?>
                        <tr class="<?= $severityClass ?>">
                            <td data-label="#"><?= $n++ ?></td>
                            <td data-label="Product"><?= esc($item['product_name'] ?? '-') ?></td>
                            <td data-label="Brand"><?= esc($item['brand_name'] ?? '-') ?></td>
                            <td data-label="Size"><?= esc($item['size_name'] ?? '-') ?></td>
                            <td data-label="Model"><?= esc($item['model_name'] ?? '-') ?></td>
                            <td data-label="Available" class="text-end fw-semibold"><?= $available ?></td>
                            <td data-label="Reorder Level" class="text-end"><?= $reorderLevel ?></td>
                            <td data-label="Shortfall" class="text-end fw-bold"><?= $shortfall ?></td>
                            <td data-label="Severity"><?= $severityBadge ?></td>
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
                <p class="text-muted mb-0">No products are currently below their reorder threshold.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="<?= base_url('public/assets/js/inventory/core.js') ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/dashboard.js') ?>"></script>

<?php echo $this->endSection();?>
