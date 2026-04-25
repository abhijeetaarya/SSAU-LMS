<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row gy-6">
		<div class="col-lg-12">
			<div class="card mb-3">
				<div class="card-header">
					<div class="d-flex align-items-center justify-content-between">
						<h5 class="m-0 me-2">Document category products mapping</h5>
						<div class="text-muted">
							Category: <strong><?= esc($cat['name']) ?></strong>
						</div>
						<div class="nav-align-top">
							<div class="btn-group" role="group">
								<a href="<?= site_url('master-setting/document-category') ?>" class="btn btn-outline-danger btn-sm">
									Back
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php if (session()->getFlashdata('message')): ?>
			  <div class="alert alert-success"><?= esc(session()->getFlashdata('message')) ?></div>
			<?php endif; ?>
			<form method="post" action="<?= site_url("master/document-category/{$cat['id']}/products") ?>">
			<?= csrf_field() ?>
				<div class="card shadow-sm rounded-3">
					<div class="card-body">
						<div class="row g-2 mb-3">
							<div class="col-md-6">
								<input type="text" id="prodSearch" class="form-control" placeholder="Search product...">
							</div>
							<div class="col-md-6 text-md-end">
								<button type="button" class="btn btn-sm btn-outline-primary" id="selectAll">Select all</button>
								<button type="button" class="btn btn-sm btn-outline-secondary" id="clearAll">Clear</button>
							</div>
						</div>
						<div class="table-responsive">
							<table class="table table-sm align-middle">
								<thead class="table-light">
									<tr>
										<th style="width:60px;">Enable</th>
										<th>Product</th>
										<th style="width:160px;">Required?</th>
									</tr>
								</thead>
								<tbody id="prodRows">
									<?php foreach ($products as $p): ?>
									<?php
									$pid = (int)$p['id'];
									$enabled = array_key_exists($pid, $map);
									$req = $enabled ? ((int)$map[$pid] === 1) : false;
									?>
									<tr data-name="<?= esc(strtolower($p['name'])) ?>">
										<td>
											<div class="form-check">
												<input class="form-check-input chk-enable"
												type="checkbox"
												name="pid[]"
												value="<?= $pid ?>"
												id="pid<?= $pid ?>"
												<?= $enabled ? 'checked' : '' ?>>
											</div>
										</td>
										<td>
											<label class="form-check-label" for="pid<?= $pid ?>">
											<?= esc($p['name']) ?> <span class="text-muted">(#<?= $pid ?>)</span>
											</label>
										</td>
										<td>
											<div class="form-check form-switch">
												<input class="form-check-input chk-required"
												type="checkbox"
												name="required[<?= $pid ?>]"
												value="1"
												<?= $req ? 'checked' : '' ?>
												<?= $enabled ? '' : 'disabled' ?>>
												<label class="form-check-label">Required</label>
											</div>
										</td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<div class="d-flex justify-content-center mt-3 gap-2">
							<button type="submit" class="btn btn-primary">Save</button>
							<a href="<?= site_url('master-setting/document-category') ?>" class="btn btn-outline-danger btn-sm">
								Back
							</a>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
(function(){
  var search = document.getElementById('prodSearch');
  var rows = document.getElementById('prodRows').getElementsByTagName('tr');

  function filter(){
    var q = (search.value || '').toLowerCase();
    for (var i=0; i<rows.length; i++){
      var name = rows[i].getAttribute('data-name') || '';
      rows[i].style.display = (name.indexOf(q) !== -1) ? '' : 'none';
    }
  }
  search.addEventListener('keyup', filter);

  // enable/disable required switch based on enable checkbox
  var enableChks = document.getElementsByClassName('chk-enable');
  for (var i=0; i<enableChks.length; i++){
    enableChks[i].addEventListener('change', function(){
      var tr = this.closest('tr');
      var req = tr.querySelector('.chk-required');
      if (!req) return;
      if (this.checked) {
        req.disabled = false;
      } else {
        req.checked = false;
        req.disabled = true;
      }
    });
  }

  document.getElementById('selectAll').addEventListener('click', function(){
    for (var i=0; i<enableChks.length; i++){
      enableChks[i].checked = true;
      var tr = enableChks[i].closest('tr');
      var req = tr.querySelector('.chk-required');
      if (req) req.disabled = false;
    }
  });

  document.getElementById('clearAll').addEventListener('click', function(){
    for (var i=0; i<enableChks.length; i++){
      enableChks[i].checked = false;
      var tr = enableChks[i].closest('tr');
      var req = tr.querySelector('.chk-required');
      if (req) { req.checked = false; req.disabled = true; }
    }
  });
})();
</script>
<?php echo $this->endSection(); ?>
	