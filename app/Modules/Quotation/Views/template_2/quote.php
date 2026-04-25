<?php if (!empty($arLeadInfo['systems'])): ?>
<?php foreach ($arLeadInfo['systems'] as $system):

    // Extract products by type (pid: 1=Panel, 2=Inverter, 3=Battery)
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

<!-- ═══ SYSTEM PAGE 1: System Details + Products + Site ═══ -->
<div id="PDFcontentnew">
    <div class="pageforprint" style="background-image:url(<?= base_url('public/assets/img/quotation/bg-4.jpg') ?>);background-position:top center;background-size:cover;background-image-resize:6">
        <?= $this->include('\Modules\Quotation\Views\template_2\header-blue-white-outline') ?>
        <div style="padding-left:35px;padding-right:35px;">
            <div style="float:left;width:100%">
                <div style="padding-top:10px">

                    <!-- Section: System Details -->
                    <div style="padding:10px 0;padding-right:10px;color:#464646;margin-left:10px;">
                        <h2 style="font-weight:normal;font-size:25px;line-height:1;margin:0 0 10px;font-family:'helvetica',sans-serif;color:#EFAF3D;">System Details</h2>
                    </div>

                    <!-- System Summary Bar -->
                    <div style="padding:10px 0;padding-right:10px;color:#464646;margin-left:10px;">
                        <table style="background-color:aliceblue;padding:8px;" width="94%" border="0" cellspacing="0" cellpadding="0">
                            <tbody><tr>
                                <td width="23.5%" style="border-right:1px solid #333;padding:5px 8px 5px 5px;">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                        <td width="30%"><img src="<?= base_url('public/assets/img/quotation/panels.png') ?>"/></td>
                                        <td width="70%"><span style="font-size:12px;">SYSTEM SIZE</span><br><strong><?= esc($panelSize) ?></strong></td>
                                    </tr></tbody></table>
                                </td>
                                <td width="23.5%" style="border-right:1px solid #333;padding:5px 8px 5px 12px;">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                        <td width="30%"><img src="<?= base_url('public/assets/img/quotation/battery.png') ?>"/></td>
                                        <td width="70%"><span style="font-size:12px;">BATTERY SIZE</span><br><strong><?= esc($batterySize) ?></strong></td>
                                    </tr></tbody></table>
                                </td>
                                <td width="23.5%" style="border-right:1px solid #333;padding:5px 8px 5px 10px;">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                        <td width="30%"><img src="<?= base_url('public/assets/img/quotation/panels.png') ?>"/></td>
                                        <td width="70%"><span style="font-size:12px;">INVERTER SIZE</span><br><strong><?= esc($inverterSize) ?></strong></td>
                                    </tr></tbody></table>
                                </td>
                                <td width="23.5%" style="padding:5px 8px 5px 10px;">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                        <td width="30%"><img src="<?= base_url('public/assets/img/quotation/price.png') ?>"/></td>
                                        <td width="70%"><span style="font-size:12px;">Total Price</span><br><strong><?= esc($totalPrice) ?></strong></td>
                                    </tr></tbody></table>
                                </td>
                            </tr></tbody>
                        </table>
                    </div>

                    <!-- Product Details -->
                    <div style="padding:10px 0;padding-right:10px;color:#464646;margin-left:10px;">
                        <?php foreach ($products as $product):
                            $pidNames = [1 => 'Panel', 2 => 'Inverter', 3 => 'Battery'];
                            $pidLabel = $pidNames[(int)$product['pid']] ?? 'Product';
                            $docs     = $product['docs'] ?? [];
                        ?>
                        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border-top:1px solid #ccc;margin-top:8px;">
                            <tbody><tr>
                                <td style="border-right:1px solid #ccc;padding:10px 5px 5px;" width="24%">
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                        <tr><td align="center">
                                            <span style="font-size:16px;font-family:'helvetica',sans-serif;color:#EFAF3D;font-weight:bold;">
												<?= esc($pidLabel) ?> 
											</span>
                                        </td></tr>
                                        
                                    </tbody></table>
                                </td>
                                <td width="35%" style="font-size:12px;color:#464646;padding:10px 15px;border-right:1px solid #ccc;">
                                    <p style="margin:0 0 6px;"><span style="font-size:13px;color:#333;"><strong>Brand</strong>: <?= esc($product['brand'] ?? '-') ?></span></p>
                                    <p style="margin:0 0 6px;"><span style="font-size:13px;color:#333;"><strong>Model</strong>: <?= esc($product['model'] ?? '-') ?></span></p>
                                    <p style="margin:0 0 6px;"><span style="font-size:13px;color:#333;">
                                        <strong>Size</strong>: <?= esc($product['size'] ?? '-') ?> <?= esc($product['product_unit'] ?? '') ?>
                                        &nbsp;&nbsp;|&nbsp;&nbsp;
                                        <strong>Qty</strong>: <?= esc($product['product_no'] ?? 1) ?>
                                    </span></p>
                                    <?php if (!empty($product['manufacturer_url']) || !empty($product['manufacturer_contact_no'])): ?>
                                    <p style="margin:6px 0 0;padding-top:6px;border-top:1px solid #eee;">
                                        <?php if (!empty($product['manufacturer_url'])): ?>
                                        <span style="font-size:11px;color:#055595;"><strong>Web</strong>: <a href="<?= esc($product['manufacturer_url']) ?>" target="_blank" style="color:#055595;text-decoration:none;"><?= esc(parse_url($product['manufacturer_url'], PHP_URL_HOST) ?: $product['manufacturer_url']) ?></a></span><br>
                                        <?php endif; ?>
                                        <?php if (!empty($product['manufacturer_contact_no'])): ?>
                                        <span style="font-size:11px;color:#055595;"><strong>Call</strong>: <?= esc($product['manufacturer_contact_no']) ?></span>
                                        <?php endif; ?>
                                    </p>
                                    <?php endif; ?>
                                </td>
                                <td width="41%" style="font-size:12px;color:#464646;padding:10px 15px;">
                                    <?php if (!empty($docs)): ?>
                                    <table border="0" align="center" cellpadding="0" cellspacing="0"><tbody><tr>
                                        <?php foreach ($docs as $doc): ?>
                                        <td style="background-color:orange;border-radius:4px;padding:2px 6px;color:#fff;font-size:11px;text-align:center;">
                                            <?php if (!empty($doc['fileurl'])): ?>
                                            <a href="<?= esc($doc['fileurl']) ?>" target="_blank" style="color:#fff;text-decoration:none;"><?= esc($doc['doc_type'] ?? 'Document') ?></a>
                                            <?php else: ?>
                                            <?= esc($doc['doc_type'] ?? 'Document') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>&nbsp;</td>
                                        <?php endforeach; ?>
                                    </tr></tbody></table>
                                    <?php else: ?>
                                    <span style="color:#999;font-size:11px;">No documents</span>
                                    <?php endif; ?>
                                </td>
                            </tr></tbody>
                        </table>
                        <?php endforeach; ?>
                    </div>

                    <!-- Site Specific Details (Dynamic from DynamicFormService) -->
                    <?php
                    $siteDetails = $arLeadInfo['site_details'] ?? [];
                    // Filter out "other" text fields and empty values for a clean display
                    $displayFields = array_filter($siteDetails, function($f) {
                        if (str_ends_with(array_search($f, $GLOBALS['__site_arr'] ?? []) ?: '', '_other')) return false;
                        return !empty($f['value']) && $f['type'] !== 'textarea';
                    });
                    // Re-index and also keep track of "other" supplements
                    $cleanFields = [];
                    foreach ($siteDetails as $key => $f) {
                        if ($f['type'] === 'textarea' || str_ends_with($key, '_other')) continue;
                        $val = $f['value'] ?? '-';
                        // If value is "other", check for the _other companion field
                        if (strtolower($val) === 'other' && isset($siteDetails[$key . '_other'])) {
                            $otherVal = $siteDetails[$key . '_other']['value'] ?? '';
                            if ($otherVal) $val = $otherVal;
                        }
                        $cleanFields[] = ['label' => $f['label'], 'value' => $val];
                    }
                    ?>
                    <?php if (!empty($cleanFields)): ?>
                    <div style="padding:10px 0;padding-right:10px;color:#464646;margin-left:10px;">
                        <h2 style="font-weight:normal;font-size:25px;line-height:1;margin:0 0 10px;font-family:'helvetica',sans-serif;color:#EFAF3D;">Site Specific Details</h2>
                        <table style="border:1px solid #eee;" width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <?php
                                // Render fields in 2-column pairs per row
                                $pairs = array_chunk($cleanFields, 2);
                                foreach ($pairs as $ri => $pair):
                                    $bgAlt = ($ri % 2 === 1) ? 'background-color:#eee;' : '';
                                ?>
                                <tr>
                                    <td width="25%" style="background-color:#1a406f;padding:5px 15px;font-size:12px;color:#fff;"><?= esc($pair[0]['label']) ?></td>
                                    <td width="25%" style="padding:5px 15px;font-size:12px;color:#464646;<?= $bgAlt ?>"><?= esc($pair[0]['value'] ?: '-') ?></td>
                                    <?php if (isset($pair[1])): ?>
                                    <td width="25%" style="background-color:#1a406f;padding:5px 15px;font-size:12px;color:#fff;"><?= esc($pair[1]['label']) ?></td>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;<?= $bgAlt ?>"><?= esc($pair[1]['value'] ?: '-') ?></td>
                                    <?php else: ?>
                                    <td width="25%" style="background-color:#1a406f;padding:5px 15px;font-size:12px;color:#fff;">&nbsp;</td>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;">&nbsp;</td>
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
        <?= $this->include('\Modules\Quotation\Views\template_2\footer') ?>
    </div>
</div>

<!-- ═══ SYSTEM: Panel Layout Design ═══ -->
<?= view('\Modules\Quotation\Views\template_2\panel_layout', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig, '_single_system' => $system]) ?>

<!-- ═══ SYSTEM: Solar ROI (if Google Solar data available) ═══ -->
<?php if (!empty($system['solar_roi'])):
    // Pass $system to the included view via a temporary variable
    $__solarSystem = $system;
?>
<?= view('\Modules\Quotation\Views\template_2\solar_roi', ['system' => $__solarSystem, 'arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
<?php endif; ?>

<!-- ═══ SYSTEM PAGE 2: Pricing Details ═══ -->
<div id="PDFcontentnew">
    <div class="pageforprint" style="background-image:url(<?= base_url('public/assets/img/quotation/bg-4.jpg') ?>);background-position:top center;background-size:cover;background-image-resize:6">
        <?= $this->include('\Modules\Quotation\Views\template_2\header-blue-white-outline') ?>
        <div style="padding-left:35px;padding-right:35px;">
            <div style="float:left;width:100%">
                <div style="margin-top:20px;padding:10px 0;padding-right:10px;margin-left:10px;">

                    <h2 style="font-weight:normal;font-size:25px;line-height:1;margin:0 0 20px;font-family:'helvetica',sans-serif;color:#EFAF3D;">Pricing Details</h2>

                    <!-- Info boxes -->
                    <table style="padding-top:0;" width="100%" border="0" cellspacing="0" cellpadding="0">
                        <tbody><tr>
                            <td width="34%" style="padding:5px;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                    <td style="background-color:#eee;padding:5px;font-size:12px;color:#464646;text-align:center;"><strong>Rebate type</strong><br><?= esc($arLeadInfo['system_type'] ?? 'Solar PV') ?></td>
                                </tr></tbody></table>
                            </td>
                            <td width="33%" style="padding:5px;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                    <td style="background-color:#eee;padding:5px;font-size:12px;color:#464646;text-align:center;"><strong>Tentative install date</strong><br><?= esc($arLeadInfo['scheduled_install_date'] ?? '-') ?></td>
                                </tr></tbody></table>
                            </td>
                            <td style="padding:5px;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                                    <td style="background-color:#eee;padding:5px;font-size:12px;color:#464646;text-align:center;"><strong>Sales person</strong><br><?= esc($arLeadInfo['sales_rep'] ?? '-') ?> / <?= esc($arLeadInfo['sales_rep_no'] ?? '') ?></td>
                                </tr></tbody></table>
                            </td>
                        </tr></tbody>
                    </table>

                    <!-- Pricing Table (Dynamic) -->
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

                        // Running total for deductions
                        $runningTotal = $totalIncGst;
                        ?>
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <!-- Header -->
                                <tr>
                                    <td width="50%" style="background-color:#1a406f;padding:5px 15px;font-size:12px;color:#fff;">Description</td>
                                    <td style="background-color:#1a406f;padding:5px 15px;font-size:12px;color:#fff;text-align:right;">Amount</td>
                                </tr>

                                <!-- Total cost inc GST -->
                                <tr>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;">Total cost inc. GST</td>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;text-align:right;"><?= $totalIncGst > 0 ? '$' . number_format($totalIncGst, 2) : '-' ?></td>
                                </tr>

                                <!-- Included GST -->
                                <tr style="background:#f9f9f9;">
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;">Included GST</td>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;text-align:right;"><?= $gstAmount > 0 ? '$' . number_format($gstAmount, 2) : '-' ?></td>
                                </tr>

                                <!-- Other costs: extras & discounts -->
                                <?php foreach ($otherCosts as $oc):
                                    $isDiscount = ($oc['type'] === 'discount');
                                    if ($isDiscount) { $runningTotal -= (float) $oc['cost_inc_gst']; }
                                    else { $runningTotal += (float) $oc['cost_inc_gst']; }
                                ?>
                                <tr>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;"><?= esc($oc['reason'] ?? $oc['type']) ?></td>
                                    <td style="padding:5px 15px;font-size:12px;color:<?= $isDiscount ? '#b42318' : '#464646' ?>;text-align:right;">
                                        <?= $isDiscount ? '-' : '' ?>$<?= number_format((float) $oc['cost_inc_gst'], 2) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>

                                <!-- PV STCs -->
                                <?php if ($stcCount > 0 && $stcRate > 0): ?>
                                <?php $runningTotal -= $stcPrice; ?>
                                <tr style="background:#f9f9f9;">
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;"><?= $stcCount ?> PV STCs &times; $<?= number_format($stcRate, 2) ?></td>
                                    <td style="padding:5px 15px;font-size:12px;color:#b42318;text-align:right;">-$<?= number_format($stcPrice, 2) ?></td>
                                </tr>
                                <?php endif; ?>

                                <!-- Battery STCs -->
                                <?php if ($btyStcCount > 0 && $btyStcRate > 0): ?>
                                <?php $runningTotal -= $btyStcPrice; ?>
                                <tr>
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;"><?= $btyStcCount ?> BTY STCs &times; $<?= number_format($btyStcRate, 2) ?></td>
                                    <td style="padding:5px 15px;font-size:12px;color:#b42318;text-align:right;">-$<?= number_format($btyStcPrice, 2) ?></td>
                                </tr>
                                <?php endif; ?>

                                <!-- Rebates -->
                                <?php if ($rebateApplied && !empty($rebateCosts)): ?>
                                <?php foreach ($rebateCosts as $rc):
                                    $rebateAmt = (float) ($rc['rebate_amount'] ?? 0);
                                    $runningTotal -= $rebateAmt;
                                ?>
                                <tr style="background:#f9f9f9;">
                                    <td style="padding:5px 15px;font-size:12px;color:#464646;"><?= esc($rc['rebate_label'] ?? 'Rebate') ?></td>
                                    <td style="padding:5px 15px;font-size:12px;color:#b42318;text-align:right;">-$<?= number_format($rebateAmt, 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>

                                <!-- Net payable -->
                                <tr>
                                    <td style="padding:8px 15px;font-size:13px;color:#1a406f;border-top:2px solid #1a406f;border-bottom:2px solid #1a406f;"><strong>Net payable by customer</strong></td>
                                    <td style="padding:8px 15px;font-size:14px;color:#1a406f;text-align:right;border-top:2px solid #1a406f;border-bottom:2px solid #1a406f;">
                                        <strong><?= $charged > 0 ? '$' . number_format($charged, 2) : ($pocketCost > 0 ? '$' . number_format($pocketCost, 2) : '$' . number_format(max(0, $runningTotal), 2)) ?></strong>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Signature Block (blank for print - signed version on approval page) -->
                <table style="padding-top:40px;" width="100%" border="0" cellspacing="0" cellpadding="0">
                    <tbody><tr>
                        <td style="padding:5px;" width="40%">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                <tr><td style="background-color:#eee;padding:5px;color:#272727;text-align:center;">Signature</td></tr>
                                <tr><td style="padding:25px 5px;border:1px solid #eee;">&nbsp;</td></tr>
                            </tbody></table>
                        </td>
                        <td style="padding:5px;" width="30%">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                <tr><td style="background-color:#eee;padding:5px;color:#272727;text-align:center;">Name</td></tr>
                                <tr><td style="padding:25px 5px;border:1px solid #eee;">&nbsp;</td></tr>
                            </tbody></table>
                        </td>
                        <td style="padding:5px;" width="30%">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                                <tr><td style="background-color:#eee;padding:5px;color:#272727;text-align:center;">Date</td></tr>
                                <tr><td style="padding:25px 5px;border:1px solid #eee;">&nbsp;</td></tr>
                            </tbody></table>
                        </td>
                    </tr></tbody>
                </table>
            </div>
            <div style="clear:both"></div>
        </div>
        <?= $this->include('\Modules\Quotation\Views\template_2\footer') ?>
    </div>
</div>

<?php endforeach; ?>
<?php endif; ?>
