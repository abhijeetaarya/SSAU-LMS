<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@2.6.2/dist/css/query-builder.default.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

<style>
/* QueryBuilder wrapper */
#qb_builder {
    border-radius: .45rem;
    background-color: #fffef7;
    border: 1px solid #ffebae;
    padding: .5rem;
}
.query-builder .rules-group-container {
    border-radius: .35rem;
    border-color: #ffd978;
    background-color: #fffdf2;
    padding: .4rem .4rem .2rem .4rem;
    margin-bottom: .55rem;
}
.query-builder .rules-group-header {
    background: transparent;
    border: none;
    padding: .15rem .25rem .4rem .25rem;
    margin-bottom: .25rem;
}
.query-builder .group-conditions .btn {
    padding: .15rem .55rem !important;
    font-size: .7rem !important;
    border-radius: 20px;
}
.query-builder .btn-success { background-color: #1db34f; border-color: #1db34f; }
.query-builder .btn-warning { background-color: #f5a623 !important; border-color: #f5a623 !important; color: #fff !important; }
.query-builder .btn-danger { padding: .15rem .5rem !important; font-size: .7rem !important; border-radius: .25rem; background-color: #ff6b6b; border-color: #ff6b6b; }
.query-builder .rule-container {
    border-radius: .35rem;
    border: 1px solid #f0f0f0;
    background-color: #fff;
    padding: .45rem .45rem .35rem .45rem;
    margin-bottom: .4rem;
}
.query-builder .rule-header { padding: 0 0 .2rem 0; border-bottom: none; }
.query-builder .rule-filter-container select.form-select,
.query-builder .rule-operator-container select.form-select,
.query-builder .rule-value-container input.form-control,
.query-builder .rule-value-container select.form-select {
    height: calc(1.95rem); padding: .2rem .45rem; font-size: .8rem; border-radius: .35rem;
}
.query-builder .drag-handle { display: none; }
.query-builder .rule-actions .btn-danger { background-color: #ff7474 !important; border-color: #ff7474 !important; }

/* Select2 compact */
.select2-container--default .select2-selection--multiple {
    min-height: calc(2.2rem); padding-top: .15rem; padding-bottom: .15rem;
    border-radius: .35rem; border-color: #ced4da;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice {
    margin-top: .15rem; margin-bottom: .15rem; padding: 0 .4rem; font-size: .75rem;
}
.select2-container .select2-dropdown { font-size: .8rem; border-radius: .25rem; }
.select2-results__options { max-height: 260px !important; }
</style>

<?php
$errors    = session()->getFlashdata('errors') ?? [];
$isEdit    = ! empty($rule);
$ruleName  = old('rule_name', $rule['rule_name'] ?? '');
$desc      = old('description', $rule['description'] ?? '');
$trigger   = old('trigger_event', $rule['trigger_event'] ?? '');
$isActive  = (int) old('is_active', $rule['is_active'] ?? 1);

$selectedTasks = old('task_ids', $selectedTasks ?? []);
if (! is_array($selectedTasks)) {
    $selectedTasks = (array) $selectedTasks;
}

$qbInit = $existingRules ?? 'null';
?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">
            <i class="fa-solid fa-<?= $isEdit ? 'pen-to-square' : 'plus' ?> me-2 text-primary"></i>
            <?= esc($title ?? ($isEdit ? 'Edit Rule' : 'Create Rule')) ?>
        </h5>
        <a href="<?= base_url('tasks/task-rules') ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Rules
        </a>
    </div>

    <?php if (! empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2">
            <i class="fa-solid fa-circle-exclamation me-1"></i>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $e): ?>
                    <li><?= esc($e) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form action="<?= esc($actionUrl) ?>" method="post" id="ruleForm">
                <?= csrf_field() ?>

                <!-- Basic Info -->
                <h6 class="text-muted text-uppercase small fw-bold mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i> Rule Details
                </h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Rule Name <span class="text-danger">*</span></label>
                        <input type="text" name="rule_name" class="form-control" value="<?= esc($ruleName) ?>" placeholder="e.g. Residential VIC Tasks">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Trigger Event <span class="text-danger">*</span></label>
                        <select name="trigger_event" class="form-select" required>
                            <option value="">-- Select event --</option>
                            <option value="system_type_change" <?= $trigger == 'system_type_change' ? 'selected' : '' ?>>System Type Changed</option>
                            <option value="rebate_change" <?= $trigger == 'rebate_change' ? 'selected' : '' ?>>Rebate Changed</option>
                            <option value="status_change" <?= $trigger == 'status_change' ? 'selected' : '' ?>>Status Changed</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Description</label>
                        <textarea name="description" rows="1" class="form-control" placeholder="Optional description..."><?= esc($desc) ?></textarea>
                    </div>
                </div>

                <hr class="my-3">

                <!-- Conditions + Tasks -->
                <div class="row g-3 align-items-stretch">
                    <!-- LEFT: CONDITIONS -->
                    <div class="col-lg-7">
                        <div class="card border h-100">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center bg-light">
                                <span class="fw-semibold small">
                                    <i class="fa-solid fa-filter me-1 text-warning"></i> Conditions
                                </span>
                                <small class="text-muted">When should this rule fire?</small>
                            </div>
                            <div class="card-body pb-2">
                                <div id="qb_builder"></div>
                                <input type="hidden" name="rules_json" id="rules_json">
                                <small class="text-muted d-block mt-2">
                                    <i class="fa-solid fa-circle-info me-1"></i>
                                    Example: Lead Category = Residential AND State = VIC
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT: TASKS -->
                    <div class="col-lg-5">
                        <div class="card border h-100">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center bg-light">
                                <span class="fw-semibold small">
                                    <i class="fa-solid fa-list-check me-1 text-primary"></i> Tasks
                                </span>
                                <small class="text-muted">Auto-assigned when matched</small>
                            </div>
                            <div class="card-body pb-2">
                                <select name="task_ids[]" class="form-select js-select2" multiple size="8">
                                    <?php foreach ($tasks as $t): ?>
                                        <option value="<?= esc($t['id']) ?>"
                                            <?= in_array($t['id'], $selectedTasks) ? 'selected' : '' ?>>
                                            <?= esc($t['task_name']) ?>
                                            <?php if ($t['is_default_all_leads']): ?> (Default)<?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted d-block mt-2">
                                    <i class="fa-solid fa-circle-info me-1"></i>
                                    When conditions match, these tasks will be created for the lead.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary waves-effect">
                        <i class="fa-solid fa-check me-1"></i> <?= $isEdit ? 'Update Rule' : 'Create Rule' ?>
                    </button>
                    <a href="<?= base_url('tasks/task-rules') ?>" class="btn btn-outline-secondary waves-effect">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jQuery-QueryBuilder@2.6.2/dist/js/query-builder.standalone.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
(function($){

    var filters = [
        {
            id: 'lead_cat',
            label: 'Lead Category',
            type: 'string',
            input: 'select',
            values: { 'Residential': 'Residential', 'Commercial': 'Commercial' },
            operators: ['equal', 'not_equal', 'in', 'not_in']
        },
        {
            id: 'state',
            label: 'State',
            type: 'string',
            input: 'select',
            values: { 'VIC': 'VIC', 'NSW': 'NSW', 'QLD': 'QLD', 'SA': 'SA', 'WA': 'WA' },
            operators: ['equal', 'not_equal', 'in', 'not_in']
        },
        {
            id: 'status',
            label: 'Lead Status',
            type: 'string',
            input: 'select',
            values: { 'New': 'New', 'InProgress': 'In Progress', 'ClosedWon': 'Closed Won', 'ClosedLost': 'Closed Lost' },
            operators: ['equal', 'not_equal', 'in', 'not_in']
        },
        {
            id: 'created_date',
            label: 'Lead Created Date',
            type: 'date',
            plugin: 'datepicker',
            plugin_config: {
                format: 'yyyy-mm-dd',
                todayBtn: 'linked',
                todayHighlight: true,
                autoclose: true
            },
            operators: ['equal','not_equal','less','less_or_equal','greater','greater_or_equal','between','not_between']
        }
    ];

    var existing = <?= $qbInit ?>;

    $('#qb_builder').queryBuilder({
        plugins: [],
        filters: filters,
        allow_empty: true,
        conditions: ['AND', 'OR'],
        rules: existing || { condition: 'AND', rules: [] }
    });

    if ($.fn.select2) {
        $('.js-select2').select2({
            width: '100%',
            placeholder: 'Select tasks for this rule',
            allowClear: true
        });
    }

    $('#ruleForm').on('submit', function(){
        var result = $('#qb_builder').queryBuilder('getRules');
        if (!result || $.isEmptyObject(result) || !result.rules || !result.rules.length) {
            $('#rules_json').val('');
        } else {
            $('#rules_json').val(JSON.stringify(result));
        }
    });

})(jQuery);
</script>

<?php echo $this->endSection(); ?>
