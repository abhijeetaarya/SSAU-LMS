<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">Search Fields</h5>
        <div class="d-flex gap-2">
            <a href="<?= site_url('master/leads-view/search-field-groups') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
                <i class="fa-solid fa-layer-group me-1"></i> Groups
            </a>
            <a href="<?= site_url('master/leads-view/search-permissions/roles') ?>" class="btn btn-sm btn-outline-dark waves-effect">
                <i class="fa-solid fa-user-shield me-1"></i> Role Permissions
            </a>
            <a href="<?= site_url('master/leads-view/search-permissions/users') ?>" class="btn btn-sm btn-outline-info waves-effect">
                <i class="fa-solid fa-user-pen me-1"></i> User Permissions
            </a>
            <a href="<?= site_url('master/leads-view/search-fields/create') ?>" class="btn btn-sm btn-primary waves-effect">
                <i class="fa-solid fa-plus me-1"></i> Add Field
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2">
            <i class="fa-solid fa-circle-check me-1"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2">
            <i class="fa-solid fa-circle-exclamation me-1"></i><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Field</th>
                            <th>Group</th>
                            <th>Search Column</th>
                            <th>Input</th>
                            <th>Operator</th>
                            <th class="text-center">Common</th>
                            <th class="text-center">Active</th>
                            <th class="text-center" width="90">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($fields)): ?>
                            <?php foreach ($fields as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium"><?= esc($row['field_label']) ?></div>
                                        <small class="text-muted"><?= esc($row['field_key']) ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['group_name'])): ?>
                                            <span class="badge bg-label-primary"><?= esc($row['group_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?= esc($row['search_column']) ?></code></td>
                                    <td><span class="badge bg-label-info"><?= esc($row['input_type']) ?></span></td>
                                    <td><span class="badge bg-label-warning"><?= esc($row['operator_type']) ?></span></td>
                                    <td class="text-center">
                                        <?php if ((int) $row['is_common'] === 1): ?>
                                            <i class="fa-solid fa-circle-check text-primary"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-circle-minus text-muted"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ((int) $row['is_active'] === 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-label-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= site_url('master/leads-view/search-fields/edit/' . $row['id']) ?>"
                                               class="btn btn-sm btn-icon btn-outline-primary waves-effect" title="Edit">
                                                <i class="fa-solid fa-pen-to-square fa-sm"></i>
                                            </a>
                                            <a href="<?= site_url('master/leads-view/search-fields/delete/' . $row['id']) ?>"
                                               class="btn btn-sm btn-icon btn-outline-danger waves-effect" title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this field?')">
                                                <i class="fa-solid fa-trash-can fa-sm"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No fields found. Click "Add Field" to create one.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
