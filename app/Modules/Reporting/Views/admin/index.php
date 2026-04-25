<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="rb-hero">
        <div class="rb-hero__inner">
            <div>
                <h4 class="rb-hero__title">Report Builder</h4>
                <p class="rb-hero__sub">Create, edit and manage dynamic report definitions</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('reporting/admin/schedules') ?>" class="btn btn-sm rb-btn rb-btn--outline">
                    <i class="fas fa-clock"></i> Schedules
                </a>
                <a href="<?= site_url('reporting/admin/settings/') ?>" class="btn btn-sm rb-btn rb-btn--outline">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <a href="<?= site_url('reporting/admin/create') ?>" class="btn btn-sm rb-btn rb-btn--primary">
                    <i class="fas fa-plus"></i> New Report
                </a>
            </div>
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

    <div class="rb-list-card">
        <div class="table-responsive">
            <table class="table mb-0 rb-table">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th>Report</th>
                        <th>Source</th>
                        <th>Access</th>
                        <th>Created</th>
                        <th style="width:150px" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="rb-empty-row">
                                    <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                                        <rect x="8" y="10" width="32" height="28" rx="3" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                                        <line x1="14" y1="20" x2="34" y2="20" stroke="#d5d0e5" stroke-width="1.5"/>
                                        <line x1="14" y1="26" x2="28" y2="26" stroke="#d5d0e5" stroke-width="1.5"/>
                                        <line x1="14" y1="32" x2="22" y2="32" stroke="#d5d0e5" stroke-width="1.5"/>
                                    </svg>
                                    <p>No reports created yet. <a href="<?= site_url('reporting/admin/create') ?>">Create your first one</a>.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reports as $i => $r): ?>
                            <tr class="rb-row" style="animation-delay:<?= $i * 40 ?>ms">
                                <td class="rb-table__num"><?= $i + 1 ?></td>
                                <td>
                                    <a href="<?= site_url('reporting/view/' . esc($r['slug'])) ?>" class="rb-table__name">
                                        <?= esc($r['name']) ?>
                                    </a>
                                    <?php if ($r['description']): ?>
                                        <span class="rb-table__desc"><?= esc($r['description']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="rb-pill rb-pill--blue">Source #<?= esc($r['source_id']) ?></span></td>
                                <td>
                                    <?php if ((int) $r['is_public']): ?>
                                        <span class="rb-pill rb-pill--green"><i class="fas fa-globe"></i> Public</span>
                                    <?php else: ?>
                                        <span class="rb-pill rb-pill--muted"><i class="fas fa-lock"></i> Restricted</span>
                                    <?php endif; ?>
                                </td>
                                <td class="rb-table__date"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                <td class="text-end">
                                    <div class="rb-actions">
                                        <a href="<?= site_url('reporting/admin/edit/' . $r['id']) ?>" class="rb-act" title="Edit"><i class="fas fa-pen"></i></a>
                                        <a href="<?= site_url('reporting/view/' . esc($r['slug'])) ?>" class="rb-act rb-act--info" title="View"><i class="fas fa-eye"></i></a>
                                        <button type="button" class="rb-act rb-act--success btn-duplicate" data-id="<?= $r['id'] ?>" title="Duplicate"><i class="fas fa-copy"></i></button>
                                        <button type="button" class="rb-act rb-act--danger btn-delete" data-id="<?= $r['id'] ?>" title="Delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* ── Hero ── */
.rb-hero {
    background: linear-gradient(135deg, #f8f7ff, #f0edff, #ebe6ff);
    border-radius: 14px;
    padding: 10px 15px;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}
.rb-hero::after {
    content: '';
    position: absolute;
    bottom: -40px; right: 20px;
    width: 100px; height: 100px;
    border-radius: 50%;
    background: var(--bs-primary, #8c57ff);
    opacity: .05;
}
.rb-hero__inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    position: relative;
}
.rb-hero__title {
    font-weight: 800;
    font-size: 1.25rem;
    margin: 0;
    letter-spacing: -.3px;
    color: var(--bs-heading-color);
}
.rb-hero__sub {
    font-size: .78rem;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 2px 0 0;
}

/* ── Buttons ── */
.rb-btn {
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
.rb-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,0,0,.1); }
.rb-btn--primary { background: var(--bs-primary, #8c57ff); color: #fff; }
.rb-btn--primary:hover { background: #7a48e6; color: #fff; }
.rb-btn--outline {
    background: #fff;
    color: var(--bs-heading-color);
    border: 1.5px solid #e2e0ea;
}
.rb-btn--outline:hover { border-color: var(--bs-primary-border-subtle); color: var(--bs-primary); }

/* ── Table Card ── */
.rb-list-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #eee;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(46, 38, 61, .05);
}
.rb-table thead th {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--bs-secondary-color, #aba8b1);
    background: #fafafa;
    padding: 10px 14px;
    border-bottom: 1.5px solid #eee;
    white-space: nowrap;
}
.rb-table tbody td {
    padding: 12px 14px;
    vertical-align: middle;
    border-bottom: 1px solid #f5f5f5;
    font-size: .8rem;
}
@keyframes rbRowIn {
    from { opacity: 0; transform: translateX(-8px); }
    to { opacity: 1; transform: translateX(0); }
}
.rb-row { animation: rbRowIn .35s ease both; }
.rb-row:hover { background: #faf9ff; }
.rb-table__num { color: var(--bs-secondary-color); font-size: .72rem; font-weight: 600; }
.rb-table__name {
    font-weight: 700;
    font-size: .82rem;
    color: var(--bs-heading-color);
    text-decoration: none;
    display: block;
    transition: color .15s;
}
.rb-table__name:hover { color: var(--bs-primary, #8c57ff); }
.rb-table__desc {
    display: block;
    font-size: .7rem;
    color: var(--bs-secondary-color);
    margin-top: 1px;
}
.rb-table__date { font-size: .72rem; color: var(--bs-secondary-color); }

/* ── Pills ── */
.rb-pill {
    font-size: .62rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
    padding: 3px 8px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.rb-pill--blue { background: #daf3ff; color: #0c7dba; }
.rb-pill--green { background: #e4f7d6; color: #2d8a0f; }
.rb-pill--muted { background: #f1f1f4; color: #6d6777; }

/* ── Actions ── */
.rb-actions { display: flex; gap: 4px; justify-content: flex-end; }
.rb-act {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1.5px solid #e8e6ee;
    background: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .68rem;
    color: var(--bs-secondary-color);
    cursor: pointer;
    transition: all .15s;
}
.rb-act:hover { color: var(--bs-primary); border-color: var(--bs-primary-border-subtle); background: #faf9ff; }
.rb-act--info:hover { color: #16b1ff; border-color: #b9e8ff; background: #f0faff; }
.rb-act--success:hover { color: #56ca00; border-color: #ccefb3; background: #f4fbf0; }
.rb-act--danger:hover { color: #ff4c51; border-color: #ffc9cb; background: #fff5f5; }

/* ── Empty Row ── */
.rb-empty-row {
    text-align: center;
    padding: 40px 20px;
}
.rb-empty-row p {
    font-size: .8rem;
    color: var(--bs-secondary-color);
    margin: 14px 0 0;
}
.rb-empty-row a { color: var(--bs-primary); font-weight: 600; }

/* ── Dark ── */
[data-bs-theme=dark] .rb-hero { background: linear-gradient(135deg, #2f2b47, #352f52); }
[data-bs-theme=dark] .rb-btn--outline { background: var(--bs-body-bg); border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .rb-list-card { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rb-table thead th { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .rb-table tbody td { border-color: rgba(255,255,255,.04); }
[data-bs-theme=dark] .rb-row:hover { background: rgba(140,87,255,.04); }
[data-bs-theme=dark] .rb-act { background: transparent; border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .rb-pill--blue { background: rgba(22,177,255,.12); color: #5cc8ff; }
[data-bs-theme=dark] .rb-pill--green { background: rgba(86,202,0,.1); color: #7ae44a; }
[data-bs-theme=dark] .rb-pill--muted { background: rgba(255,255,255,.06); color: #b0acc7; }

@media (max-width: 575px) {
    .rb-hero { padding: 16px 18px; }
    .rb-hero__title { font-size: 1.05rem; }
    .rb-actions { gap: 2px; }
    .rb-act { width: 26px; height: 26px; font-size: .6rem; }
}
</style>

<script>
$(function(){
    $('.btn-duplicate').on('click', function(){
        var id = $(this).data('id');
        if (!confirm('Duplicate this report?')) return;
        $.post(base_url + 'reporting/admin/duplicate/' + id, {[csrfName]: csrfHash}, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            if (res.error === 'No') location.reload();
            else alert(res.message || 'Failed');
        }, 'json');
    });

    $('.btn-delete').on('click', function(){
        var id = $(this).data('id');
        if (!confirm('Delete this report?')) return;
        $.post(base_url + 'reporting/admin/delete/' + id, {[csrfName]: csrfHash}, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            if (res.error === 'No') location.reload();
            else alert(res.message || 'Failed');
        }, 'json');
    });
});
</script>

<?= $this->endSection() ?>
