<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $released = $assignments['generated'] ?? [];
    $pending  = $assignments['new'] ?? [];
?>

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

            <!-- Customer Info -->
            <?php if (!empty($customer)): ?>
            <div class="inv-customer-card">
                <div class="row g-2">
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Ref No</div>
                        <div class="cust-name"><?= esc($customer['ref_no'] ?? '-') ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Name</div>
                        <div class="cust-name"><?= esc(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Contact</div>
                        <div class="cust-name"><?= esc($customer['phone_no'] ?? '-') ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Status</div>
                        <div class="cust-name"><?= esc($customer['status'] ?? '-') ?></div>
                    </div>
                    <div class="col-12">
                        <div class="cust-ref">Address</div>
                        <div class="cust-detail"><?= esc($customer['address'] ?? '-') ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Previously Released (slip_generated = 1) -->
            <?php if (!empty($released)): ?>
            <div class="inv-form-card" style="border-color: #bbf7d0;">
                <div class="inv-form-card-head" style="background: #16a34a;">
                    <i class="fa fa-check-circle"></i> Previously Released (Packing Slip Generated)
                </div>
                <div class="inv-form-card-body p-0">
                    <div class="inv-table-responsive">
                        <table class="table table-sm table-bordered mb-0 inv-product-rows">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end">Qty Assigned</th>
                                    <th class="text-end">Returned</th>
                                    <th>SOP Invoice No</th>
                                    <th>Released On</th>
                                    <th>Packed By</th>
                                    <th>Received By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($released as $row): ?>
                                <tr>
                                    <td data-label="Product"><?= esc($row['product_name'] ?? '-') ?></td>
                                    <td data-label="Brand"><?= esc($row['brand_name'] ?? '-') ?></td>
                                    <td data-label="Size"><?= esc($row['size_name'] ?? '-') ?></td>
                                    <td data-label="Model"><?= esc($row['model_name'] ?? '-') ?></td>
                                    <td data-label="Qty Assigned" class="text-end"><?= esc($row['assigned'] ?? 0) ?></td>
                                    <td data-label="Returned" class="text-end"><?= esc($row['returned'] ?? 0) ?></td>
                                    <td data-label="SOP Invoice"><?= esc($row['invoice_no'] ?? '-') ?></td>
                                    <td data-label="Released On"><?= esc($row['released_on'] ?? '-') ?></td>
                                    <td data-label="Packed By"><?= esc($row['packed_by'] ?? '-') ?></td>
                                    <td data-label="Received By"><?= esc($row['received_by'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- New/Pending Assignments (slip_generated = 0) -->
            <div class="inv-form-card" style="border-color: #fde68a;">
                <div class="inv-form-card-head" style="background: #d97706;">
                    <i class="fa fa-clock"></i> New / Pending Assignments
                </div>
                <div class="inv-form-card-body p-0">
                    <?php if (!empty($pending)): ?>
                    <div class="inv-table-responsive">
                        <table class="table table-sm table-bordered mb-0 inv-product-rows">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end">Qty Assigned</th>
                                    <th class="text-end">Returned</th>
                                    <th>SOP Invoice No</th>
                                    <th style="width:60px">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending as $row): ?>
                                <tr id="pendingRow_<?= esc($row['id']) ?>">
                                    <td data-label="Product"><?= esc($row['product_name'] ?? '-') ?></td>
                                    <td data-label="Brand"><?= esc($row['brand_name'] ?? '-') ?></td>
                                    <td data-label="Size"><?= esc($row['size_name'] ?? '-') ?></td>
                                    <td data-label="Model"><?= esc($row['model_name'] ?? '-') ?></td>
                                    <td data-label="Qty Assigned" class="text-end"><?= esc($row['assigned'] ?? 0) ?></td>
                                    <td data-label="Returned" class="text-end"><?= esc($row['returned'] ?? 0) ?></td>
                                    <td data-label="SOP Invoice"><?= esc($row['invoice_no'] ?? '-') ?></td>
                                    <td data-label="Action">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-assignment"
                                                data-id="<?= esc($row['id']) ?>" title="Delete">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-muted text-center py-3">No pending assignments.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add New Assignment -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-plus-circle"></i> Add New Assignment
                    <button type="button" id="btnAddRow" class="btn btn-sm btn-outline-light ms-auto">
                        <i class="fa fa-plus me-1"></i> Add Row
                    </button>
                </div>
                <div class="inv-form-card-body p-0">
                    <form id="addAssignmentForm">
                        <input type="hidden" name="lead_id" value="<?= esc($leadId) ?>" />
                        <div class="inv-table-responsive">
                            <table class="table table-sm table-bordered mb-0 inv-product-rows" id="addRowTable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        <th>Brand</th>
                                        <th>Size</th>
                                        <th>Model</th>
                                        <th class="text-end">Available</th>
                                        <th style="width:80px">Qty</th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="addRowBody">
                                    <!-- Dynamic rows added by JS -->
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3 text-end">
                            <button type="submit" id="btnSaveNew" class="btn btn-primary btn-sm">
                                <i class="fa fa-save me-1"></i> Save New Assignments
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script>
var products = <?= json_encode($products ?? []) ?>;
var leadId   = <?= (int) $leadId ?>;

var deleteAssignmentUrl = "<?= site_url('inventory/assignment') ?>";
var saveAssignmentUrl   = "<?= site_url('inventory/assign/customer/save') ?>";
var cascadingUrl        = "<?= site_url('inventory/product-cascading') ?>";
var availableQtyUrl     = "<?= site_url('inventory/available-quantity') ?>";
var allocatedUrl        = "<?= site_url('inventory/allocated') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/assign-form.js'); ?>"></script>

<?php echo $this->endSection();?>
