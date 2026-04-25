<div style="padding:0 35px;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;padding:0;margin:0;font-family:Arial,Helvetica,sans-serif;">
        <tbody>
            <tr>
                <td style="padding:28px 0 14px;width:160px;vertical-align:middle">
                    <a href="https://www.startsolar.com.au" target="_blank">
                        <img src="<?php echo base_url('public/assets/img/quotation/logo.png');?>" width="150">
                    </a>
                </td>
                <td style="padding:28px 0 14px;vertical-align:middle;text-align:right">
                    <table style="border-collapse:collapse;font-size:12px;padding:0;margin:0;font-family:Arial,Helvetica,sans-serif;" align="right">
                        <tbody>
                            <tr>
                                <td style="padding:6px 16px;color:#2D3436;font-size:12px;border:1px solid #E0E0E0;border-radius:4px;background-color:#F9FAFB;">
                                    <strong style="color:#00B894;">Proposal</strong> <?= esc($arLeadInfo['quotation_no'] ?? '') ?>
                                    &nbsp;&nbsp;|&nbsp;&nbsp;
                                    <strong style="color:#00B894;">Date</strong> <?= esc($arLeadInfo['quotation_sent_on'] ?? date('d-M-Y')) ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    <div style="border-bottom:3px solid #00B894;margin-bottom:6px;"></div>
</div>
