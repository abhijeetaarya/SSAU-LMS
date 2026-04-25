<div id="PDFcontentnew">
	<div class="pageforprint" style="background-image:url(<?php echo base_url('public/assets/img/quotation/personal-info-page.jpg');?>);background-postion:top-center;background-size:cover;background-image-resize=6">
		<div style="padding-left:40px;padding-right:35px;padding-top:40px;">
			<div>
				<a href="<?php echo $appConfig->website;?>" target="_blank" style="display:block;">
				<img src="<?php echo base_url('public/assets/img/quotation/logo.png');?>" width="140"></a>
			</div>

			<div>
				<h2 style="font-weight:normal;margin-top:250px;color:#737373;font-family:'futura', sans-serif;font-size:48px;line-height:1.1">
				<span style="letter-spacing:-1px;font-size:38px">SOLAR & BATTERY</span> 
				<br>
				<span style="color:#055595;font-family:'helvetica', sans-serif; font-size:48px;">PROPOSAL</span></h2>
				<div style="margin-top:130px;">
					<p style="color:#055595;font-family:'futura', sans-serif;font-size:14px;line-height:1.4">
						<b>Proposal no.</b> : <?php echo $arLeadInfo['quotation_no'];?><br>
						<b>Date</b> : <?php echo $arLeadInfo['quotation_sent_on'];?><br>
						<b>Location</b> : <?php echo $appConfig->address;?><br>
						<b>Validity</b> : <?php echo $appConfig->quote_valid_days;?> days<br>
						<b>REC zone</b> : <?php echo $arLeadInfo['pc_zone'];?><br>
					</p>
					
					<p style="color:#055595;font-family:'futura', sans-serif;font-size:14px;line-height:1.4">
						<b>Prepared for</b><br>
						<?php echo $arLeadInfo['customer_name'];?><br>
						<?php echo $arLeadInfo['customer_address'];?><br>
						<?php echo $arLeadInfo['contact_no'];?><br>
						<?php echo $arLeadInfo['email'];?><br></br>
					</p>
			
					<p style="color:#055595;font-family:'futura', sans-serif;font-size:14px;line-height:1.4">
						<b>Prepared by</b><br> 
						<?php echo $arLeadInfo['sales_rep'];?><br>
						<?php echo $arLeadInfo['sales_rep_email'];?><br>
						<?php echo $arLeadInfo['sales_rep_no'];?>
					</p>
				</div>
			</div>
		</div>
	</div>
</div>