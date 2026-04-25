<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post" action="<?= site_url('master/product/import_selected'); ?>" id="importForm">
  <?= csrf_field(); ?>
  <input type="hidden" name="type" value="<?= esc($type ?? 'modules') ?>">

  <div class="d-flex align-items-center justify-content-between mb-2">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" id="checkAll">
      <label class="form-check-label" for="checkAll">Select All (this page)</label>
    </div>

    <div class="d-flex gap-2">
      <!-- keep your paging links if you want; page comes from GET, search from POST in your current design -->
      <button class="btn btn-success btn-sm" type="submit">Import Selected</button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-sm table-striped align-middle">
      <thead class="table-light">
        <tr>
          <th style="width:40px;">#</th>
          <th style="width:40px;"></th>
          <th>Brand</th>
          <th>Size</th>
          <th>Product model</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($items)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">No results</td></tr>
      <?php else: ?>
        <?php foreach ($items as $i => $p): ?>
          <?php
            $brand = $p['manufacturer_name'] ?? '';
            $code  = $p['code'] ?? '';
            // show size based on list fields
            $size = '';
            if (($type ?? 'modules') === 'inverters') $size = ($p['rating'] ?? '') . 'kW';
            elseif (($type ?? 'modules') === 'batteries') $size = ($p['rating'] ?? '') . 'kWh';
            elseif (($type ?? 'modules') === 'others') $size = ($p['title'] ?? 'Other');
            else $size = isset($p['rating']) ? (($p['rating'] * 1000) . 'W') : '';
          ?>
          <tr>
            <td><?= (int)($i + 1) ?></td>
            <td>
              <input class="form-check-input row-check"
                     type="checkbox"
                     name="product_ids[]"
                     value="<?= (int)($p['id'] ?? 0) ?>">
            </td>
            <td><?= esc($brand) ?></td>
            <td><?= esc($size) ?></td>
            <td><strong><?= esc($code) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</form>

<script>
(function(){
  const checkAll = document.getElementById('checkAll');
  const checks = () => Array.from(document.querySelectorAll('.row-check'));

  if (checkAll) {
    checkAll.addEventListener('change', function(){
      checks().forEach(cb => cb.checked = checkAll.checked);
    });

    document.addEventListener('change', function(e){
      if (e.target.classList && e.target.classList.contains('row-check')) {
        if(!e.target.checked) checkAll.checked = false;
      }
    });
  }

  // Optional: AJAX submit (if you want message without refresh)
  $('#importForm').on('submit', function(e){
    e.preventDefault();
    appAjax({
      url: $(this).attr('action'),
      data: $(this).serialize(),
      onSuccess: function(resp){
        if(resp.error === 'No') show_success_alert('Success', resp.message);
        else showAjaxError('Error', resp.message || 'Import failed');
      }
    });
  });
})();
</script>
