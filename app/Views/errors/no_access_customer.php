<?= $this->extend('template/index'); ?>
<?= $this->section('content'); ?>

<style>
  .na-shell {
    min-height: calc(100vh - 180px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px 16px;
    background:
      radial-gradient(circle at top left, rgba(99, 102, 241, .10), transparent 34%),
      radial-gradient(circle at top right, rgba(14, 165, 233, .10), transparent 28%),
      linear-gradient(180deg, #f8fbff 0%, #eef3fb 100%);
  }
  .na-card {
    width: 100%;
    max-width: 780px;
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 28px;
    background: rgba(255, 255, 255, .88);
    box-shadow: 0 28px 70px rgba(15, 23, 42, .14);
    backdrop-filter: blur(12px);
    overflow: hidden;
  }
  .na-card-body {
    padding: 38px 32px;
  }
  .na-hero {
    display: grid;
    grid-template-columns: minmax(220px, 280px) 1fr;
    gap: 28px;
    align-items: center;
  }
  .na-graphic-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .na-graphic {
    position: relative;
    width: 230px;
    height: 230px;
  }
  .na-orbit,
  .na-orbit::before,
  .na-orbit::after {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 1px dashed rgba(99, 102, 241, .22);
  }
  .na-orbit {
    animation: na-spin 18s linear infinite;
  }
  .na-orbit::before {
    inset: 16px;
    animation: na-spin-rev 12s linear infinite;
  }
  .na-orbit::after {
    inset: 34px;
    animation: na-spin 10s linear infinite;
  }
  .na-center {
    position: absolute;
    inset: 48px;
    border-radius: 32px;
    background: linear-gradient(145deg, #4f46e5 0%, #7c3aed 100%);
    box-shadow: 0 24px 50px rgba(99, 102, 241, .34);
    display: flex;
    align-items: center;
    justify-content: center;
    animation: na-float 3.2s ease-in-out infinite;
  }
  .na-center::before {
    content: "";
    position: absolute;
    inset: 12px;
    border-radius: 24px;
    background: linear-gradient(180deg, rgba(255, 255, 255, .20), rgba(255, 255, 255, .04));
  }
  .na-lock {
    position: relative;
    z-index: 1;
    width: 86px;
    height: 86px;
  }
  .na-lock-shackle {
    position: absolute;
    left: 22px;
    top: 8px;
    width: 42px;
    height: 34px;
    border: 7px solid #fff;
    border-bottom: none;
    border-radius: 24px 24px 0 0;
    opacity: .95;
  }
  .na-lock-body {
    position: absolute;
    left: 12px;
    right: 12px;
    bottom: 8px;
    height: 48px;
    border-radius: 16px;
    background: rgba(255, 255, 255, .96);
    box-shadow: inset 0 -8px 16px rgba(79, 70, 229, .08);
  }
  .na-lock-body::before {
    content: "";
    position: absolute;
    left: 50%;
    top: 12px;
    width: 12px;
    height: 12px;
    background: #4f46e5;
    border-radius: 50%;
    transform: translateX(-50%);
  }
  .na-lock-body::after {
    content: "";
    position: absolute;
    left: 50%;
    top: 24px;
    width: 8px;
    height: 12px;
    background: #4f46e5;
    border-radius: 999px;
    transform: translateX(-50%);
  }
  .na-dot {
    position: absolute;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: linear-gradient(180deg, #22c55e 0%, #16a34a 100%);
    box-shadow: 0 0 0 6px rgba(34, 197, 94, .12);
    animation: na-pulse 2.4s ease-in-out infinite;
  }
  .na-dot.one { top: 30px; right: 26px; }
  .na-dot.two { bottom: 42px; left: 18px; animation-delay: .4s; }
  .na-dot.three { top: 82px; left: 6px; animation-delay: .8s; }
  .na-copy-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 12px;
    border-radius: 999px;
    background: rgba(79, 70, 229, .08);
    color: #4f46e5;
    font-size: .78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    margin-bottom: 14px;
  }
  .na-title {
    margin: 0 0 10px;
    font-size: clamp(1.8rem, 2.6vw, 2.4rem);
    font-weight: 800;
    color: #0f172a;
    line-height: 1.08;
  }
  .na-message {
    margin: 0;
    font-size: 1rem;
    line-height: 1.7;
    color: #64748b;
  }
  .na-tip-box {
    margin-top: 22px;
    padding: 18px 20px;
    border-radius: 18px;
    border: 1px solid rgba(99, 102, 241, .12);
    background: linear-gradient(180deg, rgba(238, 242, 255, .8), rgba(255, 255, 255, .9));
  }
  .na-tip-title {
    margin-bottom: 10px;
    font-size: .92rem;
    font-weight: 800;
    color: #334155;
  }
  .na-tip-list {
    margin: 0;
    padding-left: 18px;
    color: #64748b;
  }
  .na-tip-list li + li {
    margin-top: 6px;
  }
  .na-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 24px;
  }
  .na-btn {
    min-width: 150px;
    min-height: 46px;
    border-radius: 14px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }
  .na-foot {
    margin-top: 18px;
    color: #94a3b8;
    font-size: .85rem;
    font-weight: 600;
  }
  @keyframes na-spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
  }
  @keyframes na-spin-rev {
    from { transform: rotate(360deg); }
    to { transform: rotate(0deg); }
  }
  @keyframes na-float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
  }
  @keyframes na-pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.18); opacity: .72; }
  }
  @media (max-width: 767.98px) {
    .na-card-body {
      padding: 24px 18px;
    }
    .na-hero {
      grid-template-columns: 1fr;
      text-align: center;
    }
    .na-message {
      font-size: .95rem;
    }
    .na-actions {
      justify-content: center;
    }
    .na-btn {
      width: 100%;
    }
    .na-tip-box {
      text-align: left;
    }
  }
</style>

<div class="na-shell">
  <div class="na-card">
    <div class="na-card-body">
      <div class="na-hero">
        <div class="na-graphic-wrap">
          <div class="na-graphic" aria-hidden="true">
            <div class="na-orbit"></div>
            <div class="na-center">
              <div class="na-lock">
                <div class="na-lock-shackle"></div>
                <div class="na-lock-body"></div>
              </div>
            </div>
            <span class="na-dot one"></span>
            <span class="na-dot two"></span>
            <span class="na-dot three"></span>
          </div>
        </div>

        <div>
          <div class="na-copy-kicker">
            <i class="fas fa-shield-alt"></i>
            Restricted Area
          </div>
          <h1 class="na-title"><?= esc($title ?? 'Access Denied') ?></h1>
          <p class="na-message">
            <?= esc($message ?? "You don't have permission to view this page.") ?>
          </p>

          <div class="na-tip-box">
            <div class="na-tip-title">What you can do next</div>
            <ul class="na-tip-list">
              <li>Go back to the previous page and continue with the tools available to your role.</li>
              <li>Open your main dashboard or leads list instead of this restricted module.</li>
              <li>Contact your manager or admin if you believe this access should be enabled.</li>
            </ul>
          </div>

          <div class="na-actions">
            <a href="<?= site_url('leads') ?>" class="btn btn-primary na-btn">
              <i class="fas fa-list-ul"></i>
              Go to Leads
            </a>
            <?php if (function_exists('auth') && auth()->loggedIn()): ?>
              <a href="javascript:history.back()" class="btn btn-outline-secondary na-btn">
                <i class="fas fa-arrow-left"></i>
                Go Back
              </a>
            <?php else: ?>
              <a href="<?= site_url('login') ?>" class="btn btn-outline-secondary na-btn">
                <i class="fas fa-sign-in-alt"></i>
                Login
              </a>
            <?php endif; ?>
          </div>

          <div class="na-foot">Error code: 403</div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection(); ?>
