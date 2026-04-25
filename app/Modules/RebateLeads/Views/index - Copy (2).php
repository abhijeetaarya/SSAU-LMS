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
  --rb-surface: #ffffff;
  --rb-surface-soft: #f8fafc;
  --rb-border: #e4e9f0;
  --rb-text-1: #0d1117;
  --rb-text-2: #3d4a5c;
  --rb-text-3: #7b8fa6;
  --rb-indigo: #5b5ef4;
  --rb-indigo-soft: #eef0ff;
  --rb-indigo-mid: #c7c9fc;
  --rb-red-soft: #fef2f2;
  --rb-red-hover: #fee2e2;
  --rb-shadow-xs: 0 1px 2px rgba(13,17,23,.04);
  --rb-shadow-sm: 0 1px 3px rgba(13,17,23,.07), 0 1px 2px rgba(13,17,23,.04);
  --rb-shadow-md: 0 6px 18px rgba(13,17,23,.08), 0 2px 6px rgba(13,17,23,.04);
  --rb-r-sm: 8px;
  --rb-r: 10px;
  --rb-r-lg: 14px;
  --rb-r-xl: 18px;
  --rb-r-pill: 50px;
  --rb-t: .15s cubic-bezier(.4,0,.2,1);
}

.rb-stack {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.rb-card {
  background: var(--rb-surface);
  border: 1px solid var(--rb-border);
  border-radius: var(--rb-r-xl);
  box-shadow: var(--rb-shadow-sm);
}

.leads-page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 15px;
  padding: 0px 15px;
  background: var(--rb-surface);
  border-radius: var(--rb-r-xl);
  border: 1px solid var(--rb-border);
  box-shadow: var(--rb-shadow-sm);
  position: relative;
  overflow: visible;
  z-index: 6;
}
.leads-page-header::before {
  content: '';
  position: absolute;
  inset: 0 0 0 0;
  background: linear-gradient(135deg, rgba(91,94,244,.08) 0%, transparent 60%);
  pointer-events: none;
  border-radius: inherit;
  opacity: .6;
}
.leads-page-header::after {
  content: '';
  position: absolute;
  top: -40px;
  right: -40px;
  width: 180px;
  height: 180px;
  background: radial-gradient(circle, rgba(91,94,244,.07) 0%, transparent 70%);
  pointer-events: none;
}
.leads-page-title {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 1.18rem;
  font-weight: 700;
  color: var(--rb-text-1);
  letter-spacing: -.02em;
  position: relative;
}
.leads-page-title .badge {
  font-size: .62rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: var(--rb-r-pill);
  background: var(--rb-indigo-soft);
  color: var(--rb-indigo);
  border: 1px solid var(--rb-indigo-mid);
  letter-spacing: .02em;
  vertical-align: middle;
}
.leads-page-title-icon {
  width: 38px;
  height: 38px;
  border-radius: var(--rb-r);
  background: linear-gradient(135deg, var(--rb-indigo) 0%, #818cf8 100%);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 1.05rem;
  box-shadow: 0 2px 8px rgba(91,94,244,.30);
  flex-shrink: 0;
}
.rb-page-subtitle {
  margin: 2px 0 0 48px;
  font-size: .82rem;
  color: var(--rb-text-3);
}
.rb-header-actions {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.rb-record-pill {
  min-height: 36px;
  padding: 0 12px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  border: 1px solid rgba(91,94,244,.16);
  background: rgba(255,255,255,.92);
  color: var(--rb-text-2);
  font-size: .78rem;
  font-weight: 700;
  box-shadow: var(--rb-shadow-xs);
}
.rb-head-btn {
  min-height: 36px;
  padding: 0 12px !important;
  border-radius: 12px !important;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-size: .76rem !important;
  font-weight: 700 !important;
}

.rb-overview-card,
.rb-filter-card,
.rb-summary-card,
.rb-table-card {
  padding: 14px 16px;
}
.rb-section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
}
.rb-section-title {
  margin: 0;
  font-size: .98rem;
  font-weight: 700;
  color: var(--rb-text-1);
}
.rb-section-note {
  margin: 2px 0 0;
  font-size: .76rem;
  color: var(--rb-text-3);
}
.rb-status-meta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 10px;
  border-radius: var(--rb-r-pill);
  background: rgba(91,94,244,.08);
  color: var(--rb-indigo);
  font-size: .72rem;
  font-weight: 700;
}

.rb-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(142px, 1fr));
  gap: 8px;
}
.rb-stat-card {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 58px;
  padding: 10px 12px;
  border-radius: 14px;
  border: 1px solid var(--rb-border);
  background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
  cursor: pointer;
  transition: var(--rb-t);
}
.rb-stat-card:hover {
  border-color: rgba(91,94,244,.28);
  box-shadow: 0 10px 24px rgba(91,94,244,.10);
  transform: translateY(-1px);
}
.rb-stat-card.active {
  border-color: rgba(91,94,244,.44);
  background: linear-gradient(180deg, #eef2ff 0%, #ffffff 100%);
  box-shadow: 0 12px 26px rgba(91,94,244,.14);
}
.rb-stat-card--total {
  background: linear-gradient(135deg, var(--rb-indigo) 0%, #6366f1 100%);
  border-color: rgba(91,94,244,.5);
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
  width: 30px;
  height: 30px;
  flex: 0 0 30px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(91,94,244,.1);
  color: var(--rb-indigo);
  font-size: .8rem;
}
.rb-stat-card--total .rb-stat-icon {
  background: rgba(255,255,255,.16);
}
.rb-stat-count {
  font-size: 1.1rem;
  font-weight: 800;
  color: var(--rb-text-1);
  line-height: 1;
}
.rb-stat-label {
  margin-top: 3px;
  font-size: .6rem;
  font-weight: 700;
  color: #64748b;
  letter-spacing: .03em;
  text-transform: uppercase;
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
  font-weight: 700;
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
  background: linear-gradient(180deg, #fff 0%, #f8fafc 100%) !important;
  box-shadow: var(--rb-shadow-xs);
}
.rb-filter-card .select2-container {
  width: 100% !important;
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
  border-radius: var(--rb-r-pill) !important;
  padding: 2px 8px !important;
  font-weight: 700;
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
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  font-size: .76rem !important;
  font-weight: 700 !important;
}

.rb-summary-card {
  padding: 0;
  overflow: hidden;
}
.rb-summary-card.d-none {
  display: none !important;
}
.rb-summary-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border-bottom: 1px solid var(--rb-border);
  background: linear-gradient(180deg, rgba(238,242,255,.78) 0%, rgba(255,255,255,.98) 100%);
}
.rb-summary-title {
  margin: 0;
  font-size: .96rem;
  font-weight: 700;
  color: var(--rb-text-1);
}
.rb-summary-subtitle {
  margin: 2px 0 0;
  font-size: .76rem;
  color: var(--rb-text-3);
}
.rb-summary-close {
  width: 34px;
  height: 34px;
  padding: 0 !important;
  border-radius: 12px !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.leads-table-card {
  border: 1px solid var(--rb-border) !important;
  border-radius: var(--rb-r-xl) !important;
  box-shadow: var(--rb-shadow-sm) !important;
  overflow: visible;
  background: var(--rb-surface);
}
.leads-table-card .card-body {
  padding: 14px 18px !important;
  border-radius: var(--rb-r-xl);
  overflow: visible;
}
.rb-table-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 14px 16px 10px;
  border-bottom: 1px solid var(--rb-border);
}
.rb-table-title {
  margin: 0;
  font-size: .98rem;
  font-weight: 700;
  color: var(--rb-text-1);
}
.rb-table-note {
  margin: 2px 0 0;
  font-size: .76rem;
  color: var(--rb-text-3);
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
#rebateTable tbody tr {
  position: static !important;
}
#rebateTable thead th.dtfc-fixed-left {
  position: sticky !important;
  z-index: 12 !important;
  background-color: var(--rb-surface-soft) !important;
}
#rebateTable tbody td.dtfc-fixed-left {
  position: sticky !important;
  z-index: 10 !important;
  background-color: var(--rb-surface) !important;
}
#rebateTable tbody tr:hover td.dtfc-fixed-left {
  background-color: #f5f7ff !important;
}
#rebateTable tbody td.dtfc-fixed-left:last-of-type,
#rebateTable thead th.dtfc-fixed-left:last-of-type {
  box-shadow: 4px 0 10px -2px rgba(13,17,23,.10);
}

#rebateTable thead th {
  padding: 11px 12px;
  border-bottom: 1px solid var(--rb-border) !important;
  background: var(--rb-surface-soft);
  color: var(--rb-text-3);
  font-size: .71rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .05em;
  white-space: nowrap;
  vertical-align: middle;
}
#rebateTable tbody td {
  font-size: .79rem;
  font-weight: 400;
  padding: 9px 14px;
  color: var(--rb-text-2);
  vertical-align: middle;
  border-color: var(--rb-border);
  transition: background var(--rb-t);
}
#rebateTable tbody tr {
  transition: var(--rb-t);
}
#rebateTable tbody tr:hover td {
  background-color: #f5f7ff !important;
}
#rebateTable tbody tr.row-overdue {
  background: transparent !important;
}
#rebateTable tbody tr.row-overdue td {
  background-color: var(--rb-red-soft) !important;
}
#rebateTable tbody tr.row-overdue:hover td {
  background-color: var(--rb-red-hover) !important;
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
  font-size: .74rem;
}
.rb-status-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 6px 10px;
  border-radius: var(--rb-r-pill);
  border: 1px solid var(--rb-indigo-mid);
  background: var(--rb-indigo-soft);
  color: #4338ca;
  font-size: .71rem;
  font-weight: 700;
  white-space: nowrap;
  cursor: pointer;
  transition: var(--rb-t);
}
.rb-status-badge:hover {
  background: #ddd6fe;
  border-color: #a78bfa;
}
.rb-status-badge.readonly {
  cursor: default;
  opacity: .88;
}
.rb-status-badge.readonly:hover {
  background: var(--rb-indigo-soft);
  border-color: var(--rb-indigo-mid);
}

#offcanvasScroll {
  width: 500px !important;
  max-width: 96vw;
}
#offcanvasScroll .offcanvas-header {
  padding: 16px 18px;
  background: linear-gradient(180deg, rgba(238,242,255,.78) 0%, rgba(255,255,255,.98) 100%);
}
#offcanvasScroll .offcanvas-title {
  font-size: .98rem;
  font-weight: 700;
  color: var(--rb-text-1);
}
#offcanvasScroll .offcanvas-body {
  padding: 18px;
}
#offcanvasScroll .offcanvas-footer {
  padding: 14px 18px !important;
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
  .leads-page-header,
  .rb-overview-card,
  .rb-filter-card,
  .rb-summary-head,
  .rb-table-head {
    padding-left: 14px;
    padding-right: 14px;
  }
  .leads-page-header {
    flex-direction: column;
    align-items: flex-start;
  }
  .rb-page-subtitle {
    margin-left: 50px;
  }
  .rb-header-actions {
    width: 100%;
    justify-content: flex-start;
  }
  .rb-section-head,
  .rb-summary-head,
  .rb-table-head {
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
  #rebateTable thead th,
  #rebateTable tbody td {
    font-size: .74rem;
    padding: 7px 10px;
  }
}
@media (max-width: 575.98px) {
  .leads-page-title {
    font-size: 1.02rem;
  }
  .leads-page-title-icon {
    width: 36px;
    height: 36px;
    border-radius: 11px;
  }
  .rb-page-subtitle {
    margin-left: 46px;
    font-size: .72rem;
  }
  .rb-stats {
    grid-template-columns: 1fr;
  }
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
  <div class="rb-stack">

    <div class="leads-page-header">
      <div>
        <h1 class="leads-page-title">
          <span class="leads-page-title-icon">
            <i class="fa-solid fa-bolt"></i>
          </span>
          Rebate Leads
        </h1>
        <p class="rb-page-subtitle">Solar rebate workflow board for applied sale leads pending portal completion.</p>
      </div>

      <div class="rb-header-actions">
        <span class="rb-record-pill" id="recordCount">Loading records...</span>
        <?php if ($isAdmin): ?>
          <button class="btn btn-outline-primary rb-head-btn" id="btnSummary">
            <i class="fa-solid fa-chart-pie"></i>Summary
          </button>
          <a href="<?= site_url('rebate-leads/bulk-upload') ?>" class="btn btn-warning rb-head-btn">
            <i class="fa-solid fa-file-arrow-up"></i>Bulk Update
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="rb-card rb-overview-card">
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
      <div id="summaryBody"></div>
    </div>

    <div class="card leads-table-card">
      <div class="card-body">
        <div class="rb-table-head">
          <div>
            <h3 class="rb-table-title">Active Rebate Queue</h3>
            <p class="rb-table-note">Track uploaded, approved, expiry, and completion work from one rebate-specific table.</p>
          </div>
        </div>
        <div class="table-responsive">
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
    <h6 id="offcanvasScrollLabel" class="offcanvas-title"></h6>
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
