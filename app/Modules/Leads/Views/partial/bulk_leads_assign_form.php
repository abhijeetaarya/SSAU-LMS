<?php echo form_open('leads/bulk_leads_assign_save', 'id="offcanvas_form"');?>
<?= csrf_field() ?>
<?php foreach ($lead_ids as $id): ?>
	<input type="hidden" name="lead_ids[]" value="<?= (int) $id ?>">
<?php endforeach; ?>
<div class="mb-3">
	<label class="form-label">Selected Leads</label>
	<input type="text" class="form-control" value="<?= (int) $count ?> lead(s)" readonly>
</div>

<div class="mb-3">
	<label class="form-label">Sales Rep</label>
	<select name="sales_rep_id" class="form-select" required>
		<option value="">Select Sales Rep</option>
		<?php foreach ($arSalesreps as $opt): ?>
			<option value="<?= (int) $opt['id'] ?>"><?php echo esc(trim(($opt['name'] ?? '')));?></option>
		<?php endforeach; ?>
	</select>
</div>
<?php echo form_close();?>
