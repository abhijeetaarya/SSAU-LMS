<?= $this->extend('Modules\Master\Views\acl\layout') ?>
<?= $this->section('content') ?>

<div class="card">
  <div class="card-body">
    <h4 class="mb-1">ACL Admin</h4>
    <div class="text-muted">Manage groups, permissions, matrix, users overrides, deny rules and audit logs.</div>
    <div class="mt-3 d-flex gap-2 flex-wrap">
      <a class="btn btn-primary" href="<?= site_url('acl/permissions') ?>">Permissions</a>
      <a class="btn btn-outline-primary" href="<?= site_url('acl/groups') ?>">Groups</a>
      <a class="btn btn-outline-primary" href="<?= site_url('acl/users') ?>">Users</a>
      <a class="btn btn-outline-secondary" href="<?= site_url('acl/audit') ?>">Audit</a>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
