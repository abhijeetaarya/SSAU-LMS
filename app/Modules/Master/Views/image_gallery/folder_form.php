<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<?php
  // Normalize incoming data
  $folderId        = (int) ($folder['id'] ?? 0);
  $isEdit          = $folderId > 0;

  // Prefer old() (after validation fail), else existing folder values, else defaults
  $valName         = old('name', (string)($folder['name'] ?? ''));
  $valDescription  = old('description', (string)($folder['description'] ?? ''));

  $valParentRaw    = old('parent_id', $folder['parent_id'] ?? '');
  $valParentId     = ($valParentRaw === '' || $valParentRaw === null) ? '' : (int)$valParentRaw;

  $valInheritAcl   = old('inherit_acl', (int)($folder['inherit_acl'] ?? 0));
  $valInheritAcl   = (int)$valInheritAcl === 1;

  $valDepMode      = old('dependency_mode', (string)($folder['dependency_mode'] ?? 'none'));
  if (!in_array($valDepMode, ['none', 'any', 'all'], true)) $valDepMode = 'none';

  $valStatus       = old('status', (int)($folder['status'] ?? 1));
  $valStatus       = ((int)$valStatus === 0) ? 0 : 1;
?>

<div class="container-fluid py-3">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="mb-0"><?= $isEdit ? 'Edit Folder' : 'Create Folder' ?></h4>
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('master/image-gallery/folders') ?>">Back</a>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">

      <?php if (session()->has('errors')): ?>
        <div class="alert alert-danger mb-3">
          <div class="fw-semibold mb-1">Please fix the errors below.</div>
          <ul class="mb-0 ps-3">
            <?php foreach ((array) session('errors') as $err): ?>
              <li><?= esc($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= site_url('master/image-gallery/folder/save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $folderId ?>">

        <div class="row g-3">

          <div class="col-md-4">
            <label class="form-label">Folder Name <span class="text-danger">*</span></label>
            <input
              type="text"
              name="name"
              class="form-control"
              required
              value="<?= esc($valName) ?>"
              placeholder="e.g. Pre-install Photos"
            >
          </div>

          <div class="col-md-4">
            <label class="form-label">Parent Folder (optional)</label>
            <select name="parent_id" class="form-select">
              <option value="" <?= ($valParentId === '' ? 'selected' : '') ?>>— None (Root folder) —</option>

              <?php if (!empty($folders)): ?>
                <?php foreach ($folders as $f): ?>
                  <?php
                    $fid = (int)($f['id'] ?? 0);

                    // Prevent selecting self as parent in edit mode
                    if ($isEdit && $fid === $folderId) continue;

                    $selected = ($valParentId !== '' && (int)$valParentId === $fid) ? 'selected' : '';
                  ?>
                  <option value="<?= $fid ?>" <?= $selected ?>>
                    <?= esc($f['name'] ?? '') ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
            <div class="form-text">Choose a parent to create a subfolder.</div>
          </div>

          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="1" <?= ($valStatus === 1 ? 'selected' : '') ?>>Active</option>
              <option value="0" <?= ($valStatus === 0 ? 'selected' : '') ?>>Inactive</option>
            </select>
            <div class="form-text">Inactive folders are hidden from normal users.</div>
          </div>

          <div class="col-md-4">
            <label class="form-label">Inherit Parent ACL</label>
            <div class="form-check">
              <input
                class="form-check-input"
                type="checkbox"
                name="inherit_acl"
                value="1"
                id="inherit_acl"
                <?= $valInheritAcl ? 'checked' : '' ?>
              >
              <label class="form-check-label" for="inherit_acl">
                Use parent folder ACL if no ACL set for this folder
              </label>
            </div>
            <div class="form-text">
              Useful for subfolders: you can manage ACL only on parent.
            </div>
          </div>

          <div class="col-md-4">
            <label class="form-label">Dependency Mode</label>
            <select name="dependency_mode" class="form-select">
              <option value="none" <?= ($valDepMode === 'none' ? 'selected' : '') ?>>none (always visible)</option>
              <option value="any"  <?= ($valDepMode === 'any'  ? 'selected' : '') ?>>any (visible if ANY mapped product exists)</option>
              <option value="all"  <?= ($valDepMode === 'all'  ? 'selected' : '') ?>>all (visible if ALL mapped products exist)</option>
            </select>
            <div class="form-text">
              Examples:
              <ul class="mb-0">
                <li><b>Pre/Post installation</b> → none</li>
                <li><b>Meter box</b> → any (Panel OR Inverter)</li>
                <li><b>Inverter Serial</b> → any (Inverter)</li>
              </ul>
            </div>
          </div>

          <div class="col-md-8">
            <label class="form-label">Description</label>
            <input
              type="text"
              name="description"
              class="form-control"
              value="<?= esc($valDescription) ?>"
              placeholder="Optional short description"
            >
          </div>

          <div class="col-12">
            <button class="btn btn-primary">
              <?= $isEdit ? 'Update Folder' : 'Save Folder' ?>
            </button>
            <a class="btn btn-outline-secondary" href="<?= site_url('master/image-gallery/folders') ?>">Cancel</a>
          </div>

        </div>
      </form>

    </div>
  </div>
</div>

<?php echo $this->endSection(); ?>
