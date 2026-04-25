<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;
use App\Services\AclService;
use App\Services\AclAuditLogger;

class Groups extends BaseController
{
    protected AclService $acl;

    public function __construct()
    {
        $this->acl = service('acl');
    }

    public function index()
    {
        $groups = $this->acl->groups();
        $matrix = $this->acl->matrix();

        // Count users per group
        $rows = db_connect()
            ->table('auth_groups_users')
            ->select('`group`, COUNT(*) as cnt')
            ->groupBy('`group`')
            ->get()
            ->getResultArray();

        $userCounts = [];
        foreach ($rows as $r) {
            $userCounts[$r['group']] = (int) $r['cnt'];
        }

        $this->data['groups']     = $groups;
        $this->data['matrix']     = $matrix;
        $this->data['userCounts'] = $userCounts;

        return view('Modules\Master\Views\acl\groups\index', $this->data);
    }

    public function create()
    {
        $rules = [
            'group' => [
                'label'  => 'Group key',
                'rules'  => 'required|regex_match[/^[a-zA-Z0-9_]+$/]|max_length[50]',
                'errors' => [
                    'required'    => 'Group key is required.',
                    'regex_match' => 'Group key may only contain letters, numbers, and underscores.',
                    'max_length'  => 'Group key cannot exceed 50 characters.',
                ],
            ],
            'title' => [
                'label'  => 'Title',
                'rules'  => 'required|max_length[100]',
                'errors' => [
                    'required'   => 'Title is required.',
                    'max_length' => 'Title cannot exceed 100 characters.',
                ],
            ],
            'description' => [
                'label' => 'Description',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $group = (string) $this->request->getPost('group');
        $title = (string) $this->request->getPost('title');
        $desc  = (string) $this->request->getPost('description');

        $normalized = $this->acl->normalizeGroup($group);

        // Check for duplicate active group
        $existing = $this->acl->groups();
        if (isset($existing[$normalized]) && ($existing[$normalized]['status'] ?? 'active') === 'active') {
            return redirect()->back()->withInput()->with('error', "Group '{$normalized}' already exists.");
        }

        $this->acl->upsertGroup($group, $title, $desc, 'active');
        AclAuditLogger::log('group.created', null, ['group' => $normalized]);

        return redirect()->back()->with('success', 'Group created');
    }

    public function delete()
    {
        $rules = [
            'group' => [
                'label' => 'Group key',
                'rules' => 'required',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $group      = (string) $this->request->getPost('group');
        $normalized = $this->acl->normalizeGroup($group);

        $this->acl->deactivateGroup($group);
        AclAuditLogger::log('group.deactivated', null, ['group' => $normalized]);

        return redirect()->back()->with('success', "Group '{$normalized}' deactivated");
    }

    public function restore()
    {
        $rules = [
            'group' => [
                'label' => 'Group key',
                'rules' => 'required',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $group      = (string) $this->request->getPost('group');
        $normalized = $this->acl->normalizeGroup($group);

        $this->acl->restoreGroup($group);
        AclAuditLogger::log('group.restored', null, ['group' => $normalized]);

        return redirect()->back()->with('success', "Group '{$normalized}' restored");
    }

    public function clone()
    {
        $rules = [
            'from_group' => [
                'label' => 'Source group',
                'rules' => 'required',
            ],
            'to_group' => [
                'label'  => 'New group key',
                'rules'  => 'required|regex_match[/^[a-zA-Z0-9_]+$/]|max_length[50]',
                'errors' => [
                    'required'    => 'New group key is required.',
                    'regex_match' => 'Group key may only contain letters, numbers, and underscores.',
                    'max_length'  => 'Group key cannot exceed 50 characters.',
                ],
            ],
            'to_title' => [
                'label' => 'New group title',
                'rules' => 'permit_empty|max_length[100]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $from  = (string) $this->request->getPost('from_group');
        $to    = (string) $this->request->getPost('to_group');
        $title = (string) $this->request->getPost('to_title');

        try {
            $this->acl->cloneGroup($from, $to, $title ?: null);
            AclAuditLogger::log('group.cloned', null, [
                'from' => $this->acl->normalizeGroup($from),
                'to'   => $this->acl->normalizeGroup($to),
            ]);
            return redirect()->back()->with('success', 'Group cloned');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
