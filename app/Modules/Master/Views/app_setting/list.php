<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-cog text-primary me-1"></i> Application Settings
        </h5>
    </div>

    <?php foreach ($arResult as $row): ?>
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="d-flex align-items-start gap-3">
                <!-- Logo / Avatar -->
                <div class="flex-shrink-0">
                    <?php if (!empty($row->logo_url)): ?>
                    <img src="<?= esc($row->logo_url) ?>" alt="Logo" style="width:56px;height:56px;object-fit:contain;border-radius:8px;border:1px solid #e5e7eb;padding:4px;background:#fff;">
                    <?php else: ?>
                    <div style="width:56px;height:56px;border-radius:8px;background:linear-gradient(135deg,#e0e7ff,#c7d2fe);display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-building" style="font-size:1.4rem;color:#4338ca;"></i>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Info -->
                <div class="flex-grow-1 min-width-0">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <div>
                            <h6 class="mb-0 fw-bold"><?= esc($row->company_name) ?></h6>
                            <small class="text-muted"><?= esc($row->alias_name) ?></small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= base_url('app-setting/info/' . $row->id) ?>" class="btn btn-sm btn-primary waves-effect">
                                <i class="fas fa-pencil-alt me-1"></i> Edit Details
                            </a>
                            <a href="<?= base_url('app-setting/residential-tnc/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary waves-effect">
                                <i class="fas fa-file-contract me-1"></i> Residential T&Cs
                            </a>
                            <a href="<?= base_url('app-setting/commercial-tnc/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary waves-effect">
                                <i class="fas fa-file-contract me-1"></i> Commercial T&Cs
                            </a>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-4" style="font-size:.82rem;">
                        <?php if (!empty($row->phone_no)): ?>
                        <span class="text-muted"><i class="fas fa-phone me-1" style="font-size:.7rem;"></i> <?= esc($row->phone_no) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($row->email)): ?>
                        <span class="text-muted"><i class="fas fa-envelope me-1" style="font-size:.7rem;"></i> <?= esc($row->email) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($row->website)): ?>
                        <span class="text-muted"><i class="fas fa-globe me-1" style="font-size:.7rem;"></i> <?= esc($row->website) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($row->abn)): ?>
                        <span class="text-muted"><i class="fas fa-id-card me-1" style="font-size:.7rem;"></i> ABN: <?= esc($row->abn) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($row->address)): ?>
                        <span class="text-muted"><i class="fas fa-map-marker-alt me-1" style="font-size:.7rem;"></i> <?= esc($row->address) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

</div>

<?php echo $this->endSection();?>
