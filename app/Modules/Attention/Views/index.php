<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.at-page{max-width:1100px;margin:0 auto;}
.at-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;}
.at-head{padding:12px 16px;background:var(--bs-primary,#8c57ff);color:#fff;display:flex;align-items:center;gap:8px;}
.at-head h6{margin:0;font-size:.88rem;font-weight:700;}
.at-filters{display:flex;gap:4px;margin-bottom:14px;flex-wrap:wrap;}
.at-pill{padding:5px 14px;border-radius:50px;font-size:.76rem;font-weight:600;border:1.5px solid var(--bs-gray-300,#e5e7eb);background:var(--bs-card-bg,#fff);color:var(--bs-body-color);cursor:pointer;transition:all .15s;text-decoration:none;}
.at-pill:hover{border-color:var(--bs-primary,#8c57ff);color:var(--bs-primary,#8c57ff);}
.at-pill.active{background:var(--bs-primary,#8c57ff);color:#fff;border-color:transparent;}
.at-row{display:flex;gap:12px;padding:12px 16px;border-bottom:1px solid var(--bs-gray-100,#f1f5f9);align-items:flex-start;transition:background .1s;}
.at-row:hover{background:var(--bs-primary-bg-subtle,#ede4ff);}
.at-row:last-child{border-bottom:none;}
.at-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:5px;}
.at-dot.open{background:#ef4444;animation:atPulse 2s infinite;}
.at-dot.closed{background:#94a3b8;}
@keyframes atPulse{0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.3)}50%{box-shadow:0 0 0 6px rgba(239,68,68,0)}}
.at-title{font-weight:700;font-size:.86rem;color:var(--bs-heading-color);}
.at-meta{font-size:.72rem;color:var(--bs-secondary-color,#667085);display:flex;gap:8px;flex-wrap:wrap;margin-top:2px;}
.at-badge{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:6px;font-size:.66rem;font-weight:600;}
.at-badge-open{background:#fef2f2;color:#dc2626;}
.at-badge-closed{background:#f1f5f9;color:#64748b;}
.at-badge-reply{background:var(--bs-primary-bg-subtle,#ede4ff);color:var(--bs-primary,#8c57ff);}
@media(max-width:575px){.at-row{flex-wrap:wrap;gap:8px;}.at-meta{gap:5px;}}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="at-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Track and manage attention requests</small>
        </div>
    </div>

    <!-- Filters -->
    <div class="at-filters">
        <?php foreach (['open'=>'Open','closed'=>'Closed','all'=>'All','my_created'=>'My Created'] as $k => $v): ?>
        <a href="<?= site_url("attention?filter={$k}") ?>" class="at-pill <?= ($filter ?? 'open') === $k ? 'active' : '' ?>"><?= $v ?></a>
        <?php endforeach; ?>
    </div>

    <!-- List -->
    <div class="at-card">
        <div class="at-head"><i class="fas fa-bullhorn" style="opacity:.7"></i><h6>Attention Requests (<?= count($attentions) ?>)</h6></div>
        <?php if (empty($attentions)): ?>
        <div class="text-center py-4">
            <i class="fas fa-check-circle" style="font-size:2rem;opacity:.12;display:block;margin-bottom:6px"></i>
            <div style="font-size:.84rem;font-weight:600;color:var(--bs-heading-color)">No attention requests</div>
            <div style="font-size:.74rem;color:var(--bs-secondary-color)">All clear!</div>
        </div>
        <?php else: ?>
        <?php foreach ($attentions as $a):
            $isOpen = (int)($a['is_active'] ?? 0) === 1;
            $custName = trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? ''));
        ?>
        <a href="<?= site_url("attention/{$a['lead_id']}") ?>" class="at-row text-decoration-none">
            <div class="at-dot <?= $isOpen ? 'open' : 'closed' ?>"></div>
            <div style="flex:1;min-width:0">
                <div class="at-title"><?= esc($a['title'] ?? '-') ?></div>
                <div class="at-meta">
                    <span><i class="fas fa-user me-1"></i><?= esc($custName) ?></span>
                    <span><i class="fas fa-user-edit me-1"></i><?= esc($a['added_by_name'] ?? '-') ?></span>
                    <span><i class="far fa-clock me-1"></i><?= !empty($a['added_on']) ? date('d M Y H:i', strtotime($a['added_on'])) : '-' ?></span>
                    <?php if(!empty($a['sales_rep_name'])):?><span><i class="fas fa-user-tie me-1"></i><?= esc($a['sales_rep_name']) ?></span><?php endif;?>
                </div>
            </div>
            <div class="d-flex gap-1 flex-shrink-0">
                <span class="at-badge <?= $isOpen ? 'at-badge-open' : 'at-badge-closed' ?>"><?= $isOpen ? 'Open' : 'Closed' ?></span>
                <?php if((int)($a['reply_count'] ?? 0) > 0):?>
                <span class="at-badge at-badge-reply"><i class="fas fa-reply"></i> <?= (int)$a['reply_count'] ?></span>
                <?php endif;?>
            </div>
        </a>
        <?php endforeach; endif; ?>
    </div>

</div>
</div>

<?= $this->endSection() ?>
