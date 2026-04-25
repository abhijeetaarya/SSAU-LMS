<?= $this->extend('template/index'); ?>
<?= $this->section('content'); ?>
<style>
    .fu-card {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 14px;
        padding: 12px;
        margin-bottom: 10px;
        transition: all .15s ease-in-out;
    }

    .fu-card:hover {
        box-shadow: 0 .25rem .8rem rgba(0, 0, 0, .06);
        border-color: #dfe3e7;
    }

    .fu-title {
        font-weight: 600;
        font-size: 15px;
    }

    .fu-subline {
        font-size: 12px;
        color: #6c757d;
    }

    .fu-right-status {
        min-width: 150px;
        text-align: right;
    }

    .fu-remarks {
        font-size: 13px;
        color: #495057;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 8px 10px;
        margin-top: 8px;
    }

    .fu-prev {
        font-size: 12px;
        color: #6c757d;
        border-top: 1px dashed #dee2e6;
        padding-top: 8px;
        margin-top: 8px;
    }

    .fu-actions .btn {
        border-radius: 8px;
    }

    .fu-empty {
        min-height: 180px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6c757d;
        font-size: 14px;
        background: #fff;
        border: 1px dashed #dee2e6;
        border-radius: 14px;
    }

    .fu-loading {
        min-height: 180px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        border: 1px dashed #dee2e6;
        border-radius: 14px;
        color: #6c757d;
    }

    .badge-soft-success {
        background: #d1e7dd;
        color: #0f5132;
    }

    .badge-soft-warning {
        background: #fff3cd;
        color: #664d03;
    }

    .badge-soft-danger {
        background: #f8d7da;
        color: #842029;
    }

    .badge-soft-primary {
        background: #cfe2ff;
        color: #084298;
    }

    .badge-soft-secondary {
        background: #e2e3e5;
        color: #41464b;
    }

    .jconfirm .form-label {
        font-weight: 600;
        margin-bottom: 6px;
    }

    .jconfirm .jconfirm-content,
    .jconfirm .jconfirm-box,
    .jconfirm .jconfirm-box-container,
    .jconfirm .jconfirm-content-pane {
        overflow: visible !important;
    }

    .flatpickr-calendar {
        z-index: 999999 !important;
    }

    .ui-timepicker-wrapper {
        z-index: 999999 !important;
    }

    .fu-dialog-form .form-control,
    .fu-dialog-form .form-select,
    .fu-dialog-form textarea {
        width: 100%;
    }
</style>
<script>
    window.canReopenLead = <?= auth()->user()->can('leads.reopen') ? 'true' : 'false' ?>;
</script>

<div class="container-xxl py-3">
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Follow-up Queue</div>
                    <div class="fw-bold fs-3">My Queue</div>
                    <div class="text-muted small" id="fuCount">0 item(s)</div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i class="fa fa-search"></i>
                                </span>
                                <input
                                    id="fuQ"
                                    type="text"
                                    class="form-control"
                                    placeholder="Search name, company, phone..."
                                >
                            </div>
                        </div>

                        <div class="col-md-4">
                            <select id="fuTab" class="form-select form-select-sm">
                                <optgroup label="Status">
                                    <option value="today_overdue">Today + Overdue</option>
                                    <option value="today" selected>Today Only</option>
                                    <option value="overdue">Overdue</option>
                                    <option value="upcoming">Next 7 Days</option>
                                    <option value="appt">Appointments</option>
                                    <option value="closed">Closed Today</option>
                                </optgroup>
                                <optgroup label="Date Range">
                                    <option value="tomorrow">Tomorrow</option>
                                    <option value="yesterday">Yesterday</option>
                                    <option value="this_week">This Week</option>
                                    <option value="last_week">Last Week</option>
                                    <option value="this_month">This Month</option>
                                    <option value="last_month">Last Month</option>
                                </optgroup>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button class="btn btn-sm btn-outline-secondary w-100" id="fuReload">
                                <i class="fa fa-rotate-right me-1"></i> Reload
                            </button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <span class="badge rounded-pill text-bg-danger" id="badgeOverdue">Overdue: 0</span>
                        <span class="badge rounded-pill text-bg-warning" id="badgeToday">Today: 0</span>
                        <span class="badge rounded-pill text-bg-primary" id="badgeAppt">Appointments: 0</span>
                        <span class="badge rounded-pill text-bg-success" id="badgeUpcoming">Upcoming: 0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-2 bg-light-subtle" id="fuQueueWrap">
            <div class="text-muted small p-3">Loading...</div>
        </div>
    </div>
</div>
<?php echo $phptojs;?>
<script>
(function () {
    var urlQueueData = "<?= site_url('followup/queue/data'); ?>";
    var urlQuick     = "<?= site_url('followup/quick'); ?>";
    var urlSave      = "<?= site_url('followup/save'); ?>";
    var urlHistory   = "<?= site_url('followup/history'); ?>";
    var urlReopen    = "<?= site_url('followup/reopen'); ?>";
    var urlReminder  = "<?= site_url('followup/send-reminder'); ?>";
    var urlReminderTpls = "<?= site_url('followup/reminder-templates'); ?>";
    var leadViewBase = "<?= site_url('leads/view/'); ?>";

    var $wrap   = document.getElementById('fuQueueWrap');
    var $count  = document.getElementById('fuCount');
    var $q      = document.getElementById('fuQ');
    var $tab    = document.getElementById('fuTab');
    var $reload = document.getElementById('fuReload');

    var csrfName  = "<?= csrf_token() ?>";
    var csrfValue = "<?= csrf_hash() ?>";
    var loading   = false;

    var $body = $(document.body);
    var $canvas = $('body');

    function setCsrf(res) {
        if (res && res.csrf_token_name && res.csrf_token_value) {
            csrfName  = res.csrf_token_name;
            csrfValue = res.csrf_token_value;
        }
    }

    function escapeHtml(s) {
        if (s === null || s === undefined) {
            s = '';
        }
        return String(s).replace(/[&<>"']/g, function (m) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[m];
        });
    }

    function badgeClass(healthClass) {
        switch (healthClass) {
            case 'bg-danger':
            case 'text-bg-danger':
                return 'badge-soft-danger';
            case 'bg-warning':
            case 'text-bg-warning':
                return 'badge-soft-warning';
            case 'bg-success':
            case 'text-bg-success':
                return 'badge-soft-success';
            case 'bg-primary':
            case 'text-bg-primary':
                return 'badge-soft-primary';
            default:
                return 'badge-soft-secondary';
        }
    }

    function setText(id, txt) {
        var el = document.getElementById(id);
        if (el) {
            el.innerHTML = txt;
        }
    }

    function getTodayYmd() {
        var d = new Date();
        var yyyy = d.getFullYear();
        var mm = ('0' + (d.getMonth() + 1)).slice(-2);
        var dd = ('0' + d.getDate()).slice(-2);
        return yyyy + '-' + mm + '-' + dd;
    }

    function updateSummaryBadges(rows) {
        var today = 0;
        var overdue = 0;
        var appt = 0;
        var upcoming = 0;
        var nowDate = getTodayYmd();
        var i, r, d;

        for (i = 0; i < rows.length; i++) {
            r = rows[i];
            d = r.next_action_date || '';

            if (r.follow_status === 'Appointment') {
                appt++;
            }

            if (d) {
                if (d < nowDate) {
                    overdue++;
                } else if (d === nowDate) {
                    today++;
                } else {
                    upcoming++;
                }
            }
        }

        setText('badgeOverdue', 'Overdue: ' + overdue);
        setText('badgeToday', 'Today: ' + today);
        setText('badgeAppt', 'Appointments: ' + appt);
        setText('badgeUpcoming', 'Upcoming: ' + upcoming);
    }

    function renderLoading() {
        $wrap.innerHTML =
            '<div class="fu-loading">' +
                '<div>' +
                    '<div class="spinner-border spinner-border-sm me-2" role="status"></div>' +
                    'Loading queue...' +
                '</div>' +
            '</div>';
    }

    function renderEmpty() {
        var selectedText = '';
        if ($tab.options && $tab.selectedIndex >= 0) {
            selectedText = $tab.options[$tab.selectedIndex].text;
        }

        $wrap.innerHTML =
            '<div class="fu-empty">' +
                '<div class="text-center">' +
                    '<div class="fw-semibold mb-1">No follow-up records found</div>' +
                    '<div class="text-muted small">Nothing available for ' + escapeHtml(selectedText) + '.</div>' +
                '</div>' +
            '</div>';
    }

    function formatNextDate(date, time) {
        if (!date) {
            return '-';
        }
        return date + (time ? ' ' + time : '');
    }

    function renderRow(r) {
        var leadId       = r.lead_id;
        var name         = r.company_name || r.customer_name || ('Lead #' + leadId);
        var phone        = r.mobile_no || r.phone_no || '';
        var tel          = phone ? phone.replace(/\s+/g, '') : '';
        var nextLabel    = formatNextDate(r.next_action_date, r.next_action_time);
        var status       = escapeHtml(r.follow_status || '');
        var contact      = r.contact_result ? escapeHtml(r.contact_result) : '';
        var remarks      = (r.remarks || '').replace(/^\s+|\s+$/g, '');
        var remarkShort  = remarks ? escapeHtml(remarks.substring(0, 180)) : '';
        var leadLink     = leadViewBase + leadId;
        var health       = r.health || null;
        var healthHtml   = '';
        var phoneHtml    = '';
        var location     = '';
        var locationHtml = '';
        var callBtn      = '';
        var actionsHtml  = '';
        var prevHtml     = '';
        var isClosed     = (r.follow_status === 'Close');
        var countBtn     = '<button class="btn btn-sm btn-outline-dark" data-history="1" data-lead="' + leadId + '">History (' + (r.followup_count || 0) + ')</button>';

        if (r.suburb) {
            location += r.suburb;
        }
        if (r.state) {
            location += (location ? ' ' : '') + r.state;
        }
        if (r.postcode) {
            location += (location ? ' ' : '') + r.postcode;
        }

        if (health) {
            healthHtml =
                '<span class="badge ' + badgeClass(health.class || '') + '">' +
                    escapeHtml(health.label || '') +
                '</span>';
        }

        if (phone) {
            phoneHtml = '<span><i class="fa fa-phone me-1"></i>' + escapeHtml(phone) + '</span>';
        }

        if (location) {
            locationHtml = '<span><i class="fa fa-location-dot me-1"></i>' + escapeHtml(location) + '</span>';
        }

        if (tel && !isClosed) {
            callBtn =
                '<a class="btn btn-sm btn-outline-success" href="tel:' + escapeHtml(tel) + '">' +
                    '<i class="fa fa-phone me-1"></i>Call' +
                '</a>';
        } else {
            callBtn =
                '<button class="btn btn-sm btn-outline-secondary" disabled>' +
                    '<i class="fa fa-phone me-1"></i>Call' +
                '</button>';
        }

        if (r.previous_history) {
            prevHtml =
                '<div class="fu-prev">' +
                    '<div><strong>Last:</strong> ' + escapeHtml(r.previous_history.follow_status || '') +
                    (r.previous_history.contact_result ? ' / ' + escapeHtml(r.previous_history.contact_result) : '') + '</div>' +
                    (r.previous_history.remarks ? '<div>' + escapeHtml(r.previous_history.remarks).substring(0, 120) + '</div>' : '') +
                '</div>';
        }

        if (isClosed) {
            actionsHtml =
                '<div class="fu-actions d-flex flex-wrap gap-2 mt-3">' +
                    '<button class="btn btn-sm btn-outline-secondary" disabled>Closed</button>' +
                    countBtn +
                    (window.canReopenLead ? '<button class="btn btn-sm btn-warning" data-reopen="1" data-lead="' + leadId + '">Reopen</button>' : '') +
                '</div>';
        } else {
            actionsHtml =
                '<div class="fu-actions d-flex flex-wrap gap-2 mt-3">' +
                    callBtn +
                    countBtn +
                    '<button class="btn btn-sm btn-outline-warning" data-act="no_answer" data-lead="' + leadId + '">No Answer</button>' +
                    '<button class="btn btn-sm btn-outline-secondary" data-act="tomorrow" data-lead="' + leadId + '">Tomorrow</button>' +
                    '<button class="btn btn-sm btn-outline-secondary" data-act="next_week" data-lead="' + leadId + '">Next week</button>' +
                    '<button class="btn btn-sm btn-primary" data-dialog="schedule" data-lead="' + leadId + '">Schedule</button>' +
                    '<button class="btn btn-sm btn-info text-white" data-dialog="appointment" data-lead="' + leadId + '">Appointment</button>' +
                    '<button class="btn btn-sm btn-danger" data-dialog="close" data-lead="' + leadId + '">Close</button>' +
                    '<button class="btn btn-sm btn-outline-primary" data-dialog="reminder" data-lead="' + leadId + '" data-email="' + escapeHtml(r.email || '') + '" data-phone="' + escapeHtml(r.mobile_no || r.phone_no || '') + '"><i class="fa fa-paper-plane me-1"></i>Reminder</button>' +
                '</div>';
        }

        return '' +
            '<div class="fu-card">' +
                '<div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">' +
                    '<div class="flex-grow-1">' +
                        '<div class="d-flex align-items-center gap-2 flex-wrap">' +
                            '<a href="' + escapeHtml(leadLink) + '" target="_blank" class="fu-title text-decoration-none">' +
                                escapeHtml(name) +
                            '</a>' +
                            healthHtml +
                        '</div>' +
                        '<div class="fu-subline mt-1 d-flex flex-wrap gap-3">' +
                            phoneHtml +
                            locationHtml +
                        '</div>' +
                    '</div>' +
                    '<div class="fu-right-status">' +
                        '<div class="fw-semibold">' + status + (contact ? ' / ' + contact : '') + '</div>' +
                        '<div class="text-muted small">' + escapeHtml(nextLabel) + '</div>' +
                    '</div>' +
                '</div>' +
                (remarkShort ? '<div class="fu-remarks">' + remarkShort + '</div>' : '') +
                prevHtml +
                actionsHtml +
            '</div>';
    }

    function loadQueue() {
        if (loading) {
            return;
        }

        loading = true;
        renderLoading();

        var xhr = new XMLHttpRequest();
        var qs = 'q=' + encodeURIComponent($q.value.replace(/^\s+|\s+$/g, '')) +
                 '&tab=' + encodeURIComponent($tab.value || 'today_overdue');

        xhr.open('GET', urlQueueData + '?' + qs, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.onreadystatechange = function () {
            var res, rows, html, i;

            if (xhr.readyState !== 4) {
                return;
            }

            loading = false;

            if (xhr.status !== 200) {
                $count.innerHTML = '0 item(s)';
                $wrap.innerHTML = '<div class="alert alert-danger m-2 mb-0">Unable to load queue.</div>';
                return;
            }

            try {
                res = JSON.parse(xhr.responseText);
            } catch (e) {
                $count.innerHTML = '0 item(s)';
                $wrap.innerHTML = '<div class="alert alert-danger m-2 mb-0">Invalid server response.</div>';
                return;
            }

            setCsrf(res);

            if (!res.ok) {
                $count.innerHTML = '0 item(s)';
                $wrap.innerHTML = '<div class="alert alert-danger m-2 mb-0">' + escapeHtml(res.msg || 'Failed to load queue.') + '</div>';
                return;
            }

            rows = res.rows || [];
            $count.innerHTML = rows.length + ' item(s)';
            updateSummaryBadges(rows);

            if (!rows.length) {
                renderEmpty();
                return;
            }

            html = '';
            for (i = 0; i < rows.length; i++) {
                html += renderRow(rows[i]);
            }
            $wrap.innerHTML = html;
        };

        xhr.send();
    }

    function quickAction(leadId, action, btn) {
        var xhr = new XMLHttpRequest();
        var fd = new FormData();
        var oldHtml = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = 'Updating...';

        fd.append('lead_id', leadId);
        fd.append('action', action);
        fd.append(csrfName, csrfValue);

        xhr.open('POST', urlQuick, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.onreadystatechange = function () {
            var res;

            if (xhr.readyState !== 4) {
                return;
            }

            btn.disabled = false;
            btn.innerHTML = oldHtml;

            if (xhr.status !== 200) {
                $.alert('Unable to process request.');
                return;
            }

            try {
                res = JSON.parse(xhr.responseText);
            } catch (e) {
                $.alert('Invalid server response.');
                return;
            }

            setCsrf(res);

            if (!res.ok) {
                $.alert(res.msg || 'Failed');
                return;
            }

            loadQueue();
        };

        xhr.send(fd);
    }

    var _submitBusy = false;

    function submitDialogForm(data, onSuccess, btnRef) {
        if (_submitBusy) return;
        _submitBusy = true;

        var xhr = new XMLHttpRequest();
        var fd  = new FormData();
        var k;

        for (k in data) {
            if (data.hasOwnProperty(k) && data[k] !== null && data[k] !== undefined) {
                fd.append(k, data[k]);
            }
        }

        fd.append(csrfName, csrfValue);

        if (btnRef) {
            btnRef.disable();
            btnRef.setText('Saving...');
        }

        xhr.open('POST', urlSave, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.onreadystatechange = function () {
            var res;

            if (xhr.readyState !== 4) {
                return;
            }

            _submitBusy = false;

            if (btnRef) {
                btnRef.enable();
                btnRef.setText('Save');
            }

            if (xhr.status !== 200) {
                $.alert('Unable to save follow up.');
                return;
            }

            try {
                res = JSON.parse(xhr.responseText);
            } catch (e) {
                $.alert('Invalid server response.');
                return;
            }

            setCsrf(res);

            if (res.error === 'Yes') {
                if (res.errors) {
                    $.alert(buildErrorText(res.errors));
                } else {
                    $.alert(res.message || 'Failed');
                }
                return;
            }

            if (typeof onSuccess === 'function') {
                onSuccess(res);
            }
        };

        xhr.send(fd);
    }

    function buildErrorText(errors) {
        var txt = '';
        var k;
        for (k in errors) {
            if (errors.hasOwnProperty(k)) {
                txt += errors[k] + '<br>';
            }
        }
        return txt || 'Please check required fields.';
    }

    function debounce(fn, ms) {
        var t = null;
        return function () {
            clearTimeout(t);
            t = setTimeout(function () {
                fn();
            }, ms);
        };
    }

    function getDateAfterDisplay(days) {
        var d = new Date();
        d.setDate(d.getDate() + days);

        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        var dd = ('0' + d.getDate()).slice(-2);
        var mm = months[d.getMonth()];
        var yyyy = d.getFullYear();

        return dd + '-' + mm + '-' + yyyy;
    }

    function initFlatpickr() {
        if (typeof flatpickr === 'undefined') return;

        $body.find('.js-date').each(function () {
            if (this._flatpickr) {
                this._flatpickr.destroy();
            }

            flatpickr(this, {
                dateFormat: 'd-M-Y',
                allowInput: true,
                appendTo: $canvas[0],
                positionElement: this,
                static: false,
                onReady: function (selectedDates, dateStr, instance) {
                    if (instance.calendarContainer) {
                        instance.calendarContainer.style.zIndex = 999999;
                    }
                },
                onOpen: function (selectedDates, dateStr, instance) {
                    if (instance.calendarContainer) {
                        instance.calendarContainer.style.zIndex = 999999;
                    }
                }
            });
        });
    }

    function initTimepicker() {
        if (!$.fn.timepicker) return;

        $body.find('.js-time').each(function () {
            var $el = $(this);

            try {
                if ($el.hasClass('ui-timepicker-input')) {
                    $el.timepicker('remove');
                }
            } catch (e) {}

            $el.removeClass('ui-timepicker-input');
            $el.removeData('timepicker');

            $el.timepicker({
                timeFormat: 'h:i A',
                interval: 12,
                minTime: '07:00am',
                maxTime: '07:00pm',
                dynamic: false,
                dropdown: true,
                scrollbar: true,
                appendTo: $canvas
            });
        });
    }

    function openScheduleDialog(leadId) {
        $.confirm({
            title: 'Schedule Follow-up',
            columnClass: 'medium',
            useBootstrap: true,
            boxWidth: '520px',
            content: '' +
                '<form class="fu-dialog-form">' +
					'<div class="row mb-3">' +
						'<div class="col-4">' +
							'<label class="form-label">Next Follow-up Date</label>' +
							'<input type="text" class="form-control js-date" name="next_action_date" value="' + getDateAfterDisplay(1) + '">' +
						'</div>' +
						'<div class="col-4">' +
							'<label class="form-label">Next Follow-up Time</label>' +
							'<input type="text" class="form-control js-time" name="next_action_time" value="10:00 AM">' +
						'</div>' +
						'<div class="col-4">' +
							'<label class="form-label">Met Status</label>' +
							'<select class="form-select" name="met_status">' +
								'<option value="Yes">Yes</option>' +
								'<option value="No">No</option>' +
							'</select>' +
						'</div>' +
					'</div>'+
                    '<div class="row">' +
						'<div class="col-4">' +
							'<label class="form-label">Contact Result</label>' +
							'<select class="form-select" name="contact_result">' +
								'<option value="">Select</option>' +
								'<option value="Connected">Connected</option>' +
								'<option value="Callback Requested">Callback Requested</option>' +
								'<option value="Busy">Busy</option>' +
							'</select>' +
						'</div>' +
						'<div class="col-8">' +
							'<label class="form-label">Remarks</label>' +
							'<textarea class="form-control" name="remarks" rows="3"></textarea>' +
						'</div>' +
					'</div>'+
                '</form>',
            onContentReady: function () {
                $body = this.$content;
                $canvas = this.$body.closest('.jconfirm');
                initFlatpickr();
                initTimepicker();
            },
            buttons: {
                cancel: function () {},
                save: {
                    text: 'Save',
                    btnClass: 'btn-primary',
                    action: function () {
                        var box = this;
                        var c = box.$content;
                        var data = {
                            lead_id: leadId,
                            follow_status: 'Follow up',
                            next_action_date: c.find('[name="next_action_date"]').val(),
                            next_action_time: c.find('[name="next_action_time"]').val(),
                            met_status: c.find('[name="met_status"]').val(),
                            contact_result: c.find('[name="contact_result"]').val(),
                            priority: c.find('[name="priority"]').val(),
                            remarks: c.find('[name="remarks"]').val()
                        };

                        if (!data.next_action_date || !data.next_action_time) {
                            $.alert('Date and time are required.');
                            return false;
                        }

                        submitDialogForm(data, function () {
                            box.close();
                            loadQueue();
                        }, box.buttons.save);

                        return false;
                    }
                }
            }
        });
    }

    function openAppointmentDialog(leadId) {
        $.confirm({
            title: 'Fix Appointment',
            columnClass: 'medium',
            useBootstrap: true,
            boxWidth: '520px',
            content: '' +
                '<form class="fu-dialog-form">' +
					'<div class="row mb-3">' +
						'<div class="col-4">' +
							'<label class="form-label">Appointment Date</label>' +
							'<input type="text" class="form-control js-date" name="appt_date" value="' + getDateAfterDisplay(1) + '">' +
						'</div>' +
						'<div class="col-4">' +
							'<label class="form-label">Appointment Time</label>' +
							'<input type="text" class="form-control js-time" name="appt_time" value="11:00 AM">' +
						'</div>' +
						'<div class="col-4">' +
							'<label class="form-label">Contact Result</label>' +
							'<select class="form-select" name="contact_result">' +
								'<option value="Connected" selected>Connected</option>' +
								'<option value="Callback Requested">Callback Requested</option>' +
							'</select>' +
						'</div>' +
					'</div>' +
                    '<div class="mb-0">' +
                        '<label class="form-label">Remarks</label>' +
                        '<textarea class="form-control" name="remarks" rows="3">Customer confirmed appointment</textarea>' +
                    '</div>' +
                '</form>',
            onContentReady: function () {
                $body = this.$content;
                $canvas = this.$body.closest('.jconfirm');
                initFlatpickr();
                initTimepicker();
            },
            buttons: {
                cancel: function () {},
                save: {
                    text: 'Save',
                    btnClass: 'btn-primary',
                    action: function () {
                        var box = this;
                        var c = box.$content;
                        var apptDate = c.find('[name="appt_date"]').val();
                        var apptTime = c.find('[name="appt_time"]').val();

                        if (!apptDate || !apptTime) {
                            $.alert('Appointment date and time are required.');
                            return false;
                        }

                        var data = {
                            lead_id: leadId,
                            follow_status: 'Appointment',
                            met_status: 'Yes',
                            contact_result: c.find('[name="contact_result"]').val(),
                            priority: c.find('[name="priority"]').val(),
                            remarks: c.find('[name="remarks"]').val(),
                            appt_date: apptDate,
                            appt_time: apptTime,
                            next_action_date: apptDate,
                            next_action_time: apptTime
                        };

                        submitDialogForm(data, function () {
                            box.close();
                            loadQueue();
                        }, box.buttons.save);

                        return false;
                    }
                }
            }
        });
    }

    function openCloseDialog(leadId) {
        $.confirm({
            title: 'Close Lead',
            columnClass: 'medium',
            useBootstrap: true,
            boxWidth: '520px',
            content: '' +
                '<form class="fu-dialog-form">' +
					'<div class="row">' +
						'<div class="col-4">' +
							'<label class="form-label">Output</label>' +
							'<select class="form-select" name="output">' +
								'<option value="">Select output</option>' +
								'<option value="1">Qualified</option>' +
								'<option value="2">Not Qualified</option>' +
							'</select>' +
						'</div>' +
						'<div class="col-4">' +
							'<label class="form-label">Reason</label>' +
							'<select class="form-select" name="reason">' +
								'<option value="">Select reason</option>' +
							'</select>' +
						'</div>' +
						'<div class="col-4">' +
							'<label class="form-label">Met Status</label>' +
							'<select class="form-select" name="met_status">' +
								'<option value="Yes">Yes</option>' +
								'<option value="No">No</option>' +
							'</select>' +
						'</div>' +
					'</div>' +
                    '<div class="mb-0">' +
                        '<label class="form-label">Remarks</label>' +
                        '<textarea class="form-control" name="remarks" rows="3"></textarea>' +
                    '</div>' +
                    '<div class="alert alert-info mt-3 mb-0 small">' +
                        'Sale can be closed only when quotation/agreement is approved.' +
                    '</div>' +
                '</form>',
            buttons: {
                cancel: function () {},
                save: {
                    text: 'Save',
                    btnClass: 'btn-danger',
                    action: function () {
                        var box = this;
                        var c = box.$content;
                        var data = {
                            lead_id: leadId,
                            follow_status: 'Close',
                            met_status: 'Yes',
                            contact_result: c.find('[name="contact_result"]').val(),
                            output: c.find('[name="output"]').val(),
                            reason: c.find('[name="reason"]').val(),
                            remarks: c.find('[name="remarks"]').val()
                        };

                        if (!data.output || !data.reason) {
                            $.alert('Output and reason are required.');
                            return false;
                        }

                        submitDialogForm(data, function () {
                            box.close();
                            loadQueue();
                        }, box.buttons.save);

                        return false;
                    }
                }
            }
        });
    }

    // ─── Reminder Templates Cache ───
    var _reminderTplsLoaded = false;
    var _emailTpls = [];
    var _smsTpls = [];

    function loadReminderTemplates(cb) {
        if (_reminderTplsLoaded) { cb(); return; }
        $.getJSON(urlReminderTpls, function(res) {
            _emailTpls = res.email_templates || [];
            _smsTpls = res.sms_templates || [];
            _reminderTplsLoaded = true;
            cb();
        });
    }

    var DEFAULT_REMINDER_TPL = 'FOLLOWUP_REMINDER';

    function openReminderDialog(leadId, email, phone) {
        loadReminderTemplates(function() {
            var emailOpts = '<option value="">-- Select email template --</option>';
            _emailTpls.forEach(function(t) {
                var sel = (t.code === DEFAULT_REMINDER_TPL) ? ' selected' : '';
                emailOpts += '<option value="' + escapeHtml(t.code) + '"' + sel + '>' + escapeHtml(t.name) + '</option>';
            });
            var smsOpts = '<option value="">-- Select SMS template --</option>';
            _smsTpls.forEach(function(t) {
                var sel = (t.code === DEFAULT_REMINDER_TPL) ? ' selected' : '';
                smsOpts += '<option value="' + escapeHtml(t.code) + '"' + sel + '>' + escapeHtml(t.name) + '</option>';
            });

            var contactInfo = '';
            if (email) contactInfo += '<span class="badge bg-light text-dark me-2"><i class="fa fa-envelope me-1"></i>' + escapeHtml(email) + '</span>';
            if (phone) contactInfo += '<span class="badge bg-light text-dark"><i class="fa fa-phone me-1"></i>' + escapeHtml(phone) + '</span>';
            if (!email && !phone) contactInfo = '<span class="text-danger small">No email or phone on this lead.</span>';

            var content =
                '<div class="mb-3">' + contactInfo + '</div>' +
                '<div class="mb-3">' +
                    '<label class="form-label fw-semibold small">Send via</label>' +
                    '<div class="d-flex gap-3">' +
                        '<div class="form-check"><input type="radio" name="rm_channel" value="email" id="rmEmail" class="form-check-input" checked><label for="rmEmail" class="form-check-label">Email</label></div>' +
                        '<div class="form-check"><input type="radio" name="rm_channel" value="sms" id="rmSms" class="form-check-input"><label for="rmSms" class="form-check-label">SMS</label></div>' +
                        '<div class="form-check"><input type="radio" name="rm_channel" value="both" id="rmBoth" class="form-check-input"><label for="rmBoth" class="form-check-label">Both</label></div>' +
                    '</div>' +
                '</div>' +
                '<div class="mb-2">' +
                    '<a href="javascript:void(0)" class="small text-muted" id="rmToggleTpl"><i class="fa fa-caret-right me-1" id="rmTplCaret"></i>Change template</a>' +
                '</div>' +
                '<div class="d-none" id="rmTplSection">' +
                    '<div class="mb-3" id="rmEmailTplWrap">' +
                        '<label class="form-label fw-semibold small">Email Template</label>' +
                        '<select class="form-select form-select-sm" id="rmEmailTpl">' + emailOpts + '</select>' +
                    '</div>' +
                    '<div class="mb-3 d-none" id="rmSmsTplWrap">' +
                        '<label class="form-label fw-semibold small">SMS Template</label>' +
                        '<select class="form-select form-select-sm" id="rmSmsTpl">' + smsOpts + '</select>' +
                    '</div>' +
                '</div>';

            $.confirm({
                title: '<i class="fa fa-paper-plane me-2"></i>Send Reminder',
                columnClass: 'medium',
                useBootstrap: true,
                content: content,
                onContentReady: function() {
                    var $c = this.$content;

                    // Channel toggle
                    $c.find('[name="rm_channel"]').on('change', function() {
                        var val = $c.find('[name="rm_channel"]:checked').val();
                        $c.find('#rmEmailTplWrap').toggleClass('d-none', val === 'sms');
                        $c.find('#rmSmsTplWrap').toggleClass('d-none', val === 'email');
                    });

                    // Toggle template section
                    $c.find('#rmToggleTpl').on('click', function() {
                        var $sec = $c.find('#rmTplSection');
                        var $caret = $c.find('#rmTplCaret');
                        $sec.toggleClass('d-none');
                        $caret.toggleClass('fa-caret-right fa-caret-down');
                    });
                },
                buttons: {
                    send: {
                        text: '<i class="fa fa-paper-plane me-1"></i> Send',
                        btnClass: 'btn-primary',
                        action: function() {
                            var box = this;
                            var $c = box.$content;
                            var channel = $c.find('[name="rm_channel"]:checked').val();
                            var emailTpl = $c.find('#rmEmailTpl').val() || '';
                            var smsTpl = $c.find('#rmSmsTpl').val() || '';

                            if ((channel === 'email' || channel === 'both') && !emailTpl) {
                                $.alert('Please select an email template.');
                                return false;
                            }
                            if ((channel === 'sms' || channel === 'both') && !smsTpl) {
                                $.alert('Please select an SMS template.');
                                return false;
                            }

                            var postData = {
                                lead_id: leadId,
                                channel: channel,
                                email_template: emailTpl,
                                sms_template: smsTpl
                            };
                            postData[csrfName] = csrfValue;

                            box.buttons.send.disable();
                            box.buttons.send.setText('<i class="fa fa-spinner fa-spin me-1"></i> Sending...');

                            $.ajax({
                                url: urlReminder,
                                type: 'POST',
                                data: postData,
                                dataType: 'json',
                                success: function(res) {
                                    setCsrf(res);
                                    if (res.ok) {
                                        show_success_alert(res.msg || 'Reminder sent.');
                                        box.close();
                                    } else {
                                        show_error_alert(res.msg || 'Failed to send.');
                                        box.buttons.send.enable();
                                        box.buttons.send.setText('<i class="fa fa-paper-plane me-1"></i> Send');
                                    }
                                },
                                error: function() {
                                    show_error_alert('Request failed.');
                                    box.buttons.send.enable();
                                    box.buttons.send.setText('<i class="fa fa-paper-plane me-1"></i> Send');
                                }
                            });

                            return false;
                        }
                    },
                    cancel: { text: 'Cancel' }
                }
            });
        });
    }

    function openHistoryDialog(leadId) {
        $.confirm({
            title: 'Follow-up History',
            columnClass: 'large',
            content: function () {
                var self = this;
                return $.ajax({
                    url: urlHistory,
                    method: 'GET',
                    dataType: 'json',
                    data: { lead_id: leadId },
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).done(function (res) {
                    setCsrf(res);

                    if (!res.ok) {
                        self.setContent('<div class="text-danger">' + escapeHtml(res.msg || 'Unable to load history') + '</div>');
                        return;
                    }

                    var rows = res.rows || [];
                    if (!rows.length) {
                        self.setContent('<div class="text-muted">No history found.</div>');
                        return;
                    }

                    var html = '<div style="max-height:420px;overflow:auto;">';
                    var i, row;
                    for (i = 0; i < rows.length; i++) {
                        row = rows[i];
                        var outputInfo = '';
                        if (row.output_label) {
                            outputInfo = '<span class="badge ' + (row.output_label === 'Qualified' ? 'bg-success' : 'bg-secondary') + ' me-1" style="font-size:.68rem">' + escapeHtml(row.output_label) + '</span>';
                        }
                        if (row.reason_label) {
                            outputInfo += '<span class="text-muted" style="font-size:.75rem">' + escapeHtml(row.reason_label) + '</span>';
                        }
                        html +=
                            '<div class="border rounded p-2 mb-2">' +
                                '<div><strong>' + escapeHtml(row.follow_status || '') + '</strong>' +
                                (row.contact_result ? ' / ' + escapeHtml(row.contact_result) : '') + '</div>' +
                                '<div class="small text-muted">' + escapeHtml(row.interaction_at || '') + '</div>' +
                                (outputInfo ? '<div class="mt-1">' + outputInfo + '</div>' : '') +
                                (row.remarks ? '<div class="mt-1">' + escapeHtml(row.remarks) + '</div>' : '') +
                                ((row.next_action_date || row.next_action_time) ? '<div class="small mt-1">Next: ' + escapeHtml((row.next_action_date || '') + ' ' + (row.next_action_time || '')) + '</div>' : '') +
                            '</div>';
                    }
                    html += '</div>';

                    self.setContent(html);
                }).fail(function () {
                    self.setContent('<div class="text-danger">Unable to load history.</div>');
                });
            },
            buttons: {
                close: function () {}
            }
        });
    }

    function openReopenDialog(leadId) {
        $.confirm({
            title: 'Reopen Lead',
            content: '' +
                '<form class="fu-dialog-form">' +
                    '<div class="mb-0">' +
                        '<label class="form-label">Reason</label>' +
                        '<textarea class="form-control" name="reopen_reason" rows="3" placeholder="Why are you reopening this lead?"></textarea>' +
                    '</div>' +
                '</form>',
            buttons: {
                cancel: function () {},
                reopen: {
                    text: 'Reopen',
                    btnClass: 'btn-warning',
                    action: function () {
                        var box = this;
                        var reason = box.$content.find('[name="reopen_reason"]').val();

                        var xhr = new XMLHttpRequest();
                        var fd = new FormData();
                        fd.append('lead_id', leadId);
                        fd.append('reopen_reason', reason);
                        fd.append(csrfName, csrfValue);

                        xhr.open('POST', urlReopen, true);
                        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                        xhr.onreadystatechange = function () {
                            var res;
                            if (xhr.readyState !== 4) return;

                            try {
                                res = JSON.parse(xhr.responseText);
                            } catch (e) {
                                $.alert('Invalid server response.');
                                return;
                            }

                            setCsrf(res);

                            if (!res.ok) {
                                $.alert(res.msg || 'Unable to reopen lead.');
                                return;
                            }

                            box.close();
                            loadQueue();
                        };

                        xhr.send(fd);
                        return false;
                    }
                }
            }
        });
    }

    $reload.onclick = function () {
        loadQueue();
    };

    $tab.onchange = function () {
        loadQueue();
    };

    $q.onkeyup = debounce(function () {
        loadQueue();
    }, 350);

    $wrap.onclick = function (e) {
        var target = e.target || e.srcElement;
        var btn = target;

        while (btn && btn !== $wrap) {
            if (btn.tagName && btn.tagName.toLowerCase() === 'button') {
                if (btn.disabled) {
                    return;
                }

                if (btn.getAttribute('data-history')) {
                    openHistoryDialog(btn.getAttribute('data-lead'));
                    return;
                }

                if (btn.getAttribute('data-reopen')) {
                    openReopenDialog(btn.getAttribute('data-lead'));
                    return;
                }

                if (btn.getAttribute('data-act')) {
                    quickAction(btn.getAttribute('data-lead'), btn.getAttribute('data-act'), btn);
                    return;
                }

                if (btn.getAttribute('data-dialog')) {
                    var dialogName = btn.getAttribute('data-dialog');
                    var leadId = btn.getAttribute('data-lead');

                    if (dialogName === 'schedule') {
                        openScheduleDialog(leadId);
                    } else if (dialogName === 'appointment') {
                        openAppointmentDialog(leadId);
                    } else if (dialogName === 'close') {
                        openCloseDialog(leadId);
                    } else if (dialogName === 'reminder') {
                        openReminderDialog(leadId, btn.getAttribute('data-email') || '', btn.getAttribute('data-phone') || '');
                    }
                    return;
                }
            }
            btn = btn.parentNode;
        }
    };

    loadQueue();
	
	$(document).on('change', '[name="output"]', function () {

		const $reason = $('[name="reason"]');
		const output  = $(this).val();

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
	
})();
</script>

<?= $this->endSection(); ?>