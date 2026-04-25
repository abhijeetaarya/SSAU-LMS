<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0"><i class="fa-solid fa-bolt me-2 text-danger"></i>HP Lead Actions Configuration</h5>
        <a href="<?= base_url('hp/master') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to HP Settings
        </a>
    </div>

    <!-- ACTION MASTER PANEL -->
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center py-2">
            <h6 class="mb-0 flex-grow-1" role="button" data-bs-toggle="collapse" data-bs-target="#actionMasterBody" aria-expanded="false">
                <i class="fa-solid fa-chevron-right me-1 collapse-indicator"></i>
                Action Master
                <span class="badge rounded-pill bg-label-primary ms-1"><?= count($actions) ?></span>
            </h6>
            <button type="button" class="btn btn-sm btn-primary waves-effect" id="btn-new-action">
                <i class="fa-solid fa-plus me-1"></i> New Action
            </button>
        </div>

        <div class="collapse" id="actionMasterBody">
            <div class="card-body py-2">
                <?php if (empty($actions)): ?>
                    <p class="text-muted text-center mb-0 py-3">No actions defined yet. Click "New Action" to get started.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="30"></th>
                                    <th>Action</th>
                                    <th>Type</th>
                                    <th>Permission</th>
                                    <th width="95" class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="action-sortable">
                                <?php foreach ($actions as $a): ?>
                                <tr data-am-row='<?= json_encode($a) ?>' data-id="<?= (int)$a['id'] ?>">
                                    <td class="drag-handle"><i class="fa-solid fa-grip-vertical text-muted"></i></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($a['icon_class']): ?>
                                                <i class="<?= esc($a['icon_class']) ?> fs-5 text-primary"></i>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-medium"><?= esc($a['label']) ?></div>
                                                <small class="text-muted"><?= esc($a['action_key']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-label-<?= $a['type'] === 'toolbar' ? 'primary' : 'warning' ?>"><?= esc($a['type']) ?></span></td>
                                    <td>
                                        <?php if ($a['permission']): ?>
                                            <span class="badge bg-label-secondary"><?= esc($a['permission']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-primary waves-effect js-am-edit" title="Edit" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Edit action">
                                                <i class="fa-solid fa-pen-to-square fa-sm"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger waves-effect js-am-delete" title="Delete" data-id="<?= (int)$a['id'] ?>" data-label="<?= esc($a['label']) ?>" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Delete action">
                                                <i class="fa-solid fa-trash-can fa-sm"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-muted small mt-2"><i class="fa-solid fa-up-down-left-right me-1"></i>Drag rows to reorder actions</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ROLE CONFIG PANEL -->
    <div class="card">
        <div class="card-header py-2">
            <h6 class="mb-0">Role-based Action Visibility</h6>
        </div>
        <div class="card-body">
            <form id="role-action-form">
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label mb-1">Role</label>
                        <select name="role_id" id="ra-role" class="form-select form-select-sm">
                            <option value="">-- Select Role --</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int)$r['id'] ?>"><?= esc($r['display_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">List</label>
                        <select name="list_key" id="ra-list" class="form-select form-select-sm">
                            <?php foreach ($listKeys as $k => $label): ?>
                                <option value="<?= esc($k) ?>"><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary waves-effect me-1" id="btn-load-role-actions">
                            <i class="fa-solid fa-arrow-rotate-right me-1"></i> Load
                        </button>
                        <button type="submit" class="btn btn-sm btn-primary waves-effect" id="btn-save-role-actions" disabled>
                            <i class="fa-solid fa-check me-1"></i> Save Config
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0" id="ra-table">
                        <thead class="table-light">
                            <tr>
                                <th width="30"></th>
                                <th>Action</th>
                                <th>Type</th>
                                <th class="text-center">Enabled</th>
                                <th class="text-center">Toolbar</th>
                                <th class="text-center">Row</th>
                            </tr>
                        </thead>
                        <tbody id="role-action-sortable">
                            <tr><td colspan="6" class="text-muted text-center py-3">Select role & list, then click Load.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="text-muted small mt-2" id="role-sort-hint" style="display:none;"><i class="fa-solid fa-up-down-left-right me-1"></i>Drag rows to reorder, then click Save</div>
            </form>
        </div>
    </div>

</div>

<!-- ACTION MASTER OFFCANVAS -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="actionOffcanvas" style="width:480px;">
    <div class="offcanvas-header border-bottom bg-light py-3">
        <h6 class="offcanvas-title mb-0" id="actionOffcanvasLabel">
            <i class="fa-solid fa-bolt me-2 text-primary"></i>New Action
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body px-4 py-3">
        <form id="action-master-form">
            <input type="hidden" name="id" id="am-id" value="">

            <div class="mb-3" id="am-key-group" style="display:none;">
                <label class="form-label fw-medium">Action Key</label>
                <div class="bg-light rounded px-3 py-2">
                    <code id="am-key-display" class="fs-6 text-primary"></code>
                    <small class="text-muted d-block mt-1">Auto-generated from label</small>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-medium" for="am-label">Label <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="label" id="am-label" placeholder="e.g. Edit Lead">
                <div class="invalid-feedback" id="err-label"></div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label fw-medium" for="am-type">Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="type" id="am-type">
                        <option value="toolbar">Toolbar</option>
                        <option value="row">Row</option>
                    </select>
                    <div class="invalid-feedback" id="err-type"></div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-medium" for="am-icon">Icon Class</label>
                    <input type="text" class="form-control" name="icon_class" id="am-icon" placeholder="fa-solid fa-pen">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-medium" for="am-perm">Permission</label>
                <select class="form-select" name="permission" id="am-perm">
                    <option value="">-- No permission (always visible) --</option>
                    <?php foreach ($permissions as $key => $desc): ?>
                    <option value="<?= esc($key) ?>"><?= ($desc !== '' ? esc($desc) : esc($key)) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted mt-1 d-block">Leave empty to make action visible to all roles</small>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary" id="btn-save-action">
                    <i class="fa-solid fa-check me-1"></i> Save Action
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">
                    <i class="fa-solid fa-xmark me-1"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.collapse-indicator { transition: transform .2s ease; display: inline-block; }
[aria-expanded="true"] .collapse-indicator { transform: rotate(90deg); }
.drag-handle { cursor: grab; width: 30px; text-align: center; }
.drag-handle:active { cursor: grabbing; }
.sortable-ghost { opacity: .35; background: #e8f0fe !important; }
.sortable-chosen { background: #f8f9fa; }
#action-sortable tr { transition: background .15s; }
</style>

<script src="<?= base_url('public/assets/vendor/libs/sortablejs/sortable.js') ?>"></script>
<script>
(function($){

    /* -- Resolve SortableJS global -- */
    var SortableLib = window.Sortable || (window.Sortable && window.Sortable.Sortable) || null;
    if (!SortableLib && typeof Sortable !== 'undefined') {
        SortableLib = Sortable;
    }

    function getOffcanvas(){
        return bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('actionOffcanvas'));
    }

    /* ==============================
       Action Master - Drag & Drop
       Init AFTER collapse is shown so rows are visible
    ============================== */
    var masterSortable = null;

    function initMasterSortable(){
        if (masterSortable) return;
        var el = document.getElementById('action-sortable');
        if (!SortableLib || !el || !el.querySelector('tr[data-id]')) return;

        masterSortable = SortableLib.create(el, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            onEnd: function(){
                var ids = [];
                $('#action-sortable tr[data-id]').each(function(){
                    ids.push($(this).data('id'));
                });
                $.post('<?= site_url('hp/master/lead-actions/save-sort') ?>', { ids: ids }, function(){}, 'json');
            }
        });
    }

    // Initialise sortable when collapse is fully shown (rows visible)
    $('#actionMasterBody').on('shown.bs.collapse', function(){
        initMasterSortable();
    });

    /* ==============================
       Role Config - Drag & Drop
    ============================== */
    var roleSortInstance = null;

    function initRoleSortable(){
        var el = document.getElementById('role-action-sortable');
        if (roleSortInstance) { roleSortInstance.destroy(); roleSortInstance = null; }
        if (!SortableLib || !el || !el.querySelector('tr[data-action-key]')) return;

        roleSortInstance = SortableLib.create(el, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen'
        });
    }

    /* ==============================
       Action Master - CRUD
    ============================== */

    // New action
    $('#btn-new-action').on('click', function(){
        resetActionForm();
        $('#actionOffcanvasLabel').text('New Action');
        $('#am-key-group').hide();
        getOffcanvas().show();
    });

    // Edit action
    $(document).on('click', '.js-am-edit', function(){
        var d = $(this).closest('tr').data('am-row');
        if (!d) return;

        resetActionForm();
        $('#actionOffcanvasLabel').text('Edit Action');
        $('#am-id').val(d.id);
        $('#am-label').val(d.label);
        $('#am-type').val(d.type);
        $('#am-icon').val(d.icon_class);
        $('#am-perm').val(d.permission);
        $('#am-key-display').text(d.action_key);
        $('#am-key-group').show();
        getOffcanvas().show();
    });

    // Delete action
    $(document).on('click', '.js-am-delete', function(){
        var id    = $(this).data('id');
        var label = $(this).data('label');
        if (!confirm('Delete "' + label + '"?\nAll role mappings for this action will also be removed.')) return;

        $.post('<?= site_url('hp/master/lead-actions/delete-action') ?>', { id: id }, function(resp){
            if (resp.status) location.reload();
            else alert(resp.message || 'Failed to delete');
        }, 'json').fail(function(){ alert('Error while deleting action'); });
    });

    // Save action
    $('#action-master-form').on('submit', function(e){
        e.preventDefault();
        clearFormErrors();
        var $btn = $('#btn-save-action').prop('disabled', true);

        $.post('<?= site_url('hp/master/lead-actions/save-action') ?>', $(this).serialize(), function(resp){
            $btn.prop('disabled', false);
            if (resp.status) {
                getOffcanvas().hide();
                location.reload();
            } else if (resp.errors) {
                showFormErrors(resp.errors);
            } else {
                alert(resp.message || 'Failed to save');
            }
        }, 'json').fail(function(){
            $btn.prop('disabled', false);
            alert('Error while saving action');
        });
    });

    function resetActionForm(){
        $('#action-master-form')[0].reset();
        $('#am-id').val('');
        $('#am-key-display').text('');
        $('#am-key-group').hide();
        clearFormErrors();
    }

    function clearFormErrors(){
        $('#action-master-form .is-invalid').removeClass('is-invalid');
        $('#action-master-form .invalid-feedback').text('');
    }

    function showFormErrors(errors){
        $.each(errors, function(field, msg){
            $('#action-master-form [name="' + field + '"]').addClass('is-invalid');
            $('#err-' + field).text(msg);
        });
    }

    /* ==============================
       Role Config
    ============================== */

    $('#btn-load-role-actions').on('click', function(){
        var rid = $('#ra-role').val();
        var listKey = $('#ra-list').val();
        if (!rid) { alert('Select role first'); return; }

        $('#btn-save-role-actions').prop('disabled', true);
        $('#role-sort-hint').hide();

        $.getJSON('<?= site_url('hp/master/lead-actions/role-config') ?>', {
            role_id: rid, list_key: listKey
        }, function(resp){
            var $tb = $('#role-action-sortable').empty();

            if (!resp.status || !resp.actions || !resp.actions.length) {
                $tb.append('<tr><td colspan="6" class="text-muted text-center py-3">No actions found.</td></tr>');
                return;
            }

            resp.actions.forEach(function(a){
                $tb.append(
                    '<tr data-action-key="'+ a.action_key +'">' +
                        '<td class="drag-handle"><i class="fa-solid fa-grip-vertical text-muted"></i></td>' +
                        '<td>' +
                            '<input type="hidden" name="action_key[]" value="'+ a.action_key +'">' +
                            '<div class="fw-medium">'+ a.label +'</div>' +
                            '<small class="text-muted">'+ a.action_key +'</small>' +
                        '</td>' +
                        '<td><span class="badge bg-label-'+ (a.type==='toolbar'?'primary':'warning') +'">'+ a.type +'</span></td>' +
                        '<td class="text-center"><input type="checkbox" class="form-check-input" name="enabled['+ a.action_key +']" '+ (a.enabled?'checked':'') +'></td>' +
                        '<td class="text-center"><input type="checkbox" class="form-check-input" name="show_in_toolbar['+ a.action_key +']" '+ (a.show_in_toolbar?'checked':'') +'></td>' +
                        '<td class="text-center"><input type="checkbox" class="form-check-input" name="show_in_row['+ a.action_key +']" '+ (a.show_in_row?'checked':'') +'></td>' +
                    '</tr>'
                );
            });

            $('#btn-save-role-actions').prop('disabled', false);
            $('#role-sort-hint').show();
            initRoleSortable();
        }).fail(function(){ alert('Failed to load actions'); });
    });

    $('#role-action-form').on('submit', function(e){
        e.preventDefault();
        var rid = $('#ra-role').val();
        if (!rid) { alert('Select role first'); return; }

        // Inject sort_order from current DOM order
        $('#role-action-sortable tr[data-action-key]').each(function(i){
            $(this).find('input[name^="sort_order"]').remove();
            $(this).append('<input type="hidden" name="sort_order['+ $(this).data('action-key') +']" value="'+ (i+1) +'">');
        });

        $.post('<?= site_url('hp/master/lead-actions/save-role-config') ?>', $(this).serialize(), function(resp){
            if (resp.status) alert('Saved');
            else alert(resp.message || 'Failed to save');
        }, 'json').fail(function(){ alert('Error while saving'); });
    });

})(jQuery);
</script>

<?= $this->endSection() ?>
