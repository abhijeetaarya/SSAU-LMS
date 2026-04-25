<?php
/**
 * Table Widget
 * Variables: $widget, $data, $config, $filterDefs, $filters
 */
$columns   = $config['columns'] ?? [];
$emptyText = $config['empty_text'] ?? 'No data available';
$export    = !empty($config['export']);
$widgetId  = $widget['id'];

// Auto-generate columns from first data row when none configured
if (empty($columns) && !empty($data[0])) {
    foreach (array_keys($data[0]) as $key) {
        $columns[] = [
            'key'      => $key,
            'label'    => ucwords(str_replace('_', ' ', $key)),
            'sortable' => true,
        ];
    }
}

// Strip table alias prefix from column keys for row lookup
// e.g. "l.first_name" -> lookup tries "l.first_name" first, then "first_name"
$resolveKey = function(string $key, array $row) {
    if (array_key_exists($key, $row)) return $row[$key];
    // Strip alias prefix: "l.first_name" -> "first_name"
    $short = preg_replace('/^\w+\./', '', $key);
    if (array_key_exists($short, $row)) return $row[$short];
    return '-';
};
?>

<?php if ($export && !empty($data)): ?>
<div class="text-end mb-2">
    <button class="btn btn-sm btn-label-secondary export-csv" data-widget-id="<?= $widgetId ?>">
        <i class="fa fa-download me-1"></i> Export CSV
    </button>
</div>
<?php endif; ?>

<?php if (empty($data)): ?>
    <div class="text-center text-muted py-4">
        <i class="fa fa-inbox fa-2x d-block mb-2"></i>
        <?= esc($emptyText) ?>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 widget-table" id="wt-<?= $widgetId ?>">
            <thead class="table-light">
                <tr>
                    <?php foreach ($columns as $col): ?>
                    <th class="<?= !empty($col['sortable']) ? 'cursor-pointer sortable-col' : '' ?>"
                        <?= !empty($col['sortable']) ? 'data-sort-key="' . esc($col['key']) . '"' : '' ?>>
                        <?= esc($col['label'] ?? $col['key']) ?>
                        <?php if (!empty($col['sortable'])): ?>
                            <i class="fa fa-sort text-muted ms-1" style="font-size:.75rem"></i>
                        <?php endif; ?>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <?php foreach ($columns as $col): ?>
                    <td><?= esc($resolveKey($col['key'], $row)) ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
(function(){
    // Client-side table sort
    $(document).off('click', '#wt-<?= $widgetId ?> .sortable-col').on('click', '#wt-<?= $widgetId ?> .sortable-col', function(){
        const $th = $(this), idx = $th.index();
        const $tbody = $th.closest('table').find('tbody');
        const rows = $tbody.find('tr').toArray();
        const asc = !$th.data('asc');
        $th.data('asc', asc);
        rows.sort((a, b) => {
            const va = $(a).children('td').eq(idx).text().trim();
            const vb = $(b).children('td').eq(idx).text().trim();
            const na = parseFloat(va), nb = parseFloat(vb);
            if (!isNaN(na) && !isNaN(nb)) return asc ? na - nb : nb - na;
            return asc ? va.localeCompare(vb) : vb.localeCompare(va);
        });
        $tbody.append(rows);
    });

    // CSV export
    $(document).off('click', '.export-csv[data-widget-id="<?= $widgetId ?>"]').on('click', '.export-csv[data-widget-id="<?= $widgetId ?>"]', function(){
        const rows = [];
        const $table = $('#wt-<?= $widgetId ?>');
        const headers = [];
        $table.find('thead th').each(function(){ headers.push('"'+$(this).text().trim()+'"'); });
        rows.push(headers.join(','));
        $table.find('tbody tr').each(function(){
            const cells = [];
            $(this).find('td').each(function(){ cells.push('"'+$(this).text().trim().replace(/"/g,'""')+'"'); });
            rows.push(cells.join(','));
        });
        const csv = rows.join('\n');
        const blob = new Blob([csv], {type:'text/csv'});
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = 'widget_<?= $widgetId ?>.csv'; a.click();
        URL.revokeObjectURL(url);
    });
})();
</script>
