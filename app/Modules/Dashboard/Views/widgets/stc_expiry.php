<?php
/**
 * STC Expiry Widget
 * Variables: $widget, $data (already_expired, this_month_expire, expiring_3_months), $config
 */
$widgetId  = $widget['id'];
$sections  = [
    'already_expired'   => ['title' => 'Already Expired',        'color' => 'danger'],
    'this_month_expire' => ['title' => 'Expiring This Month',    'color' => 'warning'],
    'expiring_3_months' => ['title' => 'Expiring in 3 Months',   'color' => 'info'],
];
?>

<!-- Summary counters -->
<div class="d-flex gap-2 mb-3 flex-wrap">
    <?php foreach ($sections as $key => $sec): ?>
    <div class="flex-fill text-center p-2 rounded" style="background:var(--bs-gray-100,#f8f9fa);min-width:100px">
        <div class="fw-bold fs-5 text-<?= $sec['color'] ?>"><?= number_format($data[$key]['count'] ?? 0) ?></div>
        <div style="font-size:.68rem;color:var(--bs-secondary-color,#667085)"><?= $sec['title'] ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tabbed tables -->
<ul class="nav nav-tabs nav-sm" role="tablist" style="font-size:.75rem">
    <?php $i = 0; foreach ($sections as $key => $sec): ?>
    <li class="nav-item">
        <a class="nav-link py-1 px-2 <?= $i === 0 ? 'active' : '' ?>" data-bs-toggle="tab" href="#stc-<?= $widgetId ?>-<?= $key ?>">
            <?= $sec['title'] ?> <span class="badge bg-<?= $sec['color'] ?> ms-1"><?= $data[$key]['count'] ?? 0 ?></span>
        </a>
    </li>
    <?php $i++; endforeach; ?>
</ul>
<div class="tab-content">
    <?php $i = 0; foreach ($sections as $key => $sec): ?>
    <div class="tab-pane fade <?= $i === 0 ? 'show active' : '' ?>" id="stc-<?= $widgetId ?>-<?= $key ?>">
        <?php if (empty($data[$key]['rows'])): ?>
            <div class="text-center text-muted py-3 small">No records</div>
        <?php else: ?>
            <div class="table-responsive" style="max-height:220px;overflow-y:auto">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>UID</th>
                            <th>Customer</th>
                            <th>Install Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data[$key]['rows'] as $row): ?>
                        <tr>
                            <td><a href="<?= site_url('leads/view/' . $row['id']) ?>" class="fw-medium"><?= esc($row['id']) ?></a></td>
                            <td><?= esc($row['cust_name']) ?></td>
                            <td><?= esc($row['install_date']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php $i++; endforeach; ?>
</div>
