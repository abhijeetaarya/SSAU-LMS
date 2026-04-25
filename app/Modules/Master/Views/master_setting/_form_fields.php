<?php
// Available: $meta, $row, $key, $fieldOptions (optional)

function field_col(array $fieldMeta): string
{
    if (!empty($fieldMeta['col'])) return (string)$fieldMeta['col'];

    $type = $fieldMeta['type'] ?? 'text';
    if ($type === 'textarea') return 'col-12';

    return 'col-12 col-md-6 col-lg-4';
}

function field_value(string $name, array $row, array $fieldMeta)
{
    // existing value (edit)
    if (array_key_exists($name, $row)) return $row[$name];

    // default (add)
    if (array_key_exists('default', $fieldMeta)) return $fieldMeta['default'];

    return '';
}
?>

<?= csrf_field(); ?>

<div class="row g-3">

<?php foreach ($meta['fields'] as $fieldName => $fieldMeta): ?>
    <?php
        $label = $fieldMeta['label'] ?? ucfirst($fieldName);
        $type  = $fieldMeta['type'] ?? 'text';
        $value = field_value($fieldName, $row ?? [], $fieldMeta);
        $col   = field_col($fieldMeta);

        // Convert MySQL date (Y-m-d) to display format (d-M-Y) for date fields
        if ($type === 'date' && !empty($value) && $value !== '0000-00-00') {
            $value = function_exists('date_display') ? date_display($value) : date('d-M-Y', strtotime($value));
        }

        // show_if support
        $showIf = $fieldMeta['show_if'] ?? null;
        $showIfField = is_array($showIf) ? ($showIf['field'] ?? '') : '';
        $showIfValue = is_array($showIf) ? ($showIf['value'] ?? '') : '';
        $showIfAttr  = $showIfField ? 'data-show-if-field="'.esc($showIfField).'" data-show-if-value="'.esc((string)$showIfValue).'"' : '';

        // readonly support
        $readonly = !empty($fieldMeta['readonly']);
        $roAttr = $readonly ? 'readonly' : '';
        $disabledAttr = (!empty($fieldMeta['disabled'])) ? 'disabled' : '';
    ?>

    <div class="<?= esc($col); ?>" <?= $showIfAttr; ?>>
        <label class="form-label mb-1"><?= esc($label); ?></label>

        <?php if ($type === 'select'): ?>
            <select name="<?= esc($fieldName); ?>" class="form-select" <?= $disabledAttr; ?>>
                <option value="">Select</option>
                <?php foreach (($fieldMeta['options'] ?? []) as $optValue => $optLabel): ?>
                    <option value="<?= esc($optValue); ?>" <?= (string)$value === (string)$optValue ? 'selected' : ''; ?>>
                        <?= esc($optLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>

        <?php elseif ($type === 'select_db'): ?>
            <?php $options = $fieldOptions[$fieldName] ?? []; ?>
            <select name="<?= esc($fieldName); ?>" class="form-select" <?= $disabledAttr; ?>>
                <?php if (!empty($fieldMeta['allow_zero'])): ?>
                    <option value="0" <?= ((string)$value === '0') ? 'selected' : ''; ?>>None</option>
                <?php else: ?>
                    <option value="">Select</option>
                <?php endif; ?>
                <?php foreach ($options as $optValue => $optLabel): ?>
                    <option value="<?= esc($optValue); ?>" <?= (string)$value === (string)$optValue ? 'selected' : ''; ?>>
                        <?= esc($optLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>

        <?php elseif ($type === 'textarea'): ?>
            <textarea name="<?= esc($fieldName); ?>" class="form-control" rows="<?= esc($fieldMeta['rows'] ?? 3); ?>" <?= $roAttr; ?> <?= $disabledAttr; ?>><?= esc((string)$value); ?></textarea>

        <?php elseif ($type === 'date'): ?>
            <input type="text"
                   name="<?= esc($fieldName); ?>"
                   class="form-control js-date"
                   value="<?= esc((string)$value); ?>"
                   placeholder="Select date"
                   <?= $roAttr; ?> <?= $disabledAttr; ?> />

        <?php elseif ($type === 'number'): ?>
            <input type="number"
                   name="<?= esc($fieldName); ?>"
                   class="form-control"
                   value="<?= esc((string)$value); ?>"
                   step="<?= esc($fieldMeta['step'] ?? '1'); ?>"
                   <?= $roAttr; ?> <?= $disabledAttr; ?> />

        <?php else: ?>
            <input type="text"
                   name="<?= esc($fieldName); ?>"
                   class="form-control"
                   value="<?= esc((string)$value); ?>"
                   <?= $roAttr; ?> <?= $disabledAttr; ?> />
        <?php endif; ?>

        <?php if (!empty($fieldMeta['help'])): ?>
            <div class="form-text"><?= esc($fieldMeta['help']); ?></div>
        <?php endif; ?>
    </div>

<?php endforeach; ?>

</div>
