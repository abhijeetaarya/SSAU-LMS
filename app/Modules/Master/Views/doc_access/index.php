<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-fluid py-3">

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="mb-0">Document Access Manager</h4>
      <div class="text-muted small">Manage category access by Shield groups and user overrides</div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a href="<?= site_url('master/doc-access') ?>" class="btn btn-primary btn-sm">Category-wise</a>
      <a href="<?= site_url('master/doc-access/group') ?>" class="btn btn-outline-secondary btn-sm">Group-wise</a>
      <a href="<?= site_url('master/doc-access/user') ?>" class="btn btn-outline-secondary btn-sm">User-wise</a>
      <a href="<?= site_url('master/doc-access/effective') ?>" class="btn btn-outline-secondary btn-sm">Effective</a>
    </div>
  </div>

  <div class="card shadow-sm rounded-3 mb-3">
    <div class="card-body">
      <form method="get" action="<?= site_url('master/doc-access') ?>" class="row g-2 align-items-end">
        <div class="col-12 col-md-6 col-lg-4">
          <label class="form-label mb-1">Select Category</label>
          <select name="cat_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($cats as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= ((int)$catId === (int)$c['id']) ? 'selected' : '' ?>>
                <?= esc($c['title'] ?? $c['name'] ?? ('Category #'.$c['id'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-6 col-lg-8">
          <div class="alert alert-info py-2 mb-0">
            <div class="small">
              <b>Rule:</b> Privileged groups (<b>superadmin</b>, <b>manager</b>) always have full access.
              User overrides are disabled for users in those groups.
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Toast -->
  <div class="position-fixed top-0 end-0 p-3" style="z-index:1080">
    <div id="appToast" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body" id="toastMsg">Done</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-12 col-lg-6">
      <?php echo view('Modules\\Master\\Views\\doc_access\\_group_table', [
        'catId'       => $catId,
        'groups'      => $groups,
        'lockedGroups'=> $lockedGroups,
        'groupAclMap' => $groupAclMap,
      ]); ?>
    </div>

    <div class="col-12 col-lg-6">
      <?php echo view('Modules\\Master\\Views\\doc_access\\_user_table', [
        'catId'       => $catId,
        'lockedGroups'=> $lockedGroups,
        'userAclRows' => $userAclRows,
      ]); ?>
    </div>
  </div>

</div>

<script>
(function(){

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

  function postUrlEncoded(url, dataObj){
    dataObj[CSRF_NAME] = CSRF_HASH;

    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: new URLSearchParams(dataObj).toString()
    }).then(function(r){ return r.json(); })
      .then(function(resp){ setCsrfFromResp(resp); return resp; });
  }

  // ==========================================================
  // ✅ GROUP: save per-row (intercept POST form submit)
  // Requires _group_table.php to use <form class="js-group-acl-form" method="post">
  // ==========================================================
  document.addEventListener('submit', function(e){
    var form = e.target;
    if (!form.classList.contains('js-group-acl-form')) return;

    e.preventDefault();

    var tr = form.closest('tr');
    if (!tr) return;

    // sync checkbox -> hidden inputs (because checkboxes have no name)
    var cbView   = tr.querySelector('.cb_view');
    var cbUpload = tr.querySelector('.cb_upload');
    var cbDelete = tr.querySelector('.cb_delete');

    var hView   = form.querySelector('.h_can_view');
    var hUpload = form.querySelector('.h_can_upload');
    var hDelete = form.querySelector('.h_can_delete');

    if (hView)   hView.value   = (cbView && cbView.checked) ? 1 : 0;
    if (hUpload) hUpload.value = (cbUpload && cbUpload.checked) ? 1 : 0;
    if (hDelete) hDelete.value = (cbDelete && cbDelete.checked) ? 1 : 0;

    // build payload from form fields
    var fd = new FormData(form);
    var data = {};
    fd.forEach(function(val, key){ data[key] = val; });

    var btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    postUrlEncoded(form.action, data)
      .then(function(resp){
        toast(resp.message || 'Saved');
      })
      .catch(function(){
        toast('Failed');
      })
      .finally(function(){
        if (btn) btn.disabled = false;
      });
  });

  // ------------------------------
  // USER SEARCH (simple dropdown)
  // ------------------------------
  var inp = document.getElementById('userSearch');
  var box = document.getElementById('userResults');
  var userIdHidden = document.getElementById('user_id');
  var privilegedWarn = document.getElementById('privilegedWarn');

  function hideResults(){
    if (!box) return;
    box.classList.add('d-none');
    box.innerHTML = '';
  }

  function markPrivileged(isPriv){
    if (!privilegedWarn) return;
    if (isPriv) privilegedWarn.classList.remove('d-none');
    else privilegedWarn.classList.add('d-none');

    var saveBtn = document.getElementById('btnSaveUserAcl');
    if (saveBtn) saveBtn.disabled = isPriv ? true : false;
  }

  var t = null;
  if (inp){
    inp.addEventListener('input', function(){
      if (t) clearTimeout(t);

      var q = (inp.value || '').trim();
      if (userIdHidden) userIdHidden.value = '';
      markPrivileged(false);

      if (q.length < 2) { hideResults(); return; }

      t = setTimeout(function(){
        fetch('<?= site_url('master/doc-access/users') ?>?q=' + encodeURIComponent(q), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r){ return r.json(); })
          .then(function(list){
            if (!box) return;
            box.innerHTML = '';
            if (!list || !list.length) { hideResults(); return; }

            var i;
            for (i=0; i<list.length; i++){
              (function(item){
                var a = document.createElement('button');
                a.type = 'button';
                a.className = 'list-group-item list-group-item-action';
                a.textContent = item.text;

                a.addEventListener('click', function(){
                  inp.value = item.text;
                  if (userIdHidden) userIdHidden.value = item.id;

                  var isPriv = false;
                  if (item.groups && item.groups.length){
                    var j;
                    for (j=0; j<item.groups.length; j++){
                      if (item.groups[j] === 'superadmin' || item.groups[j] === 'manager'){
                        isPriv = true; break;
                      }
                    }
                  }
                  markPrivileged(isPriv);
                  hideResults();
                });

                box.appendChild(a);
              })(list[i]);
            }

            box.classList.remove('d-none');
          })
          .catch(function(){ hideResults(); });
      }, 300);
    });
  }

  document.addEventListener('click', function(e){
    if (!box || !inp) return;
    if (e.target === inp || box.contains(e.target)) return;
    hideResults();
  });

  // ------------------------------
  // USER: save override
  // ------------------------------
  var btnSaveUser = document.getElementById('btnSaveUserAcl');
  if (btnSaveUser){
    btnSaveUser.addEventListener('click', function(){
      var catId = document.getElementById('cat_id') ? document.getElementById('cat_id').value : '';
      var userId = userIdHidden ? userIdHidden.value : '';
      var mode = document.getElementById('mode') ? document.getElementById('mode').value : 'allow';

      if (!catId || !userId) { toast('Select user first'); return; }

      var v = document.getElementById('u_can_view');
      var u = document.getElementById('u_can_upload');
      var d = document.getElementById('u_can_delete');

      btnSaveUser.disabled = true;

      postUrlEncoded('<?= site_url('master/doc-access/save-user') ?>', {
        cat_id: catId,
        user_id: userId,
        mode: mode,
        can_view: (v && v.checked) ? 1 : 0,
        can_upload: (u && u.checked) ? 1 : 0,
        can_delete: (d && d.checked) ? 1 : 0
      }).then(function(resp){
        toast(resp.message || 'Saved');
        window.location.reload();
      }).catch(function(){
        toast('Failed');
        btnSaveUser.disabled = false;
      });
    });
  }

  // ------------------------------
  // ✅ USER: delete override (intercept delete form)
  // Requires _user_table.php delete form class = js-del-user-acl-form
  // ------------------------------
  document.addEventListener('submit', function(e){
    var form = e.target;
    if (!form.classList.contains('js-del-user-acl-form')) return;

    e.preventDefault();

    if (!confirm('Remove this override?')) return;

    var idInput = form.querySelector('input[name="id"]');
    var id = idInput ? idInput.value : '';

    var btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    postUrlEncoded(form.action, { id: id })
      .then(function(resp){
        toast(resp.message || 'Removed');
        window.location.reload();
      })
      .catch(function(){
        toast('Failed');
        if (btn) btn.disabled = false;
      });
  });

})();
</script>


<?php echo $this->endSection(); ?>
