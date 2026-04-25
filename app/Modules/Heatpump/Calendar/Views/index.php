<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
<style>
.fc-event { cursor: pointer; font-size: .75rem; padding: 1px 4px; }
.cal-legend { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:12px; }
.cal-legend label { display:flex; align-items:center; gap:5px; font-size:.78rem; cursor:pointer; }
.cal-legend .dot { width:12px; height:12px; border-radius:3px; display:inline-block; }
.lead-detail-row { display:flex; gap:6px; margin-bottom:4px; font-size:.8rem; }
.lead-detail-row .lbl { font-weight:600; color:#666; min-width:120px; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <h5 class="fw-bold mb-3"><i class="fas fa-calendar-alt text-danger me-2"></i>HP Installation Calendar</h5>

    <div class="cal-legend">
        <label><input type="checkbox" class="cal-type-check" data-type="elec_scheduled" checked> <span class="dot" style="background:#42a5f5"></span> Elec. Scheduled</label>
        <label><input type="checkbox" class="cal-type-check" data-type="elec_install" checked> <span class="dot" style="background:#66bb6a"></span> Elec. Installed</label>
        <label><input type="checkbox" class="cal-type-check" data-type="plumb_scheduled" checked> <span class="dot" style="background:#ffa726"></span> Plumb. Scheduled</label>
        <label><input type="checkbox" class="cal-type-check" data-type="plumb_install" checked> <span class="dot" style="background:#26a69a"></span> Plumb. Installed</label>
        <label><input type="checkbox" class="cal-type-check" data-type="sale_date"> <span class="dot" style="background:#ab47bc"></span> Sale Date</label>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div id="hpCalendar"></div>
        </div>
    </div>
</div>

<!-- Lead detail modal -->
<div class="modal fade" id="leadDetailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Lead Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="leadDetailBody">
                <div class="text-center py-3 text-muted">Loading...</div>
            </div>
            <div class="modal-footer py-2">
                <a href="#" id="leadDetailLink" class="btn btn-sm btn-primary" target="_blank"><i class="fas fa-external-link-alt me-1"></i> Open Salesform</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const calEl = document.getElementById('hpCalendar');
    const BASE  = '<?= site_url("hp/calendar") ?>';

    function getSelectedTypes() {
        const types = [];
        document.querySelectorAll('.cal-type-check:checked').forEach(cb => types.push(cb.dataset.type));
        return types;
    }

    const calendar = new FullCalendar.Calendar(calEl, {
        initialView: 'dayGridMonth',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listWeek' },
        height: 'auto',
        eventSources: [{
            url: BASE + '/events',
            method: 'POST',
            extraParams: function() {
                return { types: getSelectedTypes() };
            }
        }],
        eventClick: function(info) {
            const leadId = info.event.extendedProps.lead_id;
            const modal = new bootstrap.Modal('#leadDetailModal');
            document.getElementById('leadDetailBody').innerHTML = '<div class="text-center py-3 text-muted">Loading...</div>';
            document.getElementById('leadDetailLink').href = '<?= base_url("hp/salesform/") ?>' + leadId;
            modal.show();

            fetch(BASE + '/lead-info', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'lead_id=' + leadId
            })
            .then(r => r.json())
            .then(res => {
                if (res.error !== 'No' || !res.lead) {
                    document.getElementById('leadDetailBody').innerHTML = '<div class="text-danger">Not found</div>';
                    return;
                }
                const l = res.lead;
                let html = '';
                const row = (lbl, val) => '<div class="lead-detail-row"><div class="lbl">'+lbl+'</div><div>'+( val || '-')+'</div></div>';
                html += row('Reference', '#'+l.id + (l.ref_no ? ' ('+l.ref_no+')' : ''));
                html += row('Customer', (l.first_name||'')+' '+(l.last_name||''));
                html += row('Phone', l.phone_no || l.mobile_no || '-');
                html += row('Address', [l.address, l.suburb, l.state, l.postcode].filter(Boolean).join(', '));
                html += row('Sales Rep', l.sales_rep_name);
                html += '<hr class="my-2">';
                html += row('Electrician', l.electrician_name + (l.electrician_contact ? ' ('+l.electrician_contact+')' : ''));
                html += row('Elec. Scheduled', l.electrician_scheduled_date || '-');
                html += row('Elec. Installed', l.electrician_install_date || '-');
                html += '<hr class="my-2">';
                html += row('Plumber', l.plumber_name + (l.plumber_contact ? ' ('+l.plumber_contact+')' : ''));
                html += row('Plumb. Scheduled', l.plumber_scheduled_date || '-');
                html += row('Plumb. Installed', l.plumber_install_date || '-');
                document.getElementById('leadDetailBody').innerHTML = html;
            });
        }
    });

    calendar.render();

    document.querySelectorAll('.cal-type-check').forEach(cb => {
        cb.addEventListener('change', () => calendar.refetchEvents());
    });
});
</script>

<?php echo $this->endSection(); ?>
