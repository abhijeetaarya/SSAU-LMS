<?php echo $this->extend('template/index');?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-1">Pylon Projects</h5>
                <small class="text-muted">All synced and pushed Pylon projects</small>
            </div>
            <div class="d-flex gap-2">
                <select id="directionFilter" class="form-select form-select-sm" style="width:140px;">
                    <option value="">All Directions</option>
                    <option value="push">Push</option>
                    <option value="pull">Pull</option>
                </select>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#syncProjectModal">
                    <i class="fas fa-sync-alt me-1"></i> Sync Project
                </button>
            </div>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle w-100" id="pylonTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px;">#</th>
                            <th>Pylon ID</th>
                            <th>Project Name</th>
                            <th>Status</th>
                            <th>Direction</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Lead</th>
                            <th>Synced At</th>
                            <th style="width:100px;">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Sync Modal -->
<div class="modal fade" id="syncProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="syncProjectForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Sync Pylon Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Pylon Project ID</label>
                <input type="text" name="project_id" class="form-control" placeholder="Enter project id" required>
                <div class="invalid-feedback d-block" id="syncError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Sync Now</button>
            </div>
        </form>
    </div>
</div>

<script>
$(function () {

    // DataTable init
    var dt = $('#pylonTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "<?= site_url('pylon/list') ?>",
            type: 'POST',
            data: function (d) {
                d.direction = $('#directionFilter').val();
                d['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';
            },
            dataFilter: function (raw) {
                var json = JSON.parse(raw);
                if (json.csrf_token_name && json.csrf_token_value) {
                    $('input[name="' + json.csrf_token_name + '"]').val(json.csrf_token_value);
                }
                return raw;
            }
        },
        columns: [
            { data: 'id', name: 'pp.id', orderable: true, searchable: false,
              render: function (data, type, row, meta) {
                  return meta.row + meta.settings._iDisplayStart + 1;
              }
            },
            { data: 'pylon_project_id', name: 'pp.pylon_project_id' },
            { data: 'project_name', name: 'pp.project_name' },
            { data: 'project_status', name: 'pp.project_status' },
            { data: 'push_direction', name: 'pp.push_direction' },
            { data: 'customer_name', name: 'pp.customer_name' },
            { data: 'customer_email', name: 'pp.customer_email' },
            { data: 'customer_mobile', name: 'pp.customer_mobile' },
            { data: 'lead_id_ref', name: 'l.id', orderable: true },
            { data: 'synced_at', name: 'pp.synced_at' },
            { data: 'actions', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        pageLength: 25,
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: 'Show _MENU_',
            info: '_START_-_END_ of _TOTAL_',
            paginate: {
                previous: '<i class="fas fa-chevron-left"></i>',
                next: '<i class="fas fa-chevron-right"></i>'
            },
            processing: '<div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading...'
        },
        dom: '<"d-flex flex-wrap justify-content-between align-items-center mb-3"lf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-2"ip>'
    });

    // Direction filter
    $('#directionFilter').on('change', function () {
        dt.ajax.reload();
    });

    // Re-sync button (delegated)
    $('#pylonTable').on('click', '.btn-resync', function () {
        var btn = $(this);
        var projectId = btn.data('id');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        appAjax({
            url: "<?= site_url('pylon/sync-project-by-id') ?>/" + encodeURIComponent(projectId),
            onSuccess: function (resp) {
                dt.ajax.reload(null, false);
            },
            onComplete: function () {
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt"></i>');
            }
        });
    });

    // Sync modal form
    $('#syncProjectForm').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $err  = $('#syncError');
        $err.html('');

        appAjax({
            url: "<?= site_url('pylon/sync-project') ?>",
            data: $form.serialize(),
            onSuccess: function (resp) {
                if (resp.status) {
                    var modalEl = document.getElementById('syncProjectModal');
                    var modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    $form[0].reset();
                    dt.ajax.reload();
                } else {
                    $err.html(resp.message || 'Sync failed.');
                }
            },
            onError: function () {
                $err.html('Sync request failed.');
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
