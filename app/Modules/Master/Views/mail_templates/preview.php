<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div style="margin:0 auto;">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Preview: <?= esc($row['name']) ?></h5>
                <small class="text-muted"><code><?= esc($row['code']) ?></code> &middot; <?= esc($row['subject']) ?></small>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url("mail-templates/edit/{$row['id']}") ?>" class="btn btn-sm btn-outline-primary" style="border-radius:6px"><i class="fas fa-pencil-alt me-1"></i>Edit</a>
                <button class="btn btn-sm btn-outline-secondary" onclick="window.history.back()" style="border-radius:6px"><i class="fas fa-arrow-left me-1"></i>Back</button>
            </div>
        </div>

        <!-- Placeholder form -->
        <?php if (!empty($sampleValues)): ?>
        <div class="card mb-3" style="border:1px solid #e5e7eb;border-radius:10px">
            <div class="card-header py-2" style="background:#f8fafc;border-bottom:1px solid #e5e7eb">
                <h6 class="mb-0" style="font-size:.85rem"><i class="fas fa-sliders-h me-2 text-primary"></i>Sample Values</h6>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url("mail-templates/preview/{$row['id']}") ?>">
                    <?= csrf_field() ?>
                    <div class="row g-2">
                        <?php foreach ($sampleValues as $key => $value): ?>
                        <div class="col-md-4">
                            <label class="form-label" style="font-size:.75rem;font-weight:600;color:#475467">{<?= esc($key) ?>}</label>
                            <input type="text" name="vars[<?= esc($key) ?>]" class="form-control form-control-sm" value="<?= esc($value) ?>" style="border-radius:6px">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="btn btn-sm btn-primary mt-3" type="submit" style="border-radius:6px"><i class="fas fa-play me-1"></i>Render</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Rendered output -->
        <?php if (!empty($previewHtml)): ?>
        <div class="card" style="border:1px solid #e5e7eb;border-radius:10px;overflow:hidden">
            <div class="card-header py-2" style="background:#f8fafc;border-bottom:1px solid #e5e7eb">
                <h6 class="mb-0" style="font-size:.85rem"><i class="far fa-eye me-2 text-success"></i>Email Preview</h6>
            </div>
            <div class="card-body p-0">
                <div style="background:#fff;padding:20px;border:8px solid #f2f4f7;border-radius:0 0 10px 10px;">
                    <?= $previewHtml ?>
                </div>
            </div>
        </div>
        <?php elseif (empty($sampleValues)): ?>
        <div class="card" style="border:1px solid #e5e7eb;border-radius:10px">
            <div class="card-body text-center py-5">
                <i class="far fa-eye-slash fa-2x d-block mb-2" style="opacity:.3"></i>
                <p class="text-muted">No placeholders found in the template body.<br>The email will render as-is.</p>
                <div style="background:#fff;padding:20px;border:1px solid #e5e7eb;border-radius:8px;text-align:left;margin-top:16px;">
                    <?= $row['body_html'] ?? '<p class="text-muted">Empty body</p>' ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
