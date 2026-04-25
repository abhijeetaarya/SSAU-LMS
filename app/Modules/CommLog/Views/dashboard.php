<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $activeTab = $active_tab ?? 'dashboard'; ?>

<style>
/* ── Page Header ── */
.cl-header{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:20px}
.cl-title{margin:0;font-size:1.35rem;font-weight:700;color:#1e293b}
.cl-subtitle{margin:2px 0 0;font-size:.82rem;color:#64748b}

/* ── Tab Nav ── */
.cl-tabs{display:flex;gap:4px;margin-bottom:20px;border-bottom:2px solid #f1f5f9;padding-bottom:0}
.cl-tab{
    padding:8px 18px;font-size:.8rem;font-weight:600;color:#64748b;
    text-decoration:none;border-bottom:2px solid transparent;
    margin-bottom:-2px;transition:all .15s;border-radius:6px 6px 0 0;
}
.cl-tab:hover{color:#6366f1;background:#f8fafc}
.cl-tab.active{color:#6366f1;border-bottom-color:#6366f1;background:#eef2ff}

/* ── Stat Cards ── */
.cl-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:24px}
.cl-stat{
    display:flex;align-items:center;gap:14px;padding:16px 20px;
    background:#fff;border:1px solid #e2e8f0;border-radius:12px;
    transition:all .2s ease;
}
.cl-stat:hover{border-color:#6366f1;box-shadow:0 4px 16px rgba(99,102,241,.08);transform:translateY(-1px)}
.cl-stat-icon{
    width:44px;height:44px;border-radius:12px;
    display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.cl-stat-icon i{font-size:1.1rem}
.cl-stat-val{font-size:1.4rem;font-weight:800;color:#1e293b;line-height:1}
.cl-stat-label{font-size:.7rem;font-weight:500;color:#64748b;margin-top:2px;white-space:nowrap}

.cl-stat--email-sent .cl-stat-icon{background:#eff6ff}.cl-stat--email-sent .cl-stat-icon i{color:#3b82f6}
.cl-stat--email-fail .cl-stat-icon{background:#fef2f2}.cl-stat--email-fail .cl-stat-icon i{color:#ef4444}
.cl-stat--email-open .cl-stat-icon{background:#f0fdf4}.cl-stat--email-open .cl-stat-icon i{color:#22c55e}
.cl-stat--open-rate .cl-stat-icon{background:#faf5ff}.cl-stat--open-rate .cl-stat-icon i{color:#8b5cf6}
.cl-stat--sms-sent .cl-stat-icon{background:#ecfeff}.cl-stat--sms-sent .cl-stat-icon i{color:#06b6d4}
.cl-stat--sms-fail .cl-stat-icon{background:#fff7ed}.cl-stat--sms-fail .cl-stat-icon i{color:#f97316}

/* Loading skeleton */
.cl-stat-val.loading{
    background:linear-gradient(90deg,#e2e8f0 25%,#f1f5f9 50%,#e2e8f0 75%);
    background-size:200% 100%;animation:clShimmer 1.5s infinite;
    border-radius:6px;width:50px;height:22px;display:inline-block;
}
@keyframes clShimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}

/* ── Filter Bar ── */
.cl-filter-bar{
    display:flex;flex-wrap:wrap;align-items:center;gap:10px;
    padding:10px 16px;background:#fff;border:1px solid #e2e8f0;
    border-radius:10px;margin-bottom:20px;
}
.cl-filter-bar label{font-size:.72rem;font-weight:600;color:#475569;margin:0}
.cl-filter-bar .form-control{font-size:.8rem;padding:4px 10px}

/* ── Chart Cards ── */
.cl-chart-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:16px}
.cl-chart-title{font-size:.78rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;color:#6366f1;margin-bottom:12px}

/* ── Responsive ── */
@media(max-width:991.98px){
    .cl-stats{grid-template-columns:repeat(3,1fr)}
}
@media(max-width:767.98px){
    .cl-header{flex-direction:column;gap:8px}
    .cl-stats{grid-template-columns:repeat(2,1fr);gap:8px}
    .cl-stat{padding:12px 14px;gap:10px}
    .cl-stat-val{font-size:1.15rem}
    .cl-stat-icon{width:36px;height:36px;border-radius:10px}
    .cl-stat-icon i{font-size:.9rem}
    .cl-filter-bar{flex-direction:column;align-items:stretch}
    .cl-tabs{overflow-x:auto;flex-wrap:nowrap}
}
@media(max-width:575.98px){
    .cl-stats{grid-template-columns:1fr 1fr;gap:6px}
    .cl-stat{padding:10px 12px}
    .cl-stat-val{font-size:1rem}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="cl-header">
        <div>
            <h4 class="cl-title"><?= esc($title) ?></h4>
            <p class="cl-subtitle"><?= esc($sub_title ?? '') ?></p>
        </div>
    </div>

    <!-- Tabs -->
    <div class="cl-tabs">
        <a href="<?= site_url('comm-log') ?>" class="cl-tab <?= $activeTab === 'dashboard' ? 'active' : '' ?>">
            <i class="fa-solid fa-chart-line me-1"></i>Dashboard
        </a>
        <a href="<?= site_url('comm-log/email') ?>" class="cl-tab <?= $activeTab === 'email' ? 'active' : '' ?>">
            <i class="fa-solid fa-envelope me-1"></i>Email Logs
        </a>
        <a href="<?= site_url('comm-log/sms') ?>" class="cl-tab <?= $activeTab === 'sms' ? 'active' : '' ?>">
            <i class="fa-solid fa-comment-sms me-1"></i>SMS Logs
        </a>
    </div>

    <!-- Date Range Filter -->
    <div class="cl-filter-bar">
        <label>Date Range:</label>
        <input type="text" id="filterFrom" class="form-control form-control-sm" style="width:140px" placeholder="From">
        <span class="text-muted">to</span>
        <input type="text" id="filterTo" class="form-control form-control-sm" style="width:140px" placeholder="To">
        <button class="btn btn-sm btn-primary" id="btnApplyDate"><i class="fa-solid fa-check me-1"></i>Apply</button>
        <button class="btn btn-sm btn-outline-secondary" id="btnResetDate"><i class="fa-solid fa-rotate-right me-1"></i>Reset</button>
    </div>

    <!-- Stat Cards -->
    <div class="cl-stats">
        <div class="cl-stat cl-stat--email-sent">
            <div class="cl-stat-icon"><i class="fa-solid fa-paper-plane"></i></div>
            <div>
                <div class="cl-stat-val loading" id="statEmailSent"></div>
                <div class="cl-stat-label">Emails Sent</div>
            </div>
        </div>
        <div class="cl-stat cl-stat--email-fail">
            <div class="cl-stat-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
            <div>
                <div class="cl-stat-val loading" id="statEmailFailed"></div>
                <div class="cl-stat-label">Emails Failed</div>
            </div>
        </div>
        <div class="cl-stat cl-stat--email-open">
            <div class="cl-stat-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
            <div>
                <div class="cl-stat-val loading" id="statEmailOpened"></div>
                <div class="cl-stat-label">Emails Opened</div>
            </div>
        </div>
        <div class="cl-stat cl-stat--open-rate">
            <div class="cl-stat-icon"><i class="fa-solid fa-percent"></i></div>
            <div>
                <div class="cl-stat-val loading" id="statOpenRate"></div>
                <div class="cl-stat-label">Open Rate</div>
            </div>
        </div>
        <div class="cl-stat cl-stat--sms-sent">
            <div class="cl-stat-icon"><i class="fa-solid fa-message"></i></div>
            <div>
                <div class="cl-stat-val loading" id="statSmsSent"></div>
                <div class="cl-stat-label">SMS Sent</div>
            </div>
        </div>
        <div class="cl-stat cl-stat--sms-fail">
            <div class="cl-stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div>
                <div class="cl-stat-val loading" id="statSmsFailed"></div>
                <div class="cl-stat-label">SMS Failed</div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="cl-chart-card">
                <div class="cl-chart-title"><i class="fa-solid fa-envelope me-1"></i>Email Volume</div>
                <div id="chartEmail" style="height:280px;"></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="cl-chart-card">
                <div class="cl-chart-title"><i class="fa-solid fa-comment-sms me-1"></i>SMS Volume</div>
                <div id="chartSms" style="height:280px;"></div>
            </div>
        </div>
    </div>

</div>

<script>
$(function(){
    var STATS_URL = '<?= site_url("comm-log/stats") ?>';

    // Date pickers
    var fpFrom = flatpickr('#filterFrom', {
        dateFormat: 'Y-m-d',
        defaultDate: new Date(Date.now() - 30 * 86400000),
        allowInput: true
    });
    var fpTo = flatpickr('#filterTo', {
        dateFormat: 'Y-m-d',
        defaultDate: new Date(),
        allowInput: true
    });

    // ApexCharts instances
    var emailChart = null;
    var smsChart   = null;

    function loadStats() {
        var from = $('#filterFrom').val();
        var to   = $('#filterTo').val();

        // Reset loading state
        $('.cl-stat-val').addClass('loading').text('');

        $.getJSON(STATS_URL, { from: from, to: to }, function(res) {
            var e = res.email || {};
            var s = res.sms || {};

            $('#statEmailSent').removeClass('loading').text(Number(e.sent || 0).toLocaleString());
            $('#statEmailFailed').removeClass('loading').text(Number(e.failed || 0).toLocaleString());
            $('#statEmailOpened').removeClass('loading').text(Number(e.opened || 0).toLocaleString());
            $('#statOpenRate').removeClass('loading').text((res.open_rate || 0) + '%');
            $('#statSmsSent').removeClass('loading').text(Number(s.sent || 0).toLocaleString());
            $('#statSmsFailed').removeClass('loading').text(Number(s.failed || 0).toLocaleString());

            renderEmailChart(res.emailDaily || []);
            renderSmsChart(res.smsDaily || []);
        });
    }

    function renderEmailChart(data) {
        var options = {
            chart: { type: 'area', height: 280, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
            series: [
                { name: 'Sent',   data: data.map(function(d){ return { x: d.day, y: parseInt(d.sent) || 0 }; }) },
                { name: 'Failed', data: data.map(function(d){ return { x: d.day, y: parseInt(d.failed) || 0 }; }) },
                { name: 'Opened', data: data.map(function(d){ return { x: d.day, y: parseInt(d.opened) || 0 }; }) }
            ],
            colors: ['#3b82f6', '#ef4444', '#22c55e'],
            stroke: { curve: 'smooth', width: 2 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.2, opacityTo: 0.05 } },
            xaxis: { type: 'datetime', labels: { style: { fontSize: '10px', colors: '#94a3b8' } } },
            yaxis: { labels: { style: { fontSize: '10px', colors: '#94a3b8' } } },
            legend: { position: 'top', fontSize: '11px', fontWeight: 600 },
            tooltip: { x: { format: 'dd MMM yyyy' } },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 3 },
            dataLabels: { enabled: false }
        };

        if (emailChart) emailChart.destroy();
        emailChart = new ApexCharts(document.querySelector('#chartEmail'), options);
        emailChart.render();
    }

    function renderSmsChart(data) {
        var options = {
            chart: { type: 'area', height: 280, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
            series: [
                { name: 'Sent',   data: data.map(function(d){ return { x: d.day, y: parseInt(d.sent) || 0 }; }) },
                { name: 'Failed', data: data.map(function(d){ return { x: d.day, y: parseInt(d.failed) || 0 }; }) }
            ],
            colors: ['#06b6d4', '#f97316'],
            stroke: { curve: 'smooth', width: 2 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.2, opacityTo: 0.05 } },
            xaxis: { type: 'datetime', labels: { style: { fontSize: '10px', colors: '#94a3b8' } } },
            yaxis: { labels: { style: { fontSize: '10px', colors: '#94a3b8' } } },
            legend: { position: 'top', fontSize: '11px', fontWeight: 600 },
            tooltip: { x: { format: 'dd MMM yyyy' } },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 3 },
            dataLabels: { enabled: false }
        };

        if (smsChart) smsChart.destroy();
        smsChart = new ApexCharts(document.querySelector('#chartSms'), options);
        smsChart.render();
    }

    // Events
    $('#btnApplyDate').on('click', loadStats);
    $('#btnResetDate').on('click', function(){
        fpFrom.setDate(new Date(Date.now() - 30 * 86400000));
        fpTo.setDate(new Date());
        loadStats();
    });

    // Initial load
    loadStats();
});
</script>

<?= $this->endSection() ?>
