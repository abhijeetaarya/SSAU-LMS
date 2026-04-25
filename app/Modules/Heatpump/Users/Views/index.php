<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-users text-danger me-2"></i>HP Installers</h5>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary" id="btnAddUser"><i class="fas fa-plus me-1"></i> Add Installer</button>
            <button class="btn btn-sm btn-outline-secondary" id="btnManageCompanies"><i class="fas fa-building me-1"></i> Companies</button>
        </div>
    </div>

    <!-- Type filter -->
    <div class="d-flex gap-2 mb-3">
        <select id="filterType" class="form-select form-select-sm" style="width:150px">
            <option value="">All Types</option>
            <option value="plumber">Plumber</option>
            <option value="electrician">Electrician</option>
            <option value="post_installer">Post Installer</option>
        </select>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table id="hpUsersTable" class="table table-sm table-hover w-100">
                <thead>
                    <tr><th>#</th><th></th><th>Name</th><th>Type</th><th>Company</th><th>Email</th><th>Contact</th><th>Status</th></tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- User Form Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold" id="userModalTitle">Add Installer</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="userForm" autocomplete="off">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="userId" value="0">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="userName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type <span class="text-danger">*</span></label>
                            <select name="user_type" id="userType" class="form-select form-select-sm" required>
                                <option value="">Select</option>
                                <option value="plumber">Plumber</option>
                                <option value="electrician">Electrician</option>
                                <option value="post_installer">Post Installer</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="userEmail" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact No <span class="text-danger">*</span></label>
                            <input type="text" name="contact_no" id="userContact" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Company</label>
                            <select name="company_id" id="userCompany" class="form-select form-select-sm">
                                <option value="">None</option>
                                <?php foreach ($companies as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= esc($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" id="userAddress" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
    const BASE = '<?= site_url("hp/users") ?>';
    let usersDT;

    function initDT() {
        if (usersDT) usersDT.destroy();
        usersDT = AppDataTable.init('#hpUsersTable', {
            processing: true, serverSide: true, scrollX: true,
            ajax: { url: BASE + '/datatable', type: 'POST',
                data: d => { d.user_type = $('#filterType').val(); }
            },
            columns: [
                { data: null, orderable: false, searchable: false, width: '30px',
                  render: (d,t,r,m) => m.row + m.settings._iDisplayStart + 1 },
                { data: 'actions', orderable: false, searchable: false, width: '40px',
                  render: function(data) {
                    if (!data || !data.length) return '';
                    let h = '<div class="dropdown"><button class="btn btn-xs btn-icon btn-text-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button><ul class="dropdown-menu">';
                    data.forEach(a => h += '<li><a class="dropdown-item small usr-action" href="javascript:void(0)" data-action="'+a.key+'"><i class="'+a.icon+' me-2"></i>'+a.label+'</a></li>');
                    return h + '</ul></div>';
                  }},
                { data: 'name', name: 'u.name' },
                { data: 'user_type', name: 'u.user_type' },
                { data: 'company_name', name: 'company_name', defaultContent: '-' },
                { data: 'email', name: 'u.email', defaultContent: '-' },
                { data: 'contact_no', name: 'u.contact_no', defaultContent: '-' },
                { data: 'status', name: 'u.status' },
            ],
            order: [[2, 'asc']],
        });
    }

    initDT();
    $('#filterType').on('change', () => usersDT.ajax.reload());

    // Add user
    $('#btnAddUser').on('click', function() {
        $('#userModalTitle').text('Add Installer');
        $('#userForm')[0].reset();
        $('#userId').val(0);
        new bootstrap.Modal('#userModal').show();
    });

    // Row actions
    $(document).on('click', '.usr-action', function() {
        const action = $(this).data('action');
        const row = $(this).closest('tr');
        const data = usersDT.row(row).data();
        const id = data._id;

        switch(action) {
            case 'edit':
                $('#userModalTitle').text('Edit Installer');
                $('#userId').val(id);
                $('#userName').val(data.name?.replace(/<[^>]*>/g,'').trim());
                $('#userType').val(data.user_type);
                $('#userEmail').val(data.email);
                $('#userContact').val(data.contact_no);
                $('#userCompany').val(data.company_id || '');
                $('#userAddress').val(data.address || '');
                new bootstrap.Modal('#userModal').show();
                break;
            case 'generate_url':
                if (!confirm('Generate new job schedule URL?')) return;
                $.post(BASE+'/generate-url', {id:id}, function(res) {
                    if (res.error==='No') { toastr.success('URL: '+res.url); usersDT.ajax.reload(null,false); }
                    else toastr.error(res.message);
                });
                break;
            case 'send_email':
                if (!confirm('Send job schedule email?')) return;
                $.post(BASE+'/send-schedule-email', {id:id}, function(res) {
                    res.error==='No' ? toastr.success(res.message) : toastr.error(res.message);
                });
                break;
            case 'toggle':
                if (!confirm('Change status?')) return;
                $.post(BASE+'/toggle-status', {id:id}, function(res) {
                    res.error==='No' ? (toastr.success(res.message), usersDT.ajax.reload(null,false)) : toastr.error(res.message);
                });
                break;
        }
    });

    // Save user
    $('#userForm').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE+'/save', $(this).serialize(), function(res) {
            if (res.error==='No') {
                toastr.success(res.message);
                bootstrap.Modal.getInstance('#userModal')?.hide();
                usersDT.ajax.reload(null,false);
            } else {
                toastr.error(Object.values(res.errors||{}).join('<br>') || res.message);
            }
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
