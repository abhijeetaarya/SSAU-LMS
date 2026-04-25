<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.cd-page{margin:0 auto;}
.cd-cards{display:flex;gap:10px;margin-bottom:18px;overflow-x:auto;padding:4px 2px 8px;-webkit-overflow-scrolling:touch;scrollbar-width:none;}
.cd-cards::-webkit-scrollbar{display:none;}
.cd-card-w{flex:1 0 0;min-width:140px;padding:4px;}
.cd-card{position:relative;border-radius:16px;padding:16px 14px;color:#fff;overflow:hidden;min-height:100px;
    background:radial-gradient(178% 106% at 26% 106%,var(--cg) 0%,rgba(255,255,255,0) 72%),var(--cb);
    box-shadow:0 6px 20px var(--cs);transition:transform .3s;cursor:default;}
.cd-card:hover{transform:scale(1.03);}
.cd-card .cd-v{font-size:1.6rem;font-weight:800;line-height:1;margin-bottom:3px;position:relative;z-index:2;}
.cd-card .cd-l{font-size:.68rem;font-weight:500;opacity:.8;position:relative;z-index:2;}
.cd-card .cd-i{position:absolute;right:8px;bottom:6px;font-size:2rem;opacity:.08;}
.cd-card .cd-ic{width:30px;height:30px;border-radius:8px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:.78rem;margin-bottom:8px;position:relative;z-index:2;}

.cd-section{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.cd-section-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;gap:8px;}
.cd-section-head h6{margin:0;font-size:.84rem;font-weight:700;}
.cd-section-body{padding:16px;}

.cd-status-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px;}
.cd-status-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;background:var(--bs-gray-50,#f9fafb);border:1px solid var(--bs-gray-200,#e5e7eb);}
.cd-status-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.cd-status-val{font-size:1.1rem;font-weight:800;color:var(--bs-heading-color);}
.cd-status-lbl{font-size:.68rem;color:var(--bs-secondary-color);}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="cd-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Overview of complaint performance</small>
        </div>
        <a href="<?= site_url('complaint') ?>" class="btn btn-sm btn-primary" style="border-radius:8px"><i class="fas fa-list me-1"></i>All Tickets</a>
    </div>

    <!-- Stat Cards -->
    <?php
    $s = $stats ?? [];
    $cards = [
        ['v'=>(int)($s['total']??0),'l'=>'Total Tickets','ic'=>'fas fa-headset','bg'=>'linear-gradient(135deg,#3b82f6,#1d4ed8)','glow'=>'rgba(59,130,246,.25)','sh'=>'rgba(29,78,216,.18)'],
        ['v'=>(int)($s['open_count']??0),'l'=>'Open','ic'=>'fas fa-folder-open','bg'=>'linear-gradient(135deg,#f59e0b,#d97706)','glow'=>'rgba(245,158,11,.25)','sh'=>'rgba(217,119,6,.18)'],
        ['v'=>(int)($s['closed_count']??0),'l'=>'Resolved','ic'=>'fas fa-check-circle','bg'=>'linear-gradient(135deg,#10b981,#059669)','glow'=>'rgba(16,185,129,.25)','sh'=>'rgba(5,150,105,.18)'],
        ['v'=>(int)($s['sla_breached']??0),'l'=>'SLA Breached','ic'=>'fas fa-exclamation-triangle','bg'=>'linear-gradient(135deg,#ef4444,#dc2626)','glow'=>'rgba(239,68,68,.25)','sh'=>'rgba(220,38,38,.18)'],
        ['v'=>(int)($s['critical']??0),'l'=>'Critical','ic'=>'fas fa-fire','bg'=>'linear-gradient(135deg,#ec4899,#be185d)','glow'=>'rgba(236,72,153,.25)','sh'=>'rgba(190,24,93,.18)'],
        ['v'=>$s['avg_resolution_hours'] ? round((float)$s['avg_resolution_hours'],1).'h' : '-','l'=>'Avg Resolution','ic'=>'fas fa-stopwatch','bg'=>'linear-gradient(135deg,#8b5cf6,#6d28d9)','glow'=>'rgba(139,92,246,.25)','sh'=>'rgba(109,40,217,.18)'],
    ];
    ?>
    <div class="cd-cards">
        <?php foreach($cards as $c): ?>
        <div class="cd-card-w">
            <div class="cd-card" style="--cb:<?= $c['bg'] ?>;--cg:<?= $c['glow'] ?>;--cs:<?= $c['sh'] ?>">
                <div class="cd-ic"><i class="<?= $c['ic'] ?>"></i></div>
                <div class="cd-v"><?= $c['v'] ?></div>
                <div class="cd-l"><?= $c['l'] ?></div>
                <div class="cd-i"><i class="<?= $c['ic'] ?>"></i></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3">
        <!-- Monthly Trend -->
        <div class="col-lg-8">
            <div class="cd-section">
                <div class="cd-section-head"><i class="fas fa-chart-area" style="opacity:.7"></i><h6>Monthly Trend</h6></div>
                <div class="cd-section-body">
                    <div id="trendChart" style="min-height:280px"></div>
                </div>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="col-lg-4">
            <div class="cd-section">
                <div class="cd-section-head"><i class="fas fa-chart-pie" style="opacity:.7"></i><h6>By Status</h6></div>
                <div class="cd-section-body">
                    <div id="statusChart" style="min-height:220px"></div>
                </div>
            </div>

            <div class="cd-section">
                <div class="cd-section-head"><i class="fas fa-signal" style="opacity:.7"></i><h6>By Priority</h6></div>
                <div class="cd-section-body">
                    <div class="cd-status-grid">
                        <div class="cd-status-item"><div class="cd-status-dot" style="background:#64748b"></div><div><div class="cd-status-val"><?= (int)($s['normal']??0) ?></div><div class="cd-status-lbl">Normal</div></div></div>
                        <div class="cd-status-item"><div class="cd-status-dot" style="background:#f59e0b"></div><div><div class="cd-status-val"><?= (int)($s['medium']??0) ?></div><div class="cd-status-lbl">Medium</div></div></div>
                        <div class="cd-status-item"><div class="cd-status-dot" style="background:#ef4444"></div><div><div class="cd-status-val"><?= (int)($s['high']??0) ?></div><div class="cd-status-lbl">High</div></div></div>
                        <div class="cd-status-item"><div class="cd-status-dot" style="background:#dc2626;animation:ctPulse 2s infinite"></div><div><div class="cd-status-val"><?= (int)($s['critical']??0) ?></div><div class="cd-status-lbl">Critical</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/apex-charts/apexcharts.js') ?>"></script>
<script>
$(function(){
    var months = <?= json_encode(array_column($trend ?? [], 'month')) ?>;
    var total = <?= json_encode(array_map('intval', array_column($trend ?? [], 'total'))) ?>;
    var resolved = <?= json_encode(array_map('intval', array_column($trend ?? [], 'resolved'))) ?>;
    var labels = months.map(function(m){var p=m.split('-');var n=['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];return n[parseInt(p[1])]+" '"+p[0].slice(-2);});

    if(months.length > 0){
        new ApexCharts(document.querySelector('#trendChart'),{
            chart:{type:'area',height:280,toolbar:{show:false},fontFamily:'inherit'},
            series:[{name:'Total',data:total},{name:'Resolved',data:resolved}],
            xaxis:{categories:labels,labels:{style:{fontSize:'10px',colors:'#94a3b8'}}},
            colors:['var(--bs-primary,#8c57ff)','#10b981'],
            stroke:{width:2.5,curve:'smooth'},
            fill:{type:'gradient',gradient:{opacityFrom:.35,opacityTo:.05}},
            legend:{position:'top',fontSize:'11px',fontWeight:600},
            dataLabels:{enabled:false},
            grid:{borderColor:'#f2f4f7',strokeDashArray:4},
            tooltip:{theme:'light'}
        }).render();
    } else {
        $('#trendChart').html('<div class="text-center text-muted py-5">No data yet</div>');
    }

    // Status donut
    var statuses = <?= json_encode($statuses ?? []) ?>;
    // Count tickets per status from the trend data isn't available, use the stats
    <?php
    $statusCounts = [];
    $statusNames = [];
    $statusColors = [];
    $db = db_connect();
    foreach ($statuses ?? [] as $st) {
        $cnt = $db->table('tbl_tickets')->where('status_id', $st['id'])->countAllResults();
        if ($cnt > 0) {
            $statusCounts[] = $cnt;
            $statusNames[] = $st['name'];
            $statusColors[] = $st['color'];
        }
    }
    ?>
    var sCounts = <?= json_encode($statusCounts) ?>;
    var sNames = <?= json_encode($statusNames) ?>;
    var sColors = <?= json_encode($statusColors) ?>;

    if(sCounts.length > 0){
        new ApexCharts(document.querySelector('#statusChart'),{
            chart:{type:'donut',height:220,fontFamily:'inherit'},
            series:sCounts,labels:sNames,colors:sColors,
            plotOptions:{pie:{donut:{size:'65%',labels:{show:true,total:{show:true,label:'Total',fontSize:'11px',fontWeight:600}}}}},
            stroke:{width:2,colors:['#fff']},
            legend:{position:'bottom',fontSize:'11px'},
            dataLabels:{enabled:false}
        }).render();
    } else {
        $('#statusChart').html('<div class="text-center text-muted py-4">No data</div>');
    }
});
</script>

<?= $this->endSection() ?>
