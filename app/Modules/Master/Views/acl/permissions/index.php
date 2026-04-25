<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
.acl-code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-size: 13px; }
.perm-card { border: 1px solid #eee; border-radius: 10px; padding: 10px 12px; transition: border-color .15s, box-shadow .15s; }
.perm-card:hover { border-color: #c5cad0; box-shadow: 0 1px 4px rgba(0,0,0,.04); }
.perm-muted { font-size: 12px; color: #6c757d; }
.pill { border-radius: 999px; }
.stat-pill { font-size: 12px; padding: 3px 10px; }
.toolbar-card { border: 1px solid #e9ecef; border-radius: 12px; }
.module-tab { border-radius: 8px !important; font-size: 13px; padding: 6px 14px; }
.module-tab.active { font-weight: 600; }
.jconfirm .form-label { font-weight: 500; margin-bottom: 4px; }
.jconfirm .form-text { font-size: 12px; }
</style>

<div class="container-fluid py-3">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">Permissions</h4>
            <div class="text-muted">
                Define granular access controls using <span class="acl-code">module.action</span> naming convention.
                Permissions are assigned to groups via the Matrix, or directly to users.
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-sm btn-outline-primary" id="addPermBtn" type="button">
                <i class="fas fa-plus me-1"></i>Add Permission
            </button>
            <a href="<?= base_url(\App\Services\AppSwitcherService::current() === 'heatpump' ? 'hp/master' : 'master') ?>" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6">
            <div class="card border h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted" style="font-size:12px">Total Permissions</div>
                    <h5 class="mb-0 mt-1"><?= count($permissions) ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted" style="font-size:12px">Modules</div>
                    <h5 class="mb-0 mt-1"><?= count($buckets) ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted" style="font-size:12px">With Description</div>
                    <h5 class="mb-0 mt-1"><?= count(array_filter($permissions, fn($m) => !empty($m['description']))) ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted" style="font-size:12px">Without Description</div>
                    <h5 class="mb-0 mt-1 <?= count(array_filter($permissions, fn($m) => empty($m['description']))) > 0 ? 'text-warning' : 'text-success' ?>">
                        <?= count(array_filter($permissions, fn($m) => empty($m['description']))) ?>
                    </h5>
                </div>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="card toolbar-card mb-3">
        <div class="card-body d-flex gap-2 flex-wrap align-items-center py-2">
            <div class="position-relative flex-grow-1" style="max-width: 380px;">
                <i class="fas fa-search position-absolute" style="left:10px; top:50%; transform:translateY(-50%); color:#adb5bd;"></i>
                <input class="form-control form-control-sm" id="permSearch"
                       placeholder="Search by name or description (e.g. leads.view)"
                       style="padding-left:32px;">
            </div>
            <div class="vr d-none d-md-block"></div>
            <span class="badge bg-dark pill" id="visibleCount"><?= count($permissions) ?> shown</span>
        </div>
    </div>

    <!-- Module Tabs -->
    <ul class="nav nav-pills gap-1 mb-3 flex-wrap" id="moduleTabs">
        <li class="nav-item">
            <button class="nav-link module-tab active" data-module="__all" type="button">
                All <span class="badge bg-secondary pill ms-1"><?= count($permissions) ?></span>
            </button>
        </li>
        <?php foreach ($buckets as $module => $items): ?>
        <li class="nav-item">
            <button class="nav-link module-tab" data-module="<?= esc($module) ?>" type="button">
                <?= esc(ucfirst($module)) ?> <span class="badge bg-secondary pill ms-1"><?= count($items) ?></span>
            </button>
        </li>
        <?php endforeach; ?>
    </ul>

    <!-- Permission Cards by Module -->
    <?php foreach ($buckets as $module => $items): ?>
    <div class="card mb-3 perm-module" data-module="<?= esc($module) ?>">
        <div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center">
            <div>
                <b class="text-capitalize"><?= esc($module) ?></b>
                <span class="badge bg-secondary pill ms-1"><?= count($items) ?></span>
                <span class="text-muted ms-2" style="font-size:13px">&mdash; <?= esc($module) ?>.* permissions</span>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-2">
                <?php foreach ($items as $name => $meta): ?>
                <div class="col-md-6 perm-row" data-module="<?= esc($module) ?>"
                     data-text="<?= esc(strtolower($name . ' ' . ($meta['description'] ?? ''))) ?>">
                    <div class="perm-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1 me-2">
                                <div class="acl-code">
                                    <b class="js-perm-name"><?= esc($name) ?></b>
                                </div>
                                <div class="perm-muted js-perm-desc" data-name="<?= esc($name) ?>">
                                    <?= esc($meta['description'] ?? '') ?>
                                    <?php if (empty($meta['description'])): ?>
                                    <span class="text-warning fst-italic">No description</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <button type="button" class="btn btn-sm btn-icon btn-outline-secondary js-edit-perm-btn"
                                        data-name="<?= esc($name) ?>"
                                        data-desc="<?= esc($meta['description'] ?? '') ?>"
                                        title="Edit description">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger js-delete-perm-btn"
                                        data-name="<?= esc($name) ?>"
                                        title="Delete permission">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($buckets)): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            No permissions yet. Click <b>Add Permission</b> to create one, or use <b>Sync Permissions</b> from the Groups page.
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
$(function () {
    // --- Flash messages ---
    <?php if (session('success')): ?>
    show_success_alert(<?= json_encode(session('success')) ?>);
    <?php endif; ?>
    <?php if (session('error')): ?>
    show_error_alert(<?= json_encode(session('error')) ?>);
    <?php endif; ?>
    <?php $errors = session('errors') ?? []; ?>
    <?php if (!empty($errors)): ?>
    show_error_alert(<?= json_encode(implode('<br>', $errors)) ?>);
    <?php endif; ?>

    // --- Add Permission (jQuery Confirm) ---
    $('#addPermBtn').on('click', function () {
        $.confirm({
            title: 'Add Permission',
            type: 'blue',
            columnClass: 'medium',
            content: '' +
                '<form id="jcAddPermForm">' +
                '<div class="mb-3">' +
                '  <label class="form-label">Permission Name</label>' +
                '  <input class="form-control jc-name" placeholder="e.g. leads.view" required>' +
                '  <div class="form-text">Use <code>module.action</code> format. Only lowercase letters, numbers, dots, underscores.</div>' +
                '</div>' +
                '<div>' +
                '  <label class="form-label">Description <span class="text-muted">(optional)</span></label>' +
                '  <input class="form-control jc-desc" placeholder="What this permission controls">' +
                '</div>' +
                '</form>',
            buttons: {
                create: {
                    text: '<i class="fas fa-plus me-1"></i>Create',
                    btnClass: 'btn-primary',
                    action: function () {
                        var nameVal = this.$content.find('.jc-name').val().trim();
                        var descVal = this.$content.find('.jc-desc').val().trim();

                        if (!nameVal) {
                            show_error_alert('Permission name is required.');
                            return false;
                        }
                        if (!/^[a-z0-9]+(\.[a-z0-9_]+)+$/i.test(nameVal)) {
                            show_error_alert('Use format module.action (e.g. leads.view). Only lowercase letters, numbers, dots, underscores.');
                            return false;
                        }

                        var $f = $('<form method="post" action="<?= site_url("acl/permissions/create") ?>"></form>');
                        $f.append('<?= csrf_field() ?>');
                        $f.append($('<input type="hidden" name="name">').val(nameVal));
                        $f.append($('<input type="hidden" name="description">').val(descVal));
                        $f.appendTo('body').submit();
                    }
                },
                cancel: { text: 'Cancel' }
            },
            onContentReady: function () {
                this.$content.find('.jc-name').focus();
            }
        });
    });

    // --- Edit Permission (jQuery Confirm) ---
    $(document).on('click', '.js-edit-perm-btn', function () {
        var permName = $(this).data('name');
        var permDesc = $(this).data('desc') || '';

        $.confirm({
            title: 'Edit Permission',
            type: 'blue',
            columnClass: 'medium',
            content: '' +
                '<form id="jcEditPermForm">' +
                '<div class="mb-3">' +
                '  <label class="form-label">Permission</label>' +
                '  <div class="acl-code border rounded px-2 py-1 bg-light"><b>' + $('<span>').text(permName).html() + '</b></div>' +
                '</div>' +
                '<div>' +
                '  <label class="form-label">Description</label>' +
                '  <input class="form-control jc-edit-desc" value="' + $('<span>').text(permDesc).html() + '" placeholder="What this permission controls">' +
                '</div>' +
                '</form>',
            buttons: {
                save: {
                    text: '<i class="fas fa-save me-1"></i>Save',
                    btnClass: 'btn-primary',
                    action: function () {
                        var self = this;
                        var descVal = self.$content.find('.jc-edit-desc').val().trim();

                        $.ajax({
                            url: '<?= site_url("acl/permissions/update") ?>',
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                name: permName,
                                description: descVal,
                                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                            },
                            success: function (res) {
                                if (res.status === 'ok') {
                                    // Update the card in the DOM
                                    var $desc = $('.js-perm-desc[data-name="' + permName + '"]');
                                    if (descVal) {
                                        $desc.html($('<span>').text(descVal).html());
                                    } else {
                                        $desc.html('<span class="text-warning fst-italic">No description</span>');
                                    }
                                    // Update the edit button's data-desc
                                    $('.js-edit-perm-btn[data-name="' + permName + '"]').data('desc', descVal);
                                    show_success_alert(res.message || 'Updated');
                                } else {
                                    var err = res.errors && (res.errors.description || res.errors.name);
                                    show_error_alert(err || 'Update failed');
                                }
                            },
                            error: function (xhr) {
                                var msg = 'Failed to update.';
                                if (xhr.responseJSON && xhr.responseJSON.errors) {
                                    msg = xhr.responseJSON.errors.description || xhr.responseJSON.errors.name || msg;
                                }
                                show_error_alert(msg);
                            }
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            },
            onContentReady: function () {
                this.$content.find('.jc-edit-desc').focus().select();
            }
        });
    });

    // --- Delete Permission (jQuery Confirm) ---
    $(document).on('click', '.js-delete-perm-btn', function () {
        var permName = $(this).data('name');

        $.confirm({
            title: 'Delete Permission',
            content: 'Are you sure you want to delete <b class="acl-code">' + $('<span>').text(permName).html() + '</b>?<br>' +
                     '<small class="text-muted">This will also remove it from all group matrices.</small>',
            type: 'red',
            typeAnimated: true,
            buttons: {
                confirm: {
                    text: '<i class="fas fa-trash me-1"></i>Yes, Delete',
                    btnClass: 'btn-danger',
                    action: function () {
                        var $f = $('<form method="post" action="<?= site_url("acl/permissions/delete") ?>"></form>');
                        $f.append('<?= csrf_field() ?>');
                        $f.append($('<input type="hidden" name="name">').val(permName));
                        $f.appendTo('body').submit();
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    // --- Search ---
    var activeModule = '__all';

    function applyFilters() {
        var q = ($('#permSearch').val() || '').toLowerCase();
        var count = 0;

        $('.perm-module').each(function () {
            var mod = $(this).data('module');
            var showModule = (activeModule === '__all' || activeModule === mod);
            var visibleInModule = 0;

            $(this).find('.perm-row').each(function () {
                var t = ($(this).data('text') || '');
                var match = showModule && (q === '' || t.indexOf(q) !== -1);
                $(this).toggle(match);
                if (match) visibleInModule++;
            });

            $(this).toggle(showModule && visibleInModule > 0);
            count += visibleInModule;
        });

        $('#visibleCount').text(count + ' shown');
    }

    $('#permSearch').on('input', function () { applyFilters(); });

    // --- Module Tab switch ---
    $('#moduleTabs').on('click', '.nav-link', function () {
        $('#moduleTabs .nav-link').removeClass('active');
        $(this).addClass('active');
        activeModule = $(this).data('module');
        applyFilters();
    });
});
</script>

<?= $this->endSection(); ?>
