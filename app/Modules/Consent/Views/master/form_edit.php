<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('consent-master/forms') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-pencil-alt text-primary me-1"></i> Edit Consent Form
        </h5>
    </div>

    <form method="post" action="<?= site_url('consent-master/forms/' . $form['id'] . '/update') ?>">
        <?= csrf_field() ?>

        <div class="card mb-3">
            <div class="card-header py-2 bg-light">
                <h6 class="mb-0"><i class="fas fa-info-circle me-2 text-muted"></i>Form Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Title <span class="text-danger">*</span></label>
                        <input class="form-control form-control-sm" name="title" value="<?= esc($form['title']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Effective From</label>
                        <input class="form-control form-control-sm" type="date" name="effective_from" value="<?= esc($form['effective_from']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Effective To</label>
                        <input class="form-control form-control-sm" type="date" name="effective_to" value="<?= esc($form['effective_to']) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header py-2 bg-light">
                <h6 class="mb-0"><i class="fas fa-list-check me-2 text-muted"></i>Consent Fields</h6>
            </div>
            <div class="card-body">
                <?php if (empty($allFields)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-exclamation-triangle fa-2x d-block mb-2 opacity-50"></i>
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
            <div class="card-footer text-center bg-light py-3">
                <button type="submit" class="btn btn-primary waves-effect">
                    <i class="fas fa-save me-1"></i> Save Changes
                </button>
                <a href="<?= base_url('consent-master/forms') ?>" class="btn btn-outline-secondary waves-effect ms-2">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
