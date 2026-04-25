<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<?php
	$groupTitle = esc($groupMeta['title'] ?? ucfirst($group));
	$groupStatus = $groupMeta['status'] ?? 'active';
?>
<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.sticky-actions {
	position: sticky; bottom: 0; background: rgba(255,255,255,.97);
	border-top: 1px solid #e9ecef; padding: 14px 12px; z-index: 10;
	backdrop-filter: blur(4px);
}
.perm-card { border: 1px solid #eee; border-radius: 10px; padding: 10px 12px; transition: border-color .15s, box-shadow .15s; }
.perm-card:hover { border-color: #c5cad0; box-shadow: 0 1px 4px rgba(0,0,0,.04); }
.perm-card.is-checked { border-color: #a8d4ff; background: #f0f7ff; }
.perm-muted { font-size: 12px; color: #6c757d; }
.pill { border-radius: 999px; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
.module-tab { border-radius: 8px !important; font-size: 13px; padding: 6px 14px; }
.module-tab.active { font-weight: 600; }
.toolbar-card { border: 1px solid #e9ecef; border-radius: 12px; }
.progress-thin { height: 6px; border-radius: 3px; }
.save-indicator { display: none; }
</style>

<div class="container-fluid py-3">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h4 class="mb-1">
				Permission Matrix
				<?php if ($groupStatus === 'inactive'): ?>
				<span class="badge bg-label-warning stat-pill rounded-pill ms-1">Inactive</span>
				<?php endif; ?>
			</h4>
			<div class="text-muted">
				Configure which permissions the <b><?= $groupTitle ?></b>
				<span class="acl-code">(<?= esc($group) ?>)</span> group can access.
				Check a permission to grant it; dependencies are auto-selected.
			</div>
		</div>
		<div class="d-flex gap-2">
			<a class="btn btn-sm btn-outline-danger" href="<?= site_url('acl/groups') ?>">
				<i class="fas fa-arrow-left me-1"></i>Back to Groups
			</a>
		</div>
	</div>

	<!-- Stats Row -->
	<div class="row g-3 mb-3">
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px">Assigned / Total</div>
					<div class="d-flex align-items-center gap-2 mt-1">
						<h5 class="mb-0">
							<span id="globalAssigned"><?= $totalAssigned ?></span>
							<span class="text-muted fw-normal" style="font-size:14px">/ <?= $totalPerms ?></span>
						</h5>
					</div>
					<div class="progress progress-thin mt-2">
						<div class="progress-bar bg-primary" id="globalProgress"
							 style="width: <?= $totalPerms > 0 ? round(($totalAssigned / $totalPerms) * 100) : 0 ?>%"></div>
					</div>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px">Modules</div>
					<h5 class="mb-0 mt-1"><?= count($buckets) ?></h5>
					<div class="text-muted mt-1" style="font-size:12px">Grouped by first segment of permission name</div>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px">Dependencies</div>
					<h5 class="mb-0 mt-1"><?= count($deps) ?></h5>
					<div class="text-muted mt-1" style="font-size:12px">Auto-selected when a parent permission is checked</div>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-6">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted" style="font-size:12px">Current Module</div>
					<h5 class="mb-0 mt-1" id="currentModuleLabel">-</h5>
					<div class="text-muted mt-1" style="font-size:12px">
						<span id="moduleChecked">0</span> of <span id="moduleTotal">0</span> selected
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Toolbar -->
	<div class="card toolbar-card mb-3">
		<div class="card-body d-flex gap-2 flex-wrap align-items-center py-2">
			<div class="position-relative flex-grow-1" style="max-width: 340px;">
				<i class="fas fa-search position-absolute" style="left:10px; top:50%; transform:translateY(-50%); color:#adb5bd;"></i>
				<input class="form-control form-control-sm" id="matrixSearch" placeholder="Filter permissions (e.g. leads.view)" style="padding-left:32px;">
			</div>
			<div class="vr d-none d-md-block"></div>
			<button class="btn btn-sm btn-outline-primary" id="selectAllModule" type="button">
				<i class="fas fa-check-square me-1"></i>Select All
			</button>
			<button class="btn btn-sm btn-outline-secondary" id="clearAllModule" type="button">
				<i class="far fa-square me-1"></i>Clear All
			</button>
			<div class="vr d-none d-md-block"></div>
			<span class="badge bg-dark pill" id="selectedCount">0 selected</span>
			<span class="badge bg-label-warning pill" title="When you check a permission, its required dependencies are automatically selected">
				<i class="fas fa-link me-1"></i>Auto-deps
			</span>
			<span class="save-indicator badge bg-success pill" id="saveIndicator">
				<i class="fas fa-check me-1"></i>Saved
			</span>
		</div>
	</div>

	<!-- Module Tabs -->
	<ul class="nav nav-pills gap-1 mb-3 flex-wrap" id="moduleTabs">
		<?php $first = true; foreach ($buckets as $module => $items):
			$moduleAssigned = count(array_intersect(array_keys($items), $assigned));
		?>
		<li class="nav-item">
			<button class="nav-link module-tab <?= $first ? 'active' : '' ?>"
					data-module="<?= esc($module) ?>"
					data-total="<?= count($items) ?>"
					type="button">
				<?= esc(ucfirst($module)) ?>
				<span class="badge bg-secondary pill ms-1 module-count" data-module="<?= esc($module) ?>"><?= $moduleAssigned ?>/<?= count($items) ?></span>
			</button>
		</li>
		<?php $first = false; endforeach; ?>
	</ul>

	<!-- Permission Panels -->
	<form id="matrixForm">
		<?= csrf_field() ?>
		<div id="modulePanels">
			<?php $first = true; foreach ($buckets as $module => $items): ?>
			<div class="card module-panel border <?= $first ? '' : 'd-none' ?>" data-module="<?= esc($module) ?>">
				<div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center">
					<div>
						<b class="text-capitalize"><?= esc($module) ?></b>
						<span class="text-muted ms-1" style="font-size:13px">&mdash; <?= count($items) ?> permissions</span>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input toggle-module-all" type="checkbox" id="toggleAll_<?= esc($module) ?>" data-module="<?= esc($module) ?>">
						<label class="form-check-label" style="font-size:13px" for="toggleAll_<?= esc($module) ?>">Toggle all</label>
					</div>
				</div>
				<div class="card-body">
					<div class="row g-2">
						<?php foreach ($items as $name => $meta): ?>
						<?php
							$id = 'p_' . str_replace(['.','_'], '-', $name);
							$isChecked = in_array($name, $assigned ?? [], true);
						?>
						<div class="col-md-6 perm-row" data-text="<?= esc(strtolower($name . ' ' . ($meta['description'] ?? ''))) ?>">
							<div class="perm-card <?= $isChecked ? 'is-checked' : '' ?>">
								<div class="form-check">
									<input class="form-check-input perm-checkbox" type="checkbox"
										   name="permissions[]" value="<?= esc($name) ?>"
										   id="<?= esc($id) ?>" <?= $isChecked ? 'checked' : '' ?>>
									<label class="form-check-label w-100" for="<?= esc($id) ?>">
										<div class="d-flex justify-content-between align-items-start">
											<div>
												<div class="acl-code"><b><?= esc($name) ?></b></div>
												<?php if (!empty($meta['description'])): ?>
												<div class="perm-muted"><?= esc($meta['description']) ?></div>
												<?php endif; ?>
											</div>
											<span class="badge bg-label-info pill dep-badge d-none" style="font-size:10px">
												<i class="fas fa-link me-1"></i>dep
											</span>
										</div>
									</label>
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="sticky-actions d-flex justify-content-between align-items-center">
					<div class="text-muted" style="font-size:13px">
						<span class="module-checked-count" data-module="<?= esc($module) ?>">0</span> of <?= count($items) ?> selected in <b><?= esc(ucfirst($module)) ?></b>
					</div>
					<button class="btn btn-primary saveMatrixBtn" type="button">
						<i class="fas fa-save me-1"></i>Save Matrix
					</button>
				</div>
			</div>
			<?php $first = false; endforeach; ?>
		</div>
	</form>
</div>

<script>
const deps = <?= json_encode($deps ?? [], JSON_UNESCAPED_SLASHES) ?>;
const totalPerms = <?= $totalPerms ?>;
let activeModule = $('#moduleTabs .nav-link.active').data('module') || '';

function idOf(p) { return 'p_' + p.replaceAll('.','-').replaceAll('_','-'); }

// --- Counts ---
function updateCount() {
	const panel = $('.module-panel[data-module="'+activeModule+'"]');
	const checked = panel.find('.perm-checkbox:checked').length;
	const total   = panel.find('.perm-checkbox').length;

	$('#selectedCount').text(checked + ' selected');
	$('#moduleChecked').text(checked);
	$('#moduleTotal').text(total);

	// Module tab badge
	$('.module-count[data-module="'+activeModule+'"]').text(checked + '/' + total);
	$('.module-checked-count[data-module="'+activeModule+'"]').text(checked);

	// Toggle-all switch state
	$('#toggleAll_' + activeModule).prop('checked', checked === total && total > 0);

	// Global stats
	const globalChecked = $('.perm-checkbox:checked').length;
	$('#globalAssigned').text(globalChecked);
	const pct = totalPerms > 0 ? Math.round((globalChecked / totalPerms) * 100) : 0;
	$('#globalProgress').css('width', pct + '%');

	// Update all tab badges (not just active)
	$('#moduleTabs .nav-link').each(function() {
		const mod = $(this).data('module');
		const mPanel = $('.module-panel[data-module="'+mod+'"]');
		const mChecked = mPanel.find('.perm-checkbox:checked').length;
		const mTotal = mPanel.find('.perm-checkbox').length;
		$('.module-count[data-module="'+mod+'"]').text(mChecked + '/' + mTotal);
	});
}

function updateCurrentModuleLabel() {
	$('#currentModuleLabel').text(activeModule.charAt(0).toUpperCase() + activeModule.slice(1));
}

// --- Search ---
function applySearch() {
	const q = ($('#matrixSearch').val() || '').toLowerCase();
	const panel = $('.module-panel[data-module="'+activeModule+'"]');
	panel.find('.perm-row').each(function() {
		const t = ($(this).data('text') || '');
		$(this).toggle(t.indexOf(q) !== -1);
	});
}

// --- Card highlight ---
function updateCardHighlight(checkbox) {
	$(checkbox).closest('.perm-card').toggleClass('is-checked', checkbox.checked);
}

// --- Tab switch ---
$('#moduleTabs').on('click', '.nav-link', function() {
	$('#moduleTabs .nav-link').removeClass('active');
	$(this).addClass('active');
	activeModule = $(this).data('module');
	$('.module-panel').addClass('d-none');
	$('.module-panel[data-module="'+activeModule+'"]').removeClass('d-none');
	$('#matrixSearch').val('');
	applySearch();
	updateCount();
	updateCurrentModuleLabel();
});

$('#matrixSearch').on('input', function() { applySearch(); });

// --- Checkbox change + dependencies ---
$(document).on('change', '.perm-checkbox', function() {
	updateCardHighlight(this);

	if (this.checked) {
		const perm = this.value;
		(deps[perm] || []).forEach(req => {
			const el = document.getElementById(idOf(req));
			if (el && !el.checked) {
				el.checked = true;
				updateCardHighlight(el);
				$(el).closest('.perm-row').find('.dep-badge').removeClass('d-none');
			}
		});
	}
	updateCount();
});

// --- Select / Clear all in module ---
$('#selectAllModule').on('click', function() {
	const panel = $('.module-panel[data-module="'+activeModule+'"]');
	panel.find('.perm-row:visible .perm-checkbox').each(function() {
		if (!this.checked) {
			this.checked = true;
			updateCardHighlight(this);
			$(this).trigger('change');
		}
	});
});

$('#clearAllModule').on('click', function() {
	const panel = $('.module-panel[data-module="'+activeModule+'"]');
	panel.find('.perm-checkbox').each(function() {
		this.checked = false;
		updateCardHighlight(this);
	});
	panel.find('.dep-badge').addClass('d-none');
	updateCount();
});

// --- Toggle-all switch per module ---
$(document).on('change', '.toggle-module-all', function() {
	const mod = $(this).data('module');
	const panel = $('.module-panel[data-module="'+mod+'"]');
	const checked = this.checked;

	panel.find('.perm-checkbox').each(function() {
		this.checked = checked;
		updateCardHighlight(this);
	});
	if (!checked) panel.find('.dep-badge').addClass('d-none');
	updateCount();
});

// --- Save ---
$(document).on('click', '.saveMatrixBtn', function () {
	const $btn = $(this);
	const origText = $btn.html();
	$btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');

	const data = $('#matrixForm').serialize();

	$.ajax({
		url: '<?= site_url("acl/matrix/" . $group . "/ajax") ?>',
		type: 'POST',
		dataType: 'json',
		data: data,
		success: function(res) {
			show_success_alert(res.message || 'Saved');
			$('#saveIndicator').fadeIn(200).delay(2000).fadeOut(400);
		},
		error: function(xhr) {
			show_error_alert('Save failed');
			console.log(xhr.responseText);
		},
		complete: function() {
			$btn.prop('disabled', false).html(origText);
		}
	});
});

// --- Init ---
updateCount();
updateCurrentModuleLabel();
</script>

<?= $this->endSection() ?>
