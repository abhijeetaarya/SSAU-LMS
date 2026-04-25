<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Packing Slip <?php echo esc($slipNumber ?? ''); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 12px; color: #333; margin: 0; padding: 20px; }

        .ps-header { display: table; width: 100%; border-bottom: 3px solid #1a56db; padding-bottom: 12px; margin-bottom: 15px; }
        .ps-header-left { display: table-cell; vertical-align: middle; width: 50%; }
        .ps-header-right { display: table-cell; vertical-align: middle; width: 50%; text-align: right; }
        .ps-logo { max-height: 50px; }
        .ps-title { font-size: 22px; font-weight: 700; color: #1a56db; margin-bottom: 2px; }
        .ps-slip-no { font-size: 13px; color: #555; }

        .ps-info-table { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
        .ps-info-table td { padding: 4px 8px; vertical-align: top; font-size: 11px; }
        .ps-info-table .lbl { color: #777; font-weight: 600; width: 120px; }
        .ps-info-table .val { color: #333; }

        .ps-section-title { font-size: 13px; font-weight: 700; color: #1a56db; margin: 15px 0 8px; padding-bottom: 3px; border-bottom: 1px solid #ddd; }

        .ps-products { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .ps-products th { background: #1a56db; color: #fff; padding: 7px 8px; font-size: 11px; font-weight: 600; text-align: left; }
        .ps-products td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
        .ps-products tr:nth-child(even) td { background: #f9fafb; }
        .ps-products .text-end { text-align: right; }

        .ps-signatures { display: table; width: 100%; margin-top: 30px; }
        .ps-sign-col { display: table-cell; width: 50%; vertical-align: top; padding: 0 15px; }
        .ps-sign-label { font-size: 11px; color: #777; font-weight: 600; margin-bottom: 5px; }
        .ps-sign-name { font-size: 12px; font-weight: 600; margin-bottom: 5px; }
        .ps-sign-img { max-width: 180px; max-height: 60px; margin-bottom: 3px; }
        .ps-sign-date { font-size: 10px; color: #999; }
        .ps-sign-line { border-top: 1px solid #333; width: 200px; margin-top: 50px; padding-top: 4px; font-size: 10px; color: #777; }

        .ps-footer { margin-top: 30px; padding-top: 10px; border-top: 2px solid #e5e7eb; text-align: center; font-size: 10px; color: #999; }
        .ps-footer strong { color: #555; }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="ps-header">
        <div class="ps-header-left">
            <?php if (!empty($companyLogo)): ?>
            <img src="<?php echo esc($companyLogo); ?>" alt="Logo" class="ps-logo" />
            <?php endif; ?>
            <?php if (!empty($companyName)): ?>
            <div style="font-size:16px;font-weight:700;color:#333;margin-top:4px;"><?php echo esc($companyName); ?></div>
            <?php endif; ?>
        </div>
        <div class="ps-header-right">
            <div class="ps-title">PACKING SLIP</div>
            <div class="ps-slip-no"><?php echo esc($slipNumber ?? ''); ?></div>
            <div style="font-size:11px;color:#555;margin-top:3px;">Date: <?php echo esc($slipDate ?? date('d/m/Y')); ?></div>
        </div>
    </div>

    <!-- Customer Info -->
    <table class="ps-info-table">
        <tr>
            <td class="lbl">Job No:</td>
            <td class="val"><?php echo esc($customer['ref_no'] ?? $customer['lms_id'] ?? '-'); ?></td>
            <td class="lbl">Sale Date:</td>
            <td class="val"><?php echo esc($customer['sale_date'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Customer:</td>
            <td class="val"><?php echo esc(trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')) ?: '-'); ?></td>
            <td class="lbl">Install Date:</td>
            <td class="val"><?php echo esc($customer['scheduled_install_date'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Address:</td>
            <td class="val" colspan="3"><?php echo esc($customer['address'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Contact:</td>
            <td class="val"><?php echo esc($customer['phone_no'] ?? $customer['contact'] ?? '-'); ?></td>
            <td class="lbl">Installer:</td>
            <td class="val"><?php echo esc($installer['installer_name'] ?? '-'); ?></td>
        </tr>
    </table>

    <!-- Products -->
    <div class="ps-section-title">Products</div>
    <table class="ps-products">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Brand</th>
                <th>Size</th>
                <th>Model</th>
                <th class="text-end">Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($products)): ?>
                <?php $idx = 1; foreach ($products as $p): ?>
                <tr>
                    <td><?php echo $idx++; ?></td>
                    <td><?php echo esc($p['product_name'] ?? '-'); ?></td>
                    <td><?php echo esc($p['brand_name'] ?? '-'); ?></td>
                    <td><?php echo esc($p['size_name'] ?? '-'); ?></td>
                    <td><?php echo esc($p['model_name'] ?? '-'); ?></td>
                    <td class="text-end"><?php echo esc($p['assigned'] ?? $p['quantity'] ?? 0); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;color:#999;padding:15px;">No products listed.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Signatures -->
    <div class="ps-signatures">
        <div class="ps-sign-col">
            <div class="ps-sign-label">Packed By</div>
            <div class="ps-sign-name"><?php echo esc($slipData['packed_by'] ?? '-'); ?></div>
            <?php if (!empty($slipData['packed_by_sign'])): ?>
            <img src="<?php echo esc($slipData['packed_by_sign']); ?>" alt="Packed By Signature" class="ps-sign-img" />
            <?php else: ?>
            <div class="ps-sign-line">Signature</div>
            <?php endif; ?>
            <?php if (!empty($slipData['packed_by_sign_date'])): ?>
            <div class="ps-sign-date">Date: <?php echo esc($slipData['packed_by_sign_date']); ?></div>
            <?php endif; ?>
        </div>
        <div class="ps-sign-col">
            <div class="ps-sign-label">Received By</div>
            <div class="ps-sign-name"><?php echo esc($slipData['received_by'] ?? '-'); ?></div>
            <?php if (!empty($slipData['received_by_sign'])): ?>
            <img src="<?php echo esc($slipData['received_by_sign']); ?>" alt="Received By Signature" class="ps-sign-img" />
            <?php else: ?>
            <div class="ps-sign-line">Signature</div>
            <?php endif; ?>
            <?php if (!empty($slipData['received_by_sign_date'])): ?>
            <div class="ps-sign-date">Date: <?php echo esc($slipData['received_by_sign_date']); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <div class="ps-footer">
        <?php if (!empty($companyName)): ?>
        <strong><?php echo esc($companyName); ?></strong><br>
        <?php endif; ?>
        <?php if (!empty($companyAddress)): ?>
        <?php echo esc($companyAddress); ?><br>
        <?php endif; ?>
        <?php if (!empty($companyPhone)): ?>
        Phone: <?php echo esc($companyPhone); ?>
        <?php endif; ?>
        <?php if (!empty($companyEmail)): ?>
        &nbsp;|&nbsp; Email: <?php echo esc($companyEmail); ?>
        <?php endif; ?>
    </div>

</body>
</html>
