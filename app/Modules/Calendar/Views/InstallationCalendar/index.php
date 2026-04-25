<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>
  .cal-filter-card .form-label {
      font-size: 12px;
      font-weight: 600;
      margin-bottom: 4px;
      color: #495057;
  }

  .calendar-toolbar-note {
      font-size: 12px;
      color: #6c757d;
  }

  .installer-schedule-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
  }

  .installer-schedule-dropdown {
      position: relative;
      z-index: 7;
  }

  .installer-schedule-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      min-height: 40px;
      padding: 0 14px;
      border-radius: 14px;
      border: 1px solid #dbe4f0;
      background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
      color: #334155;
      font-size: 13px;
      font-weight: 700;
      box-shadow: 0 6px 18px rgba(15, 23, 42, .06);
      transition: all .18s ease;
  }

  .installer-schedule-btn:hover,
  .installer-schedule-btn:focus {
      border-color: #c7d2fe;
      color: #4338ca;
      box-shadow: 0 10px 24px rgba(99, 102, 241, .14);
  }

  .installer-schedule-icon {
      width: 28px;
      height: 28px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: #4f46e5;
      background: #eef2ff;
      flex: 0 0 auto;
  }

  .installer-schedule-menu {
      border: 1px solid #dfe6f1;
      border-radius: 18px;
      padding: 8px;
      min-width: 290px;
      margin-top: 10px;
      box-shadow: 0 16px 40px rgba(15, 23, 42, .12);
  }

  .installer-schedule-menu .dropdown-item {
      border-radius: 12px;
      font-size: 13px;
      padding: 10px 12px;
      color: #334155;
  }

  .installer-schedule-menu .dropdown-item:hover {
      background: #eef2ff;
      color: #4338ca;
  }

  .legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      display: inline-block;
      margin-right: 6px;
  }

  .summary-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 0;
      background: #fff;
      border: 1px solid #dfe6f1;
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
  }

  .summary-grid .summary-col {
      min-width: 0;
  }

  .summary-grid .summary-card {
      position: relative;
      border: 0;
      border-right: 1px solid #e8edf4;
      overflow: hidden;
      transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
      cursor: pointer;
      background: #fff;
      box-shadow: none;
  }

  .summary-grid .summary-col:last-child .summary-card {
      border-right: 0;
  }

  .summary-grid .summary-card:hover {
      transform: none;
      box-shadow: none;
  }

  .summary-grid .summary-card.is-active {
      box-shadow: inset 0 0 0 1px rgba(148, 163, 184, .16);
  }

  .summary-grid .summary-card .card-body {
      padding: 14px 16px;
      display: flex;
      align-items: center;
      gap: 12px;
      position: relative;
      min-height: 76px;
  }

  .summary-icon {
      width: 42px;
      height: 42px;
      border-radius: 14px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      flex: 0 0 auto;
      border: 1px solid rgba(255,255,255,.65);
      box-shadow: inset 0 1px 0 rgba(255,255,255,.6);
  }

  .summary-copy {
      min-width: 0;
      display: flex;
      flex-direction: column;
      gap: 4px;
      align-items: flex-start;
  }

  .summary-title-row {
      display: flex;
      align-items: center;
      gap: 8px;
      min-width: 0;
      flex-wrap: wrap;
  }

  .summary-label {
      font-size: 13px;
      font-weight: 800;
      color: #111827;
      margin: 0;
      letter-spacing: -.02em;
      text-transform: none;
  }

  .summary-value {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 64px;
      height: 28px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 800;
      line-height: 1;
      letter-spacing: -.01em;
      border: 1px solid rgba(99, 102, 241, .22);
      background: rgba(255, 255, 255, .96);
      backdrop-filter: blur(4px);
  }

  .summary-card[data-summary-filter="sale"]::after,
  .summary-card[data-summary-filter="scheduled"]::after,
  .summary-card[data-summary-filter="installed"]::after,
  .summary-card[data-summary-filter="overdue"]::after {
      content: "";
      position: absolute;
      right: -26px;
      top: 50%;
      width: 92px;
      height: 92px;
      border-radius: 50%;
      transform: translateY(-50%);
      opacity: 0;
      filter: blur(6px);
      pointer-events: none;
      transition: opacity .18s ease;
  }

  .summary-card[data-summary-filter="sale"]::after { background: #7da9ff; }
  .summary-card[data-summary-filter="scheduled"]::after { background: #ffd36e; }
  .summary-card[data-summary-filter="installed"]::after { background: #7be3a0; }
  .summary-card[data-summary-filter="overdue"]::after { background: #ff9c9c; }

  .summary-card.is-active::after {
      opacity: .32;
  }

  .summary-card[data-summary-filter="sale"] .summary-value { color: #4f46e5; }
  .summary-card[data-summary-filter="scheduled"] .summary-value { color: #d97706; }
  .summary-card[data-summary-filter="installed"] .summary-value { color: #059669; }
  .summary-card[data-summary-filter="overdue"] .summary-value { color: #ef4444; }

  .summary-card[data-summary-filter="sale"] .summary-icon {
      background: linear-gradient(135deg, #5f6af6 0%, #7b7cff 100%);
      color: #fff;
      box-shadow: 0 8px 18px rgba(95, 106, 246, .18);
  }

  .summary-card[data-summary-filter="scheduled"] .summary-icon {
      background: linear-gradient(135deg, #f8b535 0%, #ffd56c 100%);
      color: #fff;
      box-shadow: 0 8px 18px rgba(248, 181, 53, .18);
  }

  .summary-card[data-summary-filter="installed"] .summary-icon {
      background: linear-gradient(135deg, #34d399 0%, #86efac 100%);
      color: #fff;
      box-shadow: 0 8px 18px rgba(52, 211, 153, .16);
  }

  .summary-card[data-summary-filter="overdue"] .summary-icon {
      background: linear-gradient(135deg, #ff7b7b 0%, #ffb3b3 100%);
      color: #fff;
      box-shadow: 0 8px 18px rgba(255, 123, 123, .16);
  }

  .summary-card.is-active .summary-value {
      background: rgba(255,255,255,.92);
  }

  .summary-card.is-active::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: 20px;
      padding: 1px;
      background: linear-gradient(135deg, rgba(99,102,241,.12), rgba(255,255,255,.2));
      -webkit-mask:
          linear-gradient(#fff 0 0) content-box,
          linear-gradient(#fff 0 0);
      -webkit-mask-composite: xor;
              mask-composite: exclude;
      pointer-events: none;
  }

  .summary-loader {
      display: none;
      align-items: center;
      gap: 10px;
      font-size: 12px;
      font-weight: 700;
      color: #64748b;
  }

  .summary-loader.show {
      display: inline-flex;
  }

  .summary-loader-dot {
      width: 16px;
      height: 16px;
      border-radius: 50%;
      border: 2px solid #c7d2fe;
      border-top-color: #6366f1;
      animation: summarySpin .8s linear infinite;
  }

  .calendar-shell {
      position: relative;
  }

  .calendar-fetch-overlay {
      position: absolute;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      background: rgba(255, 255, 255, .68);
      backdrop-filter: blur(2px);
      z-index: 8;
      border-radius: 18px;
  }

  .calendar-fetch-overlay.show {
      display: flex;
  }

  .calendar-fetch-card {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 999px;
      padding: 10px 14px;
      box-shadow: 0 8px 20px rgba(15, 23, 42, .08);
      color: #334155;
      font-size: 13px;
      font-weight: 700;
  }

  .calendar-fetch-spinner {
      width: 16px;
      height: 16px;
      border-radius: 50%;
      border: 2px solid #dbeafe;
      border-top-color: #3b82f6;
      animation: summarySpin .8s linear infinite;
  }

  @keyframes summarySpin {
      to { transform: rotate(360deg); }
  }

  @media (max-width: 1199px) {
      .summary-grid {
          grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .summary-grid .summary-col:nth-child(2) .summary-card {
          border-right: 0;
      }

      .summary-grid .summary-col:nth-child(1) .summary-card,
      .summary-grid .summary-col:nth-child(2) .summary-card {
          border-bottom: 1px solid #e8edf4;
      }
  }

  @media (max-width: 767px) {
      .installer-schedule-wrap {
          width: 100%;
      }

      .installer-schedule-dropdown {
          width: 100%;
      }

      .installer-schedule-btn {
          width: 100%;
          justify-content: center;
      }

      .installer-schedule-menu {
          min-width: 100%;
          width: 100%;
      }

      .summary-grid {
          grid-template-columns: 1fr;
          gap: 12px;
          background: transparent;
          border: 0;
          border-radius: 0;
          overflow: visible;
          box-shadow: none;
      }

      .summary-grid .summary-card .card-body {
          min-height: 72px;
          padding: 12px 14px;
          gap: 10px;
      }

      .summary-grid .summary-card {
          border: 1px solid #e2e8f0;
          border-right: 0;
          border-radius: 18px;
          box-shadow: 0 6px 18px rgba(15, 23, 42, .05);
      }

      .summary-grid .summary-col:last-child .summary-card,
      .summary-grid .summary-col:nth-child(2) .summary-card {
          border-right: 1px solid #e2e8f0;
      }

      .summary-icon {
          width: 40px;
          height: 40px;
          border-radius: 13px;
          font-size: 17px;
      }

      .summary-label {
          font-size: 13px;
      }

      .summary-value {
          min-width: 60px;
          height: 26px;
          font-size: 12px;
      }
  }

  .fc .fc-toolbar-title {
      font-size: 1.1rem;
      font-weight: 700;
  }

  .fc .fc-button {
      border-radius: 10px !important;
      box-shadow: none !important;
  }

  .fc .fc-daygrid-event,
  .fc .fc-timegrid-event {
      border-radius: 8px !important;
      padding: 2px !important;
  }

  .fc .lms-ev {
      padding: 5px 7px;
      font-size: 12px;
      line-height: 1.35;
      white-space: normal !important;
  }

  .fc .lms-ev .lmsid {
      font-weight: 700;
  }

  .fc .lms-ev .line {
      margin-top: 1px;
      word-break: break-word;
  }

  .fc .lms-ev .actions {
      display: flex;
      gap: 8px;
      margin-top: 8px;
      align-items: center;
  }

  .fc .lms-ev .action-link {
      color: inherit;
      text-decoration: none;
      opacity: .95;
      font-size: 13px;
  }

  .fc .lms-ev .action-link:hover {
      opacity: 1;
  }

  .event-badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
      background: #f1f3f5;
  }

  .remark-item {
      border-left: 3px solid #dfe3e8;
      padding-left: 12px;
      margin-bottom: 14px;
  }

  .empty-remarks {
      color: #6c757d;
      font-style: italic;
  }

  .event-detail-list .row-item {
      margin-bottom: 10px;
  }

  .event-detail-list .label {
      font-weight: 600;
      color: #495057;
      margin-right: 6px;
  }

  .calendar-loading {
      display: none;
      font-size: 12px;
      color: #6c757d;
  }

  .calendar-loading.show {
      display: inline-block;
  }

  .job-offcanvas {
      width: min(820px, 94vw) !important;
  }

  .job-offcanvas .offcanvas-header {
      border-bottom: 1px solid #e6ebf1;
      align-items: flex-start;
      gap: 10px;
      padding: 14px 16px;
      background: #fff;
  }

  .job-offcanvas .offcanvas-body {
      background: #f4f7fb;
      padding: 14px;
  }

  .job-topbar {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      align-items: flex-start;
      width: 100%;
  }

  .job-title-wrap {
      min-width: 0;
  }

  .job-kicker {
      font-size: 10px;
      font-weight: 700;
      letter-spacing: .06em;
      text-transform: uppercase;
      color: #64748b;
      margin-bottom: 2px;
  }

  .job-title {
      font-size: 1rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      line-height: 1.2;
  }

  .job-subtitle {
      font-size: 12px;
      color: #64748b;
      margin-top: 3px;
  }

  .job-top-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      justify-content: flex-end;
  }

  .job-top-actions .btn {
      --bs-btn-padding-y: .33rem;
      --bs-btn-padding-x: .6rem;
      --bs-btn-font-size: .76rem;
      --bs-btn-border-radius: .65rem;
      font-weight: 600;
  }

  .job-panel {
      background: #fff;
      border: 1px solid #e4e9f1;
      border-radius: 14px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, .035);
      overflow: hidden;
  }

  .job-panel + .job-panel {
      margin-top: 12px;
  }

  .job-panel-body {
      padding: 14px;
  }

  .job-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 8px;
  }

  .job-meta-item {
      background: #f8fafc;
      border: 1px solid #e8edf4;
      border-radius: 10px;
      padding: 7px 9px;
      min-width: 0;
  }

  .job-meta-label {
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .04em;
      color: #64748b;
      margin-bottom: 3px;
  }

  .job-meta-value {
      color: #0f172a;
      font-weight: 600;
      font-size: 12px;
      line-height: 1.25;
      word-break: break-word;
  }

  .job-section-title {
      font-size: 13px;
      font-weight: 700;
      color: #0f172a;
      margin-bottom: 10px;
  }

  .job-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: 12px;
  }

  .job-tab-btn {
      border: 1px solid #d9e2ec;
      background: #f8fafc;
      color: #334155;
      border-radius: 999px;
      padding: 6px 10px;
      font-size: 11px;
      font-weight: 700;
      line-height: 1.2;
  }

  .job-tab-btn.active {
      background: #0d6efd;
      color: #fff;
      border-color: #0d6efd;
  }

  .job-tab-pane {
      display: none;
  }

  .job-tab-pane.active {
      display: block;
  }

  .job-product-card,
  .job-layout-card,
  .job-install-card {
      border: 1px solid #e6ebf2;
      border-radius: 12px;
      background: #fff;
      padding: 12px;
  }

  .job-product-card + .job-product-card,
  .job-layout-card + .job-layout-card,
  .job-install-card + .job-install-card {
      margin-top: 10px;
  }

  .job-install-title {
      font-size: 12px;
      font-weight: 700;
      color: #0f172a;
      margin-bottom: 8px;
  }

  .job-products-list {
      display: grid;
      gap: 10px;
  }

  .job-product-row {
      display: grid;
      grid-template-columns: auto minmax(0, 1fr) auto;
      gap: 12px;
      align-items: center;
      border: 1px solid #e6ebf2;
      border-radius: 14px;
      background: #fff;
      padding: 10px 14px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
  }

  .job-product-icon {
      width: 40px;
      height: 40px;
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      flex-shrink: 0;
  }

  .job-product-icon--panel {
      background: #fef3c7;
      color: #b45309;
  }

  .job-product-icon--inverter {
      background: #dbeafe;
      color: #2563eb;
  }

  .job-product-icon--battery {
      background: #dcfce7;
      color: #16a34a;
  }

  .job-product-main {
      min-width: 0;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px;
      line-height: 1.3;
  }

  .job-product-type {
      font-size: 13px;
      font-weight: 700;
      color: #0f172a;
  }

  .job-product-sep {
      color: #cbd5e1;
      font-weight: 700;
  }

  .job-product-summary {
      min-width: 0;
      font-size: 12px;
      color: #667085;
      overflow-wrap: anywhere;
  }

  .job-product-summary strong {
      color: #334155;
      font-weight: 700;
  }

  .job-product-size {
      text-align: right;
      white-space: nowrap;
  }

  .job-product-size-value {
      font-size: 14px;
      font-weight: 800;
      color: #7c3aed;
      line-height: 1.1;
  }

  .job-product-size-unit {
      font-size: 10px;
      font-weight: 700;
      color: #64748b;
      text-transform: uppercase;
      margin-left: 3px;
      letter-spacing: .03em;
  }

  .job-product-lines,
  .job-install-lines {
      display: grid;
      gap: 6px;
  }

  .job-product-line,
  .job-install-line {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      font-size: 12px;
      line-height: 1.35;
  }

  .job-product-line strong,
  .job-install-line strong {
      color: #64748b;
      min-width: 96px;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .03em;
  }

  .job-layout-thumb {
      display: block;
      border-radius: 10px;
      overflow: hidden;
      border: 1px solid #dbe3ea;
      background: #f8fafc;
      margin-bottom: 8px;
  }

  .job-layout-thumb img {
      display: block;
      width: 100%;
      height: auto;
      object-fit: cover;
  }

  .job-layout-meta {
      font-size: 11px;
      line-height: 1.45;
      color: #64748b;
  }

  .job-empty {
      border: 1px dashed #cbd5e1;
      border-radius: 12px;
      background: #fff;
      color: #64748b;
      padding: 14px;
      text-align: center;
      font-size: 12px;
  }

  .job-remark-panel textarea.form-control {
      min-height: 96px;
      font-size: 13px;
  }

  .job-remark-panel .form-control {
      border-radius: 10px;
  }

  .job-remark-panel .btn {
      --bs-btn-padding-y: .38rem;
      --bs-btn-padding-x: .8rem;
      --bs-btn-font-size: .78rem;
      --bs-btn-border-radius: .65rem;
  }

  @media (max-width: 767px) {
      .job-offcanvas {
          width: 100vw !important;
      }

      .job-offcanvas .offcanvas-header {
          padding: 12px;
      }

      .job-offcanvas .offcanvas-body {
          padding: 10px;
      }

      .job-topbar {
          flex-direction: column;
      }

      .job-top-actions {
          width: 100%;
          justify-content: stretch;
      }

      .job-top-actions .btn {
          flex: 1 1 auto;
      }

      .job-panel-body {
          padding: 12px;
      }

      .job-grid {
          grid-template-columns: repeat(2, minmax(0, 1fr));
          gap: 8px;
      }

      .job-product-row {
          grid-template-columns: 1fr;
          align-items: flex-start;
          gap: 8px;
          padding: 10px 12px;
      }

      .job-product-main {
          gap: 4px;
      }

      .job-product-size {
          text-align: left;
      }

      .job-product-line,
      .job-install-line {
          flex-direction: column;
          gap: 2px;
      }

      .job-product-line strong,
      .job-install-line strong {
          min-width: 0;
      }

      .job-tabs {
          overflow-x: auto;
          flex-wrap: nowrap;
          padding-bottom: 2px;
      }

      .job-tab-btn {
          flex: 0 0 auto;
      }
  }

  @media (max-width: 480px) {
      .job-grid {
          grid-template-columns: 1fr;
      }
  }
</style>

<div class="container-xxl container-p-y">

    
    <div class="card cal-filter-card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" id="cal_search" class="form-control form-control-sm" placeholder="LMS ID / name / phone / suburb">
                </div>

                <?php if (! auth()->user()->inGroup('vendor', 'agent', 'salesrep', 'appt_setter')): ?>
                <div class="col-md-2">
                    <label class="form-label">Sales Rep</label>
                    <select id="sales_rep_id" class="form-select form-select-sm js-select2"
						data-ajax-url="<?= base_url('ajax-request/salesreps'); ?>"
						data-placeholder="Filter by salesrep"
						data-allow-clear="true"
						data-render="color-dot"
						multiple>

                    </select>
                </div>
                <?php endif; ?>

                <div class="col-md-3 text-md-end">
                    <button type="button" class="btn btn-primary btn-sm" id="btn_apply_filters">Apply</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_reset_filters">Reset</button>
                </div>
            </div>

            <hr class="my-3">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-4 align-items-center">
                    <div><span class="legend-dot" style="background:#3b82f6;"></span> Sale</div>
                    <div><span class="legend-dot" style="background:#f59e0b;"></span> Scheduled</div>
                    <div><span class="legend-dot" style="background:#ef4444;"></span> Overdue</div>
                    <div><span class="legend-dot" style="background:#22c55e;"></span> Installed</div>
                </div>
                <div class="installer-schedule-wrap ms-auto">
                    <?php if (!empty($installerSchedule)): ?>
                    <div class="dropdown installer-schedule-dropdown">
                        <button class="btn installer-schedule-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="installer-schedule-icon"><i class="fas fa-hard-hat"></i></span>
                            <span>Installer Schedule</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end installer-schedule-menu" style="max-height:420px;overflow-y:auto;">
                            <li class="px-3 py-2">
                                <small class="text-uppercase fw-semibold" style="font-size:.66rem;letter-spacing:.08em;color:#64748b;">Active Installers</small>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <?php foreach ($installerSchedule as $inst):
                                $pending = (int) ($inst['pending_count'] ?? 0);
                            ?>
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center gap-3"
                                   href="<?= site_url('job-schedule/' . esc($inst['unique_url'])) ?>" target="_blank">
                                    <span class="d-flex align-items-center gap-2">
                                        <span style="width:28px;height:28px;border-radius:10px;background:#eef2ff;display:inline-flex;align-items:center;justify-content:center;color:#4f46e5;flex:0 0 auto;">
                                            <i class="fas fa-user"></i>
                                        </span>
                                        <span class="text-truncate"><?= esc($inst['alias_name']) ?></span>
                                    </span>
                                    <span class="badge rounded-pill <?= $pending > 0 ? '' : 'bg-light text-muted' ?>" style="<?= $pending > 0 ? 'background:#ef4444;' : '' ?>font-size:.68rem;padding:4px 8px;"><?= $pending ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    <div class="calendar-toolbar-note">
                        <span id="calendar_loading_text" class="calendar-loading">Loading calendar...</span>
                        <span id="summary_loader" class="summary-loader"><span class="summary-loader-dot"></span>Fetching data</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    

    <div class="summary-grid mb-3">
        <div class="summary-col">
            <div class="card summary-card" data-summary-filter="sale">
                <div class="card-body">
                    <div class="summary-icon icon-sale">
                        <i class="bi bi-bag-check"></i>
                    </div>
                    <div class="summary-copy">
                        <div class="summary-title-row">
                            <div class="summary-label">Sales</div>
                            <div class="summary-value" id="stat_sales">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="summary-col">
            <div class="card summary-card is-active" data-summary-filter="scheduled">
                <div class="card-body">
                    <div class="summary-icon icon-scheduled">
                        <i class="bi bi-calendar2-week"></i>
                    </div>
                    <div class="summary-copy">
                        <div class="summary-title-row">
                            <div class="summary-label">Scheduled</div>
                            <div class="summary-value" id="stat_scheduled">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="summary-col">
            <div class="card summary-card" data-summary-filter="installed">
                <div class="card-body">
                    <div class="summary-icon icon-installed">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div class="summary-copy">
                        <div class="summary-title-row">
                            <div class="summary-label">Installed</div>
                            <div class="summary-value" id="stat_installed">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="summary-col">
            <div class="card summary-card" data-summary-filter="overdue">
                <div class="card-body">
                    <div class="summary-icon icon-overdue">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div class="summary-copy">
                        <div class="summary-title-row">
                            <div class="summary-label">Overdue</div>
                            <div class="summary-value" id="stat_overdue">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body calendar-shell">
            <div id="calendar_fetch_overlay" class="calendar-fetch-overlay">
                <div class="calendar-fetch-card">
                    <span class="calendar-fetch-spinner"></span>
                    <span>Loading calendar data...</span>
                </div>
            </div>
            <div id="calendar"></div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end job-offcanvas" tabindex="-1" id="jobDetailOffcanvas" aria-labelledby="jobDetailOffcanvasLabel">
    <div class="offcanvas-header">
        <div class="job-topbar">
            <div class="job-title-wrap">
                <div class="job-kicker">Calendar Event</div>
                <h5 class="job-title" id="jobDetailOffcanvasLabel">Job Details</h5>
                <div class="job-subtitle" id="jobDetailOffcanvasSubTitle"></div>
            </div>
            <div class="job-top-actions" id="jobDetailHeaderActions"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div id="event_detail_body"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('calendar');
    var detailOffcanvasEl = document.getElementById('jobDetailOffcanvas');
    var detailOffcanvas = new bootstrap.Offcanvas(detailOffcanvasEl);
    var calendar = null;
    var activeSummaryFilter = 'scheduled';
    var latestCalendarEvents = [];

    var csrfName  = '<?= csrf_token() ?>';
    var csrfValue = '<?= csrf_hash() ?>';

    function byId(id) {
        return document.getElementById(id);
    }

    // Append CSRF token to FormData before sending
    function appendCsrf(fd) {
        fd.append(csrfName, csrfValue);
        return fd;
    }

    // Update CSRF token from JSON response (needed when regenerate=true)
    function updateCsrf(json) {
        if (json && json.csrf_token_name && json.csrf_token_value) {
            csrfName  = json.csrf_token_name;
            csrfValue = json.csrf_token_value;
        }
    }

    function safeTrim(value) {
        if (value === null || typeof value === 'undefined') return '';
        return String(value).replace(/^\s+|\s+$/g, '');
    }

    function escapeHtml(str) {
        str = (str === null || typeof str === 'undefined') ? '' : String(str);
        str = str.replace(/&/g, '&amp;');
        str = str.replace(/</g, '&lt;');
        str = str.replace(/>/g, '&gt;');
        str = str.replace(/"/g, '&quot;');
        str = str.replace(/'/g, '&#039;');
        return str;
    }

    function nl2br(str) {
        return escapeHtml(str).replace(/\r\n|\r|\n/g, '<br>');
    }

    function ucWords(value) {
        value = safeTrim(value);
        if (value === '') return '';
        return value.replace(/\b([a-z])/g, function (m) { return m.toUpperCase(); });
    }

    function formatDate(value) {
        value = safeTrim(value);
        if (!value || value === '0000-00-00') return '';

        var parts = value.split('-');
        if (parts.length !== 3) return value;

        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        var monthIndex = parseInt(parts[1], 10) - 1;
        var day = parseInt(parts[2], 10);

        if (monthIndex < 0 || monthIndex > 11 || isNaN(day)) return value;

        return String(day).padStart(2, '0') + '-' + months[monthIndex] + '-' + parts[0];
    }

    function getExportLimitLabel(props) {
        var limit = safeTrim(props.pre_approval_export_limit);
        var size = safeTrim(props.pre_approval_approved_size);

        if (limit.toLowerCase() === 'yes') {
            return size ? 'Yes(' + size + 'kW)' : 'Yes';
        }

        if (limit === '' || limit.toLowerCase() === 'no') {
            return 'No';
        }

        return limit;
    }

    function buildCopyText(props, eventId) {
        var lines = [];

        lines.push(safeTrim(eventId));
        lines.push(safeTrim(props.customer_name));
        lines.push(safeTrim(props.suburb));
        lines.push(safeTrim(props.postcode));

        if (safeTrim(props.panel)) lines.push(safeTrim(props.panel));
        if (safeTrim(props.inverter)) lines.push(safeTrim(props.inverter));
        if (safeTrim(props.battery)) lines.push(safeTrim(props.battery));
        if (safeTrim(props.roof_type)) lines.push('Roof type - ' + ucWords(props.roof_type));
        if (safeTrim(props.surface)) lines.push('Surface - ' + ucWords(props.surface));
        if (getExportLimitLabel(props)) lines.push('Export limit - ' + getExportLimitLabel(props));
        if (formatDate(props.sale_date)) lines.push('Sale date - ' + formatDate(props.sale_date));
        if (formatDate(props.scheduled_install_date)) lines.push('Scheduled install date - ' + formatDate(props.scheduled_install_date));
        if (formatDate(props.install_date)) lines.push('Install date - ' + formatDate(props.install_date));
        if (safeTrim(props.salesrep)) lines.push('Sales rep - ' + safeTrim(props.salesrep));
        if (safeTrim(props.installer_name)) lines.push('Installer - ' + safeTrim(props.installer_name));

        return lines.filter(function (line) {
            return safeTrim(line) !== '';
        }).join('\n');
    }

    function copyTextToClipboard(text) {
        if (!text) return Promise.reject(new Error('Nothing to copy'));

        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                document.execCommand('copy');
                document.body.removeChild(textarea);
                resolve();
            } catch (err) {
                document.body.removeChild(textarea);
                reject(err);
            }
        });
    }

    function bindEventActions() {
        var copyEls = document.querySelectorAll('.js-copy-install-event');
        var i;

        for (i = 0; i < copyEls.length; i++) {
            if (copyEls[i].dataset.bound === '1') continue;
            copyEls[i].dataset.bound = '1';

            copyEls[i].addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                var payload = decodeURIComponent(this.getAttribute('data-copy') || '');
                copyTextToClipboard(payload)
                    .then(function () {
                        if (typeof show_success_alert === 'function') {
                            show_success_alert('Copied', 'Install details copied to clipboard.');
                        }
                    })
                    .catch(function () {
                        showAlert('Unable to copy install details.');
                    });
            });
        }
    }

    function debounce(fn, delay) {
        var timer = null;
        return function () {
            var context = this;
            var args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(context, args);
            }, delay);
        };
    }

    function showLoading(show) {
        var el = byId('calendar_loading_text');
        var summaryLoader = byId('summary_loader');
        var overlay = byId('calendar_fetch_overlay');
        if (!el) return;
        el.classList[show ? 'add' : 'remove']('show');
        if (summaryLoader) summaryLoader.classList[show ? 'add' : 'remove']('show');
        if (overlay) overlay.classList[show ? 'add' : 'remove']('show');
    }

    function showAlert(message) {
        window.alert(message || 'Something went wrong.');
    }

    function getSummaryFilterState() {
        switch (activeSummaryFilter) {
            case 'sale':
                return { event_types: ['sale'], overdue_only: 0 };
            case 'installed':
                return { event_types: ['installed'], overdue_only: 0 };
            case 'overdue':
                return { event_types: ['scheduled'], overdue_only: 1 };
            case 'scheduled':
            default:
                return { event_types: ['scheduled'], overdue_only: 0 };
        }
    }

    function setActiveSummaryCard(filterName) {
        var cards = document.querySelectorAll('.summary-card[data-summary-filter]');
        var i;

        activeSummaryFilter = filterName || 'scheduled';
        for (i = 0; i < cards.length; i++) {
            cards[i].classList.toggle('is-active', cards[i].getAttribute('data-summary-filter') === activeSummaryFilter);
        }
    }

    function resetFilters() {
        byId('cal_search').value = '';
        if (byId('sales_rep_id')) byId('sales_rep_id').value = '';
        setActiveSummaryCard('scheduled');
    }

    function getFilters() {
        return {
            event_types: ['sale', 'scheduled', 'installed'],
            sales_rep_id: byId('sales_rep_id') ? byId('sales_rep_id').value : '',
            search: safeTrim(byId('cal_search').value),
            overdue_only: 0
        };
    }

    function filterEventsBySummary(events) {
        var summaryState = getSummaryFilterState();
        var filtered = [];
        var i, ev, props;

        for (i = 0; i < events.length; i++) {
            ev = events[i];
            props = ev.extendedProps || {};

            if (summaryState.event_types.indexOf(props.type || '') === -1) {
                continue;
            }

            if (summaryState.overdue_only === 1 && String(props.is_overdue || 0) !== '1') {
                continue;
            }

            filtered.push(ev);
        }

        return filtered;
    }

    function updateStats(events) {
        var sales = 0;
        var scheduled = 0;
        var installed = 0;
        var overdue = 0;
        var i, ev, props, type, isOverdue;

        for (i = 0; i < events.length; i++) {
            ev = events[i];
            props = ev.extendedProps || {};
            type = props.type || '';
            isOverdue = String(props.is_overdue || 0) === '1';

            if (type === 'sale') sales++;
            if (type === 'scheduled') {
                scheduled++;
                if (isOverdue) overdue++;
            }
            if (type === 'installed') installed++;
        }

        byId('stat_sales').innerHTML = sales;
        byId('stat_scheduled').innerHTML = scheduled;
        byId('stat_installed').innerHTML = installed;
        byId('stat_overdue').innerHTML = overdue;
    }

    function fetchJson(url, options, onSuccess, onError) {
        fetch(url, options)
            .then(function (response) { return response.json(); })
            .then(function (json) {
                updateCsrf(json);
                if (typeof onSuccess === 'function') onSuccess(json);
            })
            .catch(function (error) {
                if (typeof onError === 'function') onError(error);
                else console.error(error);
            });
    }

    function buildEventHtml(arg) {
        var eventObj = arg.event;
        var p = eventObj.extendedProps || {};
        var html = '';
        var copyText = buildCopyText(p, eventObj.id);
        var salesformUrl = buildLeadOpenUrl(p.lead_id || eventObj.id);

        html += '<div class="lms-ev">';
        html += '<div class="lmsid">' + escapeHtml(eventObj.id) + '</div>';
        html += '<div class="line">' + escapeHtml(p.customer_name || eventObj.title || '') + '</div>';
        html += '<div class="line">' + escapeHtml(p.suburb || '') + '</div>';
        html += '<div class="line">' + escapeHtml(p.postcode || '') + '</div>';
        if (safeTrim(p.panel)) html += '<div class="line">' + escapeHtml(p.panel) + '</div>';
        if (safeTrim(p.inverter)) html += '<div class="line">' + escapeHtml(p.inverter) + '</div>';
        if (safeTrim(p.battery)) html += '<div class="line">' + escapeHtml(p.battery) + '</div>';
        if (safeTrim(p.roof_type)) html += '<div class="line">Roof type - ' + escapeHtml(ucWords(p.roof_type)) + '</div>';
        if (safeTrim(p.surface)) html += '<div class="line">Surface - ' + escapeHtml(ucWords(p.surface)) + '</div>';
        if (getExportLimitLabel(p)) html += '<div class="line">Export limit - ' + escapeHtml(getExportLimitLabel(p)) + '</div>';
        if (formatDate(p.sale_date)) html += '<div class="line">Sale date - ' + escapeHtml(formatDate(p.sale_date)) + '</div>';
        if (formatDate(p.scheduled_install_date)) html += '<div class="line">Scheduled install date - ' + escapeHtml(formatDate(p.scheduled_install_date)) + '</div>';
        if (formatDate(p.install_date)) html += '<div class="line">Install date - ' + escapeHtml(formatDate(p.install_date)) + '</div>';
        if (safeTrim(p.salesrep)) html += '<div class="line">Sales rep - ' + escapeHtml(p.salesrep) + '</div>';
        if (safeTrim(p.installer_name)) html += '<div class="line">Installer - ' + escapeHtml(p.installer_name) + '</div>';
        html += '<div class="actions">';
        html += '  <a href="#" class="action-link js-copy-install-event" data-copy="' + escapeHtml(encodeURIComponent(copyText)) + '" title="Copy to clipboard"><i class="bi bi-copy"></i></a>';
        html += '  <a href="' + escapeHtml(salesformUrl) + '" target="_blank" class="action-link" title="Open Salesform" onclick="event.stopPropagation();"><i class="bi bi-box-arrow-up-right"></i></a>';
        html += '</div>';
        html += '</div>';

        return { html: html };
    }

    function buildRemarksHtml(remarks) {
        var html = '';
        var i, r;

        if (!remarks || !remarks.length) {
            return '<div class="empty-remarks">No remarks yet.</div>';
        }

        for (i = 0; i < remarks.length; i++) {
            r = remarks[i];
            html += '<div class="remark-item">';
            html += '<div class="fw-semibold">' + escapeHtml(r.created_by_name || '') + '</div>';
            html += '<div class="text-muted small mb-1">' + escapeHtml(r.created_at || '') + '</div>';
            html += '<div>' + nl2br(r.remark || '') + '</div>';
            html += '</div>';
        }

        return html;
    }

    function buildProductDetailsHtml(products) {
        var html = '';
        var i, p, type, summary, sizeUnit;

        if (!products || !products.length) {
            return '<div class="job-empty">No product details available.</div>';
        }

        html += '<div class="job-products-list">';

        for (i = 0; i < products.length; i++) {
            p = products[i] || {};
            type = safeTrim(p.product) || 'Product';
            summary = '';
            if (safeTrim(p.brand)) summary += '<strong>' + escapeHtml(p.brand) + '</strong>';
            if (safeTrim(p.size)) summary += (summary ? ' · ' : '') + escapeHtml(p.size);
            if (safeTrim(p.model)) summary += (summary ? ' · ' : '') + escapeHtml(p.model);
            if (safeTrim(p.product_no)) summary += (summary ? ' · ' : '') + 'Qty: <strong>' + escapeHtml(p.product_no) + '</strong>';

            sizeUnit = safeTrim(p.product_unit) || '';

            html += '<div class="job-product-row">';
            html += '  <div class="job-product-icon ' + escapeHtml(getProductIconClass(type)) + '"><i class="' + escapeHtml(getProductIcon(type)) + '"></i></div>';
            html += '  <div class="job-product-main">';
            html += '      <span class="job-product-type">' + escapeHtml(type) + '</span>';
            html += '      <span class="job-product-sep">|</span>';
            html += '      <span class="job-product-summary">' + (summary || '-') + '</span>';
            html += '  </div>';
            html += '  <div class="job-product-size">';
            html += '      <span class="job-product-size-value">' + escapeHtml(p.system_size || '-') + '</span>';
            if (sizeUnit) html += '<span class="job-product-size-unit">' + escapeHtml(sizeUnit) + '</span>';
            html += '  </div>';
            html += '</div>';
        }

        html += '</div>';

        return html;
    }

    function getProductIcon(type) {
        type = safeTrim(type).toLowerCase();
        if (type === 'panel') return 'bi bi-grid-1x2-fill';
        if (type === 'battery') return 'bi bi-battery-charging';
        return 'bi bi-lightning-charge-fill';
    }

    function getProductIconClass(type) {
        type = safeTrim(type).toLowerCase();
        if (type === 'panel') return 'job-product-icon--panel';
        if (type === 'battery') return 'job-product-icon--battery';
        return 'job-product-icon--inverter';
    }

    function buildPanelLayoutsHtml(layouts) {
        var html = '';
        var i, layout;

        if (!layouts || !layouts.length) {
            return '<div class="job-empty">No panel layout uploaded.</div>';
        }

        for (i = 0; i < layouts.length; i++) {
            layout = layouts[i] || {};
            html += '<div class="job-layout-card">';
            if (safeTrim(layout.file_url)) {
                html += '  <a class="job-layout-thumb" href="' + escapeHtml(layout.file_url) + '" target="_blank">';
                html += '      <img src="' + escapeHtml(layout.file_url) + '" alt="Panel Layout">';
                html += '  </a>';
            }
            html += '  <div class="job-layout-meta">';
            html += '      <div><strong>System:</strong> ' + escapeHtml(layout.sid || '-') + '</div>';
            html += '      <div><strong>File:</strong> ' + escapeHtml(layout.file_name || 'Panel Layout') + '</div>';
            if (formatDate(layout.created_at ? String(layout.created_at).substring(0, 10) : '')) {
                html += '  <div><strong>Uploaded:</strong> ' + escapeHtml(formatDate(String(layout.created_at).substring(0, 10))) + '</div>';
            }
            html += '  </div>';
            html += '</div>';
        }

        return html;
    }

    function buildInstallationFieldsHtml(fields) {
        var html = '';
        var i, f;

        if (!fields || !fields.length) {
            return '<div class="job-empty">No installation details available.</div>';
        }

        html += '<div class="job-install-card">';
        html += '  <div class="job-install-title">Installation Details</div>';
        html += '  <div class="job-install-lines">';

        for (i = 0; i < fields.length; i++) {
            f = fields[i] || {};
            html += '      <div class="job-install-line"><strong>' + escapeHtml(f.label || f.name || 'Field') + '</strong><span>' + escapeHtml(ucWords(f.value || '-')) + '</span></div>';
        }

        html += '  </div>';
        html += '</div>';

        return html;
    }

    function bindJobTabs() {
        var buttons = document.querySelectorAll('.job-tab-btn');
        var i;

        for (i = 0; i < buttons.length; i++) {
            if (buttons[i].dataset.bound === '1') continue;
            buttons[i].dataset.bound = '1';
            buttons[i].addEventListener('click', function () {
                var target = this.getAttribute('data-target') || '';
                var allButtons = document.querySelectorAll('.job-tab-btn');
                var panes = document.querySelectorAll('.job-tab-pane');
                var j;

                for (j = 0; j < allButtons.length; j++) allButtons[j].classList.remove('active');
                for (j = 0; j < panes.length; j++) panes[j].classList.remove('active');

                this.classList.add('active');
                if (target) {
                    var pane = document.querySelector(target);
                    if (pane) pane.classList.add('active');
                }
            });
        }
    }

    function buildLeadOpenUrl(leadId) {
        return "<?= base_url('salesform') ?>/" + encodeURIComponent(leadId || '');
    }

    function bindRemarkForm() {
        var form = byId('remarkForm');
        if (!form) return;

        form.onsubmit = function (e) {
            e.preventDefault();

            var fd = new FormData(form);
            var textarea = form.querySelector('textarea[name="remark"]');
            var submitBtn = form.querySelector('button[type="submit"]');
            var remark = textarea ? safeTrim(textarea.value) : '';

            if (remark === '') {
                showAlert('Please enter remark.');
                if (textarea) textarea.focus();
                return false;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Saving...';
            }

            appendCsrf(fd);
            fetchJson("<?= base_url('installation-calendar/save-remark') ?>", {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            }, function (res) {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Save Remark';
                }

                if (!res || !res.status) {
                    showAlert((res && res.message) ? res.message : 'Failed to save remark.');
                    return;
                }

                detailOffcanvas.hide();
                if (calendar) calendar.refetchEvents();
            }, function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Save Remark';
                }
                showAlert('Something went wrong.');
            });

            return false;
        };
    }

    function openEventDetail(event) {
        var p = event.extendedProps || {};
        var fd = new FormData();

        fd.append('lead_id', p.lead_id || event.id);
        fd.append('event_type', p.type || '');
        fd.append('event_date', p.event_date || event.startStr || '');
        appendCsrf(fd);

        fetchJson("<?= base_url('installation-calendar/event-detail') ?>", {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }, function (res) {
            var data, lead, remarks, fullAddress, html, products, panelLayouts, installationFields, headerActions;

            if (!res || !res.status) {
                showAlert((res && res.message) ? res.message : 'Unable to load event details.');
                return;
            }

            data = res.data || {};
            lead = data.lead || {};
            remarks = data.remarks || [];
            products = data.products || [];
            panelLayouts = data.panel_layouts || [];
            installationFields = data.installation_fields || [];

            fullAddress = [];
            if (lead.address) fullAddress.push(lead.address);
            if (lead.suburb) fullAddress.push(lead.suburb);
            if (lead.state) fullAddress.push(lead.state);
            if (lead.postcode) fullAddress.push(lead.postcode);

            headerActions = '';
            headerActions += '<a href="' + buildLeadOpenUrl(lead.id || '') + '" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Go to Salesform</a>';
            headerActions += '<button type="button" class="btn btn-outline-secondary btn-sm js-copy-install-event" data-copy="' + escapeHtml(encodeURIComponent(buildCopyText(lead, lead.id || ''))) + '" title="Copy to clipboard"><i class="bi bi-copy me-1"></i>Copy</button>';
            byId('jobDetailOffcanvasLabel').textContent = 'Job Details';
            byId('jobDetailOffcanvasSubTitle').textContent = [lead.id || '', lead.customer_name || '', formatDate(data.event_date || '')].filter(Boolean).join(' • ');
            byId('jobDetailHeaderActions').innerHTML = headerActions;

            html = '';
            html += '<div class="job-panel">';
            html += '  <div class="job-panel-body">';
            html += '      <div class="job-section-title">Job Overview</div>';
            html += '      <div class="job-grid">';
            html += '          <div class="job-meta-item"><div class="job-meta-label">LMS ID</div><div class="job-meta-value">' + escapeHtml(lead.id || '') + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Customer</div><div class="job-meta-value">' + escapeHtml(lead.customer_name || '') + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Sales Rep</div><div class="job-meta-value">' + escapeHtml(lead.salesrep || '-') + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Installer</div><div class="job-meta-value">' + escapeHtml(lead.installer_name || '-') + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Sale Date</div><div class="job-meta-value">' + escapeHtml(formatDate(lead.sale_date || '')) + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Scheduled Install</div><div class="job-meta-value">' + escapeHtml(formatDate(lead.scheduled_install_date || '')) + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Install Date</div><div class="job-meta-value">' + escapeHtml(formatDate(lead.install_date || '')) + '</div></div>';
            html += '          <div class="job-meta-item"><div class="job-meta-label">Export Limit</div><div class="job-meta-value">' + escapeHtml(getExportLimitLabel(lead)) + '</div></div>';
            html += '      </div>';
            html += '  </div>';
            html += '</div>';

            html += '<div class="job-panel">';
            html += '  <div class="job-panel-body">';
            html += '      <div class="job-tabs">';
            html += '          <button type="button" class="job-tab-btn active" data-target="#jobTabProducts">Product Detail</button>';
            html += '          <button type="button" class="job-tab-btn" data-target="#jobTabLayouts">Panel Layout</button>';
            html += '          <button type="button" class="job-tab-btn" data-target="#jobTabInstall">Installation Details</button>';
            html += '      </div>';
            html += '      <div class="job-tab-pane active" id="jobTabProducts">' + buildProductDetailsHtml(products) + '</div>';
            html += '      <div class="job-tab-pane" id="jobTabLayouts">' + buildPanelLayoutsHtml(panelLayouts) + '</div>';
            html += '      <div class="job-tab-pane" id="jobTabInstall">' + buildInstallationFieldsHtml(installationFields) + '</div>';
            html += '  </div>';
            html += '</div>';

            html += '<div class="job-panel job-remark-panel">';
            html += '  <div class="job-panel-body">';
            html += '      <div class="row g-3">';
            html += '          <div class="col-lg-5">';
            html += '              <div class="job-section-title">Add Remark</div>';
            html += '              <form id="remarkForm">';
            html += '                  <input type="hidden" name="lead_id" value="' + escapeHtml(lead.id || '') + '">';
            html += '                  <input type="hidden" name="event_type" value="' + escapeHtml(data.event_type || '') + '">';
            html += '                  <input type="hidden" name="event_date" value="' + escapeHtml(data.event_date || '') + '">';
            html += '                  <div class="mb-3">';
            html += '                      <textarea class="form-control" name="remark" rows="4" placeholder="Enter remark"></textarea>';
            html += '                  </div>';
            html += '                  <button type="submit" class="btn btn-primary btn-sm">Save Remark</button>';
            html += '              </form>';
            html += '          </div>';
            html += '          <div class="col-lg-7">';
            html += '              <div class="job-section-title">Remark History</div>';
            html += '              <div id="remarks_wrap">' + buildRemarksHtml(remarks) + '</div>';
            html += '          </div>';
            html += '      </div>';
            html += '  </div>';
            html += '</div>';

            byId('event_detail_body').innerHTML = html;
            bindEventActions();
            bindJobTabs();
            bindRemarkForm();
            detailOffcanvas.show();
        }, function () {
            showAlert('Unable to load event details.');
        });
    }

    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        themeSystem: 'bootstrap5',
        height: 'auto',
        dayMaxEvents: true,
        editable: false,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        loading: function (isLoading) {
            showLoading(isLoading);
        },
        events: function (fetchInfo, successCallback, failureCallback) {
            var fd = new FormData();
            var filters = getFilters();
            var i;

            fd.append('start', fetchInfo.startStr);
            fd.append('end', fetchInfo.endStr);

            for (i = 0; i < filters.event_types.length; i++) {
                fd.append('event_types[]', filters.event_types[i]);
            }

            fd.append('sales_rep_id', filters.sales_rep_id);
            fd.append('search', filters.search);
            fd.append('overdue_only', filters.overdue_only);

            appendCsrf(fd);
            fetch("<?= base_url('installation-calendar/events') ?>", {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(function (response) {
                // Update CSRF from response headers (events returns plain array, not keyed object)
                var hName = response.headers.get('X-CSRF-NAME');
                var hVal  = response.headers.get('X-CSRF-VALUE');
                if (hName && hVal) { csrfName = hName; csrfValue = hVal; }
                return response.json();
            })
            .then(function (events) {
                var rawEvents = (events && events.length) ? events : [];
                var finalEvents;
                latestCalendarEvents = rawEvents;
                updateStats(rawEvents);
                finalEvents = filterEventsBySummary(rawEvents);
                successCallback(finalEvents);
                setTimeout(bindEventActions, 0);
            })
            .catch(function (error) {
                updateStats([]);
                failureCallback(error);
            });
        },
        eventContent: function (arg) {
            return buildEventHtml(arg);
        },
        eventClick: function (info) {
            openEventDetail(info.event);
        }
    });

    calendar.render();
	initSelect2();
	
    byId('btn_apply_filters').onclick = function () {
        calendar.refetchEvents();
    };

    byId('btn_reset_filters').onclick = function () {
        resetFilters();
        calendar.refetchEvents();
    };

    byId('cal_search').addEventListener('input', debounce(function () {
        calendar.refetchEvents();
    }, 400));

    if (byId('sales_rep_id')) {
        byId('sales_rep_id').onchange = function () {
            calendar.refetchEvents();
        };
    }

    var summaryCards = document.querySelectorAll('.summary-card[data-summary-filter]');
    var i;
    for (i = 0; i < summaryCards.length; i++) {
        summaryCards[i].onclick = function () {
            setActiveSummaryCard(this.getAttribute('data-summary-filter') || 'scheduled');
            calendar.refetchEvents();
        };
    }
});
</script>

<?php echo $this->endSection(); ?>
