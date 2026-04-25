<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=5">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#f97316">
<title><?= esc($pageTitle ?? 'Customer Portal') ?> — <?= esc($appConfig->company_name ?? '') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php
$logoUrl     = $appConfig->logo_url ?? '';
$companyName = $appConfig->company_name ?? 'Start Solar';
$companyPhone= $appConfig->phone_no ?? '';
$companyEmail= $appConfig->email ?? '';
$companyAddr = $appConfig->address ?? '';
$companyWeb  = $appConfig->website ?? '';
$enc         = $encryptedId ?? '';
$custName    = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
$activePage  = $activePage ?? 'home';
$initials    = strtoupper(substr($lead['first_name'] ?? '', 0, 1) . substr($lead['last_name'] ?? '', 0, 1));
?>
<style>
:root{
  --cp:#f97316;--cp-h:#ea580c;--cp-l:#fff7ed;
  --dk:#0f172a;--dk2:#1e293b;
  --txt:#334155;--muted:#94a3b8;
  --bg:#f0f4f8;--card:#fff;--border:#e8ecf1;
  --green:#059669;--blue:#3b82f6;--red:#ef4444;--purple:#8b5cf6;
  --r:16px;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);font-family:'Plus Jakarta Sans',-apple-system,sans-serif;color:var(--txt);-webkit-font-smoothing:antialiased;min-height:100vh;}
a{text-decoration:none;}

/* ══════ HEADER ══════ */
.cp-hdr{background:var(--dk);padding:0 20px;position:sticky;top:0;z-index:100;}
.cp-hdr-in{max-width:740px;margin:0 auto;display:flex;align-items:center;height:56px;gap:14px;}
.cp-logo{height:28px;object-fit:contain;filter:brightness(0) invert(1);opacity:.9;}
.cp-hdr-right{margin-left:auto;display:flex;align-items:center;gap:6px;}
.cp-hdr-pill{display:flex;align-items:center;gap:5px;padding:5px 12px;border-radius:50px;background:rgba(255,255,255,.08);color:rgba(255,255,255,.65);font-size:.7rem;font-weight:500;transition:all .15s;}
.cp-hdr-pill:hover{background:rgba(255,255,255,.14);color:#fff;}
.cp-hdr-pill i{font-size:.62rem;}
.cp-avatar{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,var(--cp),#fb923c);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.6rem;flex-shrink:0;box-shadow:0 0 0 2px rgba(249,115,22,.3);}

/* ══════ NAV ══════ */
.cp-nav{background:var(--card);border-bottom:1px solid var(--border);padding:0 20px;position:sticky;top:56px;z-index:99;}
.cp-nav{overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch;}
.cp-nav::-webkit-scrollbar{display:none;}
.cp-nav-in{max-width:740px;margin:0 auto;display:flex;gap:0;}
.cp-tab{display:flex;align-items:center;gap:6px;padding:12px 18px;font-size:.78rem;font-weight:600;color:var(--muted);white-space:nowrap;position:relative;transition:color .15s;}
.cp-tab::after{content:'';position:absolute;bottom:-1px;left:18px;right:18px;height:3px;border-radius:3px 3px 0 0;background:transparent;transition:all .2s;}
.cp-tab:hover{color:var(--dk);}
.cp-tab.active{color:var(--cp);}
.cp-tab.active::after{background:var(--cp);}
.cp-tab i{font-size:.72rem;width:16px;text-align:center;}

/* ══════ MAIN ══════ */
.cp-main{max-width:740px;margin:0 auto;padding:20px 20px 80px;}

/* ══════ CARD ══════ */
.cp-card{background:var(--card);border-radius:var(--r);overflow:hidden;margin-bottom:14px;box-shadow:0 1px 3px rgba(15,23,42,.04),0 4px 12px rgba(15,23,42,.02);}
.cp-card-head{padding:12px 20px;display:flex;align-items:center;gap:8px;}
.cp-card-head h6{margin:0;font-size:.84rem;font-weight:700;color:var(--dk);}
.cp-card-head i{font-size:.82rem;}
.cp-card-body{padding:4px 20px 18px;}

/* ══════ WELCOME ══════ */
.cp-welcome{border-radius:var(--r);padding:28px 30px;margin-bottom:16px;position:relative;overflow:hidden;
  background:linear-gradient(135deg,#0f172a 0%,#1e293b 60%,#334155 100%);color:#fff;}
.cp-welcome-gfx{position:absolute;right:-10px;top:-10px;width:200px;height:200px;opacity:.08;}
.cp-welcome-gfx2{position:absolute;left:-20px;bottom:-30px;width:150px;height:150px;opacity:.05;transform:rotate(20deg);}
.cp-welcome-content{position:relative;z-index:1;}
.cp-welcome h2{font-size:1.35rem;font-weight:800;margin:0 0 4px;letter-spacing:-.5px;}
.cp-welcome p{margin:0;opacity:.55;font-size:.84rem;font-weight:400;}
.cp-welcome-tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;}
.cp-welcome-tag{display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:50px;background:rgba(255,255,255,.1);color:rgba(255,255,255,.8);font-size:.68rem;font-weight:600;backdrop-filter:blur(4px);}

/* ══════ STATS ══════ */
.cp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;}
.cp-stat{text-align:center;padding:14px 8px;border-radius:12px;position:relative;overflow:hidden;}
.cp-stat-bg1{background:linear-gradient(135deg,#ecfdf5,#d1fae5);}
.cp-stat-bg2{background:linear-gradient(135deg,#eff6ff,#dbeafe);}
.cp-stat-bg3{background:linear-gradient(135deg,#fef3c7,#fde68a33);}
.cp-stat-bg4{background:linear-gradient(135deg,var(--cp-l),#fed7aa44);}
.cp-stat-val{font-size:1.15rem;font-weight:800;color:var(--dk);line-height:1.1;}
.cp-stat-lbl{font-size:.6rem;font-weight:600;color:var(--muted);margin-top:3px;text-transform:uppercase;letter-spacing:.4px;}

/* ══════ PROGRESS ══════ */
.cp-progress{display:flex;flex-direction:column;position:relative;padding-left:32px;}
.cp-progress::before{content:'';position:absolute;left:12px;top:14px;bottom:14px;width:2px;background:linear-gradient(180deg,var(--green),var(--border) 60%);}
.cp-step{position:relative;padding:9px 0;}
.cp-dot{position:absolute;left:-26px;top:11px;width:22px;height:22px;border-radius:50%;z-index:1;display:flex;align-items:center;justify-content:center;font-size:.52rem;transition:all .2s;}
.cp-dot-done{background:var(--green);color:#fff;box-shadow:0 0 0 3px rgba(5,150,105,.15);}
.cp-dot-active{background:#fff;border:2.5px solid var(--cp);color:var(--cp);box-shadow:0 0 0 4px rgba(249,115,22,.1);animation:cpPulse 2s infinite;}
.cp-dot-pending{background:var(--bg);border:2px solid var(--border);color:var(--border);}
@keyframes cpPulse{0%,100%{box-shadow:0 0 0 4px rgba(249,115,22,.1)}50%{box-shadow:0 0 0 8px rgba(249,115,22,0)}}
.cp-step-label{font-size:.84rem;font-weight:600;color:var(--dk);}
.cp-step-label-pending{color:var(--muted);font-weight:400;}
.cp-step-date{font-size:.68rem;color:var(--muted);}
.cp-step-active{font-size:.68rem;color:var(--cp);font-weight:600;}

/* ══════ FILE ══════ */
.cp-file{display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:10px;color:var(--txt);transition:all .12s;}
.cp-file:hover{background:var(--bg);transform:translateX(2px);}
.cp-file-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0;}
.cp-file-name{flex:1;font-size:.8rem;font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--dk);}
.cp-file-meta{font-size:.62rem;color:var(--muted);}
.cp-file-dl{width:26px;height:26px;border-radius:50%;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:.6rem;color:var(--muted);transition:all .15s;flex-shrink:0;}
.cp-file:hover .cp-file-dl{background:var(--cp);color:#fff;transform:scale(1.1);}

/* ══════ BTNS ══════ */
.cp-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 20px;border-radius:10px;font-size:.82rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;text-decoration:none;}
.cp-btn:hover{transform:translateY(-1px);}
.cp-btn-primary{background:var(--cp);color:#fff;box-shadow:0 4px 14px rgba(249,115,22,.25);}
.cp-btn-primary:hover{background:var(--cp-h);box-shadow:0 6px 20px rgba(249,115,22,.35);color:#fff;}
.cp-btn-outline{background:var(--card);color:var(--txt);box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid var(--border);}
.cp-btn-outline:hover{border-color:var(--cp);color:var(--cp);box-shadow:0 4px 14px rgba(249,115,22,.1);}
.cp-btn-ghost{background:transparent;color:var(--cp);padding:9px 12px;}
.cp-btn-ghost:hover{background:var(--cp-l);}
.cp-btn-sm{padding:6px 14px;font-size:.76rem;border-radius:8px;}

/* ══════ FOOTER ══════ */
.cp-footer{max-width:740px;margin:0 auto;padding:28px 20px;text-align:center;}
.cp-footer-brand{display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:12px;}
.cp-footer-brand img{height:20px;opacity:.4;}
.cp-footer-brand span{font-size:.72rem;font-weight:700;color:var(--dk);opacity:.4;}
.cp-footer-links{display:flex;justify-content:center;gap:18px;flex-wrap:wrap;margin-bottom:10px;}
.cp-footer-links a{display:inline-flex;align-items:center;gap:5px;font-size:.74rem;color:var(--muted);transition:color .15s;}
.cp-footer-links a:hover{color:var(--cp);}
.cp-footer-links a i{font-size:.65rem;}
.cp-footer-copy{font-size:.62rem;color:#cbd5e1;}

/* ══════ RESPONSIVE ══════ */
@media(max-width:640px){
  .cp-hdr-in{height:48px;}
  .cp-logo{height:22px;}
  .cp-hdr-pill span{display:none;}
  .cp-nav{top:48px;}
  .cp-tab{padding:10px 14px;font-size:.74rem;}
  .cp-tab span{display:none;}
  .cp-tab.active span{display:inline;}
  .cp-main{padding:14px 14px 80px;}
  .cp-welcome{padding:20px 22px;}
  .cp-welcome h2{font-size:1.1rem;}
  .cp-card-body{padding:4px 14px 14px;}
  .cp-stats{grid-template-columns:repeat(2,1fr);}
  .cp-btn{padding:8px 16px;font-size:.78rem;}
}
@media print{.cp-hdr,.cp-nav,.cp-footer{display:none;}.cp-main{padding:0;max-width:100%;}body{background:#fff;}}
</style>
<?= $this->renderSection('head') ?>
</head>
<body>

<!-- Header -->
<header class="cp-hdr">
  <div class="cp-hdr-in">
    <?php if($logoUrl):?>
    <img src="<?= esc($logoUrl) ?>" alt="<?= esc($companyName) ?>" class="cp-logo">
    <?php else:?>
    <span style="font-weight:800;font-size:.95rem;color:#fff"><?= esc($companyName) ?></span>
    <?php endif;?>
    <div class="cp-hdr-right">
      <?php if($companyPhone):?>
      <a href="tel:<?= esc($companyPhone) ?>" class="cp-hdr-pill"><i class="fas fa-phone-alt"></i><span>Call</span></a>
      <?php endif;?>
      <?php if($companyEmail):?>
      <a href="mailto:<?= esc($companyEmail) ?>" class="cp-hdr-pill"><i class="fas fa-envelope"></i><span>Email</span></a>
      <?php endif;?>
      <div class="cp-avatar"><?= $initials ?: '?' ?></div>
    </div>
  </div>
</header>

<!-- Navigation -->
<nav class="cp-nav">
  <div class="cp-nav-in">
    <a href="<?= site_url("customer/portal/{$enc}") ?>" class="cp-tab <?= $activePage === 'home' ? 'active' : '' ?>"><i class="fas fa-home"></i><span>Home</span></a>
    <a href="<?= site_url("customer/portal/{$enc}/documents") ?>" class="cp-tab <?= $activePage === 'documents' ? 'active' : '' ?>"><i class="fas fa-folder-open"></i><span>Documents</span></a>
    <a href="<?= site_url("upload-document/{$enc}") ?>" class="cp-tab <?= $activePage === 'upload' ? 'active' : '' ?>"><i class="fas fa-cloud-upload-alt"></i><span>Upload</span></a>
  </div>
</nav>

<!-- Main -->
<main class="cp-main">
  <?= $this->renderSection('content') ?>
</main>

<!-- Footer -->
<footer class="cp-footer">
  <div class="cp-footer-brand">
    <?php if($logoUrl):?><img src="<?= esc($logoUrl) ?>" alt=""><?php endif;?>
    <span><?= esc($companyName) ?></span>
  </div>
  <div class="cp-footer-links">
    <?php if($companyPhone):?><a href="tel:<?= esc($companyPhone) ?>"><i class="fas fa-phone-alt"></i><?= esc($companyPhone) ?></a><?php endif;?>
    <?php if($companyEmail):?><a href="mailto:<?= esc($companyEmail) ?>"><i class="fas fa-envelope"></i><?= esc($companyEmail) ?></a><?php endif;?>
    <?php if($companyWeb):?><a href="<?= esc($companyWeb) ?>" target="_blank"><i class="fas fa-globe"></i>Website</a><?php endif;?>
  </div>
  <?php if($companyAddr):?><div class="cp-footer-copy"><?= esc($companyAddr) ?></div><?php endif;?>
</footer>

<!-- SVG graphics for welcome section -->
<svg style="display:none">
  <symbol id="cp-solar" viewBox="0 0 200 200"><circle cx="100" cy="100" r="30" fill="currentColor" opacity=".3"/><g stroke="currentColor" stroke-width="4" opacity=".2"><line x1="100" y1="20" x2="100" y2="50"/><line x1="100" y1="150" x2="100" y2="180"/><line x1="20" y1="100" x2="50" y2="100"/><line x1="150" y1="100" x2="180" y2="100"/><line x1="43" y1="43" x2="64" y2="64"/><line x1="136" y1="136" x2="157" y2="157"/><line x1="157" y1="43" x2="136" y2="64"/><line x1="43" y1="157" x2="64" y2="136"/></g><rect x="60" y="120" width="80" height="50" rx="4" fill="currentColor" opacity=".15"/><line x1="70" y1="135" x2="130" y2="135" stroke="currentColor" stroke-width="2" opacity=".1"/><line x1="70" y1="150" x2="130" y2="150" stroke="currentColor" stroke-width="2" opacity=".1"/></symbol>
  <symbol id="cp-house" viewBox="0 0 200 200"><path d="M100 30L20 100h25v60h110v-60h25L100 30z" fill="currentColor" opacity=".1"/><rect x="80" y="120" width="40" height="40" rx="3" fill="currentColor" opacity=".08"/></symbol>
</svg>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
