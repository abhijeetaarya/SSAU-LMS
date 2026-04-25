<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
    $slipLabel    = '#PS-' . ($customer['id'] ?? $leadId) . '/' . ($slipNumber ?? 1);
    $formData     = $slipData['form_data'] ?? [];
    if (is_string($formData)) { $formData = json_decode($formData, true) ?? []; }

    $hasPackedSign   = !empty($slipData['packed_by_sign']);
    $hasReceivedSign = !empty($slipData['received_by_sign']);
?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5><i class="fa fa-file-alt me-1"></i> <?= esc($title) ?></h5>
            <small class="text-muted">Slip: <strong><?= esc($slipLabel) ?></strong></small>
        </div>
        <div>
            <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left me-1"></i> Back to Allocated
            </a>
        </div>
    </div>

    <!-- Customer Info Card -->
    <div class="inv-customer-card">
        <div class="row g-2">
            <div class="col-6 col-md-2">
                <div class="inv-lbl">Job No</div>
                <div class="cust-ref"><?= esc($customer['ref_no'] ?? '-') ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="inv-lbl">Customer Name</div>
                <div class="cust-name"><?= esc($customerName ?: '-') ?></div>
            </div>
            <div class="col-6 col-md-2">
                <div class="inv-lbl">Contact</div>
                <div class="cust-detail"><?= esc($customer['phone_no'] ?? '-') ?></div>
            </div>
            <div class="col-6 col-md-2">
                <div class="inv-lbl">Install Date</div>
                <div class="cust-detail"><?= esc($customer['scheduled_install_date'] ?? '-') ?></div>
            </div>
            <div class="col-12 col-md-3">
                <div class="inv-lbl">Installer</div>
                <div class="cust-detail"><?= esc($installer['installer_name'] ?? '-') ?></div>
            </div>
            <div class="col-12">
                <div class="inv-lbl">Address</div>
                <div class="cust-detail"><?= esc($customer['address'] ?? '-') ?></div>
            </div>
        </div>
    </div>

    <!-- Pickup From -->
    <div class="inv-form-card">
        <div class="inv-form-card-head">
            <i class="fa fa-map-marker-alt"></i> Pickup Location
        </div>
        <div class="inv-form-card-body">
            <textarea id="pickupFrom" class="form-control form-control-sm inv-input" rows="2"
                      placeholder="Enter pickup location"><?= esc($formData['pickup_from'] ?? '') ?></textarea>
        </div>
    </div>

    <!-- Two Column Layout -->
    <div class="row">
        <!-- LEFT: Product Tables -->
        <div class="col-lg-7 mb-3">

            <!-- New Products -->
            <?php if (!empty($newProducts)): ?>
            <div class="inv-form-card">
                <div class="inv-form-card-head" style="background:#3b82f6;">
                    <i class="fa fa-cube"></i> New Products (To Be Released)
                </div>
                <div class="inv-form-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 inv-table inv-table-responsive">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($newProducts as $p): ?>
                                <tr>
                                    <td data-label="Product"><?= esc($p['product_name'] ?? '-') ?></td>
                                    <td data-label="Brand"><?= esc($p['brand_name'] ?? '-') ?></td>
                                    <td data-label="Size"><?= esc($p['size_name'] ?? '-') ?></td>
                                    <td data-label="Model"><?= esc($p['model_name'] ?? '-') ?></td>
                                    <td data-label="Qty" class="text-end fw-semibold"><?= esc($p['assigned'] ?? 0) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="inv-form-card">
                <div class="inv-form-card-body text-muted text-center py-4">
                    <i class="fa fa-info-circle me-1"></i> No new products to release.
                </div>
            </div>
            <?php endif; ?>

            <!-- Previously Released Products -->
            <?php if (!empty($releasedProducts)): ?>
            <div class="inv-form-card">
                <div class="inv-form-card-head" style="background:#16a34a;">
                    <i class="fa fa-check-circle"></i> Previously Released
                </div>
                <div class="inv-form-card-body">
                    <?php
                        $groups = [];
                        foreach ($releasedProducts as $gp) {
                            $key = ($gp['released_on'] ?? 'Unknown') . '|' . ($gp['packed_by'] ?? 'Unknown');
                            $groups[$key][] = $gp;
                        }
                    ?>
                    <?php foreach ($groups as $groupKey => $items): ?>
                    <?php
                        $parts    = explode('|', $groupKey);
                        $relDate  = $parts[0] ?? 'Unknown';
                        $packedBy = $parts[1] ?? 'Unknown';
                    ?>
                    <div class="inv-filter-card mb-2">
                        <small class="fw-semibold text-success">
                            <i class="fa fa-calendar me-1"></i> Released: <?= esc($relDate) ?>
                            &nbsp;|&nbsp; Packed By: <?= esc($packedBy) ?>
                        </small>
                    </div>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm mb-0 inv-table inv-table-responsive">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $gp): ?>
                                <tr>
                                    <td data-label="Product"><?= esc($gp['product_name'] ?? '-') ?></td>
                                    <td data-label="Brand"><?= esc($gp['brand_name'] ?? '-') ?></td>
                                    <td data-label="Size"><?= esc($gp['size_name'] ?? '-') ?></td>
                                    <td data-label="Model"><?= esc($gp['model_name'] ?? '-') ?></td>
                                    <td data-label="Qty" class="text-end"><?= esc($gp['assigned'] ?? 0) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Signatures + Files + Remarks -->
        <div class="col-lg-5 mb-3">

            <!-- Packed By Signature -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-pen-fancy"></i> Packed By
                </div>
                <div class="inv-form-card-body">
                    <div class="mb-2">
                        <label class="inv-lbl">Name</label>
                        <input type="text" id="packedByName" class="form-control form-control-sm inv-input"
                               value="<?= esc($slipData['packed_by'] ?? '') ?>" placeholder="Packed by name" />
                    </div>
                    <div class="inv-sign-block">
                        <div class="inv-sign-preview" id="packedBySignPreview" data-type="packed_by" title="Click to sign">
                            <?php if ($hasPackedSign): ?>
                            <img src="<?= esc($slipData['packed_by_sign']) ?>" alt="Signature" />
                            <?php else: ?>
                            <span class="text-muted small"><i class="fa fa-pen me-1"></i> Click to sign</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($slipData['packed_by_sign_date'])): ?>
                        <div class="text-muted small mt-1">Signed: <?= esc($slipData['packed_by_sign_date']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Received By Signature -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-pen-fancy"></i> Received By
                </div>
                <div class="inv-form-card-body">
                    <div class="mb-2">
                        <label class="inv-lbl">Name</label>
                        <input type="text" id="receivedByName" class="form-control form-control-sm inv-input"
                               value="<?= esc($slipData['received_by'] ?? '') ?>" placeholder="Received by name" />
                    </div>
                    <div class="inv-sign-block">
                        <div class="inv-sign-preview" id="receivedBySignPreview" data-type="received_by" title="Click to sign">
                            <?php if ($hasReceivedSign): ?>
                            <img src="<?= esc($slipData['received_by_sign']) ?>" alt="Signature" />
                            <?php else: ?>
                            <span class="text-muted small"><i class="fa fa-pen me-1"></i> Click to sign</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($slipData['received_by_sign_date'])): ?>
                        <div class="text-muted small mt-1">Signed: <?= esc($slipData['received_by_sign_date']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- File Upload -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-paperclip"></i> Attachments
                </div>
                <div class="inv-form-card-body">
                    <?php if (!empty($files)): ?>
                    <div class="mb-3" id="existingFilesList">
                        <label class="inv-lbl">Uploaded Files</label>
                        <?php foreach ($files as $file): ?>
                        <div class="d-flex align-items-center gap-2 p-2 rounded mb-1" style="background:#f3f4f6;" data-file-id="<?= esc($file['id']) ?>">
                            <i class="fa fa-file text-muted"></i>
                            <a href="<?= esc($file['fileurl'] ?? '#') ?>" target="_blank" class="text-decoration-none small flex-grow-1">
                                <?= esc($file['filename']) ?>
                            </a>
                            <span class="btn-remove-file text-danger" role="button" data-id="<?= esc($file['id']) ?>" title="Remove">
                                <i class="fa fa-times-circle"></i>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="inv-file-drop" id="fileDropZone">
                        <i class="fa fa-cloud-upload-alt"></i>
                        <div class="drop-text">Drag & drop or click to browse</div>
                        <div class="drop-hint">JPG, PNG, PDF (max 10MB each)</div>
                        <input type="file" name="files[]" id="fileInput" multiple class="d-none"
                               accept=".pdf,.jpg,.jpeg,.png" />
                    </div>
                    <div id="filePreviewList" class="mt-2"></div>
                </div>
            </div>

            <!-- Remarks -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-comment-alt"></i> Remarks
                </div>
                <div class="inv-form-card-body">
                    <textarea id="psRemarks" class="form-control form-control-sm inv-input" rows="3"
                              placeholder="Optional remarks"><?= esc($formData['remarks'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Generate Button -->
    <div class="text-end mb-3">
        <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-outline-secondary me-2">Cancel</a>
        <?php if (!empty($canGenerate)): ?>
        <button type="button" id="btnGenerate" class="btn btn-success"
                <?= (!$hasPackedSign || !$hasReceivedSign) ? 'disabled' : '' ?>>
            <i class="fa fa-file-pdf me-1"></i> Generate Packing Slip
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Signature Modal -->
<div class="modal fade" id="signatureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="signatureModalTitle">Signature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="signatureModalBody">
                <!-- Loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<script>
var leadId            = <?= (int) $leadId ?>;
var canSign           = <?= json_encode(!empty($canSign)) ?>;
var canGenerate       = <?= json_encode(!empty($canGenerate)) ?>;
var saveDataUrl       = "<?= site_url('inventory/packingslip/save-data') ?>";
var saveSignatureUrl  = "<?= site_url('inventory/packingslip/save-signature') ?>";
var uploadFilesUrl    = "<?= site_url('inventory/packingslip/upload-files') ?>";
var deleteFileUrl     = "<?= site_url('inventory/packingslip/file') ?>";
var generateUrl       = "<?= site_url('inventory/packingslip/generate/' . $leadId) ?>";
var signatureModalUrl = "<?= site_url('inventory/packingslip/signature-modal') ?>";
var allocatedUrl      = "<?= site_url('inventory/allocated') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/packingslip.js'); ?>"></script>

<?php echo $this->endSection();?>
