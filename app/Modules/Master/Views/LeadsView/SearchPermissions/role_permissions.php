<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.select2-container .select2-selection--single {
    height: 38px !important;
    padding-top: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 38px !important;
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">
            <i class="fa-solid fa-user-shield me-2 text-primary"></i>Role Search Field Permissions
        </h5>
        <a href="<?= site_url('master/leads-view/search-fields') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Fields
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-medium mb-1">Select Role</label>
                    <select id="permissionRoleId" class="form-select">
                        <option value="">-- Search and select role --</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id'] ?>">
                                <?= esc($role['display_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="button" id="btnLoadRolePermissions" class="btn btn-primary waves-effect">
                        <i class="fa-solid fa-arrow-rotate-right me-1"></i> Load Permissions
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div id="rolePermissionContainer" class="text-center text-muted py-5">
                <i class="fa-solid fa-shield-halved fa-2x mb-3 d-block text-muted opacity-50"></i>
                Select a role to manage permissions.
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(function () {
    const $roleSelect = $('#permissionRoleId');
    const $container  = $('#rolePermissionContainer');

    $roleSelect.select2({
        width: '100%',
        placeholder: 'Search and select role'
    });

    $('#btnLoadRolePermissions').on('click', function () {
        const roleId = $roleSelect.val();
        if (!roleId) { alert('Please select a role.'); return; }
        loadRolePermissionForm(roleId);
    });

    $roleSelect.on('change', function () {
        const roleId = $(this).val();
        if (roleId) loadRolePermissionForm(roleId);
    });

    function loadRolePermissionForm(roleId) {
        $container.html('<div class="text-center py-5 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Loading permissions...</div>');

        $.ajax({
            url: "<?= site_url('master/leads-view/search-permissions/roles') ?>/" + roleId,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.status) {
                    $container.html(res.html);
                } else {
                    $container.html('<div class="text-danger text-center py-5"><i class="fa-solid fa-circle-exclamation me-1"></i>' + (res.message || 'Unable to load permissions.') + '</div>');
                }
            },
            error: function () {
                $container.html('<div class="text-danger text-center py-5"><i class="fa-solid fa-circle-exclamation me-1"></i>Something went wrong while loading permissions.</div>');
            }
        });
    }

    $(document).on('click', '#btnSaveRolePermissions', function () {
        const roleId = $(this).data('role-id');
        const $form = $('#rolePermissionForm');

        $.ajax({
            url: "<?= site_url('master/leads-view/search-permissions/roles') ?>/" + roleId + "/save",
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            success: function (res) {
                alert(res.message || 'Saved');
                if (res.status) loadRolePermissionForm(roleId);
            },
            error: function () { alert('Unable to save permissions.'); }
        });
    });

    $(document).on('click', '#btnResetRolePermissions', function () {
        const roleId = $(this).data('role-id');
        if (!confirm('Are you sure you want to reset all permissions for this role?')) return;

        $.ajax({
            url: "<?= site_url('master/leads-view/search-permissions/roles') ?>/" + roleId + "/reset",
            type: 'POST',
            dataType: 'json',
            success: function (res) {
                alert(res.message || 'Reset done');
                if (res.status) loadRolePermissionForm(roleId);
            },
            error: function () { alert('Unable to reset permissions.'); }
        });
    });

    $(document).on('click', '.btn-set-role-group', function () {
        const mode = $(this).data('mode');
        const group = $(this).data('group');
        $('.role-permission-group[data-group="' + group + '"] select.role-permission-select').val(mode);
    });
});
</script>

<?= $this->endSection() ?>
