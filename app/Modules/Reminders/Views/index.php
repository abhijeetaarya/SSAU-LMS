<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.rm-page{margin:0 auto;}
.rm-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.rm-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;justify-content:space-between;}
.rm-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.rm-tbl{width:100%;}
.rm-tbl thead th{font-size:.68rem !important;font-weight:700 !important;text-transform:uppercase !important;letter-spacing:.3px;color:#fff !important;background:var(--bs-primary) !important;background-color:var(--bs-primary) !important;padding:.5rem .6rem !important;white-space:nowrap;border:none !important;}
.rm-tbl tbody td{padding:.5rem .6rem;border-bottom:1px solid var(--bs-gray-100);vertical-align:middle;font-size:.82rem;}
.rm-tbl tbody tr:hover{background:var(--bs-primary-bg-subtle) !important;}
.rm-p{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:4px;}
.rm-p-urgent{background:#dc2626;}.rm-p-important{background:#f59e0b;}.rm-p-normal{background:#3b82f6;}.rm-p-low{background:#94a3b8;}
.rm-status{font-size:.66rem;font-weight:700;padding:2px 8px;border-radius:50px;}
.rm-st-active{background:#ecfdf5;color:#059669;}.rm-st-completed{background:#f1f5f9;color:#64748b;}.rm-st-dismissed{background:#fef2f2;color:#991b1b;}.rm-st-snoozed{background:#fefce8;color:#92400e;}
.rm-act{width:26px;height:26px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;font-size:.65rem;border:none;cursor:pointer;transition:all .15s;color:#fff;}
.rm-act:hover{transform:scale(1.1);color:#fff;}

.rm-tbl-wrap .dataTables_filter input{border-radius:50px;font-size:.78rem;padding:4px 14px;border:1px solid var(--bs-primary-border-subtle);}
.rm-tbl-wrap .dataTables_filter input:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb),.08);outline:none;}
.rm-tbl-wrap .dataTables_paginate .paginate_button.current{background:var(--bs-primary) !important;color:#fff !important;border-color:var(--bs-primary) !important;}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="rm-page">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div><h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5><small class="text-muted">Manage your reminders</small></div>
        <button type="button" class="btn btn-sm btn-primary" style="border-radius:8px" id="newReminderBtn"><i class="fas fa-plus me-1"></i>New Reminder</button>
    </div>

    <div class="rm-card">
        <div class="rm-card-head"><h6><i class="fas fa-bell me-2" style="opacity:.7"></i>All Reminders (<?= count($reminders) ?>)</h6></div>
        <div class="rm-tbl-wrap" style="padding:12px">
            <table class="rm-tbl" id="reminderTable">
                <thead><tr>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Lead</th>
                    <th>Recurring</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach($reminders as $r):
                    $isOverdue = ($r['status'] === 'active' && strtotime($r['reminder_date'].' '.$r['reminder_time']) < time());
                ?>
                <tr style="<?= $isOverdue ? 'background:#fef2f2' : '' ?>">
                    <td><span class="rm-p rm-p-<?= esc($r['priority']) ?>"></span><strong><?= esc($r['title']) ?></strong><?php if($r['remarks']):?><br><span style="font-size:.72rem;color:var(--bs-secondary-color)"><?= esc(mb_substr($r['remarks'],0,50)) ?></span><?php endif;?></td>
                    <td data-order="<?= $r['reminder_date'] ?>"><?= date('d M Y', strtotime($r['reminder_date'])) ?></td>
                    <td><?= date('h:i A', strtotime($r['reminder_time'])) ?></td>
                    <td><span class="rm-p rm-p-<?= esc($r['priority']) ?>"></span><?= ucfirst(esc($r['priority'])) ?></td>
                    <td><span class="rm-status rm-st-<?= esc($r['status']) ?>"><?= ucfirst(esc($r['status'])) ?></span></td>
                    <td style="font-size:.78rem"><?= esc($r['lead_name'] ?? '-') ?></td>
                    <td style="font-size:.74rem"><?= (int)$r['is_recurring'] ? '<i class="fas fa-sync-alt" style="color:var(--bs-primary)"></i> '.ucfirst(esc($r['recur_type'] ?? '')) : '-' ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <?php if($r['status'] === 'active' || $r['status'] === 'snoozed'): ?>
                            <button type="button" class="rm-act rm-action" style="background:#10b981" data-id="<?= $r['id'] ?>" data-action="complete" data-bs-toggle="tooltip" title="Mark complete"><i class="fas fa-check"></i></button>
                            <button type="button" class="rm-act rm-action" style="background:#f59e0b" data-id="<?= $r['id'] ?>" data-action="snooze" data-minutes="15" data-bs-toggle="tooltip" title="Snooze 15min"><i class="fas fa-clock"></i></button>
                            <button type="button" class="rm-act rm-action" style="background:#64748b" data-id="<?= $r['id'] ?>" data-action="dismiss" data-bs-toggle="tooltip" title="Dismiss"><i class="fas fa-times"></i></button>
                            <?php endif; ?>
                            <button type="button" class="rm-act rm-action" style="background:#ef4444" data-id="<?= $r['id'] ?>" data-action="delete" data-bs-toggle="tooltip" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

<!-- Reminder Form Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="reminderFormOC" style="width:420px">
    <div class="offcanvas-header" style="background:var(--bs-primary);color:#fff;padding:12px 16px">
        <h5 class="offcanvas-title fw-bold" style="font-size:.9rem" id="rmOCTitle"><i class="fas fa-bell me-2"></i>New Reminder</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" style="padding:16px">
        <form id="reminderForm">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control form-control-sm" name="title" placeholder="What to remember" style="border-radius:8px">
                <div class="invalid-feedback" data-field="title"></div>
            </div>

            <?php if (!empty($isOffice) && !empty($users)): ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">For User</label>
                <select name="for_user" class="form-select form-select-sm" style="border-radius:8px">
                    <option value="">Myself</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= esc($u['alias_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Date <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm rm-fp-date" name="reminder_date" placeholder="Select date" style="border-radius:8px" required>
                    <div class="invalid-feedback" data-field="reminder_date"></div>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Time <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm js-time" name="reminder_time" placeholder="Select time" style="border-radius:8px" autocomplete="off">
                    <div class="invalid-feedback" data-field="reminder_time"></div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Priority</label>
                    <select name="priority" class="form-select form-select-sm" style="border-radius:8px">
                        <option value="normal">Normal</option>
                        <option value="low">Low</option>
                        <option value="important">Important</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Alert Before</label>
                    <select name="alert_before" class="form-select form-select-sm" style="border-radius:8px">
                        <option value="0">At time</option>
                        <option value="5">5 min before</option>
                        <option value="10">10 min before</option>
                        <option value="15" selected>15 min before</option>
                        <option value="30">30 min before</option>
                        <option value="60">1 hour before</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Remarks</label>
                <textarea class="form-control form-control-sm" name="remarks" rows="2" placeholder="Optional notes..." style="border-radius:8px"></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Link to Lead (optional)</label>
                <input type="text" class="form-control form-control-sm" id="rmLeadSearch" placeholder="Search by name, phone or ID" style="border-radius:8px" autocomplete="off">
                <input type="hidden" name="lead_id" id="rmLeadId">
                <div id="rmLeadResults" style="position:relative"></div>
            </div>

            <div class="mb-3 p-2" style="background:var(--bs-gray-50);border-radius:8px">
                <label class="d-flex align-items-center gap-2 small mb-2" style="cursor:pointer">
                    <input type="checkbox" class="form-check-input" name="is_recurring" value="1" id="rmRecurCheck" style="margin:0">
                    <span class="fw-semibold">Make this recurring</span>
                </label>
                <div class="row g-2" id="rmRecurOpts" style="display:none">
                    <div class="col-6">
                        <select name="recur_type" class="form-select form-select-sm" style="border-radius:6px">
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <input type="text" name="recur_until" class="form-control form-control-sm rm-fp-date" placeholder="Until date" style="border-radius:6px">
                    </div>
                </div>
            </div>

            <button type="button" class="btn btn-primary w-100" id="rmSubmitBtn" style="border-radius:8px;padding:10px">
                <i class="fas fa-bell me-1"></i>Set Reminder
            </button>
        </form>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
    // ── DataTable ──
    $('#reminderTable').DataTable({pageLength:25,order:[[1,'desc']],
        language:{search:'',searchPlaceholder:'Search...',lengthMenu:'Show _MENU_',info:'_START_-_END_ of _TOTAL_'},
        columnDefs:[{targets:[7],orderable:false,searchable:false}],
        dom:'<"d-flex flex-wrap justify-content-between align-items-center mb-2"lf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-2"ip>'
    });

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el){new bootstrap.Tooltip(el,{trigger:'hover',delay:{show:300,hide:0}});});

    // ── Pickers init ──
    function initPickers(){
        $('.rm-fp-date').each(function(){
            if(this._flatpickr) return;
            flatpickr(this, {dateFormat:'Y-m-d', minDate:'today', allowInput:true});
        });
        if($.fn.timepicker){
            $('#reminderFormOC .js-time').each(function(){
                var $el=$(this);
                try{if($el.hasClass('ui-timepicker-input'))$el.timepicker('remove');}catch(e){}
                $el.removeClass('ui-timepicker-input').removeData('timepicker');
                $el.timepicker({timeFormat:'h:i A',interval:15,minTime:'06:00am',maxTime:'09:00pm',dynamic:false,dropdown:true,scrollbar:true});
            });
        }
    }
    initPickers();

    // ── Error helpers ──
    function clearErrors(){
        $('#reminderForm .is-invalid').removeClass('is-invalid');
        $('#reminderForm .invalid-feedback').text('');
    }
    function showError(field, msg){
        var $input = $('#reminderForm [name="'+field+'"]');
        $input.addClass('is-invalid');
        $input.siblings('.invalid-feedback').text(msg).show();
    }

    // ── Actions (complete, snooze, dismiss, delete) ──
    $(document).on('click','.rm-action',function(){
        var id=$(this).data('id'),action=$(this).data('action'),mins=$(this).data('minutes')||5,$row=$(this).closest('tr');

        if(action === 'delete'){
            $.confirm({
                title:'Delete Reminder?',
                content:'This reminder will be permanently deleted.',
                buttons:{
                    delete:{text:'<i class="fas fa-trash me-1"></i>Delete',btnClass:'btn-danger',action:function(){
                        doAction(id, action, mins, $row);
                    }},
                    cancel:{text:'Cancel'}
                }
            });
            return;
        }

        if(action === 'snooze'){
            $.confirm({
                title:'Snooze Reminder',
                content:'<select class="form-select form-select-sm snooze-mins" style="border-radius:8px">' +
                    '<option value="5">5 minutes</option><option value="10">10 minutes</option><option value="15" selected>15 minutes</option>' +
                    '<option value="30">30 minutes</option><option value="60">1 hour</option><option value="120">2 hours</option></select>',
                buttons:{
                    snooze:{text:'<i class="fas fa-clock me-1"></i>Snooze',btnClass:'btn-warning',action:function(){
                        doAction(id, action, parseInt(this.$content.find('.snooze-mins').val()), $row);
                    }},
                    cancel:{text:'Cancel'}
                }
            });
            return;
        }

        if(action === 'complete'){
            $.confirm({
                title:'Complete Reminder?',
                content:'Mark this reminder as done?',
                buttons:{
                    yes:{text:'<i class="fas fa-check me-1"></i>Yes, Done',btnClass:'btn-success',action:function(){doAction(id,action,mins,$row);}},
                    cancel:{text:'Cancel'}
                }
            });
            return;
        }

        if(action === 'dismiss'){
            $.confirm({
                title:'Dismiss Reminder?',
                content:'This reminder will be dismissed and won\'t alert again.',
                buttons:{
                    yes:{text:'<i class="fas fa-times me-1"></i>Dismiss',btnClass:'btn-secondary',action:function(){doAction(id,action,mins,$row);}},
                    cancel:{text:'Cancel'}
                }
            });
            return;
        }

        doAction(id, action, mins, $row);
    });

    function doAction(id, action, mins, $row){
        $.ajax({url:'<?= site_url("reminders/action") ?>',type:'POST',data:{id:id,action:action,minutes:mins},dataType:'json',
            success:function(r){
                if(r.error==='No'){
                    if(typeof show_success_alert==='function') show_success_alert('Done',r.message);
                    $row.fadeOut(300,function(){$(this).remove();});
                } else {
                    if(typeof showAjaxError==='function') showAjaxError('Error',r.message); else alert(r.message);
                }
            }
        });
    }

    // ── Open offcanvas ──
    $('#newReminderBtn').on('click',function(){
        $('#reminderForm')[0].reset();
        $('#rmLeadId').val('');$('#rmLeadSearch').val('');
        clearErrors();
        $('#rmRecurOpts').hide();
        $('#rmOCTitle').html('<i class="fas fa-bell me-2"></i>New Reminder');

        // Set default date via flatpickr
        var dateInst = $('.rm-fp-date')[0]._flatpickr;
        if(dateInst) dateInst.setDate('<?= date('Y-m-d') ?>', true);

        bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('reminderFormOC')).show();
    });

    // Re-init pickers when offcanvas opens
    document.getElementById('reminderFormOC').addEventListener('shown.bs.offcanvas',function(){initPickers();});

    // ── Toggle recurring ──
    $('#rmRecurCheck').on('change',function(){$('#rmRecurOpts').toggle(this.checked);});

    // ── Lead search ──
    var searchTimer;
    $('#rmLeadSearch').on('input',function(){
        var q=$(this).val().trim();clearTimeout(searchTimer);
        if(q.length<2){$('#rmLeadResults').html('');$('#rmLeadId').val('');return;}
        searchTimer=setTimeout(function(){
            $.getJSON('<?= site_url("reminders/search-lead") ?>?q='+encodeURIComponent(q),function(res){
                if(!res.length){$('#rmLeadResults').html('<div style="font-size:.74rem;color:var(--bs-secondary-color);padding:4px 8px">No leads found</div>');return;}
                var html='<div style="position:absolute;z-index:10;width:100%;background:var(--bs-card-bg,#fff);border:1px solid var(--bs-gray-200);border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.08);max-height:150px;overflow-y:auto">';
                res.forEach(function(l){
                    html+='<div class="rm-lead-opt" data-id="'+l.id+'" data-name="'+escHtml(l.name)+'" style="padding:6px 10px;cursor:pointer;font-size:.8rem;border-bottom:1px solid var(--bs-gray-100)">';
                    html+='<strong>'+escHtml(l.name)+'</strong> <span style="color:var(--bs-secondary-color)">#'+l.id+' '+escHtml(l.phone_no||'')+'</span></div>';
                });
                html+='</div>';
                $('#rmLeadResults').html(html);
            });
        },300);
    });
    $(document).on('click','.rm-lead-opt',function(){
        $('#rmLeadSearch').val($(this).data('name')+' (#'+$(this).data('id')+')');
        $('#rmLeadId').val($(this).data('id'));
        $('#rmLeadResults').html('');
    });
    $(document).on('click',function(e){if(!$(e.target).closest('#rmLeadSearch,#rmLeadResults').length)$('#rmLeadResults').html('');});

    // ── Submit with inline validation ──
    $('#rmSubmitBtn').on('click',function(){
        clearErrors();
        var $form=$('#reminderForm');
        var t=$form.find('[name="title"]').val().trim();
        var d=$form.find('[name="reminder_date"]').val();
        var tm=$form.find('[name="reminder_time"]').val();

        var hasError = false;
        if(!t){ showError('title','Title is required'); hasError=true; }
        if(!d){ showError('reminder_date','Date is required'); hasError=true; }
        if(!tm){ showError('reminder_time','Time is required'); hasError=true; }
        if(hasError) return;

        var $btn=$(this).prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            url:'<?= site_url("reminders/store") ?>',
            type:'POST',
            data:$form.serialize(),
            dataType:'json',
            success:function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-bell me-1"></i>Set Reminder');
                if(r.error==='No'){
                    bootstrap.Offcanvas.getInstance(document.getElementById('reminderFormOC')).hide();
                    if(typeof show_success_alert==='function') show_success_alert('Created',r.message);
                    setTimeout(function(){location.reload();},600);
                } else {
                    // Show server-side error below relevant field or as general
                    if(r.message && r.message.toLowerCase().indexOf('past')>=0){
                        showError('reminder_date', r.message);
                    } else if(r.message && r.message.toLowerCase().indexOf('title')>=0){
                        showError('title', r.message);
                    } else {
                        if(typeof showAjaxError==='function') showAjaxError('Error',r.message);
                        else showError('title', r.message);
                    }
                }
            },
            error:function(){
                $btn.prop('disabled',false).html('<i class="fas fa-bell me-1"></i>Set Reminder');
                showError('title','Request failed. Please try again.');
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
