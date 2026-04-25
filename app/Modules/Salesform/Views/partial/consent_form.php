<?php echo form_open('salesform-api/consent_form_post','id="offcanvas_form"'); ?>
<?= csrf_field() ?>
<input type="hidden" name="module" value="leads">
<input type="hidden" name="lead_id" value="<?= (int)$lead_id ?>">

<div class="mb-3">
	<label class="form-label fw-semibold">Consent Type <span class="text-danger">*</span></label>
	<select name="consent_form_id" class="form-select" required>
		<option value="">Select consent form</option>
		<?php foreach ($arConsentForms ?? [] as $f): ?>
		<option value="<?= (int)$f['id'] ?>"><?= esc($f['title']) ?></option>
		<?php endforeach; ?>
	</select>
	<div class="invalid-feedback d-block" data-field="consent_form_id"></div>
</div>

<div class="mb-3">
	<label class="form-label fw-semibold">Send Via <span class="text-danger">*</span></label>
	<div class="d-flex gap-3">
		<label class="d-flex align-items-center gap-2 cursor-pointer">
			<input type="radio" name="send_over" value="email" class="form-check-input" checked>
			<span style="font-size:.84rem"><i class="fas fa-envelope me-1 text-primary"></i>Email</span>
		</label>
		<label class="d-flex align-items-center gap-2 cursor-pointer">
			<input type="radio" name="send_over" value="sms" class="form-check-input">
			<span style="font-size:.84rem"><i class="fas fa-sms me-1 text-success"></i>SMS</span>
		</label>
		<label class="d-flex align-items-center gap-2 cursor-pointer">
			<input type="radio" name="send_over" value="both" class="form-check-input">
			<span style="font-size:.84rem"><i class="fas fa-paper-plane me-1 text-info"></i>Both</span>
		</label>
	</div>
	<div class="invalid-feedback d-block" data-field="send_over"></div>
</div>

<?php echo form_close(); ?>
