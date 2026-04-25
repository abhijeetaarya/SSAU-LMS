<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Job Scheduler — <?= esc($installer['alias_name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <?= view('Modules\JobScheduler\Views\partials\styles') ?>
    <style>
        /* ── Filter badge counts ── */
        .js-filter .filter-count{
            display:inline-flex;align-items:center;justify-content:center;
            min-width:18px;height:18px;border-radius:9px;
            font-size:.62rem;font-weight:700;line-height:1;
            padding:0 5px;margin-left:5px;
            background:rgba(255,255,255,.25);color:inherit;
        }
        .js-filter:not(.active) .filter-count{background:rgba(0,0,0,.08);color:#64748b}

        /* ── DataTable polish ── */
        #jobsTable_wrapper{padding:12px 16px 8px}
        #jobsTable_wrapper .dataTables_length{font-size:.75rem;color:#64748b}
        #jobsTable_wrapper .dataTables_length select{font-size:.75rem;padding:2px 24px 2px 8px;border-radius:6px;border:1px solid #e2e8f0}
        #jobsTable_wrapper .dataTables_filter{font-size:.75rem;color:#64748b}
        #jobsTable_wrapper .dataTables_filter input{font-size:.78rem;border-radius:20px;padding:5px 14px;border:1px solid #e2e8f0;width:200px;transition:border .15s}
        #jobsTable_wrapper .dataTables_filter input:focus{border-color:#f5a623;box-shadow:0 0 0 2px rgba(245,166,35,.12);outline:none}

        /* Pagination polish */
        #jobsTable_wrapper .dataTables_info{font-size:.72rem;color:#94a3b8;padding-top:10px}
        #jobsTable_wrapper .dataTables_paginate{padding-top:10px}
        #jobsTable_wrapper .dataTables_paginate .paginate_button{
            font-size:.72rem;padding:5px 12px;border-radius:8px!important;margin:0 2px;
            border:1px solid #e2e8f0!important;background:#fff!important;color:#475569!important;
            transition:all .15s;min-width:34px;text-align:center;
        }
        #jobsTable_wrapper .dataTables_paginate .paginate_button.current{
            background:linear-gradient(135deg,#0d3b66,#145080)!important;border-color:#0d3b66!important;
            color:#fff!important;font-weight:700;box-shadow:0 2px 6px rgba(13,59,102,.2);
        }
        #jobsTable_wrapper .dataTables_paginate .paginate_button:hover:not(.current):not(.disabled){
            background:#f1f5f9!important;border-color:#cbd5e1!important;color:#0d3b66!important;
            transform:translateY(-1px);box-shadow:0 1px 3px rgba(0,0,0,.06);
        }
        #jobsTable_wrapper .dataTables_paginate .paginate_button.disabled{
            opacity:.4;cursor:default;border-color:#f1f5f9!important;
        }

        /* Table layout */
        #jobsTable{border-collapse:collapse;width:100%!important;table-layout:fixed}
        #jobsTable thead th{
            font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;
            color:#64748b;background:#f8fafc;font-weight:700;
            padding:9px 8px;border-bottom:2px solid #e2e8f0;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        #jobsTable tbody td{
            font-size:.76rem;padding:7px 8px;border-bottom:1px solid #f1f5f9;
            vertical-align:middle;overflow:hidden;text-overflow:ellipsis;
        }
        #jobsTable tbody tr{transition:background .1s}
        #jobsTable tbody tr:hover td{background:#fefce8}
        #jobsTable tbody tr td:first-child{color:#94a3b8;font-weight:600;text-align:center}

        /* Action buttons */
        #jobsTable .btn-xs{padding:3px 6px;font-size:.64rem;line-height:1;border-radius:5px}

        /* Address col */
        .addr-text{font-size:.74rem;line-height:1.35;white-space:normal;word-break:break-word}
        .addr-map{font-size:.62rem;color:#f5a623;text-decoration:none;margin-top:2px;display:inline-block}
        .addr-map:hover{color:#e6951a;text-decoration:underline}

        /* System detail col */
        .sys-detail-line{font-size:.7rem;line-height:1.5;color:#475569;white-space:normal}
    </style>
</head>
<body>
<?php
$instName = esc($installer['alias_name'] ?? ($installer['first_name'] . ' ' . $installer['last_name']));
$baseApi  = site_url('job-schedule/' . esc($token));
?>

<?= view('Modules\JobScheduler\Views\partials\navbar', ['installer' => $installer, 'token' => $token, 'activePage' => 'jobs']) ?>

<div class="container-fluid px-3 px-md-4 py-3" style="max-width:1400px;">

    <!-- Filter & Action Bar -->
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <button class="btn btn-sm js-filter active" data-filter="yet_to_schedule"><i class="fa-regular fa-calendar-xmark me-1"></i>Yet to Schedule<span class="filter-count" id="cntYetSchedule">-</span></button>
        <button class="btn btn-sm js-filter" data-filter="scheduled"><i class="fa-regular fa-calendar-check me-1"></i>Scheduled<span class="filter-count" id="cntScheduled">-</span></button>
        <button class="btn btn-sm js-filter" data-filter="yet_to_install"><i class="fa-solid fa-screwdriver-wrench me-1"></i>Yet to Install<span class="filter-count" id="cntPending">-</span></button>
        <button class="btn btn-sm js-filter" data-filter="ces_pending"><i class="fa-solid fa-file-circle-exclamation me-1"></i>CES Pending<span class="filter-count" id="cntCes">-</span></button>
        <button class="btn btn-sm js-filter" data-filter="invoice_pending"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Invoice Pending<span class="filter-count" id="cntInvoice">-</span></button>
        <button class="btn btn-sm btn-outline-secondary ms-auto" id="btnClearFilters" style="border-radius:20px;font-size:.74rem"><i class="fa-solid fa-rotate-right me-1"></i>Reset</button>
        <button class="btn btn-sm btn-outline-success" id="btnExport" style="border-radius:20px;font-size:.74rem"><i class="fa-solid fa-file-excel me-1"></i>Export</button>
    </div>

    <!-- Jobs DataTable -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table id="jobsTable" class="table table-sm table-hover align-middle mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:3%">S.No.</th>
                        <th style="width:9%">Action</th>
                        <th style="width:5%">Job No.</th>
                        <th style="width:10%">Scheduled Date</th>
                        <th style="width:13%">Customer Name</th>
                        <th style="width:16%">Address</th>
                        <th style="width:5%">Postcode</th>
                        <th style="width:8%">Contact No.</th>
                        <th style="width:6%">Roof Type</th>
                        <th style="width:6%">Storey</th>
                        <th style="width:19%">System Detail</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Jobs Cards (Mobile) -->
    <div class="d-block d-md-none mt-3" id="jobsMobile"></div>

</div>

<!-- Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-regular fa-calendar-plus me-2 text-primary"></i>Schedule Install</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="schedLeadId">
        <div class="mb-3"><label class="form-label small fw-semibold">Install Date *</label><input type="text" id="schedDate" class="form-control form-control-sm js-fp-date" required></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Install Time</label><input type="text" id="schedTime" class="form-control form-control-sm js-fp-time"></div>
    </div>
    <div class="modal-footer py-2"><button class="btn btn-primary btn-sm" id="btnSaveSchedule"><i class="fa-solid fa-check me-1"></i>Save</button></div>
</div></div></div>

<!-- Mark Installed Modal -->
<div class="modal fade" id="installModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-solid fa-circle-check me-2 text-success"></i>Mark Installed</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="installLeadId">
        <div class="mb-3"><label class="form-label small fw-semibold">Actual Install Date *</label><input type="text" id="installDate" class="form-control form-control-sm js-fp-date" required></div>
    </div>
    <div class="modal-footer py-2"><button class="btn btn-success btn-sm" id="btnSaveInstall"><i class="fa-solid fa-check me-1"></i>Confirm</button></div>
</div></div></div>

<!-- CES Upload Modal -->
<div class="modal fade" id="cesModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-solid fa-cloud-arrow-up me-2 text-warning"></i>Upload CES Documents</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="cesLeadId">
        <input type="file" id="cesFiles" class="form-control form-control-sm" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xlsx,.zip">
        <small class="text-muted mt-1 d-block">Accepted: images, PDF, Word, Excel, ZIP</small>
        <div class="progress mt-2 d-none" id="cesProgress" style="height:6px"><div class="progress-bar bg-warning" id="cesProgressBar" style="width:0%"></div></div>
        <div class="text-muted small mt-1 d-none" id="cesProgressText"></div>
    </div>
    <div class="modal-footer py-2"><button class="btn btn-primary btn-sm" id="btnUploadCes"><i class="fa-solid fa-upload me-1"></i>Upload</button></div>
</div></div></div>

<!-- Invoice Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-solid fa-file-invoice me-2 text-info"></i>Submit Invoice</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="invLeadId">
        <div class="row g-2">
            <div class="col-6"><label class="form-label small fw-semibold">Invoice No *</label><input type="text" id="invNo" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Amount ($) *</label><input type="number" id="invAmt" class="form-control form-control-sm" step="0.01" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">GST Applied *</label><select id="invGst" class="form-select form-select-sm"><option value="Yes">Yes</option><option value="No">No</option></select></div>
            <div class="col-6"><label class="form-label small fw-semibold">GST Amount</label><input type="text" id="invGstAmt" class="form-control form-control-sm" readonly></div>
            <div class="col-6"><label class="form-label small fw-semibold">Invoice Date *</label><input type="text" id="invDate" class="form-control form-control-sm js-fp-date" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Invoice File</label><input type="file" id="invFile" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Comment</label><textarea id="invComment" class="form-control form-control-sm" rows="2"></textarea></div>
        </div>
    </div>
    <div class="modal-footer py-2"><button class="btn btn-primary btn-sm" id="btnSubmitInvoice"><i class="fa-solid fa-paper-plane me-1"></i>Submit</button></div>
</div></div></div>

<!-- Delete Schedule Confirm Modal -->
<div class="modal fade" id="deleteSchedModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-solid fa-trash me-2 text-danger"></i>Delete Scheduled Date</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="small mb-0">Are you sure you want to delete the scheduled install date?</p></div>
    <input type="hidden" id="deleteSchedLeadId">
    <div class="modal-footer py-2">
        <button class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-sm btn-danger" id="btnDeleteSchedule"><i class="fa-solid fa-trash me-1"></i>Yes, Delete</button>
    </div>
</div></div></div>

<!-- Email Job Modal -->
<div class="modal fade" id="emailModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-solid fa-envelope me-2 text-primary"></i>Email Job Details</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="emailLeadId">
        <div class="mb-2"><label class="form-label small fw-semibold">To (comma-separated) *</label><input type="text" id="emailTo" class="form-control form-control-sm" placeholder="email@example.com"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Subject *</label><input type="text" id="emailSubject" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Body *</label><textarea id="emailBody" class="form-control form-control-sm" rows="6"></textarea></div>
    </div>
    <div class="modal-footer py-2"><button class="btn btn-primary btn-sm" id="btnSendEmail"><i class="fa-solid fa-paper-plane me-1"></i>Send</button></div>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
var API = '<?= $baseApi ?>/api';
var BASE = '<?= $baseApi ?>';
var SITE = '<?= rtrim(site_url(), '/') ?>';
var table;
var allJobsData = [];

$(function(){
    flatpickr('.js-fp-date', { dateFormat: 'd-M-Y', allowInput: true });
    flatpickr('.js-fp-time', { enableTime: true, noCalendar: true, dateFormat: 'h:i K', time_24hr: false });

    // ── GST Calculation ──
    $('#invAmt, #invGst').on('input change', function(){
        var amt = parseFloat($('#invAmt').val()) || 0;
        $('#invGstAmt').val($('#invGst').val() === 'Yes' ? (amt / 11).toFixed(2) : '0.00');
    });

    // ── Invoice Amount Paste Validation ──
    $('#invAmt').on('paste', function(e){
        var el = this;
        setTimeout(function(){
            el.value = el.value.replace(/[^0-9.\-]/g, '');
            $(el).trigger('input');
        }, 0);
    });

    // ── Init DataTable ──
    table = $('#jobsTable').DataTable({
        data: [],
        columns: [
            { data: null, orderable: false, searchable: false, className: 'text-center',
              render: function(data, type, row, meta){ return meta.row + meta.settings._iDisplayStart + 1; } },
            { data: null, orderable: false, searchable: false, className: 'text-center text-nowrap',
              render: function(data, type, row){
                  var hs = row.scheduled_install_date && row.scheduled_install_date !== '0000-00-00';
                  var ii = row.installed_date && row.installed_date !== '0000-00-00';
                  var a = '';
                  a += '<a href="'+BASE+'/job/'+row.lead_id+'" class="btn btn-xs btn-outline-primary" title="View"><i class="fa-solid fa-eye"></i></a> ';
                  if(hs && !ii) a += '<button class="btn btn-xs btn-outline-success js-mark-installed" data-id="'+row.lead_id+'" title="Mark Installed"><i class="fa-solid fa-circle-check"></i></button> ';
                  if(ii && !row.has_ces) a += '<button class="btn btn-xs btn-outline-warning js-upload-ces" data-id="'+row.lead_id+'" title="Upload CES"><i class="fa-solid fa-cloud-arrow-up"></i></button> ';
                  if(ii && row.has_ces && !row.has_invoice) a += '<button class="btn btn-xs btn-outline-danger js-invoice" data-id="'+row.lead_id+'" title="Invoice"><i class="fa-solid fa-file-invoice"></i></button> ';
                  a += '<button class="btn btn-xs btn-outline-secondary js-copy" data-id="'+row.lead_id+'" title="Copy"><i class="fa-regular fa-copy"></i></button> ';
                  a += '<button class="btn btn-xs btn-outline-dark js-email" data-id="'+row.lead_id+'" title="Email"><i class="fa-solid fa-envelope"></i></button>';
                  return a;
              }
            },
            { data: 'lead_id', className: 'fw-semibold text-nowrap',
              render: function(d, t, row){
                  if(t==='display') return d+'<br><button class="btn btn-xs btn-outline-primary js-copy-info" data-id="'+d+'" title="Copy customer details" style="padding:1px 4px;font-size:.58rem"><i class="fa-regular fa-copy"></i></button>';
                  return d;
              }
            },
            { data: null, className: 'text-nowrap',
              render: function(data, type, row){
                  var hs = row.scheduled_install_date && row.scheduled_install_date !== '0000-00-00';
                  var ii = row.installed_date && row.installed_date !== '0000-00-00';
                  if(type === 'sort' || type === 'type') return row.scheduled_install_date || '';

                  // Installed — show installed badge only
                  if(ii){
                      var html = '';
                      if(hs) html += '<span class="badge bg-primary" style="font-size:.68rem">'+row.scheduled_install_date+'</span><br>';
                      html += '<span class="badge bg-success mt-1" style="font-size:.62rem"><i class="fa-solid fa-check me-1"></i>'+row.installed_date+'</span>';
                      return html;
                  }
                  // Has date, not installed — show date + edit/delete icons
                  if(hs){
                      var html = '<span class="badge bg-primary" style="font-size:.68rem">'+row.scheduled_install_date+'</span>';
                      if(row.scheduled_install_time && row.scheduled_install_time !== '00:00:00') html += '<br><small class="text-muted">'+row.scheduled_install_time+'</small>';
                      html += '<br><span class="d-inline-flex gap-1 mt-1">';
                      html += '<button class="btn btn-xs btn-outline-info js-schedule" data-id="'+row.lead_id+'" data-date="'+(row.scheduled_install_date||'')+'" data-time="'+(row.scheduled_install_time||'')+'" title="Edit" style="padding:1px 4px;font-size:.6rem"><i class="fa-solid fa-pen"></i></button>';
                      html += '<button class="btn btn-xs btn-outline-danger js-delete-sched" data-id="'+row.lead_id+'" title="Delete" style="padding:1px 4px;font-size:.6rem"><i class="fa-solid fa-trash-can"></i></button>';
                      html += '</span>';
                      return html;
                  }
                  // No date — show + Schedule button
                  return '<button class="btn btn-xs btn-outline-info js-schedule" data-id="'+row.lead_id+'" data-date="" data-time="" style="font-size:.68rem"><i class="fa-regular fa-calendar-plus me-1"></i>Schedule</button>';
              }
            },
            { data: 'customer_name', render: function(d, t, row){
                  if(t!=='display') return d||'';
                  var html = '<div class="d-flex align-items-start justify-content-between gap-1">';
                  html += '<span class="fw-semibold">'+(d||'')+'</span>';
                  if(row.installer_remark){
                      html += '<button class="btn btn-xs btn-outline-warning js-remark-btn" title="'+row.installer_remark.replace(/"/g,'&quot;').replace(/'/g,'&#39;')+'" style="padding:1px 4px;font-size:.58rem;flex-shrink:0"><i class="fa-solid fa-comment"></i></button>';
                  }
                  html += '</div>';
                  if(row.enc_lead_id) html += '<a href="'+SITE+'/customer-satisfaction/'+encodeURIComponent(row.enc_lead_id)+'" target="_blank" style="font-size:.62rem;color:#f5a623;text-decoration:none">Satisfaction form</a>';
                  return html;
              }
            },
            { data: 'full_address', render: function(d,t){
                if(t==='display' && d){
                    var mapUrl = 'https://www.google.com/maps/search/'+encodeURIComponent(d);
                    return '<div class="addr-text">'+d+'</div><a href="'+mapUrl+'" target="_blank" class="addr-map" title="Open in Google Maps"><i class="fa-solid fa-location-dot me-1"></i>Map</a>';
                }
                return d||'';
              }
            },
            { data: 'postcode', render: function(d){ return d||'-'; } },
            { data: null, render: function(data, type, row){
                var ph = row.phone_no || row.mobile_no || '';
                if(type==='display' && ph) return '<a href="tel:'+ph+'" class="text-decoration-none">'+ph+'</a>';
                return ph || '-';
              }
            },
            { data: 'roof_type', render: function(d){ return d||'-'; } },
            { data: 'storeys', render: function(d){ return d||'-'; } },
            { data: null, orderable: false,
              render: function(data, type, row){
                  if(!row.products || !row.products.length) return '<span class="text-muted">-</span>';
                  var html = '';
                  row.products.forEach(function(p){
                      html += '<div class="sys-detail-line">'+(p.product||'')+' — '+(p.brand||'')+' '+(p.size||'')+(p.product==='Panel'?'W':'kW')+' x'+(p.product_no||0)+'</div>';
                  });
                  return html;
              }
            }
        ],
        order: [[3, 'desc']],
        stateSave: true,
        autoWidth: false,
        language: {
            emptyTable: '<div class="py-4 text-center text-muted"><i class="fa-regular fa-folder-open d-block mb-2" style="font-size:1.5rem;opacity:.2"></i>No jobs found</div>',
            search: '_INPUT_',
            searchPlaceholder: 'Search jobs...',
            lengthMenu: 'Show _MENU_',
            info: 'Showing _START_–_END_ of _TOTAL_ jobs',
            infoFiltered: '(filtered from _MAX_)',
            paginate: { previous: '<i class="fa-solid fa-chevron-left"></i>', next: '<i class="fa-solid fa-chevron-right"></i>' }
        },
        dom: "<'row align-items-center mb-2'<'col-auto'l><'col'f>>" +
             "<'row'<'col-12'tr>>" +
             "<'row align-items-center mt-2'<'col-sm-5'i><'col-sm-7'p>>",
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100]
    });

    // ── Filters ──
    $('.js-filter').on('click', function(){ $(this).toggleClass('active'); loadJobs(); });
    $('#btnClearFilters').on('click', function(){ $('.js-filter').removeClass('active'); loadJobs(); });

    function getFilters(){ var f=[]; $('.js-filter.active').each(function(){f.push($(this).data('filter'));}); return f; }

    // ── Update filter badge counts from stats ──
    function updateFilterCounts(stats){
        $('#cntYetSchedule').text(stats.unscheduled || 0);
        $('#cntScheduled').text(stats.scheduled || 0);
        $('#cntPending').text(stats.pending || 0);
        $('#cntCes').text(stats.ces_pending || 0);
        $('#cntInvoice').text(stats.invoice_pending || 0);
    }

    // ── Load Jobs via AJAX ──
    function loadJobs(){
        $.post(API+'/jobs',{filters:getFilters()},function(res){
            if(res.stats) updateFilterCounts(res.stats);

            allJobsData = (res.error==='No' && res.jobs) ? res.jobs : [];
            table.clear().rows.add(allJobsData).draw();

            // Mobile cards
            var mc = '';
            allJobsData.forEach(function(j){
                var hs=j.scheduled_install_date&&j.scheduled_install_date!=='0000-00-00';
                var ii=j.installed_date&&j.installed_date!=='0000-00-00';
                var sb=hs?'<span class="badge bg-primary" style="font-size:.68rem">'+j.scheduled_install_date+'</span>':'';
                var stb=ii?'<span class="badge bg-success" style="font-size:.68rem">Installed</span>':'<span class="badge bg-warning text-dark" style="font-size:.68rem">Pending</span>';
                var a='<div class="d-flex gap-1 flex-wrap">';
                a+='<a href="'+BASE+'/job/'+j.lead_id+'" class="btn btn-xs btn-outline-primary"><i class="fa-solid fa-eye"></i></a>';
                if(!ii)a+='<button class="btn btn-xs btn-outline-info js-schedule" data-id="'+j.lead_id+'"><i class="fa-regular fa-calendar-plus"></i></button>';
                a+='<button class="btn btn-xs btn-outline-secondary js-copy" data-id="'+j.lead_id+'"><i class="fa-regular fa-copy"></i></button>';
                a+='</div>';
                mc+='<div class="js-mobile-card"><div class="mc-top"><div><div class="mc-name">'+(j.customer_name||'')+'</div><div class="mc-addr">'+(j.full_address||'')+'</div></div><span class="text-muted" style="font-size:.7rem">#'+j.lead_id+'</span></div><div class="mc-meta">'+sb+stb+'</div>'+(j.phone_no?'<div style="font-size:.78rem;margin-bottom:6px"><a href="tel:'+j.phone_no+'" class="text-decoration-none"><i class="fa-solid fa-phone me-1 text-muted"></i>'+j.phone_no+'</a></div>':'')+'<div class="mc-actions">'+a+'</div></div>';
            });
            $('#jobsMobile').html(mc);
        },'json');
    }
    loadJobs();

    // ── Export to CSV ──
    $('#btnExport').on('click', function(){
        if(!allJobsData.length){ alert('No jobs to export.'); return; }
        var csv='Job No.,Scheduled Date,Customer Name,Address,Postcode,Contact No.,Roof Type,Storey,System Detail\n';
        allJobsData.forEach(function(j){
            var sys = '';
            if(j.products) j.products.forEach(function(p){ sys+=(p.product||'')+'-'+(p.brand||'')+' '+(p.model||'')+' x'+(p.product_no||0)+'; '; });
            csv+='"'+j.lead_id+'","'+(j.scheduled_install_date||'')+'","'+(j.customer_name||'').replace(/"/g,'""')+'","'+(j.full_address||'').replace(/"/g,'""')+'","'+(j.postcode||'')+'","'+(j.phone_no||j.mobile_no||'')+'","'+(j.roof_type||'')+'","'+(j.storeys||'')+'","'+sys.replace(/"/g,'""')+'"\n';
        });
        var blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
        var link=document.createElement('a');
        link.href=URL.createObjectURL(blob);
        link.download='job_schedule_export.csv';
        link.click();
    });

    // ── Schedule ──
    $(document).on('click','.js-schedule',function(){
        $('#schedLeadId').val($(this).data('id'));
        $('#schedDate').val($(this).data('date')||'');
        $('#schedTime').val($(this).data('time')||'');
        new bootstrap.Modal('#scheduleModal').show();
    });
    $('#btnSaveSchedule').on('click',function(){
        var $b=$(this).prop('disabled',true);
        $.post(API+'/schedule',{lead_id:$('#schedLeadId').val(),scheduled_install_date:$('#schedDate').val(),scheduled_install_time:$('#schedTime').val()},function(r){
            bootstrap.Modal.getInstance(document.getElementById('scheduleModal')).hide();
            if(r.error==='No') loadJobs(); else alert(r.message);
            $b.prop('disabled',false);
        },'json');
    });

    // ── Delete Schedule ──
    $(document).on('click','.js-delete-sched',function(){
        $('#deleteSchedLeadId').val($(this).data('id'));
        new bootstrap.Modal('#deleteSchedModal').show();
    });
    $('#btnDeleteSchedule').on('click',function(){
        var $b=$(this).prop('disabled',true);
        $.post(API+'/delete-schedule',{lead_id:$('#deleteSchedLeadId').val()},function(r){
            bootstrap.Modal.getInstance(document.getElementById('deleteSchedModal')).hide();
            if(r.error==='No') loadJobs(); else alert(r.message);
            $b.prop('disabled',false);
        },'json');
    });

    // ── Mark Installed ──
    $(document).on('click','.js-mark-installed',function(){$('#installLeadId').val($(this).data('id'));$('#installDate').val('');new bootstrap.Modal('#installModal').show();});
    $('#btnSaveInstall').on('click',function(){
        var $b=$(this).prop('disabled',true);
        $.post(API+'/mark-installed',{lead_id:$('#installLeadId').val(),install_date:$('#installDate').val()},function(r){
            bootstrap.Modal.getInstance(document.getElementById('installModal')).hide();
            if(r.error==='No') loadJobs(); else alert(r.message);
            $b.prop('disabled',false);
        },'json');
    });

    // ── CES Upload with Progress Bar ──
    $(document).on('click','.js-upload-ces',function(){$('#cesLeadId').val($(this).data('id'));$('#cesFiles').val('');$('#cesProgress,#cesProgressText').addClass('d-none');$('#cesProgressBar').css('width','0%');new bootstrap.Modal('#cesModal').show();});
    $('#btnUploadCes').on('click',function(){
        var $b=$(this).prop('disabled',true);
        var fd=new FormData();
        fd.append('lead_id',$('#cesLeadId').val());
        var f=$('#cesFiles')[0].files;
        if(!f.length){$b.prop('disabled',false);alert('Please select files.');return;}
        for(var i=0;i<f.length;i++)fd.append('files[]',f[i]);
        $('#cesProgress,#cesProgressText').removeClass('d-none');
        var xhr=new XMLHttpRequest();
        xhr.upload.addEventListener('progress',function(e){
            if(e.lengthComputable){
                var pct=Math.round(e.loaded/e.total*100);
                $('#cesProgressBar').css('width',pct+'%');
                $('#cesProgressText').text(pct+'% uploaded');
            }
        });
        xhr.addEventListener('load',function(){
            try{var r=JSON.parse(xhr.responseText);bootstrap.Modal.getInstance(document.getElementById('cesModal')).hide();if(r.error==='No')loadJobs();else alert(r.message);}catch(e){alert('Upload error');}
            $b.prop('disabled',false);
        });
        xhr.addEventListener('error',function(){alert('Upload failed.');$b.prop('disabled',false);});
        xhr.open('POST',API+'/upload-ces');
        xhr.send(fd);
    });

    // ── Invoice ──
    $(document).on('click','.js-invoice',function(){$('#invLeadId').val($(this).data('id'));$('#invNo,#invAmt,#invGstAmt,#invDate,#invComment').val('');$('#invFile').val('');$('#invGst').val('Yes');new bootstrap.Modal('#invoiceModal').show();});
    $('#btnSubmitInvoice').on('click',function(){
        var $b=$(this).prop('disabled',true);
        var fd=new FormData();
        fd.append('lead_id',$('#invLeadId').val());fd.append('invoice_no',$('#invNo').val());fd.append('invoice_amt',$('#invAmt').val());fd.append('gst_applied',$('#invGst').val());fd.append('invoice_date',$('#invDate').val());fd.append('comment',$('#invComment').val());
        if($('#invFile')[0].files[0])fd.append('invoice_file',$('#invFile')[0].files[0]);
        $.ajax({url:API+'/submit-invoice',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',
            success:function(r){bootstrap.Modal.getInstance(document.getElementById('invoiceModal')).hide();if(r.error==='No')loadJobs();else alert(r.message);},
            complete:function(){$b.prop('disabled',false);}
        });
    });

    // ── Copy (full job info) ──
    $(document).on('click','.js-copy',function(){
        var id=$(this).data('id');
        $.post(API+'/copy-job',{lead_id:id},function(r){
            if(r.error==='No'&&navigator.clipboard) navigator.clipboard.writeText(r.text).then(function(){alert('Copied!');});
        },'json');
    });

    // ── Copy Info (basic customer details from Job No. column) ──
    $(document).on('click','.js-copy-info',function(e){
        e.stopPropagation();
        var id=$(this).data('id');
        // Find job data from allJobsData
        var j = allJobsData.find(function(x){ return x.lead_id == id; });
        if(!j) return;
        var info = 'Job No. '+j.lead_id+'\n'+(j.customer_name||'')+'\n'+(j.phone_no||j.mobile_no||'')+'\n'+(j.full_address||'');
        if(navigator.clipboard) navigator.clipboard.writeText(info).then(function(){alert('Copied!');});
    });

    // ── Remarks tooltip (re-init on every DataTable draw) ──
    table.on('draw', function(){
        var tooltipList = [].slice.call(document.querySelectorAll('.js-remark-btn'));
        tooltipList.forEach(function(el){
            new bootstrap.Tooltip(el, { placement:'right', html:true, trigger:'hover' });
        });
    });

    // ── Email ──
    $(document).on('click','.js-email',function(){
        var id=$(this).data('id');
        $('#emailLeadId').val(id);
        $.post(API+'/copy-job',{lead_id:id},function(r){
            if(r.error==='No'){
                $('#emailSubject').val('Job Details — #'+id);
                $('#emailBody').val(r.text);
            }
        },'json');
        $('#emailTo').val('');
        new bootstrap.Modal('#emailModal').show();
    });
    $('#btnSendEmail').on('click',function(){
        var $b=$(this).prop('disabled',true);
        $.post(API+'/send-email',{
            email_to:$('#emailTo').val(),
            subject:$('#emailSubject').val(),
            body:$('#emailBody').val().replace(/\n/g,'<br>')
        },function(r){
            bootstrap.Modal.getInstance(document.getElementById('emailModal')).hide();
            alert(r.message);
            $b.prop('disabled',false);
        },'json');
    });
});
</script>
</body>
</html>
