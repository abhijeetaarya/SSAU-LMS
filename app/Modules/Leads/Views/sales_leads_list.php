<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<style>
/* ── Fixed columns ── */
.dtfc-left, .dtfc-right { background: #fff !important; z-index: 20; }
.dtfc-fixed-left, .dtfc-fixed-right { background: #fff !important; }
.dtfc-fixed-left table, .dtfc-fixed-right table { background: #fff !important; }
.dtfc-top-blocker { background: #fff !important; z-index: 30; }

/* ── Page header ── */
.leads-page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 20px;
}
.leads-page-title {
  font-size: 1.35rem;
  font-weight: 700;
  color: #1e293b;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 10px;
}
.leads-page-title .badge {
  font-size: .65rem;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 50px;
  vertical-align: middle;
}

/* ── Row action menu ── */
.lead-menu-btn {
  width: 30px; height: 30px;
  display: inline-flex; align-items: center; justify-content: center;
  border-radius: 8px; border: 1px solid transparent;
  background: rgba(99, 102, 241, .08); color: #6366f1;
  font-size: .88rem; cursor: pointer;
  transition: all .15s; padding: 0; line-height: 1;
}
.lead-menu-btn:hover {
  background: rgba(99, 102, 241, .16);
  transform: translateY(-1px);
  box-shadow: 0 2px 6px rgba(99, 102, 241, .15);
}
.lead-menu-btn:active { transform: scale(.92); box-shadow: none; }

/* ── Table improvements ── */
#leadsTable thead th {
  font-size: .72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .3px;
  color: #64748b;
  background: #f8fafc;
  border-bottom: 2px solid #e2e8f0;
  padding: 10px 12px;
  white-space: nowrap;
}
#leadsTable tbody td {
  font-size: .8rem;
  padding: 8px 12px;
  vertical-align: middle;
  border-color: #f1f5f9;
}
#leadsTable tbody tr:hover { background: #f8fafc; }

/* ── DataTables layout cleanup ── */
.dt-layout-row { margin: 0; }
.dt-layout-cell { padding: 8px 0; }
div.dt-info { font-size: .78rem; color: #64748b; }
div.dt-length select { border-radius: 8px; font-size: .78rem; }
div.dt-search input { border-radius: 8px; font-size: .78rem; }
.dt-paging .dt-paging-button { border-radius: 6px !important; font-size: .78rem; }

/* ── Loading state ── */
.dt-processing {
  background: rgba(255,255,255,.9) !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 12px rgba(0,0,0,.06) !important;
  font-size: .82rem;
  color: #475569;
}

/* ── Empty state ── */
.dataTables_empty {
  padding: 48px 20px !important;
  font-size: .88rem;
  color: #94a3b8;
  text-align: center;
}

/* ── Card ── */
.leads-table-card {
  border: none;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
  overflow: hidden;
}
.leads-table-card .card-body { padding: 16px; }

/* ── Desktop context menu ── */
#leadContextMenu {
  position: fixed;
  display: none;
  z-index: 9999;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  box-shadow: 0 8px 24px rgba(0,0,0,.1);
  padding: 6px;
  min-width: 44px;
}
#leadContextMenu .lead-action-item {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px; height: 34px;
  border-radius: 8px;
  font-size: .92rem;
  color: #475569;
  text-decoration: none;
  transition: all .15s;
  margin: 2px;
}
#leadContextMenu .lead-action-item:hover {
  background: #f1f5f9;
  color: #6366f1;
  transform: scale(1.08);
}
#leadContextMenu .lead-action-item.text-danger:hover { color: #ef4444; }

/* ── Mobile action sheet ── */
#leadActionSheet {
  position: fixed; bottom: 0; left: 0; right: 0;
  z-index: 9999;
  transform: translateY(100%);
  transition: transform .25s ease;
}
#leadActionSheet.show { transform: translateY(0); }

.action-sheet-backdrop {
  position: fixed; top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,.4);
  z-index: -1;
}
.action-sheet-content {
  background: #fff;
  border-radius: 16px 16px 0 0;
  padding: 12px 16px 20px;
  max-height: 60vh;
  overflow-y: auto;
}
.action-sheet-handle {
  width: 36px; height: 4px;
  background: #cbd5e1;
  border-radius: 2px;
  margin: 0 auto 12px;
}
.action-sheet-actions .action-item {
  display: flex; align-items: center;
  padding: 12px 8px;
  font-size: .88rem;
  color: #334155;
  cursor: pointer;
  border-radius: 8px;
  transition: background .12s;
}
.action-sheet-actions .action-item:hover { background: #f8fafc; }
.action-sheet-actions .action-item.text-danger { color: #ef4444; }
.action-sheet-cancel {
  display: block; width: 100%;
  padding: 12px; margin-top: 8px;
  text-align: center;
  font-weight: 600; font-size: .88rem;
  color: #64748b; cursor: pointer;
  border-radius: 10px; background: #f1f5f9;
  border: none;
}

/* ── Responsive ── */
@media (max-width: 768px) {
  .leads-page-header { flex-direction: column; align-items: flex-start; }
  #leadsTable thead th { font-size: .68rem; padding: 8px; }
  #leadsTable tbody td { font-size: .75rem; padding: 6px 8px; }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-select-bs5/select.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-fixedheader-bs5/fixedheader.bootstrap5.css'); ?>">
<link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/5.0.2/css/fixedColumns.bootstrap5.min.css"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@2.6.2/dist/css/query-builder.bootstrap.min.css">

<div class="container-xxl flex-grow-1 container-p-y">

	<!-- Page Header -->
	<div class="leads-page-header">
		<h1 class="leads-page-title">
			<i class="ri ri-contacts-book-2-line text-primary" style="font-size:1.5rem;"></i>
			<span id="leadsPageTitleText">Sales Leads</span>
			<span class="badge bg-primary" id="leadsTotalBadge" style="display:none;"></span>
		</h1>
	</div>

	<!-- Toolbar -->
	<?php echo view('Modules\Leads\Views\partial\save_view_option', $this->data); ?>

	<!-- Table Card -->
	<div class="card leads-table-card">
		<div class="card-body">
			<div class="text-nowrap">
				<table id="leadsTable" class="datatables-basic table table-bordered w-100">
					<thead><tr></tr></thead>
				</table>
			</div>
		</div>
	</div>
</div>

<!-- Desktop Context Menu -->
<div id="leadContextMenu"></div>

<!-- Mobile Action Sheet -->
<div id="leadActionSheet">
	<div class="action-sheet-backdrop"></div>
	<div class="action-sheet-content">
		<div class="action-sheet-handle"></div>
		<div class="action-sheet-actions"></div>
		<button type="button" class="action-sheet-cancel">Cancel</button>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js");?>"></script>
<script src="<?php echo base_url("public/assets/js/tables-datatables-extensions.js");?>"></script>
<script src="https://cdn.datatables.net/fixedcolumns/5.0.2/js/fixedColumns.bootstrap5.min.js"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@2.6.2/dist/js/query-builder.standalone.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/interactjs/dist/interact.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<script>
let leadsDT 			= null;
const urlViews         	= "<?= site_url('leads-saved-view/views_list');?>";
const urlViewShow      	= "<?= site_url('leads/api/show');?>";
const urlViewDelete    	= "<?= site_url('leads-saved-view/delete_saved_view');?>";
const urlViewSave      	= "<?= site_url('leads/api/views/save');?>";
const urlColumns       	= "<?= site_url('leads-saved-view/columns');?>";
const urlData          	= "<?= site_url('leads-saved-view/datatable');?>";
let VIEWS_INDEX        	= {};
let loadViewsXHR       	= null;
window.ADV_FILTER_JSON 	= window.ADV_FILTER_JSON ?? null;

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

function closeLeadMenus(){
	$('#leadContextMenu').hide();
	$('#leadActionSheet').removeClass('show');
	$('body').removeClass('overflow-hidden');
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
	const defaultTitle = 'Sales Leads';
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

function loadColumnsAndInit(viewId) {

	const myToken = ++initDTToken;
	closeLeadMenus();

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

	const qs = viewId ? ('?view_id=' + encodeURIComponent(viewId)) : '';

	$.getJSON(urlColumns + qs, function(res){

		if (myToken !== initDTToken) return;

		let ths = '';
		ths += '<th data-sort-pick="0">S.No</th>';
		ths += '<th data-sort-pick="0">Action</th>';
		(res.columns || []).forEach(function(c){
		const pick = (c.orderable === false) ? 0 : 1;
		ths += '<th data-sort-pick="'+pick+'">'+c.title+'</th>';
		});
		$('#leadsTable thead tr').html(ths);

		const columnsConfig = [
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
					+ '<button type="button" class="btn btn-sm btn-icon btn-outline-secondary lead-menu-btn"'
					+ ' data-lead_id="'+row._id+'" data-actions="'+payload+'">'
					+ '   <i class="icon-base ri ri-more-2-fill"></i>'
					+ '</button>';
				}
			}
		];

		(res.columns || []).forEach(function(c){
			columnsConfig.push({
				data: c.data,
				name: c.data,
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
			fixedLeft: 3,
			tabletFixedLeft: 3,
			mobileFixedLeft: 0,
			pageLength: res.page_length || 25,
			ajax: {
				url: urlData,
				type: 'POST',
				data: function(d){
				if (viewId) d.view_id = viewId;
				if (window.ADV_FILTER_JSON) d.adv_rules = window.ADV_FILTER_JSON;
				}
			},
			columns: columnsConfig,
			order: [[2, 'desc']],
			autoWidth: false
		});
		window.leadsDT = leadsDT;

		const ns = '.leadsDT';
		$('#leadsTable').off(ns);
		$('#leadsTable').on('draw.dt' + ns, function () {
			closeLeadMenus();
			requestAnimationFrame(function () {
				dtRelayout(leadsDT);
				try { highlightSortedColumn(leadsDT); } catch(e) {}

				try {
					var info = leadsDT.page.info();
					var activeCount = info ? (info.recordsDisplay ?? info.recordsTotal ?? 0) : 0;
					if (activeCount > 0) {
						$('#leadsTotalBadge').text(activeCount.toLocaleString()).show();
					} else {
						$('#leadsTotalBadge').hide();
					}
				} catch(e) {}
			});
		});

		$('#leadsTable').on('order.dt' + ns, function () {
			requestAnimationFrame(function (){
				dtRelayout(leadsDT);
				try { highlightSortedColumn(leadsDT); } catch(e) {}
			});
		});

		setTimeout(function(){
			dtRelayout(leadsDT);
			try { highlightSortedColumn(leadsDT); } catch(e) {}
		}, 80);

		setupUserSortDropdown(leadsDT, 'leadsTable', '#dtSortUI');
		initHeaderTooltips('#leadsTable');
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

function resetAllFiltersAndReload(){

	window.ADV_FILTER_JSON = '';
	const $sv = $('#savedViewSelect');
	if ($sv.length) {
		$sv.val('');
		$sv.trigger('change');
	}

	if (window.leadsDT) {
		try {
			window.leadsDT.search('');
			if (window.leadsDT.columns) window.leadsDT.columns().search('');
		} catch(e) {}
	}

	clearAdvanceSearchUI();

	setTimeout(function(){
		if (window.leadsDT) {
			window.leadsDT.ajax.reload(null, true);
		} else if (typeof leadsDT !== 'undefined' && leadsDT) {
			leadsDT.ajax.reload(null, true);
		}
	}, 50);
}

/* =========================
   Menu UI
========================= */
function openDesktopContextMenu(btn, leadId, actions) {
	const $menu = $('#leadContextMenu');
	let html = '';

	(actions || []).forEach(function (a) {
	const key   = a.key || '';
	const label = a.label || 'Action';
	const icon  = a.icon || 'ri-settings-3-line';
	const dangerClass = a.danger ? 'text-danger' : '';

	html += ''
	  + '<a href="javascript:void(0)"'
	  + ' class="lead-action-item '+dangerClass+'"'
	  + ' data-action="'+key+'"'
	  + ' data-lead_id="'+leadId+'"'
	  + ' title="'+label+'"'
	  + ' data-bs-toggle="tooltip" data-bs-placement="top"'
	  + ' data-bs-title="'+label+'">'
	  + '   <i class="'+icon+'"></i>'
	  + '</a>';
	});

	$menu.html(html);

	try { initHeaderTooltips('#leadContextMenu'); } catch(e) {}

	const rect = btn.getBoundingClientRect();
	const menuW = Math.max(160, Math.min(260, actions.length * 44 + 12));

	let left = rect.right - menuW;
	if (left < 8) left = 8;
	if (left + menuW > window.innerWidth - 8) left = window.innerWidth - menuW - 8;

	let top = rect.top;
	if (top < 8) top = 8;
	if (top + 60 > window.innerHeight - 8) top = window.innerHeight - 60 - 8;

	$menu.css({ top: top + 'px', left: left + 'px', display: 'block' });
}

function openMobileActionSheet(leadId, actions) {

	const $sheet = $('#leadActionSheet');
	const $list  = $sheet.find('.action-sheet-actions');

	let html = '';
	(actions || []).forEach(function (a) {
	const key   = a.key || '';
	const label = a.label || 'Action';
	const icon  = a.icon || 'ri-settings-3-line';
	const dangerClass = a.danger ? 'text-danger' : '';

	html += ''
	  + '<div class="action-item '+dangerClass+'"'
	  + ' data-action="'+key+'"'
	  + ' data-lead_id="'+leadId+'">'
	  + '   <i class="'+icon+' me-2"></i>' + label
	  + '</div>';
	});

	$list.html(html);
	$sheet.addClass('show');
	$('body').addClass('overflow-hidden');
}

$(function(){

	const urlViewId = parseInt(getQueryParam('view_id') || '0', 10) || 0;
	loadViews(urlViewId || null, { initDT: true });

	$(document).off('change.savedViewSelect').on('change.savedViewSelect', '#savedViewSelect', function(){

		const viewId = parseInt($(this).val() || '0', 10) || 0;

		if (viewId) setQueryParam('view_id', viewId);
		else setQueryParam('view_id', null);

		toggleViewMenu();
		updatePageTitle();
		loadColumnsAndInit(viewId || null);
	});

	$('#btnNewView').off('click').on('click', function(){
		AppOffcanvas.open({
			title: 'New / Advanced View',
			url: "<?= site_url('leads-saved-view/form') ?>",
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

		AppOffcanvas.open({
			title: 'Edit View',
			url: "<?= site_url('leads-saved-view/form') ?>?view_id=" + encodeURIComponent(id),
			method: 'GET',
			size: '45%',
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
		toggleViewMenu();
		loadColumnsAndInit(null);
	});

	$(window).off('resize.leadsDT').on('resize.leadsDT', function () {
		dtRelayout(leadsDT);
		try { highlightSortedColumn(leadsDT); } catch (e) {}
	});

	/* ===== Desktop: hover open/close ===== */
	let leadMenuTimer = null;
	function scheduleCloseMenu(){
		clearTimeout(leadMenuTimer);
		leadMenuTimer = setTimeout(function(){
			$('#leadContextMenu').hide();
		}, 160);
	}
	function cancelCloseMenu(){ clearTimeout(leadMenuTimer); }

	$(document)
		.off('mouseenter.leadMenu')
		.on('mouseenter.leadMenu', '.lead-menu-btn', function(){
			if (isMobileDevice()) return;

			cancelCloseMenu();
			const leadId = $(this).data('lead_id');
			const raw    = $(this).data('actions');

			let actions = [];
			try { actions = JSON.parse(decodeURIComponent(raw || '[]')); } catch(e) {}
			if (!actions.length) return;

		openDesktopContextMenu(this, leadId, actions);
    });

	$(document)
		.off('mouseleave.leadMenu')
		.on('mouseleave.leadMenu', '.lead-menu-btn', function(){
			if (isMobileDevice()) return;
			scheduleCloseMenu();
	});

	$('#leadContextMenu')
		.off('mouseenter.leadMenu mouseleave.leadMenu')
		.on('mouseenter.leadMenu', function(){ cancelCloseMenu(); })
		.on('mouseleave.leadMenu', function(){ scheduleCloseMenu(); });

	$(document)
		.off('mousedown.leadMenuOutside')
		.on('mousedown.leadMenuOutside', function(e){
			const $t = $(e.target);
			if ($t.closest('#leadContextMenu').length) return;
			if ($t.closest('.lead-menu-btn').length) return;
			$('#leadContextMenu').hide();
	});

	/* ===== Mobile: click opens bottom sheet ===== */
	$(document)
		.off('click.leadMenuMobile')
		.on('click.leadMenuMobile', '.lead-menu-btn', function(e){

			if (!isMobileDevice()) return;

			e.preventDefault();
			e.stopPropagation();

			closeLeadMenus();

			const leadId = $(this).data('lead_id');
			const raw    = $(this).data('actions');

			let actions = [];
			try { actions = JSON.parse(decodeURIComponent(raw || '[]')); } catch(e) {}
			if (!actions.length) return;

			openMobileActionSheet(leadId, actions);
	});

	$(document)
		.off('click.leadMenuSheetClose')
		.on('click.leadMenuSheetClose', '.action-sheet-backdrop, .action-sheet-cancel', function(){
			closeLeadMenus();
	});

	/* ===== Action click (desktop + mobile) ===== */
	$(document)
		.off('click.leadMenuAction')
		.on('click.leadMenuAction', '.lead-action-item, .action-item', function(){
			const action = $(this).data('action');
			const leadId = $(this).data('lead_id');
			closeLeadMenus();
			handleLeadAction(action, leadId);
	});

	function handleLeadAction(action, leadId){

		switch(action){

			case 'edit':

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

			case 'view':

				AppOffcanvas.open({
					title   : "Lead detail",
					url     : "<?= base_url();?>"+"/leads/"+leadId+"/timeline",
					method  : "GET",
					postData: {

					},
					size    : "75%",
				});

				break;

			case 'delete':
				if (!confirm('Are you sure?')) return;
				break;
		}
	}


	/* ===== Your offcanvas open ===== */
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

	$('#advance_search').on('click', function(){

	  AppOffcanvas.open({
		title: 'Advance search',
		url: "<?= site_url('leads/advance_search_form') ?>",
		method: 'GET',
		size: '65%',
		submitText: 'Apply',

		onLoaded: function(){
		},

		onSubmit: function(){
		  const $qb = $('#offcanvas_body #qb');
		  if (!$qb.length || !$qb.data('queryBuilder')) {
			$.alert({ title:'Info', content:'QueryBuilder not ready.', type:'orange' });
			return false;
		  }

		  const rules = $qb.queryBuilder('getRules');

		  if (!rules || !rules.rules || !rules.rules.length) {
			$.alert({ title:'Info', content:'Please add at least one rule.', type:'orange' });
			return false;
		  }

		  window.ADV_FILTER_JSON = JSON.stringify(rules);

		  if (leadsDT) leadsDT.ajax.reload(null, true);

		  if (window.AppOffcanvas && typeof AppOffcanvas.markClean === 'function') AppOffcanvas.markClean();
		  if (window.AppOffcanvas && typeof AppOffcanvas.closeSilently === 'function') AppOffcanvas.closeSilently();
		  else AppOffcanvas.close();
		  return false;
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

	$(document).on('click', '.js-followups', function ( e ) {

		e.preventDefault();

		const leadId = $(this).data('lead-id');
		const status = $(this).data('status');

		AppOffcanvas.open({
			title   : "Followup detail",
			url     : "<?= base_url('followup');?>",
			method  : "POST",
			postData: {
				lead_id		: leadId,
				feedback	: status,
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

});
</script>


<?php echo $this->endSection();?>
