<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.pill { border-radius: 999px; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
</style>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-fluid py-3">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h4 class="mb-1">User Permissions</h4>
			<div class="text-muted">
				Manage per-user access control. Click <b>Manage</b> to assign a group, grant direct permissions, or deny specific access for any user.
			</div>
		</div>
		<div class="d-flex gap-2">
			<a href="<?= site_url('acl/groups') ?>" class="btn btn-sm btn-outline-primary">
				<i class="fas fa-layer-group me-1"></i>Groups
			</a>
			<a href="<?= site_url(\App\Services\AppSwitcherService::current() === 'heatpump' ? 'hp/master' : 'master') ?>" class="btn btn-sm btn-outline-danger">
				<i class="fas fa-arrow-left me-1"></i>Back
			</a>
		</div>
	</div>

	<!-- How It Works -->
	<div class="row g-3 mb-3">
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px"><i class="fas fa-users text-primary me-1"></i>Group Permissions</div>
					<div style="font-size:13px">Base permissions inherited from the user's assigned group. These are the defaults.</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px"><i class="fas fa-user-plus text-success me-1"></i>Direct Allow</div>
					<div style="font-size:13px">Grant extra permissions beyond what the group provides. These are user-specific overrides.</div>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card border h-100">
				<div class="card-body py-2 px-3">
					<div class="text-muted mb-1" style="font-size:12px"><i class="fas fa-user-slash text-danger me-1"></i>Deny</div>
					<div style="font-size:13px">Block specific permissions even if the group or direct allow grants them. Deny always wins.</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Users Table -->
	<div class="card border">
		<div class="table-responsive">
			<table class="table table-sm table-striped table-hover mb-0" id="usersTable">
				<thead class="table-light">
					<tr>
						<th style="width:60px">ID</th>
						<th>Alias Name</th>
						<th>First Name</th>
						<th>Last Name</th>
						<th style="width:120px" class="text-center">Action</th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>

<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script>
$('#usersTable').DataTable({
	processing: true,
	serverSide: true,
	ajax: '<?= site_url("acl/users/datatable") ?>',
	pageLength: 25,
	order: [[0,'desc']],
	language: {
		emptyTable: 'No users found.',
		zeroRecords: 'No matching users.',
		processing: '<i class="fas fa-spinner fa-spin me-1"></i> Loading...'
	}
});
</script>

<?= $this->endSection() ?>
