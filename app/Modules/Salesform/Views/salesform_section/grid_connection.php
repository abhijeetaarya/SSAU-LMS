<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div class="mb-3" id="grid_connection">
<div class="card border shadow-sm">
    <div class="sf-section-header">
        <div class="sf-section-title">Grid Connection & Thank You Email</div>
    </div>
    <div class="card-body sf-fields">

        <!-- Row 1 -->
        <div class="sf-row-4">
            <div class="sf-field">
                <label>Service order No.</label>
                <input type="text" name="service_order_no" value="<?= esc($arInfo['service_order_no'] ?? '') ?>" class="form-control form-control-sm">
                <div class="invalid-feedback d-block" data-field="service_order_no"></div>
            </div>
            <div class="sf-field">
                <label>Applied date</label>
                <input type="text" name="grid_applied_date" value="<?= esc($arInfo['grid_applied_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
                <div class="invalid-feedback d-block" data-field="grid_applied_date"></div>
            </div>
            <div class="sf-field">
                <label>Completed date</label>
                <input type="text" name="grid_completed_date" value="<?= esc($arInfo['grid_completed_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
                <div class="invalid-feedback d-block" data-field="grid_completed_date"></div>
            </div>
            <div class="sf-field">
                <label>Retailer rejection?</label>
                <select name="retailer_rejection_received" class="form-select form-select-sm">
                    <option value="">-- Select --</option>
                    <option value="Yes" <?= (($arInfo['retailer_rejection_received'] ?? '') === 'Yes') ? 'selected' : '' ?>>Yes</option>
                    <option value="No" <?= (($arInfo['retailer_rejection_received'] ?? '') === 'No') ? 'selected' : '' ?>>No</option>
                </select>
                <div class="invalid-feedback d-block" data-field="retailer_rejection_received"></div>
            </div>
        </div>

        <!-- Row 2 -->
        <div class="sf-row-4">
            <div class="sf-field">
                <label>Rejection comment</label>
                <input type="text" name="rejection_comment" value="<?= esc($arInfo['rejection_comment'] ?? '') ?>" class="form-control form-control-sm">
                <div class="invalid-feedback d-block" data-field="rejection_comment"></div>
            </div>
            <div class="sf-field">
                <label>Confirmation email uploaded?</label>
                <select name="confirmation_email_uploaded" class="form-select form-select-sm">
                    <option value="">-- Select --</option>
                    <option value="Yes" <?= (($arInfo['confirmation_email_uploaded'] ?? '') === 'Yes') ? 'selected' : '' ?>>Yes</option>
                    <option value="No" <?= (($arInfo['confirmation_email_uploaded'] ?? '') === 'No') ? 'selected' : '' ?>>No</option>
                </select>
                <div class="invalid-feedback d-block" data-field="confirmation_email_uploaded"></div>
            </div>
            <div class="sf-field">
                <label>Thank you docs sent</label>
                <input type="text" name="thanku_doc_sent_date" value="<?= esc($arInfo['thanku_doc_sent_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
                <div class="invalid-feedback d-block" data-field="thanku_doc_sent_date"></div>
            </div>
            <div class="sf-field">
                <label>Install paperwork received</label>
                <input type="text" name="install_paper_rec_date" value="<?= esc($arInfo['install_paper_rec_date'] ?? '') ?>" class="form-control form-control-sm js-date" autocomplete="off">
                <div class="invalid-feedback d-block" data-field="install_paper_rec_date"></div>
            </div>
        </div>

    </div>
</div>
</div>
</div>
