<?php

$canBulkAssign = in_array('assign_to_salesrep', $toolbarKeys, true);
$canBulkClose  = in_array('close_leads', $toolbarKeys, true);
$canBulkReopen = in_array('reopen', $toolbarKeys, true);
$canBulkEmail  = in_array('send_bulk_email', $toolbarKeys, true);
$canBulkSms    = in_array('send_bulk_sms', $toolbarKeys, true);

$hasAnyBulkAction = $canBulkAssign || $canBulkClose || $canBulkReopen || $canBulkEmail || $canBulkSms;
?>

<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-select-bs5/select.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-fixedheader-bs5/fixedheader.bootstrap5.css'); ?>">
<link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/5.0.2/css/fixedColumns.bootstrap5.min.css"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@2.6.2/dist/css/query-builder.bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.contextMenu.min.css"/>

<style>
/* ─────────────────────────────────────────
   Design tokens
───────────────────────────────────────── */
:root {
  --ls-bg:            #f0f4f8;
  --ls-surface:       #ffffff;
  --ls-surface-2:     #f8fafc;
  --ls-border:        #e4e9f0;
  --ls-border-focus:  #c7d2fe;

  --ls-text-1:        #0d1117;
  --ls-text-2:        #3d4a5c;
  --ls-text-3:        #7b8fa6;

  --ls-indigo:        #5b5ef4;
  --ls-indigo-hover:  #4547e0;
  --ls-indigo-soft:   #eef0ff;
  --ls-indigo-mid:    #c7c9fc;

  --ls-amber:         #f59e0b;
  --ls-amber-soft:    #fef3c7;
  --ls-red:           #ef4444;
  --ls-red-soft:      #fee2e2;
  --ls-green:         #10b981;
  --ls-green-soft:    #d1fae5;
  --ls-sky:           #0ea5e9;
  --ls-sky-soft:      #e0f2fe;

  --ls-r-xs:  4px;
  --ls-r-sm:  7px;
  --ls-r:     10px;
  --ls-r-lg:  14px;
  --ls-r-xl:  18px;
  --ls-r-pill:50px;

  --ls-shadow-xs: 0 1px 2px rgba(13,17,23,.04);
  --ls-shadow-sm: 0 1px 3px rgba(13,17,23,.07), 0 1px 2px rgba(13,17,23,.04);
  --ls-shadow:    0 2px 8px rgba(13,17,23,.07), 0 1px 3px rgba(13,17,23,.05);
  --ls-shadow-md: 0 4px 16px rgba(13,17,23,.09), 0 2px 6px rgba(13,17,23,.05);
  --ls-shadow-lg: 0 8px 32px rgba(13,17,23,.10), 0 2px 8px rgba(13,17,23,.05);

  --ls-ease: cubic-bezier(.4,0,.2,1);
  --ls-t:    .15s var(--ls-ease);
}

/* ─────────────────────────────────────────
   Toolbar card compactness overrides
───────────────────────────────────────── */
#leadsToolbarCard {
  border-radius: 12px !important;
  border: 1px solid var(--ls-border) !important;
  box-shadow: var(--ls-shadow-sm) !important;
  background:
    radial-gradient(circle at top left, rgba(91,94,244,.06), transparent 28%),
    linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,250,252,.96)) !important;
}

#leadsToolbarCard .card-body {
  padding-top: 12px !important;
  padding-bottom: 12px !important;
}

/* Compact font + padding on all toolbar buttons — let Bootstrap handle group corners naturally */
#leadsToolbarCard .btn {
  font-size: .74rem !important;
  padding: 6px 11px !important;
  line-height: 1.4 !important;
  min-height: 44px;
}

/* Standalone buttons keep rounded corners */
#leadsToolbarCard .d-flex > .btn,
#leadsToolbarCard .d-flex.gap-1 > .btn {
  border-radius: 7px !important;
}

/* Solo dropdown-toggle in btn-group (no sibling .btn) — restore all corners */
#leadsToolbarCard .btn-group > .btn[data-bs-toggle="dropdown"] {
  border-radius: 7px !important;
}

#leadsToolbarCard .badge { font-size: .62rem !important; }
#leadsToolbarCard .form-select-sm {
  font-size: .74rem !important;
  padding: 8px 12px !important;
  height: 44px;
}
#leadsToolbarCard [data-role="sort-status"] {
  font-size: .68rem !important;
  padding: 8px 12px !important;
  min-height: 40px;
  display: inline-flex;
  align-items: center;
  border-radius: 12px !important;
  background: rgba(91,94,244,.08) !important;
  color: var(--ls-text-1) !important;
  border-color: rgba(91,94,244,.10) !important;
}
#leadsToolbarCard .vr { height: 20px !important; }

/* Input group inside toolbar (Saved Views select + icon) */
#leadsToolbarCard .input-group {
  border-radius: 16px !important;
  overflow: hidden;
  box-shadow: 0 10px 22px rgba(13,17,23,.06);
}
#leadsToolbarCard .input-group-text {
  min-height: 44px;
  border-color: var(--ls-border) !important;
  background: linear-gradient(180deg, #fff, #f8fafc) !important;
  color: var(--ls-indigo) !important;
}
#leadsToolbarCard .input-group .form-select {
  font-size: .74rem !important;
  padding: 8px 12px !important;
  height: 44px !important;
  border-color: var(--ls-border) !important;
  background: linear-gradient(180deg, #fff, #f8fafc) !important;
  font-weight: 600;
  color: var(--ls-text-2);
}

/* ─────────────────────────────────────────
   Fixed columns — scroll overlap fix
   KEY: tbody tr must be position:static so
   td z-index is scoped to the TABLE, not
   to individual rows (which can create a
   stacking context that limits z-index).
───────────────────────────────────────── */

/* Wrapper divs */
.dtfc-left, .dtfc-right,
.dtfc-fixed-left, .dtfc-fixed-right,
.dtfc-fixed-left table, .dtfc-fixed-right table {
  background: var(--ls-surface) !important;
}
.dtfc-top-blocker { background: var(--ls-surface) !important; z-index: 30; }

/* tbody tr MUST be position:static — any other value (relative, sticky)
   creates a row-scoped stacking context that prevents td z-index from
   working across rows, causing scrolled columns to paint over fixed ones. */
#leadsTable tbody tr {
  position: static !important;
}

/* Fixed header cells */
#leadsTable thead th.dtfc-fixed-left {
  position: sticky !important;
  background-color: var(--ls-surface-2) !important;
  z-index: 12 !important;
}

/* Fixed body cells */
#leadsTable tbody td.dtfc-fixed-left {
  position: sticky !important;
  background-color: var(--ls-surface) !important;
  z-index: 10 !important;
}

/* Hover tint on fixed cells */
#leadsTable tbody tr:hover td.dtfc-fixed-left {
  background-color: #f5f7ff !important;
  z-index: 10 !important;
}

/* Selected row tint on fixed cells */
#leadsTable tbody tr.bulk-row-selected td.dtfc-fixed-left {
  background-color: rgba(241,245,255,.98) !important;
  z-index: 10 !important;
}

/* Right-edge divider shadow — visual boundary between fixed and scrolled cols */
#leadsTable tbody td.dtfc-fixed-left:last-of-type,
#leadsTable thead th.dtfc-fixed-left:last-of-type {
  box-shadow: 4px 0 10px -2px rgba(13,17,23,.10);
}

/* ─────────────────────────────────────────
   Page header
───────────────────────────────────────── */
.leads-page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 15px;
  padding: 0px 15px;
  background: var(--ls-surface);
  border-radius: var(--ls-r-xl);
  border: 1px solid var(--ls-border);
  box-shadow: var(--ls-shadow-sm);
  position: relative;
  overflow: visible;
  z-index: 6;
}

.leads-page-header::before {
  content: '';
  position: absolute;
  inset: 0 0 0 0;
  background: linear-gradient(135deg, var(--ls-indigo-soft) 0%, transparent 60%);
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
  font-size: 1.4rem;
  font-weight: 700;
  color: var(--ls-text-1);
  margin: 0;
  display: flex;
  align-items: center;
  gap: 10px;
  letter-spacing: -.02em;
  position: relative;
}

.leads-page-title-icon {
  width: 38px;
  height: 38px;
  border-radius: var(--ls-r);
  background: linear-gradient(135deg, var(--ls-indigo) 0%, #818cf8 100%);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 1.05rem;
  box-shadow: 0 2px 8px rgba(91,94,244,.30);
  flex-shrink: 0;
}

.leads-page-title .badge {
  font-size: .62rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: var(--ls-r-pill);
  background: var(--ls-indigo-soft);
  color: var(--ls-indigo);
  border: 1px solid var(--ls-indigo-mid);
  letter-spacing: .02em;
  vertical-align: middle;
}

/* ─────────────────────────────────────────
   Installer schedule dropdown
───────────────────────────────────────── */
.installer-btn {
  border-radius: var(--ls-r-sm) !important;
  font-size: .76rem !important;
  font-weight: 600 !important;
  padding: 7px 14px !important;
  gap: 6px;
  transition: var(--ls-t) !important;
  border-color: var(--ls-border) !important;
  color: var(--ls-text-2) !important;
  background: var(--ls-surface) !important;
  box-shadow: var(--ls-shadow-xs) !important;
}
.installer-btn:hover {
  border-color: var(--ls-indigo-mid) !important;
  color: var(--ls-indigo) !important;
  box-shadow: var(--ls-shadow-sm) !important;
}
.installer-dropdown {
  border-radius: var(--ls-r-lg) !important;
  border: 1px solid var(--ls-border) !important;
  box-shadow: var(--ls-shadow-lg) !important;
  padding: 6px !important;
  min-width: 290px !important;
  margin-top: 10px !important;
  z-index: 1080 !important;
}
.installer-dropdown .dropdown-item {
  border-radius: var(--ls-r-sm) !important;
  font-size: .81rem !important;
  padding: 9px 12px !important;
  color: var(--ls-text-2) !important;
  transition: var(--ls-t) !important;
}
.installer-dropdown .dropdown-item:hover {
  background: var(--ls-indigo-soft) !important;
  color: var(--ls-indigo) !important;
}
.sales-expiry-alert {
  width: 36px;
  height: 36px;
  padding: 0;
  border-radius: 12px;
  border: 1px solid rgba(79, 70, 229, .14);
  background: rgba(255, 255, 255, .92);
  color: #475569;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: visible;
  flex-shrink: 0;
  box-shadow: var(--ls-shadow-xs);
  transition: var(--ls-t);
}
.sales-expiry-alert:hover {
  color: #4338ca;
  border-color: rgba(79, 70, 229, .28);
  transform: translateY(-1px);
}
.sales-expiry-alert.is-active {
  background: #eef2ff;
  color: #4338ca;
  border-color: rgba(99, 102, 241, .45);
  box-shadow: 0 10px 18px rgba(79, 70, 229, .14);
}
.sales-expiry-alert.is-blink {
  animation: leadAlertBlink 1.05s ease-in-out infinite;
}
.sales-expiry-alert-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background: #ef4444;
  color: #fff;
  font-size: .62rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 6px 14px rgba(239, 68, 68, .24);
}

/* ─────────────────────────────────────────
   Bulk action bar — truly floating pill
───────────────────────────────────────── */
.bulk-action-bar {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  flex-wrap: nowrap;
  padding: 9px 16px;
  margin-bottom: 0;

  /* Floating fixed bar at bottom-center */
  position: fixed;
  bottom: 28px;
  left: 50%;
  transform: translateX(-50%);
  width: auto;
  min-width: 420px;
  max-width: calc(100vw - 48px);
  z-index: 1055;

  border: 1px solid rgba(91,94,244,.22);
  border-radius: 50px;
  background: rgba(255,255,255,.96);
  backdrop-filter: blur(16px) saturate(1.8);
  -webkit-backdrop-filter: blur(16px) saturate(1.8);
  box-shadow: 0 8px 32px rgba(91,94,244,.18), 0 2px 8px rgba(0,0,0,.08), 0 0 0 1px rgba(91,94,244,.08);
  animation: bulkBarIn .22s var(--ls-ease) both;
}

@keyframes bulkBarIn {
  from { opacity: 0; transform: translateX(-50%) translateY(14px); }
  to   { opacity: 1; transform: translateX(-50%) translateY(0); }
}

.bulk-action-left, .bulk-action-right {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: nowrap;
}

.bulk-selected-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  padding: 5px 14px;
  border-radius: var(--ls-r-pill);
  background: var(--ls-indigo);
  color: #fff;
  font-weight: 700;
  font-size: .76rem;
  letter-spacing: .01em;
  box-shadow: 0 2px 8px rgba(91,94,244,.35);
}

.bulk-clear-btn {
  border-radius: var(--ls-r-sm) !important;
  font-size: .74rem !important;
  font-weight: 500 !important;
  padding: 5px 12px !important;
  border-color: var(--ls-border) !important;
  color: var(--ls-text-3) !important;
  background: var(--ls-surface) !important;
  transition: var(--ls-t) !important;
}
.bulk-clear-btn:hover {
  color: var(--ls-red) !important;
  border-color: var(--ls-red) !important;
  background: var(--ls-red-soft) !important;
}

/* Bulk action buttons */
.bulk-action-right .btn {
  border-radius: var(--ls-r-sm) !important;
  font-size: .74rem !important;
  font-weight: 600 !important;
  padding: 5px 13px !important;
  transition: var(--ls-t) !important;
  box-shadow: none !important;
}
.bulk-action-right .btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 3px 8px rgba(0,0,0,.15) !important;
}
.bulk-action-right .btn:active { transform: scale(.96); }

/* ─────────────────────────────────────────
   Row selection
───────────────────────────────────────── */
.row-check-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
}

.lead-row-checkbox,
#selectAllPage {
  width: 15px;
  height: 15px;
  cursor: pointer;
  accent-color: var(--ls-indigo);
  border-radius: 3px;
  transition: var(--ls-t);
}

/* Use td-level background (not tr) so fixed cells can override it cleanly */
.bulk-row-selected td {
  background-color: rgba(241,245,255,.98) !important;
  border-color: rgba(91,94,244,.08) !important;
}

/* ─────────────────────────────────────────
   Row action menu button
───────────────────────────────────────── */
.lead-menu-btn {
  width: 28px; height: 28px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: var(--ls-r-sm);
  border: 1px solid transparent;
  background: var(--ls-indigo-soft);
  color: var(--ls-indigo);
  font-size: .82rem;
  cursor: pointer;
  transition: var(--ls-t);
  padding: 0; line-height: 1;
}
.lead-menu-btn:hover {
  background: var(--ls-indigo);
  color: #fff;
  border-color: var(--ls-indigo);
  transform: translateY(-1px);
  box-shadow: 0 3px 8px rgba(91,94,244,.30);
}
.lead-menu-btn:active { transform: scale(.9); box-shadow: none; }
.lead-alert-icon {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  transition: var(--ls-t);
}
.lead-alert-icon:hover {
  transform: translateY(-1px);
}
.lead-alert-attention {
  background: rgba(249, 115, 22, .14);
  color: #f97316;
}
.lead-alert-complaint {
  background: rgba(239, 68, 68, .14);
  color: #dc2626;
}
.lead-alert-remarks {
  background: rgba(99, 102, 241, .14);
  color: #4f46e5;
  cursor: pointer;
  border: none;
}
.lead-alert-remarks.is-open {
  background: #4f46e5;
  color: #fff;
  box-shadow: 0 10px 18px rgba(79, 70, 229, .18);
}
.lead-alert-icon.is-blink {
  animation: leadAlertBlink 1.05s ease-in-out infinite;
}
@keyframes leadAlertBlink {
  0%, 100% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(249, 115, 22, .22);
  }
  50% {
    transform: scale(1.08);
    box-shadow: 0 0 0 6px rgba(249, 115, 22, 0);
  }
}
.sales-remarks-child {
  padding: 16px 18px 18px;
  background: linear-gradient(180deg, rgba(248, 250, 252, .98), rgba(241, 245, 249, .94));
  border-radius: 14px;
  border: 1px solid rgba(148, 163, 184, .16);
}
.sales-remarks-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}
.sales-remarks-panel {
  background: rgba(255, 255, 255, .9);
  border: 1px solid rgba(226, 232, 240, .9);
  border-radius: 14px;
  padding: 14px;
  box-shadow: 0 10px 24px rgba(15, 23, 42, .05);
}
.sales-remarks-panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
}
.sales-remarks-panel-title {
  font-size: .78rem;
  font-weight: 800;
  letter-spacing: .04em;
  text-transform: uppercase;
  color: #334155;
}
.sales-remarks-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 24px;
  height: 24px;
  padding: 0 8px;
  border-radius: 999px;
  background: rgba(79, 70, 229, .12);
  color: #4338ca;
  font-size: .72rem;
  font-weight: 700;
}
.sales-remarks-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 320px;
  overflow: auto;
  padding-right: 4px;
}
.sales-remarks-item {
  padding: 10px 11px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid rgba(226, 232, 240, .9);
}
.sales-remarks-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  margin-bottom: 6px;
  font-size: .72rem;
  color: #64748b;
}
.sales-remarks-author {
  font-weight: 700;
  color: #4338ca;
}
.sales-remarks-text {
  font-size: .81rem;
  line-height: 1.45;
  color: #1e293b;
  white-space: pre-wrap;
  word-break: break-word;
}
.sales-remarks-empty {
  padding: 18px 12px;
  border: 1px dashed rgba(148, 163, 184, .45);
  border-radius: 12px;
  text-align: center;
  font-size: .78rem;
  font-weight: 600;
  color: #94a3b8;
  background: rgba(255, 255, 255, .72);
}
.sales-remarks-loading {
  padding: 20px 16px;
  text-align: center;
  font-size: .84rem;
  color: #64748b;
  font-weight: 600;
}
@media (max-width: 991px) {
  .sales-remarks-grid {
    grid-template-columns: 1fr;
  }
}

/* ─────────────────────────────────────────
   Customer name + dup badge
───────────────────────────────────────── */
.ld-cust-name {
  font-weight: 600;
  color: var(--ls-text-1);
  letter-spacing: -.01em;
}

.ld-dup-badge {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  font-size: .58rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 5px;
  background: var(--ls-amber-soft);
  color: var(--ls-amber);
  border: 1px solid rgba(245,158,11,.2);
  cursor: pointer;
  transition: var(--ls-t);
  vertical-align: middle;
  margin-left: 5px;
}
.ld-dup-badge:hover {
  background: rgba(245,158,11,.2);
  transform: translateY(-1px);
}
.ld-dup-badge i { font-size: .55rem; }

/* ─────────────────────────────────────────
   Phone links
───────────────────────────────────────── */
#leadsTable a[href^="tel:"] {
  color: var(--ls-indigo);
  text-decoration: none;
  font-weight: 500;
  transition: color var(--ls-t);
}
#leadsTable a[href^="tel:"]:hover {
  color: var(--ls-indigo-hover);
  text-decoration: underline;
}

/* ─────────────────────────────────────────
   Salesform links
───────────────────────────────────────── */
#leadsTable a[target="_blank"]:not(.ld-map-link) {
  color: var(--ls-indigo);
  font-weight: 600;
  text-decoration: none;
  transition: color var(--ls-t);
}
#leadsTable a[target="_blank"]:not(.ld-map-link):hover {
  color: var(--ls-indigo-hover);
  text-decoration: underline;
}

/* ─────────────────────────────────────────
   Address + map
───────────────────────────────────────── */
.ld-addr { color: var(--ls-text-2); }

.ld-map-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px; height: 20px;
  border-radius: var(--ls-r-xs);
  background: var(--ls-amber-soft);
  color: var(--ls-amber);
  font-size: .58rem;
  text-decoration: none;
  transition: var(--ls-t);
  vertical-align: middle;
  margin-left: 3px;
}
.ld-map-link:hover {
  background: rgba(245,158,11,.22);
  color: #b45309;
  transform: translateY(-1px);
}

/* ─────────────────────────────────────────
   Feedback / status buttons
───────────────────────────────────────── */
.ld-fb-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 11px;
  border-radius: var(--ls-r-sm);
  border: none;
  font-size: .70rem;
  font-weight: 600;
  cursor: pointer;
  transition: var(--ls-t);
  line-height: 1.4;
  white-space: nowrap;
  letter-spacing: .01em;
}
.ld-fb-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 3px 8px rgba(0,0,0,.12);
}
.ld-fb-label { flex-shrink: 0; }
.ld-fb-count {
  font-size: .58rem;
  font-weight: 700;
  background: rgba(255,255,255,.28);
  padding: 1px 6px;
  border-radius: var(--ls-r-pill);
  min-width: 16px;
  text-align: center;
}
.ld-fb-default { background: var(--ls-surface-2); color: var(--ls-text-3); border: 1px solid var(--ls-border); }
.ld-fb-default .ld-fb-count { background: rgba(0,0,0,.05); color: var(--ls-text-3); }
.ld-fb-open    { background: var(--ls-amber); color: #fff; box-shadow: 0 2px 6px rgba(245,158,11,.30); }
.ld-fb-closed  { background: var(--ls-red);   color: #fff; box-shadow: 0 2px 6px rgba(239,68,68,.25); }
.ld-fb-won     { background: var(--ls-green);  color: #fff; box-shadow: 0 2px 6px rgba(16,185,129,.25); }
.ld-status-text { font-size: .72rem; font-weight: 500; color: var(--ls-text-2); }

/* ─────────────────────────────────────────
   Select2 color dots
───────────────────────────────────────── */
.s2-option-with-dot { display: inline-flex; align-items: center; gap: 8px; }
.s2-color-dot { width: 9px; height: 9px; border-radius: 50%; flex: 0 0 9px; }

/* ─────────────────────────────────────────
   Table card
───────────────────────────────────────── */
.leads-table-card {
  border: 1px solid var(--ls-border) !important;
  border-radius: var(--ls-r-xl) !important;
  box-shadow: var(--ls-shadow) !important;
  overflow: visible; /* allow select/dropdown to escape card boundary */
  background: var(--ls-surface);
}

.leads-table-card .card-body {
  padding: 14px 18px !important;
  border-radius: var(--ls-r-xl);
  overflow: visible;
}

/* Extra bottom padding so the floating bulk bar never covers the last row */
.leads-table-card { margin-bottom: 80px; }

/* ─────────────────────────────────────────
   DataTable styling
───────────────────────────────────────── */


#leadsTable tbody td {
  font-size: .79rem;
  font-weight: 400;
  padding: 9px 14px;
  vertical-align: middle;
  border-color: var(--ls-border);
  color: var(--ls-text-2);
  transition: background var(--ls-t);
}

#leadsTable tbody tr {
  transition: background var(--ls-t);
}
#leadsTable tbody tr:hover td {
  background-color: #f5f7ff !important;
}

/* Row number styling */
#leadsTable tbody td:nth-child(2) {
  font-size: .70rem;
  font-weight: 700;
  color: var(--ls-text-3);
  font-variant-numeric: tabular-nums;
}

/* ─────────────────────────────────────────
   DataTables controls
───────────────────────────────────────── */
.dt-layout-table,
.dt-layout-row,
.dt-layout-cell {
  margin: 0 !important;
  padding: 0 !important;
  border: none !important;
  background: none !important;
}
.dt-layout-row {
  display: flex !important;
  align-items: center;
  padding: 4px 0 !important;
}
.dt-layout-cell {
  display: flex;
  align-items: center;
}

div.dt-info {
  font-size: .73rem;
  color: var(--ls-text-3);
  font-weight: 500;
}

/* ── dt-length: compact inline pill ── */
div.dt-length {
  display: flex;
  align-items: center;
}
div.dt-length label {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: .72rem;
  font-weight: 500;
  color: var(--ls-text-3);
  background: var(--ls-surface-2);
  border: 1px solid var(--ls-border);
  border-radius: 7px;
  padding: 3px 10px;
  white-space: nowrap;
  line-height: 1;
}
div.dt-length select {
  border: none !important;
  background: transparent !important;
  font-size: .72rem !important;
  font-weight: 700 !important;
  color: var(--ls-indigo) !important;
  padding: 0 2px !important;
  height: auto !important;
  cursor: pointer !important;
  box-shadow: none !important;
  outline: none !important;
  -webkit-appearance: auto;
  appearance: auto;
}

/* ── dt-search ── */
div.dt-search {
  display: flex;
  align-items: center;
  gap: 5px;
}
div.dt-search label {
  font-size: .72rem;
  font-weight: 500;
  color: var(--ls-text-3);
  white-space: nowrap;
}
div.dt-search input {
  border-radius: 7px !important;
  font-size: .73rem !important;
  border: 1px solid var(--ls-border) !important;
  color: var(--ls-text-1) !important;
  padding: 3px 10px !important;
  height: 26px;
  min-width: 160px;
  transition: border-color var(--ls-t), box-shadow var(--ls-t) !important;
  background: var(--ls-surface) !important;
}
div.dt-search input:focus {
  border-color: var(--ls-indigo-mid) !important;
  box-shadow: 0 0 0 3px rgba(91,94,244,.10) !important;
  outline: none !important;
}

/* ── Compact pagination — targets Bootstrap 5 pagination markup ── */
.dt-paging {
  display: flex;
  align-items: center;
  justify-content: flex-end;
}

/* Wrap the whole pagination list in a pill container */
.dt-paging .pagination {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  margin: 0;
  padding: 3px 4px;
  background: var(--ls-surface-2);
  border: 1px solid var(--ls-border);
  border-radius: 8px;
  flex-wrap: nowrap;
}

/* Every page button */
.dt-paging .pagination .page-item .page-link {
  min-width: 24px !important;
  height: 24px !important;
  padding: 0 7px !important;
  border-radius: 5px !important;
  font-size: .70rem !important;
  font-weight: 600 !important;
  line-height: 1 !important;
  border: none !important;
  background: transparent !important;
  color: var(--ls-text-2) !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  box-shadow: none !important;
  transition: var(--ls-t) !important;
  white-space: nowrap;
}

/* Hover */
.dt-paging .pagination .page-item:not(.disabled):not(.active) .page-link:hover {
  background: var(--ls-indigo-soft) !important;
  color: var(--ls-indigo) !important;
}

/* Active / current page */
.dt-paging .pagination .page-item.active .page-link {
  background: var(--ls-indigo) !important;
  border-color: transparent !important;
  color: #fff !important;
  font-weight: 700 !important;
  box-shadow: 0 1px 5px rgba(91,94,244,.40) !important;
}

/* Disabled prev/next */
.dt-paging .pagination .page-item.disabled .page-link {
  opacity: .30 !important;
  pointer-events: none !important;
  color: var(--ls-text-3) !important;
}

/* ─────────────────────────────────────────
   Processing overlay
───────────────────────────────────────── */
.dt-processing {
  background: rgba(255,255,255,.94) !important;
  border-radius: var(--ls-r-lg) !important;
  box-shadow: var(--ls-shadow-md) !important;
  font-size: .80rem !important;
  color: var(--ls-text-2) !important;
  border: 1px solid var(--ls-border) !important;
  font-weight: 500 !important;
}

/* ─────────────────────────────────────────
   Empty state
───────────────────────────────────────── */
.dataTables_empty {
  padding: 56px 20px !important;
  font-size: .85rem !important;
  color: var(--ls-text-3) !important;
  text-align: center;
  font-weight: 500;
}

/* ─────────────────────────────────────────
   Context menu polish
───────────────────────────────────────── */
.context-menu-list {
  border-radius: var(--ls-r-lg) !important;
  border: 1px solid var(--ls-border) !important;
  box-shadow: var(--ls-shadow-lg) !important;
  padding: 5px !important;
  font-family: var(--ls-font) !important;
  min-width: 170px !important;
}
.context-menu-item {
  border-radius: var(--ls-r-xs) !important;
  font-size: .80rem !important;
  font-weight: 500 !important;
  color: var(--ls-text-2) !important;
  padding: 7px 12px !important;
  transition: var(--ls-t) !important;
}
.context-menu-item.context-menu-hover,
.context-menu-item:hover {
  background: var(--ls-indigo-soft) !important;
  color: var(--ls-indigo) !important;
}
.context-menu-item.text-danger,
.context-menu-item.text-danger.context-menu-hover {
  color: var(--ls-red) !important;
  background: var(--ls-red-soft) !important;
}

.quick-filter-card {
  margin-top: 8px;
  margin-bottom: 16px;
  border: 1px solid rgba(148,163,184,.18);
  border-radius: 24px;
  background:
    radial-gradient(circle at top left, rgba(99,102,241,.10), transparent 32%),
    linear-gradient(180deg, rgba(255,255,255,.96) 0%, rgba(248,250,252,.98) 100%);
  box-shadow: 0 18px 40px rgba(15,23,42,.07);
  overflow: hidden;
}
.quick-filter-card .card-body { padding: 18px 18px 16px; }
.quick-filter-trigger-row {
  display: flex;
  justify-content: flex-end;
}
.quick-filter-trigger {
  display: inline-flex;
  align-items: center;
  border: 1px solid var(--ls-border);
  background: linear-gradient(135deg, #ffffff 0%, #eef2ff 100%);
  border-radius: 14px;
  padding: 0;
  box-shadow: 0 14px 24px rgba(91,94,244,.16), 0 4px 10px rgba(13,17,23,.06);
  transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease, background .18s ease;
  width: 42px;
  height: 42px;
  justify-content: center;
  position: relative;
  isolation: isolate;
  overflow: visible;
}
.quick-filter-trigger:hover {
  border-color: rgba(91,94,244,.42);
  background: linear-gradient(135deg, #ffffff 0%, #e8edff 100%);
  transform: translateY(-1px) scale(1.02);
}
.quick-filter-trigger.is-active {
  border-color: rgba(79,70,229,.65);
  background: linear-gradient(135deg, rgba(79,70,229,.22) 0%, rgba(129,140,248,.28) 100%);
  box-shadow: 0 16px 34px rgba(79,70,229,.26), 0 0 0 1px rgba(79,70,229,.18);
  animation: quickFilterBlink 1.05s ease-in-out infinite;
}
.quick-filter-trigger::before {
  content: '';
  position: absolute;
  inset: -6px;
  border-radius: 18px;
  background: radial-gradient(circle, rgba(91,94,244,.22) 0%, rgba(91,94,244,0) 72%);
  opacity: .7;
  z-index: -1;
  animation: quickFilterPulse 2.4s ease-in-out infinite;
}
.quick-filter-trigger.is-active::before {
  opacity: 1;
  animation-duration: 1.8s;
}
.quick-filter-pill {
  display: none;
  align-items: center;
  padding: 5px 10px;
  border-radius: 999px;
  background: rgba(99,102,241,.10);
  color: var(--ls-indigo);
  font-size: .72rem;
  font-weight: 700;
}
.quick-filter-trigger-icon {
  width: 100%;
  height: 100%;
  border-radius: 13px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--ls-indigo);
  background: transparent;
  transition: transform .18s ease, background .18s ease, color .18s ease, border-color .18s ease;
  font-size: 1.02rem;
}
.quick-filter-trigger-dot {
  position: absolute;
  top: 7px;
  right: 7px;
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: #d6deeb;
  box-shadow: 0 0 0 3px rgba(255,255,255,.95);
  transition: var(--ls-t);
}
.quick-filter-trigger.is-active .quick-filter-trigger-icon,
.quick-filter-card.is-open .quick-filter-trigger-icon {
  background: var(--ls-indigo-soft);
  color: var(--ls-indigo);
}
.quick-filter-trigger.is-active .quick-filter-trigger-dot {
  background: #4338ca;
}

@keyframes quickFilterBlink {
  0%, 100% {
    box-shadow: 0 16px 34px rgba(79,70,229,.26), 0 0 0 1px rgba(79,70,229,.18);
    transform: translateY(0) scale(1);
  }
  50% {
    box-shadow: 0 18px 38px rgba(79,70,229,.38), 0 0 0 3px rgba(129,140,248,.18);
    transform: translateY(-1px) scale(1.03);
  }
}

@keyframes quickFilterPulse {
  0%, 100% {
    transform: scale(.94);
    opacity: .45;
  }
  50% {
    transform: scale(1.03);
    opacity: .95;
  }
}
.quick-filter-body {
  display: none;
}
.quick-filter-card.is-open .quick-filter-body {
  display: block;
}
#quickFilterCard #quickDateFilters {
  margin-bottom: 14px;
  align-items: center;
  justify-content: center;
}
#quickFilterCard #quickDateFilters .quick-filter-type-toggle {
  margin: 0 auto 4px;
  flex: 0 0 100%;
  width: fit-content;
}
#quickFilterCard #quickAllLeadFilters {
  margin-top: 4px;
}
#quickFilterCard #quickAllLeadFilters .quick-filter-field:first-child {
  flex: 0 1 240px;
}
#quickFilterCard #quickAllLeadFilters .quick-filter-field:nth-child(2) {
  flex: 1 1 340px;
}
#quickFilterCard #btnCloseQuickFilter {
  width: 40px;
  height: 40px;
  border-radius: 14px;
}
.quick-filter-head {
  display: flex;
  justify-content: space-between;
  gap: 14px;
  align-items: flex-start;
  margin-bottom: 14px;
}
.quick-filter-head-main {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  flex: 1 1 auto;
  min-width: 0;
}
.quick-filter-title {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  font-size: .92rem;
  font-weight: 800;
  color: var(--ls-text-1);
}
.quick-filter-title-icon {
  width: 40px;
  height: 40px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, rgba(99,102,241,.14) 0%, rgba(129,140,248,.28) 100%);
  color: var(--ls-indigo);
  box-shadow: inset 0 1px 0 rgba(255,255,255,.7), 0 12px 24px rgba(99,102,241,.10);
}
.quick-filter-title small {
  display: block;
  margin-top: 3px;
  font-size: .73rem;
  font-weight: 600;
  color: var(--ls-text-3);
}
.quick-filter-type-toggle {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px;
  border-radius: 999px;
  border: 1px solid rgba(99,102,241,.12);
  background: rgba(255,255,255,.72);
  box-shadow: inset 0 1px 0 rgba(255,255,255,.85), 0 8px 18px rgba(15,23,42,.05);
}
.quick-filter-type-btn {
  border: 0;
  background: transparent;
  color: var(--ls-text-2);
  padding: 8px 14px;
  border-radius: 999px;
  font-size: .72rem;
  font-weight: 700;
  line-height: 1;
  transition: var(--ls-t);
}
.quick-filter-type-btn:hover {
  color: var(--ls-indigo);
  background: rgba(99,102,241,.08);
}
.quick-filter-type-btn.active {
  background: var(--ls-indigo);
  color: #fff;
  box-shadow: 0 8px 18px rgba(99,102,241,.18);
}
.quick-filter-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
}
.quick-filter-row.is-compact {
  gap: 14px;
  align-items: flex-start;
  padding: 14px 16px;
  border: 1px solid rgba(148,163,184,.18);
  border-radius: 18px;
  background: rgba(255,255,255,.74);
  box-shadow: inset 0 1px 0 rgba(255,255,255,.85);
}
.quick-filter-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 220px;
}
.quick-filter-field.is-action {
  min-width: auto;
  padding-top: 22px;
}
.quick-filter-field-label {
  font-size: .68rem;
  font-weight: 700;
  color: var(--ls-text-3);
  text-transform: uppercase;
  letter-spacing: .05em;
  padding-left: 2px;
}
.quick-filter-field .form-select,
.quick-filter-field .form-control,
.quick-filter-field .select2-container {
  width: 100% !important;
}
.quick-filter-field .select2-container--default .select2-selection--multiple {
  min-height: 44px;
  border-radius: 14px;
  border-color: rgba(148,163,184,.28);
  padding: 5px 38px 5px 10px;
  background: rgba(255,255,255,.96);
  box-shadow: 0 10px 22px rgba(15,23,42,.04);
}
.quick-filter-field .select2-container--default.select2-container--focus .select2-selection--multiple {
  border-color: rgba(99,102,241,.32);
  box-shadow: 0 0 0 .15rem rgba(99,102,241,.08);
}
.quick-filter-field .select2-container--default .select2-selection--multiple .select2-selection__choice {
  background: rgba(99,102,241,.10);
  border: 1px solid rgba(99,102,241,.18);
  color: var(--ls-indigo);
  border-radius: 999px;
  padding: 2px 8px;
  font-size: .72rem;
  font-weight: 700;
  margin-top: 4px;
}
.quick-filter-field .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
  color: inherit;
  margin-right: 5px;
}
.quick-filter-field .select2-container--default .select2-search--inline .select2-search__field {
  margin-top: 4px;
  font-size: .76rem;
}
.quick-filter-chip {
  border: 1px solid rgba(148,163,184,.24);
  background: rgba(255,255,255,.92);
  color: var(--ls-text-2);
  border-radius: 999px;
  padding: 8px 14px;
  font-size: .76rem;
  font-weight: 700;
  line-height: 1;
  transition: var(--ls-t);
  box-shadow: 0 8px 20px rgba(15,23,42,.04);
}
.quick-filter-chip:hover {
  border-color: var(--ls-indigo);
  color: var(--ls-indigo);
  background: rgba(99,102,241,.08);
}
.quick-filter-chip.active {
  border-color: var(--ls-indigo);
  background: linear-gradient(135deg, #6366f1 0%, #7c3aed 100%);
  color: #fff;
  box-shadow: 0 14px 26px rgba(99,102,241,.24);
}
.quick-filter-custom {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  margin-top: 12px;
}
.quick-filter-custom.is-inline {
  margin-top: 0;
}
.quick-filter-custom .form-control {
  max-width: 170px;
  font-size: .78rem;
  min-height: 42px;
  border-radius: 14px;
  border-color: rgba(148,163,184,.24);
  background: rgba(255,255,255,.98);
  box-shadow: 0 10px 22px rgba(15,23,42,.04);
}
.quick-filter-icon-btn {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  box-shadow: 0 10px 22px rgba(15,23,42,.05);
}
.quick-filter-icon-btn.is-active {
  background: linear-gradient(135deg, #6366f1 0%, #7c3aed 100%);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 14px 28px rgba(99,102,241,.24);
}
.quick-filter-date-panel {
  display: none;
  margin-top: 14px;
  padding: 14px 16px 4px;
  border-radius: 18px;
  border: 1px solid rgba(148,163,184,.18);
  background: linear-gradient(180deg, rgba(255,255,255,.84) 0%, rgba(248,250,252,.96) 100%);
  box-shadow: inset 0 1px 0 rgba(255,255,255,.85);
}
.quick-filter-date-panel.is-open {
  display: flex;
}
.quick-filter-status {
  font-size: .73rem;
  font-weight: 700;
  color: var(--ls-text-3);
  padding: 10px 14px;
  border-radius: 999px;
  background: rgba(255,255,255,.76);
  border: 1px solid rgba(148,163,184,.18);
  white-space: nowrap;
}
.quick-filter-status.is-active {
  color: var(--ls-indigo);
  border-color: rgba(99,102,241,.18);
  background: rgba(99,102,241,.08);
}

.sales-summary-card {
  margin: 14px 0 16px;
  border: 1px solid rgba(15, 23, 42, .06);
  box-shadow: 0 16px 40px rgba(15, 23, 42, .06);
  border-radius: 20px;
}
.sales-summary-card .card-body {
  padding: 16px 18px;
}
.sales-summary-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}
.sales-summary-title {
  font-size: .96rem;
  font-weight: 800;
  color: var(--ls-text-1);
}
.sales-summary-title small {
  display: block;
  margin-top: 2px;
  font-size: .7rem;
  font-weight: 600;
  color: var(--ls-text-3);
}
.sales-summary-toggle {
  border: 1px solid rgba(99,102,241,.18);
  background: #fff;
  color: var(--ls-indigo);
  border-radius: 999px;
  padding: 8px 14px;
  font-size: .76rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: var(--ls-t);
}
.sales-summary-toggle:hover {
  background: var(--ls-indigo-soft);
}
.sales-summary-toggle .ri-arrow-down-s-line {
  transition: transform .18s ease;
}
.sales-summary-toggle.is-open .ri-arrow-down-s-line {
  transform: rotate(180deg);
}
.sales-summary-status-row,
.sales-summary-metrics {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
.sales-summary-status-row {
  margin-bottom: 14px;
}
.sales-summary-status-chip {
  border: 1px solid rgba(15,23,42,.08);
  background: #fff;
  border-radius: 12px;
  padding: 8px 12px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: .76rem;
  font-weight: 700;
  color: var(--ls-text-2);
  line-height: 1;
  transition: var(--ls-t);
}
.sales-summary-status-chip.is-active,
.sales-summary-status-chip:hover {
  border-color: rgba(99,102,241,.22);
  box-shadow: 0 10px 24px rgba(99,102,241,.12);
  transform: translateY(-1px);
}
.sales-summary-status-chip.js-summary-metric-filter {
  padding: 8px 10px;
  gap: 10px;
}
.sales-summary-status-chip.js-summary-metric-filter span:first-child {
  text-transform: uppercase;
  letter-spacing: .03em;
  font-size: .72rem;
}
.sales-summary-status-badge {
  min-width: 28px;
  height: 22px;
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 8px;
  color: #fff;
  font-size: .72rem;
}
.sales-summary-metric {
  min-width: 150px;
  flex: 1 1 150px;
  border-radius: 16px;
  padding: 12px 14px;
  border: 1px solid rgba(15,23,42,.06);
  background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
}
.sales-summary-metric.js-summary-metric-filter {
  text-align: left;
  width: 100%;
  cursor: pointer;
  transition: var(--ls-t);
}
.sales-summary-metric.js-summary-metric-filter:hover {
  transform: translateY(-1px);
  box-shadow: 0 12px 28px rgba(79, 70, 229, .10);
  border-color: rgba(99, 102, 241, .24);
}
.sales-summary-metric.is-active {
  border-color: rgba(99, 102, 241, .36);
  box-shadow: 0 14px 30px rgba(79, 70, 229, .14);
  background: linear-gradient(180deg, #eef2ff 0%, #ffffff 100%);
}
.sales-summary-metric-label {
  font-size: .7rem;
  font-weight: 700;
  color: var(--ls-text-3);
  text-transform: uppercase;
  letter-spacing: .04em;
}
.sales-summary-metric-value {
  margin-top: 6px;
  font-size: 1.08rem;
  font-weight: 800;
  color: var(--ls-text-1);
}
.sales-summary-metrics.is-hidden {
  display: none;
}
.sales-summary-detail {
  margin-top: 14px;
  border-top: 1px solid rgba(15,23,42,.06);
  padding-top: 14px;
}
.sales-summary-detail-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0 8px;
}
.sales-summary-detail-table th {
  font-size: .7rem;
  font-weight: 700;
  color: var(--ls-text-3);
  text-transform: uppercase;
  letter-spacing: .04em;
  padding: 0 10px 4px;
}
.sales-summary-detail-table td {
  padding: 10px;
  font-size: .78rem;
  font-weight: 600;
  color: var(--ls-text-2);
  background: #f8fafc;
}
.sales-summary-detail-table tr td:first-child {
  border-radius: 12px 0 0 12px;
}
.sales-summary-detail-table tr td:last-child {
  border-radius: 0 12px 12px 0;
}
.sales-summary-empty {
  padding: 16px;
  border-radius: 14px;
  background: #f8fafc;
  color: var(--ls-text-3);
  font-size: .8rem;
  font-weight: 600;
  text-align: center;
}

/* ─────────────────────────────────────────
   Responsive
───────────────────────────────────────── */
@media (max-width: 768px) {
  .leads-page-header { flex-direction: column; align-items: flex-start; padding: 14px 16px; }
  .leads-page-title { font-size: 1.15rem; }
  .leads-page-header > .d-flex:last-child { width: 100%; }
  .leads-page-header .dropdown { width: 100%; }
  .installer-btn {
    width: 100%;
    justify-content: center;
    min-height: 44px;
  }
  .installer-dropdown {
    min-width: 100% !important;
    width: 100% !important;
  }
  .bulk-action-bar { padding: 9px 12px; }
  .bulk-action-right { width: 100%; }
  .bulk-action-right .btn { flex: 1 1 calc(50% - 6px); }
  #leadsTable thead th { font-size: .66rem !important; padding: 8px 10px !important; }
  #leadsTable tbody td { font-size: .74rem; padding: 7px 10px; }
  .leads-table-card .card-body { padding: 12px !important; }
  .quick-filter-trigger-row { justify-content: flex-start; }
  .quick-filter-head,
  .quick-filter-head-main { flex-direction: column; align-items: flex-start; }
  .quick-filter-head > .d-flex { width: 100%; align-items: stretch !important; }
  .quick-filter-status { width: 100%; white-space: normal; }
  .quick-filter-card { border-radius: 20px; }
  .quick-filter-card .card-body { padding: 14px 14px 12px; }
  #quickFilterCard #quickDateFilters {
    overflow-x: auto;
    flex-wrap: nowrap;
    padding-bottom: 4px;
    scrollbar-width: thin;
  }
  #quickFilterCard #quickDateFilters .quick-filter-chip,
  #quickFilterCard #quickDateFilters .quick-filter-type-toggle { flex: 0 0 auto; }
  #quickFilterCard #quickAllLeadFilters { padding: 12px; gap: 12px; }
  #quickFilterCard #quickAllLeadFilters .quick-filter-field,
  #quickFilterCard #quickAllLeadFilters .quick-filter-field {
    min-width: 100%;
    flex-basis: 100%;
    padding-top: 0;
    margin-left: 0;
  }
  .quick-filter-date-panel { padding: 12px; }
  .quick-filter-date-panel .form-control,
  .quick-filter-date-panel .btn { width: 100%; max-width: 100%; }
  .quick-filter-custom .form-control { max-width: 100%; width: 100%; }
  .quick-filter-field { min-width: 100%; }
  .sales-summary-head { flex-direction: column; align-items: flex-start; }
  .sales-summary-toggle { width: 100%; justify-content: center; }
  .sales-summary-metric { min-width: 100%; }
  .sales-summary-detail-table { min-width: 680px; }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<div class="container-xxl flex-grow-1 container-p-y">

	<!-- Page Header -->
	<div class="leads-page-header">
		<div class="d-flex align-items-center gap-3">
			<h1 class="leads-page-title">
				<span class="leads-page-title-icon">
					<i class="fas fa-address-book"></i>
				</span>
				<span id="leadsPageTitleText"><?= $list_key === 'sales_leads' ? 'Sales Leads' : 'All Leads' ?></span>
				<span class="badge" id="leadsTotalBadge" style="display:none;"></span>
			</h1>
		</div>
		<?php if( !auth()->user()->can('leads.vendor_only_access')){?>
		<div class="d-flex align-items-center gap-2">
			<?php if ($list_key === 'sales_leads' && !empty($salesExpiryAlerts['rebate'])): ?>
			<button type="button"
				class="btn btn-sm sales-expiry-alert is-blink js-sales-expiry-filter"
				data-filter="rebate_expiring"
				data-bs-toggle="tooltip"
				data-bs-placement="bottom"
				title="Rebate expiring in the next 30 days">
				<i class="fas fa-percent"></i>
				<span class="sales-expiry-alert-badge"><?= (int) ($salesExpiryAlerts['rebate'] ?? 0) ?></span>
			</button>
			<?php endif; ?>
			<?php if ($list_key === 'sales_leads' && !empty($salesExpiryAlerts['pre_approval'])): ?>
			<button type="button"
				class="btn btn-sm sales-expiry-alert is-blink js-sales-expiry-filter"
				data-filter="pre_approval_expiring"
				data-bs-toggle="tooltip"
				data-bs-placement="bottom"
				title="Pre-approval expiring in the next 30 days">
				<i class="fas fa-file-signature"></i>
				<span class="sales-expiry-alert-badge"><?= (int) ($salesExpiryAlerts['pre_approval'] ?? 0) ?></span>
			</button>
			<?php endif; ?>
			<?php if ($list_key === 'sales_leads' && !empty($salesExpiryAlerts['quote_pending_upload'])): ?>
			<button type="button"
				class="btn btn-sm sales-expiry-alert is-blink js-sales-expiry-filter"
				data-filter="quote_pending_upload"
				data-bs-toggle="tooltip"
				data-bs-placement="bottom"
				title="Quote pending to be uploaded">
				<i class="fas fa-file-upload"></i>
				<span class="sales-expiry-alert-badge"><?= (int) ($salesExpiryAlerts['quote_pending_upload'] ?? 0) ?></span>
			</button>
			<?php endif; ?>
			<?php if ($list_key === 'all_leads' && !empty($salesExpiryAlerts['quotation_expiring'])): ?>
			<button type="button"
				class="btn btn-sm sales-expiry-alert is-blink js-sales-expiry-filter"
				data-filter="quotation_expiring"
				data-bs-toggle="tooltip"
				data-bs-placement="bottom"
				title="Quotation expiring in the next 2 days">
				<i class="fas fa-file-contract"></i>
				<span class="sales-expiry-alert-badge"><?= (int) ($salesExpiryAlerts['quotation_expiring'] ?? 0) ?></span>
			</button>
			<?php endif; ?>
			<?php if ($list_key === 'all_leads'): ?>
			<?php if (in_array('interaction_board', $toolbarKeys)) {?>
			<a href="<?= site_url('followup/queue') ?>"
				target="_blank"
				class="btn btn-sm btn-outline-secondary installer-btn d-flex align-items-center"
				title="Open follow up interaction board">
				<i class="fas fa-layer-group me-2" style="font-size:.72rem"></i>Interaction Board
			</a>
			<?php } ?>
			<?php if (in_array('quotation_board', $toolbarKeys)) {?>
			<a href="<?= site_url('quotation') ?>"
				target="_blank"
				class="btn btn-sm btn-outline-secondary installer-btn d-flex align-items-center"
				title="Open quotation dashboard">
				<i class="fas fa-file-invoice-dollar me-2" style="font-size:.72rem"></i>Quotation Board
			</a>
			<?php } ?>
			<?php endif; ?>
			<?php if (!empty($installerSchedule) && auth()->user()->can('leads.sales_only_access') ): ?>
			<div class="dropdown">
				<button class="btn btn-sm btn-outline-secondary installer-btn dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown" title="Open installer schedule shortcuts">
					<i class="fas fa-hard-hat me-2" style="font-size:.72rem"></i>Installer Schedule
				</button>
				<ul class="dropdown-menu dropdown-menu-end installer-dropdown" style="max-height:420px;overflow-y:auto;">
					<li class="px-3 py-2">
						<small class="text-uppercase fw-semibold" style="font-size:.60rem;letter-spacing:.08em;color:var(--ls-text-3)">Active Installers</small>
					</li>
					<li><hr class="dropdown-divider my-1" style="border-color:var(--ls-border)"></li>
					<?php foreach ($installerSchedule as $inst):
						$pending = (int)($inst['pending_count'] ?? 0);
					?>
					<li>
						<a class="dropdown-item d-flex justify-content-between align-items-center"
						   href="<?= site_url('job-schedule/' . esc($inst['unique_url'])) ?>" target="_blank">
							<span class="d-flex align-items-center gap-2">
								<span style="width:26px;height:26px;border-radius:var(--ls-r-xs);background:var(--ls-indigo-soft);display:inline-flex;align-items:center;justify-content:center;font-size:.65rem;color:var(--ls-indigo)">
									<i class="fas fa-user"></i>
								</span>
								<?= esc($inst['alias_name']) ?>
							</span>
							<?php if ($pending > 0): ?>
							<span class="badge rounded-pill" style="background:var(--ls-red);font-size:.62rem;padding:3px 8px"><?= $pending ?></span>
							<?php else: ?>
							<span class="badge rounded-pill bg-label-secondary" style="font-size:.62rem;padding:3px 8px">0</span>
							<?php endif; ?>
						</a>
					</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>
		</div>
		<?php } ?>
	</div>
	<?php if (in_array($list_key, ['sales_leads', 'all_leads'], true)): ?>
	<div class="card sales-summary-card" id="salesLeadSummaryCard">
		<div class="card-body">
			<div class="sales-summary-head">
				<div class="sales-summary-title">
					Lead Summary
					<small id="salesSummarySubtext"><?= $list_key === 'sales_leads' ? 'Live totals for the current sales lead result set' : 'Live totals for the current all leads result set' ?></small>
				</div>
				<?php if ($list_key === 'sales_leads'): ?>
				<button type="button" class="sales-summary-toggle" id="toggleSalesSummaryDetails" aria-expanded="false">
					<span id="salesSummaryToggleText">Show Status Details</span>
					<i class="ri ri-arrow-down-s-line"></i>
				</button>
				<?php endif; ?>
			</div>
			<div class="sales-summary-status-row" id="salesSummaryStatusChips"<?= $list_key === 'sales_leads' ? '' : ' style="display:none;"' ?>></div>
			<div class="sales-summary-metrics" id="salesSummaryMetrics"></div>
			<div class="sales-summary-detail d-none" id="salesSummaryDetails"<?= $list_key === 'sales_leads' ? '' : ' style="display:none;"' ?>></div>
		</div>
	</div>
	<?php endif; ?>
	<!-- Toolbar (Filters + Views + Actions) -->
	<?php echo view('Modules\Leads\Views\partial\save_view_option', $this->data); ?>
	
	<div class="card quick-filter-card d-none" id="quickFilterCard">
		<div class="quick-filter-body" id="quickFilterBody" style="display:block;">
		<div class="card-body">
			<?php if ($list_key === 'sales_leads' && !auth()->user()->can('leads.vendor_only_access')): ?>
			<div class="quick-filter-head">
				<div class="quick-filter-head-main">
					<div class="quick-filter-title">
						<span class="quick-filter-title-icon"><i class="ri ri-focus-3-line"></i></span>
						<div>
							Track Leads Fast
							<small id="quickFilterSummary">Quick sales lead filters for attention follow-up visibility</small>
						</div>
					</div>
				</div>
				<div class="d-flex align-items-center gap-2">
					<div class="quick-filter-status" id="quickFilterStatus">No fast lead filter applied</div>
					<button type="button" class="btn btn-sm btn-icon btn-outline-secondary" id="btnCloseQuickFilter" title="Close quick filters">
						<i class="ri ri-close-line"></i>
					</button>
				</div>
			</div>

			<div class="quick-filter-row" id="quickAttentionFilters">
				<button type="button" class="btn quick-filter-chip" data-attention="active">Active Attention</button>
				<button type="button" class="btn quick-filter-chip" data-attention="complaint">Open Complaint</button>
				<?php if(auth()->user()->can('leads.sales_only_access')){?>
				<select
					name="filter_by_pit_status"
					id="filterByPitStatus"
					class="form-select form-select-sm"
					style="min-width:220px;max-width:240px;font-size:.76rem;">
					<option value="">All PIT Status</option>
					<option value="assigned">Assigned to PIT</option>
					<option value="in_progress">In progress with PIT</option>
					<option value="completed">Completed by PIT</option>
				</select>
				<?php } ?>
				<button type="button" class="btn quick-filter-chip" data-product="panel">Panel</button>
				<button type="button" class="btn quick-filter-chip" data-product="inverter">Inverter</button>
				<button type="button" class="btn quick-filter-chip" data-product="battery">Battery</button>
			</div>
			<?php else: ?>
			<div class="quick-filter-head">
				<div class="quick-filter-head-main">
					<div class="quick-filter-title">
						<span class="quick-filter-title-icon"><i class="ri ri-calendar-event-line"></i></span>
						<div>
							Track Leads Fast
							<?php if( !auth()->user()->can('leads.vendor_only_access')){?>
							<small id="quickFilterSummary">Date, follow-up, sales rep and quotation filters for all leads</small>
							<?php } ?>
						</div>
					</div>
					
				</div>
				<div class="quick-filter-type-toggle" id="quickDateTypeToggle" role="group" aria-label="Choose quick filter date basis">
					<button type="button" class="quick-filter-type-btn active" data-date-type="interaction_date" aria-pressed="true">Interaction Date</button>
					<button type="button" class="quick-filter-type-btn" data-date-type="create_date" aria-pressed="false">Create Date</button>
				</div>
				<div class="d-flex align-items-center gap-2">
					<div class="quick-filter-status" id="quickFilterStatus">No quick date filter applied</div>
					<button type="button" class="btn btn-sm btn-icon btn-outline-secondary" id="btnCloseQuickFilter" title="Close quick filters">
						<i class="ri ri-close-line"></i>
					</button>
				</div>
			</div>

			<div class="quick-filter-row" id="quickDateFilters">
				
				<button type="button" class="btn quick-filter-chip" data-period="">All Time</button>
				<button type="button" class="btn quick-filter-chip" data-period="today">Today</button>
				<button type="button" class="btn quick-filter-chip" data-period="yesterday">Yesterday</button>
				<button type="button" class="btn quick-filter-chip" data-period="this_week">This Week</button>
				<button type="button" class="btn quick-filter-chip" data-period="last_week">Last Week</button>
				<button type="button" class="btn quick-filter-chip" data-period="this_month">This Month</button>
				<button type="button" class="btn quick-filter-chip" data-period="last_month">Last Month</button>
				<button type="button" class="btn quick-filter-chip" data-period="this_year">This Year</button>
				<button type="button" class="btn quick-filter-chip" data-period="last_year">Last Year</button>
				<button type="button" class="btn quick-filter-chip" id="btnToggleQuickDateRange" title="Custom date range">Custom Date</button>
			</div>
			
			<div class="quick-filter-custom quick-filter-date-panel" id="quickDateRangePanel">
				<input type="date" class="form-control form-control-sm" id="quickDateFrom" aria-label="From date">
				<input type="date" class="form-control form-control-sm" id="quickDateTo" aria-label="To date">
				<button type="button" class="btn btn-sm btn-outline-primary" id="btnApplyQuickDateRange">
					<i class="ri ri-filter-3-line me-1"></i>Apply
				</button>
				<button type="button" class="btn btn-sm btn-outline-secondary" id="btnHideQuickDateRange">
					<i class="ri ri-close-line me-1"></i>Close
				</button>
			</div>
			<?php if(!auth()->user()->can('leads.vendor_only_access')){?>
			<?php if (in_array('assign_to_salesrep', $toolbarKeys)) {?>
			<div class="quick-filter-row is-compact" id="quickAllLeadFilters">
				<div class="quick-filter-field">
					<label class="quick-filter-field-label" for="filterByAssignStatus">Assignment</label>
					<select
						name="filter_by_assign_status"
						id="filterByAssignStatus"
						class="form-select form-select-sm"
						style="font-size:.76rem;">
						<option value="">All assignment states</option>
						<option value="Assign">Assigned</option>
						<option value="Assign_open">Assigned open</option>
						<option value="Assign_close">Assigned closed</option>
						<option value="Unassign">Unassigned</option>
						<option value="Unassign_open">Unassigned open</option>
						<option value="Unassign_close">Unassigned closed</option>
					</select>
				</div>
				<div class="quick-filter-field" style="min-width:320px;flex:1 1 340px;">
					<label class="quick-filter-field-label" for="filterBySalesRep">Sales Rep</label>
					<select
						name="filter_by_sales_rep[]"
						id="filterBySalesRep"
						class="form-select form-select-sm js-select2"
						multiple
						data-placeholder="Filter by sales rep"
						style="font-size:.76rem;">
						<?php foreach (($salesRepUsers ?? []) as $salesRep): ?>
						<option value="<?= (int) ($salesRep['id'] ?? 0) ?>"><?= esc($salesRep['name'] ?? '') ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<?php } ?>
			<?php if (in_array('interaction_board', $toolbarKeys)) {?>
			<div class="quick-filter-row" id="quickAllLeadWorkloadFilters" style="margin-top:12px;">
				<button type="button" class="btn quick-filter-chip" data-followup-state="due_today">Due Today</button>
				<button type="button" class="btn quick-filter-chip" data-followup-state="overdue">Overdue</button>
				<button type="button" class="btn quick-filter-chip" data-followup-state="no_followup">No Follow-up</button>
			</div>
			<?php } ?>
			<?php if (in_array('quotation_board', $toolbarKeys)) {?>
			<div class="quick-filter-row" id="quickAllLeadQuotationFilters" style="margin-top:10px;">
				<button type="button" class="btn quick-filter-chip" data-quotation-lifecycle="sent">Quote Sent</button>
				<button type="button" class="btn quick-filter-chip" data-quotation-lifecycle="viewed">Viewed</button>
				<button type="button" class="btn quick-filter-chip" data-quotation-lifecycle="approved">Approved</button>
				<button type="button" class="btn quick-filter-chip" data-quotation-lifecycle="expired">Expired</button>
				<button type="button" class="btn quick-filter-chip" data-quotation-lifecycle="expiring">Expiring</button>
			</div>
			<?php } ?>
			<?php } ?>
			<?php endif; ?>
		</div>
		</div>
	</div>
	
	<?php echo view('Modules\Leads\Views\partial\advance_search_form', $this->data); ?>

	<!-- Table Card -->
	<div class="card leads-table-card">
		<div class="card-body">
			<?php if ($hasAnyBulkAction): ?>
			<div id="bulkActionBar" class="bulk-action-bar d-none">
				<div class="bulk-action-left">
					<div class="bulk-selected-pill">
						<i class="ri-checkbox-multiple-line" style="font-size:.8rem;"></i>
						<span id="bulkSelectedCount">0</span>&nbsp;selected
					</div>
					<button type="button" class="btn btn-sm bulk-clear-btn" id="btnClearBulkSelection">
						<i class="ri-close-line me-1"></i>Clear
					</button>
				</div>

				<div class="bulk-action-right">
					<?php if ($canBulkAssign) { ?>
					<button type="button" class="btn btn-sm btn-primary" id="btnBulkAssign">
						<i class="ri-user-add-line me-1"></i>Assign
					</button>
					<?php } ?>

					<?php if ($canBulkClose) { ?>
					<button type="button" class="btn btn-sm btn-danger" id="btnBulkClose">
						<i class="ri-close-circle-line me-1"></i>Close
					</button>
					<?php } ?>

					<?php if ($canBulkReopen) { ?>
					<button type="button" class="btn btn-sm btn-success" id="btnBulkReopen">
						<i class="ri-lock-unlock-line me-1"></i>Reopen
					</button>
					<?php } ?>

					<?php if ($canBulkEmail) { ?>
					<button type="button" class="btn btn-sm btn-info" id="btnBulkEmail">
						<i class="ri-mail-send-line me-1"></i>Email
					</button>
					<?php } ?>

					<?php if ($canBulkSms) { ?>
					<button type="button" class="btn btn-sm btn-warning" id="btnBulkSms">
						<i class="ri-message-2-line me-1"></i>SMS
					</button>
					<?php } ?>
				</div>
			</div>
			<?php endif; ?>

			<div class="text-nowrap">
				<table id="leadsTable" class="datatables-basic table table-bordered w-100">
					<thead><tr></tr></thead>
				</table>
			</div>
		</div>
	</div>
</div>

<?php echo $phptojs;?>

<script>
const HAS_ANY_BULK_ACTION = <?= $hasAnyBulkAction ? 'true' : 'false' ?>;
const CAN_BULK_ASSIGN     = <?= $canBulkAssign ? 'true' : 'false' ?>;
const CAN_BULK_CLOSE      = <?= $canBulkClose ? 'true' : 'false' ?>;
const CAN_BULK_REOPEN     = <?= $canBulkReopen ? 'true' : 'false' ?>;
const CAN_BULK_EMAIL      = <?= $canBulkEmail ? 'true' : 'false' ?>;
const CAN_BULK_SMS        = <?= $canBulkSms ? 'true' : 'false' ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script src="https://cdn.datatables.net/fixedcolumns/5.0.2/js/fixedColumns.bootstrap5.min.js"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@2.6.2/dist/js/query-builder.standalone.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/interactjs/dist/interact.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.contextMenu.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.ui.position.min.js"></script>

<script>
let leadsDT               = null;
const SALES_CASE_STATUSES = <?= json_encode(array_values(array_map(static function ($row) {
	return [
		'id' => (int) ($row['id'] ?? 0),
		'name' => (string) ($row['case_status'] ?? ''),
		'color_code' => (string) ($row['color_code'] ?? ''),
	];
}, $arCaseStatus ?? []))) ?>;
const SALES_INSTALLERS    = <?= json_encode(array_values(array_map(static function ($row) {
	return [
		'id' => (int) ($row['id'] ?? 0),
		'name' => (string) ($row['alias_name'] ?? ''),
	];
}, $installerSchedule ?? []))) ?>;
const SALES_PIT_USERS     = <?= json_encode(array_values(array_map(static function ($row) {
	return [
		'id' => (int) ($row['id'] ?? 0),
		'name' => (string) ($row['name'] ?? ''),
	];
}, $pitUsers ?? []))) ?>;
const SALES_REP_USERS     = <?= json_encode(array_values(array_map(static function ($row) {
	return [
		'id' => (int) ($row['id'] ?? 0),
		'name' => (string) ($row['name'] ?? ''),
	];
}, $salesRepUsers ?? []))) ?>;
const urlViews            = "<?= site_url('leads-saved-view/views_list');?>";
const urlViewShow         = "<?= site_url('leads/api/show');?>";
const urlViewDelete       = "<?= site_url('leads-saved-view/delete_saved_view');?>";
const urlViewSave         = "<?= site_url('leads/api/views/save');?>";
const urlColumns          = "<?= site_url('leads-saved-view/columns');?>";
const urlData             = "<?= site_url('leads-saved-view/datatable');?>";
const urlStatusSummary    = "<?= site_url('leads-saved-view/status-summary');?>";
const urlRemarksPreview   = "<?= site_url('leads-saved-view/remarks-preview');?>";
const urlSalesSaveInstaller = "<?= site_url('salesform-api/save_installer_detail');?>";
const urlSalesPitAssign     = "<?= site_url('salesform-api/pit_assign');?>";
const urlSalesPitUnassign   = "<?= site_url('salesform-api/pit_unassign');?>";
const urlSalesChangeStatus  = "<?= site_url('salesform-api/change_case_status');?>";
const urlSavedFilters     = "<?= site_url('lead-advanced-search/saved-filters'); ?>";
const urlLoadSavedFilter  = "<?= site_url('lead-advanced-search/load-view'); ?>";

let VIEWS_INDEX           = {};
let loadViewsXHR          = null;
let salesSummaryXHR       = null;
let salesSummaryOpen      = false;
let salesLeadRemarksCache = {};
window.ADV_FILTER_JSON    = window.ADV_FILTER_JSON ?? null;
window.EXTRA_DT_FILTERS   = window.EXTRA_DT_FILTERS || {};

(function bootstrapDashboardFiltersFromUrl() {
	const params = new URLSearchParams(window.location.search);
	const metric = params.get('dashboard_metric');
	const pipelineType = params.get('pipeline_type');
	const caseStatusIds = params.get('case_status_ids');
	const proposalMetric = params.get('proposal_metric');
	const feedback = params.get('feedback');
	const productType = params.get('product_type');
	const pitStatus = params.get('pit_status');
	const activeAttention = params.get('active_attention');
	const openComplaint = params.get('open_complaint');
	const rebateExpiring = params.get('rebate_expiring');
	const preApprovalExpiring = params.get('pre_approval_expiring');
	const quotePendingUpload = params.get('quote_pending_upload');
	const quotationExpiring = params.get('quotation_expiring');
	const followupState = params.get('followup_state');
	const quotationLifecycle = params.get('quotation_lifecycle');
	const assignStatus = params.get('assign_status');
	const salesRepFilter = params.get('sales_rep_filter');
	if (!metric && !pipelineType && !caseStatusIds && !proposalMetric && !feedback && !productType && !pitStatus && !activeAttention && !openComplaint && !rebateExpiring && !preApprovalExpiring && !quotePendingUpload && !quotationExpiring && !followupState && !quotationLifecycle && !assignStatus && !salesRepFilter) return;

	window.EXTRA_DT_FILTERS = Object.assign({}, window.EXTRA_DT_FILTERS, {
		dashboard_metric: metric,
		date_type: params.get('date_type') || 'interaction_date',
		period: params.get('period') || '',
		date_from: params.get('date_from') || '',
		date_to: params.get('date_to') || '',
		lead_source: params.get('lead_source') || '',
		vendor_id: params.get('vendor_id') || '',
		assigned_user: params.get('assigned_user') || '',
		case_status_ids: caseStatusIds || '',
		pipeline_type: pipelineType || '',
		proposal_metric: proposalMetric || '',
		feedback: feedback || '',
		product_type: productType || '',
		pit_status: pitStatus || '',
		active_attention: activeAttention || '',
		open_complaint: openComplaint || '',
		rebate_expiring: rebateExpiring || '',
		pre_approval_expiring: preApprovalExpiring || '',
		quote_pending_upload: quotePendingUpload || '',
		quotation_expiring: quotationExpiring || '',
		followup_state: followupState || '',
		quotation_lifecycle: quotationLifecycle || '',
		assign_status: assignStatus || '',
		sales_rep_filter: salesRepFilter || ''
	});
})();


let selectedLeadIds       = new Set();
let allVisiblePageLeadIds = [];

const defaultOrderIndex   = HAS_ANY_BULK_ACTION ? 3 : 2;
const fixedLeftCount      = HAS_ANY_BULK_ACTION ? 4 : 3;

/* =========================
   Helpers
========================= */
function dtRelayout(dt){
	if (!dt) return;
	try { dt.columns.adjust(); } catch(e) {}
	if (dt.fixedColumns) { try { dt.fixedColumns().relayout(); } catch (e) {} }
	if (dt.fixedHeader)  { try { dt.fixedHeader.adjust(); } catch (e) {} }
}

function isMobileDevice() {
	return window.matchMedia('(max-width: 768px)').matches;
}

function getQueryParam(name){
	const u = new URL(window.location.href);
	return u.searchParams.get(name);
}

function setQueryParam(name, value){
	const u = new URL(window.location.href);
	if (value === null || value === '' || value === undefined) u.searchParams.delete(name);
	else u.searchParams.set(name, value);
	history.replaceState(null, '', u.toString());
}

function parseActionsPayload(raw){
	if (!raw) return [];
	if (Array.isArray(raw)) return raw;

	if (typeof raw === 'string') {
		try { return JSON.parse(decodeURIComponent(raw)); } catch (e1) {}
		try { return JSON.parse(raw); } catch (e2) {}
	}
	return [];
}

function getSelectedLeadIdsArray(){
	return Array.from(selectedLeadIds);
}

function clearBulkSelection(){
	selectedLeadIds.clear();
	updateBulkActionBar();
}

function updateBulkActionBar(){
	if (!HAS_ANY_BULK_ACTION) return;

	const count = selectedLeadIds.size;
	$('#bulkSelectedCount').text(count);

	if (count > 0) {
		$('#bulkActionBar').removeClass('d-none');
	} else {
		$('#bulkActionBar').addClass('d-none');
	}

	updateHeaderCheckboxState();
}

function updateHeaderCheckboxState(){
	if (!HAS_ANY_BULK_ACTION) return;

	const $rows = $('#leadsTable tbody .lead-row-checkbox');
	if (!$rows.length) {
		$('#selectAllPage').prop('checked', false).prop('indeterminate', false);
		return;
	}

	let checkedCount = 0;
	$rows.each(function(){
		if ($(this).is(':checked')) checkedCount++;
	});

	const total = $rows.length;
	const allChecked = total > 0 && checkedCount === total;
	const someChecked = checkedCount > 0 && checkedCount < total;

	$('#selectAllPage')
		.prop('checked', allChecked)
		.prop('indeterminate', someChecked);
}

function restoreRowSelections(){
	if (!HAS_ANY_BULK_ACTION) return;

	allVisiblePageLeadIds = [];

	$('#leadsTable tbody tr').each(function(){
		const rowData = leadsDT.row(this).data();
		if (!rowData) return;

		const leadId = String(rowData._id || rowData.id || rowData.lead_id || '');
		if (!leadId) return;

		allVisiblePageLeadIds.push(leadId);

		const isChecked = selectedLeadIds.has(leadId);
		$(this).find('.lead-row-checkbox').prop('checked', isChecked);
		$(this).toggleClass('bulk-row-selected', isChecked);
	});

	updateHeaderCheckboxState();
}

function requireBulkSelection(minCount = 1){
	const ids = getSelectedLeadIdsArray();
	if (ids.length < minCount) {
		alert('Please select at least ' + minCount + ' leads.');
		return null;
	}
	return ids;
}

function bulkPost(url, data, successMessage){
	$.ajax({
		url: url,
		type: 'POST',
		dataType: 'json',
		data: data,
		success: function(res){
			if ( res.errer == "Yes" ) {
				selectedLeadIds.clear();
				updateBulkActionBar();
				if (window.leadsDT) window.leadsDT.ajax.reload(null, false);
				if (successMessage) alert(successMessage);
			} else {
				let msg = res.message || res.msg || 'Action failed.';

				if (Array.isArray(res.already_closed_names) && res.already_closed_names.length) {
					msg += '\n\nAlready closed leads:\n';
					msg += res.already_closed_names.map(function(name, index){
						const id = Array.isArray(res.already_closed_ids) ? (res.already_closed_ids[index] || '') : '';
						return '- ' + name + (id ? ' (LMSID: ' + id + ')' : '');
					}).join('\n');
				}

				if (Array.isArray(res.already_opened_names) && res.already_opened_names.length) {
					msg += '\n\nAlready opend leads:\n';
					msg += res.already_opened_names.map(function(name, index){
						const id = Array.isArray(res.already_opened_ids) ? (res.already_opened_ids[index] || '') : '';
						return '- ' + name + (id ? ' (LMSID: ' + id + ')' : '');
					}).join('\n');
				}
				$.alert(msg);
			}
		},
		error: function(){
			alert('Something went wrong.');
		}
	});
}

function loadSavedFilters(selectedId = '') {
	$.getJSON(urlSavedFilters, { list_key: (typeof list_key !== 'undefined' ? list_key : '') }, function(res) {
		const $sel = $('#savedFilterSelect');
		if (!$sel.length) return;

		$sel.html('<option value="">Select saved filter</option>');

		(res.filters || []).forEach(function(row) {
			$sel.append(
				$('<option>', {
					value: row.id,
					text: row.view_name
				})
			);
		});

		if (selectedId) {
			$sel.val(String(selectedId));
		}

		if (typeof $.fn.select2 === 'function') {
			if ($sel.hasClass('select2-hidden-accessible')) {
				$sel.select2('destroy');
			}
			$sel.select2({
				width: '100%',
				placeholder: 'Select saved filter',
				allowClear: true
			});
		}
	});
}

function applySavedFilter(filterId) {
	if (!filterId) return;

	$.getJSON(urlLoadSavedFilter + '/' + encodeURIComponent(filterId), function(res) {
		if (!res.status) {
			alert(res.message || 'Unable to load saved filter.');
			return;
		}

		if (res.adv_rules_json) {
			window.ADV_FILTER_JSON = res.adv_rules_json;
		} else if (res.filters) {
			window.ADV_FILTER_JSON = JSON.stringify(res.filters);
		} else {
			window.ADV_FILTER_JSON = '';
		}

		clearBulkSelection();

		if (window.leadsDT) {
			window.leadsDT.ajax.reload(null, true);
		}
	});
}

function applyTableFilter(key, value) {
    if (value === null || value === undefined || value === '' || (Array.isArray(value) && !value.length)) {
		delete window.EXTRA_DT_FILTERS[key];
	} else {
		window.EXTRA_DT_FILTERS[key] = value;
	}
    clearBulkSelection();
	syncQuickFilterUI();

    if (window.leadsDT) {
        window.leadsDT.ajax.reload(null, true);
    }
}

function getSelectedProductFilters() {
	const selected = [];
	$('#quickAttentionFilters [data-product].active').each(function() {
		const product = String($(this).data('product') || '').trim();
		if (product) selected.push(product);
	});
	return selected;
}

function syncSalesQuickFilterUI() {
	const filters = window.EXTRA_DT_FILTERS || {};
	const attentionState = String(filters.active_attention || '').trim();
	const complaintState = String(filters.open_complaint || '').trim();
	const pitStatus = String(filters.pit_status || '').trim();
	const productType = String(filters.product_type || '').trim();
	const activeProducts = productType
		? productType.split(',').map(function(item){ return String(item || '').trim(); }).filter(Boolean)
		: [];
	const hasFastFilter = attentionState === '1' || complaintState === '1' || pitStatus !== '' || productType !== '';
	const summaryLabel = attentionState === '1'
		? 'Active Attention'
		: (complaintState === '1' ? 'Open Complaint' : 'Fast Filters');
	const summaryCopy = attentionState === '1'
		? 'Focused on sales leads with active attention requests'
		: (complaintState === '1'
			? 'Focused on sales leads with open complaint tickets'
			: 'Quick sales lead tracking for PIT, complaints and attention activity');

	$('#quickAttentionFilters .quick-filter-chip').removeClass('active');
	$('#quickAttentionFilters .quick-filter-chip').each(function() {
		const mode = String($(this).data('attention') || '').trim();
		if ((mode === 'active' && attentionState === '1') || (mode === 'complaint' && complaintState === '1')) {
			$(this).addClass('active');
		}
	});
	$('#quickAttentionFilters [data-product]').removeClass('active');
	$('#quickAttentionFilters [data-product]').each(function() {
		const product = String($(this).data('product') || '').trim();
		if (activeProducts.indexOf(product) !== -1) {
			$(this).addClass('active');
		}
	});
	$('#filterByPitStatus').val(pitStatus);

	$('#quickFilterStatus')
		.text(hasFastFilter ? 'Fast sales lead filters applied' : 'No fast lead filter applied')
		.toggleClass('is-active', hasFastFilter);
	$('#quickFilterCompactStatus').text(summaryLabel);
	$('#quickFilterSummary').text(summaryCopy);
	$('#quickFilterToggle')
		.toggleClass('is-active', hasFastFilter)
		.attr('title', hasFastFilter ? 'Track Leads Fast: Filters Applied' : 'Track Leads Fast');
}

function syncSalesExpiryAlertUI() {
	const filters = window.EXTRA_DT_FILTERS || {};
	const rebateActive = String(filters.rebate_expiring || '').trim() === '1';
	const preApprovalActive = String(filters.pre_approval_expiring || '').trim() === '1';
	const quotePendingActive = String(filters.quote_pending_upload || '').trim() === '1';
	const quotationExpiringActive = String(filters.quotation_expiring || '').trim() === '1';

	$('.js-sales-expiry-filter').removeClass('is-active');
	if (rebateActive) {
		$('.js-sales-expiry-filter[data-filter="rebate_expiring"]').addClass('is-active');
	}
	if (preApprovalActive) {
		$('.js-sales-expiry-filter[data-filter="pre_approval_expiring"]').addClass('is-active');
	}
	if (quotePendingActive) {
		$('.js-sales-expiry-filter[data-filter="quote_pending_upload"]').addClass('is-active');
	}
	if (quotationExpiringActive) {
		$('.js-sales-expiry-filter[data-filter="quotation_expiring"]').addClass('is-active');
	}
}

function applySalesQuickFilter(mode) {
	const isAttentionOnly = mode === 'active';
	const isComplaintOnly = mode === 'complaint';
	window.EXTRA_DT_FILTERS = Object.assign({}, window.EXTRA_DT_FILTERS || {}, {
		active_attention: isAttentionOnly ? '1' : '',
		open_complaint: isComplaintOnly ? '1' : ''
	});
	setQueryParam('active_attention', isAttentionOnly ? '1' : null);
	setQueryParam('open_complaint', isComplaintOnly ? '1' : null);
	clearBulkSelection();
	if (window.leadsDT) {
		window.leadsDT.ajax.reload(null, true);
	}
}

function formatSalesSummaryNumber(value, fractionDigits = 0) {
	const numeric = Number(value || 0);
	return numeric.toLocaleString(undefined, {
		minimumFractionDigits: fractionDigits,
		maximumFractionDigits: fractionDigits
	});
}

function escapeHtml(value) {
	return $('<div>').text(value == null ? '' : String(value)).html();
}

function hexToRgba(hex, alpha) {
	const value = String(hex || '').trim();
	if (!/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/.test(value)) return '';
	let normalized = value.slice(1);
	if (normalized.length === 3) {
		normalized = normalized.split('').map(function(ch) { return ch + ch; }).join('');
	}
	const intValue = parseInt(normalized, 16);
	const r = (intValue >> 16) & 255;
	const g = (intValue >> 8) & 255;
	const b = intValue & 255;
	return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
}

function applySalesLeadRowColorToRow($row, color) {
	if (!$row || !$row.length) return;
	const tint = hexToRgba(color, 0.10);
	const border = hexToRgba(color, 0.65);
	$row.attr('data-sale-status-color', color || '');
	$row.find('td').css({
		'background-color': tint || '',
		'border-top-color': tint ? border : '',
		'border-bottom-color': tint ? border : ''
	});
	const $firstCell = $row.find('td:first');
	if ($firstCell.length) {
		$firstCell.css('box-shadow', tint ? ('inset 4px 0 0 ' + border) : '');
	}
}

function applySalesLeadRowColors() {
	if (String(typeof list_key !== 'undefined' ? list_key : '') !== 'sales_leads' || !window.leadsDT) return;

	const pageRows = window.leadsDT.rows({ page: 'current' });
	pageRows.every(function(rowIdx) {
		const data = this.data() || {};
		const color = String(data.__sale_status_color || '').trim();
		const $row = $(this.node());
		applySalesLeadRowColorToRow($row, color);

		$('.DTFC_LeftBodyWrapper tbody tr').eq(rowIdx).each(function() {
			applySalesLeadRowColorToRow($(this), color);
		});
		$('.DTFC_RightBodyWrapper tbody tr').eq(rowIdx).each(function() {
			applySalesLeadRowColorToRow($(this), color);
		});
	});
}

function buildSalesStatusOptions(selectedStatusId) {
	const current = String(selectedStatusId || '');
	return '<option value="">Select status</option>' + SALES_CASE_STATUSES.map(function(status) {
		const id = String(status.id || '');
		return '<option value="' + escapeHtml(id) + '"' + (id === current ? ' selected' : '') + '>' + escapeHtml(status.name || '') + '</option>';
	}).join('');
}

function buildInstallerOptions(selectedInstallerId) {
	const current = String(selectedInstallerId || '');
	return '<option value="">Unassigned</option>' + SALES_INSTALLERS.map(function(installer) {
		const id = String(installer.id || '');
		return '<option value="' + escapeHtml(id) + '"' + (id === current ? ' selected' : '') + '>' + escapeHtml(installer.name || '') + '</option>';
	}).join('');
}

function buildPostInstallerOptions(selectedPitUserId) {
	const current = String(selectedPitUserId || '');
	return '<option value="">Select post installer</option>' + SALES_PIT_USERS.map(function(user) {
		const id = String(user.id || '');
		return '<option value="' + escapeHtml(id) + '"' + (id === current ? ' selected' : '') + '>' + escapeHtml(user.name || '') + '</option>';
	}).join('');
}

function reloadSalesLeadList() {
	clearBulkSelection();
	salesLeadRemarksCache = {};
	if (window.leadsDT) {
		window.leadsDT.ajax.reload(null, false);
	}
}

function findSalesLeadRowApi(leadId) {
	if (!window.leadsDT || !leadId) return null;
	const targetId = String(leadId).trim();
	let match = null;
	window.leadsDT.rows({ page: 'current' }).every(function() {
		const data = this.data() || {};
		const rowLeadId = String(data._id || data.id || data.lead_id || '').trim();
		if (rowLeadId === targetId) {
			match = this;
			return false;
		}
		return true;
	});
	return match;
}

function setLeadRemarksToggleState(leadId, isOpen) {
	$('.js-lead-remarks-toggle[data-lead_id="' + String(leadId).replace(/"/g, '&quot;') + '"]').toggleClass('is-open', !!isOpen);
}

function buildLeadRemarksSection(title, iconClass, items, options) {
	const rows = Array.isArray(items) ? items : [];
	const showAuthor = !(options && options.hideAuthor);
	const listHtml = rows.length
		? '<div class="sales-remarks-list">' + rows.map(function(item) {
			const authorHtml = showAuthor && item.added_by
				? '<span class="sales-remarks-author"><i class="fas fa-user-circle me-1"></i>' + escapeHtml(item.added_by) + '</span>'
				: '';
			const timeHtml = item.added_on_display
				? '<span><i class="far fa-clock me-1"></i>' + escapeHtml(item.added_on_display) + '</span>'
				: '';
			return '<div class="sales-remarks-item">'
				+ '<div class="sales-remarks-meta">' + authorHtml + timeHtml + '</div>'
				+ '<div class="sales-remarks-text">' + escapeHtml(item.remarks || '') + '</div>'
				+ '</div>';
		}).join('') + '</div>'
		: '<div class="sales-remarks-empty">No remarks yet</div>';

	return '<div class="sales-remarks-panel">'
		+ '<div class="sales-remarks-panel-head">'
		+ '  <div class="sales-remarks-panel-title"><i class="' + escapeHtml(iconClass) + ' me-2"></i>' + escapeHtml(title) + '</div>'
		+ '  <span class="sales-remarks-count">' + rows.length + '</span>'
		+ '</div>'
		+ listHtml
		+ '</div>';
}

function buildLeadRemarksChildHtml(payload) {
	const sections = payload && payload.sections ? payload.sections : {};
	return '<div class="sales-remarks-child">'
		+ '<div class="sales-remarks-grid">'
		+ buildLeadRemarksSection('Remarks For All', 'fas fa-comments', sections.remarks_for_all || [])
		+ buildLeadRemarksSection('Self Remarks', 'fas fa-lock', sections.self_remarks || [], { hideAuthor: true })
		+ buildLeadRemarksSection('IPP Remarks', 'fas fa-briefcase', sections.ipp_remarks || [])
		+ '</div>'
		+ '</div>';
}

function fetchLeadRemarksPreview(leadId) {
	const key = String(leadId || '').trim();
	if (!key) {
		return $.Deferred().reject().promise();
	}
	if (salesLeadRemarksCache[key]) {
		return $.Deferred().resolve(salesLeadRemarksCache[key]).promise();
	}
	return $.getJSON(urlRemarksPreview + '/' + encodeURIComponent(key)).then(function(res) {
		if (res && res.error === 'No') {
			salesLeadRemarksCache[key] = res;
			return res;
		}
		return $.Deferred().reject(res).promise();
	});
}

function toggleLeadRemarksChild(leadId) {
	const rowApi = findSalesLeadRowApi(leadId);
	if (!rowApi) return;

	if (rowApi.child.isShown()) {
		rowApi.child.hide();
		$(rowApi.node()).removeClass('shown sales-remarks-row-open');
		setLeadRemarksToggleState(leadId, false);
		return;
	}

	rowApi.child('<div class="sales-remarks-loading">Loading remarks...</div>').show();
	$(rowApi.node()).addClass('shown sales-remarks-row-open');
	setLeadRemarksToggleState(leadId, true);

	fetchLeadRemarksPreview(leadId).done(function(payload) {
		rowApi.child(buildLeadRemarksChildHtml(payload)).show();
	}).fail(function(res) {
		const message = res && res.message ? res.message : 'Unable to load remarks right now.';
		rowApi.child('<div class="sales-remarks-loading text-danger">' + escapeHtml(message) + '</div>').show();
	});
}

function openInstallerAssignmentDialog(leadId, rowData) {
	const currentInstallerId = String(rowData && rowData.__installer_id ? rowData.__installer_id : '');
	const currentInstaller = SALES_INSTALLERS.find(function(item) {
		return String(item.id || '') === currentInstallerId;
	});

	$.confirm({
		title: 'Installer Assignment',
		columnClass: 'col-md-5 col-md-offset-3',
		content: ''
			+ '<div class="mb-2 text-muted" style="font-size:.82rem;">'
			+ 'LMSID: <strong>' + escapeHtml(leadId) + '</strong>'
			+ (currentInstaller ? ' • Current installer: <strong>' + escapeHtml(currentInstaller.name || '') + '</strong>' : ' • Currently unassigned')
			+ '</div>'
			+ '<div class="form-group mb-2">'
			+ '  <label class="form-label fw-semibold" style="font-size:.8rem;">Installer</label>'
			+ '  <select id="listViewInstallerSelect" class="form-select form-select-sm">' + buildInstallerOptions(currentInstallerId) + '</select>'
			+ '</div>',
		buttons: {
			save: {
				text: 'Save',
				btnClass: 'btn-primary',
				action: function() {
					const installerId = String(this.$content.find('#listViewInstallerSelect').val() || '').trim();
					const $btn = this.$$save;
					$btn.prop('disabled', true).text('Saving...');

					$.post(urlSalesSaveInstaller, {
						lead_id: leadId,
						installer_id: installerId || ''
					}, function(res) {
						if (res && res.error === 'No') {
							reloadSalesLeadList();
							$.alert({
								title: 'Saved',
								content: res.message || 'Installer updated.',
								type: 'green'
							});
						} else {
							$.alert({
								title: 'Error',
								content: (res && res.message) ? res.message : 'Unable to update installer.',
								type: 'red'
							});
						}
					}, 'json').fail(function() {
						$.alert({
							title: 'Error',
							content: 'Unable to update installer right now.',
							type: 'red'
						});
					}).always(function() {
						$btn.prop('disabled', false).text('Save');
					});

					return false;
				}
			},
			cancel: {
				text: 'Cancel'
			}
		}
	});
}

function openPostInstallerAssignmentDialog(leadId, rowData) {
	const currentPitUserId = String(rowData && rowData.__post_installer_id ? rowData.__post_installer_id : '');
	const currentPitUser = SALES_PIT_USERS.find(function(item) {
		return String(item.id || '') === currentPitUserId;
	});
	const isCompleted = String(rowData && rowData.__post_installer_completed ? rowData.__post_installer_completed : '0') === '1';

	$.confirm({
		title: 'Post Installer Assignment',
		columnClass: 'col-md-5 col-md-offset-3',
		content: ''
			+ '<div class="mb-2 text-muted" style="font-size:.82rem;">'
			+ 'LMSID: <strong>' + escapeHtml(leadId) + '</strong>'
			+ (currentPitUser ? ' • Current post installer: <strong>' + escapeHtml(currentPitUser.name || '') + '</strong>' : ' • Currently unassigned')
			+ (currentPitUser && isCompleted ? ' • PIT marked completed' : '')
			+ '</div>'
			+ '<div class="form-group mb-2">'
			+ '  <label class="form-label fw-semibold" style="font-size:.8rem;">Post installer</label>'
			+ '  <select id="listViewPitUserSelect" class="form-select form-select-sm">' + buildPostInstallerOptions(currentPitUserId) + '</select>'
			+ '</div>',
		buttons: {
			save: {
				text: 'Save',
				btnClass: 'btn-primary',
				action: function() {
					const pitUserId = String(this.$content.find('#listViewPitUserSelect').val() || '').trim();
					if (!pitUserId) {
						$.alert({
							title: 'Post installer required',
							content: 'Please choose a post installer.',
							type: 'orange'
						});
						return false;
					}

					const $btn = this.$$save;
					$btn.prop('disabled', true).text('Saving...');

					$.post(urlSalesPitAssign, {
						lead_id: leadId,
						post_installer_id: pitUserId
					}, function(res) {
						if (res && res.error === 'No') {
							reloadSalesLeadList();
							$.alert({
								title: 'Saved',
								content: res.message || 'Post installer updated.',
								type: 'green'
							});
						} else {
							$.alert({
								title: 'Error',
								content: (res && res.message) ? res.message : 'Unable to update post installer.',
								type: 'red'
							});
						}
					}, 'json').fail(function() {
						$.alert({
							title: 'Error',
							content: 'Unable to update post installer right now.',
							type: 'red'
						});
					}).always(function() {
						$btn.prop('disabled', false).text('Save');
					});

					return false;
				}
			},
			cancel: {
				text: 'Cancel'
			}
		}
	});
}

function unassignPostInstaller(leadId) {
	$.confirm({
		title: 'Unassign Post Installer',
		content: 'Remove the current post installer from this sales lead?',
		buttons: {
			confirm: {
				text: 'Unassign',
				btnClass: 'btn-danger',
				action: function() {
					const $btn = this.$$confirm;
					$btn.prop('disabled', true).text('Unassigning...');

					$.post(urlSalesPitUnassign, {
						lead_id: leadId
					}, function(res) {
						if (res && res.error === 'No') {
							reloadSalesLeadList();
							$.alert({
								title: 'Updated',
								content: res.message || 'Post installer unassigned.',
								type: 'green'
							});
						} else {
							$.alert({
								title: 'Error',
								content: (res && res.message) ? res.message : 'Unable to unassign post installer.',
								type: 'red'
							});
						}
					}, 'json').fail(function() {
						$.alert({
							title: 'Error',
							content: 'Unable to unassign post installer right now.',
							type: 'red'
						});
					}).always(function() {
						$btn.prop('disabled', false).text('Unassign');
					});

					return false;
				}
			},
			cancel: {
				text: 'Cancel'
			}
		}
	});
}

function openCaseStatusDialog(leadId, rowData) {
	const currentStatusId = String(rowData && rowData.__sale_status_id ? rowData.__sale_status_id : '');
	const currentStatus = SALES_CASE_STATUSES.find(function(item) {
		return String(item.id || '') === currentStatusId;
	});

	$.confirm({
		title: 'Change Overall Status',
		columnClass: 'col-md-5 col-md-offset-3',
		content: ''
			+ '<div class="mb-2 text-muted" style="font-size:.82rem;">'
			+ 'LMSID: <strong>' + escapeHtml(leadId) + '</strong>'
			+ (currentStatus ? ' • Current status: <strong>' + escapeHtml(currentStatus.name || '') + '</strong>' : '')
			+ '</div>'
			+ '<div class="form-group mb-2">'
			+ '  <label class="form-label fw-semibold" style="font-size:.8rem;">Overall status</label>'
			+ '  <select id="listViewStatusSelect" class="form-select form-select-sm">' + buildSalesStatusOptions(currentStatusId) + '</select>'
			+ '</div>'
			+ '<div class="form-group">'
			+ '  <label class="form-label fw-semibold" style="font-size:.8rem;">Remark / reason</label>'
			+ '  <textarea id="listViewStatusReason" class="form-control form-control-sm" rows="3" placeholder="Optional reason"></textarea>'
			+ '</div>',
		buttons: {
			save: {
				text: 'Update',
				btnClass: 'btn-primary',
				action: function() {
					const statusId = String(this.$content.find('#listViewStatusSelect').val() || '').trim();
					const reason = String(this.$content.find('#listViewStatusReason').val() || '').trim();
					if (!statusId) {
						$.alert({
							title: 'Status required',
							content: 'Please choose an overall status.',
							type: 'orange'
						});
						return false;
					}

					const $btn = this.$$save;
					$btn.prop('disabled', true).text('Updating...');

					$.post(urlSalesChangeStatus, {
						lead_id: leadId,
						status: statusId,
						reason: reason
					}, function(res) {
						if (res && res.error === 'No') {
							reloadSalesLeadList();
							$.alert({
								title: 'Updated',
								content: res.message || 'Overall status updated.',
								type: 'green'
							});
						} else {
							$.alert({
								title: 'Error',
								content: (res && res.message) ? res.message : 'Unable to update overall status.',
								type: 'red'
							});
						}
					}, 'json').fail(function() {
						$.alert({
							title: 'Error',
							content: 'Unable to update overall status right now.',
							type: 'red'
						});
					}).always(function() {
						$btn.prop('disabled', false).text('Update');
					});

					return false;
				}
			},
			cancel: {
				text: 'Cancel'
			}
		}
	});
}

function updateSalesSummaryDetailsUI() {
	const isOpen = !!salesSummaryOpen;
	$('#toggleSalesSummaryDetails')
		.toggleClass('is-open', isOpen)
		.attr('aria-expanded', isOpen ? 'true' : 'false');
	$('#salesSummaryToggleText').text(isOpen ? 'Hide Status Details' : 'Show Status Details');
	$('#salesSummaryDetails').toggleClass('d-none', !isOpen);
}

function renderSalesSummary(summary) {
	const activeListKey = String(typeof list_key !== 'undefined' ? list_key : '').trim();
	if (activeListKey !== 'sales_leads' && activeListKey !== 'all_leads') return;

	const totals = summary && summary.totals ? summary.totals : {};
	if (activeListKey === 'all_leads') {
		const activeMetric = String((window.EXTRA_DT_FILTERS || {}).dashboard_metric || 'total_leads').trim() || 'total_leads';
		const metricCards = [
			{ label: 'Total Leads', value: formatSalesSummaryNumber(totals.total_leads || 0), metric: 'total_leads', color: '#5b8def' },
			{ label: 'Open Leads', value: formatSalesSummaryNumber(totals.open_leads || 0), metric: 'open_leads', color: '#10b981' },
			{ label: 'Follow-up', value: formatSalesSummaryNumber(totals.followup_leads || 0), metric: 'followup_leads', color: '#f97316' },
			{ label: 'Closed Qualified', value: formatSalesSummaryNumber(totals.closed_qualified || 0), metric: 'closed_qualified', color: '#14b8a6' },
			{ label: 'Closed Not Qualified', value: formatSalesSummaryNumber(totals.closed_not_qualified || 0), metric: 'closed_not_qualified', color: '#ef4444' },
			{ label: 'Sale Leads', value: formatSalesSummaryNumber(totals.sale_leads || 0), metric: 'sales_leads', color: '#8b5cf6' }
		];

		$('#salesSummarySubtext').text('Live totals for the current all leads result set');
		$('#salesSummaryStatusChips').show().html(metricCards.map(function(card) {
			return ''
				+ '<button type="button" class="sales-summary-status-chip js-summary-metric-filter' + (activeMetric === card.metric ? ' is-active' : '') + '" data-metric="' + card.metric + '">'
				+ '  <span>' + $('<div>').text(card.label).html() + '</span>'
				+ '  <span class="sales-summary-status-badge" style="background:' + card.color + ';">' + card.value + '</span>'
				+ '</button>';
		}).join(''));
		$('#salesSummaryMetrics').addClass('is-hidden').empty();
		$('#salesSummaryDetails').hide().addClass('d-none').empty();
		return;
	}

	const statuses = Array.isArray(summary && summary.statuses) ? summary.statuses : [];
	const activeStatusFilter = String((window.EXTRA_DT_FILTERS || {}).case_status_ids || '')
		.split(',')
		.map(function(id) { return String(id || '').trim(); })
		.filter(Boolean);

	const metricCards = [
		{ label: 'Total Leads', value: formatSalesSummaryNumber(totals.total_leads || 0) },
		{ label: 'Active Attention', value: formatSalesSummaryNumber(totals.active_attention || 0) },
		{ label: 'Total PV kW', value: formatSalesSummaryNumber(totals.total_pv_kw || 0, 2) },
		{ label: 'Total BTY kW', value: formatSalesSummaryNumber(totals.total_bty_kw || 0, 2) },
		{ label: 'PV STCs', value: formatSalesSummaryNumber(totals.pv_stcs || 0) },
		{ label: 'BTY STCs', value: formatSalesSummaryNumber(totals.bty_stcs || 0) }
	];

	$('#salesSummaryMetrics').removeClass('is-hidden').html(metricCards.map(function(card) {
		return ''
			+ '<div class="sales-summary-metric">'
			+ '  <div class="sales-summary-metric-label">' + card.label + '</div>'
			+ '  <div class="sales-summary-metric-value">' + card.value + '</div>'
			+ '</div>';
	}).join(''));

	$('#salesSummaryStatusChips').html(statuses.map(function(status) {
		const color = String(status.color_code || '#0ea5e9');
		const isActive = activeStatusFilter.indexOf(String(status.status_id)) !== -1;
		return ''
			+ '<button type="button" class="sales-summary-status-chip' + (isActive ? ' is-active' : '') + '" data-status-id="' + status.status_id + '">'
			+ '  <span>' + $('<div>').text(status.case_status || 'Unknown').html() + '</span>'
			+ '  <span class="sales-summary-status-badge" style="background:' + color + ';">' + formatSalesSummaryNumber(status.cnt || 0) + '</span>'
			+ '</button>';
	}).join(''));

	const detailRows = statuses.filter(function(status) {
		return Number(status.cnt || 0) > 0;
	});

	if (!detailRows.length) {
		$('#salesSummaryDetails').html('<div class="sales-summary-empty">No status-wise leads found for the current filters.</div>');
	} else {
		$('#salesSummaryDetails').html(
			'<div class="table-responsive">'
			+ '<table class="sales-summary-detail-table">'
			+ '<thead><tr><th>Status</th><th>Leads</th><th>PV kW</th><th>BTY kW</th><th>PV STCs</th><th>BTY STCs</th></tr></thead>'
			+ '<tbody>'
			+ detailRows.map(function(status) {
				return ''
					+ '<tr>'
					+ '  <td>' + $('<div>').text(status.case_status || 'Unknown').html() + '</td>'
					+ '  <td>' + formatSalesSummaryNumber(status.cnt || 0) + '</td>'
					+ '  <td>' + formatSalesSummaryNumber(status.pv_size || 0, 2) + '</td>'
					+ '  <td>' + formatSalesSummaryNumber(status.bty_size || 0, 2) + '</td>'
					+ '  <td>' + formatSalesSummaryNumber(status.pv_stcs || 0) + '</td>'
					+ '  <td>' + formatSalesSummaryNumber(status.bty_stcs || 0) + '</td>'
					+ '</tr>';
			}).join('')
			+ '</tbody></table></div>'
		);
	}

	updateSalesSummaryDetailsUI();
}

function fetchSalesLeadSummary() {
	const activeListKey = String(typeof list_key !== 'undefined' ? list_key : '').trim();
	if (activeListKey !== 'sales_leads' && activeListKey !== 'all_leads') return;

	if (salesSummaryXHR && salesSummaryXHR.readyState !== 4) {
		try { salesSummaryXHR.abort(); } catch (e) {}
	}

	const payload = Object.assign({}, window.EXTRA_DT_FILTERS || {}, {
		list_key: list_key,
		view_id: parseInt($('#savedViewSelect').val() || getQueryParam('view_id') || '0', 10) || 0
	});

	if (window.ADV_FILTER_JSON) {
		payload.adv_rules = window.ADV_FILTER_JSON;
	}

	salesSummaryXHR = $.ajax({
		url: urlStatusSummary,
		type: 'POST',
		dataType: 'json',
		data: payload,
		success: function(res) {
			if (!res || res.error === 'Yes') return;
			renderSalesSummary(res);
		}
	});
}

function syncQuickFilterUI() {
	if (String(typeof list_key !== 'undefined' ? list_key : '') === 'sales_leads') {
		syncSalesQuickFilterUI();
		syncSalesExpiryAlertUI();
		return;
	}
	if (String(typeof list_key !== 'undefined' ? list_key : '') === 'all_leads') {
		syncSalesExpiryAlertUI();
		syncAllLeadsQuickFilterUI();
		return;
	}
	syncQuickDateFilterUI();
}

function syncAllLeadsQuickFilterUI() {
	const filters = window.EXTRA_DT_FILTERS || {};
	const assignStatus = String(filters.assign_status || '').trim();
	const salesRepFilter = String(filters.sales_rep_filter || '').trim();
	const salesRepIds = salesRepFilter
		? salesRepFilter.split(',').map(function(item) { return String(item || '').trim(); }).filter(Boolean)
		: [];
	const activeMetric = String(filters.dashboard_metric || 'total_leads').trim() || 'total_leads';
	const period = String(filters.period || '').trim();
	const dateType = String(filters.date_type || 'interaction_date').trim();
	const quotationExpiring = String(filters.quotation_expiring || '').trim() === '1';
	const followupState = String(filters.followup_state || '').trim();
	const quotationLifecycle = String(filters.quotation_lifecycle || '').trim();
	const hasQuickFilter = assignStatus !== '' || salesRepIds.length > 0 || activeMetric !== 'total_leads' || quotationExpiring || followupState !== '' || quotationLifecycle !== '' || period !== '';
	let summaryLabel = 'No quick lead filter applied';

	syncQuickDateFilterUI();

	if (quotationExpiring) {
		summaryLabel = 'Quotation expiring soon';
	} else if (quotationLifecycle) {
		const quotationLabels = {
			sent: 'Quote sent',
			viewed: 'Quote viewed',
			approved: 'Quote approved',
			expired: 'Quote expired',
			expiring: 'Quote expiring'
		};
		summaryLabel = quotationLabels[quotationLifecycle] || 'Quotation filter active';
	} else if (followupState) {
		const followupLabels = {
			due_today: 'Follow-up due today',
			overdue: 'Overdue follow-up',
			no_followup: 'No follow-up'
		};
		summaryLabel = followupLabels[followupState] || 'Follow-up filter active';
	} else if (salesRepIds.length > 0) {
		const matchedReps = (Array.isArray(SALES_REP_USERS) ? SALES_REP_USERS : []).filter(function(user) {
			return salesRepIds.indexOf(String(user.id || '')) !== -1;
		}).map(function(user) {
			return user.name;
		});
		summaryLabel = matchedReps.length <= 2
			? ('Sales rep: ' + matchedReps.join(', '))
			: ('Sales rep: ' + matchedReps.slice(0, 2).join(', ') + ' +' + (matchedReps.length - 2));
	} else if (assignStatus) {
		const assignLabels = {
			Assign: 'Assigned leads',
			Assign_open: 'Assigned open leads',
			Assign_close: 'Assigned closed leads',
			Unassign: 'Unassigned leads',
			Unassign_open: 'Unassigned open leads',
			Unassign_close: 'Unassigned closed leads'
			};
		summaryLabel = assignLabels[assignStatus] || 'Assigned lead filter active';
	} else if (activeMetric !== 'total_leads') {
		const metricLabels = {
			open_leads: 'Open leads',
			followup_leads: 'Follow-up leads',
			closed_qualified: 'Closed qualified',
			closed_not_qualified: 'Closed not qualified',
			sales_leads: 'Sale leads'
		};
		summaryLabel = (metricLabels[activeMetric] || 'Lead metric filter') + ' selected';
	} else if (period !== '') {
		const dateLabel = getQuickFilterLabel(period, String(filters.date_from || '').trim(), String(filters.date_to || '').trim());
		summaryLabel = dateLabel + ' • ' + (dateType === 'create_date' ? 'Create Date' : 'Interaction Date');
	}

	$('#filterByAssignStatus').val(assignStatus);
	$('#filterBySalesRep').val(salesRepIds).trigger('change.select2');
	$('#quickAllLeadWorkloadFilters [data-followup-state]').removeClass('active');
	$('#quickAllLeadQuotationFilters [data-quotation-lifecycle]').removeClass('active');
	if (followupState) {
		$('#quickAllLeadWorkloadFilters [data-followup-state="' + followupState + '"]').addClass('active');
	}
	if (quotationLifecycle) {
		$('#quickAllLeadQuotationFilters [data-quotation-lifecycle="' + quotationLifecycle + '"]').addClass('active');
	}
	if (quotationExpiring) {
		$('#quickAllLeadQuotationFilters [data-quotation-lifecycle="expiring"]').addClass('active');
	}
	$('#quickFilterStatus')
		.text(summaryLabel)
		.toggleClass('is-active', hasQuickFilter);
	$('#quickFilterCompactStatus').text(hasQuickFilter ? summaryLabel : 'All Leads');
	$('#quickFilterSummary').text(hasQuickFilter ? 'Focused on the selected all leads quick filter' : 'Date, follow-up, sales rep and quotation filters for all leads');
	$('#quickFilterToggle')
		.toggleClass('is-active', hasQuickFilter)
		.attr('title', hasQuickFilter ? ('Quick lead filters: ' + summaryLabel) : 'Quick lead filters');
	const isCustomRangeActive = String(filters.period || '').trim() === 'custom';
	$('#quickDateRangePanel').toggleClass('is-open', isCustomRangeActive);
	$('#btnToggleQuickDateRange').toggleClass('is-active', isCustomRangeActive);
}

function initAllLeadsQuickFilters() {
	const $salesRep = $('#filterBySalesRep');
	if (!$salesRep.length || typeof $.fn.select2 !== 'function') return;
	if ($salesRep.hasClass('select2-hidden-accessible')) {
		$salesRep.select2('destroy');
	}
	$salesRep.select2({
		width: '100%',
		placeholder: $salesRep.data('placeholder') || 'Filter by sales rep',
		allowClear: true,
		closeOnSelect: false
	});
}

function getQuickFilterLabel(period, dateFrom, dateTo) {
	const labels = {
		today: 'Today',
		yesterday: 'Yesterday',
		this_week: 'This Week',
		last_week: 'Last Week',
		this_month: 'This Month',
		last_month: 'Last Month',
		this_year: 'This Year',
		last_year: 'Last Year'
	};

	if (period === 'custom' && dateFrom && dateTo) {
		return 'Custom: ' + dateFrom + ' to ' + dateTo;
	}

	return labels[period] || 'All Time';
}

function syncQuickDateFilterUI() {
	const filters = window.EXTRA_DT_FILTERS || {};
	const dateType = filters.date_type || 'interaction_date';
	const period = filters.period || '';
	const dateFrom = filters.date_from || '';
	const dateTo = filters.date_to || '';
	const summaryLabel = period ? getQuickFilterLabel(period, dateFrom, dateTo) : 'All Time';
	const dateTypeLabel = dateType === 'create_date' ? 'Create Date' : 'Interaction Date';
	const summaryCopy = period
		? 'Focused on ' + summaryLabel.toLowerCase() + ' using ' + dateTypeLabel.toLowerCase()
		: 'Daily, weekly, monthly and custom lead tracking filters using ' + dateTypeLabel.toLowerCase();

	$('#quickDateFilters .quick-filter-chip[data-period]').removeClass('active');
	$('#quickDateFilters .quick-filter-chip[data-period]').each(function() {
		if (String($(this).data('period') || '') === String(period)) {
			$(this).addClass('active');
		}
	});
	$('#btnToggleQuickDateRange').toggleClass('active', period === 'custom');

	$('#quickDateFrom').val(period === 'custom' ? dateFrom : '');
	$('#quickDateTo').val(period === 'custom' ? dateTo : '');
	$('#quickDateTypeToggle .quick-filter-type-btn').removeClass('active').attr('aria-pressed', 'false');
	$('#quickDateTypeToggle .quick-filter-type-btn[data-date-type="' + dateType + '"]').addClass('active').attr('aria-pressed', 'true');
	$('#quickFilterStatus')
		.text(period ? (summaryLabel + ' • ' + dateTypeLabel) : ('No quick date filter applied • ' + dateTypeLabel))
		.toggleClass('is-active', !!period);
	$('#quickFilterCompactStatus').text(summaryLabel);
	$('#quickFilterSummary').text(summaryCopy);
	$('#quickFilterToggle')
		.toggleClass('is-active', !!period)
		.attr('title', period ? ('Quick date filters: ' + summaryLabel) : 'Quick date filters');
}

function applyQuickDateFilter(period, dateFrom = '', dateTo = '') {
	const dateType = ($('#quickDateTypeToggle .quick-filter-type-btn.active').data('dateType') || (window.EXTRA_DT_FILTERS || {}).date_type || 'interaction_date');

	window.EXTRA_DT_FILTERS = Object.assign({}, window.EXTRA_DT_FILTERS, {
		date_type: dateType,
		period: period || '',
		date_from: dateFrom || '',
		date_to: dateTo || ''
	});

	setQueryParam('date_type', dateType);
	setQueryParam('period', period || null);
	setQueryParam('date_from', period === 'custom' ? (dateFrom || null) : null);
	setQueryParam('date_to', period === 'custom' ? (dateTo || null) : null);

	syncQuickDateFilterUI();
	syncQuickFilterUI();
	clearBulkSelection();

	if (window.leadsDT) {
		window.leadsDT.ajax.reload(null, true);
	}
}

function setQuickFilterOpenState(isOpen) {
	const $card = $('#quickFilterCard');
	$card.toggleClass('is-open', !!isOpen).toggleClass('d-none', !isOpen);
	$('#quickFilterToggle').attr('aria-expanded', isOpen ? 'true' : 'false');
}

window.handleAdvancedSearchResult = function(res) {
	if (!res || res.status === false) return;

	if (res.adv_rules_json) {
		window.ADV_FILTER_JSON = res.adv_rules_json;
	} else {
		window.ADV_FILTER_JSON = '';
	}

	clearBulkSelection();

	if (window.leadsDT) {
		window.leadsDT.ajax.reload(null, true);
	}

	if (typeof loadSavedFilters === 'function') {
		loadSavedFilters();
	}
};

/* =========================
   Views dropdown
========================= */
function toggleViewMenu(){
	const id = $('#savedViewSelect').val();
	const meta = id ? VIEWS_INDEX[id] : null;
	const has = !!meta;

	const isOwner = meta ? (parseInt(meta.is_owner)===1) : false;
	const canEdit = meta ? (parseInt(meta.can_edit)===1) : false;

	$('#btnEditView').prop('disabled', !(has && (isOwner || canEdit)));
	$('#btnDeleteView').prop('disabled', !(has && isOwner));
	$('#btnShareView').prop('disabled', !(has && isOwner));
	$('#btnDuplicateView').prop('disabled', !has);
}

function updatePageTitle(){
	const defaultTitle = <?= json_encode($list_key === 'sales_leads' ? 'Sales Leads' : 'All Leads') ?>;
	const id = $('#savedViewSelect').val();
	const meta = id ? VIEWS_INDEX[id] : null;
	const nextTitle = (meta && (meta.menu_label || meta.view_name)) ? (meta.menu_label || meta.view_name) : defaultTitle;
	$('#leadsPageTitleText').text(nextTitle);
}

function loadViews(selectedId = null, opts = { initDT: false }) {
	const $sel = $('#savedViewSelect');

	if (loadViewsXHR && loadViewsXHR.readyState !== 4) {
		try { loadViewsXHR.abort(); } catch(e) {}
	}

	$sel.html('<option value="">Saved Views...</option>');

	loadViewsXHR = $.getJSON(urlViews, function(res){
		VIEWS_INDEX = {};

		const views  = res.views || [];
		const owned  = views.filter(v => v.scope === 'owned');
		const shared = views.filter(v => v.scope === 'shared');

		if (owned.length){
			const $og = $('<optgroup>', { label: 'My Views' });
			owned.forEach(v => {
				VIEWS_INDEX[v.id] = v;
				const name = v.view_name + (parseInt(v.is_default)===1 ? ' (Default)' : '');
				$('<option>', { value: v.id, text: name }).appendTo($og);
			});
			$sel.append($og);
		}

		if (shared.length){
			const $og = $('<optgroup>', { label: 'Shared with me' });
			shared.forEach(v => {
				VIEWS_INDEX[v.id] = v;
				$('<option>', { value: v.id, text: v.view_name }).appendTo($og);
			});
			$sel.append($og);
		}

		if (selectedId) $sel.val(String(selectedId));

		toggleViewMenu();
		updatePageTitle();

		if (opts && opts.initDT) {
			const vid = parseInt($sel.val() || '0', 10) || 0;
			loadColumnsAndInit(vid || null);
		}
	});
}

/* =========================
   DataTable init (single-flight)
========================= */
let initDTToken = 0;

function initLeadsPageTooltips(scope = document) {
	const root = scope && scope.querySelectorAll ? scope : document;
	const nodes = root.querySelectorAll('[title], [data-bs-toggle="tooltip"]');
	nodes.forEach(function(el) {
		const title = String(el.getAttribute('title') || '').trim();
		if (!title || typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
		if (!el.getAttribute('data-bs-toggle')) {
			el.setAttribute('data-bs-toggle', 'tooltip');
		}
		if (!el.getAttribute('data-bs-placement')) {
			el.setAttribute('data-bs-placement', 'top');
		}
		const existing = bootstrap.Tooltip.getInstance(el);
		if (existing) existing.dispose();
		new bootstrap.Tooltip(el, {
			container: 'body',
			trigger: 'hover focus'
		});
	});
}

function loadColumnsAndInit(viewId) {
	const myToken = ++initDTToken;

	if ($.fn.dataTable.isDataTable('#leadsTable')) {
		try { $('#leadsTable').DataTable().clear().destroy(); } catch(e) {}
	}
	leadsDT = null;

	$('#leadsTable_wrapper').remove();
	$('.DTFC_LeftWrapper, .DTFC_RightWrapper').remove();
	$('.fixedHeader-floating, .fixedHeader-locked').remove();

	if (!$('#leadsTable').length) {
		$('.text-nowrap').html(`
		  <table id="leadsTable" class="datatables-basic table table-bordered table-responsive">
			<thead><tr></tr></thead>
			<tbody></tbody>
		  </table>
		`);
	} else {
		$('#leadsTable').html('<thead><tr></tr></thead><tbody></tbody>');
	}

	const params = new URLSearchParams();
	if (viewId) params.append('view_id', viewId);
	if (list_key) params.append('list_key', list_key);

	const qs = '?' + params.toString();

	$.getJSON(urlColumns + qs, function(res){
		if (myToken !== initDTToken) return;

		let ths = '';

		if (HAS_ANY_BULK_ACTION) {
			ths += '<th data-sort-pick="0" style="width:45px;"><div class="row-check-wrap"><input type="checkbox" id="selectAllPage" class="form-check-input" title="Select all on this page"></div></th>';
		}

		ths += '<th data-sort-pick="0">S.No</th>';
		ths += '<th data-sort-pick="0">Action</th>';

		(res.columns || []).forEach(function(c){
			const pick = (c.orderable === false) ? 0 : 1;
			ths += '<th data-sort-pick="'+pick+'">'+c.title+'</th>';
		});
		$('#leadsTable thead tr').html(ths);

		const columnsConfig = [];

		if (HAS_ANY_BULK_ACTION) {
			columnsConfig.push({
				data: null,
				orderable: false,
				searchable: false,
				className: 'text-center',
				width: '45px',
				render: function (data, type, row) {
					const leadId = row._id || row.id || row.lead_id || '';
					const checked = selectedLeadIds.has(String(leadId)) ? 'checked' : '';
					return `
						<div class="row-check-wrap">
							<input type="checkbox" class="form-check-input lead-row-checkbox" value="${leadId}" ${checked}>
						</div>
					`;
				}
			});
		}

		columnsConfig.push(
			{
				data: null,
				orderable: false,
				searchable: false,
				className: 'text-center',
				width: '60px',
				render: function (data, type, row, meta) {
					return meta.row + meta.settings._iDisplayStart + 1;
				}
			},
			{
				data: 'actions',
				orderable: false,
				searchable: false,
				className: 'text-center',
				width: '50px',
				render: function (rawActions, type, row) {
					const actions = parseActionsPayload(rawActions);
					if (!actions.length) return '';

					const payload = encodeURIComponent(JSON.stringify(actions));

					return ''
						+ '<button type="button"'
						+ ' class="btn btn-sm btn-icon btn-outline-secondary lead-menu-btn"'
						+ ' data-lead_id="' + row._id + '"'
						+ ' data-actions="' + payload + '"'
						+ ' title="More actions">'
						+ '   <i class="icon-base ri ri-more-2-fill"></i>'
						+ '</button>';
				}
			}
		);

		(res.columns || []).forEach(function(c){
			columnsConfig.push({
				data: c.data,
				name: c.sort_expression || c.name || c.data,
				orderable: (c.orderable ?? true),
				searchable: (c.searchable ?? true),
			});
		});

		leadsDT = AppDataTable.init('#leadsTable', {
			processing: true,
			serverSide: true,
			responsive: false,
			fixedHeader: true,
			scrollX: true,
			fixedLeft: fixedLeftCount,
			tabletFixedLeft: fixedLeftCount,
			mobileFixedLeft: 0,
			pageLength: res.page_length || 25,
			ajax: {
				url: urlData,
				type: 'POST',
				data: function(d){
					if (viewId) d.view_id = viewId;
					d.list_key = list_key;
					if (window.ADV_FILTER_JSON) d.adv_rules = window.ADV_FILTER_JSON;
					if (window.EXTRA_DT_FILTERS) { $.extend(d, window.EXTRA_DT_FILTERS); }
				}
			},
			columns: columnsConfig,
			createdRow: function(row, data) {
				if (String(typeof list_key !== 'undefined' ? list_key : '') !== 'sales_leads') return;
				applySalesLeadRowColorToRow($(row), String(data.__sale_status_color || '').trim());
			},
			order: [[defaultOrderIndex, 'desc']],
			autoWidth: false,
			layout: {
				topStart:  'pageLength',
				topEnd:    'search',
				top2Start: 'info',
				top2End:   'paging'
			}
		});

		window.leadsDT = leadsDT;

		const ns = '.leadsDT';
		$('#leadsTable').off(ns);

		$('#leadsTable').on('draw.dt' + ns, function () {
			requestAnimationFrame(function () {
				restoreRowSelections();
				updateBulkActionBar();
				dtRelayout(leadsDT);
				applySalesLeadRowColors();
				initLeadsPageTooltips(document);
				try { highlightSortedColumn(leadsDT); } catch(e) {}

				// Update total count badge
				try {
					var info = leadsDT.page.info();
					var activeCount = info ? (info.recordsDisplay ?? info.recordsTotal ?? 0) : 0;
					if (activeCount > 0) {
						$('#leadsTotalBadge').text(activeCount.toLocaleString()).show();
					} else {
						$('#leadsTotalBadge').hide();
					}
				} catch(e) {}

				fetchSalesLeadSummary();
			});
		});

		$('#leadsTable').on('order.dt' + ns, function () {
			requestAnimationFrame(function (){
				dtRelayout(leadsDT);
				try { highlightSortedColumn(leadsDT); } catch(e) {}
			});
		});

		setTimeout(function(){
			restoreRowSelections();
			updateBulkActionBar();
			dtRelayout(leadsDT);
			initLeadsPageTooltips(document);
			try { highlightSortedColumn(leadsDT); } catch(e) {}
		}, 100);

		setupUserSortDropdown(leadsDT, 'leadsTable', '#dtSortUI');
		initHeaderTooltips('#leadsTable');
		initLeadsPageTooltips(document);
	});
}

function clearAdvanceSearchUI(){
	const $clearBtn = $('#adv_clear, #btnAdvClear, [data-adv-clear="1"]').first();
	if ($clearBtn.length) { $clearBtn.trigger('click'); return; }

	if ($.fn && $.fn.queryBuilder) {
		const $qb = $('#adv_qb, #query_builder, .query-builder').first();
		if ($qb.length && $qb.data('queryBuilder')) {
			try { $qb.queryBuilder('reset'); } catch(e) {}
			try { $qb.queryBuilder('clear'); } catch(e) {}
			return;
		}
	}

	const form = document.querySelector('#offcanvasScroll form, #offcanvasScrollForm, #advanceSearchForm');
	if (form) form.reset();
}

function resetAllFiltersAndReload() {
	function refreshSelectUi($el) {
		if (!$el || !$el.length) return;
		if ($el.hasClass('select2-hidden-accessible')) {
			$el.trigger('change.select2');
		}
	}

	window.ADV_FILTER_JSON = '';
	window.EXTRA_DT_FILTERS = {};
	setQueryParam('date_type', null);
	setQueryParam('period', null);
	setQueryParam('date_from', null);
	setQueryParam('date_to', null);
	setQueryParam('product_type', null);
	setQueryParam('pit_status', null);
	setQueryParam('active_attention', null);
	setQueryParam('open_complaint', null);
	setQueryParam('rebate_expiring', null);
	setQueryParam('pre_approval_expiring', null);
	setQueryParam('quote_pending_upload', null);
	setQueryParam('quotation_expiring', null);
	setQueryParam('followup_state', null);
	setQueryParam('quotation_lifecycle', null);
	setQueryParam('case_status_ids', null);
	setQueryParam('assign_status', null);
	setQueryParam('sales_rep_filter', null);
	setQueryParam('dashboard_metric', null);
	clearBulkSelection();

	const $sv = $('#savedViewSelect');
	const hadSavedView = !!(parseInt($sv.val() || '0', 10) || 0);
	if ($sv.length) {
		$sv.val('');
		refreshSelectUi($sv);
	}

	const $sf = $('#savedFilterSelect');
	if ($sf.length) {
		$sf.val('');
		refreshSelectUi($sf);
	}

	const $caseStatus = $('[name="filter_by_case_status"]');
	if ($caseStatus.length) {
		$caseStatus.val(null);
		refreshSelectUi($caseStatus);
	}

	const $pitStatus = $('#filterByPitStatus');
	if ($pitStatus.length) {
		$pitStatus.val('');
	}

	const $assignStatus = $('#filterByAssignStatus');
	if ($assignStatus.length) {
		$assignStatus.val('');
	}

	const $salesRep = $('#filterBySalesRep');
	if ($salesRep.length) {
		$salesRep.val(null);
		refreshSelectUi($salesRep);
	}

    $('.js-select2').each(function () {
        const $el = $(this);
        if ($el.is('#savedViewSelect') || $el.is('#savedFilterSelect')) return;
        if ($el.attr('name') === 'filter_by_case_status') return;
        $el.val(null);
		refreshSelectUi($el);
    });

	if (window.leadsDT) {
		try {
			window.leadsDT.search('');
			if (window.leadsDT.columns) window.leadsDT.columns().search('');
		} catch(e) {}
	}

	clearAdvanceSearchUI();
	syncQuickFilterUI();
	toggleViewMenu();
	updatePageTitle();

	setTimeout(function() {
		if (hadSavedView) {
			loadColumnsAndInit(null);
		} else if (window.leadsDT) {
			window.leadsDT.ajax.reload(null, true);
		} else if (typeof leadsDT !== 'undefined' && leadsDT) {
			leadsDT.ajax.reload(null, true);
		}
	}, 50);
}

function copyTextToClipboard(text, callback) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text)
            .then(function() {
                if (typeof callback === 'function') callback();
            })
            .catch(function() {
                fallbackCopyTextToClipboard(text, callback);
            });
    } else {
        fallbackCopyTextToClipboard(text, callback);
    }
}

function fallbackCopyTextToClipboard(text, callback) {
    var $temp = $('<textarea>');
    $('body').append($temp);
    $temp.val(text).select();
    document.execCommand('copy');
    $temp.remove();

    if (typeof callback === 'function') callback();
}

/* =========================
   Lead action handler
========================= */
function handleLeadAction(action, leadId, meta){
	switch(action){
		case 'edit_lead':
			AppOffcanvas.open({
				title   : "Edit lead",
				url     : "<?= base_url('leads/lead_form');?>",
				method  : "POST",
				postData: { action: 'Edit', lead_id: leadId },
				size    : "75%",
				onSuccess: function(){
					if (leadsDT) leadsDT.ajax.reload(null, false);
				}
			});
			break;

		case 'lead_view':
			AppOffcanvas.open({
				title   : "Lead detail",
				url     : "<?= base_url();?>"+"/leads/"+leadId+"/timeline",
				method  : "GET",
				postData: {},
				size    : "75%",
			});
			break;

		case 'leads.salesform':

			var url = "<?= site_url('salesform/') ?>" + leadId;
			window.open(url, '_blank');

			break;

		case 'change_status':
			AppOffcanvas.open({
				title   : "Change lead status",
				url     : "<?= base_url('leads/status_form');?>",
				method  : "POST",
				postData: { lead_id: leadId },
				size    : "60%",
				onSuccess: function(){
					if (leadsDT) leadsDT.ajax.reload(null, false);
				}
			});
			break;

		case 'delete':
			if (!confirm('Are you sure?')) return;
			$.post("<?= site_url('leads/delete'); ?>", { id: leadId }, function(res){
				if (res.status) {
					if (leadsDT) leadsDT.ajax.reload(null, false);
				} else {
					$.alert(res.message || 'Delete failed');
				}
			}, 'json');
			break;

		case 'copy_to_clipboard':

			$.post("<?= site_url('leads/copy_to_clipboard'); ?>", { lead_id: leadId }, function(res) {
				if (res.status || res.error === "No") {

					var d = res.data || {};

					var lines = [];

					if (d.id) { lines.push('LMSID : ' + d.id); }
					if (d.customer_name) { lines.push('Customer name : ' + d.customer_name); }
					if (d.phone_no) { lines.push('Phone No. : ' + d.phone_no); }
					if (d.mobile_no) { lines.push('Mobile No. : ' + d.mobile_no); }
					if (d.customer_address) { lines.push('Address : ' + d.customer_address); }

					var copyText = lines.join('\n');

					if (!copyText) {
						$.alert('Nothing to copy');
						return;
					}

					copyTextToClipboard(copyText, function() {
						show_success_alert('Copied to clipboard');
					});
				} else {
					show_error_alert(res.message || 'Copy failed');
				}
			}, 'json');

			break;

		case 'upload_document':
			AppOffcanvas.open({
				title   : "Upload document",
				url     : "<?= base_url('upload-documents/upload_document_form');?>",
				method  : "POST",
				postData: { lead_id: leadId },
				size    : "60%",
				onSuccess: function(){
					if (leadsDT) leadsDT.ajax.reload(null, false);
				}
			});
			break;

		default:
			console.log('Unhandled action:', action, 'for lead', leadId, meta);
			break;
	}
}

$(function(){

	loadSavedFilters();
	initSelect2();
	initAllLeadsQuickFilters();
	syncQuickFilterUI();
	updateSalesSummaryDetailsUI();
	setQuickFilterOpenState(false);

	$('#quickFilterToggle').off('click.quickFilterToggle').on('click.quickFilterToggle', function(){
		const willOpen = !$('#quickFilterCard').hasClass('is-open');
		setQuickFilterOpenState(willOpen);
	});

	$('#btnCloseQuickFilter').off('click.closeQuickFilter').on('click.closeQuickFilter', function(){
		setQuickFilterOpenState(false);
	});

	$('#btnApplySavedFilter').off('click').on('click', function() {
		const id = $('#savedFilterSelect').val();
		if (!id) {
			alert('Please select a saved filter.');
			return;
		}
		applySavedFilter(id);
	});

	$('[name="filter_by_case_status"]').off('change').on('change', function () {
		applyTableFilter('case_status_ids', $(this).val() || []);
	});

	$('#filterByPitStatus').off('change.pitStatus').on('change.pitStatus', function () {
		const value = String($(this).val() || '').trim();
		setQueryParam('pit_status', value || null);
		applyTableFilter('pit_status', value);
	});

	$('#filterByAssignStatus').off('change.assignStatus').on('change.assignStatus', function () {
		const value = String($(this).val() || '').trim();
		setQuickFilterOpenState(true);
		setQueryParam('assign_status', value || null);
		applyTableFilter('assign_status', value);
	});

	$('#filterBySalesRep').off('change.salesRepFilter').on('change.salesRepFilter', function () {
		const value = ($(this).val() || [])
			.map(function(item) { return String(item || '').trim(); })
			.filter(Boolean)
			.join(',');
		setQuickFilterOpenState(true);
		setQueryParam('sales_rep_filter', value || null);
		applyTableFilter('sales_rep_filter', value);
	});

	$(document).off('click.allLeadFollowupFilter').on('click.allLeadFollowupFilter', '#quickAllLeadWorkloadFilters [data-followup-state]', function() {
		const value = String($(this).data('followupState') || '').trim();
		const currentValue = String((window.EXTRA_DT_FILTERS || {}).followup_state || '').trim();
		const nextValue = currentValue === value ? '' : value;
		setQuickFilterOpenState(true);
		setQueryParam('followup_state', nextValue || null);
		applyTableFilter('followup_state', nextValue);
	});

	$(document).off('click.allLeadQuotationFilter').on('click.allLeadQuotationFilter', '#quickAllLeadQuotationFilters [data-quotation-lifecycle]', function() {
		const value = String($(this).data('quotationLifecycle') || '').trim();
		const currentValue = String((window.EXTRA_DT_FILTERS || {}).quotation_lifecycle || '').trim();
		const nextValue = currentValue === value ? '' : value;
		setQuickFilterOpenState(true);
		setQueryParam('quotation_lifecycle', nextValue || null);
		applyTableFilter('quotation_lifecycle', nextValue);
	});

	$(document).off('click.salesSummaryToggle').on('click.salesSummaryToggle', '#toggleSalesSummaryDetails', function() {
		salesSummaryOpen = !salesSummaryOpen;
		updateSalesSummaryDetailsUI();
	});

	$(document).off('click.summaryMetricFilter').on('click.summaryMetricFilter', '.js-summary-metric-filter', function() {
		if (String(typeof list_key !== 'undefined' ? list_key : '') !== 'all_leads') return;
		const metric = String($(this).data('metric') || '').trim();
		if (!metric) return;
		const currentMetric = String((window.EXTRA_DT_FILTERS || {}).dashboard_metric || 'total_leads').trim() || 'total_leads';
		const nextMetric = currentMetric === metric ? 'total_leads' : metric;
		setQuickFilterOpenState(true);
		setQueryParam('dashboard_metric', nextMetric === 'total_leads' ? null : nextMetric);
		applyTableFilter('dashboard_metric', nextMetric === 'total_leads' ? '' : nextMetric);
	});

	$(document).off('click.salesSummaryStatus').on('click.salesSummaryStatus', '.sales-summary-status-chip', function() {
		const statusId = String($(this).data('statusId') || '').trim();
		if (!statusId) return;

		let activeIds = String((window.EXTRA_DT_FILTERS || {}).case_status_ids || '')
			.split(',')
			.map(function(id) { return String(id || '').trim(); })
			.filter(Boolean);

		if (activeIds.indexOf(statusId) !== -1) {
			activeIds = activeIds.filter(function(id) { return id !== statusId; });
		} else {
			activeIds.push(statusId);
		}

		const nextValue = activeIds.join(',');
		setQueryParam('case_status_ids', nextValue || null);
		applyTableFilter('case_status_ids', nextValue);
	});

	$(document).off('click.inlineStatusAction').on('click.inlineStatusAction', '.js-inline-status-action', function(e) {
		e.preventDefault();
		const $tr = $(this).closest('tr');
		const rowData = leadsDT && $tr.length ? (leadsDT.row($tr).data() || {}) : {};
		const leadId = String($(this).data('lead_id') || rowData._id || rowData.id || rowData.lead_id || '').trim();
		if (!leadId) return;
		openCaseStatusDialog(leadId, rowData);
	});

$(document).off('click.inlineInstallerAction').on('click.inlineInstallerAction', '.js-inline-installer-action', function(e) {
		e.preventDefault();
		const $button = $(this);
		const $tr = $button.closest('tr');
		const rowData = leadsDT && $tr.length ? (leadsDT.row($tr).data() || {}) : {};
		const leadId = String($button.data('lead_id') || rowData._id || rowData.id || rowData.lead_id || '').trim();
		if (!leadId) return;
		if (String($button.data('force_unassign') || '') === '1') {
			rowData.__installer_id = 0;
		}
		openInstallerAssignmentDialog(leadId, rowData);
	});

	$(document).off('click.inlinePostInstallerAction').on('click.inlinePostInstallerAction', '.js-inline-post-installer-action', function(e) {
		e.preventDefault();
		const $button = $(this);
		const $tr = $button.closest('tr');
		const rowData = leadsDT && $tr.length ? (leadsDT.row($tr).data() || {}) : {};
		const leadId = String($button.data('lead_id') || rowData._id || rowData.id || rowData.lead_id || '').trim();
		if (!leadId) return;
		openPostInstallerAssignmentDialog(leadId, rowData);
	});

$(document).off('click.inlinePostInstallerUnassign').on('click.inlinePostInstallerUnassign', '.js-inline-post-installer-unassign', function(e) {
		e.preventDefault();
		const $button = $(this);
		const $tr = $button.closest('tr');
		const rowData = leadsDT && $tr.length ? (leadsDT.row($tr).data() || {}) : {};
		const leadId = String($button.data('lead_id') || rowData._id || rowData.id || rowData.lead_id || '').trim();
		if (!leadId) return;
		unassignPostInstaller(leadId);
	});

	$(document).off('click.leadRemarksToggle').on('click.leadRemarksToggle', '.js-lead-remarks-toggle', function(e) {
		e.preventDefault();
		const leadId = String($(this).data('lead_id') || '').trim();
		if (!leadId) return;
		toggleLeadRemarksChild(leadId);
	});

	$('#btnClearSavedFilter').off('click').on('click', function() {
		$('#savedFilterSelect').val('').trigger('change');
		window.ADV_FILTER_JSON = '';
		clearAdvanceSearchUI();
		clearBulkSelection();

		if (window.leadsDT) {
			window.leadsDT.ajax.reload(null, true);
		}
	});

	initLeadsPageTooltips(document);

	const urlViewId = parseInt(getQueryParam('view_id') || '0', 10) || 0;
	loadViews(urlViewId || null, { initDT: true });

	$(document).off('click.quickDateFilter').on('click.quickDateFilter', '#quickDateFilters .quick-filter-chip', function(){
		if ($(this).is('#btnToggleQuickDateRange')) return;
		const period = String($(this).data('period') || '');
		setQuickFilterOpenState(true);
		applyQuickDateFilter(period);
	});

	$('#btnToggleQuickDateRange').off('click.toggleQuickDateRange').on('click.toggleQuickDateRange', function(){
		const willOpen = !$('#quickDateRangePanel').hasClass('is-open');
		$('#quickDateRangePanel').toggleClass('is-open', willOpen);
		$(this).toggleClass('is-active', willOpen);
		if (willOpen) {
			setQuickFilterOpenState(true);
			setTimeout(function() {
				$('#quickDateFrom').trigger('focus');
			}, 30);
		}
	});

$(document).off('click.quickAttentionFilter').on('click.quickAttentionFilter', '#quickAttentionFilters [data-attention]', function(){
		const mode = String($(this).data('attention') || '');
		setQuickFilterOpenState(true);
		const isCurrentlyActive = $(this).hasClass('active');
		applySalesQuickFilter(isCurrentlyActive ? '' : mode);
	});

	$(document).off('click.salesExpiryFilter').on('click.salesExpiryFilter', '.js-sales-expiry-filter', function() {
		const key = String($(this).data('filter') || '').trim();
		if (!key) return;
		const currentValue = String((window.EXTRA_DT_FILTERS || {})[key] || '').trim();
		const nextValue = currentValue === '1' ? '' : '1';
		setQueryParam(key, nextValue || null);
		window.EXTRA_DT_FILTERS = Object.assign({}, window.EXTRA_DT_FILTERS || {}, {
			[key]: nextValue
		});
		syncSalesExpiryAlertUI();
		applyTableFilter(key, nextValue);
	});

	$(document).off('click.quickProductFilter').on('click.quickProductFilter', '#quickAttentionFilters [data-product]', function(){
		const product = String($(this).data('product') || '').trim();
		if (!product) return;
		setQuickFilterOpenState(true);
		$(this).toggleClass('active');
		const selectedProducts = getSelectedProductFilters().sort();
		const value = selectedProducts.join(',');
		setQueryParam('product_type', value || null);
		applyTableFilter('product_type', value);
	});

	$('#btnApplyQuickDateRange').off('click.quickDateRange').on('click.quickDateRange', function(){
		const dateFrom = ($('#quickDateFrom').val() || '').trim();
		const dateTo = ($('#quickDateTo').val() || '').trim();

		if (!dateFrom || !dateTo) {
			$.alert({
				title: 'Custom date range',
				content: 'Please select both from and to dates.',
				type: 'orange'
			});
			return;
		}

		if (dateFrom > dateTo) {
			$.alert({
				title: 'Invalid date range',
				content: 'From date cannot be after to date.',
				type: 'red'
			});
			return;
		}

		setQuickFilterOpenState(true);
		applyQuickDateFilter('custom', dateFrom, dateTo);
	});

	$('#btnHideQuickDateRange').off('click.hideQuickDate').on('click.hideQuickDate', function(){
		$('#quickDateRangePanel').removeClass('is-open');
		$('#btnToggleQuickDateRange').removeClass('is-active');
	});

	$(document).off('click.quickDateType').on('click.quickDateType', '#quickDateTypeToggle .quick-filter-type-btn', function() {
		const nextDateType = String($(this).data('dateType') || 'interaction_date').trim();
		const filters = window.EXTRA_DT_FILTERS || {};
		const activePeriod = filters.period || '';
		const dateFrom = filters.date_from || '';
		const dateTo = filters.date_to || '';

		window.EXTRA_DT_FILTERS = Object.assign({}, filters, {
			date_type: nextDateType
		});
		setQueryParam('date_type', nextDateType);
		syncQuickDateFilterUI();

		if (activePeriod) {
			applyQuickDateFilter(activePeriod, dateFrom, dateTo);
		}
	});

	$(document).off('change.savedViewSelect').on('change.savedViewSelect', '#savedViewSelect', function(){
		const viewId = parseInt($(this).val() || '0', 10) || 0;

		if (viewId) setQueryParam('view_id', viewId);
		else setQueryParam('view_id', null);

		clearBulkSelection();
		toggleViewMenu();
		updatePageTitle();
		loadColumnsAndInit(viewId || null);
	});

	$('#btnNewView').off('click').on('click', function(){

		const params = new URLSearchParams();
		if (list_key) params.append('list_key', list_key);
		const qs = '?' + params.toString();

		AppOffcanvas.open({
			title: 'New / Advanced View',
			url: "<?= site_url('leads-saved-view/form') ?>"+qs,
			method: 'GET',
			size: '65%',
			onSuccess: function(){
				const current = parseInt($('#savedViewSelect').val() || '0', 10) || 0;
				loadViews(current || null, { initDT: false });
				try { loadLeadPinnedViewsMenu(); } catch(e){}
				if (leadsDT) leadsDT.ajax.reload(null, false);
			}
		});
	});

	$('#btnEditView').off('click').on('click', function(){
		const id = $('#savedViewSelect').val();
		if (!id) return;

		const params = new URLSearchParams();
		if (id) params.append('view_id', id);
		if (list_key) params.append('list_key', list_key);

		const qs = '?' + params.toString();

		AppOffcanvas.open({
			title: 'Edit View',
			url: "<?= site_url('leads-saved-view/form') ?>" + qs,
			method: 'GET',
			size: '70%',
			onSuccess: function(){
				const current = parseInt($('#savedViewSelect').val() || '0', 10) || 0;
				loadViews(current || null, { initDT: false });
				try { loadLeadPinnedViewsMenu(); } catch(e){}
				loadColumnsAndInit(current || null);
			}
		});
	});

	$('#btnDuplicateView').off('click').on('click', function(){
		const id = $('#savedViewSelect').val();
		if (!id) return;

		AppOffcanvas.open({
			title: 'Duplicate View',
			url: "<?= site_url('leads-saved-view/form') ?>?clone_id=" + encodeURIComponent(id),
			method: 'GET',
			size: '45%',
			onSuccess: function(){
				const current = parseInt($('#savedViewSelect').val() || '0', 10) || 0;
				loadViews(current || null, { initDT: false });
			}
		});
	});

	$('#btnShareView').off('click').on('click', function(){
		const id = $('#savedViewSelect').val();
		if (!id) return;

		AppOffcanvas.open({
			title: 'Share View',
			url: "<?= site_url('leads-saved-view/share_view') ?>?view_id=" + encodeURIComponent(id),
			method: 'GET',
			size: '45%',
			onSuccess: function(){
				const current = parseInt($('#savedViewSelect').val() || '0', 10) || 0;
				loadViews(current || null, { initDT: false });
				try { loadLeadPinnedViewsMenu(); } catch(e){}
			}
		});
	});

	$('#btnDeleteView').off('click').on('click', function(){
		const id = $('#savedViewSelect').val();
		if (!id) return;

		if (!confirm('Delete this view?')) return;

		$.post(urlViewDelete, { id: id }, function(resp){
			if (resp.status) {
				$('#savedViewSelect').val('');
				setQueryParam('view_id', null);
				clearBulkSelection();
				loadViews(null, { initDT: false });
				toggleViewMenu();
				loadColumnsAndInit(null);
				try { loadLeadPinnedViewsMenu(); } catch(e){}
			} else {
				$.alert(resp.message || 'Failed');
			}
		}, 'json');
	});

	$('#btnReorderViews').off('click').on('click', function(){
		AppOffcanvas.open({
			title: 'Reorder Views',
			url: "<?= site_url('leads-saved-view/manage') ?>",
			method: 'GET',
			size: '45%',
			onSuccess: function(){
				const current = parseInt($('#savedViewSelect').val() || '0', 10) || 0;
				loadViews(current || null, { initDT: false });
				try { loadLeadPinnedViewsMenu(); } catch(e){}
			}
		});
	});

	$('#btnClearView').off('click').on('click', function(){
		$('#savedViewSelect').val('');
		setQueryParam('view_id', null);
		clearBulkSelection();
		toggleViewMenu();
		loadColumnsAndInit(null);
	});

	$(window).off('resize.leadsDT').on('resize.leadsDT', function () {
		dtRelayout(leadsDT);
		try { highlightSortedColumn(leadsDT); } catch (e) {}
	});

	/* =========================
	   Context menu
	========================= */
	$.contextMenu({
		selector: '#leadsTable tbody .lead-menu-btn',
		trigger : 'left',
		build   : function ($trigger, e) {
			var rowData = leadsDT.row($trigger.closest('tr')).data();
			if (!rowData) return false;

			var leadId = $trigger.data('lead_id')
					 || rowData._id || rowData.id || rowData.lead_id;
			if (!leadId) return false;

			var raw     = $trigger.data('actions') || '';
			var actions = [];
			try { actions = JSON.parse(decodeURIComponent(raw)); } catch(e) {}

			if (!actions.length) return false;

			var items = {};
			actions.forEach(function (a, idx) {
				var key   = a.key   || ('act_' + idx);
				var label = a.label || 'Action';

				items[key] = { name: label };
				if (a.danger) items[key].className = 'text-danger';
			});

			return {
				callback: function (key, options) {
					var meta = (actions || []).find(function (x) {
						return (x.key || '') === key;
					}) || null;

					handleLeadAction(key, leadId, meta);
				},
				items   : items
			};
		}
	});

	/* =========================
	   Row checkbox
	========================= */
	if (HAS_ANY_BULK_ACTION) {

		$(document).on('change', '.lead-row-checkbox', function(){
			const leadId = String($(this).val() || '');
			if (!leadId) return;

			if ($(this).is(':checked')) {
				selectedLeadIds.add(leadId);
				$(this).closest('tr').addClass('bulk-row-selected');
			} else {
				selectedLeadIds.delete(leadId);
				$(this).closest('tr').removeClass('bulk-row-selected');
			}

			updateBulkActionBar();
		});

		$(document).on('change', '#selectAllPage', function(){
			const checked = $(this).is(':checked');

			$('#leadsTable tbody .lead-row-checkbox').each(function(){
				const leadId = String($(this).val() || '');
				if (!leadId) return;

				$(this).prop('checked', checked);
				$(this).closest('tr').toggleClass('bulk-row-selected', checked);

				if (checked) selectedLeadIds.add(leadId);
				else selectedLeadIds.delete(leadId);
			});

			updateBulkActionBar();
		});

		$(document).on('click', '#btnClearBulkSelection', function(){
			selectedLeadIds.clear();
			restoreRowSelections();
			updateBulkActionBar();
		});
	}

	/* =========================
	   Bulk actions
	========================= */
	if (CAN_BULK_ASSIGN) {

		$(document).on('click', '#btnBulkAssign', function(){
			const ids = requireBulkSelection();
			if (!ids) return;

			AppOffcanvas.open({
				title   : "Assign selected leads",
				url     : "<?= base_url('leads/bulk_leads_assign_form'); ?>",
				method  : "POST",
				postData: { lead_ids: ids },
				size    : "40%",
				onSuccess: function(){
					selectedLeadIds.clear();
					updateBulkActionBar();
					if (leadsDT) leadsDT.ajax.reload(null, false);
				}
			});
		});
	}

	if (CAN_BULK_CLOSE) {
		$(document).on('click', '#btnBulkClose', function(){
			const ids = requireBulkSelection();
			if (!ids) return;

			$.confirm({
				title: 'Provide your closer reason',
				content: '<form id="closer_form">\
					<p id="closer_message"></p>\
					<div class="row">\
						<div class="col-sm-6">\
							<div class="form-group">\
								<div class="controls">\
									<label for="output">Output</label>\
									<select name="output" class="form-control">\
										<option value="">---Select One--- </option>\
										<option value="1">Qualified</option>\
										<option value="2">Not Qualified</option>\
									</select>\
									<span class="text-danger" id="error_output"></span>\
								</div>\
							</div>\
						</div>\
						<div class="col-sm-6">\
							<div class="form-group">\
								<div class="controls">\
									<label for="reason">Reason</label>\
									<select name="reason" class="form-control selectize-maximum-reason">\
									</select>\
									<span class="text-danger" id="error_reason"></span>\
								</div>\
							</div>\
						</div>\
					</div>\
					<div class="row">\
						<div class="col-sm-12">\
							<div class="form-group">\
								<div class="controls">\
									<label for="remarks">Remarks</label>\
									<textarea name="remarks" class="form-control" placeholder="Put your comments here..."></textarea>\
									<textarea name="temp_remarks" value="" style="display:none;"></textarea>\
									<span class="text-danger" id="error_remarks"></span>\
								</div>\
							</div>\
						</div>\
					</div>\
				</form>',
				type: 'red',
				boxWidth: '420px',
				useBootstrap: false,
				buttons: {
					cancel: {
						text: 'Cancel',
						btnClass: 'btn-secondary'
					},
					confirm: {
						text: 'Yes, Close',
						btnClass: 'btn-danger',
						action: function () {

							var output 	= this.$content.find('[name="output"] option:selected').val();
							var reason	= this.$content.find('[name="reason"] option:selected').val();
							var remarks = this.$content.find('[name="remarks"]').val();

							if(!output || !reason || !remarks ){
								$.alert('Please provide all required information & try again.');
								return false;
							}else{
								bulkPost(
									"<?= site_url('leads/bulk_leads_close'); ?>",
									{
										lead_ids: ids,
										output	: output,
										reason	: reason,
										remarks	: remarks,
									},
									'Selected leads closed successfully.'
								);
							}
							return false;
						}
					}
				}
			});
		});
	}

	if (CAN_BULK_REOPEN) {
		$(document).on('click', '#btnBulkReopen', function(){

			const ids = requireBulkSelection();
			if (!ids) return;

			$.confirm({
				title: 'Are you sure you want to reopen selected leads?',
				content: '<form id="reopen_leads_form">\
					<p id="response_message"></p>\
					<div class="row">\
						<div class="col-sm-12">\
							<div class="form-group">\
								<div class="controls">\
									<label for="remarks">Remarks</label>\
									<textarea name="remarks" class="form-control" placeholder="Put your comments here..."></textarea>\
									<textarea name="temp_remarks" value="" style="display:none;"></textarea>\
									<span class="text-danger" id="error_remarks"></span>\
								</div>\
							</div>\
						</div>\
					</div>\
				</form>',
				type: 'yellow',
				boxWidth: '420px',
				useBootstrap: false,
				buttons: {
					cancel: {
						text: 'Cancel',
						btnClass: 'btn-secondary'
					},
					confirm: {
						text: 'Yes, Reopen',
						btnClass: 'btn-warning',
						action: function () {

							var remarks = this.$content.find('[name="remarks"]').val();

							if( !remarks ){
								$.alert('Please provide your comment & try again.');
								return false;
							}else{
								bulkPost(
									"<?= site_url('leads/bulk_leads_reopen'); ?>",
									{
										lead_ids: ids,
										remarks	: remarks,
									},
									'Selected leads reopened successfully.'
								);
							}
							return false;
						}
					}
				}
			});
		});
	}

	if (CAN_BULK_EMAIL) {
		$(document).on('click', '#btnBulkEmail', function(){
			const ids = requireBulkSelection();
			if (!ids) return;

			AppOffcanvas.open({
				title   : "Send email to selected leads",
				url     : "<?= base_url('leads/bulk_leads_email_form'); ?>",
				method  : "POST",
				postData: { lead_ids: ids },
				size    : "70%",
				onSuccess: function(){
					selectedLeadIds.clear();
					updateBulkActionBar();
					if (leadsDT) leadsDT.ajax.reload(null, false);
				}
			});
		});
	}

	if (CAN_BULK_SMS) {
		$(document).on('click', '#btnBulkSms', function(){
			const ids = requireBulkSelection(1);
			if (!ids) return;

			AppOffcanvas.open({
				title   : "Send SMS to selected leads",
				url     : "<?= base_url('leads/bulk_leads_sms_form'); ?>",
				method  : "POST",
				postData: { lead_ids: ids },
				size    : "70%",
				onSuccess: function(){
					selectedLeadIds.clear();
					updateBulkActionBar();
					if (leadsDT) leadsDT.ajax.reload(null, false);
				}
			});
		});
	}

	/* ===== Legacy offcanvas open ===== */
	$(document).on('click', '.lead_action', function(e){
		e.preventDefault();

		var $action  = $(this).attr('data-action');
		var $lead_id = $(this).attr('data-lead_id');

		if (!window.AppOffcanvas || typeof AppOffcanvas.open !== 'function') {
			console.error('AppOffcanvas not available. Check AppOffcanvas.js load order.');
			return;
		}

		AppOffcanvas.open({
			title   : $action + " lead",
			url     : "<?= base_url('leads/lead_form');?>",
			method  : "POST",
			postData: { action: $action, lead_id: $lead_id },
			size    : "75%",
			onSuccess: function(){
				if (leadsDT) leadsDT.ajax.reload(null, false);
			}
		});
	});

	$(document).on('click', '#btnResetFilters', function(){
		resetAllFiltersAndReload();
	});

	$(document).on('change', '[name="lead_source"]', function(){
		let id = $(this).val() || 0;
		$('[name="lead_sub_source"]').html('<option value="">Loading...</option>');

		if(!id){
			$('[name="lead_sub_source"]').html('<option value="">Select from list</option>');
			return;
		}

		$.getJSON("<?= site_url('leads/options/subsources') ?>/" + id, function(res){
			let opt = '<option value="">Select from list</option>';
			(res.subsources || []).forEach(x => opt += `<option value="${x.id}">${x.name}</option>`);
			$('[name="lead_sub_source"]').html(opt);
		});
	});

	$(document).on('change', '[name="vendor_id"]', function(){
		let id = $(this).val() || 0;
		$('[name="rep_id"]').html('<option value="">Loading...</option>');

		if(!id){
			$('[name="rep_id"]').html('<option value="">Select from list</option>');
			return;
		}

		$.getJSON("<?= site_url('leads/options/agents') ?>/" + id, function(res){
			let opt = '<option value="">Select from list</option>';
			(res.agents || []).forEach(x => opt += `<option value="${x.id}">${x.name}</option>`);
			$('[name="rep_id"]').html(opt);
		});
	});

	$(document).on('change', '[name="output"]', function () {

		const $form = $(this).closest('form').attr('id');
		const $reason = $('#'+$form+' [name="reason"]');
		const output  = $(this).val();

		$('#'+$form+' [name="reason"]').html('<option value="">Loading...</option>');
		let opt = '<option value="">Select from list</option>';

		$reason.prop('disabled', true).html(opt);

		if (!output || !arReasons || !arReasons[output]) {
			return;
		}

		opt = '<option value="">Select from list</option>';

		$.each(arReasons[output], function (_, value) {
			opt += `<option value="${value.id}">${value.reason}</option>`;
		});

		$reason.html(opt).prop('disabled', false).trigger('change');
	});

	$(document).on('click', '.js-followups', function ( e ) {
		e.preventDefault();

		const leadId = $(this).data('lead-id');
		const status = $(this).data('status');

		AppOffcanvas.open({
			title   : "Followup detail",
			url     : "<?= base_url('followup');?>",
			method  : "POST",
			postData: {
				lead_id : leadId,
				feedback: status,
			},
			size    : "75%",
			onSuccess: function(){
				if (leadsDT) leadsDT.ajax.reload(null, false);
			}
		});
	});

	function applyFollowRules(){
		const st = ($('#follow_status').val() || '').toLowerCase();

		$('#block_appt').toggleClass('d-none', st !== 'appt booked');
		$('#block_closed').toggleClass('d-none', st !== 'closed');

		if (st === 'appt booked') {
			$('#fuRuleHint').text('Appointment date/time required');
		} else if (st === 'closed') {
			$('#fuRuleHint').text('Output + Reason required');
		} else {
			$('#fuRuleHint').text('Remarks required');
		}
	}

	$(document).on('change', '#follow_status', applyFollowRules);
	$(document).on('shown.bs.offcanvas', '#followupCanvas', applyFollowRules);

	$(document).on('click', '.duplicate_leads_detail', function ( e ) {

		e.preventDefault();

		const leadId = $(this).attr('data-lead_id');

		AppOffcanvas.open({
			title   : "Duplicate leads detail",
			url     : "<?= base_url('leads/duplicate-leads');?>",
			method  : "POST",
			postData: {
				lead_id : leadId,
			},
			size    : "75%",
			onSuccess: function(){

			}
		});
	});


});
</script>

<?php echo $this->endSection();?>
