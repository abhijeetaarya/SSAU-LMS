<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
$typeLabels = [
    'summary_card'           => ['Number Card', 'primary', 'fa-solid fa-square-poll-vertical'],
    'table'                  => ['Table', 'info', 'fa-solid fa-table'],
    'chart'                  => ['Chart', 'warning', 'fa-solid fa-chart-pie'],
    'sales_matrix'           => ['Sales Matrix', 'success', 'fa-solid fa-table-cells'],
    'sales_pipeline_card'    => ['Pipeline', 'success', 'fa-solid fa-arrow-right-arrow-left'],
    'my_wins_month'          => ['My Wins', 'success', 'fa-solid fa-medal'],
    'preapproval_expiry'     => ['Pre-approval', 'danger', 'fa-solid fa-file-shield'],
    'stc_expiry'             => ['STC Expiry', 'danger', 'fa-solid fa-hourglass-half'],
    'rebate_expiry'          => ['Rebate Expiry', 'danger', 'fa-solid fa-receipt'],
    'pending_upload'         => ['Pending Upload', 'danger', 'fa-solid fa-cloud-arrow-up'],
    'stale_leads_alert'      => ['Stale Leads', 'warning', 'fa-solid fa-temperature-half'],
    'my_day_action_queue'    => ['Action Queue', 'info', 'fa-solid fa-list-check'],
    'vendor_lead_action_hub' => ['Vendor Hub', 'secondary', 'fa-solid fa-briefcase'],
];

$widthLabels = [
    'col-md-3'  => 'Quarter',
    'col-md-4'  => 'One Third',
    'col-md-6'  => 'Half',
    'col-md-8'  => 'Two Thirds',
    'col-md-12' => 'Full Width',
];

$totalWidgets = count($widgets ?? []);
$publishedWidgets = count(array_filter($widgets ?? [], fn($w) => (int) ($w['is_active'] ?? 0) === 1));
$draftWidgets = max(0, $totalWidgets - $publishedWidgets);
$restrictedWidgets = count(array_filter($widgets ?? [], function ($w) {
    return !empty($w['access']);
}));
?>

<style>
.widget-hero {
    background: linear-gradient(135deg, rgba(40,199,111,.12), rgba(105,108,255,.08));
    border: 1px solid rgba(40,199,111,.16);
    border-radius: 1rem;
    padding: 1.25rem;
}
.widget-hero-actions .btn { white-space: nowrap; }
.widget-summary-row{
    display:flex;
    flex-wrap:wrap;
    gap:.75rem;
    align-items:stretch;
}
.widget-summary-chip{
    flex:1 1 190px;
    min-width:0;
    border:1px solid var(--bs-border-color,#e5e7eb);
    border-radius:.95rem;
    background:var(--bs-card-bg,#fff);
    padding:.75rem .9rem;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:.8rem;
}
.widget-summary-meta{min-width:0;}
.widget-summary-label{
    font-size:.72rem;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:var(--bs-secondary-color,#667085);
    font-weight:700;
    margin-bottom:.18rem;
}
.widget-summary-note{
    font-size:.75rem;
    color:var(--bs-secondary-color,#667085);
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}
.widget-summary-value{
    font-size:1.2rem;
    font-weight:800;
    line-height:1;
    color:var(--bs-heading-color);
    flex-shrink:0;
}
.widget-table-wrap {
    border: 1px solid var(--bs-border-color,#e5e7eb);
    border-radius: 1rem;
    overflow: hidden;
    background: var(--bs-card-bg,#fff);
}
.widget-table-topbar {
    padding: 1rem 1.1rem;
    border-bottom: 1px solid var(--bs-border-color,#e5e7eb);
    background: linear-gradient(180deg, rgba(105,108,255,.04), rgba(255,255,255,.02));
}
.widget-table-title {
    font-size: 1rem;
    font-weight: 700;
    margin: 0;
}
.widget-table-subtitle {
    font-size: .8rem;
    color: var(--bs-secondary-color,#667085);
    margin: .2rem 0 0;
}
.widget-table .btn { white-space: nowrap; }
.widget-table thead th {
    font-size: .74rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: var(--bs-secondary-color,#667085);
    font-weight: 700;
    white-space: nowrap;
}
.widget-row-title { font-weight: 700; color: var(--bs-heading-color); }
.widget-row-subtitle { font-size: .76rem; color: var(--bs-secondary-color,#667085); }
.widget-pill {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    border-radius: 999px;
    padding: .26rem .62rem;
    font-size: .7rem;
    font-weight: 700;
}
.widget-visibility {
    display: flex;
    flex-wrap: wrap;
    gap: .4rem;
}
.widget-visibility-empty {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    font-size: .78rem;
    color: var(--bs-secondary-color,#667085);
}
.widget-status-btn { min-width: 110px; justify-content: center; }
.widget-actions-menu .dropdown-toggle{
    border-radius:.75rem;
    min-width:44px;
}
.widget-actions-menu .dropdown-menu{
    min-width:210px;
    border-radius:.9rem;
    padding:.45rem;
    border:1px solid var(--bs-border-color,#e5e7eb);
    box-shadow:0 14px 34px rgba(15,23,42,.12);
}
.widget-actions-menu .dropdown-item{
    border-radius:.65rem;
    font-size:.82rem;
    font-weight:600;
    padding:.55rem .7rem;
    display:flex;
    align-items:center;
    gap:.6rem;
}
.widget-actions-menu .dropdown-item.text-danger:hover,
.widget-actions-menu .dropdown-item.text-danger:focus{
    background:rgba(234,84,85,.08);
}
.sortable-ghost { opacity: .35; background: #e8f0fe !important; }
.drag-handle { cursor: grab; }
.drag-handle:active { cursor: grabbing; }
@media (max-width: 991px) {
    .widget-hero-actions { width: 100%; }
    .widget-hero-actions .btn { flex: 1 1 auto; }
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="mb-1"><i class="fa-solid fa-th-large me-2 text-primary"></i><?= esc($title) ?></h4>
            <p class="text-muted mb-0">Choose a dashboard, add starter widgets from templates, and keep drafts hidden until they are ready.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 widget-hero-actions">
            <a href="<?= site_url('master/dashboards') ?>" class="btn btn-outline-secondary waves-effect">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboards
            </a>
            <a href="<?= site_url("master/dashboard-widgets/templates?dashboard_id={$dashboardId}") ?>" class="btn btn-primary waves-effect">
                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Start from Template
            </a>
            <a href="<?= site_url("master/dashboard-widgets/create?dashboard_id={$dashboardId}") ?>" class="btn btn-outline-primary waves-effect">
                <i class="fa-solid fa-sliders me-1"></i> Advanced Custom Widget
            </a>
        </div>
    </div>

    <div class="widget-hero mb-3">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <h6 class="mb-1">Recommended path</h6>
                <p class="mb-0 text-muted">Start with a template first. Use the advanced builder only when the ready-made widgets do not cover the outcome you need.</p>
            </div>
            <div class="col-lg-5">
                <label class="form-label fw-medium mb-1">Working on dashboard</label>
                <select id="dashSelect" class="form-select">
                    <?php foreach ($dashboards as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $d['id'] == $dashboardId ? 'selected' : '' ?>><?= esc($d['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div id="widgetToastWrap" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;"></div>

    <div class="widget-summary-row mb-3">
        <div class="widget-summary-chip">
            <div class="widget-summary-meta">
                <div class="widget-summary-label">Total Widgets</div>
                <div class="widget-summary-note">Everything configured on this dashboard.</div>
            </div>
            <div class="widget-summary-value"><?= $totalWidgets ?></div>
        </div>
        <div class="widget-summary-chip">
            <div class="widget-summary-meta">
                <div class="widget-summary-label">Published</div>
                <div class="widget-summary-note">Live widgets visible when access rules allow.</div>
            </div>
            <div class="widget-summary-value text-success"><?= $publishedWidgets ?></div>
        </div>
        <div class="widget-summary-chip">
            <div class="widget-summary-meta">
                <div class="widget-summary-label">Drafts</div>
                <div class="widget-summary-note">Still in review and not on the live dashboard.</div>
            </div>
            <div class="widget-summary-value text-warning"><?= $draftWidgets ?></div>
        </div>
        <div class="widget-summary-chip">
            <div class="widget-summary-meta">
                <div class="widget-summary-label">Restricted</div>
                <div class="widget-summary-note">Limited to selected teams or users.</div>
            </div>
            <div class="widget-summary-value text-info"><?= $restrictedWidgets ?></div>
        </div>
    </div>

    <div class="widget-table-wrap">
        <div class="widget-table-topbar d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <p class="widget-table-title">Widget Inventory</p>
                <p class="widget-table-subtitle">Reorder with drag handles, keep drafts hidden while testing, and manage audience access from one place.</p>
            </div>
            <span class="badge bg-label-primary"><?= esc($totalWidgets) ?> widget<?= $totalWidgets === 1 ? '' : 's' ?></span>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0 widget-table">
                    <thead class="table-light">
                        <tr>
                            <th width="40"></th>
                            <th>Widget</th>
                            <th>Display Style</th>
                            <th>Layout Width</th>
                            <th>Who Can See This</th>
                            <th>Publishing</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="sortable-body">
                        <?php if (empty($widgets)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="fa-solid fa-puzzle-piece fa-3x mb-3 d-block opacity-25"></i>
                                    <p class="mb-2 fw-medium">No widgets on this dashboard yet.</p>
                                    <p class="mb-3">The fastest way to get started is to add one or two template widgets, then adjust them if needed.</p>
                                    <a href="<?= site_url("master/dashboard-widgets/templates?dashboard_id={$dashboardId}") ?>" class="btn btn-primary me-2">
                                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Choose a Template
                                    </a>
                                    <a href="<?= site_url("master/dashboard-widgets/create?dashboard_id={$dashboardId}") ?>" class="btn btn-outline-secondary">
                                        <i class="fa-solid fa-sliders me-1"></i> Use Advanced Builder
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($widgets as $w): ?>
                                <?php
                                $tl = $typeLabels[$w['widget_type']] ?? [$w['widget_type'], 'secondary', 'fa-solid fa-puzzle-piece'];
                                $grpCount  = count(array_filter($w['access'], fn($a) => $a['access_type'] === 'group'));
                                $userCount = count(array_filter($w['access'], fn($a) => $a['access_type'] === 'user'));
                                ?>
                                <tr data-id="<?= $w['id'] ?>">
                                    <td class="drag-handle text-center">
                                        <i class="fa-solid fa-grip-vertical text-muted"></i>
                                    </td>
                                    <td>
                                        <div class="widget-row-title"><?= esc($w['title']) ?></div>
                                        <div class="widget-row-subtitle mb-1"><?= esc($w['slug']) ?></div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php if (!empty($w['icon'])): ?>
                                                <span class="badge bg-label-light"><i class="<?= esc($w['icon']) ?> me-1"></i>Custom icon</span>
                                            <?php endif; ?>
                                            <?php if ($w['chart_type']): ?>
                                                <span class="badge bg-label-secondary"><?= esc(ucfirst($w['chart_type'])) ?> chart</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-label-<?= $tl[1] ?>">
                                            <i class="<?= $tl[2] ?> me-1"></i><?= esc($tl[0]) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="widget-pill bg-label-dark"><?= esc($widthLabels[$w['width']] ?? $w['width']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($grpCount || $userCount): ?>
                                            <div class="widget-visibility">
                                                <?php if ($grpCount): ?>
                                                    <span class="widget-pill bg-label-secondary"><i class="fa-solid fa-users"></i><?= $grpCount ?> team<?= $grpCount === 1 ? '' : 's' ?></span>
                                                <?php endif; ?>
                                                <?php if ($userCount): ?>
                                                    <span class="widget-pill bg-label-info"><i class="fa-solid fa-user"></i><?= $userCount ?> user<?= $userCount === 1 ? '' : 's' ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="widget-visibility-empty"><i class="fa-solid fa-earth-asia"></i>Visible to everyone on this dashboard</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button"
                                                class="btn btn-sm widget-status-btn <?= $w['is_active'] ? 'btn-label-success' : 'btn-label-secondary' ?> toggle-status"
                                                data-id="<?= $w['id'] ?>"
                                                data-title="<?= esc($w['title']) ?>"
                                                data-next-label="<?= $w['is_active'] ? 'Deactivate' : 'Publish' ?>">
                                            <i class="fa-solid fa-<?= $w['is_active'] ? 'circle-check' : 'clock' ?> me-1"></i>
                                            <?= $w['is_active'] ? 'Published' : 'Draft' ?>
                                        </button>
                                    </td>
                                    <td>
                                        <div class="dropdown widget-actions-menu">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle waves-effect" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fa-solid fa-ellipsis"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <button type="button" class="dropdown-item preview-widget" data-id="<?= $w['id'] ?>">
                                                    <i class="fa-solid fa-eye text-primary"></i>
                                                    <span>Preview</span>
                                                </button>
                                                <a href="<?= site_url("master/dashboard-widgets/edit/{$w['id']}") ?>" class="dropdown-item">
                                                    <i class="fa-solid fa-pen-to-square text-secondary"></i>
                                                    <span>Edit</span>
                                                </a>
                                                <a href="<?= site_url("master/dashboard-widgets/edit/{$w['id']}?step=4") ?>#access-control" class="dropdown-item">
                                                    <i class="fa-solid fa-user-shield text-warning"></i>
                                                    <span>Audience</span>
                                                </a>
                                                <button type="button" class="dropdown-item clone-widget" data-id="<?= $w['id'] ?>" data-title="<?= esc($w['title']) ?>">
                                                    <i class="fa-solid fa-copy text-info"></i>
                                                    <span>Duplicate</span>
                                                </button>
                                                <button type="button" class="dropdown-item delete-widget text-danger" data-id="<?= $w['id'] ?>" data-title="<?= esc($w['title']) ?>">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                    <span>Delete</span>
                                                </button>
                                            </div>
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

<div class="modal fade" id="widgetPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-eye me-2 text-primary"></i>Widget Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="previewContent">
                <div class="text-center py-4"><i class="fa-solid fa-spinner fa-spin me-1"></i> Loading preview...</div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="widgetActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="widgetActionTitle">Confirm action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="widgetActionMessage"></p>
                <div class="alert alert-warning mb-0 d-none" id="widgetActionWarning"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="widgetActionConfirm">Continue</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/sortablejs/sortable.js') ?>"></script>
<script>
$(function(){
    const previewModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('widgetPreviewModal'));
    const actionModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('widgetActionModal'));
    let pendingAction = null;

    function showToast(message, type){
        const tone = type || 'success';
        const icon = tone === 'danger' ? 'triangle-exclamation' : (tone === 'info' ? 'circle-info' : 'circle-check');
        const toastId = 'toast_' + Date.now();
        $('#widgetToastWrap').append(`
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
        $('#widgetActionTitle').text(title);
        $('#widgetActionMessage').html(message);
        $('#widgetActionConfirm').text(confirmLabel || 'Continue').attr('class', 'btn ' + (confirmClass || 'btn-primary'));
        if(warningHtml){
            $('#widgetActionWarning').removeClass('d-none').html(warningHtml);
        } else {
            $('#widgetActionWarning').addClass('d-none').empty();
        }
        actionModal.show();
    }

    $('#widgetActionConfirm').on('click', function(){
        if(typeof pendingAction === 'function'){
            pendingAction();
        }
        actionModal.hide();
    });

    function handleJsonFailure(res, fallback){
        showToast((res && res.message) || fallback || 'Something went wrong.', 'danger');
    }

    $('#dashSelect').on('change', function(){
        location.href = '<?= site_url("master/dashboard-widgets") ?>?dashboard_id=' + this.value;
    });

    const SortableLib = window.Sortable || null;
    const el = document.getElementById('sortable-body');
    if(SortableLib && el && el.querySelectorAll('tr[data-id]').length > 1){
        SortableLib.create(el, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            onEnd: function(){
                const orders = [];
                $(el).find('tr[data-id]').each(function(i){
                    orders.push({ id: $(this).data('id'), sort_order: i });
                });
                $.post('<?= site_url("master/dashboard-widgets/update-sort-orders") ?>', { orders: orders, [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    showToast('Widget order saved.');
                }, 'json').fail(function(){
                    showToast('Could not save the new widget order.', 'danger');
                });
            }
        });
    }

    $(document).on('click', '.toggle-status', function(){
        const id = $(this).data('id');
        const title = $(this).data('title');
        const nextLabel = $(this).data('next-label');
        openConfirm(
            nextLabel + ' Widget',
            `You are about to <strong>${nextLabel.toLowerCase()}</strong> <strong>${title}</strong>.`,
            nextLabel,
            nextLabel === 'Deactivate' ? 'btn-outline-secondary' : 'btn-primary',
            nextLabel === 'Deactivate'
                ? 'Draft widgets stay available for editing, but they will not appear on the live dashboard.'
                : 'Publishing makes this widget visible on the live dashboard if its access rules allow it.',
            function(){
                $.post('<?= site_url("master/dashboard-widgets/toggle-status") ?>', { id: id, [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    if(res.error === 'No'){
                        showToast(res.message || 'Status updated.');
                        setTimeout(function(){ location.reload(); }, 500);
                    } else {
                        handleJsonFailure(res);
                    }
                }, 'json').fail(function(){
                    showToast('Could not update the widget status.', 'danger');
                });
            }
        );
    });

    $(document).on('click', '.clone-widget', function(){
        const id = $(this).data('id');
        const title = $(this).data('title');
        openConfirm(
            'Duplicate Widget',
            `Create a draft copy of <strong>${title}</strong>?`,
            'Duplicate',
            'btn-primary',
            'The duplicate will be saved as a draft so you can review it before publishing.',
            function(){
                $.post('<?= site_url("master/dashboard-widgets/clone") ?>', { id: id, [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    if(res.error === 'No'){
                        showToast(res.message || 'Widget duplicated.');
                        setTimeout(function(){ location.reload(); }, 650);
                    } else {
                        handleJsonFailure(res);
                    }
                }, 'json').fail(function(){
                    showToast('Could not duplicate the widget.', 'danger');
                });
            }
        );
    });

    $(document).on('click', '.delete-widget', function(){
        const id = $(this).data('id');
        const title = $(this).data('title');
        openConfirm(
            'Delete Widget',
            `Delete <strong>${title}</strong>?`,
            'Delete',
            'btn-danger',
            'This action cannot be undone.',
            function(){
                $.post('<?= site_url("master/dashboard-widgets/delete/") ?>' + id, { [csrfName]: csrfHash }, function(res){
                    csrfHash = res.csrf_token_value;
                    if(res.error === 'No'){
                        showToast(res.message || 'Widget deleted.');
                        setTimeout(function(){ location.reload(); }, 650);
                    } else {
                        handleJsonFailure(res);
                    }
                }, 'json').fail(function(xhr){
                    const res = xhr.responseJSON || {};
                    csrfHash = res.csrf_token_value || csrfHash;
                    handleJsonFailure(res, 'Could not delete the widget.');
                });
            }
        );
    });

    $(document).on('click', '.preview-widget', function(){
        $('#previewContent').html('<div class="text-center py-4"><i class="fa-solid fa-spinner fa-spin me-1"></i> Loading preview...</div>');
        previewModal.show();
        $.post('<?= site_url("master/dashboard-widgets/preview") ?>', { widget_id: $(this).data('id'), [csrfName]: csrfHash }, function(res){
            csrfHash = res.csrf_token_value;
            $('#previewContent').html(res.html || '<div class="text-muted">No preview available.</div>');
        }, 'json').fail(function(){
            $('#previewContent').html('<div class="alert alert-danger mb-0">Could not load this preview right now.</div>');
        });
    });
});
</script>

<?php echo $this->endSection();?>
