<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.eh-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;}
.eh-head{padding:10px 16px;background:var(--bs-primary,#8c57ff);color:#fff;display:flex;align-items:center;gap:8px;}
.eh-head h6{margin:0;font-size:.84rem;font-weight:700;}
.eh-row{display:flex;gap:12px;padding:12px 16px;border-bottom:1px solid var(--bs-gray-100,#f1f5f9);align-items:flex-start;transition:background .1s;}
.eh-row:hover{background:var(--bs-primary-bg-subtle,#ede4ff);}
.eh-row:last-child{border-bottom:none;}
.eh-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0;}
.eh-icon.sent{background:#ecfdf5;color:#059669;}
.eh-icon.failed{background:#fef2f2;color:#dc2626;}
.eh-icon.opened{background:#eff6ff;color:#2563eb;}
.eh-subj{font-weight:600;font-size:.84rem;color:var(--bs-heading-color);margin-bottom:2px;}
.eh-meta{font-size:.72rem;color:var(--bs-secondary-color,#667085);display:flex;gap:10px;flex-wrap:wrap;}
.eh-badge{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:6px;font-size:.66rem;font-weight:600;}
.eh-badge-open{background:#ecfdf5;color:#059669;}
.eh-badge-noopen{background:#f8fafc;color:#94a3b8;}
.eh-badge-channel{background:var(--bs-primary-bg-subtle,#ede4ff);color:var(--bs-primary,#8c57ff);}
@media(max-width:575px){.eh-row{flex-direction:column;gap:8px;}.eh-icon{width:30px;height:30px;font-size:.72rem;}}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div style="margin:0 auto;">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Emails sent to this lead</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url("email/{$lead_id}") ?>" class="btn btn-sm btn-primary" style="border-radius:8px"><i class="fas fa-pen me-1"></i>Compose</a>
            <a href="<?= site_url("salesform/{$lead_id}") ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>
    </div>

    <div class="eh-card">
        <div class="eh-head"><i class="fas fa-history" style="opacity:.7"></i><h6>Email Log (<?= count($logs) ?>)</h6></div>
        <?php if (empty($logs)): ?>
        <div class="text-center py-4">
            <i class="fas fa-inbox" style="font-size:2rem;opacity:.12;display:block;margin-bottom:6px"></i>
            <div style="font-size:.84rem;font-weight:600;color:var(--bs-heading-color)">No emails sent yet</div>
            <div style="font-size:.74rem;color:var(--bs-secondary-color)">Compose and send your first email</div>
        </div>
        <?php else: ?>
        <?php foreach ($logs as $log):
            $isSent = ($log['status'] ?? '') === 'sent';
            $opens  = (int)($log['email_open_count'] ?? 0);
            $to     = json_decode($log['to_json'] ?? '[]', true);
            $toStr  = is_array($to) ? implode(', ', $to) : (string)$to;
        ?>
        <div class="eh-row">
            <div class="eh-icon <?= $isSent ? ($opens > 0 ? 'opened' : 'sent') : 'failed' ?>">
                <i class="fas fa-<?= $isSent ? ($opens > 0 ? 'envelope-open' : 'check') : 'times' ?>"></i>
            </div>
            <div style="flex:1;min-width:0">
                <div class="eh-subj"><?= esc($log['subject'] ?? '(No subject)') ?></div>
                <div class="eh-meta">
                    <span><i class="fas fa-user me-1"></i><?= esc($toStr) ?></span>
                    <span><i class="far fa-clock me-1"></i><?= esc($log['sent_at'] ?? $log['created_at'] ?? '-') ?></span>
                    <?php if(!empty($log['_sent_by_name'])):?>
                    <span><i class="fas fa-user-edit me-1"></i><?= esc($log['_sent_by_name']) ?></span>
                    <?php endif;?>
                    <?php if(!empty($log['_behalf_name'])):?>
                    <span><i class="fas fa-user-friends me-1"></i>on behalf of <?= esc($log['_behalf_name']) ?></span>
                    <?php endif;?>
                </div>
                <div class="mt-1 d-flex gap-1 flex-wrap">
                    <?php if($opens > 0):?>
                    <span class="eh-badge eh-badge-open"><i class="fas fa-eye"></i> Opened <?= $opens ?>x<?= !empty($log['email_opened_at']) ? ' · ' . date('d M H:i', strtotime($log['email_opened_at'])) : '' ?></span>
                    <?php else:?>
                    <span class="eh-badge eh-badge-noopen"><i class="fas fa-eye-slash"></i> Not opened</span>
                    <?php endif;?>
                    <?php if(!empty($log['channel']) && $log['channel'] !== 'email'):?>
                    <span class="eh-badge eh-badge-channel"><i class="fas fa-sms"></i> <?= esc(ucfirst($log['channel'])) ?></span>
                    <?php endif;?>
                </div>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>

</div>
</div>

<?= $this->endSection() ?>
