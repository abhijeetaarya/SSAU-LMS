<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-bullhorn text-danger me-2"></i>HP Attention Requests</h5>
        <button class="btn btn-sm btn-primary" id="btnCreate"><i class="fas fa-plus me-1"></i> New Request</button>
    </div>

    <div class="d-flex gap-2 mb-3">
        <select id="filterActive" class="form-select form-select-sm" style="width:140px">
            <option value="1">Active</option>
            <option value="0">Resolved</option>
            <option value="">All</option>
        </select>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table id="attentionTable" class="table table-sm table-hover w-100">
                <thead>
                    <tr><th>#</th><th></th><th>Lead</th><th>Customer</th><th>Title</th><th>By</th><th>To</th><th>Status</th><th>Created</th></tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">New Attention Request</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="createForm" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Lead ID <span class="text-danger">*</span></label>
                        <input type="number" name="lead_id" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control form-control-sm" rows="3"></textarea>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
    const BASE = '<?= site_url("hp/attention") ?>';
    let dt;

    function initDT() {
        if (dt) dt.destroy();
        dt = AppDataTable.init('#attentionTable', {
            processing: true, serverSide: true, scrollX: true,
            ajax: { url: BASE + '/datatable', type: 'POST',
                data: d => { d.is_active = $('#filterActive').val(); }
            },
            columns: [
                { data:null, orderable:false, searchable:false, width:'30px', render:(d,t,r,m) => m.row+m.settings._iDisplayStart+1 },
                { data:'actions', orderable:false, searchable:false, width:'40px',
                  render: data => {
                    if (!data||!data.length) return '';
                    let h = '<div class="dropdown"><button class="btn btn-xs btn-icon btn-text-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button><ul class="dropdown-menu">';
                    data.forEach(a => h += '<li><a class="dropdown-item small att-action" href="javascript:void(0)" data-action="'+a.key+'"><i class="'+a.icon+' me-2"></i>'+a.label+'</a></li>');
                    return h+'</ul></div>';
                  }},
                { data:'lead_id', name:'a.lead_id' },
                { data:'customer_name' },
                { data:'title', name:'a.title' },
                { data:'requested_by' },
                { data:'requested_to' },
                { data:'is_active' },
                { data:'created_at', name:'a.created_at' },
            ],
            order: [[8, 'desc']],
        });
    }
    initDT();
    $('#filterActive').on('change', () => dt.ajax.reload());

    $('#btnCreate').on('click', () => new bootstrap.Modal('#createModal').show());

    $('#createForm').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE + '/create', $(this).serialize(), function(res) {
            if (res.error === 'No') {
                toastr.success(res.message);
                bootstrap.Modal.getInstance('#createModal')?.hide();
                dt.ajax.reload(null, false);
                $(this).trigger('reset');
            } else toastr.error(res.message);
        }.bind(this));
    });

    $(document).on('click', '.att-action', function() {
        const action = $(this).data('action');
        const row = dt.row($(this).closest('tr')).data();
        if (action === 'resolve') {
            if (!confirm('Mark as resolved?')) return;
            $.post(BASE + '/resolve', { id: row._id }, function(res) {
                res.error === 'No' ? (toastr.success(res.message), dt.ajax.reload(null,false)) : toastr.error(res.message);
            });
        } else if (action === 'view_lead') {
            window.open('<?= base_url("hp/salesform/") ?>' + row.lead_id, '_blank');
        }
    });
});
</script>

<?php echo $this->endSection(); ?>
