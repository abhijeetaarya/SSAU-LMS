<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <?php
        $formMap = [];
        foreach (($forms ?? []) as $f) {
            $formMap[(int) $f['id']] = (string) $f['title'];
        }
    ?>

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">
            <a href="javascript:history.back()" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-file-signature text-primary me-1"></i> Consents
            <small class="text-muted fw-normal ms-1">&mdash; <?= esc($module) ?> #<?= (int) $recordId ?></small>
        </h5>
        <form method="post" action="<?= site_url('consent-master/instances/create') ?>" class="d-flex gap-2 align-items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="module" value="<?= esc($module) ?>">
            <input type="hidden" name="record_id" value="<?= (int) $recordId ?>">
            <select name="consent_form_id" class="form-select form-select-sm" style="min-width:200px;" required>
                <option value="">Select Consent Form</option>
                <?php foreach ($forms as $f): ?>
                <option value="<?= (int) $f['id'] ?>"><?= esc($f['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-primary waves-effect">
                <i class="fas fa-plus me-1"></i> Create
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3" style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">ID</th>
                            <th style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Consent</th>
                            <th style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Status</th>
                            <th style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Token</th>
                            <th style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Sent</th>
                            <th class="text-end pe-3" style="font-size:.75rem;text-transform:uppercase;color:#667085;font-weight:600;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($instances)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-2x d-block mb-2 opacity-50"></i>
                                No consent instances found for this record.
                            </td>
                        </tr>
                    <?php else: ?>
                    <?php foreach ($instances as $i): ?>
                        <?php
                            $iSt = strtolower((string) ($i['status'] ?? ''));
                            $iBadge = match($iSt) {
                                'signed'    => 'success',
                                'sent'      => 'secondary',
                                'opened'    => 'info',
                                'submitted' => 'primary',
                                'expired'   => 'danger',
                                'revoked'   => 'dark',
                                default     => 'secondary',
                            };
                        ?>
                        <tr>
                            <td class="ps-3" style="font-size:.85rem;font-weight:500;">#<?= (int) $i['id'] ?></td>
                            <td style="font-size:.85rem;"><?= esc($formMap[(int) $i['consent_form_id']] ?? ('#' . (int) $i['consent_form_id'])) ?></td>
                            <td><span class="badge bg-<?= $iBadge ?>" style="font-size:.7rem;"><?= esc(ucfirst($iSt)) ?></span></td>
                            <td><code style="font-size:.75rem;"><?= esc(substr($i['token'], 0, 12)) ?>...</code></td>
                            <td style="font-size:.82rem;color:#667085;"><?= esc($i['sent_at'] ?: '-') ?></td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary waves-effect" target="_blank"
                                       href="<?= site_url('customer-consent/' . $i['token']) ?>">
                                        <i class="fas fa-external-link-alt me-1"></i> Open
                                    </a>
                                    <?php if ($iSt !== 'signed' && $iSt !== 'expired' && $iSt !== 'revoked'): ?>
                                    <form method="post" action="<?= site_url('consent-master/instances/' . $i['id'] . '/expire') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger waves-effect">
                                            <i class="fas fa-clock me-1"></i> Expire
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    <?php if (!empty($i['pdf_url'])): ?>
                                    <a class="btn btn-sm btn-outline-secondary waves-effect" href="<?= esc($i['pdf_url']) ?>" target="_blank">
                                        <i class="fas fa-file-pdf me-1"></i> PDF
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
