<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<?php
    $inv         = $invoice ?? [];
    $orderId     = $inv['id'] ?? 0;
    $totalAmount = (float) ($inv['total_amount'] ?? 0);
    $paidAmount  = (float) ($inv['paid_amount'] ?? 0);
    $balance     = $totalAmount - $paidAmount;
    $payments    = $inv['payments'] ?? [];

    $status     = $inv['payment_status'] ?? 'Unpaid';
    $badgeClass = 'inv-badge-unpaid';
    if ($status === 'Paid') $badgeClass = 'inv-badge-paid';
    elseif ($status === 'Partial paid') $badgeClass = 'inv-badge-partial';
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">
            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><?= esc($title) ?></h5>
                    <small class="text-muted">Invoice #<?= esc($inv['invoice_no'] ?? '') ?></small>
                </div>
                <div>
                    <a href="<?= site_url('inventory/invoice') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to List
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
                            <div class="inv-lbl">Invoice No</div>
                            <div class="fw-bold"><?= esc($inv['invoice_no'] ?? '-') ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Supplier</div>
                            <div class="fw-bold"><?= esc($inv['supplier_name'] ?? '-') ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Total Amount</div>
                            <div class="fw-bold">$<?= number_format($totalAmount, 2) ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Paid</div>
                            <div class="fw-bold text-success" id="dispTotalPaid">$<?= number_format($paidAmount, 2) ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Balance</div>
                            <div class="fw-bold <?= $balance > 0 ? 'text-danger' : 'text-success' ?>" id="dispBalance">$<?= number_format($balance, 2) ?></div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <div class="inv-lbl">Status</div>
                            <div><span class="inv-badge <?= $badgeClass ?>" id="dispPaymentStatus"><?= esc($status) ?></span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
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
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Added By</th>
                                    <th style="width:60px">Action</th>
                                </tr>
                            </thead>
                            <tbody id="paymentHistoryBody">
                                <?php if (empty($payments)): ?>
                                <tr id="noPaymentsRow">
                                    <td colspan="6" class="text-center text-muted py-3">No payments recorded yet.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($payments as $idx => $pay): ?>
                                <tr data-payment-id="<?= esc($pay['id']) ?>">
                                    <td><?= $idx + 1 ?></td>
                                    <td><?= esc($pay['payment_date'] ?? '-') ?></td>
                                    <td class="fw-semibold">$<?= number_format((float)($pay['paid_amount'] ?? 0), 2) ?></td>
                                    <td><?= esc($pay['payment_method'] ?? '-') ?></td>
                                    <td><?= esc($pay['added_by_name'] ?? '-') ?></td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-delete-payment"
                                                data-payment-id="<?= esc($pay['id']) ?>" title="Delete payment">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add Payment Form -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-plus-circle"></i> Add Payment
                </div>
                <div class="inv-form-card-body">
                    <form id="paymentForm">
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label class="inv-lbl">Amount <span class="text-danger">*</span></label>
                                <input type="number" name="paid_amount" id="paid_amount" class="form-control form-control-sm inv-input"
                                       step="0.01" min="0.01" placeholder="0.00" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="inv-lbl">Payment Date <span class="text-danger">*</span></label>
                                <input type="text" name="payment_date" id="payment_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="inv-lbl">Method <span class="text-danger">*</span></label>
                                <select name="payment_method" id="payment_method" class="form-select form-select-sm inv-input" required>
                                    <option value="">--- Select ---</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="STC Offset">STC Offset</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="inv-lbl">Next Payment Date</label>
                                <input type="text" name="next_payment_date" id="next_payment_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Optional" />
                            </div>
                        </div>

                        <!-- STC Balance -->
                        <div class="d-none mt-2 p-2 rounded" id="stcBalanceBox" style="background:#fef9c3; border:1px solid #fde68a">
                            <i class="fa fa-info-circle me-1"></i>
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
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script>
(function () {
    'use strict';

    var orderId           = <?= (int) $orderId ?>;
    var totalAmount       = <?= (float) $totalAmount ?>;
    var supplierId        = <?= (int) ($inv['supplier_id'] ?? 0) ?>;
    var storePaymentUrl   = "<?= site_url('inventory/invoice/' . $orderId . '/payment/store') ?>";
    var deletePaymentUrl  = "<?= site_url('inventory/invoice/' . $orderId . '/payment') ?>";
    var supplierBalanceUrl = "<?= site_url('inventory/invoice/supplier-balance') ?>";

    $(document).ready(function () {
        // Init date pickers
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#payment_date', { dateFormat: 'Y-m-d', defaultDate: 'today' });
            flatpickr('#next_payment_date', { dateFormat: 'Y-m-d' });
        }

        // STC Balance toggle
        $('#payment_method').on('change', function () {
            if ($(this).val() === 'STC Offset') {
                $('#stcBalanceBox').removeClass('d-none');
                if (supplierId) {
                    INV.post(supplierBalanceUrl + '/' + supplierId, {}, {
                        success: function (res) {
                            if (res.error === 'No') {
                                $('#stcBalanceValue').text(INV.formatCurrency(res.balance || 0));
                            } else {
                                $('#stcBalanceValue').text('N/A');
                            }
                        }
                    });
                }
            } else {
                $('#stcBalanceBox').addClass('d-none');
            }
        });

        // Add Payment submit
        $('#paymentForm').on('submit', function (e) {
            e.preventDefault();
            INV.clearErrors();

            var $btn = $('#btnAddPayment');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);

            INV.postForm(storePaymentUrl, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Payment added.', 'success');
                        setTimeout(function () { window.location.reload(); }, 800);
                    } else {
                        if (res.errors) INV.showErrors(res.errors);
                        if (res.msg) INV.toast(res.msg, 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });

        // Delete Payment
        $(document).on('click', '.btn-delete-payment', function () {
            var paymentId = $(this).data('payment-id');

            INV.confirm('Are you sure you want to delete this payment record?', function () {
                INV.post(deletePaymentUrl + '/' + paymentId + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast(res.msg || 'Payment deleted.', 'success');
                            setTimeout(function () { window.location.reload(); }, 800);
                        } else {
                            INV.toast(res.msg || 'Failed to delete payment.', 'error');
                        }
                    }
                });
            }, 'Delete Payment');
        });
    });

})();
</script>

<?php echo $this->endSection();?>
