<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="robots" content="noindex">
<title><?= esc($appConfig->company_name ?? 'LMS') ?> - Login</title>
<link rel="icon" type="image/x-icon" href="<?= base_url('public/assets/img/favicon/favicon-24x24.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--accent:#f97316;--accent-dark:#ea580c;--dark:#1a1a2e;--dark2:#16213e;--dark3:#0f3460;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;min-height:100vh;background:var(--dark);}
.login-wrap{display:flex;min-height:100vh;}

/* ── Left: CRM Dashboard scene ── */
.login-bg{flex:1;position:relative;display:flex;align-items:center;justify-content:center;overflow:hidden;
    background:linear-gradient(160deg,#1a1a2e 0%,#16213e 40%,#0f3460 100%);}
.login-bg::before{content:'';position:absolute;inset:0;
    background:radial-gradient(ellipse at 30% 40%,rgba(249,115,22,.08) 0%,transparent 55%),
               radial-gradient(ellipse at 70% 70%,rgba(59,130,246,.06) 0%,transparent 50%);z-index:1;}

/* Tagline */
.bg-tag{position:absolute;top:28px;left:50%;transform:translateX(-50%);text-align:center;z-index:4;white-space:nowrap;}
.bg-tag h2{font-size:1.2rem;font-weight:800;background:linear-gradient(135deg,#fff,var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.bg-tag p{font-size:.74rem;color:rgba(255,255,255,.45);margin-top:2px;}

/* CRM Dashboard mockup */
.crm-dash{position:relative;z-index:2;width:460px;animation:dashIn 1s ease-out both;}

/* Dashboard frame */
.dash-frame{background:rgba(255,255,255,.05);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:16px;box-shadow:0 20px 60px rgba(0,0,0,.3);}

/* Top bar */
.dash-topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid rgba(255,255,255,.06);}
.dash-logo{font-size:.7rem;font-weight:800;color:#fff;display:flex;align-items:center;gap:6px;}
.dash-logo .dot{width:8px;height:8px;border-radius:50%;background:var(--accent);}
.dash-nav{display:flex;gap:4px;}
.dash-nav-dot{width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,.15);}
.dash-nav-dot.active{background:var(--accent);}

/* Stat cards row */
.dash-stats{display:flex;gap:8px;margin-bottom:12px;}
.dash-stat{flex:1;padding:10px;border-radius:10px;position:relative;overflow:hidden;}
.dash-stat-val{font-size:1.1rem;font-weight:800;color:#fff;line-height:1;}
.dash-stat-lbl{font-size:.55rem;color:rgba(255,255,255,.6);margin-top:2px;}
.dash-stat-ic{position:absolute;right:6px;bottom:4px;font-size:1rem;opacity:.15;color:#fff;}
.ds1{background:linear-gradient(135deg,#3b82f6,#1d4ed8);}
.ds2{background:linear-gradient(135deg,var(--accent),var(--accent-dark));}
.ds3{background:linear-gradient(135deg,#10b981,#059669);}
.ds4{background:linear-gradient(135deg,#8b5cf6,#6d28d9);}

/* Pipeline / Kanban */
.dash-pipeline{display:flex;gap:6px;margin-bottom:12px;}
.dash-col{flex:1;background:rgba(255,255,255,.04);border-radius:8px;padding:6px;}
.dash-col-title{font-size:.5rem;font-weight:700;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px;text-align:center;}
.dash-col-bar{height:3px;border-radius:2px;margin-bottom:5px;}
.dash-lead-card{background:rgba(255,255,255,.06);border-radius:5px;padding:5px 6px;margin-bottom:4px;border-left:2px solid;}
.dash-lead-name{font-size:.5rem;font-weight:600;color:rgba(255,255,255,.7);}
.dash-lead-tag{font-size:.42rem;color:rgba(255,255,255,.35);margin-top:1px;}
.dc1 .dash-col-bar{background:#3b82f6;}
.dc1 .dash-lead-card{border-color:#3b82f6;}
.dc2 .dash-col-bar{background:var(--accent);}
.dc2 .dash-lead-card{border-color:var(--accent);}
.dc3 .dash-col-bar{background:#10b981;}
.dc3 .dash-lead-card{border-color:#10b981;}
.dc4 .dash-col-bar{background:#8b5cf6;}
.dc4 .dash-lead-card{border-color:#8b5cf6;}

/* Chart area */
.dash-chart{background:rgba(255,255,255,.03);border-radius:8px;padding:8px 10px;margin-bottom:12px;}
.dash-chart-title{font-size:.55rem;font-weight:700;color:rgba(255,255,255,.4);margin-bottom:6px;}
.dash-bars{display:flex;align-items:end;gap:4px;height:50px;}
.dash-bar{flex:1;border-radius:3px 3px 0 0;animation:barGrow 1.5s ease-out both;}
.dash-bar:nth-child(1){height:60%;background:rgba(59,130,246,.5);animation-delay:.1s}
.dash-bar:nth-child(2){height:80%;background:rgba(59,130,246,.6);animation-delay:.2s}
.dash-bar:nth-child(3){height:45%;background:rgba(59,130,246,.5);animation-delay:.3s}
.dash-bar:nth-child(4){height:90%;background:var(--accent);animation-delay:.4s}
.dash-bar:nth-child(5){height:70%;background:rgba(59,130,246,.6);animation-delay:.5s}
.dash-bar:nth-child(6){height:100%;background:var(--accent);animation-delay:.6s}
.dash-bar:nth-child(7){height:55%;background:rgba(59,130,246,.5);animation-delay:.7s}
.dash-bar:nth-child(8){height:75%;background:rgba(59,130,246,.6);animation-delay:.8s}

/* Workflow steps */
.dash-workflow{display:flex;align-items:center;gap:0;}
.wf-step{flex:1;text-align:center;position:relative;}
.wf-dot{width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.5rem;color:#fff;margin:0 auto 3px;animation:wfPop .5s ease-out both;}
.wf-dot.done{background:var(--accent);}
.wf-dot.active{background:#3b82f6;box-shadow:0 0 0 4px rgba(59,130,246,.2);animation:wfPulse 2s ease-in-out infinite;}
.wf-dot.pending{background:rgba(255,255,255,.1);}
.wf-lbl{font-size:.45rem;color:rgba(255,255,255,.4);font-weight:600;}
.wf-line{flex:0 0 auto;width:20px;height:2px;background:rgba(255,255,255,.08);margin-bottom:14px;}
.wf-line.done{background:var(--accent);}

/* Notification badge */
.dash-notif{position:absolute;top:12px;right:12px;z-index:3;animation:notifBounce 3s ease-in-out infinite 2s;}
.dash-notif-badge{background:var(--accent);color:#fff;font-size:.55rem;font-weight:800;padding:4px 8px;border-radius:10px;display:flex;align-items:center;gap:4px;box-shadow:0 4px 12px rgba(249,115,22,.3);}

/* Bottom stats */
.bg-stats{position:absolute;bottom:24px;left:50%;transform:translateX(-50%);display:flex;gap:28px;z-index:3;}
.bg-stat{text-align:center;color:rgba(255,255,255,.6);}
.bg-stat-v{font-size:.9rem;font-weight:800;color:#fff;}
.bg-stat-l{font-size:.58rem;margin-top:1px;}

/* Animations */
@keyframes dashIn{0%{opacity:0;transform:translateY(20px) scale(.95);}100%{opacity:1;transform:translateY(0) scale(1);}}
@keyframes barGrow{0%{height:0%;}100%{height:var(--h,50%);}}
@keyframes wfPop{0%{transform:scale(0);}100%{transform:scale(1);}}
@keyframes wfPulse{0%,100%{box-shadow:0 0 0 4px rgba(59,130,246,.2);}50%{box-shadow:0 0 0 8px rgba(59,130,246,0);}}
@keyframes notifBounce{0%,100%{transform:translateY(0);}50%{transform:translateY(-4px);}}

/* ── Right: Login form ── */
.login-form{width:440px;min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding:36px 44px;background:#fff;position:relative;z-index:10;box-shadow:-16px 0 48px rgba(0,0,0,.08);}
.login-logo{text-align:center;margin-bottom:20px;}
.login-logo img{max-height:36px;}
.login-title{font-size:1.4rem;font-weight:800;color:#0f172a;margin-bottom:3px;}
.login-sub{font-size:.84rem;color:#64748b;margin-bottom:24px;}
.login-lbl{font-size:.74rem;font-weight:600;color:#475467;margin-bottom:3px;display:block;}
.login-input{width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:.86rem;font-family:inherit;transition:border-color .15s,box-shadow .15s;background:#f8fafc;outline:none;}
.login-input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(249,115,22,.1);background:#fff;}
.login-field{margin-bottom:16px;position:relative;}
.login-pw-toggle{position:absolute;right:14px;top:32px;cursor:pointer;color:#94a3b8;font-size:.88rem;}
.login-pw-toggle:hover{color:var(--accent);}
.login-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:6px;}
.login-check{display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.8rem;color:#475467;}
.login-check input{width:16px;height:16px;accent-color:var(--accent);cursor:pointer;}
.login-forgot{font-size:.8rem;color:var(--accent);text-decoration:none;font-weight:600;}
.login-forgot:hover{text-decoration:underline;}
.login-btn{width:100%;padding:12px;border:none;border-radius:10px;font-size:.9rem;font-weight:700;color:#fff;cursor:pointer;font-family:inherit;
    background:linear-gradient(135deg,var(--accent),var(--accent-dark));box-shadow:0 4px 14px rgba(249,115,22,.3);transition:all .2s;}
.login-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(249,115,22,.4);}
.login-alert{padding:8px 14px;border-radius:8px;font-size:.8rem;margin-bottom:14px;text-align:center;line-height:1.4;}
.login-alert-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}
.login-alert-err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}
.login-footer{text-align:center;margin-top:24px;font-size:.7rem;color:#94a3b8;}
.login-footer a{color:var(--accent);text-decoration:none;}

/* ══ Mobile ══ */
@media(max-width:1024px){
    .login-bg{display:none;}
    body{background:linear-gradient(160deg,#1a1a2e,#16213e,#0f3460);min-height:100vh;}
    .login-form{width:100%;min-height:100vh;box-shadow:none;padding:0;background:transparent;justify-content:flex-start;}
    .login-inner{background:#fff;border-radius:20px 20px 0 0;padding:28px 24px 36px;margin-top:auto;box-shadow:0 -8px 40px rgba(0,0,0,.15);}
    .mobile-hero{padding:32px 24px 16px;text-align:center;color:#fff;}
    .mobile-hero-logo{margin-bottom:14px;}
    .mobile-hero-logo img{max-height:34px;filter:brightness(0) invert(1);}
    .mobile-hero h2{font-size:1.1rem;font-weight:800;margin-bottom:4px;background:linear-gradient(135deg,#fff,var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
    .mobile-hero p{font-size:.76rem;color:rgba(255,255,255,.5);margin-bottom:16px;}
    /* Mini CRM icons */
    .mobile-crm{display:flex;justify-content:center;gap:12px;margin-bottom:8px;}
    .m-crm-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.9rem;animation:wfPop .5s ease-out both;}
    .m-crm-icon:nth-child(1){background:rgba(59,130,246,.2);color:#3b82f6;animation-delay:.1s}
    .m-crm-icon:nth-child(2){background:rgba(249,115,22,.2);color:var(--accent);animation-delay:.2s}
    .m-crm-icon:nth-child(3){background:rgba(16,185,129,.2);color:#10b981;animation-delay:.3s}
    .m-crm-icon:nth-child(4){background:rgba(139,92,246,.2);color:#8b5cf6;animation-delay:.4s}
    .login-title{font-size:1.2rem;}
    .login-sub{font-size:.8rem;margin-bottom:18px;}
}
@media(min-width:1025px){.mobile-hero{display:none;}.login-inner{padding:0;}}
@media(max-width:380px){.login-inner{padding:22px 18px 28px;}.login-title{font-size:1.1rem;}.login-input{padding:9px 12px;font-size:.82rem;}}
</style>
</head>
<body>
<div class="login-wrap">

<!-- Desktop CRM scene -->
<div class="login-bg">
    <div class="bg-tag"><h2>Solar CRM Platform</h2><p>Manage leads, sales, installations & beyond</p></div>

    <div class="dash-notif"><div class="dash-notif-badge"><i class="fas fa-bell"></i> 5 new leads today</div></div>

    <div class="crm-dash">
        <div class="dash-frame">
            <!-- Top bar -->
            <div class="dash-topbar">
                <div class="dash-logo"><span class="dot"></span>Solar CRM</div>
                <div class="dash-nav"><div class="dash-nav-dot active"></div><div class="dash-nav-dot"></div><div class="dash-nav-dot"></div><div class="dash-nav-dot"></div></div>
            </div>

            <!-- Stat cards -->
            <div class="dash-stats">
                <div class="dash-stat ds1"><div class="dash-stat-val">248</div><div class="dash-stat-lbl">Total Leads</div><div class="dash-stat-ic"><i class="fas fa-users"></i></div></div>
                <div class="dash-stat ds2"><div class="dash-stat-val">42</div><div class="dash-stat-lbl">Proposals</div><div class="dash-stat-ic"><i class="fas fa-file-invoice"></i></div></div>
                <div class="dash-stat ds3"><div class="dash-stat-val">18</div><div class="dash-stat-lbl">Installations</div><div class="dash-stat-ic"><i class="fas fa-solar-panel"></i></div></div>
                <div class="dash-stat ds4"><div class="dash-stat-val">$1.2M</div><div class="dash-stat-lbl">Pipeline</div><div class="dash-stat-ic"><i class="fas fa-chart-line"></i></div></div>
            </div>

            <!-- Pipeline kanban -->
            <div class="dash-pipeline">
                <div class="dash-col dc1">
                    <div class="dash-col-title">New</div><div class="dash-col-bar"></div>
                    <div class="dash-lead-card"><div class="dash-lead-name">John Smith</div><div class="dash-lead-tag">6.6kW System</div></div>
                    <div class="dash-lead-card"><div class="dash-lead-name">Sarah Wilson</div><div class="dash-lead-tag">10kW + Battery</div></div>
                </div>
                <div class="dash-col dc2">
                    <div class="dash-col-title">Quoted</div><div class="dash-col-bar"></div>
                    <div class="dash-lead-card"><div class="dash-lead-name">Mike Chen</div><div class="dash-lead-tag">13.2kW Commercial</div></div>
                </div>
                <div class="dash-col dc3">
                    <div class="dash-col-title">Approved</div><div class="dash-col-bar"></div>
                    <div class="dash-lead-card"><div class="dash-lead-name">Lisa Brown</div><div class="dash-lead-tag">8kW + 10kWh</div></div>
                </div>
                <div class="dash-col dc4">
                    <div class="dash-col-title">Installed</div><div class="dash-col-bar"></div>
                    <div class="dash-lead-card"><div class="dash-lead-name">Tom Davis</div><div class="dash-lead-tag">5kW Residential</div></div>
                </div>
            </div>

            <!-- Chart -->
            <div class="dash-chart">
                <div class="dash-chart-title">Monthly Performance</div>
                <div class="dash-bars">
                    <div class="dash-bar" style="--h:60%"></div>
                    <div class="dash-bar" style="--h:80%"></div>
                    <div class="dash-bar" style="--h:45%"></div>
                    <div class="dash-bar" style="--h:90%"></div>
                    <div class="dash-bar" style="--h:70%"></div>
                    <div class="dash-bar" style="--h:100%"></div>
                    <div class="dash-bar" style="--h:55%"></div>
                    <div class="dash-bar" style="--h:75%"></div>
                </div>
            </div>

            <!-- Workflow steps -->
            <div class="dash-workflow">
                <div class="wf-step"><div class="wf-dot done" style="animation-delay:.2s"><i class="fas fa-user-plus"></i></div><div class="wf-lbl">Lead</div></div>
                <div class="wf-line done"></div>
                <div class="wf-step"><div class="wf-dot done" style="animation-delay:.4s"><i class="fas fa-file-alt"></i></div><div class="wf-lbl">Quote</div></div>
                <div class="wf-line done"></div>
                <div class="wf-step"><div class="wf-dot active" style="animation-delay:.6s"><i class="fas fa-check"></i></div><div class="wf-lbl">Approve</div></div>
                <div class="wf-line"></div>
                <div class="wf-step"><div class="wf-dot pending" style="animation-delay:.8s"><i class="fas fa-wrench"></i></div><div class="wf-lbl">Install</div></div>
                <div class="wf-line"></div>
                <div class="wf-step"><div class="wf-dot pending" style="animation-delay:1s"><i class="fas fa-plug"></i></div><div class="wf-lbl">Grid</div></div>
                <div class="wf-line"></div>
                <div class="wf-step"><div class="wf-dot pending" style="animation-delay:1.2s"><i class="fas fa-solar-panel"></i></div><div class="wf-lbl">Complete</div></div>
            </div>
        </div>
    </div>

    <div class="bg-stats">
        <div class="bg-stat"><div class="bg-stat-v"><i class="fas fa-users" style="color:#3b82f6;margin-right:3px"></i>Leads</div><div class="bg-stat-l">Track & Convert</div></div>
        <div class="bg-stat"><div class="bg-stat-v"><i class="fas fa-file-invoice-dollar" style="color:var(--accent);margin-right:3px"></i>Quotes</div><div class="bg-stat-l">Send & Approve</div></div>
        <div class="bg-stat"><div class="bg-stat-v"><i class="fas fa-solar-panel" style="color:#10b981;margin-right:3px"></i>Install</div><div class="bg-stat-l">Schedule & Complete</div></div>
    </div>
</div>

<!-- Login form -->
<div class="login-form">
    <div class="mobile-hero">
        <div class="mobile-hero-logo"><img src="https://au.startsolarlms.com/dist/img/alogo.png" alt="Start Solar"></div>
        <h2>Solar CRM Platform</h2>
        <p>Manage leads, sales & installations</p>
        <div class="mobile-crm">
            <div class="m-crm-icon"><i class="fas fa-users"></i></div>
            <div class="m-crm-icon"><i class="fas fa-file-invoice-dollar"></i></div>
            <div class="m-crm-icon"><i class="fas fa-solar-panel"></i></div>
            <div class="m-crm-icon"><i class="fas fa-chart-line"></i></div>
        </div>
    </div>

    <div class="login-inner">
        <div class="login-logo" id="deskLogo" style="display:none"><img src="https://au.startsolarlms.com/dist/img/alogo.png" alt="Start Solar"></div>
        <div class="login-title">Welcome Back</div>
        <div class="login-sub">Sign in to your account to continue</div>

        <?php if (session('message') !== null): ?><div class="login-alert login-alert-ok"><i class="fas fa-check-circle me-1"></i><?= esc(session('message')) ?></div><?php endif ?>
        <?php if (session('error') !== null): ?><div class="login-alert login-alert-err"><i class="fas fa-exclamation-circle me-1"></i><?= esc(session('error')) ?></div>
        <?php elseif (session('errors') !== null): ?><div class="login-alert login-alert-err"><i class="fas fa-exclamation-circle me-1"></i>
            <?php if (is_array(session('errors'))): ?><?php foreach (session('errors') as $e): ?><?= esc($e) ?><br><?php endforeach ?><?php else: ?><?= esc(session('errors')) ?><?php endif ?>
        </div><?php endif ?>

        <form action="<?= site_url('auth/login') ?>" method="post">
            <?= csrf_field() ?>
            <div class="login-field">
                <label class="login-lbl">Username</label>
                <input type="text" name="username" class="login-input" value="<?= old('username') ?>" placeholder="Enter your username" autocomplete="username" required>
            </div>
            <div class="login-field">
                <label class="login-lbl">Password</label>
                <input type="password" name="password" id="loginPw" class="login-input" placeholder="Enter your password" autocomplete="current-password" required>
                <span class="login-pw-toggle" id="pwToggle"><i class="fas fa-eye-slash"></i></span>
            </div>
            <div class="login-row">
                <label class="login-check"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <a href="<?= site_url('auth/forgot-password') ?>" class="login-forgot">Forgot Password?</a>
            </div>
            <button type="submit" class="login-btn"><i class="fas fa-sign-in-alt me-2"></i>Sign In</button>
        </form>
        <div class="login-footer"><?= esc($appConfig->company_name ?? '') ?> &copy; <?= date('Y') ?><?php if(!empty($appConfig->website)): ?> &middot; <a href="<?= esc($appConfig->website) ?>" target="_blank">Website</a><?php endif; ?></div>
    </div>
</div>

</div>
<script>
if(window.innerWidth>=1025)document.getElementById('deskLogo').style.display='block';
window.addEventListener('resize',function(){document.getElementById('deskLogo').style.display=window.innerWidth>=1025?'block':'none';});
document.getElementById('pwToggle').addEventListener('click',function(){var p=document.getElementById('loginPw'),i=this.querySelector('i');if(p.type==='password'){p.type='text';i.className='fas fa-eye';}else{p.type='password';i.className='fas fa-eye-slash';}});
</script>
</body>
</html>
