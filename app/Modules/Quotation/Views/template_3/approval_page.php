<?php
$sig = $arLeadInfo['_signature'] ?? null;
if (empty($sig)) return;

$selectedSid = (int)($sig['selected_system'] ?? 0);
$pidNames    = [1 => 'Panel', 2 => 'Inverter', 3 => 'Battery'];

$selectedSystem = null;
foreach ($arLeadInfo['systems'] ?? [] as $i => $sys) {
    $sid = (int)($sys['sid'] ?? ($i + 1));
    if ($selectedSid > 0 && $sid === $selectedSid) {
        $selectedSystem = $sys;
        break;
    }
}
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

    <?= $this->include('\Modules\Quotation\Views\template_3\header-blue-white-outline') ?>

    <div style="padding:10px 45px 40px;">

        <!-- Approval Badge -->
        <div style="text-align:center;padding:30px 0 20px;">
            <div style="display:inline-block;width:70px;height:70px;border-radius:50%;background:#00B894;text-align:center;line-height:70px;">
                <span style="color:#fff;font-size:36px;">&#10003;</span>
            </div>
            <h2 style="font-family:Georgia,'Times New Roman',serif;color:#00B894;font-size:28px;margin:12px 0 4px;">Quotation Approved</h2>
            <p style="color:#888;font-size:13px;margin:0;">
                This quotation has been reviewed and accepted by the customer.
            </p>
        </div>

        <!-- Approval Details -->
        <table style="border:1px solid #E0E0E0;margin-bottom:20px;border-radius:6px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody>
                <tr>
                    <td width="25%" style="background-color:#2D3436;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Approved By</td>
                    <td width="25%" style="padding:8px 15px;font-size:13px;color:#333;font-weight:600;"><?= esc($sig['name'] ?? '') ?></td>
                    <td width="25%" style="background-color:#2D3436;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Approved On</td>
                    <td width="25%" style="padding:8px 15px;font-size:13px;color:#333;"><?= esc($sig['date'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="background-color:#2D3436;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Quotation Ref</td>
                    <td style="padding:8px 15px;font-size:13px;color:#333;"><?= esc($arLeadInfo['quotation_no'] ?? '') ?></td>
                    <td style="background-color:#2D3436;padding:8px 15px;font-size:12px;color:#fff;font-weight:bold;">Customer</td>
                    <td style="padding:8px 15px;font-size:13px;color:#333;"><?= esc($arLeadInfo['customer_name'] ?? '') ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Selected System -->
        <h2 style="font-weight:normal;font-size:22px;line-height:1;margin:20px 0 10px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">
            Selected System
        </h2>

        <!-- System Summary -->
        <table style="padding:8px;margin-bottom:15px;border:1px solid #E0E0E0;background-color:#F9FAFB;border-radius:6px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody><tr>
                <td width="33%" style="border-right:1px solid #E0E0E0;padding:8px 10px;">
                    <span style="font-size:11px;color:#888;">PANEL</span><br>
                    <strong style="font-size:14px;color:#2D3436;"><?= $panel ? number_format((float)$panel['system_size'], 2) . ' kW' : '-' ?></strong>
                </td>
                <td width="33%" style="border-right:1px solid #E0E0E0;padding:8px 10px;">
                    <span style="font-size:11px;color:#888;">INVERTER</span><br>
                    <strong style="font-size:14px;color:#2D3436;"><?= $inverter ? number_format((float)$inverter['system_size'], 2) . ' kW' : '-' ?></strong>
                </td>
                <td width="34%" style="padding:8px 10px;">
                    <span style="font-size:11px;color:#888;">BATTERY</span><br>
                    <strong style="font-size:14px;color:#2D3436;"><?= $battery ? number_format((float)$battery['system_size'], 2) . ' kWh' : '-' ?></strong>
                </td>
            </tr></tbody>
        </table>

        <!-- Product Details -->
        <table style="border:1px solid #E0E0E0;margin-bottom:15px;border-radius:6px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody>
                <tr>
                    <td width="20%" style="background-color:#2D3436;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Component</td>
                    <td width="25%" style="background-color:#2D3436;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Brand</td>
                    <td width="30%" style="background-color:#2D3436;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Model</td>
                    <td width="15%" style="background-color:#2D3436;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Size</td>
                    <td width="10%" style="background-color:#2D3436;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold;">Qty</td>
                </tr>
                <?php foreach ($products as $pi => $prod): ?>
                <tr style="background:<?= $pi % 2 ? '#F5F6F7' : '#fff' ?>;">
                    <td style="padding:6px 12px;font-size:12px;color:#2D3436;font-weight:600;"><?= esc($pidNames[(int)$prod['pid']] ?? 'Product') ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#333;"><?= esc($prod['brand'] ?? '-') ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#333;"><?= esc($prod['model'] ?? '-') ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#333;"><?= esc(($prod['size'] ?? '') . ' ' . ($prod['product_unit'] ?? '')) ?></td>
                    <td style="padding:6px 12px;font-size:12px;color:#333;"><?= esc($prod['product_no'] ?? 1) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Net Payable -->
        <table style="margin-bottom:25px;" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody>
                <tr>
                    <td style="padding:6px 12px;font-size:12px;color:#333;border-bottom:1px solid #E0E0E0;">Total (inc. GST)</td>
                    <td style="padding:6px 12px;font-size:12px;color:#333;text-align:right;border-bottom:1px solid #E0E0E0;">$<?= number_format($totalIncGst, 2) ?></td>
                </tr>
                <tr style="background:#00B894;">
                    <td style="padding:10px 12px;font-size:14px;color:#fff;font-weight:bold;border-radius:4px 0 0 4px;">Net Payable by Customer</td>
                    <td style="padding:10px 12px;font-size:18px;color:#fff;font-weight:bold;text-align:right;border-radius:0 4px 4px 0;">$<?= number_format($netPayable, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Signature -->
        <h2 style="font-weight:normal;font-size:22px;line-height:1;margin:20px 0 10px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">
            Customer Signature
        </h2>

        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tbody><tr>
                <td style="padding:5px;" width="40%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td style="background-color:#2D3436;padding:6px 12px;color:#fff;font-size:12px;font-weight:bold;text-align:center;border-radius:4px 4px 0 0;">Signature</td></tr>
                        <tr><td style="padding:10px;border:1px solid #E0E0E0;text-align:center;background:#fff;">
                            <?php if (!empty($sig['image'])): ?>
                            <img src="<?= $sig['image'] ?>" style="max-height:70px;max-width:220px;" alt="Signature">
                            <?php endif; ?>
                        </td></tr>
                    </tbody></table>
                </td>
                <td style="padding:5px;" width="30%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td style="background-color:#2D3436;padding:6px 12px;color:#fff;font-size:12px;font-weight:bold;text-align:center;border-radius:4px 4px 0 0;">Name</td></tr>
                        <tr><td style="padding:10px;border:1px solid #E0E0E0;text-align:center;font-size:14px;font-weight:700;background:#fff;">
                            <?= esc($sig['name'] ?? '') ?>
                        </td></tr>
                    </tbody></table>
                </td>
                <td style="padding:5px;" width="30%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td style="background-color:#2D3436;padding:6px 12px;color:#fff;font-size:12px;font-weight:bold;text-align:center;border-radius:4px 4px 0 0;">Date</td></tr>
                        <tr><td style="padding:10px;border:1px solid #E0E0E0;text-align:center;font-size:13px;background:#fff;">
                            <?= esc($sig['date'] ?? '') ?>
                        </td></tr>
                    </tbody></table>
                </td>
            </tr></tbody>
        </table>

        <!-- Legal Note -->
        <div style="margin-top:25px;padding:12px 15px;background:#F9FAFB;border:1px solid #E0E0E0;border-left:3px solid #00B894;border-radius:4px;font-size:11px;color:#555;line-height:1.5;">
            <strong style="color:#2D3436;">Declaration:</strong> By signing above, I <?= esc($sig['name'] ?? 'the customer') ?> confirm that I have reviewed the quotation,
            accept all terms and conditions, and authorize <?= esc($appConfig->company_name ?? '') ?> to proceed with the described work.
            This document serves as a binding agreement between both parties.
        </div>

    </div>

    <?= $this->include('\Modules\Quotation\Views\template_3\footer') ?>

</div>
</div>
