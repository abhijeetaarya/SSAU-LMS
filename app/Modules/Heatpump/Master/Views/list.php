<?php
echo $this->extend('template/index');
echo $this->section('content');
$def = $masterDef;
$key = $masterKey;
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('hp/master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <?= esc($def['title']) ?>
        </h5>
        <button class="btn btn-sm btn-primary" id="btnAdd"><i class="fas fa-plus me-1"></i> Add</button>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table id="masterTable" class="table table-sm table-hover w-100">
                <thead>
                    <tr>
                        <?php foreach ($def['list'] as $col): ?>
                        <th><?= esc(ucwords(str_replace('_', ' ', $col))) ?></th>
                        <?php endforeach; ?>
                        <th></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Form Modal -->
<div class="modal fade" id="formModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="formTitle"><?= esc($def['title']) ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="masterForm" autocomplete="off">
                    <?= csrf_field() ?>
                    <input type="hidden" name="<?= esc($def['primaryKey']) ?>" id="recordId" value="0">
                    <?php foreach ($def['fields'] as $field => $cfg): ?>
                    <div class="mb-3">
                        <label class="form-label"><?= esc($cfg['label']) ?></label>
                        <?php if (($cfg['type'] ?? 'text') === 'select'): ?>
                        <select name="<?= esc($field) ?>" class="form-select form-select-sm" id="field_<?= esc($field) ?>">
                            <?php foreach ($cfg['options'] as $v => $l): ?>
                            <option value="<?= esc($v) ?>"><?= esc($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php else: ?>
                        <input type="<?= esc($cfg['type'] ?? 'text') ?>" name="<?= esc($field) ?>" class="form-control form-control-sm" id="field_<?= esc($field) ?>">
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <div class="text-end">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
    const BASE = '<?= site_url("hp/master/" . esc($key)) ?>';
    const PK   = '<?= esc($def['primaryKey']) ?>';
    const cols = <?= json_encode($def['list']) ?>;

    let dtCols = cols.map(c => ({ data: c, name: c }));
    dtCols.push({
        data: 'actions', orderable: false, searchable: false, width: '60px',
        render: function(data) {
            if (!data || !data.length) return '';
            let h = '';
            data.forEach(a => {
                if (a.key === 'edit') h += '<button class="btn btn-xs btn-outline-primary me-1 act-edit" data-id="'+a.id+'"><i class="fas fa-edit"></i></button>';
                if (a.key === 'delete') h += '<button class="btn btn-xs btn-outline-danger act-delete" data-id="'+a.id+'"><i class="fas fa-trash"></i></button>';
            });
            return h;
        }
    });

    const dt = AppDataTable.init('#masterTable', {
        processing: true, serverSide: true,
        ajax: { url: BASE + '/datatable', type: 'POST' },
        columns: dtCols,
        order: [[0, 'asc']],
    });

    // Add
    $('#btnAdd').on('click', function() {
        $('#formTitle').text('Add <?= esc($def['title']) ?>');
        $('#masterForm')[0].reset();
        $('#recordId').val(0);
        new bootstrap.Modal('#formModal').show();
    });

    // Edit
    $(document).on('click', '.act-edit', function() {
        const row = dt.row($(this).closest('tr')).data();
        $('#formTitle').text('Edit <?= esc($def['title']) ?>');
        $('#recordId').val(row._id || row[PK]);
        <?php foreach ($def['fields'] as $field => $cfg): ?>
        $('#field_<?= esc($field) ?>').val(row.<?= esc($field) ?> ?? '');
        <?php endforeach; ?>
        new bootstrap.Modal('#formModal').show();
    });

    // Save
    $('#masterForm').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE + '/save', $(this).serialize(), function(res) {
            if (res.error === 'No') {
                alert(res.message);
                bootstrap.Modal.getInstance('#formModal')?.hide();
                dt.ajax.reload(null, false);
            } else {
                alert(Object.values(res.errors||{}).join('<br>') || res.message);
            }
        });
    });

    // Delete
    $(document).on('click', '.act-delete', function() {
        if (!confirm('Delete this record?')) return;
        const id = $(this).data('id');
        $.post(BASE + '/delete', { id: id }, function(res) {
            res.error === 'No' ? (alert(res.message), dt.ajax.reload(null,false)) : alert(res.message);
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
