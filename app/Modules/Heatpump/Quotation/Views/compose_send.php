<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-envelope text-danger me-2"></i>Send Quotation</h5>
        <a href="<?= base_url('hp/quotation/' . $leadId) ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Preview</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body" style="max-width:700px">
            <form id="sendQuotationForm" autocomplete="off">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-bold">To</label>
                    <input type="email" name="to_email" class="form-control" value="<?= esc($lead['email'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Subject</label>
                    <input type="text" name="subject" class="form-control" value="Your Heatpump Quotation - <?= esc(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? '')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Message</label>
                    <textarea name="body" class="form-control" rows="8">Dear <?= esc($lead['first_name'] ?? 'Customer') ?>,

Thank you for your interest. Please find attached your heatpump quotation.

You can also view and approve your quotation online:
<?= esc($approvalUrl) ?>

If you have any questions, please don't hesitate to contact us.

Kind regards,
<?= esc($lead['vendor_name'] ?? '') ?></textarea>
                </div>
                <div class="alert alert-info small">
                    <i class="fas fa-paperclip me-1"></i> The quotation PDF will be automatically attached to this email.
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary" id="btnSend">
                        <i class="fas fa-paper-plane me-1"></i> Send Quotation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$('#sendQuotationForm').on('submit', function(e){
    e.preventDefault();
    const $btn = $('#btnSend');
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Sending...');

    $.post("<?= site_url('hp/quotation/send/' . $leadId) ?>", $(this).serialize(), function(res){
        $btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i> Send Quotation');
        if (res.error === 'No') {
            toastr.success(res.message);
            setTimeout(() => window.location.href = "<?= base_url('hp/leads') ?>", 1500);
        } else {
            toastr.error(res.message || 'Failed to send');
        }
    }).fail(function(){
        $btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i> Send Quotation');
        toastr.error('Request failed');
    });
});
</script>

<?php echo $this->endSection(); ?>
