<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-fluid py-3">
    <h5 class="mb-3"><i class="fas fa-chart-bar me-2"></i>Reports</h5>

    <?php if (empty($reports)): ?>
        <div class="alert alert-info">No reports available. Contact your administrator for access.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($reports as $r): ?>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="<?= site_url('reports/view/' . $r['slug']) ?>" class="text-decoration-none">
                <div class="card h-100 border shadow-sm" style="transition:transform .2s;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <?php
                                $icon = 'fas fa-table';
                                if ($r['chart_type'] === 'bar') $icon = 'fas fa-chart-bar';
                                elseif ($r['chart_type'] === 'line') $icon = 'fas fa-chart-line';
                                elseif (in_array($r['chart_type'], ['pie','doughnut'])) $icon = 'fas fa-chart-pie';
                            ?>
                            <i class="<?= $icon ?> text-primary me-2 fs-5"></i>
                            <h6 class="mb-0 fw-bold" style="font-size:.88rem;"><?= esc($r['name']) ?></h6>
                        </div>
                        <?php if ($r['description']): ?>
                        <p class="text-muted mb-0" style="font-size:.75rem;"><?= esc(character_limiter($r['description'], 80)) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<style>
.card:hover{transform:translateY(-3px);box-shadow:0 4px 15px rgba(0,0,0,.1)!important;}
</style>

<?= $this->endSection() ?>
