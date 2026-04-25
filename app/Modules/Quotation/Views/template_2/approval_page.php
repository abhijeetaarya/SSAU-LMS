<?php
/**
 * Approval Confirmation Page
 * Only rendered when $_signature data exists (signed quotation PDF).
 *
 * Shows: Approval status, selected system details, pricing, signature + name + date.
 */
$sig = $arLeadInfo['_signature'] ?? null;
if (empty($sig)) return;

$selectedSid = (int)($sig['selected_system'] ?? 0);
$pidNames    = [1 => 'Panel', 2 => 'Inverter', 3 => 'Battery'];

// Find the selected system
$selectedSystem = null;
foreach ($arLeadInfo['systems'] ?? [] as $i => $sys) {
    $sid = (int)($sys['sid'] ?? ($i + 1));
    if ($selectedSid > 0 && $sid === $selectedSid) {
        $selectedSystem = $sys;
        break;
    }
}
// Fallback to first system
if (!$selectedSystem && !empty($arLeadInfo['systems'])) {
    $selectedSystem = $arLeadInfo['systems'][0];
}
if (!$selectedSystem) return;

$products   = $selectedSystem['products'] ?? [];
$panel      = $inverter = $battery = null;
foreach ($products as $p) {
    $pid = (int)($p['pid'] ?? 0);
    if ($pid === 1) $panel    = $p;
    if ($pid === 2) $inverter = $p;
    if ($pid === 3) $battery  = $p;
}

$totalIncGst = (float)($selectedSystem['total_inc_gst_cost'] ?? 0);
$charged     = (float)($selectedSystem['charged_to_customer'] ?? 0);
$pocketCost  = (float)($selectedSystem['pocket_cost'] ?? 0);
$netPayable  = $charged > 0 ? $charged : $pocketCost;
?>

<div id="PDFcontentnew">
<div class="pageforprint" style="background:#fff;font-family:Arial,Helvetica,sans-serif;color:#000;">

    <!-- Header -->
    <?= $this->include('\Modules\Quotation\Views\template_2\header-blue-white-outline') ?>

    <div style="padding:10px 40px 40px;">

        <!-- Approval Badge -->
        <div style="text-align:center;padding:30px 0 20px;">
            <div style="display:inline-block;width:70px;height:70px;border-radius:50%;background:#027a48;text-align:center;line-height:70px;">
                <span style="color:#fff;font-size:36px;">&#10003;</span>
            </div>
            <h2 style="font-family:'helvetica',sans-serif;color:#027a48;font-size:28px;margin:12px 0 4px;">Quotation Approved</h2>
            <p style="color:#464646;font-size:13px;margin:0;">
                This quotation has been reviewed and accepted by the customer.
            </p>
        </div>

        <!-- Approval Details -->
        <table style="border:1px solid #eee;margin-bottom:20px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody>
                <tr>
                    <td width="25%" style="background-color:#1a406f;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Approved By</td>
                    <td width="25%" style="padding:8px 15px;font-size:13px;color:#464646;font-weight:600;"><?= esc($sig['name'] ?? '') ?></td>
                    <td width="25%" style="background-color:#1a406f;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Approved On</td>
                    <td width="25%" style="padding:8px 15px;font-size:13px;color:#464646;"><?= esc($sig['date'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="background-color:#1a406f;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Quotation Ref</td>
                    <td style="padding:8px 15px;font-size:13px;color:#464646;"><?= esc($arLeadInfo['quotation_no'] ?? '') ?></td>
                    <td style="background-color:#1a406f;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Customer</td>
                    <td style="padding:8px 15px;font-size:13px;color:#464646;"><?= esc($arLeadInfo['customer_name'] ?? '') ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Selected System -->
        <h2 style="font-weight:normal;font-size:22px;line-height:1;margin:20px 0 10px;font-family:'helvetica',sans-serif;color:#EFAF3D;">
            Selected System
        </h2>

        <!-- System Summary -->
        <table style="background-color:aliceblue;padding:8px;margin-bottom:15px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody><tr>
                <td width="33%" style="border-right:1px solid #333;padding:8px 10px;">
                    <span style="font-size:11px;color:#666;">PANEL</span><br>
                    <strong style="font-size:14px;"><?= $panel ? number_format((float)$panel['system_size'], 2) . ' kW' : '-' ?></strong>
                </td>
                <td width="33%" style="border-right:1px solid #333;padding:8px 10px;">
                    <span style="font-size:11px;color:#666;">INVERTER</span><br>
                    <strong style="font-size:14px;"><?= $inverter ? number_format((float)$inverter['system_size'], 2) . ' kW' : '-' ?></strong>
                </td>
                <td width="34%" style="padding:8px 10px;">
                    <span style="font-size:11px;color:#666;">BATTERY</span><br>
                    <strong style="font-size:14px;"><?= $battery ? number_format((float)$battery['system_size'], 2) . ' kWh' : '-' ?></strong>
                </td>
            </tr></tbody>
        </table>

        <!-- Product Details -->
        <table style="border:1px solid #eee;margin-bottom:15px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody>
                <tr>
                    <td width="20%" style="background-color:#1a406f;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Component</td>
                    <td width="25%" style="background-color:#1a406f;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Brand</td>
                    <td width="30%" style="background-color:#1a406f;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Model</td>
                    <td width="15%" style="background-color:#1a406f;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Size</td>
                    <td width="10%" style="background-color:#1a406f;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Qty</td>
                </tr>
                <?php foreach ($products as $pi => $prod): ?>
                <tr style="background:<?= $pi % 2 ? '#f8f8f8' : '#fff' ?>;">
                    <td style="padding:6px 12px;font-size:12px;color:#464646;font-weight:600;"><?= esc($pidNames[(int)$prod['pid']] ?? 'Product') ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#464646;"><?= esc($prod['brand'] ?? '-') ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#464646;"><?= esc($prod['model'] ?? '-') ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#464646;"><?= esc(($prod['size'] ?? '') . ' ' . ($prod['product_unit'] ?? '')) ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#464646;"><?= esc($prod['product_no'] ?? 1) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Net Payable -->
        <table style="margin-bottom:25px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody>
                <tr>
                    <td style="padding:6px 12px;font-size:12px;color:#464646;">Total (inc. GST)</td>
                    <td style="padding:6px 12px;font-size:12px;color:#464646;text-align:right;">$<?= number_format($totalIncGst, 2) ?></td>
                </tr>
                <tr style="background:#1a406f;">
                    <td style="padding:10px 12px;font-size:14px;color:#fff;font-weight:bold;">Net Payable by Customer</td>
                    <td style="padding:10px 12px;font-size:18px;color:#fff;font-weight:bold;text-align:right;">$<?= number_format($netPayable, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Signature -->
        <h2 style="font-weight:normal;font-size:22px;line-height:1;margin:20px 0 10px;font-family:'helvetica',sans-serif;color:#EFAF3D;">
            Customer Signature
        </h2>

        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody><tr>
                <td style="padding:5px;" width="40%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td style="background-color:#1a406f;padding:6px 12px;color:#fff;font-size:12px;font-weight:bold;text-align:center;">Signature</td></tr>
                        <tr><td style="padding:10px;border:1px solid #ddd;text-align:center;background:#fff;">
                            <?php if (!empty($sig['image'])): ?>
                            <img src="<?= $sig['image'] ?>" style="max-height:70px;max-width:220px;" alt="Signature">
                            <?php endif; ?>
                        </td></tr>
                    </tbody></table>
                </td>
                <td style="padding:5px;" width="30%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td style="background-color:#1a406f;padding:6px 12px;color:#fff;font-size:12px;font-weight:bold;text-align:center;">Name</td></tr>
                        <tr><td style="padding:10px;border:1px solid #ddd;text-align:center;font-size:14px;font-weight:700;background:#fff;">
                            <?= esc($sig['name'] ?? '') ?>
                        </td></tr>
                    </tbody></table>
                </td>
                <td style="padding:5px;" width="30%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td style="background-color:#1a406f;padding:6px 12px;color:#fff;font-size:12px;font-weight:bold;text-align:center;">Date</td></tr>
                        <tr><td style="padding:10px;border:1px solid #ddd;text-align:center;font-size:13px;background:#fff;">
                            <?= esc($sig['date'] ?? '') ?>
                        </td></tr>
                    </tbody></table>
                </td>
            </tr></tbody>
        </table>

        <!-- Legal Note -->
        <div style="margin-top:25px;padding:12px 15px;background:#f8f8f8;border:1px solid #eee;border-radius:4px;font-size:11px;color:#666;line-height:1.5;">
            <strong>Declaration:</strong> By signing above, I <?= esc($sig['name'] ?? 'the customer') ?> confirm that I have reviewed the quotation,
            accept all terms and conditions, and authorize <?= esc($appConfig->company_name ?? '') ?> to proceed with the described work.
            This document serves as a binding agreement between both parties.
        </div>

    </div>

    <!-- Footer -->
    <?= $this->include('\Modules\Quotation\Views\template_2\footer') ?>

</div>
</div>
