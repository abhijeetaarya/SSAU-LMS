<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<?php $isEdit = ! empty($field); ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">
            <i class="fa-solid fa-<?= $isEdit ? 'pen-to-square' : 'plus' ?> me-2 text-primary"></i>
            <?= $isEdit ? 'Edit Search Field' : 'Create Search Field' ?>
        </h5>
        <a href="<?= site_url('master/leads-view/search-fields') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Fields
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="post" action="<?= esc($action) ?>">
                <?= csrf_field() ?>

                <!-- Basic Info -->
                <h6 class="text-muted text-uppercase small fw-bold mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i> Basic Information
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Group</label>
                        <select name="group_id" class="form-select">
                            <option value="">-- Select Group --</option>
                            <?php foreach ($groups as $groupRow): ?>
                                <option value="<?= (int) $groupRow['id'] ?>"
                                    <?= old('group_id', $field['group_id'] ?? '') == $groupRow['id'] ? 'selected' : '' ?>>
                                    <?= esc($groupRow['group_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Field Key <span class="text-danger">*</span></label>
                        <input type="text" name="field_key" class="form-control <?= (!empty($validation) && $validation->hasError('field_key')) ? 'is-invalid' : '' ?>"
                               value="<?= old('field_key', $field['field_key'] ?? '') ?>" placeholder="e.g. first_name">
                        <?php if (! empty($validation) && $validation->hasError('field_key')): ?>
                            <div class="invalid-feedback"><?= $validation->getError('field_key') ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Field Label <span class="text-danger">*</span></label>
                        <input type="text" name="field_label" class="form-control <?= (!empty($validation) && $validation->hasError('field_label')) ? 'is-invalid' : '' ?>"
                               value="<?= old('field_label', $field['field_label'] ?? '') ?>" placeholder="e.g. First Name">
                        <?php if (! empty($validation) && $validation->hasError('field_label')): ?>
                            <div class="invalid-feedback"><?= $validation->getError('field_label') ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Search Config -->
                <h6 class="text-muted text-uppercase small fw-bold mb-3">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Search Configuration
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Search Column <span class="text-danger">*</span></label>
                        <input type="text" name="search_column" class="form-control <?= (!empty($validation) && $validation->hasError('search_column')) ? 'is-invalid' : '' ?>"
                               placeholder="e.g. l.first_name"
                               value="<?= old('search_column', $field['search_column'] ?? '') ?>">
                        <?php if (! empty($validation) && $validation->hasError('search_column')): ?>
                            <div class="invalid-feedback"><?= $validation->getError('search_column') ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Input Type <span class="text-danger">*</span></label>
                        <select name="input_type" class="form-select">
                            <?php
                            $inputTypes = ['text', 'number', 'date', 'select', 'multiselect'];
                            $selectedInputType = old('input_type', $field['input_type'] ?? 'text');
                            ?>
                            <?php foreach ($inputTypes as $type): ?>
                                <option value="<?= esc($type) ?>" <?= $selectedInputType === $type ? 'selected' : '' ?>>
                                    <?= ucfirst($type) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Operator Type <span class="text-danger">*</span></label>
                        <select name="operator_type" class="form-select">
                            <?php
                            $operatorTypes = ['text', 'exact', 'number', 'date', 'in'];
                            $selectedOperatorType = old('operator_type', $field['operator_type'] ?? 'text');
                            ?>
                            <?php foreach ($operatorTypes as $type): ?>
                                <option value="<?= esc($type) ?>" <?= $selectedOperatorType === $type ? 'selected' : '' ?>>
                                    <?= ucfirst($type) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Placeholder</label>
                        <input type="text" name="placeholder" class="form-control"
                               value="<?= old('placeholder', $field['placeholder'] ?? '') ?>" placeholder="e.g. Enter name...">
                    </div>
                </div>

                <!-- Options Source -->
                <h6 class="text-muted text-uppercase small fw-bold mb-3">
                    <i class="fa-solid fa-list-check me-1"></i> Option Source
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Source Type <span class="text-danger">*</span></label>
                        <?php $optionSourceType = old('option_source_type', $field['option_source_type'] ?? 'none'); ?>
                        <select name="option_source_type" class="form-select">
                            <option value="none" <?= $optionSourceType === 'none' ? 'selected' : '' ?>>None</option>
                            <option value="static" <?= $optionSourceType === 'static' ? 'selected' : '' ?>>Static</option>
                            <option value="table" <?= $optionSourceType === 'table' ? 'selected' : '' ?>>Table</option>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-medium">Source Value</label>
                        <textarea name="option_source_value" class="form-control" rows="3"
                                  placeholder='Static: NSW,QLD,VIC  |  Table: {"table":"vendors","key":"id","label":"name"}'><?= old('option_source_value', $field['option_source_value'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Join Config -->
                <h6 class="text-muted text-uppercase small fw-bold mb-3">
                    <i class="fa-solid fa-link me-1"></i> Join Configuration
                    <small class="fw-normal text-muted ms-1">(optional)</small>
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Join Table</label>
                        <input type="text" name="join_table" class="form-control"
                               placeholder="e.g. vendors"
                               value="<?= old('join_table', $field['join_table'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Join Alias</label>
                        <input type="text" name="join_alias" class="form-control"
                               placeholder="e.g. v"
                               value="<?= old('join_alias', $field['join_alias'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Join Condition</label>
                        <input type="text" name="join_condition" class="form-control"
                               placeholder="e.g. v.id = l.vendor_id"
                               value="<?= old('join_condition', $field['join_condition'] ?? '') ?>">
                    </div>
                </div>

                <!-- Settings -->
                <h6 class="text-muted text-uppercase small fw-bold mb-3">
                    <i class="fa-solid fa-gear me-1"></i> Settings
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control"
                               value="<?= old('sort_order', $field['sort_order'] ?? 0) ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-medium">Is Common</label>
                        <select name="is_common" class="form-select">
                            <option value="1" <?= old('is_common', (string) ($field['is_common'] ?? '0')) === '1' ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= old('is_common', (string) ($field['is_common'] ?? '0')) === '0' ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-medium">Is Active</label>
                        <select name="is_active" class="form-select">
                            <option value="1" <?= old('is_active', (string) ($field['is_active'] ?? '1')) === '1' ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= old('is_active', (string) ($field['is_active'] ?? '1')) === '0' ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary waves-effect">
                        <i class="fa-solid fa-check me-1"></i> <?= $isEdit ? 'Update Field' : 'Create Field' ?>
                    </button>
                    <a href="<?= site_url('master/leads-view/search-fields') ?>" class="btn btn-outline-secondary waves-effect">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
