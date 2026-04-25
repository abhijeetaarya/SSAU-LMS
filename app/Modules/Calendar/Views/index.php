<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fullcalendar/bootstrap5@6.1.15/index.global.min.css" rel="stylesheet">
<style>
/* make toolbar clickable & visible */
.fc .fc-header-toolbar{
  position: sticky;
  top: 0;
  z-index: 20;
  background: #fff;
  padding: 10px 10px;
  border-bottom: 1px solid rgba(0,0,0,.08);
}
.fc .fc-button{ border-radius: 10px !important; }

/* Allow multiline event content */
.fc .fc-event, .fc .fc-event-title, .fc .fc-event-main { white-space: normal !important; }

/* ── Default yellow + black border for events ── */
.fc .fc-event,
.fc .fc-daygrid-event,
.fc .fc-timegrid-event,
.fc .fc-list-event{
  border: 1px solid #000 !important;
  background: #ffe600 !important;
  color: #000 !important;
  border-radius: 6px !important;
}
.fc .fc-event .fc-event-main,
.fc .fc-timegrid-event .fc-event-main{
  color: #000 !important;
}
/* List view event cell background */
.fc .fc-list-event td{
  background: #ffe600 !important;
  color: #000 !important;
  border-bottom: 1px solid rgba(0,0,0,.15);
}
.fc .fc-list-event:hover td{
  background: #ffd900 !important;
}

/* ── Closed leads: output=1 (Qualified) green ── */
.fc .fc-event.ev-won,
.fc .fc-daygrid-event.ev-won,
.fc .fc-timegrid-event.ev-won,
.fc .fc-list-event.ev-won{ background: #d1fae5 !important; border-color: #10b981 !important; color: #065f46 !important }
.fc .fc-event.ev-won .fc-event-main,
.fc .fc-timegrid-event.ev-won .fc-event-main{ color: #065f46 !important }
.fc .fc-list-event.ev-won td{ background: #d1fae5 !important; color: #065f46 !important }
.fc .fc-list-event.ev-won:hover td{ background: #a7f3d0 !important }
.fc .fc-timegrid-event.ev-won .fc-event-main-frame{ background: #d1fae5 !important }

/* ── Closed leads: output=2 (Not Qualified) red ── */
.fc .fc-event.ev-lost,
.fc .fc-daygrid-event.ev-lost,
.fc .fc-timegrid-event.ev-lost,
.fc .fc-list-event.ev-lost{ background: #fee2e2 !important; border-color: #ef4444 !important; color: #991b1b !important }
.fc .fc-event.ev-lost .fc-event-main,
.fc .fc-timegrid-event.ev-lost .fc-event-main{ color: #991b1b !important }
.fc .fc-list-event.ev-lost td{ background: #fee2e2 !important; color: #991b1b !important }
.fc .fc-list-event.ev-lost:hover td{ background: #fecaca !important }
.fc .fc-timegrid-event.ev-lost .fc-event-main-frame{ background: #fee2e2 !important }
/* Hide default dots */
.fc-daygrid-event-dot,
.fc-daygrid-dot-event .fc-daygrid-event-dot,
.fc .fc-list-event-dot{ display:none !important; }
/* TimeGrid event border */
.fc .fc-timegrid-event .fc-event-main-frame{
  background: #ffe600 !important;
}

/* event wrapper */
.fc .lms-ev{
  padding: 6px 8px;
  font-size: 13px;
  line-height: 1.25;
  white-space: normal !important;
  word-break: normal !important;
  overflow-wrap: normal !important;
  hyphens: none;
}
.fc .lmsid{ font-weight: 800; }
.fc .cust { font-weight: 700; }
.fc .addr { opacity: .9; }

.fc .lms-ev--compact{ font-size: 12px; line-height: 1.15; padding: 4px 6px; }
.fc .fc-timegrid-event .lms-ev > div{ white-space: nowrap; overflow:hidden; text-overflow: ellipsis; }

/* Mobile UX */
@media (max-width: 767px){
  .container-xxl.container-p-y{
    padding-left: .5rem !important;
    padding-right: .5rem !important;
  }
  #calSummary{
    gap: .5rem !important;
  }
  .cal-hint{
    width: calc(50% - .25rem);
    justify-content: space-between;
    padding: 5px 10px;
    font-size: .72rem;
  }
  .fc .fc-header-toolbar{
    padding: 6px 6px;
    flex-direction: column !important;
    gap: 6px;
  }
  .fc .fc-toolbar-chunk{
    display:flex; flex-wrap:wrap; gap:4px; justify-content:center;
    width: 100%;
  }
  .fc .fc-toolbar-chunk:first-child{ order: 2; }
  .fc .fc-toolbar-chunk:nth-child(2){ order: 1; }
  .fc .fc-toolbar-chunk:last-child{ order: 3; }
  .fc .fc-toolbar-title{ font-size: 1rem; margin:0 !important; text-align:center; }
  .fc .fc-button{
    padding: .25rem .45rem !important;
    font-size: .75rem !important;
    border-radius: 6px !important;
  }
  .fc .fc-button-group{
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
  }

  /* List view event cards */
  .fc .fc-list-day-cushion{
    background: rgba(0,0,0,.06);
    border-radius: 8px;
    padding: 6px 8px;
    font-weight: 700;
    font-size: .8rem;
  }
  .fc .fc-list-event td{
    padding: 4px 6px !important;
  }
  .fc .fc-list-event .fc-list-event-time{
    display: none;
  }
  .fc .fc-list-event .fc-list-event-graphic{
    width: 8px !important;
    padding: 4px 2px !important;
  }
  .fc .fc-list-event .fc-list-event-graphic .fc-list-event-dot{
    display: none;
  }

  /* Event content on mobile */
  .fc .lms-ev{
    font-size: 12px;
    padding: 5px 6px;
    line-height: 1.2;
  }
  .fc .lms-ev .lmsid{ font-size: 11px; font-weight: 700; }
  .fc .lms-ev .cust{ font-size: 12px; font-weight: 600; }
  .fc .lms-ev .addr{ font-size: 11px; opacity: .85; }
  .fc .lms-ev .ev-time{
    font-size: 10px;
    color: #555;
    margin-top: 2px;
  }

  /* DayGrid (month) events on mobile */
  .fc-daygrid-event{
    margin: 1px 2px !important;
    border-radius: 4px !important;
  }
  .fc .fc-daygrid-day-events{
    min-height: auto !important;
  }
  .fc .fc-daygrid-more-link{
    font-size: .7rem;
  }

  /* TimeGrid (day) on mobile */
  .fc .fc-timegrid-axis,
  .fc .fc-timegrid-slot-label{
    font-size: .68rem;
    white-space: nowrap;
  }
  .fc .fc-col-header-cell-cushion{
    font-size: .78rem;
    padding: 4px 2px !important;
  }
  .fc .fc-timegrid-event{
    min-height: 30px !important;
  }
  .fc .fc-timegrid-event .lms-ev{
    padding: 3px 5px;
  }
  .fc .fc-timegrid-event .lms-ev > div{
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
  }

  /* Card body tighter */
  .container-xxl .card-body{ padding: .5rem !important; }
  #offcanvasScroll{
    width: 100% !important;
    max-width: 100vw !important;
  }
}

/* ── Color legend pills ── */
.cal-hint{
  display:inline-flex;align-items:center;gap:6px;
  padding:5px 14px;border-radius:8px;font-size:.78rem;font-weight:600;
  border:1px solid #ddd;
}
.cal-hint-dot{width:12px;height:12px;border-radius:4px;flex-shrink:0}
.cal-hint-count{
  font-weight:700;background:rgba(0,0,0,.1);padding:1px 8px;
  border-radius:99px;font-size:.72rem;min-width:22px;text-align:center;
}
.cal-hint-total{background:#f1f5f9;color:#334155;border-color:#cbd5e1}
.cal-hint-total .cal-hint-count{background:rgba(0,0,0,.08)}

/* Tablet tweaks */
@media (min-width: 577px) and (max-width: 991px){
  .fc .fc-header-toolbar{ padding: 8px; }
  .fc .fc-toolbar-title{ font-size: 1.1rem; }
  .fc .fc-button{ font-size: .8rem !important; }
  .fc .lms-ev{ font-size: 12px; padding: 5px 7px; }
}
</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<div class="container-xxl container-p-y">
	<div class="d-flex flex-wrap align-items-center gap-3 mb-3" id="calSummary">
		<span class="cal-hint" style="background:#ffe600;border-color:#000;color:#000">
			<span class="cal-hint-dot" style="background:#ffe600;border:1px solid #000"></span>
			Open <span class="cal-hint-count" id="cntOpen">0</span>
		</span>
		<span class="cal-hint" style="background:#d1fae5;border-color:#10b981;color:#065f46">
			<span class="cal-hint-dot" style="background:#d1fae5;border:1px solid #10b981"></span>
			Qualified <span class="cal-hint-count" id="cntWon">0</span>
		</span>
		<span class="cal-hint" style="background:#fee2e2;border-color:#ef4444;color:#991b1b">
			<span class="cal-hint-dot" style="background:#fee2e2;border:1px solid #ef4444"></span>
			Not Qualified <span class="cal-hint-count" id="cntLost">0</span>
		</span>
		<span class="cal-hint cal-hint-total">
			Total <span class="cal-hint-count" id="cntTotal">0</span>
		</span>
	</div>
	<div class="card">
		<div class="card-body">
			<div id="calendar"></div>
		</div>
	</div>
</div>

<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="false" tabindex="-1"
     id="offcanvasScroll" style="width:75%;max-width:100vw">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/bootstrap5@6.1.15/index.global.min.js"></script>
<script src="<?= base_url('public/assets/js/AppOffcanvas.js'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

	const STORAGE_KEY = 'fc_last_view_v1';
	const isMobile = () => window.matchMedia('(max-width: 576px)').matches;

	const MOBILE_ALLOWED  = ['timeGridDay', 'listWeek'];
	const DESKTOP_ALLOWED = ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listWeek', 'listMonth'];

	function normalizeView(viewName) {
		if (isMobile()) return MOBILE_ALLOWED.includes(viewName) ? viewName : 'timeGridDay';
		return DESKTOP_ALLOWED.includes(viewName) ? viewName : 'dayGridMonth';
	}

	function getSavedView() {
		const v = localStorage.getItem(STORAGE_KEY);
		return normalizeView(v || (isMobile() ? 'timeGridDay' : 'dayGridMonth'));
	}

	function saveView(viewName) {
		localStorage.setItem(STORAGE_KEY, viewName);
	}

	function toolbarForCurrentDevice() {
		if (isMobile()) {
			return { left:'prev,next', center:'title', right:'today,timeGridDay,listWeek' };
		}
		return { 
			left:'prev,next today', 
			center:'title', 
			right:'dayGridMonth timeGridWeek timeGridDay listWeek listMonth' 
		};
	}

	const calendarEl = document.getElementById('calendar');

	const calendar = new FullCalendar.Calendar(calendarEl, {
		initialView: getSavedView(),
		themeSystem: 'bootstrap5',
		height: 'auto',
		contentHeight: isMobile() ? 'auto' : 'auto',
		aspectRatio: isMobile() ? 0.9 : 1.35,
		headerToolbar: toolbarForCurrentDevice(),
		buttonIcons: true,
		selectable: true,
		editable: true,
		dayMaxEvents: true,
		slotEventOverlap: false,
		datesSet: function (info) {
			saveView(info.view.type);
			calendar.setOption('headerToolbar', toolbarForCurrentDevice());
		},
		windowResize: function () {
			const current = calendar.view.type;
			const target  = normalizeView(current);

			calendar.setOption('headerToolbar', toolbarForCurrentDevice());
			calendar.setOption('aspectRatio', isMobile() ? 0.9 : 1.35);

			if (current !== target) {
				calendar.changeView(target);
				saveView(target);
			}
		},
		viewDidMount: function (arg) {
			const current = arg.view.type;
			const target  = normalizeView(current);
			if (current !== target) {
				calendar.changeView(target);
				saveView(target);
			}
		},
		eventSources: [{
			url: "<?php echo base_url('calendar/appt_list')?>",
			method: 'POST',
			data: { test: "abc" },
			color: '#ffe600',
			textColor: '#000',
			borderColor: '#000'
		}],
		eventClassNames: function (arg) {
			var p = arg.event.extendedProps || {};
			if (String(p.feedback).toLowerCase() === 'close') {
				return parseInt(p.output) === 1 ? ['ev-won'] : ['ev-lost'];
			}
			return [];
		},
		eventContent: function (arg) {
			const p       = arg.event.extendedProps || {};
			const lmsId   = arg.event.id || '';
			const cust    = p.customer_name || arg.event.title || '';
			const address = p.address || '';
			const vt      = arg.view.type;
			const time    = arg.timeText || '';
			const mobile  = window.matchMedia('(max-width: 767px)').matches;

			// TimeGrid (week/day) - compact
			if (vt === 'timeGridWeek' || vt === 'timeGridDay') {
				return {
					html: `<div class="lms-ev lms-ev--compact">
						<div class="lmsid">${escapeHtml(lmsId)}${time ? ' &bull; '+escapeHtml(time) : ''}</div>
						<div class="cust">${escapeHtml(cust)}</div>
					</div>`
				};
			}

			// List views - show time inline on mobile since time column is hidden
			if (vt.startsWith('list')) {
				return {
					html: `<div class="lms-ev">
						<div class="lmsid">${escapeHtml(lmsId)}${mobile && time ? ' &bull; '+escapeHtml(time) : ''}</div>
						<div class="cust">${escapeHtml(cust)}</div>
						${!mobile && address ? '<div class="addr">'+escapeHtml(address)+'</div>' : ''}
					</div>`
				};
			}

			// Month/DayGrid - full card
			return {
				html: `<div class="lms-ev">
					<div class="lmsid">LMSID : ${escapeHtml(lmsId)}</div>
					<div class="cust">${escapeHtml(cust)}</div>
					${address && !mobile ? '<div class="addr">'+escapeHtml(address)+'</div>' : ''}
				</div>`
			};
		},
		eventsSet: function (events) {
			var open = 0, won = 0, lost = 0;
			events.forEach(function (ev) {
				var p = ev.extendedProps || {};
				if (String(p.feedback).toLowerCase() === 'close') {
					parseInt(p.output) === 1 ? won++ : lost++;
				} else {
					open++;
				}
			});
			document.getElementById('cntOpen').textContent  = open;
			document.getElementById('cntWon').textContent   = won;
			document.getElementById('cntLost').textContent   = lost;
			document.getElementById('cntTotal').textContent  = open + won + lost;
		},
		eventClick: function(info, jsEvent, view) {
			var lead_id = info.event.id;
			var type 	= info.event.extendedProps.type;
			AppOffcanvas.open({
				title   : "Edit lead",
				url     : "<?= base_url('leads/lead_form');?>",
				method  : "POST",
				postData: { action: 'Edit', lead_id: lead_id },
				size    : "75%",
				onSuccess: function(){
					calendar.refetchEvents();
				}
			});
		}
	});

	calendar.render();

	function escapeHtml(str) {
		return String(str ?? '')
		  .replaceAll('&','&amp;')
		  .replaceAll('<','&lt;')
		  .replaceAll('>','&gt;')
		  .replaceAll('"','&quot;')
		  .replaceAll("'",'&#039;');
		}
});
</script>

<?php echo $this->endSection();?>
