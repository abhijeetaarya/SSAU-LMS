<?php $tnc = $tnc ?? null; if (empty($tnc)): return; endif; ?>
<div id="PDFcontentnew">
    <div class="pageforprint" id="tncSection" style="background:#fff;">
        <?php echo view('\Modules\Quotation\Views\template_3\header-blue-white-outline', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]); ?>
        <div style="padding:20px 45px 30px;">
            <h2 style="font-weight:normal;font-size:28px;line-height:1.1;margin-top:10px;margin-bottom:20px;font-family:Georgia,'Times New Roman',serif;">
                <span style="font-size:38px;color:#00B894;">TERMS &amp;</span><br>
                <span style="color:#2D3436;">CONDITIONS</span>
            </h2>
            <div style="font-size:11px;color:#333;line-height:1.6;font-family:Arial,Helvetica,sans-serif;">
                <?= $tnc['tnc'] ?? '' ?>
            </div>
            <?php if (!empty($tnc['version_no'])): ?>
            <div style="margin-top:20px;font-size:9px;color:#888;font-family:Arial,Helvetica,sans-serif;">
                Version <?= esc($tnc['version_no']) ?> | <?= esc($tnc['system_type'] ?? '') ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
