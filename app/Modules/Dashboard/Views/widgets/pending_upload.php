<?php
/**
 * Pending Upload to SolarVIC Widget
 * Variables: $widget, $data (count, rows), $config
 */
$widgetId = $widget['id'];
$rows     = $data['rows'] ?? [];
$total    = $data['count'] ?? 0;
?>

<?php if (empty($rows)): ?>
    <div class="text-center text-muted py-4">
        <i class="fa-solid fa-circle-check fa-2x d-block mb-2 text-success opacity-50"></i>
        <p class="small mb-0">All quotes uploaded</p>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="badge bg-label-warning"><?= number_format($total) ?> pending</span>
        <button class="btn btn-sm btn-label-secondary export-csv-pu" data-wid="<?= $widgetId ?>" style="font-size:.7rem;padding:.15rem .5rem">
            <i class="fa-solid fa-download me-1"></i>Export
        </button>
    </div>
    <div class="table-responsive" style="max-height:320px;overflow-y:auto">
        <table class="table table-sm table-hover mb-0" id="pu-tbl-<?= $widgetId ?>">
            <thead>
                <tr>
                    <th>#</th>
                    <th>UID</th>
                    <th>Customer</th>
                    <th>Sales Rep</th>
                    <th>Status</th>
                    <th>Sale Date</th>
                    <th>Quotation Approved</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $row): ?>
                <tr>
                    <td class="text-muted"><?= $i + 1 ?></td>
                    <td><a href="<?= site_url('leads/view/' . $row['id']) ?>" class="fw-medium"><?= esc($row['id']) ?></a></td>
                    <td><?= esc($row['cust_name']) ?></td>
                    <td><?= esc($row['sales_rep'] ?? '-') ?></td>
                    <td>
                        <?php $fb = $row['feedback'] ?? ''; ?>
                        <span class="badge bg-label-<?= $fb === 'Close' ? 'danger' : ($fb === 'Open' ? 'success' : 'warning') ?>"><?= esc($fb) ?></span>
                    </td>
                    <td><?= esc($row['sale_date'] ?? '-') ?></td>
                    <td><?= esc($row['quotation_approve_date'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
(function(){
    $(document).off('click','.export-csv-pu[data-wid="<?= $widgetId ?>"]').on('click','.export-csv-pu[data-wid="<?= $widgetId ?>"]',function(){
        const rows=[],t=$('#pu-tbl-<?= $widgetId ?>'),h=[];
        t.find('thead th').each(function(){h.push('"'+$(this).text().trim()+'"');});
        rows.push(h.join(','));
        t.find('tbody tr').each(function(){const c=[];$(this).find('td').each(function(){c.push('"'+$(this).text().trim().replace(/"/g,'""')+'"');});rows.push(c.join(','));});
        const b=new Blob([rows.join('\n')],{type:'text/csv'}),u=URL.createObjectURL(b),a=document.createElement('a');
        a.href=u;a.download='pending_upload.csv';a.click();URL.revokeObjectURL(u);
    });
})();
</script>
