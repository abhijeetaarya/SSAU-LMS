<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="bf-hero">
        <div class="bf-hero__inner">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="bf-hero__icon"><i class="fas fa-clock"></i></div>
                    <div>
                        <h4 class="bf-hero__title">Report Schedules</h4>
                        <nav><ol class="breadcrumb mb-0" style="font-size:.76rem">
                            <li class="breadcrumb-item"><a href="<?= site_url('reporting/admin') ?>" class="text-decoration-none" style="color:var(--bs-primary)">Report Builder</a></li>
                            <li class="breadcrumb-item active">Schedules</li>
                        </ol></nav>
                    </div>
                </div>
                <button class="btn bf-btn bf-btn--save" id="btnNewSchedule"><i class="fas fa-plus me-1"></i> New Schedule</button>
            </div>
        </div>
    </div>

    <!-- Active Schedules -->
    <div class="bf-section mb-3">
        <div class="bf-section__head">
            <span class="bf-section__num">1</span>
            <span class="bf-section__label">Active Schedules</span>
        </div>
        <div class="bf-section__body p-0">
            <table class="table table-sm mb-0" style="font-size:.78rem">
                <thead style="background:#fafafa">
                    <tr>
                        <th style="padding:8px 12px">Report</th>
                        <th>Frequency</th>
                        <th>Time</th>
                        <th>Recipients</th>
                        <th>Next Run</th>
                        <th>Status</th>
                        <th style="width:120px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schedules)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No schedules configured</td></tr>
                    <?php endif; ?>
                    <?php foreach ($schedules as $s): ?>
                    <?php
                        $recipients = is_string($s['recipients'] ?? null) ? json_decode($s['recipients'], true) : ($s['recipients'] ?? []);
                        $freqLabel = ucfirst($s['frequency']);
                        if ($s['frequency'] === 'weekly') $freqLabel .= ' (' . ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][(int)($s['day_of_week'] ?? 0)] . ')';
                        if ($s['frequency'] === 'monthly') $freqLabel .= ' (Day ' . ($s['day_of_month'] ?? 1) . ')';
                    ?>
                    <tr data-schedule-id="<?= $s['id'] ?>">
                        <td style="padding:8px 12px">
                            <strong><?= esc($s['report_name'] ?? 'Unknown') ?></strong>
                        </td>
                        <td><?= $freqLabel ?></td>
                        <td><?= esc($s['time']) ?> <small class="text-muted"><?= esc($s['timezone'] ?? '') ?></small></td>
                        <td>
                            <?php foreach ($recipients as $r): ?>
                            <span class="badge bg-label-secondary" style="font-size:.66rem"><?= esc($r) ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td><small><?= $s['next_run_at'] ? date('d M Y H:i', strtotime($s['next_run_at'])) : '—' ?></small></td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input schedule-toggle" type="checkbox" data-id="<?= $s['id'] ?>" <?= (int)$s['is_enabled'] ? 'checked' : '' ?>>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary schedule-edit" data-id="<?= $s['id'] ?>" style="padding:2px 8px;font-size:.7rem"><i class="fas fa-pen"></i></button>
                            <button class="btn btn-sm btn-outline-info schedule-history" data-id="<?= $s['id'] ?>" style="padding:2px 8px;font-size:.7rem"><i class="fas fa-history"></i></button>
                            <button class="btn btn-sm btn-outline-danger schedule-delete" data-id="<?= $s['id'] ?>" style="padding:2px 8px;font-size:.7rem"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Run History -->
    <div class="bf-section mb-3">
        <div class="bf-section__head">
            <span class="bf-section__num" style="background:#16b1ff;color:#fff">2</span>
            <span class="bf-section__label">Recent Runs</span>
        </div>
        <div class="bf-section__body p-0">
            <table class="table table-sm mb-0" style="font-size:.78rem">
                <thead style="background:#fafafa">
                    <tr>
                        <th style="padding:8px 12px">Report</th>
                        <th>Started</th>
                        <th>Finished</th>
                        <th>Rows</th>
                        <th>Status</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentRuns)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No runs yet</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentRuns as $r): ?>
                    <tr>
                        <td style="padding:8px 12px"><?= esc($r['report_name'] ?? '—') ?></td>
                        <td><small><?= $r['started_at'] ? date('d M H:i', strtotime($r['started_at'])) : '—' ?></small></td>
                        <td><small><?= $r['finished_at'] ? date('d M H:i', strtotime($r['finished_at'])) : '—' ?></small></td>
                        <td><?= (int)($r['row_count'] ?? 0) ?></td>
                        <td>
                            <?php
                                $badgeClass = match($r['status']) {
                                    'success' => 'bg-label-success',
                                    'failed'  => 'bg-label-danger',
                                    default   => 'bg-label-warning',
                                };
                            ?>
                            <span class="badge <?= $badgeClass ?>" style="font-size:.66rem"><?= esc($r['status']) ?></span>
                        </td>
                        <td><small class="text-muted"><?= esc(mb_strimwidth($r['message'] ?? '', 0, 80, '...')) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Schedule Form Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:12px;overflow:hidden">
            <div class="modal-header py-2" style="background:#f9fafb;border-bottom:1px solid #e5e7eb">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-clock me-1"></i> Schedule</h6>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3 px-4" id="scheduleFormContainer"></div>
        </div>
    </div>
</div>

<!-- Run History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:12px;overflow:hidden">
            <div class="modal-header py-2" style="background:#f9fafb;border-bottom:1px solid #e5e7eb">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-history me-1"></i> Run History</h6>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="historyContainer"></div>
        </div>
    </div>
</div>

<style>
.bf-hero { background: linear-gradient(135deg, #f8f7ff, #f0edff, #ebe6ff); border-radius: 14px; padding: 10px 15px; margin-bottom: 15px; }
.bf-hero__inner { position: relative; }
.bf-hero__icon { width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, var(--bs-primary, #8c57ff), #a78bfa); color: #fff; display: flex; align-items: center; justify-content: center; font-size: .95rem; }
.bf-hero__title { font-weight: 800; font-size: 1.2rem; margin: 0; }
.bf-section { background: #fff; border-radius: 12px; border: 1px solid #eee; box-shadow: 0 1px 4px rgba(46,38,61,.04); overflow: hidden; }
.bf-section__head { background: #fafafa; border-bottom: 1px solid #f0f0f0; padding: 10px 16px; display: flex; align-items: center; gap: 10px; }
.bf-section__num { width: 26px; height: 26px; border-radius: 8px; background: var(--bs-primary, #8c57ff); color: #fff; font-size: .68rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }
.bf-section__label { font-size: .82rem; font-weight: 700; }
.bf-btn { border-radius: 8px; font-weight: 600; font-size: .8rem; padding: 7px 16px; border: none; }
.bf-btn--save { background: var(--bs-primary, #8c57ff); color: #fff; }
.bf-btn--save:hover { background: #7a48e6; color: #fff; }
[data-bs-theme=dark] .bf-hero { background: linear-gradient(135deg, #2f2b47, #352f52); }
[data-bs-theme=dark] .bf-section { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .bf-section__head { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
</style>

<script>
$(function(){
    function openScheduleForm(id) {
        var url = base_url + 'reporting/admin/schedules/form' + (id ? '?id=' + id : '');
        $.getJSON(url, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            if (res.error !== 'No') { alert(res.message); return; }
            $('#scheduleFormContainer').html(res.html);
            new bootstrap.Modal('#scheduleModal').show();
        });
    }

    $('#btnNewSchedule').on('click', function(){ openScheduleForm(0); });

    $(document).on('click', '.schedule-edit', function(){
        openScheduleForm($(this).data('id'));
    });

    $(document).on('click', '.schedule-delete', function(){
        if (!confirm('Delete this schedule?')) return;
        var id = $(this).data('id');
        $.post(base_url + 'reporting/admin/schedules/delete/' + id, {[csrfName]: csrfHash}, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            if (res.error === 'No') location.reload();
            else alert(res.message);
        }, 'json');
    });

    $(document).on('change', '.schedule-toggle', function(){
        var id = $(this).data('id');
        var enabled = $(this).is(':checked') ? 1 : 0;
        $.post(base_url + 'reporting/admin/schedules/toggle/' + id, {[csrfName]: csrfHash, enabled: enabled}, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
        }, 'json');
    });

    $(document).on('click', '.schedule-history', function(){
        var id = $(this).data('id');
        $.getJSON(base_url + 'reporting/admin/schedules/runs/' + id, function(res){
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            var runs = res.runs || [];
            var html = '<table class="table table-sm mb-0" style="font-size:.76rem"><thead style="background:#fafafa"><tr><th style="padding:6px 12px">Started</th><th>Finished</th><th>Rows</th><th>Status</th><th>Message</th></tr></thead><tbody>';
            if (!runs.length) {
                html += '<tr><td colspan="5" class="text-center text-muted py-3">No runs</td></tr>';
            }
            runs.forEach(function(r){
                var badge = r.status === 'success' ? 'bg-label-success' : (r.status === 'failed' ? 'bg-label-danger' : 'bg-label-warning');
                html += '<tr><td style="padding:6px 12px">' + (r.started_at || '—') + '</td><td>' + (r.finished_at || '—') + '</td><td>' + (r.row_count || 0) + '</td><td><span class="badge ' + badge + '" style="font-size:.64rem">' + r.status + '</span></td><td><small>' + escHtml(r.message || '') + '</small></td></tr>';
            });
            html += '</tbody></table>';
            $('#historyContainer').html(html);
            new bootstrap.Modal('#historyModal').show();
        });
    });

    // Save schedule from modal
    $(document).on('click', '#btnSaveSchedule', function(){
        var btn = $(this);
        var recipients = $('#schedRecipients').val().split(',').map(function(e){ return e.trim(); }).filter(function(e){ return e; });

        var payload = {
            id:            parseInt($('#schedId').val()) || 0,
            report_id:     parseInt($('#schedReport').val()),
            frequency:     $('#schedFrequency').val(),
            time:          $('#schedTime').val(),
            timezone:      $('#schedTimezone').val(),
            day_of_week:   parseInt($('#schedDayOfWeek').val()) || 0,
            day_of_month:  parseInt($('#schedDayOfMonth').val()) || 1,
            recipients:    recipients,
            export_format: $('#schedFormat').val(),
            user_filters:  {},
            is_enabled:    $('#schedEnabled').is(':checked') ? 1 : 0,
        };

        btn.prop('disabled', true);
        $.post(base_url + 'reporting/admin/schedules/save', {
            [csrfName]: csrfHash,
            payload: JSON.stringify(payload)
        }, function(res){
            btn.prop('disabled', false);
            if (res.csrf_token_value) csrfHash = res.csrf_token_value;
            if (res.error === 'No') {
                bootstrap.Modal.getInstance(document.getElementById('scheduleModal')).hide();
                location.reload();
            } else {
                alert(res.message);
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            alert('Save failed');
        });
    });
});
</script>

<?= $this->endSection() ?>
