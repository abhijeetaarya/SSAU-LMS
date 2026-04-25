<?php

namespace Modules\Master\Controllers\LeadsView;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\LeadsView\RoleSearchFieldPermissionModel;
use Modules\Master\Models\LeadsView\SearchFieldModel;
use Modules\Master\Models\LeadsView\UserSearchFieldPermissionModel;

class SearchFieldPermissionController extends BaseController
{
	protected SearchFieldModel $fieldModel;
    protected RoleSearchFieldPermissionModel $rolePermissionModel;
    protected UserSearchFieldPermissionModel $userPermissionModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->fieldModel          = new SearchFieldModel();
        $this->rolePermissionModel = new RoleSearchFieldPermissionModel();
        $this->userPermissionModel = new UserSearchFieldPermissionModel();
		
    }
	
	public function rolePermissions()
    {
        
        $roles = $this->db->table('groups')->orderBy('level', 'ASC')->get()->getResultArray();
		
        return view('\Modules\Master\Views\LeadsView\\SearchPermissions\\role_permissions', array_merge( $this->data, [
            'roles'         => $roles
        ]));
    }
	
	public function getRolePermissions($roleId)
    {
        $roleId = (int) $roleId;
        
        $role = $this->db->table('groups')
            ->select('id, display_name')
            ->where('id', $roleId)
            ->get()
            ->getRowArray();

        if (! $role) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Role not found.',
            ]);
        }

        $fields = $this->fieldModel
            ->select('search_fields.*, search_field_groups.group_name, search_field_groups.sort_order as group_sort_order')
            ->join('search_field_groups', 'search_field_groups.id = search_fields.group_id', 'left')
            ->where('search_fields.is_active', 1)
            ->where('search_fields.is_common', 0)
            ->orderBy('search_field_groups.sort_order', 'ASC')
            ->orderBy('search_fields.sort_order', 'ASC')
            ->findAll();

        $rolePermissions = $this->rolePermissionModel
            ->where('role_id', $roleId)
            ->findAll();

        $rolePermissionMap = [];
        foreach ($rolePermissions as $row) {
            $rolePermissionMap[(int) $row['field_id']] = (int) $row['can_view'];
        }

        $groupedFields = [];
        foreach ($fields as $field) {
            $fieldId = (int) $field['id'];
            $field['can_view'] = $rolePermissionMap[$fieldId] ?? 0;

            $groupName = $field['group_name'] ?: 'Other';
            $groupedFields[$groupName][] = $field;
        }

        $html = view('\Modules\Master\Views\LeadsView\\SearchPermissions\\role_permission_form', [
            'role'          => $role,
            'groupedFields' => $groupedFields,
        ]);

        return $this->response->setJSON([
            'status' => true,
            'html'   => $html,
        ]);
    }
	
	/**
     * AJAX: save selected role permissions
     */
    public function saveRolePermissions($roleId)
    {
        $roleId = (int) $roleId;
        
        $role = $this->db->table('groups')
            ->select('id')
            ->where('id', $roleId)
            ->get()
            ->getRowArray();

        if (! $role) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Role not found.',
            ]);
        }

        $fields = $this->fieldModel
            ->where('is_active', 1)
            ->where('is_common', 0)
            ->findAll();

        $posted = $this->request->getPost('permission') ?? [];

        $this->rolePermissionModel->where('role_id', $roleId)->delete();

        foreach ($fields as $field) {
            $fieldId = (int) $field['id'];
            $canView = isset($posted[$fieldId]) && (string) $posted[$fieldId] === '1' ? 1 : 0;

            $this->rolePermissionModel->insert([
                'role_id'  => $roleId,
                'field_id' => $fieldId,
                'can_view' => $canView,
            ]);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Role permissions saved successfully.',
        ]);
    }

    /**
     * AJAX: set all role permissions to deny
     */
    public function resetRolePermissions($roleId)
    {
        $roleId = (int) $roleId;

        $this->rolePermissionModel->where('role_id', $roleId)->delete();

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Role permissions reset successfully.',
        ]);
    }
	
    public function saveRolePermissions_bkp()
    {
        
        $roles = $this->db->table('groups')->get()->getResultArray();
        $fields = $this->fieldModel->where('is_common', 0)->findAll();
        $posted = $this->request->getPost('permissions') ?? [];

        foreach ($roles as $role) {
            $roleId = (int) $role['id'];

            foreach ($fields as $field) {
                $fieldId = (int) $field['id'];
                $canView = isset($posted[$roleId][$fieldId]) ? 1 : 0;

                $existing = $this->rolePermissionModel
                    ->where('role_id', $roleId)
                    ->where('field_id', $fieldId)
                    ->first();

                if ($existing) {
                    $this->rolePermissionModel->update($existing['id'], [
                        'can_view' => $canView,
                    ]);
                } else {
                    $this->rolePermissionModel->insert([
                        'role_id'  => $roleId,
                        'field_id' => $fieldId,
                        'can_view' => $canView,
                    ]);
                }
            }
        }

        return redirect()->to(site_url('master/leads-view/search-permissions/roles'))
            ->with('success', 'Role permissions saved successfully.');
    }

    public function userPermissions()
    {
        
        // Replace table name and columns if your real user table is different
        $users = $this->db->table('users_list')
            ->select('id, first_name, last_name, alias_name, email')
            ->orderBy('first_name', 'ASC')
            ->get()
            ->getResultArray();

        $roles = $this->db->table('groups')
            ->select('id, display_name')
            ->orderBy('level', 'ASC')
            ->get()
            ->getResultArray();

        return view('\Modules\Master\Views\LeadsView\\SearchPermissions\\user_permissions', array_merge( $this->data, [
            'users' => $users,
            'roles' => $roles,
        ]));
    }

	/**
     * AJAX: load selected user permission editor
     */
    public function getUserPermissions($userId)
    {
        $userId = (int) $userId;
       
        $user = $this->db->table('users_list')
            ->select('id, alias_name, last_name, email, group_id')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $user) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'User not found.',
            ]);
        }

        $role = $this->db->table('groups')
            ->select('id, name')
            ->where('id', (int) $user['group_id'])
            ->get()
            ->getRowArray();

        $fields = $this->fieldModel
            ->select('search_fields.*, search_field_groups.group_name, search_field_groups.sort_order as group_sort_order')
            ->join('search_field_groups', 'search_field_groups.id = search_fields.group_id', 'left')
            ->where('search_fields.is_active', 1)
            ->where('search_fields.is_common', 0)
            ->orderBy('search_field_groups.sort_order', 'ASC')
            ->orderBy('search_fields.sort_order', 'ASC')
            ->findAll();

        $rolePermissions = $this->rolePermissionModel
            ->where('role_id', (int) $user['group_id'])
            ->findAll();

        $rolePermissionMap = [];
        foreach ($rolePermissions as $row) {
            $rolePermissionMap[(int) $row['field_id']] = (int) $row['can_view'];
        }

        $userOverrides = $this->userPermissionModel
            ->where('user_id', $userId)
            ->findAll();

        $userOverrideMap = [];
        foreach ($userOverrides as $row) {
            $userOverrideMap[(int) $row['field_id']] = (int) $row['can_view'];
        }

        $groupedFields = [];

        foreach ($fields as $field) {
            $fieldId = (int) $field['id'];
            $groupName = $field['group_name'] ?: 'Other';

            $roleAllowed = $rolePermissionMap[$fieldId] ?? 0;
            $userOverrideExists = array_key_exists($fieldId, $userOverrideMap);
            $userOverrideValue  = $userOverrideMap[$fieldId] ?? null;

            if ($userOverrideExists) {
                $effectiveAllowed = (int) $userOverrideValue;
            } else {
                $effectiveAllowed = (int) $roleAllowed;
            }

            $field['role_allowed']         = (int) $roleAllowed;
            $field['user_override_exists'] = $userOverrideExists ? 1 : 0;
            $field['user_override_value']  = $userOverrideExists ? (int) $userOverrideValue : null;
            $field['effective_allowed']    = (int) $effectiveAllowed;

            $groupedFields[$groupName][] = $field;
        }

        $html = view('\Modules\Master\Views\LeadsView\\SearchPermissions\\user_permission_form', [
            'user'          => $user,
            'role'          => $role,
            'groupedFields' => $groupedFields,
        ]);

        return $this->response->setJSON([
            'status' => true,
            'html'   => $html,
        ]);
    }

    /**
     * AJAX: save selected user overrides
     */
    public function saveUserPermissions($userId)
    {
        $userId = (int) $userId;
       
        $user = $this->db->table('users_list')
            ->select('id, group_id')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $user) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'User not found.',
            ]);
        }

        $fields = $this->fieldModel
            ->where('is_active', 1)
            ->where('is_common', 0)
            ->findAll();

        $postedOverrides = $this->request->getPost('override') ?? [];

        $rolePermissions = $this->rolePermissionModel
            ->where('role_id', (int) $user['group_id'])
            ->findAll();

        $rolePermissionMap = [];
        foreach ($rolePermissions as $row) {
            $rolePermissionMap[(int) $row['field_id']] = (int) $row['can_view'];
        }

        // delete old overrides first
        $this->userPermissionModel->where('user_id', $userId)->delete();

        foreach ($fields as $field) {
            $fieldId = (int) $field['id'];
            $roleAllowed = $rolePermissionMap[$fieldId] ?? 0;

            // posted values:
            // inherit / allow / deny
            $action = $postedOverrides[$fieldId] ?? 'inherit';

            if (! in_array($action, ['inherit', 'allow', 'deny'], true)) {
                $action = 'inherit';
            }

            if ($action === 'inherit') {
                continue;
            }

            $canView = $action === 'allow' ? 1 : 0;

            // store only override values
            if ((int) $canView !== (int) $roleAllowed) {
                $this->userPermissionModel->insert([
                    'user_id'  => $userId,
                    'field_id' => $fieldId,
                    'can_view' => $canView,
                ]);
            }
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'User permissions saved successfully.',
        ]);
    }

    /**
     * AJAX: reset all overrides for user
     */
    public function resetUserPermissions($userId)
    {
        $userId = (int) $userId;

        $this->userPermissionModel->where('user_id', $userId)->delete();

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'User overrides reset successfully.',
        ]);
    }
	
	

    public function saveUserPermissions_bkp()
    {
       
        $users = $this->db->table('users')->select('id')->get()->getResultArray();
        $fields = $this->fieldModel->where('is_common', 0)->findAll();
        $posted = $this->request->getPost('permissions') ?? [];

        foreach ($users as $user) {
            $userId = (int) $user['id'];

            foreach ($fields as $field) {
                $fieldId = (int) $field['id'];
                $canView = isset($posted[$userId][$fieldId]) ? 1 : 0;

                $existing = $this->userPermissionModel
                    ->where('user_id', $userId)
                    ->where('field_id', $fieldId)
                    ->first();

                if ($existing) {
                    $this->userPermissionModel->update($existing['id'], [
                        'can_view' => $canView,
                    ]);
                } else {
                    $this->userPermissionModel->insert([
                        'user_id'  => $userId,
                        'field_id' => $fieldId,
                        'can_view' => $canView,
                    ]);
                }
            }
        }

        return redirect()->to(site_url('master/leads-view/search-permissions/users'))
            ->with('success', 'User permissions saved successfully.');
    }
	
}
