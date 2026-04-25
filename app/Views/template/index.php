<!doctype html>
<html 
	lang="en" class="layout-navbar-fixed layout-compact layout-menu-fixed layout-menu-collapsed" 
		dir="ltr" 
		data-skin="default" 
		data-assets-path="<?php echo base_url("public/assets/");?>" 
		data-template="vertical-menu-template" 
		data-bs-theme="light"
		data-semidark-menu="true"
	>
	<head>
		<meta charset="utf-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
		<meta name="robots" content="noindex" />
		<title><?php echo esc($appConfig->company_name);?> - LMS</title>
		<meta name="description" content="" />
		<!-- Favicon -->
		<link rel="icon" type="image/x-icon" href="<?php echo base_url("public/assets/img/favicon/favicon-24x24.png");?>" />

		<!-- Fonts -->
		<link rel="preconnect" href="https://fonts.googleapis.com" />
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
		<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&ampdisplay=swap" rel="stylesheet" />
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/fonts/font-awesome-4.7.0/css/font-awesome.min.css");?>">
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/fonts/iconify-icons.css");?>" />

		<!-- Core CSS -->
		<!-- build:css assets/vendor/css/theme.css -->
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/node-waves/node-waves.css");?>" />
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/pickr/pickr-themes.css");?>" />
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/css/core.css");?>" />
		<link rel="stylesheet" href="<?php echo base_url("public/assets/css/demo.css?v=1");?>" />

		<!-- Vendors CSS -->
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css");?>" />

		<!-- endbuild -->
		<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/apex-charts/apex-charts.css");?>" />

		<!-- Page CSS -->
		<!-- Helpers -->
		<script src="<?php echo base_url("public/assets/vendor/js/helpers.js");?>"></script>
		<!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->

		<!--? Template customizer: To hide customizer set displayCustomizer value false in config.js. -->
		<script src="<?php echo base_url("public/assets/vendor/js/template-customizer.js");?>"></script>

		<!--? Config: Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file. -->
		<script src="<?php echo base_url("public/assets/js/config.js");?>"></script>
		
		<link rel="stylesheet" href="<?= base_url('public/assets/css/solar-loader.css'); ?>">
		<link rel="stylesheet" href="<?= base_url('public/assets/jquery-confirm/jquery-confirm.css'); ?>">
		<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/flatpickr/flatpickr.css');?>"/>
		<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/jquery-timepicker/jquery-timepicker.css');?>"/>
		<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

		<meta name="csrf-token-name" content="<?= csrf_token() ?>">
		<meta name="csrf-token-value" content="<?= csrf_hash() ?>">
		
	</head>

	<body>
		
		
		<!-- Solar Page Loader -->
		<div id="ssLoader" class="ss-overlay ss-active" data-auto>
			<div class="ss-spinner">
				<div class="ss-orbit-outer"></div>
				<div class="ss-orbit-inner"></div>
				<svg class="ss-arc-svg" viewBox="0 0 128 128" fill="none">
					<circle cx="64" cy="64" r="58"/>
				</svg>
				<div class="ss-rays-ring">
					<span style="transform:translateX(-50%) rotate(0deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(45deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(90deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(135deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(180deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(225deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(270deg) translateY(-33px)"></span>
					<span style="transform:translateX(-50%) rotate(315deg) translateY(-33px)"></span>
				</div>
				<div class="ss-sun-core">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none">
						<circle cx="12" cy="12" r="6" fill="rgba(10,22,40,0.6)"/>
					</svg>
				</div>
			</div>
			<div class="ss-brand">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none">
					<circle cx="12" cy="12" r="4" fill="#FFB800"/>
					<path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M17.66 6.34l-1.41 1.41M6.34 17.66l-1.41 1.41"
						  stroke="#FFB800" stroke-width="2.2" stroke-linecap="round"/>
				</svg>
				<?= esc($appConfig->company_name ?? 'Start Solar') ?>
			</div>
			<div class="ss-bar-wrap"><div class="ss-bar"></div></div>
			<p class="ss-status">Loading...</p>
		</div>
	
	
		<!-- Layout wrapper -->
		<div class="layout-wrapper layout-content-navbar">
			<div class="layout-container">
				<?php if (!empty($invActivePage)): ?>
					<?php echo $this->include('\Modules\Inventory\Views\layout\sidebar'); ?>
				<?php else: ?>
					<?php echo $this->include('template/menu/left_menu'); ?>
				<?php endif; ?>
				<!-- Layout container -->
				<div class="layout-page">
					<?php echo $this->include('template/top_nav_bar');?>
					<!-- Content wrapper -->
					<script src="<?php echo base_url("public/assets/vendor/libs/jquery/jquery.js");?>"></script>
					
					<script>
						var csrfName = $('meta[name="csrf-token-name"]').attr('content');
						var csrfHash = $('meta[name="csrf-token-value"]').attr('content');
						var base_url = "<?php echo base_url();?>";
					</script>
					<div class="content-wrapper">
						<!-- Content -->
						<?php echo $this->renderSection('content');?>
						<!-- / Content -->
						<?php echo $this->include('template/footer');?>

						<div class="content-backdrop fade"></div>
					</div>
					<!-- Content wrapper -->
				</div>
				<!-- / Layout page -->
			</div>
			<!-- Overlay -->
			<div class="layout-overlay layout-menu-toggle"></div>
			<!-- Drag Target Area To SlideIn Menu On Small Screens -->
			<div class="drag-target"></div>
		</div>
		<!-- / Layout wrapper -->

		<!-- Global Offcanvas (used by AppOffcanvas.js) -->
		<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasScroll" style="width:75%">
			<div class="offcanvas-header" style="background-color: lightgray;">
				<h5 id="offcanvasScrollLabel" class="offcanvas-title">TITLE WILL COME HERE</h5>
				<button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
			</div>
			<div class="offcanvas-body my-auto mx-0 flex-grow-0">
				<div id="offcanvas_body"></div>
				<div class="card-body" style="text-align: center;">
					<button type="submit" class="btn btn-primary me-3 waves-effect waves-light" id="offcanvas_submit">Submit</button>
					<button type="reset" class="btn btn-outline-secondary waves-effect" data-bs-dismiss="offcanvas">Cancel</button>
				</div>
			</div>
		</div>

		<!-- Global Search Modal (Ctrl+K) -->
		<div class="modal fade" id="globalSearchModal" tabindex="-1">
			<div class="modal-dialog modal-lg modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header py-2 border-bottom">
						<div class="d-flex align-items-center gap-2 w-100">
							<i class="fa-solid fa-magnifying-glass text-muted"></i>
							<input type="text" class="form-control form-control-sm border-0 shadow-none" id="gsKeyword"
								   placeholder="Search leads..." autocomplete="off" autofocus>
							<kbd style="font-size:.65rem;padding:2px 6px;border-radius:4px;background:#f2f4f7;color:#667085;border:1px solid #e4e7ec;">ESC</kbd>
						</div>
					</div>
					<div class="px-3 py-2 border-bottom bg-light">
						<div class="d-flex align-items-center gap-3 flex-wrap">
							<div class="d-flex align-items-center gap-2">
								<label class="form-check form-check-inline mb-0">
									<input type="radio" class="form-check-input" name="gsScope" value="global" checked>
									<span class="form-check-label small">Globally</span>
								</label>
								<label class="form-check form-check-inline mb-0">
									<input type="radio" class="form-check-input" name="gsScope" value="solar">
									<span class="form-check-label small">Solar Only</span>
								</label>
							</div>
							<select id="gsField" class="form-select form-select-sm" style="width:auto;min-width:140px;">
								<option value="lmsid">LMSID</option>
								<option value="name" selected>Name</option>
								<option value="phone">Phone / Mobile</option>
								<option value="email">Email</option>
								<option value="address">Address</option>
								<option value="salesrep">Sales Rep</option>
								<option value="feedback">Feedback</option>
								<option value="reason">Reason</option>
							</select>
						</div>
					</div>
					<div class="modal-body p-0" style="min-height:200px;max-height:400px;overflow-y:auto;">
						<div id="gsEmpty" class="text-center text-muted py-5">
							<i class="fa-solid fa-magnifying-glass fa-2x mb-2 d-block opacity-30"></i>
							<div>Type to search leads</div>
						</div>
						<div id="gsLoading" class="text-center text-muted py-4" style="display:none;">
							<i class="fa-solid fa-spinner fa-spin me-1"></i> Searching...
						</div>
						<table class="table table-sm table-hover align-middle mb-0" id="gsResultsTable" style="display:none;">
							<thead class="table-light" style="position:sticky;top:0;z-index:1;">
								<tr>
									<th style="width:70px;">ID</th>
									<th>Customer</th>
									<th>Phone</th>
									<th>Status</th>
									<th>Sales Rep</th>
								</tr>
							</thead>
							<tbody id="gsResults"></tbody>
						</table>
						<div id="gsNoResults" class="text-center text-muted py-4" style="display:none;">
							<i class="fa-solid fa-circle-xmark me-1"></i> No leads found.
						</div>
					</div>
					<div class="modal-footer py-1 border-top">
						<small class="text-muted w-100 d-flex align-items-center gap-3">
							<span><kbd class="me-1">&uarr;&darr;</kbd> Navigate</span>
							<span><kbd class="me-1">Enter</kbd> Open</span>
							<span><kbd class="me-1">Esc</kbd> Close</span>
							<span class="ms-auto" id="gsCount"></span>
						</small>
					</div>
				</div>
			</div>
		</div>

		<style>
		#globalSearchModal .modal-content { border-radius: 12px; overflow: hidden; }
		#globalSearchModal .modal-header { background: #fff; }
		#globalSearchModal #gsKeyword { font-size: .95rem; }
		#globalSearchModal #gsResultsTable tbody tr { cursor: pointer; transition: background .1s; }
		#globalSearchModal #gsResultsTable tbody tr:hover,
		#globalSearchModal #gsResultsTable tbody tr.gs-active { background: #e8f0fe !important; }
		#globalSearchModal #gsResultsTable tbody tr td { padding: .45rem .65rem; font-size: .82rem; }
		</style>

		<!-- Core JS -->
		<!-- build:js assets/vendor/js/theme.js -->

		
		<script src="<?php echo base_url("public/assets/vendor/libs/popper/popper.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/js/bootstrap.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/node-waves/node-waves.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/@algolia/autocomplete-js.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/pickr/pickr.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/hammer/hammer.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/i18n/i18n.js");?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/js/menu.js");?>"></script>
		
		<!-- endbuild -->
		
		<!-- Main JS -->
		<script src="<?php echo base_url("public/assets/js/main.js");?>"></script>
		<script src="<?php echo base_url("public/assets/js/solar-loader.js");?>"></script>
		<script src="<?php echo base_url('public/assets/vendor/libs/moment/moment.js');?>"></script>
		<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js");?>"></script>
		<script src="<?= base_url('public/assets/jquery-confirm/jquery-confirm.js'); ?>"></script>
		<script src="<?= base_url('public/assets/jquery-confirm/app-confirm.js'); ?>"></script>
		<script src="<?= base_url('public/assets/js/app-jquery.js?v=1'); ?>"></script>
		<script src="<?= base_url('public/assets/js/AppOffcanvas.js?v=2'); ?>"></script>
		<script src="<?= base_url('public/assets/js/forms-pickers.js');?>"></script>
		<script src="<?= base_url('public/assets/vendor/libs/jquery-timepicker/jquery-timepicker.js');?>"></script>
		<script src="https://cdn.jsdelivr.net/npm/interactjs/dist/interact.min.js"></script>
		<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
		<script>
			window.gPlacesReady = false;
			window.initGPlaces = function () { window.gPlacesReady = true; };
		
			function escHtml(str){
			  return String(str ?? '')
				.replaceAll('&', '&amp;')
				.replaceAll('<', '&lt;')
				.replaceAll('>', '&gt;')
				.replaceAll('"', '&quot;')
				.replaceAll("'", '&#039;');
			}

			function getUrlParam(name){
			  const u = new URL(window.location.href);
			  return u.searchParams.get(name);
			}

			function loadLeadPinnedViewsMenu(){
				
			  const currentViewId = getUrlParam('view_id'); // highlight active

			  $.getJSON("<?= site_url('leads-saved-view/menu-items') ?>", function(res){
				const items = res.items || [];
				const $wrap = $('#leadPinnedViewsWrap').empty();

				if (!items.length) {
				  // optional: hide header if none
				  // $('.menu-header:contains("Saved Views")').hide();
				  return;
				}
				
				let html = '<li class="menu-header small text-uppercase mt-2">'+
								'<span class="menu-header-text">Saved Views</span>'+
							'</li>';
				
				html+= '<ul class="menu-inner py-0">';
				items.forEach(function(it){
				  const active = (currentViewId && String(it.id) === String(currentViewId)) ? 'active' : '';
				  html += `
					<li class="menu-item ${active}">
					  <a href="${it.url}" class="menu-link">
						<i class="menu-icon ${escHtml(it.icon)}"></i>
						<div>${escHtml(it.label)}</div>
					  </a>
					</li>
				  `;
				});
				html += '</ul>';

				$wrap.html(html);
			  });
			}
		
			// call once on page load
			$(function(){
			  loadLeadPinnedViewsMenu();
			});
			
		</script>
		<script>
			(function(){
			  const urlList   = "<?= site_url('followup/notifications'); ?>";
			  const urlRead   = "<?= site_url('followup/notifications/read'); ?>";
			  const urlReadAll= "<?= site_url('followup/notifications/read-all'); ?>";

			  const $badge = document.getElementById('fuNotiBadge');
			  const $new   = document.getElementById('fuNotiNew');
			  const $list  = document.getElementById('fuNotiList');
			  const $btn   = document.getElementById('fuNotiBtn');
			  const $all   = document.getElementById('fuNotiMarkAll');

			  let cache = { rows: [], unread: 0 };

			  function setUnread(n){
				n = parseInt(n||0,10);
				cache.unread = n;

				if(n > 0){
				  $badge.style.display = 'inline-flex';
				  $badge.textContent = (n > 99 ? '99+' : String(n));
				  $new.style.display = 'inline-flex';
				  $new.textContent = `${n} New`;
				} else {
				  $badge.style.display = 'none';
				  $badge.textContent = '0';
				  $new.style.display = 'none';
				  $new.textContent = '0 New';
				}
			  }

			  function esc(s){
				return (s ?? '').toString().replace(/[&<>"']/g, m => ({
				  '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
				}[m]));
			  }

			  function timeAgo(dt){
				if(!dt) return '';
				const t = new Date(dt.replace(' ', 'T'));
				if(isNaN(t.getTime())) return dt;
				const diff = Math.floor((Date.now() - t.getTime())/1000);
				if(diff < 60) return diff+'s ago';
				const m = Math.floor(diff/60);
				if(m < 60) return m+'m ago';
				const h = Math.floor(m/60);
				if(h < 24) return h+'h ago';
				const d = Math.floor(h/24);
				return d+'d ago';
			  }

			  function iconByType(type){
				if(type === 'followup_due') return 'fa fa-clock text-warning';
				if(type === 'daily_summary') return 'fa fa-chart-bar text-info';
				return 'fa fa-bell text-primary';
			  }

			  function render(rows){
				if(!rows || !rows.length){
				  $list.innerHTML = `<div class="text-muted small px-3 py-2">No notifications</div>`;
				  return;
				}

				$list.innerHTML = rows.map(r=>{
				  const unread = parseInt(r.is_read||0,10) === 0;
				  const icon = iconByType(r.type);

				  // Optional: link based on ref
				  // follow_up -> open lead followup page? You can change this.
				  let href = "javascript:void(0)";
				  if(r.ref_type === 'follow_up' && r.ref_id){
					// You can change to followup view if you have
					href = "<?= site_url('followup/queue'); ?>";
				  }

				  return `
					<a href="${href}"
					   class="d-flex gap-2 px-3 py-2 text-decoration-none ${unread ? 'bg-label-secondary' : ''}"
					   data-noti-id="${r.id}"
					   style="border-bottom:1px solid rgba(0,0,0,.04)">
					  <div class="flex-shrink-0 mt-1">
						<i class="${icon}" style="font-size:1rem"></i>
					  </div>
					  <div class="flex-grow-1">
						<div class="d-flex justify-content-between align-items-start gap-2">
						  <div class="fw-semibold text-body">${esc(r.title || 'Notification')}</div>
						  <div class="text-muted small">${esc(timeAgo(r.created_on))}</div>
						</div>
						<div class="text-muted small">${esc(r.message || '')}</div>
					  </div>
					</a>
				  `;
				}).join('');
			  }

			  async function load(){
				$list.innerHTML = `<div class="text-muted small px-3 py-2">Loading...</div>`;
				try{
				  const res = await fetch(urlList).then(r=>r.json());
				  if(!res.ok){
					$list.innerHTML = `<div class="text-danger small px-3 py-2">Failed to load</div>`;
					return;
				  }
				  cache.rows = res.rows || [];
				  setUnread(res.unread || 0);
				  render(cache.rows);
				}catch(e){
				  $list.innerHTML = `<div class="text-danger small px-3 py-2">Failed to load</div>`;
				}
			  }

			  // Load on dropdown open
			  $btn.addEventListener('click', function(){
				load();
			  });

			  // Click item => mark read
			  $list.addEventListener('click', async function(e){
				const a = e.target.closest('[data-noti-id]');
				if(!a) return;
				const id = a.getAttribute('data-noti-id');

				const fd = new FormData();
				fd.append('id', id);
				fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

				const res = await fetch(urlRead, {method:'POST', body:fd}).then(r=>r.json());
				if(res && res.ok){
				  setUnread(res.unread || 0);

				  // update UI quickly
				  const row = cache.rows.find(x => String(x.id) === String(id));
				  if(row) row.is_read = 1;
				  render(cache.rows);
				}
			  });

			  // Mark all read
			  $all.addEventListener('click', async function(){
				const fd = new FormData();
				fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

				const res = await fetch(urlReadAll, {method:'POST', body:fd}).then(r=>r.json());
				if(res && res.ok){
				  setUnread(res.unread || 0);
				  cache.rows = (cache.rows || []).map(r => ({...r, is_read:1}));
				  render(cache.rows);
				}
			  });

			  // Optional: refresh badge every 60s (lightweight)
			  setInterval(async ()=>{
				try{
				  const res = await fetch(urlList).then(r=>r.json());
				  if(res && res.ok) setUnread(res.unread || 0);
				}catch(e){}
			  }, 60000);

			})();
			</script>

		<!-- Reminder polling + browser notifications + dropdown panel -->
		<script>
		(function(){
			var dueUrl    = "<?= site_url('reminders/due') ?>";
			var todayUrl  = "<?= site_url('reminders/today') ?>";
			var countUrl  = "<?= site_url('reminders/count') ?>";
			var actionUrl = "<?= site_url('reminders/action') ?>";
			var $badge    = document.getElementById('reminderBadge');
			var $list     = document.getElementById('reminderDropList');

			if('Notification' in window && Notification.permission === 'default') Notification.requestPermission();

			function esc(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}

			function updateBadge(){
				fetch(countUrl).then(function(r){return r.json();}).then(function(d){
					var c=d.count||0;
					if(c>0){$badge.textContent=c;$badge.style.display='inline-flex';}
					else{$badge.style.display='none';}
				}).catch(function(){});
			}

			function loadDropdown(){
				fetch(todayUrl).then(function(r){return r.json();}).then(function(d){
					var rems=d.reminders||[];
					if(!rems.length){$list.innerHTML='<div class="text-center text-muted py-3" style="font-size:.78rem"><i class="fas fa-check-circle" style="display:block;font-size:1.2rem;opacity:.15;margin-bottom:4px"></i>No reminders today</div>';return;}
					var html='';
					var pColors={urgent:'#dc2626',important:'#f59e0b',normal:'#3b82f6',low:'#94a3b8'};
					rems.forEach(function(r){
						var isActive=(r.status==='active'||r.status==='snoozed');
						var isDone=(r.status==='completed'||r.status==='dismissed');
						var time=r.reminder_time?r.reminder_time.substring(0,5):'';
						var pColor=pColors[r.priority]||'#3b82f6';
						html+='<div class="rm-drop-item" style="padding:8px 10px;border-bottom:1px solid var(--bs-gray-100,#f1f5f9);'+(isDone?'opacity:.5;':'')+'">';
						html+='<div style="display:flex;align-items:start;gap:8px">';
						html+='<div style="width:4px;min-height:32px;border-radius:2px;background:'+pColor+';flex-shrink:0;margin-top:2px"></div>';
						html+='<div style="flex:1;min-width:0">';
						html+='<div style="font-size:.8rem;font-weight:600;color:var(--bs-heading-color);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'+esc(r.title)+'</div>';
						html+='<div style="font-size:.68rem;color:var(--bs-secondary-color)"><i class="far fa-clock me-1"></i>'+esc(time);
						if(r.lead_name) html+=' &nbsp;<i class="fas fa-user me-1"></i>'+esc(r.lead_name);
						html+='</div>';
						if(isActive){
							html+='<div style="margin-top:4px;display:flex;gap:3px">';
							html+='<button type="button" class="btn btn-sm" style="font-size:.6rem;padding:1px 6px;border-radius:4px;background:#10b981;color:#fff;border:none" onclick="rmDropAction('+r.id+',\'complete\',this)"><i class="fas fa-check"></i> Done</button>';
							html+='<button type="button" class="btn btn-sm" style="font-size:.6rem;padding:1px 6px;border-radius:4px;background:#f59e0b;color:#fff;border:none" onclick="rmDropAction('+r.id+',\'snooze\',this,5)"><i class="fas fa-clock"></i> 5m</button>';
							html+='<button type="button" class="btn btn-sm" style="font-size:.6rem;padding:1px 6px;border-radius:4px;background:#3b82f6;color:#fff;border:none" onclick="rmDropAction('+r.id+',\'snooze\',this,15)"><i class="fas fa-clock"></i> 15m</button>';
							html+='<button type="button" class="btn btn-sm" style="font-size:.6rem;padding:1px 6px;border-radius:4px;background:#64748b;color:#fff;border:none" onclick="rmDropAction('+r.id+',\'dismiss\',this)"><i class="fas fa-times"></i></button>';
							html+='</div>';
						} else {
							html+='<div style="font-size:.62rem;color:var(--bs-secondary-color);margin-top:2px"><i class="fas fa-check-circle me-1" style="color:#10b981"></i>'+esc(r.status)+'</div>';
						}
						html+='</div></div></div>';
					});
					$list.innerHTML=html;
				}).catch(function(){$list.innerHTML='<div class="text-muted text-center py-2" style="font-size:.78rem">Failed to load</div>';});
			}

			// Global action handler for dropdown buttons
			function doRmAction(id,action,mins){
				fetch(actionUrl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},
					body:'id='+id+'&action='+action+'&minutes='+(mins||5)})
				.then(function(r){return r.json();})
				.then(function(r){
					if(r.error==='No'){loadDropdown();updateBadge();if(typeof show_success_alert==='function')show_success_alert('Done',action+' successful');}
				});
			}
			window.rmDropAction=function(id,action,btn,mins){
				if(action==='complete'){
					$.confirm({title:'Complete Reminder?',content:'Mark this reminder as done?',
						buttons:{yes:{text:'<i class="fas fa-check me-1"></i>Yes, Done',btnClass:'btn-success',action:function(){doRmAction(id,action,mins);}},cancel:{text:'Cancel'}}});
				} else if(action==='dismiss'){
					$.confirm({title:'Dismiss Reminder?',content:'This reminder will be dismissed and won\'t alert again.',
						buttons:{yes:{text:'<i class="fas fa-times me-1"></i>Dismiss',btnClass:'btn-secondary',action:function(){doRmAction(id,action,mins);}},cancel:{text:'Cancel'}}});
				} else {
					doRmAction(id,action,mins);
				}
			};

			function checkDue(){
				fetch(dueUrl).then(function(r){return r.json();}).then(function(d){
					if(!d.reminders||!d.reminders.length)return;
					d.reminders.forEach(function(rem){
						if('Notification' in window && Notification.permission==='granted'){
							var n=new Notification('⏰ '+rem.title,{body:rem.remarks||'Reminder is due now',icon:'<?= base_url("public/assets/img/favicon/favicon-24x24.png") ?>',tag:'reminder-'+rem.id,requireInteraction:true});
							n.onclick=function(){window.focus();};
						}
						if(typeof show_success_alert==='function') show_success_alert('⏰ Reminder',rem.title+(rem.lead_name?' — '+rem.lead_name:''));
						fetch(actionUrl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'id='+rem.id+'&action=mark_notified'});
					});
					loadDropdown();updateBadge();
				}).catch(function(){});
			}

			// Load dropdown when opened
			document.getElementById('reminderNavBtn').addEventListener('click',function(){loadDropdown();});

			// ── Live clock ──
			var clockEl = document.getElementById('rmLiveClock');
			var clockTimer;
			function updateClock(){
				var now=new Date();
				var h=now.getHours(),m=now.getMinutes(),s=now.getSeconds(),ap=h>=12?'PM':'AM';
				h=h%12||12;
				clockEl.textContent=(h<10?'0':'')+h+':'+(m<10?'0':'')+m+':'+(s<10?'0':'')+s+' '+ap;
			}

			// ── Quick Add from dropdown ──
			var $qForm = document.getElementById('rmQuickAddForm');
			document.getElementById('rmQuickAddToggle').addEventListener('click',function(e){
				e.stopPropagation();
				$qForm.style.display = $qForm.style.display === 'none' ? 'block' : 'none';
				if($qForm.style.display === 'block'){
					updateClock();clearInterval(clockTimer);clockTimer=setInterval(updateClock,1000);
					var $dateEl = document.getElementById('rmQDate');
					var $timeEl = document.getElementById('rmQTime');
					if(typeof flatpickr !== 'undefined' && !$dateEl._flatpickr){
						flatpickr($dateEl, {dateFormat:'Y-m-d', minDate:'today', defaultDate:'today', allowInput:true});
					}
					if(typeof jQuery !== 'undefined' && jQuery.fn.timepicker && !jQuery($timeEl).hasClass('ui-timepicker-input')){
						jQuery($timeEl).timepicker({timeFormat:'h:i A',interval:15,minTime:'06:00am',maxTime:'09:00pm',dynamic:false,dropdown:true,scrollbar:true,
							change:function(){jQuery($timeEl).trigger('change');}
						});
						// Stop timepicker clicks from closing the reminder dropdown
						jQuery($timeEl).on('showTimepicker',function(){
							jQuery('.ui-timepicker-wrapper').on('click',function(e){e.stopPropagation();});
						});
					}
				}
			});
			document.getElementById('rmQCancel').addEventListener('click',function(e){
				e.stopPropagation();$qForm.style.display='none';clearInterval(clockTimer);
			});
			document.getElementById('rmQSubmit').addEventListener('click',function(e){
				e.stopPropagation();
				var title=document.getElementById('rmQTitle').value.trim();
				var date=document.getElementById('rmQDate').value;
				var time=document.getElementById('rmQTime').value;
				var errEl=document.getElementById('rmQTitleErr');
				errEl.style.display='none';
				if(!title){errEl.textContent='Title is required';errEl.style.display='block';return;}
				if(!date){errEl.textContent='Date is required';errEl.style.display='block';return;}
				if(!time){errEl.textContent='Time is required';errEl.style.display='block';return;}
				var btn=this;btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>...';
				var body='title='+encodeURIComponent(title)+'&reminder_date='+encodeURIComponent(date)+'&reminder_time='+encodeURIComponent(time)+
					'&priority='+document.getElementById('rmQPriority').value+'&alert_before='+document.getElementById('rmQAlert').value+
					'&remarks='+encodeURIComponent(document.getElementById('rmQRemarks').value);
				fetch("<?= site_url('reminders/store') ?>",{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body})
				.then(function(r){return r.json();}).then(function(r){
					btn.disabled=false;btn.innerHTML='<i class="fas fa-bell me-1"></i>Set Reminder';
					if(r.error==='No'){
						document.getElementById('rmQTitle').value='';document.getElementById('rmQRemarks').value='';
						$qForm.style.display='none';clearInterval(clockTimer);loadDropdown();updateBadge();
						if(typeof show_success_alert==='function')show_success_alert('Created','Reminder set');
					} else {errEl.textContent=r.message||'Failed';errEl.style.display='block';}
				}).catch(function(){btn.disabled=false;btn.innerHTML='<i class="fas fa-bell me-1"></i>Set Reminder';errEl.textContent='Failed';errEl.style.display='block';});
			});
			$qForm.addEventListener('click',function(e){e.stopPropagation();});

			updateBadge();checkDue();
			setInterval(updateBadge,60000);
			setInterval(checkDue,60000);
		})();
		</script>

		<!-- Global Search (Ctrl+K) -->
		<script>
		(function($){
			var gsModal      = null;
			var gsTimer      = null;
			var gsActiveRow  = -1;

			function getModal(){
				if (!gsModal) gsModal = new bootstrap.Modal(document.getElementById('globalSearchModal'));
				return gsModal;
			}

			function openSearch(){
				getModal().show();
				setTimeout(function(){ $('#gsKeyword').focus().select(); }, 150);
			}

			// Triggers
			$(document).on('click', '#globalSearchTrigger', openSearch);

			$(document).on('keydown', function(e){
				if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
					e.preventDefault();
					openSearch();
				}
			});

			// Reset on close
			$('#globalSearchModal').on('hidden.bs.modal', function(){
				gsActiveRow = -1;
			});

			// Focus input on open
			$('#globalSearchModal').on('shown.bs.modal', function(){
				$('#gsKeyword').focus();
			});

			// Debounced search
			$('#gsKeyword').on('input', function(){
				clearTimeout(gsTimer);
				var kw = $(this).val().trim();
				if (kw.length < 2) {
					showEmpty();
					return;
				}
				gsTimer = setTimeout(function(){ doSearch(kw); }, 300);
			});

			// Re-search on field/scope change
			$('#gsField, input[name="gsScope"]').on('change', function(){
				var kw = $('#gsKeyword').val().trim();
				if (kw.length >= 2) doSearch(kw);
			});

			function doSearch(keyword){
				$('#gsEmpty, #gsNoResults, #gsResultsTable').hide();
				$('#gsLoading').show();
				$('#gsCount').text('');
				gsActiveRow = -1;

				$.post('<?= site_url("leads/global-search") ?>', {
					scope:   $('input[name="gsScope"]:checked').val(),
					field:   $('#gsField').val(),
					keyword: keyword
				}, function(res){
					$('#gsLoading').hide();

					if (!res.status || !res.rows || !res.rows.length) {
						$('#gsNoResults').show();
						$('#gsCount').text('0 results');
						return;
					}

					var $tbody = $('#gsResults').empty();

					res.rows.forEach(function(r){
						var phone = r.mobile_no || r.phone_no || '';
						var statusClass = r.feedback === 'Close' ? 'bg-label-danger' : 'bg-label-success';

						$tbody.append(
							'<tr data-id="' + r.id + '">' +
								'<td><strong>' + r.id + '</strong></td>' +
								'<td>' +
									'<div class="fw-medium">' + (r.customer_name || '-') + '</div>' +
									'<small class="text-muted">' + (r.email || '') + '</small>' +
								'</td>' +
								'<td>' + phone + '</td>' +
								'<td><span class="badge ' + statusClass + '">' + (r.feedback || '-') + '</span>' +
									(r.reason_text ? '<br><small class="text-muted">' + r.reason_text + '</small>' : '') +
								'</td>' +
								'<td><small>' + (r.salesrep_name || '-') + '</small></td>' +
							'</tr>'
						);
					});

					$('#gsResultsTable').show();
					$('#gsCount').text(res.count + ' result' + (res.count !== 1 ? 's' : ''));
				}, 'json').fail(function(){
					$('#gsLoading').hide();
					$('#gsNoResults').show();
				});
			}

			function showEmpty(){
				$('#gsLoading, #gsResultsTable, #gsNoResults').hide();
				$('#gsEmpty').show();
				$('#gsCount').text('');
			}

			// Click row → open salesform
			$(document).on('click', '#gsResults tr', function(){
				var id = $(this).data('id');
				if (id) window.open('<?= base_url("salesform") ?>/' + id, '_blank');
			});

			// Keyboard navigation inside modal
			$('#globalSearchModal').on('keydown', function(e){
				var $rows = $('#gsResults tr');
				if (!$rows.length) return;

				if (e.key === 'ArrowDown') {
					e.preventDefault();
					gsActiveRow = Math.min(gsActiveRow + 1, $rows.length - 1);
					highlightRow($rows);
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					gsActiveRow = Math.max(gsActiveRow - 1, 0);
					highlightRow($rows);
				} else if (e.key === 'Enter' && gsActiveRow >= 0) {
					e.preventDefault();
					$rows.eq(gsActiveRow).trigger('click');
				}
			});

			function highlightRow($rows){
				$rows.removeClass('gs-active');
				if (gsActiveRow >= 0 && gsActiveRow < $rows.length) {
					var $r = $rows.eq(gsActiveRow).addClass('gs-active');
					// Scroll into view
					var container = $r.closest('.modal-body')[0];
					var row = $r[0];
					if (container && row) {
						var ct = container.scrollTop, ch = container.clientHeight;
						var rt = row.offsetTop, rh = row.offsetHeight;
						if (rt < ct) container.scrollTop = rt;
						else if (rt + rh > ct + ch) container.scrollTop = rt + rh - ch;
					}
				}
			}

		})(jQuery);
		</script>

		<!-- Bookmarks -->
		<script>
		(function(){
			const baseUrl  = <?= json_encode(base_url()) ?>;
			const csrfName = <?= json_encode(csrf_token()) ?>;
			let csrfHash   = <?= json_encode(csrf_hash()) ?>;
			let bookmarksCache = null;

			function currentPath() {
				const full = window.location.href.split('#')[0];
				const base = baseUrl.replace(/\/$/, '');
				return full.replace(base, '').replace(/^\//, '') || 'dashboard';
			}

			function pageTitle() {
				const bc = document.querySelector('.breadcrumb-item.active');
				if (bc) return bc.textContent.trim();
				const t = document.title.split('-');
				return (t.length > 1 ? t.slice(1).join('-') : t[0]).trim();
			}

			function updateCsrf(data) {
				if (data.csrf_token_value) csrfHash = data.csrf_token_value;
			}

			// --- Form show/hide ---
			const addForm    = document.getElementById('bookmarkAddForm');
			const labelInput = document.getElementById('bookmarkLabelInput');
			const addToggle  = document.getElementById('bookmarkAddToggle');
			const toggleText = document.getElementById('bookmarkToggleText');

			function showAddForm() {
				labelInput.value = pageTitle();
				addForm.style.display = 'block';
				setTimeout(() => { labelInput.focus(); labelInput.select(); }, 50);
			}

			function hideAddForm() {
				addForm.style.display = 'none';
			}

			// Add/Remove toggle button
			addToggle?.addEventListener('click', () => {
				const path = currentPath();
				const existing = bookmarksCache?.find(b => b.url === path);

				if (existing) {
					// Remove bookmark
					removeBookmark(existing.id);
				} else {
					// Show form to add
					showAddForm();
				}
			});

			// Save button
			document.getElementById('bookmarkSaveBtn')?.addEventListener('click', () => {
				const title = labelInput.value.trim();
				if (!title) { labelInput.focus(); return; }

				const fd = new FormData();
				fd.append(csrfName, csrfHash);
				fd.append('url', currentPath());
				fd.append('title', title);

				fetch(baseUrl + 'bookmarks/toggle', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(r => r.json())
				.then(data => {
					updateCsrf(data);
					hideAddForm();
					if (data.error === 'No') {
						loadBookmarks();
					} else if (data.message) {
						alert(data.message);
					}
				})
				.catch(() => {});
			});

			// Cancel button
			document.getElementById('bookmarkCancelBtn')?.addEventListener('click', hideAddForm);

			// Enter key saves
			labelInput?.addEventListener('keydown', (e) => {
				if (e.key === 'Enter') {
					e.preventDefault();
					document.getElementById('bookmarkSaveBtn').click();
				}
				if (e.key === 'Escape') {
					hideAddForm();
				}
			});

			// --- Load bookmarks ---
			function loadBookmarks() {
				fetch(baseUrl + 'bookmarks/list', {
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(r => r.json())
				.then(data => {
					updateCsrf(data);
					bookmarksCache = data.bookmarks || [];
					renderBookmarks(bookmarksCache);
					updateBookmarkState();
				})
				.catch(() => {});
			}

			function renderBookmarks(bookmarks) {
				const list = document.getElementById('bookmarkList');
				const badge = document.getElementById('bookmarkBadge');

				if (!bookmarks.length) {
					list.innerHTML = `
						<div class="text-center text-muted py-4" style="font-size:.8rem">
							<i class="far fa-bookmark d-block mb-2" style="font-size:1.5rem;opacity:.3"></i>
							No bookmarks yet.<br>Click <strong>Add</strong> to bookmark this page.
						</div>`;
					badge.style.display = 'none';
					return;
				}

				badge.textContent = bookmarks.length;
				badge.style.display = 'inline-block';

				const total = bookmarks.length;
				let html = '<ul class="list-unstyled mb-0" id="bookmarkSortList">';
				bookmarks.forEach((bm, idx) => {
					const isActive = (currentPath() === bm.url) ? 'background:#f0f4ff;' : '';
					const upDisabled = idx === 0 ? 'opacity:.15;pointer-events:none;' : 'opacity:.35;';
					const downDisabled = idx === total - 1 ? 'opacity:.15;pointer-events:none;' : 'opacity:.35;';
					html += `
					<li class="d-flex align-items-center px-2 py-2 bookmark-item" style="border-bottom:1px solid var(--bs-gray-100);${isActive}transition:background .12s;" data-id="${bm.id}" data-url="${bm.url}">
						<div class="d-flex flex-column me-1" style="gap:0px">
							<button type="button" class="btn btn-sm p-0 bookmark-move-btn" data-dir="up" data-idx="${idx}" style="color:var(--bs-secondary);font-size:.55rem;border:none;background:none;line-height:1;${upDisabled}" title="Move up"><i class="fas fa-chevron-up"></i></button>
							<button type="button" class="btn btn-sm p-0 bookmark-move-btn" data-dir="down" data-idx="${idx}" style="color:var(--bs-secondary);font-size:.55rem;border:none;background:none;line-height:1;${downDisabled}" title="Move down"><i class="fas fa-chevron-down"></i></button>
						</div>
						<i class="${bm.icon || 'fas fa-star'} me-2" style="font-size:.75rem;color:var(--bs-primary);width:16px;text-align:center;flex-shrink:0"></i>
						<a href="${baseUrl + bm.url}" class="text-truncate flex-grow-1 text-decoration-none" style="font-size:.8rem;color:var(--bs-heading-color);font-weight:500">${escHtml(bm.title)}</a>
						<button type="button" class="btn btn-sm p-0 ms-1 bookmark-edit-btn" data-id="${bm.id}" data-title="${escHtml(bm.title)}" style="color:var(--bs-primary);font-size:.65rem;opacity:.3;border:none;background:none;line-height:1" title="Rename">
							<i class="fas fa-pen"></i>
						</button>
						<button type="button" class="btn btn-sm p-0 ms-1 bookmark-remove-btn" data-id="${bm.id}" style="color:#d92d20;font-size:.7rem;opacity:.3;border:none;background:none;line-height:1" title="Remove">
							<i class="fas fa-times"></i>
						</button>
					</li>`;
				});
				html += '</ul>';
				list.innerHTML = html;

				// Hover effects
				list.querySelectorAll('.bookmark-item').forEach(el => {
					el.addEventListener('mouseenter', () => { el.style.background = '#f9fafb'; });
					el.addEventListener('mouseleave', () => {
						el.style.background = currentPath() === el.dataset.url ? '#f0f4ff' : '';
					});
				});

				// Move up/down buttons
				list.querySelectorAll('.bookmark-move-btn').forEach(btn => {
					btn.addEventListener('click', (e) => {
						e.stopPropagation();
						const idx = parseInt(btn.dataset.idx);
						const dir = btn.dataset.dir;
						moveBookmark(idx, dir);
					});
				});

				// Remove buttons
				list.querySelectorAll('.bookmark-remove-btn').forEach(btn => {
					btn.addEventListener('click', (e) => {
						e.stopPropagation();
						removeBookmark(parseInt(btn.dataset.id));
					});
				});

				// Edit/rename buttons
				list.querySelectorAll('.bookmark-edit-btn').forEach(btn => {
					btn.addEventListener('click', (e) => {
						e.stopPropagation();
						renameBookmark(parseInt(btn.dataset.id), btn.dataset.title);
					});
				});
			}

			function updateBookmarkState() {
				if (!bookmarksCache) return;
				const path = currentPath();
				const found = bookmarksCache.find(b => b.url === path);
				const icon = document.getElementById('bookmarkIcon');

				if (found) {
					icon.style.color = 'var(--bs-primary)';
					toggleText.textContent = 'Remove';
				} else {
					icon.style.color = '';
					toggleText.textContent = 'Add';
				}
				hideAddForm();
			}

			// Remove bookmark
			function removeBookmark(id) {
				const fd = new FormData();
				fd.append(csrfName, csrfHash);
				fd.append('id', id);

				fetch(baseUrl + 'bookmarks/remove', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(r => r.json())
				.then(data => {
					updateCsrf(data);
					loadBookmarks();
				})
				.catch(() => {});
			}

			// Rename bookmark
			function renameBookmark(id, currentTitle) {
				const newTitle = prompt('Rename bookmark:', currentTitle);
				if (newTitle === null || newTitle.trim() === '') return;

				const fd = new FormData();
				fd.append(csrfName, csrfHash);
				fd.append('id', id);
				fd.append('title', newTitle.trim());

				fetch(baseUrl + 'bookmarks/rename', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(r => r.json())
				.then(data => {
					updateCsrf(data);
					loadBookmarks();
				})
				.catch(() => {});
			}

			// Move bookmark up or down
			function moveBookmark(idx, dir) {
				if (!bookmarksCache || bookmarksCache.length < 2) return;
				const swapIdx = dir === 'up' ? idx - 1 : idx + 1;
				if (swapIdx < 0 || swapIdx >= bookmarksCache.length) return;

				// Swap in cache
				[bookmarksCache[idx], bookmarksCache[swapIdx]] = [bookmarksCache[swapIdx], bookmarksCache[idx]];

				// Re-render immediately (feels instant)
				renderBookmarks(bookmarksCache);

				// Save order to server
				const orderedIds = bookmarksCache.map(b => b.id);
				const fd = new FormData();
				fd.append(csrfName, csrfHash);
				orderedIds.forEach(id => fd.append('order[]', id));

				fetch(baseUrl + 'bookmarks/save-sort', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(r => r.json())
				.then(data => updateCsrf(data))
				.catch(() => {});
			}

			// Load on dropdown open
			document.getElementById('bookmarkNavBtn')?.addEventListener('click', () => {
				if (!bookmarksCache) loadBookmarks();
			});

			// Initial load
			document.addEventListener('DOMContentLoaded', loadBookmarks);
		})();
		</script>

		<!-- Google address_suggest -->
		<script
		  src="https://maps.googleapis.com/maps/api/js?key=AIzaSyACNvE-EHhM_StPO1Xp2PyBwcE1KF1x1AA&libraries=places&callback=initGPlaces"
		  async defer></script>

		<!-- Firebase Push Notifications -->
		<?= view('template/firebase_init') ?>
	</body>
</html>
