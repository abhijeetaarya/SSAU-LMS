<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;
use App\Services\AclService;
use App\Services\AclAuditLogger;

class Permissions extends BaseController
{
    protected AclService $acl;

    public function __construct()
    {
        $this->acl = service('acl');
    }

    public function index()
    {
        $perms = $this->acl->permissions();

        $this->data['permissions'] = $perms;
        $this->data['buckets']     = $this->acl->contextBuckets($perms);

        return view('Modules\Master\Views\acl\permissions\index', $this->data);
    }

    public function create()
    {
        $rules = [
            'name' => [
                'label'  => 'Permission name',
                'rules'  => 'required|regex_match[/^[a-z0-9]+(\.[a-z0-9_]+)+$/i]|max_length[100]',
                'errors' => [
                    'required'    => 'Permission name is required.',
                    'regex_match' => 'Use format module.action (ex: leads.view).',
                    'max_length'  => 'Permission name cannot be longer than 100 characters.',
                ],
            ],
            'description' => [
                'label'  => 'Description',
                'rules'  => 'permit_empty|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $name = (string) $this->request->getPost('name');
        $desc = (string) $this->request->getPost('description');

        $this->acl->upsertPermission($name, $desc);
        AclAuditLogger::log('permission.created', null, [
            'name' => $this->acl->normalizePermission($name),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Permission created');
    }

    public function update()
    {
        $rules = [
            'name' => [
                'label' => 'Permission name',
                'rules' => 'required',
            ],
            'description' => [
                'label' => 'Description',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            if ($this->request->isAJAX()) {
                return $this->response
                    ->setStatusCode(422)
                    ->setJSON([
                        'status' => 'error',
                        'errors' => $this->validator->getErrors(),
                    ]);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $name = (string) $this->request->getPost('name');
        $desc = (string) $this->request->getPost('description');

        $this->acl->upsertPermission($name, $desc);
        AclAuditLogger::log('permission.updated', null, [
            'name' => $this->acl->normalizePermission($name),
        ]);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'      => 'ok',
                'message'     => 'Permission updated',
                'description' => $desc,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Permission updated');
    }

    public function delete()
    {
        $rules = [
            'name' => [
                'label' => 'Permission name',
                'rules' => 'required',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->back()
                ->with('errors', $this->validator->getErrors());
        }

        $name = (string) $this->request->getPost('name');

        $this->acl->deletePermission($name);
        AclAuditLogger::log('permission.deleted', null, [
            'name' => $this->acl->normalizePermission($name),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Permission deleted');
    }
}
