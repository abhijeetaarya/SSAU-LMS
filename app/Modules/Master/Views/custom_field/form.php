<?php echo $this->extend('template/index');?>
<?= $this->section('content'); ?>

<?php
$isEdit    = !empty($field);
$moduleKey = $module['module_key'] ?? '';
$contexts  = (new \Modules\Master\Config\CustomFields())->contexts;
$contextLabel = $contexts[$moduleKey]['label'] ?? 'Stage';
$selectedType = old('type', $field['type'] ?? 'text');
$hasOptions   = in_array($selectedType, ['select','radio','checkbox']);
?>

<style>
/* Stepper */
.cf-stepper {
    display:flex; gap:0; margin-bottom:1.5rem;
    background:#fff; border-radius:10px; overflow:hidden;
    border:1px solid #e5e7eb; box-shadow:0 1px 3px rgba(0,0,0,.04);
}
.cf-step {
    flex:1; text-align:center; padding:16px 12px; position:relative; cursor:pointer;
    background:#f8fafc; border-right:1px solid #e5e7eb;
    transition: all .2s; user-select:none;
}
.cf-step:last-child { border-right:0; }
.cf-step .step-num {
    width:30px; height:30px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;
    font-size:.8rem; font-weight:700; background:#e5e7eb; color:#667085; margin-bottom:6px; transition: all .2s;
}
.cf-step .step-label { font-size:.78rem; font-weight:600; color:#667085; display:block; transition: color .2s; }
.cf-step.active { background:#fff; box-shadow:inset 0 -3px 0 #696cff; }
.cf-step.active .step-num { background:#696cff; color:#fff; box-shadow:0 2px 8px rgba(105,108,255,.3); }
.cf-step.active .step-label { color:#696cff; }
.cf-step.done { background:#f0fdf4; }
.cf-step.done .step-num { background:#12b76a; color:#fff; }
.cf-step.done .step-label { color:#027a48; }
.cf-step:hover:not(.active) { background:#f0f1ff; }

/* Panels */
.cf-panel { display:none; }
.cf-panel.active { display:block; animation: cfFadeIn .25s ease; }
@keyframes cfFadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }

/* Cards inside panels */
.cf-panel .card { border-radius:10px; border:1px solid #e5e7eb; box-shadow:0 1px 3px rgba(0,0,0,.04); }
.cf-panel .card-header { border-bottom:1px solid #f0f0f0; }
.cf-panel .card-body { padding:1.25rem; }

/* Footer nav */
.cf-footer {
    display:flex; justify-content:space-between; align-items:center;
    margin-top:1.5rem; padding:16px 20px;
    background:#fff; border-radius:10px; border:1px solid #e5e7eb;
    box-shadow:0 1px 3px rgba(0,0,0,.04);
}

/* Toggle switches alignment */
.cf-panel .form-check.form-switch {
    padding:10px 0 10px 2.8em;
    border:1px solid #f0f0f0; border-radius:8px;
    background:#fafbfc; transition: background .15s;
}
.cf-panel .form-check.form-switch:has(input:checked) { background:#f0fdf4; border-color:#a6f4c5; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= site_url('custom-fields?module=' . $moduleKey); ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-<?= $isEdit ? 'pencil-alt' : 'plus-circle' ?> text-primary me-1"></i>
            <?= $isEdit ? 'Edit' : 'Add' ?> Custom Field
            <small class="text-muted fw-normal ms-1">&mdash; <?= esc($module['module_label']); ?></small>
        </h5>
    </div>

    <?php if (session('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-1"></i> <?= esc(session('error')) ?>
            <?php if (session('errors')): ?>
            <ul class="mb-0 mt-1">
                <?php foreach (session('errors') as $err): ?>
                <li><?= esc($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-1"></i> <?= esc(session('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('custom-fields/save'); ?>" method="post" id="cfWizardForm">
        <?= csrf_field(); ?>
        <input type="hidden" name="id" value="<?= $field['id'] ?? '' ?>">
        <input type="hidden" name="module_id" value="<?= $module['id'] ?>">
        <input type="hidden" name="module_key" value="<?= esc($moduleKey) ?>">

        <!-- ═══ Stepper ═══ -->
        <div class="cf-stepper" id="cfStepper">
            <div class="cf-step active" data-step="1">
                <span class="step-num">1</span>
                <span class="step-label"><i class="fas fa-info-circle me-1"></i>Field Details</span>
            </div>
            <div class="cf-step" data-step="2">
                <span class="step-num">2</span>
                <span class="step-label"><i class="fas fa-list-ul me-1"></i>Options</span>
            </div>
            <div class="cf-step" data-step="3">
                <span class="step-num">3</span>
                <span class="step-label"><i class="fas fa-toggle-on me-1"></i>Settings</span>
            </div>
            <div class="cf-step" data-step="4">
                <span class="step-num">4</span>
                <span class="step-label"><i class="fas fa-cogs me-1"></i>Advanced</span>
            </div>
        </div>

        <!-- ═══ Step 1: Field Details ═══ -->
        <div class="cf-panel active" data-panel="1">
            <div class="card">
                <div class="card-header py-2 bg-light">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2 text-muted"></i>Field Details</h6>
                </div>
                <div class="card-body mt-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Label <span class="text-danger">*</span></label>
                            <input type="text" name="label" id="field_label" class="form-control form-control-sm"
                                   value="<?= esc(old('label', $field['label'] ?? '')) ?>" required placeholder="e.g. Roof Type">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Internal Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="field_name" class="form-control form-control-sm"
                                   value="<?= esc(old('name', $field['name'] ?? '')) ?>" required placeholder="e.g. roof_type">
                            <small class="text-muted">Snake_case. Auto-generated from label.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Type <span class="text-danger">*</span></label>
                            <select name="type" id="fieldType" class="form-select form-select-sm" required>
                                <?php
                                $types = ['text','textarea','number','select','radio','checkbox','date','datetime','file','signature','terms','location','json_table'];
                                foreach ($types as $t): ?>
                                <option value="<?= $t ?>" <?= $selectedType == $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4" id="placeholderWrap">
                            <label class="form-label fw-medium">Placeholder</label>
                            <input type="text" name="placeholder" class="form-control form-control-sm"
                                   value="<?= esc(old('placeholder', $field['placeholder'] ?? '')) ?>" placeholder="Placeholder text">
                        </div>
                        <div class="col-md-4" id="termsWrap" style="display:none;">
                            <label class="form-label fw-medium">Terms Content</label>
                            <textarea name="terms_content" class="form-control form-control-sm" rows="3"
                                      placeholder="Terms & conditions text..."><?= esc($field['placeholder'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control form-control-sm"
                                   value="<?= esc(old('sort_order', $field['sort_order'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium"><?= esc($contextLabel) ?></label>
                            <?php if (!empty($stageOptions)): ?>
                            <select name="stage_id" class="form-select form-select-sm">
                                <option value="">-- All <?= esc($contextLabel) ?> --</option>
                                <?php
                                $selectedStageId = $field['stage_id'] ?? '';
                                foreach ($stageOptions as $opt):
                                    $sel = ($selectedStageId !== '' && (string) $selectedStageId === (string) $opt['id']) ? 'selected' : '';
                                ?>
                                <option value="<?= esc($opt['id']) ?>" <?= $sel ?>><?= esc($opt['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Leave blank to show for all <?= strtolower($contextLabel) ?>s.</small>
                            <?php else: ?>
                            <input type="text" name="stage_id" class="form-control form-control-sm"
                                   value="<?= esc($field['stage_id'] ?? '') ?>">
                            <small class="text-muted">Enter ID manually.</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ Step 2: Options ═══ -->
        <div class="cf-panel" data-panel="2">
            <div class="card">
                <div class="card-header py-2 bg-light d-flex align-items-center justify-content-between">
                    <h6 class="mb-0"><i class="fas fa-list-ul me-2 text-muted"></i>Options <small class="text-muted fw-normal">(for select, radio, checkbox)</small></h6>
                    <button type="button" class="btn btn-sm btn-outline-primary waves-effect" id="add-option-row">
                        <i class="fas fa-plus me-1"></i> Add Option
                    </button>
                </div>
                <div class="card-body">
                    <div id="noOptionsMsg" class="text-center py-5 text-muted" style="display:<?= $hasOptions ? 'none' : '' ?>;">
                        <i class="fas fa-list-ul fa-2x d-block mb-3 opacity-25"></i>
                        <p class="mb-1">Options are only needed for <strong>select</strong>, <strong>radio</strong>, or <strong>checkbox</strong> types.</p>
                        <small>Change the type in Step 1 if needed, or click <strong>Next</strong> to skip.</small>
                    </div>
                    <div id="optionsArea" style="display:<?= $hasOptions ? '' : 'none' ?>;">
                        <div class="row g-2 mt-2">
                            <div class="col-5"><small class="text-muted fw-bold">Label</small></div>
                            <div class="col-5"><small class="text-muted fw-bold">Value</small></div>
                            <div class="col-2"></div>
                        </div>
                        <div id="options-wrapper">
                            <?php if (!empty($options)): ?>
                                <?php foreach ($options as $opt): ?>
                                <div class="row g-2 mb-2 option-row align-items-center">
                                    <div class="col-5">
                                        <input type="text" name="option_label[]" class="form-control form-control-sm option-label"
                                               value="<?= esc($opt['option_label']) ?>" placeholder="Label">
                                    </div>
                                    <div class="col-5">
                                        <input type="text" name="option_value[]" class="form-control form-control-sm option-value"
                                               value="<?= esc($opt['option_value']) ?>" placeholder="Value">
                                    </div>
                                    <div class="col-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger waves-effect remove-option w-100"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="row g-2 mb-2 option-row align-items-center">
                                    <div class="col-5"><input type="text" name="option_label[]" class="form-control form-control-sm option-label" placeholder="Label"></div>
                                    <div class="col-5"><input type="text" name="option_value[]" class="form-control form-control-sm option-value" placeholder="Value"></div>
                                    <div class="col-2"><button type="button" class="btn btn-sm btn-outline-danger waves-effect remove-option w-100"><i class="fas fa-times"></i></button></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted">Value auto-generates from label in snake_case.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ Step 3: Settings ═══ -->
        <div class="cf-panel" data-panel="3">
            <div class="card mb-3">
                <div class="card-header py-2 bg-light">
                    <h6 class="mb-0"><i class="fas fa-toggle-on me-2 text-muted"></i>Flags & Visibility</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3 mt-3">
                        <div class="col-md-4 col-sm-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" name="is_required" value="1" id="sw_required"
                                       <?= !empty($field['is_required']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="sw_required">
                                    <i class="fas fa-asterisk text-danger me-1" style="font-size:.55rem;vertical-align:super;"></i>Required
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" name="is_multiple" value="1" id="sw_multiple"
                                       <?= !empty($field['is_multiple']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="sw_multiple">
                                    <i class="fas fa-layer-group text-info me-1" style="font-size:.7rem;"></i>Allow Multiple
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" name="status" value="1" id="sw_active"
                                       <?= (!isset($field['status']) || $field['status']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="sw_active">
                                    <i class="fas fa-check-circle text-success me-1" style="font-size:.7rem;"></i>Active
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" name="show_in_customer_portal" value="1" id="sw_portal"
                                       <?= !empty($field['show_in_customer_portal']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="sw_portal">
                                    <i class="fas fa-user text-primary me-1" style="font-size:.7rem;"></i>Show to Customer
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" name="show_in_mobile" value="1" id="sw_mobile"
                                       <?= (!isset($field['show_in_mobile']) || $field['show_in_mobile']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="sw_mobile">
                                    <i class="fas fa-mobile-alt text-secondary me-1" style="font-size:.7rem;"></i>Show in Mobile
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header py-2 bg-light">
                    <h6 class="mb-0"><i class="fas fa-calendar-alt me-2 text-muted"></i>Effective Period</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3 mt-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">From Date</label>
                            <input type="date" name="effective_from_date" class="form-control form-control-sm"
                                   value="<?= esc($field['effective_from_date'] ?? '') ?>">
                            <small class="text-muted">Leave empty to apply for all records.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">To Date</label>
                            <input type="date" name="effective_to_date" class="form-control form-control-sm"
                                   value="<?= esc($field['effective_to_date'] ?? '') ?>">
                            <small class="text-muted">Optional. For time-limited fields.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ Step 4: Advanced ═══ -->
        <div class="cf-panel" data-panel="4">
            <div class="card mb-3">
                <div class="card-header py-2 bg-light">
                    <h6 class="mb-0"><i class="fas fa-code-branch me-2 text-muted"></i>Conditional Visibility</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3 mt-3">
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Show when field:</label>
                            <select name="condition_field_id" class="form-select form-select-sm">
                                <option value="">-- Always Visible --</option>
                                <?php if (!empty($availableFields)): ?>
                                    <?php foreach ($availableFields as $af): ?>
                                    <?php $selected = (!empty($conditions[0]['condition_field_id']) && $conditions[0]['condition_field_id'] == $af['id']) ? 'selected' : ''; ?>
                                    <option value="<?= $af['id'] ?>" <?= $selected ?>><?= esc($af['label']) ?> (<?= esc($af['name']) ?>)</option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Operator</label>
                            <?php $condOp = $conditions[0]['operator'] ?? '=='; ?>
                            <select name="condition_operator" class="form-select form-select-sm">
                                <option value="">-- None --</option>
                                <option value="==" <?= $condOp == '==' ? 'selected' : '' ?>>Equals</option>
                                <option value="!=" <?= $condOp == '!=' ? 'selected' : '' ?>>Not Equals</option>
                                <option value="in" <?= $condOp == 'in' ? 'selected' : '' ?>>In (comma separated)</option>
                                <option value="not_in" <?= $condOp == 'not_in' ? 'selected' : '' ?>>Not In</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Compare Value</label>
                            <input type="hidden" name="condition_value" id="condition_value_hidden"
                                   value="<?= !empty($conditions[0]['compare_value']) ? esc($conditions[0]['compare_value']) : '' ?>">
                            <div id="condition_value_wrap"></div>
                            <div class="form-text" id="condition_value_hint" style="display:none;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header py-2 bg-light">
                    <h6 class="mb-0"><i class="fas fa-exclamation-triangle me-2 text-muted"></i>Validation Messages <small class="text-muted fw-normal">(optional)</small></h6>
                </div>
                <div class="card-body">
                    <div class="row g-3 mt-3">
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Required</label>
                            <input type="text" class="form-control form-control-sm" name="error_required"
                                   value="<?= esc($field['error_required'] ?? '') ?>" placeholder="The {field} field is required.">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Invalid value</label>
                            <input type="text" class="form-control form-control-sm" name="error_invalid"
                                   value="<?= esc($field['error_invalid'] ?? '') ?>" placeholder="Please enter a valid {field}.">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">In list</label>
                            <input type="text" class="form-control form-control-sm" name="error_in_list"
                                   value="<?= esc($field['error_in_list'] ?? '') ?>" placeholder="Please select a valid {field}.">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Numeric</label>
                            <input type="text" class="form-control form-control-sm" name="error_numeric"
                                   value="<?= esc($field['error_numeric'] ?? '') ?>" placeholder="{field} must be a number.">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Date</label>
                            <input type="text" class="form-control form-control-sm" name="error_date"
                                   value="<?= esc($field['error_date'] ?? '') ?>" placeholder="{field} must be a valid date.">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Max length</label>
                            <input type="text" class="form-control form-control-sm" name="error_maxlen"
                                   value="<?= esc($field['error_maxlen'] ?? '') ?>" placeholder="{field} cannot exceed {param} chars.">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ Footer Navigation ═══ -->
        <div class="cf-footer">
            <div>
                <button type="button" class="btn btn-outline-secondary waves-effect px-4" id="btnPrev" style="display:none;">
                    <i class="fas fa-arrow-left me-1"></i> Previous
                </button>
                <span id="stepIndicator" class="text-muted ms-2" style="font-size:.82rem;">Step 1 of 4</span>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('custom-fields?module=' . $moduleKey) ?>" class="btn btn-outline-secondary waves-effect px-3">Cancel</a>
                <button type="button" class="btn btn-primary waves-effect px-4" id="btnNext">
                    Next <i class="fas fa-arrow-right ms-1"></i>
                </button>
                <button type="submit" class="btn btn-success waves-effect px-4" id="btnSave" style="display:none;">
                    <i class="fas fa-save me-1"></i> Save Field
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){

    // ═══════════ WIZARD NAVIGATION ═══════════
    var currentStep = 1;
    var totalSteps  = 4;
    var steps     = document.querySelectorAll('.cf-step');
    var panels    = document.querySelectorAll('.cf-panel');
    var btnPrev   = document.getElementById('btnPrev');
    var btnNext   = document.getElementById('btnNext');
    var btnSave   = document.getElementById('btnSave');
    var stepLabel = document.getElementById('stepIndicator');

    function goToStep(n){
        if (n < 1 || n > totalSteps) return;

        // Validate step 1 required fields before leaving
        if (n > currentStep && currentStep === 1) {
            var label = document.getElementById('field_label');
            var name  = document.getElementById('field_name');
            if (!label.value.trim() || !name.value.trim()) {
                label.reportValidity();
                return;
            }
        }

        currentStep = n;

        steps.forEach(function(s){
            var sn = parseInt(s.dataset.step);
            s.classList.remove('active', 'done');
            if (sn === currentStep) s.classList.add('active');
            else if (sn < currentStep) s.classList.add('done');
        });

        panels.forEach(function(p){
            p.classList.toggle('active', parseInt(p.dataset.panel) === currentStep);
        });

        btnPrev.style.display = currentStep > 1 ? '' : 'none';
        btnNext.style.display = currentStep < totalSteps ? '' : 'none';
        btnSave.style.display = currentStep === totalSteps ? '' : 'none';
        stepLabel.textContent = 'Step ' + currentStep + ' of ' + totalSteps;

        // Scroll to top of form
        document.getElementById('cfStepper').scrollIntoView({ behavior:'smooth', block:'start' });
    }

    btnNext.addEventListener('click', function(){ goToStep(currentStep + 1); });
    btnPrev.addEventListener('click', function(){ goToStep(currentStep - 1); });

    steps.forEach(function(s){
        s.addEventListener('click', function(){
            var target = parseInt(s.dataset.step);
            // Allow clicking back freely, or forward only if step 1 is valid
            if (target <= currentStep) { goToStep(target); return; }
            // Walk forward step by step with validation
            goToStep(target);
        });
    });

    // ═══════════ TYPE CHANGE → OPTIONS VISIBILITY ═══════════
    var fieldType    = document.getElementById('fieldType');
    var optionsArea  = document.getElementById('optionsArea');
    var noOptionsMsg = document.getElementById('noOptionsMsg');
    var optionTypes  = ['select','radio','checkbox'];

    function toggleOptionsArea(){
        var hasOpt = optionTypes.indexOf(fieldType.value) !== -1;
        if (optionsArea)  optionsArea.style.display  = hasOpt ? '' : 'none';
        if (noOptionsMsg) noOptionsMsg.style.display = hasOpt ? 'none' : '';
    }
    fieldType.addEventListener('change', toggleOptionsArea);

    // ═══════════ AUTO SNAKE_CASE ═══════════
    function toSnakeCase(str){
        return str.trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    }
    var labelInput = document.getElementById('field_label');
    var nameInput  = document.getElementById('field_name');
    var nameEdited = (nameInput?.value || '').trim() !== '';
    if (nameInput) nameInput.addEventListener('input', function(){ if ((nameInput.value || '').trim() !== '') nameEdited = true; });
    if (labelInput) labelInput.addEventListener('input', function(){ if (!nameEdited) nameInput.value = toSnakeCase(labelInput.value || ''); });

    // ═══════════ OPTIONS ROWS ═══════════
    function bindOptionRow(row){
        var l = row.querySelector('.option-label');
        var v = row.querySelector('.option-value');
        if (!l || !v) return;
        var edited = (v.value || '').trim() !== '';
        v.addEventListener('input', function(){ if ((v.value || '').trim() !== '') edited = true; });
        l.addEventListener('input', function(){ if (!edited) v.value = toSnakeCase(l.value || ''); });
    }
    document.querySelectorAll('.option-row').forEach(bindOptionRow);

    document.getElementById('add-option-row')?.addEventListener('click', function(){
        var w = document.getElementById('options-wrapper');
        var d = document.createElement('div');
        d.className = 'row g-2 mb-2 option-row align-items-center';
        d.innerHTML = '<div class="col-5"><input class="form-control form-control-sm option-label" name="option_label[]" placeholder="Label"></div>'
            + '<div class="col-5"><input class="form-control form-control-sm option-value" name="option_value[]" placeholder="Value"></div>'
            + '<div class="col-2"><button type="button" class="btn btn-sm btn-outline-danger waves-effect remove-option w-100"><i class="fas fa-times"></i></button></div>';
        w.appendChild(d);
        bindOptionRow(d);
    });

    document.addEventListener('click', function(e){
        if (e.target.closest('.remove-option')) e.target.closest('.option-row')?.remove();
    });

    // ═══════════ TERMS TOGGLE ═══════════
    var placeholderWrap = document.getElementById('placeholderWrap');
    var termsWrap       = document.getElementById('termsWrap');
    function toggleTermsUI(){
        var isTerms = String(fieldType?.value || '').toLowerCase() === 'terms';
        if (termsWrap) termsWrap.style.display = isTerms ? '' : 'none';
        if (placeholderWrap) placeholderWrap.style.display = isTerms ? 'none' : '';
    }
    fieldType.addEventListener('change', toggleTermsUI);
    toggleTermsUI();

    // ═══════════ CONDITION COMPARE UI ═══════════
    var $condField = document.querySelector('[name="condition_field_id"]');
    var $condOp    = document.querySelector('[name="condition_operator"]');
    var $wrap      = document.getElementById('condition_value_wrap');
    var $hidden    = document.getElementById('condition_value_hidden');
    var $hint      = document.getElementById('condition_value_hint');
    var META_URL   = "<?= site_url('custom-fields/condition-field-meta') ?>";

    function escHtml(s){ return String(s ?? '').replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; }); }
    function operatorNeedsMulti(){ return ['in','not_in'].indexOf(String($condOp?.value || '').toLowerCase()) !== -1; }

    function renderTextInput(placeholder, type){
        $wrap.innerHTML = '<input type="' + (type || 'text') + '" class="form-control form-control-sm" id="condition_value_ui" placeholder="' + escHtml(placeholder || 'Enter value') + '">';
        var ui = document.getElementById('condition_value_ui');
        ui.value = $hidden.value || '';
        ui.addEventListener('input', function(){ $hidden.value = ui.value; });
    }

    function renderSelect(options, isMultiple){
        var html = '<select class="form-select form-select-sm" id="condition_value_ui"' + (isMultiple ? ' multiple size="6"' : '') + '>';
        if (!isMultiple) html += '<option value="">-- Select --</option>';
        for (var i = 0; i < options.length; i++) html += '<option value="' + escHtml(options[i].id) + '">' + escHtml(options[i].label) + '</option>';
        html += '</select>';
        $wrap.innerHTML = html;

        var ui = document.getElementById('condition_value_ui');
        function applySelection(){
            var wanted = String($hidden.value || '').split(',').map(function(v){ return v.trim().toLowerCase(); }).filter(Boolean);
            if (!wanted.length) return;
            var wantedSet = new Set(wanted);
            Array.from(ui.options).forEach(function(o){ o.selected = wantedSet.has(String(o.value).toLowerCase()); });
        }
        function syncToHidden(){
            if (ui.multiple) $hidden.value = Array.from(ui.selectedOptions).map(function(o){ return o.value; }).join(',');
            else $hidden.value = ui.value || '';
        }

        applySelection();
        requestAnimationFrame(applySelection);
        setTimeout(applySelection, 50);
        setTimeout(applySelection, 200);
        ui.addEventListener('change', syncToHidden);
        ui.addEventListener('click', syncToHidden);
        ui.addEventListener('blur', syncToHidden);
    }

    async function loadCompareUI(){
        var fieldId = parseInt(String($condField?.value || '0'), 10);
        if (!fieldId) { $hint.style.display = 'none'; renderTextInput('Enter value'); return; }

        $wrap.innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Loading...</div>';

        try {
            var res  = await fetch(META_URL + '?field_id=' + encodeURIComponent(fieldId), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            var json = await res.json();
            if (!json || json.status !== 'success') { renderTextInput('Enter value'); return; }

            var meta = json.data || {};
            var hasOptions = Array.isArray(meta.options) && meta.options.length > 0;
            var multi = operatorNeedsMulti() ? true : !!meta.is_multiple;
            $hint.style.display = 'none';

            if (hasOptions) { renderSelect(meta.options, multi); return; }

            var type = String(meta.type || 'text').toLowerCase();
            if (type === 'date') { renderTextInput('YYYY-MM-DD', 'date'); return; }
            if (type === 'number' || type === 'integer' || type === 'decimal') { renderTextInput('Enter number', 'number'); return; }
            renderTextInput('Enter value', 'text');
        } catch (e) {
            $hint.style.display = 'block';
            $hint.textContent = 'Error loading compare values';
            renderTextInput('Enter value');
        }
    }

    if ($condField) $condField.addEventListener('change', loadCompareUI);
    if ($condOp) $condOp.addEventListener('change', loadCompareUI);

    document.getElementById('cfWizardForm').addEventListener('submit', function(){
        var ui = document.getElementById('condition_value_ui');
        if (!ui) return;
        if (ui.tagName.toLowerCase() === 'select' && ui.multiple) $hidden.value = Array.from(ui.selectedOptions).map(function(o){ return o.value; }).join(',');
        else $hidden.value = ui.value || '';
    }, true);

    loadCompareUI();
});
</script>

<?= $this->endSection(); ?>
