<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">
            <i class="fa-solid fa-bars me-2 text-primary"></i><?= esc($title) ?>
        </h5>
        <a href="<?= base_url('master') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Settings
        </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2">
            <i class="fa-solid fa-circle-check me-1"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Role Selector (shared for both panels) -->
    <div class="card mb-3">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0"><i class="fa-solid fa-user-shield me-2 text-muted"></i>Select Role</h6>
        </div>
        <div class="card-body py-3">
            <div class="d-flex gap-2 align-items-end">
                <div class="flex-grow-1">
                    <label class="form-label fw-medium mb-1">Role / User Group</label>
                    <select id="roleSelect" class="form-select form-select-sm">
                        <option value="">-- Select a role --</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"><?= esc($r['display_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary waves-effect" id="btnLoadRole">
                    <i class="fa-solid fa-arrow-rotate-right me-1"></i> Load
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- LEFT: Menu Order (drag-and-drop) -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header py-2 bg-light">
                    <h6 class="mb-0"><i class="fa-solid fa-arrow-down-up-across-line me-2 text-muted"></i>Menu Order</h6>
                </div>
                <div class="card-body p-0">
                    <div class="text-center text-muted py-5" id="sortEmpty">
                        <i class="fa-solid fa-arrow-down-up-across-line fa-2x mb-3 d-block opacity-50"></i>
                        Select a role to manage menu order.
                    </div>
                    <div id="sortableList" style="display:none;"></div>
                </div>
                <div class="card-footer py-2" id="sortFooter" style="display:none;">
                    <small class="text-muted"><i class="fa-solid fa-up-down-left-right me-1"></i>Drag to reorder. Auto-saves on drop.</small>
                </div>
            </div>
        </div>

        <!-- RIGHT: Role Permissions -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header py-2 d-flex align-items-center justify-content-between" id="permHeader" style="display:none !important;">
                    <h6 class="mb-0" id="permRoleTitle"></h6>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-xs btn-outline-success waves-effect" id="btnCheckAll">
                            <i class="fa-solid fa-check-double me-1"></i> All
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-secondary waves-effect" id="btnUncheckAll">
                            <i class="fa-solid fa-xmark me-1"></i> None
                        </button>
                    </div>
                </div>
                <div class="card-body p-0" id="permBody">
                    <div class="text-center text-muted py-5" id="permEmpty">
                        <i class="fa-solid fa-shield-halved fa-2x mb-3 d-block opacity-50"></i>
                        Select a role to manage sidebar access.
                    </div>
                    <div id="permContent" style="display:none;"></div>
                </div>
                <div class="card-footer py-2 text-end" id="permFooter" style="display:none;">
                    <button type="button" class="btn btn-sm btn-primary waves-effect" id="btnSave" disabled>
                        <i class="fa-solid fa-check me-1"></i> Save Access
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
/* Sort items */
.sort-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: .65rem .85rem;
    border-bottom: 1px solid #f0f0f0;
    background: #fff;
    transition: background .1s;
}
.sort-item:last-child { border-bottom: none; }
.sort-item:hover { background: #f8f9fa; }
.sort-handle { cursor: grab; color: #c0c5cc; font-size: .9rem; width: 16px; text-align: center; }
.sort-handle:active { cursor: grabbing; }
.sort-icon { width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 6px; background: #f1f5f9; color: #64748b; font-size: .85rem; flex-shrink: 0; }
.sortable-ghost { opacity: .3; background: #e8f0fe !important; }
.sortable-chosen { box-shadow: 0 2px 8px rgba(0,0,0,.1); }

/* Permission items */
.perm-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .55rem .85rem;
    border-bottom: 1px solid #f0f0f0;
    transition: background .1s;
}
.perm-item:last-child { border-bottom: none; }
.perm-item:hover { background: #f8f9fa; }
.perm-item.is-child { padding-left: 2.5rem; }
.perm-icon { width: 26px; height: 26px; display: flex; align-items: center; justify-content: center; border-radius: 6px; background: #f1f5f9; color: #64748b; font-size: .8rem; flex-shrink: 0; }
</style>

<script src="<?= base_url('public/assets/vendor/libs/sortablejs/sortable.js') ?>"></script>
<script>
(function($){

    var SortableLib = window.Sortable || null;
    if (!SortableLib && typeof Sortable !== 'undefined') SortableLib = Sortable;

    var currentRoleId = null;
    var sortableInstance = null;

    /* ══════════════════════════════════
       Load both panels for a role
    ══════════════════════════════════ */
    function loadRole(roleId) {
        currentRoleId = roleId;
        loadSortPanel(roleId);
        loadPermPanel(roleId);
    }

    /* ── Sort panel (left) ── */
    function loadSortPanel(roleId) {
        $('#sortableList').hide().empty();
        $('#sortFooter').hide();
        $('#sortEmpty').html('<div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin me-2"></i>Loading...</div>').show();

        $.getJSON('<?= site_url("master/sidebar-menu/load-sort") ?>/' + roleId, function(res){
            if (!res.status) {
                $('#sortEmpty').html('<div class="text-danger text-center py-4"><i class="fa-solid fa-circle-exclamation me-1"></i>' + (res.message || 'Failed') + '</div>');
                return;
            }

            var html = '';
            (res.items || []).forEach(function(item){
                html += '<div class="sort-item" data-key="' + item.key + '">';
                html += '  <div class="sort-handle"><i class="fa-solid fa-grip-vertical"></i></div>';
                html += '  <div class="sort-icon"><i class="' + item.icon + '"></i></div>';
                html += '  <div class="sort-label">';
                html += '    <div class="fw-medium">' + item.label + '</div>';
                if (item.childrenCount > 0) {
                    html += '    <small class="text-muted">' + item.childrenCount + ' sub-items</small>';
                }
                html += '  </div>';
                html += '</div>';
            });

            $('#sortEmpty').hide();
            $('#sortableList').html(html).show();
            $('#sortFooter').show();

            // Init or re-init SortableJS
            if (sortableInstance) sortableInstance.destroy();
            var sortEl = document.getElementById('sortableList');
            if (SortableLib && sortEl) {
                sortableInstance = SortableLib.create(sortEl, {
                    handle: '.sort-handle',
                    animation: 150,
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    onEnd: function(){
                        if (!currentRoleId) return;
                        var order = [];
                        $('#sortableList .sort-item').each(function(){
                            order.push($(this).data('key'));
                        });
                        $.post('<?= site_url("master/sidebar-menu/save-sort") ?>/' + currentRoleId, { order: order }, function(){}, 'json');
                    }
                });
            }
        }).fail(function(){
            $('#sortEmpty').html('<div class="text-danger text-center py-4"><i class="fa-solid fa-circle-exclamation me-1"></i>Failed to load.</div>');
        });
    }

    /* ── Permission panel (right) ── */
    function loadPermPanel(roleId) {
        $('#permContent').hide();
        $('#permEmpty').html('<div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin me-2"></i>Loading...</div>').show();
        $('#permHeader').css('display', 'none');
        $('#permFooter').hide();
        $('#btnSave').prop('disabled', true);

        $.getJSON('<?= site_url("master/sidebar-menu/load-role") ?>/' + roleId, function(res){
            if (!res.status) {
                $('#permEmpty').html('<div class="text-danger text-center py-4"><i class="fa-solid fa-circle-exclamation me-1"></i>' + (res.message || 'Failed') + '</div>');
                return;
            }

            $('#permRoleTitle').html('<i class="fa-solid fa-user-shield me-2 text-primary"></i>' + res.role.display_name);
            $('#permHeader').css('display', '').removeClass('d-none');

            var html = '';
            (res.items || []).forEach(function(item){
                var isChild = item.parent ? ' is-child' : '';
                var iconHtml = item.icon
                    ? '<div class="perm-icon"><i class="' + item.icon + '"></i></div>'
                    : '<div class="perm-icon"><i class="fa-solid fa-minus fa-xs"></i></div>';
                var indent = item.parent ? '<span class="text-muted me-1">&mdash;</span>' : '';

                html += '<div class="perm-item' + isChild + '">';
                html += '  <div class="d-flex align-items-center gap-2">';
                html += '    ' + iconHtml;
                html += '    <div>';
                html += '      <div class="' + (item.parent ? '' : 'fw-medium') + '">' + indent + item.label + '</div>';
                html += '      <code class="small text-muted">' + item.perm + '</code>';
                html += '    </div>';
                html += '  </div>';
                html += '  <div class="form-check form-switch mb-0">';
                html += '    <input type="checkbox" class="form-check-input perm-check" role="switch"';
                html += '           data-perm="' + item.perm + '" ' + (item.checked ? 'checked' : '') + '>';
                html += '  </div>';
                html += '</div>';
            });

            $('#permEmpty').hide();
            $('#permContent').html(html).show();
            $('#permFooter').show();
            $('#btnSave').prop('disabled', false);
        }).fail(function(){
            $('#permEmpty').html('<div class="text-danger text-center py-4"><i class="fa-solid fa-circle-exclamation me-1"></i>Failed to load.</div>');
        });
    }

    /* ══════════════════════════════════
       Event handlers
    ══════════════════════════════════ */
    $('#roleSelect').on('change', function(){
        var id = $(this).val();
        if (id) loadRole(id);
    });

    $('#btnLoadRole').on('click', function(){
        var id = $('#roleSelect').val();
        if (!id) { alert('Select a role first'); return; }
        loadRole(id);
    });

    $('#btnCheckAll').on('click', function(){ $('#permContent .perm-check').prop('checked', true); });
    $('#btnUncheckAll').on('click', function(){ $('#permContent .perm-check').prop('checked', false); });

    $('#btnSave').on('click', function(){
        if (!currentRoleId) return;
        var perms = [];
        $('#permContent .perm-check:checked').each(function(){ perms.push($(this).data('perm')); });

        var $btn = $(this).prop('disabled', true);
        $.ajax({
            url: '<?= site_url("master/sidebar-menu/save-role") ?>/' + currentRoleId,
            type: 'POST',
            data: { perms: perms },
            dataType: 'json',
            success: function(res){
                $btn.prop('disabled', false);
                if (res.status) alert(res.message || 'Saved');
                else alert(res.message || 'Failed to save');
            },
            error: function(){
                $btn.prop('disabled', false);
                alert('Error saving permissions');
            }
        });
    });

})(jQuery);
</script>

<?= $this->endSection() ?>
