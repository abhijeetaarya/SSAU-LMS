<?= $this->extend('template/index'); ?>
<?= $this->section('content'); ?>
<style>
.is-invalid {
  border-color: #dc3545 !important;
  background-color: #fff5f5;
}
.is-valid {
  border-color: #198754 !important;
}
</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<div class="container-xxl py-3">
	<div class="card">
		<div class="card-header d-flex align-items-center justify-content-between">
			<h5 class="mb-0">Import Leads (Excel → Preview → Validate → Import)</h5>
		</div>
		<div class="card-body">
			<form id="importUploadForm" enctype="multipart/form-data">
				<div class="row g-3 align-items-end">
					<div class="col-md-6">
						<label class="form-label">Upload Excel (.xlsx/.xls/.csv)</label>
						<input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
					</div>
					<div class="col-md-3">
						<button class="btn btn-primary" type="submit">Upload & Preview</button>
					</div>
				</div>
			</form>
			<hr class="my-4">
			<div id="importSummary" class="mb-3"></div>
			<div class="table-responsive">
				<table class="table table-bordered table-sm align-middle" id="previewTable" style="display:none;">
					<thead class="table-light">
						<tr>
							<th style="min-width:70px;">Row</th>
							<th style="min-width:150px;">Create date</th>
							<th style="min-width:180px;">Agent</th>
							<th style="min-width:180px;">Lead type</th>
							<th style="min-width:180px;">Lead/Appt</th>
							<th style="min-width:120px;">Title</th>
							<th style="min-width:160px;">First name</th>
							<th style="min-width:160px;">Last name</th>
							<th style="min-width:180px;">Phone No.</th>
							<th style="min-width:180px;">Mobile No.</th>
							<th style="min-width:200px;">Address</th>
							<th style="min-width:140px;">Suburb</th>
							<th style="min-width:110px;">State</th>
							<th style="min-width:110px;">Postcode</th>
							<th style="min-width:180px;">Email</th>
							<th style="min-width:150px;">Electricity bill</th>
							<th style="min-width:150px;">Interaction date</th>
							<th style="min-width:140px;">Interaction time</th>
							<th style="min-width:200px;">Remarks</th>
							<th style="min-width:260px;">Errors</th>
							<th style="min-width:120px;">Status</th>
						</tr>
					</thead>
					<tbody>
					</tbody>
				</table>
			</div>
			<div class="mt-3 d-flex gap-2" id="importActions" style="display:none;">
				<button class="btn btn-warning" id="btnValidate" type="button">Validate</button>
				<button class="btn btn-success" id="btnCommit" type="button" style="display:none;">Import Now</button>
				<button class="btn btn-outline-secondary" id="btnReset" type="button">Reset</button>
			</div>
		</div>
	</div>
</div>
<script>
let importToken = null;
let previewRows = [];
let OPT = {};

const urlValidate = "<?= site_url('leads/import/validate'); ?>";
const urlUpload   = "<?= site_url('leads/import/upload'); ?>";
const urlCommit   = "<?= site_url('leads/import/commit'); ?>";
const urlOptions  = "<?= site_url('leads/import/options'); ?>";

function esc(s){ return $('<div>').text(s ?? '').html(); }

function buildSelect(options, value){
	const arr = options || [];
	let html = `<option value="">Select</option>`;
	arr.forEach(o => {
		const id = (o.id ?? '');
		const name = (o.name ?? '');
		html += `<option value="${esc(id)}" ${String(id)===String(value) ? 'selected':''}>${esc(name)}</option>`;
	});
	return html;
}

function showSummary(total, invalid){
	$('#importSummary').html(`
		<div class="alert ${invalid ? 'alert-warning' : 'alert-success'} mb-0">
		  Total rows: <b>${total}</b> | Invalid: <b>${invalid}</b>
		  ${invalid ? ' — Fix red rows & import.' : ' — All good, you can import now.'}
		</div>`);
}

function applyPickers(){
	flatpickr('.js-date', { altFormat: 'd-M-Y', dateFormat: 'Y-m-d', allowInput: true });
	flatpickr('.js-time', { enableTime: true, noCalendar: true, dateFormat: 'h:i K', allowInput: true });
}

function renderErrors(errors){
	if (!errors || Object.keys(errors).length === 0) {
		return '<span class="text-success">No errors</span>';
	}

	let html = '<ul class="mb-0 ps-3 text-danger small">';
	Object.values(errors).forEach(msg => {
		html += `<li>${esc(msg)}</li>`;
	});
	html += '</ul>';

	return html;
}

function clearRowFieldErrors($tr){
	$tr.find('.js-inp').removeClass('is-invalid is-valid');
	$tr.find('.js-field-error').html('');
}

function highlightRowErrors($tr, errors){
  
	clearRowFieldErrors($tr);

	if (!errors || Object.keys(errors).length === 0) return;

	Object.keys(errors).forEach(field => {
		
		const msg = errors[field];

		// Optional combined errors
		if (field === 'contact') {
			['phone_no','mobile_no','email'].forEach(k => {
				const $inp = $tr.find(`.js-inp[data-k="${k}"]`);
				if ($inp.length) {
					$inp.addClass('is-invalid');
					$inp.closest('td').find('.js-field-error').html(`<div class="text-danger small">${esc(msg)}</div>`);
				}
			});
			return;
		}

		const $inp = $tr.find(`.js-inp[data-k="${field}"]`);
		if ($inp.length) {
			$inp.addClass('is-invalid');
			$inp.closest('td').find('.js-field-error').html(`<div class="text-danger small">${esc(msg)}</div>`);
		}
	});
}

function highlightRowErrors($tr, errors){
	
	$tr.find('.js-inp').removeClass('is-invalid is-valid');
	$tr.find('.js-field-error').html(''); // clear messages

	if (!errors || Object.keys(errors).length === 0) return;

	Object.keys(errors).forEach(field => {
		const msg = errors[field];

		const $inp = $tr.find(`.js-inp[data-k="${field}"]`);
		if ($inp.length) {
			$inp.addClass('is-invalid');
			$inp.closest('td').find('.js-field-error').html(`<div class="text-danger small">${esc(msg)}</div>`);
		}
	});
}

function renderPreview(){
	
	const $t = $('#previewTable');
	const $tb = $t.find('tbody').html('');

	previewRows.forEach((r, idx) => {
		const d = r.data || {};
		const errorHtml = renderErrors(r.errors);

		const tr = `
			<tr data-idx="${idx}" class="${r.valid ? '' : 'table-danger'}">
			<td>${r.row_no}</td>

			<td>
				<input class="form-control form-control-sm js-date js-inp" data-k="create_date" value="${esc(d.create_date||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<select class="form-select form-select-sm js-inp" data-k="rep_id" title="${esc(r.raw?.agent || '')}">
				${buildSelect(OPT.agents, d.rep_id)}
				</select>
				<div class="js-field-error"></div>
				<div class="small text-muted">${esc(r.raw?.agent || '')}</div>
			</td>

			<td>
				<select class="form-select form-select-sm js-inp" data-k="lead_cat" title="${esc(r.raw?.lead_type || '')}">
				${buildSelect(OPT.lead_types, d.lead_cat)}
				</select>
				<div class="js-field-error"></div>
				<div class="small text-muted">${esc(r.raw?.lead_type || '')}</div>
			</td>

			<td>
				<select class="form-select form-select-sm js-inp" data-k="lead_appointment" title="${esc(r.raw?.lead_appointment || '')}">
				${buildSelect(OPT.lead_appointment, d.lead_appointment)}
				</select>
				<div class="js-field-error"></div>
				<div class="small text-muted">${esc(r.raw?.lead_appointment || '')}</div>
			</td>

			<td>
				<select class="form-select form-select-sm js-inp" data-k="title">
				${buildSelect(OPT.titles, d.title)}
				</select>
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="first_name" value="${esc(d.first_name||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="last_name" value="${esc(d.last_name||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="phone_no" value="${esc(d.phone_no||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="mobile_no" value="${esc(d.mobile_no||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="address" value="${esc(d.address||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="suburb" value="${esc(d.suburb||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<select class="form-select form-select-sm js-inp" data-k="state">
				${buildSelect(OPT.states, d.state)}
				</select>
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="postcode" value="${esc(d.postcode||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="email" value="${esc(d.email||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="electricity_bill" value="${esc(d.electricity_bill||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-date js-inp" data-k="interaction_date" value="${esc(d.interaction_date||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-time js-inp" data-k="interaction_time" value="${esc(d.interaction_time||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td>
				<input class="form-control form-control-sm js-inp" data-k="remarks" value="${esc(d.remarks||'')}" />
				<div class="js-field-error"></div>
			</td>

			<td class="js-error-cell">${errorHtml}</td>

			<td class="js-status-cell">
				${r.valid
				? '<span class="badge bg-success">Valid</span>'
				: '<span class="badge bg-danger">Invalid</span>'}
			</td>
		</tr>`;

		const $row = $(tr);
		$tb.append($row);
		
		if (!r.valid) {
			highlightRowErrors($row, r.errors);
		}
	});

	$t.show();
	$('#importActions').show();

	applyPickers();

	const invalid = previewRows.filter(x => !x.valid).length;
	showSummary(previewRows.length, invalid);
	
	$('#btnCommit').hide();
}

function loadOptions(){
	return $.getJSON(urlOptions).then(res => {
		if(res.status !== 'success') throw new Error('Options load failed');
		OPT = res;
	});
}

$(document).on('input change blur', '.js-inp', function(){
	const $el  = $(this);
	const $tr  = $el.closest('tr');
	const idx  = parseInt($tr.data('idx'), 10);
	const key  = $el.data('k');
	const val  = $el.val();

	if (!previewRows[idx]) return;

	previewRows[idx].data[key] = val;

	$el.removeClass('is-invalid').addClass('is-valid');
	$el.closest('td').find('.js-field-error').html('');

	$tr.removeClass('table-danger');
	$tr.find('.js-error-cell').html('<span class="text-muted small">Edited — please Validate again</span>');
	$tr.find('.js-status-cell').html('<span class="badge bg-secondary">Edited</span>');

	$('#btnCommit').hide();
});

$('#btnValidate').on('click', function(){
	
	if(!importToken){
		alert('Please upload file first.');
		return;
	}

	const rowsToSend = previewRows.map(r => ({ row_no: r.row_no, data: r.data, raw: r.raw || {} }));

	const fd = new FormData();
	fd.append('token', importToken);
	fd.append('rows', JSON.stringify(rowsToSend));
	fd.append("<?= csrf_token(); ?>", "<?= csrf_hash(); ?>");

	$('#importSummary').html('<div class="alert alert-info mb-0">Validating... please wait</div>');
	$('#btnCommit').hide();

	$.ajax({
		url: urlValidate,
		method: "POST",
		data: fd,
		processData: false,
		contentType: false,
		dataType: "json",
		success: function(res){
			if(res.status !== 'success'){
				$('#importSummary').html('<div class="alert alert-danger mb-0">'+esc(res.message || 'Validation failed')+'</div>');
				console.log(res);
				return;
			}

			previewRows = res.previewRows || previewRows;

			renderPreview();

			const invalid = previewRows.filter(x => !x.valid).length;

			if(invalid === 0){
				$('#importSummary').html('<div class="alert alert-success mb-0">All rows are valid ✅ You can import now.</div>');
				$('#btnCommit').show();
			} else {
				$('#importSummary').html(`<div class="alert alert-warning mb-0">Found <b>${invalid}</b> invalid rows. Please fix and Validate again.</div>`);
				$('#btnCommit').hide();
			}
		},
		error: function(xhr){
			console.error(xhr.responseText);
			$('#importSummary').html('<div class="alert alert-danger mb-0">Validation failed</div>');
		}
	});
});

$('#importUploadForm').on('submit', function(e){
	
	e.preventDefault();

	const fd = new FormData(this);

	$('#importSummary').html('<div class="alert alert-info mb-0">Uploading & reading file...</div>');

	$.ajax({
		url: urlUpload,
		method: "POST",
		data: fd,
		processData: false,
		contentType: false,
		dataType: "json",
		success: async function(res){
			if(res.status !== 'success'){
				$('#importSummary').html('<div class="alert alert-danger mb-0">'+esc(res.message)+'</div>');
				return;
			}

			try {
				await loadOptions();
			} catch (e) {
				$('#importSummary').html('<div class="alert alert-danger mb-0">Failed to load dropdown options.</div>');
				return;
			}

			importToken = res.token;
			previewRows = res.previewRows || [];
			renderPreview();
		},
		error: function(){
			$('#importSummary').html('<div class="alert alert-danger mb-0">Upload failed</div>');
		}
	});
});

function csrfHeader(){
	return { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') };
}

function cleanStr(v){
	if (v === null || v === undefined) return '';
	v = String(v);

	// Remove NULL bytes + control chars except \t \n \r
	v = v.replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '');

	// Normalize weird unicode
	if (v.normalize) v = v.normalize('NFKC');

	return v.trim();
}

function cleanRows(rows){
	return rows.map(r => {
		const data = {};
		Object.keys(r.data || {}).forEach(k => {
		  const val = r.data[k];
		  data[k] = (typeof val === 'string') ? cleanStr(val) : val;
		});

		return { row_no: r.row_no, data };
	});
}

$('#btnCommit').on('click', function(){
	
	if(!importToken){
		alert('Please upload file first.');
		return;
	}

	const rowsToSend = previewRows.map(r => ({
		row_no: r.row_no,
		data: r.data
	}));

	const fd = new FormData();
	fd.append('token', importToken);
	fd.append('rows', JSON.stringify(rowsToSend));

	fd.append("<?= csrf_token(); ?>", "<?= csrf_hash(); ?>");

	$('#importSummary').html('<div class="alert alert-info mb-0">Importing... please wait</div>');

	$.ajax({
		url: urlCommit,
		method: "POST",
		data: fd,
		processData: false,
		contentType: false,
		dataType: "json",
		success: function(res){
			if(res.status !== 'success'){
				$('#importSummary').html('<div class="alert alert-danger mb-0">'+esc(res.message || 'Error')+'</div>');
				console.log(res);
				return;
			}

			$('#importSummary').html(`
				<div class="alert alert-success mb-0">
				Inserted: <b>${res.inserted}</b> |
				Duplicates skipped: <b>${res.skippedDuplicates}</b> |
				Failed: <b>${res.failedCount}</b>
				</div>`);

			if(res.failedCount > 0){
				console.log('Failed rows:', res.failed);
				alert('Some rows failed validation. Check console for details.');
			}
		},
		error: function(xhr){
			console.error(xhr.responseText);
			$('#importSummary').html('<div class="alert alert-danger mb-0">Import failed</div>');
		}
	});
});

$('#btnReset').on('click', function(){
	importToken = null;
	previewRows = [];
	$('#previewTable').hide().find('tbody').html('');
	$('#importActions').hide();
	$('#importSummary').html('');
	$('#importUploadForm')[0].reset();
});
</script>
<?= $this->endSection(); ?>
