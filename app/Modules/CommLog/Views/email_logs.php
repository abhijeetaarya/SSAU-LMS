<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $activeTab = $active_tab ?? 'email'; ?>

<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css'); ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css'); ?>">

<style>
/* ── Shared layout (same as dashboard) ── */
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

/* ── Filter Bar ── */
.cl-filter-bar{
    display:flex;flex-wrap:wrap;align-items:center;gap:10px;
    padding:10px 16px;background:#fff;border:1px solid #e2e8f0;
    border-radius:10px;margin-bottom:16px;
}
.cl-filter-bar label{font-size:.72rem;font-weight:600;color:#475569;margin:0}

/* ── Table Styling ── */
#emailTable thead th{
    font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;
    color:#475569;white-space:nowrap;vertical-align:middle;
    border-bottom:2px solid #e2e8f0;padding:10px 12px;
}
#emailTable tbody td{font-size:.8rem;padding:8px 12px;vertical-align:middle}
#emailTable tbody tr{transition:background .15s}
#emailTable tbody tr:hover{background:#f8fafc!important}

/* ── Badges ── */
.cl-badge{
    display:inline-block;padding:3px 10px;border-radius:20px;
    font-size:.68rem;font-weight:600;white-space:nowrap;
}
.cl-badge--sent{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.cl-badge--failed{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}

/* ── Opened indicator ── */
.cl-opened{
    display:inline-flex;align-items:center;gap:4px;
    font-size:.72rem;font-weight:600;color:#16a34a;
}
.cl-opened i{font-size:.65rem}

/* ── Email address + subject ── */
.cl-email-to{font-size:.78rem;color:#475569;white-space:nowrap}
.cl-subject{font-size:.78rem;color:#1e293b;max-width:250px;display:inline-block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

/* ── Record Count ── */
.cl-record-count{font-size:.78rem;color:#94a3b8}

/* ── View Button ── */
.btn-xs{padding:4px 7px;font-size:.72rem;border-radius:6px;line-height:1}

/* ── Email Detail Modal ── */
#emailDetailModal .modal-header{background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;padding:14px 20px;border-bottom:none}
#emailDetailModal .modal-title{font-size:.95rem;font-weight:700}
#emailDetailModal .modal-header .btn-close{filter:invert(1)}
.eml-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px 20px;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.eml-meta-item{display:flex;flex-direction:column}
.eml-meta-label{font-size:.65rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;color:#94a3b8}
.eml-meta-value{font-size:.82rem;font-weight:600;color:#1e293b;word-break:break-all}
.eml-body-frame{border:none;width:100%;min-height:350px;background:#fff}
.eml-error{padding:12px 20px;background:#fef2f2;color:#dc2626;font-size:.82rem;border-bottom:1px solid #fecaca}

/* ── Responsive ── */
@media(max-width:767.98px){
    .cl-header{flex-direction:column;gap:8px}
    .cl-filter-bar{flex-direction:column;align-items:stretch}
    .cl-tabs{overflow-x:auto;flex-wrap:nowrap}
    #emailTable thead th,#emailTable tbody td{font-size:.73rem;padding:6px 8px}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="cl-header">
        <div>
            <h4 class="cl-title"><?= esc($title) ?></h4>
            <p class="cl-subtitle">All outgoing email records</p>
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
                <table id="emailTable" class="table table-sm table-hover align-middle mb-0" style="width:100%;">
                    <thead>
                        <tr>
                            <th style="width:55px;">ID</th>
                            <th>Date</th>
                            <th>To</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Opened</th>
                            <th>Sent By</th>
                            <th>Lead</th>
                            <th class="text-center" style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Email Detail Modal -->
<div class="modal fade" id="emailDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title"><i class="fa-solid fa-envelope me-2"></i>Email Detail</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="emailDetailBody">
                <div class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span></div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>

<script>
$(function(){
    var DT_URL = '<?= site_url("comm-log/email/datatable") ?>';

    flatpickr('#filterFrom', { dateFormat: 'Y-m-d', allowInput: true });
    flatpickr('#filterTo',   { dateFormat: 'Y-m-d', allowInput: true });

    var dt = AppDataTable.init('#emailTable', {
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
            { targets: [0], orderable: false, searchable: false, width: '50px' },
            { targets: [8], orderable: false, searchable: false, width: '50px', className: 'text-center' }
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

    // ── View Email Detail ──
    var DETAIL_URL = '<?= site_url("comm-log/email/detail") ?>';

    $(document).on('click', '.js-view-email', function(){
        var logId = $(this).data('id');
        var $modal = $('#emailDetailModal');
        var $body  = $('#emailDetailBody');

        $body.html('<div class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span></div>');
        bootstrap.Modal.getOrCreateInstance($modal[0]).show();

        $.getJSON(DETAIL_URL + '/' + logId, function(d){
            var metaHtml =
                '<div class="eml-meta">' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">To</span><span class="eml-meta-value">' + escHtml((d.to || []).join(', ')) + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Subject</span><span class="eml-meta-value">' + escHtml(d.subject) + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Status</span><span class="eml-meta-value">' + (d.status === 'sent' ? '<span class="cl-badge cl-badge--sent">Sent</span>' : '<span class="cl-badge cl-badge--failed">Failed</span>') + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Sent At</span><span class="eml-meta-value">' + escHtml(d.sent_at || d.created_at || '-') + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Sent By</span><span class="eml-meta-value">' + escHtml(d.sent_by_name || '-') + (d.on_behalf_name ? ' (on behalf of ' + escHtml(d.on_behalf_name) + ')' : '') + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Lead</span><span class="eml-meta-value">' + (d.lead_id ? '<a href="' + '<?= site_url("salesform/") ?>' + d.lead_id + '" target="_blank">#' + d.lead_id + ' ' + escHtml(d.customer_name) + '</a>' : '-') + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Opened</span><span class="eml-meta-value">' + (d.email_opened_at ? escHtml(d.email_opened_at) + ' (' + d.email_open_count + 'x)' : 'No') + '</span></div>' +
                    '<div class="eml-meta-item"><span class="eml-meta-label">Message ID</span><span class="eml-meta-value" style="font-size:.7rem;color:#94a3b8">' + escHtml(d.message_id || '-') + '</span></div>' +
                '</div>';

            var errorHtml = '';
            if (d.error_text) {
                errorHtml = '<div class="eml-error"><i class="fa-solid fa-circle-exclamation me-1"></i>' + escHtml(d.error_text) + '</div>';
            }

            var bodyHtml = '';
            if (d.body) {
                bodyHtml = '<iframe class="eml-body-frame" id="emlBodyFrame" sandbox="allow-same-origin"></iframe>';
            } else {
                bodyHtml = '<div class="text-center text-muted py-4 small">No email body available.</div>';
            }

            $body.html(metaHtml + errorHtml + bodyHtml);

            // Write body into iframe to isolate styles
            if (d.body) {
                setTimeout(function(){
                    var frame = document.getElementById('emlBodyFrame');
                    if (frame) {
                        var doc = frame.contentDocument || frame.contentWindow.document;
                        doc.open();
                        doc.write('<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;font-size:14px;color:#333;margin:16px;}</style></head><body>' + d.body + '</body></html>');
                        doc.close();
                        // Auto-resize iframe
                        setTimeout(function(){
                            try { frame.style.height = (doc.body.scrollHeight + 40) + 'px'; } catch(e){}
                        }, 100);
                    }
                }, 50);
            }
        }).fail(function(){
            $body.html('<div class="text-center text-danger py-4">Failed to load email detail.</div>');
        });
    });

    function escHtml(s) {
        if (!s) return '';
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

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
