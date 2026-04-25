<?= $this->extend('customer/layout') ?>

<?= $this->section('head') ?>
<style>
.doc-hero{background:linear-gradient(135deg,var(--dk) 0%,var(--dk2) 100%);border-radius:var(--r);padding:24px 28px;margin-bottom:18px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;position:relative;overflow:hidden;}
.doc-hero::after{content:'';position:absolute;right:0;top:0;width:200px;height:100%;background:radial-gradient(circle at 80% 50%,rgba(249,115,22,.12),transparent 70%);}
.doc-hero-left{position:relative;z-index:1;}
.doc-hero h3{font-size:1.15rem;font-weight:800;margin:0 0 2px;letter-spacing:-.3px;}
.doc-hero p{font-size:.78rem;opacity:.5;margin:0;}
.doc-hero-right{position:relative;z-index:1;}

.doc-section{margin-bottom:20px;}
.doc-section-head{display:flex;align-items:center;gap:8px;margin-bottom:10px;}
.doc-section-icon{width:28px;height:28px;border-radius:8px;background:var(--cp-l);color:var(--cp);display:flex;align-items:center;justify-content:center;font-size:.65rem;flex-shrink:0;}
.doc-section-label{font-size:.76rem;font-weight:700;color:var(--dk);flex:1;}
.doc-section-count{font-size:.64rem;font-weight:600;color:var(--muted);background:var(--bg);padding:2px 8px;border-radius:50px;}

.doc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px;}
@media(max-width:640px){.doc-grid{grid-template-columns:1fr;}}

.doc-item{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;background:var(--card);border:1px solid var(--border);transition:all .2s;text-decoration:none;color:var(--txt);}
.doc-item:hover{border-color:var(--cp);box-shadow:0 4px 16px rgba(249,115,22,.08);transform:translateY(-1px);}
.doc-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0;}
.doc-icon-pdf{background:#fef2f2;color:#dc2626;}
.doc-icon-img{background:#eff6ff;color:#3b82f6;}
.doc-icon-doc{background:#eff6ff;color:#1d4ed8;}
.doc-icon-xls{background:#ecfdf5;color:#059669;}
.doc-icon-other{background:#f3f4f6;color:#6b7280;}
.doc-thumb{width:40px;height:40px;border-radius:10px;object-fit:cover;flex-shrink:0;}
.doc-info{flex:1;min-width:0;}
.doc-name{font-size:.8rem;font-weight:600;color:var(--dk);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.doc-date{font-size:.66rem;color:var(--muted);margin-top:1px;}
.doc-dl-btn{width:32px;height:32px;border-radius:50%;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:.65rem;color:var(--muted);flex-shrink:0;transition:all .2s;}
.doc-item:hover .doc-dl-btn{background:var(--cp);color:#fff;box-shadow:0 3px 10px rgba(249,115,22,.2);transform:scale(1.1);}

.doc-empty{text-align:center;padding:50px 20px;}
.doc-empty-icon{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:1.4rem;color:#cbd5e1;}
.doc-empty h4{font-size:.92rem;font-weight:700;color:var(--dk);margin:0 0 4px;}
.doc-empty p{font-size:.78rem;color:var(--muted);margin:0 0 14px;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$iconClass = function($name) {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf'])) return ['fas fa-file-pdf', 'doc-icon-pdf'];
    if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) return ['fas fa-image', 'doc-icon-img'];
    if (in_array($ext, ['doc','docx'])) return ['fas fa-file-word', 'doc-icon-doc'];
    if (in_array($ext, ['xls','xlsx'])) return ['fas fa-file-excel', 'doc-icon-xls'];
    return ['fas fa-file-alt', 'doc-icon-other'];
};
$isImage = function($name) {
    return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg','jpeg','png','gif','webp']);
};
?>

<!-- Hero -->
<div class="doc-hero">
    <div class="doc-hero-left">
        <h3><i class="fas fa-folder-open me-2" style="opacity:.6"></i>My Documents</h3>
        <p><?= $totalFiles ?> document<?= $totalFiles !== 1 ? 's' : '' ?> available</p>
    </div>
    <?php if($totalFiles > 0):?>
    <div class="doc-hero-right">
        <a href="<?= site_url("customer/portal/{$encryptedId}/documents/download-all") ?>" class="cp-btn cp-btn-primary">
            <i class="fas fa-download"></i>Download All (ZIP)
        </a>
    </div>
    <?php endif;?>
</div>

<?php if(empty($grouped)):?>
<!-- Empty state -->
<div class="doc-empty">
    <div class="doc-empty-icon"><i class="far fa-folder-open"></i></div>
    <h4>No documents yet</h4>
    <p>Documents shared by our team will appear here once available.</p>
    <a href="<?= site_url("upload-document/{$encryptedId}") ?>" class="cp-btn cp-btn-primary cp-btn-sm">
        <i class="fas fa-cloud-upload-alt"></i>Upload Your Documents
    </a>
</div>
<?php else:?>
    <?php foreach($grouped as $catName => $files):?>
    <div class="doc-section">
        <div class="doc-section-head">
            <div class="doc-section-icon"><i class="fas fa-folder"></i></div>
            <div class="doc-section-label"><?= esc($catName) ?></div>
            <span class="doc-section-count"><?= count($files) ?> file<?= count($files) > 1 ? 's' : '' ?></span>
        </div>
        <div class="doc-grid">
            <?php foreach($files as $f):
                $ic = $iconClass($f['filename'] ?? '');
                $isImg = $isImage($f['filename'] ?? '');
            ?>
            <a href="<?= esc($f['fileurl'] ?? '#') ?>" target="_blank" class="doc-item">
                <?php if($isImg):?>
                <img src="<?= esc($f['fileurl']) ?>" class="doc-thumb" alt="">
                <?php else:?>
                <div class="doc-icon <?= $ic[1] ?>"><i class="<?= $ic[0] ?>"></i></div>
                <?php endif;?>
                <div class="doc-info">
                    <div class="doc-name"><?= esc($f['filename'] ?? 'Document') ?></div>
                    <div class="doc-date"><?= !empty($f['uploaded_on']) ? date('d M Y', strtotime($f['uploaded_on'])) : '' ?></div>
                </div>
                <div class="doc-dl-btn"><i class="fas fa-arrow-down"></i></div>
            </a>
            <?php endforeach;?>
        </div>
    </div>
    <?php endforeach;?>
<?php endif;?>

<?= $this->endSection() ?>
