<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
  .matrix-wrap{ max-height: 72vh; overflow:auto; }
  .matrix-table thead th{ position: sticky; top: 0; z-index: 3; }
  .matrix-table .sticky-col{ position: sticky; left: 0; z-index: 2; background: #fff; }
  .matrix-table thead .sticky-col{ z-index: 4; background: #f8f9fa; }
</style>

<div class="container-fluid py-3">

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="mb-0">Effective Document Access (Explain)</h4>
      <div class="text-muted small">See why a user can/can’t access each category</div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a href="<?= site_url('master/doc-access') ?>" class="btn btn-outline-secondary btn-sm">Category-wise</a>
      <a href="<?= site_url('master/doc-access/group') ?>" class="btn btn-outline-secondary btn-sm">Group-wise</a>
      <a href="<?= site_url('master/doc-access/user') ?>" class="btn btn-outline-secondary btn-sm">User-wise</a>
      <a href="<?= site_url('master/doc-access/effective') ?>" class="btn btn-primary btn-sm">Effective</a>
    </div>
  </div>

  <div class="card shadow-sm rounded-3 mb-3">
    <div class="card-body">
      <form method="get" action="<?= site_url('master/doc-access/effective') ?>" class="row g-2 align-items-end">
        <div class="col-12 col-md-6 col-lg-4">
  <label class="form-label mb-1">Search User</label>

  <input type="hidden" name="user_id" id="user_id" value="<?= (int)$userId ?>">
  <input type="text" class="form-control" id="userSearch" placeholder="type username/email..." autocomplete="off"
         value="<?= esc($userLabel ?: '') ?>">

  <div id="userResults" class="list-group mt-1 d-none" style="max-height:200px; overflow:auto;"></div>

  <div id="privilegedWarn" class="alert alert-info py-2 mt-2 d-none">
    <div class="small mb-0">
      User is in <b>superadmin/manager</b> → full access.
    </div>
  </div>
</div>

<div class="col-12 col-md-6 col-lg-3">
  <button class="btn btn-primary w-100" type="submit" id="btnExplain">Explain</button>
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
              <div class="small">Enter a <b>user_id</b> and click <b>Explain</b>.</div>
            </div>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <?php if($userId): ?>
    <div class="card shadow-sm rounded-3">
      <div class="card-header bg-white fw-semibold">Effective Permissions</div>

      <div class="matrix-wrap">
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 matrix-table">
            <thead class="table-light">
              <tr>
                <th class="sticky-col">Category</th>
                <th class="text-center">View</th>
                <th class="text-center">Upload</th>
                <th class="text-center">Delete</th>
                <th>Why</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($cats as $c):
                $cid = (int)$c['id'];
                $x = $explain[$cid] ?? ['view'=>false,'upload'=>false,'delete'=>false,'why'=>''];
              ?>
                <tr>
                  <td class="sticky-col"><?= esc($c['title'] ?? $c['name'] ?? ('Category #'.$cid)) ?></td>

                  <td class="text-center">
                    <?= !empty($x['view']) ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>' ?>
                  </td>
                  <td class="text-center">
                    <?= !empty($x['upload']) ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>' ?>
                  </td>
                  <td class="text-center">
                    <?= !empty($x['delete']) ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>' ?>
                  </td>

                  <td class="text-muted small"><?= esc($x['why'] ?? '') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card-footer bg-white small text-muted">
        Order: privileged role → user override → group ACL → default.
      </div>
    </div>
  <?php endif; ?>

</div>
<script>
(function(){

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
  var userIdHidden = document.getElementById('user_id');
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
  }

  var timer = null;

  if (inp){
    inp.addEventListener('input', function(){
      if (timer) clearTimeout(timer);

      var q = (inp.value || '').trim();
      if (userIdHidden) userIdHidden.value = '';
      showWarn(false);

      if (q.length < 2) { hideResults(); return; }

      timer = setTimeout(function(){
        fetch('<?= site_url('master/doc-access/users') ?>?q=' + encodeURIComponent(q), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r){ return r.json(); })
        .then(function(list){
          if (!box) return;

          box.innerHTML = '';
          if (!list || !list.length) { hideResults(); return; }

          var i;
          for (i=0; i<list.length; i++){
            (function(item){
              var btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'list-group-item list-group-item-action';
              btn.textContent = item.text;

              btn.addEventListener('click', function(){
                if (inp) inp.value = item.text;
                if (userIdHidden) userIdHidden.value = item.id;

                var priv = isPrivileged(item.groups || []);
                showWarn(priv);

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

})();
</script>
<?php echo $this->endSection(); ?>
