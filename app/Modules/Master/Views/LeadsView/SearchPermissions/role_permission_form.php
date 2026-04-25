<?php
$roleName = $role['display_name'] ?? 'N/A';
?>

<style>
.role-permission-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    padding: 14px 18px;
    border: 1px solid #e9ecef;
    border-radius: 14px;
    background: #fff;
    margin-bottom: 18px;
}

.role-permission-left {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.role-permission-title {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 0;
    line-height: 1.2;
}

.role-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 500;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    color: #495057;
}

.role-permission-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.permission-note-box {
    padding: 12px 14px;
    border-radius: 12px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 18px;
}

.permission-group-card {
    border: 1px solid #e9ecef;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 18px;
    background: #fff;
}

.permission-group-head {
    background: #f8f9fa;
    padding: 14px 16px;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.permission-group-title {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.permission-group-table {
    margin-bottom: 0;
}

.permission-group-table th {
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    background: #fff;
}

.permission-badge {
    font-size: 11px;
    padding: 5px 8px;
    border-radius: 999px;
}

.field-title {
    font-weight: 600;
    color: #212529;
    line-height: 1.2;
}

.field-key {
    font-size: 12px;
    color: #6c757d;
    margin-top: 3px;
}
</style>

<form id="rolePermissionForm">
    <?= csrf_field() ?>

    <div class="role-permission-topbar">
        <div class="role-permission-left">
            <h5 class="role-permission-title"><?= esc($roleName) ?></h5>
            <div>
                <span class="role-pill">
                    <strong>Role ID:</strong> <?= (int) $role['id'] ?>
                </span>
            </div>
        </div>

        <div class="role-permission-actions">
            <button type="button"
                    class="btn btn-outline-danger"
                    id="btnResetRolePermissions"
                    data-role-id="<?= (int) $role['id'] ?>">
                Reset Permissions
            </button>

            <button type="button"
                    class="btn btn-success"
                    id="btnSaveRolePermissions"
                    data-role-id="<?= (int) $role['id'] ?>">
                Save Permissions
            </button>
        </div>
    </div>

    <div class="permission-note-box">
        Role permissions define the default access for all users in this role.
        Set each field to <strong>Allow</strong> or <strong>Deny</strong>.
    </div>

    <?php foreach ($groupedFields as $groupName => $fields): ?>
        <?php $groupKey = url_title($groupName, '-', true); ?>

        <div class="permission-group-card role-permission-group" data-group="<?= esc($groupKey) ?>">
            <div class="permission-group-head">
                <div class="permission-group-title">
                    <div class="fw-semibold"><?= esc($groupName) ?></div>
                    <div class="small text-muted"><?= count($fields) ?> field(s)</div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="button"
                            class="btn btn-sm btn-outline-success btn-set-role-group"
                            data-group="<?= esc($groupKey) ?>"
                            data-mode="1">
                        Set All Allow
                    </button>

                    <button type="button"
                            class="btn btn-sm btn-outline-danger btn-set-role-group"
                            data-group="<?= esc($groupKey) ?>"
                            data-mode="0">
                        Set All Deny
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle permission-group-table">
                    <thead>
                        <tr>
                            <th style="min-width:240px;">Field</th>
                            <th style="min-width:180px;">Current Permission</th>
                            <th style="min-width:220px;">Set Permission</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fields as $field): ?>
                            <?php $canView = (int) ($field['can_view'] ?? 0); ?>
                            <tr>
                                <td>
                                    <div class="field-title"><?= esc($field['field_label']) ?></div>
                                    <div class="field-key"><?= esc($field['field_key']) ?></div>
                                </td>

                                <td>
                                    <?php if ($canView === 1): ?>
                                        <span class="badge bg-success permission-badge">Allowed</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary permission-badge">Denied</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <select name="permission[<?= (int) $field['id'] ?>]" class="form-select role-permission-select">
                                        <option value="1" <?= $canView === 1 ? 'selected' : '' ?>>Allow</option>
                                        <option value="0" <?= $canView === 0 ? 'selected' : '' ?>>Deny</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
</form>