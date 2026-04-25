<!doctype html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">

		<title>Consent Signed</title>

		<style>
			body {
			  margin:0;
			  font-family: "Segoe UI", Roboto, Arial, sans-serif;
			  background:#f4f7fb;
			  color:#0f172a;
			}

			.container {
			  max-width:760px;
			  margin:40px auto;
			  padding:0 16px;
			}

			.card {
			  background:#fff;
			  border-radius:18px;
			  box-shadow:0 10px 30px rgba(15,23,42,.08);
			  overflow:hidden;
			}

			.header {
			  background:#0b2a55;
			  color:#fff;
			  padding:28px 24px;
			  text-align:center;
			}

			.header .logo {
			  width:56px;
			  height:56px;
			  background:#fff;
			  border-radius:14px;
			  display:flex;
			  align-items:center;
			  justify-content:center;
			  margin:0 auto 12px;
			}

			.header h1 {
			  margin:0;
			  font-size:22px;
			  font-weight:700;
			}

			.header p {
			  margin:6px 0 0;
			  font-size:13px;
			  opacity:.9;
			}

			.success {
			  text-align:center;
			  padding:26px 20px;
			}

			.success .icon {
			  font-size:44px;
			  color:#22c55e;
			}

			.success h2 {
			  margin:12px 0 6px;
			  font-size:20px;
			}

			.success p {
			  margin:0;
			  color:#475569;
			  font-size:14px;
			}

			.section {
			  padding:22px 24px;
			  border-top:1px solid #e5e7eb;
			}

			.section h3 {
			  margin:0 0 14px;
			  font-size:15px;
			  font-weight:700;
			}

			.kv {
			  display:grid;
			  grid-template-columns:140px 1fr;
			  row-gap:8px;
			  column-gap:10px;
			  font-size:14px;
			}

			.kv .k {
			  color:#64748b;
			  font-weight:600;
			}

			.signature-box {
			  border:1px dashed #cbd5e1;
			  border-radius:14px;
			  padding:14px;
			  text-align:center;
			}

			.signature-box img {
			  max-height:120px;
			}

			.actions {
			  text-align:center;
			  padding:24px;
			}

			.btn {
			  display:inline-block;
			  padding:12px 18px;
			  background:#2563eb;
			  color:#fff;
			  text-decoration:none;
			  border-radius:10px;
			  font-weight:600;
			}

			.footer {
			  text-align:center;
			  font-size:12px;
			  color:#64748b;
			  padding:14px;
			}
		</style>
	</head>
	<body>

		<div class="container">
			<div class="card">
				<!-- Header -->
				<div class="header">
					<div class="logo">
						<!-- optional logo -->
						<?php if (!empty($appConfig->logo_url)): ?>
						<img src="<?= esc($appConfig->logo_url) ?>" style="max-width:42px;">
						<?php endif; ?>
					</div>
					<h1><?= esc($appConfig->company_name ?? 'Start Solar') ?></h1>
					<p>Investing for Future</p>
				</div>
				<!-- Success -->
				<?php $isJustSigned = !empty($justSigned); ?>
				<div class="success">
					<div class="icon"><?= $isJustSigned ? '✔' : '🔒' ?></div>
					<?php if ($isJustSigned): ?>
					<h2>Consent Signed Successfully</h2>
					<p>Thank you. Your consent has been securely signed and locked.</p>
					<?php else: ?>
					<h2>Consent Already Signed</h2>
					<p>This consent was already signed and is locked for security reasons.</p>
					<?php endif; ?>
					<p class="muted" style="margin-top:10px;text-align:center;">
					  Signed on <?= !empty($inst['signed_at']) ? date('d M Y, h:i A', strtotime($inst['signed_at'])) : '-' ?>
					</p>
				</div>

				<!-- Summary -->
				<div class="section">
					<h3>Consent Summary</h3>
					<div class="kv">
						<div class="k">Customer</div>
						<div><?= esc(($record['first_name'] ?? '').' '.($record['last_name'] ?? '')) ?></div>
						<div class="k">Email</div>
						<div><?= esc($record['email'] ?? '-') ?></div>
						<div class="k">Signed on</div>
						<div><?= date('d M Y, h:i A', strtotime($inst['signed_at'])) ?></div>
						<div class="k">IP Address</div>
						<div><?= esc($signature['signed_ip'] ?? '-') ?></div>
						<div class="k">Consent ID</div>
						<div>#<?= esc($inst['id']) ?></div>
					</div>
				</div>
				
				<!-- Actions -->
				<div class="actions">
				<?php if (!empty($inst['pdf_url'])): ?>
					<a class="btn" href="<?= esc($inst['pdf_url']) ?>" target="_blank">
						Download Signed PDF
					</a>
				<?php endif; ?>
				</div>

				<div class="footer">
					This document is legally binding and securely stored.
				</div>
			</div>
		</div>

	</body>
</html>
