<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<?php
  $perm = is_array($perm ?? null) ? $perm : ['view'=>1,'upload'=>0,'download'=>0,'delete'=>0];
?>

<div class="container-fluid py-3">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h4 class="mb-0"><?= esc($folder['name'] ?? 'Folder') ?></h4>
      <div class="text-muted small">
        Lead #<?= (int)$leadId ?> • <?= ((int)$sid > 0) ? 'System '.esc($sid) : 'Lead Level' ?>
      </div>
    </div>
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('salesform/image-gallery/'.$leadId.'/'.(int)$sid) ?>">Back</a>
  </div>

  <div id="msgBox"></div>

  <?php if ((int)($perm['upload'] ?? 0) === 1): ?>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="fw-semibold mb-2">Upload Images</div>
        <input type="file" id="imgFiles" multiple accept="image/*" class="form-control">
        <div class="form-text">Allowed: jpg, jpeg, png, webp, gif</div>
        <button class="btn btn-primary mt-2" id="btnUpload" type="button">Upload</button>
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-warning">You don’t have permission to upload images in this folder.</div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (empty($rows)): ?>
        <div class="alert alert-info mb-0">No images uploaded yet.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($rows as $r): ?>
            <?php $imgId = (int)($r['id'] ?? 0); ?>
            <div class="col-md-3">
              <div class="border rounded p-2 h-100">
                <div class="text-muted small text-truncate"><?= esc($r['file_name'] ?? '') ?></div>

                <div class="mt-2 d-flex gap-2 flex-wrap">
                  <?php if ((int)($perm['download'] ?? 0) === 1): ?>
                    <a class="btn btn-sm btn-outline-primary"
                       href="<?= site_url('salesform/image-gallery/download/'.$imgId) ?>">
                      Download
                    </a>
                  <?php endif; ?>

                  <?php if ((int)($perm['delete'] ?? 0) === 1): ?>
                    <button class="btn btn-sm btn-outline-danger btnDel" data-id="<?= $imgId ?>" type="button">
                      Delete
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<script>
(function(){
  function showMsg(type, text){
    var cls = (type === 'ok') ? 'alert-success' : 'alert-danger';
    document.getElementById('msgBox').innerHTML = '<div class="alert '+cls+'">'+text+'</div>';
  }

  var btnUpload = document.getElementById('btnUpload');
  if (btnUpload) {
    btnUpload.addEventListener('click', function(){
      var inp = document.getElementById('imgFiles');
      if (!inp || !inp.files || !inp.files.length) {
        showMsg('err', 'Please choose at least one image.');
        return;
      }

      var fd = new FormData();
      for (var i=0; i<inp.files.length; i++) {
        fd.append('images[]', inp.files[i]);
      }

      var xhr = new XMLHttpRequest();
      xhr.open('POST', "<?= site_url('salesform/image-gallery/upload/'.$leadId.'/'.(int)$sid.'/'.(int)$folderId) ?>", true);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      xhr.onreadystatechange = function(){
        if (xhr.readyState === 4) {
          try {
            var res = JSON.parse(xhr.responseText || '{}');
            if (res.error === 'No') {
              showMsg('ok', res.msg || 'Uploaded');
              setTimeout(function(){ location.reload(); }, 600);
            } else {
              showMsg('err', res.msg || 'Upload failed');
            }
          } catch(e) {
            showMsg('err', 'Upload failed');
          }
        }
      };

      xhr.send(fd);
    });
  }

  var delBtns = document.querySelectorAll('.btnDel');
  for (var j=0; j<delBtns.length; j++) {
    delBtns[j].addEventListener('click', function(){
      var id = this.getAttribute('data-id');
      if (!id) return;
      if (!confirm('Delete this image?')) return;

      var xhr = new XMLHttpRequest();
      xhr.open('POST', "<?= site_url('salesform/image-gallery/delete') ?>/"+id, true);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      xhr.onreadystatechange = function(){
        if (xhr.readyState === 4) {
          try {
            var res = JSON.parse(xhr.responseText || '{}');
            if (res.error === 'No') {
              showMsg('ok', res.msg || 'Deleted');
              setTimeout(function(){ location.reload(); }, 400);
            } else {
              showMsg('err', res.msg || 'Delete failed');
            }
          } catch(e) {
            showMsg('err', 'Delete failed');
          }
        }
      };
      xhr.send(null);
    });
  }
})();
</script>

<?php echo $this->endSection(); ?>
