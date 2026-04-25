<?php
/**
 * Packing Slip PDF Template for mPDF.
 * Pure HTML with inline CSS - NOT a CI4 layout view.
 *
 * Variables available:
 *   $appConfig, $customer, $installer, $slipData, $slipNumber,
 *   $newProducts, $genProducts, $files
 */

$customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
$slipLabel    = 'PS-' . ($customer['id'] ?? 0) . '/' . ($slipNumber ?? 1);
$companyName  = $appConfig->company_name ?? 'Company';
$companyLogo  = $appConfig->company_logo ?? '';
$formData     = $slipData['form_data'] ?? [];
if (is_string($formData)) { $formData = json_decode($formData, true) ?? []; }
?>
<html>
<head>
<style>
    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: 11px;
        color: #333;
        margin: 0;
        padding: 0;
    }
    table { border-collapse: collapse; width: 100%; }
    th, td { padding: 5px 8px; text-align: left; }

    /* Header */
    .header-table { margin-bottom: 15px; }
    .header-table td { border: none; vertical-align: middle; }
    .company-name { font-size: 18px; font-weight: bold; color: #1e293b; }
    .slip-label { font-size: 14px; font-weight: bold; color: #2563eb; text-align: right; }
    .slip-date { font-size: 10px; color: #6b7280; text-align: right; }

    /* Info blocks */
    .info-table { margin-bottom: 12px; border: 1px solid #e5e7eb; border-radius: 6px; }
    .info-table th {
        background: #f8fafc;
        font-size: 10px;
        text-transform: uppercase;
        color: #6b7280;
        border-bottom: 1px solid #e5e7eb;
        padding: 4px 8px;
    }
    .info-table td {
        font-size: 11px;
        padding: 4px 8px;
        border-bottom: 1px solid #f3f4f6;
    }
    .info-label { color: #6b7280; font-size: 10px; width: 100px; }
    .info-value { font-weight: 600; }

    /* Product tables */
    .product-table { margin-bottom: 15px; border: 1px solid #d1d5db; }
    .product-table th {
        background: #1e40af;
        color: #fff;
        font-size: 10px;
        text-transform: uppercase;
        padding: 6px 8px;
        border: 1px solid #1e40af;
    }
    .product-table td {
        border: 1px solid #e5e7eb;
        padding: 5px 8px;
        font-size: 11px;
    }
    .product-table tr:nth-child(even) td { background: #f9fafb; }

    .section-title {
        font-size: 13px;
        font-weight: bold;
        color: #1e293b;
        margin: 15px 0 8px 0;
        padding-bottom: 4px;
        border-bottom: 2px solid #2563eb;
    }

    .prev-section-title {
        font-size: 12px;
        font-weight: bold;
        color: #16a34a;
        margin: 12px 0 6px 0;
        padding-bottom: 3px;
        border-bottom: 1px solid #bbf7d0;
    }

    /* Signatures */
    .sig-table { margin-top: 20px; }
    .sig-table td { border: none; vertical-align: top; padding: 8px 15px; }
    .sig-box {
        border: 1px solid #d1d5db;
        border-radius: 6px;
        padding: 10px;
        min-height: 80px;
        background: #fafbfc;
    }
    .sig-label { font-size: 10px; color: #6b7280; text-transform: uppercase; margin-bottom: 5px; }
    .sig-name { font-weight: bold; font-size: 12px; margin-bottom: 3px; }
    .sig-date { font-size: 9px; color: #6b7280; }
    .sig-image { max-width: 200px; max-height: 60px; }

    /* Remarks */
    .remarks-box {
        margin-top: 10px;
        padding: 8px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #fffbeb;
        font-size: 11px;
    }

    /* Page footer */
    .page-footer {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 9px;
        color: #9ca3af;
        border-top: 1px solid #e5e7eb;
        padding-top: 4px;
    }

    /* Image gallery */
    .image-gallery { margin-top: 10px; }
    .image-gallery img {
        max-width: 200px;
        max-height: 150px;
        margin: 4px;
        border: 1px solid #e5e7eb;
        border-radius: 4px;
    }
</style>
</head>
<body>

<!-- Header -->
<table class="header-table">
    <tr>
        <td style="width:60%;">
            <?php if (!empty($companyLogo)): ?>
            <img src="<?= $companyLogo ?>" style="max-height:50px; margin-bottom:5px;" /><br/>
            <?php endif; ?>
            <span class="company-name"><?= htmlspecialchars($companyName, ENT_QUOTES) ?></span>
        </td>
        <td style="width:40%;">
            <div class="slip-label">PACKING SLIP</div>
            <div class="slip-label" style="font-size:12px;">#<?= htmlspecialchars($slipLabel, ENT_QUOTES) ?></div>
            <div class="slip-date">Date: <?= date('d/m/Y') ?></div>
        </td>
    </tr>
</table>

<!-- Customer Info -->
<table class="info-table">
    <tr>
        <td class="info-label">Job No:</td>
        <td class="info-value"><?= htmlspecialchars($customer['ref_no'] ?? '-', ENT_QUOTES) ?></td>
        <td class="info-label">Contact:</td>
        <td class="info-value"><?= htmlspecialchars($customer['phone_no'] ?? '-', ENT_QUOTES) ?></td>
    </tr>
    <tr>
        <td class="info-label">Customer:</td>
        <td class="info-value"><?= htmlspecialchars($customerName ?: '-', ENT_QUOTES) ?></td>
        <td class="info-label">Email:</td>
        <td class="info-value"><?= htmlspecialchars($customer['email'] ?? '-', ENT_QUOTES) ?></td>
    </tr>
    <tr>
        <td class="info-label">Address:</td>
        <td class="info-value" colspan="3"><?= htmlspecialchars($customer['address'] ?? '-', ENT_QUOTES) ?></td>
    </tr>
    <tr>
        <td class="info-label">Installer:</td>
        <td class="info-value"><?= htmlspecialchars($installer['installer_name'] ?? '-', ENT_QUOTES) ?></td>
        <td class="info-label">Install Date:</td>
        <td class="info-value"><?= htmlspecialchars($customer['scheduled_install_date'] ?? '-', ENT_QUOTES) ?></td>
    </tr>
    <?php if (!empty($formData['pickup_from'])): ?>
    <tr>
        <td class="info-label">Pickup From:</td>
        <td class="info-value" colspan="3"><?= nl2br(htmlspecialchars($formData['pickup_from'], ENT_QUOTES)) ?></td>
    </tr>
    <?php endif; ?>
</table>

<!-- New Products -->
<?php if (!empty($newProducts)): ?>
<div class="section-title">Products Released</div>
<table class="product-table">
    <thead>
        <tr>
            <th style="width:5%;">#</th>
            <th>Product</th>
            <th>Brand</th>
            <th>Size</th>
            <th>Model</th>
            <th style="width:10%; text-align:right;">Qty</th>
        </tr>
    </thead>
    <tbody>
        <?php $n = 1; foreach ($newProducts as $p): ?>
        <tr>
            <td><?= $n++ ?></td>
            <td><?= htmlspecialchars($p['product_name'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($p['brand_name'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($p['size_name'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($p['model_name'] ?? '-', ENT_QUOTES) ?></td>
            <td style="text-align:right; font-weight:bold;"><?= (int)($p['assigned'] ?? 0) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- Previously Released Products -->
<?php if (!empty($genProducts)): ?>
<div class="prev-section-title">Previously Released Products</div>
<table class="product-table">
    <thead>
        <tr>
            <th style="width:5%;">#</th>
            <th>Product</th>
            <th>Brand</th>
            <th>Size</th>
            <th>Model</th>
            <th style="width:10%; text-align:right;">Qty</th>
            <th>Released On</th>
            <th>Packed By</th>
        </tr>
    </thead>
    <tbody>
        <?php $n = 1; foreach ($genProducts as $gp): ?>
        <tr>
            <td><?= $n++ ?></td>
            <td><?= htmlspecialchars($gp['product_name'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($gp['brand_name'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($gp['size_name'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($gp['model_name'] ?? '-', ENT_QUOTES) ?></td>
            <td style="text-align:right;"><?= (int)($gp['assigned'] ?? 0) ?></td>
            <td><?= htmlspecialchars($gp['released_on'] ?? '-', ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($gp['packed_by'] ?? '-', ENT_QUOTES) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- Signatures -->
<table class="sig-table">
    <tr>
        <td style="width:50%;">
            <div class="sig-box">
                <div class="sig-label">Packed By</div>
                <div class="sig-name"><?= htmlspecialchars($slipData['packed_by'] ?? '', ENT_QUOTES) ?></div>
                <?php if (!empty($slipData['packed_by_sign'])): ?>
                <img src="<?= $slipData['packed_by_sign'] ?>" class="sig-image" />
                <?php endif; ?>
                <div class="sig-date">Date: <?= htmlspecialchars($slipData['packed_by_sign_date'] ?? date('d/m/Y'), ENT_QUOTES) ?></div>
            </div>
        </td>
        <td style="width:50%;">
            <div class="sig-box">
                <div class="sig-label">Received By</div>
                <div class="sig-name"><?= htmlspecialchars($slipData['received_by'] ?? '', ENT_QUOTES) ?></div>
                <?php if (!empty($slipData['received_by_sign'])): ?>
                <img src="<?= $slipData['received_by_sign'] ?>" class="sig-image" />
                <?php endif; ?>
                <div class="sig-date">Date: <?= htmlspecialchars($slipData['received_by_sign_date'] ?? date('d/m/Y'), ENT_QUOTES) ?></div>
            </div>
        </td>
    </tr>
</table>

<!-- Uploaded Images -->
<?php if (!empty($files)): ?>
<div class="section-title">Attached Images</div>
<div class="image-gallery">
    <?php foreach ($files as $file): ?>
        <?php
            $ext = strtolower(pathinfo($file['filename'] ?? '', PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])):
        ?>
        <img src="<?= $file['fileurl'] ?? '' ?>" />
        <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Remarks -->
<?php if (!empty($formData['remarks'])): ?>
<div class="remarks-box">
    <strong>Remarks:</strong><br/>
    <?= nl2br(htmlspecialchars($formData['remarks'], ENT_QUOTES)) ?>
</div>
<?php endif; ?>

<!-- Page Footer -->
<div class="page-footer">
    <?= htmlspecialchars($companyName, ENT_QUOTES) ?> | Packing Slip #<?= htmlspecialchars($slipLabel, ENT_QUOTES) ?> | Generated: <?= date('d/m/Y H:i') ?> | Page {PAGENO} of {nbpg}
</div>

</body>
</html>
