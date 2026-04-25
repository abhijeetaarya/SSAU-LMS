<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
/* ── Page wrapper ── */
.qd-page{padding:3 2px;}

/* ── Stat Cards - single scrollable row ── */
.qd-cards{display:flex;gap:10px;margin-bottom:18px;overflow-x:auto;padding:4px 2px 8px;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;scrollbar-width:thin;scrollbar-color:#ddd transparent;}
.qd-cards::-webkit-scrollbar{height:3px;}
.qd-cards::-webkit-scrollbar-track{background:transparent;}
.qd-cards::-webkit-scrollbar-thumb{background:#ddd;border-radius:4px;}

/* Card wrapper - prevents hover border-radius clipping */
.qd-card-wrap{flex:1 0 0;min-width:135px;scroll-snap-align:start;padding:4px;}
.qd-card{position:relative;border-radius:20px;padding:16px 14px;color:#fff;cursor:pointer;
    transition:transform .4s cubic-bezier(.15,.83,.66,1),box-shadow .4s ease;
    overflow:hidden;min-height:110px;
    background:radial-gradient(178% 106% at 26% 106%,var(--card-glow) 0%,rgba(255,255,255,0) 72%),var(--card-bg);
    box-shadow:0 8px 24px var(--card-shadow);}
.qd-card:hover{transform:scale(1.04);box-shadow:0 14px 40px var(--card-shadow);}
.qd-card:active{transform:scale(0.97);}

/* Card color themes */
.qd-c1{--card-bg:linear-gradient(135deg,#3b82f6,#1d4ed8);--card-glow:rgba(59,130,246,.25);--card-shadow:rgba(29,78,216,.18);}
.qd-c2{--card-bg:linear-gradient(135deg,#f59e0b,#d97706);--card-glow:rgba(245,158,11,.25);--card-shadow:rgba(217,119,6,.18);}
.qd-c3{--card-bg:linear-gradient(135deg,#10b981,#059669);--card-glow:rgba(16,185,129,.25);--card-shadow:rgba(5,150,105,.18);}
.qd-c4{--card-bg:linear-gradient(135deg,#ef4444,#dc2626);--card-glow:rgba(239,68,68,.25);--card-shadow:rgba(220,38,38,.18);}
.qd-c5{--card-bg:linear-gradient(135deg,#f97316,#ea580c);--card-glow:rgba(249,115,22,.25);--card-shadow:rgba(234,88,12,.18);}
.qd-c6{--card-bg:linear-gradient(135deg,#0d9488,#0f766e);--card-glow:rgba(13,148,136,.25);--card-shadow:rgba(15,118,110,.18);}
.qd-c7{--card-bg:linear-gradient(135deg,#8b5cf6,#6d28d9);--card-glow:rgba(139,92,246,.25);--card-shadow:rgba(109,40,217,.18);}

/* Card inner elements */
.qd-card .qd-val{font-size:1.7rem;font-weight:800;line-height:1;margin-bottom:3px;position:relative;z-index:2;}
.qd-card .qd-lbl{font-size:.7rem;font-weight:500;opacity:.85;position:relative;z-index:2;white-space:nowrap;}
.qd-card .qd-icon{width:32px;height:32px;border-radius:10px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:.82rem;margin-bottom:8px;backdrop-filter:blur(4px);position:relative;z-index:2;}

/* ── Animated elements (card-1 style) ── */
.qd-card .qd-anim{position:absolute;pointer-events:none;z-index:1;}
.qd-orb{width:45px;height:45px;border-radius:50%;background:rgba(255,255,255,.15);right:-8px;top:-8px;animation:qdFloat 6s ease-in-out infinite;}
.qd-orb-glow{width:45px;height:45px;border-radius:50%;background:rgba(255,255,255,.08);right:-8px;top:-8px;animation:qdPulse 2s infinite;}
.qd-orb-sm{width:20px;height:20px;border-radius:50%;background:rgba(255,255,255,.1);right:35px;top:6px;animation:qdFloat 8s ease-in-out infinite reverse;}
.qd-float-icon{right:8px;bottom:6px;font-size:2.4rem;opacity:.1;animation:qdIconFloat 4s ease-in-out infinite;}
.qd-cloud{width:35px;height:14px;background:rgba(255,255,255,.1);border-radius:20px;right:50px;bottom:18px;animation:qdDrift 8s ease-in-out infinite;}
.qd-cloud::before{content:'';position:absolute;width:16px;height:16px;border-radius:50%;background:rgba(255,255,255,.08);top:-8px;left:6px;}
.qd-cloud-2{width:25px;height:10px;background:rgba(255,255,255,.06);border-radius:20px;right:16px;top:28px;animation:qdDrift 12s ease-in-out infinite reverse;}
.qd-sparkle{width:3px;height:3px;border-radius:50%;background:#fff;animation:qdSparkle 3s infinite;}
.qd-sparkle-1{right:22px;top:12px;}
.qd-sparkle-2{right:48px;bottom:22px;}
.qd-sparkle-3{right:70px;top:30px;}

@keyframes qdFloat{0%,100%{transform:translate(0,0) scale(1);}50%{transform:translate(-6px,8px) scale(1.12);}}
@keyframes qdPulse{0%{transform:scale(1);opacity:.15;}100%{transform:scale(1.5);opacity:0;}}
@keyframes qdIconFloat{0%,100%{transform:translateY(0) rotate(0deg);}50%{transform:translateY(-5px) rotate(4deg);}}
@keyframes qdDrift{0%,100%{transform:translateX(0);}50%{transform:translateX(10px);}}
@keyframes qdSparkle{0%,100%{opacity:0;transform:scale(0);}50%{opacity:.6;transform:scale(1);}}

/* ── Filter Bar ── */
.qd-filters{display:flex;gap:6px;flex-wrap:nowrap;overflow-x:auto;margin-bottom:14px;padding-bottom:4px;-webkit-overflow-scrolling:touch;}
.qd-filters::-webkit-scrollbar{height:0;}
.qd-pill{padding:5px 14px;border-radius:50px;font-size:.76rem;font-weight:600;border:2px solid #e5e7eb;background:#fff;color:#475467;cursor:pointer;transition:all .2s ease;white-space:nowrap;flex-shrink:0;}
.qd-pill:hover{border-color:#696cff;color:#696cff;transform:translateY(-1px);}
.qd-pill.active{background:linear-gradient(135deg,#696cff,#5b4fcf);color:#fff;border-color:transparent;box-shadow:0 4px 12px rgba(105,108,255,.3);}

/* ── Table Card ── */
.qd-table-card{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.04);border:1px solid #f2f4f7;overflow:hidden;}
.qd-table-card .table-responsive{overflow-x:auto;-webkit-overflow-scrolling:touch;}
.qd-table{width:100%;border-collapse:collapse;}
.qd-table th{font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;padding:.6rem .7rem;background:#fafbfc;border-bottom:1px solid #f2f4f7;white-space:nowrap;}
.qd-table td{padding:.55rem .7rem;font-size:.8rem;vertical-align:middle;border-bottom:1px solid #f8f9fb;}
.qd-table tbody tr{transition:background .1s;}
.qd-table tbody tr:hover{background:#f8faff;}

/* ── Status Badges ── */
.st{display:inline-flex;align-items:center;gap:3px;padding:3px 10px;border-radius:50px;font-size:.68rem;font-weight:700;letter-spacing:.2px;white-space:nowrap;}
.st-draft{background:#f1f5f9;color:#64748b;}
.st-sent{background:linear-gradient(135deg,#dbeafe,#eff6ff);color:#1d4ed8;}
.st-viewed{background:linear-gradient(135deg,#fef3c7,#fefce8);color:#92400e;}
.st-approved{background:linear-gradient(135deg,#d1fae5,#ecfdf5);color:#065f46;}
.st-expired{background:linear-gradient(135deg,#fee2e2,#fef2f2);color:#991b1b;}
.st-expiring{background:linear-gradient(135deg,#fed7aa,#fff7ed);color:#9a3412;animation:glow 2s infinite;}
@keyframes glow{0%,100%{box-shadow:0 0 0 0 rgba(249,115,22,.2)}50%{box-shadow:0 0 0 6px rgba(249,115,22,0)}}

/* ── Tracking Chips ── */
.tr-chip{display:inline-flex;align-items:center;gap:3px;padding:2px 7px;border-radius:6px;font-size:.66rem;font-weight:600;white-space:nowrap;}
.tr-chip-email{background:#fef9c3;color:#854d0e;}
.tr-chip-view{background:#ccfbf1;color:#0f766e;}
.tr-chip-ver{background:#ede9fe;color:#6d28d9;}
.tr-chip-off{background:#f8fafc;color:#cbd5e1;}

/* ── Action Buttons ── */
.qa{width:28px;height:28px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;font-size:.7rem;border:none;cursor:pointer;transition:all .15s;text-decoration:none;color:#fff;flex-shrink:0;}
.qa:hover{transform:scale(1.1);box-shadow:0 3px 10px rgba(0,0,0,.15);color:#fff;}
.qa-view{background:linear-gradient(135deg,#6366f1,#4f46e5);}
.qa-send{background:linear-gradient(135deg,#3b82f6,#2563eb);}
.qa-call{background:linear-gradient(135deg,#10b981,#059669);}
.qa-sms{background:linear-gradient(135deg,#f59e0b,#d97706);}
.qa-link{background:linear-gradient(135deg,#14b8a6,#0d9488);}

/* ── Customer Cell ── */
.cust-avatar{width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.7rem;flex-shrink:0;color:#fff;}
.cust-info{min-width:0;}
.cust-info .cust-name{font-weight:700;color:#0f172a;font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px;}
.cust-info .cust-email{font-size:.68rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px;}

/* ── Mobile card view for table rows ── */
.qd-mobile-cards{display:none;}
.qd-m-card{background:#fff;border-radius:14px;border:1px solid #f2f4f7;padding:14px;margin-bottom:10px;box-shadow:0 2px 8px rgba(0,0,0,.03);}
.qd-m-card .qd-m-top{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.qd-m-card .qd-m-top .cust-avatar{width:38px;height:38px;font-size:.78rem;}
.qd-m-card .qd-m-meta{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-bottom:10px;}
.qd-m-card .qd-m-row{display:flex;justify-content:space-between;align-items:center;font-size:.75rem;color:#667085;padding:3px 0;border-top:1px solid #f8f9fb;}
.qd-m-card .qd-m-row:first-of-type{border-top:none;}
.qd-m-card .qd-m-row .lbl{color:#94a3b8;font-weight:600;font-size:.68rem;text-transform:uppercase;letter-spacing:.3px;}
.qd-m-card .qd-m-actions{display:flex;gap:6px;margin-top:10px;padding-top:10px;border-top:1px solid #f2f4f7;}
.qd-m-card .qd-m-actions .qa{width:32px;height:32px;font-size:.75rem;}

/* ──────────── Responsive ──────────── */

/* XL: all 7 cards fit */
@media(min-width:1400px){
    .qd-card-wrap{min-width:0;flex:1 0 0;}
}

/* LG: 7 cards still fit but tighter */
@media(min-width:992px) and (max-width:1399px){
    .qd-card-wrap{min-width:120px;flex:1 0 120px;}
    .qd-card{padding:14px 12px;min-height:100px;}
    .qd-card .qd-val{font-size:1.5rem;}
    .qd-card .qd-icon{width:28px;height:28px;font-size:.78rem;}
    .qd-float-icon{font-size:2rem;}
}

/* MD: cards scroll horizontally */
@media(min-width:768px) and (max-width:991px){
    .qd-card-wrap{min-width:140px;flex:0 0 140px;}
    .qd-card{padding:14px 12px;min-height:96px;}
    .qd-card .qd-val{font-size:1.4rem;}
    .qd-card .qd-icon{width:28px;height:28px;font-size:.75rem;}
    .qd-float-icon{font-size:1.8rem;}
}

/* SM: card + table mobile adaptations */
@media(max-width:767px){
    .qd-page .container-xxl{padding-left:10px;padding-right:10px;}
    .qd-card-wrap{min-width:125px;flex:0 0 125px;}
    .qd-card{padding:12px 10px;min-height:88px;border-radius:16px;}
    .qd-card .qd-val{font-size:1.25rem;}
    .qd-card .qd-lbl{font-size:.65rem;}
    .qd-card .qd-icon{width:26px;height:26px;font-size:.72rem;margin-bottom:6px;}
    .qd-float-icon{font-size:1.6rem;right:4px;bottom:4px;}
    .qd-orb,.qd-orb-glow{width:35px;height:35px;}
    .qd-cloud{display:none;}
    .qd-cloud-2{display:none;}
    .qd-sparkle-3{display:none;}

    .qd-filters{gap:5px;}
    .qd-pill{padding:4px 12px;font-size:.72rem;}

    /* Hide desktop table, show mobile cards */
    .qd-table-card{display:none;}
    .qd-mobile-cards{display:block;}
}

/* XS: very small phones */
@media(max-width:400px){
    .qd-card-wrap{min-width:110px;flex:0 0 110px;}
    .qd-card{padding:10px 8px;min-height:80px;border-radius:14px;}
    .qd-card .qd-val{font-size:1.1rem;}
    .qd-card .qd-lbl{font-size:.6rem;}
    .qd-card .qd-icon{width:22px;height:22px;font-size:.65rem;margin-bottom:5px;border-radius:7px;}
    .qd-float-icon{font-size:1.3rem;}
    .qd-orb,.qd-orb-glow{width:28px;height:28px;}
    .qd-orb-sm{width:14px;height:14px;}
    .cust-info .cust-name,.cust-info .cust-email{max-width:140px;}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y qd-page">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.15rem"><?= esc($title) ?></h5>
            <small class="text-muted" style="font-size:.75rem">Track and manage all your quotations</small>
        </div>
        <?php if (auth()->user()->inGroup('superadmin', 'manager')): ?>
        <a href="<?= site_url('quotation/reports') ?>" class="btn btn-sm btn-primary" style="border-radius:10px;padding:6px 18px;font-size:.8rem;font-weight:600;">
            <i class="fas fa-chart-bar me-1"></i> Reports
        </a>
        <?php endif; ?>
    </div>

    <!-- Rep Filter Indicator -->
    <?php if (!empty($repFilter) && !empty($repName)): ?>
    <div class="d-flex align-items-center gap-2 mb-2" style="padding:6px 14px;background:#eef2ff;border:1px solid #c7d2fe;border-radius:8px;font-size:.82rem;color:#4338ca;">
        <i class="fas fa-user-circle"></i>
        <span>Showing quotations for <strong><?= esc($repName) ?></strong></span>
        <a href="<?= site_url('quotation' . ($activeFilter !== 'all' ? '?filter=' . $activeFilter : '')) ?>" style="margin-left:auto;font-size:.72rem;color:#6366f1;text-decoration:none;font-weight:600"><i class="fas fa-times me-1"></i>Clear</a>
    </div>
    <?php endif; ?>

    <!-- Date Filter -->
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3" id="qdDateFilter">
        <span class="text-muted" style="font-size:.75rem;font-weight:600">Sent between:</span>
        <input type="text" id="qdDateFrom" class="form-control form-control-sm" style="width:130px;font-size:.78rem;border-radius:8px" placeholder="From" value="<?= esc($dateFrom ?? '') ?>">
        <input type="text" id="qdDateTo" class="form-control form-control-sm" style="width:130px;font-size:.78rem;border-radius:8px" placeholder="To" value="<?= esc($dateTo ?? '') ?>">
        <button class="btn btn-sm btn-primary" id="qdDateApply" style="border-radius:8px;font-size:.76rem;padding:4px 14px"><i class="fas fa-check me-1"></i>Apply</button>
        <?php if (!empty($dateFrom) || !empty($dateTo)): ?>
        <a href="<?= site_url('quotation' . ($activeFilter !== 'all' ? '?filter=' . $activeFilter : '')) ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;font-size:.76rem;padding:4px 14px"><i class="fas fa-times me-1"></i>Clear</a>
        <?php endif; ?>
    </div>

    <!-- Stat Cards -->
    <?php
    $cards = [
        ['lbl'=>'Total Sent','val'=>$analytics['sent'],'icon'=>'far fa-paper-plane','class'=>'qd-c1','bg_icon'=>'fas fa-paper-plane'],
        ['lbl'=>'Viewed','val'=>$analytics['viewed'],'icon'=>'far fa-eye','class'=>'qd-c2','bg_icon'=>'fas fa-eye'],
        ['lbl'=>'Approved','val'=>$analytics['approved'],'icon'=>'fas fa-check-circle','class'=>'qd-c3','bg_icon'=>'fas fa-check-double'],
        ['lbl'=>'Expired','val'=>$analytics['expired'],'icon'=>'far fa-clock','class'=>'qd-c4','bg_icon'=>'fas fa-hourglass-end'],
        ['lbl'=>'Expiring','val'=>$analytics['expiring'],'icon'=>'fas fa-exclamation-triangle','class'=>'qd-c5','bg_icon'=>'fas fa-fire'],
        ['lbl'=>'View Rate','val'=>$analytics['view_rate'].'%','icon'=>'fas fa-chart-line','class'=>'qd-c6','bg_icon'=>'fas fa-chart-area'],
        ['lbl'=>'Conversion','val'=>$analytics['conv_rate'].'%','icon'=>'fas fa-trophy','class'=>'qd-c7','bg_icon'=>'fas fa-crown'],
    ];
    ?>
    <div class="qd-cards">
        <?php foreach($cards as $i => $c):?>
        <div class="qd-card-wrap">
            <div class="qd-card <?= $c['class'] ?>">
                <div class="qd-anim qd-orb" style="animation-delay:<?= $i * .3 ?>s"></div>
                <div class="qd-anim qd-orb-glow" style="animation-delay:<?= $i * .2 ?>s"></div>
                <div class="qd-anim qd-orb-sm" style="animation-delay:<?= $i * .5 ?>s"></div>
                <div class="qd-anim qd-cloud" style="animation-delay:<?= $i * .4 ?>s"></div>
                <div class="qd-anim qd-cloud-2" style="animation-delay:<?= $i * .6 ?>s"></div>
                <div class="qd-anim qd-sparkle qd-sparkle-1" style="animation-delay:<?= $i * .3 ?>s"></div>
                <div class="qd-anim qd-sparkle qd-sparkle-2" style="animation-delay:<?= $i * .5 + .5 ?>s"></div>
                <div class="qd-anim qd-sparkle qd-sparkle-3" style="animation-delay:<?= $i * .7 + 1 ?>s"></div>
                <div class="qd-anim qd-float-icon"><i class="<?= $c['bg_icon'] ?>"></i></div>
                <div class="qd-icon"><i class="<?= $c['icon'] ?>"></i></div>
                <div class="qd-val"><?= $c['val'] ?></div>
                <div class="qd-lbl"><?= $c['lbl'] ?></div>
            </div>
        </div>
        <?php endforeach;?>
    </div>

    <!-- Filters -->
    <?php
    $dateQs = '';
    if (!empty($dateFrom)) $dateQs .= '&date_from=' . urlencode($dateFrom);
    if (!empty($dateTo)) $dateQs .= '&date_to=' . urlencode($dateTo);
    if (!empty($repFilter)) $dateQs .= '&rep=' . (int)$repFilter;
    ?>
    <div class="qd-filters">
        <a href="<?= site_url('quotation') . ($dateQs ? '?' . ltrim($dateQs, '&') : '') ?>" class="qd-pill <?= $activeFilter === 'all' ? 'active' : '' ?>" style="text-decoration:none">All</a>
        <a href="<?= site_url('quotation?filter=sent') . $dateQs ?>" class="qd-pill <?= $activeFilter === 'sent' ? 'active' : '' ?>" style="text-decoration:none"><i class="far fa-paper-plane me-1"></i>Sent</a>
        <a href="<?= site_url('quotation?filter=viewed') . $dateQs ?>" class="qd-pill <?= $activeFilter === 'viewed' ? 'active' : '' ?>" style="text-decoration:none"><i class="far fa-eye me-1"></i>Viewed</a>
        <a href="<?= site_url('quotation?filter=approved') . $dateQs ?>" class="qd-pill <?= $activeFilter === 'approved' ? 'active' : '' ?>" style="text-decoration:none"><i class="fas fa-check me-1"></i>Approved</a>
        <a href="<?= site_url('quotation?filter=expired') . $dateQs ?>" class="qd-pill <?= $activeFilter === 'expired' ? 'active' : '' ?>" style="text-decoration:none"><i class="far fa-clock me-1"></i>Expired</a>
        <a href="<?= site_url('quotation?filter=expiring') . $dateQs ?>" class="qd-pill <?= $activeFilter === 'expiring' ? 'active' : '' ?>" style="text-decoration:none"><i class="fas fa-fire me-1"></i>Expiring</a>
    </div>

    <!-- Desktop Table -->
    <div class="qd-table-card">
        <div class="table-responsive">
            <table class="table mb-0 qd-table">
                <thead><tr>
                    <th>Customer</th>
                    <th>Status</th>
                    <th class="d-none d-md-table-cell">Sent</th>
                    <th class="d-none d-md-table-cell">Tracking</th>
                    <th class="d-none d-lg-table-cell">Rep</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody id="quotTable">
                <?php if(empty($rows)):?>
                <tr><td colspan="6" class="text-center text-muted py-5">
                    <i class="far fa-file-alt" style="font-size:2.5rem;opacity:.15;display:block;margin-bottom:8px"></i>
                    <div style="font-size:.85rem;font-weight:600">No quotations yet</div>
                    <div style="font-size:.75rem;color:#94a3b8">Send your first quotation from a lead's sales form</div>
                </td></tr>
                <?php else: foreach($rows as $r):
                    $status = $r['_status'] ?? 'draft';
                    $stClass = match($status){'sent'=>'st-sent','viewed'=>'st-viewed','approved'=>'st-approved','expired'=>'st-expired',default=>'st-draft'};
                    if(!empty($r['_expiring_soon'])) $stClass = 'st-expiring';
                    $viewCount  = (int)($r['quotation_view_count'] ?? 0);
                    $emailOpens = (int)($r['email_open_count'] ?? 0);
                    $version    = (int)($r['quotation_version'] ?? 1);
                    $initials   = strtoupper(substr($r['customer_name'] ?? '', 0, 1) . (strpos($r['customer_name'] ?? '', ' ') !== false ? substr($r['customer_name'], strpos($r['customer_name'], ' ') + 1, 1) : ''));
                    $avatarColors = ['#6366f1','#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#0d9488','#ec4899'];
                    $avatarBg = $avatarColors[($r['lead_id'] ?? 0) % count($avatarColors)];
                ?>
                <tr data-status="<?= $status ?>" data-expiring="<?= !empty($r['_expiring_soon'])?'1':'0' ?>">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="cust-avatar" style="background:<?= $avatarBg ?>"><?= $initials ?></div>
                            <div class="cust-info">
                                <div class="cust-name"><?= esc($r['customer_name'] ?? '-') ?></div>
                                <div class="cust-email"><?= esc($r['email'] ?? '') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="st <?= $stClass ?>">
                            <?= ucfirst($status) ?>
                            <?php if(!empty($r['_expiring_soon'])):?><i class="fas fa-fire ms-1"></i><?php endif;?>
                        </span>
                    </td>
                    <td class="d-none d-md-table-cell">
                        <div style="font-size:.78rem;color:#475467;font-weight:500"><?= !empty($r['quotation_sent_on']) ? date('d M', strtotime($r['quotation_sent_on'])) : '-' ?></div>
                        <div style="font-size:.65rem;color:#cbd5e1"><?= !empty($r['quotation_sent_on']) ? date('Y', strtotime($r['quotation_sent_on'])) : '' ?></div>
                    </td>
                    <td class="d-none d-md-table-cell">
                        <div class="d-flex gap-1 flex-wrap">
                            <span class="tr-chip <?= $emailOpens > 0 ? 'tr-chip-email' : 'tr-chip-off' ?>" title="Email opens">
                                <i class="far fa-envelope<?= $emailOpens > 0 ? '-open' : '' ?>"></i> <?= $emailOpens ?>
                            </span>
                            <span class="tr-chip <?= $viewCount > 0 ? 'tr-chip-view' : 'tr-chip-off' ?>" title="Page views">
                                <i class="far fa-eye"></i> <?= $viewCount ?>
                            </span>
                            <?php if($version > 1):?>
                            <span class="tr-chip tr-chip-ver" title="Version"><i class="fas fa-code-branch"></i> v<?= $version ?></span>
                            <?php endif;?>
                        </div>
                    </td>
                    <td class="d-none d-lg-table-cell" style="font-size:.78rem;color:#667085"><?= esc($r['sales_rep'] ?? '-') ?></td>
                    <?php
                    $rowApproved = ($r['quotation_approved'] ?? '') === 'Yes';
                    $rowManual   = $rowApproved && ($r['customer_signature'] ?? '') === 'Manually';
                    ?>
                    <td>
                        <div class="d-flex gap-1 flex-nowrap">
                            <a href="<?= site_url("quotation/{$r['lead_id']}") ?>" class="qa qa-view" title="View"><i class="far fa-eye"></i></a>
                            <?php if (!$rowApproved): ?>
                            <button class="qa qa-send qd-remind" title="Send Reminder" data-lead="<?= $r['lead_id'] ?>" data-name="<?= esc($r['customer_name'] ?? '') ?>"><i class="far fa-paper-plane"></i></button>
                            <?php endif; ?>
                            <?php if(!empty($r['phone_no'])):?>
                            <a href="tel:<?= esc($r['phone_no']) ?>" class="qa qa-call" title="Call"><i class="fas fa-phone-alt"></i></a>
                            <?php endif;?>
                            <?php if (!$rowManual): ?>
                            <button class="qa qa-link copy-link" title="Copy link" data-link="<?= site_url("customer/approval/{$r['encrypted_id']}") ?>"><i class="fas fa-link"></i></button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif;?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile Card View (shown below 768px) -->
    <div class="qd-mobile-cards" id="quotMobile">
        <?php if(empty($rows)):?>
        <div class="text-center text-muted py-5">
            <i class="far fa-file-alt" style="font-size:2.5rem;opacity:.15;display:block;margin-bottom:8px"></i>
            <div style="font-size:.85rem;font-weight:600">No quotations yet</div>
            <div style="font-size:.75rem;color:#94a3b8">Send your first quotation from a lead's sales form</div>
        </div>
        <?php else: foreach($rows as $r):
            $status = $r['_status'] ?? 'draft';
            $stClass = match($status){'sent'=>'st-sent','viewed'=>'st-viewed','approved'=>'st-approved','expired'=>'st-expired',default=>'st-draft'};
            if(!empty($r['_expiring_soon'])) $stClass = 'st-expiring';
            $viewCount  = (int)($r['quotation_view_count'] ?? 0);
            $emailOpens = (int)($r['email_open_count'] ?? 0);
            $version    = (int)($r['quotation_version'] ?? 1);
            $initials   = strtoupper(substr($r['customer_name'] ?? '', 0, 1) . (strpos($r['customer_name'] ?? '', ' ') !== false ? substr($r['customer_name'], strpos($r['customer_name'], ' ') + 1, 1) : ''));
            $avatarColors = ['#6366f1','#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#0d9488','#ec4899'];
            $avatarBg = $avatarColors[($r['lead_id'] ?? 0) % count($avatarColors)];
        ?>
        <div class="qd-m-card" data-status="<?= $status ?>" data-expiring="<?= !empty($r['_expiring_soon'])?'1':'0' ?>">
            <div class="qd-m-top">
                <div class="cust-avatar" style="background:<?= $avatarBg ?>"><?= $initials ?></div>
                <div style="min-width:0;flex:1">
                    <div style="font-weight:700;color:#0f172a;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($r['customer_name'] ?? '-') ?></div>
                    <div style="font-size:.7rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($r['email'] ?? '') ?></div>
                </div>
                <span class="st <?= $stClass ?>">
                    <?= ucfirst($status) ?>
                    <?php if(!empty($r['_expiring_soon'])):?><i class="fas fa-fire ms-1"></i><?php endif;?>
                </span>
            </div>
            <div class="qd-m-meta">
                <span class="tr-chip <?= $emailOpens > 0 ? 'tr-chip-email' : 'tr-chip-off' ?>"><i class="far fa-envelope<?= $emailOpens > 0 ? '-open' : '' ?>"></i> <?= $emailOpens ?></span>
                <span class="tr-chip <?= $viewCount > 0 ? 'tr-chip-view' : 'tr-chip-off' ?>"><i class="far fa-eye"></i> <?= $viewCount ?></span>
                <?php if($version > 1):?><span class="tr-chip tr-chip-ver"><i class="fas fa-code-branch"></i> v<?= $version ?></span><?php endif;?>
            </div>
            <div class="qd-m-row"><span class="lbl">Sent</span><span><?= !empty($r['quotation_sent_on']) ? date('d M Y', strtotime($r['quotation_sent_on'])) : '-' ?></span></div>
            <div class="qd-m-row"><span class="lbl">Rep</span><span><?= esc($r['sales_rep'] ?? '-') ?></span></div>
            <?php
            $mApproved = ($r['quotation_approved'] ?? '') === 'Yes';
            $mManual   = $mApproved && ($r['customer_signature'] ?? '') === 'Manually';
            ?>
            <div class="qd-m-actions">
                <a href="<?= site_url("quotation/{$r['lead_id']}") ?>" class="qa qa-view" title="View"><i class="far fa-eye"></i></a>
                <?php if (!$mApproved): ?>
                <button class="qa qa-send qd-remind" title="Send Reminder" data-lead="<?= $r['lead_id'] ?>" data-name="<?= esc($r['customer_name'] ?? '') ?>"><i class="far fa-paper-plane"></i></button>
                <?php endif; ?>
                <?php if(!empty($r['phone_no'])):?><a href="tel:<?= esc($r['phone_no']) ?>" class="qa qa-call" title="Call"><i class="fas fa-phone-alt"></i></a><?php endif;?>
                <?php if (!$mManual): ?>
                <button class="qa qa-link copy-link" title="Copy link" data-link="<?= site_url("customer/approval/{$r['encrypted_id']}") ?>"><i class="fas fa-link"></i></button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; endif;?>
    </div>

    <!-- Pagination -->
    <?php if($totalPages > 1):
        $filterParam = $activeFilter !== 'all' ? '&filter=' . $activeFilter : '';
        if (!empty($repFilter)) $filterParam .= '&rep=' . (int)$repFilter;
        if (!empty($dateFrom)) $filterParam .= '&date_from=' . urlencode($dateFrom);
        if (!empty($dateTo)) $filterParam .= '&date_to=' . urlencode($dateTo);
    ?>
    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2 px-2">
        <div style="font-size:.75rem;color:#94a3b8">
            Showing <?= number_format(($currentPage - 1) * $perPage + 1) ?>–<?= number_format(min($currentPage * $perPage, $totalRows)) ?> of <?= number_format($totalRows) ?>
        </div>
        <nav>
            <ul class="pagination pagination-sm mb-0" style="gap:3px">
                <?php if($currentPage > 1): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $currentPage - 1 ?><?= $filterParam ?>" style="border-radius:8px">&lsaquo;</a></li>
                <?php endif; ?>
                <?php
                    $start = max(1, $currentPage - 2);
                    $end   = min($totalPages, $currentPage + 2);
                    if($start > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=1<?= $filterParam ?>" style="border-radius:8px">1</a></li>
                        <?php if($start > 2): ?><li class="page-item disabled"><span class="page-link" style="border-radius:8px">...</span></li><?php endif; ?>
                    <?php endif;
                    for($p = $start; $p <= $end; $p++): ?>
                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $p ?><?= $filterParam ?>" style="border-radius:8px"><?= $p ?></a></li>
                <?php endfor;
                    if($end < $totalPages): ?>
                        <?php if($end < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link" style="border-radius:8px">...</span></li><?php endif; ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $totalPages ?><?= $filterParam ?>" style="border-radius:8px"><?= $totalPages ?></a></li>
                    <?php endif; ?>
                <?php if($currentPage < $totalPages): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $currentPage + 1 ?><?= $filterParam ?>" style="border-radius:8px">&rsaquo;</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<script>
$(function(){
    $(document).on('click','.copy-link',function(){
        navigator.clipboard.writeText($(this).data('link')).then(function(){show_success_alert('Copied','Link copied to clipboard');});
    });

    // ── Send Reminder Dialog ──
    $(document).on('click', '.qd-remind', function(){
        var leadId = $(this).data('lead');
        var name   = $(this).data('name') || '';

        $.confirm({
            title: '<i class="far fa-paper-plane me-2"></i>Send Reminder' + (name ? ' — ' + name : ''),
            columnClass: 'col-md-6 col-lg-4',
            type: 'blue',
            content:
                '<div class="mb-3">' +
                    '<label class="form-label fw-semibold" style="font-size:.82rem">Send via</label>' +
                    '<div class="d-flex gap-3">' +
                        '<label class="d-flex align-items-center gap-2" style="cursor:pointer"><input type="radio" name="qr_channel" value="email" class="form-check-input" checked><span style="font-size:.82rem"><i class="fas fa-envelope me-1 text-primary"></i>Email</span></label>' +
                        '<label class="d-flex align-items-center gap-2" style="cursor:pointer"><input type="radio" name="qr_channel" value="sms" class="form-check-input"><span style="font-size:.82rem"><i class="fas fa-sms me-1 text-success"></i>SMS</span></label>' +
                        '<label class="d-flex align-items-center gap-2" style="cursor:pointer"><input type="radio" name="qr_channel" value="both" class="form-check-input"><span style="font-size:.82rem"><i class="fas fa-paper-plane me-1 text-info"></i>Both</span></label>' +
                    '</div>' +
                '</div>',
            buttons: {
                send: {
                    text: '<i class="fas fa-paper-plane me-1"></i>Send Reminder',
                    btnClass: 'btn-primary',
                    action: function(){
                        var box = this;
                        var channel = box.$content.find('[name="qr_channel"]:checked').val();

                        box.buttons.send.disable();
                        box.buttons.send.setText('<i class="fas fa-spinner fa-spin me-1"></i>Sending...');

                        $.post("<?= site_url('quotation/send-reminder') ?>", {
                            lead_id: leadId,
                            channel: channel
                        }, function(resp){
                            if (resp.error === 'No') {
                                show_success_alert(resp.message || 'Reminder sent.');
                                box.close();
                            } else {
                                show_error_alert(resp.message || 'Failed.');
                                box.buttons.send.enable();
                                box.buttons.send.setText('<i class="fas fa-paper-plane me-1"></i>Send Reminder');
                            }
                        }, 'json').fail(function(){
                            show_error_alert('Request failed.');
                            box.buttons.send.enable();
                            box.buttons.send.setText('<i class="fas fa-paper-plane me-1"></i>Send Reminder');
                        });

                        return false;
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });
});
</script>

<script>
$(function(){
    flatpickr('#qdDateFrom', { dateFormat: 'Y-m-d', allowInput: true });
    flatpickr('#qdDateTo',   { dateFormat: 'Y-m-d', allowInput: true });

    $('#qdDateApply').on('click', function(){
        var from   = $('#qdDateFrom').val();
        var to     = $('#qdDateTo').val();
        var filter = '<?= esc($activeFilter ?? "all") ?>';
        var url    = '<?= site_url("quotation") ?>';
        var params = [];

        if (filter && filter !== 'all') params.push('filter=' + filter);
        if (from) params.push('date_from=' + from);
        if (to)   params.push('date_to=' + to);
        <?php if (!empty($repFilter)): ?>
        params.push('rep=<?= (int)$repFilter ?>');
        <?php endif; ?>

        window.location.href = url + (params.length ? '?' + params.join('&') : '');
    });
});
</script>
<?= $this->endSection() ?>
