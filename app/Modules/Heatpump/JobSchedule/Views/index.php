<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Schedule - <?= esc($installer['name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
    body { background:#f8fafc; }
    .js-header { background:#d32f2f; color:#fff; padding:12px 20px; margin-bottom:20px; }
    .js-header h5 { margin:0; font-weight:700; }
    .job-card { border:1px solid #e5e7eb; border-radius:10px; padding:14px; margin-bottom:12px; background:#fff; transition:box-shadow .15s; }
    .job-card:hover { box-shadow:0 2px 8px rgba(0,0,0,.08); }
    .job-label { font-size:.7rem; font-weight:600; color:#667085; text-transform:uppercase; }
    .job-value { font-size:.85rem; font-weight:500; }
    .badge-scheduled { background:#fff3e0; color:#e65100; }
    .badge-installed { background:#e8f5e9; color:#2e7d32; }
    </style>
</head>
<body>
<?php $inst = $installer; $type = strtolower($inst['user_type'] ?? ''); ?>

<div class="js-header">
    <div class="container">
        <h5><i class="fas fa-fire me-2"></i>HP Job Schedule</h5>
        <div style="font-size:.82rem;opacity:.8">Welcome, <?= esc($inst['name'] ?? '') ?> (<?= esc(ucfirst($type)) ?>)</div>
    </div>
</div>

<div class="container">
    <div id="jobsList">
        <div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin me-2"></i>Loading jobs...</div>
    </div>
</div>

<!-- Job Detail Modal -->
<div class="modal fade" id="jobModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Job Details</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="jobModalBody"></div>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Upload Document</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="uploadForm" enctype="multipart/form-data">
                    <input type="hidden" name="lead_id" id="uploadLeadId">
                    <div class="mb-3">
                        <label class="form-label">Document Type</label>
                        <select name="doc_type" class="form-select form-select-sm">
                            <option value="vba">VBA (Verification of Boiler Alteration)</option>
                            <option value="invoice">Invoice</option>
                            <option value="certificate">Destruction/Recycling Certificate</option>
                            <option value="general">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">File</label>
                        <input type="file" name="file" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fas fa-upload me-1"></i> Upload</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Invoice Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Submit Invoice</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="invoiceForm">
                    <input type="hidden" name="lead_id" id="invoiceLeadId">
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label">Invoice No</label><input type="text" name="invoice_no" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label">Amount (inc GST)</label><input type="number" name="invoice_amount" class="form-control form-control-sm" step="0.01" required></div>
                        <div class="col-6"><label class="form-label">Invoice Date</label><input type="date" name="invoice_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                        <div class="col-12"><label class="form-label">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm"></div>
                        <div class="col-12"><button type="submit" class="btn btn-sm btn-primary w-100 mt-2"><i class="fas fa-paper-plane me-1"></i> Submit</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const BASE = '<?= site_url("hp-job-schedule/" . esc($uniqueUrl)) ?>';
const TYPE = '<?= esc($type) ?>';

function loadJobs() {
    fetch(BASE + '/leads', { method: 'POST' })
    .then(r => r.json())
    .then(res => {
        if (!res.leads || !res.leads.length) {
            document.getElementById('jobsList').innerHTML = '<div class="text-center py-5 text-muted">No jobs assigned.</div>';
            return;
        }
        let html = '';
        res.leads.forEach(l => {
            const schedDate = TYPE === 'plumber' ? l.plumber_scheduled_date : l.electrician_scheduled_date;
            const instDate  = TYPE === 'plumber' ? l.plumber_install_date : l.electrician_install_date;
            const status    = instDate ? '<span class="badge badge-installed">Installed</span>' : (schedDate ? '<span class="badge badge-scheduled">Scheduled</span>' : '<span class="badge bg-secondary">Pending</span>');

            html += '<div class="job-card">';
            html += '<div class="d-flex justify-content-between align-items-start">';
            html += '<div>';
            html += '<div class="fw-bold">#'+l.id+' '+(l.first_name||'')+' '+(l.last_name||'') + ' ' + status + '</div>';
            html += '<div class="text-muted" style="font-size:.78rem">'+(l.address||'')+', '+(l.suburb||'')+' '+(l.state||'')+' '+(l.postcode||'')+'</div>';
            html += '<div class="text-muted" style="font-size:.78rem"><i class="fas fa-phone me-1"></i>'+(l.phone_no||l.mobile_no||'-')+'</div>';
            if (l.product) html += '<div style="font-size:.75rem" class="mt-1"><strong>'+l.product+'</strong> '+l.brand+' '+l.size+' '+l.model+'</div>';
            html += '</div>';
            html += '<div class="d-flex flex-column gap-1">';

            if (!instDate) {
                html += '<button class="btn btn-xs btn-outline-primary btn-schedule" data-id="'+l.id+'"><i class="fas fa-calendar me-1"></i>Schedule</button>';
                html += '<button class="btn btn-xs btn-success btn-install" data-id="'+l.id+'"><i class="fas fa-check me-1"></i>Installed</button>';
            }
            html += '<button class="btn btn-xs btn-outline-secondary btn-upload" data-id="'+l.id+'"><i class="fas fa-upload me-1"></i>Upload</button>';
            html += '<button class="btn btn-xs btn-outline-warning btn-invoice" data-id="'+l.id+'"><i class="fas fa-file-invoice me-1"></i>Invoice</button>';
            html += '</div></div>';

            if (schedDate) html += '<div class="mt-1" style="font-size:.72rem"><i class="far fa-calendar-alt me-1"></i>Scheduled: '+schedDate+'</div>';
            if (instDate) html += '<div class="mt-1" style="font-size:.72rem"><i class="fas fa-check-circle text-success me-1"></i>Installed: '+instDate+'</div>';

            html += '</div>';
        });
        document.getElementById('jobsList').innerHTML = html;
    });
}

loadJobs();

// Schedule
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-schedule');
    if (!btn) return;
    const date = prompt('Enter scheduled date (YYYY-MM-DD):');
    if (!date) return;
    fetch(BASE + '/update-date', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'lead_id='+btn.dataset.id+'&date='+date
    }).then(r => r.json()).then(res => { alert(res.message); loadJobs(); });
});

// Mark installed
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-install');
    if (!btn) return;
    const date = prompt('Install date (YYYY-MM-DD):', new Date().toISOString().split('T')[0]);
    if (!date) return;
    fetch(BASE + '/mark-installed', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'lead_id='+btn.dataset.id+'&install_date='+date
    }).then(r => r.json()).then(res => { alert(res.message); loadJobs(); });
});

// Upload
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-upload');
    if (!btn) return;
    document.getElementById('uploadLeadId').value = btn.dataset.id;
    new bootstrap.Modal('#uploadModal').show();
});

document.getElementById('uploadForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fetch(BASE + '/upload', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        alert(res.message);
        if (res.error === 'No') bootstrap.Modal.getInstance('#uploadModal').hide();
    });
});

// Invoice
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-invoice');
    if (!btn) return;
    document.getElementById('invoiceLeadId').value = btn.dataset.id;
    new bootstrap.Modal('#invoiceModal').show();
});

document.getElementById('invoiceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new URLSearchParams(new FormData(this));
    fetch(BASE + '/submit-invoice', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        alert(res.message);
        if (res.error === 'No') bootstrap.Modal.getInstance('#invoiceModal').hide();
    });
});
</script>
</body>
</html>
