<?php

namespace Modules\Master\Controllers\CustomField;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Config\CustomFields;

class FieldBuilderController extends BaseController
{
    protected $moduleModel;
    protected $fieldModel;
    protected $optionModel;
    protected $conditionModel;
    protected $dynamicConfig;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->moduleModel    = model('\Modules\Master\Models\CustomField\CustomModuleModel', true, $this->db);
        $this->fieldModel     = model('\Modules\Master\Models\CustomField\CustomFieldModel', true, $this->db);
        $this->optionModel    = model('\Modules\Master\Models\CustomField\CustomFieldOptionModel', true, $this->db);
        $this->conditionModel = model('\Modules\Master\Models\CustomField\CustomFieldConditionModel', true, $this->db);
        $this->dynamicConfig  = new CustomFields();

        $this->data['page_title']     = "";
        $this->data['page_sub_title'] = "";
    }

    public function index()
    {
        $moduleKey = $this->request->getGet('module') ?? 'installation_detail';

        $this->data['module'] = $this->moduleModel->where('module_key', $moduleKey)->first();
        if (!$this->data['module']) return 'Module not found';

        $this->data['fields'] = $this->fieldModel
            ->where('module_id', $this->data['module']['id'])
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return view("\Modules\Master\Views\custom_field\\index", $this->data);
    }

    protected function getStageOptionsForModule(string $moduleKey): array
    {
        $contexts = $this->dynamicConfig->contexts;

        if (!isset($contexts[$moduleKey])) return [];

        $cfg     = $contexts[$moduleKey];
        $table   = $cfg['table'];
        $idCol   = $cfg['id'];
        $nameCol = $cfg['name'];

        $builder = $this->db->table($table)->select("$idCol AS id, $nameCol AS name");

        if (!empty($cfg['where']) && is_array($cfg['where'])) $builder->where($cfg['where']);
        if (!empty($cfg['orderBy'])) $builder->orderBy($cfg['orderBy']);

        return $builder->get()->getResultArray();
    }

    public function create()
    {
        $this->data['moduleKey']  = $this->request->getGet('module') ?? 'leads';
        $this->data['module']     = $this->moduleModel->where('module_key', $this->data['moduleKey'])->first();
        $this->data['field']      = null;
        $this->data['options']    = [];
        $this->data['conditions'] = [];

        $this->data['availableFields'] = $this->fieldModel
            ->where('module_id', $this->data['module']['id'])
            ->where('status', 1)
            ->orderBy('label', 'ASC')
            ->findAll();

        $this->data['stageOptions'] = $this->getStageOptionsForModule($this->data['moduleKey']);

        return view('\Modules\Master\Views\custom_field\\form', $this->data);
    }

    public function edit($id)
    {
        $field = $this->fieldModel->find($id);
        if (!$field) return redirect()->back()->with('error', 'Field not found');

        $module = $this->moduleModel->find($field['module_id']);
        $this->data['moduleKey'] = $module['module_key'];

        $this->data['module']     = $this->moduleModel->find($field['module_id']);
        $this->data['field']      = $field;
        $this->data['options']    = $this->optionModel->where('field_id', $id)->orderBy('sort_order', 'ASC')->findAll();
        $this->data['conditions'] = $this->conditionModel->where('field_id', $id)->findAll();

        $this->data['availableFields'] = $this->fieldModel
            ->where('module_id', $this->data['module']['id'])
            ->where('status', 1)
            ->where('id !=', $id)
            ->orderBy('label', 'ASC')
            ->findAll();

        $this->data['stageOptions'] = $this->getStageOptionsForModule($this->data['moduleKey']);

        return view('\Modules\\Master\\Views\\custom_field\\form', $this->data);
    }

    public function save()
    {
        $id       = $this->request->getPost('id');
        $moduleId = (int)$this->request->getPost('module_id');
        $moduleKey = (string)$this->request->getPost('module_key');

        $type = (string) $this->request->getPost('type');

        // ── Validation ──
        $validTypes = ['text','textarea','number','select','radio','checkbox','date','datetime','file','signature','terms','location','json_table'];

        $rules = [
            'label'     => 'required|max_length[255]',
            'name'      => 'required|max_length[100]|regex_match[/^[a-z][a-z0-9_]*$/]',
            'type'      => 'required|in_list[' . implode(',', $validTypes) . ']',
            'module_id' => 'required|integer',
        ];

        $messages = [
            'label' => [
                'required'   => 'Field label is required.',
                'max_length' => 'Label cannot exceed 255 characters.',
            ],
            'name' => [
                'required'    => 'Internal name is required.',
                'max_length'  => 'Internal name cannot exceed 100 characters.',
                'regex_match' => 'Internal name must be lowercase snake_case (letters, numbers, underscores). Must start with a letter.',
            ],
            'type' => [
                'required' => 'Field type is required.',
                'in_list'  => 'Invalid field type selected.',
            ],
            'module_id' => [
                'required' => 'Module is required.',
                'integer'  => 'Invalid module.',
            ],
        ];

        // Unique name per module (excluding self on edit)
        $uniqueRule = 'is_unique[custom_fields.name,module_id,' . $moduleId;
        if ($id) {
            $uniqueRule = 'is_unique[custom_fields.name,id,' . (int)$id;
        }
        $uniqueRule .= ']';
        // We do the unique check manually since we need compound uniqueness (name + module_id)
        $existingField = $this->fieldModel
            ->where('module_id', $moduleId)
            ->where('name', trim((string)$this->request->getPost('name')));
        if ($id) $existingField->where('id !=', (int)$id);
        $duplicate = $existingField->first();

        if (!$this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validation->getErrors())
                ->with('error', 'Please fix the validation errors.');
        }

        if ($duplicate) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'A field with the name "' . esc(trim((string)$this->request->getPost('name'))) . '" already exists in this module.');
        }

        // Validate options for select/radio/checkbox
        if (in_array($type, ['select', 'radio', 'checkbox'], true)) {
            $optLabelsCheck = array_filter((array)$this->request->getPost('option_label'), function($v){ return trim((string)$v) !== ''; });
            if (empty($optLabelsCheck)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', ucfirst($type) . ' fields require at least one option. Please add options in Step 2.');
            }
        }

        // For Terms & Conditions field we store the full content inside `placeholder`
        // so we don't need any DB schema change.
        $placeholder = (string) $this->request->getPost('placeholder');
        if ($type === 'terms') {
            $termsContent = (string) $this->request->getPost('terms_content');
            if (trim($termsContent) !== '') {
                $placeholder = $termsContent;
            }
        }

        $data = [
            'module_id'               	=> $moduleId,
            'stage_id'                	=> $this->request->getPost('stage_id') ?: null,
            'effective_from_date'     	=> $this->request->getPost('effective_from_date') ?: null,
            'effective_to_date'       	=> $this->request->getPost('effective_to_date') ?: null,
            'label'                   	=> $this->request->getPost('label'),
            'name'                    	=> $this->request->getPost('name'),
            'type'                    	=> $type,
            'placeholder'             	=> $placeholder,
            'is_required'             	=> $this->request->getPost('is_required') ? 1 : 0,
            'is_multiple'             	=> $this->request->getPost('is_multiple') ? 1 : 0,
            'show_in_customer_portal' 	=> $this->request->getPost('show_in_customer_portal') ? 1 : 0,
            'show_in_mobile'          	=> $this->request->getPost('show_in_mobile') ? 1 : 0,
            'sort_order'              	=> (int)$this->request->getPost('sort_order'),
            'status'                  	=> $this->request->getPost('status') ? 1 : 0,
			'error_required' 			=> $this->request->getPost('error_required') ?: null,
			'error_invalid'  			=> $this->request->getPost('error_invalid') ?: null,
			'error_in_list'  			=> $this->request->getPost('error_in_list') ?: null,
			'error_numeric'  			=> $this->request->getPost('error_numeric') ?: null,
			'error_date'     			=> $this->request->getPost('error_date') ?: null,
			'error_maxlen'   			=> $this->request->getPost('error_maxlen') ?: null,
        ];

        if ($id) {
            $this->fieldModel->update($id, $data);
            $fieldId = (int)$id;
        } else {
            $fieldId = (int)$this->fieldModel->insert($data);
        }

        // options
        $this->optionModel->where('field_id', $fieldId)->delete();

        $optLabels = (array)$this->request->getPost('option_label');
        $optValues = (array)$this->request->getPost('option_value');

        foreach ($optLabels as $k => $label) {
            $label = trim((string)$label);
            if ($label === '') continue;

            $val = isset($optValues[$k]) ? trim((string)$optValues[$k]) : '';
            if ($val === '') $val = $label;

            $this->optionModel->insert([
                'field_id'     => $fieldId,
                'option_label' => $label,
                'option_value' => $val,
                'sort_order'   => (int)$k,
            ]);
        }

        // conditions (one)
        $this->conditionModel->where('field_id', $fieldId)->delete();

        $condFieldId  = (int)$this->request->getPost('condition_field_id');
        $condOperator = trim((string)$this->request->getPost('condition_operator'));

        // ✅ normalize compare_value ALWAYS (trim + clean CSV)
        $condCompareValue = $this->request->getPost('condition_value');
        if (is_array($condCompareValue)) {
            $condCompareValue = implode(',', array_map(static fn($v) => trim((string)$v), $condCompareValue));
        } else {
            $condCompareValue = trim((string)$condCompareValue);
        }

        if ($condCompareValue !== '') {
            $parts = array_map('trim', explode(',', $condCompareValue));
            $parts = array_values(array_filter($parts, static fn($v) => $v !== ''));
            $parts = array_values(array_unique($parts));
            $condCompareValue = implode(',', $parts);
        }

        if ($condFieldId > 0 && $condOperator !== '') {
            $this->conditionModel->insert([
                'field_id'           => $fieldId,
                'condition_field_id' => $condFieldId,
                'operator'           => $condOperator,
                'compare_value'      => $condCompareValue,
            ]);
        }

        return redirect()->to('/custom-fields?module=' . $this->request->getPost('module_key'))
            ->with('success', 'Field saved');
    }

    public function delete($id)
    {
        $id = (int)$id;

        $field = $this->fieldModel->find($id);
        if ($field) {
            // ✅ FK-safe order: delete children first
            $this->optionModel->where('field_id', $id)->delete();
            $this->conditionModel->where('field_id', $id)->delete();
            $this->fieldModel->delete($id);
        }

        return redirect()->back()->with('success', 'Field deleted');
    }

    public function condition_field_meta()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Forbidden']);
        }

        $fieldId = (int)$this->request->getGet('field_id');
        if (!$fieldId) return $this->response->setJSON(['status' => 'error', 'message' => 'Missing field_id']);

        $field = $this->fieldModel->find($fieldId);
        if (!$field) return $this->response->setJSON(['status' => 'error', 'message' => 'Field not found']);

        $type       = (string)($field['type'] ?? 'text');
        $isMultiple = !empty($field['is_multiple']);

        $options = [];
        if (in_array($type, ['select','radio','checkbox'], true)) {
            $rows = $this->optionModel->where('field_id', $fieldId)->orderBy('sort_order', 'ASC')->findAll();
            foreach ($rows as $r) {
                $options[] = [
                    'id'    => (string)($r['option_value'] ?? $r['id']),
                    'label' => (string)($r['option_label'] ?? $r['option_value']),
                ];
            }
        }

        if (in_array($type, ['boolean','bool','yesno'], true)) {
            $options = [
                ['id' => '1', 'label' => 'Yes'],
                ['id' => '0', 'label' => 'No'],
            ];
        }

        return $this->response->setJSON([
            'status' => 'success',
            'data' => [
                'id'          => (int)$field['id'],
                'type'        => $type,
                'is_multiple' => (bool)$isMultiple,
                'options'     => $options,
            ]
        ]);
    }
}
