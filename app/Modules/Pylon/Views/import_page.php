<?php echo $this->extend('template/index');?>
<?= $this->section('content') ?>

<style>
    .import-hero {
        background: linear-gradient(135deg, #8c57ff 0%, #6939c6 100%);
        border-radius: 12px;
        padding: 2rem 2.5rem;
        color: #fff;
        position: relative;
        overflow: hidden;
    }
    .import-hero::after {
        content: '';
        position: absolute;
        top: -40%;
        right: -10%;
        width: 300px;
        height: 300px;
        background: rgba(255,255,255,0.06);
        border-radius: 50%;
    }
    .import-hero::before {
        content: '';
        position: absolute;
        bottom: -60%;
        right: 15%;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.04);
        border-radius: 50%;
    }
    .import-hero h4 { font-weight: 700; margin-bottom: .35rem; }
    .import-hero p  { opacity: .85; margin-bottom: 0; font-size: .9rem; }

    .setting-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,.06);
        transition: box-shadow .2s;
    }
    .setting-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.1); }

    .input-group-modern { position: relative; }
    .input-group-modern label {
        font-weight: 600;
        font-size: .8rem;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #666;
        margin-bottom: .4rem;
    }
    .input-group-modern .form-control {
        border-radius: 8px;
        border: 1.5px solid #e4e4e7;
        padding: .6rem 1rem;
        font-size: .95rem;
        transition: border-color .2s, box-shadow .2s;
    }
    .input-group-modern .form-control:focus {
        border-color: #8c57ff;
        box-shadow: 0 0 0 3px rgba(140,87,255,.12);
    }
    .input-group-modern .form-hint {
        font-size: .75rem;
        color: #999;
        margin-top: .3rem;
    }

    .btn-import {
        background: linear-gradient(135deg, #8c57ff 0%, #7c3aed 100%);
        border: none;
        border-radius: 10px;
        padding: .75rem 2rem;
        font-weight: 600;
        font-size: .95rem;
        color: #fff;
        transition: transform .15s, box-shadow .15s;
        letter-spacing: .3px;
    }
    .btn-import:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(140,87,255,.35);
        color: #fff;
    }
    .btn-import:active { transform: translateY(0); }
    .btn-import:disabled {
        opacity: .65;
        transform: none;
        box-shadow: none;
    }

    /* Progress */
    .progress-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,.06);
        overflow: hidden;
    }
    .progress-pulse {
        width: 56px; height: 56px;
        border-radius: 50%;
        background: rgba(140,87,255,.1);
        display: flex; align-items: center; justify-content: center;
        animation: pulse-ring 1.8s ease-in-out infinite;
    }
    @keyframes pulse-ring {
        0%   { box-shadow: 0 0 0 0 rgba(140,87,255,.25); }
        70%  { box-shadow: 0 0 0 14px rgba(140,87,255,0); }
        100% { box-shadow: 0 0 0 0 rgba(140,87,255,0); }
    }
    .progress-bar-animated-custom {
        height: 6px;
        border-radius: 3px;
        background: #f0ecf9;
        overflow: hidden;
    }
    .progress-bar-animated-custom .bar {
        height: 100%;
        border-radius: 3px;
        background: linear-gradient(90deg, #8c57ff, #a78bfa);
        animation: indeterminate 1.6s ease-in-out infinite;
    }
    @keyframes indeterminate {
        0%   { width: 0; margin-left: 0; }
        50%  { width: 60%; margin-left: 20%; }
        100% { width: 0; margin-left: 100%; }
    }

    /* Stats */
    .stat-box {
        border-radius: 10px;
        padding: 1.25rem 1rem;
        text-align: center;
        transition: transform .15s;
    }
    .stat-box:hover { transform: translateY(-2px); }
    .stat-box .stat-value { font-size: 1.75rem; font-weight: 700; line-height: 1.2; }
    .stat-box .stat-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .5px; font-weight: 600; margin-top: .25rem; }

    .stat-pages    { background: rgba(140,87,255,.08); color: #8c57ff; }
    .stat-found    { background: rgba(22,177,255,.08); color: #16b1ff; }
    .stat-success  { background: rgba(86,202,0,.08);  color: #56ca00; }
    .stat-existing { background: rgba(255,180,0,.08); color: #ffb400; }
    .stat-failed   { background: rgba(255,76,81,.08); color: #ff4c51; }

    .stat-pages .stat-label    { color: #7c3aed; }
    .stat-found .stat-label    { color: #0e8fc7; }
    .stat-success .stat-label  { color: #449e00; }
    .stat-existing .stat-label { color: #c98e00; }
    .stat-failed .stat-label   { color: #d4373c; }

    /* Result cards animation */
    .result-fade-in {
        animation: fadeSlideUp .4s ease-out;
    }
    @keyframes fadeSlideUp {
        from { opacity: 0; transform: translateY(12px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .failed-table th {
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #888;
        border-bottom: 2px solid #f0f0f0;
    }
    .failed-table td { font-size: .875rem; vertical-align: middle; }
    .failed-table code {
        background: rgba(140,87,255,.08);
        color: #7c3aed;
        padding: .15rem .5rem;
        border-radius: 4px;
        font-size: .8rem;
    }

    .success-icon-wrap {
        width: 48px; height: 48px;
        border-radius: 50%;
        background: rgba(86,202,0,.1);
        display: inline-flex; align-items: center; justify-content: center;
    }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Hero Header -->
    <div class="import-hero mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 position-relative" style="z-index:1;">
            <div>
                <h4 class="mb-1"><i class="fas fa-cloud-download-alt me-2"></i>Import Pylon Projects</h4>
                <p>Bulk sync projects from Pylon into Leads &amp; Pylon tables</p>
            </div>
            <a href="<?= site_url('pylon') ?>" class="btn btn-sm px-3 py-2" style="background:rgba(255,255,255,.15); color:#fff; border-radius:8px; backdrop-filter:blur(4px); border:1px solid rgba(255,255,255,.2);">
                <i class="fas fa-arrow-left me-1"></i> Back to List
            </a>
        </div>
    </div>

    <!-- Import Settings Card -->
    <div class="card setting-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center mb-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px; height:40px; background:rgba(140,87,255,.1);">
                    <i class="fas fa-sliders-h text-primary"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Import Settings</h6>
                    <small class="text-muted">Configure how projects are fetched and imported</small>
                </div>
            </div>
            <hr class="my-3" style="border-color:#f0f0f0;">
            <form id="bulkImportForm">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="input-group-modern">
                            <label>Start Page</label>
                            <input type="number" name="start_page" class="form-control" value="1" min="1">
                            <div class="form-hint">Page number to begin from</div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="input-group-modern">
                            <label>Page Size</label>
                            <input type="number" name="page_size" class="form-control" value="25" min="1" max="100">
                            <div class="form-hint">Projects per page (max 100)</div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="input-group-modern">
                            <label>Max Pages</label>
                            <input type="number" name="max_pages" class="form-control" value="100" min="1">
                            <div class="form-hint">Maximum pages to process</div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button type="submit" class="btn btn-import w-100" id="btnImportAll">
                            <i class="fas fa-download me-2"></i>Start Import
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Progress -->
    <div id="importProgress" class="card progress-card mb-4 d-none">
        <div class="card-body py-5">
            <div class="text-center">
                <div class="progress-pulse mx-auto mb-3">
                    <i class="fas fa-sync fa-spin text-primary" style="font-size:1.25rem;"></i>
                </div>
                <h6 class="fw-bold mb-1">Importing projects...</h6>
                <p class="text-muted mb-4" style="font-size:.875rem;">This may take a few minutes. Please do not close this page.</p>
                <div class="progress-bar-animated-custom mx-auto" style="max-width:320px;">
                    <div class="bar"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results -->
    <div id="importResult"></div>

</div>

<script>
$(function () {
    var $form     = $('#bulkImportForm');
    var $btn      = $('#btnImportAll');
    var $progress = $('#importProgress');
    var $result   = $('#importResult');

    $form.on('submit', function (e) {
        e.preventDefault();

        $btn.prop('disabled', true);
        $progress.removeClass('d-none');
        $result.html('');

        appAjax({
            url: "<?= site_url('pylon/sync-all') ?>",
            data: $form.serialize(),
            showLoader: false,
            onSuccess: function (res) {
                $progress.addClass('d-none');

                var totalPages   = res.total_pages     || 0;
                var totalFound   = res.total_found     || 0;
                var successCnt   = res.success_count   || 0;
                var existingCnt  = res.existing_count  || 0;
                var failedCnt    = res.failed_count    || 0;
                var failed       = res.failed          || [];

                var html = '<div class="result-fade-in">';

                // Summary card
                html += '<div class="card setting-card mb-4">';
                html += '  <div class="card-body p-4">';
                html += '    <div class="d-flex align-items-center mb-3">';
                html += '      <div class="success-icon-wrap me-3"><i class="fas fa-check text-success" style="font-size:1.15rem;"></i></div>';
                html += '      <div><h6 class="mb-0 fw-bold">Import Complete</h6><small class="text-muted">All pages have been processed successfully</small></div>';
                html += '    </div>';
                html += '    <hr class="my-3" style="border-color:#f0f0f0;">';
                html += '    <div class="row g-3">';
                html += '      <div class="col-6 col-sm"><div class="stat-box stat-pages"><div class="stat-value">' + totalPages + '</div><div class="stat-label">Pages</div></div></div>';
                html += '      <div class="col-6 col-sm"><div class="stat-box stat-found"><div class="stat-value">' + totalFound + '</div><div class="stat-label">Found</div></div></div>';
                html += '      <div class="col-4 col-sm"><div class="stat-box stat-success"><div class="stat-value">' + (successCnt - existingCnt) + '</div><div class="stat-label">New Leads</div></div></div>';
                html += '      <div class="col-4 col-sm"><div class="stat-box stat-existing"><div class="stat-value">' + existingCnt + '</div><div class="stat-label">Existing</div></div></div>';
                html += '      <div class="col-4 col-sm"><div class="stat-box stat-failed"><div class="stat-value">' + failedCnt + '</div><div class="stat-label">Failed</div></div></div>';
                html += '    </div>';
                html += '  </div>';
                html += '</div>';

                // Failed records
                if (failed.length) {
                    html += '<div class="card setting-card">';
                    html += '  <div class="card-body p-4">';
                    html += '    <div class="d-flex align-items-center mb-3">';
                    html += '      <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px; height:40px; background:rgba(255,76,81,.1);">';
                    html += '        <i class="fas fa-exclamation-triangle" style="color:#ff4c51;"></i>';
                    html += '      </div>';
                    html += '      <div><h6 class="mb-0 fw-bold">Failed Records</h6><small class="text-muted">' + failed.length + ' project(s) could not be imported</small></div>';
                    html += '    </div>';
                    html += '    <div class="table-responsive">';
                    html += '      <table class="table table-sm failed-table mb-0">';
                    html += '        <thead><tr><th style="width:50px;">#</th><th>Project ID</th><th>Error</th></tr></thead>';
                    html += '        <tbody>';
                    for (var i = 0; i < failed.length; i++) {
                        html += '<tr>';
                        html += '  <td class="text-muted">' + (i + 1) + '</td>';
                        html += '  <td><code>' + (failed[i].project_id || '—') + '</code></td>';
                        html += '  <td>' + (failed[i].message || '—') + '</td>';
                        html += '</tr>';
                    }
                    html += '        </tbody>';
                    html += '      </table>';
                    html += '    </div>';
                    html += '  </div>';
                    html += '</div>';
                }

                html += '</div>';
                $result.html(html);
            },
            onError: function () {
                $progress.addClass('d-none');
                $result.html(
                    '<div class="result-fade-in">' +
                    '<div class="card setting-card border-0">' +
                    '  <div class="card-body p-4 text-center">' +
                    '    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:56px; height:56px; background:rgba(255,76,81,.1);">' +
                    '      <i class="fas fa-times" style="color:#ff4c51; font-size:1.25rem;"></i>' +
                    '    </div>' +
                    '    <h6 class="fw-bold mb-1">Import Failed</h6>' +
                    '    <p class="text-muted mb-0">Something went wrong during the bulk import. Please try again.</p>' +
                    '  </div>' +
                    '</div></div>'
                );
            },
            onComplete: function () {
                $btn.prop('disabled', false);
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
