<?php
  $view = $viewRow ?? [];
  $viewId = (int)($view['id'] ?? 0);
  $visibility = $view['visibility'] ?? 'private';
  $isLocked = (int)($view['is_locked'] ?? 0);

  $sharedGroupNames = array_map(fn($r)=>$r['group_name'], $shareGroups ?? []);
  $sharedUserIds    = array_map(fn($r)=>(int)$r['user_id'], $shareUsers ?? []);

  $canEditGroups = [];
  foreach (($shareGroups ?? []) as $r) if ((int)$r['can_edit']===1) $canEditGroups[] = $r['group_name'];

  $canEditUsers = [];
  foreach (($shareUsers ?? []) as $r) if ((int)$r['can_edit']===1) $canEditUsers[] = (int)$r['user_id'];

  $isAdminLike = (bool)($ui['isAdminLike'] ?? false);
  $actorGroup  = strtolower(trim((string)($ui['actorGroup'] ?? session('group_name'))));

  // For non-admin: "sharing enabled" if visibility is shared
  $shareEnabled = ($visibility === 'shared');
?>

<form id="offcanvas_form" method="post" action="<?= site_url('leads-saved-view/share') ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="view_id" value="<?= $viewId ?>">

  <?php if ($isAdminLike): ?>
    <!-- ADMIN: full visibility dropdown -->
    <div class="mb-3">
      <label class="form-label">Visibility</label>
      <select class="form-select" name="visibility" id="visibility">
        <option value="private" <?= $visibility==='private'?'selected':'' ?>>Private (Only me)</option>
        <option value="shared"  <?= $visibility==='shared'?'selected':'' ?>>Shared (Users / Roles)</option>
        <option value="public"  <?= $visibility==='public'?'selected':'' ?>>Public (Everyone)</option>
      </select>
    </div>
  <?php else: ?>
    <!-- NON-ADMIN: simple toggle -->
    <input type="hidden" name="visibility" id="visibility" value="<?= $shareEnabled ? 'shared' : 'private' ?>">

    <div class="mb-3">
      <div class="d-flex align-items-center justify-content-between border rounded p-3">
        <div>
          <div class="fw-semibold">Enable sharing</div>
          <div class="text-muted small">
            <?php if ($actorGroup === 'vendor'): ?>
              You can share only with <strong>Agent</strong> users.
            <?php else: ?>
              You can share only with <strong><?= esc(ucfirst($actorGroup)) ?></strong> users.
            <?php endif; ?>
          </div>
        </div>

        <div class="form-check form-switch m-0">
          <input class="form-check-input" type="checkbox" id="shareEnabled" <?= $shareEnabled ? 'checked' : '' ?>>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="is_locked" value="1" id="is_locked" <?= $isLocked? 'checked':'' ?>>
    <label class="form-check-label" for="is_locked">Lock view (shared users cannot edit)</label>
  </div>

  <div id="shareBlocks">
    <!-- ADMIN ONLY: groups -->
    <div id="shareGroupsBlock" class="mb-3 <?= $isAdminLike ? '' : 'd-none' ?>">
      <label class="form-label">Share to Roles (group_name)</label>
      <select class="form-select" name="share_groups[]" id="share_groups" multiple></select>
      <div class="form-text">Users in selected roles will see this view.</div>

      <div class="mt-2">
        <label class="form-label small mb-1">Allow edit for roles</label>
        <div id="canEditGroupsWrap" class="d-flex flex-wrap gap-2"></div>
      </div>
    </div>

    <!-- Users (everyone) -->
    <div class="mb-3">
      <label class="form-label">Share to Users</label>
      <select class="form-select" name="share_users[]" id="share_users" multiple></select>

      <div class="mt-2">
        <label class="form-label small mb-1">Allow edit for users</label>
        <div id="canEditUsersWrap" class="d-flex flex-wrap gap-2"></div>
      </div>
    </div>
  </div>
</form>

<script>
(function(){
  const IS_ADMIN_LIKE = <?= $isAdminLike ? 'true' : 'false' ?>;

  const existingGroups = <?= json_encode(array_values($sharedGroupNames)) ?>;
  const existingUsers  = <?= json_encode(array_values($sharedUserIds)) ?>;
  const editGroups     = <?= json_encode(array_values($canEditGroups)) ?>;
  const editUsers      = <?= json_encode(array_values($canEditUsers)) ?>;

  function toggleShareBlocks(){
    const v = $('#visibility').val();
    $('#shareBlocks').toggle(v === 'shared');
  }

  // Non-admin toggle controls hidden visibility field
  if (!IS_ADMIN_LIKE) {
    $('#shareEnabled').on('change', function(){
      $('#visibility').val(this.checked ? 'shared' : 'private');

      // optional UX: clear selections when turning OFF
      if (!this.checked) {
        $('#share_users').val([]).trigger('change');
        $('#canEditUsersWrap').empty();
      }
      toggleShareBlocks();
    });
  } else {
    $('#visibility').on('change', toggleShareBlocks);
  }

  toggleShareBlocks();

  // ---------- Users ----------
  function loadUsers(groupsCsv){
    const qs = (IS_ADMIN_LIKE && groupsCsv) ? ('?groups=' + encodeURIComponent(groupsCsv)) : '';
    $.getJSON("<?= site_url('leads-saved-view/options/users') ?>" + qs, function(res){
      const users = res.users || [];
      const $u = $('#share_users').empty();

      users.forEach(function(x){
        const id  = parseInt(x.id);
        const sel = existingUsers.includes(id) ? 'selected' : '';
        $u.append(`<option value="${id}" ${sel}>${x.name} (${x.group_name})</option>`);
      });

      renderCanEditUsers();
    });
  }

  // ---------- Groups (admin only) ----------
  function loadGroups(){
    $.getJSON("<?= site_url('leads-saved-view/options/groups') ?>", function(res){
      const groups = res.groups || [];
      const $g = $('#share_groups').empty();

      groups.forEach(function(name){
        const sel = existingGroups.includes(name) ? 'selected' : '';
        $g.append(`<option value="${name}" ${sel}>${name}</option>`);
      });

      renderCanEditGroups();

      const groupsCsv = ($('#share_groups').val() || []).join(',');
      loadUsers(groupsCsv);
    });
  }

  if (IS_ADMIN_LIKE) {
    loadGroups();

    $('#share_groups').on('change', function(){
      renderCanEditGroups();
      const groupsCsv = ($('#share_groups').val() || []).join(',');
      loadUsers(groupsCsv);
    });

  } else {
    // Backend will automatically return allowed users (same role / agent)
    loadUsers('');
  }

  $('#share_users').on('change', renderCanEditUsers);

  function renderCanEditGroups(){
    if (!IS_ADMIN_LIKE) return;

    const selected = $('#share_groups').val() || [];
    const $wrap = $('#canEditGroupsWrap').empty();

    selected.forEach(function(name){
      const checked = editGroups.includes(name) ? 'checked' : '';
      $wrap.append(`
        <label class="form-check form-check-inline border rounded px-2 py-1">
          <input class="form-check-input" type="checkbox" name="can_edit_groups[]" value="${name}" ${checked}>
          <span class="form-check-label">${name}</span>
        </label>
      `);
    });
  }

  function renderCanEditUsers(){
    const selected = ($('#share_users').val() || []).map(v=>parseInt(v));
    const $wrap = $('#canEditUsersWrap').empty();

    selected.forEach(function(id){
      const txt = $('#share_users option[value="'+id+'"]').text();
      const checked = editUsers.includes(id) ? 'checked' : '';
      $wrap.append(`
        <label class="form-check form-check-inline border rounded px-2 py-1">
          <input class="form-check-input" type="checkbox" name="can_edit_users[]" value="${id}" ${checked}>
          <span class="form-check-label">${txt}</span>
        </label>
      `);
    });
  }
})();
</script>
