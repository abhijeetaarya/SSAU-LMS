<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
$isEdit = !empty($dashboard);
$action = $isEdit
    ? site_url("master/dashboards/update/{$dashboard['id']}")
    : site_url('master/dashboards/store');
?>

<style>
.setup-step-card {
    border: 1px solid var(--bs-border-color, #e5e7eb);
    border-radius: 1rem;
}
.setup-step-head {
    display: flex;
    align-items: center;
    gap: .75rem;
}
.setup-step-num {
    width: 2rem;
    height: 2rem;
    border-radius: .7rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(105,108,255,.12);
    color: var(--bs-primary, #696cff);
    font-weight: 700;
}
.soft-note {
    font-size: .82rem;
    color: var(--bs-secondary-color, #667085);
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="mb-1">
                <i class="fa-solid fa-<?= $isEdit ? 'pen-to-square' : 'plus' ?> me-2 text-primary"></i><?= esc($title) ?>
            </h4>
            <p class="text-muted mb-0">Set up the dashboard name, choose who should use it, and decide whether it is ready to publish.</p>
        </div>
        <a href="<?= site_url('master/dashboards') ?>" class="btn btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboards
        </a>
    </div>

    <div id="dashboardFormAlerts"></div>

    <form id="dashForm">
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card setup-step-card mb-3">
                    <div class="card-body">
                        <div class="setup-step-head mb-3">
                            <span class="setup-step-num">1</span>
                            <div>
                                <h5 class="mb-1">Name this dashboard</h5>
                                <p class="soft-note mb-0">Use a clear business name so non-technical staff can recognise it instantly.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-medium">Dashboard Name <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="title"
                                       class="form-control"
                                       value="<?= esc($dashboard['title'] ?? '') ?>"
                                       required
                                       placeholder="e.g. Sales Team Daily Overview">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-medium">Position in List</label>
                                <input type="number"
                                       name="sort_order"
                                       class="form-control"
                                       value="<?= esc($dashboard['sort_order'] ?? 0) ?>"
                                       min="0">
                                <div class="soft-note mt-1">You can also reorder dashboards later by dragging them in the list.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Short Description</label>
                                <input type="text"
                                       name="description"
                                       class="form-control"
                                       value="<?= esc($dashboard['description'] ?? '') ?>"
                                       placeholder="Tell staff what this dashboard is for">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card setup-step-card mb-3">
                    <div class="card-body">
                        <div class="setup-step-head mb-3">
                            <span class="setup-step-num">2</span>
                            <div>
                                <h5 class="mb-1">Choose who should use it</h5>
                                <p class="soft-note mb-0">Pick the teams that should receive this dashboard by default when they sign in.</p>
                            </div>
                        </div>
                        <label class="form-label fw-medium">Default for Teams</label>
                        <select name="default_groups[]" id="defaultGroupsSelect" class="form-select" multiple>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= (int) $g['id'] ?>" <?= in_array($g['id'], $defaultGroups) ? 'selected' : '' ?>>
                                    <?= esc($g['display_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="soft-note mt-2">Leave this empty if you only want to create the dashboard now and decide team defaults later.</div>
                    </div>
                </div>

                <div class="card setup-step-card">
                    <div class="card-body">
                        <div class="setup-step-head mb-3">
                            <span class="setup-step-num">3</span>
                            <div>
                                <h5 class="mb-1">Review and publish</h5>
                                <p class="soft-note mb-0">Draft dashboards stay hidden from active use until you are ready.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Publishing Status</label>
                                <select name="is_active" class="form-select">
                                    <option value="0" <?= ($dashboard['is_active'] ?? 0) == 0 ? 'selected' : '' ?>>Save as Draft</option>
                                    <option value="1" <?= ($dashboard['is_active'] ?? 0) == 1 ? 'selected' : '' ?>>Publish Now</option>
                                </select>
                                <div class="soft-note mt-1">Draft dashboards are safe for setup and review.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Default Dashboard for New Users</label>
                                <select name="is_default" class="form-select">
                                    <option value="0" <?= ($dashboard['is_default'] ?? 0) == 0 ? 'selected' : '' ?>>No</option>
                                    <option value="1" <?= ($dashboard['is_default'] ?? 0) == 1 ? 'selected' : '' ?>>Yes</option>
                                </select>
                                <div class="soft-note mt-1">Use this as the fallback when no team default has been chosen.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="mb-2"><i class="fa-solid fa-list-check me-2 text-primary"></i>What happens next</h6>
                        <p class="soft-note mb-2">After saving this dashboard, the next recommended step is to add starter widgets from templates.</p>
                        <?php if ($isEdit): ?>
                            <a href="<?= site_url("master/dashboard-widgets?dashboard_id={$dashboard['id']}") ?>" class="btn btn-outline-info w-100 waves-effect">
                                <i class="fa-solid fa-puzzle-piece me-1"></i> Manage Widgets
                            </a>
                        <?php else: ?>
                            <div class="alert alert-primary mb-0">
                                Save this dashboard first, then you will be taken back to the list where you can add widgets.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h6 class="mb-2"><i class="fa-solid fa-circle-info me-2 text-muted"></i>Tips for non-technical teams</h6>
                        <ul class="mb-0 ps-3 soft-note">
                            <li>Use business names instead of internal terms.</li>
                            <li>Keep new dashboards in draft until the widget mix feels right.</li>
                            <li>Assign team defaults only after checking the dashboard with real data.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="submit" class="btn btn-primary waves-effect">
                <i class="fa-solid fa-check me-1"></i> <?= $isEdit ? 'Save Dashboard Changes' : 'Create Dashboard' ?>
            </button>
            <a href="<?= site_url('master/dashboards') ?>" class="btn btn-outline-secondary waves-effect">
                Cancel
            </a>
            <?php if ($isEdit): ?>
                <a href="<?= site_url("master/dashboard-widgets?dashboard_id={$dashboard['id']}") ?>" class="btn btn-outline-info waves-effect ms-sm-auto">
                    <i class="fa-solid fa-puzzle-piece me-1"></i> Manage Widgets
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<script>
$(function(){
    let isDirty = false;
    let isSubmitting = false;

    function showAlert(message, type){
        $('#dashboardFormAlerts').html(`
            <div class="alert alert-${type || 'danger'} alert-dismissible fade show">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if($.fn.select2){
        $('#defaultGroupsSelect').select2({
            placeholder: 'Choose one or more teams',
            allowClear: true,
            width: '100%'
        });
    }

    $('#dashForm').on('change input', 'input, select, textarea', function(){
        isDirty = true;
    });

    window.addEventListener('beforeunload', function(e){
        if(isDirty && !isSubmitting){
            e.preventDefault();
            e.returnValue = '';
        }
    });

    $('#dashForm').on('submit', function(e){
        e.preventDefault();
        isSubmitting = true;

        const fd = new FormData(this);
        fd.append(csrfName, csrfHash);

        $.ajax({
            url: '<?= $action ?>',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error === 'No'){
                    isDirty = false;
                    window.location.href = '<?= site_url("master/dashboards") ?>';
                } else {
                    isSubmitting = false;
                    const msg = res.message || Object.values(res.errors || {}).join('<br>');
                    showAlert(msg || 'Unable to save the dashboard right now.', 'danger');
                }
            },
            error: function(xhr){
                isSubmitting = false;
                const res = xhr.responseJSON || {};
                csrfHash = res.csrf_token_value || csrfHash;
                const msg = res.message || Object.values(res.errors || {}).join('<br>') || 'Unable to save the dashboard right now.';
                showAlert(msg, 'danger');
            }
        });
    });
});
</script>

<?php echo $this->endSection();?>
