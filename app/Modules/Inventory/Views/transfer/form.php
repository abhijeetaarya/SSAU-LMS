<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-right-left me-1"></i> Create Transfer</h5>
                    <small class="text-muted">Transfer stock between warehouses</small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/transfer'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <!-- Form Card -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-exchange-alt"></i> Transfer Details
                </div>
                <div class="inv-form-card-body">
                    <form id="transferForm" novalidate>
                        <?php echo csrf_field(); ?>

                        <div class="row g-3">
                            <!-- Product Cascading -->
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

                            <!-- Warehouses -->
                            <div class="col-md-6">
                                <label class="inv-lbl">From Warehouse <span class="text-danger">*</span></label>
                                <select name="from_warehouse_id" id="fromWarehouse" class="form-select form-select-sm inv-input" required>
                                    <option value="">Select Source</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="inv-lbl">To Warehouse <span class="text-danger">*</span></label>
                                <select name="to_warehouse_id" id="toWarehouse" class="form-select form-select-sm inv-input" required>
                                    <option value="">Select Destination</option>
                                </select>
                            </div>

                            <!-- Locations -->
                            <div class="col-md-6">
                                <label class="inv-lbl">From Location</label>
                                <select name="from_location_id" id="fromLocation" class="form-select form-select-sm inv-input">
                                    <option value="">Select Location (optional)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="inv-lbl">To Location</label>
                                <select name="to_location_id" id="toLocation" class="form-select form-select-sm inv-input">
                                    <option value="">Select Location (optional)</option>
                                </select>
                            </div>

                            <!-- Qty, Date, Available -->
                            <div class="col-md-3">
                                <label class="inv-lbl">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="transferQty" class="form-control form-control-sm inv-input"
                                       min="1" required placeholder="Enter qty" />
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Available at Source</label>
                                <div id="availableQtyDisplay" class="form-control form-control-sm inv-input bg-light text-muted">--</div>
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Transfer Date</label>
                                <input type="text" name="transfer_date" id="transferDate" class="form-control form-control-sm inv-input js-flatpickr"
                                       placeholder="Select date" />
                            </div>
                            <div class="col-md-3">
                                <label class="inv-lbl">Notes</label>
                                <input type="text" name="notes" class="form-control form-control-sm inv-input"
                                       placeholder="Optional notes" />
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <a href="<?php echo site_url('inventory/transfer'); ?>" class="btn btn-sm btn-outline-secondary me-2">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary" id="btnSubmit">
                                <i class="fa fa-check me-1"></i> Create Transfer
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php echo $phptojs ?? ''; ?>

<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js"); ?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';

    /* ── Flatpickr ────────────────────────── */
    flatpickr('.js-flatpickr', { dateFormat: 'Y-m-d', allowInput: true });

    /* ── Cascading Product Dropdowns ──────── */
    if (typeof INV !== 'undefined' && typeof INV.initCascade === 'function') {
        INV.initCascade('#productId', '#brandId', '#sizeId', '#modelId');
    }

    /* ── Load Locations on Warehouse Change ── */
    function loadLocations(whSelectId, locSelectId) {
        $(whSelectId).on('change', function () {
            var whId = $(this).val();
            var $loc = $(locSelectId);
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
        });
    }

    loadLocations('#fromWarehouse', '#fromLocation');
    loadLocations('#toWarehouse', '#toLocation');

    /* ── Available Qty at Source ──────────── */
    function fetchAvailableQty() {
        var data = {};
        data[csrfName]     = csrfHash;
        data.product_id    = $('#productId').val();
        data.brand_id      = $('#brandId').val();
        data.size_id       = $('#sizeId').val();
        data.model_id      = $('#modelId').val();
        data.warehouse_id  = $('#fromWarehouse').val();

        if (!data.product_id || !data.warehouse_id) {
            $('#availableQtyDisplay').text('--').removeClass('text-success text-danger fw-semibold').addClass('text-muted');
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
                $('#availableQtyDisplay').text(qty).removeClass('text-muted').addClass(qty > 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold');
            }
        });
    }

    $('#productId, #brandId, #sizeId, #modelId, #fromWarehouse').on('change', fetchAvailableQty);

    /* ── Form Submit ──────────────────────── */
    $('#transferForm').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnSubmit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Creating...');

        var formData = $(this).serializeArray();
        var data = {};
        $.each(formData, function (i, field) { data[field.name] = field.value; });
        data[csrfName] = csrfHash;

        $.ajax({
            url: "<?php echo site_url('inventory/transfer/store'); ?>",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Transfer created.', 'success');
                    window.location.href = "<?php echo site_url('inventory/transfer'); ?>";
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to create transfer.', 'error');
                }
            },
            error: function () {
                if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-check me-1"></i> Create Transfer');
            }
        });
    });

})();
</script>

<?php echo $this->endSection();?>
