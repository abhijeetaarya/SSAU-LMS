<?php $qi = base_url('public/assets/img/quotation/'); ?>
<div id="PDFcontentnew">
    <div class="pageforprint" style="background:#F9FAFB;">
        <?= $this->include('\Modules\Quotation\Views\template_3\header-blue-white-outline') ?>
        <div style="padding-left:32px;padding-right:32px;">
            <div style="float:left;width:100%">

                <div style="margin-bottom:10px">
                    <h2 style="font-weight:normal;font-size:24px;margin:0 0 3px;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">What's Included In Your Installation</h2>
                    <p style="font-size:11px;color:#888;margin:0">Everything you need for a complete, professional solar installation.</p>
                </div>

                <?php
                $items = [
                    ['ico'=>$qi.'solar-panel.png','title'=>'Solar Panels','desc'=>'Premium tier-1 panels with manufacturer product and performance warranty. Optimized for Australian conditions.'],
                    ['ico'=>$qi.'solar-inverter.png','title'=>'Inverter','desc'=>'High-efficiency inverter converting DC solar power to AC. Wi-Fi enabled for real-time monitoring.'],
                    ['ico'=>$qi.'install-icon.png','title'=>'Mounting Structure','desc'=>'Engineered rail-mount system with certified brackets, clamps, and flashings for your roof type.'],
                    ['ico'=>$qi.'install-icon.png','title'=>'Installation Labour','desc'=>'Full installation by CEC-accredited electricians. Includes roof work, wiring, and commissioning.'],
                    ['ico'=>$qi.'yes.png','title'=>'Electrical Compliance','desc'=>'All work compliant with AS/NZS 5033 & 4777. Certificate of Compliance issued on completion.'],
                    ['ico'=>$qi.'meter-icon.png','title'=>'Grid Connection Support','desc'=>'We handle your DNSP application, meter configuration, and grid connection paperwork.'],
                    ['ico'=>$qi.'solar-panel.png','title'=>'Monitoring App Setup','desc'=>'Your inverter monitoring app configured and tested. Track generation, consumption, and savings in real time.'],
                    ['ico'=>$qi.'yes.png','title'=>'Workmanship Warranty','desc'=>'5-year warranty on all installation workmanship including roof penetrations, wiring, and mounting.'],
                    ['ico'=>$qi.'yes.png','title'=>'Product Warranty','desc'=>'Panel manufacturer warranty (25yr product + 30yr performance). Inverter warranty as per brand specifications.'],
                    ['ico'=>$qi.'switchboard.png','title'=>'System Testing','desc'=>'Full system commissioning, earth fault testing, insulation resistance, and performance verification before handover.'],
                    ['ico'=>$qi.'home-icon.png','title'=>'Cleanup After Install','desc'=>'Complete site cleanup. All packaging, offcuts, and debris removed. Your property left as we found it.'],
                    ['ico'=>$qi.'customer-icon.png','title'=>'Customer Support','desc'=>'Ongoing technical support, warranty claim assistance, and system performance guidance from our team.'],
                ];
                $rows = array_chunk($items, 3);
                foreach ($rows as $row):
                ?>
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:6px">
                    <tr>
                        <?php foreach ($row as $item): ?>
                        <td width="33.3%" style="padding:3px;vertical-align:top">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #E0E0E0;border-top:3px solid #00B894;overflow:hidden;height:100%;background-color:#fff;">
                                <tr>
                                    <td width="36px" style="background-color:#f0faf7;text-align:center;padding:10px 4px;vertical-align:top">
                                        <img src="<?= $item['ico'] ?>" width="22" height="22"/>
                                    </td>
                                    <td style="padding:7px 8px;vertical-align:top">
                                        <div style="font-size:11px;font-weight:bold;color:#2D3436;margin-bottom:2px"><?= $item['title'] ?></div>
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
                    <tr><td style="background-color:#2D3436;padding:12px 16px;text-align:center;border-radius:4px;">
                        <img src="<?= $qi ?>yes.png" width="14" height="14" style="vertical-align:middle;margin-right:6px"/>
                        <span style="font-size:12px;color:#00B894;font-weight:bold">End-to-end professional installation with CEC-certified team</span>
                    </td></tr>
                </table>

                <table width="100%" cellspacing="0" cellpadding="0" border="0">
                    <tr>
                        <td width="60%" style="vertical-align:top;padding-right:5px">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #E0E0E0;overflow:hidden;background-color:#fff;">
                                <tr><td colspan="2" style="background-color:#00B894;padding:5px 10px;font-size:11px;color:#fff;font-weight:bold"><img src="<?= $qi ?>yes.png" width="12" height="12" style="vertical-align:middle;margin-right:4px"/>Warranty Summary</td></tr>
                                <?php $warranties = [['Panel Product Warranty','25 years (manufacturer)'],['Panel Performance Warranty','30 years linear guarantee'],['Inverter Warranty','As per manufacturer (5-12 yrs)'],['Battery Warranty','10 years (if applicable)'],['Workmanship Warranty','5 years on installation']];
                                foreach ($warranties as $wi => $w): $bg=($wi%2)?'#fafafa':'#fff'; ?>
                                <tr style="background-color:<?= $bg ?>">
                                    <td style="padding:5px 10px;font-size:10px;color:#555;border-bottom:1px solid #f0f0f0;width:50%"><span style="color:#00B894;font-weight:bold;">&#10003;</span> <?= $w[0] ?></td>
                                    <td style="padding:5px 10px;font-size:10px;font-weight:bold;color:#333;border-bottom:1px solid #f0f0f0"><?= $w[1] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                        <td width="40%" style="vertical-align:top;padding-left:5px">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #E0E0E0;overflow:hidden;background-color:#fff;">
                                <tr><td style="background-color:#D63031;padding:5px 10px;font-size:11px;color:#fff;font-weight:bold">Not Included (if applicable)</td></tr>
                                <?php $excluded=[['Switchboard upgrade','May be required if existing board is non-compliant'],['Roof repairs','Damaged or asbestos roof requires separate scope'],['Meter relocation','Smart meter install may incur additional cost'],['Tree removal','Shading obstructions outside installation scope'],['Council approvals','Customer responsibility where required']];
                                foreach ($excluded as $ei => $ex): $bg=($ei%2)?'#fafafa':'#fff'; ?>
                                <tr style="background-color:<?= $bg ?>"><td style="padding:5px 10px;border-bottom:1px solid #f0f0f0"><div style="font-size:10px;font-weight:bold;color:#D63031">&#10007; <?= $ex[0] ?></div><div style="font-size:9px;color:#888;margin-top:1px"><?= $ex[1] ?></div></td></tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                    </tr>
                </table>

            </div>
        </div>
        <?= $this->include('\Modules\Quotation\Views\template_3\footer') ?>
    </div>
</div>
