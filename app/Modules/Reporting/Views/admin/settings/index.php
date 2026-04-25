<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="rs-hero">
        <div class="rs-hero__inner">
            <div class="d-flex align-items-center gap-3">
                <div class="rs-hero__icon">
                    <i class="fas fa-cog"></i>
                </div>
                <div>
                    <h4 class="rs-hero__title">Reporting Settings</h4>
                    <p class="rs-hero__sub">
                        <a href="<?= site_url('reporting/admin/') ?>" class="rs-back-link">
                            <i class="fas fa-arrow-left me-1"></i>Report Builder
                        </a>
                        &mdash; Manage data sources, columns, metrics &amp; joins
                    </p>
                </div>
            </div>
            <button type="button" class="btn btn-sm rs-btn rs-btn--primary" onclick="openSourceForm(0)">
                <i class="fas fa-plus"></i> Add Data Source
            </button>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible"><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible"><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php
        $grouped = [];
        foreach ($sources as $s) {
            $cat = $s['category'] ?: 'General';
            $grouped[$cat][] = $s;
        }
        ksort($grouped);
    ?>

    <?php if (empty($sources)): ?>
        <div class="rs-empty">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                <rect x="12" y="16" width="40" height="32" rx="4" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                <circle cx="32" cy="32" r="6" stroke="#d5d0e5" stroke-width="1.5"/>
                <line x1="32" y1="26" x2="32" y2="22" stroke="#d5d0e5" stroke-width="1.5"/>
                <line x1="32" y1="42" x2="32" y2="38" stroke="#d5d0e5" stroke-width="1.5"/>
            </svg>
            <h6>No Data Sources</h6>
            <p>Click "Add Data Source" to create your first one.</p>
        </div>
    <?php else: ?>
        <?php $catIdx = 0; foreach ($grouped as $category => $items): ?>
            <div class="rs-cat" style="animation-delay:<?= $catIdx * 80 ?>ms">
                <h6 class="rs-cat__label"><?= esc($category) ?></h6>
                <div class="row g-3 mb-2">
                    <?php foreach ($items as $idx => $s): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="rs-card <?= $s['is_active'] ? '' : 'rs-card--inactive' ?>" style="animation-delay:<?= ($catIdx * 80) + ($idx * 50) ?>ms">
                                <div class="rs-card__body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <a href="<?= site_url('reporting/admin/settings/source/' . $s['id']) ?>" class="rs-card__name">
                                                <?= esc($s['label']) ?>
                                            </a>
                                            <?php if (!$s['is_active']): ?>
                                                <span class="rs-pill rs-pill--muted ms-1">Inactive</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dropdown">
                                            <button class="rs-card__menu" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item" href="<?= site_url('reporting/admin/settings/source/' . $s['id']) ?>">
                                                        <i class="fas fa-columns me-2"></i>Manage Columns/Metrics
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="openSourceForm(<?= $s['id'] ?>)">
                                                        <i class="fas fa-pen me-2"></i>Edit Source
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="toggleSource(<?= $s['id'] ?>)">
                                                        <i class="fas fa-toggle-<?= $s['is_active'] ? 'on' : 'off' ?> me-2"></i>
                                                        <?= $s['is_active'] ? 'Deactivate' : 'Activate' ?>
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteSource(<?= $s['id'] ?>, '<?= esc($s['label'], 'js') ?>')">
                                                        <i class="fas fa-trash me-2"></i>Delete
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <code class="rs-code"><?= esc($s['table_name']) ?></code>
                                        <span class="rs-pill rs-pill--blue ms-1"><?= esc($s['alias']) ?></span>
                                    </div>

                                    <?php if ($s['description']): ?>
                                        <p class="rs-card__desc"><?= esc($s['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="rs-card__foot">
                                    <div class="d-flex gap-3">
                                        <small class="rs-stat" title="Columns">
                                            <i class="fas fa-columns" style="color:var(--bs-primary,#8c57ff)"></i>
                                            <span><?= (int) $s['column_count'] ?></span>
                                        </small>
                                        <small class="rs-stat" title="Metrics">
                                            <i class="fas fa-calculator" style="color:#16b1ff"></i>
                                            <span><?= (int) $s['metric_count'] ?></span>
                                        </small>
                                        <small class="rs-stat" title="Joins">
                                            <i class="fas fa-link" style="color:#ffb400"></i>
                                            <span><?= (int) $s['join_count'] ?></span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php $catIdx++; endforeach; ?>
    <?php endif; ?>
</div>

<style>
/* ── Hero ── */
.rs-hero {
    background: linear-gradient(135deg, #f8f7ff, #f0edff, #ebe6ff);
    border-radius: 14px;
    padding: 10px 15px;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}
.rs-hero::after {
    content: '';
    position: absolute;
    bottom: -40px; right: 20px;
    width: 100px; height: 100px;
    border-radius: 50%;
    background: var(--bs-primary, #8c57ff);
    opacity: .05;
}
.rs-hero__inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    position: relative;
}
.rs-hero__icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--bs-primary, #8c57ff), #a78bfa);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .95rem;
    flex-shrink: 0;
}
.rs-hero__title {
    font-weight: 800;
    font-size: 1.2rem;
    margin: 0;
    letter-spacing: -.3px;
    color: var(--bs-heading-color);
}
.rs-hero__sub {
    font-size: .78rem;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 2px 0 0;
}
.rs-back-link {
    color: var(--bs-secondary-color, #aba8b1);
    text-decoration: none;
    transition: color .15s;
}
.rs-back-link:hover { color: var(--bs-primary, #8c57ff); }

/* ── Buttons ── */
.rs-btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: .78rem;
    padding: 7px 16px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .2s;
    border: none;
}
.rs-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,0,0,.1); }
.rs-btn--primary { background: var(--bs-primary, #8c57ff); color: #fff; }
.rs-btn--primary:hover { background: #7a48e6; color: #fff; }

/* ── Category ── */
@keyframes rsCatIn {
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: translateY(0); }
}
.rs-cat { animation: rsCatIn .35s ease both; }
.rs-cat__label {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 20px 0 12px;
}

/* ── Cards ── */
@keyframes rsCardIn {
    from { opacity: 0; transform: translateY(12px); }
    to   { opacity: 1; transform: translateY(0); }
}
.rs-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    box-shadow: 0 1px 4px rgba(46, 38, 61, .04);
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: all .25s cubic-bezier(.25,.8,.25,1);
    animation: rsCardIn .35s ease both;
}
.rs-card:hover {
    border-color: var(--bs-primary-border-subtle, #ddcdff);
    box-shadow: 0 6px 24px rgba(46, 38, 61, .1);
    transform: translateY(-2px);
}
.rs-card--inactive { opacity: .55; }
.rs-card__body { padding: 16px 16px 10px; flex: 1; }
.rs-card__name {
    font-weight: 700;
    font-size: .86rem;
    color: var(--bs-heading-color);
    text-decoration: none;
    transition: color .15s;
}
.rs-card__name:hover { color: var(--bs-primary, #8c57ff); }
.rs-card__desc {
    font-size: .74rem;
    color: var(--bs-secondary-color);
    margin: 0;
    line-height: 1.45;
}
.rs-card__menu {
    width: 28px; height: 28px;
    border-radius: 6px;
    border: 1px solid #eee;
    background: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .65rem;
    color: var(--bs-secondary-color);
    cursor: pointer;
    transition: all .15s;
}
.rs-card__menu:hover { color: var(--bs-primary); border-color: var(--bs-primary-border-subtle); }
.rs-card__foot {
    padding: 10px 16px;
    border-top: 1px solid #f5f5f5;
}
.rs-stat {
    display: flex;
    align-items: center;
    gap: 4px;
    color: var(--bs-secondary-color);
    font-size: .72rem;
}
.rs-stat i { font-size: .65rem; }
.rs-stat span { font-weight: 600; }

/* ── Code & Pills ── */
.rs-code {
    font-size: .72rem;
    background: rgba(140, 87, 255, .06);
    padding: 2px 7px;
    border-radius: 5px;
    color: var(--bs-heading-color);
}
.rs-pill {
    font-size: .6rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
    padding: 2px 7px;
    border-radius: 5px;
    display: inline-flex;
    align-items: center;
}
.rs-pill--blue { background: #daf3ff; color: #0c7dba; }
.rs-pill--muted { background: #f1f1f4; color: #6d6777; }

/* ── Empty ── */
.rs-empty {
    text-align: center;
    padding: 50px 20px;
    background: #fff;
    border-radius: 14px;
    border: 2px dashed #e8e6ee;
}
.rs-empty h6 { margin: 16px 0 4px; font-weight: 700; color: var(--bs-heading-color); }
.rs-empty p { font-size: .8rem; color: var(--bs-secondary-color); margin: 0; }

/* ── Dark ── */
[data-bs-theme=dark] .rs-hero { background: linear-gradient(135deg, #2f2b47, #352f52); }
[data-bs-theme=dark] .rs-card { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rs-card:hover { border-color: rgba(255,255,255,.12); box-shadow: 0 6px 24px rgba(0,0,0,.2); }
[data-bs-theme=dark] .rs-card__foot { border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rs-card__menu { background: transparent; border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .rs-code { background: rgba(140,87,255,.1); }
[data-bs-theme=dark] .rs-pill--blue { background: rgba(22,177,255,.12); color: #5cc8ff; }
[data-bs-theme=dark] .rs-pill--muted { background: rgba(255,255,255,.06); color: #b0acc7; }
[data-bs-theme=dark] .rs-empty { background: var(--bs-body-bg); border-color: rgba(255,255,255,.1); }

@media (max-width: 575px) {
    .rs-hero { padding: 16px 18px; }
    .rs-hero__title { font-size: 1.05rem; }
    .rs-hero__inner { flex-direction: column; align-items: flex-start; }
}
</style>

<script>
var SETTINGS_BASE = base_url + 'reporting/admin/settings/';

function openSourceForm(id) {
    var url = SETTINGS_BASE + 'sources/form' + (id ? '?id=' + id : '');
    AppOffcanvas.open({
        title: id ? 'Edit Data Source' : 'Add Data Source',
        url: url,
        size: '40%',
        onSuccess: function() { location.reload(); }
    });
}

function toggleSource(id) {
    $.post(SETTINGS_BASE + 'sources/toggle', {id: id, [csrfName]: csrfHash}, function(res) {
        if (res.csrf_token_value) csrfHash = res.csrf_token_value;
        if (res.error === 'No') location.reload();
        else alert(res.message || 'Failed');
    }, 'json');
}

function deleteSource(id, label) {
    if (!confirm('Delete data source "' + label + '" and all its columns, metrics & joins?')) return;
    $.post(SETTINGS_BASE + 'sources/delete', {id: id, [csrfName]: csrfHash}, function(res) {
        if (res.csrf_token_value) csrfHash = res.csrf_token_value;
        if (res.error === 'No') location.reload();
        else alert(res.message || 'Failed');
    }, 'json');
}
</script>

<?= $this->endSection() ?>
