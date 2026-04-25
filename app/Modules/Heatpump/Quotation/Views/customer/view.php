<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Heatpump Quotation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
    body { background: #f1f5f9; }
    .q-page { max-width: 800px; margin: 0 auto; padding: 20px; }
    .q-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.08); padding: 30px; margin-bottom: 20px; }
    .q-brand { background: #d32f2f; color: #fff; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; text-align: center; }
    .q-brand h2 { margin: 0; font-size: 1.3rem; }
    .sig-canvas-wrap { border: 2px dashed #ccc; border-radius: 8px; cursor: crosshair; position: relative; }
    .sig-canvas-wrap canvas { display: block; width: 100%; height: 180px; }
    .approval-section { border: 2px solid #2e7d32; border-radius: 12px; padding: 20px; background: #f1f8e9; }
    </style>
</head>
<body>
<?php $l = $lead; ?>

<div class="q-page">
    <div class="q-brand">
        <h2><i class="fas fa-fire me-2"></i>Heatpump Quotation</h2>
        <div style="font-size:.85rem;opacity:.8"><?= esc($l['vendor_name'] ?? '') ?></div>
    </div>

    <!-- Quotation content -->
    <div class="q-card">
        <?= view('Modules\Heatpump\Quotation\Views\pdf\quotation_content', ['lead' => $l]) ?>
    </div>

    <!-- Approval section -->
    <div class="q-card approval-section">
        <h5 class="fw-bold text-success mb-3"><i class="fas fa-check-circle me-2"></i>Approve Quotation</h5>

        <form id="approvalForm">
            <div class="mb-3">
                <label class="form-label fw-bold">Full Name</label>
                <input type="text" name="signer_name" class="form-control" value="<?= esc(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? '')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Signature</label>
                <div class="sig-canvas-wrap" id="sigWrap">
                    <canvas id="sigCanvas"></canvas>
                </div>
                <div class="d-flex justify-content-end mt-1">
                    <button type="button" class="btn btn-xs btn-outline-secondary" id="sigClear">
                        <i class="fas fa-eraser me-1"></i> Clear
                    </button>
                </div>
            </div>

            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="consentCheck" required>
                <label class="form-check-label" for="consentCheck" style="font-size:.85rem">
                    I agree to the terms and conditions outlined in this quotation.
                </label>
            </div>

            <button type="submit" class="btn btn-success w-100" id="btnApprove">
                <i class="fas fa-check me-1"></i> Confirm & Approve
            </button>
        </form>

        <div class="text-center mt-3">
            <button class="btn btn-sm btn-outline-danger" id="btnDecline">
                <i class="fas fa-times me-1"></i> Decline
            </button>
        </div>
    </div>
</div>

<!-- Thank you overlay (hidden) -->
<div id="thankYou" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:#fff;z-index:9999;display:none">
    <div class="d-flex align-items-center justify-content-center h-100">
        <div class="text-center">
            <i class="fas fa-check-circle text-success" style="font-size:4rem"></i>
            <h3 class="fw-bold mt-3">Thank You!</h3>
            <p class="text-muted">Your quotation has been approved successfully.</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Signature pad ──
const canvas = document.getElementById('sigCanvas');
const ctx    = canvas.getContext('2d');
let drawing  = false, hasInk = false;

function resizeCanvas() {
    const wrap = document.getElementById('sigWrap');
    const dpr  = window.devicePixelRatio || 1;
    canvas.width  = wrap.clientWidth * dpr;
    canvas.height = 180 * dpr;
    ctx.scale(dpr, dpr);
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#222';
    ctx.lineCap = 'round';
}
resizeCanvas();
window.addEventListener('resize', resizeCanvas);

function getPos(e) {
    const r = canvas.getBoundingClientRect();
    const t = e.touches ? e.touches[0] : e;
    return { x: t.clientX - r.left, y: t.clientY - r.top };
}

canvas.addEventListener('mousedown', e => { drawing = true; ctx.beginPath(); const p = getPos(e); ctx.moveTo(p.x, p.y); });
canvas.addEventListener('mousemove', e => { if (!drawing) return; hasInk = true; const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
canvas.addEventListener('mouseup', () => drawing = false);
canvas.addEventListener('mouseleave', () => drawing = false);
canvas.addEventListener('touchstart', e => { e.preventDefault(); drawing = true; ctx.beginPath(); const p = getPos(e); ctx.moveTo(p.x, p.y); }, {passive:false});
canvas.addEventListener('touchmove', e => { e.preventDefault(); if (!drawing) return; hasInk = true; const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); }, {passive:false});
canvas.addEventListener('touchend', () => drawing = false);

document.getElementById('sigClear').addEventListener('click', () => { ctx.clearRect(0, 0, canvas.width, canvas.height); hasInk = false; });

// ── Approve ──
document.getElementById('approvalForm').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!hasInk) { alert('Please draw your signature.'); return; }

    const btn = document.getElementById('btnApprove');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';

    const body = new FormData();
    body.append('signer_name', this.signer_name.value);
    body.append('signature_image', canvas.toDataURL('image/png'));

    fetch('<?= base_url("hp-customer/approval/" . $encryptedId . "/approve") ?>', {
        method: 'POST',
        body: body,
    })
    .then(r => r.json())
    .then(res => {
        if (res.error === 'No') {
            document.getElementById('thankYou').style.display = 'block';
        } else {
            alert(res.message || 'Error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check me-1"></i> Confirm & Approve';
        }
    })
    .catch(() => {
        alert('Request failed');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check me-1"></i> Confirm & Approve';
    });
});

// ── Decline ──
document.getElementById('btnDecline').addEventListener('click', function() {
    const reason = prompt('Please provide a reason (optional):');
    if (reason === null) return;

    fetch('<?= base_url("hp-customer/approval/" . $encryptedId . "/reject") ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'reason=' + encodeURIComponent(reason),
    })
    .then(r => r.json())
    .then(res => alert(res.message || 'Thank you for your response.'));
});
</script>
</body>
</html>
