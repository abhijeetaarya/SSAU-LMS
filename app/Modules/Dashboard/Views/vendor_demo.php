<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
    .vd-shell { --vd-ink:#0f172a; --vd-muted:#64748b; --vd-line:rgba(148,163,184,.2); --vd-surface:rgba(255,255,255,.92); background:radial-gradient(circle at top left, rgba(56,189,248,.22), transparent 28%), radial-gradient(circle at top right, rgba(59,130,246,.18), transparent 25%), linear-gradient(180deg, #eef6ff 0%, #f8fafc 100%); min-height:calc(100vh - 110px); padding:24px 0 32px; }
    .vd-hero { border-radius:26px; padding:22px; color:#fff; background:radial-gradient(circle at 85% 20%, rgba(125,211,252,.28), transparent 20%), linear-gradient(135deg, #020617 0%, #1d4ed8 52%, #0ea5e9 100%); box-shadow:0 24px 45px rgba(15,23,42,.18); }
    .vd-hero-top { display:flex; justify-content:space-between; gap:18px; align-items:flex-start; flex-wrap:wrap; }
    .vd-eyebrow { font-size:.74rem; font-weight:800; letter-spacing:.14em; text-transform:uppercase; opacity:.78; }
    .vd-title { font-size:2rem; line-height:1.05; font-weight:900; margin:.45rem 0 .6rem; max-width:650px; }
    .vd-copy { font-size:.92rem; line-height:1.6; opacity:.82; max-width:650px; margin:0; }
    .vd-actions { display:flex; gap:10px; flex-wrap:wrap; }
    .vd-actions .btn { border-radius:999px; padding:.65rem 1rem; font-weight:700; }
    .vd-grid { display:grid; grid-template-columns:1.35fr .9fr; gap:16px; margin-top:16px; }
    .vd-stack { display:grid; gap:16px; }
    .vd-card { background:var(--vd-surface); border:1px solid var(--vd-line); border-radius:22px; padding:18px; box-shadow:0 14px 32px rgba(15,23,42,.05); backdrop-filter:blur(10px); }
    .vd-card-head { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; margin-bottom:14px; flex-wrap:wrap; }
    .vd-card-head h5, .vd-card-head h6 { margin:0; color:var(--vd-ink); font-weight:800; }
    .vd-card-head p { margin:.25rem 0 0; color:var(--vd-muted); font-size:.82rem; }
    .vd-kpis { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:12px; margin-top:18px; }
    .vd-kpi { border-radius:18px; padding:14px; position:relative; overflow:hidden; color:#fff; min-height:118px; box-shadow:inset 0 1px 0 rgba(255,255,255,.15); }
    .vd-kpi::after { content:""; position:absolute; width:84px; height:84px; border-radius:50%; right:-18px; top:-18px; background:rgba(255,255,255,.12); }
    .vd-kpi .icon { width:38px; height:38px; border-radius:12px; background:rgba(255,255,255,.14); display:inline-flex; align-items:center; justify-content:center; margin-bottom:18px; }
    .vd-kpi .label { font-size:.75rem; opacity:.82; font-weight:700; }
    .vd-kpi .value { font-size:1.7rem; font-weight:900; line-height:1; margin-top:6px; }
    .vd-kpi .meta { font-size:.72rem; opacity:.82; margin-top:8px; }
    .vd-primary { background:linear-gradient(135deg, #2563eb, #1d4ed8); }
    .vd-info { background:linear-gradient(135deg, #0891b2, #0ea5e9); }
    .vd-warning { background:linear-gradient(135deg, #d97706, #f59e0b); }
    .vd-danger { background:linear-gradient(135deg, #dc2626, #f97316); }
    .vd-success { background:linear-gradient(135deg, #16a34a, #22c55e); }
    .vd-funnel { display:grid; grid-template-columns:repeat(6, minmax(0,1fr)); gap:12px; }
    .vd-stage { border-radius:18px; padding:14px 10px; background:linear-gradient(180deg, #fff, #f8fafc); border:1px solid #dbe5f1; text-align:center; }
    .vd-stage .count { font-size:1.55rem; font-weight:900; color:var(--vd-ink); line-height:1; }
    .vd-stage .name { margin-top:8px; font-size:.72rem; font-weight:800; color:var(--vd-muted); text-transform:uppercase; letter-spacing:.06em; }
    .vd-action-list { display:grid; gap:12px; }
    .vd-action-item { display:flex; align-items:center; justify-content:space-between; gap:12px; border-radius:16px; padding:14px; border:1px solid #e2e8f0; background:#fff; }
    .vd-action-copy strong { display:block; font-size:.85rem; color:var(--vd-ink); }
    .vd-action-copy span { display:block; font-size:.73rem; color:var(--vd-muted); margin-top:2px; }
    .vd-badge { min-width:38px; height:38px; padding:0 11px; border-radius:999px; display:inline-flex; align-items:center; justify-content:center; color:#fff; font-size:.85rem; font-weight:900; }
    .bd-primary { background:#2563eb; } .bd-info { background:#0891b2; } .bd-warning { background:#d97706; } .bd-danger { background:#dc2626; } .bd-success { background:#16a34a; } .bd-dark { background:#334155; }
    .vd-table { width:100%; border-collapse:separate; border-spacing:0 8px; }
    .vd-table th { color:var(--vd-muted); font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; padding:0 10px 4px; }
    .vd-table td { background:#fff; border-top:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0; padding:12px 10px; font-size:.8rem; color:var(--vd-ink); }
    .vd-table td:first-child { border-left:1px solid #e2e8f0; border-radius:14px 0 0 14px; }
    .vd-table td:last-child { border-right:1px solid #e2e8f0; border-radius:0 14px 14px 0; }
    .vd-chip { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:4px 9px; font-size:.68rem; font-weight:800; background:#eff6ff; color:#1d4ed8; }
    @media (max-width: 991.98px) { .vd-grid, .vd-kpis, .vd-funnel { grid-template-columns:1fr 1fr; } }
    @media (max-width: 575.98px) { .vd-grid, .vd-kpis, .vd-funnel { grid-template-columns:1fr; } .vd-title { font-size:1.6rem; } }
</style>

<div class="vd-shell">
    <div class="container-xxl">
        <section class="vd-hero">
            <div class="vd-hero-top">
                <div>
                    <div class="vd-eyebrow">Vendor Dashboard Demo</div>
                    <h1 class="vd-title">Increase vendor productivity without losing sight of the lead pipeline.</h1>
                    <p class="vd-copy">This demo combines live-style KPIs, a simple funnel, and a focused action queue so vendors can see what matters and move faster on the next best task.</p>
                </div>
                <div class="vd-actions">
                    <a href="<?= site_url('leads') ?>" class="btn btn-light text-primary"><i class="fas fa-list me-1"></i> Open Leads</a>
                    <a href="<?= site_url('leads') ?>" class="btn btn-outline-light"><i class="fas fa-phone-volume me-1"></i> Add Follow-up</a>
                    <a href="<?= site_url('leads/sales') ?>" class="btn btn-outline-light"><i class="fas fa-chart-line me-1"></i> View Sales Leads</a>
                    <a href="<?= site_url('dashboard') ?>" class="btn btn-outline-light"><i class="fas fa-arrow-left me-1"></i> Back to Dashboard</a>
                </div>
            </div>

            <div class="vd-kpis">
                <?php foreach ($demoMetrics as $metric): ?>
                    <div class="vd-kpi vd-<?= esc($metric['tone']) ?>">
                        <div class="icon"><i class="<?= esc($metric['icon']) ?>"></i></div>
                        <div class="label"><?= esc($metric['label']) ?></div>
                        <div class="value"><?= number_format((float) $metric['value']) ?></div>
                        <div class="meta"><?= esc($metric['delta']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="vd-grid">
            <div class="vd-stack">
                <section class="vd-card">
                    <div class="vd-card-head">
                        <div>
                            <h5>Lead Funnel Snapshot</h5>
                            <p>High-level visibility into how vendor-owned leads are moving right now.</p>
                        </div>
                        <span class="vd-chip"><i class="fas fa-arrow-trend-up"></i> Healthy movement this week</span>
                    </div>
                    <div class="vd-funnel">
                        <?php foreach ($demoPipeline as $stage): ?>
                            <div class="vd-stage">
                                <div class="count"><?= number_format((float) $stage['count']) ?></div>
                                <div class="name"><?= esc($stage['label']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="vd-card">
                    <div class="vd-card-head">
                        <div>
                            <h5>Urgent Lead Queue</h5>
                            <p>The leads most likely to improve daily productivity if handled first.</p>
                        </div>
                        <a href="<?= site_url('leads') ?>" class="btn btn-sm btn-outline-primary">Open full list</a>
                    </div>
                    <div class="table-responsive">
                        <table class="vd-table">
                            <thead>
                                <tr>
                                    <th>Lead</th>
                                    <th>Stage</th>
                                    <th>Next Action</th>
                                    <th>Why Now</th>
                                    <th>Owner</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demoUrgentRows as $row): ?>
                                    <tr>
                                        <td><strong><?= esc($row['lead_ref']) ?></strong><br><span class="text-muted small"><?= esc($row['customer']) ?></span></td>
                                        <td><span class="vd-chip"><?= esc($row['stage']) ?></span></td>
                                        <td><?= esc($row['next_action']) ?></td>
                                        <td><?= esc($row['reason']) ?></td>
                                        <td><?= esc($row['owner']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="vd-stack">
                <section class="vd-card">
                    <div class="vd-card-head">
                        <div>
                            <h6>Action Queue</h6>
                            <p>Work buckets designed to reduce delay and surface the next move.</p>
                        </div>
                    </div>
                    <div class="vd-action-list">
                        <?php foreach ($demoActions as $action): ?>
                            <div class="vd-action-item">
                                <div class="vd-action-copy">
                                    <strong><?= esc($action['label']) ?></strong>
                                    <span><?= esc($action['detail']) ?></span>
                                </div>
                                <span class="vd-badge bd-<?= esc($action['tone']) ?>"><?= number_format((float) $action['count']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="vd-card">
                    <div class="vd-card-head">
                        <div>
                            <h6>Quick Actions</h6>
                            <p>Shortcuts a vendor team is likely to use all day.</p>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="<?= site_url('leads') ?>" class="btn btn-primary"><i class="fas fa-list me-1"></i> Open Leads</a>
                        <a href="<?= site_url('leads') ?>" class="btn btn-outline-warning"><i class="fas fa-phone me-1"></i> Add Follow-up</a>
                        <a href="<?= site_url('leads/sales') ?>" class="btn btn-outline-success"><i class="fas fa-chart-line me-1"></i> View Sales Leads</a>
                        <a href="<?= site_url('dashboard/vendor-demo') ?>" class="btn btn-outline-secondary"><i class="fas fa-file-export me-1"></i> Export Demo Snapshot</a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
