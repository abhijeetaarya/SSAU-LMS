<style>
.pac-container { z-index: 20000 !important; }
</style>
<?php
$lead   = $lead ?? [];
$isEdit = !empty($lead);
$arInfo = $lead;
?>
<form id="hpLeadForm" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= esc($action ?? 'Add') ?>">
    <?php if ($isEdit): ?>
    <input type="hidden" name="id" value="<?= (int)$lead['id'] ?>">
    <?php endif; ?>

    <!-- Lead Information -->
    <div class="card mb-3">
        <div class="card-body">
            <h6 class="header-title text-uppercase fw-bold mb-3">Lead Information</h6>
            <div class="row">
                <?php if (! auth()->user()->inGroup('vendor', 'agent', 'salesrep')): ?>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="vendor_id" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($vendors ?? []) as $v): ?>
                            <option value="<?= (int)$v['id'] ?>" <?= ((int)($arInfo['vendor_id'] ?? 0) === (int)$v['id']) ? 'selected' : '' ?>><?= esc($v['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">Vendor</label>
                        <div class="invalid-feedback d-block" data-field="vendor_id"></div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (! auth()->user()->inGroup('agent', 'salesrep')): ?>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="rep_id" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($agents ?? []) as $a): ?>
                            <option value="<?= (int)$a['id'] ?>" <?= ((int)($arInfo['rep_id'] ?? 0) === (int)$a['id']) ? 'selected' : '' ?>><?= esc($a['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">Agent</label>
                        <div class="invalid-feedback d-block" data-field="rep_id"></div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="create_date" value="<?= esc($arInfo['create_date'] ?? '') ?>" class="form-control form-control-sm js-date" placeholder="Create date">
                        <label class="form-label">Create Date</label>
                        <div class="invalid-feedback d-block" data-field="create_date"></div>
                    </div>
                </div>
                <?php if (! auth()->user()->inGroup('vendor', 'agent')): ?>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="lead_source" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($leadSources ?? []) as $ls): ?>
                            <option value="<?= (int)$ls['id'] ?>" <?= ((int)($arInfo['lead_source'] ?? 0) === (int)$ls['id']) ? 'selected' : '' ?>><?= esc($ls['source']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">Lead Source</label>
                        <div class="invalid-feedback d-block" data-field="lead_source"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="lead_sub_source" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($leadSubSources ?? []) as $ss): ?>
                            <option value="<?= (int)$ss['id'] ?>" <?= ((int)($arInfo['lead_sub_source'] ?? 0) === (int)$ss['id']) ? 'selected' : '' ?>><?= esc($ss['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">Lead Sub Source</label>
                        <div class="invalid-feedback d-block" data-field="lead_sub_source"></div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="lead_cat" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($leadTypes ?? []) as $lt): ?>
                            <option value="<?= esc($lt['name']) ?>" <?= (($arInfo['lead_cat'] ?? '') === $lt['name']) ? 'selected' : '' ?>><?= esc($lt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">Lead Type</label>
                        <div class="invalid-feedback d-block" data-field="lead_cat"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="lead_appointment" class="form-control form-control-sm">
                            <option value="Appointment" <?= (($arInfo['lead_appointment'] ?? '') === 'Appointment') ? 'selected' : '' ?>>Appointment</option>
                            <option value="Lead" <?= (($arInfo['lead_appointment'] ?? 'Lead') === 'Lead') ? 'selected' : '' ?>>Lead</option>
                        </select>
                        <label class="form-label">Lead/Appt</label>
                        <div class="invalid-feedback d-block" data-field="lead_appointment"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Customer Information -->
    <div class="card mb-3">
        <div class="card-body">
            <h6 class="header-title text-uppercase fw-bold mb-3">Customer Information</h6>
            <div class="row">
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="title" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($titles ?? []) as $t): ?>
                            <option value="<?= esc($t['name']) ?>" <?= (($arInfo['title'] ?? '') === $t['name']) ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">Title</label>
                        <div class="invalid-feedback d-block" data-field="title"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="first_name" value="<?= esc($arInfo['first_name'] ?? '') ?>" class="form-control form-control-sm" placeholder="First name">
                        <label class="form-label">First Name</label>
                        <div class="invalid-feedback d-block" data-field="first_name"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="last_name" value="<?= esc($arInfo['last_name'] ?? '') ?>" class="form-control form-control-sm" placeholder="Last name">
                        <label class="form-label">Last Name</label>
                        <div class="invalid-feedback d-block" data-field="last_name"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="phone_no" value="<?= esc($arInfo['phone_no'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="Phone No.">
                        <label class="form-label">Phone No.</label>
                        <div class="invalid-feedback d-block" data-field="phone_no"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="mobile_no" value="<?= esc($arInfo['mobile_no'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="Mobile No.">
                        <label class="form-label">Mobile No.</label>
                        <div class="invalid-feedback d-block" data-field="mobile_no"></div>
                    </div>
                </div>
                <div class="col-sm-5">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="address" value="<?= esc($arInfo['address'] ?? '') ?>" class="form-control form-control-sm js-address" placeholder="Address" autocomplete="off">
                        <label class="form-label">Address</label>
                        <div class="invalid-feedback d-block" data-field="address"></div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="suburb" value="<?= esc($arInfo['suburb'] ?? '') ?>" class="form-control form-control-sm" placeholder="Suburb">
                        <label class="form-label">Suburb</label>
                        <div class="invalid-feedback d-block" data-field="suburb"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <select name="state" class="form-control form-control-sm">
                            <option value="">Select from list</option>
                            <?php foreach (($states ?? []) as $s): ?>
                            <option value="<?= esc($s['name']) ?>" <?= (($arInfo['state'] ?? '') === $s['name']) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label">State</label>
                        <div class="invalid-feedback d-block" data-field="state"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="postcode" value="<?= esc($arInfo['postcode'] ?? '') ?>" class="form-control form-control-sm only-number" placeholder="Postcode">
                        <label class="form-label">Postcode</label>
                        <div class="invalid-feedback d-block" data-field="postcode"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="email" value="<?= esc($arInfo['email'] ?? '') ?>" class="form-control form-control-sm" placeholder="Email">
                        <label class="form-label">Email</label>
                        <div class="invalid-feedback d-block" data-field="email"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Interaction Detail -->
    <div class="card mb-3">
        <div class="card-body">
            <h6 class="header-title text-uppercase fw-bold mb-3">Interaction Detail</h6>
            <div class="row">
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="interaction_date" value="<?= esc($arInfo['interaction_date'] ?? '') ?>" class="form-control form-control-sm js-date" placeholder="Interaction date">
                        <label class="form-label">Interaction Date</label>
                        <div class="invalid-feedback d-block" data-field="interaction_date"></div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" name="interaction_time" value="<?= esc($arInfo['interaction_time'] ?? '') ?>" class="form-control form-control-sm js-time" placeholder="Interaction time">
                        <label class="form-label">Interaction Time</label>
                        <div class="invalid-feedback d-block" data-field="interaction_time"></div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-floating form-floating-outline mb-3">
                        <textarea name="remarks" class="form-control h-px-75" placeholder="Comments here..."><?= esc($arInfo['remarks'] ?? '') ?></textarea>
                        <label class="form-label">Remarks</label>
                        <div class="invalid-feedback d-block" data-field="remarks"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
        <button type="submit" class="btn btn-sm btn-primary">
            <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update' : 'Save' ?>
        </button>
    </div>
</form>
