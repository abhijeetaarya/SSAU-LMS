<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Consent Revoked</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{background:#f4f7fb;color:#0f172a;font-family:Segoe UI,Roboto,Arial,sans-serif;}
    .wrap{max-width:760px;margin:40px auto;padding:0 16px;}
    .card{border-radius:18px;box-shadow:0 10px 30px rgba(15,23,42,.08);border:0;overflow:hidden;}
    .top{background:#7f1d1d;color:#fff;padding:26px;text-align:center;}
    .top h1{margin:0;font-size:22px;font-weight:800;}
    .top p{margin:6px 0 0;opacity:.9;}
    .body{padding:22px 24px;}
    .kv{display:grid;grid-template-columns:140px 1fr;gap:8px 10px;font-size:14px;}
    .k{color:#64748b;font-weight:700;}
    .btn{border-radius:12px;padding:12px 16px;font-weight:700;}
  </style>
</head>
<body>

<div class="wrap">
  <div class="card">
    <div class="top">
      <h1>Consent Revoked</h1>
      <p>This consent is now void and cannot be used.</p>
    </div>

    <div class="body">
      <?php if (!empty($justRevoked)): ?>
        <div class="alert alert-success">Your consent has been revoked successfully.</div>
      <?php endif; ?>

      <div class="kv">
        <div class="k">Consent ID</div><div>#<?= esc($inst['id'] ?? '-') ?></div>
        <div class="k">Status</div><div><span class="badge bg-danger">REVOKED</span></div>
        <div class="k">Signed on</div><div><?= !empty($inst['signed_at']) ? esc($inst['signed_at']) : '-' ?></div>
        <div class="k">Revoked on</div><div><?= !empty($inst['revoked_at']) ? esc($inst['revoked_at']) : '-' ?></div>
      </div>

      <div class="mt-4">
        <?php if (!empty($inst['pdf_url'])): ?>
          <a class="btn btn-outline-primary w-100" target="_blank" href="<?= esc($inst['pdf_url']) ?>">
            Download Previously Signed PDF
          </a>
          <div class="text-muted small mt-2">
            For your records only. This consent is revoked and no longer valid.
          </div>
        <?php endif; ?>
      </div>

      <div class="mt-3">
        <a class="btn btn-secondary w-100" href="javascript:window.close();">Close</a>
      </div>
    </div>
  </div>
</div>

</body>
</html>
