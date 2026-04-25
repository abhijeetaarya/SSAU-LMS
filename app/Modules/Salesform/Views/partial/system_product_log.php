<?php
/**
 * System Product Log (Upgraded)
 *
 * Expects:
 *   $arData['arLogs'] = [
 *     [
 *       'action' => 'A|U|D',
 *       'action_text' => 'Added|Updated|Deleted',
 *       'created_at' => '...',
 *       'added_by' => '...',
 *       'summary' => '...',
 *       'before' => array|null,
 *       'after' => array|null,
 *       'diff' => array,
 *       'hide_fields' => array,
 *     ],
 *   ]
 */
$arLogs = $arData['arLogs'] ?? [];

$isHiddenField = function($k, $hideFields){
  if (in_array($k, $hideFields, true)) return true;
  if (preg_match('/(_at|_by)$/', $k)) return true;
  if (preg_match('/_id$/', $k)) return true;
  return false;
};

$prettyLabel = function($k){
  return ucwords(str_replace('_',' ', (string)$k));
};


$badge = [
  'A' => 'bg-success',
  'U' => 'bg-warning text-dark',
  'D' => 'bg-danger',
];


?>

<div class="card shadow-sm rounded-3">
  <div class="card-body">

    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
      <div class="d-flex gap-2 align-items-center">
        <span class="fw-semibold">System Log</span>
        <span class="text-muted small">(Products)</span>
      </div>

      <div class="d-flex gap-2 align-items-center">
        <select class="form-select form-select-sm" id="syslogAction" style="width:160px;">
          <option value="">All actions</option>
          <option value="A">Added</option>
          <option value="U">Updated</option>
          <option value="D">Deleted</option>
        </select>
        <input type="text" class="form-control form-control-sm" id="syslogSearch" style="width:240px;" placeholder="Search product/brand/size/model/user...">
        <button class="btn btn-sm btn-outline-secondary" type="button" id="syslogClear">Clear</button>
      </div>
    </div>

    <div class="small text-muted mb-2" id="syslogCount"></div>

    <?php if (empty($arLogs)): ?>
      <div class="alert alert-light border mb-0">No logs found.</div>
    <?php else: ?>

      <div class="accordion" id="syslogAcc">
        <?php foreach ($arLogs as $i => $r):
          if (!empty($r['skip'])) { continue; }
          $a = $r['action'] ?? '-';
          $rowId = 'syslog_' . $i;
          $collapseId = 'syslog_c_' . $i;

          $before = $r['before'] ?? null;
          $after  = $r['after'] ?? null;
          $diff   = $r['diff'] ?? [];
          $hideFields = $r['hide_fields'] ?? [];
          $summary = trim((string)($r['summary'] ?? ''));
          $created = $r['created_at'] ?? '';
          $user    = $r['added_by'] ?? '';
          $titleLine = '';
          if (is_array($after) && !empty($after['_identity_line'])) $titleLine = $after['_identity_line'];
          elseif (is_array($before) && !empty($before['_identity_line'])) $titleLine = $before['_identity_line'];
        ?>
          <div class="accordion-item syslog-row"
               data-action="<?= esc($a) ?>"
               data-search="<?= esc(strtolower($titleLine . ' ' . $summary . ' ' . $user)) ?>">
            <h2 class="accordion-header" id="<?= esc($rowId) ?>">
              <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId) ?>" aria-expanded="false" aria-controls="<?= esc($collapseId) ?>">
                <div class="w-100 d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge <?= esc($badge[$a] ?? 'bg-secondary') ?>"><?= esc($r['action_text'] ?? $a) ?></span>
                    <span class="fw-semibold"><?= esc($titleLine ?: '-') ?></span>
                  </div>
                  <div class="text-muted small d-flex flex-wrap gap-3 justify-content-end">
                    <?php if ($summary == ''): ?>
                      <span class="text-body small"><span class="text-muted">Summary:</span> <?= esc($summary) ?></span>
                    <?php endif; ?>
                    <span><span class="text-muted">By</span> <?= esc($user ?: '-') ?></span>
                    <span><?= esc(function_exists('datetime_display') ? datetime_display($created) : $created) ?></span>
                  </div>
                </div>
              </button>
            </h2>

            <div id="<?= esc($collapseId) ?>" class="accordion-collapse collapse" aria-labelledby="<?= esc($rowId) ?>" data-bs-parent="#syslogAcc">
              <div class="accordion-body">

                <?php if ($a === 'U'): ?>
                  <?php if (!empty($diff)): ?>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle">
                        <thead class="table-light">
                          <tr>
                            <th style="width: 200px;">Field</th>
                            <th>Before</th>
                            <th>After</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($diff as $d): ?>
                            <tr>
                              <td class="fw-semibold"><?= esc($d['label'] ?? $d['field'] ?? '-') ?></td>
                              <td><?= esc((string)($d['before'] ?? '')) ?></td>
                              <td><?= esc((string)($d['after'] ?? '')) ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php else: ?>
                    <div class="alert alert-light border mb-0">No material changes.</div>
                  <?php endif; ?>

                <?php elseif ($a === 'A'): ?>
                  <?php if (is_array($after)): ?>
                    <div class="fw-semibold mb-2">Added values</div>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle">
                        <tbody>
                          <?php foreach ($after as $k => $v):
                            if ($k === '_identity_line') continue;
                            if ($isHiddenField($k, $hideFields)) continue;
                          ?>
                            <tr>
                              <td class="text-muted" style="width:220px;"><?= esc($prettyLabel($k)) ?></td>
                              <td><?= esc(is_scalar($v) ? (string)$v : '') ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php else: ?>
                    <div class="alert alert-light border mb-0">Nothing to show.</div>
                  <?php endif; ?>

                <?php elseif ($a === 'D'): ?>
                  <?php if (is_array($before)): ?>
                    <div class="fw-semibold mb-2">Deleted values</div>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle">
                        <tbody>
                          <?php foreach ($before as $k => $v):
                            if ($k === '_identity_line') continue;
                            if ($isHiddenField($k, $hideFields)) continue;
                          ?>
                            <tr>
                              <td class="text-muted" style="width:220px;"><?= esc($prettyLabel($k)) ?></td>
                              <td><?= esc(is_scalar($v) ? (string)$v : '') ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php else: ?>
                    <div class="alert alert-light border mb-0">Nothing to show.</div>
                  <?php endif; ?>

                <?php else: ?>
                  <div class="alert alert-light border mb-0">Unsupported action.</div>
                <?php endif; ?>

              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>

  </div>
</div>

<script>
(function(){
  var $rows = document.querySelectorAll('.syslog-row');
  var $count = document.getElementById('syslogCount');
  var $act = document.getElementById('syslogAction');
  var $q = document.getElementById('syslogSearch');
  var $clear = document.getElementById('syslogClear');

  function apply(){
    var act = ($act.value || '').toLowerCase();
    var q = ($q.value || '').toLowerCase().trim();
    var shown = 0;

    $rows.forEach(function(r){
      var ra = (r.getAttribute('data-action') || '').toLowerCase();
      var rs = (r.getAttribute('data-search') || '');
      var ok = true;
      if (act && ra !== act) ok = false;
      if (ok && q && rs.indexOf(q) === -1) ok = false;
      r.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });

    if ($count) $count.textContent = shown + ' record(s) shown';
  }

  if ($act) $act.addEventListener('change', apply);
  if ($q) $q.addEventListener('input', apply);
  if ($clear) $clear.addEventListener('click', function(){
    $act.value = '';
    $q.value = '';
    apply();
  });

  apply();
})();
</script>
