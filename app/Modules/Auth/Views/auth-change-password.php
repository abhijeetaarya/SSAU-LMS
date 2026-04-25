<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="robots" content="noindex">
<title>Change Password - <?= esc($appConfig->company_name ?? 'LMS') ?></title>
<link rel="icon" type="image/x-icon" href="<?= base_url('public/assets/img/favicon/favicon-24x24.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--accent:#f97316;--accent-dark:#ea580c;--dark:#1a1a2e;--dark2:#16213e;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;min-height:100vh;display:flex;background:var(--dark);}
.auth-wrap{display:flex;min-height:100vh;width:100%;}

.auth-bg{flex:1;position:relative;display:flex;align-items:center;justify-content:center;overflow:hidden;background:linear-gradient(160deg,#1a1a2e,#16213e,#0f3460);}
.auth-bg::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 50% 40%,rgba(16,185,129,.1) 0%,transparent 55%);z-index:1;}

.lock-scene{position:relative;z-index:2;width:300px;height:300px;}
.lock{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);}
.lock-body{width:100px;height:80px;background:linear-gradient(135deg,#334155,#1e293b);border-radius:12px;position:relative;box-shadow:0 10px 40px rgba(0,0,0,.3);}
.lock-hole{width:20px;height:20px;border-radius:50%;background:#0f172a;position:absolute;top:22px;left:50%;transform:translateX(-50%);}
.lock-hole::after{content:'';position:absolute;top:16px;left:50%;transform:translateX(-50%);width:4px;height:16px;background:#0f172a;border-radius:2px;}
.lock-shackle{width:60px;height:40px;border:6px solid #10b981;border-bottom:none;border-radius:30px 30px 0 0;position:absolute;top:-36px;left:50%;transform:translateX(-50%);animation:shackleOpen 4s ease-in-out infinite;}
.lock-glow{position:absolute;inset:-20px;border-radius:50%;background:radial-gradient(circle,rgba(16,185,129,.15),transparent 70%);animation:lockGlow 3s ease-in-out infinite;}

.key{position:absolute;top:42%;right:10%;animation:keyFloat 3s ease-in-out infinite;z-index:3;}
.key i{font-size:2.5rem;color:var(--accent);filter:drop-shadow(0 4px 12px rgba(249,115,22,.3));}

.sparkle{position:absolute;width:6px;height:6px;border-radius:50%;background:#10b981;animation:sparkle 2s ease-in-out infinite;opacity:0;}
.sparkle:nth-child(1){top:30%;left:25%;animation-delay:0s;}
.sparkle:nth-child(2){top:55%;right:20%;animation-delay:.7s;}
.sparkle:nth-child(3){top:40%;left:60%;animation-delay:1.4s;}
.sparkle:nth-child(4){bottom:30%;left:35%;animation-delay:.3s;}

.float-check{position:absolute;color:rgba(16,185,129,.3);animation:checkFloat 5s ease-in-out infinite;}
.float-check:nth-child(1){top:15%;left:20%;font-size:1.5rem;animation-delay:0s;}
.float-check:nth-child(2){bottom:25%;right:25%;font-size:1rem;animation-delay:2s;}

.bg-tag{position:absolute;top:28px;left:50%;transform:translateX(-50%);text-align:center;z-index:3;white-space:nowrap;}
.bg-tag h2{font-size:1.2rem;font-weight:800;background:linear-gradient(135deg,#fff,#10b981);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.bg-tag p{font-size:.74rem;color:rgba(255,255,255,.45);margin-top:2px;}

.shield-bar{position:absolute;bottom:24px;left:50%;transform:translateX(-50%);display:flex;gap:16px;z-index:3;}
.shield-item{text-align:center;color:rgba(255,255,255,.5);}
.shield-item i{font-size:1rem;color:#10b981;display:block;margin-bottom:2px;}
.shield-item span{font-size:.62rem;}

@keyframes shackleOpen{0%,100%{transform:translateX(-50%) translateY(0);}50%{transform:translateX(-50%) translateY(-8px) rotateZ(5deg);}}
@keyframes lockGlow{0%,100%{opacity:.5;transform:scale(1);}50%{opacity:.2;transform:scale(1.3);}}
@keyframes keyFloat{0%,100%{transform:translateY(0) rotate(0deg);}50%{transform:translateY(-10px) rotate(10deg);}}
@keyframes sparkle{0%,100%{opacity:0;transform:scale(0);}50%{opacity:.7;transform:scale(1);}}
@keyframes checkFloat{0%{opacity:0;transform:translateY(0);}50%{opacity:.4;transform:translateY(-15px);}100%{opacity:0;transform:translateY(-30px);}}

.auth-form{width:440px;min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding:36px 44px;background:#fff;position:relative;z-index:10;box-shadow:-16px 0 48px rgba(0,0,0,.08);}
.auth-logo{text-align:center;margin-bottom:20px;}
.auth-logo img{max-height:36px;}
.auth-title{font-size:1.4rem;font-weight:800;color:#0f172a;margin-bottom:3px;}
.auth-sub{font-size:.84rem;color:#64748b;margin-bottom:24px;line-height:1.5;}
.auth-lbl{font-size:.74rem;font-weight:600;color:#475467;margin-bottom:3px;display:block;}
.auth-input{width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:.86rem;font-family:inherit;transition:border-color .15s,box-shadow .15s;background:#f8fafc;outline:none;}
.auth-input:focus{border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.1);background:#fff;}
.auth-field{margin-bottom:16px;position:relative;}
.auth-pw-toggle{position:absolute;right:14px;top:32px;cursor:pointer;color:#94a3b8;font-size:.88rem;}
.auth-pw-toggle:hover{color:#10b981;}
.auth-hint{font-size:.7rem;color:#94a3b8;margin-top:3px;}
.auth-btn{width:100%;padding:12px;border:none;border-radius:10px;font-size:.9rem;font-weight:700;color:#fff;cursor:pointer;font-family:inherit;background:linear-gradient(135deg,#10b981,#059669);box-shadow:0 4px 14px rgba(16,185,129,.3);transition:all .2s;}
.auth-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(16,185,129,.4);}
.auth-alert{padding:8px 14px;border-radius:8px;font-size:.8rem;margin-bottom:14px;text-align:center;line-height:1.4;}
.auth-alert-err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}
.auth-alert-warn{background:#fffbeb;color:#92400e;border:1px solid #fde68a;}
.auth-back{display:flex;align-items:center;justify-content:center;gap:4px;margin-top:20px;font-size:.82rem;color:#10b981;text-decoration:none;font-weight:600;}
.auth-back:hover{text-decoration:underline;}
.auth-footer{text-align:center;margin-top:24px;font-size:.7rem;color:#94a3b8;}

.pw-strength{height:4px;border-radius:2px;background:#e2e8f0;margin-top:6px;overflow:hidden;}
.pw-strength-bar{height:100%;border-radius:2px;transition:width .3s,background .3s;width:0;}

@media(max-width:1024px){
    .auth-bg{display:none;}
    body{background:linear-gradient(160deg,#1a1a2e,#16213e,#0f3460);}
    .auth-form{width:100%;min-height:100vh;box-shadow:none;padding:0;background:transparent;justify-content:flex-start;}
    .auth-inner{background:#fff;border-radius:20px 20px 0 0;padding:28px 24px 36px;margin-top:auto;box-shadow:0 -8px 40px rgba(0,0,0,.15);}
    .mobile-hero{padding:40px 24px 20px;text-align:center;color:#fff;}
    .mobile-hero-logo img{max-height:34px;filter:brightness(0) invert(1);margin-bottom:16px;}
    .mobile-hero-icon{width:70px;height:70px;border-radius:50%;background:rgba(16,185,129,.15);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;}
    .mobile-hero-icon i{font-size:1.6rem;color:#10b981;}
    .mobile-hero h2{font-size:1.1rem;font-weight:800;color:#fff;margin-bottom:4px;}
    .mobile-hero p{font-size:.78rem;color:rgba(255,255,255,.5);}
    .auth-title{font-size:1.2rem;}
}
@media(min-width:1025px){.mobile-hero{display:none;}.auth-inner{padding:0;}}
@media(max-width:380px){.auth-inner{padding:22px 18px 28px;}.auth-title{font-size:1.1rem;}.auth-input{padding:9px 12px;}}
</style>
</head>
<body>
<div class="auth-wrap">

<div class="auth-bg">
    <div class="bg-tag"><h2>Update Your Password</h2><p>Keep your account secure</p></div>
    <div class="lock-scene">
        <div class="lock">
            <div class="lock-glow"></div>
            <div class="lock-shackle"></div>
            <div class="lock-body"><div class="lock-hole"></div></div>
        </div>
        <div class="key"><i class="fas fa-key"></i></div>
        <div class="sparkle"></div><div class="sparkle"></div><div class="sparkle"></div><div class="sparkle"></div>
        <div class="float-check"><i class="fas fa-check-circle"></i></div>
        <div class="float-check"><i class="fas fa-shield-alt"></i></div>
    </div>
    <div class="shield-bar">
        <div class="shield-item"><i class="fas fa-lock"></i><span>Encrypted</span></div>
        <div class="shield-item"><i class="fas fa-shield-alt"></i><span>Secure</span></div>
        <div class="shield-item"><i class="fas fa-check-double"></i><span>Verified</span></div>
    </div>
</div>

<div class="auth-form">
    <div class="mobile-hero">
        <div class="mobile-hero-logo"><img src="<?= base_url('public/assets/img/logo.png') ?>" alt="<?= esc($appConfig->company_name ?? 'LMS') ?>"></div>
        <div class="mobile-hero-icon"><i class="fas fa-key"></i></div>
        <h2>Change Password</h2>
        <p>Secure your account with a new password</p>
    </div>
    <div class="auth-inner">
        <div class="auth-logo" id="deskLogo" style="display:none"><img src="<?= base_url('public/assets/img/logo.png') ?>" alt="<?= esc($appConfig->company_name ?? 'LMS') ?>"></div>
        <div class="auth-title">Change Password</div>
        <?php if (!empty($forced)): ?>
            <div class="auth-sub">An administrator requires you to change your password before continuing.</div>
        <?php else: ?>
            <div class="auth-sub">Enter your current password and choose a new one.</div>
        <?php endif ?>

        <?php if (session('error')): ?><div class="auth-alert auth-alert-err"><i class="fas fa-exclamation-circle"></i> <?= esc(session('error')) ?></div><?php endif ?>
        <?php if (session('warning')): ?><div class="auth-alert auth-alert-warn"><i class="fas fa-exclamation-triangle"></i> <?= esc(session('warning')) ?></div><?php endif ?>
        <?php if (session('errors')): ?><div class="auth-alert auth-alert-err"><i class="fas fa-exclamation-circle"></i> <?php foreach ((array)session('errors') as $e): ?><?= esc($e) ?><br><?php endforeach ?></div><?php endif ?>

        <form action="<?= site_url('auth/change-password') ?>" method="post">
            <?= csrf_field() ?>

            <div class="auth-field">
                <label class="auth-lbl">Current Password</label>
                <input type="password" name="current_password" id="pw0" class="auth-input" placeholder="Enter current password" autocomplete="current-password" required>
                <span class="auth-pw-toggle" onclick="togglePw('pw0',this)"><i class="fas fa-eye-slash"></i></span>
            </div>
            <div class="auth-field">
                <label class="auth-lbl">New Password</label>
                <input type="password" name="password" id="pw1" class="auth-input" placeholder="Enter new password" autocomplete="new-password" required minlength="8">
                <span class="auth-pw-toggle" onclick="togglePw('pw1',this)"><i class="fas fa-eye-slash"></i></span>
                <div class="pw-strength"><div class="pw-strength-bar" id="pwBar"></div></div>
                <div class="auth-hint">Min 8 characters</div>
            </div>
            <div class="auth-field">
                <label class="auth-lbl">Confirm New Password</label>
                <input type="password" name="password_confirm" id="pw2" class="auth-input" placeholder="Confirm new password" autocomplete="new-password" required minlength="8">
                <span class="auth-pw-toggle" onclick="togglePw('pw2',this)"><i class="fas fa-eye-slash"></i></span>
            </div>
            <button type="submit" class="auth-btn"><i class="fas fa-check-circle"></i> Update Password</button>
        </form>
        <?php if (empty($forced)): ?>
            <a href="<?= site_url('dashboard') ?>" class="auth-back"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <?php else: ?>
            <a href="<?= site_url('auth/logout') ?>" class="auth-back"><i class="fas fa-sign-out-alt"></i> Logout</a>
        <?php endif ?>
        <div class="auth-footer"><?= esc($appConfig->company_name ?? '') ?> &copy; <?= date('Y') ?></div>
    </div>
</div>

</div>
<script>
if(window.innerWidth>=1025)document.getElementById('deskLogo').style.display='block';
function togglePw(id,el){var p=document.getElementById(id),i=el.querySelector('i');if(p.type==='password'){p.type='text';i.className='fas fa-eye';}else{p.type='password';i.className='fas fa-eye-slash';}}
document.getElementById('pw1').addEventListener('input',function(){
    var v=this.value,s=0,bar=document.getElementById('pwBar');
    if(v.length>=8)s++;if(v.length>=12)s++;if(/[A-Z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
    var w=[0,20,40,60,80,100][s],c=['#ef4444','#ef4444','#f59e0b','#f59e0b','#10b981','#10b981'][s];
    bar.style.width=w+'%';bar.style.background=c;
});
</script>
</body>
</html>
