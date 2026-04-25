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

            <form id="assignForm">
                <!-- Step 1: Customer Search -->
                <div class="inv-form-card" id="searchSection">
                    <div class="inv-form-card-head">
                        <i class="fa fa-search"></i> Step 1: Search Customer
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-6 col-lg-4">
                                <label class="inv-lbl">Search by Ref No, Name, Contact or Address</label>
                                <input type="text" id="searchKeyword" class="form-control form-control-sm inv-input"
                                       placeholder="Start typing to search..." autocomplete="off" />
                            </div>
                        </div>
                        <div id="searchResults" class="inv-search-results mt-2" style="display:none;"></div>
                        <div id="searchSpinner" class="text-center py-3" style="display:none;">
                            <span class="spinner-border spinner-border-sm me-1"></span> Searching...
                        </div>
                    </div>
                </div>

                <!-- Step 2: Customer Selected -->
                <div id="customerSection" style="display:none;">
                    <!-- Customer Card -->
                    <div class="inv-form-card">
                        <div class="inv-form-card-head">
                            <i class="fa fa-user"></i> Customer Details
                            <button type="button" id="btnChangeCustomer" class="btn btn-sm btn-outline-light ms-auto">
                                <i class="fa fa-exchange-alt me-1"></i> Change
                            </button>
                        </div>
                        <div class="inv-form-card-body">
                            <div class="inv-customer-card" id="customerInfoCard">
                                <!-- Populated by JS -->
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="lead_id" id="leadId" value="<?= esc($leadId ?? '') ?>" />

                    <!-- Products Needing Assignment -->
                    <div class="inv-form-card">
                        <div class="inv-form-card-head">
                            <i class="fa fa-cubes"></i> Products Needing Assignment
                        </div>
                        <div class="inv-form-card-body p-0">
                            <div id="productsSpinner" class="text-center py-3" style="display:none;">
                                <span class="spinner-border spinner-border-sm me-1"></span> Loading products...
                            </div>
                            <div id="noProducts" class="text-muted text-center py-3" style="display:none;">
                                All products for this customer are already assigned.
                            </div>
                            <div class="inv-table-responsive" id="productsTableWrap" style="display:none;">
                                <table class="table table-sm table-bordered mb-0 inv-product-rows" id="productsTable">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Brand</th>
                                            <th>Size</th>
                                            <th>Model</th>
                                            <th class="text-end">Sold Qty</th>
                                            <th class="text-end">Assigned</th>
                                            <th class="text-end">Balance</th>
                                            <th class="text-end">Available</th>
                                            <th style="width:90px">Assign Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody id="productsBody">
                                        <!-- Populated by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Add Additional Products -->
                    <div class="inv-form-card">
                        <div class="inv-form-card-head">
                            <i class="fa fa-plus-circle"></i> Add Additional Products
                            <button type="button" id="btnAddProductRow" class="btn btn-sm btn-outline-light ms-auto">
                                <i class="fa fa-plus me-1"></i> Add Row
                            </button>
                        </div>
                        <div class="inv-form-card-body p-0">
                            <div class="inv-table-responsive">
                                <table class="table table-sm table-bordered mb-0 inv-product-rows" id="addProductTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product</th>
                                            <th>Brand</th>
                                            <th>Size</th>
                                            <th>Model</th>
                                            <th class="text-end">Available</th>
                                            <th style="width:90px">Qty</th>
                                            <th style="width:40px"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="addProductBody">
                                        <!-- Dynamic rows added by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="text-end mb-3">
                        <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-outline-secondary me-2">Cancel</a>
                        <button type="submit" id="btnSubmitAssignment" class="btn btn-primary">
                            <i class="fa fa-check me-1"></i> Assign Stock
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script>
var products            = <?= json_encode($products ?? []) ?>;
var searchCustomerUrl   = "<?= site_url('inventory/search-customers') ?>";
var customerProductsUrl = "<?= site_url('inventory/customer-products') ?>";
var availableQtyUrl     = "<?= site_url('inventory/available-quantity') ?>";
var saveAssignmentUrl   = "<?= site_url('inventory/assign/customer/save') ?>";
var cascadingUrl        = "<?= site_url('inventory/product-cascading') ?>";
var allocatedUrl        = "<?= site_url('inventory/allocated') ?>";

var preloadedCustomer = <?= json_encode($customer ?? null) ?>;
var preloadedProducts = <?= json_encode($customerProducts ?? null) ?>;
</script>
<script src="<?= base_url('public/assets/js/inventory/assign-form.js'); ?>"></script>

<?php echo $this->endSection();?>
