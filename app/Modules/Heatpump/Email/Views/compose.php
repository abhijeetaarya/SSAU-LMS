<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-envelope text-danger me-2"></i>Compose Email</h5>
        <a href="<?= base_url('hp/leads') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body" style="max-width:700px">
            <form id="emailForm" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="lead_id" value="<?= (int) $leadId ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">Template</label>
                    <select id="templateSelect" class="form-select form-select-sm">
                        <option value="">-- Select Template (Optional) --</option>
                        <?php foreach ($templates as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= esc($t['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">To <span class="text-danger">*</span></label>
                    <input type="email" name="to_email" class="form-control form-control-sm" value="<?= esc($lead['email'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">CC</label>
                    <input type="text" name="cc_email" class="form-control form-control-sm" placeholder="Comma separated emails">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Subject <span class="text-danger">*</span></label>
                    <input type="text" name="subject" id="emailSubject" class="form-control form-control-sm" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Body</label>
                    <textarea name="body" id="emailBody" class="form-control" rows="12"></textarea>
                </div>

                <div class="alert alert-light small">
                    <strong>Available placeholders:</strong> [[FIRST_NAME]], [[LAST_NAME]], [[CUSTOMER_NAME]], [[PHONE]], [[EMAIL]], [[ADDRESS]], [[SUBURB]], [[STATE]], [[POSTCODE]], [[LEAD_ID]], [[REF_NO]]
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary" id="btnSend">
                        <i class="fas fa-paper-plane me-1"></i> Send Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function(){
    // Load template into form
    $('#templateSelect').on('change', function() {
        const id = $(this).val();
        if (!id) return;
        $.getJSON('<?= site_url("hp/email/template/") ?>' + id, function(tpl) {
            if (tpl.subject_line) $('#emailSubject').val(tpl.subject_line);
            if (tpl.mail_body) $('#emailBody').val(tpl.mail_body);
        });
    });

    // Send
    $('#emailForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSend');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Sending...');

        $.post('<?= site_url("hp/email/send") ?>', $(this).serialize(), function(res) {
            $btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i> Send Email');
            if (res.error === 'No') {
                toastr.success(res.message);
                setTimeout(() => window.location.href = '<?= base_url("hp/leads") ?>', 1500);
            } else {
                toastr.error(res.message || 'Failed');
            }
        }).fail(function() {
            $btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i> Send Email');
            toastr.error('Request failed');
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
