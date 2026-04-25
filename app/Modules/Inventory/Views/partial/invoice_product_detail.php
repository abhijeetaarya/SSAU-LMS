<?php
    $products = $pData ?? [];
?>

<div class="p-3" style="background:#f8fafc; border-radius:8px">
    <h6 class="mb-2" style="font-size:.82rem; font-weight:700">
        <i class="fas fa-cubes me-1 text-primary"></i>Invoice Product Detail
    </h6>

    <?php if (empty($products)): ?>
    <p class="text-muted mb-0" style="font-size:.82rem">No products found for this invoice.</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0 inv-table" style="font-size:.8rem">
            <thead>
                <tr>
                    <th style="width:30px" class="text-center">#</th>
                    <th>Product</th>
                    <th>Brand</th>
                    <th>Size</th>
                    <th>Model</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Unit Price</th>
                    <th class="text-end">Total</th>
                    <th class="text-center">Assigned</th>
                    <th class="text-center">Returned</th>
                    <th class="text-center">Remaining</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $idx => $p): ?>
                <?php
                    $qty       = (int) ($p['quantity'] ?? 0);
                    $assigned  = (int) ($p['total_assigned'] ?? 0);
                    $returned  = (int) ($p['total_returned'] ?? 0);
                    $remaining = (int) ($p['remaining'] ?? max(0, $qty - ($assigned - $returned)));
                    $unitPrice = (float) ($p['unit_price'] ?? 0);
                    $lineTotal = (float) ($p['price'] ?? 0);

                    $status   = ($remaining <= 0) ? 'Completed' : 'In progress';
                    $badgeCls = ($remaining <= 0) ? 'inv-badge-completed' : 'inv-badge-inprogress';
                    $rowBg    = ($remaining <= 0) ? 'background:rgba(16,185,129,.04)' : '';
                ?>
                <tr style="<?php echo $rowBg; ?>">
                    <td class="text-center"><?php echo $idx + 1; ?></td>
                    <td><?php echo esc($p['product_name'] ?? '-'); ?></td>
                    <td><?php echo esc($p['brand'] ?? '-'); ?></td>
                    <td><?php echo esc($p['size'] ?? '-'); ?></td>
                    <td><?php echo esc($p['model'] ?? '-'); ?></td>
                    <td class="text-end fw-semibold"><?php echo number_format($qty); ?></td>
                    <td class="text-end"><?php echo '$' . number_format($unitPrice, 2); ?></td>
                    <td class="text-end fw-semibold"><?php echo '$' . number_format($lineTotal, 2); ?></td>
                    <td class="text-center"><?php echo number_format($assigned); ?></td>
                    <td class="text-center"><?php echo number_format($returned); ?></td>
                    <td class="text-center fw-semibold <?php echo $remaining > 0 ? 'text-warning' : 'text-success'; ?>"><?php echo number_format($remaining); ?></td>
                    <td class="text-center">
                        <span class="inv-badge <?php echo $badgeCls; ?>"><?php echo $status; ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
