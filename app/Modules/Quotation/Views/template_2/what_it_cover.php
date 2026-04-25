<?php $qi = base_url('public/assets/img/quotation/'); ?>
<div id="PDFcontentnew">
    <div class="pageforprint" style="background-image:url(<?= $qi ?>bg-4.jpg);background-position:top center;background-size:cover;background-image-resize:6">
        <?= $this->include('\Modules\Quotation\Views\template_2\header-blue-white-outline') ?>
        <div style="padding-left:28px;padding-right:28px;">
            <div style="float:left;width:100%">

                <div style="margin-bottom:10px">
                    <h2 style="font-weight:normal;font-size:24px;margin:0 0 3px;font-family:'helvetica',sans-serif;color:#EFAF3D;">What's Included In Your Installation</h2>
                    <p style="font-size:11px;color:#888;margin:0">Everything you need for a complete, professional solar installation.</p>
                </div>

                <?php
                $items = [
                    ['ico'=>$qi.'solar-panel.png','title'=>'Solar Panels','desc'=>'Premium tier-1 panels with manufacturer product and performance warranty. Optimized for Australian conditions.','c'=>'#e65100','bg'=>'#fff3e0','b'=>'#ffcc80'],
                    ['ico'=>$qi.'solar-inverter.png','title'=>'Inverter','desc'=>'High-efficiency inverter converting DC solar power to AC. Wi-Fi enabled for real-time monitoring.','c'=>'#1565c0','bg'=>'#e3f2fd','b'=>'#90caf9'],
                    ['ico'=>$qi.'install-icon.png','title'=>'Mounting Structure','desc'=>'Engineered rail-mount system with certified brackets, clamps, and flashings for your roof type.','c'=>'#6a1b9a','bg'=>'#f3e5f5','b'=>'#ce93d8'],
                    ['ico'=>$qi.'install-icon.png','title'=>'Installation Labour','desc'=>'Full installation by CEC-accredited electricians. Includes roof work, wiring, and commissioning.','c'=>'#2e7d32','bg'=>'#e8f5e9','b'=>'#a5d6a7'],
                    ['ico'=>$qi.'yes.png','title'=>'Electrical Compliance','desc'=>'All work compliant with AS/NZS 5033 & 4777. Certificate of Compliance issued on completion.','c'=>'#1a406f','bg'=>'#e8eaf6','b'=>'#9fa8da'],
                    ['ico'=>$qi.'meter-icon.png','title'=>'Grid Connection Support','desc'=>'We handle your DNSP application, meter configuration, and grid connection paperwork.','c'=>'#00695c','bg'=>'#e0f2f1','b'=>'#80cbc4'],
                    ['ico'=>$qi.'solar-panel.png','title'=>'Monitoring App Setup','desc'=>'Your inverter monitoring app configured and tested. Track generation, consumption, and savings in real time.','c'=>'#e65100','bg'=>'#fff3e0','b'=>'#ffcc80'],
                    ['ico'=>$qi.'yes.png','title'=>'Workmanship Warranty','desc'=>'5-year warranty on all installation workmanship including roof penetrations, wiring, and mounting.','c'=>'#c62828','bg'=>'#ffebee','b'=>'#ef9a9a'],
                    ['ico'=>$qi.'yes.png','title'=>'Product Warranty','desc'=>'Panel manufacturer warranty (25yr product + 30yr performance). Inverter warranty as per brand specifications.','c'=>'#EFAF3D','bg'=>'#fef9e7','b'=>'#ffe082'],
                    ['ico'=>$qi.'switchboard.png','title'=>'System Testing','desc'=>'Full system commissioning, earth fault testing, insulation resistance, and performance verification before handover.','c'=>'#1565c0','bg'=>'#e3f2fd','b'=>'#90caf9'],
                    ['ico'=>$qi.'home-icon.png','title'=>'Cleanup After Install','desc'=>'Complete site cleanup. All packaging, offcuts, and debris removed. Your property left as we found it.','c'=>'#2e7d32','bg'=>'#e8f5e9','b'=>'#a5d6a7'],
                    ['ico'=>$qi.'customer-icon.png','title'=>'Customer Support','desc'=>'Ongoing technical support, warranty claim assistance, and system performance guidance from our team.','c'=>'#6a1b9a','bg'=>'#f3e5f5','b'=>'#ce93d8'],
                ];
                $rows = array_chunk($items, 3);
                foreach ($rows as $row):
                ?>
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:6px">
                    <tr>
                        <?php foreach ($row as $item): ?>
                        <td width="33.3%" style="padding:3px;vertical-align:top">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1.5px solid <?= $item['b'] ?>;overflow:hidden;height:100%">
                                <tr>
                                    <td width="38px" style="background-color:<?= $item['bg'] ?>;text-align:center;padding:10px 4px;vertical-align:top">
                                        <img src="<?= $item['ico'] ?>" width="24" height="24"/>
                                    </td>
                                    <td style="padding:7px 8px;background-color:#fff;vertical-align:top">
                                        <div style="font-size:11px;font-weight:bold;color:<?= $item['c'] ?>;margin-bottom:2px"><?= $item['title'] ?></div>
                                        <div style="font-size:10px;color:#555;line-height:1.45"><?= $item['desc'] ?></div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                </table>
                <?php endforeach; ?>

                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:8px">
                    <tr><td style="background-color:#1a406f;padding:12px 16px;text-align:center">
                        <img src="<?= $qi ?>yes.png" width="14" height="14" style="vertical-align:middle;margin-right:6px"/>
                        <span style="font-size:12px;color:#fff;font-weight:bold">End-to-end professional installation with CEC-certified team</span>
                    </td></tr>
                </table>

                <table width="100%" cellspacing="0" cellpadding="0" border="0">
                    <tr>
                        <td width="60%" style="vertical-align:top;padding-right:5px">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e8e8e8;overflow:hidden">
                                <tr><td colspan="2" style="background-color:#2e7d32;padding:5px 10px;font-size:11px;color:#fff;font-weight:bold"><img src="<?= $qi ?>yes.png" width="12" height="12" style="vertical-align:middle;margin-right:4px"/>Warranty Summary</td></tr>
                                <?php $warranties = [['Panel Product Warranty','25 years (manufacturer)','#2e7d32'],['Panel Performance Warranty','30 years linear guarantee','#2e7d32'],['Inverter Warranty','As per manufacturer (5-12 yrs)','#1565c0'],['Battery Warranty','10 years (if applicable)','#6a1b9a'],['Workmanship Warranty','5 years on installation','#e65100']];
                                foreach ($warranties as $wi => $w): $bg=($wi%2)?'#fafafa':'#fff'; ?>
                                <tr style="background-color:<?= $bg ?>">
                                    <td style="padding:5px 10px;font-size:10px;color:#555;border-bottom:1px solid #f0f0f0;width:50%">&#10003; <?= $w[0] ?></td>
                                    <td style="padding:5px 10px;font-size:10px;font-weight:bold;color:#333;border-bottom:1px solid #f0f0f0"><?= $w[1] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                        <td width="40%" style="vertical-align:top;padding-left:5px">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e8e8e8;overflow:hidden">
                                <tr><td style="background-color:#f44336;padding:5px 10px;font-size:11px;color:#fff;font-weight:bold">Not Included (if applicable)</td></tr>
                                <?php $excluded=[['Switchboard upgrade','May be required if existing board is non-compliant'],['Roof repairs','Damaged or asbestos roof requires separate scope'],['Meter relocation','Smart meter install may incur additional cost'],['Tree removal','Shading obstructions outside installation scope'],['Council approvals','Customer responsibility where required']];
                                foreach ($excluded as $ei => $ex): $bg=($ei%2)?'#fafafa':'#fff'; ?>
                                <tr style="background-color:<?= $bg ?>"><td style="padding:5px 10px;border-bottom:1px solid #f0f0f0"><div style="font-size:10px;font-weight:bold;color:#c62828">&#10007; <?= $ex[0] ?></div><div style="font-size:9px;color:#888;margin-top:1px"><?= $ex[1] ?></div></td></tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                    </tr>
                </table>

            </div>
        </div>
        <?= $this->include('\Modules\Quotation\Views\template_2\footer') ?>
    </div>
</div>
