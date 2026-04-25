<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row gy-6">
		<div class="col-lg-12">
			<div class="card mb-3">
				<div class="card-header">
					<div class="d-flex justify-content-between align-items-center flex-wrap">
						<h5 class="m-0 me-2"><?= esc($title ?? 'Task Master') ?></h5>
						<div class="nav-align-top">
							<div class="btn-group" role="group">
								<button data-action="Add" data-id="" class="task_action btn btn-xs btn-outline-primary waves-effect" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="tooltip-secondary" data-bs-original-title="Add new task">
									+ Add task
								</button>
								<a href="<?php echo base_url('tasks/task-rules');?>" class="btn btn-xs btn-outline-primary waves-effect" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="tooltip-secondary" data-bs-original-title="Task rules">
									Task rules
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php if (session()->getFlashdata('success')): ?>
				<div class="alert alert-success alert-dismissible fade show">
					<?= esc(session()->getFlashdata('success')) ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
			<?php endif; ?>

			<?php if (session()->getFlashdata('error')): ?>
				<div class="alert alert-danger alert-dismissible fade show">
					<?= esc(session()->getFlashdata('error')) ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
			<?php endif; ?>

			<?php if (empty($tasks)): ?>
				<div class="alert alert-info">No tasks found.</div>
				<?= $this->endSection(); return; ?>
			<?php endif; ?>
			<div class="card">
				<div class="card-body p-0">
					<table class="table table-sm table-hover mb-0 align-middle">
						<thead class="table-light">
							<tr>
								<th>#</th>
								<th>Task</th>
								<th>Description</th>
								<th>Default for All Leads</th>
								<th>Active</th>
								<th width="18%">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php $i = 1; foreach ($tasks as $t): ?>
								<tr>
									<td><?= $i++ ?></td>
									<td><?= esc($t['task_name']) ?></td>
									<td><small class="text-muted"><?= esc($t['task_desc']) ?></small></td>
									<td>
										<?php if ($t['is_default_all_leads']): ?>
											<span class="badge bg-info">Yes</span>
										<?php else: ?>
											<span class="badge bg-secondary">No</span>
										<?php endif; ?>
									</td>
									<td>
										<form action="<?= base_url('tasks/delete/'.$t['id'].'/'.$t['is_active']) ?>"
											  method="post"
											  class="d-inline"
											  onsubmit="return confirm('Are you sure you want to change status?');">
												<?= csrf_field() ?>
												<button type="submit"
														class="btn">
													<?php if ($t['is_active']): ?>
													<span class="badge bg-success">Yes</span>
													<?php else: ?>
														<span class="badge bg-secondary">No</span>
													<?php endif; ?>
												</button>
										</form>
									</td>
									<td>
										<?php if ($t['is_active']): ?>
										<button data-action="Edit" data-id="<?php echo $t['id'];?>" class="task_action btn btn-sm btn-outline-primary">
											Edit
										</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="false" tabindex="-1"
     id="offcanvasScroll" style="width:75%">
	<div class="offcanvas-header" style="background-color: lightgray;">
		<h5 id="offcanvasScrollLabel" class="offcanvas-title">TITLE WILL COME HERE</h5>
		<button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
	</div>
	<div class="offcanvas-body my-auto mx-0 flex-grow-0">
		<div id="offcanvas_body"></div>
		<div class="card-body" style="text-align: center;">
			<button type="submit" class="btn btn-primary me-3 waves-effect waves-light" id="offcanvas_submit">Submit</button>
			<button type="reset" class="btn btn-outline-secondary waves-effect" data-bs-dismiss="offcanvas">Cancel</button>
        </div>
	</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('public/assets/js/AppOffcanvas.js'); ?>"></script>
<script>
$(function () {
	
	$(document).on('click', '.task_action', function( e ){
		
		e.preventDefault();
		
		$action = $(this).attr('data-action');
		$id 	= $(this).attr('data-id');
		
		AppOffcanvas.open({
			title		: $action+' task',
			url			: "<?= site_url('tasks/task_form') ?>",
			method		: 'POST',
			postData 	: {
				'action' 	: $action,
				'id'		: $id
			},
			size	: '75%',
			onSuccess: function( resp ){
				// success
				if (resp && (resp.error === 'No' || resp.ok === true)) {
				  location.reload();
				  return;
				}
			}
		});
	});
	
});
</script>
<?php echo $this->endSection(); ?>
