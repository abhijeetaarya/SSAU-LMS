<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
/* ===== Thumbnail cards ===== */
.iq-file-manager { border: 1px solid #ddd; box-shadow: 0 0 5px rgba(0,0,0,0.15); border-radius: 10px; overflow: hidden; }
.iq-file-manager a { display:block; text-align:center; }
.iq-file-manager a img { height: 90px; object-fit: contain; width: 100%; }
.card-text {
  background-color: #f5f5f5;
  white-space: normal;
  margin-left: -13px;
  margin-right: -13px;
  padding: 10px;
  border-top: 1px solid #e5e5e5;
}

.small-muted { font-size: 11px; color: #666; }
.thumb-actions .btn { font-size: 11px; padding: 2px 7px; }
.file-name { font-size: 11px; color: #111; word-break: break-word; margin-top: 6px; }
.folder-title { font-weight: 600; }
.folder-sub { font-size: 11px; color: #777; }

/* ===== Viewer.js folder header overlay (inside modal) =====
   Use fixed so it always stays visible even if viewer layout changes */
.viewer-folderbar{
  position: fixed;
  top: 12px;
  left: 50%;
  transform: translateX(-50%);
  max-width: 85vw;
  background: rgba(0,0,0,0.60);
  color: #fff;
  padding: 7px 12px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  z-index: 2147483647; /* super high */
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  pointer-events: none;
}
</style>

<!-- Viewer.js -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.11.6/viewer.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.11.6/viewer.min.js"></script>

<div class="container-fluid pb-0" id="page_layout">
  <div class="row">
    <div class="col-12">
      <div class="card" style="margin-left:25px;margin-right:25px;">
        <div class="card-body">

          <div class="d-flex justify-content-between align-items-center flex-wrap mb-2 gap-3">
            <div>
              <h5 class="mb-1">Image Gallery</h5>
              <div class="text-muted small">
                Lead #<?= (int)$leadId ?>
              </div>
            </div>
            <div class="text-muted small" id="countInfo"></div>
          </div>

          <div id="msgBox"></div>

          <div class="table-responsive rounded">
            <table class="table table-sm table-bordered align-middle">
              <thead>
                <tr>
                  <th scope="col" colspan="4">Images</th>
                </tr>
              </thead>
              <tbody id="galleryTbody">
                <tr>
                  <td colspan="4" class="text-muted">Loading...</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="row sale_form_bottom_navbar mt-3">
            <div class="col-sm-12">
              <div class="text-center">
                <a href="<?= esc(site_url('salesform/'.$leadId)) ?>" class="btn btn-warning me-1">Back</a>
                <a href="#" class="btn btn-danger me-1" onclick="history.back();return false;">Close</a>
              </div>
            </div>
          </div>

        </div><!-- /card-body -->
      </div><!-- /card -->
    </div>
  </div>
</div>

<?php echo $phptojs; ?>

<script>
(function(){

  var folderMap = {};
  var totalCount = 0;

  var viewer = null;

  function escHtml(str){
    if (!str) return "";
    return String(str)
      .replace(/&/g,'&amp;')
      .replace(/</g,'&lt;')
      .replace(/>/g,'&gt;')
      .replace(/"/g,'&quot;')
      .replace(/'/g,'&#039;');
  }

  function showMsg(type, msg) {
    var cls = (type === "ok") ? "alert-success" : "alert-danger";
    $("#msgBox").html('<div class="alert '+cls+' py-2 mb-2">'+ msg +'</div>');
    setTimeout(function(){ $("#msgBox").html(''); }, 3500);
  }

  function bytesToSize(bytes){
    bytes = parseInt(bytes || 0, 10);
    if (!bytes) return '';
    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
    var i = Math.floor(Math.log(bytes) / Math.log(1024));
    if (i < 0) i = 0;
    return (bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 2) + ' ' + sizes[i];
  }

  // ===== Viewer folder bar helpers =====

  function getViewerContainer(){
    // Viewer.js creates .viewer-container in body
    return document.querySelector('.viewer-container');
  }

  function ensureFolderBar(){
    var container = getViewerContainer();
    if (!container) return null;

    var bar = container.querySelector('.viewer-folderbar');
    if (!bar) {
      bar = document.createElement('div');
      bar.className = 'viewer-folderbar';
      container.appendChild(bar);
    }
    return bar;
  }

  function updateFolderBar(v){
    try {
      var bar = ensureFolderBar();
      if (!bar) return;

      // total images (Viewer stores originals)
      var tot = (v.images && v.images.length) ? v.images.length : 0;
      var idx = (typeof v.index === 'number') ? (v.index + 1) : 0;

      // ✅ BEST SOURCE: v.image (the ORIGINAL <img> element you clicked)
      var srcImg = v.image || null;

      // fallback: v.images[v.index]
      if (!srcImg && v.images && typeof v.index === 'number') {
        srcImg = v.images[v.index] || null;
      }

      // last fallback: try active thumbnail in DOM (rare)
      if (!srcImg && v.viewer) {
        var list = v.viewer.querySelectorAll('img');
        if (list && list.length) srcImg = list[0];
      }

      var folder = '';
      if (srcImg) {
        folder = (srcImg.getAttribute('data-folder') || srcImg.getAttribute('alt') || '').trim();
      }

      // If still empty, keep bar hidden (don’t show blank)
      if (!folder) {
        bar.style.display = 'none';
        return;
      }

      bar.style.display = 'block';
      var text = folder + ' (' + (idx || 1) + '/' + (tot || 1) + ')';
      bar.textContent = text;
      bar.setAttribute('title', text);
    } catch(e) {}
  }

  /**
   * Viewer init/destroy
   * IMPORTANT:
   * - Viewer MUST open something that returns an actual image (not 403 HTML).
   * - So we use: data-original = r._download (your authenticated download endpoint),
   *   and thumb = direct file url if available for grid.
   */
  function initViewer(){
    try { if (viewer) { viewer.destroy(); viewer = null; } } catch(e) {}

    var el = document.getElementById('galleryTbody');
    if (!el || typeof Viewer === 'undefined') return;

    viewer = new Viewer(el, {
      // Use authenticated download endpoint (so no 403)
      url: function(image){
        // data-original should be an IMAGE response from server (Content-Type: image/*)
        return image.getAttribute('data-original') || image.src;
      },

      title: false,

      toolbar: {
        zoomIn: 1,
        zoomOut: 1,
        oneToOne: 1,
        reset: 1,
        prev: 1,
        play: 0,
        next: 1,
        rotateLeft: 1,
        rotateRight: 1,
        flipHorizontal: 1,
        flipVertical: 1
      },

      navbar: 1,
      fullscreen: 1,
      keyboard: 1,
      movable: 1,
      zoomable: 1,
      rotatable: 1,
      scalable: 1,
      transition: 1,

      ready: function(){
        var self = this;
        setTimeout(function(){ updateFolderBar(self); }, 0);
        setTimeout(function(){ updateFolderBar(self); }, 120);
      },

      viewed: function(){
        var self = this;
        setTimeout(function(){ updateFolderBar(self); }, 0);
        setTimeout(function(){ updateFolderBar(self); }, 120);
      }
    });
  }

  // Prevent anchor navigation
  $(document)
    .off('click.viewerLink', '.js-viewer-link')
    .on('click.viewerLink', '.js-viewer-link', function(e){
      e.preventDefault();
    });

  function buildThumbCard(r, perm){
    // ✅ Use _download for Viewer full image (must return image/*, not attachment HTML)
    var downloadUrl = r._download || ''; // authenticated endpoint (recommended)

    // thumbnail can be public url or same download
    var thumbUrl = r.fileurl || r.file_url || r.public_url || downloadUrl;

    var createdOn  = escHtml(r.created_on || r.created_at || '');
    var uploadedBy = escHtml(r.uploaded_by || r.user_name || '');
    var fileSize   = bytesToSize(r.file_size || 0);
    var id         = parseInt(r.id || 0, 10);

    var folderName = escHtml(r.folder_name || r.folder || 'Preview');

    if (!thumbUrl && !downloadUrl) return '';

    // If no downloadUrl, fallback to thumbUrl (may 403 if protected)
    if (!downloadUrl) downloadUrl = thumbUrl;

    var html = '';
    html += '<div class="col">';
    html += '  <div class="card iq-file-manager">';
    html += '    <div class="card-body card-thumbnail">';

    html += '      <div class="thumb-media">';
    html += '        <a href="'+ escHtml(downloadUrl) +'" class="js-viewer-link">';
    html += '          <img ' +
              'src="'+ escHtml(thumbUrl) +'" ' +
              'data-original="'+ escHtml(downloadUrl) +'" ' +
              'data-folder="'+ folderName +'" ' +
              'alt="'+ folderName +'" ' +
              'class="img-fluid js-viewer-img" ' +
              'loading="lazy">';
    html += '        </a>';
    html += '      </div>';

    html += '      <div class="thumb-footer">';
    html += '        <div class="d-flex flex-column gap-1">';

    if (fileSize)  html += '          <div class="small-muted">Size: '+ escHtml(fileSize) +'</div>';
    if (createdOn) html += '          <div class="small-muted">Created on '+ createdOn +'</div>';

    html += '          <div class="meta-row mt-1">';
    html += '            <div class="meta-left">';
    if (uploadedBy) html += 'Uploaded by <b>'+ uploadedBy +'</b>';
    html += '            </div>';

    html += '            <div class="d-flex gap-1 thumb-actions">';
    if (perm && perm.download == 1 && downloadUrl) {
      html += '              <a class="btn btn-sm btn-outline-primary" href="'+ escHtml(downloadUrl) +'" target="_blank">Download</a>';
    }
    if (perm && perm.delete == 1) {
      html += '              <button type="button" class="btn btn-sm btn-outline-danger delete_image" data-id="'+ id +'" data-del="'+ escHtml(r._delete || '') +'">Delete</button>';
    }
    html += '            </div>';
    html += '          </div>';

    html += '        </div>';
    html += '      </div>';

    html += '    </div>';
    html += '  </div>';
    html += '</div>';

    return html;
  }

  function renderTable(){
    var html = '';
    totalCount = 0;

    if (!folders.length) {
      $("#galleryTbody").html('<tr><td colspan="4" class="text-muted">No folders configured.</td></tr>');
      $("#countInfo").text('');
      return;
    }

    for (var i=0; i<folders.length; i+=2) {
      var f1 = folders[i] || null;
      var f2 = folders[i+1] || null;

      html += '<tr>';

      if (f1) {
        var d1 = folderMap[String(f1.id)] || null;
        var perm1 = (d1 && d1.perm) ? d1.perm : (f1._perm || {});
        var rows1 = (d1 && d1.rows) ? d1.rows : [];
        totalCount += rows1.length;

        html += '<td class="text-dark" style="width:12%;vertical-align:top">';
        html += '  <div class="folder-title">'+ escHtml(f1.name) +'</div>';
        html += '  <div class="folder-sub">'+ rows1.length +' image(s)</div>';
        html += '</td>';

        html += '<td style="width:38%;vertical-align:top">';

        if (perm1 && perm1.upload == 1) {
          html += '  <div class="row mb-3"><div class="col">';
          html += '    <input type="file" id="fileUpload_'+ f1.id +'" class="upl-file form-control form-control-sm" data-folder_id="'+ f1.id +'" multiple>';
          html += '    <div class="small-muted mt-1">Allowed: JPG, PNG, WEBP, SVG, GIF</div>';
          html += '  </div></div>';
          html += '  <span id="chk-error_'+ f1.id +'"></span>';
        } else if (d1) {
          html += '  <div class="text-muted small mb-2">Upload not allowed</div>';
        } else {
          html += '  <div class="text-muted small mb-2">Loading...</div>';
        }

        if (rows1.length) {
          html += '<div class="row row-cols-1 row-cols-md-2 g-2">';
          for (var a=0; a<rows1.length; a++) html += buildThumbCard(rows1[a], perm1);
          html += '</div>';
        } else {
          html += '<div class="text-muted small">No images in this folder.</div>';
        }

        html += '</td>';
      } else {
        html += '<td style="width:12%"></td><td style="width:38%"></td>';
      }

      if (f2) {
        var d2 = folderMap[String(f2.id)] || null;
        var perm2 = (d2 && d2.perm) ? d2.perm : (f2._perm || {});
        var rows2 = (d2 && d2.rows) ? d2.rows : [];
        totalCount += rows2.length;

        html += '<td class="text-dark" style="width:12%;vertical-align:top">';
        html += '  <div class="folder-title">'+ escHtml(f2.name) +'</div>';
        html += '  <div class="folder-sub">'+ rows2.length +' image(s)</div>';
        html += '</td>';

        html += '<td style="width:38%;vertical-align:top">';

        if (perm2 && perm2.upload == 1) {
          html += '  <div class="row mb-3"><div class="col">';
          html += '    <input type="file" id="fileUpload_'+ f2.id +'" class="upl-file form-control form-control-sm" data-folder_id="'+ f2.id +'" multiple>';
          html += '    <div class="small-muted mt-1">Allowed: JPG, PNG, WEBP, SVG, GIF</div>';
          html += '  </div></div>';
          html += '  <span id="chk-error_'+ f2.id +'"></span>';
        } else if (d2) {
          html += '  <div class="text-muted small mb-2">Upload not allowed</div>';
        } else {
          html += '  <div class="text-muted small mb-2">Loading...</div>';
        }

        if (rows2.length) {
          html += '<div class="row row-cols-1 row-cols-md-2 g-2">';
          for (var b=0; b<rows2.length; b++) html += buildThumbCard(rows2[b], perm2);
          html += '</div>';
        } else {
          html += '<div class="text-muted small">No images in this folder.</div>';
        }

        html += '</td>';
      } else {
        html += '<td style="width:12%"></td><td style="width:38%"></td>';
      }

      html += '</tr>';
    }

    $("#galleryTbody").html(html);
    $("#countInfo").text(totalCount + " Images");

    initViewer();
  }

  function loadFolder(folderId){
    return $.ajax({
      url: "<?= site_url('salesform/image-gallery/ajax') ?>/" + leadId + "/" + sid + "/" + folderId,
      type: "GET",
      dataType: "json"
    }).done(function(res){
      if (!res || res.error === "Yes") {
        folderMap[String(folderId)] = { folder: {id: folderId}, perm: {}, rows: [] };
        return;
      }
      folderMap[String(folderId)] = {
        folder: res.folder || {id: folderId},
        perm:   res.perm   || {},
        rows:   res.rows   || []
      };
    }).fail(function(){
      folderMap[String(folderId)] = { folder: {id: folderId}, perm: {}, rows: [] };
    });
  }

  function loadAll(){
    $("#galleryTbody").html('<tr><td colspan="4" class="text-muted">Loading...</td></tr>');

    var reqs = [];
    for (var i=0; i<folders.length; i++){
      if (!folders[i] || !folders[i].id) continue;
      reqs.push(loadFolder(folders[i].id));
    }

    $.when.apply($, reqs).always(function(){
      renderTable();
    });
  }

  // ===== Upload validation + upload ajax =====
  $(document).on('change', '.upl-file', function(){
    var folderId = $(this).attr('data-folder_id');
    $("#chk-error_"+folderId).html('');

    var fileInput = document.getElementById('fileUpload_'+folderId);
    if (!fileInput || !fileInput.files) return;

    var files = fileInput.files;
    var allowedExtensions = ['.jpg', '.jpeg', '.png', '.svg', '.webp', '.gif'];

    for (var i=0; i<files.length; i++) {
      var nm = files[i].name || '';
      var ext = nm.substring(nm.lastIndexOf('.')).toLowerCase();
      if (allowedExtensions.indexOf(ext) === -1) {
        $("#chk-error_"+folderId).html('<small class="text-danger">Invalid file type: '+ escHtml(ext) +'</small>');
        $(".upl-file").val('');
        return false;
      }
    }

    uploadFiles(folderId);
  });

  function uploadFiles(folderId){
    var formData = new FormData();
    var input = document.getElementById('fileUpload_'+folderId);
    var total = input.files.length;

    for (var i = 0; i < total; i++) {
      formData.append("images[]", input.files[i]);
    }

    $.ajax({
      url: "<?= site_url('salesform/image-gallery/upload') ?>/" + leadId + "/" + sid + "/" + folderId,
      dataType: "json",
      cache: false,
      contentType: false,
      processData: false,
      data: formData,
      type: "POST",
      beforeSend: function () {
        if (window.waitingDialog) waitingDialog.show('Processing...');
      },
      complete: function() {
        if (window.waitingDialog) waitingDialog.hide();
      },
      success: function(resp){
        if (resp && resp.error === "No") {
          showMsg("ok", resp.msg || "Uploaded");
          loadAll();
        } else {
          showMsg("err", (resp && resp.msg) ? resp.msg : "Upload failed");
        }
      },
      error: function(){
        showMsg("err", "Upload request failed");
      }
    });
  }

  // ===== Delete =====
  $(document).on('click', '.delete_image', function(e){
    e.preventDefault();

    var $btn = $(this);
    var delUrl = $btn.attr('data-del') || '';
    if (!delUrl) {
      showMsg("err", "Delete URL missing");
      return;
    }

    function doDelete(){
      $.ajax({
        type: "POST",
        url: delUrl,
        dataType: "json",
        beforeSend: function () {
          if (window.waitingDialog) waitingDialog.show('Processing...');
          $btn.prop('disabled', true);
        },
        success: function(resp){
          if (resp && resp.error === "No") {
            showMsg("ok", resp.msg || "Deleted");
            loadAll();
          } else {
            showMsg("err", (resp && resp.msg) ? resp.msg : "Delete failed");
          }
        },
        complete: function(){
          if (window.waitingDialog) waitingDialog.hide();
          $btn.prop('disabled', false);
        }
      });
    }

    if ($.confirm) {
      $.confirm({
        icon: 'fa fa-trash',
        theme: 'modern',
        closeIcon: true,
        animation: 'scale',
        type: 'blue',
        title: 'Are you sure you want to delete this image?',
        content: '',
        buttons: {
          formSubmit: { text: 'Yes', btnClass: 'btn-blue', action: doDelete },
          cancel: function(){}
        }
      });
    } else {
      if (confirm('Are you sure you want to delete this image?')) doDelete();
    }
  });

  // boot
  loadAll();

})();
</script>

<?php echo $this->endSection(); ?>
