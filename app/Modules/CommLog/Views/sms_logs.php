<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $activeTab = $active_tab ?? 'sms'; ?>

<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css'); ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css'); ?>">

<style>
/* ── Shared layout ── */
.cl-header{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:20px}
.cl-title{margin:0;font-size:1.35rem;font-weight:700;color:#1e293b}
.cl-subtitle{margin:2px 0 0;font-size:.82rem;color:#64748b}

.cl-tabs{display:flex;gap:4px;margin-bottom:20px;border-bottom:2px solid #f1f5f9;padding-bottom:0}
.cl-tab{
    padding:8px 18px;font-size:.8rem;font-weight:600;color:#64748b;
    text-decoration:none;border-bottom:2px solid transparent;
    margin-bottom:-2px;transition:all .15s;border-radius:6px 6px 0 0;
}
.cl-tab:hover{color:#6366f1;background:#f8fafc}
.cl-tab.active{color:#6366f1;border-bottom-color:#6366f1;background:#eef2ff}

.cl-filter-bar{
    display:flex;flex-wrap:wrap;align-items:center;gap:10px;
    padding:10px 16px;background:#fff;border:1px solid #e2e8f0;
    border-radius:10px;margin-bottom:16px;
}
.cl-filter-bar label{font-size:.72rem;font-weight:600;color:#475569;margin:0}

/* ── Table ── */
#smsTable thead th{
    font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;
    color:#475569;white-space:nowrap;vertical-align:middle;
    border-bottom:2px solid #e2e8f0;padding:10px 12px;
}
#smsTable tbody td{font-size:.8rem;padding:8px 12px;vertical-align:middle}
#smsTable tbody tr{transition:background .15s}
#smsTable tbody tr:hover{background:#f8fafc!important}

/* ── Badges ── */
.cl-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.68rem;font-weight:600;white-space:nowrap}
.cl-badge--sent{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.cl-badge--failed{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}

/* ── SMS body cell ── */
.cl-sms-body{
    font-size:.78rem;color:#475569;max-width:280px;
    display:inline-block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
    cursor:help;
}

.cl-record-count{font-size:.78rem;color:#94a3b8}

/* ── Responsive ── */
@media(max-width:767.98px){
    .cl-header{flex-direction:column;gap:8px}
    .cl-filter-bar{flex-direction:column;align-items:stretch}
    .cl-tabs{overflow-x:auto;flex-wrap:nowrap}
    #smsTable thead th,#smsTable tbody td{font-size:.73rem;padding:6px 8px}
    .cl-sms-body{max-width:160px}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="cl-header">
        <div>
            <h4 class="cl-title"><?= esc($title) ?></h4>
            <p class="cl-subtitle">All outgoing SMS records</p>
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

    <!-- Filters -->
    <div class="cl-filter-bar">
        <label>From:</label>
        <input type="text" id="filterFrom" class="form-control form-control-sm" style="width:140px" placeholder="Start date">
        <label>To:</label>
        <input type="text" id="filterTo" class="form-control form-control-sm" style="width:140px" placeholder="End date">
        <select id="filterStatus" class="form-select form-select-sm" style="width:130px;">
            <option value="">All Status</option>
            <option value="sent">Sent</option>
            <option value="failed">Failed</option>
        </select>
        <button class="btn btn-sm btn-outline-secondary" id="btnReset"><i class="fa-solid fa-rotate-right me-1"></i>Reset</button>
        <div class="ms-auto d-none d-md-block">
            <span class="cl-record-count" id="recordCount"></span>
        </div>
    </div>

    <!-- DataTable -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="smsTable" class="table table-sm table-hover align-middle mb-0" style="width:100%;">
                    <thead>
                        <tr>
                            <th style="width:55px;">ID</th>
                            <th>Date</th>
                            <th>To</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Template</th>
                            <th>Sent By</th>
                            <th>Lead</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>

<script>
$(function(){
    var DT_URL = '<?= site_url("comm-log/sms/datatable") ?>';

    flatpickr('#filterFrom', { dateFormat: 'Y-m-d', allowInput: true });
    flatpickr('#filterTo',   { dateFormat: 'Y-m-d', allowInput: true });

    var dt = AppDataTable.init('#smsTable', {
        processing: true,
        serverSide: true,
        ajax: {
            url: DT_URL,
            type: 'POST',
            data: function(d) {
                d.filter_status = $('#filterStatus').val();
                d.filter_from   = $('#filterFrom').val();
                d.filter_to     = $('#filterTo').val();
            }
        },
        columnDefs: [
            { targets: [0], orderable: false, searchable: false, width: '50px' }
        ],
        order: [[0, 'desc']],
        pageLength: 25,
        drawCallback: function(settings) {
            var info = this.api().page.info();
            var text = info.recordsDisplay.toLocaleString() + ' record' + (info.recordsDisplay !== 1 ? 's' : '');
            if (info.recordsTotal !== info.recordsDisplay) {
                text += ' of ' + info.recordsTotal.toLocaleString();
            }
            $('#recordCount').text(text);
        }
    });

    $('#filterStatus, #filterFrom, #filterTo').on('change', function(){ dt.draw(); });
    $('#btnReset').on('click', function(){
        $('#filterStatus').val('');
        $('#filterFrom').val('');
        $('#filterTo').val('');
        if ($('#filterFrom')[0]._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
        if ($('#filterTo')[0]._flatpickr) $('#filterTo')[0]._flatpickr.clear();
        dt.draw();
    });
});
</script>

<?= $this->endSection() ?>
