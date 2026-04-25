<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="managers_corner">
<div class="card border shadow-none">
	<div class="sf-section-header">
		<div class="sf-section-title">Manager's Corner</div>
		<div class="ms-auto d-flex gap-1">
			<button type="button" class="btn btn-xs btn-success sf-remark-toggle" data-type="managers_corner" data-bs-toggle="tooltip" title="Add manager remarks">
				<i class="fas fa-plus me-1"></i>Add
			</button>
		</div>
	</div>
	<div class="card-body p-0">
		<!-- Inline add form -->
		<div class="sf-remark-add" data-type="managers_corner" style="display:none">
			<textarea class="form-control form-control-sm sf-remark-input" rows="2" placeholder="Write your remark..."></textarea>
			<div class="sf-remark-add-actions">
				<button type="button" class="btn btn-xs btn-primary sf-remark-save" data-type="managers_corner"><i class="fas fa-check me-1"></i>Save</button>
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
