<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">
            <!-- Page Header -->
            <div class="inv-page-header">
                <h5><?= esc($title) ?></h5>
                <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fa fa-arrow-left me-1"></i> Back to Allocated
                </a>
            </div>

            <form id="productAssignForm">
                <!-- Product Selection -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-cube"></i> Select Product
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6 col-lg-3">
                                <label class="inv-lbl">Product <span class="text-danger">*</span></label>
                                <select name="product_id" id="product_id" class="form-select form-select-sm inv-input" required>
                                    <option value="">--- Select Product ---</option>
                                    <?php foreach ($products ?? [] as $pid => $p): ?>
                                    <option value="<?= esc($pid) ?>"><?= esc($p['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <label class="inv-lbl">Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" id="brand_id" class="form-select form-select-sm inv-input" required disabled>
                                    <option value="">--- Select Brand ---</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-6 col-lg-3">
                                <label class="inv-lbl">Size <span class="text-danger">*</span></label>
                                <select name="size_id" id="size_id" class="form-select form-select-sm inv-input" required disabled>
                                    <option value="">--- Select Size ---</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-6 col-lg-3">
                                <label class="inv-lbl">Model <span class="text-danger">*</span></label>
                                <select name="model_id" id="model_id" class="form-select form-select-sm inv-input" required disabled>
                                    <option value="">--- Select Model ---</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mt-1">
                            <div class="col-12">
                                <div id="availabilityInfo" style="display:none;">
                                    <span class="text-muted me-2">Available Stock:</span>
                                    <span id="availableQtyBadge" class="inv-badge inv-badge-instock">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Selection -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-user"></i> Select Customer
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-6 col-lg-4">
                                <label class="inv-lbl">Search Customer</label>
                                <input type="text" id="searchKeyword" class="form-control form-control-sm inv-input"
                                       placeholder="Ref No, Name, Contact..." autocomplete="off" />
                            </div>
                        </div>
                        <div id="searchResults" class="inv-search-results mt-2" style="display:none;"></div>
                        <div id="searchSpinner" class="text-center py-2" style="display:none;">
                            <span class="spinner-border spinner-border-sm me-1"></span> Searching...
                        </div>

                        <!-- Selected Customer -->
                        <div id="selectedCustomer" class="mt-3" style="display:none;">
                            <div class="inv-customer-card d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="cust-name" id="selectedCustomerName"></span>
                                    <span class="cust-ref ms-2" id="selectedCustomerRef"></span>
                                </div>
                                <button type="button" id="btnClearCustomer" class="btn btn-sm btn-outline-danger">
                                    <i class="fa fa-times"></i>
                                </button>
                            </div>
                            <input type="hidden" name="lead_id" id="leadId" value="" />
                        </div>
                    </div>
                </div>

                <!-- Quantity & Submit -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-hashtag"></i> Quantity
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="inv-lbl">Assign Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="quantity" class="form-control form-control-sm inv-input"
                                       min="1" value="1" required />
                                <small class="text-muted" id="qtyHint"></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="text-end mb-3">
                    <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" id="btnSubmit" class="btn btn-primary">
                        <i class="fa fa-check me-1"></i> Assign Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script>
var searchCustomerUrl  = "<?= site_url('inventory/search-customers') ?>";
var availableQtyUrl    = "<?= site_url('inventory/available-quantity') ?>";
var saveUrl            = "<?= site_url('inventory/assign/product/save') ?>";
var cascadingUrl       = "<?= site_url('inventory/product-cascading') ?>";
var allocatedUrl       = "<?= site_url('inventory/allocated') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/assign-form.js'); ?>"></script>

<?php echo $this->endSection();?>
