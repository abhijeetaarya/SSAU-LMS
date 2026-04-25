<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
/* Summary cards */
.rb-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.rb-stat {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
    padding: 10px 18px; position: relative; overflow: hidden;
    min-width: 120px; flex: 0 0 auto; transition: all .15s;
}
.rb-stat:hover { border-color: #b2ddff; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.rb-stat .s-count { font-size: 1.3rem; font-weight: 700; line-height: 1; color: #101828; }
.rb-stat .s-label { font-size: .68rem; color: #667085; font-weight: 500; text-transform: uppercase; letter-spacing: .3px; margin-top: 2px; }
.rb-stat .s-icon { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 1.3rem; opacity: .07; }
.rb-stat-total .s-count { color: #344054; }
.rb-stat-active .s-count { color: #027a48; }
.rb-stat-disabled .s-count { color: #b42318; }
.rb-stat-sched .s-count { color: #b54708; }

/* Table */
.rb-tbl th {
    font-size: .72rem; font-weight: 600; color: #475467;
    text-transform: uppercase; letter-spacing: .3px; white-space: nowrap;
    padding: .55rem .65rem; border-bottom: 2px solid #e5e7eb;
    background: #f9fafb; user-select: none;
}
.rb-tbl td { font-size: .82rem; padding: .5rem .65rem; vertical-align: middle; border-bottom: 1px solid #f2f4f7; }
.rb-tbl tbody tr { transition: background .12s; }
.rb-tbl tbody tr:hover { background: #f8f9fb; }
.rb-tbl tbody tr.disabled-row { opacity: .55; }
.rb-tbl tbody tr.disabled-row:hover { opacity: .75; }

/* Report name cell */
.rpt-name { font-weight: 600; color: #101828; font-size: .82rem; text-decoration: none; transition: color .15s; }
.rpt-name:hover { color: #696cff; }
.rpt-desc { font-size: .72rem; color: #98a2b3; margin-top: 1px; }

/* Badges */
.badge-access {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 8px; border-radius: 10px; font-size: .68rem; font-weight: 600;
}
.badge-groups { background: #eff8ff; color: #175cd3; border: 1px solid #b2ddff; }
.badge-users  { background: #f0f9ff; color: #026aa2; border: 1px solid #b9e6fe; }
.badge-sched  { background: #fffaeb; color: #b54708; border: 1px solid #fedf89; }
.badge-status {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 10px; border-radius: 12px; font-size: .7rem; font-weight: 600;
}
.badge-status.on  { background: #ecfdf3; color: #027a48; border: 1px solid #a6f4c5; }
.badge-status.off { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
.badge-status .dot { width: 6px; height: 6px; border-radius: 50%; }
.badge-status.on .dot  { background: #12b76a; }
.badge-status.off .dot { background: #f04438; }
.badge-chart {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 8px; border-radius: 8px; font-size: .7rem; font-weight: 500;
    background: #f4f3ff; color: #5925dc; border: 1px solid #d9d6fe;
}
.badge-table-only {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 8px; border-radius: 8px; font-size: .7rem; font-weight: 500;
    background: #f2f4f7; color: #475467; border: 1px solid #e5e7eb;
}

/* Action button */
.act-btn {
    width: 30px; height: 30px; border-radius: 6px; border: 1px solid #e5e7eb;
    background: #fff; display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .15s; font-size: .8rem; color: #667085;
}
.act-btn:hover { background: #f2f4f7; color: #344054; }
.dropdown-menu { font-size: .82rem; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,.1); border: 1px solid #e5e7eb; }
.dropdown-menu .dropdown-item { padding: 6px 14px; display: flex; align-items: center; gap: 8px; transition: background .12s; }
.dropdown-menu .dropdown-item:hover { background: #f8f9fb; }
.dropdown-menu .dropdown-item i { width: 16px; text-align: center; font-size: .75rem; }
.dropdown-menu .dropdown-divider { margin: 4px 0; }

/* Header buttons */
.hdr-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-size: .8rem; font-weight: 600;
    border: 1px solid; transition: all .15s; text-decoration: none; cursor: pointer;
}
.hdr-btn-toggle { background: #fff; color: #344054; border-color: #d0d5dd; }
.hdr-btn-toggle:hover { background: #f2f4f7; color: #101828; }
.hdr-btn-toggle.active { background: #f4f3ff; color: #5925dc; border-color: #d9d6fe; }
.hdr-btn-create { background: #696cff; color: #fff; border-color: #696cff; }
.hdr-btn-create:hover { background: #5b5ef0; color: #fff; text-decoration: none; }

/* Empty state */
.empty-state { text-align: center; padding: 60px 20px; }
.empty-state i { font-size: 3rem; color: #d0d5dd; margin-bottom: 12px; }
.empty-state h6 { font-weight: 600; color: #344054; margin-bottom: 4px; }
.empty-state p { font-size: .82rem; color: #98a2b3; margin-bottom: 16px; }
</style>

<?php
    $totalReports    = count($reports);
    $activeReports   = 0;
    $disabledReports = 0;
    $scheduledCount  = 0;
    foreach ($reports as $r) {
        if ($r['status']) $activeReports++; else $disabledReports++;
        $scheduledCount += (int)($r['schedule_count'] ?? 0);
    }
?>

<div class="container-fluid py-3">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold"><i class="fas fa-cogs me-2 text-primary"></i>Report Builder</h5>
            <div class="text-muted" style="font-size:.8rem">Create, configure, and manage dynamic reports for your team.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($showAll): ?>
                <a href="<?= site_url('reports/builder') ?>" class="hdr-btn hdr-btn-toggle active">
                    <i class="fas fa-eye"></i> Showing All
                </a>
            <?php else: ?>
                <a href="<?= site_url('reports/builder?show_all=1') ?>" class="hdr-btn hdr-btn-toggle">
                    <i class="fas fa-eye-slash"></i> Show Disabled
                </a>
            <?php endif; ?>
            <a href="<?= site_url('reports/builder/create') ?>" class="hdr-btn hdr-btn-create">
                <i class="fas fa-plus"></i> Create Report
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="rb-stats mb-3">
        <div class="rb-stat rb-stat-total">
            <div class="s-count"><?= $totalReports ?></div>
            <div class="s-label">Total Reports</div>
            <i class="fas fa-chart-bar s-icon"></i>
        </div>
        <div class="rb-stat rb-stat-active">
            <div class="s-count"><?= $activeReports ?></div>
            <div class="s-label">Active</div>
            <i class="fas fa-check-circle s-icon"></i>
        </div>
        <?php if ($showAll): ?>
        <div class="rb-stat rb-stat-disabled">
            <div class="s-count"><?= $disabledReports ?></div>
            <div class="s-label">Disabled</div>
            <i class="fas fa-ban s-icon"></i>
        </div>
        <?php endif; ?>
        <div class="rb-stat rb-stat-sched">
            <div class="s-count"><?= $scheduledCount ?></div>
            <div class="s-label">Schedules</div>
            <i class="fas fa-clock s-icon"></i>
        </div>
    </div>

    <!-- Table -->
    <div class="card border-0 shadow-sm" style="border-radius:10px; overflow:hidden;">
        <div class="table-responsive">
            <table class="table table-sm mb-0 rb-tbl">
                <thead>
                    <tr>
                        <th style="width:36px">#</th>
                        <th>Report</th>
                        <th>Source</th>
                        <th>Visualization</th>
                        <th>Access</th>
                        <th>Schedules</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th style="width:50px"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($reports)): ?>
                        <?php foreach ($reports as $i => $r): ?>
                        <tr class="<?= !$r['status'] ? 'disabled-row' : '' ?>">
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td>
                                <a href="<?= site_url('reports/view/' . $r['slug']) ?>" class="rpt-name"><?= esc($r['name']) ?></a>
                                <?php if ($r['description']): ?>
                                    <div class="rpt-desc"><?= esc(character_limiter($r['description'], 70)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code style="font-size:.74rem; background:#f2f4f7; padding:2px 6px; border-radius:4px;"><?= esc($r['base_table']) ?></code></td>
                            <td>
                                <?php if ($r['chart_type']): ?>
                                    <?php
                                        $chartIcon = match($r['chart_type']) {
                                            'bar'      => 'fa-chart-bar',
                                            'line'     => 'fa-chart-line',
                                            'pie', 'doughnut' => 'fa-chart-pie',
                                            default    => 'fa-chart-bar',
                                        };
                                    ?>
                                    <span class="badge-chart"><i class="fas <?= $chartIcon ?>"></i> <?= ucfirst($r['chart_type']) ?></span>
                                <?php else: ?>
                                    <span class="badge-table-only"><i class="fas fa-table"></i> Table</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $gc = (int)$r['group_count']; $uc = (int)$r['user_count']; ?>
                                <?php if ($gc > 0): ?>
                                    <span class="badge-access badge-groups"><i class="fas fa-users-cog"></i> <?= $gc ?></span>
                                <?php endif; ?>
                                <?php if ($uc > 0): ?>
                                    <span class="badge-access badge-users"><i class="fas fa-user"></i> <?= $uc ?></span>
                                <?php endif; ?>
                                <?php if ($gc === 0 && $uc === 0): ?>
                                    <span class="text-muted" style="font-size:.72rem;">No access</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $sc = (int)($r['schedule_count'] ?? 0); ?>
                                <?php if ($sc > 0): ?>
                                    <span class="badge-access badge-sched"><i class="fas fa-clock"></i> <?= $sc ?></span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:.72rem;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['status']): ?>
                                    <span class="badge-status on"><span class="dot"></span> Active</span>
                                <?php else: ?>
                                    <span class="badge-status off"><span class="dot"></span> Disabled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size:.78rem; color:#344054;"><?= esc($r['created_by_name'] ?? '-') ?></span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="act-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="<?= site_url('reports/view/' . $r['slug']) ?>">
                                                <i class="fas fa-external-link-alt text-success"></i> View Report
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= site_url('reports/builder/edit/' . $r['id']) ?>">
                                                <i class="fas fa-pen text-primary"></i> Edit
                                            </a>
                                        </li>
                                        <li>
                                            <button class="dropdown-item btn-duplicate" data-id="<?= $r['id'] ?>">
                                                <i class="fas fa-copy text-info"></i> Duplicate
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <?php if (!$r['status']): ?>
                                        <li>
                                            <button class="dropdown-item btn-restore text-success" data-id="<?= $r['id'] ?>">
                                                <i class="fas fa-undo-alt"></i> Activate
                                            </button>
                                        </li>
                                        <?php endif; ?>
                                        <li>
                                            <button class="dropdown-item btn-delete text-danger" data-id="<?= $r['id'] ?>">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="p-0">
                                <div class="empty-state">
                                    <i class="fas fa-folder-open d-block"></i>
                                    <h6>No reports yet</h6>
                                    <p>Create your first dynamic report to get started.</p>
                                    <a href="<?= site_url('reports/builder/create') ?>" class="hdr-btn hdr-btn-create">
                                        <i class="fas fa-plus"></i> Create Report
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function(){
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';

    $('.btn-delete').on('click', function(){
        var id = $(this).data('id');
        $.confirm({
            title: 'Delete Report',
            content: 'This report will be soft-deleted and hidden from users. Continue?',
            type: 'red',
            buttons: {
                confirm: {
                    text: '<i class="fas fa-trash-alt me-1"></i> Delete',
                    btnClass: 'btn-danger',
                    action: function(){
                        var d = {}; d[csrfName] = csrfHash;
                        $.post('<?= site_url("reports/builder/delete/") ?>' + id, d, function(r){
                            if(r[csrfName]) csrfHash = r[csrfName];
                            if(r.error==='No'){ show_success_alert(r.message); setTimeout(function(){ location.reload(); }, 600); }
                            else show_error_alert(r.message);
                        },'json');
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    $('.btn-restore').on('click', function(){
        var id = $(this).data('id');
        $.confirm({
            title: 'Activate Report',
            content: 'This will re-activate the report and make it visible to users. Continue?',
            type: 'green',
            buttons: {
                confirm: {
                    text: '<i class="fas fa-undo-alt me-1"></i> Activate',
                    btnClass: 'btn-success',
                    action: function(){
                        var d = {}; d[csrfName] = csrfHash;
                        $.post('<?= site_url("reports/builder/restore/") ?>' + id, d, function(r){
                            if(r[csrfName]) csrfHash = r[csrfName];
                            if(r.error==='No'){ show_success_alert(r.message); setTimeout(function(){ location.reload(); }, 600); }
                            else show_error_alert(r.message);
                        },'json');
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    $('.btn-duplicate').on('click', function(){
        var id = $(this).data('id');
        $.confirm({
            title: 'Duplicate Report',
            content: 'A copy of this report will be created with all settings. Continue?',
            type: 'blue',
            buttons: {
                confirm: {
                    text: '<i class="fas fa-copy me-1"></i> Duplicate',
                    btnClass: 'btn-primary',
                    action: function(){
                        var d = {}; d[csrfName] = csrfHash;
                        $.post('<?= site_url("reports/builder/duplicate/") ?>' + id, d, function(r){
                            if(r[csrfName]) csrfHash = r[csrfName];
                            if(r.error==='No'){ show_success_alert(r.message); setTimeout(function(){ location.reload(); }, 600); }
                            else show_error_alert(r.message);
                        },'json');
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
