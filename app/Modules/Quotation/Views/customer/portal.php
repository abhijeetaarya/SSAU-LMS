<?= $this->extend('customer/layout') ?>

<?= $this->section('content') ?>
<?php
$l  = $lead ?? [];
$sl = $saleLead ?? [];
$isApproved = ($sl['quotation_approved'] ?? '') === 'Yes';
$iconMap = function($name) {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf'])) return ['fas fa-file-pdf', '#dc2626', '#fef2f2'];
    if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) return ['fas fa-image', '#3b82f6', '#eff6ff'];
    return ['fas fa-file-alt', '#059669', '#ecfdf5'];
};
$companyPhone = $appConfig->phone_no ?? '';
$companyEmail = $appConfig->email ?? '';
?>

<!-- Welcome -->
<div class="cp-welcome">
    <svg class="cp-welcome-gfx" style="position:absolute;right:-10px;top:-10px;width:200px;height:200px;color:rgba(249,115,22,.5)"><use href="#cp-solar"/></svg>
    <svg class="cp-welcome-gfx2" style="position:absolute;left:-20px;bottom:-20px;width:150px;height:150px;color:rgba(255,255,255,.15);transform:rotate(15deg)"><use href="#cp-house"/></svg>
    <div class="cp-welcome-content">
        <h2>Welcome back, <?= esc($l['first_name'] ?? '') ?> 👋</h2>
        <p>Here's the latest on your solar installation</p>
        <div class="cp-welcome-tags">
            <?php if($isApproved):?>
            <span class="cp-welcome-tag"><i class="fas fa-check-circle" style="color:#34d399"></i> Quotation Approved</span>
            <?php endif;?>
            <?php if(!empty($sl['installer_id'])):?>
            <span class="cp-welcome-tag"><i class="fas fa-hard-hat" style="color:#fbbf24"></i> Installer Assigned</span>
            <?php endif;?>
        </div>
    </div>
</div>

<!-- Savings -->
<?php if(!empty($savings)):?>
<div class="cp-card">
    <div class="cp-card-head"><i class="fas fa-chart-line" style="color:var(--green)"></i><h6>Estimated Savings</h6></div>
    <div class="cp-card-body">
        <div class="cp-stats">
            <div class="cp-stat cp-stat-bg1">
                <div class="cp-stat-val">$<?= number_format((float)($savings['estimated_annual_bill_savings'] ?? 0), 0) ?></div>
                <div class="cp-stat-lbl">Annual Savings</div>
            </div>
            <div class="cp-stat cp-stat-bg2">
                <div class="cp-stat-val"><?= (int)($savings['payback_years'] ?? 0) ?>y <?= (int)($savings['payback_months'] ?? 0) ?>m</div>
                <div class="cp-stat-lbl">Payback</div>
            </div>
            <div class="cp-stat cp-stat-bg3">
                <div class="cp-stat-val"><?= number_format((float)($savings['co2_tons_per_year'] ?? 0), 1) ?>t</div>
                <div class="cp-stat-lbl">CO₂ Saved/yr</div>
            </div>
            <div class="cp-stat cp-stat-bg4">
                <div class="cp-stat-val"><?= number_format((float)($savings['consumption_offset_pct'] ?? 0), 0) ?>%</div>
                <div class="cp-stat-lbl">Energy Offset</div>
            </div>
        </div>
    </div>
</div>
<?php endif;?>

<!-- Installation Progress -->
<div class="cp-card">
    <div class="cp-card-head"><i class="fas fa-route" style="color:var(--cp)"></i><h6>Installation Journey</h6></div>
    <div class="cp-card-body">
        <div class="cp-progress">
            <?php $foundActive = false;
            foreach($milestones as $m):
                $isDone = $m['done'];
                $isActive = !$isDone && !$foundActive;
                if($isActive) $foundActive = true;
            ?>
            <div class="cp-step">
                <div class="cp-dot <?= $isDone ? 'cp-dot-done' : ($isActive ? 'cp-dot-active' : 'cp-dot-pending') ?>">
                    <?php if($isDone):?><i class="fas fa-check"></i><?php elseif($isActive):?><i class="fas fa-circle" style="font-size:.35rem"></i><?php endif;?>
                </div>
                <div>
                    <div class="cp-step-label <?= !$isDone && !$isActive ? 'cp-step-label-pending' : '' ?>"><?= esc($m['label']) ?></div>
                    <?php if($m['date']):?><div class="cp-step-date"><?= esc($m['date']) ?></div>
                    <?php elseif($isActive):?><div class="cp-step-active">In progress...</div><?php endif;?>
                </div>
            </div>
            <?php endforeach;?>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
    <a href="<?= site_url("customer/portal/{$encryptedId}/documents") ?>" class="cp-btn cp-btn-outline" style="justify-content:center">
        <i class="fas fa-folder-open" style="color:var(--blue)"></i>My Documents
    </a>
    <a href="<?= site_url("upload-document/{$encryptedId}") ?>" class="cp-btn cp-btn-primary" style="justify-content:center">
        <i class="fas fa-cloud-upload-alt"></i>Upload Files
    </a>
</div>

<!-- Customer Consent -->
<?php if(!empty($consents)):?>
<div class="cp-card">
    <div class="cp-card-head"><i class="fas fa-file-signature" style="color:#8b5cf6"></i><h6>Consent Forms</h6></div>
    <div style="padding:4px 8px 10px;">
        <?php foreach($consents as $c):
            $st = $c['status'] ?? 'sent';
            $stColors = [
                'sent'      => ['#0ea5e9', '#f0f9ff'],
                'opened'    => ['#f59e0b', '#fffbeb'],
                'submitted' => ['#3b82f6', '#eff6ff'],
                'signed'    => ['#22c55e', '#f0fdf4'],
                'expired'   => ['#ef4444', '#fef2f2'],
                'revoked'   => ['#6b7280', '#f9fafb'],
            ];
            $color = $stColors[$st][0] ?? '#6b7280';
            $bg    = $stColors[$st][1] ?? '#f9fafb';
            $stIcons = [
                'sent'      => 'fa-paper-plane',
                'opened'    => 'fa-envelope-open',
                'submitted' => 'fa-pen',
                'signed'    => 'fa-check-circle',
                'expired'   => 'fa-clock',
                'revoked'   => 'fa-times-circle',
            ];
            $icon = $stIcons[$st] ?? 'fa-file';
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 4px;border-bottom:1px solid var(--border,#f0f0f0);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:<?= $bg ?>;color:<?= $color ?>;display:flex;align-items:center;justify-content:center;font-size:.82rem;">
                    <i class="fas <?= $icon ?>"></i>
                </div>
                <div>
                    <div style="font-size:.82rem;font-weight:600;color:var(--dk,#1e293b)"><?= esc($c['form_title'] ?? 'Consent') ?></div>
                    <div style="font-size:.68rem;color:var(--muted,#94a3b8)">
                        <?php if(!empty($c['signed_at'])): ?>
                            Signed <?= date('d M Y', strtotime($c['signed_at'])) ?>
                        <?php elseif(!empty($c['sent_at'])): ?>
                            Sent <?= date('d M Y', strtotime($c['sent_at'])) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <span style="font-size:.65rem;font-weight:700;padding:3px 10px;border-radius:20px;background:<?= $bg ?>;color:<?= $color ?>;text-transform:uppercase;letter-spacing:.3px"><?= esc(ucfirst($st)) ?></span>
                <?php if($st === 'signed' && !empty($c['pdf_url'])): ?>
                <a href="<?= esc($c['pdf_url']) ?>" target="_blank" style="width:28px;height:28px;border-radius:8px;background:#fef2f2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:.7rem;text-decoration:none;" title="Download PDF">
                    <i class="fas fa-file-pdf"></i>
                </a>
                <?php elseif(!in_array($st, ['signed','expired','revoked'])): ?>
                <a href="<?= site_url('customer-consent/' . $c['token']) ?>" class="cp-btn cp-btn-primary cp-btn-sm" style="font-size:.7rem;padding:4px 12px;">
                    <i class="fas fa-pen me-1"></i>Sign
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif;?>

<!-- Documents Preview -->
<?php if(!empty($documents)):?>
<div class="cp-card">
    <div class="cp-card-head">
        <i class="far fa-folder-open" style="color:#f59e0b"></i><h6>Recent Documents</h6>
        <a href="<?= site_url("customer/portal/{$encryptedId}/documents") ?>" class="cp-btn cp-btn-ghost cp-btn-sm" style="margin-left:auto">View All <i class="fas fa-arrow-right" style="font-size:.6rem"></i></a>
    </div>
    <div style="padding:4px 8px 10px;max-height:230px;overflow-y:auto;">
        <?php $count = 0; foreach($documents as $catName => $files): foreach($files as $f): if($count++ >= 5) break 2;
            $ic = $iconMap($f['filename'] ?? '');
        ?>
        <a href="<?= esc($f['fileurl'] ?? '#') ?>" target="_blank" class="cp-file">
            <div class="cp-file-icon" style="background:<?= $ic[2] ?>;color:<?= $ic[1] ?>"><i class="<?= $ic[0] ?>"></i></div>
            <span class="cp-file-name"><?= esc($f['filename'] ?? 'Document') ?></span>
            <span class="cp-file-meta"><?= esc($catName) ?></span>
            <div class="cp-file-dl"><i class="fas fa-arrow-down"></i></div>
        </a>
        <?php endforeach; endforeach;?>
    </div>
</div>
<?php endif;?>

<!-- Payments -->
<?php if(!empty($payments)):?>
<div class="cp-card">
    <div class="cp-card-head"><i class="fas fa-receipt" style="color:var(--green)"></i><h6>Payments</h6></div>
    <div class="cp-card-body">
        <?php foreach($payments as $p):?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);">
            <div>
                <div style="font-size:.82rem;font-weight:600;color:var(--dk)"><?= esc($p['invoice_type'] ?? 'Invoice') ?></div>
                <div style="font-size:.68rem;color:var(--muted)"><?= esc($p['invoice_no'] ?? '') ?> &middot; <?= !empty($p['invoice_date']) ? date('d M Y', strtotime($p['invoice_date'])) : '' ?></div>
            </div>
            <div style="font-weight:800;font-size:.92rem;color:var(--dk)">$<?= number_format((float)($p['invoice_amt'] ?? 0), 2) ?></div>
        </div>
        <?php endforeach;?>
    </div>
</div>
<?php endif;?>

<!-- Help -->
<div class="cp-card" style="background:linear-gradient(135deg,#f0f9ff,#e0f2fe);border:none;">
    <div class="cp-card-body" style="text-align:center;padding:22px 20px;">
        <div style="width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,var(--blue),#60a5fa);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.1rem;margin:0 auto 10px;box-shadow:0 4px 14px rgba(59,130,246,.2);">
            <i class="fas fa-headset"></i>
        </div>
        <div style="font-size:.92rem;font-weight:700;color:var(--dk);margin-bottom:2px">Need assistance?</div>
        <p style="font-size:.78rem;color:var(--muted);margin:0 0 12px">Our team is ready to help you</p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
            <?php if($companyPhone):?>
            <a href="tel:<?= esc($companyPhone) ?>" class="cp-btn cp-btn-outline cp-btn-sm"><i class="fas fa-phone-alt" style="color:var(--green)"></i><?= esc($companyPhone) ?></a>
            <?php endif;?>
            <?php if($companyEmail):?>
            <a href="mailto:<?= esc($companyEmail) ?>" class="cp-btn cp-btn-outline cp-btn-sm"><i class="far fa-envelope" style="color:var(--blue)"></i>Email Us</a>
            <?php endif;?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
