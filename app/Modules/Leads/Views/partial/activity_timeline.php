<?php
/**
 * activity_timeline.php
 * Required: $leadId (int), $logs (array)
 */
$metaDecode = function($raw){
	if (is_array($raw)) return $raw;
	if (is_string($raw) && $raw !== '') { $j = json_decode($raw, true); return is_array($j) ? $j : []; }
	return [];
};
$prettyModule = function($m){ return $m === 'follow_up' ? 'Follow-up' : ucfirst(str_replace('_',' ',(string)$m)); };
$dotColor = function($module, $action, $meta){
	if ($module === 'follow_up') {
		$st = strtolower(trim((string)($meta['follow_status'] ?? '')));
		return ($action === 'closed' || $st === 'close') ? '#10b981' : 'var(--bs-primary,#696cff)';
	}
	if ($action === 'deleted') return '#ef4444';
	if ($action === 'created') return '#10b981';
	return 'var(--bs-secondary-color,#9ca3af)';
};
?>
<style>
.atl-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.atl-title{font-size:.9rem;font-weight:700;color:var(--bs-heading-color,#1a2332)}
.atl-title small{font-size:.7rem;font-weight:500;color:var(--bs-secondary-color,#667085);margin-left:6px}
.atl-line{position:relative;padding-left:32px}
.atl-line::before{content:'';position:absolute;left:11px;top:0;bottom:0;width:2px;background:var(--bs-border-color,#e5e7eb);border-radius:1px}
.atl-item{position:relative;margin-bottom:8px}
.atl-dot{position:absolute;left:-32px;top:10px;width:22px;height:22px;border-radius:50%;background:var(--bs-body-bg,#fff);border:2px solid var(--bs-secondary-color,#9ca3af);display:flex;align-items:center;justify-content:center;z-index:1}
.atl-dot i{font-size:.58rem}
.atl-card{border:1px solid var(--bs-border-color,#f0f1f3);border-radius:8px;padding:8px 10px;background:var(--bs-body-bg,#fff);transition:border-color .1s}
.atl-card:hover{border-color:var(--bs-border-color,#d4d8e1)}
.atl-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:6px}
.atl-card-title{font-size:.78rem;font-weight:600;color:var(--bs-heading-color,#1a2332);line-height:1.3}
.atl-card-meta{display:flex;flex-wrap:wrap;gap:4px;align-items:center;margin-top:3px;font-size:.66rem;color:var(--bs-secondary-color,#667085)}
.atl-card-meta .badge{font-size:.6rem;font-weight:600;padding:2px 6px;border-radius:4px}
.atl-badge-mod{background:rgba(var(--bs-primary-rgb),.08);color:var(--bs-primary,#696cff)}
.atl-badge-act{background:var(--bs-tertiary-bg,#f3f4f6);color:var(--bs-body-color,#374151)}
.atl-badge-actor{background:rgba(16,185,129,.08);color:#047857}
.atl-badge-actor.customer{background:rgba(59,130,246,.08);color:#1d4ed8}
.atl-badge-actor.system{background:rgba(107,114,128,.12);color:#4b5563}
.atl-fu-meta{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}
.atl-fu-meta .badge{font-size:.62rem;padding:2px 6px;border-radius:4px}
.atl-remarks{font-size:.74rem;color:var(--bs-body-color,#374151);margin-top:4px;line-height:1.4;padding:4px 8px;background:var(--bs-tertiary-bg,#f9fafb);border-radius:5px}
.atl-changes{margin-top:6px;border-top:1px dashed var(--bs-border-color,#e5e7eb);padding-top:6px}
.atl-chg-row{display:flex;gap:8px;align-items:baseline;padding:3px 0;font-size:.72rem}
.atl-chg-row:not(:last-child){border-bottom:1px solid var(--bs-border-color,#f5f5f5)}
.atl-chg-field{min-width:100px;color:var(--bs-secondary-color,#667085);font-weight:500;flex-shrink:0}
.atl-chg-vals{flex:1;display:flex;align-items:center;gap:4px;flex-wrap:wrap}
.atl-pill{display:inline-block;padding:1px 7px;border-radius:4px;font-size:.68rem;border:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-body-bg,#fff);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.atl-pill.old{text-decoration:line-through;opacity:.6}
.atl-arrow{color:var(--bs-secondary-color,#9ca3af);font-size:.6rem;flex-shrink:0}
.atl-empty{text-align:center;padding:24px 12px;color:var(--bs-secondary-color,#9ca3af);font-size:.8rem}
.atl-empty i{font-size:1.2rem;display:block;margin-bottom:4px;opacity:.3}

@media(max-width:576px){
  .atl-line{padding-left:26px}
  .atl-line::before{left:8px}
  .atl-dot{left:-26px;width:18px;height:18px}
  .atl-dot i{font-size:.5rem}
  .atl-card{padding:7px 8px}
  .atl-chg-row{flex-direction:column;gap:2px}
  .atl-chg-field{min-width:0}
  .atl-card-top{flex-direction:column;gap:3px}
}

[data-bs-theme=dark] .atl-card{background:var(--bs-body-bg,#25213a);border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .atl-card:hover{border-color:var(--bs-border-color,#5a5680)}
[data-bs-theme=dark] .atl-dot{background:var(--bs-body-bg,#25213a)}
[data-bs-theme=dark] .atl-remarks{background:var(--bs-tertiary-bg,#383352)}
[data-bs-theme=dark] .atl-pill{background:var(--bs-tertiary-bg,#383352);border-color:var(--bs-border-color,#4a4666)}
</style>

<div class="atl-head">
	<div class="atl-title">Timeline<small>Lead #<?= (int)$leadId ?></small></div>
</div>

<?php if (empty($logs)): ?>
<div class="atl-empty"><i class="fas fa-stream"></i>No activities recorded yet</div>
<?php else: ?>
<div class="atl-line">
<?php foreach ($logs as $row):
	$ic      = activity_icon($row);
	$module  = $row['module'] ?? 'system';
	$action  = $row['action'] ?? 'updated';
	$meta    = $metaDecode($row['meta'] ?? []);
	$changes = $meta['changes'] ?? [];
	$title   = $row['title'] ?? ($module.' '.$action);

	if ($module === 'follow_up') {
		$st = trim((string)($meta['follow_status'] ?? ''));
		$title = ($action === 'closed' || strtolower($st) === 'close')
			? 'Follow-up closed' . ($st ? " ({$st})" : '')
			: 'Follow-up added' . ($st ? " ({$st})" : '');
	}

	$actorType = strtolower((string)($row['actor_type'] ?? ($meta['_actor']['type'] ?? '')));
	$who  = trim((string)($row['actor_name'] ?? ($meta['_actor']['name'] ?? '')));
	if ($who === '') {
		$who = $row['performed_by_name'] ?: ($row['performed_role'] ?: ($row['performed_by'] ? 'User #'.$row['performed_by'] : 'System'));
	}
	$time = $row['created_at'] ?? '';
	$dot  = $dotColor($module, $action, $meta);

	$fuStatus = trim((string)($meta['follow_status'] ?? ''));
	$nextAt   = trim((string)($meta['next_action_at'] ?? ''));
	$remarks  = trim((string)($meta['remarks'] ?? ''));
	$met      = trim((string)($meta['met_status'] ?? ''));
?>
<div class="atl-item" data-module="<?= esc($module) ?>" data-action="<?= esc($action) ?>">
	<div class="atl-dot" style="border-color:<?= esc($dot) ?>">
		<i class="<?= esc($ic['icon'] ?? 'fas fa-circle') ?> <?= esc($ic['class'] ?? 'text-secondary') ?>"></i>
	</div>
	<div class="atl-card">
		<div class="atl-card-top">
			<div>
				<div class="atl-card-title"><?= esc($title) ?></div>
				<div class="atl-card-meta">
					<span class="badge atl-badge-mod"><?= esc($prettyModule($module)) ?></span>
					<span class="badge atl-badge-act"><?= esc($action) ?></span>
					<?php if ($actorType !== ''): ?><span class="badge atl-badge-actor <?= esc($actorType) ?>"><?= esc(ucfirst($actorType)) ?></span><?php endif; ?>
					<span><?= esc($who) ?></span>
					<span>·</span>
					<span><?= $time ? datetime_display(esc($time)) : '—' ?></span>
				</div>
			</div>
		</div>
		<?php if ($module === 'follow_up'): ?>
		<div class="atl-fu-meta">
			<?php if ($fuStatus !== ''): ?><span class="badge bg-label-primary"><?= esc($fuStatus) ?></span><?php endif; ?>
			<?php if ($nextAt !== ''): ?><span class="badge bg-label-warning"><i class="fas fa-calendar-check me-1"></i>Next: <?= esc($nextAt) ?></span><?php endif; ?>
			<?php if ($met !== ''): ?><span class="badge bg-label-secondary">Met: <?= esc($met) ?></span><?php endif; ?>
		</div>
		<?php if ($remarks !== ''): ?>
		<div class="atl-remarks"><?= esc($remarks) ?></div>
		<?php endif; ?>
		<?php endif; ?>
		<?php if (!empty($changes) && is_array($changes)): ?>
		<div class="atl-changes">
			<?php foreach ($changes as $c):
				$field = (string)($c['field'] ?? '');
				$oldV = $c['old_value'] ?? null;
				$newV = $c['new_value'] ?? null;
				$oldShow = ($oldV === null || $oldV === '') ? '—' : (is_scalar($oldV) ? (string)$oldV : json_encode($oldV));
				$newShow = ($newV === null || $newV === '') ? '—' : (is_scalar($newV) ? (string)$newV : json_encode($newV));
			?>
			<div class="atl-chg-row">
				<div class="atl-chg-field"><?= esc($field) ?></div>
				<div class="atl-chg-vals">
					<span class="atl-pill old"><?= esc($oldShow) ?></span>
					<span class="atl-arrow"><i class="fas fa-arrow-right"></i></span>
					<span class="atl-pill"><?= esc($newShow) ?></span>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
