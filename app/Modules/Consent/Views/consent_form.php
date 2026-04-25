<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= esc($form['title'] ?? 'Consent') ?></title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		*{box-sizing:border-box}
		body{
		  background:#eee;
		  color:#0f172a;
		  font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;
		  margin:0;padding:0;
		}

		.page-shell{max-width:680px;margin:0 auto;padding:20px 16px 40px}

		/* ── Header ── */
		.consent-header{
		  background:#fff;
		  text-align:center;
		  padding:24px 16px 18px;
		  border-radius:14px 14px 0 0;
		}
		.consent-logo{max-width:160px;height:auto}
		.consent-meta{
		  display:flex;align-items:center;justify-content:space-between;
		  flex-wrap:wrap;gap:6px;
		  padding:8px 20px;
		  background:#f8fafc;
		  border-top:1px solid #f0f0f0;
		  font-size:12px;color:#64748b;
		}

		/* ── Card Shell ── */
		.consent-card{
		  background:#fff;
		  border-radius:0 0 14px 14px;
		  box-shadow:0 4px 20px rgba(0,0,0,.06);
		  overflow:hidden;
		}
		.consent-body{padding:24px 24px 28px}

		/* ── Consent HTML Content ── */
		.consent-content{margin-bottom:24px}
		.consent-content h2,.consent-content h3,.consent-content h4{
		  color:#0b1e3a;margin-top:0;
		}
		.consent-content table{width:100%;border-collapse:collapse}
		.consent-content p{font-size:14px;line-height:1.7;color:#334155}

		/* ── Inputs (CI3 blue shadow style) ── */
		.form-label{font-weight:700;font-size:13px;color:#334155;margin-bottom:6px}
		.form-control,.form-select{
		  height:42px;border-radius:5px;
		  box-shadow:inset 0 -3px 11px -2px #01377d;
		  border:none;padding:8px 12px;
		  background:#fff;font-size:14px;
		}
		.form-control:focus,.form-select:focus{
		  background:#fff;
		  box-shadow:inset 0 -3px 11px -2px #01377d,0 0 0 .2rem rgba(1,55,125,.15);
		  border:none;outline:none;
		}
		textarea.form-control{height:auto;min-height:80px}

		/* ── Terms ── */
		.terms-box{
		  border:1px solid #e6edf7;background:#f9fbff;
		  border-radius:10px;padding:14px;
		  max-height:220px;overflow:auto;
		  font-size:13px;color:#334155;line-height:1.6;
		}
		.section-title{font-weight:800;font-size:15px;color:#0f172a;margin:0 0 10px}

		/* ── Signature Pad ── */
		.sig-wrap{
		  border:1px dashed #cfd9ea;border-radius:10px;
		  background:#fff;padding:8px;
		}
		.sig-pad{width:100%;height:160px;display:block;border-radius:6px;background:#fff}

		/* ── CTA Button (CI3 gold style) ── */
		.cta-btn{
		  display:block;width:100%;
		  border-radius:10px;padding:14px 18px;
		  font-size:20px;font-weight:900;
		  letter-spacing:.5px;text-transform:uppercase;
		  border:3px dashed #fff;
		  background:#FFB445;color:#fff;
		  box-shadow:inset 0 9px 15px -6px rgba(0,0,0,.7),inset 0 -2px 15px 0px rgba(0,0,0,.5);
		  transition:all .2s ease;cursor:pointer;
		  margin-top:20px;
		}
		.cta-btn:hover{filter:brightness(1.05);transform:translateY(-1px)}
		.cta-btn:disabled{opacity:.55;transform:none;cursor:not-allowed}

		/* ── Badge ── */
		.status-pill{
		  font-weight:800;letter-spacing:.06em;
		  border-radius:999px;padding:5px 12px;font-size:11px;
		}

		/* ── Responsive ── */
		@media(max-width:576px){
		  .page-shell{padding:12px 8px 30px}
		  .consent-body{padding:18px 16px 22px}
		  .consent-logo{max-width:130px}
		  .cta-btn{font-size:17px;padding:12px 14px}
		  .consent-content table td{display:block!important;width:100%!important;padding:6px 8px!important}
		  .consent-meta{flex-direction:column;align-items:flex-start;gap:4px;padding:8px 16px}
		}
	</style>
</head>
<body>
<?php
$helperPath = APPPATH . 'Modules/Consent/Helpers/consent_fields_helper.php';
if (is_file($helperPath)) require_once $helperPath;

$locked      = !empty($inst['locked_at']) || in_array(($inst['status'] ?? ''), ['signed','expired'], true);
$companyName = (string)$appConfig->company_name;
$logoUrl     = (string)$appConfig->logo_url;

function badgeClass($s){
	return match(strtolower((string)$s)) {
		'sent'      => 'secondary',
		'opened'    => 'info',
		'submitted' => 'primary',
		'signed'    => 'success',
		'expired'   => 'danger',
		default     => 'secondary'
	};
}
?>

<div class="page-shell">
	<!-- Header -->
	<div class="consent-header">
		<img src="<?= esc($logoUrl) ?>" alt="<?= esc($companyName) ?>" class="consent-logo" onerror="this.style.display='none'">
	</div>

	<div class="consent-card">
		<!-- Meta Bar -->
		<div class="consent-meta">
			<div>
				<span class="fw-semibold"><?= esc($form['title'] ?? 'Consent') ?></span>
				<span class="mx-1">&middot;</span>
				<span>#<?= (int)($inst['id'] ?? 0) ?></span>
				<?php if (!empty($inst['sent_at'])): ?>
				<span class="mx-1">&middot;</span>
				<span><?= esc(datetime_display($inst['sent_at'])) ?></span>
				<?php endif; ?>
			</div>
			<div>
				<span class="badge bg-<?= badgeClass($inst['status'] ?? '') ?> status-pill">
					<?= esc(strtoupper($inst['status'] ?? '')) ?>
				</span>
				<?php if ($locked): ?>
				<span class="text-muted ms-1" style="font-size:10px">Locked</span>
				<?php endif; ?>
			</div>
		</div>

		<!-- Body -->
		<div class="consent-body">
			<?php if (!empty(session('success'))): ?>
			<div class="alert alert-success py-2 mb-3" style="font-size:13px"><?= esc(session('success')) ?></div>
			<?php endif; ?>
			<?php if (!empty(session('error'))): ?>
			<div class="alert alert-danger py-2 mb-3" style="font-size:13px"><?= esc(session('error')) ?></div>
			<?php endif; ?>

			<!-- Dynamic Consent Content (from version HTML) -->
			<?php if (!empty($version['html_body'])): ?>
			<div class="consent-content"><?= $version['html_body']; ?></div>
			<?php endif; ?>

			<?php if ($locked): ?>
			<div class="alert alert-info mb-0" style="font-size:13px">
				This consent is locked (<?= esc($inst['status'] ?? 'locked') ?>).
			</div>
			<?php else: ?>

			<form method="post"
				action="<?= site_url('customer-consent/'.($inst['token'] ?? '').'/sign') ?>"
				id="consentFinalForm">
				<?= csrf_field(); ?>

				<?php
				$terms_field = null;
				$has_signature_field = false;

				if (!empty($fields) && is_array($fields)) {
					foreach ($fields as $f) {
						$t = strtolower((string)($f['type'] ?? ''));
						if ($t === 'terms' && !$terms_field) $terms_field = $f;
						if ($t === 'signature') $has_signature_field = true;
					}
				}

				$renderFields = array_values(array_filter(($fields ?? []), static function ($f) {
					$t = strtolower((string)($f['type'] ?? ''));
					return !in_array($t, ['signature','terms'], true);
				}));
				?>

				<?= render_custom_fields_grid($renderFields, $options ?? [], $values ?? []) ?>

				<?php if (!empty($terms_field)): ?>
				<?php
				$tfId   = (int)($terms_field['id'] ?? 0);
				$tfReq  = !empty($terms_field['is_required']);
				$tfName = 'cf_'.$tfId;
				$termsText = (string)($terms_field['placeholder'] ?? '');
				$tcVal = (string)($values[$tfName] ?? '');
				?>
				<div class="mb-4 mt-3">
					<p class="section-title">Terms &amp; Conditions</p>
					<div class="terms-box"><?= nl2br(esc($termsText)) ?></div>
					<div class="form-check mt-3">
						<input class="form-check-input" type="checkbox" id="tc_agree"
							name="<?= esc($tfName) ?>" value="1"
							<?= ($tcVal === '1') ? 'checked' : '' ?>
							<?= $tfReq ? 'required' : '' ?>>
						<label class="form-check-label" for="tc_agree" style="font-size:13px">
							I agree to the terms &amp; conditions<?= $tfReq ? ' <span class="text-danger">*</span>' : '' ?>
						</label>
					</div>
				</div>
				<?php endif; ?>

				<?php if (!empty($has_signature_field)): ?>
				<div class="mb-3 mt-3">
					<p class="section-title">Digital Signature</p>
					<div class="sig-wrap">
						<canvas id="sigCanvas" class="sig-pad"></canvas>
					</div>
					<div class="d-flex justify-content-between mt-2">
						<small class="text-muted">Sign inside the box above</small>
						<button type="button" class="btn btn-sm btn-outline-danger" id="sigClear">Clear</button>
					</div>
					<input type="hidden" name="signature_data" id="signature_data">
				</div>
				<?php endif; ?>

				<button class="cta-btn" id="signBtn" type="submit" <?= !empty($isPreview) ? 'disabled' : '' ?>>
					YES, I GIVE MY CONSENT!
				</button>
			</form>
			<?php endif; ?>
		</div>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  const canvas = document.getElementById('sigCanvas');
  if (!canvas) return;

  const clearBtn = document.getElementById('sigClear');
  const signForm = document.getElementById('consentFinalForm');
  const out = document.getElementById('signature_data');

  const ctx = canvas.getContext('2d');
  let drawing = false;
  let hasInk = false;

  function resizeCanvas(){
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    const rect = canvas.getBoundingClientRect();
    canvas.width  = Math.floor(rect.width * ratio);
    canvas.height = Math.floor(rect.height * ratio);
    ctx.setTransform(ratio,0,0,ratio,0,0);
    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
  }

  function pos(e){
    const r = canvas.getBoundingClientRect();
    const x = (e.touches ? e.touches[0].clientX : e.clientX) - r.left;
    const y = (e.touches ? e.touches[0].clientY : e.clientY) - r.top;
    return {x,y};
  }

  function start(e){ e.preventDefault(); drawing=true; const p=pos(e); ctx.beginPath(); ctx.moveTo(p.x,p.y); }
  function move(e){ if(!drawing)return; e.preventDefault(); const p=pos(e); ctx.lineTo(p.x,p.y); ctx.stroke(); hasInk=true; }
  function end(e){ if(!drawing)return; e.preventDefault(); drawing=false; }
  function clear(){ ctx.clearRect(0,0,canvas.width,canvas.height); hasInk=false; if(out)out.value=''; }

  window.addEventListener('resize', resizeCanvas);
  resizeCanvas();

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', end);
  canvas.addEventListener('touchstart', start, {passive:false});
  canvas.addEventListener('touchmove', move, {passive:false});
  canvas.addEventListener('touchend', end, {passive:false});

  if (clearBtn) clearBtn.addEventListener('click', clear);

  if (signForm) {
    signForm.addEventListener('submit', function(e){
      const btn = document.getElementById('signBtn');
      if (btn && btn.dataset.busy === '1') { e.preventDefault(); return false; }
      if (!hasInk) { e.preventDefault(); alert('Please draw your signature before signing.'); return false; }

      const exportCanvas = document.createElement('canvas');
      exportCanvas.width = canvas.width;
      exportCanvas.height = canvas.height;
      const ectx = exportCanvas.getContext('2d');
      ectx.fillStyle = '#ffffff';
      ectx.fillRect(0,0,exportCanvas.width,exportCanvas.height);
      ectx.drawImage(canvas,0,0);
      if (out) out.value = exportCanvas.toDataURL('image/png');

      if (btn) { btn.dataset.busy='1'; btn.disabled=true; btn.innerText='Signing\u2026'; }
      return true;
    });
  }
})();
</script>
</body>
</html>
