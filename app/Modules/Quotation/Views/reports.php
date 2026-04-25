<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<?php
$pipeVal   = (float)($pipeline['pipeline_value'] ?? 0);
$wonVal    = (float)($pipeline['won_value'] ?? 0);
$totalVal  = $pipeVal + $wonVal;
$pipeCnt   = (int)($pipeline['pipeline_count'] ?? 0);
$totalSent = 0; $totalViewed = 0; $totalApproved = 0;
foreach(($repStats ?? []) as $rs){
    $totalSent     += (int)$rs['total_sent'];
    $totalViewed   += (int)$rs['total_viewed'];
    $totalApproved += (int)$rs['total_approved'];
}
$overallRate = $totalSent > 0 ? round($totalApproved / $totalSent * 100, 1) : 0;
?>

<style>
/* ── Page ── */
.rp-page{padding:3 2px;}

/* ── Header ── */
.rp-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;}
.rp-header h5{font-size:1.1rem;font-weight:800;color:#0f172a;margin:0;}
.rp-header small{font-size:.74rem;color:#94a3b8;}
.rp-header-actions{display:flex;gap:6px;}
.rp-btn{padding:6px 16px;border-radius:10px;font-size:.78rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.rp-btn-outline{background:#fff;color:#475467;border:1.5px solid #e5e7eb;}
.rp-btn-outline:hover{border-color:#696cff;color:#696cff;transform:translateY(-1px);box-shadow:0 4px 12px rgba(105,108,255,.1);}
.rp-btn-primary{background:linear-gradient(135deg,#696cff,#5b4fcf);color:#fff;border:none;}
.rp-btn-primary:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(105,108,255,.3);color:#fff;}

/* ── Pipeline Cards (animated) ── */
.rp-cards{display:flex;gap:12px;margin-bottom:20px;overflow-x:auto;padding:4px 2px 8px;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;scrollbar-width:thin;scrollbar-color:#ddd transparent;}
.rp-cards::-webkit-scrollbar{height:3px;}
.rp-cards::-webkit-scrollbar-track{background:transparent;}
.rp-cards::-webkit-scrollbar-thumb{background:#ddd;border-radius:4px;}
.rp-card-wrap{flex:1 0 0;min-width:160px;scroll-snap-align:start;padding:4px;}
.rp-stat{position:relative;border-radius:20px;padding:18px 16px;color:#fff;cursor:default;overflow:hidden;min-height:115px;
    background:radial-gradient(178% 106% at 26% 106%,var(--rp-glow) 0%,rgba(255,255,255,0) 72%),var(--rp-bg);
    box-shadow:0 8px 24px var(--rp-shadow);
    transition:transform .4s cubic-bezier(.15,.83,.66,1),box-shadow .4s ease;}
.rp-stat:hover{transform:scale(1.04);box-shadow:0 14px 40px var(--rp-shadow);}

.rp-s1{--rp-bg:linear-gradient(135deg,#3b82f6,#1e40af);--rp-glow:rgba(59,130,246,.25);--rp-shadow:rgba(30,64,175,.18);}
.rp-s2{--rp-bg:linear-gradient(135deg,#10b981,#047857);--rp-glow:rgba(16,185,129,.25);--rp-shadow:rgba(4,120,87,.18);}
.rp-s3{--rp-bg:linear-gradient(135deg,#8b5cf6,#6d28d9);--rp-glow:rgba(139,92,246,.25);--rp-shadow:rgba(109,40,217,.18);}
.rp-s4{--rp-bg:linear-gradient(135deg,#f59e0b,#b45309);--rp-glow:rgba(245,158,11,.25);--rp-shadow:rgba(180,83,9,.18);}
.rp-s5{--rp-bg:linear-gradient(135deg,#0d9488,#0f766e);--rp-glow:rgba(13,148,136,.25);--rp-shadow:rgba(15,118,110,.18);}
.rp-s6{--rp-bg:linear-gradient(135deg,#ec4899,#be185d);--rp-glow:rgba(236,72,153,.25);--rp-shadow:rgba(190,24,93,.18);}

.rp-stat .rp-ic{width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:.85rem;margin-bottom:8px;backdrop-filter:blur(4px);position:relative;z-index:2;}
.rp-stat .rp-val{font-size:1.65rem;font-weight:800;line-height:1;margin-bottom:3px;position:relative;z-index:2;}
.rp-stat .rp-lbl{font-size:.7rem;font-weight:500;opacity:.85;position:relative;z-index:2;white-space:nowrap;}
.rp-stat .rp-sub{font-size:.65rem;opacity:.65;margin-top:3px;position:relative;z-index:2;}

/* Animated elements */
.rp-stat .rp-anim{position:absolute;pointer-events:none;z-index:1;}
.rp-orb{width:45px;height:45px;border-radius:50%;background:rgba(255,255,255,.12);right:-8px;top:-8px;animation:rpFloat 6s ease-in-out infinite;}
.rp-orb-glow{width:45px;height:45px;border-radius:50%;background:rgba(255,255,255,.07);right:-8px;top:-8px;animation:rpPulse 2s infinite;}
.rp-float-icon{right:8px;bottom:6px;font-size:2.2rem;opacity:.08;animation:rpIconFloat 4s ease-in-out infinite;}
.rp-sparkle{width:3px;height:3px;border-radius:50%;background:#fff;animation:rpSparkle 3s infinite;}
.rp-sp1{right:20px;top:14px;}
.rp-sp2{right:50px;bottom:20px;animation-delay:1s;}

@keyframes rpFloat{0%,100%{transform:translate(0,0) scale(1);}50%{transform:translate(-6px,8px) scale(1.12);}}
@keyframes rpPulse{0%{transform:scale(1);opacity:.12;}100%{transform:scale(1.5);opacity:0;}}
@keyframes rpIconFloat{0%,100%{transform:translateY(0) rotate(0deg);}50%{transform:translateY(-5px) rotate(4deg);}}
@keyframes rpSparkle{0%,100%{opacity:0;transform:scale(0);}50%{opacity:.5;transform:scale(1);}}

/* ── Section Cards ── */
.rp-section{background:#fff;border-radius:18px;box-shadow:0 2px 14px rgba(0,0,0,.04);border:1px solid #f2f4f7;overflow:hidden;margin-bottom:16px;transition:box-shadow .25s ease;}
.rp-section:hover{box-shadow:0 4px 24px rgba(0,0,0,.07);}
.rp-section-head{padding:14px 18px;display:flex;align-items:center;gap:10px;border-bottom:1px solid #f2f4f7;background:linear-gradient(135deg,#fafbfc,#fff);}
.rp-section-head .rp-sh-icon{width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:.82rem;box-shadow:0 2px 8px rgba(0,0,0,.06);}
.rp-section-head h6{margin:0;font-size:.88rem;font-weight:700;color:#0f172a;}
.rp-section-head .rp-sh-badge{margin-left:auto;font-size:.65rem;font-weight:700;padding:3px 10px;border-radius:50px;background:#f1f5f9;color:#64748b;}
.rp-section-body{padding:18px 20px;}

/* ── Rep Table ── */
.rp-table{width:100%;border-collapse:collapse;}
.rp-table th{font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;padding:.6rem .7rem;background:#fafbfc;border-bottom:1px solid #f2f4f7;white-space:nowrap;}
.rp-table td{font-size:.8rem;padding:.55rem .7rem;border-bottom:1px solid #f8f9fb;vertical-align:middle;}
.rp-table tbody tr{transition:background .15s;}
.rp-table tbody tr:hover{background:#f8faff;}

/* Rep avatar */
.rp-rep{display:flex;align-items:center;gap:8px;}
.rp-rep-av{width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.7rem;color:#fff;flex-shrink:0;}
.rp-rep-name{font-weight:700;color:#0f172a;font-size:.82rem;}

/* Progress bar */
.rp-progress{display:flex;align-items:center;gap:6px;}
.rp-bar{height:7px;background:#f1f5f9;border-radius:4px;overflow:hidden;width:70px;flex-shrink:0;}
.rp-bar-fill{height:100%;border-radius:4px;transition:width .6s ease;}
.rp-rate{font-size:.78rem;font-weight:700;min-width:36px;}

/* Stat pills in table */
.rp-num{font-weight:700;font-size:.82rem;}
.rp-num-sent{color:#1d4ed8;}
.rp-num-viewed{color:#92400e;}
.rp-num-approved{color:#027a48;}
.rp-days{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;background:#f0fdf4;color:#027a48;}
.rp-days.slow{background:#fef3c7;color:#92400e;}
.rp-days.vslow{background:#fee2e2;color:#991b1b;}

/* ── Insights Cards ── */
.rp-insights{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px;}
.rp-insight{position:relative;background:#fff;border-radius:16px;padding:16px 14px;display:flex;align-items:center;gap:12px;
    border:1px solid #f2f4f7;box-shadow:0 2px 10px rgba(0,0,0,.03);transition:transform .25s ease,box-shadow .25s ease;overflow:hidden;}
.rp-insight:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.06);}
.rp-insight::before{content:'';position:absolute;left:0;top:0;bottom:0;width:4px;border-radius:4px 0 0 4px;background:var(--in-accent);}
.rp-insight .rp-in-icon{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0;
    background:var(--in-bg);color:var(--in-accent);}
.rp-insight .rp-in-body{min-width:0;flex:1;}
.rp-insight .rp-in-val{font-size:1.25rem;font-weight:800;color:#0f172a;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.rp-insight .rp-in-lbl{font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-top:1px;}
.rp-in-1{--in-accent:#3b82f6;--in-bg:#eff6ff;}
.rp-in-2{--in-accent:#10b981;--in-bg:#ecfdf5;}
.rp-in-3{--in-accent:#8b5cf6;--in-bg:#f5f3ff;}
.rp-in-4{--in-accent:#f59e0b;--in-bg:#fffbeb;}

/* ── Funnel Steps ── */
.rp-funnel{display:flex;flex-direction:column;gap:0;}
.rp-funnel-step{display:flex;align-items:center;gap:12px;padding:10px 0;}
.rp-fs-icon{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0;box-shadow:0 2px 8px rgba(0,0,0,.05);}
.rp-fs-info{flex:1;min-width:0;}
.rp-fs-top{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:5px;}
.rp-fs-label{font-size:.78rem;font-weight:600;color:#475467;}
.rp-fs-count{font-size:1.1rem;font-weight:800;}
.rp-fs-bar-track{height:8px;background:#f1f5f9;border-radius:6px;overflow:hidden;margin-bottom:3px;}
.rp-fs-bar-fill{height:100%;border-radius:6px;transition:width .8s cubic-bezier(.25,.8,.25,1);box-shadow:0 1px 4px rgba(0,0,0,.08);}
.rp-fs-pct{font-size:.68rem;font-weight:700;text-align:right;}
.rp-funnel-arrow{text-align:center;color:#cbd5e1;font-size:.6rem;padding:2px 0;margin-left:18px;}

/* ── Mobile rep cards ── */
.rp-mobile-reps{display:none;}
.rp-m-rep{background:#fff;border-radius:14px;border:1px solid #f2f4f7;padding:14px;margin-bottom:10px;box-shadow:0 2px 8px rgba(0,0,0,.03);}
.rp-m-rep-top{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.rp-m-rep-stats{display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;margin-bottom:10px;}
.rp-m-rep-stat{text-align:center;padding:8px 4px;background:#f8fafc;border-radius:10px;border:1px solid #f2f4f7;}
.rp-m-rep-stat .v{font-size:1.1rem;font-weight:800;display:block;}
.rp-m-rep-stat .l{font-size:.6rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.3px;}
.rp-m-rep-bottom{display:flex;justify-content:space-between;align-items:center;padding-top:8px;border-top:1px solid #f2f4f7;}

/* ── Responsive ── */
@media(min-width:992px) and (max-width:1399px){
    .rp-card-wrap{min-width:140px;flex:1 0 140px;}
    .rp-stat{padding:14px 12px;min-height:100px;}
    .rp-stat .rp-val{font-size:1.4rem;}
    .rp-stat .rp-ic{width:28px;height:28px;font-size:.78rem;}
}
@media(min-width:768px) and (max-width:991px){
    .rp-card-wrap{min-width:140px;flex:0 0 140px;}
    .rp-stat{padding:14px 12px;min-height:96px;}
    .rp-stat .rp-val{font-size:1.35rem;}
}
@media(max-width:767px){
    .rp-page .container-xxl{padding-left:10px;padding-right:10px;}
    .rp-card-wrap{min-width:125px;flex:0 0 125px;}
    .rp-stat{padding:12px 10px;min-height:88px;border-radius:16px;}
    .rp-stat .rp-val{font-size:1.2rem;}
    .rp-stat .rp-lbl{font-size:.64rem;}
    .rp-stat .rp-ic{width:26px;height:26px;font-size:.72rem;margin-bottom:6px;}
    .rp-orb,.rp-orb-glow{width:30px;height:30px;}
    .rp-float-icon{font-size:1.5rem;}
    .rp-sp2{display:none;}
    .rp-section-body{padding:12px;}
    .rp-header h5{font-size:1rem;}
    .rp-btn{padding:5px 12px;font-size:.72rem;}
    .rp-insights{grid-template-columns:1fr 1fr;}
    /* Hide desktop table, show mobile cards */
    .rp-desktop-table{display:none;}
    .rp-mobile-reps{display:block;}
}
@media(max-width:400px){
    .rp-card-wrap{min-width:110px;flex:0 0 110px;}
    .rp-stat{padding:10px 8px;min-height:78px;border-radius:14px;}
    .rp-stat .rp-val{font-size:1.05rem;}
    .rp-stat .rp-lbl{font-size:.58rem;}
    .rp-stat .rp-ic{width:22px;height:22px;font-size:.65rem;}
    .rp-insights{grid-template-columns:1fr;}
    .rp-m-rep-stats{grid-template-columns:1fr 1fr 1fr;}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y rp-page">

    <!-- Header -->
    <div class="rp-header">
        <div>
            <h5><?= esc($title) ?></h5>
            <small>Quotation performance analytics &amp; insights</small>
        </div>
        <div class="rp-header-actions">
            <button class="rp-btn rp-btn-outline" id="exportCsv"><i class="fas fa-file-csv"></i> Export</button>
            <a href="<?= site_url('quotation') ?>" class="rp-btn rp-btn-primary"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>
    </div>

    <!-- Pipeline Stat Cards -->
    <?php
    $stats = [
        ['lbl'=>'Pipeline Value','val'=>'$'.number_format($pipeVal,0),'sub'=>$pipeCnt.' pending','icon'=>'fas fa-funnel-dollar','bg'=>'fas fa-chart-line','cls'=>'rp-s1'],
        ['lbl'=>'Won Value','val'=>'$'.number_format($wonVal,0),'sub'=>$totalApproved.' approved','icon'=>'fas fa-trophy','bg'=>'fas fa-check-double','cls'=>'rp-s2'],
        ['lbl'=>'Total Quoted','val'=>'$'.number_format($totalVal,0),'sub'=>$totalSent.' quotations','icon'=>'fas fa-file-invoice-dollar','bg'=>'fas fa-layer-group','cls'=>'rp-s3'],
        ['lbl'=>'Total Sent','val'=>$totalSent,'sub'=>'all reps','icon'=>'far fa-paper-plane','bg'=>'fas fa-paper-plane','cls'=>'rp-s4'],
        ['lbl'=>'Total Viewed','val'=>$totalViewed,'sub'=>($totalSent>0?round($totalViewed/$totalSent*100,1):'0').'% view rate','icon'=>'far fa-eye','bg'=>'fas fa-eye','cls'=>'rp-s5'],
        ['lbl'=>'Conversion','val'=>$overallRate.'%','sub'=>$totalApproved.' of '.$totalSent,'icon'=>'fas fa-bullseye','bg'=>'fas fa-percentage','cls'=>'rp-s6'],
    ];
    ?>
    <div class="rp-cards">
        <?php foreach($stats as $i => $s):?>
        <div class="rp-card-wrap">
            <div class="rp-stat <?= $s['cls'] ?>">
                <div class="rp-anim rp-orb" style="animation-delay:<?= $i*.3 ?>s"></div>
                <div class="rp-anim rp-orb-glow" style="animation-delay:<?= $i*.2 ?>s"></div>
                <div class="rp-anim rp-sparkle rp-sp1" style="animation-delay:<?= $i*.3 ?>s"></div>
                <div class="rp-anim rp-sparkle rp-sp2" style="animation-delay:<?= $i*.5+.5 ?>s"></div>
                <div class="rp-anim rp-float-icon"><i class="<?= $s['bg'] ?>"></i></div>
                <div class="rp-ic"><i class="<?= $s['icon'] ?>"></i></div>
                <div class="rp-val"><?= $s['val'] ?></div>
                <div class="rp-lbl"><?= $s['lbl'] ?></div>
                <?php if(!empty($s['sub'])):?><div class="rp-sub"><?= $s['sub'] ?></div><?php endif;?>
            </div>
        </div>
        <?php endforeach;?>
    </div>

    <div class="row g-3">

        <!-- Rep Performance -->
        <div class="col-lg-7">
            <div class="rp-section">
                <div class="rp-section-head">
                    <div class="rp-sh-icon" style="background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#2563eb"><i class="fas fa-users"></i></div>
                    <h6>Sales Rep Performance</h6>
                    <span class="rp-sh-badge"><?= count($repStats ?? []) ?> rep<?= count($repStats ?? []) !== 1 ? 's' : '' ?></span>
                </div>
                <div class="rp-section-body p-0">
                    <!-- Desktop Table -->
                    <div class="table-responsive rp-desktop-table">
                        <table class="rp-table" id="repTable">
                            <thead>
                                <tr>
                                    <th>Rep</th>
                                    <th class="text-center">Sent</th>
                                    <th class="text-center">Viewed</th>
                                    <th class="text-center">Approved</th>
                                    <th>Conversion</th>
                                    <th class="text-center">Avg Days</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($repStats)):?>
                                <tr><td colspan="6" class="text-center text-muted py-4">
                                    <i class="fas fa-chart-pie" style="font-size:1.8rem;opacity:.1;display:block;margin-bottom:6px"></i>
                                    <div style="font-size:.82rem;font-weight:600">No performance data yet</div>
                                    <div style="font-size:.72rem;color:#94a3b8">Send quotations to see stats</div>
                                </td></tr>
                                <?php else:
                                    $repColors = ['#6366f1','#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#0d9488','#ec4899'];
                                    foreach($repStats as $ri => $rep):
                                    $rate = (float)($rep['conv_rate'] ?? 0);
                                    $barColor = $rate >= 50 ? '#10b981' : ($rate >= 25 ? '#f59e0b' : '#ef4444');
                                    $rateColor = $rate >= 50 ? '#027a48' : ($rate >= 25 ? '#92400e' : '#991b1b');
                                    $avgD = $rep['avg_days_to_approve'] ? round((float)$rep['avg_days_to_approve'], 1) : null;
                                    $daysCls = $avgD === null ? '' : ($avgD <= 5 ? '' : ($avgD <= 14 ? 'slow' : 'vslow'));
                                    $avBg = $repColors[$ri % count($repColors)];
                                    $repInitials = strtoupper(substr($rep['rep_name'] ?? '', 0, 1) . (strpos($rep['rep_name'] ?? '', ' ') !== false ? substr($rep['rep_name'], strpos($rep['rep_name'], ' ') + 1, 1) : ''));
                                ?>
                                <tr>
                                    <td>
                                        <div class="rp-rep">
                                            <div class="rp-rep-av" style="background:<?= $avBg ?>"><?= $repInitials ?></div>
                                            <span class="rp-rep-name"><?= esc($rep['rep_name'] ?? '-') ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center"><a href="<?= site_url('quotation?filter=sent&rep=' . (int)$rep['rep_id']) ?>" class="rp-num rp-num-sent" style="text-decoration:none" title="View sent quotations"><?= (int)$rep['total_sent'] ?></a></td>
                                    <td class="text-center"><a href="<?= site_url('quotation?filter=viewed&rep=' . (int)$rep['rep_id']) ?>" class="rp-num rp-num-viewed" style="text-decoration:none" title="View viewed quotations"><?= (int)$rep['total_viewed'] ?></a></td>
                                    <td class="text-center"><a href="<?= site_url('quotation?filter=approved&rep=' . (int)$rep['rep_id']) ?>" class="rp-num rp-num-approved" style="text-decoration:none" title="View approved quotations"><?= (int)$rep['total_approved'] ?></a></td>
                                    <td>
                                        <div class="rp-progress">
                                            <div class="rp-bar"><div class="rp-bar-fill" style="width:<?= min(100,$rate) ?>%;background:<?= $barColor ?>"></div></div>
                                            <span class="rp-rate" style="color:<?= $rateColor ?>"><?= $rate ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if($avgD !== null):?>
                                        <span class="rp-days <?= $daysCls ?>"><i class="far fa-clock"></i> <?= $avgD ?>d</span>
                                        <?php else:?>
                                        <span style="color:#cbd5e1;font-size:.75rem">-</span>
                                        <?php endif;?>
                                    </td>
                                </tr>
                                <?php endforeach; endif;?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Rep Cards -->
                    <div class="rp-mobile-reps" style="padding:12px">
                        <?php if(empty($repStats)):?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-pie" style="font-size:1.8rem;opacity:.1;display:block;margin-bottom:6px"></i>
                            <div style="font-size:.82rem;font-weight:600">No data yet</div>
                        </div>
                        <?php else:
                            $repColors = ['#6366f1','#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#0d9488','#ec4899'];
                            foreach($repStats as $ri => $rep):
                            $rate = (float)($rep['conv_rate'] ?? 0);
                            $barColor = $rate >= 50 ? '#10b981' : ($rate >= 25 ? '#f59e0b' : '#ef4444');
                            $rateColor = $rate >= 50 ? '#027a48' : ($rate >= 25 ? '#92400e' : '#991b1b');
                            $avgD = $rep['avg_days_to_approve'] ? round((float)$rep['avg_days_to_approve'], 1) : null;
                            $daysCls = $avgD === null ? '' : ($avgD <= 5 ? '' : ($avgD <= 14 ? 'slow' : 'vslow'));
                            $avBg = $repColors[$ri % count($repColors)];
                            $repInitials = strtoupper(substr($rep['rep_name'] ?? '', 0, 1) . (strpos($rep['rep_name'] ?? '', ' ') !== false ? substr($rep['rep_name'], strpos($rep['rep_name'], ' ') + 1, 1) : ''));
                        ?>
                        <div class="rp-m-rep">
                            <div class="rp-m-rep-top">
                                <div class="rp-rep-av" style="background:<?= $avBg ?>"><?= $repInitials ?></div>
                                <div style="flex:1">
                                    <div style="font-weight:700;color:#0f172a;font-size:.88rem"><?= esc($rep['rep_name'] ?? '-') ?></div>
                                </div>
                                <div class="rp-progress" style="flex-shrink:0">
                                    <div class="rp-bar" style="width:50px"><div class="rp-bar-fill" style="width:<?= min(100,$rate) ?>%;background:<?= $barColor ?>"></div></div>
                                    <span class="rp-rate" style="color:<?= $rateColor ?>;font-size:.75rem"><?= $rate ?>%</span>
                                </div>
                            </div>
                            <div class="rp-m-rep-stats">
                                <a href="<?= site_url('quotation?filter=sent&rep=' . (int)$rep['rep_id']) ?>" class="rp-m-rep-stat" style="text-decoration:none"><span class="v" style="color:#1d4ed8"><?= (int)$rep['total_sent'] ?></span><span class="l">Sent</span></a>
                                <a href="<?= site_url('quotation?filter=viewed&rep=' . (int)$rep['rep_id']) ?>" class="rp-m-rep-stat" style="text-decoration:none"><span class="v" style="color:#92400e"><?= (int)$rep['total_viewed'] ?></span><span class="l">Viewed</span></a>
                                <a href="<?= site_url('quotation?filter=approved&rep=' . (int)$rep['rep_id']) ?>" class="rp-m-rep-stat" style="text-decoration:none"><span class="v" style="color:#027a48"><?= (int)$rep['total_approved'] ?></span><span class="l">Approved</span></a>
                            </div>
                            <div class="rp-m-rep-bottom">
                                <span style="font-size:.7rem;color:#94a3b8;font-weight:600">AVG DAYS</span>
                                <?php if($avgD !== null):?>
                                <span class="rp-days <?= $daysCls ?>"><i class="far fa-clock"></i> <?= $avgD ?>d</span>
                                <?php else:?>
                                <span style="color:#cbd5e1;font-size:.75rem">-</span>
                                <?php endif;?>
                            </div>
                        </div>
                        <?php endforeach; endif;?>
                    </div>

                </div>
            </div>

            <!-- Quick Insights -->
            <?php
            $bestRep = !empty($repStats) ? $repStats[0] : null;
            $avgDaysAll = 0; $avgCnt = 0;
            foreach(($repStats ?? []) as $rs){if($rs['avg_days_to_approve']){$avgDaysAll+=(float)$rs['avg_days_to_approve'];$avgCnt++;}}
            $avgDaysAll = $avgCnt > 0 ? round($avgDaysAll/$avgCnt, 1) : 0;
            ?>
            <div class="rp-insights">
                <div class="rp-insight rp-in-1">
                    <div class="rp-in-icon"><i class="fas fa-hourglass-half"></i></div>
                    <div class="rp-in-body">
                        <div class="rp-in-val"><?= $pipeCnt ?></div>
                        <div class="rp-in-lbl">Pending Quotations</div>
                    </div>
                </div>
                <div class="rp-insight rp-in-2">
                    <div class="rp-in-icon"><i class="fas fa-eye"></i></div>
                    <div class="rp-in-body">
                        <div class="rp-in-val"><?= $totalSent > 0 ? round($totalViewed/$totalSent*100,1) : 0 ?>%</div>
                        <div class="rp-in-lbl">Overall View Rate</div>
                    </div>
                </div>
                <div class="rp-insight rp-in-3">
                    <div class="rp-in-icon"><i class="fas fa-stopwatch"></i></div>
                    <div class="rp-in-body">
                        <div class="rp-in-val"><?= $avgDaysAll ?>d</div>
                        <div class="rp-in-lbl">Avg Time to Close</div>
                    </div>
                </div>
                <div class="rp-insight rp-in-4">
                    <div class="rp-in-icon"><i class="fas fa-crown"></i></div>
                    <div class="rp-in-body">
                        <div class="rp-in-val"><?= esc($bestRep['rep_name'] ?? '-') ?></div>
                        <div class="rp-in-lbl">Top Performer</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Column -->
        <div class="col-lg-5">

            <!-- Monthly Trend -->
            <div class="rp-section">
                <div class="rp-section-head">
                    <div class="rp-sh-icon" style="background:linear-gradient(135deg,#ecfdf5,#d1fae5);color:#059669"><i class="fas fa-chart-area"></i></div>
                    <h6>Monthly Trend</h6>
                    <span class="rp-sh-badge">Last 12 months</span>
                </div>
                <div class="rp-section-body" style="padding-bottom:10px">
                    <div id="trendChart" style="min-height:280px"></div>
                </div>
            </div>

            <!-- Conversion Funnel -->
            <div class="rp-section">
                <div class="rp-section-head">
                    <div class="rp-sh-icon" style="background:linear-gradient(135deg,#fef3c7,#fde68a);color:#b45309"><i class="fas fa-filter"></i></div>
                    <h6>Conversion Funnel</h6>
                    <span class="rp-sh-badge"><?= $overallRate ?>% overall</span>
                </div>
                <div class="rp-section-body">
                    <!-- Funnel visual steps -->
                    <div class="rp-funnel">
                        <?php
                        $funnelSteps = [
                            ['lbl'=>'Sent','val'=>$totalSent,'pct'=>100,'color'=>'#3b82f6','bg'=>'#eff6ff','icon'=>'far fa-paper-plane'],
                            ['lbl'=>'Viewed','val'=>$totalViewed,'pct'=>$totalSent>0?round($totalViewed/$totalSent*100,1):0,'color'=>'#f59e0b','bg'=>'#fffbeb','icon'=>'far fa-eye'],
                            ['lbl'=>'Approved','val'=>$totalApproved,'pct'=>$totalSent>0?round($totalApproved/$totalSent*100,1):0,'color'=>'#10b981','bg'=>'#ecfdf5','icon'=>'fas fa-check-circle'],
                        ];
                        foreach($funnelSteps as $fi => $fs):
                        ?>
                        <div class="rp-funnel-step">
                            <div class="rp-fs-icon" style="background:<?= $fs['bg'] ?>;color:<?= $fs['color'] ?>"><i class="<?= $fs['icon'] ?>"></i></div>
                            <div class="rp-fs-info">
                                <div class="rp-fs-top">
                                    <span class="rp-fs-label"><?= $fs['lbl'] ?></span>
                                    <span class="rp-fs-count" style="color:<?= $fs['color'] ?>"><?= $fs['val'] ?></span>
                                </div>
                                <div class="rp-fs-bar-track">
                                    <div class="rp-fs-bar-fill" style="width:<?= $fs['pct'] ?>%;background:linear-gradient(90deg,<?= $fs['color'] ?>,<?= $fs['color'] ?>cc)"></div>
                                </div>
                                <div class="rp-fs-pct" style="color:<?= $fs['color'] ?>"><?= $fs['pct'] ?>%</div>
                            </div>
                        </div>
                        <?php if($fi < count($funnelSteps)-1):?>
                        <div class="rp-funnel-arrow"><i class="fas fa-chevron-down"></i></div>
                        <?php endif; endforeach;?>
                    </div>

                    <!-- Donut chart beside funnel -->
                    <div id="funnelChart" style="min-height:200px;margin-top:10px"></div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/apex-charts/apexcharts.js') ?>"></script>
<script>
$(function(){
    var months   = <?= json_encode(array_column($monthlyTrend, 'month')) ?>;
    var sent     = <?= json_encode(array_map('intval', array_column($monthlyTrend, 'sent'))) ?>;
    var approved = <?= json_encode(array_map('intval', array_column($monthlyTrend, 'approved'))) ?>;

    var monthLabels = months.map(function(m){
        var p = m.split('-');
        var n = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return n[parseInt(p[1])] + " '" + p[0].slice(-2);
    });

    // ── Monthly Trend (polished area chart) ──
    if(months.length > 0){
        new ApexCharts(document.querySelector('#trendChart'),{
            chart:{
                type:'area',height:280,toolbar:{show:false},fontFamily:'Inter, sans-serif',
                zoom:{enabled:false},
                animations:{enabled:true,easing:'easeinout',speed:800,
                    animateGradually:{enabled:true,delay:150}},
                dropShadow:{enabled:true,top:3,left:0,blur:8,opacity:.06,color:'#3b82f6'}
            },
            series:[{name:'Sent',data:sent},{name:'Approved',data:approved}],
            xaxis:{
                categories:monthLabels,
                labels:{style:{fontSize:'11px',fontWeight:500,colors:'#94a3b8',fontFamily:'inherit'},rotateAlways:false},
                axisBorder:{show:false},axisTicks:{show:false},
                crosshairs:{show:true,stroke:{color:'#e2e8f0',width:1,dashArray:3}}
            },
            yaxis:{
                labels:{style:{fontSize:'11px',fontWeight:500,colors:'#94a3b8'},
                    formatter:function(v){return Math.round(v)}},
                min:0,forceNiceScale:true
            },
            colors:['#3b82f6','#10b981'],
            stroke:{width:[2.5,2.5],curve:'smooth',lineCap:'round'},
            fill:{
                type:'gradient',
                gradient:{type:'vertical',shadeIntensity:0,opacityFrom:.4,opacityTo:.02,stops:[0,90,100],
                    colorStops:[
                        [{offset:0,color:'#3b82f6',opacity:.3},{offset:100,color:'#3b82f6',opacity:.02}],
                        [{offset:0,color:'#10b981',opacity:.25},{offset:100,color:'#10b981',opacity:.02}]
                    ]}
            },
            markers:{size:0,hover:{size:6,sizeOffset:3},strokeWidth:2,strokeColors:'#fff',
                colors:['#3b82f6','#10b981'],shape:'circle',discrete:[]},
            legend:{
                position:'top',horizontalAlign:'left',fontSize:'12px',fontWeight:600,fontFamily:'inherit',
                markers:{size:5,shape:'circle',offsetX:-2},
                labels:{colors:'#475467'},
                itemMargin:{horizontal:12,vertical:4}
            },
            dataLabels:{enabled:false},
            grid:{borderColor:'#f2f4f7',strokeDashArray:4,
                padding:{top:-8,left:4,right:4,bottom:0},
                xaxis:{lines:{show:false}},yaxis:{lines:{show:true}}},
            tooltip:{
                theme:'light',shared:true,intersect:false,
                style:{fontSize:'12px',fontFamily:'inherit'},
                x:{format:'MMM yyyy'},
                y:{formatter:function(v){return '<b>'+v+'</b> quotation'+(v!==1?'s':'')}},
                marker:{show:true}
            },
            responsive:[{breakpoint:576,options:{chart:{height:220},
                xaxis:{labels:{style:{fontSize:'9px'},rotate:-45,rotateAlways:true}},
                legend:{fontSize:'10px'}}}]
        }).render();
    } else {
        $('#trendChart').html('<div class="text-center py-5" style="color:#cbd5e1"><i class="fas fa-chart-area" style="font-size:2.5rem;opacity:.15;display:block;margin-bottom:8px"></i><div style="font-size:.82rem;font-weight:600;color:#94a3b8">No trend data yet</div><div style="font-size:.72rem;color:#cbd5e1">Send quotations to see monthly trends</div></div>');
    }

    // ── Conversion Donut ──
    var fSent=<?= $totalSent ?>,fViewed=<?= $totalViewed ?>,fApproved=<?= $totalApproved ?>;
    var fNotViewed = Math.max(0, fSent - fViewed);
    var fViewedOnly = Math.max(0, fViewed - fApproved);
    if(fSent > 0){
        new ApexCharts(document.querySelector('#funnelChart'),{
            chart:{type:'donut',height:200,fontFamily:'Inter, sans-serif',
                animations:{enabled:true,easing:'easeinout',speed:600}},
            series:[fApproved, fViewedOnly, fNotViewed],
            labels:['Approved','Viewed Only','Not Viewed'],
            colors:['#10b981','#f59e0b','#e2e8f0'],
            plotOptions:{
                pie:{
                    donut:{
                        size:'72%',
                        labels:{
                            show:true,
                            name:{show:true,fontSize:'13px',fontWeight:700,color:'#475467',offsetY:-6},
                            value:{show:true,fontSize:'22px',fontWeight:800,color:'#0f172a',offsetY:4,
                                formatter:function(v){return v}},
                            total:{show:true,showAlways:true,label:'Approved',fontSize:'11px',fontWeight:600,color:'#94a3b8',
                                formatter:function(w){return w.globals.seriesTotals[0]}}
                        }
                    },
                    expandOnClick:false
                }
            },
            stroke:{width:3,colors:['#fff']},
            dataLabels:{enabled:false},
            legend:{
                position:'bottom',fontSize:'11px',fontWeight:600,fontFamily:'inherit',
                markers:{size:5,shape:'circle',offsetX:-3},
                labels:{colors:'#64748b'},
                itemMargin:{horizontal:8,vertical:2}
            },
            tooltip:{
                enabled:true,
                style:{fontSize:'12px'},
                y:{formatter:function(v){
                    var pct = fSent > 0 ? Math.round(v/fSent*100) : 0;
                    return v + ' (' + pct + '%)';
                }}
            },
            responsive:[{breakpoint:576,options:{chart:{height:180},
                plotOptions:{pie:{donut:{size:'68%',labels:{value:{fontSize:'18px'}}}}}}}]
        }).render();
    } else {
        $('#funnelChart').html('<div class="text-center py-4" style="color:#cbd5e1"><i class="fas fa-chart-pie" style="font-size:2rem;opacity:.15;display:block;margin-bottom:6px"></i><div style="font-size:.8rem;font-weight:600;color:#94a3b8">No data yet</div></div>');
    }

    // ── Export CSV ──
    $('#exportCsv').on('click',function(){
        var rows=[['Rep','Sent','Viewed','Approved','Conv Rate (%)','Avg Days']];
        <?php foreach(($repStats ?? []) as $rep):?>
        rows.push([<?= json_encode($rep['rep_name'] ?? '-') ?>,<?= (int)$rep['total_sent'] ?>,<?= (int)$rep['total_viewed'] ?>,<?= (int)$rep['total_approved'] ?>,<?= (float)($rep['conv_rate'] ?? 0) ?>,<?= $rep['avg_days_to_approve'] ? round((float)$rep['avg_days_to_approve'],1) : '""' ?>]);
        <?php endforeach;?>
        rows.push([]);
        rows.push(['Pipeline Value','$<?= number_format($pipeVal,0) ?>']);
        rows.push(['Won Value','$<?= number_format($wonVal,0) ?>']);
        rows.push(['Total Quoted','$<?= number_format($totalVal,0) ?>']);
        var csv=rows.map(function(r){return r.map(function(c){return '"'+String(c).replace(/"/g,'""')+'"'}).join(',')}).join('\n');
        var blob=new Blob([csv],{type:'text/csv'});
        var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='quotation_report_<?= date('Y-m-d') ?>.csv';a.click();
    });
});
</script>

<?= $this->endSection() ?>
