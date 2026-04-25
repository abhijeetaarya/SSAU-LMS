<?php
/**
 * SolarVIC Rebate Expiry Widget
 * Variables: $widget, $data (array of bucketed rows), $config
 */
$widgetId = $widget['id'];
?>

<?php if (empty($data)): ?>
    <div class="text-center text-muted py-4">
        <i class="fa-solid fa-circle-check fa-2x d-block mb-2 text-success opacity-50"></i>
        <p class="small mb-0">No rebates expiring</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th>Period</th>
                    <th class="text-center">Count</th>
                    <th>Leads</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr class="<?= !empty($row['highlight']) ? 'table-danger' : '' ?>">
                    <td>
                        <?php if (!empty($row['highlight'])): ?>
                            <i class="fa-solid fa-triangle-exclamation text-danger me-1" style="font-size:.7rem"></i>
                        <?php endif; ?>
                        <span class="fw-medium"><?= esc($row['label']) ?></span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-label-<?= !empty($row['highlight']) ? 'danger' : 'warning' ?>"><?= number_format($row['count']) ?></span>
                    </td>
                    <td>
                        <?php
                        $leadIds = array_filter(array_map('trim', explode(',', $row['leads'] ?? '')));
                        $shown = array_slice($leadIds, 0, 5);
                        foreach ($shown as $lid): ?>
                            <a href="<?= site_url('leads/view/' . $lid) ?>" class="badge bg-label-secondary me-1"><?= esc($lid) ?></a>
                        <?php endforeach;
                        if (count($leadIds) > 5): ?>
                            <span class="text-muted small">+<?= count($leadIds) - 5 ?> more</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
