<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<link href="https://lms.startsolar.co.uk/public/assets/magnify/jquery.magnify.css" rel="stylesheet">

<style>
/* ===================== Gallery (polished) ===================== */
.gallery-wrap{ padding: 18px 22px; }
.gallery-card{
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  background: #fff;
  box-shadow: 0 2px 12px rgba(0,0,0,.05);
}
.gallery-head{
  padding: 14px 18px;
  border-bottom: 1px solid #eef2f7;
  display:flex;
  justify-content:space-between;
  align-items:flex-start;
  gap:12px;
  flex-wrap:wrap;
}
.gallery-title{ font-size: 18px; font-weight: 800; margin: 0; color:#0f172a; }
.gallery-sub{ color: #6b7280; font-size: 12px; margin-top: 2px; }
.gallery-body{ padding: 14px 18px 6px 18px; }

.gallery-breadcrumb{
  display:flex; align-items:center; gap:8px; flex-wrap:wrap;
  font-size: 12px; color:#6b7280;
}
.gallery-breadcrumb .bc-chip{
  display:inline-flex; align-items:center; gap:8px;
  background:#f8fafc;
  border:1px solid #e5e7eb;
  border-radius:999px;
  padding: 6px 10px;
  font-weight:700;
  color:#0f172a;
}
.gallery-breadcrumb .bc-muted{ color:#6b7280; font-weight:600; }
.gallery-breadcrumb .bc-sep{ color:#94a3b8; }

.folder-block{
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fbfcfe;
  padding: 14px;
  margin-bottom: 14px;
}
.folder-head{
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:10px;
  margin-bottom: 10px;
}
.folder-name{ font-weight: 800; font-size: 14px; margin: 0; color:#0f172a; }
.folder-meta{ font-size: 12px; color: #6b7280; margin-top: 2px; }

.perm-badge{
  font-size: 11px;
  padding: 6px 10px;
  border-radius: 999px;
  border: 1px solid #e5e7eb;
  background: #fff;
  color:#111827;
  white-space: nowrap;
  font-weight: 700;
}
.perm-badge.readonly { background:#f3f4f6; }
.perm-badge.uploadonly { background:#eff6ff; border-color:#bfdbfe; }
.perm-badge.full { background:#ecfdf5; border-color:#bbf7d0; }

.upload-box{
  background:#fff;
  border: 1px dashed #cbd5e1;
  border-radius: 12px;
  padding: 10px 12px;
  margin-bottom: 12px;
}
.upload-help{ font-size: 11px; color:#6b7280; margin-top:6px; }

.image-grid{
  display:grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 12px;
}

.img-card{
  border:1px solid #e5e7eb;
  border-radius: 14px;
  background:#fff;
  overflow:hidden;
  transition: transform .12s ease, box-shadow .12s ease;
}
.img-card:hover{
  transform: translateY(-1px);
  box-shadow: 0 12px 22px rgba(0,0,0,.08);
}
.img-thumb{
  height: 175px;
  width:100%;
  object-fit: contain;
  background:#fff;
  display:block;
  padding: 10px;
  border-bottom: 1px solid #eef2f7;
}
.img-body{ padding: 10px 12px; }
.img-name{
  font-size: 12px;
  font-weight: 800;
  color:#0f172a;
  word-break: break-word;
  margin-bottom: 6px;
}
.img-meta{ font-size: 11px; color:#6b7280; line-height: 1.45; }

.img-actions{
  display:flex;
  justify-content:flex-end;
  gap: 8px;
  margin-top: 10px;
}
.img-actions .btn{ padding: 4px 10px; font-size: 12px; border-radius: 10px; }

#msgBox .alert{ border-radius: 12px; }

.footer-actions{
  padding: 14px 18px;
  border-top: 1px solid #eef2f7;
  text-align:center;
}

/* ===================== Magnify (polished, keep buttons) ===================== */
.magnify-modal{
  border-radius: 16px !important;
  overflow: hidden;
  box-shadow: 0 18px 40px rgba(0,0,0,.35) !important;
}

.magnify-stage{
  background: rgba(2, 6, 23, .88) !important;
}

/* Toolbar layout: left meta + right buttons */
.magnify-header .magnify-toolbar,
.magnify-footer .magnify-toolbar{
  background: rgba(15, 23, 42, .58) !important;
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border: 1px solid rgba(255,255,255,.10);
  display: flex !important;
  align-items: center !important;
  gap: 10px !important;
  padding: 10px 12px !important;
}

/* ✅ Hide ANY default text blocks inside header, but keep buttons */
.magnify-header .magnify-title,
.magnify-header .magnify-name,
.magnify-header .magnify-url,
.magnify-header .magnify-info,
.magnify-header .magnify-label,
.magnify-header .magnify-caption,
.magnify-header .magnify-header-title,
.magnify-header .magnify-header-url{
  display:none !important;
}

/* Left meta container */
.mg-head-left{
  display: inline-flex !important;
  align-items: center;
  gap: 10px;
  min-width: 0;
  flex: 1 1 auto;
  margin-right: auto; /* ✅ pushes buttons to right */
}

/* Breadcrumb chip */
.mg-breadcrumb{
  display:inline-flex !important;
  align-items:center;
  gap:6px;
  min-width:0;
  max-width: 560px;
  padding: 6px 10px;
  border-radius: 12px;          /* ✅ not too round */
  border: 1px solid rgba(255,255,255,.18);
  background: rgba(255,255,255,.14);
  color:#fff;
  font-size: 12px;
  font-weight: 800;
  overflow:hidden;
  white-space:nowrap;
  text-overflow:ellipsis;
}
.mg-breadcrumb .mg-folder,
.mg-breadcrumb .mg-file{
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  display:inline-block;
  max-width: 250px;
}
.mg-breadcrumb .mg-sep{ opacity:.7; font-weight:900; }

/* ✅ Counter must look like a pill, not a bubble */
.mg-counter{
  display:inline-flex !important;
  align-items:center;
  padding: 5px 8px;             /* ✅ smaller */
  border-radius: 10px;          /* ✅ pill */
  border: 1px solid rgba(255,255,255,.18);
  background: rgba(255,255,255,.10);
  color:#fff;
  font-size: 12px;
  font-weight: 900;
  line-height: 1;               /* ✅ prevents circle look */
  white-space: nowrap;
}

/* Footer filename bar (optional, cleaner) */
.magnify-footer .mg-filebar{
  display:inline-flex !important;
  align-items:center;
  max-width: 72%;
  padding: 7px 10px;
  border-radius: 12px;
  border: 1px solid rgba(255,255,255,.18);
  background: rgba(255,255,255,.12);
  color:#fff;
  font-size: 12px;
  font-weight: 800;
  overflow:hidden;
  white-space:nowrap;
  text-overflow:ellipsis;
  margin-right:auto;
}

/* Button polish */
.magnify-button{
  border-radius: 10px !important;
  margin-left: 4px !important;
}
.magnify-button:hover{
  background: rgba(255,255,255,.12) !important;
}
</style>

<div class="container-fluid gallery-wrap" id="page_layout">
  <div class="gallery-card">

    <div class="gallery-head">
      <div>
        <h3 class="gallery-title">Image Gallery</h3>

        <div class="gallery-breadcrumb mt-2">
          <span class="bc-chip">
            <span class="bc-muted">Lead</span>
            <span>#<?= (int)$leadId ?></span>
          </span>

          <?php if (isset($sid) && (int)$sid > 0): ?>
            <span class="bc-sep">›</span>
            <span class="bc-chip">
              <span class="bc-muted">System</span>
              <span>#<?= (int)$sid ?></span>
            </span>
          <?php endif; ?>

          <span class="bc-sep">›</span>
          <span class="bc-chip">
            <span class="bc-muted">Total</span>
            <span id="countInfo">0</span>
          </span>
        </div>
      </div>
    </div>

    <div class="gallery-body">
      <div id="msgBox"></div>
      <div id="folderWrap">
        <div class="text-muted small py-4 text-center">Loading folders...</div>
      </div>
    </div>

    <div class="footer-actions">
      <a href="<?= esc(site_url('salesform/'.$leadId)) ?>" class="btn btn-warning me-1 px-4">Back</a>
      <a href="#" class="btn btn-danger px-4" onclick="history.back();return false;">Close</a>
    </div>

  </div>
</div>

<?php echo $phptojs; ?>
<script src="https://lms.startsolar.co.uk/public/assets/magnify/jquery.magnify.js"></script>

<script>
(function(){

  // loaded data map
  var folderMap = {};
  var totalCount = 0;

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
    $("#msgBox").html('<div class="alert '+cls+' py-2 mb-3">'+ msg +'</div>');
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

  function permBadge(perm){
    perm = perm || {};
    if (perm.view != 1) return '';
    var u = (perm.upload == 1);
    var d = (perm.download == 1);
    var x = (perm.delete == 1);
    if (!u && !d && !x) return '<span class="perm-badge readonly">Read only</span>';
    if (u && !d && !x)  return '<span class="perm-badge uploadonly">Upload only</span>';
    if (u && d && x)    return '<span class="perm-badge full">Full access</span>';
    return '<span class="perm-badge">Limited</span>';
  }

  // --- Build image card (adds data-folder & data-file for magnify UI)
  function buildImgCard(r, perm, folderName){
    var previewUrl = r._download || '';
    var thumbUrl   = r.fileurl || r.file_url || r.public_url || previewUrl;

    var createdOn   = escHtml(r.created_on || r.created_at || '');
    var uploadedBy  = escHtml(r.uploaded_by || r.user_name || '');
    var fileNameRaw = String(r.file_name || '');
    var fileName    = escHtml(fileNameRaw);
    var fileSize    = bytesToSize(r.file_size || 0);
    var id          = parseInt(r.id || 0, 10);

    if (!previewUrl) previewUrl = thumbUrl || '';

    var folderTxt = escHtml(String(folderName || ''));

    var html = '';
    html += '<div class="img-card">';
    html += '  <a data-magnify="gallery"'
         +  ' data-folder="'+ folderTxt +'"'
         +  ' data-file="'+ fileNameRaw.replace(/"/g,'') +'"'
         +  ' href="'+ escHtml(previewUrl) +'" target="_blank" title="">';
    html += '    <img class="img-thumb" src="'+ escHtml(thumbUrl) +'" alt="image" loading="lazy">';
    html += '  </a>';

    html += '  <div class="img-body">';
    html += '    <div class="img-name">'+ fileName +'</div>';
    if (fileSize) html += '    <div class="img-meta">Size: '+ escHtml(fileSize) +'</div>';
    if (createdOn) html += '    <div class="img-meta">Created: '+ createdOn +'</div>';
    if (uploadedBy) html += '    <div class="img-meta">Uploaded by: <span class="text-dark">'+ uploadedBy +'</span></div>';

    html += '    <div class="img-actions">';
    if (perm && perm.download == 1 && previewUrl) {
      html += '      <a class="btn btn-outline-primary btn-sm" href="'+ escHtml(previewUrl) +'" target="_blank">Download</a>';
    }
    if (perm && perm.delete == 1) {
      html += '      <button type="button" class="btn btn-outline-danger btn-sm delete_image" data-id="'+ id +'" data-del="'+ escHtml(r._delete || '') +'">Delete</button>';
    }
    html += '    </div>';

    html += '  </div>';
    html += '</div>';

    return html;
  }

  function renderAllFolders(){
    totalCount = 0;

    if (!folders || !folders.length){
      $("#folderWrap").html('<div class="text-muted small py-4 text-center">No folders configured.</div>');
      $("#countInfo").text('0');
      return;
    }

    var out = '';

    for (var i=0; i<folders.length; i++){
      var f = folders[i];
      if (!f || !f.id) continue;

      var d = folderMap[String(f.id)] || null;
      var perm = (d && d.perm) ? d.perm : (f._perm || {});
      var rows = (d && d.rows) ? d.rows : [];

      // ✅ skip folder entirely if view not allowed
      if (!perm || perm.view != 1) continue;

      totalCount += rows.length;

      out += '<div class="folder-block">';
      out += '  <div class="folder-head">';
      out += '    <div>';
      out += '      <p class="folder-name mb-0">'+ escHtml(f.name || '') +'</p>';
      out += '      <div class="folder-meta">'+ rows.length +' image(s)</div>';
      out += '    </div>';
      out += '    <div>'+ permBadge(perm) +'</div>';
      out += '  </div>';

      if (perm.upload == 1) {
        out += '  <div class="upload-box">';
        out += '    <input type="file" id="fileUpload_'+ f.id +'" class="upl-file form-control form-control-sm" data-folder_id="'+ f.id +'" multiple>';
        out += '    <div class="upload-help">Allowed: JPG, PNG, WEBP, SVG, GIF</div>';
        out += '    <div id="chk-error_'+ f.id +'"></div>';
        out += '  </div>';
      } else {
        out += '  <div class="text-muted small mb-2">Read only folder</div>';
      }

      if (rows.length) {
        out += '<div class="image-grid">';
        for (var r=0; r<rows.length; r++) out += buildImgCard(rows[r], perm, f.name);
        out += '</div>';
      } else {
        out += '<div class="text-muted small">No images uploaded.</div>';
      }

      out += '</div>';
    }

    if (!out) out = '<div class="text-muted small py-4 text-center">No accessible folders.</div>';

    $("#folderWrap").html(out);
    $("#countInfo").text(totalCount);

    // init magnify
    try { $('[data-magnify="gallery"]').magnify(); } catch(e) {}

    // After magnify init, attach our UI on open
    // (no duplicate caption systems)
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
    $("#folderWrap").html('<div class="text-muted small py-4 text-center">Loading...</div>');
    var reqs = [];
    for (var i=0; i<folders.length; i++){
      if (!folders[i] || !folders[i].id) continue;
      reqs.push(loadFolder(folders[i].id));
    }
    $.when.apply($, reqs).always(function(){
      renderAllFolders();
    });
  }

  // ===================== Magnify: breadcrumb + counter (single source of truth) =====================
  window.__MG_LAST = null;

  function mgGetAnchors(){
    return $('[data-magnify="gallery"]').toArray();
  }

  function mgIndexOfAnchor(list, anchor){
    for (var i=0; i<list.length; i++){
      if (list[i] === anchor) return i;
    }
    return -1;
  }

  function mgFindActiveAnchor(list){
    var $modal = $('.magnify-modal:visible').last();
    if (!$modal.length) return null;

    // Use last clicked anchor as primary (most reliable for signed urls)
    if (window.__MG_LAST) return window.__MG_LAST;

    // fallback: try stage src
    var src = $modal.find('.magnify-stage img').attr('src') || '';
    if (!src) return null;

    return list.length ? list[0] : null;
  }

  function mgEnsureUI($modal){
    if (!$modal || !$modal.length) return;

    var $hdr = $modal.find('.magnify-header .magnify-toolbar').first();
    if ($hdr.find('.mg-head-left').length === 0){
      $hdr.prepend(
        '<span class="mg-head-left">' +
          '<span class="mg-breadcrumb" title="">' +
            '<span class="mg-folder"></span>' +
            '<span class="mg-sep">/</span>' +
            '<span class="mg-file"></span>' +
          '</span>' +
          '<span class="mg-counter"></span>' +
        '</span>'
      );
    }

    var $ftr = $modal.find('.magnify-footer .magnify-toolbar').first();
    if ($ftr.find('.mg-filebar').length === 0){
      $ftr.prepend('<span class="mg-filebar" title=""></span>');
    }
  }

  function mgUpdateUI(){
    var list = mgGetAnchors();
    if (!list.length) return;

    var $modal = $('.magnify-modal:visible').last();
    if (!$modal.length) return;

    mgEnsureUI($modal);

    var active = mgFindActiveAnchor(list);
    if (!active) return;

    var idx = mgIndexOfAnchor(list, active);
    if (idx < 0) idx = 0;

    var $a = $(active);
    var folder = $a.attr('data-folder') || '';
    var file = $a.attr('data-file') || '';

    // header
    var $hdr = $modal.find('.magnify-header .magnify-toolbar').first();
    $hdr.find('.mg-folder').text(folder);
    $hdr.find('.mg-file').text(file);
    $hdr.find('.mg-breadcrumb').attr('title', folder + ' / ' + file);
    $hdr.find('.mg-counter').text((idx + 1) + ' / ' + list.length);

    // footer
    var $ftr = $modal.find('.magnify-footer .magnify-toolbar').first();
    $ftr.find('.mg-filebar').text(file).attr('title', file);
  }

  // click on image
  $(document).on('click', '[data-magnify="gallery"]', function(){
    window.__MG_LAST = this;
    setTimeout(mgUpdateUI, 120);
  });

  // click magnify buttons (next/prev etc.)
  $(document).on('click', '.magnify-button', function(){
    // After next/prev, magnify replaces image but we keep last anchor when navigation happens.
    // We update anchor by reading active index from list and moving +/- based on button action is not reliable,
    // so instead we update __MG_LAST using focus in DOM:
    setTimeout(function(){
      // best effort: if magnify sets active via "magnify-active" class (some versions do)
      var $a = $('[data-magnify="gallery"].magnify-active').first();
      if ($a.length) window.__MG_LAST = $a.get(0);
      mgUpdateUI();
    }, 140);
  });

  // When modal is created/changed
  var mgObs = new MutationObserver(function(){
    var $m = $('.magnify-modal:visible').last();
    if ($m.length) setTimeout(mgUpdateUI, 140);
  });
  mgObs.observe(document.body, { childList:true, subtree:true });

  // ===================== Upload =====================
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

    for (var i = 0; i < total; i++) formData.append("images[]", input.files[i]);

    $.ajax({
      url: "<?= site_url('salesform/image-gallery/upload') ?>/" + leadId + "/" + sid + "/" + folderId,
      dataType: "json",
      cache: false,
      contentType: false,
      processData: false,
      data: formData,
      type: "POST",
      beforeSend: function () { if (window.waitingDialog) waitingDialog.show('Processing...'); },
      complete: function() { if (window.waitingDialog) waitingDialog.hide(); },
      success: function(resp){
        if (resp && resp.error === "No") { showMsg("ok", resp.msg || "Uploaded"); loadAll(); }
        else { showMsg("err", (resp && resp.msg) ? resp.msg : "Upload failed"); }
      },
      error: function(){ showMsg("err", "Upload request failed"); }
    });
  }

  // ===================== Delete =====================
  $(document).on('click', '.delete_image', function(e){
    e.preventDefault();
    var $btn = $(this);
    var delUrl = $btn.attr('data-del') || '';
    if (!delUrl) { showMsg("err", "Delete URL missing"); return; }

    function doDelete(){
      $.ajax({
        type: "POST",
        url: delUrl,
        dataType: "json",
        beforeSend: function () { if (window.waitingDialog) waitingDialog.show('Processing...'); $btn.prop('disabled', true); },
        success: function(resp){
          if (resp && resp.error === "No") { showMsg("ok", resp.msg || "Deleted"); loadAll(); }
          else { showMsg("err", (resp && resp.msg) ? resp.msg : "Delete failed"); }
        },
        complete: function(){ if (window.waitingDialog) waitingDialog.hide(); $btn.prop('disabled', false); }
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
        buttons: { formSubmit: { text: 'Yes', btnClass: 'btn-blue', action: doDelete }, cancel: function(){} }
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
