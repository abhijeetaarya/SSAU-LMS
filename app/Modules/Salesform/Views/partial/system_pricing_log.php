
<?php if (empty($arData)) { ?>
  <div class="alert alert-info mb-0">No pricing logs found.</div>
<?php return; } ?>

<?php foreach($arData as $row){ ?>
  <?php
    $system = $row['system'] ?? [];
    $diff   = $row['diff'] ?? [];

    $snap    = $diff['_snap'] ?? [];
    $prevSys = $snap['prev_system'] ?? [];
    $curSys  = $snap['cur_system'] ?? [];
    $prevStc = $snap['prev_stc'] ?? [];
    $curStc  = $snap['cur_stc'] ?? [];

    $systemChanged  = $diff['system_changed'] ?? [];
    $stcChanged     = $diff['stc_changed'] ?? [];
    $itemsChanged   = $diff['items'] ?? [];
    $rebatesChanged = $diff['rebates'] ?? [];

    $hasAnyChange = !empty($systemChanged) || !empty($stcChanged) || !empty($itemsChanged) || !empty($rebatesChanged);

    // badges
    $flowBadge = ($row['flow'] ?? '') === 'After-sale'
      ? '<span class="badge bg-secondary log-badge">After-sale</span>'
      : '<span class="badge bg-primary log-badge">Before-sale</span>';

    $action = (string)($row['action'] ?? 'Update');
    $actionBadge = ($action === 'Add')
      ? '<span class="badge bg-success log-badge">Added</span>'
      : '<span class="badge bg-warning text-dark log-badge">Updated</span>';

    // net payable header diff
    $netChanged = isset($systemChanged['charged_to_customer']);
    $oldNet = $prevSys['charged_to_customer'] ?? null;
    $newNet = $curSys['charged_to_customer'] ?? null;

    // Finance show logic
    $financeKeys = [
      'finance_applied','finance_company','financed_amount','finance_fee',
      'finance_installment_amount','finance_period','finance_term'
    ];
    $financeChanged = false;
    foreach ($financeKeys as $fk) {
      if (isset($systemChanged[$fk])) { $financeChanged = true; break; }
    }
    $financeAppliedNow = (($curSys['finance_applied'] ?? '') === 'Yes');
    $showFinanceBlock  = $financeAppliedNow || $financeChanged;

    // Pocket/deposit show logic
    $pocketChanged = isset($systemChanged['pocket_cost'])
      || isset($systemChanged['initial_deposit_required'])
      || isset($systemChanged['initial_deposit_amount']);

    // Auto-open first available accordion section
    $opened = false;

    // Helpers: format finance field correctly
    $formatFinance = function($key, $val) {
      if ($val === null || $val === '') return '—';

      // currency fields
      $currencyKeys = ['financed_amount','finance_fee','finance_installment_amount'];
      if (in_array($key, $currencyKeys, true)) {
        return amount_with_currency($val);
      }

      // everything else as text
      return esc((string)$val);
    };
  ?>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <?= $flowBadge ?>
        <?= $actionBadge ?>
        <span class="text-muted">
          by <b><?= esc(user_alias_name($row['changed_by'] ?? 0)); ?></b>
          • <?= esc(datetime_display($row['changed_at'] ?? '')); ?>
        </span>
      </div>

      <div class="d-flex align-items-center gap-2">
        <?php if ($netChanged) { ?>
          <span class="badge bg-light text-dark log-badge">
            Net: <?= amount_with_currency($oldNet ?? 0); ?> → <b><?= amount_with_currency($newNet ?? 0); ?></b>
          </span>
        <?php } ?>
        <div class="mono text-muted">#<?= (int)($row['id'] ?? 0); ?></div>
      </div>
    </div>

    <div class="card-body">

      <?php if (!$hasAnyChange) { ?>
        <div class="alert alert-light mb-0">No differences from previous snapshot.</div>

      <?php } else { ?>

        <?php if (!empty($system)) { ?>
          <!-- Summary block (only if system data exists) -->
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <div class="p-3 rounded border bg-light">
                <div class="text-muted">Total inc. GST</div>
                <div class="fw-bold"><?= amount_with_currency($system['total_inc_gst_cost'] ?? 0); ?></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 rounded border bg-light">
                <div class="text-muted">Included GST</div>
                <div class="fw-bold"><?= amount_with_currency($system['total_gst_cost'] ?? 0); ?></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 rounded border bg-primary text-white">
                <div class="opacity-75">Net payable</div>
                <div class="fw-bold"><?= amount_with_currency($system['charged_to_customer'] ?? 0); ?></div>
              </div>
            </div>
          </div>
        <?php } else { ?>
          <div class="alert alert-info mb-3">
            This entry is an <b>After-sale</b> snapshot. Only changed items/blocks are shown below.
          </div>
        <?php } ?>

        <div class="accordion" id="acc_<?= (int)($row['id'] ?? 0); ?>">

          <!-- Pocket cost + Deposit -->
          <?php if ($pocketChanged) { ?>
            <?php $show = !$opened; $opened = true; ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="hPocket_<?= (int)($row['id'] ?? 0); ?>">
                <button class="accordion-button <?= $show ? '' : 'collapsed' ?>" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#cPocket_<?= (int)($row['id'] ?? 0); ?>"
                        aria-expanded="<?= $show ? 'true' : 'false' ?>">
                  Pocket cost & Deposit (changed)
                </button>
              </h2>
              <div id="cPocket_<?= (int)($row['id'] ?? 0); ?>" class="accordion-collapse collapse <?= $show ? 'show' : '' ?>">
                <div class="accordion-body">
                  <?php if (isset($systemChanged['pocket_cost'])) { ?>
                    <div class="log-line d-flex justify-content-between">
                      <div class="fw-semibold">Pocket cost</div>
                      <div>
                        <span class="text-muted"><?= amount_with_currency($systemChanged['pocket_cost']['old'] ?? 0); ?></span>
                        <span class="mx-1">→</span>
                        <b><?= amount_with_currency($systemChanged['pocket_cost']['new'] ?? 0); ?></b>
                      </div>
                    </div>
                  <?php } ?>
                  <?php if (isset($systemChanged['initial_deposit_required'])) { ?>
                    <div class="log-line d-flex justify-content-between">
                      <div class="fw-semibold">Deposit required</div>
                      <div>
                        <span class="text-muted"><?= esc($systemChanged['initial_deposit_required']['old'] ?? ''); ?></span>
                        <span class="mx-1">→</span>
                        <b><?= esc($systemChanged['initial_deposit_required']['new'] ?? ''); ?></b>
                      </div>
                    </div>
                  <?php } ?>
                  <?php if (isset($systemChanged['initial_deposit_amount'])) { ?>
                    <div class="log-line d-flex justify-content-between">
                      <div class="fw-semibold">Deposit amount</div>
                      <div>
                        <span class="text-muted"><?= amount_with_currency($systemChanged['initial_deposit_amount']['old'] ?? 0); ?></span>
                        <span class="mx-1">→</span>
                        <b><?= amount_with_currency($systemChanged['initial_deposit_amount']['new'] ?? 0); ?></b>
                      </div>
                    </div>
                  <?php } ?>
                </div>
              </div>
            </div>
          <?php } ?>

          <!-- Finance -->
          <?php if ($showFinanceBlock) { ?>
            <?php $show = !$opened; $opened = true; ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="hFin_<?= (int)($row['id'] ?? 0); ?>">
                <button class="accordion-button <?= $show ? '' : 'collapsed' ?>" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#cFin_<?= (int)($row['id'] ?? 0); ?>"
                        aria-expanded="<?= $show ? 'true' : 'false' ?>">
                  Finance
                  <?php if ($financeAppliedNow) { ?>
                    <span class="badge bg-info text-dark ms-2 log-badge">Applied</span>
                  <?php } else { ?>
                    <span class="badge bg-light text-dark ms-2 log-badge">Not applied</span>
                  <?php } ?>
                </button>
              </h2>
              <div id="cFin_<?= (int)($row['id'] ?? 0); ?>" class="accordion-collapse collapse <?= $show ? 'show' : '' ?>">
                <div class="accordion-body">

                  <div class="log-line d-flex justify-content-between">
                    <div class="fw-semibold">Finance applied</div>
                    <div>
                      <span class="text-muted"><?= esc($prevSys['finance_applied'] ?? ''); ?></span>
                      <span class="mx-1">→</span>
                      <b><?= esc($curSys['finance_applied'] ?? ''); ?></b>
                    </div>
                  </div>

                  <?php
                    $fields = [
                      'finance_company' => 'Company',
                      'financed_amount' => 'Financed amount',
                      'finance_fee' => 'Finance fee',
                      'finance_installment_amount' => 'Installment amount',
                      'finance_period' => 'Period',
                      'finance_term' => 'Term',
                    ];
                  ?>

                  <?php foreach ($fields as $k => $label) {
                    $old = $prevSys[$k] ?? null;
                    $new = $curSys[$k] ?? null;
                    $shouldShow = $financeAppliedNow || ((string)$old !== (string)$new) || ($new !== null && $new !== '');
                    if (!$shouldShow) continue;
                  ?>
                    <div class="log-line d-flex justify-content-between">
                      <div class="fw-semibold"><?= esc($label) ?></div>
                      <div>
                        <span class="text-muted"><?= $formatFinance($k, $old); ?></span>
                        <span class="mx-1">→</span>
                        <b><?= $formatFinance($k, $new); ?></b>
                      </div>
                    </div>
                  <?php } ?>

                </div>
              </div>
            </div>
          <?php } ?>

          <!-- STC (single summary lines) -->
          <?php if (!empty($stcChanged)) { ?>
            <?php
              $pvOld = (int)($prevStc['no_stc'] ?? 0) . ' × ' . amount_with_currency($prevStc['stc_rate'] ?? 0, 0) . ' = ' . amount_with_currency($prevStc['stc_price'] ?? 0);
              $pvNew = (int)($curStc['no_stc'] ?? 0) . ' × ' . amount_with_currency($curStc['stc_rate'] ?? 0, 0) . ' = ' . amount_with_currency($curStc['stc_price'] ?? 0);

              $btOld = (int)($prevStc['no_battery_stc'] ?? 0) . ' × ' . amount_with_currency($prevStc['battery_stc_rate'] ?? 0, 0) . ' = ' . amount_with_currency($prevStc['battery_stc_price'] ?? 0);
              $btNew = (int)($curStc['no_battery_stc'] ?? 0) . ' × ' . amount_with_currency($curStc['battery_stc_rate'] ?? 0, 0) . ' = ' . amount_with_currency($curStc['battery_stc_price'] ?? 0);
            ?>

            <?php $show = !$opened; $opened = true; ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="hStc_<?= (int)($row['id'] ?? 0); ?>">
                <button class="accordion-button <?= $show ? '' : 'collapsed' ?>" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#cStc_<?= (int)($row['id'] ?? 0); ?>"
                        aria-expanded="<?= $show ? 'true' : 'false' ?>">
                  STC (changed)
                </button>
              </h2>

              <div id="cStc_<?= (int)($row['id'] ?? 0); ?>" class="accordion-collapse collapse <?= $show ? 'show' : '' ?>">
                <div class="accordion-body">
                  <div class="log-line">
                    <div class="fw-semibold">PV STC</div>
                    <div class="mono text-muted"><?= esc($pvOld) ?> → <b class="text-dark"><?= esc($pvNew) ?></b></div>
                  </div>
                  <div class="log-line">
                    <div class="fw-semibold">Battery STC</div>
                    <div class="mono text-muted"><?= esc($btOld) ?> → <b class="text-dark"><?= esc($btNew) ?></b></div>
                  </div>
                </div>
              </div>
            </div>
          <?php } ?>

          <!-- Extras / Discount -->
          <?php if (!empty($itemsChanged)) { ?>
            <?php $show = !$opened; $opened = true; ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="hItems_<?= (int)($row['id'] ?? 0); ?>">
                <button class="accordion-button <?= $show ? '' : 'collapsed' ?>" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#cItems_<?= (int)($row['id'] ?? 0); ?>"
                        aria-expanded="<?= $show ? 'true' : 'false' ?>">
                  Extras & Discount (changed)
                </button>
              </h2>
              <div id="cItems_<?= (int)($row['id'] ?? 0); ?>" class="accordion-collapse collapse <?= $show ? 'show' : '' ?>">
                <div class="accordion-body">
                  <?php foreach ($itemsChanged as $it) { ?>
                    <?php
                      $status = $it['status'] ?? '';
                      $type   = $it['type'] ?? '';
                      $label  = $it['label'] ?? '—';

                      $badge = $status === 'added' ? 'bg-success'
                            : ($status === 'removed' ? 'bg-danger' : 'bg-warning text-dark');

                      $oldAmt = $it['old']['cost_inc_gst'] ?? null;
                      $newAmt = $it['new']['cost_inc_gst'] ?? null;
                    ?>
                    <div class="log-line d-flex justify-content-between align-items-center">
                      <div class="d-flex align-items-center gap-2">
                        <span class="badge <?= $badge ?> log-badge"><?= esc($status) ?></span>
                        <span class="badge bg-light text-dark log-badge"><?= esc($type) ?></span>
                        <span class="fw-semibold"><?= esc($label) ?></span>
                      </div>
                      <div>
                        <?php if ($status === 'changed') { ?>
                          <span class="text-muted"><?= amount_with_currency($oldAmt ?? 0); ?></span>
                          <span class="mx-1">→</span>
                          <b><?= amount_with_currency($newAmt ?? 0); ?></b>
                        <?php } elseif ($status === 'added') { ?>
                          <b><?= amount_with_currency($newAmt ?? 0); ?></b>
                        <?php } else { ?>
                          <span class="text-muted"><?= amount_with_currency($oldAmt ?? 0); ?></span>
                        <?php } ?>
                      </div>
                    </div>
                  <?php } ?>
                </div>
              </div>
            </div>
          <?php } ?>

          <!-- Rebates -->
          <?php if (!empty($rebatesChanged)) { ?>
            <?php $show = !$opened; $opened = true; ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="hReb_<?= (int)($row['id'] ?? 0); ?>">
                <button class="accordion-button <?= $show ? '' : 'collapsed' ?>" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#cReb_<?= (int)($row['id'] ?? 0); ?>"
                        aria-expanded="<?= $show ? 'true' : 'false' ?>">
                  Rebates (changed)
                </button>
              </h2>
              <div id="cReb_<?= (int)($row['id'] ?? 0); ?>" class="accordion-collapse collapse <?= $show ? 'show' : '' ?>">
                <div class="accordion-body">
                  <?php foreach ($rebatesChanged as $rb) { ?>
                    <?php
                      $status = $rb['status'] ?? '';
                      $badge  = $status === 'added' ? 'bg-success'
                             : ($status === 'removed' ? 'bg-danger' : 'bg-warning text-dark');

                      $oldAmt = $rb['old']['rebate_amount'] ?? null;
                      $newAmt = $rb['new']['rebate_amount'] ?? null;
                      $typeId = (int)($rb['rebate_type'] ?? 0);
                    ?>
                    <div class="log-line d-flex justify-content-between align-items-center">
                      <div class="d-flex align-items-center gap-2">
                        <span class="badge <?= $badge ?> log-badge"><?= esc($status) ?></span>
                        <span class="fw-semibold"><?= esc($rb['rebate_label'] ?? ('Rebate type #' . $typeId)); ?></span>
                      </div>
                      <div>
                        <?php if ($status === 'changed') { ?>
                          <span class="text-muted"><?= amount_with_currency($oldAmt ?? 0); ?></span>
                          <span class="mx-1">→</span>
                          <b><?= amount_with_currency($newAmt ?? 0); ?></b>
                        <?php } elseif ($status === 'added') { ?>
                          <b><?= amount_with_currency($newAmt ?? 0); ?></b>
                        <?php } else { ?>
                          <span class="text-muted"><?= amount_with_currency($oldAmt ?? 0); ?></span>
                        <?php } ?>
                      </div>
                    </div>
                  <?php } ?>
                </div>
              </div>
            </div>
          <?php } ?>

        </div><!-- /accordion -->

      <?php } ?>
    </div><!-- /card-body -->
  </div><!-- /card -->

<?php } ?>
