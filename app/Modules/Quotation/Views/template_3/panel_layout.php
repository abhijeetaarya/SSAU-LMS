<?php
$_layoutSystems = isset($_single_system) ? [$_single_system] : ($arLeadInfo['systems'] ?? []);
$qi = base_url('public/assets/img/quotation/');
?>
<?php if (!empty($_layoutSystems)): ?>
<?php foreach ($_layoutSystems as $system):
    $layouts = $system['panel_layouts'] ?? [];
    if (empty($layouts)) continue;
    $layoutUrl = $layouts[0]['file_url'] ?? '';
    if (empty($layoutUrl)) continue;

    $sid = (int)($system['sid'] ?? 0);
    $products = $system['products'] ?? [];
    $si = $system['solar_insights'] ?? [];

    $panel=$inverter=$battery=null;
    foreach ($products as $p) { $pid=(int)($p['pid']??0); if($pid===1)$panel=$p; if($pid===2)$inverter=$p; if($pid===3)$battery=$p; }

    $panelCount=$panel?(int)$panel['product_no']:0;
    $systemKw=$panel?number_format((float)$panel['system_size'],1):'0';
    $panelW=$panel?(int)$panel['size']:0;
    $panelAreaEach=($si['panel_h_m']??1.65)*($si['panel_w_m']??0.99);
    $wholeRoof=$si['whole_roof_m2']??0;
    $coveragePct=($wholeRoof>0)?round(($panelCount*$panelAreaEach/$wholeRoof)*100):'--';
    $primarySeg=$si['roof_segments'][0]??null;
    $tiltAngle=$primarySeg?$primarySeg['pitch'].'deg':'--';
    $azimuth=$primarySeg?$primarySeg['azimuth']:0;
    $dirs=['North','North-East','East','South-East','South','South-West','West','North-West'];
    $orientation=$primarySeg?$dirs[round($azimuth/45)%8]:'--';
    $sunHours=$si['max_sunshine']??'--';
    $usableArea=$si['usable_area_m2']??'--';
    $invLabel=$inverter?esc($inverter['brand'].' '.$inverter['model'].' '.$inverter['size'].'kW'):'--';
    $btyLabel=$battery?esc($battery['brand'].' '.$battery['model'].' '.$battery['size'].'kWh'):'Not included';
    $segments=array_slice($si['roof_segments']??[],0,6);
?>

<div id="PDFcontentnew">
    <div class="pageforprint" style="background:#F9FAFB;">
        <?= $this->include('\Modules\Quotation\Views\template_3\header-blue-white-outline') ?>
        <div style="padding-left:32px;padding-right:32px;">
            <div style="float:left;width:100%">

                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:8px">
                    <tr>
                        <td><h2 style="font-weight:normal;font-size:24px;margin:0;font-family:Georgia,'Times New Roman',serif;color:#2D3436;">Solar Panel Layout Design</h2></td>
                        <td style="text-align:right"><span style="background-color:#f0faf7;color:#00B894;font-size:11px;font-weight:bold;padding:4px 12px;border:1px solid #00B894;border-radius:4px;">&#10003; Optimized Layout</span></td>
                    </tr>
                </table>

                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:6px">
                    <tr>
                        <td width="52%" style="vertical-align:top;padding-right:8px">
                            <div style="border:2px solid #00B894;overflow:hidden;border-radius:4px;">
                                <img src="<?= esc($layoutUrl) ?>" style="width:100%;height:260px;display:block" alt="Panel Layout"/>
                            </div>
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:4px;background-color:#2D3436;border-radius:4px;">
                                <tr>
                                    <td style="padding:6px 10px;font-size:11px;color:#fff;font-weight:bold"><?= esc(($panel['brand']??'').' '.($panel['model']??'')) ?></td>
                                    <td style="padding:6px;font-size:12px;color:#00B894;text-align:center;font-weight:bold"><?= $panelW ?>W x <?= $panelCount ?></td>
                                    <td style="padding:6px 10px;font-size:12px;color:#FDCB6E;text-align:right;font-weight:bold"><?= $systemKw ?> kW</td>
                                </tr>
                            </table>
                        </td>
                        <td width="48%" style="vertical-align:top">
                            <?php
                            $cards = [
                                ['ico'=>$qi.'panels.png','l'=>'TOTAL PANELS','v'=>$panelCount.' panels','c'=>'#00B894'],
                                ['ico'=>$qi.'solar-panel.png','l'=>'SYSTEM SIZE','v'=>$systemKw.' kW','c'=>'#00B894'],
                                ['ico'=>$qi.'home-icon.png','l'=>'ROOF COVERAGE','v'=>$coveragePct.'%','c'=>'#FDCB6E'],
                                ['ico'=>$qi.'location-icon.png','l'=>'ORIENTATION','v'=>$orientation,'c'=>'#FDCB6E'],
                                ['ico'=>$qi.'solar-panel.png','l'=>'TILT ANGLE','v'=>$tiltAngle,'c'=>'#00B894'],
                                ['ico'=>$qi.'annual-output.png','l'=>'SUN HOURS/YR','v'=>is_numeric($sunHours)?number_format($sunHours):$sunHours,'c'=>'#FDCB6E'],
                                ['ico'=>$qi.'home-icon.png','l'=>'USABLE ROOF','v'=>is_numeric($usableArea)?$usableArea.' m2':$usableArea,'c'=>'#00B894'],
                                ['ico'=>$qi.'battery.png','l'=>'BATTERY','v'=>$battery?'Yes':'No','c'=>$battery?'#00B894':'#888'],
                            ];
                            $pairs = array_chunk($cards, 2);
                            ?>
                            <table width="100%" cellspacing="0" cellpadding="0" border="0">
                                <?php foreach ($pairs as $pair): ?>
                                <tr>
                                    <?php foreach ($pair as $c): ?>
                                    <td width="50%" style="padding:2px">
                                        <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #E0E0E0;border-left:3px solid <?= $c['c'] ?>;background-color:#fff;">
                                            <tr>
                                                <td width="30px" style="text-align:center;padding:8px 4px"><img src="<?= $c['ico'] ?>" width="18" height="18"/></td>
                                                <td style="padding:5px 6px"><div style="font-size:9px;color:#888;text-transform:uppercase;font-weight:bold"><?= $c['l'] ?></div><div style="font-size:13px;font-weight:bold;color:#2D3436;margin-top:1px"><?= $c['v'] ?></div></td>
                                            </tr>
                                        </table>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                    </tr>
                </table>

                <?php if (!empty($segments)): ?>
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:6px;border-collapse:collapse">
                    <tr><td colspan="<?= count($segments)+1 ?>" style="background-color:#2D3436;padding:5px 8px;font-size:11px;color:#fff;font-weight:bold;border-radius:4px 4px 0 0;">Roof Segment Analysis</td></tr>
                    <tr style="background-color:#F5F6F7">
                        <td style="padding:4px 6px;font-size:10px;font-weight:bold;color:#555;border:1px solid #E0E0E0"></td>
                        <?php foreach ($segments as $ri => $seg): ?>
                        <td style="padding:4px 4px;font-size:10px;font-weight:bold;color:#555;text-align:center;border:1px solid #E0E0E0">Seg <?= $ri+1 ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr><td style="padding:4px 6px;font-size:10px;color:#555;border:1px solid #E0E0E0;font-weight:bold">Pitch</td><?php foreach ($segments as $s): ?><td style="padding:4px 4px;font-size:10px;text-align:center;border:1px solid #E0E0E0"><?= $s['pitch'] ?> deg</td><?php endforeach; ?></tr>
                    <tr style="background-color:#F5F6F7"><td style="padding:4px 6px;font-size:10px;color:#555;border:1px solid #E0E0E0;font-weight:bold">Azimuth</td><?php foreach ($segments as $s): ?><td style="padding:4px 4px;font-size:10px;text-align:center;border:1px solid #E0E0E0"><?= $s['azimuth'] ?> deg</td><?php endforeach; ?></tr>
                    <tr><td style="padding:4px 6px;font-size:10px;color:#555;border:1px solid #E0E0E0;font-weight:bold">Area</td><?php foreach ($segments as $s): ?><td style="padding:4px 4px;font-size:10px;text-align:center;border:1px solid #E0E0E0"><?= $s['area'] ?> m2</td><?php endforeach; ?></tr>
                </table>
                <?php endif; ?>

                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:6px">
                    <tr>
                        <?php $infoCards = [
                            ['ico'=>$qi.'install-icon.png','t'=>'Installation','text'=>'Rail-mounted on existing roof. Certified brackets and clamps.','c'=>'#00B894'],
                            ['ico'=>$qi.'yes.png','t'=>'Compliance','text'=>'AS/NZS 5033 and 4777 compliant. CEC accredited installer.','c'=>'#2D3436'],
                            ['ico'=>$qi.'solar-inverter.png','t'=>'Inverter','text'=>$inverter?esc($inverter['brand'].' '.$inverter['model']).'. Wall-mount near switchboard.':'Wall-mount near switchboard.','c'=>'#FDCB6E'],
                            ['ico'=>$qi.'switchboard.png','t'=>'Cabling','text'=>'DC in UV-rated conduit through roof cavity. AC to switchboard.','c'=>'#00B894'],
                        ];
                        foreach ($infoCards as $ic): ?>
                        <td width="25%" style="padding:2px;vertical-align:top">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #E0E0E0;border-top:3px solid <?= $ic['c'] ?>;background-color:#fff;">
                                <tr><td style="padding:8px 7px">
                                    <img src="<?= $ic['ico'] ?>" width="18" height="18" style="margin-bottom:3px"/><br/>
                                    <div style="font-size:10px;font-weight:bold;color:<?= $ic['c'] ?>;margin-bottom:3px"><?= $ic['t'] ?></div>
                                    <div style="font-size:9px;color:#555;line-height:1.45"><?= $ic['text'] ?></div>
                                </td></tr>
                            </table>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                </table>

                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #E0E0E0;margin-bottom:6px;background-color:#fff;">
                    <tr><td colspan="4" style="background-color:#2D3436;padding:5px 10px;font-size:11px;color:#fff;font-weight:bold;border-radius:4px 4px 0 0;">System Highlights</td></tr>
                    <tr>
                        <td width="25%" style="padding:10px 8px;text-align:center;border-right:1px solid #E0E0E0"><div style="font-size:24px;font-weight:bold;color:#00B894"><?= $systemKw ?></div><div style="font-size:10px;color:#888">kW System</div></td>
                        <td width="25%" style="padding:10px 8px;text-align:center;border-right:1px solid #E0E0E0"><div style="font-size:24px;font-weight:bold;color:#00B894"><?= $panelCount ?></div><div style="font-size:10px;color:#888">Solar Panels</div></td>
                        <td width="25%" style="padding:10px 8px;text-align:center;border-right:1px solid #E0E0E0"><div style="font-size:24px;font-weight:bold;color:#FDCB6E"><?= is_numeric($sunHours)?number_format($sunHours):$sunHours ?></div><div style="font-size:10px;color:#888">Sun Hours/yr</div></td>
                        <td width="25%" style="padding:10px 8px;text-align:center"><div style="font-size:24px;font-weight:bold;color:#FDCB6E"><?= is_numeric($usableArea)?round($usableArea):$usableArea ?></div><div style="font-size:10px;color:#888">m2 Roof</div></td>
                    </tr>
                </table>

                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fff;border:1px solid #E0E0E0;border-radius:4px;">
                    <tr>
                        <td style="padding:5px 10px;font-size:10px;color:#555"><strong style="color:#2D3436">Panel:</strong> <?= $panel?esc($panel['brand'].' '.$panel['model'].' '.$panel['size'].'W x'.$panel['product_no']):'--' ?></td>
                        <td style="padding:5px 10px;font-size:10px;color:#555;text-align:center"><strong style="color:#2D3436">Inverter:</strong> <?= $invLabel ?></td>
                        <td style="padding:5px 10px;font-size:10px;color:#555;text-align:right"><strong style="color:#2D3436">Battery:</strong> <?= $btyLabel ?></td>
                    </tr>
                </table>

            </div>
        </div>
        <?= $this->include('\Modules\Quotation\Views\template_3\footer') ?>
    </div>
</div>

<?php endforeach; ?>
<?php endif; ?>
