<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Hero -->
    <div class="sd-hero">
        <div class="sd-hero__inner">
            <div class="d-flex align-items-center gap-3">
                <div class="sd-hero__icon">
                    <i class="fas fa-mouse-pointer"></i>
                </div>
                <div>
                    <h4 class="sd-hero__title">Row Actions</h4>
                    <p class="sd-hero__sub">
                        <a href="<?= site_url('reporting/admin/settings/') ?>" class="sd-back-link">
                            <i class="fas fa-arrow-left me-1"></i>Settings
                        </a>
                        &mdash;
                        <a href="<?= site_url('reporting/admin/settings/sources/' . $source['id']) ?>" class="sd-back-link">
                            <?= esc($source['label'] ?? $source['name']) ?>
                        </a>
                        &mdash; Configure actions available on report table rows
                    </p>
                </div>
            </div>
            <button type="button" class="btn btn-sm sd-btn sd-btn--primary btn-add-row-action" data-source-id="<?= $source_id ?>">
                <i class="fas fa-plus me-1"></i> Add Action
            </button>
        </div>
    </div>

    <!-- Actions Table -->
    <div class="sd-card-wrap">
        <?php if (empty($actions)): ?>
            <div class="sd-empty">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                    <rect x="8" y="10" width="32" height="28" rx="3" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                    <line x1="14" y1="20" x2="34" y2="20" stroke="#d5d0e5" stroke-width="1.5"/>
                    <line x1="14" y1="26" x2="28" y2="26" stroke="#d5d0e5" stroke-width="1.5"/>
                </svg>
                <p>No row actions configured for this source.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0 sd-table">
                    <thead>
                        <tr>
                            <th style="width:50px">#</th>
                            <th>Key</th>
                            <th>Label</th>
                            <th>URL Template</th>
                            <th>Icon</th>
                            <th>Target</th>
                            <th>Required Columns</th>
                            <th>Permission</th>
                            <th style="width:70px">Status</th>
                            <th style="width:100px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($actions as $i => $a): ?>
                            <?php
                                $reqCols = is_string($a['required_columns'] ?? '')
                                    ? (json_decode($a['required_columns'], true) ?: [])
                                    : ($a['required_columns'] ?? []);
                            ?>
                            <tr class="sd-row <?= ($a['is_active'] ?? 1) ? '' : 'opacity-50' ?>" style="animation-delay:<?= $i * 30 ?>ms">
                                <td class="sd-table__num"><?= (int)($a['sort_order'] ?? 0) ?></td>
                                <td><code class="sd-code" style="font-size:.72rem"><?= esc($a['action_key']) ?></code></td>
                                <td class="fw-semibold" style="font-size:.8rem"><?= esc($a['label']) ?></td>
                                <td class="small text-truncate" style="max-width:200px">
                                    <code class="text-muted"><?= esc($a['url_template']) ?></code>
                                </td>
                                <td>
                                    <?php if (!empty($a['icon'])): ?>
                                        <i class="<?= esc($a['icon']) ?> me-1"></i>
                                        <small class="text-muted"><?= esc($a['icon']) ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">—</small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="sd-pill sd-pill--<?= $a['target'] === '_blank' ? 'blue' : 'muted' ?>"><?= esc($a['target']) ?></span></td>
                                <td>
                                    <?php if (!empty($reqCols)): ?>
                                        <?php foreach ($reqCols as $col): ?>
                                            <span class="sd-pill sd-pill--muted"><?= esc($col) ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <small class="text-muted">—</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($a['required_permission'])): ?>
                                        <span class="sd-pill sd-pill--amber"><?= esc($a['required_permission']) ?></span>
                                    <?php else: ?>
                                        <small class="text-muted">—</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($a['is_active'] ?? 1): ?>
                                        <span class="sd-pill sd-pill--green">Active</span>
                                    <?php else: ?>
                                        <span class="sd-pill sd-pill--muted">Off</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="sd-act btn-edit-row-action" data-id="<?= $a['id'] ?>" title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" class="sd-act sd-act--danger btn-delete-row-action" data-id="<?= $a['id'] ?>" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.sd-hero {
    background: linear-gradient(135deg, #f8f7ff, #f0edff, #ebe6ff);
    border-radius: 14px;
    padding: 22px 28px;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
}
.sd-hero::after {
    content: '';
    position: absolute;
    top: -30px; right: -20px;
    width: 110px; height: 110px;
    border-radius: 50%;
    background: var(--bs-primary, #8c57ff);
    opacity: .05;
}
.sd-hero__inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    position: relative;
}
.sd-hero__icon {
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
.sd-hero__title {
    font-weight: 800;
    font-size: 1.2rem;
    margin: 0;
    letter-spacing: -.3px;
    color: var(--bs-heading-color);
}
.sd-hero__sub {
    font-size: .78rem;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 2px 0 0;
}
.sd-back-link {
    color: var(--bs-secondary-color);
    text-decoration: none;
    transition: color .15s;
}
.sd-back-link:hover { color: var(--bs-primary, #8c57ff); }
.sd-card-wrap {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 12px;
    box-shadow: 0 1px 4px rgba(46, 38, 61, .04);
    overflow: hidden;
}
.sd-table thead th {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    color: var(--bs-secondary-color, #aba8b1);
    background: #fafafa;
    padding: .55rem .75rem;
    white-space: nowrap;
    border-bottom: 1.5px solid #eee;
}
.sd-table tbody td {
    font-size: .8rem;
    padding: .5rem .75rem;
    vertical-align: middle;
    border-bottom: 1px solid #f5f5f5;
}
.sd-table__num { color: var(--bs-secondary-color); font-size: .72rem; font-weight: 600; }
@keyframes sdRowIn {
    from { opacity: 0; transform: translateX(-6px); }
    to   { opacity: 1; transform: translateX(0); }
}
.sd-row { animation: sdRowIn .3s ease both; }
.sd-row:hover { background: #faf9ff; }
.sd-btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: .76rem;
    padding: 6px 14px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all .2s;
    border: none;
}
.sd-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,0,0,.1); }
.sd-btn--primary { background: var(--bs-primary, #8c57ff); color: #fff; }
.sd-btn--primary:hover { background: #7a48e6; color: #fff; }
.sd-act {
    width: 28px; height: 28px;
    border-radius: 7px;
    border: 1.5px solid #e8e6ee;
    background: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .62rem;
    color: var(--bs-secondary-color);
    cursor: pointer;
    transition: all .15s;
}
.sd-act:hover { color: var(--bs-primary); border-color: var(--bs-primary-border-subtle); background: #faf9ff; }
.sd-act--danger:hover { color: #ff4c51; border-color: #ffc9cb; background: #fff5f5; }
.sd-pill {
    font-size: .6rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
    padding: 2px 7px;
    border-radius: 5px;
    display: inline-flex;
    align-items: center;
}
.sd-pill--green { background: #e4f7d6; color: #2d8a0f; }
.sd-pill--blue { background: #daf3ff; color: #0c7dba; }
.sd-pill--amber { background: #fff3cd; color: #d49700; }
.sd-pill--muted { background: #f1f1f4; color: #6d6777; }
.sd-code {
    font-size: .74rem;
    background: rgba(140, 87, 255, .06);
    padding: 2px 7px;
    border-radius: 5px;
    color: var(--bs-heading-color);
}
.sd-empty {
    text-align: center;
    padding: 36px 20px;
}
.sd-empty p { font-size: .8rem; color: var(--bs-secondary-color); margin: 12px 0 0; }

[data-bs-theme=dark] .sd-hero { background: linear-gradient(135deg, #2f2b47, #352f52); }
[data-bs-theme=dark] .sd-card-wrap { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .sd-table thead th { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .sd-table tbody td { border-color: rgba(255,255,255,.04); }
[data-bs-theme=dark] .sd-row:hover { background: rgba(140,87,255,.04); }
[data-bs-theme=dark] .sd-act { background: transparent; border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .sd-code { background: rgba(140,87,255,.1); }
[data-bs-theme=dark] .sd-pill--green { background: rgba(86,202,0,.1); color: #7ae44a; }
[data-bs-theme=dark] .sd-pill--blue { background: rgba(22,177,255,.12); color: #5cc8ff; }
[data-bs-theme=dark] .sd-pill--amber { background: rgba(255,180,0,.12); color: #ffcc4d; }
[data-bs-theme=dark] .sd-pill--muted { background: rgba(255,255,255,.06); color: #b0acc7; }

@media (max-width: 575px) {
    .sd-hero { padding: 16px 18px; }
    .sd-hero__title { font-size: 1.05rem; }
    .sd-hero__inner { flex-direction: column; align-items: flex-start; }
}
</style>

<script>
var SOURCE_ID     = <?= (int) $source['id'] ?>;
var SETTINGS_BASE = base_url + 'reporting/admin/settings/';

$(document).on('click', '.btn-add-row-action', function() {
    var url = SETTINGS_BASE + 'row-actions/form?source_id=' + SOURCE_ID;
    AppOffcanvas.open({
        title: 'Add Row Action',
        url: url,
        size: '45%',
        onSuccess: function() { location.reload(); }
    });
});

$(document).on('click', '.btn-edit-row-action', function() {
    var id = $(this).data('id');
    var url = SETTINGS_BASE + 'row-actions/form?id=' + id + '&source_id=' + SOURCE_ID;
    AppOffcanvas.open({
        title: 'Edit Row Action',
        url: url,
        size: '45%',
        onSuccess: function() { location.reload(); }
    });
});

$(document).on('click', '.btn-delete-row-action', function() {
    var id = $(this).data('id');
    if (!confirm('Delete this row action? This cannot be undone.')) return;
    $.post(SETTINGS_BASE + 'row-actions/delete', {id: id, [csrfName]: csrfHash}, function(res) {
        if (res.csrf_token_value) csrfHash = res.csrf_token_value;
        if (res.error === 'No') location.reload();
        else alert(res.message || 'Failed');
    }, 'json');
});
</script>

<?= $this->endSection() ?>
