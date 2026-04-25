<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') ?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-select-bs5/select.bootstrap5.css') ?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-fixedheader-bs5/fixedheader.bootstrap5.css') ?>">
<link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/5.0.2/css/fixedColumns.bootstrap5.min.css"/>
<style>
.dtfc-left, .dtfc-right { background: #fff !important; z-index: 20; }
.dtfc-fixed-left, .dtfc-fixed-right { background: #fff !important; }
.dtfc-top-blocker { background: #fff !important; z-index: 30; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <i class="fas fa-fire text-danger me-2"></i>
            <?= ($list_key === 'sales_leads') ? 'HP Sale Leads' : 'HP Leads' ?>
        </h5>
        <div class="d-flex gap-2">
            <?php if (auth()->user()->can('heatpump.leads.create')): ?>
            <button class="btn btn-sm btn-primary" id="btnAddLead">
                <i class="fas fa-plus me-1"></i> Add Lead
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($list_key === 'sales_leads' && !empty($arCaseStatus)): ?>
    <div class="d-flex flex-wrap gap-2 mb-3" id="caseStatusBar">
        <button class="btn btn-sm btn-outline-primary cs-filter active" data-cs="">All</button>
        <?php foreach ($arCaseStatus as $cs): ?>
        <button class="btn btn-sm btn-outline-secondary cs-filter" data-cs="<?= (int)$cs['id'] ?>">
            <?= esc($cs['case_status']) ?> <span class="badge bg-label-secondary ms-1 cs-count" data-cs="<?= (int)$cs['id'] ?>">0</span>
        </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <table id="hpLeadsTable" class="table table-sm table-hover w-100">
                <thead><tr></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Lead Form Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="leadFormOffcanvas" style="width:75%">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold" id="leadFormTitle">Add Lead</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="leadFormBody">
        <div class="text-center py-5 text-muted">Loading...</div>
    </div>
</div>

<!-- Duplicate Leads Modal -->
<div class="modal fade" id="duplicateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Duplicate Leads</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="duplicateBody"></div>
        </div>
    </div>
</div>

<?= $phptojs ?? '' ?>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') ?>"></script>
<script src="<?= base_url('public/assets/js/tables-datatables-extensions.js') ?>"></script>
<script src="https://cdn.datatables.net/fixedcolumns/5.0.2/js/fixedColumns.bootstrap5.min.js"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
    const list_key    = typeof PHP_TO_JS !== 'undefined' && PHP_TO_JS.list_key ? PHP_TO_JS.list_key : 'all_leads';
    const urlColumns  = "<?= site_url('hp/leads-saved-view/columns') ?>";
    const urlData     = "<?= site_url('hp/leads-saved-view/datatable') ?>";
    let hpLeadsDT     = null;
    let selectedCaseStatus = '';

    // ── Load columns & init DataTable ──
    function loadColumnsAndInit(viewId) {
        let qs = '?list_key=' + encodeURIComponent(list_key);
        if (viewId) qs += '&view_id=' + viewId;

        $.getJSON(urlColumns + qs, function(res) {
            if (!res.status || !res.columns) return;

            // Build columns config
            let cols = [
                { data: null, orderable: false, searchable: false, className: 'text-center', width: '30px',
                  render: function(data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; }
                },
                { data: 'actions', orderable: false, searchable: false, className: 'text-center', width: '40px',
                  render: function(data) {
                    if (!data || !data.length) return '';
                    let html = '<div class="dropdown"><button class="btn btn-xs btn-icon btn-text-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button><ul class="dropdown-menu">';
                    data.forEach(function(a) {
                        html += '<li><a class="dropdown-item small lead-action" href="javascript:void(0)" data-action="'+a.key+'"><i class="'+a.icon+' me-2"></i>'+a.label+'</a></li>';
                    });
                    html += '</ul></div>';
                    return html;
                  }
                }
            ];

            res.columns.forEach(function(c) {
                cols.push({
                    data: c.data,
                    name: c.name,
                    title: c.title,
                    orderable: c.orderable,
                    searchable: c.searchable,
                });
            });

            // Build header
            let thead = '<tr>';
            thead += '<th>#</th><th></th>';
            res.columns.forEach(function(c) { thead += '<th>' + c.title + '</th>'; });
            thead += '</tr>';
            $('#hpLeadsTable thead').html(thead);

            // Destroy existing if re-init
            if (hpLeadsDT) {
                hpLeadsDT.destroy();
                $('#hpLeadsTable tbody').empty();
            }

            hpLeadsDT = AppDataTable.init('#hpLeadsTable', {
                processing: true,
                serverSide: true,
                responsive: false,
                scrollX: true,
                pageLength: res.page_length || 25,
                ajax: {
                    url: urlData,
                    type: 'POST',
                    data: function(d) {
                        d.list_key = list_key;
                        if (viewId) d.view_id = viewId;
                        if (selectedCaseStatus) d.case_status_ids = [selectedCaseStatus];
                    }
                },
                columns: cols,
                order: [[2, 'desc']],
                autoWidth: false,
            });
        });
    }

    loadColumnsAndInit();

    // ── Case status filter ──
    $(document).on('click', '.cs-filter', function() {
        $('.cs-filter').removeClass('active btn-primary').addClass('btn-outline-secondary');
        $(this).addClass('active btn-primary').removeClass('btn-outline-secondary');
        selectedCaseStatus = $(this).data('cs');
        if (hpLeadsDT) hpLeadsDT.ajax.reload();
    });

    // ── Row action handler ──
    $(document).on('click', '.lead-action', function() {
        let action = $(this).data('action');
        let row    = $(this).closest('tr');
        let data   = hpLeadsDT.row(row).data();
        let leadId = data._id || data.id;

        switch (action) {
            case 'edit_lead':
                $('#leadFormTitle').text('Edit Lead');
                $.post("<?= base_url('hp/leads/lead-form') ?>", { action: 'Edit', lead_id: leadId }, function(html) {
                    $('#leadFormBody').html(html);
                    new bootstrap.Offcanvas('#leadFormOffcanvas').show();
                });
                break;

            case 'open_salesform':
                window.open("<?= base_url('hp/salesform/') ?>" + leadId, '_blank');
                break;

            case 'transfer_to_solar':
                if (!confirm('Transfer this lead to Solar? A copy will be created in the Solar database.')) return;
                $.post("<?= site_url('lead-transfer/heatpump-to-solar') ?>", { lead_id: leadId }, function(res) {
                    if (res.error === 'No') {
                        toastr.success(res.message);
                        hpLeadsDT.ajax.reload(null, false);
                    } else {
                        toastr.error(res.message || 'Transfer failed');
                    }
                });
                break;

            case 'delete':
                if (!confirm('Are you sure you want to delete this lead?')) return;
                $.post("<?= site_url('hp/leads/delete') ?>", { lead_id: leadId }, function(res) {
                    if (res.error === 'No') {
                        toastr.success(res.message);
                        hpLeadsDT.ajax.reload(null, false);
                    } else {
                        toastr.error(res.message || 'Failed');
                    }
                });
                break;
        }
    });

    // ── Add Lead button ──
    $('#btnAddLead').on('click', function() {
        $('#leadFormTitle').text('Add Lead');
        $.post("<?= base_url('hp/leads/lead-form') ?>", { action: 'Add' }, function(html) {
            $('#leadFormBody').html(html);
            new bootstrap.Offcanvas('#leadFormOffcanvas').show();
        });
    });

    // ── Save lead form (delegated) ──
    $(document).on('submit', '#hpLeadForm', function(e) {
        e.preventDefault();
        let $form = $(this);
        let $btn  = $form.find('[type=submit]');
        $btn.prop('disabled', true);

        $.ajax({
            url: "<?= site_url('hp/leads/save') ?>",
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false);
                if (res.error === 'No') {
                    toastr.success(res.message);
                    bootstrap.Offcanvas.getInstance('#leadFormOffcanvas')?.hide();
                    hpLeadsDT.ajax.reload(null, false);
                } else {
                    let errs = res.errors || {};
                    let msg  = Object.values(errs).join('<br>') || res.message || 'Error';
                    toastr.error(msg);
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                toastr.error('Request failed');
            }
        });
    });

    // ── Duplicate leads ──
    $(document).on('click', '.duplicate_leads_detail', function() {
        let leadId = $(this).data('lead_id');
        $.post("<?= base_url('hp/leads/duplicate-leads') ?>", { lead_id: leadId }, function(res) {
            if (res.error === 'No' && res.duplicates) {
                let html = '<table class="table table-sm table-bordered"><thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Mobile</th><th>Suburb</th></tr></thead><tbody>';
                res.duplicates.forEach(function(d) {
                    html += '<tr><td>'+d.id+'</td><td>'+(d.first_name||'')+' '+(d.last_name||'')+'</td><td>'+(d.phone_no||'')+'</td><td>'+(d.mobile_no||'')+'</td><td>'+(d.suburb||'')+'</td></tr>';
                });
                html += '</tbody></table>';
                $('#duplicateBody').html(html);
                new bootstrap.Modal('#duplicateModal').show();
            }
        });
    });

    // ── Vendor → Agent cascade ──
    $(document).on('change', '[name="vendor_id"]', function(){
        var id = $(this).val() || 0;
        $('[name="rep_id"]').html('<option value="">Loading...</option>');
        if (!id) {
            $('[name="rep_id"]').html('<option value="">Select from list</option>');
            return;
        }
        $.getJSON("<?= site_url('hp/leads/options/agents') ?>", { vendor_id: id }, function(res){
            var opt = '<option value="">Select from list</option>';
            (res.agents || []).forEach(function(x){ opt += '<option value="'+x.id+'">'+x.name+'</option>'; });
            $('[name="rep_id"]').html(opt);
        });
    });

    // ── Lead Source → Sub Source cascade ──
    $(document).on('change', '[name="lead_source"]', function(){
        var id = $(this).val() || 0;
        $('[name="lead_sub_source"]').html('<option value="">Loading...</option>');
        if (!id) {
            $('[name="lead_sub_source"]').html('<option value="">Select from list</option>');
            return;
        }
        $.getJSON("<?= site_url('hp/leads/options/subsources') ?>/" + id, function(res){
            var opt = '<option value="">Select from list</option>';
            (res.subsources || []).forEach(function(x){ opt += '<option value="'+x.id+'">'+x.name+'</option>'; });
            $('[name="lead_sub_source"]').html(opt);
        });
    });
});
</script>
<?php echo $this->endSection();?>
