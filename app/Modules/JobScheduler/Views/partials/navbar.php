<?php
$instName = esc($installer['alias_name'] ?? ($installer['first_name'] . ' ' . $installer['last_name']));
$accNo    = esc($installer['accreditation_no'] ?? '');
$logoUrl  = $installer['logo_url'] ?? '';
$active   = $activePage ?? 'jobs';
$base     = site_url('job-schedule/' . esc($token));
?>
<nav class="navbar navbar-expand-md js-nav">
    <div class="container-fluid px-3 px-md-4" style="max-width:1400px;">
        <a class="navbar-brand d-flex align-items-center" href="<?= $base ?>">
            <img src="<?php echo base_url('public/assets/images/logo.png');?>" alt="Start Solar" style="height:34px">
            <span>Job Scheduler</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#jsNav" style="font-size:.9rem;padding:4px 8px">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="jsNav">
            <ul class="navbar-nav me-auto gap-1 mt-2 mt-md-0">
                <li class="nav-item">
                    <a class="nav-link <?= $active === 'jobs' ? 'active' : '' ?>" href="<?= $base ?>">
                        <i class="fa-solid fa-list-check me-1"></i>Jobs
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $active === 'calendar' ? 'active' : '' ?>" href="<?= $base ?>/calendar">
                        <i class="fa-regular fa-calendar me-1"></i>Calendar
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                <div class="d-flex align-items-center gap-2 px-3 py-1" style="background:#f8fafc;border-radius:20px;border:1px solid #e2e8f0">
                    <?php if ($logoUrl): ?>
                    <img src="<?= esc($logoUrl) ?>" alt="Installer Logo" style="height:28px;border-radius:6px">
                    <?php else: ?>
                    <i class="fa-regular fa-user" style="font-size:.72rem;color:#64748b"></i>
                    <?php endif; ?>
                    <div>
                        <div style="font-size:.78rem;font-weight:700;color:#1e293b;line-height:1.2"><?= $instName ?></div>
                        <?php if ($accNo): ?>
                        <div style="font-size:.6rem;color:#94a3b8;line-height:1"><?= $accNo ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <label for="logoUploadNav" class="btn btn-sm btn-outline-secondary" title="Upload logo" style="border-radius:8px;padding:4px 8px;font-size:.72rem">
                    <i class="fa-solid fa-image"></i>
                    <input type="file" id="logoUploadNav" hidden accept="image/jpeg,image/png,image/gif">
                </label>
            </div>
        </div>
    </div>
</nav>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var logoInput = document.getElementById('logoUploadNav');
    if (!logoInput) return;
    logoInput.addEventListener('change', function(){
        var file = this.files[0];
        if (!file) return;
        var fd = new FormData();
        fd.append('logo', file);
        fetch('<?= $base ?>/api/upload-logo', { method: 'POST', body: fd })
            .then(function(r){ return r.json(); })
            .then(function(res){ if (res.error === 'No') location.reload(); else alert(res.message); });
    });
});
</script>
