<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <h5 class="fw-bold mb-3"><i class="fas fa-chart-bar text-danger me-2"></i>HP Sales Rep Report</h5>

    <?= $this->include('Modules\Heatpump\Report\Views\_report_nav') ?>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <div class="d-flex gap-2 align-items-end flex-wrap">
                <div><label class="form-label mb-0 small">From</label><input type="date" id="dateFrom" class="form-control form-control-sm" style="width:140px"></div>
                <div><label class="form-label mb-0 small">To</label><input type="date" id="dateTo" class="form-control form-control-sm" style="width:140px"></div>
                <button class="btn btn-sm btn-primary" id="btnLoad"><i class="fas fa-search me-1"></i> Load</button>
                <a href="#" class="btn btn-sm btn-outline-success" id="btnExport"><i class="fas fa-download me-1"></i> Export</a>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-sm table-hover mb-0" id="reportTable">
                <thead class="table-light"><tr><th>Sales Rep</th><th>Total Leads</th><th>Sales</th><th>Open</th><th>Revenue</th></tr></thead>
                <tbody><tr><td colspan="5" class="text-center text-muted py-3">Click "Load" to generate report</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function(){
    $('#btnLoad').on('click', loadReport);

    function loadReport() {
        $.post('<?= site_url("hp/report/sales-rep-data") ?>', {
            date_from: $('#dateFrom').val(), date_to: $('#dateTo').val()
        }, function(res) {
            if (res.error !== 'No' || !res.data.length) {
                $('#reportTable tbody').html('<tr><td colspan="5" class="text-center text-muted py-3">No data found</td></tr>');
                return;
            }
            let html = '';
            res.data.forEach(r => {
                html += '<tr><td>'+r.sales_rep_name+'</td><td>'+r.total_leads+'</td><td>'+r.total_sales+'</td><td>'+r.total_open+'</td><td>$'+parseFloat(r.total_revenue||0).toLocaleString(undefined,{minimumFractionDigits:2})+'</td></tr>';
            });
            $('#reportTable tbody').html(html);
        });
    }

    $('#btnExport').on('click', function(e) {
        e.preventDefault();
        window.location.href = '<?= site_url("hp/report/export/sales-rep") ?>?date_from='+$('#dateFrom').val()+'&date_to='+$('#dateTo').val();
    });
});
</script>

<?php echo $this->endSection(); ?>
