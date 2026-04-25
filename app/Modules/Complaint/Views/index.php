<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.ct-page{margin:0 auto;}
.ct-stats{display:flex;gap:10px;margin-bottom:16px;overflow-x:auto;padding:2px 0 6px;-webkit-overflow-scrolling:touch;scrollbar-width:none;}
.ct-stats::-webkit-scrollbar{display:none;}
.ct-stat{flex:1 0 130px;padding:12px 14px;border-radius:10px;color:#fff;position:relative;overflow:hidden;min-height:80px;transition:transform .25s;cursor:default;}
.ct-stat:hover{transform:scale(1.03);}
.ct-stat .ct-sv{font-size:1.5rem;font-weight:800;line-height:1;position:relative;z-index:2;}
.ct-stat .ct-sl{font-size:.68rem;font-weight:500;opacity:.8;position:relative;z-index:2;margin-top:2px;}
.ct-stat .ct-si{position:absolute;right:8px;bottom:6px;font-size:1.8rem;opacity:.1;}
.ct-s1{background:linear-gradient(135deg,#3b82f6,#1d4ed8);}
.ct-s2{background:linear-gradient(135deg,#10b981,#059669);}
.ct-s3{background:linear-gradient(135deg,#ef4444,#dc2626);}
.ct-s4{background:linear-gradient(135deg,#f59e0b,#d97706);}
.ct-s5{background:linear-gradient(135deg,#8b5cf6,#6d28d9);}
.ct-s6{background:linear-gradient(135deg,#ec4899,#be185d);}

.ct-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;}
.ct-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:8px;}
.ct-card-head h6{margin:0;font-size:.84rem;font-weight:700;}

/* View toggle */
.ct-view-toggle{display:flex;gap:2px;background:rgba(255,255,255,.15);border-radius:6px;padding:2px;}
.ct-view-btn{padding:4px 10px;border-radius:5px;font-size:.72rem;font-weight:600;border:none;cursor:pointer;color:rgba(255,255,255,.7);background:none;transition:all .15s;}
.ct-view-btn.active{background:rgba(255,255,255,.25);color:#fff;}
.ct-view-btn:hover{color:#fff;}

/* DataTable overrides */
.ct-tbl-wrap .dataTables_wrapper{font-size:.82rem;}
.ct-tbl-wrap .dataTables_filter input{border-radius:50px;font-size:.78rem;padding:4px 14px;border:1px solid var(--bs-primary-border-subtle,#ddcdff);}
.ct-tbl-wrap .dataTables_filter input:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.08);outline:none;}
.ct-tbl-wrap .dataTables_length select{border-radius:6px;font-size:.78rem;border:1px solid var(--bs-primary-border-subtle,#ddcdff);}
.ct-tbl-wrap .dataTables_info{font-size:.72rem;color:var(--bs-secondary-color);}
.ct-tbl-wrap .dataTables_paginate .paginate_button{border-radius:6px !important;font-size:.74rem !important;padding:4px 10px !important;}
.ct-tbl-wrap .dataTables_paginate .paginate_button.current{background:var(--bs-primary) !important;color:#fff !important;border-color:var(--bs-primary) !important;}

.ct-tbl{width:100%;}
.ct-tbl thead th{font-size:.68rem !important;font-weight:700 !important;text-transform:uppercase !important;letter-spacing:.3px;color:#fff !important;background:var(--bs-primary) !important;background-color:var(--bs-primary) !important;padding:.5rem .65rem !important;white-space:nowrap;border:none !important;}
.ct-tbl tbody td{padding:.5rem .65rem;border-bottom:1px solid var(--bs-gray-100,#f1f5f9);vertical-align:middle;color:var(--bs-body-color);font-size:.82rem;}
.ct-tbl tbody tr:hover{background:var(--bs-primary-bg-subtle,#ede4ff) !important;}

.ct-badge{display:inline-flex;align-items:center;gap:3px;padding:3px 10px;border-radius:50px;font-size:.66rem;font-weight:700;white-space:nowrap;}
.ct-priority{font-size:.66rem;font-weight:700;padding:2px 8px;border-radius:6px;}
.ct-p-Normal{background:#f1f5f9;color:#64748b;}
.ct-p-Medium{background:#fef3c7;color:#92400e;}
.ct-p-High{background:#fee2e2;color:#991b1b;}
.ct-p-Critical{background:#fef2f2;color:#dc2626;animation:ctPulse 2s infinite;}
@keyframes ctPulse{0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.2)}50%{box-shadow:0 0 0 4px rgba(239,68,68,0)}}
.ct-sla-ok{color:#059669;font-size:.68rem;}
.ct-sla-warn{color:#d97706;font-size:.68rem;}
.ct-sla-breach{color:#dc2626;font-size:.68rem;font-weight:700;}
.ct-act{width:28px;height:28px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:.68rem;border:none;cursor:pointer;transition:all .15s;text-decoration:none;color:#fff;}
.ct-act:hover{transform:scale(1.1);color:#fff;}
.ct-act-view{background:var(--bs-primary);}
.ct-act-sf{background:#10b981;}

/* ══════════ Kanban ══════════ */
.ct-kanban{display:flex;gap:12px;overflow-x:auto;padding:14px 12px 20px;-webkit-overflow-scrolling:touch;min-height:400px;scrollbar-width:thin;scrollbar-color:var(--bs-gray-300) transparent;}
.ct-kanban::-webkit-scrollbar{height:5px;}
.ct-kanban::-webkit-scrollbar-thumb{background:var(--bs-gray-300);border-radius:4px;}

.ct-kb-col{flex:0 0 280px;min-width:280px;border-radius:12px;display:flex;flex-direction:column;max-height:calc(100vh - 300px);overflow:hidden;
    background:var(--bs-card-bg,#fff);border:1px solid var(--bs-gray-200,#e5e7eb);box-shadow:0 2px 8px rgba(0,0,0,.03);}
.ct-kb-col-head{padding:0;position:sticky;top:0;z-index:1;}
.ct-kb-col-bar{height:4px;border-radius:12px 12px 0 0;}
.ct-kb-col-info{padding:10px 14px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--bs-gray-100);}
.ct-kb-col-title{font-weight:700;font-size:.82rem;color:var(--bs-heading-color);display:flex;align-items:center;gap:6px;}
.ct-kb-col-count{font-size:.66rem;padding:2px 10px;border-radius:50px;font-weight:800;color:#fff;min-width:22px;text-align:center;}

.ct-kb-col-body{flex:1;overflow-y:auto;padding:8px 10px;scrollbar-width:thin;scrollbar-color:var(--bs-gray-200) transparent;}
.ct-kb-col-body::-webkit-scrollbar{width:4px;}
.ct-kb-col-body::-webkit-scrollbar-thumb{background:var(--bs-gray-200);border-radius:4px;}
.ct-kb-col-empty{text-align:center;padding:24px 10px;color:var(--bs-secondary-color);}
.ct-kb-col-empty i{font-size:1.2rem;opacity:.15;display:block;margin-bottom:4px;}

/* Kanban Card */
.ct-kb-card{display:block;background:var(--bs-card-bg,#fff);border:1px solid var(--bs-gray-200,#e5e7eb);border-radius:10px;padding:12px;margin-bottom:8px;cursor:grab;transition:all .2s;text-decoration:none;position:relative;overflow:hidden;}
.ct-kb-card:hover{border-color:var(--bs-primary);box-shadow:0 6px 18px rgba(var(--bs-primary-rgb,140,87,255),.1);}
.ct-kb-card-left-bar{position:absolute;left:0;top:0;bottom:0;width:3px;}
.ct-kb-card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;}
.ct-kb-card-ticket{font-size:.68rem;font-weight:700;color:var(--bs-secondary-color);}
.ct-kb-card-title{font-weight:700;font-size:.82rem;color:var(--bs-heading-color);margin-bottom:3px;line-height:1.3;}
.ct-kb-card-desc{font-size:.74rem;color:var(--bs-secondary-color);margin-bottom:8px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.4;}
.ct-kb-card-tags{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:8px;}
.ct-kb-card-footer{display:flex;justify-content:space-between;align-items:center;padding-top:8px;border-top:1px solid var(--bs-gray-100);}
.ct-kb-avatar{width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.58rem;color:#fff;flex-shrink:0;}
.ct-kb-card-info{display:flex;align-items:center;gap:6px;font-size:.66rem;color:var(--bs-secondary-color);}
.ct-kb-card-sla{font-size:.62rem;font-weight:700;padding:2px 6px;border-radius:4px;}
.ct-kb-card-sla.ok{background:#ecfdf5;color:#059669;}
.ct-kb-card-sla.warn{background:#fefce8;color:#d97706;}
.ct-kb-card-sla.breach{background:#fef2f2;color:#dc2626;animation:ctPulse 2s infinite;}

/* Card hover overlay with centered actions */
.ct-kb-card-overlay{position:absolute;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(2px);-webkit-backdrop-filter:blur(2px);
    display:flex;align-items:center;justify-content:center;gap:6px;opacity:0;transition:opacity .2s;border-radius:10px;z-index:2;}
.ct-kb-card:hover .ct-kb-card-overlay{opacity:1;}
.kb-act{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;font-size:.72rem;
    border:none;cursor:pointer;transition:all .2s;text-decoration:none;color:#fff;box-shadow:0 2px 8px rgba(0,0,0,.2);}
.kb-act:hover{transform:scale(1.15);color:#fff;box-shadow:0 4px 14px rgba(0,0,0,.3);}
.kb-act-reply{background:var(--bs-primary,#8c57ff);}
.kb-act-replies{background:#f59e0b;}
.kb-act-view{background:#3b82f6;}
.kb-act-sf{background:#10b981;}

/* Drag states */
.ct-kb-card.sortable-ghost{opacity:.4;border:2px dashed var(--bs-primary);background:var(--bs-primary-bg-subtle,#ede4ff);}
.ct-kb-card.sortable-drag{box-shadow:0 12px 32px rgba(0,0,0,.15);transform:rotate(2deg);z-index:999;}
.ct-kb-col-body.sortable-drop-highlight{background:var(--bs-primary-bg-subtle,#ede4ff);border-radius:0 0 12px 12px;}
.ct-kb-card.sortable-chosen{cursor:grabbing;}
.ct-kb-card{cursor:grab;}

/* Dark mode kanban */
[data-bs-theme=dark] .ct-kb-col{background:var(--bs-body-bg);border-color:var(--bs-gray-300);}
[data-bs-theme=dark] .ct-kb-card{background:var(--bs-tertiary-bg);border-color:var(--bs-gray-300);}
[data-bs-theme=dark] .ct-kb-card.sortable-ghost{background:var(--bs-primary-bg-subtle);}

@media(max-width:767px){
    .ct-stat{flex:0 0 120px;padding:10px;min-height:70px;}
    .ct-stat .ct-sv{font-size:1.2rem;}
    .ct-kb-col{flex:0 0 260px;min-width:260px;}
    .ct-kb-card{padding:10px;}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="ct-page">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Manage and track complaints</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('complaint/dashboard') ?>" class="btn btn-sm btn-outline-primary" style="border-radius:8px" data-bs-toggle="tooltip" title="View analytics & charts"><i class="fas fa-chart-bar me-1"></i>Dashboard</a>
            <a href="<?= site_url('complaint/settings') ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px" data-bs-toggle="tooltip" title="Manage sources, purposes, SLA rules"><i class="fas fa-cog me-1"></i>Settings</a>
        </div>
    </div>

    <!-- Stats -->
    <?php $s = $stats ?? []; ?>
    <div class="ct-stats">
        <div class="ct-stat ct-s1" data-bs-toggle="tooltip" title="Total complaints across all statuses"><div class="ct-sv"><?= (int)($s['total'] ?? 0) ?></div><div class="ct-sl">Total</div><div class="ct-si"><i class="fas fa-headset"></i></div></div>
        <div class="ct-stat ct-s2" data-bs-toggle="tooltip" title="Currently open tickets needing attention"><div class="ct-sv"><?= (int)($s['open_count'] ?? 0) ?></div><div class="ct-sl">Open</div><div class="ct-si"><i class="fas fa-folder-open"></i></div></div>
        <div class="ct-stat ct-s3" data-bs-toggle="tooltip" title="Resolved and closed tickets"><div class="ct-sv"><?= (int)($s['closed_count'] ?? 0) ?></div><div class="ct-sl">Closed</div><div class="ct-si"><i class="fas fa-check-circle"></i></div></div>
        <div class="ct-stat ct-s4" data-bs-toggle="tooltip" title="Tickets that exceeded SLA resolution time"><div class="ct-sv"><?= (int)($s['sla_breached'] ?? 0) ?></div><div class="ct-sl">SLA Breach</div><div class="ct-si"><i class="fas fa-exclamation-triangle"></i></div></div>
        <div class="ct-stat ct-s5" data-bs-toggle="tooltip" title="High + Critical priority tickets"><div class="ct-sv"><?= (int)($s['critical'] ?? 0) + (int)($s['high'] ?? 0) ?></div><div class="ct-sl">High/Critical</div><div class="ct-si"><i class="fas fa-fire"></i></div></div>
        <div class="ct-stat ct-s6" data-bs-toggle="tooltip" title="Average hours to close a ticket"><div class="ct-sv"><?= $s['avg_resolution_hours'] ? round((float)$s['avg_resolution_hours'], 1) . 'h' : '-' ?></div><div class="ct-sl">Avg Resolution</div><div class="ct-si"><i class="fas fa-stopwatch"></i></div></div>
    </div>

    <!-- Main Card -->
    <div class="ct-card">
        <div class="ct-card-head">
            <h6><i class="fas fa-list me-2" style="opacity:.7"></i>Tickets (<?= count($tickets) ?>)</h6>
            <div class="d-flex align-items-center gap-2">
                <!-- Status filter -->
                <select id="statusFilter" class="form-select form-select-sm" style="width:auto;border-radius:6px;font-size:.74rem;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);" data-bs-toggle="tooltip" title="Filter tickets by status">
                    <?php foreach (['all'=>'All','open'=>'Open','closed'=>'Closed'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($filters['status'] ?? 'open') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
                <!-- View toggle -->
                <div class="ct-view-toggle">
                    <button class="ct-view-btn active" data-view="list" data-bs-toggle="tooltip" title="Switch to table list view"><i class="fas fa-list"></i></button>
                    <button class="ct-view-btn" data-view="kanban" data-bs-toggle="tooltip" title="Switch to kanban board view"><i class="fas fa-columns"></i></button>
                </div>
            </div>
        </div>

        <!-- List View (DataTable) -->
        <div class="ct-tbl-wrap" id="listView" style="padding:12px">
            <table class="ct-tbl" id="ticketsTable">
                <thead><tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Ticket</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Purpose</th>
                    <th>Assigned</th>
                    <th>SLA</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach($tickets as $t):
                    $now = time();
                    $slaDue = !empty($t['sla_resolution_due']) ? strtotime($t['sla_resolution_due']) : 0;
                    $slaClass = 'ct-sla-ok'; $slaText = '-'; $slaPriority = 3;
                    if ($slaDue && !(int)($t['is_closed'] ?? 0)) {
                        $diff = $slaDue - $now;
                        if ($diff < 0 || (int)($t['sla_breached'] ?? 0)) { $slaClass = 'ct-sla-breach'; $slaText = 'Breached'; $slaPriority = 1; }
                        elseif ($diff < 7200) { $slaClass = 'ct-sla-warn'; $slaText = 'Due soon'; $slaPriority = 2; }
                        else { $slaText = round($diff/3600) . 'h left'; }
                    } elseif ((int)($t['is_closed'] ?? 0)) { $slaText = 'Closed'; $slaPriority = 4; }
                ?>
                <tr>
                    <td><?= $t['id'] ?></td>
                    <td>
                        <div style="font-weight:600;font-size:.82rem;color:var(--bs-heading-color)"><?= esc($t['customer_name'] ?? '-') ?></div>
                        <div style="font-size:.66rem;color:var(--bs-secondary-color)"><?= esc($t['phone_no'] ?? '') ?></div>
                    </td>
                    <td><span style="font-weight:600;font-size:.76rem"><?= esc($t['ticket_no'] ?? '') ?></span></td>
                    <td data-order="<?= esc($t['priority'] ?? 'Normal') ?>"><span class="ct-priority ct-p-<?= esc($t['priority'] ?? 'Normal') ?>"><?= esc($t['priority'] ?? 'Normal') ?></span></td>
                    <td data-order="<?= esc($t['status_name'] ?? '') ?>"><span class="ct-badge" style="background:<?= esc($t['status_color'] ?? '#64748b') ?>20;color:<?= esc($t['status_color'] ?? '#64748b') ?>"><?= esc($t['status_name'] ?? '-') ?></span></td>
                    <td style="font-size:.78rem"><?= esc($t['purpose_name'] ?? '-') ?></td>
                    <td style="font-size:.78rem"><?= esc($t['assigned_to_name'] ?? '-') ?></td>
                    <td data-order="<?= $slaPriority ?>"><span class="<?= $slaClass ?>"><?= $slaText ?></span></td>
                    <td data-order="<?= $t['added_on'] ?? '' ?>" style="font-size:.74rem;color:var(--bs-secondary-color)"><?= !empty($t['added_on']) ? date('d M y', strtotime($t['added_on'])) : '-' ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= site_url("complaint/detail/{$t['id']}") ?>" class="ct-act ct-act-view" data-bs-toggle="tooltip" title="View ticket detail"><i class="fas fa-eye"></i></a>
                            <a href="<?= site_url("salesform/{$t['lead_id']}") ?>" class="ct-act ct-act-sf" data-bs-toggle="tooltip" title="Open salesform"><i class="fas fa-file-alt"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Kanban View -->
        <div class="ct-kanban" id="kanbanView" style="display:none">
            <?php
            $byStatus = [];
            foreach ($statuses as $st) { $byStatus[$st['id']] = ['status' => $st, 'tickets' => []]; }
            foreach ($tickets as $t) {
                $sid = (int)($t['status_id'] ?? 0);
                if (isset($byStatus[$sid])) $byStatus[$sid]['tickets'][] = $t;
            }
            $avatarColors = ['#6366f1','#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#0d9488','#ec4899'];
            ?>
            <?php foreach ($byStatus as $group):
                $st = $group['status'];
                $grpTickets = $group['tickets'];
                $stColor = $st['color'] ?? '#64748b';
                if (empty($grpTickets) && (int)($st['is_closed'] ?? 0)) continue;
            ?>
            <div class="ct-kb-col" data-status-id="<?= (int)$st['id'] ?>" data-status-name="<?= esc($st['name']) ?>">
                <div class="ct-kb-col-head">
                    <div class="ct-kb-col-bar" style="background:<?= esc($stColor) ?>"></div>
                    <div class="ct-kb-col-info">
                        <div class="ct-kb-col-title"><?= esc($st['name']) ?></div>
                        <span class="ct-kb-col-count" style="background:<?= esc($stColor) ?>" data-bs-toggle="tooltip" title="<?= count($grpTickets) ?> ticket<?= count($grpTickets) !== 1 ? 's' : '' ?> in <?= esc($st['name']) ?>"><?= count($grpTickets) ?></span>
                    </div>
                </div>
                <div class="ct-kb-col-body" data-status-id="<?= (int)$st['id'] ?>">
                    <?php if (empty($grpTickets)): ?>
                    <div class="ct-kb-col-empty">
                        <i class="fas fa-inbox"></i>
                        <div style="font-size:.74rem">No tickets</div>
                    </div>
                    <?php else: foreach ($grpTickets as $ti => $t):
                        $now = time();
                        $slaDue = !empty($t['sla_resolution_due']) ? strtotime($t['sla_resolution_due']) : 0;
                        $slaTag = '';
                        $slaDueFormatted = $slaDue ? date('d M Y H:i', $slaDue) : '';
                        if ($slaDue && !(int)($t['is_closed'] ?? 0)) {
                            $diff = $slaDue - $now;
                            if ($diff < 0 || (int)($t['sla_breached'] ?? 0)) $slaTag = '<span class="ct-kb-card-sla breach" data-bs-toggle="tooltip" title="SLA breached — was due ' . esc($slaDueFormatted) . '"><i class="fas fa-exclamation-triangle"></i> Breached</span>';
                            elseif ($diff < 7200) $slaTag = '<span class="ct-kb-card-sla warn" data-bs-toggle="tooltip" title="SLA due at ' . esc($slaDueFormatted) . '"><i class="fas fa-clock"></i> Due soon</span>';
                            else $slaTag = '<span class="ct-kb-card-sla ok" data-bs-toggle="tooltip" title="SLA due at ' . esc($slaDueFormatted) . '">' . round($diff/3600) . 'h</span>';
                        }
                        $initials = strtoupper(substr($t['first_name'] ?? '', 0, 1) . substr($t['last_name'] ?? '', 0, 1));
                        $avColor = $avatarColors[((int)($t['lead_id'] ?? 0)) % count($avatarColors)];
                        $pColor = match($t['priority'] ?? 'Normal'){'Critical'=>'#dc2626','High'=>'#991b1b','Medium'=>'#92400e',default=>'#64748b'};
                    ?>
                    <div class="ct-kb-card" data-tid="<?= $t['id'] ?>" data-status-id="<?= (int)($t['status_id'] ?? 0) ?>">
                        <div class="ct-kb-card-left-bar" style="background:<?= $pColor ?>"></div>
                        <!-- Hover overlay with centered actions -->
                        <div class="ct-kb-card-overlay">
                            <button type="button" class="kb-act kb-act-reply" data-tid="<?= $t['id'] ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Add reply to this ticket"><i class="fas fa-reply"></i></button>
                            <button type="button" class="kb-act kb-act-replies" data-tid="<?= $t['id'] ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="View all replies & conversation"><i class="fas fa-comments"></i></button>
                            <a href="<?= site_url("complaint/detail/{$t['id']}") ?>" class="kb-act kb-act-view" data-bs-toggle="tooltip" data-bs-placement="top" title="Open full ticket detail" target="_blank"><i class="fas fa-expand-alt"></i></a>
                            <a href="<?= site_url("salesform/{$t['lead_id']}") ?>" class="kb-act kb-act-sf" data-bs-toggle="tooltip" data-bs-placement="top" title="Open lead salesform" target="_blank"><i class="fas fa-file-alt"></i></a>
                        </div>
                        <!-- Card content -->
                        <div class="ct-kb-card-header">
                            <span class="ct-kb-card-ticket" data-bs-toggle="tooltip" title="Ticket number">#<?= esc($t['ticket_no'] ?? '') ?></span>
                            <?= $slaTag ?>
                        </div>
                        <div class="ct-kb-card-title" data-bs-toggle="tooltip" title="<?= esc($t['customer_name'] ?? '') ?> — <?= esc($t['email'] ?? '') ?>"><?= esc($t['customer_name'] ?? '-') ?></div>
                        <div class="ct-kb-card-desc" data-bs-toggle="tooltip" title="<?= esc(mb_substr($t['remarks'] ?? '', 0, 200)) ?>"><?= esc(mb_substr($t['remarks'] ?? '', 0, 90)) ?></div>
                        <div class="ct-kb-card-tags">
                            <span class="ct-priority ct-p-<?= esc($t['priority'] ?? 'Normal') ?>" data-bs-toggle="tooltip" title="Priority: <?= esc($t['priority'] ?? 'Normal') ?>"><?= esc($t['priority'] ?? 'Normal') ?></span>
                            <?php if(!empty($t['purpose_name'])):?><span style="font-size:.62rem;padding:2px 6px;border-radius:4px;background:var(--bs-primary-bg-subtle,#ede4ff);color:var(--bs-primary,#8c57ff);font-weight:600" data-bs-toggle="tooltip" title="Complaint purpose"><?= esc($t['purpose_name']) ?></span><?php endif;?>
                            <?php if((int)($t['feedback_count'] ?? 0)):?><span style="font-size:.62rem;padding:2px 6px;border-radius:4px;background:var(--bs-gray-100);color:var(--bs-secondary-color);font-weight:600" data-bs-toggle="tooltip" title="<?= (int)$t['feedback_count'] ?> replies on this ticket"><i class="fas fa-reply" style="font-size:.55rem"></i> <?= (int)$t['feedback_count'] ?></span><?php endif;?>
                        </div>
                        <div class="ct-kb-card-footer">
                            <div class="ct-kb-card-info">
                                <div class="ct-kb-avatar" style="background:<?= $avColor ?>" data-bs-toggle="tooltip" title="Customer: <?= esc($t['customer_name'] ?? '') ?>"><?= $initials ?></div>
                                <span><?= esc($t['customer_name'] ?? '') ?></span>
                            </div>
                            <div class="ct-kb-card-info">
                                <span data-bs-toggle="tooltip" title="Created: <?= !empty($t['added_on']) ? date('d M Y H:i', strtotime($t['added_on'])) : '-' ?>"><i class="far fa-clock"></i> <?= !empty($t['added_on']) ? date('d M', strtotime($t['added_on'])) : '' ?></span>
                                <?php if(!empty($t['assigned_to_name'])):?><span data-bs-toggle="tooltip" title="Assigned to <?= esc($t['assigned_to_name']) ?>">&nbsp;<i class="fas fa-user-check"></i> <?= esc($t['assigned_to_name']) ?></span><?php endif;?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>

</div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
$(function(){
    var feedbackUrl = '<?= site_url("complaint/feedback") ?>';
    var statusUrl   = '<?= site_url("complaint/update/") ?>';

    // ── DataTable ──
    var table = $('#ticketsTable').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
        language: {
            search: '',searchPlaceholder:'Search tickets...',lengthMenu:'Show _MENU_',info:'_START_-_END_ of _TOTAL_',
            paginate:{previous:'<i class="fas fa-chevron-left"></i>',next:'<i class="fas fa-chevron-right"></i>'}
        },
        columnDefs: [{targets:[9],orderable:false,searchable:false}],
        dom: '<"d-flex flex-wrap justify-content-between align-items-center mb-2"lf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-2"ip>'
    });

    // ── Init tooltips ──
    function initTooltips(){
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el){
            if(!bootstrap.Tooltip.getInstance(el)) new bootstrap.Tooltip(el, {trigger:'hover',delay:{show:300,hide:0}});
        });
    }
    initTooltips();

    // ── Status filter ──
    $('#statusFilter').on('change', function(){
        window.location.href = '<?= site_url("complaint") ?>?status=' + this.value;
    });

    // ── View toggle ──
    $('.ct-view-btn').on('click', function(){
        var view = $(this).data('view');
        $('.ct-view-btn').removeClass('active');$(this).addClass('active');
        if(view === 'kanban'){$('#listView').hide();$('#kanbanView').show();localStorage.setItem('ct_view','kanban');setTimeout(initTooltips,100);}
        else{$('#kanbanView').hide();$('#listView').show();localStorage.setItem('ct_view','list');setTimeout(initTooltips,100);}
    });
    if(localStorage.getItem('ct_view') === 'kanban') $('.ct-view-btn[data-view="kanban"]').trigger('click');

    // ══════════ Kanban Drag & Drop ══════════
    document.querySelectorAll('.ct-kb-col-body').forEach(function(colBody){
        new Sortable(colBody, {
            group: 'kanban-tickets',
            animation: 200,
            ghostClass: 'sortable-ghost',
            dragClass: 'sortable-drag',
            chosenClass: 'sortable-chosen',
            handle: '.ct-kb-card',
            filter: '.kb-act',           // Don't drag from action buttons
            preventOnFilter: false,
            onEnd: function(evt){
                var card      = evt.item;
                var tid       = $(card).data('tid');
                var newStatus = $(evt.to).data('status-id');
                var oldStatus = $(card).data('status-id');

                if(!tid || !newStatus || newStatus == oldStatus) return;

                // Update card data
                $(card).data('status-id', newStatus);

                // Update column counts
                updateColCounts();

                // AJAX: change status via feedback endpoint
                var statusName = $(evt.to).closest('.ct-kb-col').data('status-name');
                $.ajax({
                    url: feedbackUrl,
                    type: 'POST',
                    data: {
                        ticket_id: tid,
                        status_id: newStatus,
                        remarks: 'Status changed to ' + statusName + ' (via kanban drag)'
                    },
                    dataType: 'json',
                    success: function(r){
                        if(r.error === 'No'){
                            showToast('Status updated to ' + statusName, 'success');
                        } else {
                            showToast(r.message || 'Failed to update', 'error');
                            // Revert: reload page
                            setTimeout(function(){ location.reload(); }, 1000);
                        }
                    },
                    error: function(){
                        showToast('Network error', 'error');
                        setTimeout(function(){ location.reload(); }, 1000);
                    }
                });
            }
        });
    });

    function updateColCounts(){
        document.querySelectorAll('.ct-kb-col').forEach(function(col){
            var count = col.querySelectorAll('.ct-kb-card').length;
            col.querySelector('.ct-kb-col-count').textContent = count;
        });
    }

    function showToast(msg, type){
        if(type === 'success' && typeof show_success_alert === 'function') show_success_alert('Done', msg);
        else if(type === 'error' && typeof showAjaxError === 'function') showAjaxError('Error', msg);
        else alert(msg);
    }

    // ══════════ Kanban Reply ══════════
    $(document).on('click', '.kb-act-reply', function(e){
        e.preventDefault(); e.stopPropagation();
        var tid = $(this).data('tid');

        $.confirm({
            title: 'Quick Reply',
            columnClass: 'col-md-5 col-md-offset-3',
            content: '<div class="mb-2"><textarea class="form-control kb-reply-text" rows="3" placeholder="Your reply..."></textarea></div>' +
                     '<button type="button" class="btn btn-sm btn-primary kb-reply-submit"><i class="fas fa-reply me-1"></i>Submit</button>',
            buttons: { cancel: { text: 'Cancel' } },
            onContentReady: function(){
                var jc = this;
                jc.$content.find('.kb-reply-submit').on('click', function(){
                    var remarks = jc.$content.find('.kb-reply-text').val().trim();
                    if(!remarks){ alert('Reply is required.'); return; }
                    var $btn = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>...');
                    $.ajax({
                        url: feedbackUrl,
                        type: 'POST',
                        data: { ticket_id: tid, remarks: remarks },
                        dataType: 'json',
                        success: function(r){
                            $btn.prop('disabled', false).html('<i class="fas fa-reply me-1"></i>Submit');
                            if(r.error === 'No'){
                                jc.close();
                                showToast('Reply added', 'success');
                                // Update reply count on card
                                var $card = $('[data-tid="'+tid+'"]');
                                var $badge = $card.find('.fa-reply').parent();
                                if($badge.length){
                                    var cnt = parseInt($badge.text().trim()) || 0;
                                    $badge.html('<i class="fas fa-reply" style="font-size:.55rem"></i> '+(cnt+1));
                                } else {
                                    $card.find('.ct-kb-card-tags').append('<span style="font-size:.62rem;padding:2px 6px;border-radius:4px;background:var(--bs-gray-100);color:var(--bs-secondary-color);font-weight:600"><i class="fas fa-reply" style="font-size:.55rem"></i> 1</span>');
                                }
                            } else {
                                alert(r.message || 'Error');
                            }
                        },
                        error: function(){ $btn.prop('disabled', false); alert('Failed'); }
                    });
                });
            }
        });
    });

    // ══════════ Kanban View Replies (Offcanvas) ══════════
    $(document).on('click', '.kb-act-replies', function(e){
        e.preventDefault(); e.stopPropagation();
        var tid = $(this).data('tid');
        var $card = $(this).closest('.ct-kb-card');
        var cardTitle = $card.find('.ct-kb-card-title').text().trim();
        var ticketNo = $card.find('.ct-kb-card-ticket').text().trim();

        // Load replies via AJAX from detail page, or build a lightweight endpoint
        var $oc = $('#offcanvasScroll');
        if(!$oc.length){
            // Fallback: open detail in new tab
            window.open('<?= site_url("complaint/detail/") ?>' + tid, '_blank');
            return;
        }

        $('#offcanvasScrollLabel').text('Replies — ' + ticketNo + ' ' + cardTitle);
        var $body = $('#offcanvas_body');
        $body.html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Loading replies...</div>');

        // Show offcanvas
        var bsOc = bootstrap.Offcanvas.getOrCreateInstance($oc[0]);
        bsOc.show();

        // Fetch detail page and extract feedback section
        $.ajax({
            url: '<?= site_url("complaint/detail/") ?>' + tid,
            type: 'GET',
            dataType: 'html',
            success: function(html){
                // Parse and extract the conversation timeline
                var $parsed = $('<div>').html(html);
                var $timeline = $parsed.find('.cd-timeline').first();
                var $ticketInfo = $parsed.find('.cd-info-grid').first();
                var $remarks = $parsed.find('.cd-card-body > div[style*="pre-wrap"]').first();

                var content = '<div style="padding:4px">';

                // Ticket quick info
                if($ticketInfo.length){
                    content += '<div style="margin-bottom:12px">' + $ticketInfo[0].outerHTML + '</div>';
                }

                // Remarks
                if($remarks.length){
                    content += '<div style="margin-bottom:12px;padding:10px;background:var(--bs-gray-50);border-radius:8px;font-size:.84rem">' +
                               '<div style="font-size:.7rem;font-weight:700;color:var(--bs-secondary-color);text-transform:uppercase;margin-bottom:4px">Original Remarks</div>' +
                               $remarks.html() + '</div>';
                }

                // Replies thread
                if($timeline.length){
                    content += '<div style="font-size:.78rem;font-weight:700;color:var(--bs-heading-color);margin-bottom:8px"><i class="fas fa-comments me-1"></i>Conversation</div>';
                    content += $timeline[0].outerHTML;
                } else {
                    content += '<div class="text-center text-muted py-3" style="font-size:.82rem">No replies yet</div>';
                }

                // Add reply form
                content += '<div style="margin-top:14px;padding:12px;background:var(--bs-gray-50);border-radius:8px;border:1px solid var(--bs-gray-200)">';
                content += '<div style="font-size:.78rem;font-weight:700;margin-bottom:6px">Quick Reply</div>';
                content += '<textarea class="form-control form-control-sm oc-reply-text" rows="2" style="border-radius:6px;font-size:.82rem" placeholder="Your reply..."></textarea>';
                content += '<button type="button" class="btn btn-sm btn-primary mt-2 oc-reply-submit" data-tid="'+tid+'" style="border-radius:6px"><i class="fas fa-reply me-1"></i>Submit</button>';
                content += '</div>';

                content += '</div>';
                $body.html(content);
            },
            error: function(){
                $body.html('<div class="text-center text-danger py-3">Failed to load</div>');
            }
        });
    });

    // Submit reply from offcanvas
    $(document).on('click', '.oc-reply-submit', function(){
        var tid = $(this).data('tid');
        var remarks = $(this).closest('div').find('.oc-reply-text').val().trim();
        if(!remarks){ alert('Reply is required.'); return; }
        var $btn = $(this).prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>...');
        $.ajax({
            url: feedbackUrl, type:'POST',
            data: { ticket_id: tid, remarks: remarks },
            dataType: 'json',
            success: function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-reply me-1"></i>Submit');
                if(r.error === 'No'){
                    showToast('Reply added', 'success');
                    // Re-trigger to refresh
                    $('[data-tid="'+tid+'"] .kb-act-replies').trigger('click');
                } else { alert(r.message || 'Error'); }
            },
            error: function(){ $btn.prop('disabled',false).html('<i class="fas fa-reply me-1"></i>Submit'); alert('Failed'); }
        });
    });

    // ══════════ Kanban Card Click → Open Detail ══════════
    $(document).on('click', '.ct-kb-card', function(e){
        if($(e.target).closest('.kb-act, a, .ct-kb-card-overlay').length) return;
        var tid = $(this).data('tid');
        window.open('<?= site_url("complaint/detail/") ?>' + tid, '_blank');
    });
});
</script>

<?= $this->endSection() ?>
