<?php if (!$result): ?>
    <div class="text-center py-5">
        <div style="width:50px;height:50px;border-radius:50%;background:#fef3c7;display:inline-flex;align-items:center;justify-content:center;margin-bottom:10px;">
            <i class="fa-solid fa-triangle-exclamation" style="color:#f59e0b;font-size:1.1rem"></i>
        </div>
        <p class="text-muted small mb-0">No balance data found for this lead.</p>
    </div>
<?php return; endif; ?>

<?php
    $totalSalePrice      = (float)($payment['total_sale_price'] ?? 0);
    $totalIncGst         = (float)($payment['total_inc_gst_cost'] ?? 0);
    $afterExtras         = (float)($payment['after_sale_total_extras'] ?? 0);
    $afterDiscount       = (float)($payment['after_sale_total_discount'] ?? 0);
    $paidByCustomer      = (float)($payment['paid_by_customer'] ?? 0);
    $financedAmount      = (float)($payment['financed_amount'] ?? 0);
    $financeFee          = (float)($payment['finance_fee'] ?? 0);
    $financeReceived     = (float)($payment['finance_received'] ?? 0);
    $financeFeeReceived  = (float)($payment['finance_fee_received'] ?? 0);
    $financeBalance      = (float)($payment['finance_balance'] ?? 0);
    $rebateAmount        = (float)($payment['rebate_amount'] ?? 0);
    $rebateReceived      = (float)($payment['rebate_received'] ?? 0);
    $rebateBalance       = (float)($payment['rebate_balance_amount'] ?? 0);
    $totalPaid           = (float)($payment['total_paid_amount'] ?? 0);
    $balanceAmount       = (float)($payment['balance_amount'] ?? 0);
    $netPayable          = (float)($payment['net_payable_by_customer'] ?? 0);
    $balanceFromCustomer = (float)($payment['balance_form_customer'] ?? 0);
    $financeApplied      = ($payment['finance_applied'] ?? 'No');
    $rebateApplied       = ($payment['rebate_applied'] ?? 'No');

    $fmt = function($v) { return '$ ' . number_format($v, 2); };
?>

<style>
.bm-section{padding:16px 20px;border-bottom:1px solid #f1f5f9}
.bm-section:last-child{border-bottom:none}
.bm-section-title{
    font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.4px;
    color:#6366f1;margin-bottom:12px;display:flex;align-items:center;gap:6px;
}
.bm-section-title i{font-size:.65rem}
.bm-info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px 20px}
.bm-info-item{display:flex;flex-direction:column}
.bm-info-label{font-size:.68rem;font-weight:500;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px}
.bm-info-value{font-size:.82rem;font-weight:600;color:#1e293b}

/* Payment cards */
.bm-pay-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}
.bm-pay-card{border:1px solid #e2e8f0;border-radius:10px;overflow:hidden}
.bm-pay-card-head{
    padding:8px 12px;font-size:.7rem;font-weight:700;text-transform:uppercase;
    letter-spacing:.3px;color:#fff;
}
.bm-pay-card-head--customer{background:linear-gradient(135deg,#3b82f6,#2563eb)}
.bm-pay-card-head--finance{background:linear-gradient(135deg,#8b5cf6,#7c3aed)}
.bm-pay-card-head--rebate{background:linear-gradient(135deg,#f59e0b,#d97706)}
.bm-pay-card-body{padding:10px 12px}
.bm-pay-row{display:flex;justify-content:space-between;padding:3px 0;font-size:.78rem}
.bm-pay-row .label{color:#64748b}
.bm-pay-row .value{font-weight:600;color:#1e293b}
.bm-pay-row.total{border-top:1px solid #e2e8f0;margin-top:4px;padding-top:6px}
.bm-pay-row.total .label{font-weight:700;color:#1e293b}
.bm-pay-na{padding:14px 12px;text-align:center;color:#94a3b8;font-size:.78rem}

/* Summary cost row */
.bm-cost-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px}
.bm-cost-item{
    padding:10px 14px;background:#f8fafc;border-radius:8px;
    border:1px solid #f1f5f9;
}
.bm-cost-label{font-size:.68rem;color:#64748b;text-transform:uppercase;letter-spacing:.2px}
.bm-cost-value{font-size:.9rem;font-weight:700;color:#1e293b}

/* Overall balance bar */
.bm-balance-bar{
    display:flex;align-items:center;justify-content:space-between;
    padding:12px 16px;border-radius:10px;margin:0;
}
.bm-balance-bar.danger{background:#fef2f2;border:1px solid #fecaca}
.bm-balance-bar.success{background:#f0fdf4;border:1px solid #bbf7d0}
.bm-balance-bar .amount{font-size:1.15rem;font-weight:800}
.bm-balance-bar.danger .amount{color:#dc2626}
.bm-balance-bar.success .amount{color:#16a34a}
.bm-balance-bar .meta{font-size:.75rem;color:#64748b}

/* Tables */
.bm-table thead th{
    font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;
    color:#64748b;padding:8px 12px;border-bottom:2px solid #e2e8f0;
}
.bm-table tbody td{font-size:.78rem;padding:7px 12px;vertical-align:middle}
.bm-table tbody tr{transition:background .15s}
.bm-table tbody tr:hover{background:#f8fafc}

/* Reminder form */
.bm-reminder-form{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
.bm-reminder-form .form-group{flex:1;min-width:160px}
.bm-reminder-form label{font-size:.72rem;font-weight:600;color:#475569;margin-bottom:4px;display:block}

@media(max-width:575.98px){
    .bm-section{padding:12px 14px}
    .bm-info-grid{grid-template-columns:1fr}
    .bm-pay-cards{grid-template-columns:1fr}
    .bm-cost-grid{grid-template-columns:1fr 1fr}
    .bm-reminder-form{flex-direction:column}
}
</style>

<!-- Customer Information -->
<div class="bm-section" id="bm-payment-summary">
    <div class="bm-section-title"><i class="fa-solid fa-user"></i> Customer Information</div>
    <div class="bm-info-grid">
        <div class="bm-info-item">
            <span class="bm-info-label">Customer Name</span>
            <span class="bm-info-value"><?= esc(($result['first_name'] ?? '') . ' ' . ($result['last_name'] ?? '')) ?></span>
        </div>
        <div class="bm-info-item">
            <span class="bm-info-label">Sales Rep</span>
            <span class="bm-info-value"><?= esc($result['sales_rep'] ?? '-') ?></span>
        </div>
        <div class="bm-info-item">
            <span class="bm-info-label">Phone</span>
            <span class="bm-info-value"><?= esc($result['phone_no'] ?? '-') ?></span>
        </div>
        <div class="bm-info-item">
            <span class="bm-info-label">Sale Date</span>
            <span class="bm-info-value"><?= date_display($result['sale_date'] ?? '') ?: '-' ?></span>
        </div>
        <div class="bm-info-item">
            <span class="bm-info-label">Install Date</span>
            <span class="bm-info-value"><?= date_display($result['install_date'] ?? '') ?: '-' ?></span>
        </div>
        <div class="bm-info-item">
            <span class="bm-info-label">Address</span>
            <span class="bm-info-value"><?= esc(($result['address'] ?? '') . ', ' . ($result['suburb'] ?? '') . ', ' . ($result['state'] ?? '') . ' ' . ($result['postcode'] ?? '')) ?></span>
        </div>
    </div>
</div>

<!-- Payment Summary -->
<div class="bm-section" id="bm-payment-breakdown">
    <div class="bm-section-title"><i class="fa-solid fa-receipt"></i> Cost Summary</div>
    <div class="bm-cost-grid">
        <div class="bm-cost-item">
            <div class="bm-cost-label">System Cost (Inc GST)</div>
            <div class="bm-cost-value"><?= $fmt($totalIncGst) ?></div>
        </div>
        <div class="bm-cost-item">
            <div class="bm-cost-label">After-Sale Extras</div>
            <div class="bm-cost-value"><?= $fmt($afterExtras) ?></div>
        </div>
        <div class="bm-cost-item">
            <div class="bm-cost-label">After-Sale Discount</div>
            <div class="bm-cost-value"><?= $fmt($afterDiscount) ?></div>
        </div>
        <div class="bm-cost-item">
            <div class="bm-cost-label">Total Sale Price</div>
            <div class="bm-cost-value" style="color:#6366f1"><?= $fmt($totalSalePrice) ?></div>
        </div>
    </div>
</div>

<!-- Payment Breakdown Cards -->
<div class="bm-section">
    <div class="bm-section-title"><i class="fa-solid fa-wallet"></i> Payment Breakdown</div>
    <div class="bm-pay-cards">
        <!-- Customer -->
        <div class="bm-pay-card">
            <div class="bm-pay-card-head bm-pay-card-head--customer">Customer</div>
            <div class="bm-pay-card-body">
                <div class="bm-pay-row"><span class="label">Net Payable</span><span class="value"><?= $fmt($netPayable) ?></span></div>
                <div class="bm-pay-row"><span class="label">Paid</span><span class="value"><?= $fmt($paidByCustomer) ?></span></div>
                <div class="bm-pay-row total">
                    <span class="label">Balance</span>
                    <span class="value" style="color:<?= $balanceFromCustomer > 0 ? '#dc2626' : '#16a34a' ?>"><?= $fmt($balanceFromCustomer) ?></span>
                </div>
            </div>
        </div>

        <!-- Finance -->
        <div class="bm-pay-card">
            <div class="bm-pay-card-head bm-pay-card-head--finance">Finance</div>
            <?php if ($financeApplied === 'Yes'): ?>
            <div class="bm-pay-card-body">
                <div class="bm-pay-row"><span class="label">Amount</span><span class="value"><?= $fmt($financedAmount) ?></span></div>
                <div class="bm-pay-row"><span class="label">Fee</span><span class="value"><?= $fmt($financeFee) ?></span></div>
                <div class="bm-pay-row"><span class="label">Received</span><span class="value"><?= $fmt($financeReceived + $financeFeeReceived) ?></span></div>
                <div class="bm-pay-row total">
                    <span class="label">Balance</span>
                    <span class="value" style="color:<?= $financeBalance > 0 ? '#dc2626' : '#16a34a' ?>"><?= $fmt($financeBalance) ?></span>
                </div>
            </div>
            <?php else: ?>
            <div class="bm-pay-na"><i class="fa-solid fa-minus me-1"></i>Not Applied</div>
            <?php endif; ?>
        </div>

        <!-- Rebate -->
        <div class="bm-pay-card">
            <div class="bm-pay-card-head bm-pay-card-head--rebate">Rebate</div>
            <?php if ($rebateApplied === 'Yes'): ?>
            <div class="bm-pay-card-body">
                <div class="bm-pay-row"><span class="label">Amount</span><span class="value"><?= $fmt($rebateAmount) ?></span></div>
                <div class="bm-pay-row"><span class="label">Received</span><span class="value"><?= $fmt($rebateReceived) ?></span></div>
                <div class="bm-pay-row total">
                    <span class="label">Balance</span>
                    <span class="value" style="color:<?= $rebateBalance > 0 ? '#dc2626' : '#16a34a' ?>"><?= $fmt($rebateBalance) ?></span>
                </div>
            </div>
            <?php else: ?>
            <div class="bm-pay-na"><i class="fa-solid fa-minus me-1"></i>Not Applied</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Overall Balance Bar -->
<div class="bm-section">
    <div class="bm-balance-bar <?= $balanceAmount > 0 ? 'danger' : 'success' ?>">
        <div>
            <div style="font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;color:#475569;margin-bottom:2px;">Overall Balance</div>
            <div class="meta">Total Paid: <?= $fmt($totalPaid) ?></div>
        </div>
        <div class="amount"><?= $fmt($balanceAmount) ?></div>
    </div>
</div>

<!-- Payment Records -->
<?php if (!empty($payment['arPayments'])): ?>
<div class="bm-section">
    <div class="bm-section-title"><i class="fa-solid fa-list"></i> Payment Records</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 bm-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Method</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Fee</th>
                    <th>Added By</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payment['arPayments'] as $i => $p): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= date_display($p['payment_date'] ?? '') ?></td>
                    <td><?= esc($p['payment_type'] ?? '') ?></td>
                    <td><?= esc($p['payment_method'] ?? '') ?></td>
                    <td class="text-end fw-semibold"><?= $fmt((float)($p['payment_amount'] ?? 0)) ?></td>
                    <td class="text-end"><?= $fmt((float)($p['fee'] ?? 0)) ?></td>
                    <td><?= esc($p['added_by'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Chase Up History -->
<div class="bm-section">
    <div class="bm-section-title"><i class="fa-solid fa-clock-rotate-left"></i> Chase Up History</div>
    <?php if (!empty($followup)): ?>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 bm-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Reminder Date</th>
                    <th style="min-width:200px;">Remarks</th>
                    <th>Updated By</th>
                    <th class="text-center" style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($followup as $i => $follow): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= date_display($follow['reminder_date'] ?? '') ?></td>
                    <td><?= esc($follow['remarks'] ?? '') ?></td>
                    <td><?= esc($follow['follow_by_name'] ?? '') ?></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-outline-danger delete_boi_reminder" data-id="<?= esc($follow['id']) ?>" title="Delete">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="text-center py-3">
        <span class="text-muted small"><i class="fa-solid fa-inbox me-1"></i>No chase up records yet.</span>
    </div>
    <?php endif; ?>
</div>

<!-- Add Reminder Form -->
<div class="bm-section" style="background:#fafbfc;">
    <div class="bm-section-title"><i class="fa-solid fa-bell"></i> Add Reminder</div>
    <div class="bm-reminder-form">
        <div class="form-group" style="flex:0 0 180px;">
            <label>Reminder Date</label>
            <input type="date" name="reminder_date" class="form-control form-control-sm">
        </div>
        <div class="form-group" style="flex:2;">
            <label>Remarks</label>
            <textarea name="remark" rows="2" class="form-control form-control-sm" placeholder="Enter remarks..."></textarea>
        </div>
    </div>
</div>
