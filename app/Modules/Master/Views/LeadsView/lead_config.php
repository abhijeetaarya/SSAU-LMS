<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
/* ── Page header ── */
.lc-subtitle { font-size: .8rem; color: #667085; }
.hdr-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-size: .8rem; font-weight: 600;
    border: 1px solid; transition: all .15s; text-decoration: none; cursor: pointer;
}
.hdr-btn-back { background: #fff; color: #344054; border-color: #d0d5dd; }
.hdr-btn-back:hover { background: #f2f4f7; color: #101828; text-decoration: none; }

/* ── Role selector bar ── */
.lc-selector {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
    padding: 16px 22px; box-shadow: 0 1px 4px rgba(0,0,0,.04);
    position: relative;
}
.lc-selector::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, #696cff, #a78bfa); border-radius: 12px 12px 0 0;
}
.lc-selector .form-label { font-size: .72rem; color: #667085; margin-bottom: 4px; font-weight: 600; text-transform: uppercase; letter-spacing: .3px; }
.lc-selector .form-select { font-size: .82rem; height: 40px; border-radius: 8px; border-color: #e5e7eb; }
.lc-selector .form-select:focus { border-color: #696cff; box-shadow: 0 0 0 3px rgba(105,108,255,.1); }
.lc-load-btn {
    height: 40px; border-radius: 8px; font-weight: 600; font-size: .82rem;
    padding: 0 24px; background: #696cff; color: #fff; border: none;
    display: inline-flex; align-items: center; gap: 6px;
    transition: all .15s; cursor: pointer;
}
.lc-load-btn:hover { background: #5b5ef0; }
.lc-role-pill {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 16px; border-radius: 8px; font-size: .78rem; font-weight: 600;
    background: linear-gradient(135deg, #696cff, #8b5cf6); color: #fff;
    box-shadow: 0 2px 8px rgba(105,108,255,.25);
}
.lc-role-pill i { opacity: .7; }

/* ── Stepper ── */
.lc-stepper {
    display: flex; gap: 0; border-radius: 12px; border: 1px solid #e5e7eb;
    background: #fff; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.04);
}
.lc-step {
    flex: 1; text-align: center; padding: 14px 20px; cursor: pointer;
    font-size: .82rem; font-weight: 600; color: #98a2b3;
    transition: all .25s; border-right: 1px solid #e5e7eb;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    user-select: none; position: relative;
}
.lc-step:last-child { border-right: none; }
.lc-step .step-num {
    width: 28px; height: 28px; border-radius: 50%; display: inline-flex;
    align-items: center; justify-content: center; font-size: .72rem;
    font-weight: 700; background: #f2f4f7; color: #98a2b3; transition: all .25s; flex-shrink: 0;
}
.lc-step .step-text { font-size: .78rem; }
.lc-step:hover { background: #f9fafb; color: #475467; }
.lc-step.active { background: #696cff; color: #fff; }
.lc-step.active .step-num { background: rgba(255,255,255,.2); color: #fff; }
.lc-step.active::after {
    content: ''; position: absolute; bottom: -1px; left: 50%; transform: translateX(-50%);
    width: 0; height: 0; border-left: 8px solid transparent; border-right: 8px solid transparent;
    border-top: 6px solid #696cff;
}
.lc-step.completed { color: #027a48; background: #f0fdf4; }
.lc-step.completed .step-num { background: #027a48; color: #fff; }

/* ── Panels ── */
.lc-panel { display: none; animation: lcFade .3s ease; }
.lc-panel.active { display: block; }
@keyframes lcFade { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }

/* ── Section cards ── */
.lc-section {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
    padding: 20px 24px; box-shadow: 0 1px 4px rgba(0,0,0,.03);
}
.lc-section-header {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f2f4f7;
}
.lc-section-title {
    font-size: .8rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .5px; color: #344054; margin: 0;
    display: flex; align-items: center; gap: 8px;
}
.lc-section-title i { color: #696cff; font-size: .85rem; }
.lc-section-hint {
    font-size: .73rem; color: #98a2b3; margin: 0 0 14px 0;
    display: flex; align-items: center; gap: 6px;
}
.lc-section-hint i { color: #d0d5dd; }

/* ── Dual list box ── */
.dual-list-wrap { position: relative; }
.dual-list select {
    font-size: .8rem; border-radius: 10px; border: 1px solid #e5e7eb;
    background: #fff; width: 100%; transition: border-color .15s;
}
.dual-list select:focus { border-color: #696cff; box-shadow: 0 0 0 3px rgba(105,108,255,.1); }
.dual-list select option { padding: 6px 10px; border-bottom: 1px solid #f9fafb; }
.dual-list select option:checked { background: #eff8ff; color: #175cd3; }
.dual-list-label {
    font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .4px;
    color: #475467; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;
}
.dual-list-label i { font-size: .8rem; }
.dual-btn-group { display: flex; flex-direction: column; gap: 6px; }
.dual-btn {
    display: flex; align-items: center; justify-content: center; gap: 5px;
    width: 100%; padding: 8px 12px; border-radius: 8px; font-size: .76rem;
    font-weight: 600; border: 1px solid; cursor: pointer; transition: all .15s;
}
.dual-btn-add { background: #696cff; color: #fff; border-color: #696cff; }
.dual-btn-add:hover { background: #5b5ef0; transform: translateX(2px); }
.dual-btn-remove { background: #fff; color: #b42318; border-color: #fecdca; }
.dual-btn-remove:hover { background: #fef3f2; transform: translateX(-2px); }
.dual-btn-move { background: #fff; color: #344054; border-color: #d0d5dd; }
.dual-btn-move:hover { background: #f2f4f7; }
.dual-divider { width: 100%; height: 1px; background: #e5e7eb; margin: 2px 0; }
.col-count {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 22px; height: 20px; border-radius: 10px;
    font-size: .68rem; font-weight: 700; padding: 0 7px;
}
.col-count-avail { background: #f2f4f7; color: #667085; }
.col-count-sel { background: #eff8ff; color: #175cd3; }

/* ── Sort config ── */
.sort-config {
    padding: 14px 16px; background: #f9fafb; border: 1px solid #f2f4f7;
    border-radius: 10px; margin-bottom: 16px;
}
.sort-config .form-label {
    font-size: .7rem; font-weight: 700; color: #667085; margin-bottom: 4px;
    text-transform: uppercase; letter-spacing: .3px;
}
.sort-config .form-select {
    font-size: .82rem; border-radius: 8px; border: 1px solid #e5e7eb;
}
.sort-config .form-select:focus { border-color: #696cff; box-shadow: 0 0 0 3px rgba(105,108,255,.1); }

/* ── Actions table ── */
.act-tbl { border-collapse: separate; border-spacing: 0; }
.act-tbl th {
    font-size: .7rem; font-weight: 700; color: #475467;
    text-transform: uppercase; letter-spacing: .4px;
    padding: .6rem .75rem; background: #f9fafb; border-bottom: 2px solid #e5e7eb;
    white-space: nowrap;
}
.act-tbl td {
    font-size: .82rem; padding: .6rem .75rem; vertical-align: middle;
    border-bottom: 1px solid #f2f4f7; transition: background .12s;
}
.act-tbl tbody tr:hover { background: #f8f9fb; }
.act-tbl .drag-handle {
    cursor: grab; width: 34px; text-align: center; color: #d0d5dd;
    transition: color .15s;
}
.act-tbl .drag-handle:hover { color: #696cff; }
.act-tbl .drag-handle:active { cursor: grabbing; }
.badge-type {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 12px; font-size: .68rem; font-weight: 600;
}
.badge-toolbar { background: #eff8ff; color: #175cd3; border: 1px solid #b2ddff; }
.badge-row { background: #fffaeb; color: #b54708; border: 1px solid #fedf89; }

/* ── Custom checkbox toggle ── */
.act-tbl .form-check-input { width: 18px; height: 18px; cursor: pointer; border-radius: 4px; }
.act-tbl .form-check-input:checked { background-color: #696cff; border-color: #696cff; }
.act-tbl .form-check-input:focus { box-shadow: 0 0 0 2px rgba(105,108,255,.15); }

.sortable-ghost { opacity: .25; background: #f4f3ff !important; }
.sortable-chosen { background: #fafaff; box-shadow: 0 2px 8px rgba(105,108,255,.1); }

/* ── Master panel ── */
.master-section {
    background: #fefce8; border: 1px solid #fef08a; border-radius: 12px;
    overflow: hidden;
}
.master-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 10px 18px; background: rgba(254,240,138,.3); cursor: pointer;
    transition: background .15s;
}
.master-header:hover { background: rgba(254,240,138,.5); }
.master-header-left {
    display: flex; align-items: center; gap: 8px;
    font-size: .78rem; font-weight: 700; color: #854d0e;
    text-transform: uppercase; letter-spacing: .3px;
}
.master-header-left i.indicator { transition: transform .2s; display: inline-block; font-size: .68rem; }
.master-header[aria-expanded="true"] i.indicator { transform: rotate(90deg); }
.master-body { padding: 14px 18px; }
.am-tbl th {
    font-size: .7rem; font-weight: 700; color: #475467; text-transform: uppercase;
    letter-spacing: .4px; padding: .5rem .65rem; background: rgba(254,240,138,.2);
}
.am-tbl td { font-size: .82rem; padding: .5rem .65rem; vertical-align: middle; border-bottom: 1px solid #fef9c3; }
.am-tbl tbody tr:hover { background: rgba(254,240,138,.15); }
.act-btn-sm {
    width: 28px; height: 28px; border-radius: 6px; border: 1px solid #e5e7eb;
    background: #fff; display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .15s; font-size: .7rem; color: #667085;
}
.act-btn-sm:hover { background: #f2f4f7; color: #344054; }
.act-btn-sm.danger { border-color: #fecdca; color: #f04438; }
.act-btn-sm.danger:hover { background: #fef3f2; }
.master-new-btn {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: .74rem; font-weight: 600; color: #854d0e;
    background: #fef9c3; border: 1px solid #fde047; border-radius: 6px;
    padding: 4px 12px; cursor: pointer; transition: all .15s;
}
.master-new-btn:hover { background: #fde047; }

/* ── Sticky footer ── */
.lc-footer {
    position: sticky; bottom: 0; z-index: 10;
    background: rgba(255,255,255,.96); backdrop-filter: blur(10px);
    border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 24px;
    display: flex; justify-content: space-between; align-items: center;
    box-shadow: 0 -4px 16px rgba(0,0,0,.04);
}
.lc-footer .btn { border-radius: 8px; font-size: .82rem; font-weight: 600; padding: 8px 24px; }

/* ── Empty state ── */
.lc-empty { text-align: center; padding: 50px 20px; color: #98a2b3; }
.lc-empty-icon {
    width: 64px; height: 64px; border-radius: 16px; background: #f2f4f7;
    display: inline-flex; align-items: center; justify-content: center;
    margin-bottom: 14px;
}
.lc-empty-icon i { font-size: 1.5rem; color: #d0d5dd; }
.lc-empty h6 { font-weight: 600; color: #344054; margin-bottom: 4px; font-size: .88rem; }
.lc-empty p { font-size: .82rem; margin: 0; }

/* ── Offcanvas polish ── */
.oc-header {
    border-bottom: 1px solid #e5e7eb; padding: 16px 20px;
    background: #f9fafb;
}
.oc-title { font-size: .88rem; font-weight: 700; color: #344054; display: flex; align-items: center; gap: 8px; }
.oc-title i { color: #696cff; }
</style>

<div class="container-fluid py-3">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold"><i class="fas fa-sliders me-2" style="color:#696cff;"></i>Lead List Configuration</h5>
            <div class="lc-subtitle">Configure visible columns and allowed actions per role and list type.</div>
        </div>
        <a href="<?= site_url('master') ?>" class="hdr-btn hdr-btn-back"><i class="fas fa-arrow-left"></i> Back to Master</a>
    </div>

    <!-- Role + List Selector -->
    <div class="lc-selector mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-3 col-sm-6">
                <label class="form-label">Role</label>
                <select id="selectRole" class="form-select">
                    <option value="">-- Select Role --</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= (int)$r['id'] ?>"><?= esc($r['display_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label">List Type</label>
                <select id="selectListKey" class="form-select">
                    <?php foreach ($listKeys as $k => $label): ?>
                    <option value="<?= esc($k) ?>"><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="button" class="lc-load-btn" id="btnLoad">
                    <i class="fas fa-arrow-rotate-right"></i> Load Configuration
                </button>
            </div>
            <div class="col-auto ms-auto" id="roleBadge" style="display:none;">
                <span class="lc-role-pill" id="roleBadgeText">
                    <i class="fas fa-user-shield"></i> <span></span>
                </span>
            </div>
        </div>
    </div>

    <!-- Content area -->
    <div id="configArea">
        <div class="lc-empty">
            <div class="lc-empty-icon"><i class="fas fa-sliders"></i></div>
            <h6>No Configuration Loaded</h6>
            <p>Select a <b>Role</b> and <b>List Type</b> above, then click <b>Load Configuration</b>.</p>
        </div>
    </div>

    <!-- Action Master Panel (superadmin only) -->
    <?php if (auth()->user()->inGroup('superadmin')): ?>
    <div class="mt-3">
        <div class="master-section">
            <div class="master-header" role="button" data-bs-toggle="collapse" data-bs-target="#masterPanel" aria-expanded="false">
                <div class="master-header-left">
                    <i class="fas fa-chevron-right indicator"></i>
                    <i class="fas fa-cog"></i>
                    Action Master Setup
                    <span class="badge" style="background:#fde047;color:#854d0e;font-size:.65rem;"><?= count($actions) ?> actions</span>
                </div>
                <span class="master-new-btn" id="btnNewAction" onclick="event.stopPropagation();">
                    <i class="fas fa-plus"></i> New Action
                </span>
            </div>
            <div class="collapse" id="masterPanel">
                <div class="master-body">
                    <?php if (empty($actions)): ?>
                    <p class="text-muted text-center py-3 mb-0" style="font-size:.82rem;">No actions defined. Click "New Action" to get started.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 am-tbl">
                            <thead>
                                <tr>
                                    <th style="width:30px;"></th>
                                    <th>Action</th>
                                    <th>Type</th>
                                    <th>Permission</th>
                                    <th style="width:80px;" class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="masterSortable">
                                <?php foreach ($actions as $a): ?>
                                <tr data-am-row='<?= json_encode($a) ?>' data-id="<?= (int)$a['id'] ?>">
                                    <td class="drag-handle"><i class="fas fa-grip-vertical" style="font-size:.72rem;color:#d4b06a;"></i></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($a['icon_class']): ?>
                                            <div style="width:28px;height:28px;border-radius:6px;background:#fef9c3;display:flex;align-items:center;justify-content:center;">
                                                <i class="<?= esc($a['icon_class']) ?>" style="font-size:.78rem;color:#854d0e;"></i>
                                            </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold" style="font-size:.82rem;"><?= esc($a['label']) ?></div>
                                                <code style="font-size:.68rem;color:#98a2b3;"><?= esc($a['action_key']) ?></code>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge-type <?= $a['type'] === 'toolbar' ? 'badge-toolbar' : 'badge-row' ?>"><?= esc($a['type']) ?></span></td>
                                    <td>
                                        <?php if ($a['permission']): ?>
                                        <code style="font-size:.7rem;background:#fef9c3;padding:2px 8px;border-radius:4px;color:#854d0e;"><?= esc($a['permission']) ?></code>
                                        <?php else: ?>
                                        <span class="text-muted" style="font-size:.72rem;">No restriction</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="act-btn-sm js-am-edit" title="Edit"><i class="fas fa-pen" style="font-size:.62rem;"></i></button>
                                            <button type="button" class="act-btn-sm danger js-am-delete" data-id="<?= (int)$a['id'] ?>" data-label="<?= esc($a['label']) ?>" title="Delete"><i class="fas fa-trash-alt" style="font-size:.62rem;"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-muted mt-2" style="font-size:.7rem;"><i class="fas fa-arrows-alt me-1"></i>Drag rows to reorder actions globally. Changes save automatically.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Action Master Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="actionOffcanvas" style="width:440px;">
    <div class="oc-header">
        <div class="d-flex align-items-center justify-content-between">
            <h6 class="oc-title mb-0" id="actionOffcanvasLabel"><i class="fas fa-bolt"></i> New Action</h6>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body px-4 py-3">
        <form id="actionMasterForm">
            <input type="hidden" name="id" id="am-id" value="">

            <div class="mb-3" id="amKeyGroup" style="display:none;">
                <label class="form-label fw-semibold" style="font-size:.76rem;">Action Key</label>
                <div style="background:#f2f4f7;border-radius:8px;padding:10px 14px;">
                    <code id="amKeyDisplay" style="color:#696cff;font-size:.82rem;"></code>
                    <small class="text-muted d-block mt-1" style="font-size:.7rem;">Auto-generated, cannot be changed</small>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.76rem;">Label <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="label" id="am-label" placeholder="e.g. Edit Lead">
                <div class="invalid-feedback" id="err-label"></div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem;">Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="type" id="am-type">
                        <option value="toolbar">Toolbar</option>
                        <option value="row">Row</option>
                    </select>
                    <div class="invalid-feedback" id="err-type"></div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem;">Icon Class</label>
                    <input type="text" class="form-control" name="icon_class" id="am-icon" placeholder="fa-solid fa-pen">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold" style="font-size:.76rem;">Permission</label>
                <select class="form-select" name="permission" id="am-perm">
                    <option value="">-- No permission (always visible) --</option>
                    <?php foreach ($permissions as $key => $p): ?>
                    <option value="<?= esc($key) ?>"><?= ($p['description'] != '' ? esc($p['description']) : esc($key)) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted mt-1 d-block" style="font-size:.7rem;">Leave empty = visible to all roles</small>
            </div>

            <button type="submit" class="btn btn-primary w-100" id="btnSaveAction" style="border-radius:8px;font-weight:600;padding:10px;">
                <i class="fas fa-check me-1"></i> Save Action
            </button>
        </form>
    </div>
</div>

<!-- Template: loaded config -->
<script type="text/html" id="tplConfig">
    <!-- Stepper -->
    <div class="lc-stepper mb-3" id="lcStepper">
        <div class="lc-step active" data-step="1">
            <span class="step-num">1</span>
            <span class="step-text"><i class="fas fa-table-columns me-1"></i>List View Columns</span>
        </div>
        <div class="lc-step" data-step="2">
            <span class="step-num">2</span>
            <span class="step-text"><i class="fas fa-bolt me-1"></i>Allowed Actions</span>
        </div>
    </div>

    <!-- Step 1: Columns -->
    <div class="lc-panel active" data-panel="1">
        <div class="lc-section">
            <div class="lc-section-header">
                <h6 class="lc-section-title"><i class="fas fa-table-columns"></i> Column Configuration</h6>
            </div>

            <div class="sort-config">
                <div class="row g-3">
                    <div class="col-md-5 col-sm-7">
                        <label class="form-label"><i class="fas fa-sort me-1 text-muted"></i>Default Sort Column</label>
                        <select id="sortCol" class="form-select"></select>
                    </div>
                    <div class="col-md-3 col-sm-5">
                        <label class="form-label"><i class="fas fa-arrow-down-short-wide me-1 text-muted"></i>Direction</label>
                        <select id="sortDir" class="form-select">
                            <option value="asc">Ascending</option>
                            <option value="desc">Descending</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row g-3 dual-list">
                <div class="col-md-5">
                    <div class="dual-list-label">
                        <i class="fas fa-layer-group" style="color:#98a2b3;"></i>
                        Available Columns
                        <span class="col-count col-count-avail" id="countAvailable">0</span>
                    </div>
                    <select id="availableCols" multiple size="14"></select>
                </div>
                <div class="col-md-2 d-flex flex-column justify-content-center align-items-center">
                    <div class="dual-btn-group" style="width:100%;max-width:130px;">
                        <button type="button" class="dual-btn dual-btn-add" id="btnAdd"><i class="fas fa-chevron-right"></i> Add</button>
                        <button type="button" class="dual-btn dual-btn-remove" id="btnRemove"><i class="fas fa-chevron-left"></i> Remove</button>
                        <div class="dual-divider"></div>
                        <button type="button" class="dual-btn dual-btn-move" id="btnUp"><i class="fas fa-chevron-up"></i> Move Up</button>
                        <button type="button" class="dual-btn dual-btn-move" id="btnDown"><i class="fas fa-chevron-down"></i> Move Down</button>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="dual-list-label">
                        <i class="fas fa-eye" style="color:#696cff;"></i>
                        Selected Columns
                        <span class="col-count col-count-sel" id="countSelected">0</span>
                    </div>
                    <select id="selectedCols" multiple size="14"></select>
                </div>
            </div>
            <p class="lc-section-hint mt-3"><i class="fas fa-info-circle"></i> Move columns between lists. Use <b>Move Up/Down</b> to reorder visible columns.</p>
        </div>
    </div>

    <!-- Step 2: Actions -->
    <div class="lc-panel" data-panel="2">
        <div class="lc-section">
            <div class="lc-section-header">
                <h6 class="lc-section-title"><i class="fas fa-bolt"></i> Action Visibility</h6>
            </div>
            <p class="lc-section-hint"><i class="fas fa-info-circle"></i> Enable actions for this role. Choose where each action appears — in the toolbar, row menu, or both.</p>
            <div class="table-responsive">
                <table class="table table-sm mb-0 act-tbl">
                    <thead>
                        <tr>
                            <th style="width:34px;"></th>
                            <th>Action</th>
                            <th>Type</th>
                            <th class="text-center" style="width:80px;">Enabled</th>
                            <th class="text-center" style="width:80px;">Toolbar</th>
                            <th class="text-center" style="width:80px;">Row</th>
                        </tr>
                    </thead>
                    <tbody id="actionsSortable"></tbody>
                </table>
            </div>
            <p class="lc-section-hint mt-3"><i class="fas fa-arrows-alt"></i> Drag rows to reorder actions for this role. Order reflects display priority.</p>
        </div>
    </div>

    <!-- Sticky Footer -->
    <div class="lc-footer mt-3">
        <button type="button" class="btn btn-outline-secondary" id="btnPrev" style="display:none;">
            <i class="fas fa-chevron-left me-1"></i> Previous
        </button>
        <div class="ms-auto d-flex gap-2">
            <button type="button" class="btn btn-primary" id="btnNext">
                Next <i class="fas fa-chevron-right ms-1"></i>
            </button>
            <button type="button" class="btn btn-success" id="btnSaveConfig" style="display:none;">
                <i class="fas fa-save me-1"></i> Save Configuration
            </button>
        </div>
    </div>
</script>

<script src="<?= base_url('public/assets/vendor/libs/sortablejs/sortable.js') ?>"></script>
<script>
(function($){

    var baseUrl  = '<?= site_url() ?>';
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';
    var currentStep = 1;
    var loadedRoleId = 0, loadedListKey = '';
    var actionsData = [];

    function csrf(d){ d[csrfName]=csrfHash; return d; }
    function updateCsrf(r){ if(r&&r[csrfName]) csrfHash=r[csrfName]; }
    function esc(s){ return $('<span>').text(s).html(); }

    var SortableLib = window.Sortable || null;

    // ══════════ LOAD CONFIG ══════════

    $('#btnLoad').on('click', loadConfig);
    $('#selectRole').on('change', function(){ if($(this).val()) loadConfig(); });

    function loadConfig(){
        var roleId  = $('#selectRole').val();
        var listKey = $('#selectListKey').val();
        if(!roleId){ show_error_alert('Please select a role.'); return; }

        loadedRoleId  = roleId;
        loadedListKey = listKey;

        var roleName = $('#selectRole option:selected').text().trim();
        var listName = $('#selectListKey option:selected').text().trim();
        $('#roleBadge').show();
        $('#roleBadgeText span').text(roleName + ' \u2014 ' + listName);

        // Insert template
        $('#configArea').html($('#tplConfig').html());
        currentStep = 1;
        updateStepper();

        // Load both
        $.getJSON(baseUrl+'master/lead-config/load-columns/'+roleId+'/'+listKey, function(data){
            populateColumns(data);
        });
        $.getJSON(baseUrl+'master/lead-config/load-actions', { role_id:roleId, list_key:listKey }, function(resp){
            if(resp.status) populateActions(resp.actions);
        });

        bindStepperEvents();
    }

    // ══════════ POPULATE COLUMNS ══════════

    function populateColumns(data){
        var $avail = $('#availableCols').empty();
        var $sel   = $('#selectedCols').empty();

        (data.availableCols||[]).forEach(function(c){
            $avail.append('<option value="'+esc(c.column_key)+'">'+esc(c.label)+' ('+esc(c.column_key)+')</option>');
        });
        (data.selectedCols||[]).forEach(function(c){
            $sel.append('<option value="'+esc(c.column_key)+'">'+esc(c.label)+' ('+esc(c.column_key)+')</option>');
        });

        $('#sortDir').val(data.currentSortDir||'asc');
        syncSortOptions(data.currentSortCol||'');
        updateCounts();
        bindDualListEvents();
    }

    function syncSortOptions(current){
        var $sort = $('#sortCol').empty();
        $sort.append('<option value="">-- none --</option>');
        $('#selectedCols option').each(function(){
            $sort.append('<option value="'+this.value+'"'+(this.value===current?' selected':'')+'>'+$(this).text()+'</option>');
        });
    }

    function updateCounts(){
        $('#countAvailable').text($('#availableCols option').length);
        $('#countSelected').text($('#selectedCols option').length);
    }

    function bindDualListEvents(){
        var avail = document.getElementById('availableCols');
        var sel   = document.getElementById('selectedCols');
        if(!avail||!sel) return;

        $('#btnAdd').off('click').on('click', function(){
            Array.from(avail.selectedOptions).forEach(function(o){ sel.appendChild(o.cloneNode(true)); avail.removeChild(o); });
            syncSortOptions($('#sortCol').val()); updateCounts();
        });
        $('#btnRemove').off('click').on('click', function(){
            Array.from(sel.selectedOptions).forEach(function(o){ avail.appendChild(o.cloneNode(true)); sel.removeChild(o); });
            syncSortOptions($('#sortCol').val()); updateCounts();
        });
        $('#btnUp').off('click').on('click', function(){
            var opts = Array.from(sel.options);
            for(var i=1;i<opts.length;i++){ if(opts[i].selected&&!opts[i-1].selected) sel.insertBefore(opts[i],opts[i-1]); }
            syncSortOptions($('#sortCol').val());
        });
        $('#btnDown').off('click').on('click', function(){
            var opts = Array.from(sel.options);
            for(var i=opts.length-2;i>=0;i--){ if(opts[i].selected&&!opts[i+1].selected) sel.insertBefore(opts[i+1],opts[i]); }
            syncSortOptions($('#sortCol').val());
        });
    }

    // ══════════ POPULATE ACTIONS ══════════

    function populateActions(actions){
        actionsData = actions;
        var $tb = $('#actionsSortable').empty();

        if(!actions||!actions.length){
            $tb.append('<tr><td colspan="6" class="text-center text-muted py-4" style="font-size:.82rem;">No actions defined.</td></tr>');
            return;
        }

        actions.forEach(function(a){
            var iconHtml = a.icon_class
                ? '<div style="width:30px;height:30px;border-radius:8px;background:#f4f3ff;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="'+esc(a.icon_class)+'" style="color:#696cff;font-size:.78rem;"></i></div>'
                : '<div style="width:30px;height:30px;border-radius:8px;background:#f2f4f7;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas fa-cube" style="color:#d0d5dd;font-size:.72rem;"></i></div>';

            $tb.append(
                '<tr data-action-key="'+a.action_key+'">'
                +'<td class="drag-handle"><i class="fas fa-grip-vertical"></i></td>'
                +'<td>'
                +'<input type="hidden" name="action_key[]" value="'+a.action_key+'">'
                +'<div class="d-flex align-items-center gap-2">'
                +iconHtml
                +'<div><div class="fw-semibold" style="font-size:.82rem;">'+esc(a.label)+'</div>'
                +'<code style="font-size:.68rem;color:#98a2b3;">'+esc(a.action_key)+'</code></div>'
                +'</div></td>'
                +'<td><span class="badge-type '+(a.type==='toolbar'?'badge-toolbar':'badge-row')+'">'
                +'<i class="fas '+(a.type==='toolbar'?'fa-bars':'fa-ellipsis-v')+'" style="font-size:.6rem;"></i> '
                +esc(a.type)+'</span></td>'
                +'<td class="text-center"><input type="checkbox" class="form-check-input" name="enabled['+a.action_key+']" '+(a.enabled?'checked':'')+'></td>'
                +'<td class="text-center"><input type="checkbox" class="form-check-input" name="show_in_toolbar['+a.action_key+']" '+(a.show_in_toolbar?'checked':'')+'></td>'
                +'<td class="text-center"><input type="checkbox" class="form-check-input" name="show_in_row['+a.action_key+']" '+(a.show_in_row?'checked':'')+'></td>'
                +'</tr>'
            );
        });

        if(SortableLib){
            var el = document.getElementById('actionsSortable');
            if(el) SortableLib.create(el, { handle:'.drag-handle', animation:150, ghostClass:'sortable-ghost', chosenClass:'sortable-chosen' });
        }
    }

    // ══════════ STEPPER ══════════

    function bindStepperEvents(){
        $(document).off('click.lcStep').on('click.lcStep', '.lc-step', function(){
            var s = $(this).data('step');
            if(s <= currentStep+1) goToStep(s);
        });
        $(document).off('click.lcNext').on('click.lcNext', '#btnNext', function(){ goToStep(currentStep+1); });
        $(document).off('click.lcPrev').on('click.lcPrev', '#btnPrev', function(){ goToStep(currentStep-1); });
        $(document).off('click.lcSave').on('click.lcSave', '#btnSaveConfig', saveConfig);
    }

    function goToStep(step){
        if(step<1||step>2) return;
        if(step>currentStep && currentStep===1){
            if($('#selectedCols option').length===0){
                show_error_alert('Select at least one column before proceeding.');
                return;
            }
        }
        currentStep = step;
        updateStepper();
        $('html,body').animate({scrollTop: $('.lc-stepper').offset().top - 20}, 200);
    }

    function updateStepper(){
        $('.lc-step').each(function(){
            var s = $(this).data('step');
            $(this).removeClass('active completed');
            if(s===currentStep) $(this).addClass('active');
            else if(s<currentStep) $(this).addClass('completed');
        });
        $('.lc-panel').removeClass('active');
        $('.lc-panel[data-panel="'+currentStep+'"]').addClass('active');
        $('#btnPrev').toggle(currentStep>1);
        $('#btnNext').toggle(currentStep<2);
        $('#btnSaveConfig').toggle(currentStep===2);
    }

    // ══════════ SAVE ══════════

    function saveConfig(){
        var $btn = $('#btnSaveConfig');
        var formData = {};
        formData.role_id  = loadedRoleId;
        formData.list_key = loadedListKey;
        formData.sort_col = $('#sortCol').val()||'';
        formData.sort_dir = $('#sortDir').val()||'asc';

        var cols = {};
        $('#selectedCols option').each(function(i){
            cols[this.value] = { column_key:this.value, position:(i+1) };
        });
        formData.cols = cols;

        var actionKeys=[], enabled={}, showToolbar={}, showRow={}, sortOrder={};
        $('#actionsSortable tr[data-action-key]').each(function(i){
            var k = $(this).data('action-key');
            actionKeys.push(k);
            if($(this).find('[name="enabled['+k+']"]').is(':checked')) enabled[k] = 1;
            if($(this).find('[name="show_in_toolbar['+k+']"]').is(':checked')) showToolbar[k] = 1;
            if($(this).find('[name="show_in_row['+k+']"]').is(':checked')) showRow[k] = 1;
            sortOrder[k] = i+1;
        });
        formData.action_key      = actionKeys;
        formData.enabled         = enabled;
        formData.show_in_toolbar = showToolbar;
        formData.show_in_row     = showRow;
        formData.sort_order      = sortOrder;

        $.ajax({
            url: baseUrl+'master/lead-config/save',
            type: 'POST', data: csrf(formData), dataType: 'json',
            beforeSend: function(){ $btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...'); },
            success: function(r){
                updateCsrf(r);
                if(r.error==='No') show_success_alert(r.message);
                else show_error_alert(r.message||'Failed to save.');
            },
            error: function(){ show_error_alert('Something went wrong.'); },
            complete: function(){ $btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i> Save Configuration'); }
        });
    }

    // ══════════ ACTION MASTER CRUD ══════════

    function getOffcanvas(){ return bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('actionOffcanvas')); }

    $('#btnNewAction').on('click', function(){
        resetActionForm();
        $('#actionOffcanvasLabel').html('<i class="fas fa-bolt"></i> New Action');
        $('#amKeyGroup').hide();
        getOffcanvas().show();
    });

    $(document).on('click', '.js-am-edit', function(){
        var d = $(this).closest('tr').data('am-row');
        if(!d) return;
        resetActionForm();
        $('#actionOffcanvasLabel').html('<i class="fas fa-bolt"></i> Edit Action');
        $('#am-id').val(d.id); $('#am-label').val(d.label); $('#am-type').val(d.type);
        $('#am-icon').val(d.icon_class); $('#am-perm').val(d.permission);
        $('#amKeyDisplay').text(d.action_key); $('#amKeyGroup').show();
        getOffcanvas().show();
    });

    $(document).on('click', '.js-am-delete', function(){
        var id = $(this).data('id'), label = $(this).data('label');
        $.confirm({
            title:'Delete Action', content:'Delete "'+label+'"? All role mappings will also be removed.', type:'red',
            buttons:{
                confirm:{ text:'<i class="fas fa-trash-alt me-1"></i> Delete', btnClass:'btn-danger', action:function(){
                    $.post(baseUrl+'master/lead-config/delete-action', csrf({id:id}), function(r){ updateCsrf(r); if(r.status) location.reload(); else show_error_alert(r.message); },'json');
                }},
                cancel:{ text:'Cancel' }
            }
        });
    });

    $('#actionMasterForm').on('submit', function(e){
        e.preventDefault(); clearFormErrors();
        var $btn = $('#btnSaveAction').prop('disabled',true);
        var fd = csrf($(this).serializeArray().reduce(function(o,i){o[i.name]=i.value;return o;},{}));
        $.post(baseUrl+'master/lead-config/save-action', fd, function(r){
            $btn.prop('disabled',false); updateCsrf(r);
            if(r.status){ getOffcanvas().hide(); location.reload(); }
            else if(r.errors) showFormErrors(r.errors);
            else show_error_alert(r.message||'Failed');
        },'json').fail(function(){ $btn.prop('disabled',false); show_error_alert('Error saving action.'); });
    });

    function resetActionForm(){ $('#actionMasterForm')[0].reset(); $('#am-id').val(''); $('#amKeyDisplay').text(''); $('#amKeyGroup').hide(); clearFormErrors(); }
    function clearFormErrors(){ $('#actionMasterForm .is-invalid').removeClass('is-invalid'); $('#actionMasterForm .invalid-feedback').text(''); }
    function showFormErrors(err){ $.each(err, function(f,m){ $('#actionMasterForm [name="'+f+'"]').addClass('is-invalid'); $('#err-'+f).text(m); }); }

    // Master sortable
    var masterSortInst = null;
    $('#masterPanel').on('shown.bs.collapse', function(){
        if(masterSortInst) return;
        var el = document.getElementById('masterSortable');
        if(!SortableLib||!el) return;
        masterSortInst = SortableLib.create(el, {
            handle:'.drag-handle', animation:150, ghostClass:'sortable-ghost',
            onEnd:function(){
                var ids = [];
                $('#masterSortable tr[data-id]').each(function(){ ids.push($(this).data('id')); });
                $.post(baseUrl+'master/lead-config/save-sort', csrf({ids:ids}), function(r){ updateCsrf(r); },'json');
            }
        });
    });

})(jQuery);
</script>

<?= $this->endSection() ?>
