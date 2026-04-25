<div style="padding-left:35px;padding-right:0px;padding-top:40px;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;padding:0;margin:0;font-family:'futura', sans-serif;color:#fff">
        <tbody>
            <tr>
                <td style="padding:0;width:150px">
                    <a href="https://www.startsolar.com.au" target="_blank">
						<img src="<?php echo base_url('public/assets/img/quotation/logo-blue-white-outline.png');?>" width="140">
					</a>
                </td>
                <td style="padding:0;vertical-align:middle;">
                    <table style="width:100%;border-collapse:collapse;font-size:12px;padding:0;margin:0;font-family:'futura', sans-serif;color:#fff">
                        <tbody>
                            <tr>
                                <td style="padding:3px;padding-right:35px;line-height:1.6;text-align:right;vertical-align:middle;background-image:url('<?php echo base_url('public/assets/img/quotation/header-contact-strip.png');?>');background-size:cover;background-repeat:no-repeat;background-position:center left">
                                    <strong>Proposal no.</strong> : <?= esc($arLeadInfo['quotation_no'] ?? '') ?> &nbsp; | &nbsp;
									<strong>Date</strong> : <?= esc($arLeadInfo['quotation_sent_on'] ?? date('d-M-Y')) ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>