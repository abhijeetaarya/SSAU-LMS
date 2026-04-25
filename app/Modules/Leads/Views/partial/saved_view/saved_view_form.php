<?php
$view         = $viewRow ?? null;
$viewId       = (int) ($view['id'] ?? 0);
$selectedCols = json_decode($view['column_keys'] ?? '[]', true) ?: [];

$allowedKeys  = $allowedKeys ?? [];
$columnsMeta  = $columnsMeta ?? [];
?>

<form id="offcanvas_form" method="post" action="<?= site_url('leads-saved-view/save_view') ?>">
    <?= csrf_field() ?>

    <input type="hidden" name="view_id" value="<?= $viewId ?>">

    <div class="row g-3 mb-3">
        <div class="col-md-9">
            <label class="form-label">View name</label>
            <input
                type="text"
                name="view_name"
                class="form-control"
                value="<?= esc($view['view_name'] ?? '') ?>"
                placeholder="Enter view name"
            >
            <div class="invalid-feedback" data-field="view_name"></div>
        </div>

        <div class="col-md-3">
            <label class="form-label">Page length</label>
            <select name="page_length" class="form-select">
                <?php $len = (int) ($view['page_length'] ?? 25); ?>
                <?php foreach ([10, 25, 50, 100] as $n): ?>
                    <option value="<?= $n ?>" <?= $len === $n ? 'selected' : '' ?>>
                        <?= $n ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback" data-field="page_length"></div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label d-flex justify-content-between align-items-center">
            <span>Columns</span>
            <small class="text-muted">Select columns and drag selected items to reorder</small>
        </label>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="border rounded p-3 bg-light-subtle" style="max-height: 340px; overflow:auto;">
                    <?php foreach ($allowedKeys as $k): ?>
                        <?php $label = $columnsMeta[$k]['label'] ?? $k; ?>
                        <div class="form-check mb-2">
                            <input
                                class="form-check-input colPick"
                                type="checkbox"
                                value="<?= esc($k) ?>"
                                id="col_<?= esc($k) ?>"
                                <?= in_array($k, $selectedCols, true) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label" for="col_<?= esc($k) ?>">
                                <?= esc($label) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="form-text">Tick columns to include in this view.</div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-2 bg-body-tertiary">
                    <ul class="list-group list-group-flush" id="selectedCols">
                        <?php foreach ($selectedCols as $k): ?>
                            <?php if (!in_array($k, $allowedKeys, true)) continue; ?>
                            <?php $label = $columnsMeta[$k]['label'] ?? $k; ?>

                            <li class="list-group-item d-flex align-items-center gap-2 px-2" data-key="<?= esc($k) ?>">
                                <i class="ri ri-drag-move-2-line text-muted drag-handle" style="cursor:move;"></i>
                                <span class="flex-grow-1"><?= esc($label) ?></span>
                                <button type="button" class="btn btn-sm btn-outline-danger btnRemoveCol">
                                    <i class="ri ri-close-line"></i>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div id="columnKeysInputs"></div>
                <div class="form-text">This order will be used in the leads list.</div>
            </div>
        </div>

        <div class="invalid-feedback d-block" data-field="column_keys"></div>
    </div>

    <div class="mb-3">
        <label class="form-label d-flex justify-content-between align-items-center">
            <span>Filters</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearRules">
                    <i class="ri ri-eraser-line"></i> Clear
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnApplyRules">
                    <i class="ri ri-check-line"></i> Apply
                </button>
            </div>
        </label>

        <div id="qb_wrap" class="border rounded p-3 bg-body-tertiary">
            <div id="qb"></div>
        </div>

        <textarea
            class="form-control mt-2"
            name="filter_rules"
            id="filter_rules"
            rows="5"
            placeholder='{"condition":"AND","rules":[...]}'
        ><?= esc($view['filter_rules'] ?? '') ?></textarea>

        <div class="form-text">
            Build rules using the UI. JSON is saved and applied server-side.
        </div>

        <div class="invalid-feedback d-block" data-field="filter_rules"></div>
    </div>

    <div class="form-check mb-2">
        <input
            class="form-check-input"
            type="checkbox"
            name="show_in_menu"
            value="1"
            id="show_in_menu"
            <?= (int) ($view['show_in_menu'] ?? 0) === 1 ? 'checked' : '' ?>
        >
        <label class="form-check-label" for="show_in_menu">
            📌 Show this view in sidebar menu
        </label>
    </div>

    <div id="menuMetaWrap" class="row g-2 mb-3" style="display:none;">
        <div class="col-md-8">
            <label class="form-label">Menu label</label>
            <input
                type="text"
                class="form-control"
                name="menu_label"
                value="<?= esc($view['menu_label'] ?? '') ?>"
                placeholder="Optional (defaults to view name)"
            >
        </div>

        <div class="col-md-4">
            <label class="form-label">Icon class</label>
            <input
                type="text"
                class="form-control"
                name="menu_icon"
                value="<?= esc($view['menu_icon'] ?? 'ri ri-filter-3-line') ?>"
                placeholder="ri ri-filter-3-line"
            >
        </div>

        <div class="col-12">
            <div class="form-text">Use your existing RemixIcon classes.</div>
        </div>
    </div>

    <div class="form-check mb-0">
        <input
            class="form-check-input"
            type="checkbox"
            name="is_default"
            value="1"
            id="is_default"
            <?= (int) ($view['is_default'] ?? 0) === 1 ? 'checked' : '' ?>
        >
        <label class="form-check-label" for="is_default">Make default</label>
    </div>
</form>

<style>
    #selectedCols .list-group-item {
        border: 1px solid var(--bs-border-color);
        border-radius: .5rem;
        margin-bottom: .5rem;
        background: #fff;
    }

    #selectedCols .list-group-item:last-child {
        margin-bottom: 0;
    }

    #qb .rule-container,
    #qb .group-container {
        border-radius: .75rem;
    }

    #qb .rules-group-container {
        margin-bottom: 1rem;
    }

    #qb .rule-container {
        padding: .75rem;
        background: #fff;
        border: 1px solid var(--bs-border-color);
    }

    #qb .group-container {
        background: #f8f9fa;
        border: 1px solid var(--bs-border-color);
        padding: .75rem;
    }

    #qb .btn-group .btn,
    #qb .rule-actions button,
    #qb .group-actions button {
        border-radius: .4rem !important;
    }

    .flatpickr-calendar {
        z-index: 99999 !important;
    }

    .select2-container {
        width: 100% !important;
    }

    .select2-container .select2-selection--single {
        height: 38px;
        border: 1px solid #d9dee3;
        border-radius: .375rem;
        padding: .25rem .75rem;
    }

    .select2-container .select2-selection__rendered {
        line-height: 28px;
    }

    .select2-container .select2-selection__arrow {
        height: 36px;
    }
	
	/* Fix flatpickr inside offcanvas */
.flatpickr-calendar {
    z-index: 999999 !important;
}

/* Prevent clipping from parent containers */
.offcanvas,
.modal,
#qb_wrap {
    overflow: visible !important;
}

/* Better alignment for input */
#qb .rule-value-container input {
    min-width: 180px;
}

/* Optional: fix rule layout spacing */
    #qb .rule-container {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    #qb .date-auto-pill {
        display: inline-flex;
        align-items: center;
        min-height: 31px;
        padding: .35rem .7rem;
        border-radius: 999px;
        background: #f4f0ff;
        color: #6f42c1;
        font-size: 12px;
        font-weight: 600;
    }
	
</style>

<script>
(function () {
    const formId = 'offcanvas_form';
    const listEl = document.getElementById('selectedCols');
    const hiddenWrap = document.getElementById('columnKeysInputs');
    const $qb = $('#qb');
    const $filterRules = $('#filter_rules');
    const existingJson = ($filterRules.val() || '').trim();
    const dateShortcutOperators = [
        'today',
        'yesterday',
        'this_week',
        'last_week',
        'this_month',
        'last_month',
        'this_quarter',
        'last_quarter',
        'this_year',
        'last_year'
    ];
    const dateShortcutLabels = {
        today: 'Today',
        yesterday: 'Yesterday',
        this_week: 'This week',
        last_week: 'Last week',
        this_month: 'This month',
        last_month: 'Last month',
        this_quarter: 'This quarter',
        last_quarter: 'Last quarter',
        this_year: 'This year',
        last_year: 'Last year'
    };
    const qbOperatorConfig = [
        { type: 'equal', nb_inputs: 1, multiple: false, apply_to: ['string', 'number', 'date', 'datetime'] },
        { type: 'not_equal', nb_inputs: 1, multiple: false, apply_to: ['string', 'number', 'date', 'datetime'] },
        { type: 'contains', nb_inputs: 1, multiple: false, apply_to: ['string'] },
        { type: 'not_contains', nb_inputs: 1, multiple: false, apply_to: ['string'] },
        { type: 'starts_with', nb_inputs: 1, multiple: false, apply_to: ['string'] },
        { type: 'ends_with', nb_inputs: 1, multiple: false, apply_to: ['string'] },
        { type: 'greater', nb_inputs: 1, multiple: false, apply_to: ['number', 'date', 'datetime'] },
        { type: 'greater_or_equal', nb_inputs: 1, multiple: false, apply_to: ['number', 'date', 'datetime'] },
        { type: 'less', nb_inputs: 1, multiple: false, apply_to: ['number', 'date', 'datetime'] },
        { type: 'less_or_equal', nb_inputs: 1, multiple: false, apply_to: ['number', 'date', 'datetime'] },
        { type: 'before', nb_inputs: 1, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'after', nb_inputs: 1, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'between', nb_inputs: 2, multiple: false, apply_to: ['number', 'date', 'datetime'] },
        { type: 'in', nb_inputs: 1, multiple: true, apply_to: ['string', 'number'] },
        { type: 'not_in', nb_inputs: 1, multiple: true, apply_to: ['string', 'number'] },
        { type: 'is_null', nb_inputs: 0, multiple: false, apply_to: ['string', 'number', 'date', 'datetime'] },
        { type: 'is_not_null', nb_inputs: 0, multiple: false, apply_to: ['string', 'number', 'date', 'datetime'] },
        { type: 'today', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'yesterday', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'this_week', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'last_week', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'this_month', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'last_month', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'this_quarter', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'last_quarter', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'this_year', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] },
        { type: 'last_year', nb_inputs: 0, multiple: false, apply_to: ['date', 'datetime'] }
    ];

    let sortable = null;

    function toJsonSafe(obj) {
        try {
            return JSON.stringify(obj);
        } catch (e) {
            return '';
        }
    }

    function getOverlayParent($el) {
        const $parent = $el.closest('.offcanvas, .modal');
        return $parent.length ? $parent : $('body');
    }

    function syncHiddenInputs() {
        if (!hiddenWrap) return;

        hiddenWrap.innerHTML = '';

        document.querySelectorAll('#selectedCols li[data-key]').forEach(function (li) {
            const key = li.getAttribute('data-key');
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'column_keys[]';
            inp.value = key;
            hiddenWrap.appendChild(inp);
        });
    }

    function initSortable() {
        if (!listEl || sortable || typeof Sortable === 'undefined') return;

        sortable = new Sortable(listEl, {
            animation: 150,
            handle: '.drag-handle',
            ghostClass: 'bg-light',
            chosenClass: 'bg-body-secondary',
            dragClass: 'opacity-75',
            onSort: syncHiddenInputs,
            onEnd: syncHiddenInputs
        });
    }

    function addSelected(key, label) {
        if (!key || !listEl) return;

        if (document.querySelector('#selectedCols li[data-key="' + CSS.escape(key) + '"]')) {
            return;
        }

        const li = document.createElement('li');
        li.className = 'list-group-item d-flex align-items-center gap-2 px-2';
        li.setAttribute('data-key', key);
        li.innerHTML = `
            <i class="ri ri-drag-move-2-line text-muted drag-handle" style="cursor:move;"></i>
            <span class="flex-grow-1"></span>
            <button type="button" class="btn btn-sm btn-outline-danger btnRemoveCol">
                <i class="ri ri-close-line"></i>
            </button>
        `;
        li.querySelector('span').textContent = label || key;

        listEl.appendChild(li);
        syncHiddenInputs();
        initSortable();
    }

    function removeSelected(key) {
        const li = document.querySelector('#selectedCols li[data-key="' + CSS.escape(key) + '"]');
        if (li) li.remove();
        syncHiddenInputs();
    }

    function destroySelect2Within($container) {
        try {
            $container.find('select.select2-hidden-accessible').each(function () {
                $(this).select2('destroy');
            });
        } catch (e) {}
    }

    function syncDateShortcutDisplay(rule) {
        if (!rule || !rule.$el || !rule.filter || !['date', 'datetime'].includes(rule.filter.type)) {
            return;
        }

        const $rule = rule.$el;
        const operatorType = (rule.operator && rule.operator.type) || $rule.find('.rule-operator-container select').val() || '';
        const $valueContainer = $rule.find('.rule-value-container');

        $valueContainer.find('.date-auto-pill').remove();

        if (dateShortcutOperators.includes(operatorType)) {
            $valueContainer.append(
                $('<div>', {
                    class: 'date-auto-pill',
                    text: dateShortcutLabels[operatorType] || 'Auto date range'
                })
            );
        }
    }

    function enhanceRule(rule) {
        if (!rule || !rule.$el) return;

        const $rule = rule.$el;
        const $overlayParent = getOverlayParent($rule);

        $rule.find('select').addClass('form-select form-select-sm');
        $rule.find('input[type="text"], input[type="number"], textarea').addClass('form-control form-control-sm');

        if (rule.filter && rule.filter.type === 'date') {
            const $inputs = $rule.find('.rule-value-container input');

            $inputs.each(function () {
                if (this._flatpickr) return;

                flatpickr(this, {
					dateFormat: 'Y-m-d',
					altInput: true,
					altFormat: 'd-M-Y',
					allowInput: true,
					clickOpens: true,
					disableMobile: true,

					// ✅ KEY FIXES
					appendTo: document.body,
					position: "auto center"
				});
            });
        }

        if (rule.filter && rule.filter.input === 'select') {
            const $selects = $rule.find('.rule-value-container select');
            const opType = rule.operator && rule.operator.type;
            const isMultiOp = (opType === 'in' || opType === 'not_in');

            $selects.each(function () {
                const $select = $(this);

                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }

                $select.prop('multiple', isMultiOp || this.multiple);

                if (isMultiOp) {
                    $select.val(null);
                }

                $select.select2({
                    width: '100%',
                    dropdownParent: $overlayParent,
                    placeholder: 'Select value',
                    allowClear: true
                });
            });
        }

        syncDateShortcutDisplay(rule);
    }

    function enhanceAllRules() {
        try {
            const model = $qb.queryBuilder('getModel');
            if (!model || !model.root) return;

            model.root.each(function (node) {
                if (node.rule) {
                    enhanceRule(node.rule);
                }
            }, true);
        } catch (e) {}
    }

    function buildAndStoreRules() {
        if (!$qb.length) return true;

        const valid = $qb.queryBuilder('validate');
        if (!valid) return false;

        const rules = $qb.queryBuilder('getRules');
        $filterRules.val(toJsonSafe(rules));
        return true;
    }

    function initQBEvents() {
        $qb.off('.qbEnhance');

        $qb.on('afterCreateRuleFilters.queryBuilder.qbEnhance', function (e, rule) {
            enhanceRule(rule);
        });

        $qb.on('afterCreateRuleOperators.queryBuilder.qbEnhance', function (e, rule) {
            enhanceRule(rule);
        });

        $qb.on('afterCreateRuleInput.queryBuilder.qbEnhance', function (e, rule) {
            enhanceRule(rule);
        });

        $qb.on('afterUpdateRuleFilter.queryBuilder.qbEnhance', function (e, rule) {
            setTimeout(function () {
                enhanceRule(rule);
            }, 0);
        });

        $qb.on('afterUpdateRuleOperator.queryBuilder.qbEnhance', function (e, rule) {
            setTimeout(function () {
                enhanceRule(rule);
            }, 0);
        });
    }

    function loadFiltersAndInit() {
        $.getJSON("<?= site_url('leads-saved-view/qb-filters') ?>", function (res) {
            const filters = res.filters || [];

            try {
                destroySelect2Within($qb);
                $qb.queryBuilder('destroy');
            } catch (e) {}

            initQBEvents();

            $qb.queryBuilder({
                filters: filters,
                allow_groups: true,
                allow_empty: true,
                display_errors: true,
                operators: qbOperatorConfig,
                lang: {
                    operators: {
                        equal: 'is equal to',
                        not_equal: 'is not equal to',
                        contains: 'contains',
                        not_contains: 'does not contain',
                        starts_with: 'starts with',
                        ends_with: 'ends with',
                        greater: 'greater than',
                        greater_or_equal: 'greater or equal',
                        less: 'less than',
                        less_or_equal: 'less or equal',
                        before: 'before',
                        after: 'after',
                        between: 'between',
                        in: 'in list',
                        not_in: 'not in list',
                        is_null: 'is empty',
                        is_not_null: 'is not empty',
                        today: 'today',
                        yesterday: 'yesterday',
                        this_week: 'this week',
                        last_week: 'last week',
                        this_month: 'this month',
                        last_month: 'last month',
                        this_quarter: 'this quarter',
                        last_quarter: 'last quarter',
                        this_year: 'this year',
                        last_year: 'last year'
                    }
                },
                plugins: ['sortable']
            });

            if (existingJson) {
                try {
                    const rules = JSON.parse(existingJson);
                    $qb.queryBuilder('setRules', rules);
                } catch (e) {
                    console.log('Invalid stored filter_rules JSON', e);
                }
            }

            setTimeout(function () {
                enhanceAllRules();
            }, 50);
        });
    }

    function toggleMenuMeta() {
        $('#menuMetaWrap').toggle($('#show_in_menu').is(':checked'));
    }

    $(document).off('change.colPick').on('change.colPick', '.colPick', function () {
        const key = $(this).val();
        const label = $(this).closest('.form-check').find('label').text().trim();

        if (this.checked) {
            addSelected(key, label);
        } else {
            removeSelected(key);
        }
    });

    $(document).off('click.btnRemoveCol').on('click.btnRemoveCol', '.btnRemoveCol', function () {
        const key = $(this).closest('li').data('key');
        $('#col_' + key).prop('checked', false);
        removeSelected(key);
    });

    $('#btnApplyRules').off('click').on('click', function () {
        if (!buildAndStoreRules()) {
            $.alert({
                title: 'Invalid filters',
                content: 'Please fix filter rules before applying.',
                type: 'red'
            });
            return;
        }

        $.alert({
            title: 'Applied',
            content: 'Filters applied and ready to save.',
            type: 'green'
        });
    });

    $('#btnClearRules').off('click').on('click', function () {
        try {
            $qb.queryBuilder('reset');
        } catch (e) {}
        $filterRules.val('');
    });

    $(document).off('change.showInMenu').on('change.showInMenu', '#show_in_menu', toggleMenuMeta);

    initSortable();
    syncHiddenInputs();
    toggleMenuMeta();
    loadFiltersAndInit();

    const previousHook = window.__appOffcanvasBeforeSubmit;

    window.__appOffcanvasBeforeSubmit = function ($form) {
        if (typeof previousHook === 'function') {
            previousHook($form);
        }

        if (!$form || !$form.length) return;
        if ($form.attr('id') !== formId) return;

        syncHiddenInputs();

        if ($qb.length) {
            buildAndStoreRules();
        }
    };

    $(document).one('hidden.bs.offcanvas', function () {
        try {
            if (sortable) sortable.destroy();
        } catch (e) {}

        try {
            destroySelect2Within($qb);
            $qb.queryBuilder('destroy');
        } catch (e) {}

        sortable = null;
        window.__appOffcanvasBeforeSubmit = null;
    });
})();
</script>
