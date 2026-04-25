<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<?php $q = $arLeadInfo ?? []; ?>

<style>
.pageforprint {
    padding:0; box-shadow:0 2px 16px rgba(0,0,0,.1); box-sizing:border-box;
    width:210mm; min-height:297mm; margin:0 auto 24px; position:relative; background:#fff; overflow:hidden;
}
.q-toolbar {
    max-width:210mm; margin:0 auto 16px; display:flex; justify-content:space-between;
    align-items:center; flex-wrap:wrap; gap:8px;
}
.q-toolbar h5 { margin:0; font-weight:700; font-size:1rem; }
.flatpickr-calendar { z-index: 99999999 !important; }
.q-toolbar .btn { font-size:.8rem; border-radius:6px; }
@media (max-width:850px) { .pageforprint { width:100%; min-height:auto; box-shadow:none; margin-bottom:16px; } }
@media print {
    .q-toolbar,.layout-navbar,.layout-menu,.content-footer,.layout-overlay,.menu-mobile-toggler,.content-backdrop { display:none!important; }
    .layout-page,.content-wrapper,.container-xxl { padding:0!important; margin:0!important; max-width:none!important; }
    .pageforprint { box-shadow:none; margin:0; page-break-after:always; page-break-inside:avoid; }
    .pageforprint:last-child { page-break-after:avoid; }
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Toolbar -->
    <div class="q-toolbar">
        <div>
            <h5>Solar & Battery Proposal</h5>
            <small class="text-muted">Ref: <?= esc($q['quotation_no'] ?? '') ?> | <?= esc($q['quotation_sent_on'] ?? '') ?> | <?= esc($q['customer_name'] ?? '') ?></small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            $backUrl = site_url('quotation');
            $backLabel = 'Back to Quotations';
            if (strpos($referer, 'salesform') !== false) {
                $backUrl = site_url("salesform/{$lead_id}");
                $backLabel = 'Back to Salesform';
            }
            ?>
            <a href="<?= $backUrl ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> <?= $backLabel ?>
            </a>
            <a href="<?= site_url("quotation/download/{$lead_id}") ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="fas fa-download me-1"></i> Download PDF
            </a>
            <?php
            $isApproved  = (($q['quotation_approved'] ?? '') === 'Yes') || (($q['quotation_status'] ?? '') === 'approved');
            $currentRole = auth()->user()->getGroups()[0] ?? '';
            $canRevoke   = $isApproved && in_array($currentRole, ['superadmin', 'manager'], true);
            $canApprove  = !$isApproved && in_array($currentRole, ['superadmin', 'manager', 'admin', 'salesrep'], true);
            ?>
            <?php if ($isApproved): ?>
                <?php if ($canRevoke): ?>
                <button class="btn btn-danger btn-sm" id="revokeQuotBtn" data-lead="<?= $lead_id ?>">
                    <i class="fas fa-undo me-1"></i> Revoke Approval
                </button>
                <?php else: ?>
                <span class="btn btn-success btn-sm disabled"><i class="fas fa-check-circle me-1"></i> Approved</span>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($canApprove): ?>
                <button class="btn btn-success btn-sm" id="approveQuotBtn" data-lead="<?= $lead_id ?>">
                    <i class="fas fa-check-circle me-1"></i> Approve Manually
                </button>
                <?php endif; ?>
                <a href="<?= site_url("quotation/send/{$lead_id}") ?>" class="btn btn-outline-success btn-sm">
                    <i class="far fa-paper-plane me-1"></i> Send Quotation
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isApproved):
        $isManual   = (($q['customer_signature'] ?? '') === 'Manually');
        $approvedOn = !empty($q['quotation_approved_date']) ? date('d M Y', strtotime($q['quotation_approved_date'])) : '';
        $signerName = esc($q['name_to_printed'] ?? '');
    ?>
    <div style="max-width:210mm;margin:0 auto 12px;padding:10px 16px;border-radius:8px;font-size:.82rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;
        <?= $isManual ? 'background:#fefce8;border:1px solid #fde68a;color:#92400e' : 'background:#f0fdf4;border:1px solid #bbf7d0;color:#166534' ?>">
        <div style="display:flex;align-items:center;gap:8px;">
            <i class="fas <?= $isManual ? 'fa-user-check' : 'fa-signature' ?>" style="font-size:1rem;opacity:.7"></i>
            <div>
                <strong><?= $isManual ? 'Approved Manually' : 'Approved by Customer' ?></strong>
                <?php if ($signerName): ?>
                    <span style="opacity:.7"> &mdash; <?= $isManual ? 'by ' : '' ?><?= $signerName ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($approvedOn): ?>
        <div style="font-size:.75rem;opacity:.8"><i class="far fa-calendar-check me-1"></i><?= $approvedOn ?></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Quotation Pages -->
    <div class="q-pages-wrap">
        <?= $this->include('\Modules\Quotation\Views\template_2\cover_page') ?>
        <?= $this->include('\Modules\Quotation\Views\template_2\quote') ?>
        <?= $this->include('\Modules\Quotation\Views\template_2\payment_option') ?>
        <?= $this->include('\Modules\Quotation\Views\template_2\what_it_cover') ?>
        <?= $this->include('\Modules\Quotation\Views\template_2\what_next') ?>
        <?php if (!empty($tnc)): ?>
        <?= view('\Modules\Quotation\Views\template_2\tnc_page', ['arLeadInfo' => $arLeadInfo ?? $q, 'appConfig' => $appConfig, 'tnc' => $tnc]) ?>
        <?php endif; ?>
    </div>
</div>
<script>
$(function(){
    /* ── Approve Manually ── */
    $(document).on('click', '#approveQuotBtn', function(e){
        e.preventDefault();
        var leadId = $(this).data('lead');

        // Fetch systems first
        $.post("<?= site_url('salesform-api/approve_manually_systems') ?>", { lead_id: leadId }, function(resp){
            if (resp.error !== 'No') return;

            var systems = resp.systems || [];
            var sysCount = resp.count || 0;

            var sysHtml = '';
            if (sysCount > 1) {
                sysHtml = '<div class="mb-3"><label class="form-label small fw-semibold">Select System <span class="text-danger">*</span></label>';
                sysHtml += '<div class="d-flex flex-column gap-2">';
                systems.forEach(function(s){
                    sysHtml += '<label class="d-flex align-items-start gap-2 p-2 rounded-3" style="cursor:pointer;border:1.5px solid #e5e7eb;transition:all .15s">' +
                        '<input type="radio" name="qa_selected_system" value="' + s.sid + '" class="form-check-input mt-1" style="flex-shrink:0">' +
                        '<div><div class="fw-semibold" style="font-size:.84rem">System ' + s.sid + '</div>' +
                        '<div class="text-muted" style="font-size:.74rem">' + (s.summary || 'No products') + '</div></div></label>';
                });
                sysHtml += '</div><div class="text-danger small mt-1" id="err_qa_system"></div></div>';
            }

            $.confirm({
                title: '<i class="fas fa-check-circle text-success me-2"></i>Approve Manually',
                columnClass: 'col-md-5 col-lg-4',
                type: 'green',
                content:
                    sysHtml +
                    '<div class="mb-3">' +
                        '<label class="form-label small fw-semibold">Sale Date <span class="text-danger">*</span></label>' +
                        '<input type="text" class="form-control form-control-sm qa-sale-date" placeholder="Select date" autocomplete="off">' +
                        '<div class="text-danger small mt-1" id="err_qa_date"></div>' +
                    '</div>' +
                    '<div class="mb-2">' +
                        '<label class="form-label small fw-semibold">Remarks</label>' +
                        '<textarea class="form-control form-control-sm qa-remarks" rows="3" placeholder="Reason for manual approval (optional)"></textarea>' +
                    '</div>',
                onContentReady: function(){
                    this.$content.find('.qa-sale-date').flatpickr({
                        dateFormat: 'Y-m-d',
                        allowInput: true,
                        maxDate: 'today',
                        defaultDate: new Date()
                    });
                    this.$content.find('[name="qa_selected_system"]').on('change', function(){
                        $(this).closest('.d-flex').find('label').css('borderColor', '#e5e7eb');
                        $(this).closest('label').css('borderColor', '#059669');
                        $('#err_qa_system').text('');
                    });
                },
                buttons: {
                    approve: {
                        text: '<i class="fas fa-check me-1"></i>Approve',
                        btnClass: 'btn-success',
                        action: function(){
                            var jc = this;
                            var saleDate = jc.$content.find('.qa-sale-date').val().trim();
                            var remarks  = jc.$content.find('.qa-remarks').val().trim();
                            var selSys   = 0;

                            $('#err_qa_date').text('');
                            $('#err_qa_system').text('');

                            if (!saleDate) {
                                $('#err_qa_date').text('Sale date is required.');
                                return false;
                            }

                            if (sysCount > 1) {
                                selSys = parseInt(jc.$content.find('[name="qa_selected_system"]:checked').val() || 0);
                                if (!selSys) {
                                    $('#err_qa_system').text('Please select a system.');
                                    return false;
                                }
                            }

                            jc.buttons.approve.disable();
                            jc.buttons.approve.setText('<i class="fas fa-spinner fa-spin me-1"></i>Approving...');

                            $.post("<?= site_url('salesform-api/approve_manually') ?>", {
                                lead_id: leadId,
                                sale_date: saleDate,
                                selected_system: selSys,
                                remarks: remarks
                            }, function(resp){
                                if (resp.error === 'No') {
                                    show_success_alert(resp.message || 'Quotation approved.');
                                    jc.close();
                                    location.reload();
                                } else {
                                    show_error_alert(resp.message || 'Failed to approve.');
                                    jc.buttons.approve.enable();
                                    jc.buttons.approve.setText('<i class="fas fa-check me-1"></i>Approve');
                                }
                            }, 'json').fail(function(){
                                show_error_alert('Request failed.');
                                jc.buttons.approve.enable();
                                jc.buttons.approve.setText('<i class="fas fa-check me-1"></i>Approve');
                            });

                            return false;
                        }
                    },
                    cancel: { text: 'Cancel' }
                }
            });
        }, 'json');
    });

    /* ── Revoke Approval ── */
    $(document).on('click', '#revokeQuotBtn', function(e){
        e.preventDefault();
        var leadId = $(this).data('lead');

        $.confirm({
            title: '<i class="fas fa-undo text-danger me-2"></i>Revoke Quotation Approval',
            columnClass: 'col-md-5 col-lg-4',
            type: 'red',
            content:
                '<div class="alert alert-warning py-2 mb-3" style="font-size:.8rem">' +
                    '<i class="fas fa-exclamation-triangle me-1"></i>' +
                    'This will reset the quotation to unapproved status. The lead will be reopened and the customer signature will be cleared.' +
                '</div>' +
                '<div class="mb-2">' +
                    '<label class="form-label small fw-semibold">Reason <span class="text-danger">*</span></label>' +
                    '<textarea class="form-control form-control-sm rv-reason" rows="3" placeholder="Why is this approval being revoked?"></textarea>' +
                    '<div class="text-danger small mt-1" id="err_revoke_reason"></div>' +
                '</div>',
            buttons: {
                revoke: {
                    text: '<i class="fas fa-undo me-1"></i>Revoke Approval',
                    btnClass: 'btn-danger',
                    action: function(){
                        var jc = this;
                        var reason = jc.$content.find('.rv-reason').val().trim();
                        if(!reason){
                            $('#err_revoke_reason').text('Reason is required.');
                            return false;
                        }
                        jc.buttons.revoke.disable();
                        jc.buttons.revoke.setText('<i class="fas fa-spinner fa-spin me-1"></i>Revoking...');

                        $.post("<?= site_url('salesform-api/revoke_approval') ?>", {
                            lead_id: leadId,
                            reason: reason
                        }, function(resp){
                            if(resp.error === 'No'){
                                show_success_alert(resp.message || 'Approval revoked.');
                                jc.close();
                                location.reload();
                            } else {
                                show_error_alert(resp.message || 'Failed to revoke.');
                                jc.buttons.revoke.enable();
                                jc.buttons.revoke.setText('<i class="fas fa-undo me-1"></i>Revoke Approval');
                            }
                        }, 'json').fail(function(){
                            show_error_alert('Request failed.');
                            jc.buttons.revoke.enable();
                            jc.buttons.revoke.setText('<i class="fas fa-undo me-1"></i>Revoke Approval');
                        });
                        return false;
                    }
                },
                cancel: { text: 'Cancel' }
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
