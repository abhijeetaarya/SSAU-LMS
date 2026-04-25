<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<?php $osEnabled = (($appConfig->opensolar_integrated ?? '') === 'Yes'); ?>

<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') ?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>" />

<style>
.pt th { font-size:.72rem; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:.3px; white-space:nowrap; }
.pt td { font-size:.8rem; vertical-align:middle; }
.status-dot { width:8px; height:8px; border-radius:50%; display:inline-block; margin-right:4px; }
.status-dot.on { background:#12b76a; }
.status-dot.off { background:#f04438; }
.doc-pill { display:inline-block; padding:1px 7px; border-radius:10px; font-size:.65rem; font-weight:600; margin:1px; text-decoration:none; }
.doc-pill-w { background:#eff8ff; color:#175cd3; }
.doc-pill-d { background:#f0fdf4; color:#15803d; }
.doc-pill-m { background:#fefce8; color:#854d0e; }
.doc-pill-c { background:#fdf4ff; color:#7e22ce; }
.doc-pill-p { background:#fef3f2; color:#b42318; }
.act-icon { width:26px; height:26px; border-radius:5px; display:inline-flex; align-items:center; justify-content:center; font-size:.7rem; border:1px solid #e5e7eb; background:#fff; color:#475467; cursor:pointer; transition:all .12s; text-decoration:none; }
.act-icon:hover { background:#f2f4f7; color:#101828; }
.act-icon.act-orange { color:#b54708; border-color:#fef08a; }
.act-icon.act-orange:hover { background:#fefce8; }
.mfr-field label { font-size:.78rem; font-weight:500; color:#475467; margin-bottom:4px; }
.dep-badge { display:inline-flex; align-items:center; gap:3px; padding:2px 8px; border-radius:12px; font-size:.65rem; font-weight:600; background:#eff8ff; color:#175cd3; border:1px solid #b2ddff; cursor:pointer; transition:all .12s; }
.dep-badge:hover { background:#dbeafe; }
.dep-badge .dep-count { background:#175cd3; color:#fff; border-radius:50%; width:16px; height:16px; display:inline-flex; align-items:center; justify-content:center; font-size:.6rem; }
.dep-list { font-size:.78rem; }
.dep-list .dep-item { padding:6px 0; border-bottom:1px solid #f2f4f7; display:flex; align-items:center; gap:6px; }
.dep-list .dep-item:last-child { border:none; }
.dep-list .dep-type { font-size:.65rem; font-weight:600; padding:1px 6px; border-radius:8px; }
.dep-list .dep-type-req { background:#fef3f2; color:#b42318; }
.dep-list .dep-type-opt { background:#eff8ff; color:#175cd3; }
/* Context menu */
.ctx-menu { position:relative; display:inline-block; }
.ctx-btn { width:28px; height:28px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; font-size:.75rem; border:1px solid #e5e7eb; background:#fff; color:#475467; cursor:pointer; transition:all .12s; }
.ctx-btn:hover, .ctx-btn.active { background:#f2f4f7; color:#101828; }
.ctx-drop { display:none; position:absolute; right:0; top:100%; margin-top:4px; min-width:160px; background:#fff; border:1px solid #e5e7eb; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,.1); z-index:100; padding:4px 0; }
.ctx-drop.show { display:block; }
.ctx-drop .ctx-item { display:flex; align-items:center; gap:8px; padding:7px 12px; font-size:.78rem; color:#344054; cursor:pointer; transition:background .1s; white-space:nowrap; border:none; background:none; width:100%; text-align:left; }
.ctx-drop .ctx-item:hover { background:#f9fafb; }
.ctx-drop .ctx-item i { width:14px; text-align:center; font-size:.72rem; }
.ctx-drop .ctx-item.ctx-green i { color:#15803d; }
.ctx-drop .ctx-item.ctx-blue i { color:#175cd3; }
.ctx-drop .ctx-item.ctx-orange i { color:#b54708; }
.ctx-drop .ctx-item.ctx-red i { color:#b42318; }
.ctx-drop .ctx-sep { height:1px; background:#f2f4f7; margin:4px 0; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

	<!-- Header -->
	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
		<div>
			<h5 class="mb-0 fw-bold"><?= esc($title) ?></h5>
		</div>
		<div class="d-flex gap-2 flex-wrap">
			<a href="<?= base_url('master/product/brands') ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:6px">
				<i class="fas fa-tag me-1"></i> Brands
			</a>
			<a href="<?= base_url('master/product/add-manually') ?>" class="btn btn-sm btn-outline-primary" style="border-radius:6px">
				<i class="fas fa-plus me-1"></i> Add Manually
			</a>
			<?php if ($osEnabled): ?>
			<a href="<?= base_url('master/product/import-from-opensolar') ?>" class="btn btn-sm btn-primary" style="border-radius:6px">
				<i class="fas fa-cloud-download-alt me-1"></i> OpenSolar
			</a>
			<?php endif; ?>
		</div>
	</div>

	<!-- Table -->
	<div class="card" style="border:1px solid #e5e7eb; border-radius:.5rem; overflow:hidden">
		<div class="table-responsive">
			<table class="table mb-0 pt" id="productTable" style="width:100%">
				<thead>
					<tr>
						<th style="width:36px">#</th>
						<th>Product</th>
						<th>Brand</th>
						<th>Size</th>
						<th>Model</th>
						<?php if ($osEnabled): ?><th>OpenSolar</th><?php endif; ?>
						<th>Warranty</th>
						<th>Docs</th>
						<th style="width:50px" class="no-sort"></th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>
		</div>
	</div>
</div>

<!-- Manufacturer Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="mfrOffcanvas" style="width:380px;max-width:100vw">
	<div class="offcanvas-header py-3" style="background:#f9fafb;border-bottom:1px solid #e5e7eb">
		<div>
			<h6 class="offcanvas-title fw-bold mb-0">Manufacturer Details</h6>
			<small class="text-muted" id="mfrBrandLabel"></small>
		</div>
		<button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
	</div>
	<div class="offcanvas-body">
		<input type="hidden" id="mfrPbid">
		<div style="padding:8px 12px;background:#f9fafb;border-radius:8px;margin-bottom:12px;font-size:.78rem">
			<div class="d-flex justify-content-between mb-1"><span class="text-muted"><i class="fas fa-globe me-1"></i>URL</span><span id="mfrCurrentUrl" style="color:#101828;font-weight:500">-</span></div>
			<div class="d-flex justify-content-between"><span class="text-muted"><i class="fas fa-phone-alt me-1"></i>Phone</span><span id="mfrCurrentPhone" style="color:#101828;font-weight:500">-</span></div>
		</div>
		<div class="mfr-field mb-3">
			<label><i class="fas fa-globe me-1 text-primary"></i> Manufacturer URL</label>
			<input type="url" class="form-control" id="mfrUrl" placeholder="https://www.manufacturer.com">
		</div>
		<div class="mfr-field mb-4">
			<label><i class="fas fa-phone-alt me-1 text-success"></i> Contact Number</label>
			<input type="text" class="form-control" id="mfrPhone" placeholder="1300 xxx xxx">
		</div>
		<button class="btn btn-primary w-100" id="mfrSaveBtn" style="border-radius:8px;padding:10px"><i class="fas fa-save me-1"></i> Save</button>
	</div>
</div>

<!-- Generic Offcanvas (dependency etc.) -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="false" tabindex="-1"
     id="offcanvasScroll" style="width:75%;max-width:100vw">
	<div class="offcanvas-header" style="background-color:lightgray;">
		<h5 id="offcanvasScrollLabel" class="offcanvas-title"></h5>
		<button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"></button>
	</div>
	<div class="offcanvas-body my-auto mx-0 flex-grow-0">
		<div id="offcanvas_body"></div>
		<div class="card-body" style="text-align:center;">
			<button type="submit" class="btn btn-primary me-3" id="offcanvas_submit">Submit</button>
			<button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
		</div>
	</div>
</div>

<!-- Dependency Modal -->
<div class="modal fade" id="depModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content" style="border-radius:12px;overflow:hidden">
	<div class="modal-header py-2" style="background:#f9fafb;border-bottom:1px solid #e5e7eb">
		<div>
			<h6 class="modal-title fw-bold mb-0"><i class="fas fa-link me-1 text-primary"></i> Dependencies</h6>
			<small class="text-muted" id="depModalTitle"></small>
		</div>
		<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
	</div>
	<div class="modal-body" id="depModalList" style="max-height:400px;overflow:auto">
		<div class="text-muted text-center py-3">Loading...</div>
	</div>
</div></div></div>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') ?>"></script>
<script src="<?= base_url('public/assets/js/AppOffcanvas.js') ?>"></script>
<script>
$(function(){
	const dataUrl   = '<?= site_url("master/product/product-data") ?>';
	const osEnabled = <?= $osEnabled ? 'true' : 'false' ?>;
	const docColors = {Warranty:'doc-pill-w',Datasheet:'doc-pill-d',Manual:'doc-pill-m',Certificate:'doc-pill-c','Product image':'doc-pill-p'};

	// Store rows for dependency lookups
	let allRowData = [];

	// ── Build DataTable columns ──
	const columns = [
		{ data:null, orderable:false, searchable:false, className:'text-muted', render:function(d,t,r,m){ return m.row + m.settings._iDisplayStart + 1; }},
		{ data:'product', render:function(d,t,r){
			if(t!=='display') return d||'';
			const active = parseInt(r.model_status)===1;
			return '<span class="status-dot '+(active?'on':'off')+'"></span><span style="font-size:.75rem;font-weight:500">'+escHtml(d||'')+'</span>';
		}},
		{ data:'brand', render:function(d,t,r){
			if(t!=='display') return d||'';
			const mUrl = escHtml(r.manufacturer_url||'');
			const mPhone = escHtml(r.manufacturer_contact_no||'');
			return '<span class="fw-semibold">'+escHtml(d||'')+'</span>'+
				' <button class="act-icon act-orange ms-1 edit-manufacturer" data-pbid="'+r.pbid+'" data-brand="'+escHtml(d||'')+'" data-url="'+mUrl+'" data-phone="'+mPhone+'" title="Manufacturer"><i class="fas fa-industry"></i></button>';
		}},
		{ data:'size', render:function(d,t,r){
			return escHtml((d||'')+' '+(r.product_unit||''));
		}},
		{ data:'model', render:function(d,t,r){
			if(t!=='display') return d||'';
			const depCount = parseInt(r.dep_count)||0;
			let depBadge = '';
			if(depCount>0){
				depBadge = ' <span class="dep-badge show-deps" data-pmid="'+r.pmid+'" data-brand="'+escHtml(r.brand||'')+'" data-model="'+escHtml(d||'')+'"><i class="fas fa-link" style="font-size:.6rem"></i> <span class="dep-count">'+depCount+'</span></span>';
			}
			return '<div>'+escHtml(d||'')+depBadge+'</div>';
		}},
	];

	if(osEnabled){
		columns.push({ data:'open_solar_model', render:function(d){ return escHtml(d||'-'); }});
	}

	columns.push(
		{ data:'warranty_statement', render:function(d){ return '<span style="font-size:.72rem">'+escHtml(d||'-')+'</span>'; }},
		{ data:null, orderable:false, searchable:false, render:function(d,t,r){
			if(t!=='display') return '';
			let html = '';
			(r.docs||[]).forEach(function(doc){
				const cls = docColors[doc.doc_type]||'doc-pill-w';
				html += '<a href="'+escHtml(doc.fileurl)+'" target="_blank" class="doc-pill '+cls+'">'+escHtml(doc.doc_type)+'</a>';
			});
			return html || '<span class="text-muted" style="font-size:.7rem">-</span>';
		}},
		{ data:null, orderable:false, searchable:false, className:'text-center', render:function(d,t,r){
			if(t!=='display') return '';
			const active = parseInt(r.model_status)===1;
			return '<div class="ctx-menu">'+
				'<button class="ctx-btn ctx-toggle" type="button"><i class="fas fa-ellipsis-v"></i></button>'+
				'<div class="ctx-drop">'+
					'<button class="ctx-item ctx-blue upload-doc" data-pmid="'+r.pmid+'"><i class="fas fa-cloud-upload-alt"></i> Upload Document</button>'+
					'<button class="ctx-item ctx-orange manage-dep" data-pid="'+r.pid+'" data-pmid="'+r.pmid+'"><i class="fas fa-sitemap"></i> Dependencies</button>'+
					'<div class="ctx-sep"></div>'+
					'<button class="ctx-item '+(active?'ctx-red':'ctx-green')+' toggle-status" data-pid="'+r.pid+'" data-pbid="'+r.pbid+'" data-psid="'+r.psid+'" data-pmid="'+r.pmid+'" data-status="'+r.model_status+'"><i class="fas fa-'+(active?'toggle-off':'toggle-on')+'"></i> '+(active?'Deactivate':'Activate')+'</button>'+
				'</div>'+
			'</div>';
		}}
	);

	// ── Init DataTable ──
	const dt = $('#productTable').DataTable({
		processing: true,
		ajax: {
			url: dataUrl,
			type: 'POST',
			data: function(d){
				d[csrfName] = csrfHash;
			},
			dataFilter: function(raw){
				const res = JSON.parse(raw);
				csrfHash = res.csrf_token_value;
				allRowData = res.rows || [];
				return JSON.stringify({ data: allRowData });
			}
		},
		columns: columns,
		order: [[2,'asc'],[4,'asc']],
		pageLength: 25,
		lengthMenu: [10,25,50,100],
		language: {
			emptyTable: '<i class="fas fa-box-open fa-2x d-block mb-2" style="opacity:.3"></i>No products found',
			zeroRecords: 'No matching products.',
			processing: '<span class="spinner-border spinner-border-sm me-2"></span>Loading...',
			info: 'Showing _START_ to _END_ of _TOTAL_ products',
			infoEmpty: '0 products',
			infoFiltered: '(filtered from _MAX_ total)',
		},
		columnDefs: [
			{ targets:'no-sort', orderable:false }
		],
		responsive: true,
		dom: '<"d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"lf>rt<"d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3"ip>',
	});

	function reloadTable(){
		dt.ajax.reload(null, false);
	}

	// ── Context Menu ──
	$(document).on('click', '.ctx-toggle', function(e){
		e.stopPropagation();
		const $drop = $(this).next('.ctx-drop');
		$('.ctx-drop.show').not($drop).removeClass('show');
		$drop.toggleClass('show');
	});
	$(document).on('click', function(){ $('.ctx-drop.show').removeClass('show'); });
	$(document).on('click', '.ctx-drop .ctx-item', function(){ $('.ctx-drop.show').removeClass('show'); });

	// ── Manufacturer Offcanvas ──
	const mfrOC = new bootstrap.Offcanvas('#mfrOffcanvas');
	$(document).on('click', '.edit-manufacturer', function(e){
		e.preventDefault(); e.stopPropagation();
		const $b = $(this);
		$('#mfrPbid').val($b.data('pbid'));
		$('#mfrBrandLabel').text($b.data('brand'));
		$('#mfrUrl').val($b.data('url'));
		$('#mfrPhone').val($b.data('phone'));
		$('#mfrCurrentUrl').text($b.data('url') || '-');
		$('#mfrCurrentPhone').text($b.data('phone') || '-');
		mfrOC.show();
	});
	$('#mfrSaveBtn').on('click', function(){
		const $btn = $(this).prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
		appAjax({
			url: '<?= site_url("master/product/brand-save") ?>',
			data: { id:$('#mfrPbid').val(), brand:$('#mfrBrandLabel').text(), manufacturer_url:$('#mfrUrl').val(), manufacturer_contact_no:$('#mfrPhone').val() },
			onSuccess: function(res){
				$btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i> Save');
				if(res.error === 'No'){ show_success_alert('Saved', res.message); mfrOC.hide(); reloadTable(); }
				else showAjaxError('Error', res.message);
			}
		});
	});

	// ── Upload Document ──
	$(document).on('click', '.upload-doc', function(e){
		e.preventDefault();
		const pmid = $(this).data('pmid');
		$.confirm({
			title:'Upload Document', columnClass:'small',
			content:
				'<form id="upload_form" enctype="multipart/form-data"><?= csrf_field() ?>'+
				'<div class="mb-3"><label class="form-label">Type</label><select name="document_type" class="form-select form-select-sm">'+
				'<option value="">-- Select --</option><option value="Warranty">Warranty</option><option value="Datasheet">Datasheet</option><option value="Manual">Manual</option><option value="Certificate">Certificate</option><option value="Product image">Product image</option>'+
				'</select></div>'+
				'<div class="mb-3"><label class="form-label">File(s)</label><input type="hidden" name="pmid" value="'+pmid+'"><input type="file" name="fileuploads[]" multiple class="form-control form-control-sm"></div></form>',
			buttons: {
				upload:{ text:'Upload', btnClass:'btn-primary', action:function(){
					const $c = this.$content;
					if(!$c.find('[name="document_type"]').val()){ $.alert('Select type'); return false; }
					if(!$c.find('[name="fileuploads[]"]')[0].files.length){ $.alert('Select file'); return false; }
					this.buttons.upload.disable(); this.buttons.upload.setText('Uploading...');
					const box = this;
					$.ajax({ url:"<?= base_url('master/product/upload_action') ?>", type:'POST', data:new FormData($c.find('#upload_form')[0]), processData:false, contentType:false, dataType:'json',
						success:r=>{ if(r?.error==='No'){ reloadTable(); box.close(); } else { $.alert(r?.message||'Failed'); box.buttons.upload.enable(); box.buttons.upload.setText('Upload'); }}
					});
					return false;
				}}, cancel:function(){}
			}
		});
	});

	// ── Toggle Status ──
	$(document).on('click', '.toggle-status', function(e){
		e.preventDefault();
		const $b = $(this);
		$.confirm({
			title:'Change status?', closeIcon:true,
			buttons: { yes:{ btnClass:'btn-primary', action:function(){
				appAjax({ url:"<?= site_url('master/product/change_status') ?>",
					data:{ pid:$b.data('pid'), pbid:$b.data('pbid'), psid:$b.data('psid'), pmid:$b.data('pmid'), status:$b.data('status'), parameter:'model_status' },
					onSuccess:function(){ reloadTable(); }
				});
			}}, cancel:function(){}}
		});
	});

	// ── Manage Dependency ──
	$(document).on('click', '.manage-dep', function(e){
		e.preventDefault();
		const postData = { pid:$(this).data('pid'), pmid:$(this).data('pmid') };
		postData[csrfName] = csrfHash;
		AppOffcanvas.open({
			title:'Manage Dependency Rules',
			url:"<?= base_url('master/product/product-dependency') ?>",
			method:'POST',
			postData: postData,
			size:'75%',
			onLoaded:function(){ window.__appOffcanvasBeforeSubmit = function($f){ $f.find('.selected_models option').prop('selected',true); }; }
		});
	});

	// ── Show Dependencies ──
	$(document).on('click', '.show-deps', function(e){
		e.preventDefault(); e.stopPropagation();
		const pmid  = $(this).data('pmid');
		const brand = $(this).data('brand');
		const model = $(this).data('model');

		const row = allRowData.find(r => r.pmid == pmid);
		const deps = (row && row.deps) ? row.deps : [];

		$('#depModalTitle').text(brand + ' - ' + model);
		const $list = $('#depModalList');

		if(!deps.length){
			$list.html('<div class="text-muted text-center py-3">No dependencies defined</div>');
		} else {
			let html = '<div class="dep-list">';
			deps.forEach(d => {
				const req = parseInt(d.is_required) ? 'Required' : 'Optional';
				const reqCls = parseInt(d.is_required) ? 'dep-type-req' : 'dep-type-opt';
				html += '<div class="dep-item">'+
					'<span class="dep-type '+reqCls+'">'+req+'</span>'+
					'<div>'+
						'<strong>'+escHtml(d.child_product||'?')+'</strong>'+
						'<span class="text-muted mx-1">&rsaquo;</span>'+
						escHtml(d.child_brand||'-')+' / '+escHtml(d.child_model||'-')+
						(d.child_size ? '<span class="text-muted ms-1">('+escHtml(d.child_size)+')</span>' : '')+
					'</div>'+
				'</div>';
			});
			html += '</div>';
			$list.html(html);
		}

		new bootstrap.Modal('#depModal').show();
	});
});
</script>

<?= $this->endSection() ?>
