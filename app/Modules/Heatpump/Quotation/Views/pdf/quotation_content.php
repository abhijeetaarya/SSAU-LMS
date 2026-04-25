<?php $l = $lead; ?>
<style>
body { font-family: 'Helvetica', sans-serif; font-size: 12px; color: #333; }
.q-header { text-align: center; padding: 20px 0; border-bottom: 3px solid #d32f2f; margin-bottom: 20px; }
.q-header h1 { font-size: 22px; color: #d32f2f; margin: 0; }
.q-header .company { font-size: 10px; color: #666; margin-top: 5px; }
.q-section { margin-bottom: 15px; }
.q-section h3 { font-size: 14px; color: #d32f2f; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-bottom: 10px; }
.q-table { width: 100%; border-collapse: collapse; }
.q-table td, .q-table th { padding: 6px 10px; border: 1px solid #ddd; font-size: 11px; }
.q-table th { background: #f5f5f5; font-weight: 600; text-align: left; }
.q-total { background: #d32f2f; color: #fff; font-size: 14px; font-weight: 700; }
.q-footer { margin-top: 30px; font-size: 9px; color: #999; text-align: center; border-top: 1px solid #eee; padding-top: 10px; }
.q-warranty { background: #fef3f2; border: 1px solid #fecdca; padding: 10px; border-radius: 4px; font-size: 10px; margin-top: 15px; }
</style>

<div class="q-header">
    <h1>Heatpump Quotation</h1>
    <div class="company"><?= esc($l['vendor_name'] ?? '') ?></div>
</div>

<div class="q-section">
    <h3>Customer Details</h3>
    <table class="q-table">
        <tr><th width="30%">Name</th><td><?= esc(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? '')) ?></td></tr>
        <tr><th>Address</th><td><?= esc(implode(', ', array_filter([$l['address'] ?? '', $l['suburb'] ?? '', $l['state'] ?? '', $l['postcode'] ?? '']))) ?></td></tr>
        <tr><th>Phone</th><td><?= esc($l['phone_no'] ?? '') ?></td></tr>
        <tr><th>Email</th><td><?= esc($l['email'] ?? '') ?></td></tr>
        <tr><th>Reference</th><td>#<?= (int)$l['id'] ?> <?= esc($l['ref_no'] ?? '') ?></td></tr>
        <tr><th>Date</th><td><?= date('d/m/Y') ?></td></tr>
    </table>
</div>

<div class="q-section">
    <h3>System Specification</h3>
    <table class="q-table">
        <tr><th width="30%">Product</th><td><?= esc($l['product'] ?? '-') ?></td></tr>
        <tr><th>Brand</th><td><?= esc($l['brand'] ?? '-') ?></td></tr>
        <tr><th>Size</th><td><?= esc($l['size'] ?? '-') ?></td></tr>
        <tr><th>Model</th><td><?= esc($l['model'] ?? '-') ?></td></tr>
        <tr><th>Quantity</th><td><?= (int)($l['quantity'] ?? 1) ?></td></tr>
    </table>
    <p style="margin-top:8px;font-size:11px;">Supply and installation of the <strong><?= esc($l['model'] ?? 'selected') ?> hot water service</strong>.</p>
</div>

<div class="q-section">
    <h3>Pricing</h3>
    <table class="q-table">
        <tr><th width="60%">Total Price (inc GST)</th><td style="text-align:right">$<?= number_format((float)($l['total_due'] ?? 0), 2) ?></td></tr>
        <?php if ((float)($l['total_stc_amount'] ?? 0) > 0): ?>
        <tr><th>Less STC Rebate</th><td style="text-align:right">-$<?= number_format((float)$l['total_stc_amount'], 2) ?></td></tr>
        <?php endif; ?>
        <?php if ((float)($l['total_veec_amount'] ?? 0) > 0): ?>
        <tr><th>Less VEEC Rebate</th><td style="text-align:right">-$<?= number_format((float)$l['total_veec_amount'], 2) ?></td></tr>
        <?php endif; ?>
        <?php if ((float)($l['solar_vic_rebate'] ?? 0) > 0): ?>
        <tr><th>Less Solar VIC Rebate</th><td style="text-align:right">-$<?= number_format((float)$l['solar_vic_rebate'], 2) ?></td></tr>
        <?php endif; ?>
        <?php
        $netPayable = (float)($l['total_due'] ?? 0) - (float)($l['total_stc_amount'] ?? 0) - (float)($l['total_veec_amount'] ?? 0) - (float)($l['solar_vic_rebate'] ?? 0);
        ?>
        <tr class="q-total"><td style="border:none">Amount Payable by Customer</td><td style="text-align:right;border:none">$<?= number_format($netPayable, 2) ?></td></tr>
    </table>
</div>

<div class="q-warranty">
    <strong>Warranty:</strong> With 7 years warranty on the tank. 5 years warranty on heat pump unit. 2 years labour warranty.
</div>

<div class="q-section" style="margin-top:20px">
    <h3>Terms & Conditions</h3>
    <ul style="font-size:10px;line-height:1.6">
        <li>This quotation is valid for 30 days from the date above.</li>
        <li>Installation includes standard installation. Non-standard conditions may incur additional charges.</li>
        <li>Payment is due upon completion of installation unless otherwise agreed.</li>
        <li>All government rebates are subject to eligibility and approval.</li>
    </ul>
</div>

<div class="q-footer">
    This quotation was generated on <?= date('d/m/Y') ?>. Reference: #<?= (int)$l['id'] ?>
</div>
