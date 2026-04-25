<?php $tnc = $tnc ?? null; if (empty($tnc)): return; endif; ?>
<div id="PDFcontentnew">
    <div class="pageforprint" id="tncSection" style="background:#fff;">
        <?php echo view('\Modules\Quotation\Views\template_2\header-blue-white-outline', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]); ?>
        <div style="padding:20px 40px 30px;">
            <h2 style="font-weight:normal;font-size:28px;line-height:1;margin-top:10px;margin-bottom:20px;font-family:'futura', sans-serif; color:#1A406F;">
                <span style="font-size:42px;font-family:'helvetica', sans-serif; color:#EFAF3D;">TERMS &amp;</span><br>CONDITIONS
            </h2>
            <div style="font-size:11px;color:#464646;line-height:1.6;font-family:'futura', sans-serif;">
                <?= $tnc['tnc'] ?? '' ?>
            </div>
            <?php if (!empty($tnc['version_no'])): ?>
            <div style="margin-top:20px;font-size:9px;color:#999;font-family:'futura', sans-serif;">
                Version <?= esc($tnc['version_no']) ?> | <?= esc($tnc['system_type'] ?? '') ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
