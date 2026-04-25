<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Job #<?= (int) $job['lead_id'] ?> — <?= esc($installer['alias_name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?= view('Modules\JobScheduler\Views\partials\styles') ?>
</head>
<body>
<?php $base = site_url('job-schedule/' . esc($token)); ?>

<?= view('Modules\JobScheduler\Views\partials\navbar', ['installer' => $installer, 'token' => $token, 'activePage' => 'jobs']) ?>

<div class="container-fluid px-3 px-md-4 py-4" style="max-width:1100px;">

    <!-- Back + Header -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= $base ?>" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        <div>
            <h5 class="mb-0 fw-bold">Job #<?= (int) $job['lead_id'] ?></h5>
            <span class="text-muted small"><?= esc($job['customer_name'] ?? '') ?></span>
        </div>
        <div class="ms-auto d-flex gap-2">
            <?php if (!empty($job['overall_status'])): ?>
            <span class="badge bg-primary"><?= esc($job['overall_status']) ?></span>
            <?php endif; ?>
            <?php if (!empty($job['installed_date']) && $job['installed_date'] !== '0000-00-00'): ?>
            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Installed <?= esc($job['installed_date']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">

        <!-- Left: Details -->
        <div class="col-lg-8">

            <!-- Customer Info -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-user me-1"></i> Customer Details</div>
                    <div class="row g-3">
                        <div class="col-md-4 jd-field"><div class="jd-field-label">Name</div><div class="jd-field-value"><?= esc($job['customer_name']) ?></div></div>
                        <div class="col-md-4 jd-field"><div class="jd-field-label">Phone</div><div class="jd-field-value"><a href="tel:<?= esc($job['phone_no'] ?? '') ?>"><?= esc($job['phone_no'] ?? '-') ?></a></div></div>
                        <div class="col-md-4 jd-field"><div class="jd-field-label">Mobile</div><div class="jd-field-value"><a href="tel:<?= esc($job['mobile_no'] ?? '') ?>"><?= esc($job['mobile_no'] ?? '-') ?></a></div></div>
                        <div class="col-md-4 jd-field"><div class="jd-field-label">Email</div><div class="jd-field-value"><?= esc($job['email'] ?? '-') ?></div></div>
                        <div class="col-md-8 jd-field"><div class="jd-field-label">Address</div><div class="jd-field-value"><?= esc($job['full_address'] ?? '-') ?></div></div>
                    </div>
                </div>
            </div>

            <!-- Site / Electrical -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-bolt me-1"></i> Site & Electrical</div>
                    <div class="row g-3">
                        <div class="col-md-3 jd-field"><div class="jd-field-label">NMI</div><div class="jd-field-value"><?= esc($job['nmi_no'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">Meter No</div><div class="jd-field-value"><?= esc($job['meter_no'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">Phase</div><div class="jd-field-value"><?= esc($job['meter_phase'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">System Type</div><div class="jd-field-value"><?= esc($job['system_type'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">Retailer</div><div class="jd-field-value"><?= esc($job['retailer'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">Distributor</div><div class="jd-field-value"><?= esc($job['distributor'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">Sales Rep</div><div class="jd-field-value"><?= esc($job['sales_rep'] ?? '-') ?></div></div>
                        <div class="col-md-3 jd-field"><div class="jd-field-label">Sale Date</div><div class="jd-field-value"><?= !empty($job['sale_date']) ? esc($job['sale_date']) : '-' ?></div></div>
                    </div>
                </div>
            </div>

            <!-- Products -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-solar-panel me-1"></i> Products / System</div>
                    <?php if (empty($job['products'])): ?>
                    <div class="text-muted small">No products recorded.</div>
                    <?php else: ?>
                    <?php
                    $icons = [1 => ['fa-solar-panel', '#f59e0b'], 2 => ['fa-bolt', '#3b82f6'], 3 => ['fa-battery-three-quarters', '#22c55e']];
                    foreach ($job['products'] as $p):
                        $ic = $icons[(int)($p['pid'] ?? 0)] ?? ['fa-box', '#94a3b8'];
                        $extra = !empty($p['additional_attr']) ? json_decode($p['additional_attr'], true) : [];
                        $warrantyUrl = $p['warranty_statement'] ?? ($extra['warranty_url'] ?? '');
                        $datasheetUrl = $extra['datasheet_url'] ?? '';
                    ?>
                    <div class="jd-product">
                        <div class="jd-product-icon" style="background:<?= $ic[1] ?>15;color:<?= $ic[1] ?>;"><i class="fa-solid <?= $ic[0] ?>"></i></div>
                        <div>
                            <div class="fw-semibold small"><?= esc($p['product'] ?? 'Product') ?> — <?= esc($p['brand'] ?? '') ?> <?= esc($p['model'] ?? '') ?></div>
                            <div class="text-muted" style="font-size:.72rem;">Size: <?= esc($p['size'] ?? '-') ?> | Qty: <?= (int)($p['product_no'] ?? 0) ?> | Total: <?= esc($p['system_size'] ?? '-') ?> <?= esc($p['product_unit'] ?? '') ?></div>
                            <?php if ($warrantyUrl || $datasheetUrl): ?>
                            <div class="mt-1" style="font-size:.72rem;">
                                <?php if ($warrantyUrl && filter_var($warrantyUrl, FILTER_VALIDATE_URL)): ?>
                                <a href="<?= esc($warrantyUrl) ?>" target="_blank" class="text-decoration-none me-2"><i class="fa-solid fa-shield-halved me-1"></i>Warranty</a>
                                <?php endif; ?>
                                <?php if ($datasheetUrl && filter_var($datasheetUrl, FILTER_VALIDATE_URL)): ?>
                                <a href="<?= esc($datasheetUrl) ?>" target="_blank" class="text-decoration-none"><i class="fa-solid fa-file-pdf me-1"></i>Datasheet</a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Documents -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-folder-open me-1"></i> Documents</div>
                    <?php if (empty($job['documents'])): ?>
                    <div class="text-muted small">No documents uploaded.</div>
                    <?php else: ?>
                    <?php foreach ($job['documents'] as $doc): ?>
                    <a href="<?= esc($doc['fileurl']) ?>" target="_blank" class="jd-doc text-decoration-none">
                        <i class="fa-solid fa-file"></i>
                        <span class="flex-fill"><?= esc($doc['filename']) ?></span>
                        <span class="text-muted"><?= esc($doc['doc_cat_name'] ?? '') ?></span>
                        <i class="fa-solid fa-download text-primary"></i>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Images Gallery -->
            <?php
            $imageExts = ['jpg','jpeg','png','gif','webp','bmp','svg'];
            $images = array_filter($job['documents'] ?? [], function($d) use ($imageExts) {
                return in_array(strtolower($d['filetype'] ?? pathinfo($d['filename'] ?? '', PATHINFO_EXTENSION)), $imageExts);
            });
            ?>
            <?php if (!empty($images)): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-images me-1"></i> Images</div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($images as $img): ?>
                        <a href="<?= esc($img['fileurl']) ?>" target="_blank" title="<?= esc($img['filename']) ?>">
                            <img src="<?= esc($img['fileurl']) ?>" alt="<?= esc($img['filename']) ?>" style="width:90px;height:60px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;cursor:pointer;transition:transform .15s" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Remarks -->
            <?php if (!empty($job['installer_remark'])): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-comment-dots me-1"></i> Remarks</div>
                    <div class="small" style="white-space:pre-wrap;"><?= esc($job['installer_remark']) ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right: Schedule & Actions Sidebar -->
        <div class="col-lg-4">

            <!-- Schedule Card -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-regular fa-calendar me-1"></i> Schedule</div>
                    <div class="row g-2">
                        <div class="col-6 jd-field"><div class="jd-field-label">Scheduled Date</div><div class="jd-field-value"><?= !empty($job['scheduled_install_date']) && $job['scheduled_install_date'] !== '0000-00-00' ? esc($job['scheduled_install_date']) : '<span class="text-warning">Not set</span>' ?></div></div>
                        <div class="col-6 jd-field"><div class="jd-field-label">Scheduled Time</div><div class="jd-field-value"><?= !empty($job['scheduled_install_time']) && $job['scheduled_install_time'] !== '00:00:00' ? esc($job['scheduled_install_time']) : '-' ?></div></div>
                        <div class="col-6 jd-field"><div class="jd-field-label">Install Date</div><div class="jd-field-value"><?= !empty($job['install_date']) && $job['install_date'] !== '0000-00-00' ? esc($job['install_date']) : '-' ?></div></div>
                        <div class="col-6 jd-field"><div class="jd-field-label">Installed On</div><div class="jd-field-value"><?= !empty($job['installed_date']) && $job['installed_date'] !== '0000-00-00' ? '<span class="text-success fw-bold">' . esc($job['installed_date']) . '</span>' : '<span class="text-muted">—</span>' ?></div></div>
                    </div>
                </div>
            </div>

            <!-- Installer Info -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-hard-hat me-1"></i> Installer</div>
                    <div class="jd-field"><div class="jd-field-label">Name</div><div class="jd-field-value"><?= esc($job['installer_name'] ?? '-') ?></div></div>
                    <div class="jd-field"><div class="jd-field-label">Accreditation</div><div class="jd-field-value"><code><?= esc($job['accreditation_no'] ?? '-') ?></code></div></div>
                </div>
            </div>

            <!-- Invoices -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="jd-section-title"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Invoices</div>
                    <?php if (empty($job['invoices'])): ?>
                    <div class="text-muted small">No invoices submitted.</div>
                    <?php else: ?>
                    <?php foreach ($job['invoices'] as $inv): ?>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="font-size:.8rem;">
                        <div>
                            <div class="fw-semibold"><?= esc($inv['invoice_no']) ?></div>
                            <div class="text-muted" style="font-size:.7rem;"><?= esc($inv['invoice_date'] ?? '') ?></div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">$<?= number_format((float)$inv['invoice_amt'], 2) ?></div>
                            <?php if ($inv['gst_applied'] === 'Yes'): ?>
                            <div class="text-muted" style="font-size:.65rem;">GST: $<?= number_format((float)$inv['gst_amt'], 2) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
