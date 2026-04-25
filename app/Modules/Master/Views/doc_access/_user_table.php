<div class="card shadow-sm rounded-3 h-100">
  <div class="card-header bg-white">
    <div class="fw-semibold">User Overrides</div>
    <div class="text-muted small">Overrides group rules. Use <b>deny</b> to block.</div>
  </div>

  <div class="card-body">
    <input type="hidden" id="cat_id" value="<?= (int)$catId ?>">
    <input type="hidden" id="user_id" value="">

    <label class="form-label mb-1">Search User</label>
    <input type="text" class="form-control" id="userSearch" placeholder="type username/email...">
    <div id="userResults" class="list-group mt-1 d-none" style="max-height:180px; overflow:auto;"></div>

    <div id="privilegedWarn" class="alert alert-warning py-2 mt-2 d-none">
      <div class="small mb-0">
        This user belongs to <b>superadmin/manager</b>. Overrides are disabled.
      </div>
    </div>

    <div class="row g-2 mt-2">
      <div class="col-12 col-md-4">
        <label class="form-label mb-1">Mode</label>
        <select class="form-select" id="mode">
          <option value="allow">Allow</option>
          <option value="deny">Deny</option>
        </select>
      </div>

      <div class="col-12 col-md-8">
        <label class="form-label mb-1">Permissions</label>
        <div class="d-flex flex-wrap gap-3">
          <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" id="u_can_view" checked>
            <label class="form-check-label" for="u_can_view">View</label>
          </div>
          <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" id="u_can_upload">
            <label class="form-check-label" for="u_can_upload">Upload</label>
          </div>
          <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" id="u_can_delete">
            <label class="form-check-label" for="u_can_delete">Delete</label>
          </div>
        </div>
      </div>
    </div>

    <div class="d-grid d-md-flex justify-content-end mt-3">
      <button type="button" class="btn btn-primary" id="btnSaveUserAcl">Save Override</button>
    </div>

    <hr class="my-3">

    <div class="d-flex align-items-center justify-content-between">
      <div class="fw-semibold">Existing Overrides</div>
      <div class="small text-muted">Only for current category</div>
    </div>

    <div class="table-responsive mt-2">
      <table class="table table-sm align-middle">
        <thead class="table-light">
          <tr>
            <th>User</th>
            <th>Mode</th>
            <th class="text-center">V</th>
            <th class="text-center">U</th>
            <th class="text-center">D</th>
            <th style="width:110px;"></th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($userAclRows)): ?>
            <tr><td colspan="6" class="text-muted">No overrides for this category.</td></tr>
          <?php else: ?>
            <?php foreach($userAclRows as $r): ?>
              <tr>
                <td><?= esc($r['username'] ?? ('User #'.$r['user_id'])) ?></td>
                <td>
                  <?php if(($r['mode'] ?? '') === 'deny'): ?>
                    <span class="badge text-bg-danger">deny</span>
                  <?php else: ?>
                    <span class="badge text-bg-success">allow</span>
                  <?php endif; ?>
                </td>
                <td class="text-center"><?= ((int)$r['can_view']===1) ? '✓' : '—' ?></td>
                <td class="text-center"><?= ((int)$r['can_upload']===1) ? '✓' : '—' ?></td>
                <td class="text-center"><?= ((int)$r['can_delete']===1) ? '✓' : '—' ?></td>

                <td class="text-end">
                  <!-- POST form (fixes "Invalid request method") -->
                  <form class="d-inline js-del-user-acl-form"
                        method="post"
                        action="<?= site_url('master/doc-access/delete-user') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="small text-muted">
      V=View, U=Upload, D=Delete
    </div>
  </div>
</div>
