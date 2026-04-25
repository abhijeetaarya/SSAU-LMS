<div class="row">
    <div class="col-md-12">
        <?= form_open('consent-master/consent_form_post', 'id="offcanvas_form"') ?>
        <input type="hidden" name="action" value="<?= esc($action) ?>">
        <input type="hidden" name="id" value="<?= esc($id) ?>">

        <div class="card mb-3">
            <div class="card-header py-2 bg-light">
                <h6 class="mb-0"><i class="fas fa-info-circle me-2 text-muted"></i>Form Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Title <span class="text-danger">*</span></label>
                        <input class="form-control form-control-sm" name="title" value="<?= !empty($form) ? esc($form['title']) : '' ?>" placeholder="Consent form title">
                        <div class="invalid-feedback d-block" data-field="title"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Key</label>
                        <input class="form-control form-control-sm" name="key" value="<?= !empty($form) ? esc($form['key']) : '' ?>" placeholder="Auto-generated from title">
                        <div class="invalid-feedback d-block" data-field="key"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Effective From</label>
                        <input class="form-control form-control-sm" type="date" name="effective_from" value="<?= !empty($form) ? date_display($form['effective_from']) : '' ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Effective To</label>
                        <input class="form-control form-control-sm" type="date" name="effective_to" value="<?= !empty($form) ? date_display($form['effective_to']) : '' ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header py-2 bg-light">
                <h6 class="mb-0"><i class="fas fa-list-check me-2 text-muted"></i>Consent Fields</h6>
            </div>
            <div class="card-body">
                <?php if (empty($allFields)): ?>
                <div class="text-center py-3 text-muted">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    No fields found under <strong>custom_modules.module_key = consent</strong>.
                </div>
                <?php else: ?>
                <div class="row g-2">
                    <?php foreach ($allFields as $f): ?>
                    <div class="col-md-4">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox"
                                   name="field_ids[]" value="<?= (int) $f['id'] ?>"
                                   <?= in_array((int) $f['id'], $mappedIds, true) ? 'checked' : '' ?>>
                            <span class="form-check-label" style="font-size:.85rem;">
                                <?= esc($f['label'] ?? ($f['name'] ?? ('Field #' . (int) $f['id']))) ?>
                                <small class="text-muted">(<?= esc($f['field_key'] ?? ('id:' . (int) $f['id'])) ?>)</small>
                            </span>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?= form_close() ?>
    </div>
</div>
