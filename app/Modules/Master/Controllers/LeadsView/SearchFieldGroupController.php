<?php

namespace Modules\Master\Controllers\LeadsView;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\LeadsView\SearchFieldGroupModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class SearchFieldGroupController extends BaseController
{
	protected SearchFieldGroupModel $groupModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->groupModel = new SearchFieldGroupModel();
		
    }
	
	public function index()
    {
        $groups = $this->groupModel
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return view('\Modules\Master\Views\LeadsView\\SearchFieldGroups\\index', array_merge( $this->data ,[
            'groups' => $groups,
        ]));
    }

    public function create()
    {
        return view('\Modules\Master\Views\LeadsView\\SearchFieldGroups\\form', array_merge( $this->data ,[
            'group' => null,
            'action' => site_url('master/leads-view/search-field-groups/store'),
        ]));
    }

    public function store()
    {
        $rules = [
            'group_name' => 'required|min_length[2]|max_length[100]',
            'group_key'  => 'required|min_length[2]|max_length[100]|is_unique[search_field_groups.group_key]',
            'sort_order' => 'permit_empty|integer',
            'is_active'  => 'required|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
            return view('\Modules\Master\Views\LeadsView\\SearchFieldGroups\\form', array_merge($this->data, [
                'group'      => null,
                'action'     => site_url('master/leads-view/search-field-groups/store'),
                'validation' => $this->validator,
            ]));
        }

        $this->groupModel->insert([
            'group_name' => trim($this->request->getPost('group_name')),
            'group_key'  => trim($this->request->getPost('group_key')),
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'  => (int) $this->request->getPost('is_active'),
        ]);

        return redirect()->to(site_url('master/leads-view/search-field-groups'))
            ->with('success', 'Search field group created successfully.');
    }

    public function edit($id)
    {
        $group = $this->groupModel->find((int) $id);

        if (! $group) {
            throw PageNotFoundException::forPageNotFound('Group not found.');
        }

        return view('\Modules\Master\Views\LeadsView\\SearchFieldGroups\\form', array_merge($this->data, [
            'group'   => $group,
            'action'  => site_url('master/leads-view/search-field-groups/update/' . $group['id']),
        ]));
    }

    public function update($id)
    {
        $group = $this->groupModel->find((int) $id);

        if (! $group) {
            throw PageNotFoundException::forPageNotFound('Group not found.');
        }

        $rules = [
            'group_name' => 'required|min_length[2]|max_length[100]',
            'group_key'  => 'required|min_length[2]|max_length[100]|is_unique[search_field_groups.group_key,id,' . $group['id'] . ']',
            'sort_order' => 'permit_empty|integer',
            'is_active'  => 'required|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
            return view('\Modules\Master\Views\LeadsView\\SearchFieldGroups\\form', array_merge($this->data, [
                'group'      => $group,
                'action'     => site_url('master/leads-view/search-field-groups/update/' . $group['id']),
                'validation' => $this->validator,
            ]));
        }

        $this->groupModel->update($group['id'], [
            'group_name' => trim($this->request->getPost('group_name')),
            'group_key'  => trim($this->request->getPost('group_key')),
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'  => (int) $this->request->getPost('is_active'),
        ]);

        return redirect()->to(site_url('master/leads-view/search-field-groups'))
            ->with('success', 'Search field group updated successfully.');
    }

    public function delete($id)
    {
        $group = $this->groupModel->find((int) $id);

        if (! $group) {
            return redirect()->to(site_url('master/leads-view/search-field-groups'))
                ->with('error', 'Group not found.');
        }

        $this->groupModel->delete($group['id']);

        return redirect()->to(site_url('master/leads-view/search-field-groups'))
            ->with('success', 'Search field group deleted successfully.');
    }
	
}
