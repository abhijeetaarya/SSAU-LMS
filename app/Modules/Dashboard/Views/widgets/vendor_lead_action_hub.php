<?php
$metrics    = $data['metrics'] ?? [];
$pipeline   = $data['pipeline'] ?? [];
$actions    = $data['actions'] ?? [];
$urgentRows = $data['urgent_rows'] ?? [];
$widgetId   = $widget['id'] ?? 0;
?>

<style>
    .vah-shell { display:grid; grid-template-columns:1.35fr .85fr; gap:12px; }
    .vah-stack { display:grid; gap:12px; }
    .vah-panel { background:linear-gradient(180deg, rgba(255,255,255,.96), rgba(248,250,252,.98)); border:1px solid rgba(148,163,184,.18); border-radius:16px; padding:14px; box-shadow:0 12px 28px rgba(15,23,42,.06); }
    .vah-hero { background:radial-gradient(circle at top right, rgba(59,130,246,.16), transparent 30%), linear-gradient(135deg, #0f172a, #1d4ed8 58%, #38bdf8); color:#fff; border:none; }
    .vah-eyebrow { font-size:.72rem; letter-spacing:.12em; text-transform:uppercase; opacity:.78; font-weight:700; }
    .vah-title { font-size:1.3rem; font-weight:800; margin:.35rem 0 .25rem; }
    .vah-copy { font-size:.82rem; opacity:.82; margin-bottom:1rem; }
    .vah-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; }
    .vah-kpi { background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.14); border-radius:14px; padding:12px; color:inherit; text-decoration:none; backdrop-filter:blur(6px); transition:transform .18s ease, box-shadow .18s ease; }
    .vah-kpi:hover { transform:translateY(-2px); box-shadow:0 14px 24px rgba(2,6,23,.18); color:#fff; }
    .vah-kpi-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
    .vah-kpi-icon { width:34px; height:34px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; background:rgba(255,255,255,.16); font-size:.9rem; }
    .vah-kpi-label { font-size:.72rem; opacity:.78; font-weight:600; }
    .vah-kpi-value { font-size:1.45rem; font-weight:800; line-height:1; }
    .vah-kpi-meta { font-size:.72rem; margin-top:5px; opacity:.8; }
    .vah-section-head { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px; }
    .vah-section-head h6 { margin:0; font-size:.92rem; font-weight:800; color:#0f172a; }
    .vah-section-note { font-size:.72rem; color:#64748b; }
    .vah-pipeline { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:10px; }
    .vah-stage { display:block; padding:12px 10px; border-radius:14px; text-decoration:none; color:#0f172a; background:#f8fafc; border:1px solid #e2e8f0; transition:transform .18s ease, border-color .18s ease; }
    .vah-stage:hover { transform:translateY(-2px); border-color:#93c5fd; color:#0f172a; }
    .vah-stage-count { font-size:1.15rem; font-weight:800; line-height:1; margin-bottom:4px; }
    .vah-stage-label { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700; }
    .vah-actions { display:grid; gap:10px; }
    .vah-action { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 14px; border-radius:14px; text-decoration:none; border:1px solid #e2e8f0; background:#fff; color:#0f172a; }
    .vah-action:hover { border-color:#93c5fd; color:#0f172a; }
    .vah-action-copy strong { display:block; font-size:.84rem; font-weight:700; }
    .vah-action-copy span { display:block; font-size:.72rem; color:#64748b; margin-top:2px; }
    .vah-pill { min-width:34px; height:34px; padding:0 10px; border-radius:999px; display:inline-flex; align-items:center; justify-content:center; font-size:.84rem; font-weight:800; color:#fff; }
    .vah-table { width:100%; border-collapse:separate; border-spacing:0 8px; }
    .vah-table th { font-size:.68rem; color:#64748b; text-transform:uppercase; letter-spacing:.05em; font-weight:800; padding:0 10px 2px; }
    .vah-table td { background:#fff; border-top:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0; padding:11px 10px; font-size:.8rem; vertical-align:middle; }
    .vah-table td:first-child { border-left:1px solid #e2e8f0; border-radius:12px 0 0 12px; }
    .vah-table td:last-child { border-right:1px solid #e2e8f0; border-radius:0 12px 12px 0; }
    .vah-link { color:#1d4ed8; font-weight:700; text-decoration:none; }
    .vah-chip { display:inline-flex; align-items:center; gap:6px; padding:4px 9px; border-radius:999px; font-size:.68rem; font-weight:700; }
    .vah-muted { color:#64748b; }
    .vah-empty { text-align:center; padding:34px 12px; color:#64748b; }
    .tone-primary { background:#dbeafe; color:#1d4ed8; }
    .pill-primary { background:#2563eb; }
    .pill-info { background:#0891b2; }
    .pill-warning { background:#d97706; }
    .pill-danger { background:#dc2626; }
    .pill-success { background:#16a34a; }
    .pill-secondary { background:#7c3aed; }
    .pill-dark { background:#334155; }
    @media (max-width: 991.98px) { .vah-shell, .vah-kpis, .vah-pipeline { grid-template-columns:1fr 1fr; } }
    @media (max-width: 575.98px) { .vah-shell, .vah-kpis, .vah-pipeline { grid-template-columns:1fr; } }
</style>

<?php if (empty($metrics) && empty($pipeline) && empty($actions) && empty($urgentRows)): ?>
    <div class="vah-empty">
        <i class="fas fa-inbox fa-2x d-block mb-2 opacity-50"></i>
        No vendor lead data available yet.
    </div>
<?php else: ?>
    <div class="vah-shell" id="vah-<?= (int) $widgetId ?>">
        <div class="vah-stack">
            <section class="vah-panel vah-hero">
                <div class="vah-eyebrow">Vendor Command Center</div>
                <div class="vah-title">Lead visibility with a clear next action</div>
                <div class="vah-copy">Track pipeline movement, jump into urgent callbacks, and keep the vendor team focused on high-intent leads.</div>
                <div class="vah-kpis">
                    <?php foreach ($metrics as $metric): ?>
                        <a href="<?= esc($metric['click_url'] ?? 'javascript:void(0)') ?>" class="vah-kpi">
                            <div class="vah-kpi-top">
                                <span class="vah-kpi-label"><?= esc($metric['label'] ?? '') ?></span>
                                <span class="vah-kpi-icon"><i class="<?= esc($metric['icon'] ?? 'fas fa-chart-line') ?>"></i></span>
                            </div>
                            <div class="vah-kpi-value"><?= number_format((float) ($metric['value'] ?? 0)) ?></div>
                            <div class="vah-kpi-meta">Open filtered lead view</div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="vah-panel">
                <div class="vah-section-head">
                    <h6>Pipeline Snapshot</h6>
                    <span class="vah-section-note">Current vendor-owned lead stages</span>
                </div>
                <div class="vah-pipeline">
                    <?php foreach ($pipeline as $stage): ?>
                        <a href="<?= esc($stage['click_url'] ?? 'javascript:void(0)') ?>" class="vah-stage">
                            <div class="vah-stage-count"><?= number_format((float) ($stage['count'] ?? 0)) ?></div>
                            <div class="vah-stage-label"><?= esc($stage['label'] ?? '') ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="vah-panel">
                <div class="vah-section-head">
                    <h6>Urgent Lead Queue</h6>
                    <span class="vah-section-note">Shortest path to today's productivity wins</span>
                </div>
                <?php if (empty($urgentRows)): ?>
                    <div class="vah-empty py-3">No urgent leads match the current filters.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="vah-table">
                            <thead>
                                <tr>
                                    <th>Lead</th>
                                    <th>Stage</th>
                                    <th>Next Action</th>
                                    <th>Age</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($urgentRows as $row): ?>
                                    <tr>
                                        <td>
                                            <a class="vah-link" href="<?= esc($row['click_url'] ?? 'javascript:void(0)') ?>">
                                                #<?= esc((string) ($row['lead_id'] ?? '0')) ?> <?= esc($row['customer_name'] ?? '') ?>
                                            </a>
                                        </td>
                                        <td><span class="vah-chip tone-primary"><?= esc($row['stage'] ?? '-') ?></span></td>
                                        <td><?= esc($row['next_action_date'] ?? '-') ?></td>
                                        <td class="vah-muted"><?= esc($row['staleness'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="vah-stack">
            <section class="vah-panel">
                <div class="vah-section-head">
                    <h6>Action Buckets</h6>
                    <span class="vah-section-note">Prioritized by urgency</span>
                </div>
                <div class="vah-actions">
                    <?php foreach ($actions as $action): ?>
                        <a href="<?= esc($action['click_url'] ?? 'javascript:void(0)') ?>" class="vah-action">
                            <div class="vah-action-copy">
                                <strong><?= esc($action['label'] ?? '') ?></strong>
                                <span>Open filtered list</span>
                            </div>
                            <span class="vah-pill pill-<?= esc($action['tone'] ?? 'primary') ?>"><?= number_format((float) ($action['count'] ?? 0)) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="vah-panel">
                <div class="vah-section-head">
                    <h6>Quick Actions</h6>
                    <span class="vah-section-note">Fast access to common vendor workflows</span>
                </div>
                <div class="d-grid gap-2">
                    <a href="<?= esc(site_url('leads')) ?>" class="btn btn-primary btn-sm"><i class="fas fa-list me-1"></i> Open Leads</a>
                    <a href="<?= esc(site_url('leads')) ?>" class="btn btn-outline-warning btn-sm"><i class="fas fa-phone-volume me-1"></i> Add Follow-up</a>
                    <a href="<?= esc(site_url('leads/sales')) ?>" class="btn btn-outline-success btn-sm"><i class="fas fa-chart-line me-1"></i> View Sales Leads</a>
                    <a href="<?= esc(site_url('dashboard/vendor-demo')) ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-up-right-from-square me-1"></i> View Demo</a>
                </div>
            </section>
        </aside>
    </div>
<?php endif; ?>
