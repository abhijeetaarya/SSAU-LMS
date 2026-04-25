<?php
/**
 * Solar ROI Pages — Designed for mPDF rendering
 * Uses: image icons, solid background-color, simple table layouts, spacer+bar charts
 * No: emojis, gradients, position:absolute, border-radius on bars, transforms
 */
$roi = $system['solar_roi'] ?? null;
if (!empty($roi)):

$bill = $roi['bill_comparison'] ?? [];
$env  = $roi['environmental'] ?? [];
$monthly = $roi['monthly_generation'] ?? [];
$assumptions = $roi['assumptions'] ?? [];
$yearly = $roi['yearly_projection'] ?? [];
$notes = $roi['calculation_notes'] ?? [];
$imgBase = base_url('public/assets/img/quotation/');
$icoBase = $imgBase . 'icons-black/';

$bg4 = $imgBase . 'bg-4.jpg';
$hdr = '\Modules\Quotation\Views\template_2\header-blue-white-outline';
$ftr = '\Modules\Quotation\Views\template_2\footer';

$maxMonthVal = 0;
foreach ($monthly as $m) {
    if ($m['generation'] > $maxMonthVal) $maxMonthVal = $m['generation'];
    if (($m['consumption'] ?? 0) > $maxMonthVal) $maxMonthVal = $m['consumption'];
}
?>

<!-- ═══ PAGE 1: Solar Investment Return ═══ -->
<div id="PDFcontentnew">
<div class="pageforprint" style="background-image:url(<?= $bg4 ?>);background-position:top center;background-size:cover;background-image-resize:6">
<?= $this->include($hdr) ?>
<div style="padding-left:30px;padding-right:30px;">
<div style="float:left;width:100%">

    <h2 style="font-size:24px;margin:0 0 4px;font-family:helvetica,sans-serif;color:#EFAF3D;font-weight:normal">Solar Investment Return</h2>
    <p style="font-size:11px;color:#888;margin:0 0 10px">Your estimated savings, payback, and environmental impact from going solar.</p>

    <!-- Hero Metrics -->
    <table width="100%" cellspacing="4" cellpadding="0" border="0" style="margin-bottom:10px">
        <tr>
            <?php $heroes = [
                ['lbl'=>'ANNUAL SAVINGS','val'=>'$'.number_format($roi['annual_savings'],0),'c'=>'#2e7d32','bg'=>'#e8f5e9','ico'=>$imgBase.'estimate-icon.png'],
                ['lbl'=>'PAYBACK PERIOD','val'=>$roi['payback_years'].' yrs','c'=>'#0d47a1','bg'=>'#e3f2fd','ico'=>$imgBase.'annual-output.png'],
                ['lbl'=>'25-YEAR SAVINGS','val'=>'$'.number_format($roi['total_25yr_savings'],0),'c'=>'#e65100','bg'=>'#fff3e0','ico'=>$imgBase.'price.png'],
                ['lbl'=>'ROI','val'=>$roi['roi_pct'].'%','c'=>'#6a1b9a','bg'=>'#f3e5f5','ico'=>$imgBase.'solar-panel.png'],
            ];
            foreach ($heroes as $h): ?>
            <td width="25%">
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border-left:4px solid <?= $h['c'] ?>;border-top:1px solid #ddd;border-right:1px solid #ddd;border-bottom:1px solid #ddd">
                    <tr>
                        <td width="40px" style="background-color:<?= $h['bg'] ?>;text-align:center;padding:8px 2px"><img src="<?= $h['ico'] ?>" width="28" height="28"/></td>
                        <td style="padding:8px 6px">
                            <div style="font-size:9px;color:#888;font-weight:bold;letter-spacing:0.5px"><?= $h['lbl'] ?></div>
                            <div style="font-size:22px;font-weight:bold;color:<?= $h['c'] ?>;margin-top:2px"><?= $h['val'] ?></div>
                        </td>
                    </tr>
                </table>
            </td>
            <?php endforeach; ?>
        </tr>
    </table>

    <!-- Bill Savings -->
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:10px;border:1px solid #ddd">
        <tr><td colspan="2" style="background-color:#1a406f;padding:7px 14px;font-size:13px;color:#fff;font-weight:bold">
            <img src="<?= $imgBase ?>estimate-icon.png" width="16" height="16" style="vertical-align:middle;margin-right:6px"/>Electricity Bill Savings
        </td></tr>
        <tr>
            <td width="40%" style="padding:12px;text-align:center;vertical-align:bottom">
                <div style="font-size:12px;font-weight:bold;color:#555;margin-bottom:10px">Monthly Bill Comparison</div>
                <?php
                $oldVal=$bill['old_monthly']??250; $newVal=$bill['new_monthly']??100;
                $barMax=max($oldVal,1); $oH=100; $nH=max(round(($newVal/$barMax)*$oH),8); $oSp=0; $nSp=$oH-$nH;
                $yMid=round($barMax/2);
                ?>
                <table width="80%" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto">
                    <tr>
                        <td width="30px"></td>
                        <td style="text-align:center;font-size:13px;font-weight:bold;color:#666">$<?= $oldVal ?></td>
                        <td style="text-align:center;font-size:13px;font-weight:bold;color:#2e7d32">$<?= $newVal ?></td>
                    </tr>
                    <tr>
                        <td width="30px" style="vertical-align:top;padding-right:2px">
                            <table cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr><td style="font-size:8px;color:#999;text-align:right;height:10px">$<?= $barMax ?></td></tr>
                                <tr><td style="height:<?= round($oH/2)-10 ?>px"></td></tr>
                                <tr><td style="font-size:8px;color:#999;text-align:right;height:10px">$<?= $yMid ?></td></tr>
                                <tr><td style="height:<?= round($oH/2)-10 ?>px"></td></tr>
                                <tr><td style="font-size:8px;color:#999;text-align:right;height:10px">$0</td></tr>
                            </table>
                        </td>
                        <td style="text-align:center;padding:4px">
                            <table cellspacing="0" cellpadding="0" border="0" align="center">
                                <tr><td style="height:<?= $oSp ?>px"></td></tr>
                                <tr><td style="background-color:#999999;width:55px;height:<?= $oH ?>px"></td></tr>
                            </table>
                        </td>
                        <td style="text-align:center;padding:4px">
                            <table cellspacing="0" cellpadding="0" border="0" align="center">
                                <tr><td style="height:<?= $nSp ?>px"></td></tr>
                                <tr><td style="background-color:#2e7d32;width:55px;height:<?= $nH ?>px"></td></tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td width="30px"></td>
                        <td style="text-align:center;font-size:11px;font-weight:bold;color:#888;padding-top:4px">Old Bill</td>
                        <td style="text-align:center;font-size:11px;font-weight:bold;color:#2e7d32;padding-top:4px">New Bill</td>
                    </tr>
                </table>
                <table width="60%" cellspacing="0" cellpadding="0" border="0" align="center" style="margin-top:6px">
                    <tr><td style="background-color:#e8f5e9;padding:5px;text-align:center;font-size:11px;color:#2e7d32;font-weight:bold">Save $<?= $bill['monthly_savings']??0 ?>/month</td></tr>
                </table>
            </td>
            <td width="60%" style="padding:12px;vertical-align:bottom;border-left:1px solid #eee">
                <div style="font-size:12px;font-weight:bold;color:#555;text-align:center;margin-bottom:4px">Cumulative Savings Over 25 Years</div>
                <div style="font-size:14px;font-weight:bold;color:#EFAF3D;text-align:center;margin-bottom:8px">Lifetime Savings $<?= number_format($roi['total_25yr_savings'],0) ?></div>
                <?php $cumYrs=[1,5,10,15,20,25]; $maxCum=max(1,$roi['total_25yr_savings']); $cumH=85; $cumMid=round($maxCum/2000); ?>
                <table width="95%" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto">
                    <tr>
                        <td width="30px"></td>
                        <?php foreach($cumYrs as $cy): $cv=0; foreach($yearly as $yr){if($yr['year']==$cy){$cv=$yr['cumulative'];break;}} ?>
                        <td style="text-align:center;padding:0 3px;font-size:10px;font-weight:bold;color:#555">$<?= number_format($cv/1000,0) ?>k</td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td width="30px" style="vertical-align:top;padding-right:2px">
                            <table cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr><td style="font-size:8px;color:#999;text-align:right;height:10px">$<?= number_format($maxCum/1000,0) ?>k</td></tr>
                                <tr><td style="height:<?= round($cumH/2)-10 ?>px"></td></tr>
                                <tr><td style="font-size:8px;color:#999;text-align:right;height:10px">$<?= $cumMid ?>k</td></tr>
                                <tr><td style="height:<?= round($cumH/2)-10 ?>px"></td></tr>
                                <tr><td style="font-size:8px;color:#999;text-align:right;height:10px">$0</td></tr>
                            </table>
                        </td>
                        <?php foreach($cumYrs as $cy): $cv=0; foreach($yearly as $yr){if($yr['year']==$cy){$cv=$yr['cumulative'];break;}} $bH=round(($cv/$maxCum)*$cumH); $sp=$cumH-$bH; ?>
                        <td style="text-align:center;padding:0 3px">
                            <table cellspacing="0" cellpadding="0" border="0" align="center">
                                <tr><td style="height:<?= $sp ?>px"></td></tr>
                                <tr><td style="background-color:#EFAF3D;width:32px;height:<?= max($bH,4) ?>px"></td></tr>
                            </table>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td width="30px"></td>
                        <?php foreach($cumYrs as $cy): ?>
                        <td style="text-align:center;padding:4px 0 0;font-size:11px;font-weight:bold;color:#888">Yr <?= $cy ?></td>
                        <?php endforeach; ?>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- System Performance — two separate bar rows to avoid 3-level nesting (mPDF compat) -->
    <?php
    $perfGH = 60; // generation bar max height px
    $perfCH = 40; // consumption bar max height px
    ?>
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:10px;border:1px solid #ddd">
        <tr><td colspan="12" style="background-color:#1a406f;padding:7px 14px;font-size:13px;color:#fff;font-weight:bold">
            <img src="<?= $imgBase ?>solar-panel.png" width="16" height="16" style="vertical-align:middle;margin-right:6px"/>System Performance
        </td></tr>
        <tr><td colspan="12" style="padding:5px 14px">
            <table cellspacing="0" cellpadding="0" border="0"><tr>
                <td style="background-color:#EFAF3D;width:12px;height:12px"></td>
                <td style="padding-left:4px;font-size:10px;font-weight:bold;color:#555">Generation (kWh/month)</td>
                <td style="width:16px"></td>
                <td style="background-color:#90caf9;width:12px;height:12px"></td>
                <td style="padding-left:4px;font-size:10px;font-weight:bold;color:#555">Consumption (kWh/month)</td>
            </tr></table>
        </td></tr>
        <!-- Generation value labels -->
        <tr style="background-color:#fffde7">
            <?php foreach($monthly as $m): ?>
            <td style="text-align:center;font-size:8px;font-weight:bold;color:#b8860b;padding:2px 1px;border-left:1px solid #f5f5f5"><?= round($m['generation']) ?></td>
            <?php endforeach; ?>
        </tr>
        <!-- Generation bars row — single inner table per cell (2 rows: spacer + bar) -->
        <tr style="background-color:#fffde7">
            <?php foreach($monthly as $m):
                $gV = round($m['generation']);
                $gH = $maxMonthVal > 0 ? max(round(($gV / $maxMonthVal) * $perfGH), 2) : 2;
                $gSp = $perfGH - $gH;
            ?>
            <td style="padding:0 2px;border-left:1px solid #f5f5f5">
                <table cellspacing="0" cellpadding="0" border="0" align="center">
                    <tr><td style="height:<?= $gSp ?>px;width:14px"></td></tr>
                    <tr><td style="background-color:#EFAF3D;width:14px;height:<?= $gH ?>px"></td></tr>
                </table>
            </td>
            <?php endforeach; ?>
        </tr>
        <!-- Divider -->
        <tr><td colspan="12" style="border-top:1px solid #ddd;height:1px"></td></tr>
        <!-- Consumption bars row -->
        <tr style="background-color:#e3f2fd">
            <?php foreach($monthly as $m):
                $cV = round($m['consumption'] ?? 0);
                $cH = $maxMonthVal > 0 ? max(round(($cV / $maxMonthVal) * $perfCH), 2) : 2;
            ?>
            <td style="padding:0 2px;border-left:1px solid #e1f5fe">
                <table cellspacing="0" cellpadding="0" border="0" align="center">
                    <tr><td style="background-color:#90caf9;width:14px;height:<?= $cH ?>px"></td></tr>
                </table>
            </td>
            <?php endforeach; ?>
        </tr>
        <!-- Consumption value labels -->
        <tr style="background-color:#e3f2fd">
            <?php foreach($monthly as $m): ?>
            <td style="text-align:center;font-size:8px;color:#1565c0;padding:2px 1px;border-left:1px solid #e1f5fe"><?= round($m['consumption'] ?? 0) ?></td>
            <?php endforeach; ?>
        </tr>
        <!-- Month labels -->
        <tr><td colspan="12" style="border-top:2px solid #ddd;height:1px"></td></tr>
        <tr>
            <?php foreach($monthly as $m): ?>
            <td style="text-align:center;padding:3px 0;font-size:10px;font-weight:bold;color:#888"><?= $m['month'] ?></td>
            <?php endforeach; ?>
        </tr>
    </table>

    <!-- Environmental Benefits -->
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd">
        <tr><td colspan="5" style="background-color:#2e7d32;padding:7px 14px;font-size:13px;color:#fff;font-weight:bold">
            <img src="<?= $icoBase ?>tree.png" width="16" height="16" style="vertical-align:middle;margin-right:6px"/>Environmental Benefits
        </td></tr>
        <tr><td colspan="5" style="padding:6px 14px;font-size:11px;color:#888;text-align:center">Solar has no emissions. It just silently generates pure, clean energy.</td></tr>
        <tr>
            <?php $envCards = [
                ['ico'=>$icoBase.'tree.png','val'=>($env['co2_annual_tonnes']??0),'unit'=>'tonnes','lbl'=>'CO2 reduced / year','c'=>'#2e7d32','bg'=>'#e8f5e9'],
                ['ico'=>$icoBase.'building.png','val'=>($env['co2_lifetime_tonnes']??0),'unit'=>'tonnes','lbl'=>'CO2 lifetime','c'=>'#1b5e20','bg'=>'#c8e6c9'],
                ['ico'=>$icoBase.'car.png','val'=>number_format($env['car_km_avoided']??0),'unit'=>'km','lbl'=>'Car distance avoided','c'=>'#1565c0','bg'=>'#e3f2fd'],
                ['ico'=>$icoBase.'tree.png','val'=>number_format($env['trees_planted']??0),'unit'=>'trees','lbl'=>'Equivalent planted','c'=>'#2e7d32','bg'=>'#e8f5e9'],
                ['ico'=>$icoBase.'airoplane.png','val'=>($env['flights_avoided']??0),'unit'=>'flights','lbl'=>'Long haul avoided','c'=>'#e65100','bg'=>'#fff3e0'],
            ];
            foreach ($envCards as $ec): ?>
            <td width="20%" style="text-align:center;vertical-align:top;padding:4px">
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd">
                    <tr><td style="background-color:<?= $ec['bg'] ?>;padding:8px 4px;text-align:center">
                        <img src="<?= $ec['ico'] ?>" width="22" height="22"/><br/>
                        <span style="font-size:20px;font-weight:bold;color:<?= $ec['c'] ?>"><?= $ec['val'] ?></span><br/>
                        <span style="font-size:10px;color:<?= $ec['c'] ?>;font-weight:bold"><?= $ec['unit'] ?></span><br/>
                        <span style="font-size:9px;color:#666"><?= $ec['lbl'] ?></span>
                    </td></tr>
                </table>
            </td>
            <?php endforeach; ?>
        </tr>
    </table>

</div>
</div>
<?= $this->include($ftr) ?>
</div>
</div>

<!-- ═══ PAGE 2: Net Financial Impact ═══ -->
<?php
$sysCost=(float)(str_replace(['$',','],'',$notes['system_cost_used']??'0'));
$tot25=$roi['total_25yr_savings'];$net25=$roi['net_25yr_return'];
$pbYrs=$roi['payback_years'];
$pbFull=floor($pbYrs).' years, '.round(($pbYrs-floor($pbYrs))*12).' months';
?>
<div id="PDFcontentnew">
<div class="pageforprint" style="background-image:url(<?= $bg4 ?>);background-position:top center;background-size:cover;background-image-resize:6">
<?= $this->include($hdr) ?>
<div style="padding-left:30px;padding-right:30px;">
<div style="float:left;width:100%">

    <h2 style="font-size:24px;margin:0 0 4px;font-family:helvetica,sans-serif;color:#EFAF3D;font-weight:normal">Net Financial Impact</h2>
    <p style="font-size:11px;color:#999;margin:0 0 10px">Your total return from going solar over 25 years.</p>

    <!-- Equation -->
    <table width="100%" cellspacing="4" cellpadding="0" border="0" style="margin-bottom:12px">
        <tr>
            <td width="35%"><table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:2px solid #a5d6a7"><tr>
                <td width="42px" style="background-color:#e8f5e9;text-align:center;padding:12px 4px"><img src="<?= $imgBase ?>estimate-icon.png" width="28" height="28"/></td>
                <td style="padding:10px 8px"><div style="font-size:9px;color:#888;font-weight:bold">UTILITY BILL SAVINGS</div><div style="font-size:22px;font-weight:bold;color:#2e7d32;margin-top:2px">$<?= number_format($tot25,0) ?></div></td>
            </tr></table></td>
            <td width="4%" style="text-align:center;font-size:26px;color:#999;font-weight:bold">-</td>
            <td width="27%"><table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:2px solid #ef9a9a"><tr>
                <td width="42px" style="background-color:#ffebee;text-align:center;padding:12px 4px"><img src="<?= $imgBase ?>price.png" width="28" height="28"/></td>
                <td style="padding:10px 8px"><div style="font-size:9px;color:#888;font-weight:bold">NET SYSTEM COST</div><div style="font-size:22px;font-weight:bold;color:#c62828;margin-top:2px">$<?= number_format($sysCost,0) ?></div></td>
            </tr></table></td>
            <td width="4%" style="text-align:center;font-size:26px;color:#999;font-weight:bold">=</td>
            <td width="30%"><table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:2px solid #81c784;background-color:#e8f5e9"><tr>
                <td width="42px" style="background-color:#c8e6c9;text-align:center;padding:12px 4px"><img src="<?= $imgBase ?>solar-panel.png" width="28" height="28"/></td>
                <td style="padding:10px 8px"><div style="font-size:9px;color:#1b5e20;font-weight:bold">NET SAVINGS</div><div style="font-size:26px;font-weight:bold;color:#1b5e20;margin-top:2px">$<?= number_format($net25,0) ?></div></td>
            </tr></table></td>
        </tr>
    </table>

    <!-- Milestones -->
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:12px;border:1px solid #ddd">
        <tr><td colspan="6" style="background-color:#1a406f;padding:7px 14px;font-size:12px;color:#fff;font-weight:bold">
            Savings Projection &mdash; Payback <?= $pbFull ?>
        </td></tr>
        <tr>
            <?php $milestones=[1,5,10,15,20,25]; foreach($milestones as $my): $mv=0;$ms=0;$mn=0; foreach($yearly as $yr){if($yr['year']==$my){$mv=$yr['cumulative'];$ms=$yr['savings'];$mn=$yr['net_position'];break;}} $isPos=$mn>=0; ?>
            <td width="16.6%" style="padding:12px 6px;text-align:center;border-right:1px solid #eee;<?= $isPos?'background-color:#f1f8e9':'background-color:#fff' ?>">
                <div style="font-size:11px;color:#999;font-weight:bold">Year <?= $my ?></div>
                <div style="font-size:18px;font-weight:bold;color:<?= $isPos?'#2e7d32':'#c62828' ?>;margin-top:4px">$<?= number_format($mn,0) ?></div>
                <div style="font-size:10px;color:#888;margin-top:2px">net position</div>
                <div style="font-size:12px;font-weight:bold;color:#EFAF3D;margin-top:4px">$<?= number_format($ms,0) ?>/yr</div>
            </td>
            <?php endforeach; ?>
        </tr>
    </table>

    <!-- 25-Year Horizontal Bars -->
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:8px;border:1px solid #ddd">
        <tr><td colspan="3" style="background-color:#1a406f;padding:7px 14px;font-size:12px;color:#fff;font-weight:bold">25-Year Cumulative Savings</td></tr>
        <?php
        $cumMax=max(abs($net25),$sysCost); $maxBarPx=300;
        $showYrs2=[1,3,5,7,10,15,20,25];
        foreach($showYrs2 as $sy):
            $np=0;foreach($yearly as $yr){if($yr['year']==$sy){$np=$yr['net_position'];break;}}
            $isP=$np>=0;
            $bPx=$cumMax>0?max(round((abs($np)/$cumMax)*$maxBarPx),4):4;
        ?>
        <tr style="<?= $isP?'background-color:#f9fbe7':'background-color:#fafafa' ?>">
            <td width="55px" style="padding:5px 10px;font-size:11px;font-weight:bold;color:#555;text-align:right;border-bottom:1px solid #eee">Yr <?= $sy ?></td>
            <td style="padding:5px 4px;border-bottom:1px solid #eee">
                <table cellspacing="0" cellpadding="0" border="0"><tr><td style="background-color:<?= $isP?'#EFAF3D':'#cccccc' ?>;width:<?= $bPx ?>px;height:18px"></td></tr></table>
            </td>
            <td width="100px" style="padding:5px 10px;font-size:12px;font-weight:bold;color:<?= $isP?'#2e7d32':'#c62828' ?>;text-align:right;border-bottom:1px solid #eee">$<?= number_format($np,0) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div style="font-size:9px;color:#999">Estimates do not include replacement costs of equipment not covered by warranty.</div>

</div>
</div>
<?= $this->include($ftr) ?>
</div>
</div>

<!-- ═══ PAGE 3: Monthly Breakdown ═══ -->
<?php if(!empty($monthly)): ?>
<div id="PDFcontentnew">
<div class="pageforprint" style="background-image:url(<?= $bg4 ?>);background-position:top center;background-size:cover;background-image-resize:6">
<?= $this->include($hdr) ?>
<div style="padding-left:30px;padding-right:30px;">
<div style="float:left;width:100%">

    <h2 style="font-size:24px;margin:0 0 4px;font-family:helvetica,sans-serif;color:#EFAF3D;font-weight:normal">Monthly Energy &amp; Savings</h2>
    <p style="font-size:11px;color:#999;margin:0 0 10px">Month-by-month analysis of your solar system's impact.</p>

    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;margin-bottom:10px">
        <tr>
            <?php $cols=['Month','Generation<br/>(kWh)','Consumption<br/>(kWh)','Imported<br/>(kWh)','Exported<br/>(kWh)','Export<br/>Credit ($)','Bill Before<br/>($)','Bill After<br/>($)','Savings<br/>($)'];
            foreach($cols as $col): ?>
            <td style="background-color:#1a406f;padding:6px 4px;font-size:10px;color:#fff;font-weight:bold;text-align:center;border:1px solid #15365c"><?= $col ?></td>
            <?php endforeach; ?>
        </tr>
        <?php
        $tG=$tC=$tI=$tE=$tEC=$tBB=$tBA=$tS=0;
        foreach($monthly as $ri=>$m):
            $bg=($ri%2===0)?'#ffffff':'#fdf8ec';
            $tG+=$m['generation'];$tC+=$m['consumption'];$tI+=$m['imported'];$tE+=$m['exported'];$tEC+=$m['export_credit'];$tBB+=$m['bill_before'];$tBA+=$m['bill_after'];$tS+=$m['savings'];
        ?>
        <tr style="background-color:<?= $bg ?>">
            <td style="padding:5px;font-size:10px;font-weight:bold;text-align:center;border-bottom:1px solid #eee"><?= $m['month'] ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee"><?= number_format($m['generation'],0) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee"><?= number_format($m['consumption'],0) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee"><?= number_format($m['imported']) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee"><?= number_format($m['exported']) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee;color:#2e7d32;font-weight:bold"><?= number_format($m['export_credit']) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee"><?= number_format($m['bill_before']) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee"><?= number_format($m['bill_after']) ?></td>
            <td style="padding:5px;font-size:10px;text-align:center;border-bottom:1px solid #eee;color:#2e7d32;font-weight:bold"><?= number_format($m['savings']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background-color:#1a406f">
            <td style="padding:6px;font-size:10px;font-weight:bold;text-align:center;color:#fff">Total</td>
            <?php $tots=[$tG,$tC,$tI,$tE,$tEC,$tBB,$tBA,$tS]; foreach($tots as $ti=>$tv): ?>
            <td style="padding:6px;font-size:10px;font-weight:bold;text-align:center;color:<?= ($ti==4||$ti==7)?'#EFAF3D':'#fff' ?>"><?= number_format($tv,0) ?></td>
            <?php endforeach; ?>
        </tr>
    </table>

    <!-- Summary Cards -->
    <table width="100%" cellspacing="4" cellpadding="0" border="0">
        <tr>
            <?php $sumCards = [
                ['ico'=>$imgBase.'solar-panel.png','val'=>number_format($tG,0),'lbl'=>'kWh Generated','c'=>'#2e7d32','bg'=>'#e8f5e9'],
                ['ico'=>$imgBase.'estimate-icon.png','val'=>'$'.number_format($tS,0),'lbl'=>'Annual Savings','c'=>'#1565c0','bg'=>'#e3f2fd'],
                ['ico'=>$imgBase.'price.png','val'=>'$'.number_format($tEC,0),'lbl'=>'Export Credits','c'=>'#e65100','bg'=>'#fff3e0'],
                ['ico'=>$imgBase.'annual-output.png','val'=>'$'.number_format($tBB-$tBA,0),'lbl'=>'Bill Reduction','c'=>'#2e7d32','bg'=>'#e8f5e9'],
            ];
            foreach($sumCards as $sc): ?>
            <td width="25%">
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:2px solid #ddd">
                    <tr><td style="background-color:<?= $sc['bg'] ?>;padding:10px;text-align:center">
                        <img src="<?= $sc['ico'] ?>" width="24" height="24"/><br/>
                        <span style="font-size:16px;font-weight:bold;color:<?= $sc['c'] ?>"><?= $sc['val'] ?></span><br/>
                        <span style="font-size:10px;color:#666"><?= $sc['lbl'] ?></span>
                    </td></tr>
                </table>
            </td>
            <?php endforeach; ?>
        </tr>
    </table>

    <div style="font-size:9px;color:#999;margin-top:6px">Based on <?= number_format($tC,0) ?> kWh/yr. Energy costs increase <?= $assumptions['inflation']??3 ?>%/yr.</div>

</div>
</div>
<?= $this->include($ftr) ?>
</div>
</div>
<?php endif; ?>

<!-- ═══ PAGE 4: Assumptions ═══ -->
<?php if(!empty($notes)):
$selfPct=$assumptions['self_consume']??50;$exportPct=100-$selfPct;
$annSunHrs=0;if(preg_match('/(\d[\d,]+)/',$notes['sunshine_hours_source']??'',$m3))$annSunHrs=(int)str_replace(',','',$m3[1]);
$sunDay=$annSunHrs>0?round($annSunHrs/365,1):'~4.5';
$sysEff=round(100-($assumptions['system_losses']??16.4),1);
?>
<div id="PDFcontentnew">
<div class="pageforprint" style="background-image:url(<?= $bg4 ?>);background-position:top center;background-size:cover;background-image-resize:6">
<?= $this->include($hdr) ?>
<div style="padding-left:30px;padding-right:30px;">
<div style="float:left;width:100%">

    <h2 style="font-size:24px;margin:0 0 4px;font-family:helvetica,sans-serif;color:#EFAF3D;font-weight:normal">System Performance Assumptions</h2>
    <p style="font-size:11px;color:#999;margin:0 0 10px">Estimated yearly production based on location, orientation, and weather.</p>

    <table width="100%" cellspacing="8" cellpadding="0" border="0" style="margin-bottom:10px">
        <tr>
            <td width="50%" style="vertical-align:top">
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd">
                    <tr><td colspan="2" style="background-color:#1a406f;padding:7px 12px;font-size:12px;color:#fff;font-weight:bold">System Parameters</td></tr>
                    <?php $lRows=[['Avg Sunlight / Day',$sunDay.' hrs'],['System Efficiency',$sysEff.'%'],['Panel Degradation',($assumptions['degradation']??0.5).'%/yr'],['Inverter Losses',$notes['inverter_losses']],['Weather Derating',$notes['weather_derating']],['Calculator','Google Solar API']];
                    foreach($lRows as $li=>$lr): ?>
                    <tr style="<?= $li%2?'background-color:#f8f9fa':'' ?>"><td style="padding:7px 12px;font-size:11px;color:#555;border-bottom:1px solid #eee;width:55%"><?= $lr[0] ?></td><td style="padding:7px 12px;font-size:12px;font-weight:bold;color:#333;border-bottom:1px solid #eee"><?= $lr[1] ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </td>
            <td width="50%" style="vertical-align:top">
                <table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd">
                    <tr><td colspan="2" style="background-color:#2e7d32;padding:7px 12px;font-size:12px;color:#fff;font-weight:bold">Production &amp; Financial</td></tr>
                    <?php $rRows=[['Annual Production',number_format($roi['annual_ac_kwh']??0).' kWh'],['Self Consumption',$selfPct.'%'],['Grid Export',$exportPct.'%'],['Feed-in Tariff',$notes['export_rate']],['CO2 Savings',($roi['co2_offset_tonnes']??0).' t/yr'],['Import Rate',$notes['import_rate_note']]];
                    foreach($rRows as $ri4=>$rr): ?>
                    <tr style="<?= $ri4%2?'background-color:#f8f9fa':'' ?>"><td style="padding:7px 12px;font-size:11px;color:#555;border-bottom:1px solid #eee;width:55%"><?= $rr[0] ?></td><td style="padding:7px 12px;font-size:12px;font-weight:bold;color:#333;border-bottom:1px solid #eee"><?= $rr[1] ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </td>
        </tr>
    </table>

    <!-- 25-Year Trend -->
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:10px;border:1px solid #ddd">
        <tr><td colspan="3" style="background-color:#1a406f;padding:7px 12px;font-size:11px;color:#fff;font-weight:bold">25-Year Performance Trend</td></tr>
        <?php $tYrs=[1,3,5,7,10,15,20,25];$yr1G=$yearly[0]['generation']??0;$trendMaxPx=300;
        foreach($tYrs as $ty):$g=0;foreach($yearly as $yr){if($yr['year']==$ty){$g=$yr['generation'];break;}}$bPx=$yr1G>0?max(round(($g/$yr1G)*$trendMaxPx),4):4;$cl=$g>$yr1G*0.9?'#2e7d32':($g>$yr1G*0.75?'#EFAF3D':'#e65100'); ?>
        <tr><td width="55px" style="padding:5px 10px;font-size:11px;font-weight:bold;color:#555;text-align:right;border-bottom:1px solid #eee">Yr <?= $ty ?></td><td style="padding:5px 4px;border-bottom:1px solid #eee"><table cellspacing="0" cellpadding="0" border="0"><tr><td style="background-color:<?= $cl ?>;width:<?= $bPx ?>px;height:16px"></td></tr></table></td><td width="90px" style="padding:5px 10px;font-size:11px;color:#555;text-align:right;border-bottom:1px solid #eee"><?= number_format($g) ?> kWh</td></tr>
        <?php endforeach; ?>
    </table>

    <!-- Financial Strip -->
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:10px;border:1px solid #ddd">
        <tr><td colspan="3" style="background-color:#1a406f;padding:6px 12px;font-size:11px;color:#fff;font-weight:bold">Financial Parameters</td></tr>
        <tr>
            <td width="33%" style="padding:10px;text-align:center;border-right:1px solid #eee"><div style="font-size:10px;color:#999">NET COST</div><div style="font-size:16px;font-weight:bold;color:#333"><?= $notes['system_cost_used'] ?></div></td>
            <td width="34%" style="padding:10px;text-align:center;border-right:1px solid #eee"><div style="font-size:10px;color:#999">INFLATION</div><div style="font-size:16px;font-weight:bold;color:#e65100"><?= ($assumptions['inflation']??3) ?>%/yr</div></td>
            <td width="33%" style="padding:10px;text-align:center"><div style="font-size:10px;color:#999">STC DISCOUNT</div><div style="font-size:16px;font-weight:bold;color:#2e7d32">Applied</div></td>
        </tr>
    </table>

    <!-- Disclaimers -->
    <table width="100%" cellspacing="4" cellpadding="0" border="0">
        <tr>
            <td width="33%" style="vertical-align:top"><table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd;border-top:3px solid #EFAF3D"><tr><td style="padding:10px"><div style="font-size:11px;font-weight:bold;color:#e65100;margin-bottom:4px">Results May Vary</div><div style="font-size:10px;color:#666;line-height:1.5">Actual production may differ due to real-world conditions.</div></td></tr></table></td>
            <td width="33%" style="vertical-align:top"><table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd;border-top:3px solid #1565c0"><tr><td style="padding:10px"><div style="font-size:11px;font-weight:bold;color:#1565c0;margin-bottom:4px">Weather Dependent</div><div style="font-size:10px;color:#666;line-height:1.5">Generation influenced by seasonal weather patterns.</div></td></tr></table></td>
            <td width="34%" style="vertical-align:top"><table width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #ddd;border-top:3px solid #2e7d32"><tr><td style="padding:10px"><div style="font-size:11px;font-weight:bold;color:#2e7d32;margin-bottom:4px">Historical Data</div><div style="font-size:10px;color:#666;line-height:1.5">Based on Google Solar API satellite and NEM data.</div></td></tr></table></td>
        </tr>
    </table>

</div>
</div>
<?= $this->include($ftr) ?>
</div>
</div>
<?php endif; ?>

<?php endif; ?>
