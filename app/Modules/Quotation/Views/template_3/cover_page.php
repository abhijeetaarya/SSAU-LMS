<div id="PDFcontentnew">
    <div class="pageforprint" style="background:#fff;">
        <!-- Full-page split layout table -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="height:100%;min-height:297mm;">
            <tbody>
                <!-- Top section: Dark charcoal with title -->
                <tr>
                    <td style="background-color:#2D3436;padding:45px 50px 35px;vertical-align:top;height:52%;">
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td style="padding-bottom:20px;">
                                        <a href="<?php echo $appConfig->website;?>" target="_blank" style="display:block;">
                                            <img src="<?php echo base_url('public/assets/img/quotation/logo-white-outline.png');?>" width="160">
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:60px;padding-bottom:20px;">
                                        <h2 style="font-weight:normal;margin:0;line-height:1.1;font-family:Georgia,'Times New Roman',serif;">
                                            <span style="font-size:34px;color:#ffffff;letter-spacing:3px;">SOLAR &amp; BATTERY</span>
                                            <br><br>
                                            <span style="font-size:56px;color:#00B894;font-weight:bold;letter-spacing:2px;">PROPOSAL</span>
                                        </h2>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <table border="0" cellspacing="0" cellpadding="0">
                                            <tbody><tr>
                                                <td style="background-color:#00B894;width:60px;height:4px;"></td>
                                                <td style="width:6px;"></td>
                                                <td style="background-color:#FDCB6E;width:30px;height:4px;"></td>
                                            </tr></tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:25px;">
                                        <table border="0" cellspacing="0" cellpadding="0">
                                            <tbody>
                                                <tr>
                                                    <td style="padding-right:30px;vertical-align:top;">
                                                        <span style="font-size:11px;color:#aaa;text-transform:uppercase;letter-spacing:1px;">Proposal No.</span><br>
                                                        <span style="font-size:14px;color:#fff;font-weight:bold;"><?php echo $arLeadInfo['quotation_no'];?></span>
                                                    </td>
                                                    <td style="padding-right:30px;vertical-align:top;">
                                                        <span style="font-size:11px;color:#aaa;text-transform:uppercase;letter-spacing:1px;">Date</span><br>
                                                        <span style="font-size:14px;color:#fff;font-weight:bold;"><?php echo $arLeadInfo['quotation_sent_on'];?></span>
                                                    </td>
                                                    <td style="padding-right:30px;vertical-align:top;">
                                                        <span style="font-size:11px;color:#aaa;text-transform:uppercase;letter-spacing:1px;">Validity</span><br>
                                                        <span style="font-size:14px;color:#fff;font-weight:bold;"><?php echo $appConfig->quote_valid_days;?> days</span>
                                                    </td>
                                                    <td style="vertical-align:top;">
                                                        <span style="font-size:11px;color:#aaa;text-transform:uppercase;letter-spacing:1px;">REC Zone</span><br>
                                                        <span style="font-size:14px;color:#fff;font-weight:bold;"><?php echo $arLeadInfo['pc_zone'];?></span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Emerald accent strip -->
                <tr>
                    <td style="background-color:#00B894;height:5px;font-size:1px;line-height:1px;">&nbsp;</td>
                </tr>

                <!-- Bottom section: White with customer/sales info -->
                <tr>
                    <td style="background-color:#fff;padding:30px 50px 40px;vertical-align:top;">
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td width="50%" style="vertical-align:top;padding-right:20px;">
                                        <div style="font-size:10px;text-transform:uppercase;letter-spacing:2px;color:#00B894;font-weight:bold;margin-bottom:12px;font-family:Arial,Helvetica,sans-serif;">Prepared For</div>
                                        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border-left:3px solid #00B894;">
                                            <tbody><tr><td style="padding:12px 16px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.8;color:#333;">
                                                <strong style="font-size:16px;color:#2D3436;"><?php echo $arLeadInfo['customer_name'];?></strong><br>
                                                <?php echo $arLeadInfo['customer_address'];?><br>
                                                <span style="color:#00B894;"><?php echo $arLeadInfo['contact_no'];?></span><br>
                                                <?php echo $arLeadInfo['email'];?>
                                            </td></tr></tbody>
                                        </table>
                                    </td>
                                    <td width="50%" style="vertical-align:top;padding-left:20px;">
                                        <div style="font-size:10px;text-transform:uppercase;letter-spacing:2px;color:#2D3436;font-weight:bold;margin-bottom:12px;font-family:Arial,Helvetica,sans-serif;">Prepared By</div>
                                        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border-left:3px solid #FDCB6E;">
                                            <tbody><tr><td style="padding:12px 16px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.8;color:#333;">
                                                <strong style="font-size:16px;color:#2D3436;"><?php echo $arLeadInfo['sales_rep'];?></strong><br>
                                                <span style="color:#00B894;"><?php echo $arLeadInfo['sales_rep_email'];?></span><br>
                                                <?php echo $arLeadInfo['sales_rep_no'];?>
                                            </td></tr></tbody>
                                        </table>

                                        <div style="margin-top:20px;padding-top:15px;border-top:1px solid #E0E0E0;">
                                            <div style="font-size:10px;text-transform:uppercase;letter-spacing:2px;color:#888;font-weight:bold;margin-bottom:6px;font-family:Arial,Helvetica,sans-serif;">Company</div>
                                            <span style="font-size:12px;color:#555;font-family:Arial,Helvetica,sans-serif;"><?php echo $appConfig->address;?></span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
