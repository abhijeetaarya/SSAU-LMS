<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css'); ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css'); ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-fixedheader-bs5/fixedheader.bootstrap5.css'); ?>">
<link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/5.0.2/css/fixedColumns.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.contextMenu.min.css">
<link rel="stylesheet" href="<?= base_url('public/assets/css/leads_list.css'); ?>">

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="boi-page">
        <div class="leads-page-header boi-header-shell">
            <div class="boi-header-copy">
                <h1 class="leads-page-title">
                    <span class="leads-page-title-icon">
                        <i class="fa-solid fa-building-columns"></i>
                    </span>
                    <span><?= esc($title) ?></span>
                </h1>
            </div>
            <div class="boi-header-stats">
                <div class="boi-head-stat boi-head-stat--leads">
                    <span class="boi-head-stat-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <span class="boi-head-stat-copy">
                        <span class="boi-head-stat-label">Leads Found</span>
                        <span class="boi-head-stat-value loading" id="stat_found"></span>
                    </span>
                </div>
                <div class="boi-head-stat boi-head-stat--total">
                    <span class="boi-head-stat-icon"><i class="fa-solid fa-users"></i></span>
                    <span class="boi-head-stat-copy">
                        <span class="boi-head-stat-label">Total BOI Leads</span>
                        <span class="boi-head-stat-value loading" id="stat_total"></span>
                    </span>
                </div>
                <div class="boi-head-stat boi-head-stat--balance">
                    <span class="boi-head-stat-icon"><i class="fa-solid fa-dollar-sign"></i></span>
                    <span class="boi-head-stat-copy">
                        <span class="boi-head-stat-label">Outstanding Balance</span>
                        <span class="boi-head-stat-value loading" id="stat_balance"></span>
                    </span>
                </div>
            </div>
            <div class="boi-header-actions">
                <a href="<?= site_url('boi-leads/export') ?>" class="btn btn-success boi-head-btn js-boi-export" data-base-href="<?= site_url('boi-leads/export') ?>">
                    <i class="fa-solid fa-file-excel"></i> Export
                </a>
                <a href="<?= site_url('boi-leads/export') ?>" class="btn btn-outline-success boi-head-btn js-boi-export-selected disabled" data-base-href="<?= site_url('boi-leads/export') ?>" aria-disabled="true">
                    <i class="fa-solid fa-table-cells"></i> Export Selected
                </a>
            </div>
        </div>

        <div class="card boi-queue-card">
            <div class="card-body">
                <div class="boi-queue-head">
                    <div>
                        <h3 class="boi-queue-title">Action Summary</h3>
                        <p class="boi-queue-note">Tap a BOI queue to isolate the most urgent chase work.</p>
                    </div>
                    <span class="boi-queue-state" id="boiQueueState">All pending leads</span>
                </div>
                <div class="boi-queue-grid" id="boiQueueFilters">
                    <button type="button" class="boi-queue-chip is-active" data-queue-filter="">
                        <span class="boi-queue-chip-label">All Pending</span>
                        <span class="boi-queue-chip-value" id="queue_all_pending">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="overdue">
                        <span class="boi-queue-chip-label">Overdue</span>
                        <span class="boi-queue-chip-value" id="queue_overdue">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="due_today">
                        <span class="boi-queue-chip-label">Due Today</span>
                        <span class="boi-queue-chip-value" id="queue_due_today">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="no_chase">
                        <span class="boi-queue-chip-label">No Chase Date</span>
                        <span class="boi-queue-chip-value" id="queue_no_chase">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="upcoming">
                        <span class="boi-queue-chip-label">Upcoming</span>
                        <span class="boi-queue-chip-value" id="queue_upcoming">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="high_balance">
                        <span class="boi-queue-chip-label">High Balance</span>
                        <span class="boi-queue-chip-value" id="queue_high_balance">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="customer_balance">
                        <span class="boi-queue-chip-label">Customer Balance</span>
                        <span class="boi-queue-chip-value" id="queue_customer_balance">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="finance_balance">
                        <span class="boi-queue-chip-label">Finance Balance</span>
                        <span class="boi-queue-chip-value" id="queue_finance_balance">0</span>
                    </button>
                    <button type="button" class="boi-queue-chip" data-queue-filter="rebate_balance">
                        <span class="boi-queue-chip-label">Rebate Balance</span>
                        <span class="boi-queue-chip-value" id="queue_rebate_balance">0</span>
                    </button>
                </div>
            </div>
        </div>

        

        <div class="card leads-table-card boi-table-shell">
            <div class="card-body">
                <div class="boi-table-head">
                    <div class="boi-table-head-copy">
                        <h3 class="boi-table-title">BOI Lead Queue</h3>
                        <p class="boi-table-note">Track due balances, chase reminders, and payment-source blockers from one board.</p>
                    </div>
                    <div class="boi-table-actions">
                        <span class="boi-record-count" id="recordCount"></span>
                        <button type="button" class="btn boi-table-filter-toggle" id="boiFilterToggle" title="Show workspace filters" aria-expanded="false">
                            <i class="fa-solid fa-filter"></i>
                        </button>
                    </div>
                </div>
				<div class="card boi-filter-card is-collapsed mt-3" id="boiFilterCard">
					<div class="card-body">
						<div class="boi-filter-head">
							<div>
								<h3 class="boi-filter-title">Workspace Filters</h3>
								<p class="boi-filter-note">Narrow the BOI queue by owner and overall lead status.</p>
							</div>
							<span class="boi-filter-status" id="boiFilterStatus">No workspace filter applied</span>
						</div>
						<div class="boi-filter-grid">
							<div class="boi-filter-field">
								<label for="boiSalesRepFilter">Sales Rep</label>
								<select id="boiSalesRepFilter" class="form-select">
									<option value="">All Sales Reps</option>
									<?php foreach (($salesRepOptions ?? []) as $salesRep): ?>
										<option value="<?= esc($salesRep['id']) ?>"><?= esc($salesRep['text']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="boi-filter-field">
								<label for="boiWorkflowStatusFilter">BOI Workflow</label>
								<select id="boiWorkflowStatusFilter" class="form-select">
									<?php foreach (($boiWorkflowOptions ?? []) as $workflow): ?>
										<option value="<?= esc($workflow['id']) ?>" <?= ($workflow['id'] === 'active') ? 'selected' : '' ?>><?= esc($workflow['text']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="boi-filter-field">
								<label for="boiCaseStatusFilter">Overall Status</label>
								<select id="boiCaseStatusFilter" class="form-select">
									<option value="">All Statuses</option>
									<?php foreach (($caseStatusOptions ?? []) as $status): ?>
										<option value="<?= esc($status['id']) ?>"><?= esc($status['text']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="boi-filter-field boi-filter-field--action">
								<label>&nbsp;</label>
								<button type="button" class="btn btn-outline-secondary boi-reset-btn" id="boiResetFilters">
									<i class="fa-solid fa-rotate-left"></i> Reset Filters
								</button>
							</div>
						</div>
					</div>
				</div>
                <div class="text-nowrap table-responsive boi-table-wrap">
                    <table id="boiTable" class="shared-leads-table datatables-basic table table-bordered w-100">
                        <thead>
                            <tr>
                                <th class="text-center">
                                    <label class="select-all-checkbox">
                                        <input type="checkbox" id="boiSelectAll">
                                        <span></span>
                                    </label>
                                </th>
                                <th>#</th>
                                <th class="text-center">Actions</th>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Address</th>
                                <th>Sales Rep</th>
                                <th>Sale Date</th>
                                <th>System</th>
                                <th>Cost</th>
                                <th>Install Date</th>
                                <th>BOI Status</th>
                                <th>Balance</th>
                                <th>Chase Date</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="balanceModal" class="modal fade boi-modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title mb-0">BOI Detail</h6>
                    <small>Lead ID: <strong>#<span id="modal_lead_id"></span></strong></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="modal_body">
                <div class="text-center py-5">
                    <span class="spinner-border spinner-border-sm text-primary"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm btn-primary" id="btn_save_reminder">
                    <i class="fa-solid fa-calendar-plus me-1"></i>Save / Reschedule
                </button>
            </div>
        </div>
    </div>
</div>

<input type="hidden" id="hdn_lead_id" value="">

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'); ?>"></script>
<script src="https://cdn.datatables.net/fixedcolumns/5.0.2/js/fixedColumns.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.contextMenu.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-contextmenu/2.9.2/jquery.ui.position.min.js"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';
    var baseUrl = '<?= site_url() ?>';
    var queueFilter = '';
    var highBalanceThreshold = 5000;
    var selectedLeadIds = new Set();
    var isFilterCardOpen = false;

    function updateCsrf(data) {
        if (data && data[csrfName]) {
            csrfHash = data[csrfName];
        }
    }

    function currentFilterState() {
        return {
            queue_filter: queueFilter,
            sales_rep_id: $('#boiSalesRepFilter').val() || '',
            boi_workflow_status: $('#boiWorkflowStatusFilter').val() || 'active',
            case_status: $('#boiCaseStatusFilter').val() || ''
        };
    }

    function updateQueueStateLabel() {
        var labelMap = {
            '': 'All pending leads',
            overdue: 'Overdue chase queue',
            due_today: 'Due today queue',
            no_chase: 'Leads with no chase date',
            upcoming: 'Upcoming chase queue',
            high_balance: 'High balance queue',
            customer_balance: 'Customer balance queue',
            finance_balance: 'Finance balance queue',
            rebate_balance: 'Rebate balance queue'
        };
        $('#boiQueueState').text(labelMap[queueFilter] || 'All pending leads');
    }

    function updateFilterStatusLabel() {
        var labels = [];
        var salesRepText = $('#boiSalesRepFilter option:selected').text();
        var caseStatusText = $('#boiCaseStatusFilter option:selected').text();

        if ($('#boiSalesRepFilter').val()) {
            labels.push('Rep: ' + salesRepText);
        }
        if ($('#boiWorkflowStatusFilter').val() && $('#boiWorkflowStatusFilter').val() !== 'active') {
            labels.push('BOI: ' + $('#boiWorkflowStatusFilter option:selected').text());
        }
        if ($('#boiCaseStatusFilter').val()) {
            labels.push('Status: ' + caseStatusText);
        }

        $('#boiFilterStatus').text(labels.length ? labels.join(' • ') : 'No workspace filter applied');
    }

    function syncFilterCardState() {
        $('#boiFilterCard').toggleClass('is-collapsed', !isFilterCardOpen);
        $('#boiFilterToggle')
            .toggleClass('is-active', isFilterCardOpen)
            .attr('aria-expanded', isFilterCardOpen ? 'true' : 'false')
            .attr('title', isFilterCardOpen ? 'Hide workspace filters' : 'Show workspace filters');
    }

    function updateQueueSummary(summary) {
        summary = summary || {};
        $('#queue_all_pending').text(Number(summary.all_pending || 0).toLocaleString());
        $('#queue_overdue').text(Number(summary.overdue || 0).toLocaleString());
        $('#queue_due_today').text(Number(summary.due_today || 0).toLocaleString());
        $('#queue_no_chase').text(Number(summary.no_chase || 0).toLocaleString());
        $('#queue_upcoming').text(Number(summary.upcoming || 0).toLocaleString());
        $('#queue_high_balance').text(Number(summary.high_balance || 0).toLocaleString());
        $('#queue_customer_balance').text(Number(summary.customer_balance || 0).toLocaleString());
        $('#queue_finance_balance').text(Number(summary.finance_balance || 0).toLocaleString());
        $('#queue_rebate_balance').text(Number(summary.rebate_balance || 0).toLocaleString());
    }

    function syncQueueButtons() {
        $('#boiQueueFilters .boi-queue-chip').each(function () {
            var isActive = ($(this).data('queue-filter') || '') === queueFilter;
            $(this).toggleClass('is-active', isActive);
        });
        updateQueueStateLabel();
        updateFilterStatusLabel();
    }

    function buildExportUrl(selectedOnly) {
        var params = new URLSearchParams();
        if (selectedOnly && selectedLeadIds.size) {
            params.set('selected_ids', Array.from(selectedLeadIds).join(','));
        } else {
            var state = currentFilterState();
            var searchValue = table.search();

            if (state.queue_filter) {
                params.set('queue_filter', state.queue_filter);
            }
            if (state.sales_rep_id) {
                params.set('sales_rep_id', state.sales_rep_id);
            }
            if (state.boi_workflow_status) {
                params.set('boi_workflow_status', state.boi_workflow_status);
            }
            if (state.case_status) {
                params.set('case_status', state.case_status);
            }
            if (searchValue) {
                params.set('search', searchValue);
            }
        }

        var href = $('.js-boi-export').data('base-href');
        return params.toString() ? href + '?' + params.toString() : href;
    }

    function updateSelectedExportState() {
        var count = selectedLeadIds.size;
        var $btn = $('.js-boi-export-selected');
        var isEnabled = count > 0;
        $btn.toggleClass('disabled', !isEnabled)
            .attr('aria-disabled', isEnabled ? 'false' : 'true')
            .html('<i class="fa-solid fa-table-cells"></i> ' + (count > 0 ? ('Export Selected (' + count + ')') : 'Export Selected'))
            .attr('href', buildExportUrl(true));
    }

    function syncSelectedRows() {
        $('#boiTable .boi-row-select').each(function () {
            $(this).prop('checked', selectedLeadIds.has(String($(this).val())));
        });

        var total = $('#boiTable .boi-row-select').length;
        var checked = $('#boiTable .boi-row-select:checked').length;
        $('#boiSelectAll').prop('checked', total > 0 && total === checked);
        updateSelectedExportState();
    }

    function refreshBoard(resetPaging) {
        syncQueueButtons();
        syncFilterCardState();
        $('.js-boi-export').attr('href', buildExportUrl(false));
        updateSelectedExportState();
        table.ajax.reload(null, resetPaging !== false);
    }

    function openLeadModal(leadId, focusSection) {
        $('#modal_lead_id').text(leadId);
        $('#hdn_lead_id').val(leadId);
        $('#modal_body').html('<div class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span></div>');
        $('#btn_save_reminder').html('<i class="fa-solid fa-calendar-plus me-1"></i>Save / Reschedule');

        var bsModal = new bootstrap.Modal(document.getElementById('balanceModal'));
        bsModal.show();

        var postData = {};
        postData[csrfName] = csrfHash;

        $.ajax({
            url: baseUrl + 'boi-leads/lead-data/' + leadId,
            type: 'POST',
            data: postData,
            dataType: 'html',
            success: function (html) {
                $('#modal_body').html(html);
                if (focusSection) {
                    setTimeout(function () {
                        var $target = $('#modal_body').find(focusSection);
                        if ($target.length) {
                            $('#modal_body').animate({ scrollTop: $target.position().top + $('#modal_body').scrollTop() - 12 }, 250);
                            $target.addClass('bm-section--focus');
                            setTimeout(function () { $target.removeClass('bm-section--focus'); }, 1600);
                        }
                    }, 80);
                }
            }
        });
    }

    function openPricingDetailOffcanvas(leadId, sid) {
        if (!leadId || !sid || typeof AppOffcanvas === 'undefined') {
            return;
        }

        AppOffcanvas.open({
            title: 'Pricing Detail',
            url: baseUrl + 'salesform-api/system_pricing_detail',
            method: 'POST',
            postData: {
                lead_id: leadId,
                sid: sid
            },
            size: '75%'
        });
    }

    function openAddPaymentOffcanvas(leadId) {
        if (!leadId || typeof AppOffcanvas === 'undefined') {
            return;
        }

        AppOffcanvas.open({
            title: 'Add Payment',
            url: baseUrl + 'salesform-api/payment_form',
            method: 'POST',
            postData: {
                action: 'Add',
                lead_id: leadId,
                id: ''
            },
            size: '75%',
            submitText: 'Add Payment',
            onSuccess: function (res) {
                if (res && res.error === 'No') {
                    show_success_alert(res.message || 'Payment added successfully.');
                    AppOffcanvas.closeSilently();
                    table.ajax.reload(null, false);
                    return;
                }

                if (res && res.message) {
                    show_error_alert(res.message);
                }
                return false;
            }
        });
    }

    function postBoiAction(url, payload, successMessage, done) {
        payload = payload || {};
        payload[csrfName] = csrfHash;

        $.ajax({
            url: url,
            type: 'POST',
            data: payload,
            dataType: 'json',
            success: function (data) {
                updateCsrf(data);
                if (data.error === 'Yes') {
                    show_error_alert(data.msg);
                    return;
                }

                show_success_alert(data.msg || successMessage);
                if (typeof done === 'function') {
                    done(data);
                }
                table.ajax.reload(null, false);
            }
        });
    }

    function openQuickReminderDialog(leadId, existingDate) {
        $.confirm({
            title: 'Quick Chase Date',
            columnClass: 'col-md-4 col-lg-3',
            content: '' +
                '<form class="boi-inline-form">' +
                    '<div class="form-group mb-2">' +
                        '<label class="small fw-semibold mb-1">Reminder Date</label>' +
                        '<input type="date" class="form-control" name="reminder_date" value="' + (existingDate || '') + '">' +
                    '</div>' +
                    '<div class="form-group">' +
                        '<label class="small fw-semibold mb-1">Remark</label>' +
                        '<textarea class="form-control" name="remarks" rows="3" placeholder="Add BOI chase note..."></textarea>' +
                    '</div>' +
                '</form>',
            buttons: {
                save: {
                    text: '<i class="fa-solid fa-calendar-plus me-1"></i>Save',
                    btnClass: 'btn-primary',
                    action: function () {
                        var reminderDate = this.$content.find('[name="reminder_date"]').val();
                        var remarks = this.$content.find('[name="remarks"]').val();

                        if (!reminderDate || !remarks) {
                            show_error_alert('Reminder date and remark are required.');
                            return false;
                        }

                        postBoiAction(baseUrl + 'boi-leads/add-reminder', {
                            lead_id: leadId,
                            reminder_date: reminderDate,
                            remarks: remarks
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    }

    function openQuickRemarkDialog(leadId) {
        $.confirm({
            title: 'Add BOI Remark',
            columnClass: 'col-md-4 col-lg-3',
            content: '' +
                '<div class="form-group">' +
                    '<label class="small fw-semibold mb-1">Remark</label>' +
                    '<textarea class="form-control" name="remarks" rows="4" placeholder="Add BOI note..."></textarea>' +
                '</div>',
            buttons: {
                save: {
                    text: '<i class="fa-solid fa-note-sticky me-1"></i>Save',
                    btnClass: 'btn-secondary',
                    action: function () {
                        var remarks = this.$content.find('[name="remarks"]').val();
                        if (!remarks) {
                            show_error_alert('Remark is required.');
                            return false;
                        }

                        postBoiAction(baseUrl + 'boi-leads/add-remark', {
                            lead_id: leadId,
                            remarks: remarks
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    }

    function openResolvedDialog(leadId) {
        $.confirm({
            title: 'Mark BOI Resolved',
            columnClass: 'col-md-4 col-lg-3',
            content: '' +
                '<div class="form-group">' +
                    '<label class="small fw-semibold mb-1">Resolution Note</label>' +
                    '<textarea class="form-control" name="remarks" rows="3" placeholder="Optional resolution note..."></textarea>' +
                '</div>',
            buttons: {
                confirm: {
                    text: '<i class="fa-solid fa-circle-check me-1"></i>Resolve',
                    btnClass: 'btn-success',
                    action: function () {
                        var remarks = this.$content.find('[name="remarks"]').val();
                        postBoiAction(baseUrl + 'boi-leads/mark-resolved', {
                            lead_id: leadId,
                            remarks: remarks
                        }, null, function () {
                            selectedLeadIds.delete(String(leadId));
                            updateSelectedExportState();
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    }

    function openEscalateDialog(leadId) {
        $.confirm({
            title: 'Mark BOI Escalated',
            columnClass: 'col-md-4 col-lg-3',
            content: '' +
                '<div class="form-group">' +
                    '<label class="small fw-semibold mb-1">Escalation Note</label>' +
                    '<textarea class="form-control" name="remarks" rows="3" placeholder="Why is this escalated?"></textarea>' +
                '</div>',
            buttons: {
                confirm: {
                    text: '<i class="fa-solid fa-triangle-exclamation me-1"></i>Escalate',
                    btnClass: 'btn-danger',
                    action: function () {
                        var remarks = this.$content.find('[name="remarks"]').val();
                        postBoiAction(baseUrl + 'boi-leads/mark-escalated', {
                            lead_id: leadId,
                            remarks: remarks
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    }

    function openReopenDialog(leadId) {
        $.confirm({
            title: 'Reopen BOI Lead',
            columnClass: 'col-md-4 col-lg-3',
            content: '' +
                '<div class="form-group">' +
                    '<label class="small fw-semibold mb-1">Reopen Note</label>' +
                    '<textarea class="form-control" name="remarks" rows="3" placeholder="Optional reopen note..."></textarea>' +
                '</div>',
            buttons: {
                confirm: {
                    text: '<i class="fa-solid fa-rotate-left me-1"></i>Reopen',
                    btnClass: 'btn-warning',
                    action: function () {
                        var remarks = this.$content.find('[name="remarks"]').val();
                        postBoiAction(baseUrl + 'boi-leads/reopen', {
                            lead_id: leadId,
                            remarks: remarks
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    }

    function handleBoiRowAction(actionKey, trigger) {
        var $trigger = $(trigger);
        var leadId = parseInt($trigger.data('id'), 10) || 0;
        var existingDate = String($trigger.data('reminder-date') || '');
        var openUrl = String($trigger.data('open-url') || '');

        if (!leadId) {
            return;
        }

        if (actionKey === 'chase') {
            openQuickReminderDialog(leadId, existingDate);
            return;
        }

        if (actionKey === 'payment') {
            openLeadModal(leadId, '#bm-payment-breakdown');
            return;
        }

        if (actionKey === 'remark') {
            openQuickRemarkDialog(leadId);
            return;
        }

        if (actionKey === 'resolve') {
            openResolvedDialog(leadId);
            return;
        }

        if (actionKey === 'escalate') {
            openEscalateDialog(leadId);
            return;
        }

        if (actionKey === 'reopen') {
            openReopenDialog(leadId);
            return;
        }

        if (actionKey === 'open_lead' && openUrl) {
            window.open(openUrl, '_blank');
        }
    }

    var table = AppDataTable.init('#boiTable', {
        processing: true,
        serverSide: true,
        responsive: false,
        fixedHeader: true,
        scrollX: true,
        fixedLeft: 5,
        tabletFixedLeft: 5,
        mobileFixedLeft: 0,
        order: [[8, 'desc']],
        ajax: {
            url: baseUrl + 'boi-leads/datatable',
            type: 'POST',
            data: function (d) {
                var state = currentFilterState();
                d[csrfName] = csrfHash;
                d.queue_filter = state.queue_filter;
                d.sales_rep_id = state.sales_rep_id;
                d.boi_workflow_status = state.boi_workflow_status;
                d.case_status = state.case_status;
            },
            dataSrc: function (json) {
                updateCsrf(json);
                updateQueueSummary(json.summary || {});
                highBalanceThreshold = Number(json.high_balance_threshold || 5000);
                return json.data;
            }
        },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, width: '44px', className: 'text-center' },
            { targets: 1, orderable: false, searchable: false, width: '40px' },
            { targets: 2, orderable: false, searchable: false, width: '54px', className: 'text-center' },
            { targets: 3, width: '55px' },
            { targets: 4, width: '130px' },
            { targets: 5, width: '110px' },
            { targets: 6, width: '180px', className: 'd-none d-lg-table-cell' },
            { targets: 9, width: '70px' },
            { targets: 10, width: '90px' },
            { targets: 13, width: '150px' },
            { targets: 14, width: '180px' }
        ],
        pageLength: 25,
        createdRow: function (row, data) {
            var chaseHtml = data[14] || '';
            $(row).toggleClass('boi-row-overdue', chaseHtml.indexOf('boi-chase-badge--overdue') !== -1);
        },
        drawCallback: function (settings) {
            var json = settings.json || {};

            $('#stat_found').removeClass('loading').text(Number(json.recordsFiltered || 0).toLocaleString());
            $('#stat_total').removeClass('loading').text(Number(json.ttl_lead || 0).toLocaleString());
            $('#stat_balance').removeClass('loading').text(json.balance || '$ 0');

            var info = this.api().page.info();
            var text = Number(info.recordsDisplay || 0).toLocaleString() + ' record' + (info.recordsDisplay !== 1 ? 's' : '');
            if (info.recordsTotal !== info.recordsDisplay) {
                text += ' of ' + Number(info.recordsTotal || 0).toLocaleString();
            }
            $('#recordCount').text(text);

            $('.js-boi-export').attr('href', buildExportUrl(false));
            syncSelectedRows();
            this.api().columns.adjust();
        }
    });

    table.on('search.dt', function () {
        $('.js-boi-export').attr('href', buildExportUrl(false));
        updateSelectedExportState();
    });

    table.on('error.dt', function () {
        show_error_alert('Something went wrong. Please contact system admin.');
    });

    if ($.contextMenu) {
        $.contextMenu({
            selector: '#boiTable tbody .boi-menu-btn',
            trigger: 'left',
            build: function ($trigger) {
                var raw = $trigger.data('actions') || '';
                var actions = [];
                try { actions = JSON.parse(decodeURIComponent(raw)); } catch (e) {}

                if (!actions.length) {
                    return false;
                }

                var items = {};
                actions.forEach(function (action, idx) {
                    var key = action.key || ('act_' + idx);
                    items[key] = { name: action.label || 'Action' };
                    if (action.danger) {
                        items[key].className = 'text-danger';
                    }
                });

                return {
                    callback: function (key) {
                        handleBoiRowAction(key, $trigger);
                    },
                    items: items
                };
            }
        });
    }

    $('#boiQueueFilters').on('click', '.boi-queue-chip', function () {
        var nextFilter = $(this).data('queue-filter') || '';
        queueFilter = queueFilter === nextFilter ? '' : nextFilter;
        refreshBoard(true);
    });

    $('#boiSalesRepFilter, #boiWorkflowStatusFilter, #boiCaseStatusFilter').on('change', function () {
        refreshBoard(true);
    });

    $('#boiResetFilters').on('click', function () {
        queueFilter = '';
        $('#boiSalesRepFilter').val('');
        $('#boiWorkflowStatusFilter').val('active');
        $('#boiCaseStatusFilter').val('');
        refreshBoard(true);
    });

    $('#boiFilterToggle').on('click', function () {
        isFilterCardOpen = !isFilterCardOpen;
        syncFilterCardState();
    });

    $('.js-boi-export').on('click', function () {
        $(this).attr('href', buildExportUrl(false));
    });

    $('.js-boi-export-selected').on('click', function (e) {
        if (!selectedLeadIds.size) {
            e.preventDefault();
            return false;
        }
        $(this).attr('href', buildExportUrl(true));
    });

    $('#boiSelectAll').on('change', function () {
        var checked = $(this).is(':checked');
        $('#boiTable .boi-row-select').each(function () {
            var id = String($(this).val());
            $(this).prop('checked', checked);
            if (checked) {
                selectedLeadIds.add(id);
            } else {
                selectedLeadIds.delete(id);
            }
        });
        updateSelectedExportState();
    });

    $('#boiTable').on('change', '.boi-row-select', function () {
        var id = String($(this).val());
        if ($(this).is(':checked')) {
            selectedLeadIds.add(id);
        } else {
            selectedLeadIds.delete(id);
        }
        syncSelectedRows();
    });

    $('#boiTable').on('click', '.js-boi-pricing-detail', function () {
        openPricingDetailOffcanvas(parseInt($(this).data('id'), 10) || 0, parseInt($(this).data('sid'), 10) || 0);
    });

    $('#boiTable').on('click', '.js-boi-payment-detail', function () {
        openLeadModal(parseInt($(this).data('id'), 10) || 0, '#bm-payment-breakdown');
    });

    $('#boiTable').on('click', '.js-boi-add-payment', function () {
        openAddPaymentOffcanvas(parseInt($(this).data('id'), 10) || 0);
    });

    $('#modal_body').on('click', '.delete_boi_reminder', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        var $tr = $(this).closest('tr');

        $.confirm({
            title: 'Delete Reminder',
            content: 'Are you sure you want to remove this follow-up entry?',
            type: 'red',
            columnClass: 'col-md-4 col-lg-3',
            buttons: {
                confirm: {
                    text: '<i class="fa-solid fa-trash me-1"></i>Delete',
                    btnClass: 'btn-danger',
                    action: function () {
                        var postData = { action: 'Delete', id: id };
                        postData[csrfName] = csrfHash;

                        $.ajax({
                            url: baseUrl + 'boi-leads/delete-reminder',
                            type: 'POST',
                            data: postData,
                            dataType: 'json',
                            success: function (data) {
                                updateCsrf(data);
                                if (data.error === 'Yes') {
                                    show_error_alert(data.msg);
                                } else {
                                    show_success_alert(data.msg);
                                    $tr.fadeOut(300, function () { $(this).remove(); });
                                    table.ajax.reload(null, false);
                                }
                            }
                        });
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });

    $('#btn_save_reminder').on('click', function (e) {
        e.preventDefault();
        var leadId = $('#hdn_lead_id').val();
        var reminderDate = $('[name="reminder_date"]').val();
        var remark = $('[name="remark"]').val();

        if (!reminderDate || !remark) {
            show_error_alert('Date and comment are required.');
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var postData = {
            lead_id: leadId,
            reminder_date: reminderDate,
            remarks: remark
        };
        postData[csrfName] = csrfHash;

        $.ajax({
            url: baseUrl + 'boi-leads/add-reminder',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function (data) {
                updateCsrf(data);
                if (data.error === 'Yes') {
                    show_error_alert(data.msg);
                } else {
                    bootstrap.Modal.getInstance(document.getElementById('balanceModal')).hide();
                    show_success_alert(data.msg);
                    table.ajax.reload(null, false);
                }
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa-solid fa-calendar-plus me-1"></i>Save / Reschedule');
            }
        });
    });

    syncQueueButtons();
    syncFilterCardState();
    updateSelectedExportState();
});
</script>

<?= $this->endSection() ?>
