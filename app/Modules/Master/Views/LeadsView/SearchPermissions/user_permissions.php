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
#userPermissionContainer { display: contents; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">
            <i class="fa-solid fa-user-pen me-2 text-info"></i>User Search Field Permissions
        </h5>
        <a href="<?= site_url('master/leads-view/search-fields') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Fields
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-medium mb-1">Select User</label>
                    <select id="permissionUserId" class="form-select">
                        <option value="">-- Search and select user --</option>
                        <?php foreach ($users as $user): ?>
                            <?php
                            $userName = trim(($user['alias_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                            $roleId   = (int) ($user['group_id'] ?? 0);
                            ?>
                            <option value="<?= (int) $user['id'] ?>" data-role-id="<?= $roleId ?>">
                                <?= esc($userName) ?><?= !empty($user['email']) ? ' - ' . esc($user['email']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-medium mb-1">Filter by Role</label>
                    <select id="filterRoleId" class="form-select">
                        <option value="">All Roles</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id'] ?>"><?= esc($role['display_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="button" id="btnLoadUserPermissions" class="btn btn-primary waves-effect">
                        <i class="fa-solid fa-arrow-rotate-right me-1"></i> Load Permissions
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div id="userPermissionContainer" class="text-center text-muted py-5">
                <i class="fa-solid fa-user-lock fa-2x mb-3 d-block text-muted opacity-50"></i>
                Select a user to manage permission overrides.
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(function () {
    const $userSelect = $('#permissionUserId');
    const $roleFilter = $('#filterRoleId');
    const $container  = $('#userPermissionContainer');

    $userSelect.select2({
        width: '100%',
        placeholder: 'Search and select user'
    });

    $roleFilter.on('change', function () {
        const selectedRoleId = $(this).val();

        $('#permissionUserId option').each(function () {
            const roleId = $(this).data('role-id');
            if (!$(this).val()) return;

            if (!selectedRoleId || String(roleId) === String(selectedRoleId)) {
                $(this).prop('disabled', false);
            } else {
                $(this).prop('disabled', true);
            }
        });

        $userSelect.val('').trigger('change.select2');
    });

    $('#btnLoadUserPermissions').on('click', function () {
        const userId = $userSelect.val();
        if (!userId) { alert('Please select a user.'); return; }
        loadUserPermissionForm(userId);
    });

    $userSelect.on('change', function () {
        const userId = $(this).val();
        if (userId) loadUserPermissionForm(userId);
    });

    function loadUserPermissionForm(userId) {
        $container.html('<div class="text-center py-5 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Loading permissions...</div>');

        $.ajax({
            url: "<?= site_url('master/leads-view/search-permissions/users') ?>/" + userId,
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

    $(document).on('click', '#btnSaveUserOverrides', function () {
        const userId = $(this).data('user-id');
        const $form = $('#userPermissionOverrideForm');

        $.ajax({
            url: "<?= site_url('master/leads-view/search-permissions/users') ?>/" + userId + "/save",
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            success: function (res) {
                alert(res.message || 'Saved');
                if (res.status) loadUserPermissionForm(userId);
            },
            error: function () { alert('Unable to save permissions.'); }
        });
    });

    $(document).on('click', '#btnResetUserOverrides', function () {
        const userId = $(this).data('user-id');
        if (!confirm('Are you sure you want to reset all user-specific overrides?')) return;

        $.ajax({
            url: "<?= site_url('master/leads-view/search-permissions/users') ?>/" + userId + "/reset",
            type: 'POST',
            dataType: 'json',
            success: function (res) {
                alert(res.message || 'Reset done');
                if (res.status) loadUserPermissionForm(userId);
            },
            error: function () { alert('Unable to reset permissions.'); }
        });
    });

    $(document).on('click', '.btn-set-group', function () {
        const mode = $(this).data('mode');
        const group = $(this).data('group');
        $('.permission-group[data-group="' + group + '"] select.override-select').each(function () {
            $(this).val(mode);
        });
    });
});
</script>

<?= $this->endSection() ?>
