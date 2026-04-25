<?php
$sl = $saleLead ?? [];
$status = $sl['quotation_status'] ?? 'draft';
$statusMap = [
    'draft'    => ['bg' => '#f1f5f9', 'fg' => '#475467', 'label' => 'Draft'],
    'sent'     => ['bg' => '#eff8ff', 'fg' => '#175cd3', 'label' => 'Sent'],
    'viewed'   => ['bg' => '#fefce8', 'fg' => '#854d0e', 'label' => 'Viewed'],
    'approved' => ['bg' => '#ecfdf3', 'fg' => '#027a48', 'label' => 'Approved'],
    'expired'  => ['bg' => '#fef3f2', 'fg' => '#b42318', 'label' => 'Expired'],
];
$st = $statusMap[$status] ?? $statusMap['draft'];
?>

<style>
.vh-stat{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px;}
.vh-stat-item{flex:1;min-width:100px;padding:10px 14px;background:#f8fafc;border-radius:8px;border:1px solid #e5e7eb;}
.vh-stat-item .lbl{font-size:.68rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px;font-weight:600;}
.vh-stat-item .val{font-size:1rem;font-weight:700;color:#0f172a;margin-top:2px;}
.vh-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:12px;font-size:.72rem;font-weight:600;}
.vh-timeline{position:relative;padding-left:24px;}
.vh-timeline::before{content:'';position:absolute;left:8px;top:0;bottom:0;width:2px;background:#e5e7eb;}
.vh-entry{position:relative;padding:0 0 16px;font-size:.82rem;}
.vh-entry::before{content:'';position:absolute;left:-20px;top:4px;width:12px;height:12px;border-radius:50%;border:2px solid #696cff;background:#fff;z-index:1;}
.vh-entry.current::before{background:#696cff;}
.vh-entry .vh-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;}
.vh-entry .vh-ver{font-weight:700;color:#0f172a;}
.vh-entry .vh-date{font-size:.72rem;color:#94a3b8;}
.vh-entry .vh-by{font-size:.72rem;color:#667085;}
.vh-entry .vh-reason{font-size:.75rem;color:#475467;background:#f8fafc;padding:6px 10px;border-radius:6px;margin-top:4px;border-left:3px solid #696cff;}
.vh-entry .vh-actions{margin-top:6px;display:flex;gap:6px;}
.vh-entry .vh-actions a{font-size:.72rem;padding:3px 10px;border-radius:4px;text-decoration:none;font-weight:600;border:1px solid #e5e7eb;color:#475467;transition:all .1s;}
.vh-entry .vh-actions a:hover{background:#f2f4f7;}
</style>

<div style="padding:4px;">

    <!-- Current Status -->
    <div class="vh-stat">
        <div class="vh-stat-item">
            <div class="lbl">Status</div>
            <div><span class="vh-badge" style="background:<?= $st['bg'] ?>;color:<?= $st['fg'] ?>"><?= $st['label'] ?></span></div>
        </div>
        <div class="vh-stat-item">
            <div class="lbl">Version</div>
            <div class="val">v<?= (int)($sl['quotation_version'] ?? 1) ?></div>
        </div>
        <div class="vh-stat-item">
            <div class="lbl">Email Opens</div>
            <div class="val"><?= (int)($sl['email_open_count'] ?? 0) ?></div>
        </div>
        <div class="vh-stat-item">
            <div class="lbl">Page Views</div>
            <div class="val"><?= (int)($sl['quotation_view_count'] ?? 0) ?></div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="d-flex gap-2 mb-3 flex-wrap">
        <a href="<?= site_url("quotation/{$leadId}") ?>" class="btn btn-sm btn-outline-primary" style="border-radius:6px;font-size:.78rem" target="_blank">
            <i class="far fa-eye me-1"></i>Preview
        </a>
        <a href="<?= site_url("quotation/send/{$leadId}") ?>" class="btn btn-sm btn-outline-success" style="border-radius:6px;font-size:.78rem">
            <i class="far fa-paper-plane me-1"></i><?= ($sl['quotation_sent_on'] ?? '') ? 'Resend' : 'Send' ?>
        </a>
        <a href="<?= site_url("quotation/download/{$leadId}") ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:6px;font-size:.78rem" target="_blank">
            <i class="fas fa-download me-1"></i>Download PDF
        </a>
    </div>

    <!-- Version Timeline -->
    <h6 style="font-size:.82rem;font-weight:700;color:#0f172a;margin-bottom:12px;">
        <i class="fas fa-code-branch me-1" style="color:#696cff"></i>Version History
    </h6>

    <?php if (empty($versions)): ?>
    <div class="text-muted text-center py-3" style="font-size:.82rem;">
        <i class="far fa-file-alt fa-2x d-block mb-2" style="opacity:.3"></i>
        No versions yet. Send the quotation to create the first version.
    </div>
    <?php else: ?>
    <div class="vh-timeline">
        <?php foreach ($versions as $i => $v):
            $isCurrent = ($i === 0);
            $snapshot  = json_decode($v['snapshot'] ?? '{}', true);
            $systemCount = count($snapshot['systems'] ?? []);
            $sentAt = !empty($snapshot['sent_at']) ? date('d M Y, h:i A', strtotime($snapshot['sent_at'])) : '';
        ?>
        <div class="vh-entry <?= $isCurrent ? 'current' : '' ?>">
            <div class="vh-head">
                <span class="vh-ver">Version <?= (int)$v['version'] ?> <?= $isCurrent ? '<span style="font-size:.65rem;background:#696cff;color:#fff;padding:1px 6px;border-radius:4px;margin-left:4px">Current</span>' : '' ?></span>
                <span class="vh-date"><?= date('d M Y', strtotime($v['created_at'])) ?></span>
            </div>
            <div class="vh-by">
                Sent by <?= esc($v['sent_by_name'] ?? 'System') ?>
                <?php if ($sentAt): ?> &middot; <?= $sentAt ?><?php endif; ?>
                <?php if ($systemCount): ?> &middot; <?= $systemCount ?> system(s)<?php endif; ?>
            </div>
            <?php if (!empty($v['change_reason'])): ?>
            <div class="vh-reason"><?= esc($v['change_reason']) ?></div>
            <?php endif; ?>
            <div class="vh-actions">
                <a href="<?= site_url("quotation/{$leadId}") ?>" target="_blank"><i class="far fa-eye me-1"></i>View</a>
                <a href="<?= site_url("quotation/download/{$leadId}") ?>" target="_blank"><i class="fas fa-download me-1"></i>PDF</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
