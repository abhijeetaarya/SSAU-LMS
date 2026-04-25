<div class="card shadow-sm rounded-3 h-100">
  <div class="card-header bg-white">
    <div class="fw-semibold">Group Permissions</div>
    <div class="text-muted small">Applied only when no user override exists</div>
  </div>

  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Group</th>
          <th class="text-center">View</th>
          <th class="text-center">Upload</th>
          <th class="text-center">Delete</th>
          <th style="width:150px;"></th>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($groups as $g):
          $row = $groupAclMap[$g] ?? null;
          $isLocked = in_array($g, $lockedGroups, true);

          $v = $isLocked ? 1 : (int)($row['can_view'] ?? 0);
          $u = $isLocked ? 1 : (int)($row['can_upload'] ?? 0);
          $d = $isLocked ? 1 : (int)($row['can_delete'] ?? 0);
        ?>
          <tr data-cat="<?= (int)$catId ?>" data-group="<?= esc($g) ?>">
            <td class="fw-semibold">
              <?= esc($g) ?>
              <?php if ($isLocked): ?>
                <span class="badge text-bg-info ms-2">Full access</span>
              <?php endif; ?>
            </td>

            <td class="text-center">
              <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                <input class="form-check-input cb_view"
                       type="checkbox"
                       <?= ($v === 1) ? 'checked' : '' ?>
                       <?= $isLocked ? 'disabled' : '' ?>>
              </div>
            </td>

            <td class="text-center">
              <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                <input class="form-check-input cb_upload"
                       type="checkbox"
                       <?= ($u === 1) ? 'checked' : '' ?>
                       <?= $isLocked ? 'disabled' : '' ?>>
              </div>
            </td>

            <td class="text-center">
              <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                <input class="form-check-input cb_delete"
                       type="checkbox"
                       <?= ($d === 1) ? 'checked' : '' ?>
                       <?= $isLocked ? 'disabled' : '' ?>>
              </div>
            </td>

            <td class="text-end">
              <?php if ($isLocked): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled>Locked</button>
              <?php else: ?>
                <!-- ✅ POST form ensures controller always receives POST -->
                <form class="d-inline js-group-acl-form"
                      method="post"
                      action="<?= site_url('master/doc-access/save-group') ?>">
                  <?= csrf_field() ?>

                  <input type="hidden" name="cat_id" value="<?= (int)$catId ?>">
                  <input type="hidden" name="group" value="<?= esc($g) ?>">

                  <!-- hidden values updated by JS on submit -->
                  <input type="hidden" name="can_view" class="h_can_view" value="<?= ($v === 1) ? 1 : 0 ?>">
                  <input type="hidden" name="can_upload" class="h_can_upload" value="<?= ($u === 1) ? 1 : 0 ?>">
                  <input type="hidden" name="can_delete" class="h_can_delete" value="<?= ($d === 1) ? 1 : 0 ?>">

                  <button type="submit" class="btn btn-sm btn-primary">Save</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>

    </table>
  </div>

  <div class="card-footer bg-white small text-muted">
    Tip: use <b>User Overrides</b> only when a specific user must differ from group access.
  </div>
</div>
