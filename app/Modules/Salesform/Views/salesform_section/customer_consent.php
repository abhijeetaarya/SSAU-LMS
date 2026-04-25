<?php
$formMap = [];
foreach (($forms ?? []) as $f) {
	$formMap[(int)$f['id']] = (string)$f['title'];
}
$statusColors = [
	'draft'   => 'secondary',
	'sent'    => 'info',
	'opened'  => 'warning',
	'signed'  => 'success',
	'expired' => 'danger',
	'revoked' => 'dark',
];
$statusIcons = [
	'draft'   => 'fa-file',
	'sent'    => 'fa-paper-plane',
	'opened'  => 'fa-envelope-open',
	'signed'  => 'fa-check-circle',
	'expired' => 'fa-clock',
	'revoked' => 'fa-times-circle',
];
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="customer_consent">
<div class="card border shadow-none">
	<div class="sf-section-header">
		<div class="sf-section-title">Customer Consent</div>
		<div class="ms-auto d-flex gap-1">
			<button type="button" class="btn btn-success btn-sm" id="create_consent" data-bs-toggle="tooltip" title="Create and send consent form to customer">
				<i class="fas fa-plus me-1"></i>Create Consent
			</button>
		</div>
	</div>
	<?php if(!empty($instances)): ?>
	<div class="card-body p-0">
		<!-- Desktop -->
		<div class="table-responsive d-none d-md-block">
			<table class="table table-sm table-hover align-middle mb-0 sf-consent-tbl">
				<thead>
					<tr>
						<th style="width:36px">#</th>
						<th>Consent Form</th>
						<th>Created By</th>
						<th>Status</th>
						<th>Sent</th>
						<th>Signed</th>
						<th class="text-end" style="width:120px">Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php $sno=1; foreach ($instances as $i):
						$st = $i['status'] ?? 'draft';
						$stColor = $statusColors[$st] ?? 'secondary';
						$stIcon  = $statusIcons[$st] ?? 'fa-file';
					?>
					<tr>
						<td class="text-muted"><?= $sno ?></td>
						<td>
							<span class="fw-semibold"><?= esc($i['consent_form'] ?? '-') ?></span>
						</td>
						<td class="text-muted"><?= esc($i['created_by'] ?? '-') ?></td>
						<td>
							<span class="badge rounded-pill bg-label-<?= $stColor ?>">
								<i class="fas <?= $stIcon ?> me-1" style="font-size:.55rem"></i><?= esc(ucfirst($st)) ?>
							</span>
						</td>
						<td class="text-muted" style="font-size:.76rem"><?= !empty($i['sent_at']) ? datetime_display($i['sent_at']) : '<span class="text-muted opacity-50">—</span>' ?></td>
						<td class="text-muted" style="font-size:.76rem"><?= !empty($i['signed_at']) ? datetime_display($i['signed_at']) : '<span class="text-muted opacity-50">—</span>' ?></td>
						<td class="text-end">
							<div class="d-inline-flex gap-1">
								<?php if (!in_array($st, ['expired','revoked'])): ?>
								<a class="btn btn-xs btn-icon btn-outline-primary rounded-pill" target="_blank"
								   href="<?= site_url('customer-consent/'.$i['token']) ?>" data-bs-toggle="tooltip" title="Open consent">
									<i class="fas fa-external-link-alt"></i>
								</a>
								<?php endif; ?>
								<?php if (!in_array($st, ['signed','expired','revoked'])): ?>
								<a href="<?= site_url('salesform-api/mark_consent_expired/'.$i['id']) ?>"
								   class="btn btn-xs btn-icon btn-outline-danger rounded-pill expire_consent" data-bs-toggle="tooltip" title="Expire">
									<i class="fas fa-ban"></i>
								</a>
								<?php endif; ?>
								<?php if (!empty($i['pdf_url'])): ?>
								<a class="btn btn-xs btn-icon btn-outline-secondary rounded-pill" href="<?= esc($i['pdf_url']) ?>" target="_blank" data-bs-toggle="tooltip" title="Download PDF">
									<i class="fas fa-file-pdf"></i>
								</a>
								<?php endif; ?>
							</div>
						</td>
					</tr>
					<?php $sno++; endforeach; ?>
				</tbody>
			</table>
		</div>
		<!-- Mobile -->
		<div class="d-block d-md-none px-3 py-2">
			<?php $sno=1; foreach ($instances as $i):
				$st = $i['status'] ?? 'draft';
				$stColor = $statusColors[$st] ?? 'secondary';
				$stIcon  = $statusIcons[$st] ?? 'fa-file';
			?>
			<div class="sf-consent-card">
				<div class="d-flex justify-content-between align-items-start mb-1">
					<div>
						<div class="fw-semibold" style="font-size:.82rem"><?= esc($i['consent_form'] ?? '-') ?></div>
						<div class="text-muted" style="font-size:.7rem"><?= esc($i['created_by'] ?? '') ?></div>
					</div>
					<span class="badge rounded-pill bg-label-<?= $stColor ?>">
						<i class="fas <?= $stIcon ?> me-1" style="font-size:.55rem"></i><?= esc(ucfirst($st)) ?>
					</span>
				</div>
				<div class="d-flex gap-3 text-muted mb-2" style="font-size:.7rem">
					<?php if(!empty($i['sent_at'])): ?>
					<span><i class="far fa-paper-plane me-1"></i><?= datetime_display($i['sent_at']) ?></span>
					<?php endif; ?>
					<?php if(!empty($i['signed_at'])): ?>
					<span><i class="fas fa-check me-1 text-success"></i><?= datetime_display($i['signed_at']) ?></span>
					<?php endif; ?>
				</div>
				<div class="d-flex gap-1">
					<?php if (!in_array($st, ['expired','revoked'])): ?>
					<a class="btn btn-xs btn-outline-primary" target="_blank" href="<?= site_url('customer-consent/'.$i['token']) ?>"><i class="fas fa-external-link-alt me-1"></i>Open</a>
					<?php endif; ?>
					<?php if (!in_array($st, ['signed','expired','revoked'])): ?>
					<a href="<?= site_url('salesform-api/mark_consent_expired/'.$i['id']) ?>" class="btn btn-xs btn-outline-danger expire_consent"><i class="fas fa-ban me-1"></i>Expire</a>
					<?php endif; ?>
					<?php if (!empty($i['pdf_url'])): ?>
					<a class="btn btn-xs btn-outline-secondary" href="<?= esc($i['pdf_url']) ?>" target="_blank"><i class="fas fa-file-pdf me-1"></i>PDF</a>
					<?php endif; ?>
				</div>
			</div>
			<?php $sno++; endforeach; ?>
		</div>
	</div>
	<?php else: ?>
	<div class="card-body py-4">
		<div class="text-center">
			<i class="fas fa-file-signature" style="font-size:1.6rem;opacity:.12;display:block;margin-bottom:4px"></i>
			<div style="font-size:.8rem;font-weight:600;color:var(--bs-heading-color)">No consent created yet</div>
			<div style="font-size:.72rem;color:var(--bs-secondary-color)">Click "Create Consent" to send a consent form to the customer</div>
		</div>
	</div>
	<?php endif; ?>
</div>
</div>
</div>

<style>
.sf-consent-tbl thead th{font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.3px;color:var(--bs-secondary-color,#667085);border-bottom:1.5px solid var(--bs-border-color,#e5e7eb);padding:6px 10px;white-space:nowrap}
.sf-consent-tbl tbody td{font-size:.76rem;padding:7px 10px;border-bottom:1px solid var(--bs-border-color,#f0f1f3);vertical-align:middle}
.sf-consent-tbl tbody tr:last-child td{border-bottom:none}
.sf-consent-tbl tbody tr:hover{background:rgba(var(--bs-primary-rgb),.03)}
.sf-consent-tbl .btn-xs.btn-icon{width:26px;height:26px;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:.62rem}
.sf-consent-card{border:1px solid var(--bs-border-color,#e5e7eb);border-radius:8px;padding:10px 12px;margin-bottom:6px}
.sf-consent-card .btn-xs{font-size:.66rem;padding:3px 8px;border-radius:5px}
.badge.bg-label-secondary{background:rgba(108,117,125,.1)!important;color:#6c757d}
.badge.bg-label-info{background:rgba(6,182,212,.1)!important;color:#0891b2}
.badge.bg-label-warning{background:rgba(245,158,11,.1)!important;color:#d97706}
.badge.bg-label-success{background:rgba(16,185,129,.1)!important;color:#059669}
.badge.bg-label-danger{background:rgba(239,68,68,.1)!important;color:#dc2626}
.badge.bg-label-dark{background:rgba(55,65,81,.1)!important;color:#374151}
[data-bs-theme=dark] .sf-consent-tbl thead th{color:var(--bs-secondary-color,#a09dba);border-bottom-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .sf-consent-tbl tbody td{border-bottom-color:var(--bs-border-color,#3d3858)}
[data-bs-theme=dark] .sf-consent-tbl tbody tr:hover{background:rgba(255,255,255,.02)}
[data-bs-theme=dark] .sf-consent-card{border-color:var(--bs-border-color,#4a4666)}
</style>
