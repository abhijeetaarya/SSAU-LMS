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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.contextMenu.min.css">
<link rel="stylesheet" href="<?= base_url('public/assets/css/leads_list.css'); ?>">

<div class="container-xxl flex-grow-1 container-p-y">
  <div class="rebate-board">
    <div class="leads-page-header rebate-toolbar">
      <div class="rebate-toolbar-copy">
        <h1 class="leads-page-title">
          <span class="leads-page-title-icon">
            <i class="fa-solid fa-bolt"></i>
          </span>
          Rebate Leads
        </h1>
      </div>

      <div class="rebate-toolbar-actions">
        <span class="rebate-record-pill" id="recordCount">Loading records...</span>
        <button type="button" class="btn btn-outline-primary rebate-head-btn rebate-head-btn--quiet" id="toggleStatusOverview" aria-expanded="false">
          <i class="fa-solid fa-filter-circle-xmark"></i>
          <span class="rebate-toggle-label">Expand Status Overview</span>
          <i class="fa-solid fa-chevron-down rebate-overview-toggle-icon"></i>
        </button>
        <?php if ($isAdmin): ?>
          <a href="<?= site_url('rebate-leads/bulk-upload') ?>" class="btn btn-warning rebate-head-btn">
            <i class="fa-solid fa-file-arrow-up"></i>Bulk Update
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="card sales-summary-card rebate-metrics-card">
      <div class="card-body">
        <div class="sales-summary-head">
          <div class="sales-summary-title">
            Action Summary
            <small>Use these live counters to jump straight into the most urgent rebate queues.</small>
          </div>
          <span class="rebate-overview-note">
            <i class="fa-solid fa-bolt"></i>
            Tap any metric to filter
          </span>
        </div>

        <div class="rebate-metrics-row" id="rebateMetrics">
          <span class="text-muted small py-3">
            <span class="spinner-border spinner-border-sm me-1"></span>Loading...
          </span>
        </div>
      </div>
    </div>

    <div class="card sales-summary-card rebate-overview-card d-none" id="rebateOverviewCard">
      <div class="card-body">
        <div class="sales-summary-head">
          <div class="sales-summary-title">
            Status Overview
            <small>Click any status card to narrow the rebate list instantly.</small>
          </div>
          <span class="rebate-overview-note">
            <i class="fa-solid fa-filter-circle-xmark"></i>
            Tap active card again to clear
          </span>
        </div>

        <div class="rebate-status-grid d-none" id="statusCardsWrap">
          <div id="statusCards">
          <span class="text-muted small py-3">
            <span class="spinner-border spinner-border-sm me-1"></span>Loading...
          </span>
          </div>
        </div>
      </div>
    </div>

    <div class="card quick-filter-card rebate-filter-card">
      <div class="card-body">
        <div class="quick-filter-head">
          <div class="quick-filter-head-main">
            <div class="quick-filter-title">
              <span class="quick-filter-title-icon"><i class="ri ri-focus-3-line"></i></span>
              <div>
                Workspace Filters
                <small>Filter by owner, SolarVIC status, or rebate type without leaving the board.</small>
              </div>
            </div>
          </div>
          <div class="quick-filter-status" id="quickFilterStatus">No workspace filter applied</div>
        </div>

        <div class="rebate-filter-grid">
          <?php if (!$isSalesRep): ?>
            <div class="rebate-filter-field rebate-filter-field--wide">
              <label class="rebate-filter-label" for="filterSalesRep">Sales Rep</label>
              <select id="filterSalesRep" class="form-select rebate-filter-input" multiple>
                <?php foreach ($salesReps as $sr): ?>
                  <option value="<?= (int) $sr['id'] ?>"><?= esc($sr['alias_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="rebate-filter-field rebate-filter-field--wide">
            <label class="rebate-filter-label" for="filterStatus">SolarVIC Status</label>
            <select id="filterStatus" class="form-select rebate-filter-input" multiple>
              <?php foreach ($solarvicStatuses as $s): ?>
                <option value="<?= (int) $s['id'] ?>"><?= esc($s['solarvic_status']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if (!empty($rebateTypes)): ?>
            <div class="rebate-filter-field">
              <label class="rebate-filter-label" for="filterRebateType">Rebate Type</label>
              <select id="filterRebateType" class="form-select rebate-filter-input">
                <option value="">All Rebate Types</option>
                <?php foreach ($rebateTypes as $rt): ?>
                  <option value="<?= esc($rt['rebate_type'] ?? $rt['id'] ?? '') ?>"><?= esc($rt['rebate_type'] ?? $rt['name'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="rebate-filter-field rebate-filter-field--action">
            <label class="rebate-filter-label" for="btnResetFilters">Reset</label>
            <button type="button" class="btn btn-outline-secondary rebate-filter-reset" id="btnResetFilters" title="Reset filters">
              <i class="fa-solid fa-rotate-right"></i>Reset Filters
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="card rebate-summary-panel d-none" id="summaryPanel">
      <div class="rebate-summary-head">
        <div>
          <h3 class="rebate-summary-title">
            <span class="rebate-summary-title-icon"><i class="fa-solid fa-chart-pie"></i></span>
            Status Summary by Sales Rep
          </h3>
          <p class="rebate-summary-subtitle">Live rebate progress snapshot grouped by owner and SolarVIC status.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary rebate-summary-close" id="btnCloseSummary">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <div id="summaryBody"></div>
    </div>

    <div class="card leads-table-card rebate-table-shell">
      <div class="card-body">
        <div class="rebate-table-head">
          <div class="rebate-table-head-copy">
            <h3 class="rebate-table-title">Active Rebate Queue</h3>
            <p class="rebate-table-note">Track uploaded, approved, expiry, and completion work from one rebate-specific table.</p>
          </div>
          <div class="rebate-table-head-actions">
            <?php if ($isAdmin): ?>
              <button type="button" class="btn btn-outline-primary rebate-head-btn rebate-head-btn--quiet" id="btnSummary">
                <i class="fa-solid fa-chart-pie"></i>Summary
              </button>
            <?php endif; ?>
          </div>
        </div>

        <div class="text-nowrap table-responsive rebate-table-wrap">
          <table id="rebateTable" class="shared-leads-table table table-sm table-hover align-middle mb-0" style="width:100%;">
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.contextMenu.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.ui.position.min.js"></script>

<script>
$(function(){
    var DT_URL      = '<?= site_url("rebate-leads/datatable") ?>';
    var STATUS_URL  = '<?= site_url("rebate-leads/status-counts") ?>';
    var METRICS_URL = '<?= site_url("rebate-leads/metrics") ?>';
    var SUMMARY_URL = '<?= site_url("rebate-leads/summary") ?>';
    var activeStatusFilter = null;
    var activeQueueFilter = '';
    var $summaryPanel = $('#summaryPanel');
    var $rebateOverviewCard = $('#rebateOverviewCard');
    var $statusOverviewWrap = $('#statusCardsWrap');
    var $statusOverviewToggle = $('#toggleStatusOverview');

    function parseRebateRowActions($trigger) {
        var raw = $trigger.attr('data-actions') || '[]';
        try {
            return JSON.parse(raw);
        } catch (e) {
            return [];
        }
    }

    function handleRebateMenuAction(action) {
        if (!action || !action.key) return;

        if (action.key === 'open' && action.href) {
            window.open(action.href, action.blank ? '_blank' : '_self');
            return;
        }

        if (action.key === 'edit_fields') {
            var $proxy = $('<button type="button" style="display:none;"></button>')
                .attr('data-id', action.lead_id || '')
                .attr('data-vic', action.vic || '')
                .attr('data-uploaded', action.uploaded || '')
                .attr('data-approved', action.approved || '')
                .attr('data-expiry', action.expiry || '')
                .appendTo('body');
            $proxy.addClass('js-edit-fields').trigger('click');
            $proxy.remove();
            return;
        }

        if (action.key === 'mark_completed') {
            var $proxyComplete = $('<button type="button" style="display:none;"></button>')
                .attr('data-id', action.lead_id || '')
                .appendTo('body');
            $proxyComplete.addClass('js-mark-completed').trigger('click');
            $proxyComplete.remove();
        }
    }

    function normaliseValues(values) {
        if (!Array.isArray(values)) return [];
        return values.filter(function(value){ return value !== null && value !== ''; });
    }

    function getFilterPayload(options) {
        options = options || {};

        var payload = {
            filter_salesrep: $('#filterSalesRep').val() || [],
            filter_status: $('#filterStatus').val() || [],
            filter_rebatetype: $('#filterRebateType').val() || '',
            filter_queue: activeQueueFilter || ''
        };

        if (activeStatusFilter) {
            payload.filter_status = [String(activeStatusFilter)];
        }

        if (options.excludeStatus) {
            payload.filter_status = [];
        }

        if (options.excludeQueue) {
            payload.filter_queue = '';
        }

        return payload;
    }

    function updateFilterStatus() {
        var parts = [];
        var salesRepValues = normaliseValues($('#filterSalesRep').val());
        var statusValues   = normaliseValues($('#filterStatus').val());
        var rebateType     = $('#filterRebateType').val() || '';
        var queueLabel     = $('.rebate-metric-card.active').first().data('label') || '';

        if (queueLabel && activeQueueFilter) {
            parts.push(queueLabel);
        }

        if (activeStatusFilter) {
            var activeLabel = $('.rebate-status-card.active .rebate-status-card-label').first().text().trim();
            if (activeLabel) parts.push('Status card: ' + activeLabel);
        } else if (statusValues.length) {
            parts.push(statusValues.length + ' status' + (statusValues.length > 1 ? 'es' : ''));
        }

        if (salesRepValues.length) {
            parts.push(salesRepValues.length + ' sales rep' + (salesRepValues.length > 1 ? 's' : ''));
        }

        if (rebateType) {
            var rebateLabel = $('#filterRebateType option:selected').text().trim();
            if (rebateLabel) parts.push(rebateLabel);
        }

        $('#quickFilterStatus')
            .text(parts.length ? parts.join(' • ') : 'No workspace filter applied')
            .toggleClass('is-active', parts.length > 0);
        $('#quickFilterStatus').text(parts.length ? parts.join(' | ') : 'No workspace filter applied');
    }

    function syncQueueStateUI() {
        $('.rebate-metric-card').removeClass('active');

        if (activeQueueFilter) {
            $('.rebate-metric-card[data-queue="' + activeQueueFilter + '"]').addClass('active');
        } else {
            $('.rebate-metric-card[data-queue=""]').addClass('active');
        }
    }

    function syncStatusOverviewUI() {
        var isOpen = !$rebateOverviewCard.hasClass('d-none');
        $statusOverviewToggle.attr('aria-expanded', isOpen ? 'true' : 'false');
        $statusOverviewToggle.toggleClass('is-open', isOpen);
        $statusOverviewToggle.find('.rebate-toggle-label').text(isOpen ? 'Collapse Status Overview' : 'Expand Status Overview');
    }

    function loadMetrics() {
        $.ajax({
            url: METRICS_URL,
            type: 'POST',
            dataType: 'json',
            data: getFilterPayload({ excludeQueue: true }),
            success: function(res) {
                var cards = [
                    { key: '', label: 'Total Active', count: res.total || 0, icon: 'fa-layer-group' },
                    { key: 'expiring_7', label: 'Expiring 7d', count: res.expiring_7 || 0, icon: 'fa-hourglass-half' },
                    { key: 'expired', label: 'Expired', count: res.expired || 0, icon: 'fa-triangle-exclamation' },
                    { key: 'missing_vic', label: 'Missing SolarVIC ID', count: res.missing_vic || 0, icon: 'fa-id-card-clip' },
                    { key: 'pending_upload', label: 'Pending Upload', count: res.pending_upload || 0, icon: 'fa-cloud-arrow-up' },
                    { key: 'approved_pending', label: 'Approved Pending', count: res.approved_pending || 0, icon: 'fa-badge-check' },
                    { key: 'approved_missing_vic', label: 'Approved Missing ID', count: res.approved_missing_vic || 0, icon: 'fa-file-circle-question' },
                    { key: 'uploaded_no_approval', label: 'Uploaded No Approval', count: res.uploaded_no_approval || 0, icon: 'fa-cloud-arrow-up' }
                ];

                var html = cards.map(function(card) {
                    var zeroCls = card.count === 0 ? ' rebate-metric-card--zero' : '';
                    return '<button type="button" class="rebate-metric-card' + zeroCls + '" data-queue="' + card.key + '" data-label="' + escHtml(card.label) + '" title="' + escHtml(card.label) + '">'
                        + '<span class="rebate-metric-card-icon"><i class="fa-solid ' + card.icon + '"></i></span>'
                        + '<span class="rebate-metric-card-copy">'
                        + '<span class="rebate-metric-card-count">' + card.count + '</span>'
                        + '<span class="rebate-metric-card-label">' + escHtml(card.label) + '</span>'
                        + '</span>'
                        + '</button>';
                }).join('');

                $('#rebateMetrics').html(html);
                syncQueueStateUI();
            },
            error: function() {
                $('#rebateMetrics').html('<span class="text-muted small">Metrics unavailable right now.</span>');
            }
        });
    }

    if ($.fn.select2) {
        if ($('#filterSalesRep').length) {
            $('#filterSalesRep').select2({
                placeholder: 'Filter by sales rep',
                allowClear: true,
                width: '100%',
                dropdownAutoWidth: true
            });
        }
        if ($('#filterStatus').length) {
            $('#filterStatus').select2({
                placeholder: 'Filter by SolarVIC status',
                allowClear: true,
                width: '100%',
                dropdownAutoWidth: true
            });
        }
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
                $.extend(d, getFilterPayload());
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
            if ($(row).find('.rebate-aging-badge--overdue').length) {
                $(row).addClass('row-overdue');
            } else if ($(row).find('.rebate-aging-badge--warning').length) {
                $(row).addClass('row-aging');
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

    $.contextMenu({
        selector: '#rebateTable tbody .rebate-menu-btn',
        trigger: 'left',
        build: function($trigger) {
            var actions = parseRebateRowActions($trigger);
            if (!actions.length) return false;

            var items = {};
            actions.forEach(function(action, index) {
                items[action.key || ('item_' + index)] = {
                    name: action.name || 'Action'
                };
            });

            return {
                className: 'rebate-row-context-menu',
                autoHide: true,
                items: items,
                callback: function(key) {
                    var action = actions.find(function(item) { return item.key === key; });
                    handleRebateMenuAction(action);
                }
            };
        }
    });

    function refreshBoard(redrawMode) {
        updateFilterStatus();
        loadMetrics();
        loadStatusCards();
        dt.draw(redrawMode === false ? false : undefined);
    }

    $('#filterSalesRep, #filterStatus, #filterRebateType').on('change', function(){
        activeStatusFilter = null;
        $('.rebate-status-card').removeClass('active');
        refreshBoard();
    });

    $('#btnResetFilters').on('click', function(){
        activeStatusFilter = null;
        activeQueueFilter = '';
        $('.rebate-status-card').removeClass('active');
        $('#filterSalesRep').val(null).trigger('change.select2');
        $('#filterStatus').val(null).trigger('change.select2');
        $('#filterRebateType').val('').trigger('change');
        syncQueueStateUI();
        refreshBoard();
    });

    function loadStatusCards() {
        $.ajax({
            url: STATUS_URL,
            type: 'POST',
            dataType: 'json',
            data: getFilterPayload({ excludeStatus: true }),
            success: function(res) {
                var html = '';
                (res.statuses || []).forEach(function(s) {
                    var zeroCls = s.count === 0 ? ' rebate-status-card--zero' : '';
                    html += '<button type="button" class="rebate-status-card' + zeroCls + '" data-status-id="' + s.id + '" title="Click to filter by ' + escHtml(s.name) + '">'
                        + '<span class="rebate-status-card-icon"><i class="fa-solid fa-bolt"></i></span>'
                        + '<span class="rebate-status-card-content">'
                        + '<span class="rebate-status-card-count">' + s.count + '</span>'
                        + '<span class="rebate-status-card-label">' + escHtml(s.name) + '</span>'
                        + '</span>'
                        + '</button>';
                });
                html += '<button type="button" class="rebate-status-card rebate-status-card--total" data-status-id="" title="Show all">'
                    + '<span class="rebate-status-card-icon"><i class="fa-solid fa-layer-group"></i></span>'
                    + '<span class="rebate-status-card-content">'
                    + '<span class="rebate-status-card-count">' + (res.total || 0) + '</span>'
                    + '<span class="rebate-status-card-label">Total</span>'
                    + '</span>'
                    + '</button>';
                $('#statusCards').html(html);

                if (activeStatusFilter) {
                    $('.rebate-status-card[data-status-id="' + activeStatusFilter + '"]').addClass('active');
                }
            }
        });
    }
    loadStatusCards();
    loadMetrics();

    $(document).on('click', '.rebate-status-card', function(){
        var statusId = $(this).data('status-id');
        $('.rebate-status-card').removeClass('active');

        if (statusId && statusId !== activeStatusFilter) {
            activeStatusFilter = statusId;
            $(this).addClass('active');
            $('#filterStatus').val([String(statusId)]).trigger('change.select2');
        } else {
            activeStatusFilter = null;
            $('#filterStatus').val(null).trigger('change.select2');
        }
        updateFilterStatus();
        dt.draw();
    });

    $(document).on('click', '.rebate-metric-card', function(){
        var queue = String($(this).data('queue') || '');
        activeQueueFilter = (queue === activeQueueFilter) ? '' : queue;
        syncQueueStateUI();
        refreshBoard();
    });

    $statusOverviewToggle.on('click', function(){
        $rebateOverviewCard.toggleClass('d-none');
        if (!$rebateOverviewCard.hasClass('d-none')) {
            $statusOverviewWrap.removeClass('d-none');
        }
        syncStatusOverviewUI();
    });

    $(document).on('click', '.rebate-summary-filter-btn, .rebate-summary-filter-chip', function(){
        var salesRepId = String($(this).data('salesrep-id') || '');
        var statusId = String($(this).data('status-id') || '');

        if ($('#filterSalesRep').length) {
            $('#filterSalesRep').val(salesRepId ? [salesRepId] : []).trigger('change.select2');
        }

        if (statusId) {
            activeStatusFilter = statusId;
            $('#filterStatus').val([statusId]).trigger('change.select2');
        } else {
            activeStatusFilter = null;
            $('#filterStatus').val([]).trigger('change.select2');
        }

        $('.rebate-status-card').removeClass('active');
        if (statusId) {
            $('.rebate-status-card[data-status-id="' + statusId + '"]').addClass('active');
        }

        refreshBoard();
    });

    $('#btnSummary').on('click', function(e){
        e.preventDefault();
        if ($summaryPanel.hasClass('d-none')) {
            $summaryPanel.removeClass('d-none');
            $('#summaryBody').html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span></div>');
            $.ajax({
                url: SUMMARY_URL,
                type: 'POST',
                data: getFilterPayload(),
                success: function(html) {
                    $('#summaryBody').html(html);
                },
                error: function() {
                    $('#summaryBody').html('<div class="rebate-summary-empty-state"><div class="rebate-summary-empty-icon"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="rebate-summary-empty-title">Summary could not be loaded</div><div class="rebate-summary-empty-note">Please try again.</div></div>');
                }
            });
        } else {
            $summaryPanel.addClass('d-none');
        }
    });

    $('#btnCloseSummary').on('click', function(){
        $summaryPanel.addClass('d-none');
    });

    $(document).on('click', '.js-change-status', function(e){
        e.preventDefault();
        var id = $(this).data('id');
        var currentStatus = $(this).data('status');

        $.getJSON('<?= site_url("rebate-leads/solarvic-statuses") ?>', function(statuses){
            var opts = '';
            statuses.forEach(function(s){
                var sel = (parseInt(s.id, 10) === parseInt(currentStatus, 10)) ? ' selected' : '';
                opts += '<option value="' + s.id + '"' + sel + '>' + escHtml(s.solarvic_status) + '</option>';
            });

            $.confirm({
                title: 'Update SolarVIC Status',
                content: '<label class="form-label small text-muted mb-1">Select new status</label>'
                    + '<select id="jcStatusSel" class="form-select form-select-sm">' + opts + '</select>',
                type: 'blue',
                columnClass: 'col-md-4 col-lg-3',
                buttons: {
                    save: {
                        text: '<i class="fa-solid fa-check me-1"></i>Update',
                        btnClass: 'btn-primary',
                        action: function(){
                            var newStatus = this.$content.find('#jcStatusSel').val();
                            $.post('<?= site_url("rebate-leads/update-status") ?>', { lead_id: id, status_id: newStatus }, function(res){
                                if (res.error === 'No') {
                                    show_success_alert(res.message);
                                    dt.draw(false);
                                    loadMetrics();
                                    loadStatusCards();
                                } else {
                                    show_error_alert(res.message);
                                }
                            }, 'json');
                        }
                    },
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

    $(document).off('click.rebateEdit', '#offcanvas_submit').on('click.rebateEdit', '#offcanvas_submit', function(){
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
                    loadMetrics();
                } else {
                    show_error_alert(res.message || 'Failed.');
                }
            },
            error: function(){
                show_error_alert('Request failed.');
            },
            complete: function(){
                $btn.prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i>Save Changes');
            }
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
                confirm: {
                    text: '<i class="fa-solid fa-check-double me-1"></i>Complete',
                    btnClass: 'btn-success',
                    action: function(){
                        $.post('<?= site_url("rebate-leads/mark-completed") ?>', { lead_id: id }, function(res){
                            if (res.error === 'No') {
                                show_success_alert(res.message);
                                dt.draw(false);
                                loadMetrics();
                                loadStatusCards();
                            } else {
                                show_error_alert(res.message);
                            }
                        }, 'json');
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    syncQueueStateUI();
    syncStatusOverviewUI();
    updateFilterStatus();
});
</script>
<?php echo $this->endSection(); ?>
