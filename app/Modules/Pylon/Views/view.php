<?php echo $this->extend('template/index');?>
<?= $this->section('content') ?>

<?php
$normalized = [];
if (!empty($project['normalized_json'])) {
    $normalized = json_decode($project['normalized_json'], true) ?: [];
}
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Pylon Project Details</h5>
            <small class="text-muted">Project ID: <?= esc($project['pylon_project_id']) ?></small>
        </div>
        <a href="<?= site_url('pylon') ?>" class="btn btn-outline-secondary">Back</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="mb-0">Project Summary</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr><th>Project ID</th><td><?= esc($project['pylon_project_id']) ?></td></tr>
                        <tr><th>Project Name</th><td><?= esc($project['project_name']) ?></td></tr>
                        <tr><th>Status</th><td><?= esc($project['project_status']) ?></td></tr>
                        <tr><th>Customer</th><td><?= esc($project['customer_name']) ?></td></tr>
                        <tr><th>Email</th><td><?= esc($project['customer_email']) ?></td></tr>
                        <tr><th>Phone</th><td><?= esc($project['customer_phone']) ?></td></tr>
                        <tr><th>Mobile</th><td><?= esc($project['customer_mobile']) ?></td></tr>
                        <tr><th>Site Address</th><td><?= esc($project['site_address']) ?></td></tr>
                        <tr><th>Synced At</th><td><?= esc($project['synced_at']) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="mb-0">Linked Lead</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr><th>Lead ID</th><td><?= esc($project['lead_id_ref']) ?></td></tr>
                        <tr><th>Name</th><td><?= esc(trim(($project['first_name'] ?? '') . ' ' . ($project['last_name'] ?? ''))) ?></td></tr>
                        <tr><th>Email</th><td><?= esc($project['lead_email']) ?></td></tr>
                        <tr><th>Mobile</th><td><?= esc($project['lead_mobile']) ?></td></tr>
                        <tr><th>Address</th><td><?= esc($project['address']) ?></td></tr>
                        <tr><th>Suburb</th><td><?= esc($project['suburb']) ?></td></tr>
                        <tr><th>State</th><td><?= esc($project['state']) ?></td></tr>
                        <tr><th>Postcode</th><td><?= esc($project['postcode']) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Solar Designs</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($designs)): ?>
                        <div class="text-muted">No solar designs found.</div>
                    <?php else: ?>
                        <div class="accordion" id="designAccordion">
                            <?php foreach ($designs as $i => $design): ?>
                                <?php
                                $pricing = json_decode($design['pricing_json'] ?? '[]', true);
                                $lineItems = json_decode($design['line_items_json'] ?? '[]', true);
                                $summaryData = json_decode($design['summary_text'] ?? '{}', true) ?: [];
                                ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="heading<?= $i ?>">
                                        <button class="accordion-button <?= $i > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $i ?>">
                                            <?= esc($design['pylon_design_id']) ?>
                                            <?php if (!empty($design['is_primary'])): ?>
                                                <span class="badge bg-primary ms-2">Primary</span>
                                            <?php endif; ?>
                                        </button>
                                    </h2>
                                    <div id="collapse<?= $i ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#designAccordion">
                                        <div class="accordion-body">
                                            <div class="mb-3">
                                                <strong>Summary:</strong>
                                                <div>
                                                    <strong>System:</strong> <?= esc($summaryData['description'] ?? 'N/A') ?><br>
                                                    <strong>Solar:</strong> <?= esc($summaryData['dc_output_kw'] ?? 'N/A') ?> kW<br>
                                                    <strong>Battery:</strong> <?= esc($summaryData['storage_kwh'] ?? 'N/A') ?> kWh
                                                </div>

                                                <?php if (!empty($summaryData['web_proposal_url'])): ?>
                                                    <a href="<?= esc($summaryData['web_proposal_url']) ?>" target="_blank">View Proposal</a><br>
                                                <?php endif; ?>
                                                <?php if (!empty($summaryData['pdf_proposal_url'])): ?>
                                                    <a href="<?= esc($summaryData['pdf_proposal_url']) ?>" target="_blank">Download PDF</a><br>
                                                <?php endif; ?>
                                                <?php if (!empty($summaryData['pv_site_information_url'])): ?>
                                                    <a href="<?= esc($summaryData['pv_site_information_url']) ?>" target="_blank">Site Plan</a><br>
                                                <?php endif; ?>
                                                <?php if (!empty($summaryData['latest_snapshot_url'])): ?>
                                                    <a href="<?= esc($summaryData['latest_snapshot_url']) ?>" target="_blank">Layout</a>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mb-3">
                                                <strong>Description:</strong>
                                                <div class="text-muted"><?= nl2br(esc($design['description_text'])) ?></div>
                                            </div>

                                            <div class="mb-3">
                                                <strong>Pricing JSON:</strong>
                                                <pre class="bg-light p-3 rounded small mb-0"><?= esc(json_encode($pricing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                            </div>

                                            <div>
                                                <strong>Line Items JSON:</strong>
                                                <pre class="bg-light p-3 rounded small mb-0"><?= esc(json_encode($lineItems, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Normalized JSON</h6>
                </div>
                <div class="card-body">
                    <pre class="bg-light p-3 rounded small mb-0"><?= esc(json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
