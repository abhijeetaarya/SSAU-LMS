<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<?php
    $inv         = $invoice_data ?? [];
    $orderId     = (int) ($inv['id'] ?? $id ?? 0);
    $supplierId  = (int) ($inv['supplier_id'] ?? 0);
    $invProducts = $inv['products'] ?? [];
    $paymentList = $payments ?? [];
    $invFiles    = $files ?? [];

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

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><?php echo esc($title); ?></h5>
                    <small class="text-muted">Invoice #<?php echo esc($inv['invoice_no'] ?? ''); ?></small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/invoice'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to Invoices
                    </a>
                </div>
            </div>

            <!-- Invoice Summary Card -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-info-circle"></i> Invoice Summary
                </div>
                <div class="inv-form-card-body">
                    <div class="row g-3">
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Supplier</div>
                            <div class="fw-bold"><?php echo esc($inv['supplier_name'] ?? '-'); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Invoice No</div>
                            <div class="fw-bold"><?php echo esc($inv['invoice_no'] ?? '-'); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Invoice Date</div>
                            <div class="fw-bold"><?php echo esc($inv['invoice_date'] ?? '-'); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Stock In Date</div>
                            <div class="fw-bold"><?php echo esc($inv['stock_in_date'] ?? '-'); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-1">
                            <div class="inv-lbl">Subtotal</div>
                            <div class="fw-bold">$<?php echo number_format($subtotal, 2); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-1">
                            <div class="inv-lbl">GST</div>
                            <div class="fw-bold">$<?php echo number_format($gstAmount, 2); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-1">
                            <div class="inv-lbl">Total</div>
                            <div class="fw-bold text-primary">$<?php echo number_format($totalAmount, 2); ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-1">
                            <div class="inv-lbl">Status</div>
                            <div><span class="inv-badge <?php echo $badgeClass; ?>" id="dispPaymentStatus"><?php echo esc($status); ?></span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Products Table (Read-only) -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-cubes"></i> Products
                </div>
                <div class="inv-form-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered mb-0 inv-table">
                            <thead>
                                <tr>
                                    <th style="width:30px">#</th>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-center">GST</th>
                                    <th class="text-end">Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($invProducts)): ?>
                                <tr><td colspan="9" class="text-center text-muted py-3">No products found.</td></tr>
                                <?php else: ?>
                                <?php foreach ($invProducts as $idx => $p): ?>
                                <?php
                                    $qty       = (int) ($p['quantity'] ?? 0);
                                    $unitPrice = (float) ($p['unit_price'] ?? 0);
                                    $lineTotal = $qty * $unitPrice;
                                ?>
                                <tr>
                                    <td class="text-center"><?php echo $idx + 1; ?></td>
                                    <td><?php echo esc($p['product_name'] ?? '-'); ?></td>
                                    <td><?php echo esc($p['brand_name'] ?? '-'); ?></td>
                                    <td><?php echo esc($p['size_name'] ?? '-'); ?></td>
                                    <td><?php echo esc($p['model_name'] ?? '-'); ?></td>
                                    <td class="text-center"><?php echo $qty; ?></td>
                                    <td class="text-end">$<?php echo number_format($unitPrice, 2); ?></td>
                                    <td class="text-center"><?php echo (!empty($p['gst']) && $p['gst'] == 1) ? '<span class="text-success">Yes</span>' : '<span class="text-muted">No</span>'; ?></td>
                                    <td class="text-end fw-semibold">$<?php echo number_format($lineTotal, 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
            <?php if (!empty($paymentList)): ?>
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-history"></i> Payment History
                </div>
                <div class="inv-form-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered mb-0 inv-table" id="paymentHistoryTable">
                            <thead>
                                <tr>
                                    <th style="width:30px">#</th>
                                    <th>Paid Amount</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Paid By</th>
                                    <th style="width:60px">Action</th>
                                </tr>
                            </thead>
                            <tbody id="paymentHistoryBody">
                                <?php foreach ($paymentList as $idx => $pay): ?>
                                <tr data-payment-id="<?php echo esc($pay['id']); ?>">
                                    <td class="text-center"><?php echo $idx + 1; ?></td>
                                    <td class="fw-semibold">$<?php echo number_format((float)($pay['paid_amount'] ?? 0), 2); ?></td>
                                    <td><?php echo esc($pay['payment_date'] ?? '-'); ?></td>
                                    <td><?php echo esc($pay['payment_method'] ?? '-'); ?></td>
                                    <td><?php echo esc($pay['added_by_name'] ?? '-'); ?></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-delete-payment"
                                                data-payment-id="<?php echo esc($pay['id']); ?>" title="Delete payment">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Payment Summary Strip -->
            <div class="inv-summary-strip">
                <div class="inv-summary-pill">
                    <span class="text-muted">Total Amount:</span>
                    <b>$<?php echo number_format($totalAmount, 2); ?></b>
                </div>
                <div class="inv-summary-pill">
                    <span class="text-muted">Paid:</span>
                    <b class="text-success" id="dispTotalPaid">$<?php echo number_format($paidAmount, 2); ?></b>
                </div>
                <div class="inv-summary-pill">
                    <span class="text-muted">Balance:</span>
                    <b class="<?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?>" id="dispBalance">$<?php echo number_format($balance, 2); ?></b>
                </div>
            </div>

            <!-- Add Payment Form -->
            <?php if ($balance > 0): ?>
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-plus-circle"></i> Add Payment
                </div>
                <div class="inv-form-card-body">
                    <form id="paymentForm">
                        <div class="row g-3">
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="inv-lbl">Amount to Pay</label>
                                <input type="text" class="form-control form-control-sm inv-input" value="$<?php echo number_format($balance, 2); ?>" readonly />
                            </div>
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="inv-lbl">Paid Amount <span class="text-danger">*</span></label>
                                <input type="number" name="paid_amount" id="paid_amount" class="form-control form-control-sm inv-input"
                                       step="0.01" min="0.01" max="<?php echo $balance; ?>" placeholder="0.00" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="inv-lbl">Balance</label>
                                <input type="text" id="dispNewBalance" class="form-control form-control-sm inv-input" value="$<?php echo number_format($balance, 2); ?>" readonly />
                            </div>
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="inv-lbl">Payment Date <span class="text-danger">*</span></label>
                                <input type="text" name="payment_date" id="payment_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="inv-lbl">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" id="payment_method" class="form-select form-select-sm inv-input" required>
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
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="inv-lbl">Reference No</label>
                                <input type="text" name="reference_no" id="reference_no" class="form-control form-control-sm inv-input"
                                       placeholder="Optional" />
                            </div>
                        </div>

                        <!-- STC Balance Info -->
                        <div class="d-none mt-3 p-2 rounded" id="stcBalanceBox" style="background:#fef9c3; border:1px solid #fde68a">
                            <i class="fa fa-info-circle text-warning me-1"></i>
                            Supplier STC Balance: <strong id="stcBalanceValue">Loading...</strong>
                        </div>

                        <div class="mt-3">
                            <button type="submit" id="btnAddPayment" class="btn btn-sm btn-primary">
                                <i class="fa fa-plus me-1"></i> Add Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.js");?>"></script>
<script src="<?php echo base_url('public/assets/js/inventory/core.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfHash = '<?php echo csrf_hash(); ?>';

    var orderId            = <?php echo (int) $orderId; ?>;
    var totalAmount        = <?php echo (float) $totalAmount; ?>;
    var currentBalance     = <?php echo (float) $balance; ?>;
    var supplierId         = <?php echo (int) $supplierId; ?>;

    var storePaymentUrl    = "<?php echo site_url('inventory/invoice/' . $orderId . '/payment/store'); ?>";
    var deletePaymentUrl   = "<?php echo site_url('inventory/invoice/' . $orderId . '/payment'); ?>";
    var supplierBalanceUrl = "<?php echo site_url('inventory/invoice/supplier-balance'); ?>";

    $(document).ready(function () {
        initDatePickers();
        initBalanceCalc();
        initStcToggle();
        initPaymentSubmit();
        initPaymentDelete();
    });

    /* ── Date Pickers ────────────────────────────── */
    function initDatePickers() {
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.js-date', { dateFormat: 'Y-m-d', defaultDate: 'today', allowInput: true });
        }
    }

    /* ── Auto-calc Balance ───────────────────────── */
    function initBalanceCalc() {
        $('#paid_amount').on('input', function () {
            var paid = parseFloat($(this).val()) || 0;
            var remaining = currentBalance - paid;
            if (remaining < 0) remaining = 0;
            $('#dispNewBalance').val('$' + remaining.toFixed(2));
        });
    }

    /* ── STC Offset Toggle ───────────────────────── */
    function initStcToggle() {
        $('#payment_method').on('change', function () {
            if ($(this).val() === 'STC Offset') {
                $('#stcBalanceBox').removeClass('d-none');
                if (supplierId) {
                    var data = {};
                    data[csrfName] = csrfHash;

                    $.ajax({
                        url: supplierBalanceUrl + '/' + supplierId,
                        type: 'GET',
                        dataType: 'json',
                        success: function (res) {
                            if (res.error === 'No') {
                                var bal = parseFloat(res.balance) || 0;
                                $('#stcBalanceValue').text('$' + bal.toFixed(2));
                            } else {
                                $('#stcBalanceValue').text('N/A');
                            }
                        },
                        error: function () {
                            $('#stcBalanceValue').text('N/A');
                        }
                    });
                }
            } else {
                $('#stcBalanceBox').addClass('d-none');
            }
        });
    }

    /* ── Add Payment Submit ──────────────────────── */
    function initPaymentSubmit() {
        $('#paymentForm').on('submit', function (e) {
            e.preventDefault();

            /* Clear errors */
            $('#paymentForm .is-invalid').removeClass('is-invalid');
            $('#paymentForm .invalid-feedback').html('');

            var $btn = $('#btnAddPayment');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');

            var formData = new FormData(this);
            formData.append(csrfName, csrfHash);

            $.ajax({
                url: storePaymentUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (res) {
                    if (res.csrfHash) csrfHash = res.csrfHash;

                    if (res.error === 'No') {
                        if (typeof INV !== 'undefined') INV.toast(res.msg || 'Payment added successfully.', 'success');
                        setTimeout(function () { window.location.reload(); }, 800);
                    } else {
                        if (res.errors) {
                            $.each(res.errors, function (field, msg) {
                                var $input = $('#paymentForm [name="' + field + '"]');
                                if ($input.length) {
                                    $input.addClass('is-invalid');
                                    $input.siblings('.invalid-feedback').html(msg);
                                }
                            });
                        }
                        if (res.msg) {
                            if (typeof INV !== 'undefined') INV.toast(res.msg, 'error');
                        }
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
    }

    /* ── Delete Payment ──────────────────────────── */
    function initPaymentDelete() {
        $(document).on('click', '.btn-delete-payment', function () {
            var $btn = $(this);
            var paymentId = $btn.data('payment-id');

            if (!confirm('Are you sure you want to delete this payment record?')) return;

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            var data = {};
            data[csrfName] = csrfHash;

            $.ajax({
                url: deletePaymentUrl + '/' + paymentId + '/delete',
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function (res) {
                    if (res.csrfHash) csrfHash = res.csrfHash;

                    if (res.error === 'No') {
                        if (typeof INV !== 'undefined') INV.toast(res.msg || 'Payment deleted.', 'success');
                        setTimeout(function () { window.location.reload(); }, 800);
                    } else {
                        if (typeof INV !== 'undefined') INV.toast(res.msg || 'Failed to delete payment.', 'error');
                        $btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                    }
                },
                error: function () {
                    if (typeof INV !== 'undefined') INV.toast('An error occurred.', 'error');
                    $btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                }
            });
        });
    }

})();
</script>

<?php echo $this->endSection();?>
