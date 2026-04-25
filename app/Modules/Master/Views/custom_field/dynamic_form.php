<?php
// $fields, $values, $moduleKey, $stageId are provided by DynamicFormService::renderForm()

function cf_section_label(array $field): string
{
    foreach (['category_name','stage_name','stage_label','stage_title','category','stage'] as $k) {
        if (!empty($field[$k])) return (string)$field[$k];
    }
    return 'Additional';
}

function cf_span_class(array $field): string
{
    $type = strtolower((string)($field['type'] ?? 'text'));
    $name = strtolower((string)($field['name'] ?? ''));
	
    $forceNormal = ['switchboard_location'];
    if (in_array($name, $forceNormal, true)) {
        return 'col-12 col-md-6 col-lg-4';
    }

    if (in_array($type, ['textarea','json_table'], true)) {
        return 'col-12 col-md-12 col-lg-8';
    }

    return 'col-12 col-md-6 col-lg-4';
}
?>

<form action="<?= site_url('migration/custom-form-post'); ?>" method="post" id="dynamic_custom_form" novalidate>
  <?= csrf_field(); ?>

  <input type="hidden" name="module_key" value="<?= esc($moduleKey); ?>">
  <input type="hidden" name="record_id" value="<?= esc($recordId ?? ''); ?>">
  <input type="lead_id" name="lead_id" value="12">

  <style>
    .df-hide{ display:none !important; }

    .df-section{ margin-top: .75rem; }
    .df-section-title{
      font-weight: 700;
      font-size: 0.95rem;
      letter-spacing: .2px;
      margin: .25rem 0 .25rem;
    }
    .df-section-line{
      height: 1px;
      background: rgba(0,0,0,.08);
      margin: .25rem 0 .75rem;
    }

    .df-field{
      border: 1px solid rgba(0,0,0,.10);
      border-radius: 12px;
      padding: 12px;
      background: #fff;
      height: 100%;
    }
    .df-field .form-label{
      font-weight: 600;
      margin-bottom: .35rem;
      line-height: 1.2;
    }
    .df-field .form-check{ margin-bottom: .25rem; }

    .df-dependent{
      margin-top: .75rem;
      padding-top: .75rem;
      border-top: 1px dashed rgba(0,0,0,.18);
    }
    .df-dependent .custom-field-wrapper{
      padding: 0 !important;
      margin: 0 !important;
    }
  </style>

  <div class="row g-3">
    <?php
      $lastSection = null;

      foreach ($fields as $field):
        $fid   = 'cf_' . $field['id'];
        $value = $values[$field['id']] ?? null;

        $decodedValue = $value && in_array($field['type'], ['select','checkbox']) && !empty($field['is_multiple'])
          ? json_decode($value, true)
          : $value;

        // parent field id (from first condition)
        $parentId = !empty($field['conditions'][0]['condition_field_id'])
          ? (int)$field['conditions'][0]['condition_field_id']
          : 0;

        // ✅ hide child fields by default
        $isDependent = ($parentId > 0);
        $defaultHiddenClass = $isDependent ? ' df-hide' : '';

        $requiredAttr = !empty($field['is_required']) ? '' : '';
        $placeholder  = esc($field['placeholder'] ?? '');
        $nameAttr     = esc($field['name']);

        // SECTION label
        $section = cf_section_label($field);
        if ($section !== $lastSection):
            $lastSection = $section;
    ?>
      <div class="col-12 df-section">
        <div class="df-section-title"><?= esc($section) ?></div>
        <div class="df-section-line"></div>
      </div>
    <?php endif; ?>

      <?php $spanClass = cf_span_class($field); ?>

      <div class="<?= $spanClass; ?> custom-field-wrapper<?= $defaultHiddenClass; ?>"
           data-field-id="<?= (int)$field['id']; ?>"
           data-parent-field-id="<?= (int)$parentId; ?>"
           data-is-required="<?= (int)!empty($field['is_required']); ?>"
           data-conditions='<?= json_encode($field['conditions'] ?? []); ?>'>

        <div class="df-field">
          <label class="form-label">
            <?= esc($field['label']); ?>
            <?php if (!empty($field['is_required'])): ?>
              <span class="text-danger">*</span>
            <?php endif; ?>
          </label>

          <?php if ($field['type'] === 'text'): ?>
            <input type="text" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" placeholder="<?= $placeholder; ?>" <?= $requiredAttr; ?>>

          <?php elseif ($field['type'] === 'textarea'): ?>
            <textarea name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control" rows="3"
                      placeholder="<?= $placeholder; ?>" <?= $requiredAttr; ?>><?= esc($value); ?></textarea>

          <?php elseif ($field['type'] === 'number'): ?>
            <input type="number" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" placeholder="<?= $placeholder; ?>" <?= $requiredAttr; ?>>

          <?php elseif ($field['type'] === 'date'): ?>
            <input type="date" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" <?= $requiredAttr; ?>>

          <?php elseif ($field['type'] === 'datetime'): ?>
            <input type="datetime-local" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" <?= $requiredAttr; ?>>

          <?php elseif ($field['type'] === 'select'): ?>
            <?php if (!empty($field['is_multiple'])): ?>
              <select name="<?= $nameAttr; ?>[]" id="<?= $fid; ?>" class="form-select" multiple <?= $requiredAttr; ?>>
                <?php foreach ($field['options'] as $opt): ?>
                  <?php $sel = is_array($decodedValue) && in_array($opt['option_value'], $decodedValue) ? 'selected' : ''; ?>
                  <option value="<?= esc($opt['option_value']); ?>" <?= $sel; ?>><?= esc($opt['option_label']); ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <select name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-select" <?= $requiredAttr; ?>>
                <option value="">-- Select --</option>
                <?php foreach ($field['options'] as $opt): ?>
                  <option value="<?= esc($opt['option_value']); ?>"
                    <?= (string)$opt['option_value'] === (string)$value ? 'selected' : ''; ?>>
                    <?= esc($opt['option_label']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>

          <?php elseif ($field['type'] === 'radio'): ?>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($field['options'] as $opt): ?>
                <label class="form-check form-check-inline m-0">
                  <input class="form-check-input" type="radio"
                         name="<?= $nameAttr; ?>"
                         id="<?= $fid . '_' . $opt['id']; ?>"
                         value="<?= esc($opt['option_value']); ?>"
                         <?= (string)$opt['option_value'] === (string)$value ? 'checked' : ''; ?>
                         <?= $requiredAttr; ?>>
                  <span class="form-check-label"><?= esc($opt['option_label']); ?></span>
                </label>
              <?php endforeach; ?>
            </div>

          <?php elseif ($field['type'] === 'checkbox'): ?>
            <?php if (!empty($field['is_multiple'])): ?>
              <div>
                <?php foreach ($field['options'] as $opt): ?>
                  <?php $checked = is_array($decodedValue) && in_array($opt['option_value'], $decodedValue) ? 'checked' : ''; ?>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox"
                           name="<?= $nameAttr; ?>[]"
                           id="<?= $fid . '_' . $opt['id']; ?>"
                           value="<?= esc($opt['option_value']); ?>" <?= $checked; ?>>
                    <label class="form-check-label" for="<?= $fid . '_' . $opt['id']; ?>">
                      <?= esc($opt['option_label']); ?>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="form-check">
                <input class="form-check-input" type="checkbox"
                       name="<?= $nameAttr; ?>"
                       id="<?= $fid; ?>"
                       value="1" <?= $value ? 'checked' : ''; ?>>
                <label class="form-check-label" for="<?= $fid; ?>">
                  <?= esc($field['placeholder'] ?: $field['label']); ?>
                </label>
              </div>
            <?php endif; ?>

          <?php elseif ($field['type'] === 'file'): ?>
            <input type="file" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control" <?= $requiredAttr; ?>>
            <?php if (!empty($value)): ?>
              <small>Existing: <a href="<?= esc($value); ?>" target="_blank">Download</a></small>
            <?php endif; ?>

          <?php elseif ($field['type'] === 'signature'): ?>
            <input type="text" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" placeholder="Signature (future: canvas here)" <?= $requiredAttr; ?>>

          <?php elseif ($field['type'] === 'location'): ?>
            <input type="text" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" placeholder="Lat,Lng or Address" <?= $requiredAttr; ?>>

          <?php elseif ($field['type'] === 'json_table'): ?>
            <textarea name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                      placeholder="JSON data" rows="3"><?= esc($value); ?></textarea>
            <small class="text-muted">Later you can replace this with nicer table editor.</small>

          <?php else: ?>
            <input type="text" name="<?= $nameAttr; ?>" id="<?= $fid; ?>" class="form-control"
                   value="<?= esc($value); ?>" <?= $requiredAttr; ?>>
          <?php endif; ?>

        </div>
      </div>

    <?php endforeach; ?>
  </div>

	<div class="mt-3">
		<button type="submit" class="btn btn-primary" id="saveBtn">
			<span class="btn-text">Save</span>
			<span class="spinner-border spinner-border-sm d-none"></span>
		</button>
	</div>
</form>

<script>
function setRequiredForWrapper(wrapper, isRequired) {
	// wrapper.querySelectorAll('input, select, textarea').forEach(function (el) {
		// if (isRequired) el.setAttribute('required', 'required');
		// else el.removeAttribute('required');
	// });
}

function clearWrapperValue(wrapper) {
	wrapper.querySelectorAll('input, select, textarea').forEach(function (el) {
		if (el.type === 'checkbox' || el.type === 'radio') {
			el.checked = false;
		} else if (el.tagName.toLowerCase() === 'select') {
			el.value = '';
			if (el.multiple) {
				Array.from(el.options).forEach(o => o.selected = false);
			}
		} else {
			el.value = '';
		}
	});
}

function mountDependentsUnderParents() {
	document.querySelectorAll('.custom-field-wrapper[data-parent-field-id]').forEach(function (dep) {
		const pid = dep.getAttribute('data-parent-field-id');
		if (!pid || pid === '0') return;
		if (dep.dataset.mounted === '1') return;

		const parent = document.querySelector('.custom-field-wrapper[data-field-id="' + pid + '"]');
		if (!parent) return;

		let slot = parent.querySelector('.df-dependent');
		if (!slot) {
			slot = document.createElement('div');
			slot.className = 'df-dependent';
			const card = parent.querySelector('.df-field');
			(card || parent).appendChild(slot);
		}

		dep.classList.remove('col-12','col-md-6','col-lg-4','col-md-12','col-lg-8');
		dep.style.width = '100%';

		slot.appendChild(dep);
		dep.dataset.mounted = '1';
	});
}

function evaluateConditions() {
	document.querySelectorAll('.custom-field-wrapper').forEach(function(wrapper){
		const conditions = wrapper.dataset.conditions ? JSON.parse(wrapper.dataset.conditions) : [];
		const mustBeRequired = wrapper.dataset.isRequired === '1';

		if (!conditions || !conditions.length) {
			wrapper.classList.remove('df-hide');
			setRequiredForWrapper(wrapper, mustBeRequired);
			return;
		}

		const cond = conditions[0];
		const target = document.querySelector('.custom-field-wrapper[data-field-id="' + cond.condition_field_id + '"]');
		if (!target) {
			wrapper.classList.remove('df-hide');
			setRequiredForWrapper(wrapper, mustBeRequired);
			return;
		}

		let currentValue = '';

		const checkedRadio = target.querySelector('input[type="radio"]:checked');
		if (checkedRadio) {
			currentValue = checkedRadio.value;
		} else {
			const input = target.querySelector('input, select, textarea');
			if (!input) {
				wrapper.classList.remove('df-hide');
				setRequiredForWrapper(wrapper, mustBeRequired);
				return;
			}

			if (input.type === 'checkbox') {
				currentValue = input.checked ? '1' : '0';
			} else if (input.tagName.toLowerCase() === 'select' && input.multiple) {
				const selected = Array.from(input.selectedOptions).map(o => o.value);
				currentValue = selected.join(',');
			} else {
				currentValue = input.value;
			}
		}

		const expected = (cond.compare_value ?? '').toString();
		let show = true;

		switch ((cond.operator || '').toLowerCase()) {
			case '==':
			case '=':
				show = (currentValue == expected);
				break;
			case '!=':
				show = (currentValue != expected);
				break;
			
			case 'in': {
				const expectedArr = expected.split(',').map(s => s.trim()).filter(Boolean);
				const currentArr  = currentValue.split(',').map(s => s.trim()).filter(Boolean);
				show = currentArr.some(v => expectedArr.includes(v));
				break;
			}
			case 'not_in': {
				const expectedArr = expected.split(',').map(s => s.trim()).filter(Boolean);
				const currentArr  = currentValue.split(',').map(s => s.trim()).filter(Boolean);
				show = !currentArr.some(v => expectedArr.includes(v));
				break;
			}

			default:
			show = true;
		}

		if (show) {
			wrapper.classList.remove('df-hide');
			setRequiredForWrapper(wrapper, mustBeRequired);
		} else {
			wrapper.classList.add('df-hide');
			setRequiredForWrapper(wrapper, false);
			clearWrapperValue(wrapper);
		}
	});
}

document.addEventListener('DOMContentLoaded', function(){
	mountDependentsUnderParents();
	evaluateConditions();

	document.addEventListener('change', function(e){
		if (e.target.closest('.custom-field-wrapper')) evaluateConditions();
	});
	document.addEventListener('keyup', function(e){
		if (e.target.closest('.custom-field-wrapper')) evaluateConditions();
	});
});
</script>
<script>
$(function(){

  const $form  = $('#dynamic_custom_form');
  const $btn   = $('#saveBtn');
  const $alert = $('#formAlert');

  function showAlert(type, msg) {
    $alert
      .removeClass('d-none alert-success alert-danger')
      .addClass('alert-' + type)
      .html(msg);
  }

  function setLoading(loading) {
    $btn.prop('disabled', loading);
    $btn.find('.btn-text').toggleClass('d-none', loading);
    $btn.find('.spinner-border').toggleClass('d-none', !loading);
  }

  $form.on('submit', function(e){
    e.preventDefault();

    $alert.addClass('d-none').html('');
    setLoading(true);

    // IMPORTANT: use FormData (supports arrays + files)
    const formData = new FormData(this);

    // Remove values of hidden dependent fields (extra safety)
    $('.custom-field-wrapper.df-hide').find('input,select,textarea').each(function(){
      formData.delete(this.name);
    });

    $.ajax({
      url: $form.attr('action'),
      method: 'POST',
      data: formData,
      contentType: false,
      processData: false,
      dataType: 'json',

      success: function(res){
        if (res.status === 'success') {
          showAlert('success', res.message || 'Saved successfully');
        } else {
          showAlert('danger', res.message || 'Something went wrong');
        }
      },

      error: function(xhr){
        let msg = 'Unexpected error';

        if (xhr.status === 422 && xhr.responseJSON?.errors) {
          msg = '<ul class="mb-0">';
          $.each(xhr.responseJSON.errors, function(k,v){
            msg += `<li>${v}</li>`;
          });
          msg += '</ul>';
        }

        showAlert('danger', msg);
      },

      complete: function(){
        setLoading(false);
      }
    });
  });

});
</script>

