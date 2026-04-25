<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-fluid py-3">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h4 class="mb-0">Image Gallery</h4>
      <div class="text-muted small">
        <?= ((int)$sid > 0) ? ('System: '.esc($sid)) : 'Lead Level (No SID)' ?>
      </div>
    </div>
  </div>

  <?php if (empty($folders)): ?>
    <div class="alert alert-info">No folders available.</div>
  <?php else: ?>
    <div class="row">
      <?php foreach ($folders as $f): ?>
        <?php
          $fid = (int)($f['id'] ?? 0);
          $url = site_url('salesform/image-gallery/folder/'.$leadId.'/'.(int)$sid.'/'.$fid);
        ?>
        <div class="col-md-3 mb-3">
          <a href="<?= $url ?>" class="text-decoration-none">
            <div class="card shadow-sm h-100">
              <div class="card-body text-center">
                <div class="mb-2">
                  <i class="bi bi-folder-fill text-warning" style="font-size: 2rem;"></i>
                </div>
                <div class="fw-semibold"><?= esc($f['name'] ?? '') ?></div>
                <?php if (!empty($f['description'])): ?>
                  <div class="text-muted small"><?= esc($f['description']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php echo $this->endSection(); ?>
