<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<link href="https://lms.startsolar.co.uk/public/assets/magnify/jquery.magnify.css" rel="stylesheet">

<style>
/* ===== Modern Gallery Layout ===== */
.g-shell{ padding:18px 22px; }
.g-card{
  border:1px solid #e5e7eb; border-radius:16px; background:#fff;
  box-shadow:0 8px 24px rgba(0,0,0,.06);
}
.g-head{
  padding:16px 18px; border-bottom:1px solid #eef2f7;
  display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;
}
.g-title{ margin:0; font-size:18px; font-weight:800; color:#111827; }
.g-sub{ font-size:12px; color:#6b7280; margin-top:3px; }

.g-body{ padding:14px 18px 18px; }
.g-layout{ display:grid; grid-template-columns:280px 1fr; gap:14px; }
@media (max-width: 992px){ .g-layout{ grid-template-columns:1fr; } }

.panel{
  border:1px solid #e5e7eb; border-radius:14px; background:#fbfcfe;
}
.panel-hd{
  padding:12px 12px; border-bottom:1px solid #eef2f7;
  display:flex; justify-content:space-between; align-items:center; gap:10px;
}
.panel-title{ font-size:13px; font-weight:800; color:#111827; margin:0; }
.panel-bd{ padding:10px 10px; }

/* Sidebar list */
.f-list{ display:flex; flex-direction:column; gap:8px; }
.f-item{
  width:100%;
  border:1px solid #e5e7eb;
  border-radius:12px;
  background:#fff;
  padding:10px 10px;
  cursor:pointer;
  transition: box-shadow .12s ease, transform .12s ease, border-color .12s ease;
  text-align:left;
}
.f-item:hover{ box-shadow:0 10px 18px rgba(0,0,0,.07); transform:translateY(-1px); }
.f-item.active{ border-color:#6366f1; box-shadow:0 10px 18px rgba(99,102,241,.15); }

.f-name{ font-size:13px; font-weight:800; color:#111827; margin:0; }
.f-meta{ font-size:11px; color:#6b7280; margin-top:2px; display:flex; justify-content:space-between; gap:8px; }
.badge-perm{
  font-size:10px; padding:5px 8px; border-radius:999px;
  border:1px solid #e5e7eb; background:#f3f4f6; color:#111827;
}
.badge-perm.full{ background:#ecfdf5; border-color:#bbf7d0; }
.badge-perm.upload{ background:#eff6ff; border-color:#bfdbfe; }
.badge-perm.read{ background:#f3f4f6; }

/* Upload box */
.u-box{
  border:1px dashed #d1d5db; border-radius:12px; background:#fff;
  padding:10px 12px; margin-bottom:12px;
}
.u-help{ font-size:11px; color:#6b7280; margin-top:6px; }

/* Images grid */
.img-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:12px; }
.img-card{
  border:1px solid #e5e7eb; border-radius:14px; background:#fff; overflow:hidden;
  transition: transform .12s ease, box-shadow .12s ease;
}
.img-card:hover{ transform:translateY(-1px); box-shadow:0 14px 26px rgba(0,0,0,.09); }
.img-thumb{
  width:100%; height:170px; object-fit:contain; background:#fff;
  padding:10px; border-bottom:1px solid #eef2f7; display:block;
}
.img-bd{ padding:10px 12px; }
.img-name{ font-size:12px; font-weight:800; color:#111827; margin-bottom:6px; word-break:break-word; }
.img-meta{ font-size:11px; color:#6b7280; line-height:1.4; }

.img-actions{ display:flex; justify-content:flex-end; gap:8px; margin-top:10px; }
.img-actions .btn{ padding:4px 10px; font-size:12px; border-radius:10px; }

#msgBox .alert{ border-radius:12px; }
.g-foot{ padding:14px 18px; border-top:1px solid #eef2f7; text-align:center; }
</style>

<div class="container-fluid g-shell">
  <div class="g-card">

    <div class="g-head">
      <div>
        <h3 class="g-title">Image Gallery</h3>
        <div class="g-sub">Lead #<?= (int)$leadId ?><?= isset($sid) && (int)$sid > 0 ? " • System #".(int)$sid : "" ?></div>
      </div>
      <div class="g-sub" id="countInfo"></div>
    </div>

    <div class="g-body">
      <div id="msgBox" class="mb-2"></div>

      <div class="g-layout">

        <!-- Sidebar -->
        <div class="panel">
          <div class="panel-hd">
            <p class="panel-title mb-0">Folders</p>
            <span class="text-muted" style="font-size:12px" id="folderCountInfo"></span>
          </div>
          <div class="panel-bd">
            <div id="folderList" class="f-list">
              <div class="text-muted small py-3 text-center">Loading...</div>
            </div>
          </div>
        </div>

        <!-- Main -->
        <div class="panel">
          <div class="panel-hd">
            <p class="panel-title mb-0" id="activeFolderTitle">Select a folder</p>
            <span class="text-muted" style="font-size:12px" id="activeFolderMeta"></span>
          </div>

          <div class="panel-bd">
            <div id="uploadArea"></div>
            <div id="imageArea">
              <div class="text-muted small py-4 text-center">Choose a folder from the left.</div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <div class="g-foot">
      <a href="<?= esc(site_url('salesform/'.$leadId)) ?>" class="btn btn-warning me-1 px-4">Back</a>
      <a href="#" class="btn btn-danger px-4" onclick="history.back();return false;">Close</a>
    </div>
  </div>
</div>

<?php echo $phptojs; ?>
<script src="https://lms.startsolar.co.uk/public/assets/magnify/jquery.magnify.js"></script>

<script>
(function(){

  // loaded folder data
  var folderMap = {};   // folderId => {folder, perm, rows}
  var activeFolderId = 0;
  var totalCount = 0;

  function escHtml(str){
    if (!str) return "";
    return String(str)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
      .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
  }
  function showMsg(type, msg) {
    var cls = (type === "ok") ? "alert-success" : "alert-danger";
    $("#msgBox").html('<div class="alert '+cls+' py-2 mb-2">'+ msg +'</div>');
    setTimeout(function(){ $("#msgBox").html(''); }, 3500);
  }
  function bytesToSize(bytes){
    bytes = parseInt(bytes || 0, 10);
    if (!bytes) return '';
    var sizes = ['Bytes','KB','MB','GB'];
    var i = Math.floor(Math.log(bytes)/Math.log(1024)); if (i<0) i=0;
    return (bytes/Math.pow(1024,i)).toFixed(i===0?0:2)+' '+sizes[i];
  }
  function permBadge(perm){
    perm = perm || {};
    if (perm.view != 1) return '';
    var u = (perm.upload == 1), d = (perm.download == 1), x = (perm.delete == 1);
    if (u && d && x) return '<span class="badge-perm full">Full</span>';
    if (u && !d && !x) return '<span class="badge-perm upload">Upload</span>';
    if (!u && !d && !x) return '<span class="badge-perm read">Read</span>';
    return '<span class="badge-perm">Limited</span>';
  }

  function buildImgCard(r, perm){
    var previewUrl = r._download || '';
    var thumbUrl = r.fileurl || r.file_url || r.public_url || previewUrl;
    if (!previewUrl) previewUrl = thumbUrl || '';

    var fileName = escHtml(r.file_name || '');
    var createdOn = escHtml(r.created_on || r.created_at || '');
    var uploadedBy = escHtml(r.uploaded_by || r.user_name || '');
    var fileSize = bytesToSize(r.file_size || 0);
    var id = parseInt(r.id || 0, 10);

    var html = '';
    html += '<div class="img-card">';
    html += '  <a data-magnify="gallery" href="'+ escHtml(previewUrl) +'" target="_blank" title="Preview">';
    html += '    <img class="img-thumb" src="'+ escHtml(thumbUrl) +'" alt="image" loading="lazy">';
    html += '  </a>';
    html += '  <div class="img-bd">';
    html += '    <div class="img-name">'+ fileName +'</div>';
    if (fileSize) html += '    <div class="img-meta">Size: '+ escHtml(fileSize) +'</div>';
    if (createdOn) html += '  <div class="img-meta">Created: '+ createdOn +'</div>';
    if (uploadedBy) html += '  <div class="img-meta">Uploaded by: <span class="text-dark">'+ uploadedBy +'</span></div>';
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

  function renderSidebar(){
    if (!folders || !folders.length){
      $("#folderList").html('<div class="text-muted small py-3 text-center">No folders configured.</div>');
      $("#folderCountInfo").text('');
      return;
    }

    var visible = 0;
    var html = '';

    for (var i=0; i<folders.length; i++){
      var f = folders[i];
      if (!f || !f.id) continue;

      var d = folderMap[String(f.id)] || null;
      var perm = (d && d.perm) ? d.perm : (f._perm || {});
      if (!perm || perm.view != 1) continue; // ✅ hide inaccessible

      var rows = (d && d.rows) ? d.rows : [];
      visible++;

      var active = (activeFolderId == f.id) ? 'active' : '';
      html += '<button type="button" class="f-item '+active+'" data-folder="'+f.id+'">';
      html += '  <p class="f-name">'+ escHtml(f.name||'') +'</p>';
      html += '  <div class="f-meta">';
      html += '    <span>'+ rows.length +' image(s)</span>';
      html += '    '+ permBadge(perm);
      html += '  </div>';
      html += '</button>';
    }

    if (!html) html = '<div class="text-muted small py-3 text-center">No accessible folders.</div>';

    $("#folderList").html(html);
    $("#folderCountInfo").text(visible);
  }

  function renderActiveFolder(){
    if (!activeFolderId){
      $("#activeFolderTitle").text('Select a folder');
      $("#activeFolderMeta").text('');
      $("#uploadArea").html('');
      $("#imageArea").html('<div class="text-muted small py-4 text-center">Choose a folder from the left.</div>');
      return;
    }

    var d = folderMap[String(activeFolderId)] || null;
    var f = null;

    for (var i=0; i<folders.length; i++){
      if (folders[i] && folders[i].id == activeFolderId){ f = folders[i]; break; }
    }

    var perm = (d && d.perm) ? d.perm : (f && f._perm ? f._perm : {});
    var rows = (d && d.rows) ? d.rows : [];

    $("#activeFolderTitle").text(f ? f.name : 'Folder');
    $("#activeFolderMeta").text(rows.length + ' image(s)');

    // Upload area
    if (perm && perm.upload == 1) {
      var up = '';
      up += '<div class="u-box">';
      up += '  <input type="file" id="fileUpload_'+activeFolderId+'" class="upl-file form-control form-control-sm" data-folder_id="'+activeFolderId+'" multiple>';
      up += '  <div class="u-help">Allowed: JPG, PNG, WEBP, SVG, GIF</div>';
      up += '  <div id="chk-error_'+activeFolderId+'"></div>';
      up += '</div>';
      $("#uploadArea").html(up);
    } else {
      $("#uploadArea").html('<div class="text-muted small mb-2">Read only folder</div>');
    }

    // Images
    if (rows.length){
      var html = '<div class="img-grid">';
      for (var r=0; r<rows.length; r++) html += buildImgCard(rows[r], perm);
      html += '</div>';
      $("#imageArea").html(html);
      try { $('[data-magnify="gallery"]').magnify(); } catch(e) {}
    } else {
      $("#imageArea").html('<div class="text-muted small py-3">No images uploaded.</div>');
    }
  }

  function renderCounts(){
    totalCount = 0;
    for (var i=0; i<folders.length; i++){
      var f = folders[i]; if (!f || !f.id) continue;
      var d = folderMap[String(f.id)] || null;
      var perm = (d && d.perm) ? d.perm : (f._perm || {});
      if (!perm || perm.view != 1) continue;
      var rows = (d && d.rows) ? d.rows : [];
      totalCount += rows.length;
    }
    $("#countInfo").text(totalCount + " Images");
  }

  function loadFolder(folderId){
    return $.ajax({
      url: "<?= site_url('salesform/image-gallery/ajax') ?>/" + leadId + "/" + sid + "/" + folderId,
      type: "GET",
      dataType: "json"
    }).done(function(res){
      if (!res || res.error === "Yes") {
        folderMap[String(folderId)] = { folder:{id:folderId}, perm:{}, rows:[] };
        return;
      }
      folderMap[String(folderId)] = { folder:res.folder||{id:folderId}, perm:res.perm||{}, rows:res.rows||[] };
    }).fail(function(){
      folderMap[String(folderId)] = { folder:{id:folderId}, perm:{}, rows:[] };
    });
  }

  function loadAll(){
    $("#folderList").html('<div class="text-muted small py-3 text-center">Loading...</div>');

    var reqs = [];
    for (var i=0; i<folders.length; i++){
      if (!folders[i] || !folders[i].id) continue;
      reqs.push(loadFolder(folders[i].id));
    }

    $.when.apply($, reqs).always(function(){
      // set default active folder (first accessible)
      if (!activeFolderId){
        for (var i=0; i<folders.length; i++){
          var f = folders[i]; if (!f || !f.id) continue;
          var d = folderMap[String(f.id)] || null;
          var perm = (d && d.perm) ? d.perm : (f._perm || {});
          if (perm && perm.view == 1){ activeFolderId = f.id; break; }
        }
      }
      renderSidebar();
      renderCounts();
      renderActiveFolder();
    });
  }

  // Sidebar click
  $(document).on('click', '.f-item', function(){
    activeFolderId = parseInt($(this).attr('data-folder')||'0',10);
    renderSidebar();
    renderActiveFolder();
  });

  // Upload validation + upload
  $(document).on('change', '.upl-file', function(){
    var folderId = $(this).attr('data-folder_id');
    $("#chk-error_"+folderId).html('');

    var fileInput = document.getElementById('fileUpload_'+folderId);
    if (!fileInput || !fileInput.files) return;

    var files = fileInput.files;
    var allowedExtensions = ['.jpg','.jpeg','.png','.svg','.webp','.gif'];

    for (var i=0; i<files.length; i++){
      var nm = files[i].name || '';
      var ext = nm.substring(nm.lastIndexOf('.')).toLowerCase();
      if (allowedExtensions.indexOf(ext) === -1){
        $("#chk-error_"+folderId).html('<small class="text-danger">Invalid file type: '+escHtml(ext)+'</small>');
        $(".upl-file").val('');
        return false;
      }
    }

    var formData = new FormData();
    for (var i=0; i<files.length; i++) formData.append("images[]", files[i]);

    $.ajax({
      url: "<?= site_url('salesform/image-gallery/upload') ?>/" + leadId + "/" + sid + "/" + folderId,
      dataType:"json",
      cache:false,
      contentType:false,
      processData:false,
      data:formData,
      type:"POST",
      beforeSend:function(){ if (window.waitingDialog) waitingDialog.show('Processing...'); },
      complete:function(){ if (window.waitingDialog) waitingDialog.hide(); },
      success:function(resp){
        if (resp && resp.error === "No"){
          showMsg("ok", resp.msg || "Uploaded");
          loadAll();
        } else {
          showMsg("err", (resp && resp.msg) ? resp.msg : "Upload failed");
        }
      },
      error:function(){ showMsg("err", "Upload request failed"); }
    });
  });

  // Delete
  $(document).on('click', '.delete_image', function(e){
    e.preventDefault();
    var $btn = $(this);
    var delUrl = $btn.attr('data-del') || '';
    if (!delUrl){ showMsg("err","Delete URL missing"); return; }

    function doDelete(){
      $.ajax({
        type:"POST",
        url:delUrl,
        dataType:"json",
        beforeSend:function(){
          if (window.waitingDialog) waitingDialog.show('Processing...');
          $btn.prop('disabled', true);
        },
        success:function(resp){
          if (resp && resp.error === "No"){
            showMsg("ok", resp.msg || "Deleted");
            loadAll();
          } else {
            showMsg("err", (resp && resp.msg) ? resp.msg : "Delete failed");
          }
        },
        complete:function(){
          if (window.waitingDialog) waitingDialog.hide();
          $btn.prop('disabled', false);
        }
      });
    }

    if ($.confirm){
      $.confirm({
        icon:'fa fa-trash',
        theme:'modern',
        closeIcon:true,
        animation:'scale',
        type:'blue',
        title:'Delete this image?',
        content:'',
        buttons:{ formSubmit:{ text:'Yes', btnClass:'btn-blue', action:doDelete }, cancel:function(){} }
      });
    } else {
      if (confirm('Delete this image?')) doDelete();
    }
  });

  loadAll();

})();
</script>

<?php echo $this->endSection(); ?>
