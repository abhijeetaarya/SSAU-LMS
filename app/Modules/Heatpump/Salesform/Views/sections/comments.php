<?php $l = $lead; ?>

<?php if ($canEdit): ?>
<form id="remarkForm" class="mb-3" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="">
    <div class="d-flex gap-2">
        <textarea name="remarks" class="form-control form-control-sm" rows="2" placeholder="Add a comment..." required></textarea>
        <button type="submit" class="btn btn-sm btn-primary align-self-end"><i class="fas fa-paper-plane"></i></button>
    </div>
</form>
<?php endif; ?>

<?php if (!empty($remarks)): ?>
<div class="list-group list-group-flush">
    <?php foreach ($remarks as $r): ?>
    <div class="list-group-item px-0 py-2">
        <div class="d-flex justify-content-between">
            <strong style="font-size:.78rem"><?= esc($r['added_by_name'] ?? 'System') ?></strong>
            <small class="text-muted"><?= !empty($r['created_at']) ? datetime_display($r['created_at']) : '' ?></small>
        </div>
        <div style="font-size:.82rem" class="mt-1"><?= nl2br(esc($r['remarks'] ?? '')) ?></div>
        <?php if (!empty($r['type'])): ?>
        <span class="badge bg-label-secondary mt-1" style="font-size:.6rem"><?= esc($r['type']) ?></span>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="text-muted small">No comments yet.</div>
<?php endif; ?>
