<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <h5 class="fw-bold mb-3"><i class="fas fa-chart-bar text-danger me-2"></i>HP Lead Assigned Report</h5>

    <?= $this->include('Modules\Heatpump\Report\Views\_report_nav') ?>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <div class="d-flex gap-2 align-items-end flex-wrap">
                <div><label class="form-label mb-0 small">From</label><input type="date" id="dateFrom" class="form-control form-control-sm" style="width:140px"></div>
                <div><label class="form-label mb-0 small">To</label><input type="date" id="dateTo" class="form-control form-control-sm" style="width:140px"></div>
                <button class="btn btn-sm btn-primary" id="btnLoad"><i class="fas fa-search me-1"></i> Load</button>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-sm table-hover mb-0" id="reportTable">
                <thead class="table-light"><tr><th>Sales Rep</th><th>Total</th><th>Open</th><th>Closed</th><th>Status Breakdown</th></tr></thead>
                <tbody><tr><td colspan="5" class="text-center text-muted py-3">Click "Load" to generate report</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function(){
    $('#btnLoad').on('click', function() {
        $.post('<?= site_url("hp/report/lead-assigned-data") ?>', {
            date_from: $('#dateFrom').val(), date_to: $('#dateTo').val()
        }, function(res) {
            if (res.error !== 'No' || !res.data.length) {
                $('#reportTable tbody').html('<tr><td colspan="5" class="text-center text-muted py-3">No data</td></tr>');
                return;
            }
            let html = '';
            res.data.forEach(r => {
                let badges = '';
                Object.entries(r.by_status || {}).forEach(([s,c]) => { badges += '<span class="badge bg-label-secondary me-1">'+s+': '+c+'</span>'; });
                html += '<tr><td>'+r.sales_rep_name+'</td><td class="fw-bold">'+r.total+'</td><td>'+r.open+'</td><td>'+r.closed+'</td><td>'+badges+'</td></tr>';
            });
            $('#reportTable tbody').html(html);
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
