<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">Search Field Groups</h5>
        <div class="d-flex gap-2">
            <a href="<?= site_url('master/leads-view/search-fields') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Fields
            </a>
            <a href="<?= site_url('master/leads-view/search-field-groups/create') ?>" class="btn btn-sm btn-primary waves-effect">
                <i class="fa-solid fa-plus me-1"></i> Add Group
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
                            <th>Group</th>
                            <th>Key</th>
                            <th class="text-center" width="80">Sort</th>
                            <th class="text-center" width="80">Status</th>
                            <th class="text-center" width="90">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! empty($groups)): ?>
                            <?php foreach ($groups as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium"><?= esc($row['group_name']) ?></div>
                                    </td>
                                    <td><code><?= esc($row['group_key']) ?></code></td>
                                    <td class="text-center"><?= (int) $row['sort_order'] ?></td>
                                    <td class="text-center">
                                        <?php if ((int) $row['is_active'] === 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-label-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= site_url('master/leads-view/search-field-groups/edit/' . $row['id']) ?>"
                                               class="btn btn-sm btn-icon btn-outline-primary waves-effect" title="Edit">
                                                <i class="fa-solid fa-pen-to-square fa-sm"></i>
                                            </a>
                                            <a href="<?= site_url('master/leads-view/search-field-groups/delete/' . $row['id']) ?>"
                                               class="btn btn-sm btn-icon btn-outline-danger waves-effect" title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this group?')">
                                                <i class="fa-solid fa-trash-can fa-sm"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No groups found. Click "Add Group" to create one.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
