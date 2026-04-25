<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-file-upload text-danger me-2"></i>Import HP Leads</h5>
        <a href="<?= base_url('hp/leads') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
    </div>

    <!-- Step 1: Upload -->
    <div class="card shadow-sm mb-3" id="step1">
        <div class="card-body">
            <h6 class="fw-bold mb-2">Step 1: Upload File</h6>
            <p class="text-muted small">Upload an Excel (.xlsx) or CSV file. First row must be column headers.</p>
            <form id="uploadForm" enctype="multipart/form-data">
                <div class="d-flex gap-2">
                    <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required style="max-width:400px">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-upload me-1"></i> Upload & Preview</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Step 2: Mapping (hidden until upload) -->
    <div class="card shadow-sm mb-3" id="step2" style="display:none">
        <div class="card-body">
            <h6 class="fw-bold mb-2">Step 2: Map Columns</h6>
            <p class="text-muted small">Map each file column to a database field. Leave as "Skip" for columns you don't want to import.</p>
            <div id="mappingTable"></div>

            <h6 class="fw-bold mt-3 mb-2">Preview (first 10 rows)</h6>
            <div class="table-responsive" id="previewTable"></div>

            <div class="mt-3 d-flex justify-content-between">
                <span class="text-muted small" id="totalRows"></span>
                <button class="btn btn-sm btn-success" id="btnCommit"><i class="fas fa-check me-1"></i> Import Leads</button>
            </div>
        </div>
    </div>

    <!-- Step 3: Result -->
    <div class="card shadow-sm" id="step3" style="display:none">
        <div class="card-body text-center py-4">
            <i class="fas fa-check-circle text-success" style="font-size:2.5rem"></i>
            <h5 class="fw-bold mt-2" id="resultMsg"></h5>
            <a href="<?= base_url('hp/leads') ?>" class="btn btn-sm btn-primary mt-2">View Leads</a>
        </div>
    </div>
</div>

<script>
$(function(){
    let uploadedHeaders = [];
    let uploadedDbFields = [];

    $('#uploadForm').on('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);

        $.ajax({
            url: '<?= site_url("hp/leads/import/upload") ?>',
            type: 'POST', data: fd, processData: false, contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.error !== 'No') { toastr.error(res.message); return; }

                uploadedHeaders = res.headers;
                uploadedDbFields = res.dbFields;

                // Build mapping table
                let mHtml = '<table class="table table-sm table-bordered" style="font-size:.8rem"><thead><tr><th>Col #</th><th>File Header</th><th>Map To</th></tr></thead><tbody>';
                res.headers.forEach((h, i) => {
                    let opts = '<option value="skip">-- Skip --</option>';
                    res.dbFields.forEach(f => {
                        const sel = (f.toLowerCase() === h.toLowerCase().replace(/\s+/g,'_')) ? 'selected' : '';
                        opts += '<option value="'+f+'" '+sel+'>'+f+'</option>';
                    });
                    mHtml += '<tr><td>'+(i+1)+'</td><td>'+h+'</td><td><select class="form-select form-select-sm col-map" data-col="'+i+'">'+opts+'</select></td></tr>';
                });
                mHtml += '</tbody></table>';
                $('#mappingTable').html(mHtml);

                // Preview table
                let pHtml = '<table class="table table-sm table-bordered" style="font-size:.75rem"><thead><tr>';
                res.headers.forEach(h => pHtml += '<th>'+h+'</th>');
                pHtml += '</tr></thead><tbody>';
                res.preview.forEach(row => {
                    pHtml += '<tr>';
                    row.forEach(cell => pHtml += '<td>'+(cell ?? '')+'</td>');
                    pHtml += '</tr>';
                });
                pHtml += '</tbody></table>';
                $('#previewTable').html(pHtml);
                $('#totalRows').text('Total rows to import: ' + res.total);
                $('#step2').slideDown();
            }
        });
    });

    $('#btnCommit').on('click', function() {
        const mapping = {};
        $('.col-map').each(function() {
            const col = $(this).data('col');
            const val = $(this).val();
            if (val && val !== 'skip') mapping[col] = val;
        });

        if (Object.keys(mapping).length === 0) { toastr.error('Map at least one column'); return; }

        const $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Importing...');

        $.post('<?= site_url("hp/leads/import/commit") ?>', { mapping: mapping }, function(res) {
            $btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Import Leads');
            if (res.error === 'No') {
                $('#step2').slideUp();
                $('#resultMsg').text(res.message);
                $('#step3').slideDown();
            } else {
                toastr.error(res.message);
            }
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
