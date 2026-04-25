<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $customerName = esc(trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')));
    $soldList     = $soldProducts ?? [];
    $assignList   = $assignments ?? [];
?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5 class="mb-0"><i class="fas fa-rotate-left me-2 text-warning"></i>Return Stock</h5>
            <small class="text-muted">Process stock returns for <?php echo $customerName; ?></small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Back to Allocated
            </a>
        </div>
    </div>

    <!-- Customer Info Card -->
    <?php if (!empty($customer)): ?>
    <div class="inv-customer-card">
        <div class="row g-2">
            <div class="col-12 col-md-4">
                <div class="cust-name"><?php echo $customerName ?: '-'; ?></div>
                <div class="cust-ref"><?php echo esc($customer['ref_no'] ?? '-'); ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="cust-detail"><i class="fas fa-phone me-1"></i><?php echo esc($customer['phone_no'] ?? '-'); ?></div>
            </div>
            <div class="col-6 col-md-5">
                <div class="cust-detail"><i class="fas fa-location-dot me-1"></i><?php echo esc($customer['address'] ?? '-'); ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- System Specification (Sold Products) -->
    <?php if (!empty($soldList)): ?>
    <div class="inv-form-card">
        <div class="inv-form-card-head">
            <i class="fas fa-clipboard-list me-1"></i> System Specification (Sold Products)
        </div>
        <div class="inv-form-card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 inv-product-rows">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Size</th>
                            <th>Model</th>
                            <th class="text-end">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($soldList as $sp): ?>
                        <tr>
                            <td><?php echo esc($sp['product_name'] ?? '-'); ?></td>
                            <td><?php echo esc($sp['brand'] ?? '-'); ?></td>
                            <td><?php echo esc($sp['size'] ?? '-'); ?></td>
                            <td><?php echo esc($sp['model'] ?? '-'); ?></td>
                            <td class="text-end"><?php echo esc($sp['qty'] ?? 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Return Form -->
    <form id="returnForm" autocomplete="off">
        <input type="hidden" name="id" value="<?php echo esc($id ?? ''); ?>" />
        <input type="hidden" name="lead_id" value="<?php echo esc($lead_id); ?>" />

        <?php if (!empty($assignList)): ?>
        <?php $rowIdx = 0; foreach ($assignList as $a): ?>
        <?php
            $assignId      = $a['id'] ?? '';
            $returnableQty = (int) ($a['returnable_qty'] ?? 0);
            $existingRets  = $a['returns'] ?? [];
        ?>

        <div class="inv-form-card">
            <!-- Product Header -->
            <div class="inv-form-card-head" style="background: #92400e;">
                <i class="fas fa-box me-1"></i>
                <?php echo esc($a['product_name'] ?? '-'); ?> &mdash;
                <?php echo esc($a['brand'] ?? ''); ?>
                <?php echo esc($a['size'] ?? ''); ?>
                <?php echo esc($a['model'] ?? ''); ?>
                <span class="ms-2 small">(Assigned: <?php echo esc($a['assigned'] ?? 0); ?>)</span>
            </div>
            <div class="inv-form-card-body p-0">

                <!-- Product info header row -->
                <div class="p-2" style="background-color: cornsilk;">
                    <div class="row g-2 small">
                        <div class="col-6 col-md-2"><strong>Product:</strong> <?php echo esc($a['product_name'] ?? '-'); ?></div>
                        <div class="col-6 col-md-2"><strong>Brand:</strong> <?php echo esc($a['brand'] ?? '-'); ?></div>
                        <div class="col-6 col-md-2"><strong>Size:</strong> <?php echo esc($a['size'] ?? '-'); ?></div>
                        <div class="col-6 col-md-2"><strong>Model:</strong> <?php echo esc($a['model'] ?? '-'); ?></div>
                        <div class="col-6 col-md-2"><strong>Assigned:</strong> <?php echo esc($a['assigned'] ?? 0); ?></div>
                        <div class="col-6 col-md-2"><strong>Returnable:</strong> <span class="fw-bold text-<?php echo $returnableQty > 0 ? 'success' : 'muted'; ?>"><?php echo $returnableQty; ?></span></div>
                    </div>
                </div>

                <!-- Existing Returns -->
                <?php if (!empty($existingRets)): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Receiver</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Condition</th>
                                <th>Remarks</th>
                                <th class="text-end">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($existingRets as $ret): ?>
                            <tr style="background-color: #fce4e4;">
                                <td><?php echo esc($ret['received_by'] ?? '-'); ?></td>
                                <td><?php echo esc($ret['received_date'] ?? '-'); ?></td>
                                <td><?php echo esc($ret['received_time'] ?? '-'); ?></td>
                                <td><?php echo esc($ret['return_reason'] ?? '-'); ?></td>
                                <td><?php echo esc($ret['condition'] ?? '-'); ?></td>
                                <td><small><?php echo esc($ret['remarks'] ?? '-'); ?></small></td>
                                <td class="text-end fw-semibold"><?php echo esc($ret['quantity'] ?? 0); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- New Return Row (if returnable qty > 0) -->
                <?php if ($returnableQty > 0): ?>
                <div class="p-3 border-top">
                    <h6 class="mb-2 text-warning"><i class="fas fa-plus-circle me-1"></i> New Return (Max: <?php echo $returnableQty; ?>)</h6>
                    <input type="hidden" name="return[<?php echo $rowIdx; ?>][assignment_id]" value="<?php echo esc($assignId); ?>" />
                    <div class="row g-3">
                        <div class="col-12 col-md-3">
                            <label class="inv-lbl">Return Received By <span class="text-danger">*</span></label>
                            <input type="text" name="return[<?php echo $rowIdx; ?>][received_by]"
                                   class="form-control form-control-sm inv-input"
                                   placeholder="Name of receiver"
                                   value="<?php echo esc($username ?? ''); ?>" />
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="inv-lbl">Date <span class="text-danger">*</span></label>
                            <input type="text" name="return[<?php echo $rowIdx; ?>][return_date]"
                                   class="form-control form-control-sm inv-input js-date"
                                   placeholder="Select date" />
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="inv-lbl">Time</label>
                            <input type="text" name="return[<?php echo $rowIdx; ?>][return_time]"
                                   class="form-control form-control-sm inv-input js-timepicker"
                                   placeholder="HH:mm" />
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="inv-lbl">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="return[<?php echo $rowIdx; ?>][qty]"
                                   class="form-control form-control-sm inv-input text-center return-qty-input"
                                   min="0" max="<?php echo $returnableQty; ?>" data-max="<?php echo $returnableQty; ?>" value="0" />
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="inv-lbl">Reason <span class="text-danger">*</span></label>
                            <select name="return[<?php echo $rowIdx; ?>][reason]" class="form-select form-select-sm inv-input">
                                <option value="">-- Select Reason --</option>
                                <option value="wrong_product">Wrong Product</option>
                                <option value="excess">Excess Stock</option>
                                <option value="damaged">Damaged</option>
                                <option value="defective">Defective</option>
                                <option value="customer_cancelled">Customer Cancelled</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="inv-lbl">Condition <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input type="radio" name="return[<?php echo $rowIdx; ?>][condition]" value="good"
                                           class="form-check-input" id="cond_good_<?php echo $rowIdx; ?>" checked />
                                    <label class="form-check-label" for="cond_good_<?php echo $rowIdx; ?>">
                                        <i class="fas fa-circle-check text-success me-1"></i> Good
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input type="radio" name="return[<?php echo $rowIdx; ?>][condition]" value="damaged"
                                           class="form-check-input" id="cond_dam_<?php echo $rowIdx; ?>" />
                                    <label class="form-check-label" for="cond_dam_<?php echo $rowIdx; ?>">
                                        <i class="fas fa-triangle-exclamation text-warning me-1"></i> Damaged
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input type="radio" name="return[<?php echo $rowIdx; ?>][condition]" value="defective"
                                           class="form-check-input" id="cond_def_<?php echo $rowIdx; ?>" />
                                    <label class="form-check-label" for="cond_def_<?php echo $rowIdx; ?>">
                                        <i class="fas fa-circle-xmark text-danger me-1"></i> Defective
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="inv-lbl">Remarks</label>
                            <textarea name="return[<?php echo $rowIdx; ?>][remarks]" class="form-control form-control-sm inv-input"
                                      rows="2" placeholder="Optional remarks"></textarea>
                        </div>
                    </div>
                </div>
                <?php $rowIdx++; endif; ?>

            </div>
        </div>

        <?php endforeach; ?>

        <!-- Submit -->
        <div class="text-end mb-3">
            <a href="<?php echo site_url('inventory/allocated'); ?>" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" id="btnSubmitReturn" class="btn btn-warning">
                <i class="fas fa-rotate-left me-1"></i> Submit Return
            </button>
        </div>

        <?php else: ?>
        <div class="inv-form-card">
            <div class="inv-form-card-body text-center py-4 text-muted">
                <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
                No assigned products found for this customer. Nothing to return.
            </div>
        </div>
        <?php endif; ?>

    </form>

</div>

<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var saveReturnUrl = "<?php echo site_url('inventory/return/save'); ?>";
    var allocatedUrl  = "<?php echo site_url('inventory/allocated'); ?>";

    $(document).ready(function () {
        // Init flatpickr
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.js-date', { dateFormat: 'Y-m-d', allowInput: true, defaultDate: 'today' });
        }

        // Init timepicker
        if ($.fn.timepicker) {
            $('.js-timepicker').timepicker({ timeFormat: 'HH:mm', interval: 15, dynamic: false, dropdown: true, scrollbar: true });
        }

        // Return Qty Validation
        $(document).on('input', '.return-qty-input', function () {
            var max = parseInt($(this).data('max')) || 0;
            var val = parseInt($(this).val()) || 0;
            if (val > max) {
                $(this).val(max);
                INV.toast('Maximum returnable quantity is ' + max, 'warning');
            }
            if (val < 0) $(this).val(0);
        });

        // Submit Return
        $('#returnForm').on('submit', function (e) {
            e.preventDefault();

            // Validate: at least one return qty > 0
            var hasReturn = false;
            $('.return-qty-input').each(function () {
                if (parseInt($(this).val()) > 0) hasReturn = true;
            });
            if (!hasReturn) {
                INV.toast('Please enter a return quantity for at least one product.', 'warning');
                return;
            }

            var $btn = $('#btnSubmitReturn');
            INV.btnLoading($btn, true);

            INV.postForm(saveReturnUrl, new FormData(this), {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Return processed successfully.', 'success');
                        setTimeout(function () { window.location.href = allocatedUrl; }, 1000);
                    } else {
                        INV.toast(res.msg || 'Failed to process return.', 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });
    });
})();
</script>

<?php echo $this->endSection();?>
