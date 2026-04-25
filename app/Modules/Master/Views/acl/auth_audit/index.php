<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.audit-meta { max-width: 320px; white-space: pre-wrap; word-break: break-all; font-size: 12px; color: #6c757d; }
.badge-event { font-size: 11px; font-weight: 600; }
.pagination-info { font-size: 13px; color: #6c757d; }
.filter-bar { background: #f8f9fa; border-bottom: 1px solid #e9ecef; padding: 12px 16px; }
</style>
<?php
    $eventColors = [
        'login_success'          => 'bg-success',
        'login_failed'           => 'bg-danger',
        'logout'                 => 'bg-secondary',
        'password_reset_request' => 'bg-warning text-dark',
        'password_reset_complete'=> 'bg-info text-dark',
        'account_locked'         => 'bg-dark',
    ];
    $eventLabels = [
        'login_success'          => 'Login OK',
        'login_failed'           => 'Login Failed',
        'logout'                 => 'Logout',
        'password_reset_request' => 'Reset Request',
        'password_reset_complete'=> 'Reset Done',
        'account_locked'         => 'Locked',
    ];
    $f = $filters ?? [];
    $baseUrl = current_url();
    $buildQs = function(array $overrides = []) use ($f) {
        $params = array_merge([
            'event'     => $f['event'] ?? '',
            'search'    => $f['search'] ?? '',
            'date_from' => $f['dateFrom'] ?? '',
            'date_to'   => $f['dateTo'] ?? '',
        ], $overrides);
        return '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
    };
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0"><i class="fas fa-shield-alt text-primary me-2"></i>Auth Audit Logs</h4>
            <div class="text-muted"><?= number_format($total ?? 0) ?> total events</div>
        </div>
        <a class="btn btn-outline-danger btn-sm" href="<?= site_url(\App\Services\AppSwitcherService::current() === 'heatpump' ? 'hp/master' : 'master') ?>">Back</a>
    </div>

    <div class="card">
        <!-- Filter bar -->
        <div class="filter-bar">
            <form method="get" action="<?= $baseUrl ?>" class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label mb-0" style="font-size:12px">Event</label>
                    <select name="event" class="form-select form-select-sm" style="width:160px">
                        <option value="">All Events</option>
                        <?php foreach ($eventLabels as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($f['event'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label mb-0" style="font-size:12px">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" style="width:180px" placeholder="User, email, IP..." value="<?= esc($f['search'] ?? '') ?>">
                </div>
                <div class="col-auto">
                    <label class="form-label mb-0" style="font-size:12px">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" style="width:150px" value="<?= esc($f['dateFrom'] ?? '') ?>">
                </div>
                <div class="col-auto">
                    <label class="form-label mb-0" style="font-size:12px">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" style="width:150px" value="<?= esc($f['dateTo'] ?? '') ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
                    <a href="<?= $baseUrl ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">#</th>
                        <th style="width:155px">When</th>
                        <th style="width:120px">Event</th>
                        <th>User</th>
                        <th>Identifier</th>
                        <th style="width:130px">IP Address</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No audit logs found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="text-muted"><?= esc($l['id']) ?></td>
                        <td><?= esc(datetime_display($l['created_at'])) ?></td>
                        <td>
                            <?php $ev = $l['event'] ?? ''; ?>
                            <span class="badge badge-event <?= $eventColors[$ev] ?? 'bg-secondary' ?>">
                                <?= esc($eventLabels[$ev] ?? $ev) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($l['first_name']) || !empty($l['last_name'])): ?>
                                <?= esc(trim(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? ''))) ?>
                                <?php if (!empty($l['username'])): ?>
                                    <span class="text-muted">(<?= esc($l['username']) ?>)</span>
                                <?php endif; ?>
                            <?php elseif (!empty($l['user_id'])): ?>
                                <span class="text-muted">User #<?= esc($l['user_id']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="acl-code"><?= esc($l['identifier'] ?? '-') ?></span></td>
                        <td><span class="acl-code"><?= esc($l['ip_address'] ?? '') ?></span></td>
                        <td class="audit-meta"><?php
                            $meta = $l['metadata'] ?? null;
                            if ($meta) {
                                $decoded = is_string($meta) ? json_decode($meta, true) : $meta;
                                if (is_array($decoded)) {
                                    foreach ($decoded as $k => $v) {
                                        echo esc($k) . ': ' . esc(is_array($v) ? json_encode($v) : (string) $v) . "\n";
                                    }
                                } else {
                                    echo esc((string) $meta);
                                }
                            }
                        ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (($lastPage ?? 1) > 1): ?>
        <?php
            $page = $currentPage ?? 1;
            $last = $lastPage ?? 1;
            $from = (($page - 1) * ($perPage ?? 50)) + 1;
            $to   = min($page * ($perPage ?? 50), $total ?? 0);
            $range = 3;
            $start = max(1, $page - $range);
            $end   = min($last, $page + $range);
            if ($end - $start < $range * 2) {
                if ($start === 1) $end = min($last, $start + ($range * 2));
                elseif ($end === $last) $start = max(1, $end - ($range * 2));
            }
        ?>
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="pagination-info">
                Showing <b><?= $from ?></b>&ndash;<b><?= $to ?></b> of <b><?= number_format($total) ?></b>
            </div>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $baseUrl . $buildQs(['page' => 1]) ?>" title="First">&laquo;</a>
                    </li>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $baseUrl . $buildQs(['page' => $page - 1]) ?>" title="Previous">&lsaquo;</a>
                    </li>
                    <?php if ($start > 1): ?>
                    <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                    <?php endif; ?>
                    <?php for ($i = $start; $i <= $end; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= $baseUrl . $buildQs(['page' => $i]) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                    <?php if ($end < $last): ?>
                    <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                    <?php endif; ?>
                    <li class="page-item <?= $page >= $last ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $baseUrl . $buildQs(['page' => $page + 1]) ?>" title="Next">&rsaquo;</a>
                    </li>
                    <li class="page-item <?= $page >= $last ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $baseUrl . $buildQs(['page' => $last]) ?>" title="Last">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
