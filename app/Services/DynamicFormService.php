<?php

namespace App\Services;

class DynamicFormService
{
    protected $moduleModel;
    protected $fieldModel;
    protected $optionModel;
    protected $conditionModel;
    protected $valueModel;
    protected $db;

    public function __construct()
    {
		$this->db 			= db_connect();
		
        $this->moduleModel	= model('\Modules\Master\Models\CustomField\CustomModuleModel', true, $this->db);
        $this->fieldModel	= model('\Modules\Master\Models\CustomField\CustomFieldModel', true, $this->db);
        $this->optionModel	= model('\Modules\Master\Models\CustomField\CustomFieldOptionModel', true, $this->db);
        $this->conditionModel	= model('\Modules\Master\Models\CustomField\CustomFieldConditionModel', true, $this->db);
        $this->valueModel	= model('\Modules\Master\Models\CustomField\CustomFieldValueModel', true, $this->db);
		
    }
	
	/**
     * Get a module row by its key (e.g. 'leads', 'products')
     */
    protected function getModuleByKey(string $moduleKey): ?array
    {
        $row = $this->moduleModel->where('module_key', $moduleKey)->first();
        return $row ?: null;
    }

    /**
     * Get fields for a module + optional stage/context + effective date.
     *
     * @param string      $moduleKey     e.g. 'leads', 'products'
     * @param int|null    $stageId       e.g. lead stage id OR product category id
     * @param string|null $effectiveDate e.g. quotation date / product created_at (Y-m-d or Y-m-d H:i:s)
     *
     * @return array      Each field includes ['options' => [], 'conditions' => []]
     */
    public function getFields(string $moduleKey, $stageId = null, ?string $effectiveDate = null): array
    {
        $module = $this->getModuleByKey($moduleKey);
        if (!$module) {
            return [];
        }

        $builder = $this->fieldModel
            ->where('module_id', $module['id'])
            ->where('status', 1);

        // Stage filter (for workflows, product categories, etc.)
        if (!empty($stageId)) {

			$builder->groupStart();

			if (is_array($stageId)) {
				// stage_id IN (list) OR NULL (global fields)
				$builder->groupStart()
					->whereIn('stage_id', $stageId)
					->orWhere('stage_id', null)
				->groupEnd();
			} else {
				// single value (backward compatible)
				$builder->groupStart()
					->where('stage_id', $stageId)
					->orWhere('stage_id', null)
				->groupEnd();
			}

			$builder->groupEnd();
		}

        // Versioning: effective_from_date / effective_to_date
        if (!empty($effectiveDate)) {
            $date = date('Y-m-d', strtotime($effectiveDate));

            $builder->groupStart()
                // from-date: either null OR <= record date
                ->groupStart()
                    ->where('effective_from_date <=', $date)
                    ->orWhere('effective_from_date', null)
                ->groupEnd()
                // to-date: either null OR >= record date
                ->groupStart()
                    ->where('effective_to_date >=', $date)
                    ->orWhere('effective_to_date', null)
                ->groupEnd()
            ->groupEnd();
        }

        $fields = $builder
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        if (!$fields) {
            return [];
        }

        $fieldIds = array_column($fields, 'id');

        // Attach options
        $optionsByField = [];
        if (!empty($fieldIds)) {
            $optRows = $this->optionModel
                ->whereIn('field_id', $fieldIds)
                ->orderBy('sort_order', 'ASC')
                ->findAll();

            foreach ($optRows as $opt) {
                $optionsByField[$opt['field_id']][] = $opt;
            }
        }

        // Attach conditions
        $conditionsByField = [];
        if (!empty($fieldIds)) {
            $condRows = $this->conditionModel
                ->whereIn('field_id', $fieldIds)
                ->findAll();

            foreach ($condRows as $cond) {
                $conditionsByField[$cond['field_id']][] = $cond;
            }
        }

        foreach ($fields as &$f) {
            $f['options']    = $optionsByField[$f['id']]    ?? [];
            $f['conditions'] = $conditionsByField[$f['id']] ?? [];
        }
        unset($f);

        return $fields;
    }

    /**
     * Get saved values for a given record_id.
     * @return array keyed by field_id => value
     */
    public function getValues(int $recordId): array
    {
        if (!$recordId) {
            return [];
        }

        $rows = $this->valueModel
            ->where('record_id', $recordId)
            ->findAll();

        $values = [];
        foreach ($rows as $row) {
            $values[$row['field_id']] = $row['value'];
        }

        return $values;
    }

    /**
     * Save posted values for a module + record.
     *
     * @param string      $moduleKey     Module key ('leads', 'products', etc.)
     * @param int         $recordId      Lead ID / Product ID / etc.
     * @param array       $postData      Typically $this->request->getPost() (minus meta fields)
     * @param int|null    $stageId       Stage / category id for context
     * @param int|null    $userId        Optional: who filled the fields
     * @param string|null $effectiveDate Optional: ensure same field set as render time
     *
     * @return bool
     */
    public function saveValues(
        string $moduleKey,
        int $recordId,
        array $postData,
        $stageId = null,
        $userId = null,
        ?string $effectiveDate = null
    ): bool {
        if (!$recordId) {
            return false;
        }

        // Match the same field set as we used during render
        $fields = $this->getFields($moduleKey, $stageId, $effectiveDate);

        if (empty($fields)) {
            return true;
        }

        $now = date('Y-m-d H:i:s');

        foreach ($fields as $field) {
            $fieldName = $field['name'];

            // If missing from POST (e.g. unchecked checkbox, hidden field), we store null
            if (!array_key_exists($fieldName, $postData)) {
                $value = null;
            } else {
                $value = $postData[$fieldName];

                // Arrays (e.g. multi-select/checkbox) -> JSON encode
                if (is_array($value)) {
                    $value = json_encode($value);
                }
            }

            // Upsert single row per field + record
            $existing = $this->valueModel
                ->where('field_id', $field['id'])
                ->where('record_id', $recordId)
                ->first();

            $data = [
                'field_id'  => $field['id'],
                'record_id' => $recordId,
                'value'     => $value,
                'stage_id'  => $stageId,
                'filled_by' => $userId,
                'filled_on' => $now,
            ];

            if ($existing) {
                $this->valueModel->update($existing['id'], $data);
            } else {
                $this->valueModel->insert($data);
            }
        }

        return true;
    }

    /**
     * Render the dynamic form view as HTML string.
     *
     * @param string      $moduleKey     Module key (e.g. 'leads', 'products')
     * @param int|null    $stageId       Stage / category / context id
     * @param int|null    $recordId      Lead ID / Product ID (null on create)
     * @param string|null $effectiveDate Effective date (e.g. quotation date)
     * @param array       $extraData     Extra data to pass into view
     *
     * @return string     Rendered HTML (dynamic_form.php)
     */
    public function renderForm(
        string $moduleKey,
        $stageId = null,
        $recordId = null,
        ?string $effectiveDate = null,
        array $extraData = []
    ): string {
        $fields = $this->getFields($moduleKey, $stageId, $effectiveDate);
        $values = $recordId ? $this->getValues($recordId) : [];

        $data = array_merge($extraData, [
            'moduleKey'     => $moduleKey,
            'stageId'       => $stageId,
            'recordId'      => $recordId,
            'effectiveDate' => $effectiveDate,
            'fields'        => $fields,
            'values'        => $values,
        ]);

        return view('\Modules\Master\Views\custom_field\\dynamic_form', $data);
    }
	
	
	/**
     * Render the dynamic form view as HTML string.
     *
     * @param string      $moduleKey     Module key (e.g. 'leads', 'products')
     * @param int|null    $stageId       Stage / category / context id
     * @param int|null    $recordId      Lead ID / Product ID (null on create)
     * @param string|null $effectiveDate Effective date (e.g. quotation date)
     * @param array       $extraData     Extra data to pass into view
     *
     * @return string     Rendered HTML (dynamic_form.php)
     */
    public function renderInstallationFields(
        string $moduleKey,
        $stageId = null,
        $recordId = null,
        ?string $effectiveDate = null,
        array $extraData = []
    ): string {
		
		if(empty($stageId)){
			return "Product not add or there is no relevent field related to selected product";
		}
		
        $fields = $this->getFields($moduleKey, $stageId, $effectiveDate);
        $values = $recordId ? $this->getValues($recordId) : [];

        $data = array_merge($extraData, [
            'moduleKey'     => $moduleKey,
            'stageId'       => $stageId,
            'recordId'      => $recordId,
            'effectiveDate' => $effectiveDate,
            'fields'        => $fields,
            'values'        => $values,
        ]);

        return view('\Modules\Master\Views\custom_field\\installation_fields', $data);
    }
	
	/**
	 * Build CI4 validation rules for dynamic fields
	 *
	 * @param string      $moduleKey
	 * @param array|int   $stageIds      e.g. [1,2,3]
	 * @param array       $postData      request->getPost()
	 * @param string|null $effectiveDate
	 *
	 * @return array CI4 validation rules
	 */
	public function getValidationRules(
		string $moduleKey,
		$stageIds,
		array $postData = [],
		?string $effectiveDate = null
	): array {
		$rules  = [];
		$fields = $this->getFields($moduleKey, $stageIds, $effectiveDate);

		foreach ($fields as $field) {

			$fieldName = $field['name'];
			$ruleSet   = [];

			/* -------------------------
			 * 1. Handle conditional visibility
			 * ------------------------- */
			if (!empty($field['conditions'])) {
				$cond = $field['conditions'][0]; // current engine = first condition only

				$parentFieldId = $cond['condition_field_id'];
				$parentField   = null;

				foreach ($fields as $f) {
					if ($f['id'] == $parentFieldId) {
						$parentField = $f;
						break;
					}
				}

				if ($parentField) {
					$parentValue = $postData[$parentField['name']] ?? null;
					$expected    = $cond['compare_value'];

					$show = match ($cond['operator']) {
						'=='     => $parentValue == $expected,
						'!='     => $parentValue != $expected,
						'in'     => in_array($parentValue, array_map('trim', explode(',', $expected))),
						'not_in' => !in_array($parentValue, array_map('trim', explode(',', $expected))),
						default  => true
					};

					// If condition not met → skip validation entirely
					if (!$show) {
						continue;
					}
				}
			}

			/* -------------------------
			 * 2. Required rule
			 * ------------------------- */
			if (!empty($field['is_required'])) {
				$ruleSet[] = 'required';
			} else {
				$ruleSet[] = 'permit_empty';
			}

			/* -------------------------
			 * 3. Type-specific rules
			 * ------------------------- */
			switch ($field['type']) {

				case 'text':
				case 'textarea':
					$ruleSet[] = 'string';
					$ruleSet[] = 'max_length[255]';
					break;

				case 'number':
					$ruleSet[] = 'numeric';
					break;

				case 'date':
					$ruleSet[] = 'valid_date[Y-m-d]';
					break;

				case 'datetime':
					$ruleSet[] = 'valid_date[Y-m-d H:i]';
					break;

				case 'select':
				case 'radio':
					if (!empty($field['options'])) {
						$allowed = array_column($field['options'], 'option_value');
						$ruleSet[] = 'in_list[' . implode(',', $allowed) . ']';
					}
					break;

				case 'checkbox':
					if (!empty($field['is_multiple'])) {
						$ruleSet[] = 'is_array';
					}
					break;

				case 'file':
					$ruleSet[] = 'uploaded[' . $fieldName . ']';
					break;
			}

			$rules[$fieldName] = implode('|', $ruleSet);
		}

		return $rules;
	}
	
	public function getValidationRulesWithMessages(
		string $moduleKey,
		$stageIds,
		array $postData = [],
		?string $effectiveDate = null
	): array {
		$rules = [];
		$messages = [];

		$fields = $this->getFields($moduleKey, $stageIds, $effectiveDate);

		// Helper: find parent field by id (for condition evaluation)
		$fieldById = [];
		foreach ($fields as $f) $fieldById[$f['id']] = $f;

		foreach ($fields as $field) {
			$name  = $field['name'];
			$label = $field['label'] ?? $name;

			// ---------- condition check (skip validation if not visible) ----------
			if (!empty($field['conditions'])) {
				$cond = $field['conditions'][0];
				$parent = $fieldById[$cond['condition_field_id']] ?? null;

				if ($parent) {
					$parentVal = $postData[$parent['name']] ?? null;
					$expected  = (string)($cond['compare_value'] ?? '');

					$show = true;
					switch ($cond['operator']) {
						case '==':     $show = ($parentVal == $expected); break;
						case '!=':     $show = ($parentVal != $expected); break;
						case 'in':     $show = in_array($parentVal, array_map('trim', explode(',', $expected))); break;
						case 'not_in': $show = !in_array($parentVal, array_map('trim', explode(',', $expected))); break;
					}

					if (!$show) {
						continue; // not visible => skip validation
					}
				}
			}

			// ---------- build rule list ----------
			$ruleSet = [];

			if (!empty($field['is_required'])) {
				$ruleSet[] = 'required';
			} else {
				$ruleSet[] = 'permit_empty';
			}

			// type based
			switch ($field['type']) {
				case 'text':
				case 'textarea':
					$ruleSet[] = 'string';
					$ruleSet[] = 'max_length[255]';
					break;

				case 'number':
					$ruleSet[] = 'numeric';
					break;

				case 'date':
					$ruleSet[] = 'valid_date[Y-m-d]';
					break;

				case 'datetime':
					$ruleSet[] = 'valid_date[Y-m-d H:i]';
					break;

				case 'select':
				case 'radio':
					if (!empty($field['options'])) {
						$allowed = array_values(array_filter(array_map(
							fn($o) => (string)($o['option_value'] ?? ''),
							$field['options']
						)));
						
						if (!empty($allowed)) {
							$ruleSet[] = 'in_list[' . implode(',', $allowed) . ']';
						}
					}
					break;

				case 'checkbox':
					if (!empty($field['is_multiple'])) {
						$ruleSet[] = 'is_array';
					}
					break;
			}

			$rules[$name] = implode('|', $ruleSet);

			// ---------- messages per rule ----------
			// CI4 format: $messages[fieldName][rule] = 'message'
			$messages[$name] = $messages[$name] ?? [];

			if (!empty($field['error_required'])) $messages[$name]['required'] = $field['error_required'];
			if (!empty($field['error_invalid']))  {
				// We'll map generic invalid to common validators
				$messages[$name]['string'] = $field['error_invalid'];
				$messages[$name]['valid_date'] = $field['error_invalid'];
			}
			if (!empty($field['error_in_list']))  $messages[$name]['in_list']  = $field['error_in_list'];
			if (!empty($field['error_numeric']))  $messages[$name]['numeric']  = $field['error_numeric'];
			if (!empty($field['error_date']))     $messages[$name]['valid_date'] = $field['error_date'];
			if (!empty($field['error_maxlen']))   $messages[$name]['max_length'] = $field['error_maxlen'];

			// Optional: if admin left blank, set a clean default using label
			if (!isset($messages[$name]['required']) && !empty($field['is_required'])) {
				$messages[$name]['required'] = "The {$label} field is required.";
			}
		}

		return [
			'rules'    => $rules,
			'messages' => $messages,
		];
	}
	
	public function buildConditionalValidationRules(array $fields, array $post): array
	{
		$rules = [];

		foreach ($fields as $field) {

			$name = $field['name'];
			$r    = [];

			// --- CONDITIONAL REQUIRED ---
			if (!empty($field['conditions'])) {

				$cond = $field['conditions'][0]; // single-condition model

				$parentField = $cond['condition_field_name'] ?? null;
				$operator    = $cond['operator'];
				$expected    = (string)$cond['compare_value'];

				$actual = (string)($post[$parentField] ?? '');

				$mustRequire = false;

				switch ($operator) {
					case '==':
					case '=':
						$mustRequire = ($actual === $expected);
						break;

					case '!=':
						$mustRequire = ($actual !== $expected);
						break;

					case 'in':
						$mustRequire = in_array($actual, explode(',', $expected), true);
						break;

					case 'not_in':
						$mustRequire = !in_array($actual, explode(',', $expected), true);
						break;
				}

				if ($mustRequire) {
					$r[] = 'required';
				}

			} elseif (!empty($field['is_required'])) {
				// normal required field
				$r[] = 'required';
			}

			// --- TYPE RULES ---
			switch ($field['type']) {
				case 'number':
					$r[] = 'numeric';
					break;

				case 'date':
					$r[] = 'valid_date';
					break;
			}

			if (!empty($r)) {
				$rules[$name] = implode('|', $r);
			}
		}

		return $rules;
	}
	
}
