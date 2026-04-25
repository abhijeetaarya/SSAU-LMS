<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-warehouse me-1"></i> Warehouses</h5>
                    <small class="text-muted">Manage warehouse locations and storage areas</small>
                </div>
                <div>
                    <?php if (!empty($canCreate)): ?>
                    <a href="<?php echo site_url('inventory/warehouse/create'); ?>" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus me-1"></i> Add Warehouse
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Warehouse Cards Grid -->
            <?php if (!empty($warehouses)): ?>
            <div class="row g-3">
                <?php foreach ($warehouses as $wh): ?>
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 inv-form-card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1 fw-semibold"><?php echo esc($wh['name']); ?></h6>
                                    <?php if (!empty($wh['code'])): ?>
                                    <span class="badge bg-label-secondary"><?php echo esc($wh['code']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-1">
                                    <?php if (!empty($wh['is_default'])): ?>
                                    <span class="inv-badge inv-badge-info">Default</span>
                                    <?php endif; ?>
                                    <?php if (($wh['status'] ?? 'active') === 'active'): ?>
                                    <span class="inv-badge inv-badge-paid">Active</span>
                                    <?php else: ?>
                                    <span class="inv-badge inv-badge-unpaid">Inactive</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($wh['address'])): ?>
                            <div class="text-muted small mb-2">
                                <i class="fa fa-map-marker-alt me-1"></i> <?php echo esc($wh['address']); ?>
                            </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                <div>
                                    <span class="text-muted small"><i class="fa fa-th-large me-1"></i> Locations:</span>
                                    <strong class="small"><?php echo esc($wh['location_count'] ?? 0); ?></strong>
                                </div>
                                <div class="inv-action-group">
                                    <?php if (!empty($canEdit)): ?>
                                    <a href="<?php echo site_url('inventory/warehouse/' . $wh['id'] . '/edit'); ?>" class="btn btn-xs btn-outline-primary" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if (!empty($canDelete) && empty($wh['is_default'])): ?>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-delete-warehouse" data-id="<?php echo esc($wh['id']); ?>" data-name="<?php echo esc($wh['name']); ?>" title="Delete">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body text-center text-muted py-5">
                    <i class="fa fa-warehouse fa-2x mb-2 d-block"></i>
                    No warehouses found. Click "Add Warehouse" to create one.
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="fa fa-exclamation-triangle text-danger me-2"></i>Delete Warehouse</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Are you sure you want to delete <strong id="deleteWarehouseName"></strong>? This cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger" id="btnConfirmDelete">
                    <i class="fa fa-trash me-1"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';
    var deleteId = null;

    $(document).on('click', '.btn-delete-warehouse', function () {
        deleteId = $(this).data('id');
        $('#deleteWarehouseName').text($(this).data('name'));
        var modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        modal.show();
    });

    $('#btnConfirmDelete').on('click', function () {
        if (!deleteId) return;
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Deleting...');

        var data = {};
        data[csrfName] = csrfHash;

        $.ajax({
            url: "<?php echo site_url('inventory/warehouse'); ?>/" + deleteId + "/delete",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal')).hide();
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Warehouse deleted.', 'success');
                    location.reload();
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to delete.', 'error');
                }
            },
            error: function () {
                bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal')).hide();
                if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-trash me-1"></i> Delete');
                deleteId = null;
            }
        });
    });

})();
</script>

<?php echo $this->endSection();?>
