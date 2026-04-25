<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Quotation <?= esc($arLeadInfo['quotation_no'] ?? '') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{--green:#027a48;--teal:#0d9488;--navy:#0f172a;}
body{background:#f1f5f9;margin:0;font-family:'Inter',-apple-system,sans-serif;-webkit-text-size-adjust:100%;}

/* A4 pages wrapper */
.qpages-wrap{padding:0 16px;overflow-x:hidden;}

.pageforprint{padding:0;box-shadow:0 2px 16px rgba(0,0,0,.1);box-sizing:border-box;width:210mm;min-height:297mm;margin:0 auto 24px;position:relative;background:#fff;overflow:hidden;}

/* Mobile: scale-to-fit approach */
@media(max-width:850px){
    .pageforprint{
        width:100%;min-height:auto;box-shadow:0 1px 6px rgba(0,0,0,.08);
        margin-bottom:12px;border-radius:8px;overflow:hidden;
    }
    /* Scale inner content for tables that overflow */
    .pageforprint table{table-layout:auto!important;word-break:break-word;}
    .pageforprint img{max-width:100%!important;height:auto!important;}
    .pageforprint td,.pageforprint th{word-break:break-word;overflow-wrap:break-word;}
}

@media(max-width:576px){
    .qpages-wrap{padding:0 6px;}
    .pageforprint{
        font-size:11px;border-radius:6px;margin-bottom:8px;
    }
    /* Shrink fixed paddings on mobile */
    .pageforprint > div[style*="padding-left:40px"],
    .pageforprint > div[style*="padding-left:35px"]{
        padding-left:12px!important;padding-right:12px!important;
    }
    .pageforprint div[style*="padding-left:35px"]{
        padding-left:10px!important;padding-right:10px!important;
    }
    .pageforprint div[style*="margin-left:10px"]{
        margin-left:4px!important;margin-right:4px!important;
    }
    .pageforprint h2[style*="font-size:48px"]{font-size:28px!important;}
    .pageforprint h2[style*="font-size:38px"]{font-size:22px!important;}
    .pageforprint span[style*="font-size:25px"]{font-size:18px!important;}
    .pageforprint span[style*="font-size:38px"]{font-size:22px!important;}
    .pageforprint div[style*="margin-top:250px"]{margin-top:80px!important;}
    .pageforprint div[style*="margin-top:130px"]{margin-top:40px!important;}
    .pageforprint div[style*="padding-left:175px"]{padding-left:12px!important;}
    .pageforprint div[style*="margin-left: 70px"]{margin-left:8px!important;}
    .pageforprint span[style*="font-size:62px"]{font-size:32px!important;}
}

@media print{
    .cq-bar,.cq-fab,.cq-footer,.cq-section{display:none!important;}
    .pageforprint{box-shadow:none;margin:0;width:210mm;min-height:297mm;page-break-after:always;border-radius:0;}
    .pageforprint:last-child{page-break-after:avoid;}
    body{background:#fff;}
    .qpages-wrap{padding:0;}
}

.cq-bar{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.95);backdrop-filter:blur(8px);border-bottom:1px solid #e5e7eb;padding:8px 16px;}
.cq-bar-inner{max-width:210mm;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:6px;}
.cq-bar h6{margin:0;font-size:.88rem;font-weight:700;color:var(--navy);}
.cq-bar .sub{font-size:.72rem;color:#94a3b8;}

.cq-fab{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:100;display:flex;gap:8px;}
.fab-btn{padding:12px 24px;border-radius:50px;font-size:.85rem;font-weight:700;border:none;cursor:pointer;box-shadow:0 4px 20px rgba(0,0,0,.15);transition:all .15s;display:inline-flex;align-items:center;gap:8px;text-decoration:none;}
.fab-approve{background:var(--green);color:#fff;}
.fab-approve:hover{background:#065f46;transform:translateY(-2px);}
.fab-docs{background:#fff;color:#475467;border:1px solid #d0d5dd;}
.fab-docs:hover{background:#f9fafb;transform:translateY(-2px);}

/* Approval section (full page, not modal) */
.cq-section{max-width:210mm;margin:0 auto 20px;padding:0 16px;}
.approve-card{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.06);overflow:hidden;}
.approve-head{background:linear-gradient(135deg,#f0fdf4,#ecfdf3);padding:20px 24px;border-bottom:1px solid #a6f4c5;}
.approve-head h5{margin:0;font-weight:800;color:var(--green);font-size:1.1rem;}
.approve-body{padding:20px 24px;}

/* System comparison */
.sys-compare{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin-bottom:20px;}
.sys-card{border:2px solid #e5e7eb;border-radius:12px;padding:16px;cursor:pointer;transition:all .15s;position:relative;}
.sys-card:hover{border-color:var(--teal);box-shadow:0 2px 12px rgba(13,148,136,.1);}
.sys-card.selected{border-color:var(--green);background:#f0fdf4;box-shadow:0 2px 12px rgba(2,122,72,.15);}
.sys-card.selected::after{content:'✓';position:absolute;top:10px;right:12px;width:24px;height:24px;background:var(--green);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;}
.sys-card .sys-title{font-size:.85rem;font-weight:700;color:var(--navy);margin-bottom:8px;}
.sys-card .sys-stats{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;}
.sys-card .sys-stat{background:#f8fafc;border-radius:6px;padding:4px 10px;font-size:.7rem;color:#475467;}
.sys-card .sys-stat b{color:var(--navy);}
.sys-card .sys-products{font-size:.75rem;color:#667085;border-top:1px solid #f2f4f7;padding-top:8px;margin-top:8px;}
.sys-card .sys-products .sp-row{display:flex;justify-content:space-between;padding:2px 0;}
.sys-card .sys-deductions{font-size:.72rem;color:#94a3b8;margin-top:6px;}
.sys-card .sys-price{font-size:1.3rem;font-weight:800;color:var(--green);margin-top:10px;}
.sys-card .sys-price-label{font-size:.7rem;color:#667085;}

/* Signature area */
.sig-area{background:#f8fafc;border-radius:10px;padding:16px;margin-top:16px;}
.sig-canvas{border:2px dashed #d0d5dd;border-radius:10px;background:#fff;width:100%;height:180px;touch-action:none;cursor:crosshair;}
@media(min-width:768px){.sig-canvas{height:200px;}}

/* Docs offcanvas */
.doc-oc{width:400px;max-width:100vw;}
.doc-cat-title{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;padding:12px 0 6px;}
.doc-item{display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:8px;margin:2px 0;transition:background .1s;}
.doc-item:hover{background:#f8fafc;}
.doc-icon{width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0;}
.doc-icon-pdf{background:#fef3f2;color:#b42318;}
.doc-icon-img{background:#eff8ff;color:#175cd3;}
.doc-icon-doc{background:#f0fdf4;color:#15803d;}
.doc-item a{flex:1;color:#344054;text-decoration:none;font-size:.82rem;font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.doc-item a:hover{color:#696cff;}
.doc-item .doc-type{font-size:.65rem;font-weight:600;padding:2px 6px;border-radius:4px;background:#f1f5f9;color:#475467;flex-shrink:0;}

/* Approved */
.approved-banner{max-width:210mm;margin:0 auto 20px;background:#f0fdf4;border:1px solid #a6f4c5;border-radius:14px;padding:24px;text-align:center;}
.approved-banner i{font-size:2rem;color:var(--green);}

.cq-footer{max-width:210mm;margin:0 auto;text-align:center;padding:16px 16px 80px;font-size:.72rem;color:#94a3b8;}

/* Mobile adjustments for approval area */
@media(max-width:576px){
    .cq-bar{padding:6px 10px;}
    .cq-bar h6{font-size:.8rem;}
    .cq-section{padding:0 6px;}
    .approve-head{padding:14px 16px;}
    .approve-head h5{font-size:.95rem;}
    .approve-body{padding:14px 16px;}
    .sys-compare{grid-template-columns:1fr;gap:10px;}
    .sys-card .sys-price{font-size:1.1rem;}
    .sig-area{padding:12px;}
    .cq-fab{bottom:12px;gap:6px;}
    .fab-btn{padding:10px 18px;font-size:.8rem;}
    .approved-banner{margin:0 6px 16px;padding:18px;}
    .doc-oc{width:100vw;}
}
</style>
</head>
<body>
<?php
$q = $arLeadInfo ?? [];
$hasDocs = !empty($customerDocs['categories']) || !empty($customerDocs['products']) || !empty($customerDocs['shared']);
$multiSystem = count($systems) > 1;
$systemsJson = json_encode($systems);
?>

<!-- Sticky Bar -->
<div class="cq-bar">
    <div class="cq-bar-inner">
        <div>
            <h6><?= esc($appConfig->alias_name ?? $appConfig->company_name ?? '') ?></h6>
            <div class="sub"><?= esc($q['quotation_no'] ?? '') ?> &middot; <?= esc($q['customer_name'] ?? '') ?></div>
        </div>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()" style="border-radius:6px;font-size:.78rem"><i class="fas fa-print me-1"></i>Print</button>
    </div>
</div>

<!-- Quotation Pages -->
<div class="qpages-wrap">
    <?= view('\Modules\Quotation\Views\template_2\cover_page', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
    <?= view('\Modules\Quotation\Views\template_2\quote', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
    <?= view('\Modules\Quotation\Views\template_2\payment_option', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
    <?= view('\Modules\Quotation\Views\template_2\what_it_cover', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
    <?= view('\Modules\Quotation\Views\template_2\what_next', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig]) ?>
    <?php if (!empty($tnc)): ?>
    <?= view('\Modules\Quotation\Views\template_2\tnc_page', ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig, 'tnc' => $tnc]) ?>
    <?php endif; ?>
</div>

<?php if ($isApproved): ?>
<div class="approved-banner">
    <i class="fas fa-check-circle"></i>
    <h4 style="color:var(--green);margin:8px 0 4px;font-weight:700;">Quotation Approved</h4>
    <p style="font-size:.85rem;color:#667085;margin:0;">Signed by <strong><?= esc($saleLead['name_to_printed'] ?? '') ?></strong> on <?= esc($saleLead['quotation_approved_date'] ?? '') ?></p>
</div>
<?php else: ?>

<!-- ═══ APPROVAL SECTION (full page, not modal) ═══ -->
<div class="cq-section" id="approvalSection">
    <div class="approve-card">
        <div class="approve-head">
            <h5><i class="fas fa-check-circle me-2"></i>Approve Your Quotation</h5>
            <div style="font-size:.8rem;color:#475569;margin-top:4px;">Review your options below, sign, and you're all set.</div>
        </div>
        <div class="approve-body">

            <!-- System Comparison / Selection -->
            <?php if ($multiSystem): ?>
            <div style="margin-bottom:4px;font-size:.85rem;font-weight:700;color:var(--navy);">Compare & Select Your System</div>
            <div style="font-size:.78rem;color:#667085;margin-bottom:12px;">You have <?= count($systems) ?> system options. Tap to compare and select.</div>
            <?php endif; ?>

            <div class="sys-compare" id="sysCompare">
                <?php foreach ($systems as $s): ?>
                <div class="sys-card <?= !$multiSystem ? 'selected' : '' ?>" data-sid="<?= esc($s['sid']) ?>">
                    <div class="sys-title">System <?= $s['index'] ?></div>
                    <div class="sys-stats">
                        <div class="sys-stat">&#9728; <b><?= esc($s['panel_size']) ?></b></div>
                        <div class="sys-stat">&#9889; <b><?= esc($s['inverter_size']) ?></b></div>
                        <div class="sys-stat">&#128267; <b><?= esc($s['battery_size']) ?></b></div>
                    </div>
                    <div class="sys-products">
                        <?php foreach ($s['products'] as $p): ?>
                        <div class="sp-row">
                            <span><?= esc($p['type']) ?>: <?= esc($p['brand']) ?></span>
                            <span><?= esc($p['model']) ?> (<?= esc($p['size']) ?>) x<?= $p['qty'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($s['deductions'])): ?>
                    <div class="sys-deductions">
                        <?php foreach ($s['deductions'] as $d): ?>
                        <div class="sp-row"><span><?= esc($d['label']) ?></span><span style="color:#dc2626">-$<?= number_format($d['amount'], 2) ?></span></div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="sys-price-label">You Pay</div>
                    <div class="sys-price">$<?= number_format($s['net_payable'], 2) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Signature -->
            <div class="sig-area">
                <input type="hidden" id="sigSystem" value="<?= !$multiSystem ? esc($systems[0]['sid'] ?? 1) : '' ?>">
                <input type="hidden" id="tncId" value="<?= esc($tnc['id'] ?? '') ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="sigName" value="<?= esc($q['customer_name'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Your Signature <span class="text-danger">*</span></label>
                    <div style="position:relative">
                        <canvas id="sigCanvas" class="sig-canvas"></canvas>
                        <button type="button" class="btn btn-sm btn-outline-secondary" style="position:absolute;top:6px;right:6px;font-size:.65rem;border-radius:4px;padding:2px 8px" id="sigClear">Clear</button>
                    </div>
                    <div class="form-text">Draw your signature above using mouse or finger.</div>
                </div>
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" id="sigConsent">
                    <label class="form-check-label" style="font-size:.78rem">I have read and accept the <a href="#tncSection" style="color:var(--green);font-weight:600;">Terms &amp; Conditions</a> and authorize the described work.</label>
                </div>
                <button class="btn btn-success w-100 mt-3" id="submitApproval" style="border-radius:10px;padding:14px;font-weight:700;font-size:.95rem;">
                    <i class="fas fa-check-circle me-2"></i>Confirm & Approve
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="cq-footer">
    <?= esc($appConfig->company_name ?? '') ?> &middot; <?= esc($appConfig->phone_no ?? '') ?> &middot; <?= esc($appConfig->email ?? '') ?>
</div>

<?php if (!$isApproved): ?>
<!-- Floating Buttons -->
<div class="cq-fab">
    <?php if ($hasDocs): ?>
    <button class="fab-btn fab-docs" data-bs-toggle="offcanvas" data-bs-target="#docsOC"><i class="far fa-folder-open"></i> <span class="d-none d-sm-inline">Documents</span></button>
    <?php endif; ?>
    <button class="fab-btn fab-approve" onclick="document.getElementById('approvalSection').scrollIntoView({behavior:'smooth'})"><i class="fas fa-check-circle"></i> Approve</button>
</div>

<!-- Documents Offcanvas -->
<?php if ($hasDocs): ?>
<div class="offcanvas offcanvas-end doc-oc" tabindex="-1" id="docsOC">
    <div class="offcanvas-header py-3" style="background:#f8fafc;border-bottom:1px solid #e5e7eb;">
        <div><h6 class="offcanvas-title fw-bold mb-0"><i class="far fa-folder-open me-2" style="color:#696cff"></i>Your Documents</h6></div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <?php
        $iconMap = function($name) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf'])) return ['doc-icon-pdf', 'fas fa-file-pdf'];
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) return ['doc-icon-img', 'fas fa-image'];
            return ['doc-icon-doc', 'fas fa-file-alt'];
        };
        ?>
        <?php foreach ($customerDocs['categories'] ?? [] as $catName => $files): ?>
        <div class="doc-cat-title"><i class="far fa-folder me-1"></i> <?= esc($catName) ?></div>
        <?php foreach ($files as $f): $ic = $iconMap($f['filename'] ?? ''); ?>
        <div class="doc-item"><div class="doc-icon <?= $ic[0] ?>"><i class="<?= $ic[1] ?>"></i></div><a href="<?= esc($f['fileurl'] ?? '#') ?>" target="_blank"><?= esc($f['filename'] ?? 'Document') ?></a></div>
        <?php endforeach; endforeach; ?>
        <?php foreach ($customerDocs['products'] ?? [] as $label => $pdocs): ?>
        <div class="doc-cat-title"><i class="fas fa-cube me-1"></i> <?= esc($label) ?></div>
        <?php foreach ($pdocs as $d): $ic = $iconMap($d['document_name'] ?? ''); ?>
        <div class="doc-item"><div class="doc-icon <?= $ic[0] ?>"><i class="<?= $ic[1] ?>"></i></div><a href="<?= esc($d['fileurl'] ?? '#') ?>" target="_blank"><?= esc($d['document_name'] ?? $d['doc_type'] ?? 'Doc') ?></a><span class="doc-type"><?= esc($d['doc_type'] ?? '') ?></span></div>
        <?php endforeach; endforeach; ?>
        <?php if (!empty($customerDocs['shared'])): ?>
        <div class="doc-cat-title"><i class="fas fa-share-alt me-1"></i> Shared</div>
        <?php foreach ($customerDocs['shared'] as $s): $ic = $iconMap($s['fileurl'] ?? ''); ?>
        <div class="doc-item"><div class="doc-icon <?= $ic[0] ?>"><i class="<?= $ic[1] ?>"></i></div><a href="<?= esc($s['fileurl'] ?? '#') ?>" target="_blank"><?= esc(basename($s['fileurl'] ?? 'Document')) ?></a><span class="doc-type"><?= esc($s['doc_type'] ?? '') ?></span></div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!$isApproved): ?>
<script>
(function(){
    // System card selection
    var cards = document.querySelectorAll('.sys-card');
    cards.forEach(function(card){
        card.addEventListener('click', function(){
            cards.forEach(function(c){ c.classList.remove('selected'); });
            card.classList.add('selected');
            document.getElementById('sigSystem').value = card.dataset.sid;
        });
    });

    // Signature canvas
    var canvas=document.getElementById('sigCanvas'),ctx=canvas.getContext('2d'),drawing=false;
    function resize(){var r=canvas.parentElement.getBoundingClientRect();canvas.width=r.width-4;canvas.height=window.innerWidth>=768?200:180;ctx.strokeStyle='#000';ctx.lineWidth=2;ctx.lineCap='round';}
    resize(); window.addEventListener('resize',resize);
    function pos(e){var r=canvas.getBoundingClientRect(),t=e.touches?e.touches[0]:e;return{x:t.clientX-r.left,y:t.clientY-r.top};}
    canvas.addEventListener('mousedown',function(e){drawing=true;ctx.beginPath();var p=pos(e);ctx.moveTo(p.x,p.y);});
    canvas.addEventListener('mousemove',function(e){if(!drawing)return;var p=pos(e);ctx.lineTo(p.x,p.y);ctx.stroke();});
    canvas.addEventListener('mouseup',function(){drawing=false;});
    canvas.addEventListener('touchstart',function(e){e.preventDefault();drawing=true;ctx.beginPath();var p=pos(e);ctx.moveTo(p.x,p.y);},{passive:false});
    canvas.addEventListener('touchmove',function(e){e.preventDefault();if(!drawing)return;var p=pos(e);ctx.lineTo(p.x,p.y);ctx.stroke();},{passive:false});
    canvas.addEventListener('touchend',function(){drawing=false;});
    document.getElementById('sigClear').addEventListener('click',function(){ctx.clearRect(0,0,canvas.width,canvas.height);});

    // Submit
    document.getElementById('submitApproval').addEventListener('click',function(){
        var name=document.getElementById('sigName').value.trim();
        var consent=document.getElementById('sigConsent').checked;
        var system=document.getElementById('sigSystem').value;
        var tncId=document.getElementById('tncId').value;
        var sigData=canvas.toDataURL('image/png');
        var isBlank=!ctx.getImageData(0,0,canvas.width,canvas.height).data.some(function(v,i){return i%4===3&&v>0;});

        <?php if ($multiSystem): ?>
        if(!system){alert('Please select a system first');return;}
        <?php endif; ?>
        if(!name){alert('Please enter your name');return;}
        if(isBlank){alert('Please draw your signature');return;}
        if(!consent){alert('Please accept the terms');return;}

        this.disabled=true;this.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
        var btn=this;
        fetch('<?= site_url("customer/approval/{$encryptedId}/approve") ?>',{
            method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:new URLSearchParams({signer_name:name,signature_image:sigData,consent:'1',selected_system:system,tnc_id:tncId})
        }).then(function(r){return r.json();}).then(function(res){
            if(res.error==='No'){
                document.querySelector('.cq-fab').style.display='none';
                var sec=document.getElementById('approvalSection');
                sec.innerHTML='<div class="approved-banner"><i class="fas fa-check-circle" style="font-size:2rem;color:#027a48"></i><h4 style="color:#027a48;margin:8px 0 4px;font-weight:700;">Quotation Approved!</h4><p style="font-size:.85rem;color:#667085;margin:0;">'+res.message+'</p></div>';
                sec.scrollIntoView({behavior:'smooth'});
            } else {
                alert(res.message);btn.disabled=false;btn.innerHTML='<i class="fas fa-check-circle me-2"></i>Confirm & Approve';
            }
        });
    });
})();
</script>
<?php endif; ?>
</body>
</html>
