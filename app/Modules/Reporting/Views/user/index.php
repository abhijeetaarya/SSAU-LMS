<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="rpt-hero">
        <div class="rpt-hero__inner">
            <div>
                <h4 class="rpt-hero__title">Reports</h4>
                <p class="rpt-hero__sub">Browse and run your saved reports</p>
            </div>
            <div class="rpt-hero__count">
                <?php $ct = count($reports ?? []); ?>
                <span class="rpt-hero__num"><?= $ct ?></span>
                <span class="rpt-hero__lbl">report<?= $ct !== 1 ? 's' : '' ?></span>
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible mb-4"><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($reports)): ?>
        <div class="rpt-empty">
            <svg width="80" height="80" viewBox="0 0 80 80" fill="none">
                <rect x="12" y="18" width="56" height="44" rx="4" stroke="var(--bs-primary,#8c57ff)" stroke-width="2" opacity=".25"/>
                <rect x="18" y="30" width="10" height="20" rx="2" fill="var(--bs-primary,#8c57ff)" opacity=".12"/>
                <rect x="32" y="24" width="10" height="26" rx="2" fill="var(--bs-primary,#8c57ff)" opacity=".2"/>
                <rect x="46" y="34" width="10" height="16" rx="2" fill="var(--bs-primary,#8c57ff)" opacity=".15"/>
            </svg>
            <h6>No reports available</h6>
            <p>Reports will appear here once created by an admin.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php
                $chartColors = ['bar' => '#8c57ff', 'line' => '#16b1ff', 'pie' => '#ffb400', 'doughnut' => '#56ca00'];
                foreach ($reports as $idx => $r):
                    $cType = $r['chart_type'] ?? '';
                    $accent = $chartColors[$cType] ?? '#8c57ff';
                    $iconMap = ['bar' => 'fa-chart-bar', 'line' => 'fa-chart-line', 'pie' => 'fa-chart-pie', 'doughnut' => 'fa-chart-pie'];
                    $icon = $iconMap[$cType] ?? 'fa-table';
            ?>
            <div class="col-sm-6 col-md-4 col-xl-3 rpt-card-col" style="animation-delay:<?= $idx * 60 ?>ms">
                <a href="<?= site_url('reporting/view/' . esc($r['slug'])) ?>" class="rpt-card">
                    <div class="rpt-card__accent" style="background:<?= $accent ?>"></div>
                    <div class="rpt-card__body">
                        <div class="rpt-card__icon" style="color:<?= $accent ?>;background:<?= $accent ?>12">
                            <i class="fas <?= $icon ?>"></i>
                        </div>
                        <h6 class="rpt-card__title"><?= esc($r['name']) ?></h6>
                        <?php if ($r['description']): ?>
                            <p class="rpt-card__desc"><?= esc($r['description']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="rpt-card__foot">
                        <?php if ((int) $r['is_public']): ?>
                            <span class="rpt-tag rpt-tag--green"><i class="fas fa-globe"></i> Public</span>
                        <?php else: ?>
                            <span class="rpt-tag rpt-tag--gray"><i class="fas fa-lock"></i> Restricted</span>
                        <?php endif; ?>
                        <i class="fas fa-arrow-right rpt-card__arrow"></i>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
/* ── Hero ── */
.rpt-hero {
    background: linear-gradient(135deg, #f8f7ff 0%, #f0edff 50%, #e8e4ff 100%);
    border-radius: 14px;
    padding: 24px 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
}
.rpt-hero::before {
    content: '';
    position: absolute;
    top: -30px; right: -30px;
    width: 120px; height: 120px;
    border-radius: 50%;
    background: var(--bs-primary, #8c57ff);
    opacity: .06;
}
.rpt-hero__inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
}
.rpt-hero__title {
    font-weight: 800;
    font-size: 1.35rem;
    color: var(--bs-heading-color);
    margin: 0;
    letter-spacing: -.3px;
}
.rpt-hero__sub {
    font-size: .8rem;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 2px 0 0;
}
.rpt-hero__count {
    text-align: center;
    background: #fff;
    border-radius: 12px;
    padding: 10px 20px;
    box-shadow: 0 2px 12px rgba(46, 38, 61, .08);
}
.rpt-hero__num {
    display: block;
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--bs-primary, #8c57ff);
    line-height: 1;
}
.rpt-hero__lbl {
    font-size: .65rem;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: var(--bs-secondary-color, #aba8b1);
    font-weight: 600;
}

/* ── Empty ── */
.rpt-empty {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 14px;
    border: 2px dashed var(--bs-primary-border-subtle, #ddcdff);
}
.rpt-empty h6 {
    margin: 16px 0 4px;
    font-weight: 700;
    color: var(--bs-heading-color);
}
.rpt-empty p {
    font-size: .8rem;
    color: var(--bs-secondary-color);
    margin: 0;
}

/* ── Cards ── */
@keyframes rptCardIn {
    from { opacity: 0; transform: translateY(16px); }
    to { opacity: 1; transform: translateY(0); }
}
.rpt-card-col {
    animation: rptCardIn .4s ease both;
}
.rpt-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    text-decoration: none;
    overflow: hidden;
    transition: all .25s cubic-bezier(.25,.8,.25,1);
    position: relative;
}
.rpt-card:hover {
    border-color: var(--bs-primary-border-subtle, #ddcdff);
    box-shadow: 0 8px 30px rgba(46, 38, 61, .1);
    transform: translateY(-3px);
}
.rpt-card__accent {
    height: 4px;
    width: 100%;
    opacity: .7;
    transition: opacity .25s;
}
.rpt-card:hover .rpt-card__accent { opacity: 1; }
.rpt-card__body {
    padding: 16px 16px 12px;
    flex: 1;
}
.rpt-card__icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .85rem;
    margin-bottom: 10px;
}
.rpt-card__title {
    font-size: .84rem;
    font-weight: 700;
    color: var(--bs-heading-color);
    margin: 0 0 4px;
    line-height: 1.35;
}
.rpt-card__desc {
    font-size: .72rem;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 0;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.rpt-card__foot {
    padding: 10px 16px;
    border-top: 1px solid #f5f5f5;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.rpt-card__arrow {
    font-size: .65rem;
    color: var(--bs-secondary-color);
    transition: transform .2s, color .2s;
}
.rpt-card:hover .rpt-card__arrow {
    transform: translateX(3px);
    color: var(--bs-primary, #8c57ff);
}

/* ── Tags ── */
.rpt-tag {
    font-size: .62rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .4px;
    padding: 3px 8px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.rpt-tag--green { background: #e4f7d6; color: #2d8a0f; }
.rpt-tag--gray { background: #f1f1f4; color: #6d6777; }

/* ── Dark ── */
[data-bs-theme=dark] .rpt-hero { background: linear-gradient(135deg, #2f2b47, #352f52, #3a3458); }
[data-bs-theme=dark] .rpt-hero__count { background: var(--bs-body-bg); box-shadow: 0 2px 12px rgba(0,0,0,.2); }
[data-bs-theme=dark] .rpt-empty { background: var(--bs-body-bg); border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .rpt-card { background: var(--bs-body-bg); border-color: rgba(255,255,255,.08); }
[data-bs-theme=dark] .rpt-card:hover { border-color: rgba(255,255,255,.15); box-shadow: 0 8px 30px rgba(0,0,0,.25); }
[data-bs-theme=dark] .rpt-card__foot { border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rpt-tag--green { background: rgba(86,202,0,.12); color: #7ae44a; }
[data-bs-theme=dark] .rpt-tag--gray { background: rgba(255,255,255,.06); color: #b0acc7; }

/* ── Responsive ── */
@media (max-width: 575px) {
    .rpt-hero { padding: 16px 18px; }
    .rpt-hero__title { font-size: 1.1rem; }
    .rpt-hero__count { padding: 8px 14px; }
    .rpt-hero__num { font-size: 1.2rem; }
}
</style>

<?= $this->endSection() ?>
