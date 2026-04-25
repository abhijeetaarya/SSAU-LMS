<?php

namespace Modules\Master\Controllers\LeadsView;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

use Modules\Master\Models\LeadsView\SearchFieldGroupModel;
use Modules\Master\Models\LeadsView\SearchFieldModel;


class SearchFieldController extends BaseController
{
	protected SearchFieldModel $fieldModel;
    protected SearchFieldGroupModel $groupModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->fieldModel = new SearchFieldModel();
        $this->groupModel = new SearchFieldGroupModel();
		
    }
	
	public function index()
    {
        $fields = $this->fieldModel->getFieldsWithGroup();

        return view('\Modules\Master\Views\LeadsView\\SearchFields\\index', array_merge( $this->data ,[
            'fields' => $fields,
        ]));
    }

    public function create()
    {
		$groups = $this->groupModel
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
		
        return view('\Modules\Master\Views\LeadsView\\SearchFields\\form', array_merge( $this->data ,[
            'field'   => null,
            'groups'  => $groups,
            'action'  => site_url('master/leads-view/search-fields/store'),
        ]));
    }

    public function store()
    {
		
		$rules = [
            'group_id'            => 'permit_empty|integer',
            'field_key'           => 'required|min_length[2]|max_length[100]|is_unique[search_fields.field_key]',
            'field_label'         => 'required|min_length[2]|max_length[150]',
            'search_column'       => 'required|max_length[150]',
            'input_type'          => 'required|in_list[text,number,date,select,multiselect]',
            'operator_type'       => 'required|in_list[text,exact,number,date,in]',
            'option_source_type'  => 'required|in_list[none,static,table]',
            'sort_order'          => 'permit_empty|integer',
            'is_common'           => 'required|in_list[0,1]',
            'is_active'           => 'required|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
			
            $groups = $this->groupModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();

            return view('\Modules\Master\Views\LeadsView\\SearchFields\\form', [
                'field'      => null,
                'groups'     => $groups,
                'action'     => site_url('master/leads-view/search-fields/store'),
                'validation' => $this->validator,
            ]);
        }

        $this->fieldModel->insert([
            'group_id'             => $this->request->getPost('group_id') ?: null,
            'field_key'            => trim($this->request->getPost('field_key')),
            'field_label'          => trim($this->request->getPost('field_label')),
            'search_column'        => trim($this->request->getPost('search_column')),
            'input_type'           => $this->request->getPost('input_type'),
            'operator_type'        => $this->request->getPost('operator_type'),
            'option_source_type'   => $this->request->getPost('option_source_type'),
            'option_source_value'  => trim((string) $this->request->getPost('option_source_value')),
            'join_table'           => trim((string) $this->request->getPost('join_table')),
            'join_alias'           => trim((string) $this->request->getPost('join_alias')),
            'join_condition'       => trim((string) $this->request->getPost('join_condition')),
            'placeholder'          => trim((string) $this->request->getPost('placeholder')),
            'is_common'            => (int) $this->request->getPost('is_common'),
            'is_active'            => (int) $this->request->getPost('is_active'),
            'sort_order'           => (int) ($this->request->getPost('sort_order') ?: 0),
        ]);

        return redirect()->to(site_url('master/leads-view/search-fields'))
            ->with('success', 'Search field created successfully.');
		
    }

    public function edit($id)
    {
        $field = $this->fieldModel->find((int) $id);

        if (! $field) {
            throw PageNotFoundException::forPageNotFound('Field not found.');
        }

        $groups = $this->groupModel
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return view('\Modules\Master\Views\LeadsView\\SearchFields\\form', array_merge( $this->data ,[
            'field'  => $field,
            'groups' => $groups,
            'action' => site_url('master/leads-view/search-fields/update/' . $field['id']),
        ]));
    }

    public function update($id)
    {
        $field = $this->fieldModel->find((int) $id);

        if (! $field) {
            throw PageNotFoundException::forPageNotFound('Field not found.');
        }

        $rules = [
            'group_id'            => 'permit_empty|integer',
            'field_key'           => 'required|min_length[2]|max_length[100]|is_unique[search_fields.field_key,id,' . $field['id'] . ']',
            'field_label'         => 'required|min_length[2]|max_length[150]',
            'search_column'       => 'required|max_length[150]',
            'input_type'          => 'required|in_list[text,number,date,select,multiselect]',
            'operator_type'       => 'required|in_list[text,exact,number,date,in]',
            'option_source_type'  => 'required|in_list[none,static,table]',
            'sort_order'          => 'permit_empty|integer',
            'is_common'           => 'required|in_list[0,1]',
            'is_active'           => 'required|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
            $groups = $this->groupModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();

            return view('\Modules\Master\Views\LeadsView\\SearchFields\\form', [
                'field'      => $field,
                'groups'     => $groups,
                'action'     => site_url('master/leads-view/search-fields/update/' . $field['id']),
                'validation' => $this->validator,
            ]);
        }

        $this->fieldModel->update($field['id'], [
            'group_id'             => $this->request->getPost('group_id') ?: null,
            'field_key'            => trim($this->request->getPost('field_key')),
            'field_label'          => trim($this->request->getPost('field_label')),
            'search_column'        => trim($this->request->getPost('search_column')),
            'input_type'           => $this->request->getPost('input_type'),
            'operator_type'        => $this->request->getPost('operator_type'),
            'option_source_type'   => $this->request->getPost('option_source_type'),
            'option_source_value'  => trim((string) $this->request->getPost('option_source_value')),
            'join_table'           => trim((string) $this->request->getPost('join_table')),
            'join_alias'           => trim((string) $this->request->getPost('join_alias')),
            'join_condition'       => trim((string) $this->request->getPost('join_condition')),
            'placeholder'          => trim((string) $this->request->getPost('placeholder')),
            'is_common'            => (int) $this->request->getPost('is_common'),
            'is_active'            => (int) $this->request->getPost('is_active'),
            'sort_order'           => (int) ($this->request->getPost('sort_order') ?: 0),
        ]);

        return redirect()->to(site_url('master/leads-view/search-fields'))->with('success', 'Field updated successfully.');
    }

    public function delete($id)
    {
        $field = $this->fieldModel->find((int) $id);

        if (! $field) {
            return redirect()->to(site_url('master/leads-view/search-fields'))
                ->with('error', 'Field not found.');
        }

        $this->fieldModel->delete($field['id']);

        return redirect()->to(site_url('master/leads-view/search-fields'))
            ->with('success', 'Search field deleted successfully.');
    }
	
}
