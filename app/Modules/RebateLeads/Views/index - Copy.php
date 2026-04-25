<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<?php
$salesReps        = $salesReps ?? [];
$solarvicStatuses = $solarvicStatuses ?? [];
$rebateTypes      = $rebateTypes ?? [];
$isAdmin          = $isAdmin ?? false;
$isSalesRep       = $isSalesRep ?? false;
?>
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css'); ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css'); ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-fixedheader-bs5/fixedheader.bootstrap5.css'); ?>">
<link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/5.0.2/css/fixedColumns.bootstrap5.min.css">

<style>
:root {
  --rb-bg: #f3f6fb;
  --rb-surface: #ffffff;
  --rb-surface-soft: #f8fafc;
  --rb-border: #e2e8f0;
  --rb-border-strong: #cbd5e1;
  --rb-text-1: #0f172a;
  --rb-text-2: #334155;
  --rb-text-3: #64748b;
  --rb-indigo: #5b5ef4;
  --rb-indigo-deep: #4547e0;
  --rb-indigo-soft: #eef2ff;
  --rb-indigo-mid: #c7d2fe;
  --rb-success: #10b981;
  --rb-success-soft: #dcfce7;
  --rb-warning: #f59e0b;
  --rb-warning-soft: #fef3c7;
  --rb-danger: #ef4444;
  --rb-danger-soft: #fee2e2;
  --rb-sky: #0ea5e9;
  --rb-sky-soft: #e0f2fe;
  --rb-shadow-xs: 0 1px 2px rgba(15, 23, 42, .05);
  --rb-shadow-sm: 0 8px 24px rgba(15, 23, 42, .06);
  --rb-shadow-md: 0 18px 50px rgba(15, 23, 42, .09);
  --rb-r-sm: 10px;
  --rb-r: 14px;
  --rb-r-lg: 18px;
  --rb-r-xl: 24px;
  --rb-pill: 999px;
  --rb-t: .18s cubic-bezier(.4, 0, .2, 1);
}

.container-xxl.container-p-y {
  background:
    radial-gradient(circle at top left, rgba(91, 94, 244, .06), transparent 28%),
    radial-gradient(circle at top right, rgba(14, 165, 233, .05), transparent 24%),
    var(--rb-bg);
}

.rb-shell {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.rb-card {
  border: 1px solid var(--rb-border);
  border-radius: var(--rb-r-xl);
  background: linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,250,252,.96));
  box-shadow: var(--rb-shadow-sm);
}

.rb-page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 10px 16px;
  position: relative;
  overflow: hidden;
}
.rb-page-header::before {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(91,94,244,.08) 0%, transparent 62%);
  pointer-events: none;
}
.rb-title-wrap {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 10px;
}
.rb-title-icon {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--rb-indigo) 0%, #818cf8 100%);
  color: #fff;
  box-shadow: 0 10px 22px rgba(91, 94, 244, .20);
  font-size: .88rem;
}
.rb-title-text h1 {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
  color: var(--rb-text-1);
  letter-spacing: -.02em;
  line-height: 1.15;
}
.rb-title-text p {
  margin: 2px 0 0;
  font-size: .76rem;
  line-height: 1.3;
  color: var(--rb-text-3);
}
.rb-header-actions {
  position: relative;
  z-index: 1;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  justify-content: flex-end;
}
.rb-record-pill {
  display: inline-flex;
  align-items: center;
  min-height: 34px;
  padding: 0 11px;
  border-radius: 12px;
  border: 1px solid rgba(91, 94, 244, .14);
  background: rgba(255,255,255,.88);
  color: var(--rb-text-2);
  font-size: .74rem;
  font-weight: 700;
  box-shadow: var(--rb-shadow-xs);
}
.rb-page-btn {
  min-height: 34px;
  border-radius: 12px !important;
  font-size: .74rem !important;
  font-weight: 700 !important;
  padding: 0 11px !important;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.rb-overview {
  padding: 14px 16px 16px;
}
.rb-section-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 10px;
}
.rb-section-title {
  margin: 0;
  font-size: .94rem;
  font-weight: 800;
  color: var(--rb-text-1);
}
.rb-section-note {
  margin: 2px 0 0;
  font-size: .78rem;
  color: var(--rb-text-3);
}
.rb-status-meta {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 10px;
  border-radius: 999px;
  background: rgba(91, 94, 244, .08);
  color: var(--rb-indigo);
  font-size: .73rem;
  font-weight: 700;
}
.rb-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 8px;
}
.rb-stat-card {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 14px;
  border: 1px solid var(--rb-border);
  background: linear-gradient(180deg, #fff, #f8fafc);
  cursor: pointer;
  transition: transform var(--rb-t), box-shadow var(--rb-t), border-color var(--rb-t), background var(--rb-t);
  user-select: none;
  min-height: 60px;
}
.rb-stat-card:hover {
  transform: translateY(-2px);
  border-color: rgba(91, 94, 244, .30);
  box-shadow: 0 14px 28px rgba(91, 94, 244, .10);
}
.rb-stat-card.active {
  border-color: rgba(91, 94, 244, .45);
  background: linear-gradient(180deg, #eef2ff, #ffffff);
  box-shadow: 0 16px 30px rgba(91, 94, 244, .14);
}
.rb-stat-card--total {
  background: linear-gradient(135deg, var(--rb-indigo) 0%, #6366f1 100%);
  border-color: rgba(69, 71, 224, .42);
  box-shadow: 0 20px 34px rgba(91, 94, 244, .22);
}
.rb-stat-card--total .rb-stat-icon,
.rb-stat-card--total .rb-stat-count,
.rb-stat-card--total .rb-stat-label {
  color: #fff;
}
.rb-stat-card--zero .rb-stat-count {
  color: #cbd5e1;
}
.rb-stat-icon {
  width: 32px;
  height: 32px;
  flex: 0 0 32px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(91, 94, 244, .10);
  color: var(--rb-indigo);
  font-size: .82rem;
}
.rb-stat-card--total .rb-stat-icon {
  background: rgba(255,255,255,.16);
}
.rb-stat-body {
  min-width: 0;
}
.rb-stat-count {
  font-size: 1.1rem;
  line-height: 1;
  font-weight: 800;
  color: var(--rb-text-1);
}
.rb-stat-label {
  margin-top: 3px;
  font-size: .58rem;
  font-weight: 700;
  color: var(--rb-text-3);
  letter-spacing: .02em;
  text-transform: uppercase;
}

.rb-filter-card {
  padding: 14px 16px 16px;
}
.rb-filter-grid {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  gap: 10px;
  align-items: end;
}
.rb-filter-field {
  grid-column: span 4;
}
.rb-filter-field--wide {
  grid-column: span 5;
}
.rb-filter-field--action {
  grid-column: span 3;
}
.rb-filter-label {
  display: inline-block;
  margin-bottom: 5px;
  font-size: .68rem;
  font-weight: 800;
  color: var(--rb-text-3);
  text-transform: uppercase;
  letter-spacing: .05em;
}
.rb-filter-input,
.rb-filter-card .select2-container--default .select2-selection--single,
.rb-filter-card .select2-container--default .select2-selection--multiple {
  min-height: 40px !important;
  border-radius: 12px !important;
  border: 1px solid var(--rb-border) !important;
  background: linear-gradient(180deg, #fff, #f8fafc) !important;
  box-shadow: var(--rb-shadow-xs);
}
.rb-filter-card .select2-container--default .select2-selection--single {
  display: flex !important;
  align-items: center;
  padding: 0 12px !important;
}
.rb-filter-card .select2-container--default .select2-selection--multiple {
  padding: 4px 9px !important;
}
.rb-filter-card .select2-container--default .select2-selection--multiple .select2-selection__choice {
  margin-top: 4px !important;
  border: 0 !important;
  background: var(--rb-indigo-soft) !important;
  color: var(--rb-indigo) !important;
  border-radius: 999px !important;
  padding: 2px 8px !important;
  font-weight: 700;
}
.rb-filter-card .select2-container {
  width: 100% !important;
}
.rb-filter-input {
  font-size: .8rem;
  font-weight: 600;
  color: var(--rb-text-2);
}
.rb-filter-reset {
  width: 100%;
  min-height: 40px;
  border-radius: 12px !important;
  font-size: .78rem !important;
  font-weight: 700 !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.rb-summary-card {
  overflow: hidden;
}
.rb-summary-card.d-none {
  display: none !important;
}
.rb-summary-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 16px 20px;
  border-bottom: 1px solid var(--rb-border);
  background: linear-gradient(180deg, rgba(238,242,255,.72), rgba(255,255,255,.96));
}
.rb-summary-title {
  margin: 0;
  font-size: .96rem;
  font-weight: 800;
  color: var(--rb-text-1);
}
.rb-summary-subtitle {
  margin: 3px 0 0;
  font-size: .8rem;
  color: var(--rb-text-3);
}
.rb-summary-close {
  width: 36px;
  height: 36px;
  border-radius: 12px !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.rb-summary-body {
  padding: 0;
}

.rb-table-card {
  overflow: hidden;
}
.rb-table-head {
  padding: 16px 20px 12px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  border-bottom: 1px solid var(--rb-border);
}
.rb-table-title {
  margin: 0;
  font-size: .98rem;
  font-weight: 800;
  color: var(--rb-text-1);
}
.rb-table-note {
  margin: 3px 0 0;
  font-size: .8rem;
  color: var(--rb-text-3);
}
.rb-table-shell {
  padding: 0;
}
.rb-table-wrap {
  padding: 0 0 4px;
}

.dtfc-left, .dtfc-right,
.dtfc-fixed-left, .dtfc-fixed-right,
.dtfc-fixed-left table, .dtfc-fixed-right table {
  background: var(--rb-surface) !important;
}
.dtfc-top-blocker {
  background: var(--rb-surface) !important;
  z-index: 30;
}

#rebateTable thead th {
  font-size: .72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: var(--rb-text-3);
  white-space: nowrap;
  vertical-align: middle;
  border-bottom: 1px solid var(--rb-border) !important;
  padding: 12px 14px;
  background: #f8fafc;
}
#rebateTable tbody td {
  font-size: .82rem;
  color: var(--rb-text-2);
  padding: 10px 14px;
  vertical-align: middle;
  border-color: rgba(226,232,240,.8);
}
#rebateTable tbody tr {
  transition: background var(--rb-t);
}
#rebateTable tbody tr:hover {
  background: #f8fbff !important;
}
#rebateTable tbody tr.row-overdue {
  background: linear-gradient(180deg, rgba(254,242,242,.76), rgba(255,255,255,.96)) !important;
}
#rebateTable tbody tr.row-overdue:hover {
  background: linear-gradient(180deg, rgba(254,226,226,.84), rgba(255,255,255,.96)) !important;
}
#rebateTable tbody td.dtfc-fixed-left,
#rebateTable thead th.dtfc-fixed-left {
  background: inherit !important;
}

.rb-actions {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex-wrap: nowrap;
}
.rb-actions .btn {
  width: 30px;
  height: 30px;
  padding: 0;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: .75rem;
}

.rb-status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 11px;
  font-size: .72rem;
  font-weight: 800;
  border-radius: 999px;
  cursor: pointer;
  background: #eef2ff;
  color: #4338ca;
  border: 1px solid #c7d2fe;
  transition: var(--rb-t);
  white-space: nowrap;
  box-shadow: var(--rb-shadow-xs);
}
.rb-status-badge:hover {
  background: #ddd6fe;
  border-color: #a78bfa;
  color: #5b21b6;
}
.rb-status-badge.readonly {
  cursor: default;
  opacity: .88;
}
.rb-status-badge.readonly:hover {
  background: #eef2ff;
  border-color: #c7d2fe;
  color: #4338ca;
}

#offcanvasScroll {
  width: 500px !important;
  max-width: 96vw;
}
#offcanvasScroll .offcanvas-header {
  padding: 18px 20px;
  background: linear-gradient(180deg, rgba(238,242,255,.8), rgba(255,255,255,.98));
}
#offcanvasScroll .offcanvas-title {
  font-size: 1rem;
  font-weight: 800;
  color: var(--rb-text-1);
}
#offcanvasScroll .offcanvas-body {
  padding: 20px;
}
#offcanvasScroll .offcanvas-footer {
  padding: 16px 20px !important;
  background: #fff;
}

@media (max-width: 1199.98px) {
  .rb-filter-field,
  .rb-filter-field--wide {
    grid-column: span 6;
  }
  .rb-filter-field--action {
    grid-column: span 12;
  }
}
@media (max-width: 767.98px) {
  .rb-shell {
    gap: 14px;
  }
  .rb-page-header,
  .rb-overview,
  .rb-filter-card,
  .rb-summary-head,
  .rb-table-head {
    padding-left: 14px;
    padding-right: 14px;
  }
  .rb-page-header {
    flex-direction: column;
    align-items: flex-start;
  }
  .rb-title-wrap {
    align-items: flex-start;
  }
  .rb-header-actions {
    width: 100%;
    justify-content: flex-start;
  }
  .rb-header-actions > * {
    flex: 0 0 auto;
  }
  .rb-section-head,
  .rb-table-head,
  .rb-summary-head {
    flex-direction: column;
    align-items: flex-start;
  }
  .rb-filter-grid {
    grid-template-columns: 1fr;
  }
  .rb-filter-field,
  .rb-filter-field--wide,
  .rb-filter-field--action {
    grid-column: span 1;
  }
  .rb-stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .rb-stat-card {
    min-height: 56px;
    padding: 10px;
  }
  .rb-stat-count {
    font-size: 1rem;
  }
  #rebateTable thead th,
  #rebateTable tbody td {
    padding: 8px 10px;
    font-size: .76rem;
  }
}
@media (max-width: 575.98px) {
  .rb-title-wrap {
    align-items: center;
  }
  .rb-title-icon {
    width: 36px;
    height: 36px;
    border-radius: 11px;
  }
  .rb-stats {
    grid-template-columns: 1fr;
  }
  .rb-title-text h1 {
    font-size: .95rem;
  }
  .rb-title-text p {
    font-size: .72rem;
  }
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
  <div class="rb-shell">

    <div class="rb-card rb-page-header">
      <div class="rb-title-wrap">
        <span class="rb-title-icon">
          <i class="fa-solid fa-bolt"></i>
        </span>
        <div class="rb-title-text">
          <h1>Rebate Leads</h1>
          <p>Solar rebate workflow board for applied sale leads pending portal completion.</p>
        </div>
      </div>

      <div class="rb-header-actions">
        <span class="rb-record-pill" id="recordCount">Loading records...</span>
        <?php if ($isAdmin): ?>
          <button class="btn btn-outline-primary rb-page-btn" id="btnSummary">
            <i class="fa-solid fa-chart-pie"></i>Summary
          </button>
          <a href="<?= site_url('rebate-leads/bulk-upload') ?>" class="btn btn-warning rb-page-btn">
            <i class="fa-solid fa-file-arrow-up"></i>Bulk Update
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="rb-card rb-overview">
      <div class="rb-section-head">
        <div>
          <h2 class="rb-section-title">Status Overview</h2>
          <p class="rb-section-note">Click any status card to narrow the rebate list instantly.</p>
        </div>
        <span class="rb-status-meta">
          <i class="fa-solid fa-filter-circle-xmark"></i>
          Tap active card again to clear
        </span>
      </div>

      <div class="rb-stats" id="statusCards">
        <span class="text-muted small py-3">
          <span class="spinner-border spinner-border-sm me-1"></span>Loading...
        </span>
      </div>
    </div>

    <div class="rb-card rb-filter-card">
      <div class="rb-section-head">
        <div>
          <h2 class="rb-section-title">Workspace Filters</h2>
          <p class="rb-section-note">Filter by owner, SolarVIC status, or rebate type without leaving the board.</p>
        </div>
      </div>

      <div class="rb-filter-grid">
        <?php if (!$isSalesRep): ?>
          <div class="rb-filter-field rb-filter-field--wide">
            <label class="rb-filter-label" for="filterSalesRep">Sales Rep</label>
            <select id="filterSalesRep" class="form-select rb-filter-input" multiple>
              <?php foreach ($salesReps as $sr): ?>
                <option value="<?= (int) $sr['id'] ?>"><?= esc($sr['alias_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="rb-filter-field rb-filter-field--wide">
          <label class="rb-filter-label" for="filterStatus">SolarVIC Status</label>
          <select id="filterStatus" class="form-select rb-filter-input" multiple>
            <?php foreach ($solarvicStatuses as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= esc($s['solarvic_status']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if (!empty($rebateTypes)): ?>
          <div class="rb-filter-field">
            <label class="rb-filter-label" for="filterRebateType">Rebate Type</label>
            <select id="filterRebateType" class="form-select rb-filter-input">
              <option value="">All Rebate Types</option>
              <?php foreach ($rebateTypes as $rt): ?>
                <option value="<?= esc($rt['rebate_type'] ?? $rt['id'] ?? '') ?>"><?= esc($rt['rebate_type'] ?? $rt['name'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="rb-filter-field rb-filter-field--action">
          <label class="rb-filter-label">&nbsp;</label>
          <button class="btn btn-outline-secondary rb-filter-reset" id="btnResetFilters" title="Reset Filters">
            <i class="fa-solid fa-rotate-right"></i>Reset Filters
          </button>
        </div>
      </div>
    </div>

    <div class="rb-card rb-summary-card d-none" id="summaryPanel">
      <div class="rb-summary-head">
        <div>
          <h3 class="rb-summary-title"><i class="fa-solid fa-chart-pie me-2 text-primary"></i>Status Summary by Sales Rep</h3>
          <p class="rb-summary-subtitle">Live rebate progress snapshot grouped by owner and SolarVIC status.</p>
        </div>
        <button class="btn btn-outline-secondary rb-summary-close" id="btnCloseSummary">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <div class="rb-summary-body" id="summaryBody"></div>
    </div>

    <div class="rb-card rb-table-card">
      <div class="rb-table-head">
        <div>
          <h3 class="rb-table-title">Active Rebate Queue</h3>
          <p class="rb-table-note">Track uploaded, approved, expiry, and completion work from one rebate-specific table.</p>
        </div>
      </div>
      <div class="rb-table-shell">
        <div class="table-responsive rb-table-wrap">
          <table id="rebateTable" class="table table-sm table-hover align-middle mb-0" style="width:100%;">
            <thead>
              <tr>
                <th style="width:55px;">ID</th>
                <th style="width:90px;" class="text-center">Actions</th>
                <th>Customer</th>
                <th>Contact</th>
                <th>Address</th>
                <th>Sales Rep</th>
                <th>Rebate Type</th>
                <th>SolarVIC ID</th>
                <th>Uploaded</th>
                <th>Approved</th>
                <th>Expiry</th>
                <th>Status</th>
                <th>Last Updated</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="true" tabindex="-1" id="offcanvasScroll">
  <div class="offcanvas-header border-bottom">
    <h6 id="offcanvasScrollLabel" class="offcanvas-title fw-semibold"></h6>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <div id="offcanvas_body"></div>
  </div>
  <div class="offcanvas-footer border-top d-flex gap-2 justify-content-end">
    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="offcanvas">Cancel</button>
    <button type="submit" class="btn btn-primary btn-sm" id="offcanvas_submit">
      <i class="fa-solid fa-check me-1"></i>Save Changes
    </button>
  </div>
</div>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="https://cdn.datatables.net/fixedcolumns/5.0.2/js/fixedColumns.bootstrap5.min.js"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>

<script>
$(function(){
    var DT_URL      = '<?= site_url("rebate-leads/datatable") ?>';
    var STATUS_URL  = '<?= site_url("rebate-leads/status-counts") ?>';
    var SUMMARY_URL = '<?= site_url("rebate-leads/summary") ?>';
    var activeStatusFilter = null;

    if ($.fn.select2) {
        $('#filterSalesRep').select2({
            placeholder: 'Filter by sales rep',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true
        });
        $('#filterStatus').select2({
            placeholder: 'Filter by SolarVIC status',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true
        });
    }

    var dt = AppDataTable.init('#rebateTable', {
        processing: true,
        serverSide: true,
        responsive: false,
        fixedHeader: true,
        scrollX: true,
        fixedLeft: 2,
        tabletFixedLeft: 2,
        mobileFixedLeft: 0,
        ajax: {
            url: DT_URL,
            type: 'POST',
            data: function(d) {
                d.filter_salesrep   = $('#filterSalesRep').val() || [];
                d.filter_status     = $('#filterStatus').val() || [];
                d.filter_rebatetype = $('#filterRebateType').val() || '';
                if (activeStatusFilter) d.filter_status = [activeStatusFilter];
            }
        },
        columnDefs: [
            { targets: [0, 1], orderable: false, searchable: false },
            { targets: [3, 4], visible: true, className: 'd-none d-lg-table-cell' }
        ],
        order: [[12, 'desc']],
        pageLength: 25,
        autoWidth: false,
        createdRow: function(row) {
            var $lastCol = $(row).find('td:last-child');
            if ($lastCol.find('.badge.bg-danger').length) {
                $(row).addClass('row-overdue');
            }
        },
        drawCallback: function() {
            var info = this.api().page.info();
            var text = info.recordsDisplay.toLocaleString() + ' record' + (info.recordsDisplay !== 1 ? 's' : '');
            if (info.recordsTotal !== info.recordsDisplay) {
                text += ' of ' + info.recordsTotal.toLocaleString();
            }
            $('#recordCount').text(text);
        }
    });

    $('#filterSalesRep, #filterStatus, #filterRebateType').on('change', function(){
        activeStatusFilter = null;
        $('.rb-stat-card').removeClass('active');
        dt.draw();
    });

    $('#btnResetFilters').on('click', function(){
        activeStatusFilter = null;
        $('.rb-stat-card').removeClass('active');
        $('#filterSalesRep').val(null).trigger('change');
        $('#filterStatus').val(null).trigger('change');
        $('#filterRebateType').val('').trigger('change');
        dt.draw();
    });

    function loadStatusCards() {
        $.getJSON(STATUS_URL, function(res) {
            var html = '';
            (res.statuses || []).forEach(function(s) {
                var zeroCls = s.count === 0 ? ' rb-stat-card--zero' : '';
                html += '<div class="rb-stat-card' + zeroCls + '" data-status-id="' + s.id + '" title="Click to filter by ' + escHtml(s.name) + '">'
                    + '<span class="rb-stat-icon"><i class="fa-solid fa-bolt"></i></span>'
                    + '<div class="rb-stat-body">'
                    + '<div class="rb-stat-count">' + s.count + '</div>'
                    + '<div class="rb-stat-label">' + escHtml(s.name) + '</div>'
                    + '</div>'
                    + '</div>';
            });
            html += '<div class="rb-stat-card rb-stat-card--total" data-status-id="" title="Show all">'
                + '<span class="rb-stat-icon"><i class="fa-solid fa-layer-group"></i></span>'
                + '<div class="rb-stat-body">'
                + '<div class="rb-stat-count">' + (res.total || 0) + '</div>'
                + '<div class="rb-stat-label">Total</div>'
                + '</div>'
                + '</div>';
            $('#statusCards').html(html);
        });
    }
    loadStatusCards();

    $(document).on('click', '.rb-stat-card', function(){
        var statusId = $(this).data('status-id');
        $('.rb-stat-card').removeClass('active');

        if (statusId && statusId !== activeStatusFilter) {
            activeStatusFilter = statusId;
            $(this).addClass('active');
            $('#filterStatus').val([String(statusId)]).trigger('change.select2');
        } else {
            activeStatusFilter = null;
            $('#filterStatus').val(null).trigger('change.select2');
        }
        dt.draw();
    });

    $('#btnSummary').on('click', function(){
        var $panel = $('#summaryPanel');
        if ($panel.hasClass('d-none')) {
            $panel.removeClass('d-none');
            $('#summaryBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span></div>');
            $.post(SUMMARY_URL, function(html){ $('#summaryBody').html(html); });
        } else {
            $panel.addClass('d-none');
        }
    });
    $('#btnCloseSummary').on('click', function(){ $('#summaryPanel').addClass('d-none'); });

    $(document).on('click', '.js-change-status', function(e){
        e.preventDefault();
        var id = $(this).data('id');
        var currentStatus = $(this).data('status');

        $.getJSON('<?= site_url("rebate-leads/solarvic-statuses") ?>', function(statuses){
            var opts = '';
            statuses.forEach(function(s){
                var sel = (parseInt(s.id) === parseInt(currentStatus)) ? ' selected' : '';
                opts += '<option value="' + s.id + '"' + sel + '>' + escHtml(s.solarvic_status) + '</option>';
            });

            $.confirm({
                title: 'Update SolarVIC Status',
                content: '<label class="form-label small text-muted mb-1">Select new status</label>'
                    + '<select id="jcStatusSel" class="form-select form-select-sm">' + opts + '</select>',
                type: 'blue',
                columnClass: 'col-md-4 col-lg-3',
                buttons: {
                    save: { text: '<i class="fa-solid fa-check me-1"></i>Update', btnClass: 'btn-primary', action: function(){
                        var newStatus = this.$content.find('#jcStatusSel').val();
                        $.post('<?= site_url("rebate-leads/update-status") ?>', { lead_id: id, status_id: newStatus }, function(res){
                            if (res.error === 'No') { show_success_alert(res.message); dt.draw(false); loadStatusCards(); }
                            else show_error_alert(res.message);
                        }, 'json');
                    }},
                    cancel: { text: 'Cancel' }
                }
            });
        });
    });

    $(document).on('click', '.js-edit-fields', function(){
        var $btn     = $(this);
        var leadId   = $btn.data('id');
        var vic      = $btn.data('vic') || '';
        var uploaded = $btn.data('uploaded') || '';
        var approved = $btn.data('approved') || '';
        var expiry   = $btn.data('expiry') || '';

        var formHtml = '<form id="offcanvas_form" action="<?= site_url("rebate-leads/update-fields") ?>" method="post">'
            + '<input type="hidden" name="lead_id" value="' + leadId + '">'
            + '<div class="row g-3">'
            + '<div class="col-12">'
            + '  <label class="form-label small fw-semibold">SolarVIC ID</label>'
            + '  <input type="text" name="solar_vic_id" class="form-control form-control-sm" value="' + escHtml(vic) + '" placeholder="Enter SolarVIC ID">'
            + '</div>'
            + '<div class="col-sm-6">'
            + '  <label class="form-label small fw-semibold">Date Uploaded</label>'
            + '  <input type="text" name="date_uploaded" class="form-control form-control-sm js-date" value="' + escHtml(uploaded) + '" placeholder="Select date">'
            + '</div>'
            + '<div class="col-sm-6">'
            + '  <label class="form-label small fw-semibold">Approved Date</label>'
            + '  <input type="text" name="rebate_approved_date" class="form-control form-control-sm js-date" value="' + escHtml(approved) + '" placeholder="Select date">'
            + '</div>'
            + '<div class="col-sm-6">'
            + '  <label class="form-label small fw-semibold">Rebate Expiry</label>'
            + '  <input type="text" name="rebate_expiry_date" class="form-control form-control-sm js-date" value="' + escHtml(expiry) + '" placeholder="Select date">'
            + '</div>'
            + '</div>'
            + '</form>';

        $('#offcanvasScrollLabel').text('Edit Rebate - Lead #' + leadId);
        $('#offcanvas_body').html(formHtml);
        $('#offcanvas_submit').show().prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i>Save Changes');

        setTimeout(function(){
            $('#offcanvas_body .js-date').each(function(){
                if (this._flatpickr) this._flatpickr.destroy();
                flatpickr(this, { dateFormat: 'd-M-Y', allowInput: true });
                var val = $(this).val();
                if (val && val.match(/^\d{4}-\d{2}-\d{2}$/)) {
                    this._flatpickr.setDate(val, true);
                }
            });
        }, 50);

        var bsOc = bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('offcanvasScroll'));
        bsOc.show();
    });

    $(document).off('click.rbEdit', '#offcanvas_submit').on('click.rbEdit', '#offcanvas_submit', function(){
        var $form = $('#offcanvas_body form#offcanvas_form');
        if (!$form.length) return;

        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            type: 'POST',
            url: $form.attr('action'),
            data: $form.serialize(),
            dataType: 'json',
            success: function(res){
                if (res.error === 'No') {
                    var bsOc = bootstrap.Offcanvas.getInstance(document.getElementById('offcanvasScroll'));
                    if (bsOc) bsOc.hide();
                    show_success_alert(res.message || 'Saved.');
                    dt.draw(false);
                } else {
                    show_error_alert(res.message || 'Failed.');
                }
            },
            error: function(){ show_error_alert('Request failed.'); },
            complete: function(){ $btn.prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i>Save Changes'); }
        });

        return false;
    });

    $(document).on('click', '.js-mark-completed', function(){
        var id = $(this).data('id');
        $.confirm({
            title: 'Mark Rebate Completed',
            content: 'This rebate will be marked as completed and removed from the active list.',
            type: 'green',
            columnClass: 'col-md-4 col-lg-3',
            buttons: {
                confirm: { text: '<i class="fa-solid fa-check-double me-1"></i>Complete', btnClass: 'btn-success', action: function(){
                    $.post('<?= site_url("rebate-leads/mark-completed") ?>', { lead_id: id }, function(res){
                        if (res.error === 'No') { show_success_alert(res.message); dt.draw(false); loadStatusCards(); }
                        else show_error_alert(res.message);
                    }, 'json');
                }},
                cancel: { text: 'Cancel' }
            }
        });
    });
});
</script>
<?php echo $this->endSection(); ?>
