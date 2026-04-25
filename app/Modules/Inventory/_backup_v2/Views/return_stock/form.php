<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5><?= esc($title) ?></h5>
        </div>
        <div>
            <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left me-1"></i> Back to Allocated
            </a>
        </div>
    </div>

    <!-- Customer Info Card -->
    <?php if (!empty($customer)): ?>
    <div class="inv-customer-card">
        <div class="row g-2">
            <div class="col-12 col-md-6">
                <div class="cust-name"><?= esc($customerName ?: '-') ?></div>
                <div class="cust-ref"><?= esc($customer['ref_no'] ?? '-') ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="cust-detail"><i class="fa fa-phone me-1"></i> <?= esc($customer['phone_no'] ?? '-') ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="cust-detail"><i class="fa fa-map-marker me-1"></i> <?= esc($customer['address'] ?? '-') ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Installation Detail -->
    <?php if (!empty($installation)): ?>
    <div class="inv-form-card">
        <div class="inv-form-card-head">
            <i class="fa fa-wrench"></i> Installation Detail
        </div>
        <div class="inv-form-card-body">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="inv-lbl">Installer</div>
                    <div class="fw-semibold"><?= esc($installation['installer_name'] ?? '-') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="inv-lbl">Install Date</div>
                    <div class="fw-semibold"><?= esc($installation['install_date'] ?? '-') ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Return Form -->
    <form id="returnForm">
        <input type="hidden" name="lead_id" value="<?= esc($leadId) ?>" />

        <!-- Assignments Table -->
        <div class="inv-form-card">
            <div class="inv-form-card-head">
                <i class="fa fa-cubes"></i> Assigned Products
            </div>
            <div class="inv-form-card-body p-0">
                <?php if (!empty($assignments)): ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 inv-table inv-table-responsive">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Brand</th>
                                <th>Size</th>
                                <th>Model</th>
                                <th class="text-end">Assigned</th>
                                <th class="text-end">Returned</th>
                                <th class="text-end">Returnable</th>
                                <th style="width:100px">Return Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($assignments as $a): ?>
                            <?php
                                $alreadyReturned = (int)($a['total_returned'] ?? 0);
                                $returnable      = (int)($a['returnable_qty'] ?? 0);
                            ?>
                            <tr>
                                <td data-label="Product"><?= esc($a['product_name'] ?? '-') ?></td>
                                <td data-label="Brand"><?= esc($a['brand_name'] ?? '-') ?></td>
                                <td data-label="Size"><?= esc($a['size_name'] ?? '-') ?></td>
                                <td data-label="Model"><?= esc($a['model_name'] ?? '-') ?></td>
                                <td data-label="Assigned" class="text-end"><?= esc($a['assigned'] ?? 0) ?></td>
                                <td data-label="Returned" class="text-end"><?= $alreadyReturned ?></td>
                                <td data-label="Returnable" class="text-end fw-semibold"><?= $returnable ?></td>
                                <td data-label="Return Qty">
                                    <input type="hidden" name="assignment_id_<?= $i ?>" value="<?= esc($a['id']) ?>" />
                                    <input type="number"
                                           name="return_qty_<?= $i ?>"
                                           class="form-control form-control-sm inv-input return-qty-input"
                                           min="0" max="<?= $returnable ?>" value="0"
                                           data-max="<?= $returnable ?>"
                                           <?= $returnable <= 0 ? 'disabled' : '' ?> />
                                </td>
                            </tr>
                            <?php $i++; endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-muted text-center py-4">No assigned products found for this customer.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Return Details -->
        <?php if (!empty($assignments)): ?>
        <div class="inv-form-card">
            <div class="inv-form-card-head">
                <i class="fa fa-clipboard"></i> Return Details
            </div>
            <div class="inv-form-card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="inv-lbl">Received By <span class="text-danger">*</span></label>
                        <input type="text" name="received_by" id="receivedBy" class="form-control form-control-sm inv-input"
                               placeholder="Name of person receiving" required />
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="inv-lbl">Date <span class="text-danger">*</span></label>
                        <input type="text" name="received_date" id="receivedDate" class="form-control form-control-sm inv-input js-date"
                               placeholder="Select date" required />
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="inv-lbl">Time <span class="text-danger">*</span></label>
                        <input type="text" name="received_time" id="receivedTime" class="form-control form-control-sm inv-input js-timepicker"
                               placeholder="Select time" required />
                    </div>
                    <div class="col-12">
                        <label class="inv-lbl">Remarks</label>
                        <textarea name="remarks" id="remarks" class="form-control form-control-sm inv-input" rows="2"
                                  placeholder="Optional remarks"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="text-end mb-3">
            <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" id="btnSubmitReturn" class="btn btn-warning">
                <i class="fa fa-undo me-1"></i> Return Stock
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
var saveReturnUrl = "<?= site_url('inventory/return/save') ?>";
var allocatedUrl  = "<?= site_url('inventory/allocated') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/return-stock.js'); ?>"></script>

<?php echo $this->endSection();?>
