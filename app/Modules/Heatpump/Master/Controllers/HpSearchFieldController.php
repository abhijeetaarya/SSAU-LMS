<?php

namespace Modules\Heatpump\Master\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;

class HpSearchFieldController extends HpBaseController
{
    /**
     * List all search fields with their group names.
     */
    public function index()
    {
        $fields = $this->hpDb->table('search_fields')
            ->select('search_fields.*, search_field_groups.group_name')
            ->join('search_field_groups', 'search_fields.group_id = search_field_groups.id', 'left')
            ->orderBy('search_fields.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $this->data['title']  = 'Search Field Definitions';
        $this->data['fields'] = $fields;

        return view('Modules\Heatpump\Master\Views\search_fields', $this->data);
    }

    /**
     * Show the create form.
     */
    public function create()
    {
        $groups = $this->hpDb->table('search_field_groups')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $this->data['title']  = 'Add Search Field';
        $this->data['groups'] = $groups;
        $this->data['field']  = null;
        $this->data['action'] = site_url('hp/master/search-fields/store');

        return view('Modules\Heatpump\Master\Views\search_field_form', $this->data);
    }

    /**
     * Store a new search field.
     */
    public function store()
    {
        if (! $this->validate($this->fieldRules())) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('validation', $this->validator);
        }

        $this->hpDb->table('search_fields')->insert($this->getPostData());

        return redirect()->to(base_url('hp/master/search-fields'))
            ->with('message', 'Search field created successfully.');
    }

    /**
     * Show the edit form.
     */
    public function edit($id)
    {
        $field = $this->hpDb->table('search_fields')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if (! $field) {
            return redirect()->to(base_url('hp/master/search-fields'))
                ->with('error', 'Search field not found.');
        }

        $groups = $this->hpDb->table('search_field_groups')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $this->data['title']  = 'Edit Search Field';
        $this->data['groups'] = $groups;
        $this->data['field']  = $field;
        $this->data['action'] = site_url('hp/master/search-fields/update/' . $field['id']);

        return view('Modules\Heatpump\Master\Views\search_field_form', $this->data);
    }

    /**
     * Update an existing search field.
     */
    public function update($id)
    {
        $field = $this->hpDb->table('search_fields')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if (! $field) {
            return redirect()->to(base_url('hp/master/search-fields'))
                ->with('error', 'Search field not found.');
        }

        if (! $this->validate($this->fieldRules((int) $id))) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('validation', $this->validator);
        }

        $this->hpDb->table('search_fields')
            ->where('id', $id)
            ->update($this->getPostData());

        return redirect()->to(base_url('hp/master/search-fields'))
            ->with('message', 'Search field updated successfully.');
    }

    /**
     * Delete a search field.
     */
    public function delete($id)
    {
        $this->hpDb->table('search_fields')
            ->where('id', $id)
            ->delete();

        return redirect()->to(base_url('hp/master/search-fields'))
            ->with('message', 'Search field deleted successfully.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Validation rules for search field create/update.
     */
    private function fieldRules(?int $ignoreId = null): array
    {
        $uniqueRule = 'is_unique[search_fields.field_key,id,' . ($ignoreId ?? 0) . ']';

        return [
            'group_id'            => 'permit_empty|integer',
            'field_key'           => 'required|max_length[100]|' . $uniqueRule,
            'field_label'         => 'required|max_length[150]',
            'search_column'       => 'required|max_length[255]',
            'input_type'          => 'required|in_list[text,number,date,select,multiselect]',
            'operator_type'       => 'required|in_list[text,exact,number,date,in]',
            'option_source_type'  => 'required|in_list[none,static,table]',
            'option_source_value' => 'permit_empty|max_length[500]',
            'join_table'          => 'permit_empty|max_length[255]',
            'join_alias'          => 'permit_empty|max_length[100]',
            'join_condition'      => 'permit_empty|max_length[500]',
            'placeholder'         => 'permit_empty|max_length[255]',
            'is_common'           => 'permit_empty|in_list[0,1]',
            'is_active'           => 'permit_empty|in_list[0,1]',
            'sort_order'          => 'permit_empty|integer',
        ];
    }

    /**
     * Collect sanitised POST data for insert/update.
     */
    private function getPostData(): array
    {
        return [
            'group_id'            => (int) $this->request->getPost('group_id'),
            'field_key'           => $this->request->getPost('field_key'),
            'field_label'         => $this->request->getPost('field_label'),
            'search_column'       => $this->request->getPost('search_column'),
            'input_type'          => $this->request->getPost('input_type'),
            'operator_type'       => $this->request->getPost('operator_type'),
            'option_source_type'  => $this->request->getPost('option_source_type') ?: 'none',
            'option_source_value' => $this->request->getPost('option_source_value'),
            'join_table'          => $this->request->getPost('join_table'),
            'join_alias'          => $this->request->getPost('join_alias'),
            'join_condition'      => $this->request->getPost('join_condition'),
            'placeholder'         => $this->request->getPost('placeholder'),
            'is_common'           => (int) ($this->request->getPost('is_common') ?? 0),
            'is_active'           => (int) ($this->request->getPost('is_active') ?? 1),
            'sort_order'          => (int) ($this->request->getPost('sort_order') ?? 0),
        ];
    }
}
