<?php
/**
 * Partial view: Invoice product detail for DataTable child row expansion.
 * Rendered by InvoiceController::productDetail()
 *
 * Expected: $products (array of product rows with joined names)
 */
$products = $products ?? [];
?>

<style>
.inv-child-table {
    background: #fafbfc;
    margin: 0;
    width: 100%;
}
.inv-child-table th {
    font-size: .75rem;
    text-transform: uppercase;
    color: #6b7280;
    font-weight: 600;
    padding: .45rem .6rem;
    white-space: nowrap;
    background: #f1f5f9;
    border-bottom: 2px solid #e2e8f0;
}
.inv-child-table td {
    font-size: .84rem;
    padding: .4rem .6rem;
    vertical-align: middle;
}
.inv-child-table .status-badge {
    display: inline-flex;
    align-items: center;
    padding: .2rem .55rem;
    border-radius: 999px;
    font-size: .75rem;
    font-weight: 600;
}
.status-inprogress { background: #fef3c7; color: #92400e; }
.status-completed  { background: #d1fae5; color: #065f46; }
.status-returned   { background: #fecaca; color: #991b1b; }

/* Mobile: stack product detail rows */
@media (max-width: 767.98px) {
    .inv-child-table thead { display: none; }
    .inv-child-table tbody tr {
        display: block;
        border: 1px solid rgba(0,0,0,.08);
        border-radius: 10px;
        padding: .6rem .75rem;
        margin-bottom: .6rem;
        background: #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,.03);
    }
    .inv-child-table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: .25rem 0;
        border: none;
    }
    .inv-child-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        font-size: .78rem;
        color: #6b7280;
        flex: 0 0 45%;
    }
}
</style>

<?php if (empty($products)): ?>
    <div class="text-muted text-center py-3">
        <i class="fa fa-box-open me-1"></i> No product details found.
    </div>
<?php else: ?>
<table class="inv-child-table table table-sm table-bordered mb-0">
    <thead>
        <tr>
            <th>#</th>
            <th>Product</th>
            <th>Brand</th>
            <th>Size</th>
            <th>Model</th>
            <th class="text-center">Qty</th>
            <th class="text-end">Unit Price</th>
            <th class="text-center">GST</th>
            <th class="text-end">Price</th>
            <th class="text-center">Remaining</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $idx => $p): ?>
        <?php
            $statusClass = 'status-inprogress';
            $statusLabel = esc($p['status'] ?? 'In progress');
            if (($p['status'] ?? '') === 'Completed') $statusClass = 'status-completed';
            elseif (($p['status'] ?? '') === 'Returned') $statusClass = 'status-returned';

            $gstLabel = (!empty($p['gst_applied']) && $p['gst_applied'] == 1) ? 'Yes' : 'No';
        ?>
        <tr>
            <td data-label="#"><?= $idx + 1 ?></td>
            <td data-label="Product"><?= esc($p['product_name'] ?? '-') ?></td>
            <td data-label="Brand"><?= esc($p['brand_name'] ?? $p['brand'] ?? '-') ?></td>
            <td data-label="Size"><?= esc($p['size_name'] ?? $p['size'] ?? '-') ?></td>
            <td data-label="Model"><?= esc($p['model_name'] ?? $p['model'] ?? '-') ?></td>
            <td data-label="Qty" class="text-center"><?= (int) ($p['quantity'] ?? 0) ?></td>
            <td data-label="Unit Price" class="text-end">$<?= number_format((float)($p['unit_price'] ?? 0), 2) ?></td>
            <td data-label="GST" class="text-center"><?= $gstLabel ?></td>
            <td data-label="Price" class="text-end fw-semibold">$<?= number_format((float)($p['price'] ?? 0), 2) ?></td>
            <td data-label="Remaining" class="text-center">
                <span class="fw-bold <?= ((int)($p['remaining'] ?? 0)) > 0 ? 'text-primary' : 'text-muted' ?>">
                    <?= (int) ($p['remaining'] ?? 0) ?>
                </span>
            </td>
            <td data-label="Status">
                <span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
