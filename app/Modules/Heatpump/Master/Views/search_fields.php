<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('hp/master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            HP Advance Search Fields
        </h5>
        <a href="<?= base_url('hp/master/search-fields/create') ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Add Field
        </a>
    </div>

    <?php if (session('message')): ?>
    <div class="alert alert-success alert-dismissible fade show small">
        <i class="fas fa-check-circle me-1"></i> <?= esc(session('message')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show small">
        <i class="fas fa-exclamation-circle me-1"></i> <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px">#</th>
                            <th>Field Key</th>
                            <th>Label</th>
                            <th>Search Column</th>
                            <th>Input Type</th>
                            <th>Operator</th>
                            <th>Common</th>
                            <th>Active</th>
                            <th>Group</th>
                            <th style="width:100px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($fields)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">No search fields found.</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($fields as $i => $row): ?>
                        <tr>
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td class="fw-medium"><?= esc($row['field_key']) ?></td>
                            <td><?= esc($row['field_label']) ?></td>
                            <td><code class="small"><?= esc($row['search_column']) ?></code></td>
                            <td><span class="badge bg-label-info"><?= esc($row['input_type']) ?></span></td>
                            <td><span class="badge bg-label-warning"><?= esc($row['operator_type']) ?></span></td>
                            <td>
                                <?php if (!empty($row['is_common'])): ?>
                                    <span class="badge bg-label-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-label-secondary">No</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['is_active'])): ?>
                                    <span class="badge bg-label-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-label-danger">No</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($row['group_name'] ?? '—') ?></td>
                            <td>
                                <a href="<?= base_url('hp/master/search-fields/edit/' . (int)$row['id']) ?>" class="btn btn-xs btn-outline-primary me-1" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= base_url('hp/master/search-fields/delete/' . (int)$row['id']) ?>" class="btn btn-xs btn-outline-danger" title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this search field?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection(); ?>
