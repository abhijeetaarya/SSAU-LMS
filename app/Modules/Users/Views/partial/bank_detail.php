<div class="card mb-6">
	<div class="card-body pt-0">
		<?php echo form_open('user-profile/bank_detail_post','id="bank_detail_form"');?>
		<input type="hidden" name="user_id" value="<?php echo esc($arUserInfo['id']);?>" />
		<div class="row mt-1 g-5">
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="bank_name" value="<?php echo esc($arUserInfo['bank_name']);?>" class="form-control form-control-sm" placeholder="Bank name">
					<label for="bank_name" class="form-label">Bank name</label>
					<div class="invalid-feedback d-block" data-field="bank_name"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="account_name" value="<?php echo esc($arUserInfo['account_name']);?>" class="form-control form-control-sm" placeholder="Account name">
					<label for="account_name" class="form-label">Account name</label>
					<div class="invalid-feedback d-block" data-field="account_name"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="account_no" value="<?php echo esc($arUserInfo['account_no']);?>" class="form-control form-control-sm" placeholder="Account No.">
					<label for="account_no" class="form-label">Account No.</label>
					<div class="invalid-feedback d-block" data-field="account_no"></div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-floating form-floating-outline">
					<input type="text" name="bsb" value="<?php echo esc($arUserInfo['bsb']);?>" class="form-control form-control-sm" placeholder="BSB">
					<label for="bsb" class="form-label">BSB</label>
					<div class="invalid-feedback d-block" data-field="bsb"></div>
				</div>
			</div>
		</div>
		<div class="mt-6" style="text-align: center;">
			<button type="submit" id="submit_btn" class="btn btn-primary me-3 waves-effect waves-light">Save</button>
			<button type="reset" class="btn btn-outline-secondary waves-effect">Reset</button>
		</div>
		<?php echo form_close();?>
	</div>
	<!-- /Account -->
</div>
<script>
$(function(){
	
	$(document).on('submit', '#bank_detail_form', function(e){
		
		e.preventDefault();
		appFormSubmit({
			form: '#bank_detail_form',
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