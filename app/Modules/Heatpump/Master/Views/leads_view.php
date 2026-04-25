<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('hp/master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fa-solid fa-table-columns text-primary me-1"></i> HP Lead View Manager
        </h5>
    </div>

    <div class="card">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0"><i class="fa-solid fa-sliders me-2 text-muted"></i>Column Configuration</h6>
        </div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-medium mb-1">Select Role</label>
                    <select id="selectRole" class="form-select form-select-sm">
                        <option value="">-- Select Role --</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= esc($r['id']) ?>"><?= esc($r['display_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-medium mb-1">Select List Type</label>
                    <select id="selectListKey" class="form-select form-select-sm">
                        <option value="">-- Select List --</option>
                        <option value="all_leads">All Leads</option>
                        <option value="sales_leads">Sales Leads</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-sm btn-outline-primary waves-effect" id="btnLoadConfig">
                        <i class="fa-solid fa-arrow-rotate-right me-1"></i> Load
                    </button>
                </div>
            </div>

            <div id="roleColumnConfig" class="mt-4">
                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-table-columns fa-2x mb-3 d-block opacity-50"></i>
                    Select a role and list type to configure columns.
                </div>
            </div>
        </div>
    </div>

</div>

<script>
(function($){

    function syncSortColOptions() {
        var sortSelect = document.getElementById('sortCol');
        var selected   = document.getElementById('selectedCols');
        if (!sortSelect || !selected) return;

        var prev = sortSelect.value || $('#currentSortColValue').val() || '';
        sortSelect.innerHTML = '';

        var optNone = document.createElement('option');
        optNone.value = '';
        optNone.textContent = '-- none --';
        sortSelect.appendChild(optNone);

        Array.from(selected.options).forEach(function(opt) {
            var o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.textContent;
            sortSelect.appendChild(o);
        });

        if (prev) {
            var found = Array.from(sortSelect.options).some(function(o) { return o.value === prev; });
            if (found) sortSelect.value = prev;
        }
    }

    function initRoleViewForm() {
        var form = document.getElementById('roleViewForm');
        if (!form) return;

        var available = document.getElementById('availableCols');
        var selected  = document.getElementById('selectedCols');

        $('#btnAdd').off('click').on('click', function(e) {
            e.preventDefault();
            Array.from(available.selectedOptions).forEach(function(opt) {
                selected.appendChild(opt.cloneNode(true));
                available.removeChild(opt);
            });
            syncSortColOptions();
            updateCounts();
        });

        $('#btnRemove').off('click').on('click', function(e) {
            e.preventDefault();
            Array.from(selected.selectedOptions).forEach(function(opt) {
                available.appendChild(opt.cloneNode(true));
                selected.removeChild(opt);
            });
            syncSortColOptions();
            updateCounts();
        });

        $('#btnUp').off('click').on('click', function(e) {
            e.preventDefault();
            var opts = Array.from(selected.options);
            for (var i = 1; i < opts.length; i++) {
                if (opts[i].selected && !opts[i - 1].selected) {
                    selected.insertBefore(opts[i], opts[i - 1]);
                }
            }
            syncSortColOptions();
        });

        $('#btnDown').off('click').on('click', function(e) {
            e.preventDefault();
            var opts = Array.from(selected.options);
            for (var i = opts.length - 2; i >= 0; i--) {
                if (opts[i].selected && !opts[i + 1].selected) {
                    selected.insertBefore(opts[i + 1], opts[i]);
                }
            }
            syncSortColOptions();
        });

        syncSortColOptions();
        updateCounts();

        $(form).off('submit').on('submit', function(e) {
            e.preventDefault();

            var colsContainer = document.getElementById('colsContainer');
            if (!colsContainer || !selected) return;
            colsContainer.innerHTML = '';

            Array.from(selected.options).forEach(function(opt, index) {
                var key = opt.value;
                $(colsContainer).append(
                    '<input type="hidden" name="cols[' + key + '][column_key]" value="' + key + '">' +
                    '<input type="hidden" name="cols[' + key + '][position]" value="' + (index + 1) + '">'
                );
            });

            var $btn = $(form).find('[type=submit]').prop('disabled', true);

            $.ajax({
                url: "<?= site_url('hp/master/leads-view/save') ?>",
                type: 'POST',
                data: $(form).serialize(),
                dataType: 'json',
                success: function(res) {
                    $btn.prop('disabled', false);
                    if (res.error === 'No') {
                        alert(res.message || 'Saved');
                    } else {
                        alert(res.message || 'Failed to save');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    alert('Request failed');
                }
            });
        });
    }

    function updateCounts() {
        var avail = document.getElementById('availableCols');
        var sel   = document.getElementById('selectedCols');
        if (avail) $('#countAvailable').text(avail.options.length);
        if (sel)   $('#countSelected').text(sel.options.length);
    }

    function loadRoleConfig() {
        var container = document.getElementById('roleColumnConfig');
        var roleId    = $('#selectRole').val();
        var listKey   = $('#selectListKey').val();

        if (!roleId || !listKey) {
            $(container).html('<div class="text-center text-muted py-5"><i class="fa-solid fa-table-columns fa-2x mb-3 d-block opacity-50"></i>Select a role and list type to configure columns.</div>');
            return;
        }

        $(container).html('<div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin me-2"></i>Loading configuration...</div>');

        $.get("<?= site_url('hp/master/leads-view/load-role') ?>/" + roleId + "/" + listKey, function(html) {
            $(container).html(html);
            initRoleViewForm();
        }).fail(function() {
            $(container).html('<div class="alert alert-danger mb-0"><i class="fas fa-exclamation-circle me-1"></i> Failed to load configuration.</div>');
        });
    }

    $('#selectRole, #selectListKey').on('change', loadRoleConfig);
    $('#btnLoadConfig').on('click', loadRoleConfig);

})(jQuery);
</script>

<?= $this->endSection() ?>
