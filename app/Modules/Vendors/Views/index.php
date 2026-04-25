<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
/* ── Filter bar ── */
.vf-bar {
    background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem;
    padding: .65rem .85rem; box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.vf-bar .form-label { font-size: .73rem; color: #667085; margin-bottom: 3px; font-weight: 500; }
.vf-bar .form-control, .vf-bar .form-select { font-size: .8rem; height: 40px; border-radius: 6px; }

/* ── Table ── */
.vt th {
    font-size: .73rem; font-weight: 600; color: #475467;
    text-transform: uppercase; letter-spacing: .3px; white-space: nowrap;
    padding: .55rem .65rem; border-bottom: 2px solid #e5e7eb;
    background: #f9fafb; user-select: none;
}
.vt th.sortable { cursor: pointer; transition: color .15s; }
.vt th.sortable:hover { color: #696cff; }
.vt th .sort-icon { display: inline-block; width: 14px; text-align: center; margin-left: 3px; font-size: .65rem; color: #c0c5cc; vertical-align: middle; }
.vt th.sort-active .sort-icon { color: #696cff; }
.vt td { font-size: .82rem; padding: .5rem .65rem; vertical-align: middle; border-bottom: 1px solid #f2f4f7; }
.vt tbody tr:hover { background: #f8f9fb; }

/* ── Vendor cell ── */
.v-avatar {
    width: 36px; height: 36px; border-radius: 8px;
    background: linear-gradient(135deg, #e0e7ff, #c7d2fe); color: #4338ca;
    display: inline-flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .72rem; flex-shrink: 0;
}
.v-name { font-weight: 600; color: #101828; font-size: .82rem; line-height: 1.2; }
.v-sub { font-size: .72rem; color: #98a2b3; }

/* ── Badges ── */
.badge-status {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 12px; font-size: .7rem; font-weight: 600;
}
.badge-status.on  { background: #ecfdf3; color: #027a48; border: 1px solid #a6f4c5; }
.badge-status.off { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
.badge-status .dot { width: 6px; height: 6px; border-radius: 50%; }
.badge-status.on .dot  { background: #12b76a; }
.badge-status.off .dot { background: #f04438; }
.badge-tag {
    display: inline-block; padding: 2px 8px; border-radius: 10px;
    font-size: .68rem; font-weight: 600; margin-right: 3px; margin-bottom: 2px;
}
.badge-tag-res { background: #eff8ff; color: #175cd3; border: 1px solid #b2ddff; }
.badge-tag-com { background: #f4f3ff; color: #5925dc; border: 1px solid #d9d6fe; }
.badge-yes { background: #ecfdf3; color: #027a48; border: 1px solid #a6f4c5; font-size: .68rem; padding: 2px 8px; border-radius: 10px; font-weight: 600; }
.badge-no  { background: #f2f4f7; color: #667085; border: 1px solid #e5e7eb; font-size: .68rem; padding: 2px 8px; border-radius: 10px; font-weight: 600; }

/* ── Action dropdown ── */
.act-menu-btn {
    width: 30px; height: 30px; border-radius: 6px; border: 1px solid #e5e7eb;
    background: #fff; display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .15s; font-size: .8rem; color: #667085;
}
.act-menu-btn:hover { background: #f2f4f7; color: #344054; }
.dropdown-menu { font-size: .82rem; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,.1); border: 1px solid #e5e7eb; }
.dropdown-menu .dropdown-item { padding: 6px 14px; display: flex; align-items: center; gap: 8px; }
.dropdown-menu .dropdown-item i { width: 16px; text-align: center; font-size: .75rem; }
.dropdown-menu .dropdown-divider { margin: 4px 0; }

/* ── Header ── */
.page-header-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-size: .8rem; font-weight: 600;
    border: 1px solid; transition: all .15s; text-decoration: none; cursor: pointer;
}
.btn-filter { background: #fff; color: #344054; border-color: #d0d5dd; }
.btn-filter:hover, .btn-filter.active { background: #f2f4f7; color: #101828; }
.btn-create { background: #696cff; color: #fff; border-color: #696cff; }
.btn-create:hover { background: #5b5ef0; }
.filter-pill {
    background: #696cff; color: #fff; border-radius: 50%;
    width: 18px; height: 18px; font-size: .6rem; font-weight: 700;
    display: inline-flex; align-items: center; justify-content: center; margin-left: 2px;
}
.result-tag { font-size: .75rem; color: #98a2b3; font-weight: 400; }

/* ── Stat cards ── */
.stat-row { display: flex; gap: 10px; flex-wrap: wrap; }
.stat-card {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
    padding: 10px 18px; position: relative; overflow: hidden;
    min-width: 110px; flex: 0 0 auto; transition: all .15s; cursor: pointer;
}
.stat-card:hover { border-color: #b2ddff; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.stat-card.active { border-color: #696cff; box-shadow: 0 0 0 2px rgba(105,108,255,.15); }
.stat-card .s-count { font-size: 1.2rem; font-weight: 700; line-height: 1; color: #101828; }
.stat-card .s-label { font-size: .68rem; color: #667085; font-weight: 500; text-transform: uppercase; letter-spacing: .3px; margin-top: 2px; }
.stat-card .s-icon { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 1.2rem; opacity: .08; }
.stat-card-total .s-count { color: #344054; }
.stat-card-active .s-count { color: #027a48; }
.stat-card-inactive .s-count { color: #b42318; }

/* ── Offcanvas ── */
.offcanvas#vendorOffcanvas { width: 560px !important; }
@media (max-width: 767.98px) { .offcanvas#vendorOffcanvas { width: 100% !important; } }
.offcanvas-header { border-bottom: 1px solid #e5e7eb; }
.offcanvas .form-label { font-size: .78rem; font-weight: 500; color: #475467; margin-bottom: 3px; }
.offcanvas .form-control, .offcanvas .form-select { font-size: .82rem; }
.offcanvas .required-star { color: #dc3545; }
.offcanvas .field-error { color: #dc3545; font-size: .75rem; margin-top: 2px; display: none; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold"><?= esc($title) ?></h5>
            <div class="text-muted" style="font-size:.8rem">
                Manage vendor companies, API access, and export permissions.
                <span class="result-tag" id="resultCount"></span>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="page-header-btn btn-filter" id="toggleFilters">
                <i class="fa fa-sliders-h"></i> Filters <span class="filter-pill d-none" id="filterCount">0</span>
            </button>
            <button class="page-header-btn btn-create" id="btnAddVendor" type="button">
                <i class="fa fa-plus"></i> Add Vendor
            </button>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="stat-row mb-3" id="statCards">
        <div class="stat-card stat-card-total active" data-filter="all" title="Show all vendors">
            <div class="s-count" id="statTotal">-</div>
            <div class="s-label">Total</div>
            <i class="fas fa-building s-icon"></i>
        </div>
        <div class="stat-card stat-card-active" data-filter="active" title="Active vendors">
            <div class="s-count" id="statActive">-</div>
            <div class="s-label">Active</div>
            <i class="fas fa-check-circle s-icon"></i>
        </div>
        <div class="stat-card stat-card-inactive" data-filter="inactive" title="Inactive vendors">
            <div class="s-count" id="statInactive">-</div>
            <div class="s-label">Inactive</div>
            <i class="fas fa-ban s-icon"></i>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="vf-bar mb-3" id="filterBar" style="display:none">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4 col-md-5 col-sm-6">
                <label class="form-label">Search</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0"><i class="fa fa-search text-muted" style="font-size:.75rem"></i></span>
                    <input type="text" class="form-control border-start-0" id="fSearch" placeholder="Vendor name, city...">
                </div>
            </div>
            <div class="col-lg-2 col-md-3 col-sm-6">
                <label class="form-label">Status</label>
                <select class="form-select" id="fStatus">
                    <option value="">All</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
            <div class="col-lg-auto col-md-12 d-flex gap-2">
                <button class="btn btn-primary" id="applyFilters" style="border-radius:6px;font-size:.8rem;height:34px;padding:0 16px;">
                    <i class="fa fa-search me-1"></i> Search
                </button>
                <button class="btn btn-outline-secondary" id="resetFilters" style="border-radius:6px;font-size:.8rem;height:34px;padding:0 14px;">
                    <i class="fa fa-undo me-1"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card" style="border-radius:.5rem;overflow:hidden;border:1px solid #e5e7eb;">
        <div class="table-responsive">
            <table class="table mb-0 vt">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th class="sortable" data-key="name">Vendor <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th class="sortable" data-key="city">City <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th>Lead Type</th>
                        <th class="text-center">API Access</th>
                        <th class="text-center">Export</th>
                        <th class="sortable" data-key="status">Status <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th style="width:50px"></th>
                    </tr>
                </thead>
                <tbody id="vendorTableBody">
                    <tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading vendors...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ═══ Vendor Offcanvas ═══ -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="vendorOffcanvas">
    <div class="offcanvas-header">
        <div>
            <h6 class="offcanvas-title mb-0" id="ocTitle">Add Vendor</h6>
            <div class="text-muted" style="font-size:.75rem" id="ocSubtitle">Fill in the details below.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="vendorForm" autocomplete="off" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="ocAction" value="Add">
            <input type="hidden" name="id" id="ocId" value="">

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">Vendor Name <span class="required-star">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. SolarPro Pty Ltd">
                    <div class="field-error" data-field="name"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label">City <span class="required-star">*</span></label>
                    <input type="text" name="city" class="form-control form-control-sm" placeholder="e.g. Melbourne">
                    <div class="field-error" data-field="city"></div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Lead Type</label>
                <div class="d-flex flex-wrap gap-3">
                    <?php foreach (config('SiteConfig')->lead_type as $idx => $type): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="lead_type[]" value="<?= esc($type) ?>" id="lt_<?= $idx ?>">
                        <label class="form-check-label" for="lt_<?= $idx ?>"><?= esc($type) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">API Access <span class="required-star">*</span></label>
                    <div class="d-flex gap-3 mt-1">
                        <div class="form-check">
                            <input type="radio" name="api_access" value="No" class="form-check-input" id="api_no" checked>
                            <label class="form-check-label" for="api_no">No</label>
                        </div>
                        <div class="form-check">
                            <input type="radio" name="api_access" value="Yes" class="form-check-input" id="api_yes">
                            <label class="form-check-label" for="api_yes">Yes</label>
                        </div>
                    </div>
                    <div class="field-error" data-field="api_access"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label">Allowed to Export <span class="required-star">*</span></label>
                    <div class="d-flex gap-3 mt-1">
                        <div class="form-check">
                            <input type="radio" name="allowed_to_export" value="No" class="form-check-input" id="exp_no" checked>
                            <label class="form-check-label" for="exp_no">No</label>
                        </div>
                        <div class="form-check">
                            <input type="radio" name="allowed_to_export" value="Yes" class="form-check-input" id="exp_yes">
                            <label class="form-check-label" for="exp_yes">Yes</label>
                        </div>
                    </div>
                    <div class="field-error" data-field="allowed_to_export"></div>
                </div>
            </div>

            <div class="mb-3" id="exportLimitDiv" style="display:none;">
                <label class="form-label">Export Days Limit <span class="required-star">*</span></label>
                <select name="export_days_limit" class="form-select form-select-sm">
                    <option value="">-- Select --</option>
                    <option value="30">30 days</option>
                    <option value="60">60 days</option>
                    <option value="90">90 days</option>
                    <option value="180">180 days</option>
                </select>
                <div class="field-error" data-field="export_days_limit"></div>
            </div>

            <hr class="my-3">

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1" id="btnSave">
                    <i class="fas fa-save me-1"></i> <span id="btnSaveText">Save Vendor</span>
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
$(function(){
    var csrfName  = '<?= csrf_token() ?>';
    var csrfHash  = '<?= csrf_hash() ?>';
    var dataUrl   = '<?= site_url("vendors/datatable") ?>';
    var formUrl   = '<?= site_url("vendors/form_post") ?>';
    var statusUrl = '<?= site_url("vendors/change_status") ?>';

    var allRows = [], sortKey = 'name', sortDir = 'asc';

    var ocEl = document.getElementById('vendorOffcanvas');
    var bsOc = new bootstrap.Offcanvas(ocEl);

    function escHtml(s){ return $('<span>').text(s||'').html(); }

    // ── Toggle filters ──
    $('#toggleFilters').on('click', function(){ $('#filterBar').slideToggle(200); $(this).toggleClass('active'); });

    // ══════════ LOAD VENDORS ══════════
    function loadVendors(){
        var $body = $('#vendorTableBody');
        $body.html('<tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>');

        $.ajax({
            url: dataUrl, type: 'POST',
            data: { search: $('#fSearch').val(), status: $('#fStatus').val(), [csrfName]: csrfHash },
            dataType: 'json',
            success: function(res){
                csrfHash = res[csrfName] || csrfHash;
                if(res.error !== 'No' || !res.rows){ $body.html('<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load</td></tr>'); return; }
                allRows = res.rows;
                updateSummary();
                renderTable();
            },
            error: function(){ $body.html('<tr><td colspan="8" class="text-center py-4 text-danger">Request failed</td></tr>'); }
        });
    }

    // ══════════ RENDER TABLE ══════════
    function renderTable(){
        var rows = sortRows(allRows);
        var $body = $('#vendorTableBody');
        $('#resultCount').text('(' + rows.length + ' vendor' + (rows.length !== 1 ? 's' : '') + ')');

        // Sort icons
        $('.sortable').each(function(){
            var $th = $(this), key = $th.data('key');
            $th.removeClass('sort-active');
            var $icon = $th.find('.sort-icon i');
            if(key === sortKey){ $th.addClass('sort-active'); $icon.attr('class', 'fa fa-sort-' + (sortDir === 'asc' ? 'up' : 'down')); }
            else { $icon.attr('class', 'fa fa-sort'); }
        });

        if(!rows.length){
            $body.html('<tr><td colspan="8" class="text-center py-5 text-muted"><i class="fa fa-building fa-2x d-block mb-2" style="opacity:.3"></i>No vendors found</td></tr>');
            return;
        }

        var html = '';
        rows.forEach(function(v, i){
            var isActive = parseInt(v.status) === 1;
            var initials = (v.name||'').split(/\s+/).map(function(w){ return w[0]||''; }).join('').substring(0,2).toUpperCase();

            // Lead type badges
            var ltHtml = '';
            if(v.lead_type){
                v.lead_type.split(',').forEach(function(t){
                    t = t.trim();
                    if(t) ltHtml += '<span class="badge-tag ' + (t.toLowerCase()==='commercial'?'badge-tag-com':'badge-tag-res') + '">' + escHtml(t) + '</span>';
                });
            }
            if(!ltHtml) ltHtml = '<span class="text-muted" style="font-size:.72rem;">--</span>';

            // Export display
            var expHtml = v.allowed_to_export === 'Yes'
                ? '<span class="badge-yes">Yes</span>' + (v.export_days_limit ? '<br><small class="text-muted" style="font-size:.68rem;">' + v.export_days_limit + ' days</small>' : '')
                : '<span class="badge-no">No</span>';

            html += '<tr>' +
                '<td class="text-muted" style="font-size:.75rem">' + (i+1) + '</td>' +
                '<td>' +
                    '<div class="d-flex align-items-center gap-2">' +
                        '<div class="v-avatar">' + escHtml(initials) + '</div>' +
                        '<div>' +
                            '<div class="v-name">' + escHtml(v.name) + '</div>' +
                            '<div class="v-sub">ID: ' + v.id + '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td>' + escHtml(v.city||'-') + '</td>' +
                '<td>' + ltHtml + '</td>' +
                '<td class="text-center">' + (v.api_access==='Yes' ? '<span class="badge-yes">Yes</span>' : '<span class="badge-no">No</span>') + '</td>' +
                '<td class="text-center">' + expHtml + '</td>' +
                '<td>' +
                    '<span class="badge-status ' + (isActive?'on':'off') + '">' +
                        '<span class="dot"></span> ' + (isActive?'Active':'Inactive') +
                    '</span>' +
                '</td>' +
                '<td>' +
                    '<div class="dropdown">' +
                        '<button class="act-menu-btn" type="button" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>' +
                        '<ul class="dropdown-menu dropdown-menu-end">' +
                            (isActive ? '<li><button class="dropdown-item edit-vendor" data-id="' + v.id + '"><i class="fas fa-pen text-primary"></i> Edit</button></li>' : '') +
                            '<li><hr class="dropdown-divider"></li>' +
                            '<li><button class="dropdown-item toggle-status" data-id="' + v.id + '" data-status="' + v.status + '" data-name="' + escHtml(v.name) + '">' +
                                '<i class="fas fa-' + (isActive?'ban text-danger':'check-circle text-success') + '"></i> ' + (isActive?'Deactivate':'Activate') +
                            '</button></li>' +
                        '</ul>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        });
        $body.html(html);
    }

    function sortRows(rows){
        return rows.slice().sort(function(a,b){
            var va = (a[sortKey]||'').toString().toLowerCase();
            var vb = (b[sortKey]||'').toString().toLowerCase();
            if(sortKey === 'status'){ va = parseInt(a.status)||0; vb = parseInt(b.status)||0; }
            if(sortDir === 'desc') { var tmp = va; va = vb; vb = tmp; }
            return typeof va === 'number' ? va - vb : va.localeCompare(vb);
        });
    }

    // ══════════ SUMMARY ══════════
    function updateSummary(){
        var total = allRows.length, active = 0, inactive = 0;
        allRows.forEach(function(v){ if(parseInt(v.status)===1) active++; else inactive++; });
        $('#statTotal').text(total);
        $('#statActive').text(active);
        $('#statInactive').text(inactive);
        highlightCard();
    }

    function highlightCard(){
        $('.stat-card').removeClass('active');
        var st = $('#fStatus').val();
        if(st==='1') $('.stat-card[data-filter="active"]').addClass('active');
        else if(st==='0') $('.stat-card[data-filter="inactive"]').addClass('active');
        else $('.stat-card[data-filter="all"]').addClass('active');
    }

    function updateFilterBadge(){
        var c = 0;
        if($('#fSearch').val()) c++;
        if($('#fStatus').val() !== '') c++;
        var $p = $('#filterCount');
        c > 0 ? $p.text(c).removeClass('d-none') : $p.addClass('d-none');
    }

    // ══════════ EVENTS ══════════

    // Stat card click
    $(document).on('click', '.stat-card', function(){
        var f = $(this).data('filter');
        $('#fSearch').val(''); $('#fStatus').val('');
        if(f==='active') $('#fStatus').val('1');
        else if(f==='inactive') $('#fStatus').val('0');
        loadVendors();
    });

    // Sort
    $(document).on('click', '.sortable', function(){
        var key = $(this).data('key');
        if(sortKey === key) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
        else { sortKey = key; sortDir = 'asc'; }
        renderTable();
    });

    // Filter
    $('#applyFilters').on('click', function(){ updateFilterBadge(); loadVendors(); });
    $('#resetFilters').on('click', function(){ $('#fSearch').val(''); $('#fStatus').val(''); updateFilterBadge(); loadVendors(); });
    $('#fSearch').on('keypress', function(e){ if(e.which===13){ e.preventDefault(); updateFilterBadge(); loadVendors(); } });

    // ══════════ ADD / EDIT ══════════

    $('#btnAddVendor').on('click', function(){ openForm('Add'); });

    $(document).on('click', '.edit-vendor', function(){
        var id = $(this).data('id');
        var row = allRows.find(function(r){ return parseInt(r.id) === id; });
        if(row) openForm('Edit', row);
    });

    function openForm(action, data){
        var $form = $('#vendorForm')[0];
        $form.reset();
        clearErrors();
        $('#ocAction').val(action);
        $('#ocId').val(data ? data.id : '');
        $('#ocTitle').text(action === 'Edit' ? 'Edit Vendor' : 'Add Vendor');
        $('#ocSubtitle').text(action === 'Edit' ? 'Update vendor details below.' : 'Fill in the details below.');
        $('#btnSaveText').text(action === 'Edit' ? 'Update Vendor' : 'Save Vendor');
        $('#exportLimitDiv').hide();

        if(data){
            $('[name="name"]', '#vendorForm').val(data.name);
            $('[name="city"]', '#vendorForm').val(data.city);

            // Lead type checkboxes
            var types = (data.lead_type||'').split(',').map(function(t){ return t.trim(); });
            $('[name="lead_type[]"]').each(function(){ $(this).prop('checked', types.indexOf($(this).val()) > -1); });

            $('[name="api_access"][value="'+data.api_access+'"]').prop('checked', true);
            $('[name="allowed_to_export"][value="'+data.allowed_to_export+'"]').prop('checked', true);

            if(data.allowed_to_export === 'Yes'){
                $('#exportLimitDiv').show();
                $('[name="export_days_limit"]').val(data.export_days_limit);
            }
        }
        bsOc.show();
    }

    // Export toggle
    $(document).on('change', '[name="allowed_to_export"]', function(){
        $('#exportLimitDiv').toggle($(this).val() === 'Yes');
    });

    // Submit form
    $('#vendorForm').on('submit', function(e){
        e.preventDefault();
        clearErrors();
        var $btn = $('#btnSave').prop('disabled', true);

        var formData = $(this).serialize();
        formData += '&' + csrfName + '=' + encodeURIComponent(csrfHash);

        $.ajax({
            url: formUrl, type: 'POST', data: formData, dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value || csrfHash;
                $btn.prop('disabled', false);
                if(res.error === 'No'){
                    bsOc.hide();
                    show_success_alert(res.message);
                    loadVendors();
                } else {
                    if(res.errors) showErrors(res.errors);
                    else show_error_alert(res.message || 'Failed to save.');
                }
            },
            error: function(){ $btn.prop('disabled', false); show_error_alert('Request failed.'); }
        });
    });

    function clearErrors(){ $('.field-error').text('').hide(); }
    function showErrors(errs){ $.each(errs, function(f, msg){ $('.field-error[data-field="'+f+'"]').text(msg).show(); }); }

    // ══════════ STATUS TOGGLE ══════════
    $(document).on('click', '.toggle-status', function(){
        var id = $(this).data('id'), status = $(this).data('status'), name = $(this).data('name');
        var isActive = parseInt(status) === 1;
        $.confirm({
            title: (isActive ? 'Deactivate' : 'Activate') + ' Vendor',
            content: (isActive ? 'Deactivate' : 'Activate') + ' <b>' + name + '</b>?',
            type: isActive ? 'red' : 'green',
            buttons: {
                confirm: {
                    text: isActive ? '<i class="fas fa-ban me-1"></i> Deactivate' : '<i class="fas fa-check me-1"></i> Activate',
                    btnClass: isActive ? 'btn-danger' : 'btn-success',
                    action: function(){
                        $.post(statusUrl, { id: id, status: status, [csrfName]: csrfHash }, function(res){
                            csrfHash = res.csrf_token_value || csrfHash;
                            if(res.error === 'No'){ show_success_alert(res.message); loadVendors(); }
                            else show_error_alert(res.message || 'Failed');
                        }, 'json');
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    // ── Initial load ──
    loadVendors();
});
</script>

<?= $this->endSection() ?>
