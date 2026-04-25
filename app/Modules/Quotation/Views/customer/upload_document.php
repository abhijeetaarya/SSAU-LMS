<?= $this->extend('customer/layout') ?>

<?= $this->section('head') ?>
<style>
.cp-main{padding-bottom:140px !important;}
.cp-footer{display:none;}

/* Hero */
.ud-hero{background:linear-gradient(135deg,var(--dk) 0%,var(--dk2) 100%);border-radius:var(--r);padding:24px 28px;margin-bottom:18px;color:#fff;position:relative;overflow:hidden;}
.ud-hero::after{content:'';position:absolute;right:-10px;top:-10px;width:180px;height:180px;background:radial-gradient(circle,rgba(249,115,22,.15),transparent 70%);}
.ud-hero-content{position:relative;z-index:1;}
.ud-hero h3{font-size:1.15rem;font-weight:800;margin:0 0 4px;letter-spacing:-.3px;}
.ud-hero p{font-size:.78rem;opacity:.5;margin:0;}
.ud-hero-steps{display:flex;gap:16px;margin-top:12px;flex-wrap:wrap;}
.ud-hero-step{display:flex;align-items:center;gap:6px;font-size:.72rem;font-weight:600;color:rgba(255,255,255,.7);}
.ud-hero-step-num{width:22px;height:22px;border-radius:50%;background:rgba(249,115,22,.25);color:var(--cp);display:flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:800;}

/* Category cards */
.ud-cat{background:var(--card);border-radius:14px;margin-bottom:12px;border:1px solid var(--border);overflow:hidden;transition:all .2s;}
.ud-cat:hover{box-shadow:0 4px 16px rgba(0,0,0,.05);}
.ud-cat.has-files{border-color:#86efac;background:linear-gradient(135deg,#f0fdf4,#fff);}
.ud-cat-inner{display:flex;gap:16px;padding:16px;}
@media(max-width:480px){.ud-cat-inner{flex-direction:column;gap:10px;}}

/* Sample image */
.ud-sample{width:90px;height:90px;border-radius:12px;object-fit:cover;border:1px solid var(--border);cursor:pointer;flex-shrink:0;transition:transform .2s;box-shadow:0 2px 8px rgba(0,0,0,.06);}
.ud-sample:hover{transform:scale(1.05);box-shadow:0 4px 14px rgba(0,0,0,.1);}
.ud-sample-empty{width:90px;height:90px;border-radius:12px;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);border:2px dashed #cbd5e1;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:1.6rem;flex-shrink:0;}
@media(max-width:480px){.ud-sample,.ud-sample-empty{width:70px;height:70px;}}

.ud-cat-body{flex:1;display:flex;flex-direction:column;justify-content:center;min-width:0;}
.ud-cat-title{font-weight:700;font-size:.88rem;color:var(--dk);margin-bottom:2px;}
.ud-cat-hint{font-size:.74rem;color:var(--muted);margin-bottom:10px;}

/* Choose files button */
.ud-file-label{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:10px;font-size:.78rem;font-weight:600;color:var(--cp);background:var(--cp-l);border:1.5px dashed rgba(249,115,22,.35);cursor:pointer;transition:all .15s;}
.ud-file-label:hover{background:#fff7ed;border-color:var(--cp);box-shadow:0 2px 8px rgba(249,115,22,.1);transform:translateY(-1px);}
.ud-file-label input{display:none;}

/* Selected file chips */
.ud-selected{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px;}
.ud-sel-chip{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;background:var(--cp-l);border:1px solid rgba(249,115,22,.2);border-radius:50px;font-size:.7rem;font-weight:500;color:var(--dk);}
.ud-sel-chip .fname{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:130px;}
.ud-sel-chip i{color:var(--cp);font-size:.55rem;}

/* Previously uploaded */
.ud-uploaded{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px;padding-top:8px;border-top:1px dashed var(--border);}
.ud-up-label{font-size:.66rem;font-weight:700;color:var(--green);width:100%;margin-bottom:2px;display:flex;align-items:center;gap:4px;}
.ud-up-thumb{width:38px;height:38px;border-radius:8px;object-fit:cover;border:1px solid #d1fae5;cursor:pointer;transition:transform .15s;}
.ud-up-thumb:hover{transform:scale(1.1);}
.ud-up-file{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;background:#ecfdf5;border:1px solid #d1fae5;border-radius:50px;font-size:.68rem;font-weight:500;color:var(--green);}
.ud-up-file a{color:inherit;text-decoration:none;}

/* Bottom bar */
.ud-bottom{position:fixed;bottom:0;left:0;right:0;background:rgba(255,255,255,.97);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-top:1px solid var(--border);box-shadow:0 -4px 20px rgba(0,0,0,.08);padding:14px 16px;z-index:200;display:flex;justify-content:center;}

/* Loader */
.ud-loader{display:none;position:fixed;inset:0;background:rgba(255,255,255,.9);z-index:250;align-items:center;justify-content:center;flex-direction:column;gap:12px;}
.ud-loader.show{display:flex;}
.ud-loader-spinner{width:48px;height:48px;border:3px solid var(--border);border-top-color:var(--cp);border-radius:50%;animation:udSpin .8s linear infinite;}
@keyframes udSpin{to{transform:rotate(360deg)}}

/* Success overlay */
.ud-success{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);backdrop-filter:blur(4px);z-index:300;align-items:center;justify-content:center;padding:20px;}
.ud-success.show{display:flex;}
.ud-success-box{background:#fff;border-radius:20px;padding:32px 36px;text-align:center;max-width:380px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.15);}
.ud-success-icon{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#ecfdf5,#d1fae5);color:var(--green);display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto 14px;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $l = $lead ?? []; ?>

<!-- Hero -->
<div class="ud-hero">
    <svg style="position:absolute;right:-10px;top:-10px;width:180px;height:180px;color:rgba(249,115,22,.4);opacity:.3"><use href="#cp-solar"/></svg>
    <div class="ud-hero-content">
        <h3><i class="fas fa-cloud-upload-alt me-2" style="opacity:.6"></i>Upload Documents</h3>
        <p>Help us process your installation faster</p>
        <div class="ud-hero-steps">
            <div class="ud-hero-step"><div class="ud-hero-step-num">1</div>Choose files</div>
            <div class="ud-hero-step"><div class="ud-hero-step-num">2</div>Click Upload</div>
            <div class="ud-hero-step"><div class="ud-hero-step-num">3</div>Done!</div>
        </div>
    </div>
</div>

<!-- Categories -->
<form id="uploadForm">
    <input type="hidden" name="encrypted_id" value="<?= esc($encryptedId) ?>">
    <?php foreach($categories as $dc):
        $catId = (int)$dc['id'];
        $existingFiles = $filesByCat[$catId] ?? [];
    ?>
    <div class="ud-cat <?= !empty($existingFiles) ? 'has-files' : '' ?>" data-cat="<?= $catId ?>">
        <div class="ud-cat-inner">
            <?php if(!empty($dc['sample_image'])):?>
            <img src="<?= esc($dc['sample_image']) ?>" class="ud-sample" alt="Example" onclick="window.open(this.src)">
            <?php else:?>
            <div class="ud-sample-empty"><i class="far fa-image"></i></div>
            <?php endif;?>
            <div class="ud-cat-body">
                <div class="ud-cat-title"><?= esc($dc['name']) ?></div>
                <div class="ud-cat-hint">Please upload a picture of your <?= esc(strtolower($dc['name'])) ?></div>
                <input type="hidden" name="doc_type[]" value="<?= $catId ?>">
                <label class="ud-file-label"><i class="fas fa-plus-circle"></i>Choose Files<input type="file" name="images_<?= $catId ?>[]" multiple accept="image/*,.pdf,.doc,.docx"></label>
                <div class="ud-selected" id="selected_<?= $catId ?>"></div>
                <?php if(!empty($existingFiles)):?>
                <div class="ud-uploaded">
                    <div class="ud-up-label"><i class="fas fa-check-circle"></i>Previously uploaded</div>
                    <?php foreach($existingFiles as $ef):
                        $isImg = in_array(strtolower($ef['filetype'] ?? ''), ['jpg','jpeg','png','gif','webp']);
                    ?>
                    <?php if($isImg):?>
                    <img src="<?= esc($ef['fileurl']) ?>" class="ud-up-thumb" onclick="window.open(this.src)" title="<?= esc($ef['filename']) ?>">
                    <?php else:?>
                    <div class="ud-up-file"><a href="<?= esc($ef['fileurl']) ?>" target="_blank"><i class="fas fa-file me-1"></i><?= esc($ef['filename']) ?></a></div>
                    <?php endif;?>
                    <?php endforeach;?>
                </div>
                <?php endif;?>
            </div>
        </div>
    </div>
    <?php endforeach;?>
</form>

<!-- Bottom bar -->
<div class="ud-bottom">
    <button type="button" class="cp-btn cp-btn-primary" id="btnUpload" style="padding:11px 36px;font-size:.88rem;border-radius:12px">
        <i class="fas fa-cloud-upload-alt"></i>Upload Documents
    </button>
</div>

<!-- Loader -->
<div class="ud-loader" id="udLoader">
    <div class="ud-loader-spinner"></div>
    <div style="font-size:.86rem;font-weight:600;color:var(--dk)">Uploading your documents...</div>
    <div style="font-size:.72rem;color:var(--muted)">Please don't close this page</div>
</div>

<!-- Success -->
<div class="ud-success" id="udSuccess">
    <div class="ud-success-box">
        <div class="ud-success-icon"><i class="fas fa-check"></i></div>
        <div style="font-size:1.1rem;font-weight:800;color:var(--dk);margin-bottom:4px" id="udSuccessMsg">Upload Complete!</div>
        <div style="font-size:.82rem;color:var(--muted);margin-bottom:16px">Your documents have been received. Thank you!</div>
        <div style="display:flex;gap:8px;justify-content:center;">
            <button type="button" class="cp-btn cp-btn-primary cp-btn-sm" onclick="location.reload()"><i class="fas fa-plus"></i>Upload More</button>
            <a href="<?= site_url("customer/portal/{$encryptedId}") ?>" class="cp-btn cp-btn-outline cp-btn-sm"><i class="fas fa-home"></i>Home</a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function(){
    var CSRF_NAME='<?= csrf_token() ?>',CSRF_HASH='<?= csrf_hash() ?>';
    var selectedFiles={};

    document.querySelectorAll('input[type="file"]').forEach(function(input){
        input.addEventListener('change',function(){
            var catId=this.name.replace('images_','').replace('[]','');
            var container=document.getElementById('selected_'+catId);
            if(!container) return;
            selectedFiles[catId]=this.files;
            var html='';
            Array.from(this.files).forEach(function(f){
                html+='<div class="ud-sel-chip"><i class="fas fa-paperclip"></i><span class="fname">'+esc(f.name)+'</span></div>';
            });
            container.innerHTML=html;
            updateBtn();
        });
    });

    function updateBtn(){
        var has=Object.keys(selectedFiles).some(function(k){return selectedFiles[k]&&selectedFiles[k].length>0;});
        document.getElementById('btnUpload').disabled=!has;
    }
    updateBtn();

    document.getElementById('btnUpload').addEventListener('click',function(){
        var fd=new FormData(document.getElementById('uploadForm'));
        fd.append(CSRF_NAME,CSRF_HASH);
        var total=0;
        Object.keys(selectedFiles).forEach(function(k){if(selectedFiles[k])total+=selectedFiles[k].length;});
        if(!total) return;
        document.getElementById('udLoader').classList.add('show');
        this.disabled=true;
        fetch('<?= site_url("upload-document-process") ?>',{method:'POST',body:fd})
        .then(function(r){return r.json();})
        .then(function(data){
            document.getElementById('udLoader').classList.remove('show');
            if(data.error==='No'){
                document.getElementById('udSuccessMsg').textContent=data.message||'Upload Complete!';
                document.getElementById('udSuccess').classList.add('show');
            } else {
                alert(data.message||'Upload failed.');
                document.getElementById('btnUpload').disabled=false;
            }
        }).catch(function(){
            document.getElementById('udLoader').classList.remove('show');
            alert('Something went wrong.');
            document.getElementById('btnUpload').disabled=false;
        });
    });

    function esc(s){if(!s)return '';var d=document.createElement('div');d.appendChild(document.createTextNode(s));return d.innerHTML;}
})();
</script>
<?= $this->endSection() ?>
