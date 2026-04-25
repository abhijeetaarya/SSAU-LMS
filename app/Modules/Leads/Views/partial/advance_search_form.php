<style>
.search-card {
    border: 0;
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(16,24,40,.08);
}

.search-group-card {
    border: 1px solid #e9ecef;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 18px;
    background: #fff;
}

.search-group-header {
    background: #f8f9fa;
    padding: 14px 16px;
    font-weight: 700;
    font-size: 15px;
    border-bottom: 1px solid #e9ecef;
}

.search-group-body {
    padding: 16px;
}

.search-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.search-field-card {
    min-width: 0;
}

.search-label {
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 8px;
    color: #212529;
}

.search-inline-row {
    display: grid;
    grid-template-columns: 140px minmax(0, 1fr);
    gap: 8px;
    align-items: start;
}

.search-operator-col,
.search-value-col,
.search-date-col {
    min-width: 0;
}

.search-field-block[data-input-type="date"] .search-inline-row {
    grid-template-columns: 140px minmax(0, 1fr);
}

.search-field-block[data-input-type="date"] .date-range-wrap .row {
    margin: 0;
}

.builder-actions {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #e9ecef;
}

.builder-left-actions,
.builder-right-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.saved-filter-inline {
    min-width: 280px;
}

.select2-container {
    width: 100% !important;
}

.select2-container--default .select2-selection--single,
.select2-container--default .select2-selection--multiple {
    border: 1px solid #ced4da;
    min-height: 38px;
    border-radius: .375rem;
}

.select2-container--default .select2-selection--single {
    height: 38px;
    padding-top: 4px;
}

.flatpickr-input {
    background: #fff !important;
}

.advance-search-hidden {
    display: none;
}

.date-auto-label {
    display: flex;
    align-items: center;
    min-height: 38px;
    border: 1px solid #ced4da;
    border-radius: .375rem;
    padding: .375rem .75rem;
    background: #f8f9fa;
    color: #6c757d;
    font-size: 14px;
}

@media (max-width: 1199px) {
    .search-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 767px) {
    .search-grid {
        grid-template-columns: 1fr;
    }

    .search-inline-row {
        grid-template-columns: 1fr;
    }

    .builder-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .builder-left-actions,
    .builder-right-actions {
        width: 100%;
    }

    .saved-filter-inline {
        min-width: 100%;
        width: 100%;
    }

    .builder-left-actions .btn,
    .builder-right-actions .btn {
        width: 100%;
    }
}
</style>

<?php $uid = 'advSearch_' . uniqid(); ?>

<div id="<?= esc($uid) ?>"
     class="advance-search-wrap advance-search-hidden"
     data-save-view-url="<?= site_url('lead-advanced-search/save-view') ?>"
     data-load-view-base-url="<?= site_url('lead-advanced-search/load-view') . '/' ?>"
     data-delete-view-base-url="<?= site_url('lead-advanced-search/delete-view') . '/' ?>">

    <div class="card search-card mb-4 bg-label-primary">
        <div class="card-body">
            <form class="advance_search_form">
                <?= csrf_field() ?>

                <?php foreach ($groupedFields as $section): ?>
                    <div class="search-group-card">
                        <div class="search-group-header">
                            <?= esc($section['group']['group_name']) ?>
                        </div>

                        <div class="search-group-body">
                            <div class="search-grid">
                                <?php foreach ($section['fields'] as $field): ?>
                                    <?php
                                    $fieldKey = $field['field_key'];
                                    $operatorOptions = $field['operators'] ?? [];
                                    ?>
                                    <div class="search-field-card search-field-block"
                                         data-field-key="<?= esc($fieldKey) ?>"
                                         data-input-type="<?= esc($field['input_type']) ?>">

                                        <label class="search-label"><?= esc($field['field_label']) ?></label>

                                        <?php if ($field['input_type'] === 'text'): ?>
                                            <div class="search-inline-row">
                                                <div class="search-operator-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][operator]"
                                                            class="form-select search-operator">
                                                        <?php foreach ($operatorOptions as $opKey => $opLabel): ?>
                                                            <option value="<?= esc($opKey) ?>"><?= esc($opLabel) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="search-value-col">
                                                    <input type="text"
                                                           name="filters[<?= esc($fieldKey) ?>][value]"
                                                           class="form-control"
                                                           placeholder="<?= esc($field['placeholder'] ?? 'Enter value') ?>">
                                                </div>
                                            </div>

                                        <?php elseif ($field['input_type'] === 'number'): ?>
                                            <div class="search-inline-row">
                                                <div class="search-operator-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][operator]"
                                                            class="form-select search-operator">
                                                        <?php foreach ($operatorOptions as $opKey => $opLabel): ?>
                                                            <option value="<?= esc($opKey) ?>"><?= esc($opLabel) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="search-value-col">
                                                    <input type="number"
                                                           name="filters[<?= esc($fieldKey) ?>][value]"
                                                           class="form-control"
                                                           placeholder="<?= esc($field['placeholder'] ?? 'Enter value') ?>">
                                                </div>
                                            </div>

                                        <?php elseif ($field['input_type'] === 'date'): ?>
                                            <div class="search-inline-row">
                                                <div class="search-operator-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][operator]"
                                                            class="form-select search-operator date-operator">
                                                        <?php foreach ($operatorOptions as $opKey => $opLabel): ?>
                                                            <option value="<?= esc($opKey) ?>"><?= esc($opLabel) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="search-value-col date-single-wrap">
                                                    <input type="text"
                                                           name="filters[<?= esc($fieldKey) ?>][value]"
                                                           class="form-control flatpickr-date date-single-input"
                                                           placeholder="Select date"
                                                           autocomplete="off">
                                                </div>

                                                <div class="search-value-col date-range-wrap" style="display:none;">
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <input type="text"
                                                                   name="filters[<?= esc($fieldKey) ?>][value]"
                                                                   class="form-control flatpickr-date date-from-input"
                                                                   placeholder="From date"
                                                                   autocomplete="off"
                                                                   disabled>
                                                        </div>
                                                        <div class="col-6">
                                                            <input type="text"
                                                                   name="filters[<?= esc($fieldKey) ?>][value_to]"
                                                                   class="form-control flatpickr-date date-to-input"
                                                                   placeholder="To date"
                                                                   autocomplete="off"
                                                                   disabled>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="search-value-col date-auto-wrap" style="display:none;">
                                                    <div class="date-auto-label">Auto date range</div>
                                                </div>
                                            </div>

                                        <?php elseif ($field['input_type'] === 'select'): ?>
                                            <div class="search-inline-row">
                                                <div class="search-operator-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][operator]"
                                                            class="form-select search-operator">
                                                        <?php foreach ($operatorOptions as $opKey => $opLabel): ?>
                                                            <option value="<?= esc($opKey) ?>"><?= esc($opLabel) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="search-value-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][value]"
                                                            class="form-select select2-single-row">
                                                        <option value="">Select</option>
                                                        <?php foreach (($field['options'] ?? []) as $option): ?>
                                                            <option value="<?= esc($option['id']) ?>"><?= esc($option['text']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>

                                        <?php elseif ($field['input_type'] === 'multiselect'): ?>
                                            <div class="search-inline-row">
                                                <div class="search-operator-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][operator]"
                                                            class="form-select search-operator">
                                                        <?php foreach ($operatorOptions as $opKey => $opLabel): ?>
                                                            <option value="<?= esc($opKey) ?>"><?= esc($opLabel) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="search-value-col">
                                                    <select name="filters[<?= esc($fieldKey) ?>][value][]"
                                                            class="form-select select2-multiple-row"
                                                            multiple>
                                                        <?php foreach (($field['options'] ?? []) as $option): ?>
                                                            <option value="<?= esc($option['id']) ?>"><?= esc($option['text']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="builder-actions">
                    <div class="builder-left-actions">
                        <div class="saved-filter-inline">
                            <select class="form-select savedViewId">
                                <option value="">Select saved filter</option>
                                <?php foreach ($savedViews as $view): ?>
                                    <option value="<?= (int) $view['id'] ?>"><?= esc($view['view_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="button" class="btn btn-outline-warning btnUpdateView" disabled>
                            <i class="fa-solid fa-plus-minus"></i>
                        </button>

                        <button type="button" class="btn btn-outline-danger btnDeleteView" disabled>
                            <i class="fa-solid fa-filter-circle-xmark"></i>
                        </button>
                    </div>

                    <div class="builder-right-actions">
                        <button type="button" class="btn btn-outline-primary btnSaveView">
                            Save Filter
                        </button>

                        <button type="submit" class="btn btn-success">
                            Apply Filter
                        </button>

                        <button type="button" class="btn btn-outline-danger btnResetSearch">
                            Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    const root = document.getElementById('<?= esc($uid) ?>');
    if (!root) return;
    if (root.dataset.initialized === '1') return;
    root.dataset.initialized = '1';

    $('#btnAdvanceSearch').off('click.advSearchToggle').on('click.advSearchToggle', function () {
        window.toggleAdvanceSearchPartial('#<?= esc($uid) ?>');
    });

    const $root = $(root);
    const saveViewUrl = root.dataset.saveViewUrl;
    const loadViewBaseUrl = root.dataset.loadViewBaseUrl;
    const deleteViewBaseUrl = root.dataset.deleteViewBaseUrl;

    const $form = $root.find('.advance_search_form');
    const $savedView = $root.find('.savedViewId');
    const $updateViewBtn = $root.find('.btnUpdateView');
    const $deleteViewBtn = $root.find('.btnDeleteView');

    let currentSavedFilterId = '';
    let currentSavedFilterName = '';

    function syncSavedFilterButtons() {
        const hasValue = !!(currentSavedFilterId || $savedView.val() || '');
        $updateViewBtn.prop('disabled', !hasValue);
        $deleteViewBtn.prop('disabled', !hasValue);
    }

    function ensureSelect2($el, options) {
        if (!$el.length || typeof $.fn.select2 !== 'function') return;
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2(options);
    }

    function ensureFlatpickr($el) {
        if (!$el.length || typeof flatpickr !== 'function') return;

        $el.each(function() {
            if (this._flatpickr) {
                this._flatpickr.destroy();
            }

            flatpickr(this, {
                dateFormat: 'Y-m-d',
                allowInput: true
            });
        });
    }

    function setDateInputValue($input, value) {
        if (!$input.length) return;
        const el = $input.get(0);
        if (el && el._flatpickr) {
            el._flatpickr.setDate(value || '', false, 'Y-m-d');
        } else {
            $input.val(value || '');
        }
    }

    function clearDateInputValue($input) {
        if (!$input.length) return;
        const el = $input.get(0);
        if (el && el._flatpickr) {
            el._flatpickr.clear();
        } else {
            $input.val('');
        }
    }

    function getAutoDateOperatorLabel(operator) {
        const map = {
            today: 'Today',
            yesterday: 'Yesterday',
            this_week: 'This week',
            last_week: 'Last week',
            this_month: 'This month',
            last_month: 'Last month',
            this_year: 'This year',
            last_year: 'Last year'
        };

        return map[operator] || 'Auto date range';
    }

    function initPlugins() {
        ensureSelect2($savedView, {
            width: '100%',
            placeholder: 'Select saved filter',
            allowClear: true
        });

        $root.find('.search-operator').each(function() {
            ensureSelect2($(this), {
                width: '100%',
                minimumResultsForSearch: Infinity
            });
        });

        $root.find('.select2-single-row').each(function() {
            ensureSelect2($(this), {
                width: '100%',
                placeholder: 'Select',
                allowClear: true
            });
        });

        $root.find('.select2-multiple-row').each(function() {
            ensureSelect2($(this), {
                width: '100%',
                placeholder: 'Select options'
            });
        });

        ensureFlatpickr($root.find('.flatpickr-date'));
    }

    function toggleDateMode($block, forcedOperator = null, preserveValues = false) {
        if ($block.data('input-type') !== 'date') return;

        const $operator = $block.find('.date-operator');
        const $singleWrap = $block.find('.date-single-wrap');
        const $rangeWrap = $block.find('.date-range-wrap');
        const $autoWrap = $block.find('.date-auto-wrap');

        const $singleInput = $block.find('.date-single-input');
        const $fromInput = $block.find('.date-from-input');
        const $toInput = $block.find('.date-to-input');

        const operator = forcedOperator || $operator.val() || '';

        const autoOperators = [
            'today',
            'yesterday',
            'this_week',
            'last_week',
            'this_month',
            'last_month',
            'this_year',
            'last_year'
        ];

        if (operator === 'between') {
            $singleWrap.hide();
            $autoWrap.hide();
            $rangeWrap.show();

            $singleInput.prop('disabled', true);
            $fromInput.prop('disabled', false);
            $toInput.prop('disabled', false);

            if (!preserveValues) {
                clearDateInputValue($singleInput);
            }

        } else if (autoOperators.includes(operator)) {
            $singleWrap.hide();
            $rangeWrap.hide();
            $autoWrap.show();
            $autoWrap.find('.date-auto-label').text(getAutoDateOperatorLabel(operator));

            $singleInput.prop('disabled', true);
            $fromInput.prop('disabled', true);
            $toInput.prop('disabled', true);

            if (!preserveValues) {
                clearDateInputValue($singleInput);
                clearDateInputValue($fromInput);
                clearDateInputValue($toInput);
            }

        } else {
            $rangeWrap.hide();
            $autoWrap.hide();
            $singleWrap.show();

            $singleInput.prop('disabled', false);
            $fromInput.prop('disabled', true);
            $toInput.prop('disabled', true);

            if (!preserveValues) {
                clearDateInputValue($fromInput);
                clearDateInputValue($toInput);
            }
        }
    }

    function applyAllDateModes() {
        $root.find('.search-field-block[data-input-type="date"]').each(function() {
            toggleDateMode($(this), null, true);
        });
    }

    function resetForm(clearSavedView = true) {
        $root.find('.search-field-block').each(function() {
            const $block = $(this);
            const inputType = $block.data('input-type');

            if (inputType === 'date') {
                const $operator = $block.find('.date-operator');
                $operator.val($operator.find('option:first').val() || '').trigger('change.select2');

                clearDateInputValue($block.find('.date-single-input'));
                clearDateInputValue($block.find('.date-from-input'));
                clearDateInputValue($block.find('.date-to-input'));

                toggleDateMode($block, $operator.val(), true);

            } else if (inputType === 'select') {
                const $op = $block.find('.search-operator').first();
                $op.val($op.find('option:first').val() || '').trigger('change');
                $block.find('.select2-single-row').val(null).trigger('change');

            } else if (inputType === 'multiselect') {
                const $op = $block.find('.search-operator').first();
                $op.val($op.find('option:first').val() || '').trigger('change');
                $block.find('.select2-multiple-row').val(null).trigger('change');

            } else {
                const $op = $block.find('.search-operator').first();
                $op.val($op.find('option:first').val() || '').trigger('change');
                $block.find('input[type="text"], input[type="number"]').val('');
            }
        });

        if (clearSavedView) {
            currentSavedFilterId = '';
            currentSavedFilterName = '';
            $savedView.val(null).trigger('change');
        } else if (currentSavedFilterId) {
            $savedView.val(String(currentSavedFilterId)).trigger('change.select2');
        }

        syncSavedFilterButtons();
    }

    function fillLoadedFilters(filters) {
        Object.keys(filters || {}).forEach(function(fieldKey) {
            const row = filters[fieldKey] || {};
            const operator = row.operator || '';
            const value = row.value ?? '';
            const valueTo = row.value_to ?? '';

            const $block = $root.find('.search-field-block[data-field-key="' + fieldKey + '"]');
            if (!$block.length) return;

            const inputType = $block.data('input-type');
            const $singleSelect = $block.find('select[name="filters[' + fieldKey + '][value]"]');
            const $multiSelect = $block.find('select[name="filters[' + fieldKey + '][value][]"]');

            if (inputType === 'date') {
                const $operator = $block.find('.date-operator');
                $operator.val(operator).trigger('change.select2');
                toggleDateMode($block, operator, true);

                if (operator === 'between') {
                    setDateInputValue($block.find('.date-from-input'), value);
                    setDateInputValue($block.find('.date-to-input'), valueTo);
                } else if ([
                    'today',
                    'yesterday',
                    'this_week',
                    'last_week',
                    'this_month',
                    'last_month',
                    'this_year',
                    'last_year'
                ].includes(operator)) {
                    clearDateInputValue($block.find('.date-single-input'));
                    clearDateInputValue($block.find('.date-from-input'));
                    clearDateInputValue($block.find('.date-to-input'));
                } else {
                    setDateInputValue($block.find('.date-single-input'), value);
                }

            } else if ($multiSelect.length) {
                $block.find('.search-operator').first().val(operator).trigger('change');
                $multiSelect.val(Array.isArray(value) ? value : (value ? [value] : [])).trigger('change');

            } else if ($singleSelect.length) {
                $block.find('.search-operator').first().val(operator).trigger('change');
                $singleSelect.val(value).trigger('change');

            } else {
                $block.find('.search-operator').first().val(operator).trigger('change');
                $block.find('[name="filters[' + fieldKey + '][value]"]').val(value);
            }
        });
    }

    function collectCurrentFilters() {
        const filters = {};
        const rawData = $form.serializeArray();

        rawData.forEach(function(item) {
            const match = item.name.match(/^filters\[(.+?)\]\[(.+?)\](\[\])?$/);
            if (!match) return;

            const fieldKey = match[1];
            const key = match[2];
            const isArray = !!match[3];

            if (!filters[fieldKey]) {
                filters[fieldKey] = {};
            }

            if (isArray) {
                if (!Array.isArray(filters[fieldKey][key])) {
                    filters[fieldKey][key] = [];
                }
                if (item.value !== '') {
                    filters[fieldKey][key].push(item.value);
                }
            } else {
                filters[fieldKey][key] = item.value;
            }
        });

        return filters;
    }

    function isEmptyFilterValue(val) {
        if (Array.isArray(val)) return val.length === 0;
        return val === null || val === undefined || String(val).trim() === '';
    }

    function buildAdvRulesFromFilters(filters) {
        const rules = [];

        const autoDateOperators = [
            'today',
            'yesterday',
            'this_week',
            'last_week',
            'this_month',
            'last_month',
            'this_year',
            'last_year'
        ];

        Object.keys(filters || {}).forEach(function(fieldKey) {
            const row = filters[fieldKey] || {};
            const operator = row.operator || '';
            const value = row.value ?? '';
            const valueTo = row.value_to ?? '';

            if (!operator) return;

            if (operator === 'between') {
                if (isEmptyFilterValue(value) || isEmptyFilterValue(valueTo)) return;

                rules.push({
                    field: fieldKey,
                    id: fieldKey,
                    operator: operator,
                    value: value,
                    value_to: valueTo
                });
                return;
            }

            if (autoDateOperators.includes(operator)) {
                rules.push({
                    field: fieldKey,
                    id: fieldKey,
                    operator: operator
                });
                return;
            }

            if (Array.isArray(value)) {
                const cleanValues = value.filter(v => !isEmptyFilterValue(v));
                if (!cleanValues.length) return;

                rules.push({
                    field: fieldKey,
                    id: fieldKey,
                    operator: operator,
                    value: cleanValues
                });
                return;
            }

            if (isEmptyFilterValue(value)) return;

            rules.push({
                field: fieldKey,
                id: fieldKey,
                operator: operator,
                value: value
            });
        });

        return {
            condition: 'AND',
            rules: rules
        };
    }

    function applyCurrentFormFilters() {
        const filters = collectCurrentFilters();
        const advRules = buildAdvRulesFromFilters(filters);

        if (!advRules.rules.length) {
            alert('Please select at least one filter value.');
            return;
        }

        if (typeof window.handleAdvancedSearchResult === 'function') {
            window.handleAdvancedSearchResult({
                status: true,
                filters: filters,
                adv_rules_json: JSON.stringify(advRules)
            });
        }
    }

    $root.on('change', '.date-operator', function() {
        const $block = $(this).closest('.search-field-block');
        toggleDateMode($block, $(this).val(), false);
    });

    $root.on('click', '.btnResetSearch', function() {
        resetForm(true);

        if (typeof window.handleAdvancedSearchResult === 'function') {
            window.handleAdvancedSearchResult({
                status: true,
                filters: {},
                adv_rules_json: ''
            });
        }
    });

    $form.on('submit', function(e) {
        e.preventDefault();
        applyCurrentFormFilters();
    });

    $root.on('click', '.btnSaveView', function() {
        const filters = collectCurrentFilters();

        if (typeof $.confirm === 'function') {
            $.confirm({
                title: 'Save Filter',
                content:
                    '<form class="save-filter-form">' +
                        '<div class="form-group mb-0">' +
                            '<label class="mb-2">Enter filter name</label>' +
                            '<input type="text" placeholder="Filter name" class="filter-name form-control" required />' +
                        '</div>' +
                    '</form>',
                type: 'blue',
                boxWidth: '420px',
                useBootstrap: false,
                buttons: {
                    cancel: { text: 'Cancel' },
                    save: {
                        text: 'Save',
                        btnClass: 'btn-blue',
                        action: function () {
                            const viewName = $.trim(this.$content.find('.filter-name').val());

                            if (viewName === '') {
                                $.alert('Please enter filter name.');
                                return false;
                            }

                            $.ajax({
                                url: saveViewUrl,
                                type: 'POST',
                                data: {
                                    view_name: viewName,
                                    filters: filters
                                },
                                dataType: 'json',
                                success: function(res) {
                                    if (typeof $.alert === 'function') {
                                        $.alert(res.message || 'Saved');
                                    } else {
                                        alert(res.message || 'Saved');
                                    }

                                    if (!res.status) return;

                                    if (res.id) {
                                        const exists = $savedView.find('option[value="' + res.id + '"]').length > 0;
                                        if (!exists) {
                                            $savedView.append($('<option>', { value: res.id, text: viewName }));
                                        }
                                        currentSavedFilterId = String(res.id);
                                        currentSavedFilterName = viewName;
                                        $savedView.val(String(res.id)).trigger('change');
                                    }

                                    syncSavedFilterButtons();

                                    if (typeof window.loadSavedFilters === 'function') {
                                        window.loadSavedFilters(res.id || '');
                                    }
                                },
                                error: function() {
                                    if (typeof $.alert === 'function') {
                                        $.alert('Unable to save filter.');
                                    } else {
                                        alert('Unable to save filter.');
                                    }
                                }
                            });

                            return false;
                        }
                    }
                },
                onContentReady: function () {
                    const jc = this;
                    this.$content.find('.filter-name').focus();
                    this.$content.find('form').on('submit', function (e) {
                        e.preventDefault();
                        jc.$$save.trigger('click');
                    });
                }
            });
        } else {
            const viewName = prompt('Enter filter name');
            if (!viewName || $.trim(viewName) === '') return;

            $.ajax({
                url: saveViewUrl,
                type: 'POST',
                data: {
                    view_name: $.trim(viewName),
                    filters: filters
                },
                dataType: 'json',
                success: function(res) {
                    alert(res.message || 'Saved');

                    if (!res.status) return;

                    if (res.id) {
                        const exists = $savedView.find('option[value="' + res.id + '"]').length > 0;
                        if (!exists) {
                            $savedView.append($('<option>', { value: res.id, text: $.trim(viewName) }));
                        }
                        currentSavedFilterId = String(res.id);
                        currentSavedFilterName = $.trim(viewName);
                        $savedView.val(String(res.id)).trigger('change');
                    }

                    syncSavedFilterButtons();

                    if (typeof window.loadSavedFilters === 'function') {
                        window.loadSavedFilters(res.id || '');
                    }
                },
                error: function() {
                    alert('Unable to save filter.');
                }
            });
        }
    });

    $root.on('click', '.btnUpdateView', function() {
        const selectedId = currentSavedFilterId || $savedView.val();

        if (!selectedId) {
            alert('Please select a saved filter first.');
            return;
        }

        const filters = collectCurrentFilters();

        if (typeof $.confirm === 'function') {
            $.confirm({
                title: 'Update Filter',
                content:
                    '<form class="update-filter-form">' +
                        '<div class="form-group mb-0">' +
                            '<label class="mb-2">Filter name</label>' +
                            '<input type="text" placeholder="Filter name" class="filter-name form-control" value="' + $('<div>').text(currentSavedFilterName).html() + '" required />' +
                        '</div>' +
                    '</form>',
                type: 'orange',
                boxWidth: '420px',
                useBootstrap: false,
                buttons: {
                    cancel: { text: 'Cancel' },
                    update: {
                        text: 'Update',
                        btnClass: 'btn-warning',
                        action: function () {
                            const viewName = $.trim(this.$content.find('.filter-name').val());

                            if (viewName === '') {
                                $.alert('Please enter filter name.');
                                return false;
                            }

                            $.ajax({
                                url: saveViewUrl,
                                type: 'POST',
                                data: {
                                    id: selectedId,
                                    view_name: viewName,
                                    filters: filters
                                },
                                dataType: 'json',
                                success: function(res) {
                                    if (typeof $.alert === 'function') {
                                        $.alert(res.message || 'Updated');
                                    } else {
                                        alert(res.message || 'Updated');
                                    }

                                    if (!res.status) return;

                                    currentSavedFilterId = String(res.id || selectedId);
                                    currentSavedFilterName = viewName;

                                    const $opt = $savedView.find('option[value="' + selectedId + '"]');
                                    if ($opt.length) {
                                        $opt.text(viewName);
                                    }

                                    $savedView.val(String(currentSavedFilterId)).trigger('change');
                                    syncSavedFilterButtons();

                                    if (typeof window.loadSavedFilters === 'function') {
                                        window.loadSavedFilters(currentSavedFilterId);
                                    }
                                },
                                error: function() {
                                    if (typeof $.alert === 'function') {
                                        $.alert('Unable to update filter.');
                                    } else {
                                        alert('Unable to update filter.');
                                    }
                                }
                            });

                            return false;
                        }
                    }
                },
                onContentReady: function () {
                    const jc = this;
                    this.$content.find('.filter-name').focus().select();
                    this.$content.find('form').on('submit', function (e) {
                        e.preventDefault();
                        jc.$$update.trigger('click');
                    });
                }
            });
        } else {
            const viewName = prompt('Enter filter name', currentSavedFilterName || '');
            if (!viewName || $.trim(viewName) === '') return;

            $.ajax({
                url: saveViewUrl,
                type: 'POST',
                data: {
                    id: selectedId,
                    view_name: $.trim(viewName),
                    filters: filters
                },
                dataType: 'json',
                success: function(res) {
                    alert(res.message || 'Updated');

                    if (!res.status) return;

                    currentSavedFilterId = String(res.id || selectedId);
                    currentSavedFilterName = $.trim(viewName);

                    const $opt = $savedView.find('option[value="' + selectedId + '"]');
                    if ($opt.length) {
                        $opt.text($.trim(viewName));
                    }

                    $savedView.val(String(currentSavedFilterId)).trigger('change');
                    syncSavedFilterButtons();

                    if (typeof window.loadSavedFilters === 'function') {
                        window.loadSavedFilters(currentSavedFilterId);
                    }
                },
                error: function() {
                    alert('Unable to update filter.');
                }
            });
        }
    });

    $root.on('click', '.btnDeleteView', function() {
        const selectedId = currentSavedFilterId || $savedView.val();

        if (!selectedId) {
            alert('Please select a saved filter first.');
            return;
        }

        const selectedText = currentSavedFilterName || $savedView.find('option:selected').text();

        const doDelete = function() {
            $.ajax({
                url: deleteViewBaseUrl + selectedId,
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    if (typeof $.alert === 'function') {
                        $.alert(res.message || 'Deleted');
                    } else {
                        alert(res.message || 'Deleted');
                    }

                    if (!res.status) return;

                    currentSavedFilterId = '';
                    currentSavedFilterName = '';

                    $savedView.find('option[value="' + selectedId + '"]').remove();
                    $savedView.val('').trigger('change');

                    resetForm(false);
                    syncSavedFilterButtons();

                    if (typeof window.loadSavedFilters === 'function') {
                        window.loadSavedFilters();
                    }

                    if (typeof window.handleAdvancedSearchResult === 'function') {
                        window.handleAdvancedSearchResult({
                            status: true,
                            filters: {},
                            adv_rules_json: ''
                        });
                    }
                },
                error: function() {
                    if (typeof $.alert === 'function') {
                        $.alert('Unable to delete filter.');
                    } else {
                        alert('Unable to delete filter.');
                    }
                }
            });
        };

        if (typeof $.confirm === 'function') {
            $.confirm({
                title: 'Delete Filter',
                content: 'Are you sure you want to delete filter <b>' + $('<div>').text(selectedText).html() + '</b>?',
                type: 'red',
                boxWidth: '420px',
                useBootstrap: false,
                buttons: {
                    cancel: { text: 'Cancel' },
                    delete: {
                        text: 'Delete',
                        btnClass: 'btn-danger',
                        action: function () {
                            doDelete();
                        }
                    }
                }
            });
        } else {
            if (!confirm('Are you sure you want to delete this filter?')) return;
            doDelete();
        }
    });

    $savedView.on('change', function() {
        const id = $(this).val();

        currentSavedFilterId = id || '';
        currentSavedFilterName = $(this).find('option:selected').text() || '';
        syncSavedFilterButtons();

        if (!id) {
            resetForm(false);

            if (typeof window.handleAdvancedSearchResult === 'function') {
                window.handleAdvancedSearchResult({
                    status: true,
                    filters: {},
                    adv_rules_json: ''
                });
            }
            return;
        }

        $.ajax({
            url: loadViewBaseUrl + id,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (!res.status) return;

                currentSavedFilterId = String(res.id || id);
                currentSavedFilterName = res.view_name || currentSavedFilterName;

                resetForm(false);
                $savedView.val(String(currentSavedFilterId)).trigger('change.select2');

                fillLoadedFilters(res.filters || {});
                syncSavedFilterButtons();

                const advRules = buildAdvRulesFromFilters(res.filters || {});

                if (typeof window.handleAdvancedSearchResult === 'function') {
                    window.handleAdvancedSearchResult({
                        status: true,
                        filters: res.filters || {},
                        adv_rules_json: JSON.stringify(advRules)
                    });
                }
            },
            error: function() {
                alert('Unable to load saved filter.');
            }
        });
    });

    window.initAdvanceSearchPartial = function(selector) {
        const $scope = selector ? $(selector) : $root;

        ensureSelect2($scope.find('.savedViewId'), {
            width: '100%',
            placeholder: 'Select saved filter',
            allowClear: true
        });

        $scope.find('.search-operator').each(function() {
            ensureSelect2($(this), {
                width: '100%',
                minimumResultsForSearch: Infinity
            });
        });

        $scope.find('.select2-single-row').each(function() {
            ensureSelect2($(this), {
                width: '100%',
                placeholder: 'Select',
                allowClear: true
            });
        });

        $scope.find('.select2-multiple-row').each(function() {
            ensureSelect2($(this), {
                width: '100%',
                placeholder: 'Select options'
            });
        });

        ensureFlatpickr($scope.find('.flatpickr-date'));

        $scope.find('.search-field-block[data-input-type="date"]').each(function() {
            toggleDateMode($(this), null, true);
        });
    };

    window.toggleAdvanceSearchPartial = function(selector) {
        const $target = selector ? $(selector) : $root;
        $target.toggleClass('advance-search-hidden');

        if (!$target.hasClass('advance-search-hidden')) {
            setTimeout(function() {
                window.initAdvanceSearchPartial($target);
            }, 50);
        }
    };

    initPlugins();
    applyAllDateModes();
    syncSavedFilterButtons();
})();
</script>