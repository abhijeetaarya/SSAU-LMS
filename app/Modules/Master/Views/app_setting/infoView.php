<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('app-setting') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-cog text-primary me-1"></i> <?= esc($arInfo->company_name ?? 'Application') ?> &mdash; Settings
        </h5>
    </div>

    <?= form_open_multipart('app-setting/update-info', 'id="form_data"') ?>
    <input type="hidden" name="id" value="<?= $arInfo->id ?>">
    <input type="hidden" name="action" value="Edit">

    <div class="card">
        <div class="card-body p-0">
            <ul class="nav nav-tabs px-3 pt-3" role="tablist">
                <li class="nav-item">
                    <button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-company">
                        <i class="fas fa-building me-1"></i> Company Info
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-account">
                        <i class="fas fa-landmark me-1"></i> Account Info
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-social">
                        <i class="fas fa-share-alt me-1"></i> Social Media
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-other">
                        <i class="fas fa-sliders-h me-1"></i> Other Info
                    </button>
                </li>
            </ul>

            <div class="tab-content p-3">

                <!-- ═══ Company Info ═══ -->
                <div class="tab-pane fade show active" id="tab-company">
                    <?php $openSolarEnabled = (($arInfo->opensolar_integrated ?? 'No') === 'Yes'); ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Company Name</label>
                            <input type="text" name="company_name" value="<?= esc($arInfo->company_name) ?>" class="form-control form-control-sm" placeholder="Company name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Alias Name</label>
                            <input type="text" name="alias_name" value="<?= esc($arInfo->alias_name) ?>" class="form-control form-control-sm" placeholder="Alias name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Address</label>
                            <input type="text" name="address" value="<?= esc($arInfo->address) ?>" class="form-control form-control-sm" placeholder="Address">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Phone No.</label>
                            <input type="text" name="phone_no" value="<?= esc($arInfo->phone_no) ?>" class="form-control form-control-sm onlynumber" placeholder="Phone No.">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Mobile No.</label>
                            <input type="text" name="mobile_no" value="<?= esc($arInfo->mobile_no) ?>" class="form-control form-control-sm onlynumber" placeholder="Mobile No.">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Email</label>
                            <input type="text" name="email" value="<?= esc($arInfo->email) ?>" class="form-control form-control-sm" placeholder="Email">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Admin Email</label>
                            <input type="text" name="admin_email" value="<?= esc($arInfo->admin_email) ?>" class="form-control form-control-sm" placeholder="Admin email">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Account Email</label>
                            <input type="text" name="account_email" value="<?= esc($arInfo->account_email) ?>" class="form-control form-control-sm" placeholder="Account email">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Installer Email</label>
                            <input type="text" name="installer_email" value="<?= esc($arInfo->installer_email) ?>" class="form-control form-control-sm" placeholder="Installer email">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Website URL</label>
                            <input type="text" name="website" value="<?= esc($arInfo->website) ?>" class="form-control form-control-sm" placeholder="Website URL">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">ABN</label>
                            <input type="text" name="abn" value="<?= esc($arInfo->abn) ?>" class="form-control form-control-sm" placeholder="ABN">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Logo</label>
                            <input type="file" name="logo_url" class="form-control form-control-sm">
                            <?php if (!empty($arInfo->logo_url)): ?>
                            <img src="<?= esc($arInfo->logo_url) ?>" width="120" class="mt-2 rounded border p-1">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ═══ Account Info ═══ -->
                <div class="tab-pane fade" id="tab-account">
                    <h6 class="fw-bold text-muted mb-3"><i class="fas fa-calculator me-1"></i> Rates & Tax</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Residential GST</label>
                            <input type="text" name="residential_gst" value="<?= esc($arInfo->residential_gst) ?>" class="form-control form-control-sm" placeholder="Residential GST">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Commercial GST</label>
                            <input type="text" name="commercial_gst" value="<?= esc($arInfo->commercial_gst) ?>" class="form-control form-control-sm" placeholder="Commercial GST">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Currency</label>
                            <input type="text" name="currency" value="<?= esc($arInfo->currency) ?>" class="form-control form-control-sm" placeholder="Currency">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">PV STC Rate</label>
                            <input type="text" name="stc_rate" value="<?= esc($arInfo->stc_rate) ?>" class="form-control form-control-sm" placeholder="STC rate">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">BTY STC Rate</label>
                            <input type="text" name="battery_stc_rate" value="<?= esc($arInfo->battery_stc_rate) ?>" class="form-control form-control-sm" placeholder="BTY STC rate">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Finance Surcharge</label>
                            <input type="text" name="finance_surcharge" value="<?= esc($arInfo->finance_surcharge) ?>" class="form-control form-control-sm" placeholder="Finance surcharge">
                        </div>
                    </div>
                    <h6 class="fw-bold text-muted mb-3 mt-4"><i class="fas fa-university me-1"></i> Bank Details</h6>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Bank Name</label>
                            <input type="text" name="bank" value="<?= esc($arInfo->bank) ?>" class="form-control form-control-sm" placeholder="Bank name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Account No.</label>
                            <input type="text" name="acc_no" value="<?= esc($arInfo->acc_no) ?>" class="form-control form-control-sm" placeholder="Account No.">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Account Name</label>
                            <input type="text" name="acc_name" value="<?= esc($arInfo->acc_nam) ?>" class="form-control form-control-sm" placeholder="Account name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">BSB</label>
                            <input type="text" name="bsb" value="<?= esc($arInfo->bsb) ?>" class="form-control form-control-sm" placeholder="BSB">
                        </div>
                    </div>
                </div>

                <!-- ═══ Social Media ═══ -->
                <div class="tab-pane fade" id="tab-social">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium"><i class="fab fa-facebook text-primary me-1"></i> Facebook</label>
                            <input type="text" name="fb_link" value="<?= esc($arInfo->fb_link) ?>" class="form-control form-control-sm" placeholder="Facebook link">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium"><i class="fab fa-twitter text-info me-1"></i> Twitter</label>
                            <input type="text" name="t_link" value="<?= esc($arInfo->t_link) ?>" class="form-control form-control-sm" placeholder="Twitter link">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium"><i class="fab fa-linkedin text-primary me-1"></i> LinkedIn</label>
                            <input type="text" name="l_link" value="<?= esc($arInfo->l_link) ?>" class="form-control form-control-sm" placeholder="LinkedIn link">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium"><i class="fab fa-instagram text-danger me-1"></i> Instagram</label>
                            <input type="text" name="i_link" value="<?= esc($arInfo->i_link) ?>" class="form-control form-control-sm" placeholder="Instagram link">
                        </div>
                    </div>
                </div>

                <!-- ═══ Other Info ═══ -->
                <div class="tab-pane fade" id="tab-other">
                    <h6 class="fw-bold text-muted mb-3"><i class="fas fa-phone-alt me-1"></i> Validation</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Phone No. Length</label>
                            <input type="text" name="pno_length" value="<?= esc($arInfo->pno_length) ?>" class="form-control form-control-sm onlynumber" placeholder="Phone No. length">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Mobile No. Length</label>
                            <input type="text" name="mno_length" value="<?= esc($arInfo->mno_length) ?>" class="form-control form-control-sm onlynumber" placeholder="Mobile No. length">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">OpenSolar Integration</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input type="radio" name="opensolar_integrated" value="Yes" class="form-check-input js-opensolar-toggle" <?= $openSolarEnabled ? 'checked' : '' ?>>
                                    <label class="form-check-label">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input type="radio" name="opensolar_integrated" value="No" class="form-check-input js-opensolar-toggle" <?= !$openSolarEnabled ? 'checked' : '' ?>>
                                    <label class="form-check-label">No</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 js-opensolar-fields" style="<?= $openSolarEnabled ? '' : 'display:none;' ?>">
                            <label class="form-label fw-medium">OpenSolar Org ID</label>
                            <input type="text" name="opensolar_orgid" value="<?= esc($arInfo->opensolar_orgid) ?>" class="form-control form-control-sm onlynumber" placeholder="Org ID">
                        </div>
                        <div class="col-md-4 js-opensolar-fields" style="<?= $openSolarEnabled ? '' : 'display:none;' ?>">
                            <label class="form-label fw-medium">OpenSolar Token</label>
                            <textarea name="opensolar_token" class="form-control form-control-sm" rows="2" placeholder="OpenSolar token"><?= esc($arInfo->opensolar_token) ?></textarea>
                        </div>
                    </div>

                    <?php
                        $googleSolarEnabled = ($arInfo->google_solar_api_enabled ?? (!empty($arInfo->google_solar_api_key) ? 'Yes' : 'No')) === 'Yes';
                    ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Pylon Integration</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input type="radio" name="pylon_integrated" value="Yes" class="form-check-input" <?= ($arInfo->pylon_integrated ?? '') === 'Yes' ? 'checked' : '' ?>>
                                    <label class="form-check-label">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input type="radio" name="pylon_integrated" value="No" class="form-check-input" <?= ($arInfo->pylon_integrated ?? 'No') === 'No' ? 'checked' : '' ?>>
                                    <label class="form-check-label">No</label>
                                </div>
                            </div>
                            <small class="text-muted mt-1 d-block">Credentials managed in <a href="<?= site_url('master-setting/integration') ?>">Integrations</a></small>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Design Panel Layout</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input type="radio" name="design_panel_layout" value="Yes" class="form-check-input" <?= ($arInfo->design_panel_layout ?? '') === 'Yes' ? 'checked' : '' ?>>
                                    <label class="form-check-label">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input type="radio" name="design_panel_layout" value="No" class="form-check-input" <?= ($arInfo->design_panel_layout ?? 'No') === 'No' ? 'checked' : '' ?>>
                                    <label class="form-check-label">No</label>
                                </div>
                            </div>
                            <small class="text-muted mt-1 d-block">Enable Google Maps panel designer on salesform</small>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Google Solar API</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input type="radio" name="google_solar_api_enabled" value="Yes" class="form-check-input js-google-solar-toggle" <?= $googleSolarEnabled ? 'checked' : '' ?>>
                                    <label class="form-check-label">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input type="radio" name="google_solar_api_enabled" value="No" class="form-check-input js-google-solar-toggle" <?= !$googleSolarEnabled ? 'checked' : '' ?>>
                                    <label class="form-check-label">No</label>
                                </div>
                            </div>
                            <small class="text-muted mt-1 d-block">Controls Solar ROI in salesform and quotation.</small>
                        </div>
                        <div class="col-md-4 js-google-solar-key-wrap" style="<?= $googleSolarEnabled ? '' : 'display:none;' ?>">
                            <label class="form-label fw-medium">Google Solar API Key</label>
                            <input type="text" name="google_solar_api_key" class="form-control form-control-sm" value="<?= esc($arInfo->google_solar_api_key ?? '') ?>" placeholder="AIza...">
                            <small class="text-muted mt-1 d-block">For Solar ROI on quotations. Enable Solar API in Google Cloud Console.</small>
                        </div>
                    </div>

                    <h6 class="fw-bold text-muted mb-3 mt-4"><i class="fas fa-cloud me-1"></i> File Storage (S3)</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Bucket Name</label>
                            <input type="text" name="s3_bucket" value="<?= esc($arInfo->s3_bucket) ?>" class="form-control form-control-sm" placeholder="Bucket name">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">Region</label>
                            <input type="text" name="s3_region" value="<?= esc($arInfo->s3_region) ?>" class="form-control form-control-sm" placeholder="Region">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Access Key</label>
                            <input type="text" name="s3_key" value="<?= esc($arInfo->s3_key) ?>" class="form-control form-control-sm" placeholder="Access key">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-medium">Secret Key</label>
                            <input type="text" name="s3_secret" value="<?= esc($arInfo->s3_secret) ?>" class="form-control form-control-sm" placeholder="Secret key">
                        </div>
                    </div>

                    <h6 class="fw-bold text-muted mb-3 mt-4"><i class="fas fa-envelope me-1"></i> SMTP Configuration</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">SMTP Username</label>
                            <input type="text" name="smtp_username" value="<?= esc($arInfo->smtp_username) ?>" class="form-control form-control-sm" placeholder="SMTP username">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">SMTP Password</label>
                            <input type="text" name="smtp_password" value="<?= esc($arInfo->smtp_password) ?>" class="form-control form-control-sm" placeholder="SMTP password">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-medium">SMTP Port</label>
                            <input type="text" name="smtp_port" value="<?= esc($arInfo->smtp_port) ?>" class="form-control form-control-sm" placeholder="Port">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">SMTP Host</label>
                            <input type="text" name="smtp_host" value="<?= esc($arInfo->smtp_host) ?>" class="form-control form-control-sm" placeholder="Host">
                        </div>
                    </div>

                    <h6 class="fw-bold text-muted mb-3 mt-4"><i class="fas fa-cogs me-1"></i> Miscellaneous</h6>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Quotation Validity (days)</label>
                            <input type="text" name="quote_valid_days" value="<?= esc($arInfo->quote_valid_days ?? 14) ?>" class="form-control form-control-sm" placeholder="Days">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Salesform Lock (Concurrent Edit)</label>
                            <select name="salesform_lock_enabled" class="form-select form-select-sm">
                                <option value="0" <?= (($arInfo->salesform_lock_enabled ?? 0) == 0) ? 'selected' : '' ?>>Disabled</option>
                                <option value="1" <?= (($arInfo->salesform_lock_enabled ?? 0) == 1) ? 'selected' : '' ?>>Enabled</option>
                            </select>
                            <small class="text-muted">Prevents two users editing same salesform simultaneously.</small>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="card-footer text-center bg-light py-3">
            <button type="submit" id="btnSubmit" class="btn btn-primary waves-effect">
                <i class="fas fa-save me-1"></i> Save Changes
            </button>
            <a href="<?= base_url('app-setting') ?>" class="btn btn-outline-secondary waves-effect ms-2">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <?= form_close() ?>

</div>

<script>
$(function(){
    function toggleOpenSolarFields(){
        var enabled = $('input[name="opensolar_integrated"]:checked').val() === 'Yes';
        $('.js-opensolar-fields').toggle(enabled);
    }

    function toggleGoogleSolarKey(){
        var enabled = $('input[name="google_solar_api_enabled"]:checked').val() === 'Yes';
        $('.js-google-solar-key-wrap').toggle(enabled);
    }

    $(document).on('change', '.js-opensolar-toggle', toggleOpenSolarFields);
    $(document).on('change', '.js-google-solar-toggle', toggleGoogleSolarKey);
    toggleOpenSolarFields();
    toggleGoogleSolarKey();

    $('#form_data').on('submit', function(e){
        e.preventDefault();
        appFormSubmit({
            form: '#form_data',
            button: '#btnSubmit',
            onSuccess: function(resp){
                $.alert({
                    title: 'Success',
                    content: resp.message || 'Application info updated successfully.',
                    type: 'green',
                    buttons: {
                        ok: function(){
                            window.location.href = '<?= base_url("app-setting") ?>';
                        }
                    }
                });
            }
        });
    });
});
</script>

<?php echo $this->endSection();?>
