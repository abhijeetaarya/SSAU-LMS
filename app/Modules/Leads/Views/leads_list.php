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
<link rel="stylesheet" href="<?= base_url('public/assets/css/leads_list.css'); ?>">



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
				<table id="leadsTable" class="shared-leads-table datatables-basic table table-bordered w-100">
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
		  <table id="leadsTable" class="shared-leads-table datatables-basic table table-bordered table-responsive">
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

