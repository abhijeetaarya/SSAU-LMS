<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $isEdit = !empty($warehouse);
    $wh     = $warehouse ?? [];
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-warehouse me-1"></i> <?php echo $isEdit ? 'Edit Warehouse' : 'Add Warehouse'; ?></h5>
                    <small class="text-muted"><?php echo $isEdit ? 'Update warehouse details and locations' : 'Create a new warehouse'; ?></small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/warehouse'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <!-- Form Card -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-info-circle"></i> Warehouse Details
                </div>
                <div class="inv-form-card-body">
                    <form id="warehouseForm" novalidate>
                        <?php echo csrf_field(); ?>
                        <?php if ($isEdit): ?>
                        <input type="hidden" name="id" value="<?php echo esc($wh['id']); ?>" />
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="inv-lbl">Warehouse Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['name'] ?? ''); ?>" required placeholder="Enter warehouse name" />
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Code</label>
                                <input type="text" name="code" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['code'] ?? ''); ?>" placeholder="e.g. WH-01" />
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Is Default</label>
                                <div class="form-check form-switch mt-1">
                                    <input class="form-check-input" type="checkbox" name="is_default" id="isDefault" value="1"
                                           <?php echo !empty($wh['is_default']) ? 'checked' : ''; ?> />
                                    <label class="form-check-label small text-muted" for="isDefault">Set as default warehouse</label>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="inv-lbl">Address</label>
                                <input type="text" name="address" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['address'] ?? ''); ?>" placeholder="Street address" />
                            </div>
                            <div class="col-md-4">
                                <label class="inv-lbl">City</label>
                                <input type="text" name="city" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['city'] ?? ''); ?>" placeholder="City" />
                            </div>
                            <div class="col-md-4">
                                <label class="inv-lbl">State</label>
                                <input type="text" name="state" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['state'] ?? ''); ?>" placeholder="State" />
                            </div>
                            <div class="col-md-4">
                                <label class="inv-lbl">Postcode</label>
                                <input type="text" name="postcode" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['postcode'] ?? ''); ?>" placeholder="Postcode" />
                            </div>
                            <div class="col-md-6">
                                <label class="inv-lbl">Contact Person</label>
                                <input type="text" name="contact_person" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['contact_person'] ?? ''); ?>" placeholder="Contact person name" />
                            </div>
                            <div class="col-md-6">
                                <label class="inv-lbl">Contact Phone</label>
                                <input type="text" name="contact_phone" class="form-control form-control-sm inv-input"
                                       value="<?php echo esc($wh['contact_phone'] ?? ''); ?>" placeholder="Phone number" />
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <a href="<?php echo site_url('inventory/warehouse'); ?>" class="btn btn-sm btn-outline-secondary me-2">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary" id="btnSubmit">
                                <i class="fa fa-check me-1"></i> <?php echo $isEdit ? 'Update Warehouse' : 'Create Warehouse'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Locations Management (Edit Mode Only) -->
            <?php if ($isEdit): ?>
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-th-large"></i> Warehouse Locations
                    <button type="button" class="btn btn-xs btn-light float-end" id="btnAddLocation">
                        <i class="fa fa-plus me-1"></i> Add Location
                    </button>
                </div>
                <div class="inv-form-card-body">
                    <div id="locationsContainer">
                        <?php if (!empty($locations)): ?>
                            <?php foreach ($locations as $loc): ?>
                            <div class="row g-2 align-items-end mb-2 location-row" data-id="<?php echo esc($loc['id']); ?>">
                                <div class="col-md-3">
                                    <label class="inv-lbl">Name</label>
                                    <input type="text" class="form-control form-control-sm inv-input loc-name"
                                           value="<?php echo esc($loc['name']); ?>" placeholder="Location name" />
                                </div>
                                <div class="col-md-2">
                                    <label class="inv-lbl">Code</label>
                                    <input type="text" class="form-control form-control-sm inv-input loc-code"
                                           value="<?php echo esc($loc['code'] ?? ''); ?>" placeholder="Code" />
                                </div>
                                <div class="col-md-5">
                                    <label class="inv-lbl">Description</label>
                                    <input type="text" class="form-control form-control-sm inv-input loc-desc"
                                           value="<?php echo esc($loc['description'] ?? ''); ?>" placeholder="Description" />
                                </div>
                                <div class="col-md-2 text-end">
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-save-location" title="Save">
                                        <i class="fa fa-check"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-delete-location" data-id="<?php echo esc($loc['id']); ?>" title="Delete">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <p class="text-muted small mb-0" id="noLocationsMsg">No locations defined yet. Click "Add Location" to create one.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName  = '<?php echo csrf_token(); ?>';
    var csrfHash  = '<?php echo csrf_hash(); ?>';
    var isEdit    = <?php echo json_encode($isEdit); ?>;
    var storeUrl  = "<?php echo site_url($isEdit ? 'inventory/warehouse/' . ($wh['id'] ?? 0) . '/update' : 'inventory/warehouse/store'); ?>";
    var whId      = <?php echo (int)($wh['id'] ?? 0); ?>;

    /* ── Form Submit ──────────────────────── */
    $('#warehouseForm').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnSubmit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');

        var formData = $(this).serializeArray();
        var data = {};
        $.each(formData, function (i, field) { data[field.name] = field.value; });
        data[csrfName] = csrfHash;
        if (!$('#isDefault').is(':checked')) data.is_default = '0';

        $.ajax({
            url: storeUrl,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Warehouse saved.', 'success');
                    if (res.redirect) {
                        window.location.href = res.redirect;
                    } else {
                        window.location.href = "<?php echo site_url('inventory/warehouse'); ?>";
                    }
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to save.', 'error');
                }
            },
            error: function () {
                if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-check me-1"></i> ' + (isEdit ? 'Update Warehouse' : 'Create Warehouse'));
            }
        });
    });

    <?php if ($isEdit): ?>
    /* ── Add Location Row ─────────────────── */
    $('#btnAddLocation').on('click', function () {
        $('#noLocationsMsg').remove();
        var html = '<div class="row g-2 align-items-end mb-2 location-row" data-id="new">'
            + '<div class="col-md-3"><label class="inv-lbl">Name</label><input type="text" class="form-control form-control-sm inv-input loc-name" placeholder="Location name" /></div>'
            + '<div class="col-md-2"><label class="inv-lbl">Code</label><input type="text" class="form-control form-control-sm inv-input loc-code" placeholder="Code" /></div>'
            + '<div class="col-md-5"><label class="inv-lbl">Description</label><input type="text" class="form-control form-control-sm inv-input loc-desc" placeholder="Description" /></div>'
            + '<div class="col-md-2 text-end">'
            + '<button type="button" class="btn btn-xs btn-outline-primary btn-save-location" title="Save"><i class="fa fa-check"></i></button> '
            + '<button type="button" class="btn btn-xs btn-outline-danger btn-remove-row" title="Remove"><i class="fa fa-times"></i></button>'
            + '</div></div>';
        $('#locationsContainer').append(html);
    });

    $(document).on('click', '.btn-remove-row', function () {
        $(this).closest('.location-row').remove();
    });

    /* ── Save Location ────────────────────── */
    $(document).on('click', '.btn-save-location', function () {
        var $row = $(this).closest('.location-row');
        var locId = $row.data('id');
        var data = {};
        data[csrfName]   = csrfHash;
        data.warehouse_id = whId;
        data.name         = $row.find('.loc-name').val();
        data.code         = $row.find('.loc-code').val();
        data.description  = $row.find('.loc-desc').val();
        if (locId !== 'new') data.id = locId;

        var url = locId === 'new'
            ? "<?php echo site_url('inventory/warehouse-location/store'); ?>"
            : "<?php echo site_url('inventory/warehouse-location'); ?>/" + locId + "/update";

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Location saved.', 'success');
                    if (res.id) $row.attr('data-id', res.id).data('id', res.id);
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to save location.', 'error');
                }
            }
        });
    });

    /* ── Delete Location ──────────────────── */
    $(document).on('click', '.btn-delete-location', function () {
        if (!confirm('Delete this location?')) return;
        var $row = $(this).closest('.location-row');
        var locId = $(this).data('id');

        var data = {};
        data[csrfName] = csrfHash;

        $.ajax({
            url: "<?php echo site_url('inventory/warehouse-location'); ?>/" + locId + "/delete",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    $row.fadeOut(300, function () { $(this).remove(); });
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Location deleted.', 'success');
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to delete.', 'error');
                }
            }
        });
    });
    <?php endif; ?>

})();
</script>

<?php echo $this->endSection();?>
