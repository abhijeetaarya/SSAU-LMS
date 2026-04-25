<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<?php $isEdit = ! empty($group); ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">
            <i class="fa-solid fa-<?= $isEdit ? 'pen-to-square' : 'plus' ?> me-2 text-primary"></i>
            <?= $isEdit ? 'Edit Group' : 'Create Group' ?>
        </h5>
        <a href="<?= site_url('master/leads-view/search-field-groups') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Groups
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="post" action="<?= esc($action) ?>">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Group Name <span class="text-danger">*</span></label>
                        <input type="text" name="group_name" class="form-control <?= (!empty($validation) && $validation->hasError('group_name')) ? 'is-invalid' : '' ?>"
                               value="<?= old('group_name', $group['group_name'] ?? '') ?>" placeholder="e.g. Contact Details">
                        <?php if (! empty($validation) && $validation->hasError('group_name')): ?>
                            <div class="invalid-feedback"><?= $validation->getError('group_name') ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-medium">Group Key <span class="text-danger">*</span></label>
                        <input type="text" name="group_key" class="form-control <?= (!empty($validation) && $validation->hasError('group_key')) ? 'is-invalid' : '' ?>"
                               value="<?= old('group_key', $group['group_key'] ?? '') ?>" placeholder="e.g. contact_details">
                        <?php if (! empty($validation) && $validation->hasError('group_key')): ?>
                            <div class="invalid-feedback"><?= $validation->getError('group_key') ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-medium">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control"
                               value="<?= old('sort_order', $group['sort_order'] ?? 0) ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-medium">Status</label>
                        <select name="is_active" class="form-select">
                            <option value="1" <?= old('is_active', (string) ($group['is_active'] ?? '1')) === '1' ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= old('is_active', (string) ($group['is_active'] ?? '1')) === '0' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary waves-effect">
                        <i class="fa-solid fa-check me-1"></i> <?= $isEdit ? 'Update Group' : 'Create Group' ?>
                    </button>
                    <a href="<?= site_url('master/leads-view/search-field-groups') ?>" class="btn btn-outline-secondary waves-effect">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
