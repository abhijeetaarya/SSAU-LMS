<?php
/**
 * Invoice Payment — Offcanvas partial (loaded via AppOffcanvas.open)
 * NOT a full page view — no extend/section. Just the HTML fragment.
 */

$inv         = $invoice ?? [];
$orderId     = $inv['id'] ?? 0;
$totalAmount = (float) ($inv['total_amount'] ?? 0);
$paidAmount  = (float) ($inv['paid_amount'] ?? 0);
$balance     = $totalAmount - $paidAmount;
$payments    = $inv['payments'] ?? [];
$supplierId  = (int) ($inv['supplier_id'] ?? 0);

$status     = $inv['payment_status'] ?? 'Unpaid';
$badgeClass = 'inv-badge-unpaid';
if ($status === 'Paid') $badgeClass = 'inv-badge-paid';
elseif ($status === 'Partial paid') $badgeClass = 'inv-badge-partial';

$supplierName = $inv['supplier']['name'] ?? $inv['supplier_name'] ?? '-';
?>

<!-- Invoice Summary -->
<div class="inv-customer-card mb-3">
    <div class="row g-2">
        <div class="col-6">
            <div class="inv-lbl">Invoice No</div>
            <div class="fw-bold"><?= esc($inv['invoice_no'] ?? '-') ?></div>
        </div>
        <div class="col-6">
            <div class="inv-lbl">Supplier</div>
            <div class="fw-bold"><?= esc($supplierName) ?></div>
        </div>
        <div class="col-4">
            <div class="inv-lbl">Total</div>
            <div class="fw-bold">$<?= number_format($totalAmount, 2) ?></div>
        </div>
        <div class="col-4">
            <div class="inv-lbl">Paid</div>
            <div class="fw-bold text-success" id="dispTotalPaid">$<?= number_format($paidAmount, 2) ?></div>
        </div>
        <div class="col-4">
            <div class="inv-lbl">Balance</div>
            <div class="fw-bold <?= $balance > 0 ? 'text-danger' : 'text-success' ?>" id="dispBalance">$<?= number_format($balance, 2) ?></div>
        </div>
        <div class="col-12">
            <div class="inv-lbl">Status</div>
            <span class="inv-badge <?= $badgeClass ?>" id="dispPaymentStatus"><?= esc($status) ?></span>
        </div>
    </div>
</div>

<!-- Payment History -->
<div class="inv-lbl mb-2"><i class="fa fa-history me-1"></i> Payment History</div>
<div class="table-responsive mb-3">
    <table class="table table-sm table-striped table-bordered mb-0 inv-table" id="paymentHistoryTable">
        <thead>
            <tr>
                <th style="width:30px">#</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Method</th>
                <th>By</th>
                <th style="width:50px"></th>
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
                            data-payment-id="<?= esc($pay['id']) ?>" title="Delete">
                        <i class="fa fa-trash"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<hr class="my-3">

<!-- Add Payment Form -->
<div class="inv-lbl mb-2"><i class="fa fa-plus-circle me-1"></i> Add Payment</div>
<form id="offcanvas_form" class="mb-3">
    <div class="row g-3">
        <div class="col-6">
            <label class="inv-lbl">Amount <span class="text-danger">*</span></label>
            <input type="number" name="paid_amount" class="form-control form-control-sm inv-input"
                   step="0.01" min="0.01" max="<?= number_format($balance, 2, '.', '') ?>" placeholder="0.00" required />
            <div class="invalid-feedback" data-field="paid_amount"></div>
        </div>
        <div class="col-6">
            <label class="inv-lbl">Date <span class="text-danger">*</span></label>
            <input type="text" name="payment_date" class="form-control form-control-sm inv-input js-date"
                   placeholder="Select date" required />
            <div class="invalid-feedback" data-field="payment_date"></div>
        </div>
        <div class="col-6">
            <label class="inv-lbl">Method <span class="text-danger">*</span></label>
            <select name="payment_method" id="payment_method" class="form-select form-select-sm inv-input" required>
                <option value="">--- Select ---</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Cash">Cash</option>
                <option value="Cheque">Cheque</option>
                <option value="STC Offset">STC Offset</option>
            </select>
            <div class="invalid-feedback" data-field="payment_method"></div>
        </div>
        <div class="col-6">
            <label class="inv-lbl">Next Payment Date</label>
            <input type="text" name="next_payment_date" class="form-control form-control-sm inv-input js-date"
                   placeholder="Optional" />
        </div>
    </div>

    <!-- STC Balance -->
    <div class="d-none mt-2 p-2 rounded" id="stcBalanceBox" style="background:#fef9c3; border:1px solid #fde68a">
        <i class="fa fa-info-circle me-1"></i>
        Supplier STC Balance: <strong id="stcBalanceValue">Loading...</strong>
    </div>
</form>

<script>
(function () {
    var orderId    = <?= (int) $orderId ?>;
    var supplierId = <?= (int) $supplierId ?>;
    var storeUrl   = "<?= site_url('inventory/invoice/' . $orderId . '/payment/store') ?>";
    var deleteUrl  = "<?= site_url('inventory/invoice/' . $orderId . '/payment') ?>";
    var balanceUrl = "<?= site_url('inventory/invoice/supplier-balance') ?>";

    // STC Balance toggle
    $('#payment_method').on('change', function () {
        if ($(this).val() === 'STC Offset') {
            $('#stcBalanceBox').removeClass('d-none');
            if (supplierId) {
                INV.post(balanceUrl + '/' + supplierId, {}, {
                    success: function (res) {
                        $('#stcBalanceValue').text(
                            res.error === 'No' ? INV.formatCurrency(res.balance || 0) : 'N/A'
                        );
                    }
                });
            }
        } else {
            $('#stcBalanceBox').addClass('d-none');
        }
    });

    // Delete Payment
    $(document).off('click.payDel').on('click.payDel', '.btn-delete-payment', function () {
        var paymentId = $(this).data('payment-id');
        INV.confirm('Delete this payment record?', function () {
            INV.post(deleteUrl + '/' + paymentId + '/delete', {}, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Deleted.', 'success');
                        // Re-open offcanvas to refresh data
                        AppOffcanvas.closeSilently();
                        setTimeout(function () {
                            openPaymentOffcanvas(orderId);
                        }, 300);
                    } else {
                        INV.toast(res.msg || 'Failed.', 'error');
                    }
                }
            });
        }, 'Delete Payment');
    });
})();

</script>
