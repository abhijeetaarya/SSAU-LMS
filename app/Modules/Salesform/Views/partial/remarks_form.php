<div class="row">
	<div class="col-md-12 col-lg-12">
		<?php echo form_open('salesform-api/remarks_form_post','id="offcanvas_form"'); ?>
		<?= csrf_field() ?>
		<input type="hidden" name="module" value="leads">
		<input type="hidden" name="lead_id" value="<?= (int)$lead_id ?>">
		<input type="hidden" name="remarks_type" value="<?= (string)$remarks_type; ?>">
		<div class="card mb-3">
			<div class="card-body">
				<div class="row mb-3">
					<div class="col-12 mb-3">			
						<textarea name="remarks" class="form-control" rows="10" placeholder="Write your remarks..."></textarea>
						<div class="invalid-feedback" data-field="remarks"></div>
					</div>
				</div>
			</div>
		</div>
		<?php echo form_close(); ?>
	</div>
</div>