<div class="mb-3 agreebackwrap1" id="customer_basic_info">
	<div class="row">
		<div class="col-12">
			<div class="card-box-1 pb-0">
				<div class="row mb-2">
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
						<label class="control-label bold">Quotation No.</label>
							<div class="controls">
								<input type="text" name="quotation_no" value="13975/01" class="form-control" placeholder="Quotation No." disabled="">
								<span class="text-danger" id="error_quotation_no"></span>
							</div>
						</div> 
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
						<label class="control-label bold">Agreement No.</label>
							<div class="controls">
								<input type="text" name="agreement_no" value="13975/01" class="form-control" placeholder="Agreement No." disabled="">
								<span class="text-danger" id="error_agreement_no"></span>
							</div>
						</div> 
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
							<label for="sale_date" class="control-label bold">Sale date</label>
							<input type="text" name="sale_date" class="form-control flatdatepicker flatpickr-input" placeholder="dd-MM-YYYY" value="05-Dec-2022" readonly="readonly">
							<span class="text-danger" id="error_sale_date"></span>
						</div>
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
							<label class="control-label bold">Salesrep</label>
							<select name="sales_rep_id" class="form-control" required="">
								<option value="">---Select One---</option>
								<option value="593">Agent</option>
								<option value="594">Sam</option>
							</select>
							<span class="text-danger" id="error_sales_rep_id"></span>
						</div> 
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
							<label for="welcome_call_date" class="control-label bold">Welcome call date</label>
							<input type="text" name="welcome_call_date" class="form-control flatdatepicker flatpickr-input" placeholder="dd-MM-YYYY" value="13-Dec-2022" readonly="readonly">
							<span class="text-danger" id="error_welcome_call_date"></span>
						</div>
					</div>
				</div>
				<div class="row mb-2">
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
							<label class="control-label bold">Overall status</label>
							<select name="case_status" class="form-control" required="">
								<option value="">---Select One---</option>
								<option value="21">Awaiting EIC</option><option value="1">New</option><option value="13">In Progress</option><option value="4">Ready To Be Installed</option><option value="16">Install Booked</option><option value="5" selected="">Installed</option><option value="9">Closed</option><option value="2">Hold</option><option value="3">Cancelled</option>							</select>
							<span class="text-danger" id="error_case_status"></span>
						</div> 
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
							<label class="control-label bold">Department</label>
							<select name="dept_id" class="form-control" required="">
								<option value="">---Select One---</option>
								<option value="5">Filed</option><option value="2">Account</option><option value="1" selected="">Admin</option><option value="3">Installer</option>							</select>
							<span class="text-danger" id="error_dept_id"></span>
						</div> 
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
						<label class="control-label bold">Department status</label>
							<div class="controls">
								<input type="text" value="commissioning documents pending" class="form-control" placeholder="Department status" disabled="">
							</div>
						</div> 
					</div>
					
					
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
						<label class="control-label bold">Installer</label>
							<div class="controls">
								<input type="text" name="installer" value="Colm Dillon" class="form-control" placeholder="Installer" disabled="">
								<span class="text-danger" id="error_installer"></span>
							</div>
						</div> 
					</div>
					<div class="col-md-4 col-lg-2">
						<div class="form-group">
						<label class="control-label bold">Install date</label>
							<div class="controls">
								<input type="text" value="06-Oct-2023" class="form-control" placeholder="Install date" disabled="">
							</div>
						</div> 
					</div>
				</div>
				<div id="hold_cancel_remarks"></div>
			</div>
		</div>
	</div>
</div>