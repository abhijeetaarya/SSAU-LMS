<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/css/pages/page-profile.css");?>">
<div class="container-xxl flex-grow-1 container-p-y">
	<?php echo view('\Modules\Users\Views\\partial\profile_summary', $this->data)?>
	<div class="row fv-plugins-icon-container">
		<div class="col-md-12">
			<?php echo view('\Modules\Users\Views\\partial\user_profile_nev', $this->data)?>
			<div class="card mb-6">
				<h5 class="card-header">Change Password</h5>
				<div class="card-body pt-1">
					<?php echo form_open('user-profile/change-password','id="change_password_form"');?>
					<input type="hidden" name="user_id" value="<?php echo esc($arUserInfo['id']);?>" />
						<div class="row">
							<div class="mb-5 col-md-6 form-password-toggle form-control-validation fv-plugins-icon-container">
								<div class="input-group input-group-merge">
									<div class="form-floating form-floating-outline">
										<input class="form-control" type="password" name="current_password" placeholder="············">
										<label for="current_password">Current Password</label>
									</div>
									<span class="input-group-text cursor-pointer"><i class="icon-base ri ri-eye-off-line icon-20px"></i></span>
								</div>
								<div class="invalid-feedback d-block" data-field="current_password"></div>
							</div>
						</div>
						<div class="row g-5 mb-6">
							<div class="col-md-6 form-password-toggle form-control-validation fv-plugins-icon-container">
								<div class="input-group input-group-merge">
									<div class="form-floating form-floating-outline">
										<input class="form-control" type="password" name="new_password" placeholder="············">
										<label for="new_password">New Password</label>
									</div>
									<span class="input-group-text cursor-pointer"><i class="icon-base ri ri-eye-off-line icon-20px"></i></span>
								</div>
								<div class="invalid-feedback d-block" data-field="new_password"></div>
							</div>
							<div class="col-md-6 form-password-toggle form-control-validation fv-plugins-icon-container">
								<div class="input-group input-group-merge">
									<div class="form-floating form-floating-outline">
										<input class="form-control" type="password" name="confirm_password" placeholder="············">
										<label for="confirm_password">Confirm New Password</label>
									</div>
									<span class="input-group-text cursor-pointer"><i class="icon-base ri ri-eye-off-line icon-20px"></i></span>
								</div>
								<div class="invalid-feedback d-block" data-field="confirm_password"></div>
							</div>
						</div>
						<div class="mt-6" style="text-align:center;">
							<button type="submit" id="btnChangePassword" class="btn btn-primary me-3 waves-effect waves-light">Save changes</button>
							<button type="reset" class="btn btn-outline-secondary waves-effect">Reset</button>
						</div>
					<?php echo form_close();?>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
$('#change_password_form').on('submit', function(e){
  
	e.preventDefault();

	const $form = $(this);
	const $btn = $('#btnChangePassword');

	// reset
	$form.find('.is-invalid').removeClass('is-invalid');
	$form.find('.invalid-feedback[data-field]').text('');
	
	$.ajax({
		url: $form.attr('action'),
		type: 'POST',
		data: $form.serialize(),
		beforeSend: function(){
			$btn.prop('disabled', true).text('Updating...');
		},
		dataType : 'json',
		success: function(res){
			if(res.status === 'success'){
				$.alert(res.message || 'Password updated');
				$form[0].reset();
			} else {
				$.alert(res.message || 'Failed');
			}
		},
		error: function(xhr){
			if(xhr.status === 422){
				const res = xhr.responseJSON || {};
				const errors = res.errors || {};
				Object.keys(errors).forEach(field => {
					const $input = $form.find('[name="'+field+'"]');
					$input.addClass('is-invalid');
					$form.find('.invalid-feedback[data-field="'+field+'"]').text(errors[field]);
				});
			} else {
				$.alert('Something went wrong');
			}
		},
		complete: function(){
			$btn.prop('disabled', false).text('Update Password');
		}
	});
});
</script>

<?php echo $this->endSection();?>