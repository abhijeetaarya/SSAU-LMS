<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
  .matrix-wrap{ max-height: 72vh; overflow:auto; }
  .matrix-table thead th{ position: sticky; top: 0; z-index: 3; }
  .matrix-table .sticky-col{ position: sticky; left: 0; z-index: 2; background: #fff; }
  .matrix-table thead .sticky-col{ z-index: 4; background: #f8f9fa; }
</style>

<div class="container-fluid py-3">
<div class="position-fixed top-0 end-0 p-3" style="z-index:1080">
  <div id="appToast" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="toastMsg">Done</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="mb-0">User → Document Category Overrides</h4>
      <div class="text-muted small">Set per-user allow/deny/none across all categories</div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a href="<?= site_url('master/doc-access') ?>" class="btn btn-outline-secondary btn-sm">Category-wise</a>
      <a href="<?= site_url('master/doc-access/group') ?>" class="btn btn-outline-secondary btn-sm">Group-wise</a>
      <a href="<?= site_url('master/doc-access/user') ?>" class="btn btn-primary btn-sm">User-wise</a>
      <a href="<?= site_url('master/doc-access/effective') ?>" class="btn btn-outline-secondary btn-sm">Effective</a>
    </div>
  </div>

  <div class="card shadow-sm rounded-3 mb-3">
    <div class="card-body">

      <form method="get" action="<?= site_url('master/doc-access/user') ?>" class="row g-2 align-items-end">
        <div class="col-12 col-md-6 col-lg-4">
		  <label class="form-label mb-1">Search User</label>

		  <input type="hidden" name="user_id" id="user_id" value="<?= (int)$userId ?>">
		  <input type="text" class="form-control" id="userSearch" placeholder="type username/email..." autocomplete="off"
				 value="<?= esc($userLabel ?: '') ?>">

		  <div id="userResults" class="list-group mt-1 d-none" style="max-height:200px; overflow:auto;"></div>

		  <div id="privilegedWarn" class="alert alert-warning py-2 mt-2 d-none">
			<div class="small mb-0">
			  This user belongs to <b>superadmin/manager</b>. Overrides are disabled.
			</div>
		  </div>
		</div>

		<div class="col-12 col-md-6 col-lg-3">
		  <button class="btn btn-primary w-100" type="submit" id="btnLoadUser">Load</button>
		</div>

        <div class="col-12 col-lg-5">
          <?php if($userId): ?>
            <div class="alert alert-light py-2 mb-0">
              <div class="small">
                <b>User:</b> <?= esc($userLabel ?: ('User #'.$userId)) ?><br>
                <b>Groups:</b> <?= esc(implode(', ', $groups ?: [])) ?>
              </div>
            </div>
          <?php else: ?>
            <div class="alert alert-info py-2 mb-0">
              <div class="small">Enter a <b>user_id</b> and click <b>Load</b>.</div>
            </div>
          <?php endif; ?>
        </div>
      </form>

      <?php
        $isPriv = false;
        if(!empty($groups)){
          foreach($groups as $g){
            if(in_array($g, $lockedGroups, true)){ $isPriv = true; break; }
          }
        }
      ?>
      <?php if($userId && $isPriv): ?>
        <div class="alert alert-warning py-2 mt-2 mb-0">
          <div class="small">This user belongs to <b>superadmin/manager</b>. Overrides are disabled.</div>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <?php if($userId): ?>
    <div class="card shadow-sm rounded-3">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="fw-semibold">Override Matrix</div>

        <?php if(!$isPriv): ?>
          <button type="button" class="btn btn-primary btn-sm" id="btnSaveUserMatrix">Save</button>
        <?php else: ?>
          <button type="button" class="btn btn-outline-secondary btn-sm" disabled>Locked</button>
        <?php endif; ?>
      </div>

      <div class="matrix-wrap">
        <form id="userMatrixForm" method="post" action="<?= site_url('master/doc-access/user-save') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="user_id" value="<?= (int)$userId ?>">

          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 matrix-table">
              <thead class="table-light">
                <tr>
                  <th class="sticky-col">Category</th>
                  <th style="width:150px;">Mode</th>
                  <th class="text-center">View</th>
                  <th class="text-center">Upload</th>
                  <th class="text-center">Delete</th>
                </tr>
              </thead>

              <tbody>
                <?php foreach($cats as $c):
                  $cid = (int)$c['id'];
                  $row = $aclMap[$cid] ?? null;

                  $mode = $row ? (string)($row['mode'] ?? 'allow') : 'none';
                  $v = (int)($row['can_view'] ?? 0);
                  $u = (int)($row['can_upload'] ?? 0);
                  $d = (int)($row['can_delete'] ?? 0);

                  if($mode === 'deny'){ $v=0; $u=0; $d=0; }
                ?>
                  <tr>
                    <td class="sticky-col">
                      <?= esc($c['title'] ?? $c['name'] ?? ('Category #'.$cid)) ?>
                      <input type="hidden" name="cat_id[]" value="<?= $cid ?>">
                    </td>

                    <td>
                      <select name="mode_<?= $cid ?>" class="form-select form-select-sm" <?= $isPriv ? 'disabled' : '' ?>>
                        <option value="none"  <?= ($mode==='none')?'selected':'' ?>>None</option>
                        <option value="allow" <?= ($mode==='allow')?'selected':'' ?>>Allow</option>
                        <option value="deny"  <?= ($mode==='deny')?'selected':'' ?>>Deny</option>
                      </select>
                    </td>

                    <td class="text-center">
                      <input type="checkbox" name="view_<?= $cid ?>" value="1" <?= ($v===1)?'checked':'' ?> <?= $isPriv?'disabled':'' ?>>
                    </td>
                    <td class="text-center">
                      <input type="checkbox" name="upload_<?= $cid ?>" value="1" <?= ($u===1)?'checked':'' ?> <?= $isPriv?'disabled':'' ?>>
                    </td>
                    <td class="text-center">
                      <input type="checkbox" name="delete_<?= $cid ?>" value="1" <?= ($d===1)?'checked':'' ?> <?= $isPriv?'disabled':'' ?>>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>

            </table>
          </div>
        </form>
      </div>

      <div class="card-footer bg-white small text-muted">
        If mode is <b>Deny</b>, permissions are blocked regardless of checkboxes.
        If mode is <b>None</b>, override row is removed.
      </div>
    </div>
  <?php endif; ?>

</div>
<script>
(function(){

  // =========================
  // CSRF + AJAX helper
  // =========================
  var CSRF_NAME = '<?= csrf_token() ?>';
  var CSRF_HASH = '<?= csrf_hash() ?>';

  function toast(msg){
    try{
      var el = document.getElementById('appToast');
      var body = document.getElementById('toastMsg');
      if (!el || !body || !window.bootstrap) { alert(msg); return; }
      body.textContent = msg;
      var t = bootstrap.Toast.getOrCreateInstance(el, { delay: 2200 });
      t.show();
    }catch(e){ alert(msg); }
  }

  function setCsrfFromResp(resp){
    if (resp && resp.csrf_hash) CSRF_HASH = resp.csrf_hash;
  }

  function postForm(url, form){
    var fd = new FormData(form);
    fd.set(CSRF_NAME, CSRF_HASH);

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

  // =========================
  // User search dropdown
  // =========================
  var lockedGroups = <?= json_encode(array_values($lockedGroups ?? [])) ?>;

  function isPrivileged(groups){
    if (!groups || !groups.length) return false;
    var i, j;
    for (i=0; i<groups.length; i++){
      for (j=0; j<lockedGroups.length; j++){
        if (groups[i] === lockedGroups[j]) return true;
      }
    }
    return false;
  }

  var inp = document.getElementById('userSearch');
  var box = document.getElementById('userResults');
  var hid = document.getElementById('user_id');
  var warn = document.getElementById('privilegedWarn');

  function hideResults(){
    if (!box) return;
    box.classList.add('d-none');
    box.innerHTML = '';
  }

  function showWarn(show){
    if (!warn) return;
    if (show) warn.classList.remove('d-none');
    else warn.classList.add('d-none');

    // also disable Save button if privileged
    var saveBtn = document.getElementById('btnSaveUserMatrix');
    if (saveBtn) saveBtn.disabled = show ? true : false;
  }

  var t = null;
  if (inp){
    inp.addEventListener('input', function(){
      if (t) clearTimeout(t);

      var q = (inp.value || '').trim();
      if (hid) hid.value = '';
      showWarn(false);

      if (q.length < 2){ hideResults(); return; }

      t = setTimeout(function(){
        fetch('<?= site_url('master/doc-access/users') ?>?q=' + encodeURIComponent(q), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r){ return r.json(); })
        .then(function(list){
          if (!box) return;

          box.innerHTML = '';
          if (!list || !list.length){ hideResults(); return; }

          var i;
          for (i=0; i<list.length; i++){
            (function(item){
              var btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'list-group-item list-group-item-action';
              btn.textContent = item.text;

              btn.addEventListener('click', function(){
                if (inp) inp.value = item.text;
                if (hid) hid.value = item.id;

                showWarn(isPrivileged(item.groups || []));
                hideResults();
              });

              box.appendChild(btn);
            })(list[i]);
          }

          box.classList.remove('d-none');
        })
        .catch(function(){ hideResults(); });
      }, 250);
    });
  }

  document.addEventListener('click', function(e){
    if (!box || !inp) return;
    if (e.target === inp || box.contains(e.target)) return;
    hideResults();
  });

  // =========================
  // AJAX Save for user matrix (prevents JSON page)
  // =========================
  var saveBtn = document.getElementById('btnSaveUserMatrix');
  var form = document.getElementById('userMatrixForm');

  if (saveBtn && form){
    saveBtn.addEventListener('click', function(){
      if (saveBtn.disabled) return;

      // safety: ensure a user is selected
      if (hid && !hid.value){
        toast('Select a user first');
        return;
      }

      saveBtn.disabled = true;

      postForm(form.action, form)
        .then(function(resp){
          toast(resp.message || 'Saved.');
        })
        .catch(function(){
          toast('Failed');
        })
        .finally(function(){
          // re-enable only if not privileged
          saveBtn.disabled = false;
        });
    });
  }

})();
</script>
<?php echo $this->endSection(); ?>
	