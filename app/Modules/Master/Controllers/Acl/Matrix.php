<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;
use App\Services\AclService;
use App\Services\AclAuditLogger;

class Matrix extends BaseController
{
    protected AclService $acl;

    public function __construct()
    {
        $this->acl = service('acl');
    }

    public function edit(string $group)
    {
        $group  = $this->acl->normalizeGroup($group);
        $perms  = $this->acl->permissions();
        $groups = $this->acl->groups();
        $assigned = $this->acl->matrix()[$group] ?? [];

        $this->data['group']       = $group;
        $this->data['groupMeta']   = $groups[$group] ?? [];
        $this->data['groups']      = $groups;
        $this->data['permissions'] = $perms;
        $this->data['buckets']     = $this->acl->contextBuckets($perms);
        $this->data['assigned']    = $assigned;
        $this->data['totalPerms']  = count($perms);
        $this->data['totalAssigned'] = count($assigned);
        $this->data['deps']        = $this->acl->dependencies();

        return view('Modules\Master\Views\acl\matrix\edit', $this->data);
    }

    public function save(string $group)
    {
        $group = $this->acl->normalizeGroup($group);
        $perms = (array) ($this->request->getPost('permissions') ?? []);

        $perms = $this->filterValidPermissions($perms);
        $perms = $this->mergeOtherAppPerms($group, $perms);

        $this->acl->setGroupPermissions($group, $perms);
        AclAuditLogger::log('matrix.saved', null, ['group' => $group, 'count' => count($perms)]);

        return redirect()->back()->with('success', 'Matrix saved');
    }

    public function saveAjax(string $group)
    {
        $group = $this->acl->normalizeGroup($group);
        $perms = (array) ($this->request->getPost('permissions') ?? []);

        $perms = $this->filterValidPermissions($perms);
        $perms = $this->mergeOtherAppPerms($group, $perms);

        $this->acl->setGroupPermissions($group, $perms);
        AclAuditLogger::log('matrix.saved.ajax', null, ['group' => $group, 'count' => count($perms)]);

        return $this->response->setJSON(['ok' => true, 'message' => 'Saved']);
    }

    /**
     * When saving from one app context, preserve permissions belonging to the other app.
     * Solar save: keep all heatpump.* perms. HP save: keep all non-heatpump perms.
     */
    private function mergeOtherAppPerms(string $group, array $newPerms): array
    {
        $app     = \App\Services\AppSwitcherService::current();
        $current = $this->acl->matrix()[$group] ?? [];

        $preserved = [];
        foreach ($current as $p) {
            $isHp = str_starts_with($p, 'heatpump.');
            // Keep perms from the OTHER app
            if (($app === 'heatpump' && !$isHp) || ($app !== 'heatpump' && $isHp)) {
                $preserved[] = $p;
            }
        }

        return array_values(array_unique(array_merge($preserved, $newPerms)));
    }

    /**
     * Strip out any permission keys that don't exist in the registered permissions list.
     */
    private function filterValidPermissions(array $submitted): array
    {
        $known = array_keys($this->acl->permissions());

        return array_values(array_filter(
            array_map([$this->acl, 'normalizePermission'], $submitted),
            fn(string $p) => in_array($p, $known, true)
        ));
    }
}
