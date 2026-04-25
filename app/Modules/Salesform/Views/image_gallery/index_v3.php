<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
/* ======= Modern Professional Gallery ======= */
.g-wrap{ padding:18px 22px; }
.g-card{
  border:1px solid #e5e7eb; border-radius:16px; background:#fff;
  box-shadow:0 10px 30px rgba(0,0,0,.06);
}
.g-head{
  padding:16px 18px; border-bottom:1px solid #eef2f7;
  display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;
}
.g-title{ margin:0; font-size:18px; font-weight:800; color:#111827; }
.g-sub{ margin-top:4px; font-size:12px; color:#6b7280; }
.g-body{ padding:16px 18px 6px; }
.g-foot{ padding:14px 18px; border-top:1px solid #eef2f7; text-align:center; }

#msgBox .alert{ border-radius:12px; }

/* Folder section */
.folder{
  border:1px solid #e5e7eb; border-radius:14px; background:#fbfcfe;
  margin-bottom:14px; overflow:hidden;
}
.folder-hd{
  background:#fff;
  border-bottom:1px solid #eef2f7;
  padding:12px 14px;
  display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;
  position:sticky; top:0; z-index:2;
}
.folder-left{ min-width:180px; }
.folder-name{ margin:0; font-size:14px; font-weight:900; color:#111827; letter-spacing:.2px; }
.folder-meta{ font-size:12px; color:#6b7280; margin-top:2px; }
.folder-right{ display:flex; align-items:center; gap:10px; }

.perm-badge{
  font-size:11px; padding:6px 10px; border-radius:999px;
  border:1px solid #e5e7eb; background:#f3f4f6; color:#111827; white-space:nowrap;
}
.perm-badge.full{ background:#ecfdf5; border-color:#bbf7d0; }
.perm-badge.upload{ background:#eff6ff; border-color:#bfdbfe; }
.perm-badge.read{ background:#f3f4f6; }

.upload-box{
  background:#fff;
  border:1px dashed #d1d5db;
  border-radius:12px;
  padding:10px 12px;
  min-width:280px;
}
.upload-help{ font-size:11px; color:#6b7280; margin-top:6px; }

/* Grid */
.grid{
  padding:12px 14px 14px;
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(210px,1fr));
  gap:12px;
}
.card-img{
  border:1px solid #e5e7eb; border-radius:14px; background:#fff;
  overflow:hidden;
  transition: transform .12s ease, box-shadow .12s ease;
  position:relative;
}
.card-img:hover{ transform:translateY(-1px); box-shadow:0 12px 24px rgba(0,0,0,.10); }

.thumb{
  width:100%; height:170px; object-fit:contain; background:#fff;
  display:block; padding:10px; border-bottom:1px solid #eef2f7;
}
.meta{
  padding:10px 12px;
}
.fname{
  font-size:12px; font-weight:900; color:#111827;
  white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.fsub{
  font-size:11px; color:#6b7280; margin-top:6px; line-height:1.35;
}
.actions{
  position:absolute; top:10px; right:10px;
  display:flex; gap:8px;
  opacity:0; transform:translateY(-4px);
  transition: opacity .12s ease, transform .12s ease;
}
.card-img:hover .actions{ opacity:1; transform:translateY(0); }
.actions .btn{
  padding:4px 10px; font-size:12px; border-radius:10px;
  background:#fff;
}

/* Click overlay cursor */
.thumb-wrap{ cursor:pointer; }
.empty-note{ padding:12px 14px 16px; color:#6b7280; font-size:12px; }
</style>

<div class="container-fluid g-wrap" id="page_layout">
  <div class="g-card">
    <div class="g-head">
      <div>
        <h3 class="g-title">Image Gallery</h3>
        <div class="g-sub">
          Lead #<?= (int)$leadId ?><?= isset($sid) && (int)$sid > 0 ? " • System #".(int)$sid : "" ?>
        </div>
      </div>
      <div class="g-sub" id="countInfo"></div>
    </div>

    <div class="g-body">
      <div id="msgBox"></div>
      <div id="folderWrap">
        <div class="text-muted small py-4 text-center">Loading folders...</div>
      </div>
    </div>

    <div class="g-foot">
      <a href="<?= esc(site_url('salesform/'.$leadId)) ?>" class="btn btn-warning me-1 px-4">Back</a>
      <a href="#" class="btn btn-danger px-4" onclick="history.back();return false;">Close</a>
    </div>
  </div>
</div>

<?php echo $phptojs; ?>

<!-- ✅ Bootstrap Preview Modal (folder name top + file name bottom) -->
<div class="modal fade" id="imgPreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content" style="border-radius:16px; overflow:hidden;">
      <div class="modal-header" style="background:#111827; color:#fff;">
        <div>
          <div style="font-weight:900; font-size:14px;" id="pvFolder">Folder</div>
          <div style="opacity:.8; font-size:12px;">Preview</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" style="background:#0b1220;">
        <div class="d-flex justify-content-center align-items-center" style="min-height:60vh;">
          <img id="pvImg" src="" alt="preview" style="max-width:100%; max-height:75vh; object-fit:contain;">
        </div>
      </div>
      <div class="modal-footer" style="justify-content:space-between;">
        <div style="font-size:12px; color:#111827; font-weight:800;" id="pvFile">File name</div>
        <div class="d-flex gap-2">
          <a href="#" target="_blank" class="btn btn-outline-primary btn-sm" id="pvDownload">Download</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){

  var folderMap = {};
  var totalCount = 0;

  function escHtml(str){
    if (!str) return "";
    return String(str)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
      .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
  }

  function showMsg(type, msg) {
    var cls = (type === "ok") ? "alert-success" : "alert-danger";
    $("#msgBox").html('<div class="alert '+cls+' py-2 mb-3">'+ msg +'</div>');
    setTimeout(function(){ $("#msgBox").html(''); }, 3500);
  }

  function bytesToSize(bytes){
    bytes = parseInt(bytes || 0, 10);
    if (!bytes) return '';
    var sizes = ['Bytes','KB','MB','GB'];
    var i = Math.floor(Math.log(bytes)/Math.log(1024)); if (i < 0) i = 0;
    return (bytes / Math.pow(1024, i)).toFixed(i===0?0:2) + ' ' + sizes[i];
  }

  function permBadge(perm){
    perm = perm || {};
    if (perm.view != 1) return '';

    var u = (perm.upload == 1);
    var d = (perm.download == 1);
    var x = (perm.delete == 1);

    if (!u && !d && !x) return '<span class="perm-badge read">Read only</span>';
    if (u && !d && !x)  return '<span class="perm-badge upload">Upload only</span>';
    if (u && d && x)    return '<span class="perm-badge full">Full access</span>';
    return '<span class="perm-badge">Limited</span>';
  }

  function buildImgCard(r, perm, folderName){
    var previewUrl = r._download || '';
    var thumbUrl   = r.fileurl || r.file_url || r.public_url || previewUrl;

    var createdOn  = escHtml(r.created_on || r.created_at || '');
    var uploadedBy = escHtml(r.uploaded_by || r.user_name || '');
    var fileName   = escHtml(r.file_name || '');
    var fileSize   = bytesToSize(r.file_size || 0);
    var id         = parseInt(r.id || 0, 10);

    if (!previewUrl) previewUrl = thumbUrl || '';

    var html = '';
    html += '<div class="card-img">';
    html += '  <div class="actions">';
    if (perm && perm.download == 1 && previewUrl) {
      html += '    <a class="btn btn-outline-primary btn-sm" href="'+ escHtml(previewUrl) +'" target="_blank">Download</a>';
    }
    if (perm && perm.delete == 1) {
      html += '    <button type="button" class="btn btn-outline-danger btn-sm delete_image" data-del="'+ escHtml(r._delete || '') +'">Delete</button>';
    }
    html += '  </div>';

    // ✅ Click to open preview modal (folder name top + file name bottom)
    html += '  <div class="thumb-wrap open_preview"'
         +  ' data-folder="'+ escHtml(folderName || '') +'"'
         +  ' data-file="'+ escHtml(fileName || '') +'"'
         +  ' data-img="'+ escHtml(thumbUrl || '') +'"'
         +  ' data-dl="'+ escHtml(previewUrl || '') +'"'
         +  '>';
    html += '    <img class="thumb" src="'+ escHtml(thumbUrl) +'" alt="image" loading="lazy">';
    html += '  </div>';

    html += '  <div class="meta">';
    html += '    <div class="fname" title="'+ fileName +'">'+ fileName +'</div>';
    html += '    <div class="fsub">';
    if (fileSize) html += 'Size: '+ escHtml(fileSize) +'<br>';
    if (createdOn) html += 'Created: '+ createdOn +'<br>';
    if (uploadedBy) html += 'By: <span class="text-dark">'+ uploadedBy +'</span>';
    html += '    </div>';
    html += '  </div>';
    html += '</div>';

    return html;
  }

  function renderAllFolders(){
    totalCount = 0;

    if (!folders || !folders.length){
      $("#folderWrap").html('<div class="text-muted small py-4 text-center">No folders configured.</div>');
      $("#countInfo").text('');
      return;
    }

    var out = '';

    for (var i=0; i<folders.length; i++){
      var f = folders[i];
      if (!f || !f.id) continue;

      var d = folderMap[String(f.id)] || null;
      var perm = (d && d.perm) ? d.perm : (f._perm || {});
      var rows = (d && d.rows) ? d.rows : [];

      // ✅ hide folder if view not allowed
      if (!perm || perm.view != 1) continue;

      totalCount += rows.length;

      out += '<div class="folder" data-folder="'+ f.id +'">';
      out += '  <div class="folder-hd">';
      out += '    <div class="folder-left">';
      out += '      <p class="folder-name">'+ escHtml(f.name || '') +'</p>';
      out += '      <div class="folder-meta">'+ rows.length +' image(s)</div>';
      out += '    </div>';

      out += '    <div class="folder-right">';
      out +=        permBadge(perm);

      // upload control
      if (perm.upload == 1) {
        out += '  <div class="upload-box">';
        out += '    <input type="file" id="fileUpload_'+ f.id +'" class="upl-file form-control form-control-sm" data-folder_id="'+ f.id +'" multiple>';
        out += '    <div class="upload-help">Allowed: JPG, PNG, WEBP, SVG, GIF</div>';
        out += '    <div id="chk-error_'+ f.id +'"></div>';
        out += '  </div>';
      }
      out += '    </div>';
      out += '  </div>';

      if (rows.length){
        out += '<div class="grid">';
        for (var r=0; r<rows.length; r++) out += buildImgCard(rows[r], perm, f.name);
        out += '</div>';
      } else {
        out += '<div class="empty-note">No images uploaded.</div>';
      }

      out += '</div>';
    }

    if (!out) out = '<div class="text-muted small py-4 text-center">No accessible folders.</div>';

    $("#folderWrap").html(out);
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
    $("#folderWrap").html('<div class="text-muted small py-4 text-center">Loading...</div>');
    var reqs = [];
    for (var i=0; i<folders.length; i++){
      if (!folders[i] || !folders[i].id) continue;
      reqs.push(loadFolder(folders[i].id));
    }
    $.when.apply($, reqs).always(function(){ renderAllFolders(); });
  }

  // ✅ Preview modal open
  $(document).on('click', '.open_preview', function(e){
    e.preventDefault();
    var folder = $(this).attr('data-folder') || 'Folder';
    var file   = $(this).attr('data-file') || '';
    var img    = $(this).attr('data-img') || '';
    var dl     = $(this).attr('data-dl') || '';

    $("#pvFolder").text(folder);
    $("#pvFile").text(file);
    $("#pvImg").attr('src', img);
    $("#pvDownload").attr('href', dl || img || '#');

    // Bootstrap modal (BS5 required)
    if (window.bootstrap && bootstrap.Modal) {
      new bootstrap.Modal(document.getElementById('imgPreviewModal')).show();
    } else {
      // fallback open in new tab
      if (dl) window.open(dl, '_blank');
      else if (img) window.open(img, '_blank');
    }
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
        $("#chk-error_"+folderId).html('<small class="text-danger">Invalid file type: '+ escHtml(ext) +'</small>');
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
        title:'Are you sure you want to delete this image?',
        content:'',
        buttons:{ formSubmit:{ text:'Yes', btnClass:'btn-blue', action:doDelete }, cancel:function(){} }
      });
    } else {
      if (confirm('Are you sure you want to delete this image?')) doDelete();
    }
  });

  loadAll();

})();
</script>

<?php echo $this->endSection(); ?>
