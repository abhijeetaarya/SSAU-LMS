<div class="card mb-6">
	<div class="card-body pt-0">
		<?php echo form_open('user-profile/user_detail_post','id="user_detail_form"');?>
		<input type="hidden" name="user_id" value="<?php echo esc($arUserInfo['id']);?>" />
		<div class="row mt-1 g-5">
			<div class="col-md-4">
				<div class="form-floating form-floating-outline">
					<input type="text" name="first_name" value="<?php echo esc($arUserInfo['first_name']);?>" class="form-control form-control-sm" placeholder="First name">
					<label for="first_name" class="form-label">First name</label>
					<div class="invalid-feedback d-block" data-field="first_name"></div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="form-floating form-floating-outline">
					<input type="text" name="last_name" value="<?php echo esc($arUserInfo['last_name']);?>" class="form-control form-control-sm" placeholder="Last name">
					<label for="last_name" class="form-label">Last name</label>
					<div class="invalid-feedback d-block" data-field="last_name"></div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="form-floating form-floating-outline">
					<input type="text" name="phone_no" value="<?php echo esc($arUserInfo['phone_no']);?>" class="form-control form-control-sm" placeholder="Last name">
					<label for="phone_no" class="form-label">Phone No.</label>
					<div class="invalid-feedback d-block" data-field="phone_no"></div>
				</div>
			</div>
		</div>
		<div class="row mt-1 g-5">
			<div class="col-md-4">
				<div class="form-floating form-floating-outline">
					<input type="text" name="address" value="<?php echo esc($arUserInfo['address']);?>" class="form-control form-control-sm" placeholder="Address">
					<label for="address" class="form-label">Address</label>
					<div class="invalid-feedback d-block" data-field="address"></div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="form-floating form-floating-outline">
					<input type="text" name="suburb" value="<?php echo esc($arUserInfo['suburb']);?>" class="form-control form-control-sm" placeholder="Suburb">
					<label for="suburb" class="form-label">Suburb</label>
					<div class="invalid-feedback d-block" data-field="suburb"></div>
				</div>
			</div>
			<div class="col-md-2">
				<div class="form-floating form-floating-outline">
					<select name="state" class="form-select form-control form-control-sm">
						<option selected="selected">Select from list</option>
						<?php foreach (($arStates ?? []) as $ss): ?>
						<option value="<?= $ss['id'] ?>" <?php echo ($arUserInfo['state'] == $ss['id'] ? "selected" : "");?> ><?= esc($ss['name']) ?></option>
						<?php endforeach; ?>
					</select>
					<label for="vendor_id" class="form-label">State</label>
					<div class="invalid-feedback d-block" data-field="vendor_id"></div>
				</div>
			</div>
			<div class="col-md-2">
				<div class="form-floating form-floating-outline">
					<input type="text" name="postcode" value="<?php echo esc($arUserInfo['postcode']);?>" class="form-control form-control-sm" placeholder="Postcode">
					<label for="postcode" class="form-label">Postcode</label>
					<div class="invalid-feedback d-block" data-field="postcode"></div>
				</div>
			</div>
		</div>
		<div class="row mt-1 g-5">
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="presonal_email" value="<?php echo esc($arUserInfo['presonal_email']);?>" class="form-control form-control-sm" placeholder="Personal email">
					<label for="presonal_email" class="form-label">Personal email</label>
					<div class="invalid-feedback d-block" data-field="presonal_email"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="email" value="<?php echo esc($arUserInfo['email']);?>" class="form-control form-control-sm" placeholder="Company email">
					<label for="email" class="form-label">Company email</label>
					<div class="invalid-feedback d-block" data-field="email"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="emergency_contact_name" value="<?php echo esc($arUserInfo['emergency_contact_name']);?>" class="form-control form-control-sm" placeholder="Emergency contact name">
					<label for="emergency_contact_name" class="form-label">Emergency contact name</label>
					<div class="invalid-feedback d-block" data-field="emergency_contact_name"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="emergency_contact_no" value="<?php echo esc($arUserInfo['emergency_contact_no']);?>" class="form-control form-control-sm" placeholder="Emergency contact No.">
					<label for="emergency_contact_no" class="form-label">Emergency contact No.</label>
					<div class="invalid-feedback d-block" data-field="emergency_contact_no"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="date_of_birth" value="<?php echo esc($arUserInfo['date_of_birth']);?>" class="form-control form-control-sm flatpickr-human-friendly" placeholder="DOB">
					<label for="date_of_birth" class="form-label">DOB</label>
					<div class="invalid-feedback d-block" data-field="date_of_birth"></div>
				</div>
			</div>
			<div class="col-md-3">
				<label for="married" class="form-label">Married</label>
				<div class="input-group">
					<div class="form-check">
						<input name="married" class="form-check-input" type="radio" value="Yes" <?php echo ($arUserInfo['married'] == "Yes" ? "checked" : "");?>>
						<label class="form-check-label" for="inlineRadio1">Yes</label>
					</div>
					<div class="form-check">
						<input name="married" class="form-check-input" type="radio" value="No" <?php echo ($arUserInfo['married'] == "No" ? "checked" : "");?>>
						<label class="form-check-label" for="inlineRadio1">No</label>
					</div>
				</div>
				<div class="invalid-feedback d-block" data-field="married"></div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="marriage_anniversary" value="<?php echo esc($arUserInfo['marriage_anniversary']);?>" class="form-control form-control-sm flatpickr-human-friendly" placeholder="Marriage anniversary">
					<label for="marriage_anniversary" class="form-label">Marriage anniversary</label>
					<div class="invalid-feedback d-block" data-field="marriage_anniversary"></div>
				</div>
			</div>
		</div>
		<div class="mt-6" style="text-align: center;">
			<button type="submit" id="submit_btn" class="btn btn-primary me-3 waves-effect waves-light">Save changes</button>
			<button type="reset" class="btn btn-outline-secondary waves-effect">Reset</button>
		</div>
		<?php echo form_close();?>
	</div>
</div>
<script>
$(function(){
	
	$(document).on('submit', '#user_detail_form', function(e){
		
		e.preventDefault();
		appFormSubmit({
			form: '#user_detail_form',
			button: '#submit_btn',
			onSuccess: function(resp, $form) {
				$.alert({
					title: 'Success',
					content: resp.message || 'Personal details saved successfully.',
					type: 'green',
					buttons: {
						ok: function() {
							 location.reload(true);
						}
					}
				});
			}
		});
	});
});
</script>