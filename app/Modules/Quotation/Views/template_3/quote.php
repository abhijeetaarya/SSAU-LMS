<?php if (!empty($arLeadInfo['systems'])): ?>
<?php foreach ($arLeadInfo['systems'] as $system):

    $products   = $system['products'] ?? [];
    $panel      = null;
    $inverter   = null;
    $battery    = null;

    foreach ($products as $p) {
        $pid = (int) ($p['pid'] ?? 0);
        if ($pid === 1) $panel    = $p;
        if ($pid === 2) $inverter = $p;
        if ($pid === 3) $battery  = $p;
    }

    $panelSize   = $panel   ? number_format((float) $panel['system_size'], 2)   . ' kW'  : '-';
    $batterySize = $battery ? number_format((float) $battery['system_size'], 2) . ' kWh' : '-';
    $inverterSize= $inverter? number_format((float) $inverter['system_size'], 2). ' kW'  : '-';
    $totalPrice  = !empty($system['charged_to_customer']) ? '$' . number_format((float) $system['charged_to_customer'], 2) : (!empty($system['total_inc_gst_cost']) ? '$' . number_format((float) $system['total_inc_gst_cost'], 2) : '-');
    $stcCount    = (int) ($system['no_stc'] ?? 0);
    $stcRate     = (float) ($system['stc_rate'] ?? 0);
    $stcPrice    = (float) ($system['stc_price'] ?? 0);
?>

<!-- SYSTEM PAGE 1: System Details + Products + Site -->
<div id="PDFcontentnew">
    <div class="pageforprint" style="background:#F9FAFB;">
        <?= $this->include('\Modules\Quotation\Views\template_3\header-blue-white-outline') ?>
        <div style="padding-left:40px;padding-right:40px;">
            <div style="float:left;width:100%">
                <div style="padding-top:10px">

                    <!-- Section: System Details -->
                    <div style="padding:10px 0;color:#333;margin-left:5px;">
                        <h2 style="font-weight:normal;font-size:25px;line-height:1;margin:0 0 10px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">System Details</h2>
                    </div>

                    <!-- System Summary Bar -->
                    <div style="padding:6px 0;color:#333;margin-left:5px;">
                        <table width="96%" border="0" cellspacing="4" cellpadding="0">
                            <tbody><tr>
                                <td width="24%">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #00B894;background-color:#fff;">
                                        <tbody><tr>
                                            <td width="35%" style="text-align:center;padding:10px 4px;"><img src="<?= base_url('public/assets/img/quotation/panels.png') ?>"/></td>
                                            <td width="65%" style="padding:8px 6px;"><span style="font-size:10px;color:#888;text-transform:uppercase;font-weight:bold;">System Size</span><br><strong style="font-size:14px;color:#2D3436;"><?= esc($panelSize) ?></strong></td>
                                        </tr></tbody>
                                    </table>
                                </td>
                                <td width="24%">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #FDCB6E;background-color:#fff;">
                                        <tbody><tr>
                                            <td width="35%" style="text-align:center;padding:10px 4px;"><img src="<?= base_url('public/assets/img/quotation/battery.png') ?>"/></td>
                                            <td width="65%" style="padding:8px 6px;"><span style="font-size:10px;color:#888;text-transform:uppercase;font-weight:bold;">Battery Size</span><br><strong style="font-size:14px;color:#2D3436;"><?= esc($batterySize) ?></strong></td>
                                        </tr></tbody>
                                    </table>
                                </td>
                                <td width="24%">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #00B894;background-color:#fff;">
                                        <tbody><tr>
                                            <td width="35%" style="text-align:center;padding:10px 4px;"><img src="<?= base_url('public/assets/img/quotation/panels.png') ?>"/></td>
                                            <td width="65%" style="padding:8px 6px;"><span style="font-size:10px;color:#888;text-transform:uppercase;font-weight:bold;">Inverter Size</span><br><strong style="font-size:14px;color:#2D3436;"><?= esc($inverterSize) ?></strong></td>
                                        </tr></tbody>
                                    </table>
                                </td>
                                <td width="24%">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #2D3436;background-color:#fff;">
                                        <tbody><tr>
                                            <td width="35%" style="text-align:center;padding:10px 4px;"><img src="<?= base_url('public/assets/img/quotation/price.png') ?>"/></td>
                                            <td width="65%" style="padding:8px 6px;"><span style="font-size:10px;color:#888;text-transform:uppercase;font-weight:bold;">Total Price</span><br><strong style="font-size:14px;color:#2D3436;"><?= esc($totalPrice) ?></strong></td>
                                        </tr></tbody>
                                    </table>
                                </td>
                            </tr></tbody>
                        </table>
                    </div>

                    <!-- Product Details -->
                    <div style="padding:10px 0;color:#333;margin-left:5px;">
                        <?php foreach ($products as $product):
                            $pidNames = [1 => 'Panel', 2 => 'Inverter', 3 => 'Battery'];
                            $pidLabel = $pidNames[(int)$product['pid']] ?? 'Product';
                            $docs     = $product['docs'] ?? [];
                        ?>
                        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border-left:3px solid #00B894;margin-top:10px;background-color:#fff;border:1px solid #E0E0E0;border-left:3px solid #00B894;">
                            <tbody><tr>
                                <td style="padding:12px 10px;" width="20%">
                                    <span style="font-size:16px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;font-weight:bold;"><?= esc($pidLabel) ?></span>
                                </td>
                                <td width="40%" style="font-size:12px;color:#333;padding:10px 15px;border-left:1px solid #E0E0E0;">
                                    <p style="margin:0 0 5px;"><strong>Brand</strong>: <?= esc($product['brand'] ?? '-') ?></p>
                                    <p style="margin:0 0 5px;"><strong>Model</strong>: <?= esc($product['model'] ?? '-') ?></p>
                                    <p style="margin:0 0 5px;">
                                        <strong>Size</strong>: <?= esc($product['size'] ?? '-') ?> <?= esc($product['product_unit'] ?? '') ?>
                                        &nbsp;&nbsp;|&nbsp;&nbsp;
                                        <strong>Qty</strong>: <?= esc($product['product_no'] ?? 1) ?>
                                    </p>
                                    <?php if (!empty($product['manufacturer_url']) || !empty($product['manufacturer_contact_no'])): ?>
                                    <p style="margin:5px 0 0;padding-top:5px;border-top:1px solid #E0E0E0;">
                                        <?php if (!empty($product['manufacturer_url'])): ?>
                                        <span style="font-size:11px;color:#00B894;"><strong>Web</strong>: <a href="<?= esc($product['manufacturer_url']) ?>" target="_blank" style="color:#00B894;text-decoration:none;"><?= esc(parse_url($product['manufacturer_url'], PHP_URL_HOST) ?: $product['manufacturer_url']) ?></a></span><br>
                                        <?php endif; ?>
                                        <?php if (!empty($product['manufacturer_contact_no'])): ?>
                                        <span style="font-size:11px;color:#00B894;"><strong>Call</strong>: <?= esc($product['manufacturer_contact_no']) ?></span>
                                        <?php endif; ?>
                                    </p>
                                    <?php endif; ?>
                                </td>
                                <td width="40%" style="font-size:12px;color:#333;padding:10px 15px;">
                                    <?php if (!empty($docs)): ?>
                                    <table border="0" align="center" cellpadding="0" cellspacing="4"><tbody><tr>
                                        <?php foreach ($docs as $doc): ?>
                                        <td style="background-color:#00B894;border-radius:4px;padding:4px 10px;color:#fff;font-size:11px;text-align:center;">
                                            <?php if (!empty($doc['fileurl'])): ?>
                                            <a href="<?= esc($doc['fileurl']) ?>" target="_blank" style="color:#fff;text-decoration:none;"><?= esc($doc['doc_type'] ?? 'Document') ?></a>
                                            <?php else: ?>
                                            <?= esc($doc['doc_type'] ?? 'Document') ?>
                                            <?php endif; ?>
                                        </td>
                                        <?php endforeach; ?>
                                    </tr></tbody></table>
                                    <?php else: ?>
                                    <span style="color:#888;font-size:11px;">No documents</span>
                                    <?php endif; ?>
                                </td>
                            </tr></tbody>
                        </table>
                        <?php endforeach; ?>
                    </div>

                    <!-- Site Specific Details -->
                    <?php
                    $siteDetails = $arLeadInfo['site_details'] ?? [];
                    $displayFields = array_filter($siteDetails, function($f) {
                        if (str_ends_with(array_search($f, $GLOBALS['__site_arr'] ?? []) ?: '', '_other')) return false;
                        return !empty($f['value']) && $f['type'] !== 'textarea';
                    });
                    $cleanFields = [];
                    foreach ($siteDetails as $key => $f) {
                        if ($f['type'] === 'textarea' || str_ends_with($key, '_other')) continue;
                        $val = $f['value'] ?? '-';
                        if (strtolower($val) === 'other' && isset($siteDetails[$key . '_other'])) {
                            $otherVal = $siteDetails[$key . '_other']['value'] ?? '';
                            if ($otherVal) $val = $otherVal;
                        }
                        $cleanFields[] = ['label' => $f['label'], 'value' => $val];
                    }
                    ?>
                    <?php if (!empty($cleanFields)): ?>
                    <div style="padding:10px 0;color:#333;margin-left:5px;">
                        <h2 style="font-weight:normal;font-size:22px;line-height:1;margin:0 0 10px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">Site Specific Details</h2>
                        <table style="border:1px solid #E0E0E0;border-radius:4px;" width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <?php
                                $pairs = array_chunk($cleanFields, 2);
                                foreach ($pairs as $ri => $pair):
                                    $bgAlt = ($ri % 2 === 1) ? 'background-color:#F5F6F7;' : 'background-color:#fff;';
                                ?>
                                <tr>
                                    <td width="25%" style="background-color:#2D3436;padding:6px 15px;font-size:12px;color:#fff;"><?= esc($pair[0]['label']) ?></td>
                                    <td width="25%" style="padding:6px 15px;font-size:12px;color:#333;<?= $bgAlt ?>"><?= esc($pair[0]['value'] ?: '-') ?></td>
                                    <?php if (isset($pair[1])): ?>
                                    <td width="25%" style="background-color:#2D3436;padding:6px 15px;font-size:12px;color:#fff;"><?= esc($pair[1]['label']) ?></td>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;<?= $bgAlt ?>"><?= esc($pair[1]['value'] ?: '-') ?></td>
                                    <?php else: ?>
                                    <td width="25%" style="background-color:#2D3436;padding:6px 15px;font-size:12px;color:#fff;">&nbsp;</td>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;">&nbsp;</td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
        <?= $this->include('\Modules\Quotation\Views\template_3\footer') ?>
    </div>
</div>

<!-- SYSTEM: Panel Layout Design -->
<?= view('\Modules\Quotation\Views\template_3\panel_layout', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig, '_single_system' => $system]) ?>

<!-- SYSTEM: Solar ROI (if Google Solar data available) -->
<?php if (!empty($system['solar_roi'])):
    $__solarSystem = $system;
?>
<?= view('\Modules\Quotation\Views\template_3\solar_roi', ['system' => $__solarSystem, 'arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
<?php endif; ?>

<!-- SYSTEM PAGE 2: Pricing Details -->
<div id="PDFcontentnew">
    <div class="pageforprint" style="background:#F9FAFB;">
        <?= $this->include('\Modules\Quotation\Views\template_3\header-blue-white-outline') ?>
        <div style="padding-left:40px;padding-right:40px;">
            <div style="float:left;width:100%">
                <div style="margin-top:20px;padding:10px 0;margin-left:5px;">

                    <h2 style="font-weight:normal;font-size:25px;line-height:1;margin:0 0 20px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">Pricing Details</h2>

                    <!-- Info boxes -->
                    <table style="padding-top:0;" width="100%" border="0" cellspacing="4" cellpadding="0">
                        <tbody><tr>
                            <td width="34%">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                    <td style="background-color:#fff;border:1px solid #E0E0E0;border-top:2px solid #00B894;padding:8px;font-size:12px;color:#333;text-align:center;border-radius:4px;"><strong style="color:#2D3436;">Rebate type</strong><br><span style="color:#00B894;"><?= esc($arLeadInfo['system_type'] ?? 'Solar PV') ?></span></td>
                                </tr></tbody></table>
                            </td>
                            <td width="33%">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                    <td style="background-color:#fff;border:1px solid #E0E0E0;border-top:2px solid #FDCB6E;padding:8px;font-size:12px;color:#333;text-align:center;border-radius:4px;"><strong style="color:#2D3436;">Tentative install date</strong><br><span style="color:#FDCB6E;"><?= esc($arLeadInfo['scheduled_install_date'] ?? '-') ?></span></td>
                                </tr></tbody></table>
                            </td>
                            <td>
                                <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                    <td style="background-color:#fff;border:1px solid #E0E0E0;border-top:2px solid #2D3436;padding:8px;font-size:12px;color:#333;text-align:center;border-radius:4px;"><strong style="color:#2D3436;">Sales person</strong><br><?= esc($arLeadInfo['sales_rep'] ?? '-') ?> / <?= esc($arLeadInfo['sales_rep_no'] ?? '') ?></td>
                                </tr></tbody></table>
                            </td>
                        </tr></tbody>
                    </table>

                    <!-- Pricing Table -->
                    <div style="margin-top:15px;">
                        <?php
                        $totalIncGst    = (float) ($system['total_inc_gst_cost'] ?? 0);
                        $gstAmount      = (float) ($system['total_gst_cost'] ?? round($totalIncGst / 11, 2));
                        $pocketCost     = (float) ($system['pocket_cost'] ?? 0);
                        $charged        = (float) ($system['charged_to_customer'] ?? 0);
                        $otherCosts     = $system['otherCostData'] ?? [];
                        $rebateCosts    = $system['rebateCostData'] ?? [];
                        $rebateApplied  = ($arLeadInfo['rebate_applied'] ?? '') === 'Yes';

                        $btyStcCount = (int) ($system['no_battery_stc'] ?? 0);
                        $btyStcRate  = (float) ($system['battery_stc_rate'] ?? 0);
                        $btyStcPrice = (float) ($system['battery_stc_price'] ?? 0);

                        $runningTotal = $totalIncGst;
                        ?>
                        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-radius:4px;background-color:#fff;">
                            <tbody>
                                <tr>
                                    <td width="50%" style="background-color:#2D3436;padding:6px 15px;font-size:12px;color:#fff;font-weight:bold;">Description</td>
                                    <td style="background-color:#2D3436;padding:6px 15px;font-size:12px;color:#fff;font-weight:bold;text-align:right;">Amount</td>
                                </tr>

                                <tr>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;">Total cost inc. GST</td>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;text-align:right;"><?= $totalIncGst > 0 ? '$' . number_format($totalIncGst, 2) : '-' ?></td>
                                </tr>

                                <tr style="background:#F5F6F7;">
                                    <td style="padding:6px 15px;font-size:12px;color:#333;">Included GST</td>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;text-align:right;"><?= $gstAmount > 0 ? '$' . number_format($gstAmount, 2) : '-' ?></td>
                                </tr>

                                <?php foreach ($otherCosts as $oc):
                                    $isDiscount = ($oc['type'] === 'discount');
                                    if ($isDiscount) { $runningTotal -= (float) $oc['cost_inc_gst']; }
                                    else { $runningTotal += (float) $oc['cost_inc_gst']; }
                                ?>
                                <tr>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;"><?= esc($oc['reason'] ?? $oc['type']) ?></td>
                                    <td style="padding:6px 15px;font-size:12px;color:<?= $isDiscount ? '#D63031' : '#333' ?>;text-align:right;">
                                        <?= $isDiscount ? '-' : '' ?>$<?= number_format((float) $oc['cost_inc_gst'], 2) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>

                                <?php if ($stcCount > 0 && $stcRate > 0): ?>
                                <?php $runningTotal -= $stcPrice; ?>
                                <tr style="background:#F5F6F7;">
                                    <td style="padding:6px 15px;font-size:12px;color:#333;"><?= $stcCount ?> PV STCs &times; $<?= number_format($stcRate, 2) ?></td>
                                    <td style="padding:6px 15px;font-size:12px;color:#D63031;text-align:right;">-$<?= number_format($stcPrice, 2) ?></td>
                                </tr>
                                <?php endif; ?>

                                <?php if ($btyStcCount > 0 && $btyStcRate > 0): ?>
                                <?php $runningTotal -= $btyStcPrice; ?>
                                <tr>
                                    <td style="padding:6px 15px;font-size:12px;color:#333;"><?= $btyStcCount ?> BTY STCs &times; $<?= number_format($btyStcRate, 2) ?></td>
                                    <td style="padding:6px 15px;font-size:12px;color:#D63031;text-align:right;">-$<?= number_format($btyStcPrice, 2) ?></td>
                                </tr>
                                <?php endif; ?>

                                <?php if ($rebateApplied && !empty($rebateCosts)): ?>
                                <?php foreach ($rebateCosts as $rc):
                                    $rebateAmt = (float) ($rc['rebate_amount'] ?? 0);
                                    $runningTotal -= $rebateAmt;
                                ?>
                                <tr style="background:#F5F6F7;">
                                    <td style="padding:6px 15px;font-size:12px;color:#333;"><?= esc($rc['rebate_label'] ?? 'Rebate') ?></td>
                                    <td style="padding:6px 15px;font-size:12px;color:#D63031;text-align:right;">-$<?= number_format($rebateAmt, 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>

                                <tr style="background-color:#00B894;">
                                    <td style="padding:10px 15px;font-size:14px;color:#fff;font-weight:bold;">Net payable by customer</td>
                                    <td style="padding:10px 15px;font-size:16px;color:#fff;text-align:right;font-weight:bold;">
                                        <?= $charged > 0 ? '$' . number_format($charged, 2) : ($pocketCost > 0 ? '$' . number_format($pocketCost, 2) : '$' . number_format(max(0, $runningTotal), 2)) ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Signature Block -->
                <table style="padding-top:30px;" width="100%" border="0" cellspacing="4" cellpadding="0">
                    <tbody><tr>
                        <td width="40%">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                <tr><td style="background-color:#2D3436;padding:6px;color:#fff;text-align:center;font-size:12px;border-radius:4px 4px 0 0;">Signature</td></tr>
                                <tr><td style="padding:25px 5px;border:1px solid #E0E0E0;background-color:#fff;">&nbsp;</td></tr>
                            </tbody></table>
                        </td>
                        <td width="30%">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                <tr><td style="background-color:#2D3436;padding:6px;color:#fff;text-align:center;font-size:12px;border-radius:4px 4px 0 0;">Name</td></tr>
                                <tr><td style="padding:25px 5px;border:1px solid #E0E0E0;background-color:#fff;">&nbsp;</td></tr>
                            </tbody></table>
                        </td>
                        <td width="30%">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                <tr><td style="background-color:#2D3436;padding:6px;color:#fff;text-align:center;font-size:12px;border-radius:4px 4px 0 0;">Date</td></tr>
                                <tr><td style="padding:25px 5px;border:1px solid #E0E0E0;background-color:#fff;">&nbsp;</td></tr>
                            </tbody></table>
                        </td>
                    </tr></tbody>
                </table>

                <!-- Important Notes Section -->
                <div style="margin-top:30px;padding:0 5px;">
                    <h2 style="font-weight:normal;font-size:18px;line-height:1;margin:0 0 12px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">Important Information</h2>
                    <table width="100%" border="0" cellspacing="6" cellpadding="0">
                        <tbody><tr>
                            <td width="33%" style="vertical-align:top;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #00B894;background-color:#fff;">
                                    <tbody><tr><td style="padding:14px 12px;">
                                        <div style="font-size:12px;font-weight:bold;color:#2D3436;margin-bottom:6px;">Price Lock</div>
                                        <div style="font-size:11px;color:#555;line-height:1.5;">This quote is valid for <?= esc($appConfig->quote_valid_days ?? '14') ?> days. A 10% deposit secures your pricing and system availability.</div>
                                    </td></tr></tbody>
                                </table>
                            </td>
                            <td width="33%" style="vertical-align:top;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #FDCB6E;background-color:#fff;">
                                    <tbody><tr><td style="padding:14px 12px;">
                                        <div style="font-size:12px;font-weight:bold;color:#2D3436;margin-bottom:6px;">Government Rebates</div>
                                        <div style="font-size:11px;color:#555;line-height:1.5;">STC rebates shown are applied at point of sale. No out-of-pocket claim required from the customer.</div>
                                    </td></tr></tbody>
                                </table>
                            </td>
                            <td width="34%" style="vertical-align:top;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border:1px solid #E0E0E0;border-top:3px solid #2D3436;background-color:#fff;">
                                    <tbody><tr><td style="padding:14px 12px;">
                                        <div style="font-size:12px;font-weight:bold;color:#2D3436;margin-bottom:6px;">Installation Timeline</div>
                                        <div style="font-size:11px;color:#555;line-height:1.5;">Typical installation is completed within 4-6 weeks from deposit, subject to grid approval timelines.</div>
                                    </td></tr></tbody>
                                </table>
                            </td>
                        </tr></tbody>
                    </table>
                </div>

                <!-- Contact CTA -->
                <div style="margin-top:20px;padding:0 5px;">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color:#2D3436;border-radius:6px;">
                        <tbody><tr>
                            <td style="padding:18px 20px;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                    <tbody><tr>
                                        <td style="vertical-align:middle;">
                                            <div style="font-size:16px;font-weight:bold;color:#fff;font-family:Georgia,'Times New Roman',serif;">Ready to go solar?</div>
                                            <div style="font-size:12px;color:#aaa;margin-top:3px;">Contact your sales representative to confirm your order and schedule installation.</div>
                                        </td>
                                        <td style="text-align:right;vertical-align:middle;">
                                            <table border="0" cellspacing="0" cellpadding="0" align="right"><tbody><tr>
                                                <td style="background-color:#00B894;padding:10px 24px;border-radius:4px;font-size:13px;font-weight:bold;color:#fff;">
                                                    Call 1300 369 110
                                                </td>
                                            </tr></tbody></table>
                                        </td>
                                    </tr></tbody>
                                </table>
                            </td>
                        </tr></tbody>
                    </table>
                </div>
            </div>
            <div style="clear:both"></div>
        </div>
        <?= $this->include('\Modules\Quotation\Views\template_3\footer') ?>
    </div>
</div>

<?php endforeach; ?>
<?php endif; ?>
