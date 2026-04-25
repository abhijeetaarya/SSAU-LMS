<div class="row mb-3">
	<div class="col-md-12 col-lg-12">
		<?php echo form_open_multipart('upload-documents/upload_files','id="offcanvas_form"');?>
		<input type="hidden" name='lead_id' value="<?php echo $lead_id;?>" class="form-control">
		<div class="card">
			<div class="card-body">
				<div class="row mb-3">
					<div class="col-6">
						<?php $default = $defaultDocType ?? 0; ?>
						<label for="document_type">Document type</label>
						<select name="document_type" class="form-control" id="doc_type">
							<option value="">---Select---</option>
							<?php foreach($arDocType as $key => $doc_type):?>
							<option value="<?= $doc_type['id'] ?>" 
							 <?= ($default && $default == $doc_type['id']) ? 'selected' : '' ?>>
							<?= esc($doc_type['name']) ?>
							</option>
							<?php endforeach; ?>
						</select>
						<span class="text-danger" id="error_document_type"></span>
					</div>
					<div class="col-6">
						<label for="product">Select files</label>
						
						<input type="file" name='fileuploads[]' multiple="" class="form-control">
						<span class="text-danger" id="error_fileuploads"></span>
					</div>
				</div>
			</div>
			<?php echo form_open();?>
		</div>
	</div>
</div>