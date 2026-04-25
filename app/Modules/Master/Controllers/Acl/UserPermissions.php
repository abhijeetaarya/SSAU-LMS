<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;
use CodeIgniter\Shield\Models\UserModel;
use App\Services\AclService;
use App\Services\AclAuditLogger;
use Modules\Master\Models\Acl\UserPermissionDenyModel;

class UserPermissions extends BaseController
{
    protected AclService $acl;

    public function __construct()
    {
        $this->acl = service('acl');
    }

    public function users()
    {
        return view('Modules\Master\Views\acl\users\index', $this->data);
    }

    public function datatable()
    {
        $model  = new UserModel();
        $search = $this->request->getGet('search')['value'] ?? '';
        $start  = (int) $this->request->getGet('start');
        $length = (int) $this->request->getGet('length');

        $builder = $model->select('id, first_name, last_name, alias_name');

        if ($search) {
            $builder->groupStart()
                ->like('alias_name', $search)
            ->groupEnd();
        }

        $filtered = $builder->countAllResults(false);

        $rows = $builder
            ->orderBy('id', 'DESC')
            ->limit($length ?: 10, $start)
            ->get()->getResult();

        $data = [];
        foreach ($rows as $u) {
            $data[] = [
                $u->id,
                esc($u->alias_name ?? '-'),
                esc($u->first_name ?? '-'),
                esc($u->last_name ?? '-'),
                '<a class="btn btn-sm btn-primary" href="' . site_url('acl/user/' . $u->id) . '">Manage</a>',
            ];
        }

        return $this->response->setJSON([
            'draw'            => (int) $this->request->getGet('draw'),
            'recordsTotal'    => $model->countAll(),
            'recordsFiltered' => $filtered,
            'data'            => $data,
        ]);
    }

    public function edit(int $userId)
    {
        $userModel = new UserModel();
        $user      = $userModel->findById($userId);

        if (!$user) return redirect()->back()->with('error', 'User not found');

        $denyModel = new UserPermissionDenyModel();

        $groups       = (array) $user->getGroups();
        $currentGroup = $groups[0] ?? '';

        $direct = method_exists($user, 'getPermissions') ? (array) $user->getPermissions() : [];
        $denied = $denyModel->listByUser($user->id);

        $effective = $this->acl->effectivePermissions($user, $denied);
        $cmp       = $this->acl->compareEffective($user, $denied);

        $perms = $this->acl->permissions();

        $this->data['user']         = $user;
        $this->data['groups']       = $this->acl->groups();
        $this->data['currentGroup'] = $currentGroup;
        $this->data['permissions']  = $perms;
        $this->data['buckets']      = $this->acl->contextBuckets($perms);
        $this->data['direct']       = $direct;
        $this->data['denied']       = $denied;
        $this->data['effective']    = $effective;
        $this->data['cmp']          = $cmp;

        return view('Modules\Master\Views\acl\users\edit', $this->data);
    }

    public function save(int $userId)
    {
        $result = $this->doSave($userId);

        if ($result === null) {
            return redirect()->back()->with('error', 'User not found');
        }

        $status  = $result['ok'] ? 'success' : 'error';
        $message = $result['message'] ?? ($result['ok'] ? 'Saved' : 'Failed');

        return redirect()->back()->with($status, $message);
    }

    public function saveAjax(int $userId)
    {
        $result = $this->doSave($userId);

        if ($result === null) {
            return $this->response->setJSON(['ok' => false, 'message' => 'User not found'])->setStatusCode(404);
        }

        return $this->response->setJSON($result);
    }

    /**
     * Shared save logic for both AJAX and form-post routes.
     *
     * @return array|null  null if user not found, otherwise result payload
     */
    private function doSave(int $userId): ?array
    {
        $userModel = new UserModel();
        $user      = $userModel->findById($userId);
        if (!$user) return null;

        $denyModel = new UserPermissionDenyModel();
        $payload   = $this->request->getPost();

        // 1) Group (single)
        $group = $this->acl->normalizeGroup((string) ($payload['group'] ?? ''));
        if ($group !== '') {
            $user->syncGroups($group);
        }

        // 2) Deny
        $denied = (array) ($payload['denied'] ?? []);
        $denied = array_values(array_unique(array_map([$this->acl, 'normalizePermission'], $denied)));

        // 3) Direct allow overrides (remove denied from allow)
        $selected = (array) ($payload['permissions'] ?? []);
        $selected = array_values(array_unique(array_map([$this->acl, 'normalizePermission'], $selected)));
        $selected = array_values(array_diff($selected, $denied));

        $current = method_exists($user, 'getPermissions') ? (array) $user->getPermissions() : [];

        // Only manage permissions visible in current app context
        // so we don't accidentally remove other-app permissions
        $app = \App\Services\AppSwitcherService::current();
        $currentContextPerms = array_filter($current, function ($p) use ($app) {
            $isHp = str_starts_with($p, 'heatpump.');
            return ($app === 'heatpump') ? $isHp : !$isHp;
        });

        $toAdd = array_diff($selected, $current);
        $toRem = array_diff($currentContextPerms, $selected);

        foreach ($toAdd as $p) $user->addPermission($p);
        foreach ($toRem as $p) $user->removePermission($p);

        $denyModel->sync($user->id, $denied);

        AclAuditLogger::log('user.acl.updated', $user->id, [
            'group'   => $group,
            'added'   => array_values($toAdd),
            'removed' => array_values($toRem),
            'denied'  => $denied,
        ]);

        // Bump cache version so the user's session refreshes cached group/permissions
        \Modules\Auth\Models\UserModel::bumpCacheVersion((int) $user->id);

        // Return updated effective list
        $effective = $this->acl->effectivePermissions($user, $denied);
        $cmp       = $this->acl->compareEffective($user, $denied);

        return [
            'ok'        => true,
            'message'   => 'Saved',
            'effective' => $effective,
            'cmp'       => $cmp,
        ];
    }
}
