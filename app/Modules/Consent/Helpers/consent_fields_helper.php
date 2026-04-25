<?php

if (!function_exists('cf_value')) {
    function cf_value(array $values, int $fieldId, $default = '')
    {
        return $values[$fieldId] ?? $default;
    }
}

if (!function_exists('cf_value_safe')) {
    function cf_value_safe(array $values, int $fieldId, $default = '')
    {
        if ($fieldId <= 0) return $default;

        // map format: [field_id => value]
        if (isset($values[$fieldId])) return $values[$fieldId];

        // rows format: [ ['field_id'=>X,'value'=>Y], ... ]
        foreach ($values as $r) {
            if ((int)($r['field_id'] ?? 0) === $fieldId) {
                return $r['value'] ?? $default;
            }
        }
        return $default;
    }
}

if (!function_exists('cf_is_checked')) {
    function cf_is_checked($currentValue, string $needle): bool
    {
        if (is_array($currentValue)) return in_array($needle, $currentValue, true);

        // if stored as JSON array
        if (is_string($currentValue) && strlen($currentValue) && ($currentValue[0] === '[' || $currentValue[0] === '{')) {
            $tmp = json_decode($currentValue, true);
            if (is_array($tmp)) return in_array($needle, $tmp, true);
        }

        return (string)$currentValue === (string)$needle;
    }
}

if (!function_exists('cf_decode_multi')) {
    function cf_decode_multi($value): array
    {
        if (is_array($value)) return $value;
        if (!is_string($value) || $value === '') return [];

        $trim = ltrim($value);
        if ($trim && ($trim[0] === '[' || $trim[0] === '{')) {
            $tmp = json_decode($value, true);
            if (is_array($tmp)) return $tmp;
        }

        // fallback comma list
        if (str_contains($value, ',')) {
            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }

        return [$value];
    }
}

if (!function_exists('cf_field_meta')) {
    /**
     * Normalize field record into a consistent meta array.
     */
    function cf_field_meta(array $field): array
    {
        $id    = (int)($field['id'] ?? 0);
        $label = (string)($field['label'] ?? ($field['name'] ?? 'Field'));
        $type  = strtolower((string)($field['type'] ?? 'text'));

        // Option key:
        // Prefer option_set_id if you have it, otherwise fallback to field id
        $optionKey = (int)($field['option_set_id'] ?? 0);
		if ($optionKey <= 0) $optionKey = (int)($field['id'] ?? 0);

        return [
            'id'          => $id,
            'label'       => $label,
            'type'        => $type,
            'required'    => !empty($field['is_required']),
            'multiple'   => !empty($field['is_multiple']),
			'ui_width'    => (string)($field['ui_width'] ?? 'col-md-6'),
            'placeholder' => (string)($field['placeholder'] ?? ''),
            'help_text'   => (string)($field['help_text'] ?? ''),
            'option_set'  => $optionKey,                      // ✅ now works for field_id too
            'name'        => $id > 0 ? "cf_{$id}" : 'cf_0',
        ];
    }
}

if (!function_exists('cf_options_for_set')) {
    function cf_options_for_set(array $optionsBySet, int $setId): array
    {
        return ($setId > 0 && isset($optionsBySet[$setId]) && is_array($optionsBySet[$setId]))
            ? $optionsBySet[$setId]
            : [];
    }
}

if (!function_exists('cf_option_label')) {
    /**
     * Convert stored option value => human label using option set rows.
     */
    function cf_option_label(array $optionsBySet, int $setId, string $value): string
    {
        if ($setId <= 0 || $value === '') return $value;
        $opts = cf_options_for_set($optionsBySet, $setId);

        foreach ($opts as $o) {
            $val = (string)($o['value_key'] ?? $o['value'] ?? '');
            if ($val === $value) {
                return (string)($o['label'] ?? $val);
            }
        }
        return $value;
    }
}

if (!function_exists('cf_value_display')) {
    /**
     * Convert stored value into display text for read-only contexts (PDF).
     */
    function cf_value_display(array $meta, array $optionsBySet, $cur): string
    {
        $type  = $meta['type'];
        $setId = (int)$meta['option_set'];

        if (is_array($cur)) {
            $cur = json_encode($cur);
        }
        $cur = (string)$cur;

        if ($type === 'checkbox') {
            $arr = cf_decode_multi($cur);
            $labels = [];
            foreach ((array)$arr as $v) {
                $v = (string)$v;
                if ($v === '') continue;
                $labels[] = cf_option_label($optionsBySet, $setId, $v);
            }
            return $labels ? implode(', ', $labels) : '';
        }

        if ($type === 'select' || $type === 'radio') {
            return $cur !== '' ? cf_option_label($optionsBySet, $setId, $cur) : '';
        }

        return $cur;
    }
}

if (!function_exists('cf_render_label')) {
    function cf_render_label(array $meta, bool $isPdf = false): string
    {
        $label = '<label class="'.($isPdf ? '' : 'form-label').'">'.esc($meta['label']);
        if (!empty($meta['required'])) {
            $label .= ' <span class="'.($isPdf ? '' : 'text-danger').'">*</span>';
        }
        $label .= '</label>';
        return $label;
    }
}

if (!function_exists('cf_render_help')) {
    function cf_render_help(array $meta, bool $isPdf = false): string
    {
        if (empty($meta['help_text'])) return '';
        return '<div class="'.($isPdf ? '' : 'form-text').'">'.esc($meta['help_text']).'</div>';
    }
}

if (!function_exists('cf_render_input_html')) {
    /**
     * Render input controls for browser (Bootstrap 5).
     */
    function cf_render_input_html(array $meta, array $optionsBySet, $cur): string
    {
        $name = $meta['name'];
        $req  = !empty($meta['required']);
        $ph   = $meta['placeholder'];
        $type = $meta['type'];
        $setId = (int)$meta['option_set'];

        $curStr = is_array($cur) ? json_encode($cur) : (string)$cur;

        // Simple inputs
        if (in_array($type, ['text','number','date'], true)) {
            $inputType = ($type === 'text') ? 'text' : (($type === 'number') ? 'number' : 'date');

            return '<input type="'.$inputType.'" class="form-control"'
                .' name="'.esc($name).'"'
                .' value="'.esc($curStr).'"'
                .($ph ? ' placeholder="'.esc($ph).'"' : '')
                .($req ? ' required' : '')
                .' />';
        }

        // textarea
        if ($type === 'textarea') {
            return '<textarea class="form-control" rows="3"'
                .' name="'.esc($name).'"'
                .($ph ? ' placeholder="'.esc($ph).'"' : '')
                .($req ? ' required' : '')
                .'>'.esc($curStr).'</textarea>';
        }

        // select/radio/checkbox
        if (in_array($type, ['select','radio','checkbox'], true)) {
            $opts = cf_options_for_set($optionsBySet, $setId);
            $html = '';

            if ($type === 'select') {
                $html .= '<select class="form-select" name="'.esc($name).'" '.($req ? 'required' : '').'>';
                $html .= '<option value="">Select</option>';
                foreach ($opts as $o) {
                    $val = (string)($o['value_key'] ?? $o['value'] ?? '');
                    $lab = (string)($o['label'] ?? $val);
                    $sel = ($curStr === $val) ? ' selected' : '';
                    $html .= '<option value="'.esc($val).'"'.$sel.'>'.esc($lab).'</option>';
                }
                $html .= '</select>';
                return $html;
            }

            if ($type === 'radio') {
                foreach ($opts as $idx => $o) {
                    $val = (string)($o['value_key'] ?? $o['value'] ?? '');
                    $lab = (string)($o['label'] ?? $val);
                    $checked = ($curStr === $val) ? ' checked' : '';
                    $rid = $name . '_' . $idx;

                    $html .= '<div class="form-check form-check-inline me-3">';
                    $html .= '<input class="form-check-input" type="radio"'
                        .' id="'.esc($rid).'"'
                        .' name="'.esc($name).'"'
                        .' value="'.esc($val).'"'.$checked
                        .($req ? ' required' : '')
                        .' />';
                    $html .= '<label class="form-check-label" for="'.esc($rid).'">'.esc($lab).'</label>';
                    $html .= '</div>';
                }
                return $html;
            }

            if ($type === 'checkbox') {

    $opts = cf_options_for_set($optionsBySet, $setId);

    // ✅ CASE 1: Single checkbox (confirm)
    if (empty($meta['multiple']) || empty($opts)) {

        $checked = ((string)$curStr === '1') ? ' checked' : '';
        $idAttr  = $name . '_chk';
        $labelText = $ph ?: ($meta['label'] ?? 'Confirm');

        $html  = '<div class="form-check">';
        $html .= '<input class="form-check-input" type="checkbox"'
            .' id="'.esc($idAttr).'"'
            .' name="'.esc($name).'"'
            .' value="1"'.$checked
            .($req ? ' required' : '')
            .' />';
        $html .= '<label class="form-check-label" for="'.esc($idAttr).'">'.esc($labelText).'</label>';
        $html .= '</div>';

        return $html;
    }

    // ✅ CASE 2: Multi checkbox options
    $arr = cf_decode_multi($curStr);
    $html = '<div class="d-flex flex-wrap gap-3">';

    foreach ($opts as $idx => $o) {
        $val = (string)($o['value_key'] ?? $o['value'] ?? '');
        $lab = (string)($o['label'] ?? $val);
        $checked = cf_is_checked($arr, $val) ? ' checked' : '';
        $cid = $name . '_' . $idx;

        $html .= '<label class="form-check form-check-inline m-0">';
        $html .= '<input class="form-check-input" type="checkbox"'
            .' id="'.esc($cid).'"'
            .' name="'.esc($name).'[]"'   // multi
            .' value="'.esc($val).'"'.$checked
            .' />';
        $html .= '<span class="form-check-label">'.esc($lab).'</span>';
        $html .= '</label>';
    }

    $html .= '</div>';
    return $html;
}
        }

        // fallback
        return '<input type="text" class="form-control" name="'.esc($name).'" value="'.esc($curStr).'" '.($req ? 'required' : '').' />';
    }
}

if (!function_exists('cf_render_pdf_row')) {
    /**
     * Render a PDF-safe table row (read-only).
     */
    function cf_render_pdf_row(array $meta, array $optionsBySet, $cur): string
    {
        $val = cf_value_display($meta, $optionsBySet, $cur);
        $val = trim((string)$val);
        if ($val === '') $val = '-';

        return '<tr>'
            . '<td style="width:35%;padding:6px 8px;border:1px solid #e5edf8;background:#f8fbff;font-weight:700;">'
            . esc($meta['label']) . (!empty($meta['required']) ? ' *' : '')
            . '</td>'
            . '<td style="padding:6px 8px;border:1px solid #e5edf8;">'
            . esc($val)
            . '</td>'
            . '</tr>';
    }
}

if (!function_exists('render_custom_field')) {
    /**
     * Render ONE field. Uses cfg['pdf'] to switch rendering mode.
     */
    function render_custom_field(array $field, array $optionsBySet, array $values, array $cfg = []): string
    {
        $isPdf = !empty($cfg['pdf']);
        $meta  = cf_field_meta($field);

        $id  = (int)$meta['id'];
        $cur = cf_value_safe($values, $id, '');

        // PDF: row only (table wrapper done in grid)
        if ($isPdf) {
            return cf_render_pdf_row($meta, $optionsBySet, $cur);
        }
		
		$conditions = $field['conditions'] ?? [];
		$condJson   = json_encode($conditions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if (!is_string($condJson) || $condJson === '') $condJson = '[]';
		
        // Browser: bootstrap col
        $html  = '<div class="'.esc($meta['ui_width']).' mb-3 custom-field-wrapper"'.' data-field-id="'.esc((string)$id).'"'.' data-conditions=\''.esc($condJson).'\''.'>';
        $html .= cf_render_label($meta, false);
        $html .= cf_render_input_html($meta, $optionsBySet, $cur);
        $html .= cf_render_help($meta, false);
        $html .= '</div>';

        return $html;
    }
}

if (!function_exists('render_custom_fields_grid')) {
    /**
     * Render list of fields (browser grid or PDF table).
     */
    function render_custom_fields_grid(array $fields, array $optionsBySet, array $values, array $cfg = []): string
    {
        $isPdf = !empty($cfg['pdf']);

        if ($isPdf) {
            $out = '<table style="width:100%;border-collapse:collapse;margin-top:8px;">';
            foreach ($fields as $f) {
                $out .= render_custom_field($f, $optionsBySet, $values, ['pdf' => true]);
            }
            $out .= '</table>';
            return $out;
        }

        $out = '<div class="row">';
        foreach ($fields as $f) {
            $out .= render_custom_field($f, $optionsBySet, $values, ['pdf' => false]);
        }
        $out .= '</div>';
        return $out;
    }
}