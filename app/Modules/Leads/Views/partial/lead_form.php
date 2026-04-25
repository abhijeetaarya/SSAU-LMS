<style>
/* Google Places dropdown */
.pac-container {
  z-index: 20000 !important;
}
</style>
<?php echo form_open('leads/lead_form_post', 'id="offcanvas_form"');?>
<?= csrf_field() ?>
<input type="hidden" name="action" value="<?php echo $action;?>" />
<input type="hidden" name="lead_id" value="<?php echo $lead_id;?>" />
<div class="row">
	<div class="col-md-12 col-lg-12">
		<div class="card mb-3">
			<div class="card-body">
				<h5 class="header-title text-uppercase">Lead information</h5>
				<div class="row">
					<?php if (! auth()->user()->inGroup('vendor', 'agent', 'salesrep')) {?>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<select name="vendor_id" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach(($arVendors ?? []) as $vendor){?>
								<option value="<?php echo (int)$vendor['id'];?>" <?php echo (!empty($arInfo) ? ( $arInfo['vendor_id'] == (int)$vendor['id'] ? "selected" : "" ) : "");?> ><?php echo $vendor['name'];?></option>
								<?php } ?>
							</select>
							<label for="vendor_id" class="form-label">Vendor</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="vendor_id"></div>
						</div>
					</div>
					<?php } ?>
					<?php if (! auth()->user()->inGroup('agent', 'salesrep')){?>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<select name="rep_id" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach (($arAgents ?? []) as $u): ?>
								<option value="<?= (int)$u['id'] ?>" <?php echo (!empty($arInfo) ? ( $arInfo['rep_id'] == (int)$u['id'] ? "selected" : "" ) : "");?>><?= esc($u['name']); ?></option>
								<?php endforeach; ?>
							</select>
							<label for="rep_id" class="form-label">Agent</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="rep_id"></div>
						</div>
					</div>
					<?php } ?>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="create_date" value="<?php echo (!empty($arInfo) ? $arInfo['create_date'] : "");?>" class="form-control form-control-sm js-date" autocomplete="off">
							<label for="create_date" class="form-label">Create date</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="create_date"></div>
						</div>
					</div>
					<?php if (! auth()->user()->inGroup('vendor', 'agent')) {?>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline">
							<select name="lead_source" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach (($arleadSources ?? []) as $s): ?>
								<option value="<?= (int)$s['id'] ?>" <?php echo (!empty($arInfo) ? ( $arInfo['lead_source'] == (int)$s['id'] ? "selected" : "" ) : "");?>><?= esc($s['name']) ?></option>
								<?php endforeach; ?>
							</select>
							<label for="lead_source" class="form-label">Lead source</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="lead_source"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline">
							<select name="lead_sub_source" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach (($arLeadSubSources ?? []) as $ss): ?>
								<option value="<?= (int)$ss['id'] ?>" <?php echo (!empty($arInfo) ? ( $arInfo['lead_sub_source'] == (int)$ss['id'] ? "selected" : "" ) : "");?>><?= esc($ss['name']) ?></option>
								<?php endforeach; ?>
							</select>
							<label for="lead_sub_source" class="form-label">Lead sub source</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="lead_sub_source"></div>
						</div>
					</div>
					<?php } ?>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline">
							<select name="lead_cat" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach (($arLeadType ?? []) as $ss): ?>
								<option value="<?= $ss['name'] ?>" <?php echo (!empty($arInfo) ? ( $arInfo['lead_cat'] == $ss['name'] ? "selected" : "" ) : "");?>><?= esc($ss['name']) ?></option>
								<?php endforeach; ?>
							</select>
							<label for="lead_cat" class="form-label">Lead type</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="lead_cat"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline">
							<select name="lead_appointment" class="form-control form-control-sm">
								<option value="Appointment" <?php echo (!empty($arInfo) ? ( $arInfo['lead_appointment'] == "Appointment" ? "selected" : "" ) : "");?>>Appointment</option>
								<option value="Lead" <?php echo (!empty($arInfo) ? ( $arInfo['lead_appointment'] == "Lead" ? "selected" : "" ) : "");?>>Lead</option>
							</select>
							<label for="lead_appointment" class="form-label">Lead/Appt</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="lead_appointment"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h5 class="header-title text-uppercase">Customer information</h5>
				<div class="row">
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<select name="title" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach (($arTitles ?? []) as $ss): ?>
								<option value="<?= $ss['name'] ?>" <?php echo (!empty($arInfo) ? ( $arInfo['title'] == $ss['name'] ? "selected" : "" ) : "");?>><?= esc($ss['name']) ?></option>
								<?php endforeach; ?>
							</select>
							<label for="title" class="form-label">Title</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="title"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="first_name" value="<?php echo (!empty($arInfo) ? $arInfo['first_name'] : "");?>" class="form-control form-control-sm" placeholder="First name">
							<label for="first_name" class="form-label">First name</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="first_name"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="last_name" value="<?php echo (!empty($arInfo) ? $arInfo['last_name'] : "");?>" class="form-control form-control-sm" placeholder="Last name">
							<label for="last_name" class="form-label">Last name</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="last_name"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="phone_no" value="<?php echo (!empty($arInfo) ? $arInfo['phone_no'] : "");?>" class="form-control form-control-sm only-number" placeholder="Phone No.">
							<label for="phone_no" class="form-label">Phone No.</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="phone_no"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="mobile_no" value="<?php echo (!empty($arInfo) ? $arInfo['mobile_no'] : "");?>" class="form-control form-control-sm only-number" placeholder="Mobile No.">
							<label for="mobile_no" class="form-label">Mobile No.</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="mobile_no"></div>
						</div>
					</div>
					<div class="col-sm-5">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="address" value="<?php echo (!empty($arInfo) ? $arInfo['address'] : "");?>" class="form-control form-control-sm js-address" placeholder="Address" autocomplete="off">
							<label for="address" class="form-label">Address</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="address"></div>
						</div>
					</div>
					<div class="col-sm-4">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="suburb" value="<?php echo (!empty($arInfo) ? $arInfo['suburb'] : "");?>" class="form-control form-control-sm" placeholder="Suburb">
							<label for="suburb" class="form-label">Suburb</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="suburb"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<select name="state" class="form-control form-control-sm">
								<option value="">Select from list</option>
								<?php foreach (($arStates ?? []) as $ss): ?>
								<option value="<?= $ss['name'] ?>" <?php echo (!empty($arInfo) ? ( $arInfo['state'] == $ss['name'] ? "selected" : "" ) : "");?>><?= esc($ss['name']) ?></option>
								<?php endforeach; ?>
							</select>
							<label for="state" class="form-label">State</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="state"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="postcode" value="<?php echo (!empty($arInfo) ? $arInfo['postcode'] : "");?>" class="form-control form-control-sm only-number" placeholder="Postcode">
							<label for="postcode" class="form-label">Postcode</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="postcode"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="email" value="<?php echo (!empty($arInfo) ? $arInfo['email'] : "");?>" class="form-control form-control-sm" placeholder="Email">
							<label for="email" class="form-label">Email</label>
							<div class="invalid-feedback d-block" data-field="email"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="electricity_bill" value="<?php echo (!empty($arInfo) ? $arInfo['electricity_bill'] : "");?>" class="form-control form-control-sm" placeholder="Electricity Bill">
							<label for="electricity_bill" class="form-label">Electricity Bill</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="electricity_bill"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h5 class="header-title text-uppercase">Interaction detail</h5>
				<div class="row">
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="interaction_date" value="<?php echo (!empty($arInfo) ? date_display($arInfo['interaction_date']) : "");?>" class="form-control form-control-sm js-date" placeholder="Interaction date">
							<label for="interaction_date" class="form-label">Interaction date</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="interaction_date"></div>
						</div>
					</div>
					<div class="col-sm-3">
						<div class="form-floating form-floating-outline mb-5">
							<input type="text" name="interaction_time" value="<?php echo (!empty($arInfo) ? time_display($arInfo['interaction_time']) : "");?>" class="form-control form-control-sm js-time" placeholder="Interaction time">
							<label for="interaction_time" class="form-label">Interaction time</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="interaction_time"></div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-sm-12">
						<div class="form-floating form-floating-outline mb-5">
							<textarea name="remarks" class="form-control h-px-75" placeholder="Comments here..."><?php echo (!empty($arInfo) ? $arInfo['remarks'] : "");?></textarea>
							<label for="remarks" class="form-label">Remarks</label>
							<span class="field-icon"></span>
							<div class="invalid-feedback d-block" data-field="remarks"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php echo form_close();?>
