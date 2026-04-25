<?php
$rows     = $rows ?? [];
$statuses = $statuses ?? [];
if (empty($rows)): ?>
<div class="rebate-summary-empty-state">
    <div class="rebate-summary-empty-icon">
        <i class="fa-solid fa-chart-pie fa-lg"></i>
    </div>
    <div class="rebate-summary-empty-title">No summary data available</div>
    <div class="rebate-summary-empty-note">Adjust the current rebate filters or load more matching leads.</div>
</div>
<?php return; endif; ?>

<div class="table-responsive rebate-summary-table-wrap">
    <table class="table align-middle mb-0 rebate-summary-table">
        <thead>
            <tr>
                <th class="rebate-summary-col-rep">Sales Rep</th>
                <?php foreach ($statuses as $s): ?>
                <th class="text-center rebate-summary-col-status">
                    <?= esc($s['solarvic_status']) ?>
                </th>
                <?php endforeach; ?>
                <th class="text-center rebate-summary-col-total">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="rebate-summary-rep-cell">
                    <button type="button"
                            class="rebate-summary-filter-btn"
                            data-salesrep-id="<?= (int) ($r['sales_rep_id'] ?? 0) ?>"
                            data-salesrep-label="<?= esc($r['sales_rep'] ?? '-') ?>">
                        <?= esc($r['sales_rep'] ?? '-') ?>
                    </button>
                </td>
                <?php foreach ($statuses as $s): ?>
                <?php $count = (int) ($r['status_' . $s['id']] ?? 0); ?>
                <td class="text-center rebate-summary-status-cell">
                    <?php if ($count > 0): ?>
                        <button type="button"
                                class="rebate-summary-count-chip rebate-summary-filter-chip"
                                data-salesrep-id="<?= (int) ($r['sales_rep_id'] ?? 0) ?>"
                                data-salesrep-label="<?= esc($r['sales_rep'] ?? '-') ?>"
                                data-status-id="<?= (int) $s['id'] ?>"
                                data-status-label="<?= esc($s['solarvic_status']) ?>">
                            <?= $count ?>
                        </button>
                    <?php else: ?>
                        <span class="rebate-summary-zero">0</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
                <td class="text-center rebate-summary-total-cell">
                    <button type="button"
                            class="rebate-summary-total-chip rebate-summary-filter-chip"
                            data-salesrep-id="<?= (int) ($r['sales_rep_id'] ?? 0) ?>"
                            data-salesrep-label="<?= esc($r['sales_rep'] ?? '-') ?>">
                        <?= (int) ($r['total'] ?? 0) ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
