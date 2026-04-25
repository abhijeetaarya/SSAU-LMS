<?php $canEdit = auth()->user()->can('heatpump.leads.edit'); ?>

<?php if ($canEdit): ?>
<form id="followupForm" class="mb-3" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="lead_id" value="<?= (int)$leadId ?>">
    <div class="row g-2">
        <div class="col-md-2">
            <label class="form-label small">Status</label>
            <select name="follow_status" class="form-select form-select-sm" required>
                <option value="">Select</option>
                <option value="Appointment">Appointment</option>
                <option value="Follow-up">Follow-up</option>
                <option value="Close">Close</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Output</label>
            <select name="output" class="form-select form-select-sm">
                <option value="0">Negative</option>
                <option value="1">Positive</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Reason</label>
            <select name="reason" class="form-select form-select-sm">
                <option value="">Select</option>
                <?php foreach ($outputReasons as $r): ?>
                <option value="<?= (int)$r['id'] ?>"><?= esc($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Date</label>
            <input type="date" name="date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small">Remarks</label>
            <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Notes...">
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fas fa-plus"></i></button>
        </div>
    </div>
</form>
<?php endif; ?>

<?php if (!empty($followups)): ?>
<div class="list-group list-group-flush">
    <?php foreach ($followups as $f): ?>
    <div class="list-group-item px-0 py-2">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <span class="badge bg-label-<?= $f['follow_status'] === 'Close' ? ((int)$f['output'] ? 'success' : 'danger') : 'warning' ?> me-1"><?= esc($f['follow_status'] ?? '') ?></span>
                <span class="badge bg-label-secondary me-1"><?= (int)$f['output'] ? 'Positive' : 'Negative' ?></span>
                <?php if (!empty($f['remarks'])): ?>
                <span style="font-size:.82rem"><?= esc($f['remarks']) ?></span>
                <?php endif; ?>
            </div>
            <div class="text-muted" style="font-size:.72rem;white-space:nowrap">
                <?= esc($f['added_by_name'] ?? '') ?> &bull; <?= !empty($f['date']) ? date_display($f['date']) : '' ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="text-muted small text-center py-2">No follow-ups recorded.</div>
<?php endif; ?>
