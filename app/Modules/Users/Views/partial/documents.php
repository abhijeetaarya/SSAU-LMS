<link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css">

<style>
/* Card header small badge row */
.doc-topbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:10px;
}
.doc-count-badge{
    font-size:12px;
    border:1px solid #eee;
    background:#f8f9fa;
    color:#111;
    padding:4px 10px;
    border-radius:999px;
}

/* Upload panel */
.upload-panel{
    border: 1px dashed #d0d7de;
    border-radius: 14px;
    background: #fafbfc;
    padding: 10px;
}
.dz-doc{
    border:0 !important;
    background:transparent !important;
    padding:0 !important;
    min-height:auto !important;
}
.dz-doc .dz-message{
    margin:0 !important;
    padding:14px 10px;
    border-radius:12px;
    text-align:center;
    background:#fff;
    border:1px solid #eee;
    cursor:pointer;
}
.dz-doc .dz-message:hover{
    border-color:#ddd;
}

/* Tiles Grid */
.doc-grid{
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap:12px;
    margin-top:12px;
}
.doc-tile{
    position:relative;
    border-radius:14px;
    overflow:hidden;
    background:#fff;
    border:1px solid #eee;
    transition: transform .12s ease, box-shadow .12s ease;
}
.doc-tile:hover{
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(0,0,0,.08);
}
.doc-thumb{
    width:100%;
    height:110px;
    background:#f6f7f9;
    display:flex;
    align-items:center;
    justify-content:center;
}
.doc-thumb img{
    width:100%;
    height:100%;
    object-fit:cover;
}
.doc-meta{
    padding:10px;
}
.doc-name{
    font-size:12px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}
.doc-sub{
    font-size:11px;
    color:#6c757d;
}

/* Badge + Actions overlay */
.doc-badge{
    position:absolute;
    top:8px; left:8px;
    background:#fff;
    border:1px solid #eee;
    border-radius:999px;
    padding:3px 8px;
    font-size:11px;
    z-index:2;
}
/* Darker overlay */
.doc-actions{
    position:absolute;
    inset:0;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    background: rgba(0,0,0,.65); /* darker */
    opacity:0;
    transition: opacity .15s ease;
}
.doc-tile:hover .doc-actions{ opacity:1; }

/* Action buttons – strong contrast */
.action-btn{
    width:40px;
    height:40px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:16px;
    cursor:pointer;

    background:#ffffff;          /* solid background */
    color:#111;                  /* dark icon */
    border:none;
    box-shadow:0 6px 14px rgba(0,0,0,.25);

    transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
}

/* Hover lift */
.action-btn:hover{
    transform: translateY(-2px) scale(1.05);
    box-shadow:0 10px 22px rgba(0,0,0,.35);
}

/* Individual action colors */
.action-btn.preview{
    background:#ffffff;
    color:#0d6efd; /* bootstrap primary */
}
.action-btn.download{
    background:#ffffff;
    color:#198754; /* success */
}
.action-btn.delete{
    background:#ffffff;
    color:#dc3545; /* danger */
}
</style>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-4">
    <?php foreach ($arDocType as $dt): ?>
    <div class="col">
        <div class="card mb-4 shadow-sm">
            <div class="card-body">

                <div class="doc-topbar">
                    <h6 class="mb-0"><?= esc($dt['name']) ?></h6>
                    <span class="doc-count-badge" id="doc-count-badge-<?= (int)$dt['id'] ?>">Loading...</span>
                </div>

                <div class="upload-panel">
                    <form
                        action="<?= site_url('user-profile/documents_post') ?>"
                        class="dropzone dz-doc"
                        id="dz-doc-<?= (int)$dt['id'] ?>"
                        data-doc-type-id="<?= (int)$dt['id'] ?>"
                        data-user_id="<?= (int)$arUserInfo['id'] ?>"
                    >
                        <?= csrf_field() ?>
                        <div class="dz-message">
                            <div class="fw-semibold">Upload <?= esc($dt['name']) ?></div>
                            <div class="small text-muted">Drag & drop or click</div>
                        </div>
                    </form>
                </div>

                <!-- Uploaded tiles grid -->
                <div class="doc-grid" id="uploaded-grid-<?= (int)$dt['id'] ?>">
                    <div class="text-muted small">Loading files...</div>
                </div>

            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Preview Modal (Bootstrap 5) -->
<div class="modal fade" id="docPreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title" id="docPreviewTitle">Preview</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <img id="docPreviewImg" src="" alt="Preview" class="img-fluid rounded d-none">
        <iframe id="docPreviewFrame" src="" class="w-100 d-none" style="height:70vh;border:0;"></iframe>
        <div id="docPreviewFallback" class="text-muted d-none">
          Preview not available. Please download the file.
        </div>
      </div>

      <div class="modal-footer">
        <a href="#" id="docPreviewDownload" class="btn btn-primary" target="_blank">Download / Open</a>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://unpkg.com/dropzone@5/dist/min/dropzone.min.js"></script>

<script>
Dropzone.autoDiscover = false;

function bytesToKB(bytes){ return (bytes/1024).toFixed(1)+' KB'; }
function isImageUrl(url){
  const u = (url||'').toLowerCase();
  return u.match(/\.(jpg|jpeg|png|gif|webp)(\?|$)/);
}
function isPdfUrl(url){
  const u = (url||'').toLowerCase();
  return u.match(/\.pdf(\?|$)/);
}
function fileTypeLabelByUrl(url, name){
  const u = (url||'').toLowerCase();
  const n = (name||'').toLowerCase();
  const v = u || n;

  if (v.includes('.pdf')) return 'PDF';
  if (v.includes('.doc') || v.includes('.docx')) return 'DOC';
  if (v.includes('.xls') || v.includes('.xlsx')) return 'XLS';
  if (v.includes('.png') || v.includes('.jpg') || v.includes('.jpeg') || v.includes('.webp') || v.includes('.gif')) return 'IMG';
  return 'FILE';
}

function loadUploadedFiles(docTypeId, userId) {
  const $grid  = $('#uploaded-grid-' + docTypeId);
  const $badge = $('#doc-count-badge-' + docTypeId);

  $grid.html('<div class="text-muted small">Loading...</div>');

  $.post("<?= site_url('user-profile/documents/list') ?>", {
    doc_type: docTypeId,     // ✅ match your API
    user_id: userId
  }, function(res){

    // If your endpoint returns array directly, handle both
    const files = Array.isArray(res) ? res : (res.files || []);

    $grid.empty();
    $badge.text(files.length ? `Uploaded (${files.length})` : 'Missing');

    if (!files.length) {
      $grid.html(`
        <div class="border rounded-4 p-3 text-muted small" style="grid-column:1/-1;">
          No files uploaded yet.
        </div>
      `);
      return;
    }

    files.forEach(file => {
      const fileUrl  = file.fileurl || '';
      const fileName = file.filename || 'Document';
      const size     = parseInt(file.filesize || 0, 10);

      const thumb = isImageUrl(fileUrl)
        ? `<img src="${fileUrl}" alt="">`
        : `<div class="text-muted">
             <i class="fa ${isPdfUrl(fileUrl) ? 'fa-file-pdf' : 'fa-file-alt'} fa-2x"></i>
           </div>`;

      const label = fileTypeLabelByUrl(fileUrl, fileName);

      $grid.append(`
        <div class="doc-tile">
          <div class="doc-badge">${label}</div>

          <div class="doc-thumb">
            ${thumb}
          </div>

          <div class="doc-meta">
            <div class="doc-name" title="${fileName}">${fileName}</div>
            <div class="doc-sub">${bytesToKB(size)}</div>
          </div>

          <div class="doc-actions">
				<button type="button"
						class="action-btn preview doc-preview"
						data-url="${fileUrl}"
						data-title="${fileName.replaceAll('"','&quot;')}">
					<i class="fa fa-eye"></i>
				</button>

				<a class="action-btn download"
				   href="${fileUrl}"
				   target="_blank"
				   title="Download">
					<i class="fa fa-download"></i>
				</a>

				<button type="button"
						class="action-btn delete delete-doc"
						data-id="${file.id}"
						data-doc-type="${docTypeId}"
						data-user_id="${userId}"
						title="Delete">
					<i class="fa fa-trash"></i>
				</button>
			</div>
        </div>
      `);
    });
  });
}


/* Init each dropzone */
$('.dz-doc').each(function () {
  const docTypeId = $(this).data('doc-type-id');
  const userId    = $(this).data('user_id');

  const dz = new Dropzone(this, {
    paramName: "files",
    uploadMultiple: true,
    parallelUploads: 5,
    maxFilesize: 10,
    timeout: 180000,
    acceptedFiles: ".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx",

    init: function () {
      this.on("sendingmultiple", function (files, xhr, formData) {
        formData.append("doc_type", docTypeId);
        formData.append("user_id", userId);
      });

      this.on("successmultiple", function () {
        loadUploadedFiles(docTypeId, userId);
        this.removeAllFiles(true);
      });

      this.on("errormultiple", function(files, msg){
        console.log(msg);
      });
    }
  });

  // initial load
  loadUploadedFiles(docTypeId, userId);
});

/* Delete */
$(document).on('click', '.delete-doc', function () {
  const id      = $(this).data('id');
  const docType = $(this).data('doc-type');
  const userId  = $(this).data('user_id');

  $.post("<?= site_url('user-profile/documents/delete') ?>", {
    id: id,
    user_id: userId,
    <?= csrf_token() ?>: "<?= csrf_hash() ?>"
  }, function () {
    loadUploadedFiles(docType, userId);
  });
});

/* Preview modal (image + pdf) */
$(document).on('click', '.doc-preview', function () {
  const url   = $(this).data('url');
  const title = $(this).data('title') || 'Preview';

  $('#docPreviewTitle').text(title);

  // reset
  $('#docPreviewImg').addClass('d-none').attr('src', '');
  $('#docPreviewFrame').addClass('d-none').attr('src', '');
  $('#docPreviewFallback').addClass('d-none');
  $('#docPreviewDownload').attr('href', url);

  const u = (url || '').toLowerCase();

  if (u.match(/\.(jpg|jpeg|png|gif|webp)(\?|$)/)) {
    $('#docPreviewImg').removeClass('d-none').attr('src', url);
  } else if (u.match(/\.pdf(\?|$)/)) {
    $('#docPreviewFrame').removeClass('d-none').attr('src', url);
  } else {
    $('#docPreviewFallback').removeClass('d-none');
  }

  new bootstrap.Modal(document.getElementById('docPreviewModal')).show();
});
</script>
