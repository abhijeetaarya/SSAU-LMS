<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
  .matrix-wrap{ max-height: 72vh; overflow:auto; }
  .matrix-table thead th{ position: sticky; top: 0; z-index: 3; }
  .matrix-table .sticky-col{ position: sticky; left: 0; z-index: 2; background: #fff; }
  .matrix-table thead .sticky-col{ z-index: 4; background: #f8f9fa; }
</style>
<div class="position-fixed top-0 end-0 p-3" style="z-index:1080">
  <div id="appToast" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="toastMsg">Done</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>
<div class="container-fluid py-3">

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="mb-0">Role → Document Category Access</h4>
      <div class="text-muted small">Assign permissions to all categories for a selected group</div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a href="<?= site_url('master/doc-access') ?>" class="btn btn-outline-secondary btn-sm">Category-wise</a>
      <a href="<?= site_url('master/doc-access/group') ?>" class="btn btn-primary btn-sm">Group-wise</a>
      <a href="<?= site_url('master/doc-access/user') ?>" class="btn btn-outline-secondary btn-sm">User-wise</a>
      <a href="<?= site_url('master/doc-access/effective') ?>" class="btn btn-outline-secondary btn-sm">Effective</a>
    </div>
  </div>

  <div class="card shadow-sm rounded-3 mb-3">
    <div class="card-body">
      <form class="row g-2" method="get" action="<?= site_url('master/doc-access/group') ?>">
        <div class="col-12 col-md-6 col-lg-4">
          <label class="form-label mb-1">Select Group</label>
          <select class="form-select" name="group" onchange="this.form.submit()">
            <option value="">-- choose --</option>
            <?php foreach($groups as $g): ?>
              <option value="<?= esc($g) ?>" <?= ($group === $g) ? 'selected' : '' ?>>
                <?= esc($g) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-6 col-lg-8">
          <?php if($group && in_array($group, $lockedGroups, true)): ?>
            <div class="alert alert-info py-2 mb-0">
              <div class="small">This group has <b>full access</b> and is <b>locked</b>.</div>
            </div>
          <?php else: ?>
            <div class="alert alert-light py-2 mb-0">
              <div class="small text-muted">
                Tip: Use the header toggles to set all View/Upload/Delete quickly.
              </div>
            </div>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <?php if($group): ?>
    <div class="card shadow-sm rounded-3">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="fw-semibold">Permissions Matrix: <?= esc($group) ?></div>

        <?php if(!in_array($group, $lockedGroups, true)): ?>
          <button type="button" class="btn btn-primary btn-sm" id="btnSaveMatrix">Save</button>
        <?php else: ?>
          <button type="button" class="btn btn-outline-secondary btn-sm" disabled>Locked</button>
        <?php endif; ?>
      </div>

      <div class="matrix-wrap">
		<form id="matrixForm" method="post" action="<?= site_url('master/doc-access/group-save') ?>">
        
          <?= csrf_field() ?>
          <input type="hidden" name="group" value="<?= esc($group) ?>">

          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 matrix-table">
              <thead class="table-light">
                <tr>
                  <th class="sticky-col">Category</th>
                  <th class="text-center">
                    View<br>
                    <input type="checkbox" id="allView" <?= in_array($group, $lockedGroups, true) ? 'disabled' : '' ?>>
                  </th>
                  <th class="text-center">
                    Upload<br>
                    <input type="checkbox" id="allUpload" <?= in_array($group, $lockedGroups, true) ? 'disabled' : '' ?>>
                  </th>
                  <th class="text-center">
                    Delete<br>
                    <input type="checkbox" id="allDelete" <?= in_array($group, $lockedGroups, true) ? 'disabled' : '' ?>>
                  </th>
                </tr>
              </thead>

              <tbody>
                <?php foreach($cats as $c):
                  $cid = (int)$c['id'];
                  $row = $aclMap[$cid] ?? null;

                  $v = (int)($row['can_view'] ?? 0);
                  $u = (int)($row['can_upload'] ?? 0);
                  $d = (int)($row['can_delete'] ?? 0);

                  $locked = in_array($group, $lockedGroups, true);
                  if($locked){ $v=1; $u=1; $d=1; }
                ?>
                  <tr>
                    <td class="sticky-col">
                      <?= esc($c['title'] ?? $c['name'] ?? ('Category #'.$cid)) ?>
                      <input type="hidden" name="cat_id[]" value="<?= $cid ?>">
                    </td>
                    <td class="text-center">
                      <input class="view_cb" type="checkbox" name="view_<?= $cid ?>" value="1" <?= ($v===1)?'checked':'' ?> <?= $locked?'disabled':'' ?>>
                    </td>
                    <td class="text-center">
                      <input class="upload_cb" type="checkbox" name="upload_<?= $cid ?>" value="1" <?= ($u===1)?'checked':'' ?> <?= $locked?'disabled':'' ?>>
                    </td>
                    <td class="text-center">
                      <input class="delete_cb" type="checkbox" name="delete_<?= $cid ?>" value="1" <?= ($d===1)?'checked':'' ?> <?= $locked?'disabled':'' ?>>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>

            </table>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

</div>

<script>
(function(){

  // CSRF
  var CSRF_NAME = '<?= csrf_token() ?>';
  var CSRF_HASH = '<?= csrf_hash() ?>';

  // Toast (Bootstrap 5). If toast markup isn't present in template, fallback to alert().
  function toast(msg){
    try{
      var el = document.getElementById('appToast');
      var body = document.getElementById('toastMsg');
      if (!el || !body || !window.bootstrap) { alert(msg); return; }
      body.textContent = msg;
      var t = bootstrap.Toast.getOrCreateInstance(el, { delay: 2200 });
      t.show();
    }catch(e){
      alert(msg);
    }
  }

  function setCsrfFromResp(resp){
    if (resp && resp.csrf_hash) CSRF_HASH = resp.csrf_hash;
  }

  function postForm(url, form){
    var fd = new FormData(form);
    // ensure latest CSRF is attached even if csrf_field() is old
    fd.set(CSRF_NAME, CSRF_HASH);

    // Convert to urlencoded
    var data = {};
    fd.forEach(function(val, key){ data[key] = val; });

    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: new URLSearchParams(data).toString()
    })
    .then(function(r){ return r.json(); })
    .then(function(resp){ setCsrfFromResp(resp); return resp; });
  }

  // Header toggles
  function setAll(selector, checked){
    var list = document.querySelectorAll(selector);
    var i;
    for (i=0; i<list.length; i++){
      if (!list[i].disabled) list[i].checked = checked;
    }
  }

  var allView = document.getElementById('allView');
  var allUpload = document.getElementById('allUpload');
  var allDelete = document.getElementById('allDelete');

  if (allView)   allView.addEventListener('change', function(){ setAll('.view_cb', allView.checked); });
  if (allUpload) allUpload.addEventListener('change', function(){ setAll('.upload_cb', allUpload.checked); });
  if (allDelete) allDelete.addEventListener('change', function(){ setAll('.delete_cb', allDelete.checked); });

  // ✅ AJAX Save (no redirect to JSON)
  var btn = document.getElementById('btnSaveMatrix');
  var form = document.getElementById('matrixForm');

  if (btn && form){
    btn.addEventListener('click', function(){
      btn.disabled = true;

      postForm(form.action, form)
        .then(function(resp){
          toast(resp.message || 'Saved.');
        })
        .catch(function(){
          toast('Failed');
        })
        .finally(function(){
          btn.disabled = false;
        });
    });
  }

})();
</script>

<?php echo $this->endSection(); ?>
