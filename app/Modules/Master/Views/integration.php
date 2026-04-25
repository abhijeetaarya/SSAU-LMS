<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $accounts = $accounts ?? []; ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.1rem">Integration Management</h5>
            <small class="text-muted" style="font-size:.75rem">Manage Bridge Select and Green Deal accounts</small>
        </div>
        <button class="btn btn-sm btn-primary" id="addAccountBtn" style="border-radius:8px"><i class="fas fa-plus me-1"></i>Add Account</button>
    </div>

    <?php if (session('success')): ?>
    <div class="alert alert-success py-2 mb-3" style="font-size:.82rem"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($accounts as $acc):
            $cfg = json_decode($acc['config_json'] ?? '{}', true) ?: [];
            $isActive = (int)$acc['is_active'];
            $providerLabel = match($acc['provider']){ 'bridgeselect'=>'Bridge Select', 'greendeal'=>'Green Deal', 'pylon'=>'Pylon', default=>ucfirst($acc['provider']) };
            $providerBadge = match($acc['provider']){ 'bridgeselect'=>'bg-primary', 'greendeal'=>'bg-success', 'pylon'=>'bg-info', default=>'bg-secondary' };
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card border shadow-sm h-100" style="border-radius:12px;<?= !$isActive ? 'opacity:.6' : '' ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="fw-bold mb-1" style="font-size:.9rem">
                                <i class="fas <?= esc($acc['btn_icon'] ?? 'fa-plug') ?> me-1" style="color:var(--bs-<?= esc($acc['btn_color'] ?? 'primary') ?>)"></i>
                                <?= esc($acc['account_name']) ?>
                            </h6>
                            <span class="badge <?= $providerBadge ?>" style="font-size:.6rem"><?= $providerLabel ?></span>
                        </div>
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input toggle-active" data-id="<?= (int)$acc['id'] ?>" <?= $isActive ? 'checked' : '' ?> title="<?= $isActive ? 'Active' : 'Inactive' ?>">
                        </div>
                    </div>
                    <div class="mb-2" style="font-size:.72rem;color:#94a3b8">
                        <div><strong>Key:</strong> <?= esc($acc['account_key']) ?></div>
                        <?php if ($acc['provider'] === 'bridgeselect'): ?>
                        <div><strong>API URL:</strong> <?= esc(substr($cfg['base_url'] ?? '', 0, 50)) ?>...</div>
                        <?php elseif ($acc['provider'] === 'greendeal'): ?>
                        <div><strong>Client ID:</strong> <?= esc(substr($cfg['client_id'] ?? '', 0, 20)) ?>...</div>
                        <?php elseif ($acc['provider'] === 'pylon'): ?>
                        <div><strong>API Key:</strong> <?= esc(substr($cfg['api_key'] ?? '', 0, 20)) ?><?= strlen($cfg['api_key'] ?? '') > 20 ? '...' : '' ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-xs btn-outline-primary edit-account" data-id="<?= (int)$acc['id'] ?>"
                            data-provider="<?= esc($acc['provider']) ?>"
                            data-account_key="<?= esc($acc['account_key']) ?>"
                            data-account_name="<?= esc($acc['account_name']) ?>"
                            data-btn_color="<?= esc($acc['btn_color']) ?>"
                            data-btn_icon="<?= esc($acc['btn_icon']) ?>"
                            data-is_active="<?= $isActive ?>"
                            data-config='<?= esc(json_encode($cfg)) ?>'
                            style="font-size:.7rem;border-radius:6px"><i class="fas fa-pen me-1"></i>Edit</button>
                        <button class="btn btn-xs btn-outline-danger delete-account" data-id="<?= (int)$acc['id'] ?>" data-name="<?= esc($acc['account_name']) ?>" style="font-size:.7rem;border-radius:6px"><i class="fas fa-trash me-1"></i>Delete</button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($accounts)): ?>
        <div class="col-12">
            <div class="text-center text-muted py-5">
                <i class="fas fa-plug" style="font-size:2rem;opacity:.15;display:block;margin-bottom:8px"></i>
                <div style="font-size:.85rem;font-weight:600">No integration accounts</div>
                <div style="font-size:.75rem">Click "Add Account" to set up Bridge Select or Green Deal</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.btn-xs{padding:4px 10px;font-size:.7rem;border-radius:6px}
</style>

<script>
$(function(){
    function openForm(data) {
        var isEdit = data && data.id;
        var cfg = data ? (typeof data.config === 'string' ? JSON.parse(data.config || '{}') : (data.config || {})) : {};
        var provider = data ? data.provider : 'bridgeselect';

        var bsFields = '<div class="bs-fields">' +
            '<div class="mb-2"><label class="form-label small fw-semibold">API Key</label><input type="text" name="bs_key" class="form-control form-control-sm" value="' + (cfg.key || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Salt</label><input type="text" name="bs_salt" class="form-control form-control-sm" value="' + (cfg.salt || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">API Base URL</label><input type="text" name="bs_base_url" class="form-control form-control-sm" value="' + (cfg.base_url || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Job URL (prefix)</label><input type="text" name="bs_job_url" class="form-control form-control-sm" value="' + (cfg.job_url || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Timeout (sec)</label><input type="number" name="bs_timeout" class="form-control form-control-sm" value="' + (cfg.timeout || 30) + '"></div>' +
            '</div>';

        var gdFields = '<div class="gd-fields" style="display:none">' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Client ID</label><input type="text" name="gd_client_id" class="form-control form-control-sm" value="' + (cfg.client_id || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Client Secret</label><input type="text" name="gd_client_secret" class="form-control form-control-sm" value="' + (cfg.client_secret || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">API Base URL</label><input type="text" name="gd_base_url" class="form-control form-control-sm" value="' + (cfg.base_url || 'https://www.greendeal.com.au/rapi/v1/') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Job URL (prefix)</label><input type="text" name="gd_job_url" class="form-control form-control-sm" value="' + (cfg.job_url || 'https://www.greendeal.com.au/pvds/') + '"></div>' +
            '</div>';

        var pyFields = '<div class="py-fields" style="display:none">' +
            '<div class="mb-2"><label class="form-label small fw-semibold">API Key</label><input type="text" name="py_api_key" class="form-control form-control-sm" value="' + (cfg.api_key || '') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">API Base URL</label><input type="text" name="py_base_url" class="form-control form-control-sm" value="' + (cfg.base_url || 'https://api.pylon.com.au/v1/') + '"></div>' +
            '<div class="mb-2"><label class="form-label small fw-semibold">Job URL (prefix)</label><input type="text" name="py_job_url" class="form-control form-control-sm" value="' + (cfg.job_url || 'https://app.pylon.com.au/jobs/') + '"></div>' +
            '</div>';

        $.confirm({
            title: (isEdit ? 'Edit' : 'Add') + ' Integration Account',
            columnClass: 'col-md-6 col-lg-5',
            content:
                '<input type="hidden" name="id" value="' + (data ? data.id || '' : '') + '">' +
                '<div class="row g-2 mb-2">' +
                    '<div class="col-6"><label class="form-label small fw-semibold">Provider</label><select name="provider" class="form-select form-select-sm" id="jcProvider"><option value="bridgeselect" ' + (provider === 'bridgeselect' ? 'selected' : '') + '>Bridge Select</option><option value="greendeal" ' + (provider === 'greendeal' ? 'selected' : '') + '>Green Deal</option><option value="pylon" ' + (provider === 'pylon' ? 'selected' : '') + '>Pylon</option></select></div>' +
                    '<div class="col-6"><label class="form-label small fw-semibold">Account Key</label><input type="text" name="account_key" class="form-control form-control-sm" value="' + (data ? data.account_key || '' : '') + '" placeholder="e.g. gosolar"></div>' +
                '</div>' +
                '<div class="row g-2 mb-2">' +
                    '<div class="col-6"><label class="form-label small fw-semibold">Display Name</label><input type="text" name="account_name" class="form-control form-control-sm" value="' + (data ? data.account_name || '' : '') + '"></div>' +
                    '<div class="col-3"><label class="form-label small fw-semibold">Button Color</label><select name="btn_color" class="form-select form-select-sm"><option value="primary" ' + ((data && data.btn_color === 'primary') ? 'selected' : '') + '>Blue</option><option value="warning" ' + ((data && data.btn_color === 'warning') ? 'selected' : '') + '>Orange</option><option value="success" ' + ((data && data.btn_color === 'success') ? 'selected' : '') + '>Green</option><option value="danger" ' + ((data && data.btn_color === 'danger') ? 'selected' : '') + '>Red</option><option value="info" ' + ((data && data.btn_color === 'info') ? 'selected' : '') + '>Cyan</option></select></div>' +
                    '<div class="col-3"><label class="form-label small fw-semibold">Active</label><select name="is_active" class="form-select form-select-sm"><option value="1" ' + (!data || data.is_active == 1 ? 'selected' : '') + '>Yes</option><option value="0" ' + (data && data.is_active == 0 ? 'selected' : '') + '>No</option></select></div>' +
                '</div>' +
                '<hr class="my-2">' +
                bsFields + gdFields + pyFields,
            onContentReady: function(){
                var $c = this.$content;
                function toggleFields() {
                    var v = $c.find('#jcProvider').val();
                    $c.find('.bs-fields').toggle(v === 'bridgeselect');
                    $c.find('.gd-fields').toggle(v === 'greendeal');
                    $c.find('.py-fields').toggle(v === 'pylon');
                }
                $c.find('#jcProvider').on('change', toggleFields);
                toggleFields();
            },
            buttons: {
                save: {
                    text: '<i class="fas fa-check me-1"></i>Save',
                    btnClass: 'btn-primary',
                    action: function(){
                        var box = this;
                        var $c = box.$content;
                        var formData = {};
                        $c.find('input,select').each(function(){ formData[this.name] = $(this).val(); });

                        box.buttons.save.disable();
                        $.post("<?= site_url('master-setting/integration/save') ?>", formData, function(r){
                            if (r.error === 'No') { location.reload(); }
                            else { show_error_alert(r.message); box.buttons.save.enable(); }
                        }, 'json');
                        return false;
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    }

    $('#addAccountBtn').on('click', function(){ openForm(null); });

    $(document).on('click', '.edit-account', function(){
        var d = $(this).data();
        d.config = typeof d.config === 'string' ? JSON.parse(d.config) : d.config;
        openForm(d);
    });

    $(document).on('change', '.toggle-active', function(){
        var id = $(this).data('id');
        $.post("<?= site_url('master-setting/integration/toggle') ?>", { id: id }, function(r){
            if (r.error === 'No') show_success_alert(r.message);
            else { show_error_alert(r.message); location.reload(); }
        }, 'json');
    });

    $(document).on('click', '.delete-account', function(){
        var id = $(this).data('id');
        var name = $(this).data('name');
        $.confirm({
            title: 'Delete Account',
            content: 'Are you sure you want to delete <strong>' + name + '</strong>?',
            type: 'red',
            buttons: {
                confirm: { text: 'Delete', btnClass: 'btn-danger', action: function(){
                    $.post("<?= site_url('master-setting/integration/delete') ?>", { id: id }, function(r){
                        if (r.error === 'No') location.reload();
                        else show_error_alert(r.message);
                    }, 'json');
                }},
                cancel: { text: 'Cancel' }
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
