<?php
    $s = $schedule ?? null;
    $recipients = [];
    if ($s) {
        $recipients = is_string($s['recipients'] ?? null) ? json_decode($s['recipients'], true) : ($s['recipients'] ?? []);
    }
    $timezones = ['Australia/Sydney', 'Australia/Melbourne', 'Australia/Brisbane', 'Australia/Perth', 'Australia/Adelaide', 'Australia/Hobart', 'UTC'];
?>
<input type="hidden" id="schedId" value="<?= $s['id'] ?? 0 ?>">

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label small fw-bold">Report <span class="text-danger">*</span></label>
        <select id="schedReport" class="form-select form-select-sm">
            <option value="">-- Select Report --</option>
            <?php foreach ($reports as $r): ?>
            <option value="<?= $r['id'] ?>" <?= ($s && (int)$s['report_id'] === (int)$r['id']) ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-bold">Frequency <span class="text-danger">*</span></label>
        <select id="schedFrequency" class="form-select form-select-sm">
            <option value="daily" <?= ($s && $s['frequency'] === 'daily') ? 'selected' : '' ?>>Daily</option>
            <option value="weekly" <?= ($s && $s['frequency'] === 'weekly') ? 'selected' : '' ?>>Weekly</option>
            <option value="monthly" <?= ($s && $s['frequency'] === 'monthly') ? 'selected' : '' ?>>Monthly</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-bold">Time <span class="text-danger">*</span></label>
        <input type="time" id="schedTime" class="form-control form-control-sm" value="<?= esc($s['time'] ?? '08:00') ?>">
    </div>
    <div class="col-md-4" id="weeklyOpts" style="<?= (!$s || $s['frequency'] !== 'weekly') ? 'display:none' : '' ?>">
        <label class="form-label small fw-bold">Day of Week</label>
        <select id="schedDayOfWeek" class="form-select form-select-sm">
            <?php foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $i => $d): ?>
            <option value="<?= $i ?>" <?= ($s && (int)($s['day_of_week'] ?? 0) === $i) ? 'selected' : '' ?>><?= $d ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4" id="monthlyOpts" style="<?= (!$s || $s['frequency'] !== 'monthly') ? 'display:none' : '' ?>">
        <label class="form-label small fw-bold">Day of Month (1-28)</label>
        <input type="number" id="schedDayOfMonth" class="form-control form-control-sm" min="1" max="28" value="<?= (int)($s['day_of_month'] ?? 1) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-bold">Timezone</label>
        <select id="schedTimezone" class="form-select form-select-sm">
            <?php foreach ($timezones as $tz): ?>
            <option value="<?= $tz ?>" <?= ($s && ($s['timezone'] ?? '') === $tz) ? 'selected' : '' ?>><?= $tz ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-8">
        <label class="form-label small fw-bold">Recipients <span class="text-danger">*</span></label>
        <input type="text" id="schedRecipients" class="form-control form-control-sm" placeholder="email1@example.com, email2@example.com" value="<?= esc(implode(', ', $recipients)) ?>">
        <small class="text-muted">Comma-separated email addresses</small>
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-bold">Format</label>
        <select id="schedFormat" class="form-select form-select-sm">
            <option value="xlsx" <?= ($s && ($s['export_format'] ?? 'xlsx') === 'xlsx') ? 'selected' : '' ?>>XLSX</option>
            <option value="csv" <?= ($s && ($s['export_format'] ?? '') === 'csv') ? 'selected' : '' ?>>CSV</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-bold">Enabled</label>
        <div class="form-check form-switch mt-1">
            <input class="form-check-input" type="checkbox" id="schedEnabled" <?= (!$s || (int)($s['is_enabled'] ?? 1)) ? 'checked' : '' ?>>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-3 pt-2" style="border-top:1px solid #eee">
    <button class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
    <button class="btn btn-sm btn-primary" id="btnSaveSchedule"><i class="fas fa-save me-1"></i> <?= $s ? 'Update' : 'Create' ?></button>
</div>

<script>
$('#schedFrequency').on('change', function(){
    var v = $(this).val();
    $('#weeklyOpts')[v === 'weekly' ? 'show' : 'hide']();
    $('#monthlyOpts')[v === 'monthly' ? 'show' : 'hide']();
});
</script>
