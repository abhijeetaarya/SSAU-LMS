<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<title><?= esc($form['title'] ?? 'Consent') ?></title>
	<style>
		body{
		  font-family:sans-serif;
		  color:#0f172a;
		  font-size:13px;
		  line-height:1.5;
		  margin:0;padding:0;
		}

		/* ── Header ── */
		.header-wrap{
		  text-align:center;
		  padding:10px 0 14px;
		  border-bottom:2px solid #e8edf5;
		  margin-bottom:16px;
		}
		.header-wrap img{max-width:140px;height:auto}

		/* ── Meta Bar ── */
		.meta-bar{
		  background:#f8fafc;
		  border:1px solid #e8edf5;
		  border-radius:6px;
		  padding:6px 12px;
		  font-size:11px;
		  color:#64748b;
		  margin-bottom:16px;
		}
		.meta-bar table{width:100%;border-collapse:collapse}
		.meta-bar td{padding:2px 4px;vertical-align:middle}

		/* ── Content ── */
		.consent-content{margin-bottom:18px}
		.consent-content h2,.consent-content h3,.consent-content h4{
		  color:#0b1e3a;margin-top:0;
		}
		.consent-content table{width:100%;border-collapse:collapse}
		.consent-content p{font-size:13px;line-height:1.7;color:#334155}

		/* ── Section Title ── */
		.section-title{
		  font-weight:800;font-size:13px;color:#0f172a;
		  margin:16px 0 8px;padding-bottom:4px;
		  border-bottom:2px solid #e8edf5;
		}

		/* ── Card Box ── */
		.card-box{
		  border:1px solid #e8edf5;
		  border-radius:8px;
		  padding:12px;
		  margin-bottom:12px;
		}

		/* ── Terms ── */
		.terms-box{
		  border:1px solid #e6edf7;background:#f9fbff;
		  border-radius:6px;padding:10px;
		  font-size:11px;color:#334155;line-height:1.6;
		}
		.terms-check{margin-top:6px;font-size:12px;font-weight:700}

		/* ── Signature ── */
		.sig-box{
		  border:1px dashed #cfd9ea;border-radius:6px;
		  background:#fff;padding:6px;text-align:center;
		}
		.sig-box img{max-width:100%;max-height:120px}
	</style>
</head>
<body>
<?php
$helperPath = APPPATH . 'Modules/Consent/Helpers/consent_fields_helper.php';
if (is_file($helperPath)) require_once $helperPath;
?>

<!-- Header (centered logo) -->
<div class="header-wrap">
	<img src="<?= esc((string)$appConfig->logo_url) ?>" alt="<?= esc((string)$appConfig->company_name) ?>">
</div>

<!-- Meta Bar -->
<div class="meta-bar">
	<table>
		<tr>
			<td><strong><?= esc($form['title'] ?? 'Consent') ?></strong> &middot; #<?= (int)($inst['id'] ?? 0) ?>
			<?php if (!empty($inst['signed_at'])): ?>
			&middot; Signed: <?= date('d M Y H:i', strtotime($inst['signed_at'])) ?>
			<?php endif; ?>
			</td>
		</tr>
	</table>
</div>

<!-- Consent Content (resolved HTML with placeholders filled) -->
<div class="consent-content">
	<?= $resolved_html ?? ''; ?>
</div>

<!-- Custom Fields -->
<?php if (!empty($renderFields)): ?>
<div class="card-box">
	<?= render_custom_fields_grid($renderFields, $options ?? [], $values ?? [], ['pdf' => true]) ?>
</div>
<?php endif; ?>

<!-- Terms & Conditions -->
<?php if (!empty($terms_text)): ?>
<div class="card-box">
	<p class="section-title" style="margin-top:0">Terms &amp; Conditions</p>
	<div class="terms-box"><?= $terms_text ?></div>
	<div class="terms-check">&#10004; I agree to the terms &amp; conditions</div>
</div>
<?php endif; ?>

<!-- Digital Signature -->
<?php if ($signature_data): ?>
<div class="card-box">
	<p class="section-title" style="margin-top:0">Digital Signature</p>
	<div class="sig-box">
		<img src="<?= $signature_data ?>" alt="Signature">
	</div>
</div>
<?php endif; ?>

</body>
</html>
