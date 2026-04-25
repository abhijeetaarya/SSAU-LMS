<?php
$userName = trim(($user['alias_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$roleName = $role['name'] ?? 'N/A';
?>

<style>
.user-permission-topbar {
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

.user-permission-left {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 260px;
}

.user-permission-title {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 0;
    line-height: 1.2;
}

.user-permission-sub {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.user-pill {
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

.user-permission-actions {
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

.permission-group-body {
    padding: 0;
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

.permission-group-table td {
    vertical-align: middle;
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

.override-help {
    font-size: 12px;
    margin-top: 6px;
}

@media (max-width: 768px) {
    .user-permission-topbar {
        align-items: flex-start;
    }

    .user-permission-actions {
        width: 100%;
    }

    .user-permission-actions .btn {
        flex: 1 1 auto;
    }
}
</style>

<form id="userPermissionOverrideForm">
    <?= csrf_field() ?>

    <div class="user-permission-topbar">
        <div class="user-permission-left">
            <h5 class="user-permission-title"><?= esc($userName) ?></h5>

            <div class="user-permission-sub">
                <span class="user-pill">
                    <strong>Role:</strong> <?= esc($roleName) ?>
                </span>

                <?php if (!empty($user['email'])): ?>
                    <span class="user-pill">
                        <strong>Email:</strong> <?= esc($user['email']) ?>
                    </span>
                <?php endif; ?>

                <span class="user-pill">
                    <strong>User ID:</strong> <?= (int) $user['id'] ?>
                </span>
            </div>
        </div>

        <div class="user-permission-actions">
            <button type="button"
                    class="btn btn-outline-danger"
                    id="btnResetUserOverrides"
                    data-user-id="<?= (int) $user['id'] ?>">
                Reset Overrides
            </button>

            <button type="button"
                    class="btn btn-success"
                    id="btnSaveUserOverrides"
                    data-user-id="<?= (int) $user['id'] ?>">
                Save Permissions
            </button>
        </div>
    </div>

    <div class="permission-note-box">
        Role permission works as the default access. User override can be set to
        <strong>Inherit</strong>, <strong>Allow</strong>, or <strong>Deny</strong>.
    </div>

    <?php foreach ($groupedFields as $groupName => $fields): ?>
        <?php $groupKey = url_title($groupName, '-', true); ?>

        <div class="permission-group-card permission-group" data-group="<?= esc($groupKey) ?>">
            <div class="permission-group-head">
                <div class="permission-group-title">
                    <div class="fw-semibold"><?= esc($groupName) ?></div>
                    <div class="small text-muted"><?= count($fields) ?> field(s)</div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-set-group"
                            data-group="<?= esc($groupKey) ?>"
                            data-mode="inherit">
                        Set All Inherit
                    </button>

                    <button type="button"
                            class="btn btn-sm btn-outline-success btn-set-group"
                            data-group="<?= esc($groupKey) ?>"
                            data-mode="allow">
                        Set All Allow
                    </button>

                    <button type="button"
                            class="btn btn-sm btn-outline-danger btn-set-group"
                            data-group="<?= esc($groupKey) ?>"
                            data-mode="deny">
                        Set All Deny
                    </button>
                </div>
            </div>

            <div class="permission-group-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle permission-group-table">
                        <thead>
                            <tr>
                                <th style="min-width:220px;">Field</th>
                                <th style="min-width:150px;">Role Permission</th>
                                <th style="min-width:160px;">Effective Access</th>
                                <th style="min-width:220px;">User Override</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fields as $field): ?>
                                <?php
                                $roleAllowed    = (int) ($field['role_allowed'] ?? 0);
                                $effective      = (int) ($field['effective_allowed'] ?? 0);
                                $overrideExists = (int) ($field['user_override_exists'] ?? 0) === 1;
                                $overrideValue  = $field['user_override_value'];

                                $selected = 'inherit';
                                if ($overrideExists) {
                                    $selected = ((int) $overrideValue === 1) ? 'allow' : 'deny';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <div class="field-title"><?= esc($field['field_label']) ?></div>
                                        <div class="field-key"><?= esc($field['field_key']) ?></div>
                                    </td>

                                    <td>
                                        <?php if ($roleAllowed === 1): ?>
                                            <span class="badge bg-success permission-badge">Allowed by Role</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary permission-badge">Denied by Role</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($effective === 1): ?>
                                            <span class="badge bg-primary permission-badge">Currently Allowed</span>
                                        <?php else: ?>
                                            <span class="badge bg-dark permission-badge">Currently Denied</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <select name="override[<?= (int) $field['id'] ?>]" class="form-select override-select">
                                            <option value="inherit" <?= $selected === 'inherit' ? 'selected' : '' ?>>Inherit Role</option>
                                            <option value="allow" <?= $selected === 'allow' ? 'selected' : '' ?>>Allow</option>
                                            <option value="deny" <?= $selected === 'deny' ? 'selected' : '' ?>>Deny</option>
                                        </select>

                                        <?php if ($overrideExists): ?>
                                            <div class="override-help text-warning">Custom override applied</div>
                                        <?php else: ?>
                                            <div class="override-help text-muted">Using role default</div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</form>