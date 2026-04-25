<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Quotation Approved - <?= esc($appConfig->company_name ?? '') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(160deg,#f0fdf4 0%,#ecfdf5 40%,#f1f5f9 100%);margin:0;font-family:'Inter',-apple-system,sans-serif;min-height:100vh;}
.ap-wrap{max-width:580px;margin:0 auto;padding:20px 16px 40px;}

/* Logo bar */
.ap-logo-bar{text-align:center;padding:20px 0 16px;}
.ap-logo-bar img{max-height:44px;}
.ap-logo-bar .company{font-size:.82rem;font-weight:600;color:#0f172a;margin-top:6px;}

/* Main card */
.ap-card{background:#fff;border-radius:20px;box-shadow:0 8px 40px rgba(2,122,72,.08);overflow:hidden;border:1px solid rgba(2,122,72,.08);}

/* Success header */
.ap-head{background:linear-gradient(135deg,#027a48 0%,#059669 50%,#10b981 100%);padding:36px 28px 28px;text-align:center;color:#fff;position:relative;}
.ap-head::after{content:'';position:absolute;bottom:-1px;left:0;right:0;height:20px;background:#fff;border-radius:20px 20px 0 0;}
.ap-head .badge-circle{width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,.2);backdrop-filter:blur(4px);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;border:3px solid rgba(255,255,255,.3);}
.ap-head .badge-circle i{font-size:2.2rem;}
.ap-head h1{font-size:1.6rem;font-weight:800;margin:0 0 6px;letter-spacing:-.3px;}
.ap-head p{margin:0;opacity:.9;font-size:.9rem;font-weight:400;}

/* Body */
.ap-body{padding:12px 28px 28px;}

/* Info grid */
.ap-info{display:grid;grid-template-columns:1fr 1fr;gap:0;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;margin-bottom:20px;}
.ap-info-cell{padding:12px 16px;border-bottom:1px solid #f2f4f7;}
.ap-info-cell:nth-child(odd){border-right:1px solid #f2f4f7;}
.ap-info-cell:nth-last-child(-n+2){border-bottom:none;}
.ap-info-cell .lbl{font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;margin-bottom:2px;}
.ap-info-cell .val{font-size:.88rem;font-weight:600;color:#0f172a;}
@media(max-width:420px){
    .ap-info{grid-template-columns:1fr;}
    .ap-info-cell:nth-child(odd){border-right:none;}
    .ap-info-cell:nth-last-child(1){border-bottom:none;}
    .ap-info-cell:nth-last-child(2){border-bottom:1px solid #f2f4f7;}
}

/* Signature block */
.ap-sig-block{background:linear-gradient(135deg,#f8fafc,#f1f5f9);border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:20px;text-align:center;}
.ap-sig-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#94a3b8;margin-bottom:10px;}
.ap-sig-img{padding:12px;background:#fff;border-radius:10px;border:1px dashed #d0d5dd;display:inline-block;margin-bottom:10px;min-width:200px;}
.ap-sig-img img{max-height:70px;max-width:260px;display:block;margin:0 auto;}
.ap-sig-name{font-size:1.1rem;font-weight:800;color:#0f172a;margin-bottom:2px;}
.ap-sig-date{font-size:.78rem;color:#667085;}

/* Status timeline */
.ap-timeline{margin-bottom:20px;}
.ap-tl-item{display:flex;gap:12px;padding:8px 0;}
.ap-tl-dot{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.7rem;flex-shrink:0;}
.ap-tl-dot.done{background:#ecfdf3;color:#027a48;}
.ap-tl-dot.pending{background:#f1f5f9;color:#94a3b8;}
.ap-tl-text .title{font-size:.82rem;font-weight:600;color:#0f172a;}
.ap-tl-text .sub{font-size:.72rem;color:#94a3b8;}

/* Contact card */
.ap-contact{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;display:flex;gap:16px;align-items:center;flex-wrap:wrap;justify-content:center;margin-top:16px;}
.ap-contact-item{display:flex;align-items:center;gap:6px;font-size:.82rem;color:#475467;text-decoration:none;}
.ap-contact-item:hover{color:#027a48;}
.ap-contact-item i{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;}
.ap-contact-item .ic-phone{background:#ecfdf3;color:#027a48;}
.ap-contact-item .ic-mail{background:#eff8ff;color:#175cd3;}
.ap-contact-item .ic-web{background:#fefce8;color:#854d0e;}

/* Footer */
.ap-footer{text-align:center;padding:20px 0;font-size:.7rem;color:#94a3b8;line-height:1.5;}
.ap-footer a{color:#94a3b8;text-decoration:none;}
.ap-footer a:hover{color:#027a48;}
</style>
</head>
<body>
<?php
$q       = $arLeadInfo ?? [];
$sl      = $saleLead ?? [];
$sig     = $sl['customer_signature'] ?? '';
$sigName = $sl['name_to_printed'] ?? $q['customer_name'] ?? '';
$sigDate = $sl['quotation_approved_date'] ?? '';
$logoUrl = $appConfig->logo_url ?? '';
$companyName = $appConfig->company_name ?? '';
?>

<div class="ap-wrap">

    <!-- Company Logo -->
    <div class="ap-logo-bar">
        <?php if (!empty($logoUrl)): ?>
        <img src="<?= esc($logoUrl) ?>" alt="<?= esc($companyName) ?>">
        <?php else: ?>
        <img src="<?= base_url('public/assets/img/quotation/logo.png') ?>" alt="<?= esc($companyName) ?>">
        <?php endif; ?>
    </div>

    <!-- Main Card -->
    <div class="ap-card">

        <!-- Success Header -->
        <div class="ap-head">
            <div class="badge-circle"><i class="fas fa-check"></i></div>
            <h1>Quotation Approved!</h1>
            <p>Thank you <?= esc($q['first_name'] ?? '') ?>, your solar journey begins now.</p>
        </div>

        <div class="ap-body">

            <!-- Info Grid -->
            <div class="ap-info">
                <div class="ap-info-cell">
                    <div class="lbl">Quotation Ref</div>
                    <div class="val"><?= esc($q['quotation_no'] ?? '') ?></div>
                </div>
                <div class="ap-info-cell">
                    <div class="lbl">Approved On</div>
                    <div class="val"><?= $sigDate ? date('d M Y', strtotime($sigDate)) : '-' ?></div>
                </div>
                <div class="ap-info-cell">
                    <div class="lbl">Customer</div>
                    <div class="val"><?= esc($q['customer_name'] ?? '') ?></div>
                </div>
                <div class="ap-info-cell">
                    <div class="lbl">Your Consultant</div>
                    <div class="val"><?= esc($q['sales_rep'] ?? '') ?></div>
                </div>
            </div>

            <!-- Signature -->
            <div class="ap-sig-block">
                <div class="ap-sig-label">Digital Signature</div>
                <?php if (!empty($sig)): ?>
                <div class="ap-sig-img"><img src="<?= $sig ?>" alt="Signature"></div>
                <?php endif; ?>
                <div class="ap-sig-name"><?= esc($sigName) ?></div>
                <div class="ap-sig-date"><?= $sigDate ? date('d M Y, h:i A', strtotime($sigDate)) : '' ?></div>
            </div>

            <!-- Terms & Conditions (locked version) -->
            <?php if (!empty($tnc)): ?>
            <div style="margin-bottom:20px;">
                <div style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;" onclick="var el=document.getElementById('tncContent');el.style.display=el.style.display==='none'?'block':'none';this.querySelector('.tnc-arrow').classList.toggle('fa-chevron-down');this.querySelector('.tnc-arrow').classList.toggle('fa-chevron-up');">
                    <div>
                        <span style="font-size:.82rem;font-weight:700;color:#0f172a;"><i class="fas fa-file-contract me-2" style="color:#027a48;"></i>Terms & Conditions</span>
                        <span style="font-size:.7rem;color:#94a3b8;margin-left:8px;">Version <?= esc($tnc['version_no'] ?? '') ?> | <?= esc($tnc['system_type'] ?? '') ?></span>
                    </div>
                    <i class="fas fa-chevron-down tnc-arrow" style="font-size:.7rem;color:#94a3b8;"></i>
                </div>
                <div id="tncContent" style="display:none;padding:16px;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 10px 10px;font-size:.8rem;color:#475467;line-height:1.6;max-height:400px;overflow-y:auto;">
                    <?= $tnc['tnc'] ?? '' ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Timeline -->
            <div class="ap-timeline">
                <div class="ap-tl-item">
                    <div class="ap-tl-dot done"><i class="fas fa-check"></i></div>
                    <div class="ap-tl-text">
                        <div class="title">Quotation Approved</div>
                        <div class="sub"><?= $sigDate ? date('d M Y', strtotime($sigDate)) : 'Completed' ?></div>
                    </div>
                </div>
                <div class="ap-tl-item">
                    <div class="ap-tl-dot pending"><i class="fas fa-drafting-compass"></i></div>
                    <div class="ap-tl-text">
                        <div class="title">System Design</div>
                        <div class="sub">Our team will design your optimal panel layout</div>
                    </div>
                </div>
                <div class="ap-tl-item">
                    <div class="ap-tl-dot pending"><i class="fas fa-plug"></i></div>
                    <div class="ap-tl-text">
                        <div class="title">Grid Approval</div>
                        <div class="sub">We'll handle the connection application</div>
                    </div>
                </div>
                <div class="ap-tl-item">
                    <div class="ap-tl-dot pending"><i class="fas fa-solar-panel"></i></div>
                    <div class="ap-tl-text">
                        <div class="title">Installation</div>
                        <div class="sub">Professional CEC-accredited installation</div>
                    </div>
                </div>
            </div>

            <!-- Contact -->
            <div class="ap-contact">
                <?php if (!empty($appConfig->phone_no)): ?>
                <a href="tel:<?= esc($appConfig->phone_no) ?>" class="ap-contact-item">
                    <i class="ic-phone fas fa-phone-alt"></i>
                    <span><?= esc($appConfig->phone_no) ?></span>
                </a>
                <?php endif; ?>
                <?php if (!empty($appConfig->email)): ?>
                <a href="mailto:<?= esc($appConfig->email) ?>" class="ap-contact-item">
                    <i class="ic-mail far fa-envelope"></i>
                    <span><?= esc($appConfig->email) ?></span>
                </a>
                <?php endif; ?>
                <?php if (!empty($appConfig->website)): ?>
                <a href="<?= esc($appConfig->website) ?>" target="_blank" class="ap-contact-item">
                    <i class="ic-web fas fa-globe"></i>
                    <span>Website</span>
                </a>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <div class="ap-footer">
        <?= esc($companyName) ?><br>
        <?= esc($appConfig->address ?? '') ?><br>
        <?php if (!empty($appConfig->abn)): ?>ABN: <?= esc($appConfig->abn) ?><?php endif; ?>
    </div>

</div>
</body>
</html>
