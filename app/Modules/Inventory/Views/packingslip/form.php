<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $lid          = $leadId ?? 0;
    $customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
    $slipLabel    = '#PS-' . ($customer['id'] ?? $lid) . '/' . ($slipNumber ?? 1);
    $formData     = $slipData['form_data'] ?? [];
    if (is_string($formData)) { $formData = json_decode($formData, true) ?? []; }

    $hasPackedSign   = !empty($slipData['packed_by_sign']);
    $hasReceivedSign = !empty($slipData['received_by_sign']);
?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-file-alt me-2 text-primary"></i>Packing Slip</h5>
            <small class="text-muted">Slip: <span class="inv-badge inv-badge-info"><?php echo esc($slipLabel); ?></span></small>
        </div>
        <div>
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Allocated
            </a>
        </div>
    </div>

    <!-- Customer & Job Info -->
    <div class="inv-customer-card">
        <div class="row g-3">
            <!-- Left Column -->
            <div class="col-md-6">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <div class="inv-lbl">Job No</div>
                        <div><span class="badge bg-label-primary fw-semibold"><?php echo esc($customer['ref_no'] ?? '-'); ?></span></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="inv-lbl">Customer Name</div>
                        <div class="fw-semibold"><?php echo esc($customerName ?: '-'); ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="inv-lbl">Contact</div>
                        <div><?php echo esc($customer['phone_no'] ?? '-'); ?></div>
                    </div>
                    <div class="col-sm-12">
                        <div class="inv-lbl">Address</div>
                        <div><?php echo esc($customer['address'] ?? '-'); ?></div>
                    </div>
                </div>
            </div>
            <!-- Right Column -->
            <div class="col-md-6">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <div class="inv-lbl">Sale Date</div>
                        <div><?php echo esc($customer['sale_date'] ?? '-'); ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="inv-lbl">Install Date</div>
                        <div><?php echo esc($customer['scheduled_install_date'] ?? '-'); ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="inv-lbl">Installer Name</div>
                        <div><?php echo esc($installer['installer_name'] ?? '-'); ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="inv-lbl">Roof Type</div>
                        <div><?php echo esc($customer['roof_type'] ?? '-'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Previously Released Products -->
    <?php if (!empty($genProducts)): ?>
    <div class="inv-form-card">
        <div class="inv-form-card-head" style="background:#16a34a;">
            <i class="fas fa-check-circle"></i> Previously Released Products
        </div>
        <div class="inv-form-card-body">
            <?php
                $groups = [];
                foreach ($genProducts as $gp) {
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
            <div class="inv-filter-card mb-2" style="background:cornsilk;">
                <small class="fw-semibold text-success">
                    <i class="fas fa-calendar me-1"></i> Released: <?php echo esc($relDate); ?>
                    &nbsp;|&nbsp; Packed By: <?php echo esc($packedBy); ?>
                </small>
            </div>
            <div class="table-responsive mb-3">
                <table class="table table-sm mb-0 inv-table" style="background:cornsilk;">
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
                            <td><?php echo esc($gp['product_name'] ?? '-'); ?></td>
                            <td><?php echo esc($gp['brand'] ?? '-'); ?></td>
                            <td><?php echo esc($gp['size'] ?? '-'); ?></td>
                            <td><?php echo esc($gp['model'] ?? '-'); ?></td>
                            <td class="text-end fw-semibold"><?php echo esc($gp['assigned'] ?? 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- New Products to Release -->
    <?php if (!empty($newProducts)): ?>
    <div class="inv-form-card">
        <div class="inv-form-card-head" style="background:#3b82f6;">
            <i class="fas fa-cube"></i> New Products to Release
        </div>
        <div class="inv-form-card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0 inv-table">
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
                            <td><?php echo esc($p['product_name'] ?? '-'); ?></td>
                            <td><?php echo esc($p['brand'] ?? '-'); ?></td>
                            <td><?php echo esc($p['size'] ?? '-'); ?></td>
                            <td><?php echo esc($p['model'] ?? '-'); ?></td>
                            <td class="text-end fw-semibold"><?php echo esc($p['assigned'] ?? 0); ?></td>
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
            <i class="fas fa-info-circle me-1"></i> No new products to release.
        </div>
    </div>
    <?php endif; ?>

    <!-- Signatures Row -->
    <div class="row">
        <!-- Packed By -->
        <div class="col-md-6 mb-3">
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fas fa-pen-fancy"></i> Packed By
                </div>
                <div class="inv-form-card-body">
                    <div class="mb-2">
                        <label class="inv-lbl">Name</label>
                        <input type="text" id="packedByName" class="form-control form-control-sm inv-input"
                               value="<?php echo esc($slipData['packed_by'] ?? ''); ?>" placeholder="Packed by name" />
                    </div>
                    <div class="inv-sign-block">
                        <div class="inv-sign-preview" id="packedBySignPreview" data-type="packed_by" role="button" title="Click to sign">
                            <?php if ($hasPackedSign): ?>
                            <img src="<?php echo base_url('writable/' . esc($slipData['packed_by_sign'])); ?>" alt="Packed By Signature" />
                            <?php else: ?>
                            <span class="text-muted small"><i class="fas fa-pen me-1"></i> Click to sign</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($slipData['packed_by_sign_date'])): ?>
                        <div class="text-muted small mt-1">Signed: <?php echo esc($slipData['packed_by_sign_date']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Received By -->
        <div class="col-md-6 mb-3">
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fas fa-pen-fancy"></i> Received By
                </div>
                <div class="inv-form-card-body">
                    <div class="mb-2">
                        <label class="inv-lbl">Name</label>
                        <input type="text" id="receivedByName" class="form-control form-control-sm inv-input"
                               value="<?php echo esc($slipData['received_by'] ?? ''); ?>" placeholder="Received by name" />
                    </div>
                    <div class="inv-sign-block">
                        <div class="inv-sign-preview" id="receivedBySignPreview" data-type="received_by" role="button" title="Click to sign">
                            <?php if ($hasReceivedSign): ?>
                            <img src="<?php echo base_url('writable/' . esc($slipData['received_by_sign'])); ?>" alt="Received By Signature" />
                            <?php else: ?>
                            <span class="text-muted small"><i class="fas fa-pen me-1"></i> Click to sign</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($slipData['received_by_sign_date'])): ?>
                        <div class="text-muted small mt-1">Signed: <?php echo esc($slipData['received_by_sign_date']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Supporting Files -->
    <div class="inv-form-card">
        <div class="inv-form-card-head">
            <i class="fas fa-paperclip"></i> Supporting Files
        </div>
        <div class="inv-form-card-body">
            <?php if (!empty($files)): ?>
            <div class="mb-3" id="existingFilesList">
                <label class="inv-lbl">Uploaded Files</label>
                <?php foreach ($files as $file): ?>
                <div class="d-flex align-items-center gap-2 p-2 rounded mb-1" style="background:#f3f4f6;" data-file-id="<?php echo esc($file['id']); ?>">
                    <i class="fas fa-file text-muted"></i>
                    <a href="<?php echo base_url('writable/' . esc($file['fileurl'] ?? '')); ?>" target="_blank" class="text-decoration-none small flex-grow-1">
                        <?php echo esc($file['filename']); ?>
                    </a>
                    <button type="button" class="btn btn-xs btn-outline-danger btn-remove-file" data-id="<?php echo esc($file['id']); ?>" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="inv-file-drop" id="fileDropZone">
                <i class="fas fa-cloud-upload-alt"></i>
                <div class="drop-text">Drag & drop or click to browse</div>
                <div class="drop-hint">JPG, PNG, PDF (max 10MB each)</div>
                <input type="file" name="files[]" id="fileInput" multiple class="d-none"
                       accept=".pdf,.jpg,.jpeg,.png" />
            </div>
            <div id="filePreviewList" class="mt-2"></div>
        </div>
    </div>

    <!-- Generate Button -->
    <div class="text-center mb-4">
        <button type="button" id="btnGenerate" class="btn btn-lg btn-primary"
                <?php echo (!$hasPackedSign || !$hasReceivedSign) ? 'disabled' : ''; ?>>
            <i class="fas fa-file-pdf me-1"></i> Generate Packing Slip
        </button>
        <?php if (!$hasPackedSign || !$hasReceivedSign): ?>
        <div class="text-muted small mt-2"><i class="fas fa-info-circle me-1"></i> Both signatures are required before generating.</div>
        <?php endif; ?>
    </div>

</div>

<!-- Signature Modal -->
<div class="modal fade" id="signatureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="signatureModalTitle">Capture Signature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="signatureModalBody">
                <!-- Loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js"); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var leadId            = <?php echo (int) $lid; ?>;
    var saveDataUrl       = "<?php echo site_url('inventory/packingslip/save-data'); ?>";
    var uploadFilesUrl    = "<?php echo site_url('inventory/packingslip/upload-files'); ?>";
    var deleteFileUrl     = "<?php echo site_url('inventory/packingslip/file'); ?>";
    var generateUrl       = "<?php echo site_url('inventory/packingslip/generate/' . (int) $lid); ?>";
    var signatureModalUrl = "<?php echo site_url('inventory/packingslip/signature-modal'); ?>";
    var allocatedUrl      = "<?php echo site_url('inventory/allocated'); ?>";

    /* ── Auto-save form data on change ─────────────── */
    function saveFormData() {
        INV.post(saveDataUrl, {
            lead_id:     leadId,
            packed_by:   $('#packedByName').val(),
            received_by: $('#receivedByName').val()
        });
    }

    $(document).on('change blur', '#packedByName, #receivedByName', saveFormData);

    /* ── Signature Modal ───────────────────────────── */
    $(document).on('click', '.inv-sign-preview', function () {
        var signType = $(this).data('type');

        $('#signatureModalTitle').text(signType === 'packed_by' ? 'Packed By Signature' : 'Received By Signature');

        var postData = INV.csrfData();
        postData.lead_id   = leadId;
        postData.sign_from = signType;

        $.ajax({
            url: signatureModalUrl,
            type: 'POST',
            data: postData,
            dataType: 'html',
            success: function (html) {
                $('#signatureModalBody').html(html);
                var modal = new bootstrap.Modal(document.getElementById('signatureModal'));
                modal.show();
            },
            error: function () {
                INV.toast('Failed to load signature pad.', 'error');
            }
        });
    });

    /* ── File Upload ───────────────────────────────── */
    var $dropZone  = $('#fileDropZone');
    var $fileInput = $('#fileInput');

    $dropZone.on('click', function () { $fileInput.trigger('click'); });
    $dropZone.on('dragover', function (e) { e.preventDefault(); $(this).addClass('dragover'); });
    $dropZone.on('dragleave drop', function (e) { e.preventDefault(); $(this).removeClass('dragover'); });
    $dropZone.on('drop', function (e) { handleFiles(e.originalEvent.dataTransfer.files); });
    $fileInput.on('change', function () { handleFiles(this.files); });

    function handleFiles(files) {
        if (!files || !files.length) return;
        var fd = new FormData();
        fd.append('lead_id', leadId);
        for (var i = 0; i < files.length; i++) {
            fd.append('files[]', files[i]);
        }

        INV.postForm(uploadFilesUrl, fd, {
            success: function (res) {
                if (res.error === 'No') {
                    INV.toast(res.msg || 'Files uploaded.', 'success');
                    location.reload();
                } else {
                    INV.toast(res.msg || 'Upload failed.', 'error');
                }
            }
        });
    }

    /* ── File Delete ───────────────────────────────── */
    $(document).on('click', '.btn-remove-file', function () {
        var fileId = $(this).data('id');
        var $row   = $(this).closest('[data-file-id]');

        INV.confirm('Remove this file?', function () {
            INV.post(deleteFileUrl + '/' + fileId + '/delete', {}, {
                success: function (res) {
                    if (res.error === 'No') {
                        $row.fadeOut(300, function () { $(this).remove(); });
                    } else {
                        INV.toast(res.msg || 'Failed to delete.', 'error');
                    }
                }
            });
        }, 'Delete File');
    });

    /* ── Generate Packing Slip ─────────────────────── */
    $('#btnGenerate').on('click', function () {
        var $btn = $(this);

        INV.confirm('Generate the packing slip? This will finalize the release.', function () {
            INV.btnLoading($btn, true);

            INV.post(generateUrl, {}, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Packing slip generated!', 'success');
                        setTimeout(function () {
                            window.location.href = res.redirect || allocatedUrl;
                        }, 1000);
                    } else {
                        INV.toast(res.msg || 'Generation failed.', 'error');
                        INV.btnLoading($btn, false);
                    }
                },
                error: function () {
                    INV.btnLoading($btn, false);
                }
            });
        }, 'Generate Packing Slip');
    });

})();
</script>

<?php echo $this->endSection();?>
