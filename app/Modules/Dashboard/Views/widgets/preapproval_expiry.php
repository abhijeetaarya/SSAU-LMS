<?php
/**
 * Pre-approval Expiry Widget
 * Variables: $widget, $data (array of bucketed rows), $config
 */
$widgetId = $widget['id'];
?>

<?php if (empty($data)): ?>
    <div class="text-center text-muted py-4">
        <i class="fa-solid fa-circle-check fa-2x d-block mb-2 text-success opacity-50"></i>
        <p class="small mb-0">No pre-approvals expiring</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th>Period</th>
                    <th class="text-center">Count</th>
                    <th class="text-end">kW</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td>
                        <span class="fw-medium"><?= esc($row['label']) ?></span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-label-warning"><?= number_format($row['count']) ?></span>
                    </td>
                    <td class="text-end fw-medium"><?= esc($row['kw']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
