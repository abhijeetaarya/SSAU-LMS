<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<?php
$actorIsVendor  = auth()->user()->inGroup('vendor');
$forcedVendorId = auth()->user()->vendor_id ?? 0;
$canManage      = auth()->user()->inGroup('superadmin','manager','vendor');
?>

<style>
/* Filter bar */
.uf-bar {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: .5rem;
    padding: .65rem .85rem;
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.uf-bar .form-label { font-size: .73rem; color: #667085; margin-bottom: 3px; font-weight: 500; }
.uf-bar .form-control, .uf-bar .form-select { font-size: .8rem; height: 40px; border-radius: 6px; }

/* Table */
.ut th {
    font-size: .73rem; font-weight: 600; color: #475467;
    text-transform: uppercase; letter-spacing: .3px; white-space: nowrap;
    padding: .55rem .65rem; border-bottom: 2px solid #e5e7eb;
    background: #f9fafb; user-select: none;
}
.ut th.sortable { cursor: pointer; transition: color .15s; }
.ut th.sortable:hover { color: #696cff; }
.ut th .sort-icon { display: inline-block; width: 14px; text-align: center; margin-left: 3px; font-size: .65rem; color: #c0c5cc; vertical-align: middle; }
.ut th.sort-active .sort-icon { color: #696cff; }
.ut td { font-size: .82rem; padding: .5rem .65rem; vertical-align: middle; border-bottom: 1px solid #f2f4f7; }
.ut tbody tr:hover { background: #f8f9fb; }

/* User cell */
.u-avatar {
    width: 34px; height: 34px; border-radius: 50%;
    background: linear-gradient(135deg, #e0e7ff, #c7d2fe); color: #4338ca;
    display: inline-flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .75rem; flex-shrink: 0;
}
.u-name { font-weight: 600; color: #101828; font-size: .82rem; line-height: 1.2; }
.u-sub { font-size: .72rem; color: #98a2b3; }

/* Badges */
.badge-role {
    display: inline-block; padding: 3px 10px; border-radius: 12px;
    font-size: .7rem; font-weight: 600;
    background: #eff8ff; color: #175cd3; border: 1px solid #b2ddff;
}
.badge-active {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 12px; font-size: .7rem; font-weight: 600;
}
.badge-active.on  { background: #ecfdf3; color: #027a48; border: 1px solid #a6f4c5; }
.badge-active.off { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
.badge-active .dot { width: 6px; height: 6px; border-radius: 50%; }
.badge-active.on .dot  { background: #12b76a; }
.badge-active.off .dot { background: #f04438; }

/* Dropdown actions */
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

/* Header */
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

/* Summary cards */
.summary-row { display: flex; gap: 10px; align-items: stretch; }
.summary-main { display: flex; gap: 10px; flex-shrink: 0; }
.summary-roles-wrap {
    flex: 1 1 0; min-width: 0; overflow: hidden; position: relative;
}
.summary-roles {
    display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px;
    scrollbar-width: thin; scrollbar-color: #d0d5dd transparent;
}
.summary-roles::-webkit-scrollbar { height: 4px; }
.summary-roles::-webkit-scrollbar-thumb { background: #d0d5dd; border-radius: 4px; }
.stat-card {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
    padding: 8px 14px; cursor: pointer; transition: all .15s;
    position: relative; overflow: hidden; white-space: nowrap;
    min-width: 100px;
}
.summary-main .stat-card { flex: 0 0 auto; }
.summary-roles .stat-card { flex: 0 0 auto; }
.stat-card:hover { border-color: #b2ddff; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.stat-card.active { border-color: #696cff; box-shadow: 0 0 0 2px rgba(105,108,255,.15); }
.stat-card .stat-count { font-size: 1.2rem; font-weight: 700; line-height: 1; color: #101828; }
.stat-card .stat-label { font-size: .68rem; color: #667085; font-weight: 500; text-transform: uppercase; letter-spacing: .3px; margin-top: 2px; }
.stat-card .stat-icon { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 1.2rem; opacity: .08; }
.stat-card-total .stat-count { color: #344054; }
.stat-card-active .stat-count { color: #027a48; }
.stat-card-inactive .stat-count { color: #b42318; }
.stat-card-role .stat-count { color: #175cd3; }
.roles-divider { width: 1px; background: #e5e7eb; flex-shrink: 0; margin: 4px 0; }

/* Offcanvas */
.offcanvas#userOffcanvas { width: 780px !important; }
@media (max-width: 767.98px) { .offcanvas#userOffcanvas { width: 100% !important; } }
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
                Manage system users, assign roles, and control account access.
                <span class="result-tag" id="resultCount"></span>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="page-header-btn btn-filter" id="toggleFilters">
                <i class="fa fa-sliders-h"></i> Filters <span class="filter-pill d-none" id="filterCount">0</span>
            </button>
            <?php if ($canManage): ?>
            <button class="page-header-btn btn-create" id="addUserBtn" type="button">
                <i class="fa fa-plus"></i> Add User
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-row mb-3" id="summaryCards">
        <div class="summary-main">
            <div class="stat-card stat-card-total" data-filter="all" title="Show all users">
                <div class="stat-count" id="statTotal">-</div>
                <div class="stat-label">Total</div>
                <i class="fas fa-users stat-icon"></i>
            </div>
            <div class="stat-card stat-card-active" data-filter="active" title="Filter active users">
                <div class="stat-count" id="statActive">-</div>
                <div class="stat-label">Active</div>
                <i class="fas fa-check-circle stat-icon"></i>
            </div>
            <div class="stat-card stat-card-inactive" data-filter="inactive" title="Filter inactive users">
                <div class="stat-count" id="statInactive">-</div>
                <div class="stat-label">Inactive</div>
                <i class="fas fa-ban stat-icon"></i>
            </div>
        </div>
        <div class="roles-divider"></div>
        <div class="summary-roles-wrap">
            <div class="summary-roles" id="roleCards"></div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="uf-bar mb-3" id="filterBar" style="display:none">
        <div class="row g-2 align-items-end">
            <div class="col-lg-3 col-md-4 col-sm-6">
                <label class="form-label">Search</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0"><i class="fa fa-search text-muted" style="font-size:.75rem"></i></span>
                    <input type="text" class="form-control border-start-0" id="fSearch" placeholder="Name, email, phone, alias...">
                </div>
            </div>
            <div class="col-lg-2 col-md-3 col-sm-6">
                <label class="form-label">Role</label>
                <select class="form-select" id="fGroup">
                    <option value="">All Roles</option>
                    <?php foreach ($arGroups as $g): ?>
                    <option value="<?= esc($g['name']) ?>"><?= esc($g['display_name'] ?? ucfirst($g['name'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!$actorIsVendor): ?>
            <div class="col-lg-2 col-md-3 col-sm-6">
                <label class="form-label">Vendor</label>
                <select class="form-select" id="fVendor">
                    <option value="">All Vendors</option>
                    <?php foreach ($vendors as $v): ?>
                    <option value="<?= $v['id'] ?>"><?= esc($v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-lg-2 col-md-2 col-sm-6">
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
            <table class="table mb-0 ut">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th class="sortable" data-key="alias_name">User <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th class="sortable d-none d-md-table-cell" data-key="phone_no">Phone <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th class="sortable d-none d-lg-table-cell" data-key="vendor_name">Vendor <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th class="sortable" data-key="group_name">Role <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th class="sortable" data-key="active">Status <span class="sort-icon"><i class="fa fa-sort"></i></span></th>
                        <th style="width:50px"></th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    <tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading users...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ═══════════ User Offcanvas ═══════════ -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="userOffcanvas">
    <div class="offcanvas-header">
        <div>
            <h6 class="offcanvas-title mb-0" id="offcanvasTitle">Add User</h6>
            <div class="text-muted" style="font-size:.75rem" id="offcanvasSubtitle">Fill in the details below to create a new user account.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="user_form" autocomplete="off" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ocUserId" value="0">
            <input type="hidden" name="old_email" id="ocOldEmail" value="">

            <!-- Row 1: Names -->
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <label class="form-label">First Name <span class="required-star">*</span></label>
                    <input type="text" name="first_name" class="form-control form-control-sm" placeholder="John" maxlength="100">
                    <div class="form-text">Max 100 characters.</div>
                    <div class="field-error" data-field="first_name"></div>
                </div>
                <div class="col-sm-4">
                    <label class="form-label">Last Name <span class="required-star">*</span></label>
                    <input type="text" name="last_name" class="form-control form-control-sm" placeholder="Doe" maxlength="100">
                    <div class="form-text">Max 100 characters.</div>
                    <div class="field-error" data-field="last_name"></div>
                </div>
                <div class="col-sm-4">
                    <label class="form-label">Alias Name <span class="required-star">*</span></label>
                    <input type="text" name="alias_name" class="form-control form-control-sm" placeholder="JDoe" maxlength="100">
                    <div class="form-text">Display name shown across the system. Must be unique.</div>
                    <div class="field-error" data-field="alias_name"></div>
                </div>
            </div>

            <!-- Row 2: Contact -->
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">Email <span class="required-star">*</span></label>
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="john@example.com" maxlength="255">
                    <div class="form-text">Must be a valid email. Used for login and notifications. Must be unique.</div>
                    <div class="field-error" data-field="email"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label">Phone <span class="required-star">*</span></label>
                    <input type="text" name="phone_no" class="form-control form-control-sm only-decimal" placeholder="04XXXXXXXX" maxlength="20">
                    <div class="form-text">Numbers only. Max 20 digits.</div>
                    <div class="field-error" data-field="phone_no"></div>
                </div>
            </div>

            <!-- Row 3: Credentials -->
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">Username <span class="required-star">*</span></label>
                    <input type="text" name="username" class="form-control form-control-sm" placeholder="john.doe" autocomplete="off" maxlength="50">
                    <div class="form-text">Letters, numbers and dots only. 3&ndash;50 characters. Must be unique.</div>
                    <div class="field-error" data-field="username"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label">Password <span class="required-star oc-pw-required">*</span></label>
                    <div class="input-group input-group-sm">
                        <input type="password" name="password" class="form-control" id="ocPassword" autocomplete="new-password" placeholder="Enter password" maxlength="72">
                        <button class="btn btn-outline-secondary" type="button" id="ocTogglePw"><i class="fa fa-eye-slash"></i></button>
                    </div>
                    <div class="form-text" id="ocPwHint">8&ndash;72 characters. Choose a strong password.</div>
                    <div class="field-error" data-field="password"></div>
                </div>
            </div>

            <!-- Row 4: Role & Vendor -->
            <?php if ($actorIsVendor): ?>
            <input type="hidden" name="vendor_id" value="<?= (int) $forcedVendorId ?>">
            <input type="hidden" name="group" value="agent">
            <?php else: ?>
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">Vendor <span class="required-star">*</span></label>
                    <select name="vendor_id" class="form-select form-select-sm">
                        <option value="">Select Vendor</option>
                        <?php foreach (($vendors ?? []) as $v): ?>
                        <option value="<?= esc($v['id']) ?>"><?= esc($v['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">The company this user belongs to.</div>
                    <div class="field-error" data-field="vendor_id"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label">Role <span class="required-star">*</span></label>
                    <select name="group" class="form-select form-select-sm">
                        <option value="">Select Role</option>
                        <?php foreach (($arGroups ?? []) as $g): ?>
                        <option value="<?= esc($g['name']) ?>"><?= esc(ucfirst($g['display_name'] ?? $g['name'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Determines base permissions via the ACL matrix.</div>
                    <div class="field-error" data-field="group"></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Module Access -->
            <?php
            $availableModules = \App\Services\AppSwitcherService::allApps();
            if (!empty($availableModules)):
            ?>
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="fas fa-cubes me-1 text-primary"></i> Module Access</label>
                <div class="d-flex flex-wrap gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" checked disabled>
                        <label class="form-check-label"><i class="fas fa-sun text-warning me-1"></i> Solar <small class="text-muted">(default)</small></label>
                    </div>
                    <?php foreach ($availableModules as $mKey => $mod): ?>
                    <div class="form-check">
                        <input class="form-check-input module-access-check" type="checkbox"
                               name="modules[]" value="<?= esc($mKey) ?>" id="oc_module_<?= esc($mKey) ?>">
                        <label class="form-check-label" for="oc_module_<?= esc($mKey) ?>">
                            <i class="<?= esc($mod['icon']) ?> me-1"></i> <?= esc($mod['label']) ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="form-text">Select which application modules this user can access.</div>
            </div>
            <?php endif; ?>

            <hr class="my-3">

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1" id="btnSave">
                    <i class="fas fa-save me-1"></i> <span id="btnSaveText">Save User</span>
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
$(function(){
    const dataUrl     = '<?= site_url("users/datatable") ?>';
    const storeUrl    = '<?= site_url("users/store") ?>';
    const updateUrl   = '<?= site_url("users/update/") ?>';
    const getUserUrl  = '<?= site_url("users/get/") ?>';
    const profileUrl  = '<?= site_url("user-profile/") ?>';
    const toggleUrl   = '<?= site_url("users/toggle") ?>';
    const resetPwUrl  = '<?= site_url("users/reset-password/") ?>';
    const welcomeUrl  = '<?= site_url("users/send-welcome/") ?>';
    const aclUserUrl  = '<?= site_url("acl/user/") ?>';
    const canManage   = <?= $canManage ? 'true' : 'false' ?>;
    const isVendor    = <?= $actorIsVendor ? 'true' : 'false' ?>;
    let allRows = [], sortKey = 'alias_name', sortDir = 'asc';
    let editingUserId = 0;

    const offcanvasEl = document.getElementById('userOffcanvas');
    const bsOffcanvas = new bootstrap.Offcanvas(offcanvasEl);

    // ── Toggle filters ──
    $('#toggleFilters').on('click', function(){
        $('#filterBar').slideToggle(200);
        $(this).toggleClass('active');
    });

    // ══════════ LOAD USERS ══════════
    function loadUsers(){
        const $body = $('#usersTableBody');
        $body.html('<tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>');

        $.ajax({
            url: dataUrl, type: 'POST',
            data: {
                search: $('#fSearch').val(),
                group: $('#fGroup').val(),
                vendor_id: $('#fVendor').length ? $('#fVendor').val() : '',
                status: $('#fStatus').val(),
                [csrfName]: csrfHash
            },
            dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error !== 'No' || !res.rows){
                    $body.html('<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load</td></tr>');
                    return;
                }
                allRows = res.rows;
                updateFilterBadge();
                updateSummary();
                renderTable();
            },
            error: function(){
                $body.html('<tr><td colspan="7" class="text-center py-4 text-danger">Request failed</td></tr>');
            }
        });
    }

    // ══════════ RENDER TABLE ══════════
    function renderTable(){
        const rows = sortRows(allRows);
        const $body = $('#usersTableBody');
        $('#resultCount').text('(' + rows.length + ' user' + (rows.length !== 1 ? 's' : '') + ')');

        // Sort icons
        $('.sortable').each(function(){
            const $th = $(this), key = $th.data('key');
            $th.removeClass('sort-active');
            const $icon = $th.find('.sort-icon i');
            if(key === sortKey){
                $th.addClass('sort-active');
                $icon.attr('class', 'fa fa-sort-' + (sortDir === 'asc' ? 'up' : 'down'));
            } else {
                $icon.attr('class', 'fa fa-sort');
            }
        });

        if(!rows.length){
            $body.html('<tr><td colspan="7" class="text-center py-5 text-muted"><i class="fa fa-user-slash fa-2x d-block mb-2" style="opacity:.3"></i>No users found</td></tr>');
            return;
        }

        let html = '';
        rows.forEach(function(u, i){
            const initials = ((u.first_name||'')[0]||'').toUpperCase() + ((u.last_name||'')[0]||'').toUpperCase();
            const isActive = parseInt(u.active) === 1;

            html += '<tr>' +
                '<td class="text-muted" style="font-size:.75rem">' + (i+1) + '</td>' +
                '<td>' +
                    '<div class="d-flex align-items-center gap-2">' +
                        '<div class="u-avatar">' + escHtml(initials) + '</div>' +
                        '<div>' +
                            '<div class="u-name">' + escHtml((u.first_name||'')+' '+(u.last_name||'')) + '</div>' +
                            '<div class="u-sub">' + escHtml(u.alias_name||'') + (u.username ? ' &middot; ' + escHtml(u.username) : '') +
                            '<span class="d-inline d-md-none">' + (u.phone_no ? ' &middot; ' + escHtml(u.phone_no) : '') + '</span></div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="d-none d-md-table-cell">' + escHtml(u.phone_no||'-') + '</td>' +
                '<td class="d-none d-lg-table-cell">' + escHtml(u.vendor_name||'-') + '</td>' +
                '<td><span class="badge-role">' + escHtml(u.group_name||'-') + '</span></td>' +
                '<td>' +
                    '<span class="badge-active ' + (isActive?'on':'off') + '">' +
                        '<span class="dot"></span> ' + (isActive?'Active':'Inactive') +
                    '</span>' +
                '</td>' +
                '<td>' +
                    '<div class="dropdown">' +
                        '<button class="act-menu-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="true"><i class="fas fa-ellipsis-v"></i></button>' +
                        '<ul class="dropdown-menu dropdown-menu-end">' +
                            '<li><a class="dropdown-item" href="' + profileUrl + u.id + '"><i class="fas fa-user text-success"></i> View Profile</a></li>' +
                            (canManage ? '<li><button class="dropdown-item edit-user" data-id="' + u.id + '"><i class="fas fa-pencil-alt text-primary"></i> Edit User</button></li>' : '') +
                            (canManage && !isVendor ? '<li><a class="dropdown-item" href="' + aclUserUrl + u.id + '"><i class="fas fa-shield-alt text-secondary"></i> Permissions</a></li>' : '') +
                            (canManage ? '<li><hr class="dropdown-divider"></li>' : '') +
                            (canManage ? '<li><button class="dropdown-item reset-pw" data-id="' + u.id + '" data-name="' + escHtml(u.first_name||'') + '"><i class="fas fa-key text-warning"></i> Reset Password</button></li>' : '') +
                            (canManage ? '<li><button class="dropdown-item send-welcome" data-id="' + u.id + '" data-name="' + escHtml(u.first_name||'') + '"><i class="fas fa-envelope text-info"></i> Send Welcome Email</button></li>' : '') +
                            (canManage ? '<li><hr class="dropdown-divider"></li>' : '') +
                            (canManage ? '<li><button class="dropdown-item toggle-status" data-id="' + u.id + '" data-active="' + (isActive?1:0) + '" data-name="' + escHtml((u.first_name||'')+' '+(u.last_name||'')) + '">' +
                                '<i class="fas fa-' + (isActive?'ban text-danger':'check-circle text-success') + '"></i> ' + (isActive?'Deactivate':'Activate') +
                            '</button></li>' : '') +
                        '</ul>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        });
        $body.html(html);
    }

    function sortRows(rows){
        return rows.slice().sort(function(a,b){
            let va = (a[sortKey]||'').toString().toLowerCase();
            let vb = (b[sortKey]||'').toString().toLowerCase();
            if(sortDir === 'desc') [va, vb] = [vb, va];
            return va.localeCompare(vb);
        });
    }

    function updateFilterBadge(){
        let c = 0;
        if($('#fSearch').val()) c++;
        if($('#fGroup').val()) c++;
        if($('#fVendor').length && $('#fVendor').val()) c++;
        if($('#fStatus').val() !== '') c++;
        const $p = $('#filterCount');
        c > 0 ? $p.text(c).removeClass('d-none') : $p.addClass('d-none');
    }

    // ══════════ SUMMARY STATS ══════════
    function updateSummary(){
        var total = allRows.length;
        var active = 0, inactive = 0;
        var roleCounts = {};

        allRows.forEach(function(u){
            if (parseInt(u.active) === 1) active++; else inactive++;
            var role = (u.group_name || 'unknown').toLowerCase();
            roleCounts[role] = (roleCounts[role] || 0) + 1;
        });

        $('#statTotal').text(total);
        $('#statActive').text(active);
        $('#statInactive').text(inactive);

        // Build role cards dynamically
        var $rc = $('#roleCards');
        $rc.empty();

        var roles = Object.keys(roleCounts).sort();
        roles.forEach(function(role){
            var displayName = role.charAt(0).toUpperCase() + role.slice(1);
            $rc.append(
                '<div class="stat-card stat-card-role" data-filter="role" data-role="' + escHtml(role) + '" title="Filter by ' + escHtml(displayName) + '">' +
                    '<div class="stat-count">' + roleCounts[role] + '</div>' +
                    '<div class="stat-label">' + escHtml(displayName) + '</div>' +
                    '<i class="fas fa-user-tag stat-icon"></i>' +
                '</div>'
            );
        });

        // Highlight the active stat card based on current filter
        highlightActiveCard();
    }

    function highlightActiveCard(){
        $('.stat-card').removeClass('active');
        var status = $('#fStatus').val();
        var group  = $('#fGroup').val();

        if (group) {
            $('.stat-card[data-filter="role"][data-role="' + group.toLowerCase() + '"]').addClass('active');
        } else if (status === '1') {
            $('.stat-card[data-filter="active"]').addClass('active');
        } else if (status === '0') {
            $('.stat-card[data-filter="inactive"]').addClass('active');
        } else {
            $('.stat-card[data-filter="all"]').addClass('active');
        }
    }

    // ── Stat card click → apply filter ──
    $(document).on('click', '.stat-card', function(){
        var filter = $(this).data('filter');

        // Reset filters first
        $('#fSearch').val('');
        $('#fGroup').val('');
        if ($('#fVendor').length) $('#fVendor').val('');
        $('#fStatus').val('');

        if (filter === 'active') {
            $('#fStatus').val('1');
        } else if (filter === 'inactive') {
            $('#fStatus').val('0');
        } else if (filter === 'role') {
            var role = $(this).data('role');
            $('#fGroup').val(role);
        }
        // 'all' leaves everything empty

        loadUsers();
    });

    // ── Sort ──
    $(document).on('click', '.sortable', function(){
        const key = $(this).data('key');
        if(sortKey === key) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
        else { sortKey = key; sortDir = 'asc'; }
        renderTable();
    });

    // ── Filter events ──
    $('#applyFilters').on('click', loadUsers);
    $('#fSearch').on('keydown', function(e){ if(e.key === 'Enter') loadUsers(); });
    $('#resetFilters').on('click', function(){
        $('#fSearch').val(''); $('#fGroup').val('');
        if($('#fVendor').length) $('#fVendor').val('');
        $('#fStatus').val('');
        loadUsers();
    });

    // ══════════ OFFCANVAS: ADD ══════════
    $('#addUserBtn').on('click', function(){
        resetForm();
        editingUserId = 0;
        $('#offcanvasTitle').text('Add User');
        $('#offcanvasSubtitle').text('Fill in the details below to create a new user account.');
        $('#btnSaveText').text('Save User');
        $('.oc-pw-required').show();
        $('#ocPwHint').html('8&ndash;72 characters. Choose a strong password.');
        $('#user_form').attr('action', storeUrl);
        bsOffcanvas.show();
    });

    // ══════════ OFFCANVAS: EDIT ══════════
    $(document).on('click', '.edit-user', function(){
        var id = $(this).data('id');
        resetForm();
        editingUserId = id;
        $('#offcanvasTitle').text('Edit User');
        $('#offcanvasSubtitle').text('Update user details. Leave password blank to keep current.');
        $('#btnSaveText').text('Update User');
        $('.oc-pw-required').hide();
        $('#ocPwHint').html('Leave blank to keep current password. 8&ndash;72 chars if changing.');
        $('#user_form').attr('action', updateUrl + id);

        // Load user data
        $('#btnSave').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Loading...');
        bsOffcanvas.show();

        $.getJSON(getUserUrl + id, function(res){
            if (res.error !== 'No') {
                show_error_alert(res.message || 'Failed to load user.');
                bsOffcanvas.hide();
                return;
            }
            var u = res.user;
            $('#ocUserId').val(u.id);
            $('#ocOldEmail').val(u.email);
            $('#user_form [name="first_name"]').val(u.first_name);
            $('#user_form [name="last_name"]').val(u.last_name);
            $('#user_form [name="alias_name"]').val(u.alias_name);
            $('#user_form [name="email"]').val(u.email);
            $('#user_form [name="username"]').val(u.username);
            $('#user_form [name="phone_no"]').val(u.phone_no);
            $('#user_form [name="vendor_id"]').val(u.vendor_id);
            $('#user_form [name="group"]').val(u.group);

            // Module access checkboxes
            $('.module-access-check').prop('checked', false);
            (u.modules || []).forEach(function(m){
                $('#oc_module_' + m).prop('checked', true);
            });

            $('#btnSave').prop('disabled', false).html('<i class="fas fa-save me-1"></i> <span id="btnSaveText">Update User</span>');
        }).fail(function(){
            show_error_alert('Failed to load user data.');
            bsOffcanvas.hide();
        });
    });

    function resetForm(){
        var $form = $('#user_form');
        $form[0].reset();
        clearFieldErrors();
        $('#ocUserId').val(0);
        $('#ocOldEmail').val('');
        $('#btnSave').prop('disabled', false).html('<i class="fas fa-save me-1"></i> <span id="btnSaveText">Save User</span>');
    }

    function clearFieldErrors(){
        var $form = $('#user_form');
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.field-error').text('').hide();
    }

    // Field label map for human-readable messages
    var fieldLabels = {
        first_name: 'First Name',
        last_name:  'Last Name',
        alias_name: 'Alias Name',
        email:      'Email',
        username:   'Username',
        phone_no:   'Phone',
        password:   'Password',
        vendor_id:  'Vendor',
        group:      'Role'
    };

    function humanizeError(field, msg){
        if (!msg) return '';
        var label = fieldLabels[field] || field;

        // Replace CI default patterns like "The first_name field is required."
        // with "First Name is required."
        msg = msg.replace(/\bThe\s+\S+\s+field\s+/i, label + ' ');

        // Replace underscored field names in the message
        msg = msg.replace(new RegExp('\\b' + field.replace(/_/g, '[_ ]') + '\\b', 'gi'), label);

        // Capitalize first letter
        msg = msg.charAt(0).toUpperCase() + msg.slice(1);

        return msg;
    }

    function showServerErrors(errors){
        clearFieldErrors();

        if (typeof errors === 'object' && errors !== null) {
            var firstField = null;

            $.each(errors, function(field, msg){
                if (!msg) return;

                var friendly = humanizeError(field, msg);

                var $input = $('#user_form [name="' + field + '"]');
                if ($input.length) {
                    $input.addClass('is-invalid');
                    $input.closest('.col-sm-4, .col-sm-6, .mb-3').find('.field-error[data-field="' + field + '"]').text(friendly).show();
                    if (!firstField) firstField = $input;
                }
            });

            // Scroll to first error field within offcanvas
            if (firstField) {
                var $body = $('.offcanvas-body');
                var offset = firstField.closest('.col-sm-4, .col-sm-6, .mb-3').position();
                if (offset) {
                    $body.animate({ scrollTop: $body.scrollTop() + offset.top - 20 }, 200);
                }
                firstField.focus();
            }
        }
    }

    // ── Toggle password visibility ──
    $('#ocTogglePw').on('click', function(){
        var $inp = $('#ocPassword');
        var isPw = $inp.attr('type') === 'password';
        $inp.attr('type', isPw ? 'text' : 'password');
        $(this).find('i').attr('class', isPw ? 'fa fa-eye' : 'fa fa-eye-slash');
    });

    // ══════════ FORM SUBMIT (Server-side validation) ══════════
    $(document).on('submit', '#user_form', function(e){
        e.preventDefault();

        var $btn = $('#btnSave');
        var actionUrl = $('#user_form').attr('action');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');
        clearFieldErrors();

        $.ajax({
            url: actionUrl,
            type: 'POST',
            data: $('#user_form').serialize(),
            dataType: 'json',
            success: function(res){
                // Update CSRF token
                if (res.csrf_token_value) csrfHash = res.csrf_token_value;
                // Update CSRF hidden field in the form
                $('#user_form [name="' + csrfName + '"]').val(res.csrf_token_value || csrfHash);

                if (res.error === 'No') {
                    bsOffcanvas.hide();
                    show_success_alert(res.message || 'User saved successfully.');
                    loadUsers();
                } else {
                    // Server returned validation errors
                    if (res.errors && typeof res.errors === 'object' && Object.keys(res.errors).length > 0) {
                        showServerErrors(res.errors);
                    } else {
                        show_error_alert(res.message || 'Something went wrong.');
                    }
                }
            },
            error: function(xhr){
                var msg = 'Request failed. Please try again.';
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.message) msg = resp.message;
                    if (resp.errors) showServerErrors(resp.errors);
                } catch(e) {}
                show_error_alert(msg);
            },
            complete: function(){
                $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> <span id="btnSaveText">' + (editingUserId ? 'Update' : 'Save') + ' User</span>');
            }
        });
    });

    // ══════════ RESET PASSWORD ══════════
    $(document).on('click', '.reset-pw', function(e){
        e.preventDefault();
        var id = $(this).data('id'), name = $(this).data('name');
        $.confirm({
            icon: 'fa fa-key', theme: 'modern', closeIcon: true, animation: 'scale', type: 'orange',
            title: 'Reset Password',
            content: 'Generate a new temporary password for <strong>' + escHtml(name) + '</strong> and send it via email?',
            buttons: {
                confirm: {
                    text: '<i class="fas fa-key me-1"></i> Reset & Send', btnClass: 'btn-warning',
                    action: function(){
                        appAjax({
                            url: resetPwUrl + id, data: {},
                            onSuccess: function(resp){
                                if(resp.error === 'No') show_success_alert(resp.message);
                                else show_error_alert(resp.message);
                            }
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    // ══════════ SEND WELCOME EMAIL ══════════
    $(document).on('click', '.send-welcome', function(e){
        e.preventDefault();
        var id = $(this).data('id'), name = $(this).data('name');
        $.confirm({
            icon: 'fa fa-envelope', theme: 'modern', closeIcon: true, animation: 'scale', type: 'purple',
            title: 'Send Welcome Email',
            content: 'Send account details and login link to <strong>' + escHtml(name) + '</strong>?',
            buttons: {
                confirm: {
                    text: '<i class="fas fa-paper-plane me-1"></i> Send Email', btnClass: 'btn-primary',
                    action: function(){
                        appAjax({
                            url: welcomeUrl + id, data: {},
                            onSuccess: function(resp){
                                if(resp.error === 'No') show_success_alert(resp.message);
                                else show_error_alert(resp.message);
                            }
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    // ══════════ TOGGLE STATUS ══════════
    $(document).on('click', '.toggle-status', function(e){
        e.preventDefault();
        var id = $(this).data('id'), isActive = parseInt($(this).data('active')) === 1;
        var name = $(this).data('name');
        var action = isActive ? 'deactivate' : 'activate';

        $.confirm({
            icon: isActive ? 'fa fa-ban' : 'fa fa-check-circle',
            theme: 'modern', closeIcon: true, animation: 'scale',
            type: isActive ? 'red' : 'green',
            title: (isActive ? 'Deactivate' : 'Activate') + ' User',
            content: 'Are you sure you want to <b>' + action + '</b> <strong>' + escHtml(name) + '</strong>?' +
                     (isActive ? '<br><small class="text-muted">The user will not be able to log in.</small>' : ''),
            buttons: {
                confirm: {
                    text: '<i class="fas fa-' + (isActive ? 'ban' : 'check-circle') + ' me-1"></i> Yes, ' + (isActive ? 'Deactivate' : 'Activate'),
                    btnClass: isActive ? 'btn-danger' : 'btn-success',
                    action: function(){
                        appAjax({
                            url: toggleUrl, data: { id: id },
                            onSuccess: function(resp){
                                if(resp.error === 'No'){ show_success_alert(resp.message); loadUsers(); }
                                else show_error_alert(resp.message);
                            }
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    // ── Init ──
    loadUsers();
});
</script>

<?php echo $this->endSection();?>
