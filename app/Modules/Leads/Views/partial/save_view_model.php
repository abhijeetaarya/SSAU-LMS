<!-- Save view modal (basic) -->
<div class="modal fade" id="saveViewModal" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Save View</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				<div class="mb-2">
					<label class="form-label">View Name</label>
					<input type="text" id="viewName" class="form-control" placeholder="e.g. My Followups">
				</div>
				<div class="mb-2">
					<label class="form-label">Select Columns</label>
					<div id="columnsCheckboxes" class="row g-2"></div>
					<small class="text-muted">Note: Columns are saved as keys (safe whitelist).</small>
				</div>
				<div class="form-check mt-2">
					<input class="form-check-input" type="checkbox" id="isDefaultView" value="1">
					<label class="form-check-label">Make Default</label>
				</div>
				<hr>
				<div class="mb-2">
					<label class="form-label">Filters (JSON rules)</label>
					<textarea id="filterRules" class="form-control" rows="5"
						placeholder='Example:
						[
							{"field":"l.feedback","operator":"equal","value":"close"},
							{"field":"l.output","operator":"equal","value":1}
						]'>
					</textarea>
				</div>
			</div>
			<div class="modal-footer">
				<button class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
				<button class="btn btn-primary" id="btnSubmitSaveView">Save</button>
			</div>
		</div>
	</div>
</div>