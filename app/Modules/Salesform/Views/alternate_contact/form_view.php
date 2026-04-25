<?php echo form_open('alternate_contact/form_post','id="offcanvas_form"'); ?>
<input type="hidden" name="action" value="<?php echo $action;?>" />
<input type="hidden" name="lead_id" value="<?php echo $lead_id;?>" />
<input type="hidden" name="id" value="<?php echo $id;?>" />
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3">
	<div class="col mb-3">
		<label for="title" class="form-label">Title</label>
		<select name="title" class="form-control">
			<option value="">---Select one---</option>
			<?php foreach(config('SiteConfig')->title as $title){ ?>
			<option value="<?php echo $title;?>" <?php echo (!empty($arInfo) ? ($arInfo['title'] == $title ? "selected" : "") : "");?>><?php echo $title;?></option>
			<?php } ?>
		</select>
		<span class="text-danger" id="error_title"></span>
	</div>
	<div class="col mb-3">
		<label for="first_name" class="form-label">First ame</label>
		<input type="text" name="first_name" value="<?php echo (!empty($arInfo) ? $arInfo['first_name'] : "");?>" placeholder="First name" class="form-control">
		<span class="text-danger" id="error_first_name"></span>
	</div>
	<div class="col mb-3">
		<label for="last_name" class="form-label">Last name</label>
		<input type="text" name="last_name" value="<?php echo (!empty($arInfo) ? $arInfo['last_name'] : "");?>" placeholder="Last name" class="form-control">
		<span class="text-danger" id="error_last_name"></span>
	</div>
	<div class="col mb-3">
		<label for="phone_no" class="form-label">Phone No.</label>
		<input type="text" name="phone_no" value="<?php echo (!empty($arInfo) ? $arInfo['phone_no'] : "");?>" class="onlynumber form-control text-truncate" placeholder="Phone No.">
		<span class="text-danger" id="error_phone_no"></span>
	</div>  
	<div class="col mb-3">
		<label for="mobile_no" class="form-label">Mobile No.</label>
		<input type="text" name="mobile_no" value="<?php echo (!empty($arInfo) ? $arInfo['mobile_no'] : "");?>" class="onlynumber form-control text-truncate" placeholder="Mobile No.">
		<span class="text-danger" id="error_mobile_no"></span>
	</div>
	<div class="col mb-3">
		<label for="email" class="form-label">Email</label>
		<input type="email" name="email" value="<?php echo (!empty($arInfo) ? $arInfo['email'] : "");?>" class="form-control text-truncate" placeholder="Email">
		<span class="text-danger" id="error_email"></span>
	</div>
</div>
<div class="row row-cols-1">
	<div class="col mb-3">
		<label for="contact_type" class="form-label">Contact type</label>
		<div class="d-flex">
			<div class="form-check mb-2 form-check-success me-2">
				<input type="radio" name="contact_type" value="alternate contact" class="form-check-input" <?php echo (!empty($arInfo) ? ($arInfo['contact_type'] == "alternate contact" ? "checked" : "") : "");?>>
				<label class="form-check-label" for="contact_type">Alternate contact</label>
			</div>
			<div class="form-check mb-2 form-check-success">
				<input type="radio" name="contact_type" value="authorized account" class="form-check-input" <?php echo (!empty($arInfo) ? ($arInfo['contact_type'] == "authorized account" ? "checked" : "") : "");?>>
				<label class="form-check-label" for="contact_type">Secondary/Authorised account</label>
			</div>
		</div>
		<span class="text-danger" id="error_contact_type"></span>
	</div>
</div>
<?php echo form_close(); ?>