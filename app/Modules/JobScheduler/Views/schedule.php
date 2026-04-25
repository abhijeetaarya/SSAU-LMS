<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Job Schedule — <?= esc($installer['alias_name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .sched-card { border: none; border-radius: 10px; transition: box-shadow .15s; }
        .sched-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        .sched-date { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #6366f1; }
    </style>
</head>
<body>
    <div class="container py-4" style="max-width:720px;">
        <div class="text-center mb-4">
            <h4 class="fw-bold mb-1">Job Schedule</h4>
            <p class="text-muted mb-0"><?= esc($installer['alias_name'] ?? $installer['first_name'] . ' ' . $installer['last_name']) ?> &middot; <?= esc($installer['accreditation_no'] ?? '') ?></p>
        </div>

        <?php if (empty($jobs)): ?>
        <div class="card sched-card text-center py-5">
            <div class="card-body">
                <i class="fa-regular fa-calendar-check text-muted mb-2" style="font-size:2.5rem;"></i>
                <h5 class="text-muted">No Scheduled Jobs</h5>
                <p class="text-muted small">You have no upcoming installations scheduled.</p>
            </div>
        </div>
        <?php else: ?>
        <?php
        $today = date('Y-m-d');
        $grouped = [];
        foreach ($jobs as $j) {
            $d = $j['install_date'] ?? 'Unscheduled';
            $grouped[$d][] = $j;
        }
        ?>
        <?php foreach ($grouped as $date => $dateJobs): ?>
        <?php
            $isPast = ($date < $today);
            $isToday = ($date === $today);
        ?>
        <div class="mb-3">
            <div class="sched-date mb-2">
                <?php if ($isToday): ?>
                    <i class="fa-solid fa-circle text-success me-1" style="font-size:.5rem;vertical-align:middle;"></i> Today — <?= date('l, d M Y', strtotime($date)) ?>
                <?php else: ?>
                    <?= date('l, d M Y', strtotime($date)) ?>
                <?php endif; ?>
            </div>
            <?php foreach ($dateJobs as $job): ?>
            <div class="card sched-card mb-2 <?= $isPast ? 'opacity-50' : '' ?>">
                <div class="card-body py-3 px-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?= esc($job['first_name'] . ' ' . $job['last_name']) ?></div>
                            <div class="text-muted small">
                                <?= esc(trim($job['address'] . ', ' . $job['suburb'] . ' ' . ($job['state'] ?? '') . ' ' . ($job['postcode'] ?? ''), ', ')) ?>
                            </div>
                            <?php if (!empty($job['phone_no'])): ?>
                            <div class="small mt-1"><a href="tel:<?= esc($job['phone_no']) ?>" class="text-decoration-none"><i class="fa-solid fa-phone me-1"></i><?= esc($job['phone_no']) ?></a></div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <?php if (!empty($job['install_time']) && $job['install_time'] !== '00:00:00'): ?>
                            <span class="badge bg-light text-dark border"><i class="fa-regular fa-clock me-1"></i><?= date('h:i A', strtotime($job['install_time'])) ?></span>
                            <?php endif; ?>
                            <div class="small text-muted mt-1">#<?= (int) $job['lead_id'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <div class="text-center text-muted small mt-4">
            Last updated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>
</body>
</html>
