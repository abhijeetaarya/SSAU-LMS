<?php
$currentStatus = (int)($arInfo['status'] ?? 0);
$isHoldCancel  = in_array($currentStatus, [2, 3]);
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="sale_detail">
<div class="card border shadow-sm">
	<div class="sf-section-header">
		<div class="sf-section-title">Sale Details</div>
	</div>
	<div class="card-body sf-fields">

		<!-- Row 1: Reference + Sale date -->
		<div class="sf-row-4">
			<div class="sf-field">
				<label>Quotation No.</label>
				<input type="text" name="quotation_no" value="<?= esc($arInfo['quotation_no'] ?? '') ?>" class="form-control form-control-sm">
				<div class="invalid-feedback d-block" data-field="quotation_no"></div>
			</div>
			<?php if($arInfo['agree_no'] ?? ""): ?>
			<div class="sf-field">
				<label>Agreement No.</label>
				<input type="text" name="agree_no" value="<?= esc($arInfo['agree_no'] ?? '') ?>" class="form-control form-control-sm">
				<div class="invalid-feedback d-block" data-field="agree_no"></div>
			</div>
			<?php endif; ?>
			<div class="sf-field">
				<label>Sale Date</label>
				<input type="text" name="sale_date" value="<?= esc(date_display($arInfo['sale_date'] ?? '')) ?>" class="form-control form-control-sm js-date" autocomplete="off">
				<div class="invalid-feedback d-block" data-field="sale_date"></div>
			</div>
			<div class="sf-field">
				<label>Sales Rep</label>
				<select name="sales_rep_id" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<?php foreach($arSalesReps ?? [] as $rep): ?>
					<option value="<?= (int) $rep['id'] ?>" <?= (!empty($arInfo) && ($arInfo['sales_rep_id'] ?? '') == $rep['id']) ? 'selected' : '' ?>><?= esc($rep['name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="sales_rep_id"></div>
			</div>
			<div class="sf-field">
				<label>Welcome Call Date</label>
				<input type="text" name="welcome_call_date" value="<?= esc(date_display($arInfo['welcome_call_date'] ?? '')) ?>" class="form-control form-control-sm js-date" autocomplete="off">
				<div class="invalid-feedback d-block" data-field="welcome_call_date"></div>
			</div>
			<div class="sf-field">
				<label>Paper Work Received</label>
				<input type="text" name="paper_work_date" value="<?= esc(date_display($arInfo['paper_work_date'] ?? '')) ?>" class="form-control form-control-sm js-date" autocomplete="off">
				<div class="invalid-feedback d-block" data-field="paper_work_date"></div>
			</div>
		
			
			<div class="sf-field">
				<label>Case Status</label>
				<select name="case_status" id="sd_case_status" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<?php foreach($arCaseStatus ?? [] as $cs): ?>
					<option value="<?= (int) $cs['id'] ?>" <?= ($currentStatus == $cs['id']) ? 'selected' : '' ?>><?= esc($cs['case_status']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="case_status"></div>
				<div id="sd_status_msg" class="mt-1" style="font-size:.75rem"></div>
			</div>
		</div>

		<!-- Row: Department + Department Status + My Status -->
		<?php
		$myRoleId  = $currentRoleId ?? 0;
		$isManager = !empty($isManager);
		$myCurrentStatusId = (int)($myCurrentStatusId ?? 0);
		?>

		<?php if ($isManager): ?>
		<!-- Manager/Superadmin: Department + editable Dept Status dropdown -->
		<div class="sf-row-4">
			<div class="sf-field">
				<label>Department</label>
				<select id="sd_dept_role" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<?php foreach($arDeptGroups ?? [] as $dg): ?>
					<option value="<?= (int)$dg['id'] ?>" <?= (($arInfo['dept_role_id'] ?? '') == $dg['id']) ? 'selected' : '' ?>><?= esc($dg['display_name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div id="sd_dept_msg" class="mt-1" style="font-size:.75rem"></div>
			</div>
			<div class="sf-field">
				<label>Department Status</label>
				<div class="d-flex align-items-center gap-2">
					<span class="ind-status-dot" id="sd_dept_status_dot" style="background:<?= esc($arInfo['dept_status_color'] ?: '#ccc') ?>"></span>
					<select id="sd_dept_status_select" class="form-select form-select-sm" style="flex:1">
						<option value="">-- Select department first --</option>
					</select>
				</div>
				<div id="ind_status_msg" class="mt-1" style="font-size:.75rem"></div>
			</div>
		</div>

		<!-- All roles' current statuses (badges) -->
		<?php if (!empty($leadRoleStatuses)): ?>
		<div class="d-flex flex-wrap gap-2 mt-2 mb-1" id="sd_all_role_badges">
			<?php foreach ($leadRoleStatuses as $rs):
				// Skip the current department role (already shown as dropdown above)
				if ((int)($rs['role_id'] ?? 0) === (int)($arInfo['dept_role_id'] ?? 0)) continue;
			?>
			<div class="ind-role-badge" data-role-id="<?= (int)($rs['role_id'] ?? 0) ?>">
				<span class="ind-role-label"><?= esc($rs['role_name'] ?? '') ?></span>
				<span class="ind-role-status" style="background:<?= esc($rs['status_color'] ?: '#6c757d') ?>"><?= esc($rs['status_name'] ?? '—') ?></span>
				<?php if (!empty($rs['updated_by_name'])): ?>
				<span class="ind-role-meta">by <?= esc($rs['updated_by_name']) ?></span>
				<?php endif; ?>
			</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<!-- Collapsible status change log -->
		<div class="mt-2">
			<button type="button" class="btn btn-sm btn-outline-secondary" id="sd_toggle_log" style="font-size:.72rem;border-radius:6px;padding:3px 12px">
				<i class="fas fa-history me-1"></i> View History
			</button>
			<div id="sd_status_log" style="display:none;max-height:250px;overflow-y:auto;margin-top:8px"></div>
		</div>

		<?php else: ?>
		<!-- Regular user: Department + readonly badge + My Status -->
		<div class="sf-row-4">
			<div class="sf-field">
				<label>Department</label>
				<select id="sd_dept_role" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<?php foreach($arDeptGroups ?? [] as $dg): ?>
					<option value="<?= (int)$dg['id'] ?>" <?= (($arInfo['dept_role_id'] ?? '') == $dg['id']) ? 'selected' : '' ?>><?= esc($dg['display_name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div id="sd_dept_msg" class="mt-1" style="font-size:.75rem"></div>
			</div>
			<div class="sf-field">
				<label>Department Status</label>
				<div id="sd_dept_status_badge">
					<?php if (!empty($arInfo['dept_status_name'])): ?>
					<span class="badge" style="background:<?= esc($arInfo['dept_status_color'] ?: '#6c757d') ?>;color:#fff;font-size:.76rem;padding:5px 12px;border-radius:6px"><?= esc($arInfo['dept_status_name']) ?></span>
					<?php else: ?>
					<span class="text-muted" style="font-size:.78rem">Not set</span>
					<?php endif; ?>
				</div>
			</div>
			<?php if (!empty($arIndividualStatus)): ?>
			<div class="sf-field">
				<label>My Status</label>
				<div class="d-flex align-items-center gap-2">
					<span class="ind-status-dot" id="ind_color_dot" style="background:<?php
						$dotColor = '#ccc';
						foreach ($arIndividualStatus as $is) { if ((int)$is['id'] === $myCurrentStatusId) { $dotColor = $is['status_color'] ?: '#6c757d'; break; } }
						echo esc($dotColor);
					?>"></span>
					<select id="ind_status_select" class="form-select form-select-sm" style="flex:1">
						<option value="">-- Select --</option>
						<?php foreach ($arIndividualStatus as $is): ?>
						<option value="<?= (int)$is['id'] ?>" data-color="<?= esc($is['status_color'] ?: '#6c757d') ?>" data-remark="<?= (int)$is['allow_remark'] ?>" <?= ($myCurrentStatusId == (int)$is['id']) ? 'selected' : '' ?>><?= esc($is['status_name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div id="ind_status_msg" class="mt-1" style="font-size:.75rem"></div>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<!-- Hold / Cancel: History + Add remark -->
		<div id="sd_hold_cancel_panel" style="<?= $isHoldCancel ? '' : 'display:none' ?>">
			<hr class="my-3">
			<div class="row g-3">
				<!-- Timeline -->
				<div class="col-md-7">
					<div class="d-flex align-items-center justify-content-between mb-2">
						<h6 class="mb-0" style="font-size:.82rem;font-weight:700"><i class="fas fa-history me-1 text-muted"></i> Status History</h6>
					</div>
					<div id="sd_timeline" style="max-height:260px;overflow-y:auto;padding-right:4px">
						<div class="text-muted text-center py-3" style="font-size:.78rem"><i class="fas fa-spinner fa-spin me-1"></i>Loading...</div>
					</div>
				</div>
				<!-- Add remark form -->
				<div class="col-md-5">
					<h6 class="mb-2" style="font-size:.82rem;font-weight:700"><i class="fas fa-plus-circle me-1 text-muted"></i> Add Update</h6>
					<div class="p-3" style="background:#f8f9fa;border-radius:10px;border:1px solid #e9ecef">
						<div class="mb-2">
							<textarea id="sd_remark_text" class="form-control form-control-sm" rows="3" placeholder="Enter reason / update..."></textarea>
						</div>
						<div class="d-flex justify-content-end">
							<button type="button" class="btn btn-sm btn-primary" id="sd_add_remark_btn">
								<i class="fas fa-paper-plane me-1"></i> Submit
							</button>
						</div>
						<div id="sd_remark_msg" class="mt-2" style="font-size:.75rem"></div>
					</div>
				</div>
			</div>
		</div>

		<!-- ── Post-Installer Team (PIT) ── -->
		<hr class="my-3">
		<div class="sf-sub-title">Post-Installer Team</div>

		<?php
		$pitId   = (int)($arInfo['post_installer_id'] ?? 0);
		$pitDone = (int)($arInfo['post_installer_completed'] ?? 0);
		$pitName = $arInfo['post_installer_name'] ?? '';
		?>

		<div class="row g-3 align-items-end mb-3">
			<div class="col-md-3">
				<label class="form-label" style="font-size:.76rem;font-weight:600">Assign PIT</label>
				<select id="pit_user_select" class="form-select form-select-sm">
					<option value="">-- Select --</option>
					<?php foreach($arPitUsers ?? [] as $pu): ?>
					<option value="<?= (int)$pu['id'] ?>" data-name="<?= esc($pu['name']) ?>" <?= ($pitId == $pu['id']) ? 'selected' : '' ?>><?= esc($pu['name']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-auto">
				<button type="button" class="btn btn-sm btn-primary" id="pit_assign_btn" style="border-radius:8px;font-size:.74rem">
					<i class="fas fa-user-plus me-1"></i> Assign
				</button>
				<button type="button" class="btn btn-sm btn-outline-danger" id="pit_unassign_btn" style="border-radius:8px;font-size:.74rem;<?= $pitId > 0 ? '' : 'display:none' ?>">
					<i class="fas fa-user-minus me-1"></i> Unassign
				</button>
				<button type="button" class="btn btn-sm btn-success" id="pit_complete_btn" style="border-radius:8px;font-size:.74rem;<?= ($pitId > 0 && !$pitDone) ? '' : 'display:none' ?>">
					<i class="fas fa-check-circle me-1"></i> Mark Completed
				</button>
			</div>
			<div class="col-md-auto">
				<div id="pit_action_msg" style="font-size:.75rem"></div>
			</div>
		</div>

		<!-- Dynamic status banner -->
		<div id="pit_status_banner" class="mb-3" style="<?= $pitId > 0 ? '' : 'display:none' ?>">
			<div class="d-flex align-items-center gap-2 p-2 px-3" id="pit_banner_inner" style="border-radius:8px;font-size:.78rem;background:<?= $pitDone ? '#d1fae5' : '#fef3c7' ?>;color:<?= $pitDone ? '#065f46' : '#92400e' ?>">
				<i class="fas <?= $pitDone ? 'fa-check-circle' : 'fa-clock' ?>" id="pit_banner_icon"></i>
				<span id="pit_banner_text">Assigned to <strong><?= esc($pitName) ?></strong> — <?= $pitDone ? 'Completed' : 'In Progress' ?></span>
			</div>
		</div>

		<!-- PIT Assignment Log -->
		<div id="pit_log_wrap" style="max-height:220px;overflow-y:auto"></div>

	</div>
</div>
</div>
</div>

<style>
/* Status log */
.sd-log-item{display:flex;gap:10px;padding:8px 0;border-bottom:1px solid #f0f1f3;font-size:.78rem}
.sd-log-item:last-child{border-bottom:none}
.sd-log-icon{width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.58rem;flex-shrink:0;color:#fff}
.sd-log-icon.dept{background:#8b5cf6}
.sd-log-icon.status{background:#3b82f6}
.sd-log-body{flex:1;min-width:0}
.sd-log-head{display:flex;align-items:center;justify-content:space-between;gap:6px}
.sd-log-user{font-weight:600;color:#1e293b;font-size:.76rem}
.sd-log-time{font-size:.66rem;color:#94a3b8}
.sd-log-desc{font-size:.74rem;color:#475569;margin-top:2px}

/* Individual status */
.ind-status-dot{width:12px;height:12px;border-radius:50%;flex-shrink:0;border:1px solid rgba(0,0,0,.1)}
.ind-role-badge{display:inline-flex;align-items:center;gap:0;border-radius:8px;overflow:hidden;font-size:.72rem;border:1px solid #e5e7eb}
.ind-role-label{padding:4px 10px;background:#f8f9fa;font-weight:600;color:#475569}
.ind-role-status{padding:4px 10px;color:#fff;font-weight:600}
.ind-role-meta{padding:4px 8px;font-size:.65rem;color:#94a3b8;background:#f8f9fa}

/* PIT log */
.pit-log-item{display:flex;gap:10px;padding:8px 0;border-bottom:1px solid #f0f1f3;font-size:.78rem}
.pit-log-item:last-child{border-bottom:none}
.pit-log-icon{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.6rem;flex-shrink:0;color:#fff}
.pit-log-icon.assigned{background:#3b82f6}
.pit-log-icon.completed{background:#10b981}
.pit-log-icon.active{background:#f59e0b}
.pit-log-body{flex:1;min-width:0}
.pit-log-dates{display:flex;gap:12px;font-size:.7rem;color:#94a3b8;margin-top:2px}

.sd-tl-item{display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f0f1f3}
.sd-tl-item:last-child{border-bottom:none}
.sd-tl-avatar{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:700;color:#fff;flex-shrink:0}
.sd-tl-avatar.hold{background:#f59e0b}
.sd-tl-avatar.cancel{background:#ef4444}
.sd-tl-avatar.other{background:#6366f1}
.sd-tl-body{flex:1;min-width:0}
.sd-tl-head{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:2px}
.sd-tl-name{font-weight:600;font-size:.78rem;color:#1e293b}
.sd-tl-date{font-size:.68rem;color:#94a3b8}
.sd-tl-status{display:inline-block;font-size:.65rem;font-weight:600;padding:1px 8px;border-radius:99px}
.sd-tl-status.hold{background:#fef3c7;color:#92400e}
.sd-tl-status.cancel{background:#fee2e2;color:#991b1b}
.sd-tl-status.other{background:#e0e7ff;color:#3730a3}
.sd-tl-reason{font-size:.78rem;color:#475569;margin-top:3px;line-height:1.4}
.sd-tl-empty{text-align:center;padding:20px;color:#94a3b8;font-size:.8rem}
</style>

<script>
(function(){
	var sel     = document.getElementById('sd_case_status');
	var msgEl   = document.getElementById('sd_status_msg');
	var panel   = document.getElementById('sd_hold_cancel_panel');
	var leadId  = window.SF_LEAD_ID || $('[name="lead_id"]').val();
	var prevVal = sel ? sel.value : '';

	if (!sel) return;

	// ── Status change handler ──
	sel.addEventListener('change', function(){
		var status = parseInt(sel.value);
		if (!status || !leadId) return;

		if (status === 2 || status === 3) {
			$.confirm({
				title: (status === 2 ? 'Hold' : 'Cancel') + ' Reason',
				content: '<form class="formName">'
					+ '<div class="form-group">'
					+ '<label class="form-label mb-1" style="font-size:.8rem;font-weight:600">Reason</label>'
					+ '<textarea name="reason" class="form-control" placeholder="Enter your remarks" rows="4"></textarea>'
					+ '</div>'
					+ '</form>',
				type: (status === 2 ? 'orange' : 'red'),
				theme: 'modern',
				closeIcon: true,
				animation: 'scale',
				buttons: {
					formSubmit: {
						text: 'Submit',
						btnClass: (status === 2 ? 'btn-warning' : 'btn-danger'),
						action: function () {
							var reason = this.$content.find('[name="reason"]').val();
							if (!reason || !reason.trim()) {
								$.alert('Please provide a valid reason.');
								return false;
							}
							postStatusChange(status, reason.trim());
						}
					},
					cancel: {
						text: 'Cancel',
						btnClass: 'btn-secondary',
						action: function () { sel.value = prevVal; }
					}
				},
				onContentReady: function () {
					var jc = this;
					this.$content.find('form').on('submit', function (e) {
						e.preventDefault();
						jc.$$formSubmit.trigger('click');
					});
				}
			});
		} else {
			postStatusChange(status, '');
		}
	});

	function postStatusChange(status, reason) {
		$.ajax({
			type: 'POST',
			url: BASE_URL + '/salesform-api/change_case_status',
			data: { lead_id: leadId, status: status, reason: reason },
			dataType: 'json',
			beforeSend: function(){ if (msgEl) msgEl.innerHTML = '<span class="text-muted">Saving...</span>'; },
			success: function(res) {
				if (res.error === 'No') {
					prevVal = String(status);
					if (msgEl) msgEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>' + (res.message || 'Updated') + '</span>';
					setTimeout(function(){ if(msgEl) msgEl.innerHTML = ''; }, 4000);
					togglePanel(status);
				} else {
					sel.value = prevVal;
					if (msgEl) msgEl.innerHTML = '<span class="text-danger">' + (res.message || 'Failed') + '</span>';
				}
			},
			error: function() {
				sel.value = prevVal;
				if (msgEl) msgEl.innerHTML = '<span class="text-danger">Request failed</span>';
			}
		});
	}

	// ── Show/hide hold-cancel panel ──
	function togglePanel(status) {
		var show = (parseInt(status) === 2 || parseInt(status) === 3);
		if (panel) panel.style.display = show ? '' : 'none';
		if (show) loadHistory();
	}

	// ── Load timeline history ──
	function loadHistory() {
		var $tl = $('#sd_timeline');
		$tl.html('<div class="text-muted text-center py-3" style="font-size:.78rem"><i class="fas fa-spinner fa-spin me-1"></i>Loading...</div>');

		$.post(BASE_URL + '/salesform-api/status_history', { lead_id: leadId }, function(res) {
			if (res.error !== 'No' || !res.rows || !res.rows.length) {
				$tl.html('<div class="sd-tl-empty"><i class="fas fa-inbox me-1"></i>No history yet</div>');
				return;
			}
			var html = '';
			res.rows.forEach(function(r) {
				var st = parseInt(r.status);
				var cls = st === 2 ? 'hold' : (st === 3 ? 'cancel' : 'other');
				var initials = (r.user_name || 'S').substring(0, 2).toUpperCase();
				var statusLabel = r.case_status || ('Status ' + st);

				html += '<div class="sd-tl-item">'
					+ '<div class="sd-tl-avatar ' + cls + '">' + escH(initials) + '</div>'
					+ '<div class="sd-tl-body">'
					+ '<div class="sd-tl-head">'
					+ '<span class="sd-tl-name">' + escH(r.user_name || 'System') + '</span>'
					+ '<span class="sd-tl-date">' + escH(r.reason_date || '') + '</span>'
					+ '</div>'
					+ '<span class="sd-tl-status ' + cls + '">' + escH(statusLabel) + '</span>'
					+ (r.reason ? '<div class="sd-tl-reason">' + escH(r.reason) + '</div>' : '')
					+ '</div>'
					+ '</div>';
			});
			$tl.html(html);
		}, 'json');
	}

	// ── Add remark ──
	$('#sd_add_remark_btn').on('click', function() {
		var reason = $.trim($('#sd_remark_text').val());
		var $msg   = $('#sd_remark_msg');

		if (!reason) {
			$msg.html('<span class="text-danger">Please enter a reason.</span>');
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true);
		$msg.html('<span class="text-muted">Saving...</span>');

		$.post(BASE_URL + '/salesform-api/add_status_remark', { lead_id: leadId, reason: reason }, function(res) {
			$btn.prop('disabled', false);
			if (res.error === 'No') {
				$('#sd_remark_text').val('');
				$msg.html('<span class="text-success"><i class="fas fa-check me-1"></i>' + (res.message || 'Added') + '</span>');
				setTimeout(function(){ $msg.html(''); }, 3000);
				loadHistory();
			} else {
				$msg.html('<span class="text-danger">' + (res.message || 'Failed') + '</span>');
			}
		}, 'json').fail(function(){
			$btn.prop('disabled', false);
			$msg.html('<span class="text-danger">Request failed</span>');
		});
	});

	function escH(s) {
		return $('<span>').text(s || '').html();
	}

	// Initial load if hold/cancel
	if (parseInt(prevVal) === 2 || parseInt(prevVal) === 3) {
		loadHistory();
	}

	// ── Department Change ──
	var $deptSel    = $('#sd_dept_role');
	var $deptMsg    = $('#sd_dept_msg');
	var $indMsg     = $('#ind_status_msg');
	var isManager   = <?= !empty($isManager) ? 'true' : 'false' ?>;

	// Department change — all roles
	$deptSel.on('change', function() {
		var deptRoleId = $(this).val();
		$deptMsg.html('<span class="text-muted">Saving...</span>');

		$.post(BASE_URL + '/salesform-api/change_department', { lead_id: leadId, dept_role_id: deptRoleId || 0 }, function(res) {
			if (res.error === 'No') {
				$deptMsg.html('<span class="text-success"><i class="fas fa-check-circle me-1"></i>' + (res.message || 'Updated') + '</span>');
				setTimeout(function(){ $deptMsg.html(''); }, 4000);
				if (window.refreshDeptLog) window.refreshDeptLog();

				if (isManager) {
					// Reload dept status dropdown options
					loadDeptStatusOptions(deptRoleId);
				} else {
					// Update read-only badge
					if (res.status_name) {
						$('#sd_dept_status_badge').html('<span class="badge" style="background:' + escH(res.status_color || '#6c757d') + ';color:#fff;font-size:.76rem;padding:5px 12px;border-radius:6px">' + escH(res.status_name) + '</span>');
					} else {
						$('#sd_dept_status_badge').html('<span class="text-muted" style="font-size:.78rem">Not set</span>');
					}
				}
			} else {
				$deptMsg.html('<span class="text-danger">' + (res.message || 'Failed') + '</span>');
			}
		}, 'json').fail(function(){ $deptMsg.html('<span class="text-danger">Request failed</span>'); });
	});

	// ── Manager: Dept Status dropdown (AJAX loaded) ──
	function loadDeptStatusOptions(deptRoleId) {
		var $sel = $('#sd_dept_status_select');
		var $dot = $('#sd_dept_status_dot');
		if (!$sel.length) return;

		if (!deptRoleId) {
			$sel.html('<option value="">-- Select department first --</option>');
			$dot.css('background', '#ccc');
			return;
		}

		$sel.html('<option value="">Loading...</option>');
		$.post(BASE_URL + '/salesform-api/dept_status_options', { dept_role_id: deptRoleId, lead_id: leadId }, function(res) {
			var html = '<option value="">-- Select --</option>';
			(res.statuses || []).forEach(function(s) {
				var sel = (parseInt(s.id) === parseInt(res.selected_id)) ? ' selected' : '';
				html += '<option value="' + s.id + '" data-color="' + escH(s.status_color || '#6c757d') + '" data-remark="' + (s.allow_remark || 0) + '"' + sel + '>' + escH(s.status_name) + '</option>';
			});
			$sel.html(html);
			// Update dot color
			var curColor = $sel.find('option:selected').data('color') || '#ccc';
			$dot.css('background', curColor);
		}, 'json');
	}

	// Manager: dept status change → save as individual status for that role
	$('#sd_dept_status_select').on('change', function() {
		var statusId = parseInt($(this).val());
		var deptRoleId = parseInt($deptSel.val());
		if (!statusId || !deptRoleId || !leadId) return;

		var $opt  = $(this).find('option:selected');
		var color = $opt.data('color') || '#6c757d';
		var needRemark = parseInt($opt.data('remark')) === 1;

		if (needRemark) {
			$.confirm({
				title: 'Add Remark',
				content: '<form><div class="form-group"><label class="form-label mb-1" style="font-size:.8rem;font-weight:600">Remark</label><textarea name="remark" class="form-control" placeholder="Enter remark..." rows="3"></textarea></div></form>',
				type: 'blue', theme: 'modern', closeIcon: true, animation: 'scale',
				buttons: {
					submit: { text: 'Save', btnClass: 'btn-primary', action: function() {
						var remark = this.$content.find('[name="remark"]').val();
						if (!remark || !remark.trim()) { $.alert('Remark is required.'); return false; }
						saveDeptStatus(statusId, remark.trim(), color, deptRoleId);
					}},
					cancel: { text: 'Cancel', btnClass: 'btn-secondary' }
				}
			});
		} else {
			saveDeptStatus(statusId, '', color, deptRoleId);
		}
	});

	function saveDeptStatus(statusId, remark, color, roleId) {
		$indMsg.html('<span class="text-muted">Saving...</span>');
		$.post(BASE_URL + '/salesform-api/save_individual_status', {
			lead_id: leadId, status_id: statusId, remark: remark, role_id: roleId
		}, function(res) {
			if (res.error === 'No') {
				$('#sd_dept_status_dot').css('background', res.status_color || color);
				$indMsg.html('<span class="text-success"><i class="fas fa-check-circle me-1"></i>' + (res.message || 'Updated') + '</span>');
				setTimeout(function(){ $indMsg.html(''); }, 4000);
				if (window.refreshDeptLog) window.refreshDeptLog();
				// Update the role badge for this role
				updateRoleBadge(roleId, res.status_name || '', res.status_color || color);
			} else {
				$indMsg.html('<span class="text-danger">' + (res.message || 'Failed') + '</span>');
			}
		}, 'json').fail(function(){ $indMsg.html('<span class="text-danger">Request failed</span>'); });
	}

	function updateRoleBadge(roleId, statusName, statusColor) {
		var $badge = $('#sd_all_role_badges .ind-role-badge[data-role-id="' + roleId + '"]');
		if ($badge.length) {
			$badge.find('.ind-role-status').text(statusName || '—').css('background', statusColor || '#6c757d');
		}
	}

	// ── Regular user: My Status ──
	$('#ind_status_select').on('change', function() {
		var statusId = parseInt($(this).val());
		if (!statusId || !leadId) return;

		var $opt  = $(this).find('option:selected');
		var color = $opt.data('color') || '#6c757d';
		var needRemark = parseInt($opt.data('remark')) === 1;

		function doSave(remark) {
			$indMsg.html('<span class="text-muted">Saving...</span>');
			$.post(BASE_URL + '/salesform-api/save_individual_status', {
				lead_id: leadId, status_id: statusId, remark: remark
			}, function(res) {
				if (res.error === 'No') {
					$('#ind_color_dot').css('background', res.status_color || color);
					$indMsg.html('<span class="text-success"><i class="fas fa-check-circle me-1"></i>' + (res.message || 'Updated') + '</span>');
					setTimeout(function(){ $indMsg.html(''); }, 4000);
					if (window.refreshDeptLog) window.refreshDeptLog();
					// Update dept status badge if dept matches my role
					var deptRoleId = parseInt($deptSel.val());
					if (deptRoleId && deptRoleId === <?= $myRoleId ?>) {
						$('#sd_dept_status_badge').html('<span class="badge" style="background:' + escH(res.status_color || color) + ';color:#fff;font-size:.76rem;padding:5px 12px;border-radius:6px">' + escH(res.status_name || '') + '</span>');
					}
				} else {
					$indMsg.html('<span class="text-danger">' + (res.message || 'Failed') + '</span>');
				}
			}, 'json').fail(function(){ $indMsg.html('<span class="text-danger">Request failed</span>'); });
		}

		if (needRemark) {
			$.confirm({
				title: 'Add Remark',
				content: '<form><div class="form-group"><label class="form-label mb-1" style="font-size:.8rem;font-weight:600">Remark</label><textarea name="remark" class="form-control" placeholder="Enter remark..." rows="3"></textarea></div></form>',
				type: 'blue', theme: 'modern', closeIcon: true, animation: 'scale',
				buttons: {
					submit: { text: 'Save', btnClass: 'btn-primary', action: function() {
						var remark = this.$content.find('[name="remark"]').val();
						if (!remark || !remark.trim()) { $.alert('Remark is required.'); return false; }
						doSave(remark.trim());
					}},
					cancel: { text: 'Cancel', btnClass: 'btn-secondary' }
				}
			});
		} else {
			doSave('');
		}
	});

	// Initial load: if manager and dept is set, load dept status options
	if (isManager && $deptSel.val()) {
		loadDeptStatusOptions($deptSel.val());
	}

	// ── Status Change Log ──
	var logLoaded = false;
	$('#sd_toggle_log').on('click', function() {
		var $log = $('#sd_status_log');
		if ($log.is(':visible')) {
			$log.slideUp(200);
			$(this).html('<i class="fas fa-history me-1"></i> View History');
		} else {
			$log.slideDown(200);
			$(this).html('<i class="fas fa-times me-1"></i> Hide History');
			if (!logLoaded) loadStatusLog();
		}
	});

	function loadStatusLog() {
		var $log = $('#sd_status_log');
		$log.html('<div class="text-muted text-center py-3" style="font-size:.78rem"><i class="fas fa-spinner fa-spin me-1"></i>Loading...</div>');

		$.post(BASE_URL + '/salesform-api/dept_status_log', { lead_id: leadId }, function(res) {
			logLoaded = true;
			if (res.error !== 'No' || !res.rows || !res.rows.length) {
				$log.html('<div class="text-muted text-center py-3" style="font-size:.78rem"><i class="fas fa-inbox me-1"></i>No history yet</div>');
				return;
			}
			var html = '';
			res.rows.forEach(function(r) {
				var isDept = r.action === 'department_changed';
				var cls = isDept ? 'dept' : 'status';
				var icon = isDept ? 'fa-exchange-alt' : 'fa-tag';

				html += '<div class="sd-log-item">'
					+ '<div class="sd-log-icon ' + cls + '"><i class="fas ' + icon + '"></i></div>'
					+ '<div class="sd-log-body">'
					+ '<div class="sd-log-head">'
					+ '<span class="sd-log-user">' + escH(r.user_name || 'System') + '</span>'
					+ '<span class="sd-log-time">' + escH(r.created_at || '') + '</span>'
					+ '</div>'
					+ '<div class="sd-log-desc">' + escH(r.description || '') + '</div>'
					+ '</div>'
					+ '</div>';
			});
			$log.html(html);
		}, 'json');
	}

	// Refresh log after dept/status changes
	window.refreshDeptLog = function() {
		if (logLoaded) loadStatusLog();
	};

	// ── Post-Installer Team (PIT) ──
	var $pitMsg     = $('#pit_action_msg');
	var $pitBanner  = $('#pit_status_banner');
	var $pitInner   = $('#pit_banner_inner');
	var $pitIcon    = $('#pit_banner_icon');
	var $pitText    = $('#pit_banner_text');
	var $pitUnassign = $('#pit_unassign_btn');
	var $pitComplete = $('#pit_complete_btn');

	function pitUpdateUI(state, name) {
		// state: 'none' | 'assigned' | 'completed'
		if (state === 'none') {
			$pitBanner.hide();
			$pitUnassign.hide();
			$pitComplete.hide();
			$('#pit_user_select').val('');
		} else if (state === 'assigned') {
			$pitBanner.show();
			$pitInner.css({ background: '#fef3c7', color: '#92400e' });
			$pitIcon.attr('class', 'fas fa-clock');
			$pitText.html('Assigned to <strong>' + escH(name) + '</strong> — In Progress');
			$pitUnassign.show();
			$pitComplete.show();
		} else if (state === 'completed') {
			$pitBanner.show();
			$pitInner.css({ background: '#d1fae5', color: '#065f46' });
			$pitIcon.attr('class', 'fas fa-check-circle');
			$pitText.html('Assigned to <strong>' + escH(name) + '</strong> — Completed');
			$pitUnassign.show();
			$pitComplete.hide();
		}
	}

	function pitAction(url, data, successCb) {
		$pitMsg.html('<span class="text-muted">Processing...</span>');
		$.post(url, data, function(res) {
			if (res.error === 'No') {
				$pitMsg.html('<span class="text-success"><i class="fas fa-check-circle me-1"></i>' + (res.message || 'Done') + '</span>');
				setTimeout(function(){ $pitMsg.html(''); }, 4000);
				loadPitLog();
				if (successCb) successCb(res);
			} else {
				$pitMsg.html('<span class="text-danger">' + (res.message || 'Failed') + '</span>');
			}
		}, 'json').fail(function(){ $pitMsg.html('<span class="text-danger">Request failed</span>'); });
	}

	// Assign
	$('#pit_assign_btn').on('click', function() {
		var pitUserId = $('#pit_user_select').val();
		var pitName   = $('#pit_user_select option:selected').data('name') || '';
		if (!pitUserId) { $pitMsg.html('<span class="text-danger">Select a PIT user first.</span>'); return; }
		$.confirm({
			title: 'Assign Post-Installer',
			content: 'Assign this lead to <strong>' + escH(pitName) + '</strong>?',
			type: 'blue',
			theme: 'modern',
			buttons: {
				confirm: {
					text: 'Yes, Assign',
					btnClass: 'btn-primary',
					action: function() {
						pitAction(BASE_URL + '/salesform-api/pit_assign', { lead_id: leadId, post_installer_id: pitUserId }, function() {
							pitUpdateUI('assigned', pitName);
						});
					}
				},
				cancel: { text: 'Cancel', btnClass: 'btn-secondary' }
			}
		});
	});

	// Unassign
	$('#pit_unassign_btn').on('click', function() {
		$.confirm({
			title: 'Unassign Post-Installer',
			content: 'Are you sure you want to unassign this lead from the post-installer?',
			type: 'red',
			theme: 'modern',
			buttons: {
				confirm: {
					text: 'Yes, Unassign',
					btnClass: 'btn-danger',
					action: function() {
						pitAction(BASE_URL + '/salesform-api/pit_unassign', { lead_id: leadId }, function() {
							pitUpdateUI('none', '');
						});
					}
				},
				cancel: { text: 'Cancel', btnClass: 'btn-secondary' }
			}
		});
	});

	// Mark completed
	$('#pit_complete_btn').on('click', function() {
		var pitName = $('#pit_user_select option:selected').data('name') || $pitText.find('strong').text() || '';
		$.confirm({
			title: 'Mark Completed',
			content: 'Mark as completed? An email notification will be sent.',
			type: 'green',
			theme: 'modern',
			buttons: {
				confirm: {
					text: 'Yes, Complete',
					btnClass: 'btn-success',
					action: function() {
						pitAction(BASE_URL + '/salesform-api/pit_mark_completed', { lead_id: leadId }, function() {
							pitUpdateUI('completed', pitName);
						});
					}
				},
				cancel: { text: 'Cancel', btnClass: 'btn-secondary' }
			}
		});
	});

	// PIT Log
	function loadPitLog() {
		var $wrap = $('#pit_log_wrap');
		$.post(BASE_URL + '/salesform-api/pit_log', { lead_id: leadId }, function(res) {
			if (res.error !== 'No' || !res.rows || !res.rows.length) {
				$wrap.html('');
				return;
			}
			var html = '';
			res.rows.forEach(function(r) {
				var isActive = !r.completed_on;
				var cls = isActive ? 'active' : 'completed';
				var icon = isActive ? 'fa-clock' : 'fa-check';

				html += '<div class="pit-log-item">'
					+ '<div class="pit-log-icon ' + cls + '"><i class="fas ' + icon + '"></i></div>'
					+ '<div class="pit-log-body">'
					+ '<div><strong>' + escH(r.assigned_by_name || 'System') + '</strong> assigned'
					+ (isActive ? ' <span class="badge bg-warning text-dark" style="font-size:.6rem">Active</span>' : ' <span class="badge bg-success" style="font-size:.6rem">Completed</span>')
					+ '</div>'
					+ '<div class="pit-log-dates">'
					+ '<span><i class="fas fa-calendar-plus me-1"></i>' + escH(r.assigned_on || '') + '</span>'
					+ (r.completed_on ? '<span><i class="fas fa-calendar-check me-1"></i>' + escH(r.completed_on) + '</span>' : '')
					+ '</div>'
					+ '</div>'
					+ '</div>';
			});
			$wrap.html(html);
		}, 'json');
	}

	loadPitLog();
})();
</script>
