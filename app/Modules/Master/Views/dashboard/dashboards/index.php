<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
$groupLookup = [];
foreach ($groups as $g) {
    $groupLookup[$g['id']] = $g['display_name'];
}
?>

<style>
.dashboard-hero {
    background: linear-gradient(135deg, rgba(105,108,255,.12), rgba(3,195,236,.08));
    border: 1px solid rgba(105,108,255,.14);
    border-radius: 1rem;
    padding: 1.25rem;
}
.dashboard-row-title { font-weight: 600; }
.dashboard-inline-actions .btn { white-space: nowrap; }
.sort-hint {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    font-size: .75rem;
    color: var(--bs-secondary-color, #667085);
}
.status-pill {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    border-radius: 999px;
    padding: .25rem .55rem;
    font-size: .75rem;
    font-weight: 600;
}
.status-pill.is-active {
    background: rgba(40, 199, 111, .14);
    color: #1f8f52;
}
.status-pill.is-inactive {
    background: rgba(168, 170, 174, .16);
    color: #6c757d;
}
.sortable-ghost { opacity: .35; background: #e8f0fe !important; }
.drag-handle { cursor: grab; }
.drag-handle:active { cursor: grabbing; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="mb-1"><i class="fa-solid fa-gauge-high me-2 text-primary"></i><?= esc($title) ?></h4>
            <p class="text-muted mb-0">Create dashboards, choose who gets them by default, and manage the widgets inside each one.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('master') ?>" class="btn btn-outline-secondary waves-effect">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Settings
            </a>
            <a href="<?= site_url('master/dashboards/create') ?>" class="btn btn-primary waves-effect">
                <i class="fa-solid fa-plus me-1"></i> Create Dashboard
            </a>
        </div>
    </div>

    <div class="dashboard-hero mb-3">
        <div class="row g-3 align-items-center">
            <div class="col-lg-8">
                <h6 class="mb-1">Recommended setup flow</h6>
                <p class="mb-0 text-muted">Name the dashboard, choose which teams should use it, add starter widgets, then publish it when it is ready.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <span class="sort-hint"><i class="fa-solid fa-grip-vertical"></i> Drag rows to change the dashboard order</span>
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-1"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div id="dashboardToastWrap" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;"></div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="40"></th>
                            <th>Dashboard</th>
                            <th width="150">Starter Widgets</th>
                            <th>Default For Teams</th>
                            <th width="140">Publishing</th>
                            <th width="320">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="dashboardTableBody">
                        <?php if (empty($dashboards)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="fa-solid fa-gauge-high fa-3x mb-3 d-block opacity-25"></i>
                                    <p class="mb-2 fw-medium">No dashboards yet.</p>
                                    <p class="mb-3">Create your first dashboard and then add a few template widgets to get started quickly.</p>
                                    <a href="<?= site_url('master/dashboards/create') ?>" class="btn btn-primary">
                                        <i class="fa-solid fa-plus me-1"></i> Create First Dashboard
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dashboards as $d): ?>
                                <tr data-id="<?= $d['id'] ?>">
                                    <td class="drag-handle text-center">
                                        <i class="fa-solid fa-grip-vertical text-muted"></i>
                                    </td>
                                    <td>
                                        <div class="dashboard-row-title"><?= esc($d['title']) ?></div>
                                        <?php if ($d['description']): ?>
                                            <div class="text-muted small mb-1"><?= esc($d['description']) ?></div>
                                        <?php endif; ?>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php if ($d['is_default']): ?>
                                                <span class="badge bg-primary">Default for new users</span>
                                            <?php endif; ?>
                                            <span class="badge bg-label-secondary">Position <?= (int) $d['sort_order'] + 1 ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="<?= site_url("master/dashboard-widgets?dashboard_id={$d['id']}") ?>" class="btn btn-sm btn-label-info">
                                            <i class="fa-solid fa-puzzle-piece me-1"></i> <?= (int) ($d['widget_count'] ?? 0) ?> widgets
                                        </a>
                                    </td>
                                    <td>
                                        <?php if (!empty($d['default_groups'])): ?>
                                            <?php foreach ($d['default_groups'] as $gid): ?>
                                                <span class="badge bg-label-info me-1 mb-1"><?= esc($groupLookup[$gid] ?? "Group #{$gid}") ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted small">No team default selected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button"
                                                class="btn btn-sm <?= $d['is_active'] ? 'btn-label-success' : 'btn-label-secondary' ?> toggle-status"
                                                data-id="<?= $d['id'] ?>"
                                                data-next-label="<?= $d['is_active'] ? 'Deactivate' : 'Publish' ?>"
                                                data-title="<?= esc($d['title']) ?>">
                                            <i class="fa-solid fa-<?= $d['is_active'] ? 'circle-check' : 'clock' ?> me-1"></i>
                                            <?= $d['is_active'] ? 'Published' : 'Draft' ?>
                                        </button>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2 dashboard-inline-actions">
                                            <a href="<?= site_url("master/dashboard-widgets?dashboard_id={$d['id']}") ?>" class="btn btn-sm btn-outline-info waves-effect">
                                                <i class="fa-solid fa-puzzle-piece me-1"></i> Manage Widgets
                                            </a>
                                            <a href="<?= site_url("master/dashboards/edit/{$d['id']}") ?>" class="btn btn-sm btn-outline-primary waves-effect">
                                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                                            </a>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary waves-effect clone-dash"
                                                    data-id="<?= $d['id'] ?>"
                                                    data-title="<?= esc($d['title']) ?>"
                                                    data-widget-count="<?= (int) ($d['widget_count'] ?? 0) ?>">
                                                <i class="fa-solid fa-copy me-1"></i> Duplicate
                                            </button>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger waves-effect delete-dash"
                                                    data-id="<?= $d['id'] ?>"
                                                    data-title="<?= esc($d['title']) ?>"
                                                    data-widget-count="<?= (int) ($d['widget_count'] ?? 0) ?>">
                                                <i class="fa-solid fa-trash-can me-1"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="dashboardActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dashboardActionTitle">Confirm action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="dashboardActionMessage"></p>
                <div class="alert alert-warning mb-0 d-none" id="dashboardActionWarning"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="dashboardActionConfirm">Continue</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/sortablejs/sortable.js') ?>"></script>
<script>
$(function(){
    const actionModalEl = document.getElementById('dashboardActionModal');
    const actionModal = bootstrap.Modal.getOrCreateInstance(actionModalEl);
    let pendingAction = null;

    function showToast(message, type){
        const tone = type || 'success';
        const icon = tone === 'danger' ? 'triangle-exclamation' : (tone === 'info' ? 'circle-info' : 'circle-check');
        const toastId = 'toast_' + Date.now();
        $('#dashboardToastWrap').append(`
            <div id="${toastId}" class="toast align-items-center text-bg-${tone} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body"><i class="fa-solid fa-${icon} me-2"></i>${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `);
        const toastEl = document.getElementById(toastId);
        const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2600 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', function(){ $(toastEl).remove(); });
    }

    function openConfirm(title, message, confirmLabel, confirmClass, warningHtml, onConfirm){
        pendingAction = onConfirm;
        $('#dashboardActionTitle').text(title);
        $('#dashboardActionMessage').html(message);
        $('#dashboardActionConfirm').text(confirmLabel || 'Continue').attr('class', 'btn ' + (confirmClass || 'btn-primary'));
        if(warningHtml){
            $('#dashboardActionWarning').removeClass('d-none').html(warningHtml);
        } else {
            $('#dashboardActionWarning').addClass('d-none').empty();
        }
        actionModal.show();
    }

    $('#dashboardActionConfirm').on('click', function(){
        if(typeof pendingAction === 'function'){
            pendingAction();
        }
        actionModal.hide();
    });

    function handleJsonFailure(res, fallback){
        if(res && res.message){
            showToast(res.message, 'danger');
        } else {
            showToast(fallback || 'Something went wrong.', 'danger');
        }
    }

    const SortableLib = window.Sortable || null;
    const tbody = document.getElementById('dashboardTableBody');
    if(SortableLib && tbody && tbody.querySelectorAll('tr[data-id]').length > 1){
        SortableLib.create(tbody, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            onEnd: function(){
                const orders = [];
                $(tbody).find('tr[data-id]').each(function(i){
                    orders.push({ id: $(this).data('id'), sort_order: i });
                });
                $.post('<?= site_url("master/dashboards/update-sort-orders") ?>', { orders: orders, [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    showToast('Dashboard order saved.');
                }, 'json').fail(function(){
                    showToast('Could not save the new order.', 'danger');
                });
            }
        });
    }

    $(document).on('click', '.toggle-status', function(){
        const id = $(this).data('id');
        const title = $(this).data('title');
        const nextLabel = $(this).data('next-label');
        openConfirm(
            nextLabel + ' Dashboard',
            `You are about to <strong>${nextLabel.toLowerCase()}</strong> <strong>${title}</strong>.`,
            nextLabel,
            nextLabel === 'Deactivate' ? 'btn-outline-secondary' : 'btn-primary',
            nextLabel === 'Deactivate'
                ? 'Draft dashboards stay available for setup, but users will not receive them by default.'
                : '',
            function(){
                $.post('<?= site_url("master/dashboards/toggle-status") ?>', { id: id, [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    if(res.error === 'No'){
                        showToast(res.message || 'Status updated.');
                        setTimeout(function(){ location.reload(); }, 500);
                    } else {
                        handleJsonFailure(res);
                    }
                }, 'json').fail(function(){
                    showToast('Could not update the dashboard status.', 'danger');
                });
            }
        );
    });

    $(document).on('click', '.clone-dash', function(){
        const id = $(this).data('id');
        const title = $(this).data('title');
        const widgetCount = Number($(this).data('widget-count') || 0);
        openConfirm(
            'Duplicate Dashboard',
            `This will create a draft copy of <strong>${title}</strong>.`,
            'Duplicate',
            'btn-primary',
            `The copy will include ${widgetCount} widget${widgetCount === 1 ? '' : 's'} and will be saved as a draft so you can review it safely.`,
            function(){
                $.post('<?= site_url("master/dashboards/clone/") ?>' + id, { [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    if(res.error === 'No'){
                        showToast(res.message || 'Dashboard duplicated.');
                        setTimeout(function(){ location.reload(); }, 650);
                    } else {
                        handleJsonFailure(res);
                    }
                }, 'json').fail(function(){
                    showToast('Could not duplicate the dashboard.', 'danger');
                });
            }
        );
    });

    $(document).on('click', '.delete-dash', function(){
        const id = $(this).data('id');
        const title = $(this).data('title');
        const widgetCount = Number($(this).data('widget-count') || 0);

        openConfirm(
            'Delete Dashboard',
            `Delete <strong>${title}</strong>?`,
            'Delete',
            'btn-danger',
            widgetCount > 0
                ? `This dashboard currently contains ${widgetCount} widget${widgetCount === 1 ? '' : 's'}. If you continue, those widgets will be deleted too.`
                : 'This action cannot be undone.',
            function(){
                $.post('<?= site_url("master/dashboards/delete/") ?>' + id, { force_delete: 1, [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    if(res.error === 'No'){
                        showToast(res.message || 'Dashboard deleted.');
                        setTimeout(function(){ location.reload(); }, 650);
                    } else {
                        handleJsonFailure(res);
                    }
                }, 'json').fail(function(xhr){
                    const res = xhr.responseJSON || {};
                    csrfHash = res.csrf_token_value || csrfHash;
                    handleJsonFailure(res, 'Could not delete the dashboard.');
                });
            }
        );
    });
});
</script>

<?php echo $this->endSection();?>
