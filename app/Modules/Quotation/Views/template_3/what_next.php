<div id="PDFcontentnew">
    <div class="pageforprint" style="background-image:url(<?php echo base_url('public/assets/img/quotation/welcome-bg.jpg');?>);background-position:top center;background-size:cover;background-image-resize:6">
        <?php echo $this->include('\Modules\Quotation\Views\template_3\header-blue-white-outline');?>
        <div style="padding-left:60px;padding-right:50px;">
            <div style="float:left;width:100%">
                <div style="padding-top:10px">
                    <div style="padding:30px 0 10px;text-align:center;">
                        <h2 style="font-weight:normal;font-size:42px;line-height:1;margin:0 0 5px;font-family:Georgia,'Times New Roman',serif;">
                            <span style="color:#00B894;font-weight:bold;">WHAT'S</span>
                            <span style="color:#2D3436;"> NEXT</span>
                        </h2>
                        <div style="width:60px;height:3px;background-color:#00B894;margin:10px auto 25px;"></div>
                    </div>
                </div>
                <?php
                $steps = [
                    ['icon' => '1-1.png', 'title' => 'Get in touch', 'desc' => 'In order for your offer to be complete and lock the price, we would require 10% deposit. We will also guide you through the rest of the process.'],
                    ['icon' => '2-2.png', 'title' => 'System Design', 'desc' => 'Once your order is confirmed, we will have our experienced technical team, design the panel layout at your property to ensure maximum efficiency and output.'],
                    ['icon' => '3-3.png', 'title' => 'Approval for grid connection', 'desc' => 'We will apply for a grid connect request with your electricity distributor. Once the desired approval is sought, we will be in touch with you to schedule the install.'],
                    ['icon' => '4-4.png', 'title' => 'Installation', 'desc' => 'All our installers are CEC accredited and ensure all compliances are met. Our installation team will educate you on how the system works, after the installation is finished.'],
                    ['icon' => '5-5.png', 'title' => 'Grid connection of your solar', 'desc' => 'We will send all your installation paperwork to your electricity retailer which includes a certificate of electrical safety, which is signed off by an independent inspector for compliance. Grid connection and meter reconfiguration by the power company, will complete this process.'],
                    ['icon' => '6-6.png', 'title' => 'Maintenance and after sales support', 'desc' => 'There is no post installation maintenance required. However, if you still need some help or have some questions, please give us a call on 1300 369 110 or email us at customerservice@startsolar.com.au and someone would be in touch with you within 24 hours.'],
                ];
                foreach ($steps as $step):
                ?>
                <table style="margin-bottom:14px;" width="100%" border="0" cellspacing="0" cellpadding="0">
                    <tbody>
                        <tr>
                            <td valign="top" width="70px" style="padding-right:10px;">
                                <img src="<?php echo base_url('public/assets/img/quotation/' . $step['icon']);?>" width="50">
                            </td>
                            <td style="vertical-align:top;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color:rgba(255,255,255,0.92);border-left:3px solid #00B894;border-radius:4px;">
                                    <tbody>
                                        <tr>
                                            <td style="padding:10px 14px;">
                                                <div style="font-weight:bold;font-size:15px;color:#00B894;margin-bottom:4px;font-family:Arial,Helvetica,sans-serif;"><?= $step['title'] ?></div>
                                                <div style="font-size:12px;color:#333;line-height:1.5;font-family:Arial,Helvetica,sans-serif;"><?= $step['desc'] ?></div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <?php endforeach; ?>
            </div>
            <div style="clear:both"></div>
        </div>
        <?php echo $this->include('\Modules\Quotation\Views\template_3\footer');?>
    </div>
</div>
