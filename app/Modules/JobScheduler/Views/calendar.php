<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Calendar — <?= esc($installer['alias_name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <?= view('Modules\JobScheduler\Views\partials\styles') ?>
    <style>
        #calendar { max-width: 1100px; margin: 0 auto; }
        .fc-event { cursor: pointer; font-size: .78rem; border-radius: 4px; }
        .fc .fc-toolbar-title { font-size: 1.1rem; }
    </style>
</head>
<body>
<?php $base = site_url('job-schedule/' . esc($token)); ?>

<?= view('Modules\JobScheduler\Views\partials\navbar', ['installer' => $installer, 'token' => $token, 'activePage' => 'calendar']) ?>

<div class="container-fluid px-3 px-md-4 py-4" style="max-width:1200px;">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="mb-0 fw-bold"><i class="fa-regular fa-calendar me-2"></i>Installation Calendar</h5>
                <div class="d-flex gap-2 small">
                    <span><span class="badge" style="background:#3b82f6;">&nbsp;</span> Upcoming</span>
                    <span><span class="badge" style="background:#ef4444;">&nbsp;</span> Overdue</span>
                    <span><span class="badge" style="background:#22c55e;">&nbsp;</span> Installed</span>
                </div>
            </div>
            <div id="calendar"></div>
        </div>
    </div>
</div>

<!-- Calendar Event Detail Modal -->
<div class="modal fade" id="calEventModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
    <div class="modal-header py-2"><h6 class="modal-title"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Job Quick View</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="calEventBody" style="font-size:.85rem"></div>
    <div class="modal-footer py-2">
        <button class="btn btn-sm btn-outline-secondary" id="calCopyBtn"><i class="fa-regular fa-copy me-1"></i>Copy</button>
        <a href="#" class="btn btn-sm btn-primary" id="calViewBtn"><i class="fa-solid fa-eye me-1"></i>View Details</a>
    </div>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
var BASE = '<?= $base ?>';
var API = BASE + '/api';

document.addEventListener('DOMContentLoaded', function(){
    var cal = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        events: {
            url: API + '/calendar-events',
            method: 'GET'
        },
        editable: true,
        eventDrop: function(info){
            var p = info.event.extendedProps;
            var newDate = info.event.start;
            var dateStr = newDate.getFullYear()+'-'+(('0'+(newDate.getMonth()+1)).slice(-2))+'-'+(('0'+newDate.getDate()).slice(-2));
            $.post(API+'/schedule', {
                lead_id: p.lead_id,
                scheduled_install_date: dateStr,
                scheduled_install_time: info.event.start.toTimeString().slice(0,8)
            }, function(r){
                if(r.error !== 'No'){ info.revert(); alert(r.message); }
            }, 'json').fail(function(){ info.revert(); });
        },
        eventClick: function(info){
            info.jsEvent.preventDefault();
            var p = info.event.extendedProps;
            var title = info.event.title;
            var start = info.event.start;
            var dateStr = start ? start.toLocaleDateString('en-AU',{weekday:'short',day:'numeric',month:'short',year:'numeric'}) : '';
            var timeStr = start ? start.toLocaleTimeString('en-AU',{hour:'numeric',minute:'2-digit',hour12:true}) : '';

            var html = '<div class="mb-2"><div class="fw-bold">'+title+'</div></div>';
            html += '<div class="mb-1"><i class="fa-regular fa-calendar me-2 text-muted"></i>'+dateStr+(timeStr?' at '+timeStr:'')+'</div>';
            if(p.phone) html += '<div class="mb-1"><i class="fa-solid fa-phone me-2 text-muted"></i><a href="tel:'+p.phone+'">'+p.phone+'</a></div>';
            if(p.address) html += '<div class="mb-1"><i class="fa-solid fa-location-dot me-2 text-muted"></i>'+p.address+'</div>';
            html += '<div class="mb-1"><i class="fa-solid fa-circle me-2" style="font-size:.5rem;color:'+(p.installed?'#22c55e':'#3b82f6')+'"></i>'+(p.installed?'Installed':'Upcoming')+'</div>';

            $('#calEventBody').html(html);
            $('#calViewBtn').attr('href', BASE+'/job/'+p.lead_id);
            $('#calCopyBtn').data('lead-id', p.lead_id);
            new bootstrap.Modal('#calEventModal').show();
        },
        height: 'auto',
        nowIndicator: true,
        dayMaxEvents: 3,
        eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' }
    });
    cal.render();

    // Copy from calendar modal
    $(document).on('click','#calCopyBtn',function(){
        var id = $(this).data('lead-id');
        $.post(API+'/copy-job',{lead_id:id},function(r){
            if(r.error==='No'&&navigator.clipboard) navigator.clipboard.writeText(r.text).then(function(){alert('Copied!');});
        },'json');
    });
});
</script>
</body>
</html>
