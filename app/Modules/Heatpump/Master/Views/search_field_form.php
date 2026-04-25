<?php
echo $this->extend('template/index');
echo $this->section('content');
$isEdit = !empty($field);
$v      = $validation ?? null;
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('hp/master/search-fields') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <?= $isEdit ? 'Edit Search Field' : 'Add Search Field' ?>
        </h5>
    </div>

    <?php if ($v && $v->getErrors()): ?>
    <div class="alert alert-danger alert-dismissible fade show small">
        <ul class="mb-0">
            <?php foreach ($v->getErrors() as $err): ?>
            <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form action="<?= esc($action) ?>" method="post" autocomplete="off">
                <?= csrf_field() ?>
                <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= (int)$field['id'] ?>">
                <?php endif; ?>

                <!-- Row 1: Group, Field Key, Field Label -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Group</label>
                        <select name="group_id" class="form-select form-select-sm">
                            <option value="">— Select Group —</option>
                            <?php foreach ($groups as $g): ?>
                            <option value="<?= (int)$g['id'] ?>" <?= ((int)($field['group_id'] ?? 0) === (int)$g['id']) ? 'selected' : '' ?>>
                                <?= esc($g['group_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Group this field belongs to</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Field Key <span class="text-danger">*</span></label>
                        <input type="text" name="field_key" class="form-control form-control-sm" value="<?= esc($field['field_key'] ?? '') ?>" required>
                        <small class="text-muted">Unique key, e.g. lead_status</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Field Label <span class="text-danger">*</span></label>
                        <input type="text" name="field_label" class="form-control form-control-sm" value="<?= esc($field['field_label'] ?? '') ?>" required>
                        <small class="text-muted">Display label in search form</small>
                    </div>
                </div>

                <!-- Row 2: Search Column, Input Type, Operator Type -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Search Column <span class="text-danger">*</span></label>
                        <input type="text" name="search_column" class="form-control form-control-sm" value="<?= esc($field['search_column'] ?? '') ?>" required>
                        <small class="text-muted">DB column, e.g. l.status</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Input Type <span class="text-danger">*</span></label>
                        <select name="input_type" class="form-select form-select-sm" required>
                            <option value="">— Select —</option>
                            <?php foreach (['text','number','date','select','multiselect'] as $t): ?>
                            <option value="<?= $t ?>" <?= (($field['input_type'] ?? '') === $t) ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">HTML input type for this field</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Operator Type <span class="text-danger">*</span></label>
                        <select name="operator_type" class="form-select form-select-sm" required>
                            <option value="">— Select —</option>
                            <?php foreach (['text','exact','number','date','in'] as $o): ?>
                            <option value="<?= $o ?>" <?= (($field['operator_type'] ?? '') === $o) ? 'selected' : '' ?>><?= ucfirst($o) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">How the value is compared</small>
                    </div>
                </div>

                <!-- Row 3: Option Source Type, Option Source Value -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Option Source Type</label>
                        <select name="option_source_type" class="form-select form-select-sm">
                            <option value="none" <?= (($field['option_source_type'] ?? 'none') === 'none') ? 'selected' : '' ?>>None</option>
                            <option value="static" <?= (($field['option_source_type'] ?? '') === 'static') ? 'selected' : '' ?>>Static</option>
                            <option value="table" <?= (($field['option_source_type'] ?? '') === 'table') ? 'selected' : '' ?>>Table</option>
                        </select>
                        <small class="text-muted">How select options are loaded</small>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-medium">Option Source Value</label>
                        <textarea name="option_source_value" class="form-control form-control-sm" rows="3"><?= esc($field['option_source_value'] ?? '') ?></textarea>
                        <small class="text-muted">JSON for static, or table config for table source</small>
                    </div>
                </div>

                <!-- Row 4: Join Table, Join Alias, Join Condition -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Join Table</label>
                        <input type="text" name="join_table" class="form-control form-control-sm" value="<?= esc($field['join_table'] ?? '') ?>">
                        <small class="text-muted">Table to JOIN, if needed</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Join Alias</label>
                        <input type="text" name="join_alias" class="form-control form-control-sm" value="<?= esc($field['join_alias'] ?? '') ?>">
                        <small class="text-muted">Alias for the joined table</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Join Condition</label>
                        <input type="text" name="join_condition" class="form-control form-control-sm" value="<?= esc($field['join_condition'] ?? '') ?>">
                        <small class="text-muted">e.g. j.id = l.status_id</small>
                    </div>
                </div>

                <!-- Row 5: Placeholder, Sort Order, Checkboxes -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Placeholder</label>
                        <input type="text" name="placeholder" class="form-control form-control-sm" value="<?= esc($field['placeholder'] ?? '') ?>">
                        <small class="text-muted">Placeholder text for the input</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-medium">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= esc($field['sort_order'] ?? '0') ?>" min="0">
                        <small class="text-muted">Display order</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium d-block">&nbsp;</label>
                        <div class="form-check">
                            <input type="hidden" name="is_common" value="0">
                            <input type="checkbox" name="is_common" value="1" class="form-check-input" id="chkCommon"
                                   <?= !empty($field['is_common']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="chkCommon">Common Field</label>
                        </div>
                        <small class="text-muted">Show in quick search</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium d-block">&nbsp;</label>
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="chkActive"
                                   <?= ($isEdit ? !empty($field['is_active']) : true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="chkActive">Active</label>
                        </div>
                        <small class="text-muted">Enable this search field</small>
                    </div>
                </div>

                <hr>
                <div class="text-end">
                    <a href="<?= base_url('hp/master/search-fields') ?>" class="btn btn-sm btn-outline-secondary me-1">Cancel</a>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save Field</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php echo $this->endSection(); ?>
