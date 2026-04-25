<div class="card mb-3 border-0 shadow-sm" id="leadsToolbarCard" style="border-radius:12px;">
	<div class="card-body py-2 px-3">
		<!-- Row 1: Views + Filters -->
		<div class="d-flex flex-wrap align-items-center gap-2 mb-0">
			<!-- Saved Views -->
			<div class="d-flex align-items-center gap-1">
				<div class="input-group input-group-sm" style="width:auto;min-width:180px;">
					<span class="input-group-text bg-transparent border-end-0" style="border-radius:7px 0 0 7px;padding:3px 8px;">
						<i class="ri ri-layout-grid-line text-primary" style="font-size:.78rem"></i>
					</span>
					<select id="savedViewSelect" class="form-select form-select-sm border-start-0" style="border-radius:0 7px 7px 0;min-width:140px;font-size:.76rem;padding:3px 8px;">
						<option value="">Saved Views...</option>
					</select>
				</div>
				<div class="btn-group btn-group-sm">
					<button class="btn btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius:7px;padding:4px 7px;font-size:.76rem;">
						<i class="ri ri-list-unordered" style="font-size:.78rem"></i>
					</button>
					<ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius:10px;min-width:180px;">
						<li>
							<button class="dropdown-item py-2" type="button" id="btnEditView">
								<i class="ri ri-edit-box-fill me-2 text-primary"></i>Edit view
							</button>
						</li>
						<li>
							<button class="dropdown-item py-2" id="btnDuplicateView">
								<i class="bi bi-files me-2 text-info"></i>Duplicate view
							</button>
						</li>
						<li>
							<button class="dropdown-item py-2" id="btnShareView">
								<i class="bi bi-share me-2 text-success"></i>Share view
							</button>
						</li>
						<li><hr class="dropdown-divider my-1"></li>
						<li>
							<button class="dropdown-item py-2" type="button" id="btnReorderViews">
								<i class="ri ri-list-ordered me-2 text-warning"></i>Reorder views
							</button>
						</li>
						<li>
							<button class="dropdown-item py-2" type="button" id="btnClearView">
								<i class="ri ri-eraser-fill me-2 text-secondary"></i>Clear current view
							</button>
						</li>
						<li><hr class="dropdown-divider my-1"></li>
						<li>
							<button class="dropdown-item py-2 text-danger" type="button" id="btnDeleteView">
								<i class="ri ri-delete-bin-3-line me-2"></i>Delete view
							</button>
						</li>
					</ul>
				</div>
				<button class="btn btn-primary btn-sm" id="btnNewView" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Create new view" style="border-radius:7px;padding:4px 9px;font-size:.76rem;">
					<i class="ri ri-add-line" style="font-size:.78rem"></i>
				</button>
			</div>

			<!-- Divider -->
			<div class="vr d-none d-md-block mx-1" style="height:22px;opacity:.2"></div>
			<div class="quick-filter-trigger-row">
				<button type="button" class="btn quick-filter-trigger" id="quickFilterToggle" aria-expanded="false" aria-controls="quickFilterBody" title="Quick date filters">
					<span class="quick-filter-pill" id="quickFilterCompactStatus">All Time</span>
					<span class="quick-filter-trigger-icon"><i class="ri ri-calendar-event-line"></i></span>
					<span class="quick-filter-trigger-dot"></span>
				</button>
			</div>
			<!-- Filters Section -->
			<?php if($list_key == "sales_leads"){?>
			<div class="d-flex flex-wrap align-items-center gap-2">
				<div style="min-width:200px;">
					<select
						name="filter_by_case_status"
						class="form-select form-select-sm js-select2"
						data-ajax-url="<?= base_url('ajax-request/case_status_list'); ?>"
						data-placeholder="Case status..."
						data-width="280px"
						data-allow-clear="true"
						data-render="color-dot"
						multiple>
					</select>
				</div>

				<?php
				$isFull = auth()->user()->inGroup('superadmin', 'manager');
				$userGroupId = user_group_id(auth()->user()->getGroups()[0] ?? '');
				?>
				<div class="dropdown" id="taskFilterWrap">
					<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="btnTaskFilter" style="border-radius:8px;">
						<i class="fa-solid fa-list-check me-1"></i>Tasks
						<span class="badge bg-primary rounded-pill ms-1 d-none" id="taskFilterBadge">0</span>
					</button>
					<div class="dropdown-menu p-3 shadow-sm" style="width:520px;max-width:95vw;border-radius:12px;">
						<?php if ($isFull): ?>
						<div class="mb-3">
							<label class="form-label small fw-semibold mb-1">Task Group</label>
							<select id="taskGroupSelect" class="form-select form-select-sm">
								<option value="">Select group...</option>
							</select>
						</div>
						<?php else: ?>
						<input type="hidden" id="taskGroupSelect" value="<?= (int) $userGroupId ?>">
						<?php endif; ?>

						<div class="d-flex align-items-center justify-content-between mb-2">
							<label class="form-label small fw-semibold mb-0">Task Rules</label>
							<div class="btn-group btn-group-sm" id="taskConditionToggle">
								<input type="radio" class="btn-check" name="taskCond" id="taskCondAnd" value="and">
								<label class="btn btn-outline-primary btn-xs" for="taskCondAnd">AND</label>
								<input type="radio" class="btn-check" name="taskCond" id="taskCondOr" value="or" checked>
								<label class="btn btn-outline-primary btn-xs" for="taskCondOr">OR</label>
							</div>
						</div>

						<div id="taskRulesContainer"></div>

						<div class="d-flex gap-2 mt-2">
							<button type="button" class="btn btn-sm btn-outline-primary flex-fill" id="btnAddTaskRule" disabled>
								<i class="fa-solid fa-plus me-1"></i>Add Task
							</button>
							<button type="button" class="btn btn-sm btn-primary" id="btnApplyTaskFilter">
								<i class="fa-solid fa-filter me-1"></i>Apply
							</button>
							<button type="button" class="btn btn-sm btn-outline-danger" id="btnClearTaskFilter">
								<i class="fa-solid fa-xmark"></i>
							</button>
						</div>

						<div class="text-muted mt-2" style="font-size:.68rem;line-height:1.3;" id="taskFilterHint">
							Add tasks and set each to Open or Closed. Use <b>AND</b> to require all conditions, <b>OR</b> for any.
						</div>
					</div>
				</div>
			</div>
			<?php } ?>
			
			<?php if (in_array('tags', $toolbarKeys)) {?>
			<!-- Tag Filter -->
			<div class="dropdown" id="tagFilterWrap">
				<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="btnTagFilter" style="border-radius:8px;">
					<i class="fas fa-tags me-1 text-primary"></i>Tags
					<span class="badge bg-primary rounded-pill ms-1 d-none" id="tagFilterBadge">0</span>
				</button>
				<div class="dropdown-menu p-3 shadow-sm" style="width:360px;max-width:95vw;border-radius:12px;">
					<div class="mb-2 fw-semibold small text-dark"><i class="fas fa-tags me-1 text-primary"></i>Filter by Tags</div>
					<div id="tagFilterChips" class="d-flex flex-wrap gap-1 mb-3"></div>
					<div class="d-flex gap-2">
						<button type="button" class="btn btn-sm btn-primary flex-fill" id="btnApplyTagFilter"><i class="fas fa-filter me-1"></i>Apply</button>
						<button type="button" class="btn btn-sm btn-outline-danger" id="btnClearTagFilter"><i class="fas fa-xmark"></i></button>
					</div>
					<div class="text-muted mt-2" style="font-size:.66rem;line-height:1.3">Click tags to select. Shows leads with <b>any</b> selected tag.</div>
				</div>
			</div>
			<?php } ?>

			<?php if($list_key == "sales_leads"){?>

			<?php
			$_db = db_connect();
			$_deptGroups = $_db->table('groups g')
				->distinct()->select('g.id, g.display_name')
				->join('individual_status s', 's.role_id = g.id AND s.is_active = 1')
				->orderBy('g.display_name')->get()->getResultArray();
			$_indStatuses = $_db->table('individual_status')
				->select('id, role_id, status_name, status_color')
				->where('is_active', 1)
				->orderBy('role_id')->orderBy('display_order')->get()->getResultArray();
			?>

			<?php if (!empty($_deptGroups) && in_array('department_filter', $toolbarKeys)): ?>
			<div class="dropdown" id="deptFilterWrap">
				<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" style="border-radius:8px;">
					<i class="fas fa-building me-1 text-primary"></i>Dept
					<span class="badge bg-primary rounded-pill ms-1 d-none" id="deptFilterBadge">0</span>
				</button>
				<div class="dropdown-menu p-3 shadow-sm" style="width:360px;max-width:95vw;border-radius:12px;">
					<div class="mb-2 fw-semibold small text-dark"><i class="fas fa-building me-1 text-primary"></i>Filter by Department</div>
					<div id="deptFilterChips" class="d-flex flex-wrap gap-1 mb-3"></div>
					<div class="d-flex gap-2">
						<button type="button" class="btn btn-sm btn-primary flex-fill" id="btnApplyDeptFilter"><i class="fas fa-filter me-1"></i>Apply</button>
						<button type="button" class="btn btn-sm btn-outline-danger" id="btnClearDeptFilter"><i class="fas fa-xmark"></i></button>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<?php if (!empty($_indStatuses) && in_array('individual_status_filter', $toolbarKeys)): ?>
			<div class="dropdown" id="indStatusFilterWrap">
				<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" style="border-radius:8px;">
					<i class="fas fa-clipboard-list me-1 text-primary"></i>Status
					<span class="badge bg-primary rounded-pill ms-1 d-none" id="indStatusFilterBadge">0</span>
				</button>
				<div class="dropdown-menu p-3 shadow-sm" style="width:420px;max-width:95vw;border-radius:12px;">
					<div class="mb-2 fw-semibold small text-dark"><i class="fas fa-clipboard-list me-1 text-primary"></i>Filter by Individual Status</div>
					<div class="mb-2">
						<select id="indStatusRoleSelect" class="form-select form-select-sm" style="font-size:.76rem">
							<option value="">All Roles</option>
							<?php foreach ($_deptGroups as $_dg): ?>
							<option value="<?= (int)$_dg['id'] ?>"><?= esc($_dg['display_name']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div id="indStatusFilterChips" class="d-flex flex-wrap gap-1 mb-3" style="max-height:200px;overflow-y:auto"></div>
					<div class="d-flex gap-2">
						<button type="button" class="btn btn-sm btn-primary flex-fill" id="btnApplyIndStatusFilter"><i class="fas fa-filter me-1"></i>Apply</button>
						<button type="button" class="btn btn-sm btn-outline-danger" id="btnClearIndStatusFilter"><i class="fas fa-xmark"></i></button>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<?php } ?>

			<!-- Right-side actions -->
			<div class="ms-auto d-flex align-items-center gap-2">
				<div id="dtSortUI" class="d-flex align-items-center gap-2">
					<span class="badge bg-light text-dark border" data-role="sort-status" style="font-size:.7rem;border-radius:6px;">
						Sort: default
					</span>
					<div class="dropdown">
						<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" style="border-radius:8px;">
							<i class="fa fa-sort me-1"></i>Sort
						</button>
						<div class="dropdown-menu dropdown-menu-end p-3 dt-sort-menu shadow-sm" style="border-radius:12px;min-width:220px;">
							<div class="mb-2">
								<label class="form-label small mb-1 fw-semibold">Column</label>
								<select class="form-select form-select-sm" data-role="sort-col"></select>
							</div>
							<div class="mb-3">
								<label class="form-label small mb-1 fw-semibold">Direction</label>
								<select class="form-select form-select-sm" data-role="sort-dir">
									<option value="asc">Ascending</option>
									<option value="desc">Descending</option>
								</select>
							</div>
							<div class="d-flex gap-2">
								<button class="btn btn-sm btn-primary flex-fill" data-role="sort-apply">Apply</button>
								<button class="btn btn-sm btn-outline-secondary flex-fill" data-role="sort-reset">Reset</button>
							</div>
						</div>
					</div>
				</div>

				<div class="vr d-none d-md-block mx-1" style="height:28px;opacity:.2"></div>

				<div class="btn-group btn-group-sm" role="group">
					<?php if (in_array('add_lead', $toolbarKeys)) {?>
					<button type="button" class="btn btn-primary lead_action" data-action="Add" data-lead_id="" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Add new lead" style="border-radius:8px 0 0 8px;">
						<i class="icon-base ri ri-add-box-fill"></i>
					</button>
					<?php } ?>
					<?php if (in_array('interaction_board', $toolbarKeys)) {?>
					<a href="<?php echo base_url('followup/queue');?>" class="btn btn-outline-primary" target="_blank" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Interaction board">
						<i class="fa-solid fa-clipboard-list"></i>
					</a>
					<?php } ?>
					<button type="button" class="btn btn-outline-primary" id="btnAdvanceSearch" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Advanced search">
						<i class="fa-brands fa-searchengin"></i>
					</button>
					<button type="button" class="btn btn-outline-secondary" id="btnResetFilters" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Reset all filters">
						<i class="icon-base ri ri-refresh-line"></i>
					</button>
					<?php if (in_array('import_leads', $toolbarKeys) || in_array('export_leads', $toolbarKeys)) {?>
					<div class="btn-group btn-group-sm" role="group">
						<button id="btnGroupDrop1" type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="border-radius:0 8px 8px 0;">
							<i class="icon-base ri ri-file-excel-2-fill"></i>
						</button>
						<div class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="btnGroupDrop1" style="border-radius:10px;">
							<?php if (in_array('import_leads', $toolbarKeys)) {?>
							<a href="<?php echo base_url('leads/import');?>" class="dropdown-item py-2"><i class="ri ri-upload-2-line me-2"></i>Import</a>
							<?php } ?>
							<?php if (in_array('export_leads', $toolbarKeys)) {?>
							<a class="dropdown-item py-2" href="javascript:void(0);"><i class="ri ri-download-2-line me-2"></i>Export</a>
							<?php } ?>
						</div>
					</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>
