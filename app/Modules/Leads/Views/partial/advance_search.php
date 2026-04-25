<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.search-card {
    border: 0;
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(16,24,40,.08);
}

.filter-builder-toolbar {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: end;
}

.filter-builder-toolbar > div {
    flex: 1 1 260px;
}

.filter-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.filter-row {
    border: 1px solid #e9ecef;
    border-radius: 14px;
    padding: 14px;
    background: #fff;
}

.filter-row-inner {
    display: grid;
    grid-template-columns: 220px 180px minmax(260px, 1fr) 56px;
    gap: 12px;
    align-items: start;
}

.filter-value-wrap {
    min-width: 0;
}

.filter-value-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.filter-empty {
    padding: 30px;
    border: 1px dashed #d0d5dd;
    border-radius: 14px;
    text-align: center;
    color: #6c757d;
    background: #fafafa;
}

.builder-actions {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 18px;
}

.builder-left-actions,
.builder-right-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.select2-container--default .select2-selection--single,
.select2-container--default .select2-selection--multiple {
    border: 1px solid #ced4da;
    min-height: 38px;
    border-radius: 0.375rem;
}

.select2-container--default .select2-selection--single {
    height: 38px;
    padding-top: 4px;
}

.flatpickr-input {
    background: #fff !important;
}

.saved-view-top {
    margin-bottom: 18px;
}

.saved-view-top .row > div {
    margin-bottom: 12px;
}

@media (max-width: 991px) {
    .filter-row-inner {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
$fieldMeta = [];
foreach ($groupedFields as $section) {
    foreach ($section['fields'] as $field) {
        $fieldMeta[$field['field_key']] = [
            'field_key'      => $field['field_key'],
            'field_label'    => $field['field_label'],
            'input_type'     => $field['input_type'],
            'operator_type'  => $field['operator_type'],
            'operators'      => $field['operators'],
            'options'        => $field['options'] ?? [],
            'placeholder'    => $field['placeholder'] ?? '',
            'group_name'     => $section['group']['group_name'] ?? 'Other',
        ];
    }
}
?>

<div class="container-xxl py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1">Advanced Lead Search</h4>
            <div class="text-muted small">Build filters dynamically with a cleaner search experience</div>
        </div>
    </div>

    <div class="card search-card mb-4">
        <div class="card-body">
            <div class="saved-view-top">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Saved Views</label>
                        <select id="savedViewId" class="form-select">
                            <option value="">Select saved view</option>
                            <?php foreach ($savedViews as $view): ?>
                                <option value="<?= (int) $view['id'] ?>"><?= esc($view['view_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Save Current Filters As</label>
                        <input type="text" id="view_name" class="form-control" placeholder="Enter view name">
                    </div>

                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" class="btn btn-outline-primary w-100" id="btnSaveView">
                            <i class="bi bi-bookmark-plus"></i> Save View
                        </button>
                    </div>
                </div>
            </div>

            <form id="advancedSearchForm">
                <?= csrf_field() ?>

                <div class="filter-builder-toolbar mb-3">
                    <div>
                        <button type="button" class="btn btn-primary" id="btnAddFilter">
                            <i class="bi bi-plus-circle"></i> Add Filter
                        </button>
                    </div>
                </div>

                <div id="filterList" class="filter-list">
                    <div id="filterEmptyState" class="filter-empty">
                        No filters added yet. Click <strong>Add Filter</strong> to start.
                    </div>
                </div>

                <div class="builder-actions">
                    <div class="builder-left-actions">
                        <button type="button" class="btn btn-outline-secondary" id="btnResetSearch">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </button>
                    </div>

                    <div class="builder-right-actions">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card search-card">
        <div class="card-body">
            <table id="leadSearchTable" class="table table-bordered table-striped align-middle w-100">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>State</th>
                        <th>Vendor ID</th>
                        <th>Sales Rep ID</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.searchFieldMeta = <?= json_encode($fieldMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
$(function () {
    const searchUrl       = "<?= site_url('lead-advanced-search/search') ?>";
    const saveViewUrl     = "<?= site_url('lead-advanced-search/save-view') ?>";
    const loadViewBaseUrl = "<?= site_url('lead-advanced-search/load-view') ?>/";
    const fieldMeta       = window.searchFieldMeta || {};
    let rowIndex          = 0;

    const table = $('#leadSearchTable').DataTable({
        processing: true,
        serverSide: false,
        searching: false,
        ordering: true,
        pageLength: 25,
        data: [],
        columns: [
            { data: 'id' },
            { data: 'first_name' },
            { data: 'last_name' },
            { data: 'email' },
            { data: 'mobile_no' },
            { data: 'state' },
            { data: 'vendor_id' },
            { data: 'sales_rep_id' },
            { data: 'created_at' }
        ]
    });

    $('#savedViewId').select2({
        width: '100%',
        placeholder: 'Select saved view'
    });

    function refreshEmptyState() {
        if ($('#filterList .filter-row').length > 0) {
            $('#filterEmptyState').hide();
        } else {
            $('#filterEmptyState').show();
        }
    }

    function getFieldOptionsHtml(selectedFieldKey = '') {
        let html = '<option value="">Select field</option>';

        Object.keys(fieldMeta).forEach(function(key) {
            const item = fieldMeta[key];
            const selected = key === selectedFieldKey ? 'selected' : '';
            html += `<option value="${escapeHtml(key)}" ${selected}>${escapeHtml(item.field_label)}</option>`;
        });

        return html;
    }

    function getOperatorOptionsHtml(fieldKey, selectedOperator = '') {
        if (!fieldMeta[fieldKey]) {
            return '<option value="">Select operator</option>';
        }

        const operators = fieldMeta[fieldKey].operators || {};
        let html = '';

        Object.keys(operators).forEach(function(opKey) {
            const selected = opKey === selectedOperator ? 'selected' : '';
            html += `<option value="${escapeHtml(opKey)}" ${selected}>${escapeHtml(operators[opKey])}</option>`;
        });

        return html;
    }

    function buildValueInput(fieldKey, rowIdx, rowData = {}) {
        if (!fieldMeta[fieldKey]) {
            return '<input type="text" class="form-control" disabled placeholder="Select field first">';
        }

        const field = fieldMeta[fieldKey];
        const value = rowData.value ?? '';
        const valueTo = rowData.value_to ?? '';
        const inputName = `rules[${rowIdx}][value]`;
        const inputNameTo = `rules[${rowIdx}][value_to]`;

        if (field.input_type === 'text') {
            return `
                <input type="text"
                       name="${inputName}"
                       class="form-control"
                       placeholder="${escapeHtml(field.placeholder || 'Enter value')}"
                       value="${escapeHtml(String(value))}">
            `;
        }

        if (field.input_type === 'number') {
            return `
                <input type="number"
                       name="${inputName}"
                       class="form-control"
                       placeholder="${escapeHtml(field.placeholder || 'Enter value')}"
                       value="${escapeHtml(String(value))}">
            `;
        }

        if (field.input_type === 'date') {
            const operator = rowData.operator || 'on';

            if (operator === 'between') {
                return `
                    <div class="filter-value-grid-2">
                        <input type="text"
                               name="${inputName}"
                               class="form-control flatpickr-date"
                               placeholder="From date"
                               value="${escapeHtml(String(value))}"
                               autocomplete="off">

                        <input type="text"
                               name="${inputNameTo}"
                               class="form-control flatpickr-date"
                               placeholder="To date"
                               value="${escapeHtml(String(valueTo))}"
                               autocomplete="off">
                    </div>
                `;
            }

            return `
                <input type="text"
                       name="${inputName}"
                       class="form-control flatpickr-date"
                       placeholder="Select date"
                       value="${escapeHtml(String(value))}"
                       autocomplete="off">
            `;
        }

        if (field.input_type === 'select') {
            let options = '<option value="">Select</option>';
            (field.options || []).forEach(function(opt) {
                const selected = String(opt.id) === String(value) ? 'selected' : '';
                options += `<option value="${escapeHtml(String(opt.id))}" ${selected}>${escapeHtml(String(opt.text))}</option>`;
            });

            return `
                <select name="${inputName}" class="form-select select2-single-row">
                    ${options}
                </select>
            `;
        }

        if (field.input_type === 'multiselect') {
            let options = '';
            const selectedValues = Array.isArray(value) ? value.map(String) : [];

            (field.options || []).forEach(function(opt) {
                const selected = selectedValues.includes(String(opt.id)) ? 'selected' : '';
                options += `<option value="${escapeHtml(String(opt.id))}" ${selected}>${escapeHtml(String(opt.text))}</option>`;
            });

            return `
                <select name="rules[${rowIdx}][value][]" class="form-select select2-multiple-row" multiple>
                    ${options}
                </select>
            `;
        }

        return `
            <input type="text"
                   name="${inputName}"
                   class="form-control"
                   placeholder="Enter value"
                   value="${escapeHtml(String(value))}">
        `;
    }

    function createFilterRow(rowData = {}) {
        const idx = rowIndex++;
        const fieldKey = rowData.field_key || '';
        const selectedOperator = rowData.operator || '';

        const html = `
            <div class="filter-row" data-row-index="${idx}">
                <div class="filter-row-inner">
                    <div>
                        <label class="form-label">Field</label>
                        <select name="rules[${idx}][field_key]" class="form-select filter-field-select">
                            ${getFieldOptionsHtml(fieldKey)}
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Operator</label>
                        <select name="rules[${idx}][operator]" class="form-select filter-operator-select">
                            ${fieldKey ? getOperatorOptionsHtml(fieldKey, selectedOperator) : '<option value="">Select operator</option>'}
                        </select>
                    </div>

                    <div class="filter-value-wrap">
                        <label class="form-label">Value</label>
                        <div class="filter-value-container">
                            ${fieldKey ? buildValueInput(fieldKey, idx, rowData) : '<input type="text" class="form-control" disabled placeholder="Select field first">'}
                        </div>
                    </div>

                    <div>
                        <label class="form-label d-block">&nbsp;</label>
                        <button type="button" class="btn btn-outline-danger btn-remove-filter w-100">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;

        $('#filterList').append(html);

        const $row = $('#filterList .filter-row').last();
        initRowPlugins($row);
        refreshEmptyState();
    }

    function initRowPlugins($row) {
        $row.find('.filter-field-select').select2({
            width: '100%',
            placeholder: 'Select field'
        });

        $row.find('.filter-operator-select').select2({
            width: '100%',
            minimumResultsForSearch: Infinity
        });

        $row.find('.select2-single-row').select2({
            width: '100%',
            placeholder: 'Select',
            allowClear: true
        });

        $row.find('.select2-multiple-row').select2({
            width: '100%',
            placeholder: 'Select options'
        });

        $row.find('.flatpickr-date').flatpickr({
            dateFormat: 'Y-m-d',
            allowInput: true
        });
    }

    function rebuildOperatorAndValue($row) {
        const idx = $row.data('row-index');
        const fieldKey = $row.find('.filter-field-select').val() || '';
        const $operator = $row.find('.filter-operator-select');

        $operator.html(fieldKey ? getOperatorOptionsHtml(fieldKey) : '<option value="">Select operator</option>');
        $operator.trigger('change.select2');

        const operatorVal = $operator.val() || '';
        const valueHtml = fieldKey
            ? buildValueInput(fieldKey, idx, { operator: operatorVal })
            : '<input type="text" class="form-control" disabled placeholder="Select field first">';

        $row.find('.filter-value-container').html(valueHtml);
        initRowPlugins($row);
    }

    function rebuildValueOnly($row) {
        const idx = $row.data('row-index');
        const fieldKey = $row.find('.filter-field-select').val() || '';
        const operatorVal = $row.find('.filter-operator-select').val() || '';

        const valueHtml = fieldKey
            ? buildValueInput(fieldKey, idx, { operator: operatorVal })
            : '<input type="text" class="form-control" disabled placeholder="Select field first">';

        $row.find('.filter-value-container').html(valueHtml);
        initRowPlugins($row);
    }

    function collectRulesForSave() {
        return $('#advancedSearchForm').serializeArray();
    }

    function resetBuilder() {
        $('#filterList .filter-row').remove();
        refreshEmptyState();

        $('#advancedSearchForm')[0].reset();
        $('#savedViewId').val(null).trigger('change');
        $('#view_name').val('');
        table.clear().draw();
    }

    function escapeHtml(value) {
        return $('<div>').text(value).html();
    }

    $('#btnAddFilter').on('click', function () {
        createFilterRow();
    });

    $(document).on('change', '.filter-field-select', function () {
        const $row = $(this).closest('.filter-row');
        rebuildOperatorAndValue($row);
    });

    $(document).on('change', '.filter-operator-select', function () {
        const $row = $(this).closest('.filter-row');
        rebuildValueOnly($row);
    });

    $(document).on('click', '.btn-remove-filter', function () {
        $(this).closest('.filter-row').remove();
        refreshEmptyState();
    });

    $('#advancedSearchForm').on('submit', function (e) {
        e.preventDefault();

        $.ajax({
            url: searchUrl,
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status) {
                    table.clear().rows.add(res.data).draw();
                } else {
                    table.clear().draw();
                }
            },
            error: function () {
                alert('Something went wrong while searching.');
            }
        });
    });

    $('#btnResetSearch').on('click', function () {
        resetBuilder();
    });

    $('#btnSaveView').on('click', function () {
        const viewName = $('#view_name').val().trim();

        if (viewName === '') {
            alert('Please enter view name.');
            return;
        }

        const formData = collectRulesForSave();
        formData.push({ name: 'view_name', value: viewName });

        $.ajax({
            url: saveViewUrl,
            type: 'POST',
            data: $.param(formData),
            dataType: 'json',
            success: function (res) {
                alert(res.message || 'Saved');
                if (res.status) {
                    location.reload();
                }
            },
            error: function () {
                alert('Unable to save view.');
            }
        });
    });

    $('#savedViewId').on('change', function () {
        const id = $(this).val();
        if (!id) return;

        $.ajax({
            url: loadViewBaseUrl + id,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (!res.status) return;

                resetBuilder();

                let rules = [];

                if (res.rules && Array.isArray(res.rules)) {
                    rules = res.rules;
                } else if (res.filters) {
                    Object.keys(res.filters).forEach(function(fieldKey) {
                        const row = res.filters[fieldKey];
                        rules.push({
                            field_key: fieldKey,
                            operator: row.operator || '',
                            value: row.value ?? '',
                            value_to: row.value_to ?? ''
                        });
                    });
                }

                if (rules.length === 0) {
                    refreshEmptyState();
                    return;
                }

                rules.forEach(function(rule) {
                    createFilterRow(rule);
                });
            }
        });
    });
});
</script>

<?= $this->endSection() ?>