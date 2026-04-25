<div class="row">
	<div class="col-md-12 col-lg-12">
		<?php echo form_open('tasks/task_form_post', 'id="offcanvas_form"');?>
		<?= csrf_field() ?>
		<input type="hidden" name="action" value="<?php echo esc($action); ?>"/>
		<input type="hidden" name="id" value="<?php echo esc($id); ?>"/>
		<div class="card mb-3">
			<div class="card-body">
				<div class="row g-2">
					<div class="col-md-4">
						<label class="form-label">Task Name <span class="text-danger">*</span></label>
						<input type="text" name="task_name" class="form-control" value="<?php echo (!empty($arTask) ? $arTask['task_name'] : "");?>">
						<div class="invalid-feedback d-block" data-field="task_name"></div>
					</div>
					<div class="col-md-4">
						<label class="form-label">Allowed user groups</label>
						<select name="user_group_ids[]" class="form-select js-select2" multiple size="5">
							<?php foreach ($arGroups as $g): ?>
							<option value="<?= esc($g['id']) ?>" <?php echo (in_array( $g['id'], $groupIds) ? "selected" : "");?>><?= esc($g['display_name']) ?></option>
							<?php endforeach; ?>
						</select>
						<div class="invalid-feedback d-block" data-field="user_group_ids"></div>
					</div>
					<?php
					$dependencyIds = old('dependency_task_ids', $dependencyIds ?? []);
					if (!is_array($dependencyIds)) {
						$dependencyIds = (array)$dependencyIds;
					}
					?>
					<div class="col-md-4">
						<label class="form-label">Dependent Tasks</label>
						<select name="dependency_task_ids[]"
								class="form-select js-select2"
								multiple
								size="5">
							<?php foreach ($tasksAll as $t): ?>
								<option value="<?= esc($t['id']) ?>"
									<?= in_array($t['id'], $dependencyIds) ? 'selected' : '' ?>>
									<?= esc($t['task_name']) ?>
								</option>
							<?php endforeach; ?>
						</select>
						<small class="text-muted">
							These tasks must be completed before this task can be marked as completed.
						</small>
					</div>
				</div>
				<div class="row g-2">
					<div class="col-md-12">
						<label class="form-label">Task Description</label>
						<textarea name="task_desc" rows="1" class="form-control"><?php echo (!empty($arTask) ? $arTask['task_desc'] : "");?></textarea>
						<div class="invalid-feedback d-block" data-field="task_desc"></div>
					</div>
				</div>
				<div class="row g-2">
					<div class="col-md-12">
						<div class="form-check mt-1">
							<input class="form-check-input" type="checkbox" name="is_default_all_leads" id="is_default_all_leads" value="1"
							<?php echo (!empty($arTask) ? ($arTask['is_default_all_leads'] ? "checked" : "" ) : "");?>
							>
							<label class="form-check-label" for="is_default_all_leads">Check this box if applied for all leads?</label>
						</div>
					</div>
				</div>
			</div>
		</div>
		        <!-- Follow-up Tasks (Automation) -->
        <div class="card mb-3">
            <div class="card-header py-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Follow-up tasks</h6>
                        <small class="text-muted">
                            When this task is <strong>completed</strong>, automatically create the selected follow-up tasks for the lead.
                        </small>
                    </div>
                </div>
            </div>
            <div class="card-body p-2">
                <?php if (empty($tasksAll)): ?>
                    <div class="alert alert-light border small mb-0">
                        No other tasks available to configure as follow-up.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:5%;"></th>
                                    <th style="width:45%;">Follow-up Task</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($tasksAll as $t): ?>
                                <?php
                                $toId      = (int)$t['id'];
                                $tx        = $transitionsByTo[$toId] ?? null;
                                $enabled   = $tx !== null;
                                $offsetVal = $tx['offset_due_days'] ?? '';
                                ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox"
                                               class="form-check-input"
                                               name="transitions[<?= $toId; ?>][enabled]"
                                               value="1"
                                               <?= $enabled ? 'checked' : ''; ?>>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small">
                                            <?= esc($t['task_name']); ?>
                                        </div>
                                        <?php if (!empty($t['task_desc'])): ?>
                                            <div class="small text-muted">
                                                <?= esc($t['task_desc']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
		<?php echo form_close();?>
	</div>
</div>