<?php
$inv = $invoice ?? [];
$li  = $leadInfo ?? [];
$custName = trim(($li['first_name'] ?? '').' '.($li['last_name'] ?? ''));
$contact  = implode(' / ', array_filter([$li['phone_no'] ?? '', $li['mobile_no'] ?? '']));
$addr     = implode(', ', array_filter([$li['address'] ?? '', $li['suburb'] ?? '', ($li['state'] ?? '').' '.($li['postcode'] ?? '')]));
?>

<!-- Customer Information -->
<?php if(!empty($li)):?>
<style>
.pay-info{display:grid;grid-template-columns:1fr 1fr;gap:0;margin-bottom:12px;border-radius:10px;border:1px solid #e8ecf1;overflow:hidden;font-size:.78rem}
.pay-info-item{display:flex;padding:7px 12px;border-bottom:1px solid #f3f5f7}
.pay-info-item:nth-child(odd){background:#fafbfc}
.pay-info-label{width:110px;flex-shrink:0;color:#64748b;font-weight:600;font-size:.72rem}
.pay-info-val{flex:1;color:#1e293b;font-weight:500}
.pay-info-more{display:none}
.pay-info-more.show{display:contents}
@media(max-width:600px){.pay-info{grid-template-columns:1fr}}
</style>
<div class="pay-info">
    <!-- Always visible -->
    <div class="pay-info-item"><span class="pay-info-label">LMS ID</span><span class="pay-info-val" style="font-weight:700">#<?= (int)($li['id'] ?? 0) ?></span></div>
    <div class="pay-info-item"><span class="pay-info-label">Customer</span><span class="pay-info-val" style="font-weight:700"><?= esc($custName) ?></span></div>
    <div class="pay-info-item"><span class="pay-info-label">Contact</span><span class="pay-info-val"><?= esc($contact ?: '-') ?></span></div>
    <div class="pay-info-item"><span class="pay-info-label">Address</span><span class="pay-info-val"><?= esc($addr ?: '-') ?></span></div>
    <!-- Show more -->
    <div class="pay-info-more" id="payInfoMore">
        <div class="pay-info-item"><span class="pay-info-label">Sales Rep</span><span class="pay-info-val"><?= esc($li['sales_rep'] ?? '-') ?></span></div>
        <div class="pay-info-item"><span class="pay-info-label">Installer</span><span class="pay-info-val"><?= esc($li['installer_name'] ?? '-') ?></span></div>
        <div class="pay-info-item"><span class="pay-info-label">System Size</span><span class="pay-info-val"><?= esc(($li['system_size'] ?? '-').' kW') ?></span></div>
        <div class="pay-info-item"><span class="pay-info-label">Sale Date</span><span class="pay-info-val"><?= !empty($li['sale_date']) ? date('d M Y', strtotime($li['sale_date'])) : '-' ?></span></div>
        <div class="pay-info-item"><span class="pay-info-label">Install Date</span><span class="pay-info-val"><?= !empty($li['install_date']) ? date('d M Y', strtotime($li['install_date'])) : '-' ?></span></div>
        <div class="pay-info-item"><span class="pay-info-label">Grid Connected</span><span class="pay-info-val"><?= !empty($li['grid_completed_date']) ? date('d M Y', strtotime($li['grid_completed_date'])) : '-' ?></span></div>
    </div>
</div>
<div style="text-align:center;margin:-8px 0 12px">
    <button type="button" id="payInfoToggle" style="border:none;background:none;color:#3b82f6;font-size:.74rem;font-weight:600;cursor:pointer;padding:2px 8px" onclick="var m=document.getElementById('payInfoMore');var b=this;if(m.classList.contains('show')){m.classList.remove('show');b.innerHTML='<i class=\'fas fa-chevron-down me-1\' style=\'font-size:.6rem\'></i>Show more';}else{m.classList.add('show');b.innerHTML='<i class=\'fas fa-chevron-up me-1\' style=\'font-size:.6rem\'></i>Show less';}">
        <i class="fas fa-chevron-down me-1" style="font-size:.6rem"></i>Show more
    </button>
</div>
<?php if(!empty($inv['comment'])):?>
<div style="margin-bottom:12px;padding:8px 12px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;font-size:.78rem">
    <i class="fas fa-comment-dots me-1" style="color:#d97706;font-size:.7rem"></i><strong style="color:#92400e">Remarks:</strong> <?= esc($inv['comment']) ?>
</div>
<?php endif;?>
<?php endif;?>

<!-- Invoice Summary -->
<div class="mb-3" style="background:#fff;border-radius:10px;border:1px solid #e8ecf1;overflow:hidden">
    <div style="padding:10px 14px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #f3f5f7">
        <div>
            <div style="font-size:.92rem;font-weight:800;color:#0f172a"><?= esc($inv['invoice_no'] ?? '') ?></div>
            <div style="font-size:.7rem;color:#94a3b8">
                <?= !empty($inv['invoice_date']) ? date('d M Y', strtotime($inv['invoice_date'])) : '' ?>
                <?= !empty($inv['due_date']) ? ' — Due: '.date('d M Y', strtotime($inv['due_date'])) : '' ?>
            </div>
        </div>
        <?php
        $sc = match($inv['status'] ?? 'New'){ 'Paid'=>'background:#ecfdf5;color:#059669','Partial Paid'=>'background:#eff6ff;color:#2563eb','Overdue'=>'background:#fef2f2;color:#dc2626',default=>'background:#f1f5f9;color:#64748b' };
        ?>
        <span style="padding:4px 12px;border-radius:50px;font-size:.7rem;font-weight:600;<?= $sc ?>"><?= esc($inv['status'] ?? 'New') ?></span>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;text-align:center;padding:10px 0">
        <div><div style="font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Total</div><div style="font-size:1rem;font-weight:800;color:#0f172a">$<?= number_format((float)($inv['total_amount'] ?? 0), 2) ?></div></div>
        <div style="border-left:1px solid #f3f5f7;border-right:1px solid #f3f5f7"><div style="font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Paid</div><div style="font-size:1rem;font-weight:800;color:#059669">$<?= number_format((float)($inv['paid_amount'] ?? 0), 2) ?></div></div>
        <div><div style="font-size:.62rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Balance</div><div style="font-size:1rem;font-weight:800;color:<?= ((float)($inv['balance_amount'] ?? 0)) > 0 ? '#dc2626' : '#059669' ?>">$<?= number_format((float)($inv['balance_amount'] ?? 0), 2) ?></div></div>
    </div>
</div>

<!-- Invoice Files -->
<?php
$invFiles = [];
if(!empty($inv['id'])){
    $invFiles = db_connect()->table('tbl_invoice_files')->where('invoice_id', (int)$inv['id'])->orderBy('id','DESC')->get()->getResultArray();
}
?>
<?php if(!empty($invFiles)):?>
<div class="mb-3" style="background:#fff;border-radius:10px;border:1px solid #e8ecf1;overflow:hidden">
    <div style="padding:8px 14px;background:#f0f9ff;border-bottom:1px solid #bae6fd;font-size:.82rem;font-weight:700;color:#0369a1"><i class="fas fa-paperclip me-1"></i>Invoice Documents <span style="font-weight:400;color:#94a3b8;font-size:.7rem">(<?= count($invFiles) ?>)</span></div>
    <div style="padding:8px 14px">
        <?php foreach($invFiles as $f):?>
        <div class="d-flex align-items-center gap-2 mb-1" style="font-size:.76rem">
            <?php
            $ext = strtolower(pathinfo($f['filename'] ?? '', PATHINFO_EXTENSION));
            $icon = match(true){ in_array($ext,['pdf'])=>'fa-file-pdf', in_array($ext,['jpg','jpeg','png','gif','webp'])=>'fa-file-image', in_array($ext,['doc','docx'])=>'fa-file-word', in_array($ext,['xls','xlsx'])=>'fa-file-excel', default=>'fa-file' };
            $clr  = match(true){ in_array($ext,['pdf'])=>'#ef4444', in_array($ext,['jpg','jpeg','png','gif','webp'])=>'#8b5cf6', in_array($ext,['doc','docx'])=>'#2563eb', in_array($ext,['xls','xlsx'])=>'#059669', default=>'#64748b' };
            ?>
            <i class="fas <?= $icon ?>" style="color:<?= $clr ?>"></i>
            <a href="<?= esc($f['fileurl']) ?>" target="_blank" class="text-primary" style="flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($f['filename']) ?></a>
            <span style="font-size:.66rem;color:#94a3b8;flex-shrink:0"><?= !empty($f['created_at']) ? date('d M Y', strtotime($f['created_at'])) : '' ?></span>
        </div>
        <?php endforeach;?>
    </div>
</div>
<?php endif;?>

<!-- Record Payment Form -->
<?php if(((float)($inv['balance_amount'] ?? 0)) > 0):?>
<div class="mb-3" style="background:#fff;border-radius:10px;border:1px solid #e8ecf1;overflow:hidden">
    <div style="padding:8px 14px;background:#f0fdf4;border-bottom:1px solid #d1fae5;font-size:.82rem;font-weight:700;color:#059669"><i class="fas fa-plus-circle me-1"></i>Record Payment</div>
    <div style="padding:12px 14px">
    <form id="paymentRecForm">
        <input type="hidden" name="invoice_id" value="<?= (int)($inv['id'] ?? 0) ?>">
        <input type="hidden" name="lead_id" value="<?= (int)($inv['lead_id'] ?? 0) ?>">
        <div class="row g-2">
            <div class="col-md-3">
                <label class="form-label" style="font-size:.72rem;font-weight:600">Amount <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">$</span>
                    <input type="number" name="paid_amount" class="form-control form-control-sm" step="0.01" placeholder="0.00" max="<?= (float)($inv['balance_amount'] ?? 0) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size:.72rem;font-weight:600">Date</label>
                <input type="text" name="paid_date" class="form-control form-control-sm js-date" value="<?= date('Y-m-d') ?>" autocomplete="off">
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size:.72rem;font-weight:600">Method</label>
                <select name="paid_method" class="form-select form-select-sm">
                    <?php foreach($methods as $m):?>
                    <option value="<?= esc($m['payment_method']) ?>"><?= esc($m['payment_method']) ?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="button" class="btn btn-sm btn-success w-100" id="recPayBtn" style="border-radius:8px;font-weight:600"><i class="fas fa-check me-1"></i>Record</button>
            </div>
        </div>
    </form>
    </div>
</div>
<?php endif;?>

<!-- Payment History -->
<div style="background:#fff;border-radius:10px;border:1px solid #e8ecf1;overflow:hidden">
    <div style="padding:8px 14px;background:#f8fafc;border-bottom:1px solid #f3f5f7;font-size:.82rem;font-weight:700;color:#334155"><i class="fas fa-history me-1" style="color:#94a3b8"></i>Payment History</div>
    <?php if(!empty($payments)):?>
    <div style="padding:0">
        <?php foreach($payments as $i => $p):?>
        <div style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid #f5f7fa;font-size:.78rem">
            <div style="width:24px;height:24px;border-radius:50%;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:.6rem;font-weight:700;flex-shrink:0"><?= $i + 1 ?></div>
            <div style="flex:1">
                <div><span class="fw-bold" style="color:#059669">$<?= number_format((float)($p['paid_amount'] ?? 0), 2) ?></span> <span class="text-muted">via <?= esc($p['paid_method'] ?? '') ?></span></div>
                <div style="font-size:.68rem;color:#94a3b8"><?= !empty($p['paid_date']) ? date('d M Y', strtotime($p['paid_date'])) : '' ?> &middot; <?= esc($p['added_by_name'] ?? '') ?></div>
            </div>
            <button type="button" class="del-pay-btn" data-id="<?= $p['id'] ?>" data-iid="<?= (int)($inv['id'] ?? 0) ?>" style="width:26px;height:26px;border-radius:6px;border:none;background:#fef2f2;color:#ef4444;display:flex;align-items:center;justify-content:center;font-size:.62rem;cursor:pointer;transition:all .15s" title="Delete"><i class="fas fa-trash"></i></button>
        </div>
        <?php endforeach;?>
    </div>
    <?php else:?>
    <div class="text-center py-4" style="font-size:.78rem;color:#94a3b8"><i class="fas fa-inbox" style="font-size:1.2rem;opacity:.2;display:block;margin-bottom:4px"></i>No payments recorded yet</div>
    <?php endif;?>
</div>
