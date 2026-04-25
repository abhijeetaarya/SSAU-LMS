<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-receipt text-danger me-2"></i>HP Rebate Leads</h5>
        <a href="<?= base_url('hp/rebate-leads/export') ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i> Export</a>
    </div>

    <div class="d-flex gap-2 mb-3 flex-wrap">
        <select id="filterSvStatus" class="form-select form-select-sm" style="width:160px">
            <option value="">All Statuses</option>
            <?php foreach ($solarvicStatuses as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= esc($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filterExpiry" class="form-select form-select-sm" style="width:140px">
            <option value="">All Expiry</option>
            <option value="expired">Expired</option>
            <option value="this_month">This Month</option>
            <option value="next_30">Next 30 Days</option>
        </select>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table id="rebateTable" class="table table-sm table-hover w-100">
                <thead>
                    <tr><th>#</th><th></th><th>ID</th><th>Customer</th><th>Phone</th><th>Suburb</th><th>State</th><th>SolarVIC ID</th><th>Status</th><th>Expiry</th><th>Uploaded</th><th>Sale Date</th></tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Update Rebate Status</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="statusForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="lead_id" id="statusLeadId">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">SolarVIC Status</label>
                            <select name="solarvic_status" id="statusSV" class="form-select form-select-sm">
                                <option value="">Select</option>
                                <?php foreach ($solarvicStatuses as $s): ?>
                                <option value="<?= (int)$s['id'] ?>"><?= esc($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SolarVIC ID</label>
                            <input type="text" name="solar_vic_id" id="statusSVID" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="rebate_expiry_date" id="statusExpiry" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date Uploaded</label>
                            <input type="date" name="date_uploaded" id="statusUploaded" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
    const BASE = '<?= site_url("hp/rebate-leads") ?>';
    let dt;

    function initDT() {
        if (dt) dt.destroy();
        dt = AppDataTable.init('#rebateTable', {
            processing: true, serverSide: true, scrollX: true,
            ajax: { url: BASE + '/datatable', type: 'POST',
                data: d => { d.solarvic_status = $('#filterSvStatus').val(); d.expiry_filter = $('#filterExpiry').val(); }
            },
            columns: [
                { data: null, orderable:false, searchable:false, width:'30px', render:(d,t,r,m) => m.row+m.settings._iDisplayStart+1 },
                { data:'actions', orderable:false, searchable:false, width:'40px',
                  render: data => {
                    if (!data||!data.length) return '';
                    let h = '<div class="dropdown"><button class="btn btn-xs btn-icon btn-text-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button><ul class="dropdown-menu">';
                    data.forEach(a => h += '<li><a class="dropdown-item small rb-action" href="javascript:void(0)" data-action="'+a.key+'"><i class="'+a.icon+' me-2"></i>'+a.label+'</a></li>');
                    return h+'</ul></div>';
                  }},
                { data:'id', name:'l.id' },
                { data:'customer_name' },
                { data:'phone_no', name:'l.phone_no' },
                { data:'suburb', name:'l.suburb' },
                { data:'state', name:'l.state' },
                { data:'solar_vic_id', name:'l.solar_vic_id', defaultContent:'-' },
                { data:'solarvic_status_name', defaultContent:'-' },
                { data:'rebate_expiry_date', name:'l.rebate_expiry_date' },
                { data:'date_uploaded', name:'l.date_uploaded', defaultContent:'-' },
                { data:'sale_date', name:'l.sale_date' },
            ],
            order: [[9, 'asc']],
        });
    }
    initDT();
    $('#filterSvStatus, #filterExpiry').on('change', () => dt.ajax.reload());

    $(document).on('click', '.rb-action', function() {
        const action = $(this).data('action');
        const row = dt.row($(this).closest('tr')).data();
        const id = row._id;
        if (action === 'update_status') {
            $('#statusLeadId').val(id);
            $('#statusSV').val(row.solarvic_status || '');
            $('#statusSVID').val(row.solar_vic_id || '');
            $('#statusExpiry').val(row.rebate_expiry_date || '');
            $('#statusUploaded').val(row.date_uploaded || '');
            new bootstrap.Modal('#statusModal').show();
        } else if (action === 'open_salesform') {
            window.open('<?= base_url("hp/salesform/") ?>' + id, '_blank');
        }
    });

    $('#statusForm').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE + '/update-status', $(this).serialize(), function(res) {
            if (res.error === 'No') { toastr.success(res.message); bootstrap.Modal.getInstance('#statusModal')?.hide(); dt.ajax.reload(null,false); }
            else toastr.error(res.message);
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
