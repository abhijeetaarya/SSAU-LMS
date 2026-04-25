<?php
/**
 * Document Repository (Salesform Section)
 *
 * Expected variables from controller:
 * - $lead_id (int)
 * - $canEdit (bool)  // section write permission (policy->canWriteSection)
 * - $arDocCat (array) // list of doc types: [ ['id'=>int,'name'=>string,'status'=>1], ... ]
 * - $arFiles (array)  // files rows for this lead (already filtered by view permission)
 * - $allowedDocTypesView (int[])   // doc types user can view
 * - $allowedDocTypesUpload (int[]) // doc types user can upload/change-to/share
 * - $allowedDocTypesDelete (int[]) // doc types user can delete/rename
 * - $phptojs (string) // if you already inject baseURL/lead_id/etc.
 */

$leadId = isset($lead_id) ? (int)$lead_id : 0;

// Section write permission
$canWriteSection = !empty($canEdit);
$canEdit         = $canWriteSection; // keep old variable name for template

// Doc types list and permissions
$arDocCat 				= (isset($arDocCat) && is_array($arDocCat)) ? $arDocCat : [];
$arFiles  				= (isset($arFiles) && is_array($arFiles)) ? $arFiles : [];
$requiredDocs		 	= (isset($requiredDocs) && is_array($requiredDocs)) ? $requiredDocs : [];
$requiredDocsByGroup 	= (isset($requiredDocsByGroup) && is_array($requiredDocsByGroup)) ? $requiredDocsByGroup : [];

$allowedDocTypesView   	= (isset($allowedDocTypesView) && is_array($allowedDocTypesView)) ? $allowedDocTypesView : [];
$allowedDocTypesUpload 	= (isset($allowedDocTypesUpload) && is_array($allowedDocTypesUpload)) ? $allowedDocTypesUpload : [];
$allowedDocTypesDelete 	= (isset($allowedDocTypesDelete) && is_array($allowedDocTypesDelete)) ? $allowedDocTypesDelete : [];

// Build docType id => name map
$docTypeName = [];
foreach ($arDocCat as $row) {
    $id = (int)($row['id'] ?? 0);
    $nm = (string)($row['name'] ?? '');
    $st = (int)($row['status'] ?? 1);
    if ($id && $nm && $st === 1) {
        $docTypeName[$id] = $nm;
    }
}

// Prefer fileurl if stored; otherwise build from base + filepath (+filename if needed)
$s3PublicBase = getenv('S3_PUBLIC_BASE_URL') ?: '';
$s3PublicBase = rtrim($s3PublicBase, '/');

// Base URL for AJAX
$baseUrl = rtrim(base_url(), '/');
?>

<div class="sf-section" data-can-edit="<?= $canEdit ? '1' : '0' ?>">
	<div id="document_reposetory" class="docrepo card border shadow-none">
		<div class="sf-section-header">
			<div class="sf-section-title">Document Repository</div>
			<?php if ($canEdit): ?>
			<div class="ms-auto d-flex gap-1">
				<?php if (!empty($allowedDocTypesUpload)): ?>
				<span class="btn btn-xs btn-success upload_document" data-bs-toggle="tooltip" title="Upload a document to the repository">
					<i class="fa fa-upload me-1"></i>Upload
				</span>
				<a href="<?= base_url('salesform-video/lead/'.$leadId.'/webcam') ?>" class="btn btn-xs btn-primary" target="_blank" title="Record webcam video for this lead">
					<i class="fa fa-video-camera me-1"></i>Webcam Video
				</a>
				<a href="<?= base_url('salesform-video/lead/'.$leadId.'/upload') ?>" class="btn btn-xs btn-warning" target="_blank" title="Upload a saved video for this lead">
					<i class="fa fa-film me-1"></i>Upload Video
				</a>
				<a href="<?= base_url('salesform-video/lead/'.$leadId.'/screen') ?>" class="btn btn-xs btn-info" target="_blank" title="Record screen video for this lead">
					<i class="fa fa-desktop me-1"></i>Screen Video
				</a>
				<?php endif; ?>
				<a href="<?= base_url('salesform/image-gallery/'.$leadId) ?>" class="btn btn-xs btn-info" target="_blank" data-bs-toggle="tooltip" title="Open image gallery in new tab">
					<i class="fa fa-image me-1"></i>Gallery
				</a>
				<button class="btn btn-xs btn-outline-secondary" id="refreshDocTable" data-bs-toggle="tooltip" title="Refresh document list">
					<i class="fa fa-rotate"></i>
				</button>
			</div>
			<?php endif; ?>
		</div>
		<?php if ($canEdit && !empty($allowedDocTypesUpload)): ?>
		<div class="sf-doc-upload-panel" id="docUploadPanel" style="display:none">
			<form id="docUploadForm" enctype="multipart/form-data">
				<input type="hidden" name="lead_id" value="<?= $leadId ?>">
				<div class="sf-doc-upload-grid">
					<div class="sf-doc-upload-field">
						<label>Document Type</label>
						<select name="document_type" id="docUploadType" class="form-select form-select-sm">
							<option value="">-- Select --</option>
							<?php
							$uploadableCats = [];
							foreach ($arDocCat as $row) {
								$id = (int)($row['id'] ?? 0);
								if ($id && (int)($row['status'] ?? 1) === 1 && in_array($id, $allowedDocTypesUpload, true)) {
									$uploadableCats[] = $row;
								}
							}
							foreach ($uploadableCats as $dt): ?>
							<option value="<?= $dt['id'] ?>"><?= esc($dt['name']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="sf-doc-upload-field sf-doc-upload-file">
						<label>Files</label>
						<input type="file" name="fileuploads[]" multiple class="form-control form-control-sm" id="docUploadFiles">
					</div>
					<div class="sf-doc-upload-actions">
						<button type="button" class="btn btn-sm btn-primary" id="docUploadSubmit"><i class="fas fa-upload me-1"></i>Upload</button>
						<button type="button" class="btn btn-sm btn-outline-secondary" id="docUploadCancel">Cancel</button>
					</div>
				</div>
				<div id="docUploadProgress" style="display:none">
					<div class="progress" style="height:4px">
						<div class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%"></div>
					</div>
					<div class="sf-doc-upload-status"></div>
				</div>
			</form>
		</div>
		<?php endif; ?>
		<div class="card-body sf-fields">
			<?php if (!empty($requiredDocs)): ?>
			<?php
			$totalReq = count($requiredDocs);
			$doneCount = 0;
			foreach ($requiredDocs as $d) { if (!empty($d['uploaded'])) $doneCount++; }
			$missingCount = $totalReq - $doneCount;
			$groups = $requiredDocsByGroup;
			if (empty($groups) && !empty($requiredDocs)) {
				$chunkSize = max(1, (int)ceil($totalReq / 3));
				$groups = array_chunk($requiredDocs, $chunkSize);
			}
			?>
			<div class="sf-doc-checklist mb-2">
				<div class="sf-doc-checklist-head" data-bs-toggle="collapse" data-bs-target="#reqDocsBody" role="button">
					<span>
						<i class="fas fa-clipboard-check me-1"></i>Required Documents
						<span class="badge rounded-pill <?= $missingCount > 0 ? 'bg-danger' : 'bg-success' ?> ms-1"><?= $doneCount ?>/<?= $totalReq ?></span>
					</span>
					<i class="fas fa-chevron-down sf-doc-chevron"></i>
				</div>
				<div class="collapse" id="reqDocsBody">
					<div class="sf-doc-checklist-body">
						<?php foreach ($groups as $g): ?>
						<div class="sf-doc-checklist-col">
							<?php foreach ($g as $d):
								$catId = (int)($d['cat_id'] ?? 0);
								$isUploaded = !empty($d['uploaded']);
								$cnt = (int)($d['count'] ?? 0);
								$canUploadThisCat = in_array($catId, $allowedDocTypesUpload, true);
							?>
							<div class="sf-doc-req-item <?= $isUploaded ? 'done' : 'missing' ?>"
								data-required-cat="<?= $catId ?>"
								data-required-uploaded="<?= $isUploaded ? '1' : '0' ?>"
								data-can-upload="<?= $canUploadThisCat ? '1' : '0' ?>">
								<i class="fas <?= $isUploaded ? 'fa-check-circle text-success' : 'fa-exclamation-circle text-danger' ?>"></i>
								<span class="sf-doc-req-name"><?= esc($d['name'] ?? '') ?></span>
								<span class="badge rounded-pill <?= $isUploaded ? 'bg-label-success' : 'bg-label-danger' ?>"><?= $isUploaded ? $cnt . ' file' . ($cnt > 1 ? 's' : '') : 'Missing' ?></span>
								<?php if ($canEdit && $canUploadThisCat && !$isUploaded): ?>
								<i class="fas fa-upload sf-doc-req-upload" title="Upload"></i>
								<?php endif; ?>
							</div>
							<?php endforeach; ?>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<div class="mb-2">
				<input type="search" class="form-control form-control-sm docrepo-search" id="docrepoSearch" placeholder="Search files..." style="max-width:260px">
			</div>

			<div class="table-responsive docrepo-tablewrap">
				<table id="doc_table" class="table table-sm align-middle mb-0 sf-doc-tbl">
					<thead>
						<tr>
							<th style="width:36px">#</th>
							<th style="width:36px">
							<?php if ($canEdit): ?>
								<input type="checkbox" id="select_files">
							<?php else: ?>
								—
							<?php endif; ?>
							</th>
							<th>Type</th>
							<th>Filename</th>
							<th style="width:120px">Uploaded By</th>
							<th style="width:140px">Uploaded On</th>
						</tr>
					</thead>
					<tbody id="UploadedFileList">
						<?php if (empty($arFiles)): ?>
						<tr>
							<td colspan="6" class="text-muted">No documents found.</td>
						</tr>
						<?php else: ?>
						<?php $i = 1; foreach ($arFiles as $r): ?>
						<?php
							$fid      = (int)($r['id'] ?? 0);
							$typeId   = (int)($r['doc_type'] ?? 0);
							$fileName = (string)($r['filename'] ?? '');

							// label: prefer pre-joined label else from map
							$typeLabel = (string)($r['doc_type_label'] ?? '');
							if ($typeLabel === '' && $typeId && isset($docTypeName[$typeId])) {
							$typeLabel = $docTypeName[$typeId];
							}
							if ($typeLabel === '') $typeLabel = '—';

							// permissions for this file
							$canUploadThis = in_array($typeId, $allowedDocTypesUpload, true);
							$canDeleteThis = in_array($typeId, $allowedDocTypesDelete, true);
							$canSelectThis = $canEdit && ($canUploadThis || $canDeleteThis);

						// build URL
						$url = '';
						if (!empty($r['fileurl'])) {
							$url = (string)$r['fileurl'];
						} else {
							$fp = (string)($r['filepath'] ?? '');

							// If filepath is URL already
							if ($fp && preg_match('~^https?://~i', $fp)) {
								$url = $fp;
							} elseif ($fp) {
								// some rows store folder only; append filename if needed
								$key = $fp;
								if (substr($key, -1) === '/' || strpos(basename($key), '.') === false) {
									$key = rtrim($key, '/') . '/' . $fileName;
								}
								if ($s3PublicBase) {
									$url = $s3PublicBase . '/' . ltrim($key, '/');
								}
							}
						}

						// uploader label
						$uploader = (string)($r['uploaded_by_name'] ?? '');
						if ($uploader === '') $uploader = (string)($r['uploaded_by'] ?? '—');
						?>

						<tr data-fid="<?= $fid ?>" data-doc_type="<?= $typeId ?>" data-file_name="<?= esc($fileName) ?>">
							<td data-label="S.No."><?= $i++ ?></td>
							
							<td data-label="Select">
							<?php if ($canSelectThis): ?>
							<input type="checkbox"
							name="selected_file[]"
							value="<?= $fid ?>"
							class="select_lead"
							data-doc_type="<?= $typeId ?>"
							data-can-upload="<?= $canUploadThis ? '1' : '0' ?>"
							data-can-delete="<?= $canDeleteThis ? '1' : '0' ?>">
							<?php else: ?>
							—
							<?php endif; ?>
							</td>
							
							<td data-label="Document Type">
							<?php if ($canEdit && $canUploadThis): ?>
							<span class="change_type text-decoration-underline"
							role="button"
							data-doc_type="<?= $typeId ?>"
							data-file_id="<?= $fid ?>">
							<?= esc($typeLabel) ?>
							</span>
							<?php else: ?>
							<?= esc($typeLabel) ?>
							<?php endif; ?>
							</td>

							<td data-label="Filename" class="rename"
							data-lead_id="<?= $leadId ?>"
							data-file_name="<?= esc($fileName) ?>">
							<?php if ($canEdit && $canDeleteThis): ?>
							<button type="button" class="btn btn-xs btn-outline-primary rename_file me-2" title="Rename">
							<i class="fas fa-pencil"></i>
							</button>
							<?php endif; ?>

							<?php if ($url): ?>
							<?php $isVideo = strpos((string)($r['mime_type'] ?? ''), 'video/') === 0 || in_array((string)($r['source_type'] ?? ''), ['webcam', 'upload', 'screen'], true); ?>
							<a href="<?= esc($url) ?>" target="_blank" rel="noopener">
								<?php if ($isVideo): ?><i class="fa fa-play-circle me-1 text-danger"></i><?php endif; ?>
								<?= esc(humanizeFilename($fileName, 30));?>
							</a>
							<?php else: ?>
							<?= esc(humanizeFilename($fileName, 30)) ?>
							<?php endif; ?>
							</td>

							<td data-label="Uploaded By"><?= esc($uploader ?: '—') ?></td>
							<td data-label="Uploaded On">
								<?php
								$dt = $r['uploaded_on'] ?? null;
								echo esc(function_exists('datetime_display') ? datetime_display($dt) : (string)$dt);
								?>
							</td>
						</tr>
						<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<?php if ($canEdit): ?>
				<div id="file_operation" class="docrepo-bulk text-center mt-2"></div>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php if (!empty($phptojs)) echo $phptojs; ?>
<script>
(function(){

	// Unbind previous delegated handlers then rebind fresh
	$(document).off('.docrepo');

	// ---- PHP injected vars (fallbacks) ----
	var canEdit = <?= $canEdit ? 'true' : 'false' ?>;
	var lead_id = (typeof window.lead_id !== 'undefined') ? window.lead_id : <?= (int)$leadId ?>;
	var baseURL = (typeof window.baseURL !== 'undefined') ? window.baseURL : "<?= esc($baseUrl) ?>";

	// Doc types list: [{id,name,status},...]
	var arDocCat = <?= json_encode(array_values($arDocCat)) ?>;

	// Allowed doc types (int arrays)
	var allowedUpload 	= <?= json_encode(array_values($allowedDocTypesUpload)) ?>;
	var allowedDelete 	= <?= json_encode(array_values($allowedDocTypesDelete)) ?>;
	var allowedView 	= <?= json_encode(array_values($allowedDocTypesView)) ?>;

	function normalizeText(s){ return (s || '').toString().toLowerCase(); }

	function inArrayInt(arr, v){
		v = parseInt(v, 10);
		for (var i=0;i<arr.length;i++){
			if (parseInt(arr[i],10) === v) return true;
		}
		return false;
	}

	function getSelectedRows(){
		var rows = [];
		$("input:checkbox[name='selected_file[]']:checked").each(function(){
			rows.push({
				id: $(this).val(),
				doc_type: $(this).attr('data-doc_type') || '0',
				can_upload: $(this).attr('data-can-upload') === '1',
				can_delete: $(this).attr('data-can-delete') === '1'
			});
		});
		return rows;
	}

	function renderBulkActions(){
		if (!canEdit) return;

		var rows = getSelectedRows();
		$("#file_operation").html("");

		if (!rows.length) return;

		var anyDelete = false, anyUpload = false;
		for (var i=0;i<rows.length;i++){
			if (rows[i].can_delete) anyDelete = true;
			if (rows[i].can_upload) anyUpload = true;
		}

		var html = "";
		if (anyDelete){
			html += '<span class="btn btn-xs btn-primary gap-1" id="delete_file"><i class="fa fa-trash"></i> Delete</span>&nbsp;';
		}
		if (anyUpload){
			html += '<span class="btn btn-xs btn-primary gap-1" id="change_multiple_filetype"><i class="fa fa-retweet"></i> Change document type</span>&nbsp;' +
			'<span class="btn btn-xs btn-primary gap-1" id="share_with_customer"><i class="fa fa-share"></i> Add to customer repository</span>';
		}

		$("#file_operation").html(html);
	}

	function reloadSection(){
		// Preferred: Salesform loader
		if (typeof window.loadSection === 'function' && window.SALES && SALES.leadId){
			try{
				if (SALES.cache) SALES.cache['document_reposetory'] = null;
				if (SALES.loaded && SALES.loaded.delete) SALES.loaded.delete('document_reposetory');
			}catch(e){}
			return loadSection('document_reposetory');
		}

		// Fallback: GET section URL
		var url = baseURL + "/salesform/section/" + lead_id + "/document_reposetory";
		$.ajax({
			url: url,
			method: "GET",
			success: function(html){
				if ($("#sec_document_reposetory").length){
					$("#sec_document_reposetory").html(html);
				}else if ($("#document_reposetory").length){
					$("#document_reposetory").closest(".sf-section").replaceWith(html);
				}
			}
		});
	}
	
	function getFilesByCategory(catId){
		catId = parseInt(catId,10);

		var files = [];
		$("#doc_table tbody tr").each(function(){
			var $tr = $(this);
			var docType = parseInt($tr.attr("data-doc_type") || "0", 10);
			if (docType !== catId) return;

			// filename + url (try to read anchor href)
			var fileName = $tr.attr("data-file_name") || "";
			var url = "";
			var $a = $tr.find('td[data-label="Filename"] a');
			if ($a.length) url = $a.attr("href") || "";

			// uploaded on
			var uploadedOn = $tr.find('td[data-label="Uploaded On"]').text() || "";

			files.push({
				name: fileName,
				url: url,
				uploadedOn: uploadedOn
			});
		});

		return files;
	}

	// Inline upload panel helpers
	function openUploadPanel(preselectedCatId){
		var $panel = $('#docUploadPanel');
		$panel.slideDown(150);
		$('#docUploadForm')[0].reset();
		$('#docUploadProgress').hide();
		if(preselectedCatId) $('#docUploadType').val(preselectedCatId);
		$('#docUploadType').focus();
	}

	// Upload button
	$(document).on('click.docrepo', '.upload_document', function(e){
		e.preventDefault();
		if (!canEdit) return;
		if (!allowedUpload || !allowedUpload.length){
			show_error_alert("You don't have permission to upload documents.");
			return;
		}
		openUploadPanel(0);
	});

	// Required doc item click — open upload with preselected type
	$(document).on('click.docrepo', '[data-required-cat]', function(e){
		e.preventDefault();
		if (!canEdit) return;
		var catId = parseInt($(this).attr('data-required-cat'), 10);
		if (!catId || isNaN(catId)) return;
		if (!inArrayInt(allowedUpload, catId)){
			show_error_alert("You don't have permission to upload files for this category.");
			return;
		}
		openUploadPanel(catId);
	});

	// Cancel upload
	$(document).on('click.docrepo', '#docUploadCancel', function(){
		$('#docUploadPanel').slideUp(150);
		$('#docUploadForm')[0].reset();
		$('#docUploadProgress').hide();
	});

	// Submit upload via AJAX with progress
	var _docUploading = false;
	$(document).on('click.docrepo', '#docUploadSubmit', function(){
		if(_docUploading) return;

		var docType = $('#docUploadType').val();
		var files = $('#docUploadFiles')[0].files;
		if(!docType){ $('#docUploadType').addClass('is-invalid').focus(); return; }
		$('#docUploadType').removeClass('is-invalid');
		if(!files.length){ $('#docUploadFiles').addClass('is-invalid').focus(); return; }
		$('#docUploadFiles').removeClass('is-invalid');

		_docUploading = true;
		var fd = new FormData($('#docUploadForm')[0]);
		var $btn = $(this);
		var $prog = $('#docUploadProgress');
		var $bar = $prog.find('.progress-bar');
		var $status = $prog.find('.sf-doc-upload-status');

		$btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Uploading...');
		$prog.show();
		$bar.css('width','0%');
		$status.text('Uploading ' + files.length + ' file(s)...');

		$.ajax({
			type:'POST',
			url: baseURL + '/upload-documents/upload_files',
			data: fd,
			processData:false,
			contentType:false,
			dataType:'json',
			xhr:function(){
				var x = new window.XMLHttpRequest();
				x.upload.addEventListener('progress',function(e){
					if(e.lengthComputable){
						var pct = Math.round((e.loaded/e.total)*100);
						$bar.css('width', pct+'%');
						$status.text('Uploading... '+pct+'%');
					}
				});
				return x;
			},
			success:function(res){
				if(res && typeof res==='object' && typeof refreshCsrfFromResponse==='function') refreshCsrfFromResponse(res);
				$bar.css('width','100%');
				$status.text('Upload complete');
				setTimeout(function(){
					$('#docUploadPanel').slideUp(150);
					$('#docUploadForm')[0].reset();
					$prog.hide();
					reloadSection();
				}, 500);
			},
			error:function(){
				$status.text('Upload failed.');
				if(typeof show_error_alert==='function') show_error_alert('Upload failed.');
			},
			complete:function(){
				_docUploading = false;
				$btn.prop('disabled',false).html('<i class="fas fa-upload me-1"></i>Upload');
			}
		});
	});
	
	// Search filter
	$(document).on("input.docrepo", "#docrepoSearch", function(){
		var q = normalizeText($(this).val());
		$("#doc_table tbody tr").each(function(){
			var t = normalizeText($(this).text());
			$(this).toggle(t.indexOf(q) !== -1);
		});
	});

	// Select all (only selectable rows have checkbox)
	$(document).on("click.docrepo", "#select_files", function(){
		if (!canEdit) return;
		var checked = this.checked;
		$("[name='selected_file[]']").each(function(){
			this.checked = checked;
		});
		renderBulkActions();
	});

	// Single checkbox change
	$(document).on("change.docrepo", "#doc_table [name='selected_file[]']", function(){
		renderBulkActions();
	});

	// Refresh
	$(document).on("click.docrepo", "#refreshDocTable", function(e){
		e.preventDefault();
		reloadSection();
	});

	// Delete (only deletable subset is sent)
	$(document).on("click.docrepo", "#file_operation #delete_file", function(e){
		e.preventDefault();
		if (!canEdit) return;

		var rows = getSelectedRows();
		var deletables = [];
		for (var i=0;i<rows.length;i++){
			if (rows[i].can_delete) deletables.push(rows[i].id);
		}
		if (!deletables.length){
			show_error_alert("You don't have permission to delete selected files.");
			return;
		}

		$.confirm({
			icon: "fa fa-trash",
			theme: "modern",
			closeIcon: true,
			animation: "scale",
			type: "blue",
			title: "Are you sure you want to delete selected files ?",
			content: "",
			buttons: {
				formSubmit: {
					text: "Yes",
					btnClass: "btn-blue",
					action: function(){
						$.ajax({
							type		: "POST",
							url			: baseURL + "/upload-documents/delete_files",
							dataType	: "json",
							data		: { 
								lead_id: lead_id, 
								selecetd_files: deletables 
							},
							success: function(res){
								$("#file_operation").html("");
								if (res && res.error === "No") show_success_alert(res.msg || "Deleted.");
								else show_error_alert((res && res.msg) ? res.msg : "Delete failed.");
								reloadSection();
							},
							error: function(){ 
								show_error_alert("Something went wrong."); 
							}
						});
					}
				},
				cancel: function(){}
			}
		});
	});

	// Share with customer (only upload-permitted subset is sent)
	$(document).on("click.docrepo", "#file_operation #share_with_customer", function(e){
		e.preventDefault();
		if (!canEdit) return;

		var rows = getSelectedRows();
		var shareables = [];
		for (var i=0;i<rows.length;i++){
			if (rows[i].can_upload) shareables.push(rows[i].id);
		}
		if (!shareables.length){
			show_error_alert("You don't have permission to share selected files.");
			return;
		}

		$.confirm({
			icon: "fa fa-share",
			theme: "modern",
			closeIcon: true,
			animation: "scale",
			type: "blue",
			title: "Are you sure you want to share selected files with customer ?",
			content: "",
			buttons: {
				formSubmit: {
					text: "Yes",
					btnClass: "btn-blue",
					action: function(){
						$.ajax({
							type: "POST",
							url: baseURL + "/upload-documents/share_with_customer",
							dataType: "json",
							data: { lead_id: lead_id, selecetd_files: shareables },
							success: function(res){
								$("#file_operation").html("");
								if (res && res.error === "No") show_success_alert(res.msg || "Shared.");
								else show_error_alert((res && res.msg) ? res.msg : "Share failed.");
								reloadSection();
							},
							error: function(){ show_error_alert("Something went wrong."); }
						});
					}
				},
				cancel: function(){}
			}
		});
	});

	// Rename (only if row has rename button; still hard-check by allowedDelete)
	$(document).on("click.docrepo", ".rename_file", function(e){
		e.preventDefault();
		if (!canEdit) return;

		var $tr = $(this).closest("tr");
		var fid = $tr.attr("data-fid");
		var docType = $tr.attr("data-doc_type") || "0";

		if (!inArrayInt(allowedDelete, docType)){
			show_error_alert("You don't have permission to rename this file.");
			return;
		}

		var fileName = $tr.attr("data-file_name") || "";
		var ext = "";
		var dot = fileName.lastIndexOf(".");
		if (dot > -1) ext = fileName.substring(dot + 1);
		var base = (dot > -1) ? fileName.substring(0, dot) : fileName;

		var renameBox = $.confirm({
			title: "Rename file name",
			content:
			'<form action="" id="rename_file_form">' +
				'<div class="form-group">' +
					'<div class="controls">' +
						'<input type="text" name="file_name" value="' + base.replace(/"/g,'&quot;') + '" placeholder="File name" class="form-control"/>' +
					'</div>' +
				'</div>' +
			'</form>',
			columnClass: "medium",
			buttons: {
				formSubmit: {
					text: "Submit",
					btnClass: "btn-blue",
					action: function(){
						var newFileName = this.$content.find('#rename_file_form [name="file_name"]').val();
						if (!newFileName){
							$.alert('Please provide new filename');
							return false;
						}

						$.ajax({
							type: "POST",
							url			: baseURL + "/upload-documents/rename_file",
							dataType	: "json",
							data		: { 
								lead_id: lead_id, 
								fid: fid, 
								file_name: newFileName, 
								extension: ext 
							},
							beforeSend: function(){ 
								if (window.waitingDialog) waitingDialog.show('Processing...'); 
							},
							complete: function(){ 
								if (window.waitingDialog) waitingDialog.hide(); 
							},
							success: function(res){
								if (res && res.error === "No"){
									show_success_alert(res.msg || 'Renamed.');
									renameBox.close();
									reloadSection();
								} else {
									$.alert((res && res.msg) ? res.msg : 'Rename failed.');
								}
							},
							error: function(){ 
								show_error_alert('Something went wrong.'); 
							}
						});

						return false;
					}
				},
				cancel: function(){}
			},
			animation: "scale",
			closeAnimation: "scale",
			backgroundDismiss: false,
			onContentReady: function(){
				var jc = this;
				this.$content.find('form').on('submit', function(ev){
					ev.preventDefault();
					jc.$$formSubmit.trigger('click');
				});
			}
		});
	});

	// Change type (single row)
	$(document).on("click.docrepo", ".change_type", function(e){
		
		e.preventDefault();
		if (!canEdit) return;

		var $tr = $(this).closest('tr');
		var selected_type = $tr.attr('data-doc_type') || "";
		var selected_fid  = $tr.attr('data-fid') || $tr.attr('data-file_id');
		var docType = selected_type || "0";

		if (!inArrayInt(allowedUpload, docType)){
			show_error_alert("You don't have permission to change document type for this file.");
			return;
		}

		var modal = $.confirm({
			title: 'Change document type',
			content:
				'<form id="change_doctype_form">' +
					'<div class="row">' +
						'<div class="col-sm-12">' +
							'<div class="form-group">' +
								'<label class="control-label bold">Select doc type</label>' +
								'<div class="controls">' +
									'<select name="doc_type" class="form-control"></select>' +
								'</div>' +
							'</div>' +
						'</div>' +
					'</div>' +
			'</form>',
			backgroundDismissAnimation: 'glow',
			columnClass: 'small',
			buttons: {
				formSubmit: {
					text: 'Submit',
					btnClass: 'btn-blue',
					action: function(){
						var doc_type = this.$content.find('[name="doc_type"] option:selected').val();
						if (!doc_type){
							show_error_alert('Please select one document type.');
							return false;
						}
						if (!inArrayInt(allowedUpload, doc_type)){
							show_error_alert("You don't have permission for the selected document type.");
							return false;
						}

						$.ajax({
							url		: baseURL + "/upload-documents/update_file_type",
							dataType: 'json',
							type: 'POST',
							data: { 
								lead_id: lead_id, 
								fid: selected_fid, 
								doc_type: doc_type },
							beforeSend: function(){ 
								if (window.waitingDialog) waitingDialog.show('Processing...'); 
							},
							complete: function(){ 
								if (window.waitingDialog) waitingDialog.hide(); 
							},
							success: function(res){
								if (res && res.error === "Yes"){
									show_error_alert(res.msg || 'Update failed.');
								}else{
									show_success_alert((res && res.msg) ? res.msg : 'Updated.');
									modal.close();
									reloadSection();
								}
							},
							error: function(){ show_error_alert('Something went wrong.'); }
						});

						return false;
					}
				},
				cancel: function(){}
			},
			onOpen: function(){
				var $options = "<option value=''>---Select One---</option>";
				for (var i=0;i<arDocCat.length;i++){
					var id = arDocCat[i].id;
					var nm = arDocCat[i].name;
					var st = (typeof arDocCat[i].status !== 'undefined') ? arDocCat[i].status : 1;
					if (parseInt(st,10) !== 1) continue;
					if (!inArrayInt(allowedUpload, id)) continue;
					$options += "<option value='" + id + "' " + (parseInt(selected_type,10) === parseInt(id,10) ? "selected" : "") + ">" + nm + "</option>";
				}
				$('#change_doctype_form [name="doc_type"]').html($options);
			},
			onContentReady: function(){
				var jc = this;
				this.$content.find('form').on('submit', function(ev){
					ev.preventDefault();
					jc.$$formSubmit.trigger('click');
				});
			}
		});
	});

	// Change type (multiple)
	$(document).on("click.docrepo", "#file_operation #change_multiple_filetype", function(e){
		e.preventDefault();
		if (!canEdit) return;

		var rows = getSelectedRows();
		var ids = [];
		for (var i=0;i<rows.length;i++){
			if (rows[i].can_upload) ids.push(rows[i].id);
		}
		if (!ids.length){
			show_error_alert("You don't have permission to change document type for selected files.");
			return;
		}

		var modal = $.confirm({
			title: 'Change document type',
			content:
			'<form id="change_doctype_form_multi">' +
				'<div class="row">' +
					'<div class="col-sm-12">' +
						'<div class="form-group">' +
							'<label class="control-label bold">Select doc type</label>' +
							'<div class="controls">' +
								'<select name="doc_type" class="form-control"></select>' +
							'</div>' +
						'</div>' +
					'</div>' +
				'</div>' +
			'</form>',
			backgroundDismissAnimation: 'glow',
			columnClass: 'small',
			buttons: {
				formSubmit: {
					text: 'Submit',
					btnClass: 'btn-blue',
					action: function(){
						var doc_type = this.$content.find('[name="doc_type"] option:selected').val();
						if (!doc_type){
							$.alert('Please select one document type.');
							return false;
						}
						if (!inArrayInt(allowedUpload, doc_type)){
							show_error_alert("You don't have permission for the selected document type.");
							return false;
						}

						$.ajax({
							url			: baseURL + "/upload-documents/update_file_type",
							dataType	: 'json',
							type		: 'POST',
							data		: { 
								lead_id: lead_id, 
								fid: ids, 
								doc_type: doc_type 
							},
							beforeSend: function(){ 
								if (window.waitingDialog) waitingDialog.show('Processing...'); 
							},
							complete: function(){ 
								if (window.waitingDialog) waitingDialog.hide(); 
							},
							success: function(res){
								if (res && res.error === "Yes"){
									$.alert(res.msg || 'Update failed.');
								}else{
									modal.close();
									reloadSection();
								}
							},
							error: function(){ show_error_alert('Something went wrong.'); }
						});

						return false;
					}
				},
				cancel: function(){}
			},
			onOpen: function(){
				var $options = "<option value=''>---Select One---</option>";
				for (var i=0;i<arDocCat.length;i++){
					var id = arDocCat[i].id;
					var nm = arDocCat[i].name;
					var st = (typeof arDocCat[i].status !== 'undefined') ? arDocCat[i].status : 1;
					if (parseInt(st,10) !== 1) continue;
					if (!inArrayInt(allowedUpload, id)) continue;
					$options += "<option value='" + id + "'>" + nm + "</option>";
				}
				$('#change_doctype_form_multi [name="doc_type"]').html($options);
			},
			onContentReady: function(){
				var jc = this;
				this.$content.find('form').on('submit', function(ev){
					ev.preventDefault();
					jc.$$formSubmit.trigger('click');
				});
			}
		});
	});

})();
</script>
