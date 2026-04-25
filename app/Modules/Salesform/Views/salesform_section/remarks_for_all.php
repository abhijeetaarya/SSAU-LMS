<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="remarks_for_all">
<div class="card border shadow-none">
	<div class="sf-section-header">
		<div class="sf-section-title">Comments & Remarks</div>
	</div>
	<div class="card-body sf-fields">
		<!-- Textareas -->
		<div class="sf-row-2">
			<div class="sf-field">
				<label>Sales rep remarks on quote</label>
				<textarea name="comment" class="form-control form-control-sm" rows="3" placeholder="Sales rep remarks on quote"><?= esc($info['comment'] ?? '') ?></textarea>
				<div class="invalid-feedback d-block" data-field="comment"></div>
			</div>
			<div class="sf-field">
				<label>Remarks for installation team</label>
				<textarea name="installer_remark" class="form-control form-control-sm" rows="3" placeholder="Remarks for installer"><?= esc($info['installer_remark'] ?? '') ?></textarea>
				<div class="invalid-feedback d-block" data-field="installer_remark"></div>
			</div>
		</div>
		<!-- Remarks list -->
		<div class="sf-remarks-block">
			<div class="sf-remarks-head">
				<span class="sf-remarks-label">Remarks for All</span>
				<button type="button" class="btn btn-xs btn-success sf-remark-toggle" data-type="remarks_for_all" data-bs-toggle="tooltip" title="Add a remark visible to all team members">
					<i class="fas fa-plus me-1"></i>Add
				</button>
			</div>
			<!-- Inline add form (hidden by default) -->
			<div class="sf-remark-add" data-type="remarks_for_all" style="display:none">
				<textarea class="form-control form-control-sm sf-remark-input" rows="2" placeholder="Write your remark..."></textarea>
				<div class="sf-remark-add-actions">
					<button type="button" class="btn btn-xs btn-primary sf-remark-save" data-type="remarks_for_all"><i class="fas fa-check me-1"></i>Save</button>
					<button type="button" class="btn btn-xs btn-outline-secondary sf-remark-cancel">Cancel</button>
				</div>
			</div>
			<?php if(!empty($arRemarks)): ?>
			<div class="sf-remarks-list">
				<?php foreach($arRemarks as $row): ?>
				<div class="sf-remark-item">
					<div class="sf-remark-meta">
						<span class="sf-remark-author"><i class="fas fa-user-circle me-1"></i><?= esc($row['added_by']) ?></span>
						<span class="sf-remark-time"><i class="far fa-clock me-1"></i><?= datetime_display($row['added_on']) ?></span>
					</div>
					<div class="sf-remark-text"><?= esc($row['remarks']) ?></div>
				</div>
				<?php endforeach; ?>
			</div>
			<?php else: ?>
			<div class="sf-remarks-empty"><i class="far fa-comment-dots"></i> No remarks yet</div>
			<?php endif; ?>
		</div>
	</div>
</div>
</div>
</div>
