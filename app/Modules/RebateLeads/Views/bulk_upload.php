<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<?php
$results = $results ?? null;
$changedCount = $results !== null ? count(array_filter($results, static fn($r) => !empty($r['changed']))) : 0;
$unchangedCount = $results !== null ? count($results) - $changedCount : 0;
?>
<link rel="stylesheet" href="<?= base_url('public/assets/css/leads_list.css'); ?>">

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="rbu-page">
        <div class="leads-page-header rbu-header-shell">
            <div class="rbu-header-copy">
                <a href="<?= site_url('rebate-leads') ?>" class="rbu-back-link" title="Back to Rebate Leads">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="leads-page-title">
                        <span class="leads-page-title-icon">
                            <i class="fa-solid fa-file-arrow-up"></i>
                        </span>
                        Bulk Status Update
                    </h1>
                    <p class="rbu-header-note">Upload a SolarVIC portal export to update rebate statuses in one responsive workspace.</p>
                </div>
            </div>
            <div class="rbu-header-actions">
                <span class="rbu-head-chip">
                    <i class="fa-solid fa-file-spreadsheet"></i>Accepts `.xls`, `.xlsx`, `.csv`
                </span>
                <?php if ($results !== null): ?>
                    <span class="rbu-head-chip rbu-head-chip--soft">
                        <i class="fa-solid fa-list-check"></i><?= count($results) ?> processed
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (session('message')): ?>
            <div class="rbu-alert rbu-alert--success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= esc(session('message')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (session('error')): ?>
            <div class="rbu-alert rbu-alert--error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= esc(session('error')) ?></span>
            </div>
        <?php endif; ?>

        <div class="row g-4 align-items-start">
            <div class="col-xl-<?= $results !== null ? '4' : '5 offset-xl-3' ?> col-lg-<?= $results !== null ? '5' : '6 offset-lg-3' ?>">
                <div class="card leads-table-card rbu-upload-card">
                    <div class="card-body">
                        <div class="rbu-card-head">
                            <div>
                                <h3 class="rbu-card-title">Upload File</h3>
                                <p class="rbu-card-note">Drop the portal export here and process the status updates in one go.</p>
                            </div>
                        </div>

                        <form action="<?= site_url('rebate-leads/bulk-upload') ?>" method="post" enctype="multipart/form-data" id="uploadForm">
                            <?= csrf_field() ?>

                            <div class="rbu-dropzone" id="dropZone">
                                <input type="file" name="upload_file" id="fileInput" accept=".xls,.xlsx,.csv" required>
                                <div class="rbu-dropzone-icon">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <div class="rbu-dropzone-title">Drop your file here</div>
                                <p class="rbu-dropzone-hint">or click to browse. Spreadsheet and CSV exports are supported.</p>
                            </div>

                            <div class="rbu-file-preview d-none" id="filePreview">
                                <div class="rbu-file-icon">
                                    <i class="fa-solid fa-file-spreadsheet"></i>
                                </div>
                                <div class="rbu-file-copy">
                                    <div class="rbu-file-name" id="fileName"></div>
                                    <div class="rbu-file-size" id="fileSize"></div>
                                </div>
                                <button type="button" class="rbu-file-remove" id="fileRemove" title="Remove file">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                            <div class="rbu-format-guide">
                                <h6><i class="fa-solid fa-circle-info me-1"></i>Expected Format</h6>
                                <div class="table-responsive">
                                    <table class="rbu-format-table">
                                        <thead>
                                            <tr>
                                                <th>Column A</th>
                                                <th>Column B</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><strong>Installation No</strong> <span class="text-muted">(header)</span></td>
                                                <td><strong>Status</strong> <span class="text-muted">(header)</span></td>
                                            </tr>
                                            <tr>
                                                <td><code>INS-001234</code></td>
                                                <td><code>STC assigned</code></td>
                                            </tr>
                                            <tr>
                                                <td><code>INS-005678</code></td>
                                                <td><code>Inspection completed</code></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="rbu-submit">
                                <button type="submit" class="btn btn-primary rbu-submit-btn" id="btnUpload" disabled>
                                    <i class="fa-solid fa-bolt me-1"></i>Upload &amp; Process
                                </button>
                                <span class="text-muted small d-none" id="processingHint">
                                    <span class="spinner-border spinner-border-sm me-1"></span>Processing...
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php if ($results !== null): ?>
                <div class="col-xl-8 col-lg-7">
                    <div class="card leads-table-card rbu-results-card">
                        <div class="card-body p-0">
                            <div class="rbu-results-top">
                                <div class="rbu-results-header">
                                    <div>
                                        <h3 class="rbu-card-title mb-0">
                                            <i class="fa-solid fa-list-check me-2 text-primary"></i>Upload Results
                                        </h3>
                                        <p class="rbu-card-note mb-0">Review the matched leads and confirm what actually changed.</p>
                                    </div>
                                    <div class="rbu-result-stats">
                                        <span class="rbu-result-stat rbu-result-stat--total">
                                            <i class="fa-solid fa-circle"></i><?= count($results) ?> processed
                                        </span>
                                        <span class="rbu-result-stat rbu-result-stat--changed">
                                            <i class="fa-solid fa-circle"></i><?= $changedCount ?> changed
                                        </span>
                                        <?php if ($unchangedCount > 0): ?>
                                            <span class="rbu-result-stat rbu-result-stat--unchanged">
                                                <i class="fa-solid fa-circle"></i><?= $unchangedCount ?> unchanged
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (empty($results)): ?>
                                <div class="rbu-empty">
                                    <div class="rbu-empty-icon">
                                        <i class="fa-solid fa-inbox"></i>
                                    </div>
                                    <p class="text-muted small mb-0">No matching records were found in the uploaded file.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0 rbu-results-table">
                                        <thead>
                                            <tr>
                                                <th class="ps-3">Lead ID</th>
                                                <th>Customer</th>
                                                <th>SolarVIC ID</th>
                                                <th>Status Transition</th>
                                                <th class="text-center">Result</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($results as $r): ?>
                                                <tr>
                                                    <td class="ps-3">
                                                        <a href="<?= site_url('salesform/' . (int) $r['lead_id']) ?>" target="_blank" class="rbu-lead-link">
                                                            #<?= (int) $r['lead_id'] ?>
                                                        </a>
                                                    </td>
                                                    <td><?= esc($r['customer_name']) ?></td>
                                                    <td><code class="rbu-inline-code"><?= esc($r['solar_vic_id']) ?></code></td>
                                                    <td>
                                                        <?php if ($r['changed']): ?>
                                                            <span class="status-old"><?= esc($r['old_status']) ?></span>
                                                            <i class="fa-solid fa-arrow-right status-arrow"></i>
                                                            <span class="status-new"><?= esc($r['new_status']) ?></span>
                                                        <?php else: ?>
                                                            <span class="status-new"><?= esc($r['new_status']) ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if ($r['changed']): ?>
                                                            <span class="rbu-changed-dot" title="Status changed"></span>
                                                        <?php else: ?>
                                                            <span class="text-muted small">No change</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(function(){
    var $dropZone = $('#dropZone');
    var $fileInput = $('#fileInput');
    var $filePreview = $('#filePreview');
    var $btnUpload = $('#btnUpload');
    var $form = $('#uploadForm');

    $dropZone.on('dragover dragenter', function(e){
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('dragover');
    }).on('dragleave drop', function(e){
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
    });

    $fileInput.on('change', function(){
        var file = this.files[0];
        if (file) {
            showFilePreview(file);
        } else {
            hideFilePreview();
        }
    });

    function showFilePreview(file) {
        var sizeKB = (file.size / 1024).toFixed(1);
        var sizeStr = sizeKB > 1024 ? (sizeKB / 1024).toFixed(1) + ' MB' : sizeKB + ' KB';

        $('#fileName').text(file.name);
        $('#fileSize').text(sizeStr);
        $filePreview.removeClass('d-none');
        $dropZone.hide();
        $btnUpload.prop('disabled', false);
    }

    function hideFilePreview() {
        $filePreview.addClass('d-none');
        $dropZone.show();
        $btnUpload.prop('disabled', true);
        $fileInput.val('');
    }

    $('#fileRemove').on('click', function(){
        hideFilePreview();
    });

    $form.on('submit', function(){
        $btnUpload.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Processing...');
        $('#processingHint').removeClass('d-none');
    });
});
</script>
<?php echo $this->endSection(); ?>
