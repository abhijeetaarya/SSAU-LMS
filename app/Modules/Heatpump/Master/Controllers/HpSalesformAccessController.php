<?php

namespace Modules\Heatpump\Master\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;

/**
 * Manages salesform section/field access rules per role and per user.
 *
 * All data lives in the heatpump DB:
 *   - salesform_access_resources
 *   - salesform_role_access_rules
 *   - salesform_user_access_overrides
 *   - salesform_access_conditions
 */
class HpSalesformAccessController extends HpBaseController
{
    /**
     * Show the access-matrix management UI.
     */
    public function index()
    {
        $this->data['groups'] = (new \Modules\Auth\Models\UserGroupModel())
            ->where('status', 1)
            ->orderBy('level', 'ASC')
            ->findAll();

        return view('Modules\Heatpump\Master\Views\salesform_access', $this->data);
    }

    // ------------------------------------------------------------------
    //  Resources
    // ------------------------------------------------------------------

    /**
     * AJAX GET — return all salesform access resources.
     */
    public function resources()
    {
        $rows = $this->hpDb->table('salesform_access_resources')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        return $this->jsonResponse(['ok' => true, 'rows' => $rows]);
    }

    // ------------------------------------------------------------------
    //  Role-level rules
    // ------------------------------------------------------------------

    /**
     * AJAX GET — return permission map for a role.
     */
    public function roleRules()
    {
        $roleId = (int) $this->request->getGet('role_id');

        $rows = $this->hpDb->table('salesform_role_access_rules')
            ->where('role_id', $roleId)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['resource_id']] = (int) $row['permission'];
        }

        return $this->jsonResponse(['ok' => true, 'map' => $map]);
    }

    /**
     * AJAX POST — save role permission rules (upsert).
     */
    public function roleSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $roleId = (int) $this->request->getPost('role_id');
        $rules  = json_decode($this->request->getPost('rules'), true);

        if (! is_array($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid rules payload.'], 422);
        }

        foreach ($rules as $resourceId => $permission) {
            $resourceId = (int) $resourceId;
            $permission = (int) $permission;

            $exists = $this->hpDb->table('salesform_role_access_rules')
                ->where('role_id', $roleId)
                ->where('resource_id', $resourceId)
                ->countAllResults();

            if ($exists) {
                $this->hpDb->table('salesform_role_access_rules')
                    ->where('role_id', $roleId)
                    ->where('resource_id', $resourceId)
                    ->update(['permission' => $permission]);
            } else {
                $this->hpDb->table('salesform_role_access_rules')
                    ->insert([
                        'role_id'     => $roleId,
                        'resource_id' => $resourceId,
                        'permission'  => $permission,
                    ]);
            }
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Role permissions saved.']);
    }

    // ------------------------------------------------------------------
    //  User-level overrides
    // ------------------------------------------------------------------

    /**
     * AJAX GET — return permission overrides for a user.
     */
    public function userOverrides()
    {
        $userId = (int) $this->request->getGet('user_id');

        $rows = $this->hpDb->table('salesform_user_access_overrides')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['resource_id']] = (int) $row['permission'];
        }

        return $this->jsonResponse(['ok' => true, 'map' => $map]);
    }

    /**
     * AJAX POST — save user permission overrides (upsert).
     */
    public function userSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $userId = (int) $this->request->getPost('user_id');
        $rules  = json_decode($this->request->getPost('rules'), true);

        if (! is_array($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid rules payload.'], 422);
        }

        foreach ($rules as $resourceId => $permission) {
            $resourceId = (int) $resourceId;
            $permission = (int) $permission;

            $exists = $this->hpDb->table('salesform_user_access_overrides')
                ->where('user_id', $userId)
                ->where('resource_id', $resourceId)
                ->countAllResults();

            if ($exists) {
                $this->hpDb->table('salesform_user_access_overrides')
                    ->where('user_id', $userId)
                    ->where('resource_id', $resourceId)
                    ->update(['permission' => $permission]);
            } else {
                $this->hpDb->table('salesform_user_access_overrides')
                    ->insert([
                        'user_id'     => $userId,
                        'resource_id' => $resourceId,
                        'permission'  => $permission,
                    ]);
            }
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'User overrides saved.']);
    }

    // ------------------------------------------------------------------
    //  Conditions
    // ------------------------------------------------------------------

    /**
     * AJAX GET — return conditions for a resource.
     */
    public function conditions()
    {
        $resourceId = (int) $this->request->getGet('resource_id');

        $rows = $this->hpDb->table('salesform_access_conditions')
            ->where('resource_id', $resourceId)
            ->get()
            ->getResultArray();

        return $this->jsonResponse(['ok' => true, 'rows' => $rows]);
    }

    /**
     * AJAX POST — save (create/update) a condition.
     */
    public function conditionsSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');

        $data = [
            'resource_id'    => (int) $this->request->getPost('resource_id'),
            'field_key'      => $this->request->getPost('field_key'),
            'operator'       => $this->request->getPost('operator'),
            'field_value'    => $this->request->getPost('field_value'),
            'effect_type'    => $this->request->getPost('effect_type'),
            'effect_message' => $this->request->getPost('effect_message'),
        ];

        if ($id > 0) {
            $this->hpDb->table('salesform_access_conditions')
                ->where('id', $id)
                ->update($data);
            $msg = 'Condition updated.';
        } else {
            $this->hpDb->table('salesform_access_conditions')
                ->insert($data);
            $msg = 'Condition created.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg]);
    }

    /**
     * AJAX POST — delete a condition.
     */
    public function conditionsDelete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');

        $this->hpDb->table('salesform_access_conditions')
            ->where('id', $id)
            ->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => 'Condition deleted.']);
    }
}
