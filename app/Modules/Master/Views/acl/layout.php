<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">

  <style>
    .acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; }
    .sticky-actions { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #eee; padding: 12px; z-index: 10; }
    .perm-card { border: 1px solid #eee; border-radius: 12px; padding: 10px; }
    .perm-card:hover { border-color: #ddd; }
    .perm-muted { font-size: 12px; color: #6c757d; }
    .pill { border-radius: 999px; }
  </style>

  <title><?= esc($title ?? 'ACL') ?></title>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="<?= site_url('acl') ?>">ACL</a>
    <div class="navbar-nav">
      <a class="nav-link" href="<?= site_url('acl/permissions') ?>">Permissions</a>
      <a class="nav-link" href="<?= site_url('acl/groups') ?>">Groups</a>
      <a class="nav-link" href="<?= site_url('acl/users') ?>">Users</a>
      <a class="nav-link" href="<?= site_url('acl/audit') ?>">Audit</a>
    </div>
  </div>
</nav>

<div class="container py-4">

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<link rel="stylesheet" href="<?= base_url('public/assets/jquery-confirm/jquery-confirm.css') ?>">
	<script src="<?= base_url('public/assets/jquery-confirm/jquery-confirm.js') ?>"></script>
	<script src="<?= base_url('public/assets/jquery-confirm/app-confirm.js') ?>"></script>
	<script>
	$(function () {
		<?php if (session()->getFlashdata('success')): ?>
		show_success_alert(<?= json_encode(session('success')) ?>);
		<?php endif; ?>
		<?php if (session()->getFlashdata('error')): ?>
		show_error_alert(<?= json_encode(session('error')) ?>);
		<?php endif; ?>
	});
	</script>
  <?= $this->renderSection('content') ?>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
window.aclToast = function(msg, ok=true){
  const div = document.createElement('div');
  div.className = 'toast align-items-center text-bg-' + (ok ? 'success' : 'danger') + ' border-0 position-fixed top-0 end-0 m-3';
  div.role = 'alert';
  div.innerHTML = '<div class="d-flex"><div class="toast-body">'+msg+'</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  document.body.appendChild(div);
  const t = new bootstrap.Toast(div, {delay: 2000});
  t.show();
  div.addEventListener('hidden.bs.toast', ()=> div.remove());
};
</script>

</body>
</html>
