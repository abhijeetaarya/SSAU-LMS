<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-file-invoice text-danger me-2"></i>Quotation Preview</h5>
        <div class="d-flex gap-2">
            <a href="<?= base_url('hp/quotation/download/' . $leadId) ?>" class="btn btn-sm btn-primary"><i class="fas fa-download me-1"></i> Download PDF</a>
            <a href="<?= base_url('hp/quotation/send/' . $leadId) ?>" class="btn btn-sm btn-success"><i class="fas fa-envelope me-1"></i> Send to Customer</a>
            <button class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText('<?= esc($approvalUrl) ?>'); toastr.success('Link copied!')">
                <i class="fas fa-link me-1"></i> Copy Approval Link
            </button>
            <a href="<?= base_url('hp/leads') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-4" style="max-width:800px;margin:0 auto">
            <?= view('Modules\Heatpump\Quotation\Views\pdf\quotation_content', ['lead' => $lead]) ?>
        </div>
    </div>
</div>

<?php echo $this->endSection(); ?>
