<?php $inv = $invoice; $cfg = $appConfig; ?>
<html><head><style>
body{font-family:Arial,sans-serif;color:#1e293b;font-size:14px;margin:0;padding:30px;}
.header{display:flex;justify-content:space-between;margin-bottom:30px;}
.company{font-weight:700;font-size:16px;}
.company-meta{font-size:11px;color:#64748b;}
.inv-title{font-size:24px;font-weight:800;color:#1e293b;}
.inv-no{font-size:12px;color:#64748b;}
.bill-to{margin-bottom:20px;}
.bill-label{font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;}
table{width:100%;border-collapse:collapse;margin-bottom:20px;}
th{text-align:left;padding:8px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;border-bottom:2px solid #e5e7eb;}
td{padding:8px;border-bottom:1px solid #f1f5f9;}
.total td{border-top:2px solid #1e293b;font-weight:800;font-size:16px;}
.footer{margin-top:40px;padding-top:16px;border-top:1px solid #e5e7eb;font-size:10px;color:#94a3b8;text-align:center;}
</style></head><body>

<table style="border:none;margin-bottom:24px"><tr>
<td style="border:none;padding:0">
    <div class="inv-title">INVOICE</div>
    <div class="inv-no">#<?= esc($inv['invoice_no'] ?? '') ?></div>
</td>
<td style="border:none;padding:0;text-align:right">
    <div class="company"><?= esc($cfg->company_name ?? '') ?></div>
    <div class="company-meta"><?= esc($cfg->address ?? '') ?></div>
    <div class="company-meta"><?= esc($cfg->email ?? '') ?> | <?= esc($cfg->phone_no ?? '') ?></div>
    <?php if(!empty($cfg->abn)):?><div class="company-meta">ABN: <?= esc($cfg->abn) ?></div><?php endif;?>
</td>
</tr></table>

<table style="border:none;margin-bottom:20px"><tr>
<td style="border:none;padding:0;width:50%">
    <div class="bill-label">Bill To</div>
    <div style="font-weight:600"><?= esc($inv['customer_name'] ?? '') ?></div>
    <div style="font-size:12px;color:#64748b"><?= esc(trim(($inv['address'] ?? '').' '.($inv['suburb'] ?? '').' '.($inv['state'] ?? '').' '.($inv['postcode'] ?? ''))) ?></div>
</td>
<td style="border:none;padding:0;text-align:right">
    <div class="bill-label">Invoice Date</div>
    <div style="font-weight:600"><?= !empty($inv['invoice_date']) ? date('d M Y', strtotime($inv['invoice_date'])) : '-' ?></div>
    <div style="font-size:12px;color:#64748b;margin-top:6px">Ticket: <?= esc($inv['ticket_no'] ?? '') ?></div>
    <div style="font-size:12px;color:#64748b">Ref: <?= esc($inv['warranty_claim_ref_no'] ?? '-') ?></div>
</td>
</tr></table>

<table>
<thead><tr><th>Description</th><th style="text-align:right">Amount</th></tr></thead>
<tbody>
<tr><td>Warranty claim — <?= esc($inv['product_have_issue'] ?? 'Product issue') ?></td><td style="text-align:right">$<?= number_format((float)($inv['invoice_amount'] ?? 0), 2) ?></td></tr>
<tr><td style="color:#64748b">GST</td><td style="text-align:right;color:#64748b">$<?= number_format((float)($inv['gst_amount'] ?? 0), 2) ?></td></tr>
</tbody>
<tfoot><tr class="total"><td>Total</td><td style="text-align:right">$<?= number_format((float)($inv['total_amount'] ?? 0), 2) ?></td></tr></tfoot>
</table>

<div class="footer">
    <?= esc($cfg->company_name ?? '') ?> | <?= esc($cfg->address ?? '') ?>
    <?php if(!empty($cfg->abn)):?> | ABN: <?= esc($cfg->abn) ?><?php endif;?>
</div>

</body></html>
