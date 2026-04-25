<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-sliders me-1"></i> Create Adjustment</h5>
                    <small class="text-muted">Record a stock adjustment for a product variant</small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/adjustment'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <!-- Form Card -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-edit"></i> Adjustment Details
                </div>
                <div class="inv-form-card-body">
                    <form id="adjustmentForm" novalidate>
                        <?php echo csrf_field(); ?>

                        <div class="row g-3">
                            <!-- Product Cascading Dropdowns -->
                            <div class="col-md-3">
                                <label class="inv-lbl">Product <span class="text-danger">*</span></label>
                                <select name="product_id" id="productId" class="form-select form-select-sm inv-input" required>
                                    <option value="">Select Product</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Brand</label>
                                <select name="brand_id" id="brandId" class="form-select form-select-sm inv-input">
                                    <option value="">Select Brand</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Size</label>
                                <select name="size_id" id="sizeId" class="form-select form-select-sm inv-input">
                                    <option value="">Select Size</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Model</label>
                                <select name="model_id" id="modelId" class="form-select form-select-sm inv-input">
                                    <option value="">Select Model</option>
                                </select>
                            </div>

                            <!-- Warehouse & Location -->
                            <div class="col-md-4">
                                <label class="inv-lbl">Warehouse <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="warehouseId" class="form-select form-select-sm inv-input" required>
                                    <option value="">Select Warehouse</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="inv-lbl">Location</label>
                                <select name="location_id" id="locationId" class="form-select form-select-sm inv-input">
                                    <option value="">Select Location (optional)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="inv-lbl">Type <span class="text-danger">*</span></label>
                                <select name="type" id="adjustmentType" class="form-select form-select-sm inv-input" required>
                                    <option value="">Select Type</option>
                                    <option value="add">Add</option>
                                    <option value="deduct">Deduct</option>
                                    <option value="correction">Correction</option>
                                    <option value="damage">Damage</option>
                                    <option value="write_off">Write Off</option>
                                </select>
                            </div>

                            <!-- Quantity & Current Stock -->
                            <div class="col-md-3">
                                <label class="inv-lbl">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="adjustmentQty" class="form-control form-control-sm inv-input"
                                       min="1" required placeholder="Enter qty" />
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Current Stock</label>
                                <div id="currentStockDisplay" class="form-control form-control-sm inv-input bg-light text-muted">
                                    --
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="inv-lbl">Reference No</label>
                                <input type="text" name="reference_no" class="form-control form-control-sm inv-input"
                                       placeholder="Optional reference number" />
                            </div>

                            <!-- Reason & Notes -->
                            <div class="col-md-6">
                                <label class="inv-lbl">Reason <span class="text-danger">*</span></label>
                                <input type="text" name="reason" class="form-control form-control-sm inv-input" required
                                       placeholder="Brief reason for adjustment" />
                            </div>
                            <div class="col-md-6">
                                <label class="inv-lbl">Notes</label>
                                <textarea name="notes" class="form-control form-control-sm inv-input" rows="1"
                                          placeholder="Additional notes (optional)"></textarea>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <a href="<?php echo site_url('inventory/adjustment'); ?>" class="btn btn-sm btn-outline-secondary me-2">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary" id="btnSubmit">
                                <i class="fa fa-check me-1"></i> Submit Adjustment
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php echo $phptojs ?? ''; ?>

<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';

    /* ── Cascading Product Dropdowns ──────── */
    if (typeof INV !== 'undefined' && typeof INV.initCascade === 'function') {
        INV.initCascade('#productId', '#brandId', '#sizeId', '#modelId');
    }

    /* ── Load locations when warehouse changes ── */
    $('#warehouseId').on('change', function () {
        var whId = $(this).val();
        var $loc = $('#locationId');
        $loc.html('<option value="">Select Location (optional)</option>');
        if (!whId) return;

        var data = {};
        data[csrfName] = csrfHash;
        data.warehouse_id = whId;

        $.ajax({
            url: "<?php echo site_url('inventory/warehouse-location/list'); ?>",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.data && res.data.length) {
                    $.each(res.data, function (i, loc) {
                        $loc.append('<option value="' + loc.id + '">' + loc.name + '</option>');
                    });
                }
            }
        });

        fetchCurrentStock();
    });

    /* ── Fetch current stock level ────────── */
    function fetchCurrentStock() {
        var data = {};
        data[csrfName]     = csrfHash;
        data.product_id    = $('#productId').val();
        data.brand_id      = $('#brandId').val();
        data.size_id       = $('#sizeId').val();
        data.model_id      = $('#modelId').val();
        data.warehouse_id  = $('#warehouseId').val();

        if (!data.product_id || !data.warehouse_id) {
            $('#currentStockDisplay').text('--');
            return;
        }

        $.ajax({
            url: "<?php echo site_url('inventory/available-quantity'); ?>",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                var qty = res.available ?? res.quantity ?? '--';
                $('#currentStockDisplay').text(qty).removeClass('text-muted').addClass(qty > 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold');
            }
        });
    }

    $('#productId, #brandId, #sizeId, #modelId').on('change', fetchCurrentStock);

    /* ── Form Submit ──────────────────────── */
    $('#adjustmentForm').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnSubmit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Submitting...');

        var formData = $(this).serializeArray();
        var data = {};
        $.each(formData, function (i, field) { data[field.name] = field.value; });
        data[csrfName] = csrfHash;

        $.ajax({
            url: "<?php echo site_url('inventory/adjustment/store'); ?>",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Adjustment submitted.', 'success');
                    window.location.href = "<?php echo site_url('inventory/adjustment'); ?>";
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to submit.', 'error');
                }
            },
            error: function () {
                if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-check me-1"></i> Submit Adjustment');
            }
        });
    });

})();
</script>

<?php echo $this->endSection();?>
