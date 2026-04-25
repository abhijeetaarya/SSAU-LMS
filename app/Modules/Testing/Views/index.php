<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-select-bs5/select.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-fixedcolumns-bs5/fixedcolumns.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-fixedheader-bs5/fixedheader.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row gy-6">
		<div class="col-lg-12">
			<div class="card mb-3">
				<div class="card-header">
					<div class="d-flex justify-content-between align-items-center flex-wrap">
						<h5 class="m-0 me-2"><?php echo esc($title);?></h5>
						<div class="nav-align-top">
							<div class="btn-group" role="group">
								<button type="button" class="action_btn btn btn-xs btn-outline-primary waves-effect" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="tooltip-secondary" data-bs-original-title="Add a new vendor" data-action="Add" data-id="">
									<i class="icon-base ri ri-user-add-fill"></i>
								</button>
								<!--
								<button type="button" class="btn btn-outline-primary waves-effect" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="tooltip-secondary" data-bs-original-title="Filter">
									<i class="icon-base ri ri-filter-2-fill"></i>
								</button>-->
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="card">
				<div class="card-body">
					<div class="table-responsive text-nowrap">
						<table id="vendors_list_table" class="table table-xs table-striped table-bordered js-dt-ajax"
								data-url="<?= site_url('vendors/list'); ?>"
								data-columns-var="leadsColumns">
							<thead>
								<tr>
									<th>SNo.</th>
									<th>Action</th>
									<th>Vendor</th>
									<th>City</th>
									<th>Lead type</th>
									<th>API access</th>
									<th>Allowed to export</th>
								</tr>
							</thead>
						</table>
					</div>
				</div>
			</div>
		</div>
    </div>
</div>
<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
	
	$(document).on('click', '.action_btn', function( e ){
		
		e.preventDefault();
		
		var $action 	= $(this).attr('data-action');
		var $id 		= $(this).attr('data-id');
		
		var form_box = $.confirm({
			title				: $action+' vendor',
			containerFluid 		: true,
			backgroundDismissAnimation: 'glow',
			content	: function () {
				var self = this;
				return $.ajax({
					url: "<?php echo base_url('vendors/load_form');?>",
					method: 'POST',
					data: {
						'action' 	: $action , 
						'id'		: $id,
					}
				}).done(function (response) {
					
					var content = '<form action="<?php echo base_url("vendors/form_post");?>" id="vendor_form">';
					content+='<input type="hidden" name="action" value="'+$action+'">';
					content+='<input type="hidden" name="id" value="'+$id+'">';
					content+=response;
					content+='</form>';
					self.setContent(content);
				
				});
			},
			columnClass: 'large',
			buttons: {
				formSubmit: {
					text	: 'Submit',
					btnClass: 'btn-blue',
					action	: function () {
						
						$form = $('#vendor_form');
						
						appFormSubmit({
							form: '#vendor_form',
							//button: '#btnSaveVendor',
							onSuccess: function(resp, $form) {
								$.alert({
									title: 'Success',
									content: resp.message || 'Vendor saved successfully.',
									type: 'green',
									buttons: {
										ok: function() {
											 $('#vendors_list_table').DataTable().ajax.reload(null, false);
										}
									}
								});
							}
						});
						
						return false;
					}
				},
				cancel: function () {
					//close
				},
			},
			onContentReady: function () {
				// bind to events
				var jc = this;
				this.$content.find('form').on('submit', function (e) {
					// if the user submits the form by pressing enter in the field.
					e.preventDefault();
					jc.$$formSubmit.trigger('click'); // reference the button and click it
				});
			}
		});
		
	});
	
	$(document).on('click', '.change_status', function( e ){
			
		e.preventDefault();
		
		var $id 		= $(this).closest('.demo-inline-spacing').attr('data-id');
		var $status 	= $(this).closest('.demo-inline-spacing').attr('data-status');
		
		$.confirm({
			icon: 'fa fa-trash',
			theme: 'modern',
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Are you sure you want to change status of this?',
			content: '',
			buttons: {
				formSubmit: {
					text: 'Yes',
					btnClass: 'btn-blue',
					action: function () {
						
						appAjax({
							url: "<?php echo site_url('vendors/change_status');?>",
							data: {
								'id'		: $id,
								'status'	: $status
							},
							onSuccess: function (resp) {
								
								if (resp.error === 'No') {
									show_success_alert('Success', resp.message || 'Status updated!');
									$('#vendors_list_table').DataTable().ajax.reload(null, false);
								} else {
									// business error (validation etc.)
									showAjaxError('Error', resp.message || 'Unable to update status.');
								}
							}
						});
					}
				},
				cancel: function () {
					//close
				},
			}
		});	
	});
		
	$(document).on('click', '[name="allowed_to_export"]', function(){
		
		$('#export_days_limit_div').hide();
		if($(this).val() == "Yes"){
			$('#export_days_limit_div').show();
		}
	});
	
	AppDataTable.init('#vendors_list_table', {
        ajax: {
            url: $('#vendors_list_table').data('url'),
        },
        order: [[1, 'desc']]
    });
	
});
</script>
<?php echo $this->endSection();?>
