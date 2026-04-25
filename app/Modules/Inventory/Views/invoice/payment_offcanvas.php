<?php
    $inv         = $invoice ?? [];
    $orderId     = (int) ($inv['id'] ?? 0);
    $supplierId  = (int) ($inv['supplier_id'] ?? 0);
    $invProducts = $inv['products'] ?? [];
    $paymentList = $inv['payments'] ?? [];

    $subtotal    = (float) ($inv['invoice_amount'] ?? 0);
    $gstAmount   = (float) ($inv['gst_amount'] ?? 0);
    $totalAmount = (float) ($inv['total_amount'] ?? 0);
    $paidAmount  = (float) ($inv['paid_amount'] ?? 0);
    $balance     = $totalAmount - $paidAmount;

    $status      = $inv['payment_status'] ?? 'Unpaid';
    $badgeClass  = 'inv-badge-unpaid';
    if ($status === 'Paid') $badgeClass = 'inv-badge-paid';
    elseif ($status === 'Partial paid') $badgeClass = 'inv-badge-partial';
?>

<div class="offcanvas offcanvas-end" tabindex="-1" id="paymentOffcanvas" aria-labelledby="paymentOffcanvasLabel" style="width:580px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title" id="paymentOffcanvasLabel">
            <i class="fa fa-credit-card me-2"></i>Invoice Payment
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0" style="overflow-y:auto">

        <!-- Invoice Summary -->
        <div class="p-3 border-bottom" style="background:#f8fafc">
            <div class="row g-2">
                <div class="col-6">
                    <div class="inv-lbl">Supplier</div>
                    <div class="fw-bold" style="font-size:.85rem"><?php echo esc($inv['supplier_name'] ?? '-'); ?></div>
                </div>
                <div class="col-6">
                    <div class="inv-lbl">Invoice No</div>
                    <div class="fw-bold" style="font-size:.85rem"><?php echo esc($inv['invoice_no'] ?? '-'); ?></div>
                </div>
                <div class="col-4">
                    <div class="inv-lbl">Total</div>
                    <div class="fw-bold text-primary">$<?php echo number_format($totalAmount, 2); ?></div>
                </div>
                <div class="col-4">
                    <div class="inv-lbl">Paid</div>
                    <div class="fw-bold text-success" id="ocDispPaid">$<?php echo number_format($paidAmount, 2); ?></div>
                </div>
                <div class="col-4">
                    <div class="inv-lbl">Balance</div>
                    <div class="fw-bold <?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?>" id="ocDispBalance">$<?php echo number_format($balance, 2); ?></div>
                </div>
                <div class="col-12">
                    <span class="inv-badge <?php echo $badgeClass; ?>" id="ocDispStatus"><?php echo esc($status); ?></span>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="p-3 border-bottom">
            <h6 class="mb-2" style="font-size:.82rem; font-weight:600"><i class="fa fa-cubes me-1"></i>Products</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0" style="font-size:.78rem">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Brand</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($invProducts)): ?>
                        <tr><td colspan="4" class="text-center text-muted">No products</td></tr>
                        <?php else: ?>
                        <?php foreach ($invProducts as $p): ?>
                        <tr>
                            <td><?php echo esc($p['product_name'] ?? '-'); ?></td>
                            <td><?php echo esc($p['brand_name'] ?? '-'); ?></td>
                            <td class="text-center"><?php echo (int) ($p['quantity'] ?? 0); ?></td>
                            <td class="text-end">$<?php echo number_format(((int)($p['quantity'] ?? 0)) * ((float)($p['unit_price'] ?? 0)), 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment History -->
        <?php if (!empty($paymentList)): ?>
        <div class="p-3 border-bottom">
            <h6 class="mb-2" style="font-size:.82rem; font-weight:600"><i class="fa fa-history me-1"></i>Payment History</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0" style="font-size:.78rem">
                    <thead>
                        <tr>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paymentList as $pay): ?>
                        <tr data-payment-id="<?php echo esc($pay['id']); ?>">
                            <td class="fw-semibold">$<?php echo number_format((float)($pay['paid_amount'] ?? 0), 2); ?></td>
                            <td><?php echo esc($pay['payment_date'] ?? '-'); ?></td>
                            <td><?php echo esc($pay['payment_method'] ?? '-'); ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-outline-danger oc-btn-delete-payment"
                                        data-payment-id="<?php echo esc($pay['id']); ?>" data-order-id="<?php echo $orderId; ?>" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Add Payment Form -->
        <?php if ($balance > 0): ?>
        <div class="p-3">
            <h6 class="mb-3" style="font-size:.82rem; font-weight:600"><i class="fa fa-plus-circle me-1"></i>Add Payment</h6>
            <form id="ocPaymentForm" data-order-id="<?php echo $orderId; ?>" data-supplier-id="<?php echo $supplierId; ?>">
                <input type="hidden" name="invoice_id" value="<?php echo $orderId; ?>" />

                <div class="mb-2">
                    <label class="inv-lbl">Paid Amount <span class="text-danger">*</span></label>
                    <input type="number" name="paid_amount" class="form-control form-control-sm inv-input"
                           step="0.01" min="0.01" max="<?php echo $balance; ?>" placeholder="0.00" required />
                    <div class="invalid-feedback"></div>
                </div>
                <div class="mb-2">
                    <label class="inv-lbl">Payment Date <span class="text-danger">*</span></label>
                    <input type="text" name="payment_date" class="form-control form-control-sm inv-input oc-js-date"
                           placeholder="Select date" required />
                    <div class="invalid-feedback"></div>
                </div>
                <div class="mb-2">
                    <label class="inv-lbl">Payment Method <span class="text-danger">*</span></label>
                    <select name="payment_method" class="form-select form-select-sm inv-input oc-payment-method" required>
                        <option value="">--- Select ---</option>
                        <option value="Cash">Cash</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Credit card">Credit card</option>
                        <option value="Credit note">Credit note</option>
                        <option value="EFT">EFT</option>
                        <option value="STC Offset">STC Offset</option>
                    </select>
                    <div class="invalid-feedback"></div>
                </div>

                <!-- STC Balance Info -->
                <div class="d-none mb-2 p-2 rounded oc-stc-box" style="background:#fef9c3; border:1px solid #fde68a; font-size:.78rem">
                    <i class="fa fa-info-circle text-warning me-1"></i>
                    STC Balance: <strong class="oc-stc-value">Loading...</strong>
                </div>

                <div class="mb-2">
                    <label class="inv-lbl">Reference No</label>
                    <input type="text" name="reference_no" class="form-control form-control-sm inv-input" placeholder="Optional" />
                </div>

                <button type="submit" class="btn btn-sm btn-primary w-100 oc-btn-submit">
                    <i class="fa fa-plus me-1"></i> Add Payment
                </button>
            </form>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
(function () {
    'use strict';

    /* Init flatpickr for offcanvas date fields */
    if (typeof flatpickr !== 'undefined') {
        flatpickr('.oc-js-date', { dateFormat: 'Y-m-d', defaultDate: 'today', allowInput: true });
    }

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';

    /* STC toggle */
    $('.oc-payment-method').on('change', function () {
        var $form = $(this).closest('form');
        if ($(this).val() === 'STC Offset') {
            $form.find('.oc-stc-box').removeClass('d-none');
            var sid = $form.data('supplier-id');
            if (sid) {
                $.ajax({
                    url: "<?php echo site_url('inventory/invoice/supplier-balance'); ?>/" + sid,
                    type: 'GET',
                    dataType: 'json',
                    success: function (res) {
                        var bal = (res.error === 'No') ? '$' + (parseFloat(res.balance) || 0).toFixed(2) : 'N/A';
                        $form.find('.oc-stc-value').text(bal);
                    }
                });
            }
        } else {
            $form.find('.oc-stc-box').addClass('d-none');
        }
    });

    /* Submit payment */
    $('#ocPaymentForm').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn  = $form.find('.oc-btn-submit');
        var oid   = $form.data('order-id');

        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').html('');

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');

        var formData = new FormData(this);
        formData.append(csrfName, csrfHash);

        $.ajax({
            url: "<?php echo site_url('inventory/invoice'); ?>/" + oid + "/payment/store",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Payment added.', 'success');
                    setTimeout(function () { window.location.reload(); }, 800);
                } else {
                    if (res.errors) {
                        $.each(res.errors, function (field, msg) {
                            var $input = $form.find('[name="' + field + '"]');
                            if ($input.length) {
                                $input.addClass('is-invalid');
                                $input.siblings('.invalid-feedback').html(msg);
                            }
                        });
                    }
                    if (res.msg && typeof INV !== 'undefined') INV.toast(res.msg, 'error');
                }
            },
            error: function () {
                if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-plus me-1"></i> Add Payment');
            }
        });
    });

    /* Delete payment */
    $(document).on('click', '.oc-btn-delete-payment', function () {
        var $btn      = $(this);
        var paymentId = $btn.data('payment-id');
        var oid       = $btn.data('order-id');

        if (!confirm('Are you sure you want to delete this payment?')) return;

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        var data = {};
        data[csrfName] = csrfHash;

        $.ajax({
            url: "<?php echo site_url('inventory/invoice'); ?>/" + oid + "/payment/" + paymentId + "/delete",
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrfHash) csrfHash = res.csrfHash;
                if (res.error === 'No') {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Payment deleted.', 'success');
                    setTimeout(function () { window.location.reload(); }, 800);
                } else {
                    if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to delete.', 'error');
                    $btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                }
            },
            error: function () {
                if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
                $btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
            }
        });
    });

})();
</script>
