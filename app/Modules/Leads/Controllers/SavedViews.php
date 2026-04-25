<?php 

namespace Modules\Leads\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use CodeIgniter\Database\BaseBuilder;
use Hermawan\DataTables\DataTable;
use Modules\Leads\Models\SavedViewModel;
use Modules\Leads\Models\LeadModel;
use Modules\Leads\Services\LeadOptionsService;
use Modules\Leads\Services\LeadVisibilityService;
use Modules\Leads\Services\LeadActionService;

class SavedViews extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Simple per-role sharing policy helper for users_list options.
     */
    protected function allowedShareGroups(string $actorGroup): array
    {
        $g = strtolower(trim($actorGroup));

        if (in_array($g, ['superadmin', 'manager'], true)) return ['*'];
        if (in_array($g, ['agent', 'salesrep'], true))     return [$g];
        if ($g === 'vendor')                               return ['agent'];

        return [];
    }

    /* ============================================================
       Saved Views: list (My + Shared)
    ============================================================ */
    public function views_list()
    {
        $ctx   = $this->ctx();
        $uid   = (int) $ctx['user_id'];
        $gname = (string) $ctx['group_name'];

        // Owned views
        $owned = $this->db->table('tbl_saved_views v')
            ->select("v.id, v.view_name, v.menu_label, v.is_default, v.sort_order,
                      'owned' AS scope, 1 AS is_owner, 1 AS can_edit", false)
            ->where('v.module', 'leads')
            ->where('v.owner_user_id', $uid)
            ->get()->getResultArray();

        // Shared/public views (excluding owned)
        $shared = $this->db->table('tbl_saved_views v')
            ->select("
                v.id, v.view_name, v.menu_label, 0 AS is_default, v.sort_order,
                'shared' AS scope, 0 AS is_owner,
                CASE
                  WHEN v.is_locked=1 THEN 0
                  WHEN (su.can_edit=1 OR sg.can_edit=1) THEN 1
                  ELSE 0
                END AS can_edit
            ", false)
            ->join('saved_view_share_users su', "su.view_id=v.id AND su.user_id={$uid}", 'left', false)
            ->join('saved_view_share_groups sg', "sg.view_id=v.id AND sg.group_name=" . $this->db->escape($gname), 'left', false)
            ->where('v.module', 'leads')
            ->where('v.owner_user_id !=', $uid)
            ->groupStart()
                ->where('v.visibility', 'public')
                ->orWhere('su.user_id IS NOT NULL', null, false)
                ->orWhere('sg.group_name IS NOT NULL', null, false)
            ->groupEnd()
            ->get()->getResultArray();

        $rows = array_merge($owned, $shared);

        // Sort: default first, then owned, then sort_order
        usort($rows, function ($a, $b) {
            if ((int) $a['is_default'] !== (int) $b['is_default']) return (int) $b['is_default'] <=> (int) $a['is_default'];
            if ((int) $a['is_owner']   !== (int) $b['is_owner'])   return (int) $b['is_owner']   <=> (int) $a['is_owner'];
            return ((int) $a['sort_order']) <=> ((int) $b['sort_order']);
        });

        return $this->response->setJSON(['views' => $rows]);
    }

    /* ============================================================
       Saved View: show (with access check)
    ============================================================ */
    public function showView($id)
    {
        $ctx   = $this->ctx();
        $uid   = (int) $ctx['user_id'];
        $gname = (string) $ctx['group_name'];
        $db    = $this->db;

        $viewId = (int) $id;

        $view = $db->table('tbl_saved_views')
            ->where(['id' => $viewId, 'module' => 'leads'])
            ->get()->getRowArray();

        if (!$view) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Not found']);
        }

        $isOwner = ((int) $view['owner_user_id'] === $uid);

        // Access
        $allowed = $isOwner || ($view['visibility'] === 'public');

        if (!$allowed) {
            $su = $db->table('saved_view_share_users')->where(['view_id' => $viewId, 'user_id' => $uid])->countAllResults();
            $sg = $db->table('saved_view_share_groups')->where(['view_id' => $viewId, 'group_name' => $gname])->countAllResults();
            $allowed = ($su > 0 || $sg > 0);
        }

        if (!$allowed) {
            return $this->response->setStatusCode(403)->setJSON(['status' => false, 'message' => 'No access']);
        }

        // can_edit
        $canEdit = $isOwner ? 1 : 0;
        if (!$isOwner && (int) $view['is_locked'] === 0) {
            $su = $db->table('saved_view_share_users')
                ->select('can_edit')
                ->where(['view_id' => $viewId, 'user_id' => $uid])
                ->get()->getRowArray();

            $sg = $db->table('saved_view_share_groups')
                ->select('can_edit')
                ->where(['view_id' => $viewId, 'group_name' => $gname])
                ->get()->getRowArray();

            $canEdit = (int) (((int) ($su['can_edit'] ?? 0) === 1) || ((int) ($sg['can_edit'] ?? 0) === 1));
        }

        return $this->response->setJSON([
            'status' => true,
            'view'   => [
                'id'           => (int) $view['id'],
                'view_name'    => $view['view_name'],
                'column_keys'  => json_decode($view['column_keys'] ?? '[]', true),
                'page_length'  => (int) ($view['page_length'] ?? 25),
                'filter_rules' => $view['filter_rules'],
                'is_default'   => (int) ($view['is_default'] ?? 0),
                'visibility'   => $view['visibility'] ?? 'private',
                'is_locked'    => (int) ($view['is_locked'] ?? 0),
                'is_owner'     => $isOwner ? 1 : 0,
                'can_edit'     => $canEdit,
            ]
        ]);
    }

    /**
     * Resolve allowed column keys using DB admin config:
     * - role_lead_view_columns (role + list_key)
     * - intersect with saved view column_keys (if any)
     * - fallbackKeys if nothing found
     */
    protected function resolveAllowedKeys(array $ctx, ?array $viewRow, array $fallbackKeys): array
    {
        $roleName = strtolower((string)($ctx['group_name'] ?? ''));
        $roleId   = user_group_id($roleName);

        // list_key from request or default
        $listKey = (string) (
            $this->request->getGet('list_key')
            ?: $this->request->getPost('list_key')
            ?: 'all_leads'
        );

        $roleAllowed = [];

        if ($roleId > 0) {
            $dbCols = $this->db->table('role_lead_view_columns')
                ->select('column_key')
                ->where('role_id', $roleId)
                ->where('list_key', $listKey)
                ->orderBy('position', 'ASC')
                ->get()
                ->getResultArray();

            $roleAllowed = array_column($dbCols, 'column_key');
        }

        if (empty($roleAllowed)) {
            $roleAllowed = $fallbackKeys;
        }

        // no saved view -> role allowed
        if (!$viewRow) {
            return array_values($roleAllowed);
        }

        $viewCols = json_decode($viewRow['column_keys'] ?? '[]', true);
        if (!is_array($viewCols) || empty($viewCols)) {
            return array_values($roleAllowed);
        }

        $safe = array_values(array_intersect($viewCols, $roleAllowed));

        return !empty($safe) ? $safe : array_values($roleAllowed);
    }

    /**
     * GET /leads/api/columns?view_id=123[&list_key=all_leads]
     * Uses DB admin config (role_lead_view_columns + lead_column_master).
     */
    public function columns()
	{
		$ctx     = $this->ctx();
		$viewId  = (int) ($this->request->getGet('view_id') ?: 0);
		$listKey = (string) ($this->request->getGet('list_key') ?: 'all_leads');

		$viewRow = null;

		if ($viewId > 0) {
			$access = new SavedViewModel();
			$view   = $access->getAccessibleView($viewId, $ctx, 'leads');
			if ($view) {
				$viewRow = is_array($view) ? $view : (array) $view;
			}
		}

		// Fallback if no view: all active columns (or you can restrict by role)
		if ($viewRow) {
			$viewKeys = json_decode($viewRow['column_keys'] ?? '[]', true);
			if (!is_array($viewKeys) || empty($viewKeys)) {
				$viewKeys = [];
			}
		} else {
			$viewKeys = [];
		}

		// Admin-configured allowed columns for this role + list_key
		$roleName = strtolower((string)($ctx['group_name'] ?? ''));
		$roleId   = user_group_id($roleName);

		$allowedKeys = [];

		if ($roleId > 0) {
			$rows = $this->db->table('role_lead_view_columns')
				->select('column_key')
				->where('role_id', $roleId)
				->where('list_key', $listKey)
				->orderBy('position', 'ASC')
				->get()
				->getResultArray();

			$allowedKeys = array_column($rows, 'column_key');
		}

		// If we have a view, intersect it with role allowed
		if (!empty($viewKeys)) {
			if (!empty($allowedKeys)) {
				$allowedKeys = array_values(array_intersect($viewKeys, $allowedKeys));
			} else {
				$allowedKeys = $viewKeys;
			}
		}

		// If still empty, fallback to some sensible defaults
		if (empty($allowedKeys)) {
			$allowedKeys = ['lead_id', 'first_name', 'last_name', 'create_date'];
		}

		// Load metadata
		$metaRows = $this->db->table('lead_column_master')
			->whereIn('column_key', $allowedKeys)
			->where('is_active', 1)
			->get()
			->getResultArray();

		$metaIndex = [];
		foreach ($metaRows as $m) {
			$metaIndex[$m['column_key']] = $m;
		}

		$cols = [];
		foreach ($allowedKeys as $k) {
			if (!isset($metaIndex[$k])) {
				continue;
			}
			$m = $metaIndex[$k];
			$isVirtualSearchField = $k === 'department' || $k === 'dept_ind_status' || str_ends_with((string) $k, '_ind_status');

			$cols[] = [
				'data'       		=> $k,                     // JSON key (alias)
				'name'       		=> $isVirtualSearchField ? $k : $m['db_expression'],    // avoid leaking virtual subqueries into DT search
				'title'      		=> $m['label'],
				'sort_expression' 	=> $m['sort_expression'],
				'orderable'  		=> (bool) $m['sortable'],
				'searchable' 		=> $isVirtualSearchField ? false : (bool) $m['searchable'],
			];
		}

		return $this->response->setJSON([
			'status'      => true,
			'keys'        => $allowedKeys,
			'columns'     => $cols,
			'page_length' => (int) ($viewRow['page_length'] ?? 25),
		]);
	}

    /* ============================================================
       Saved View: save/update
    ============================================================ */
    public function save_view()
    {
        $ctx   = $this->ctx();
        $uid   = (int) $ctx['user_id'];
        $gname = (string) $ctx['group_name'];

        $viewId     = (int) $this->request->getPost('view_id');
        $viewName   = trim((string) $this->request->getPost('view_name'));
        $columnKeys = $this->request->getPost('column_keys'); // array
        $isDefault  = (int) $this->request->getPost('is_default');
        $showInMenu = (int) $this->request->getPost('show_in_menu');
        $menuLabel  = trim((string) $this->request->getPost('menu_label'));
        $menuIcon   = trim((string) $this->request->getPost('menu_icon'));

        $pageLength = (int) $this->request->getPost('page_length');
        if ($pageLength <= 0) $pageLength = 25;

        $filterRaw = trim((string) $this->request->getPost('filter_rules'));
        if ($filterRaw === '') $filterRaw = null;

        $arError = [];
        if ($viewName === '') {
            $arError['view_name'] = 'View name is required';
        }

        if (!is_array($columnKeys) || empty($columnKeys)) {
            $arError['column_keys'] = 'Select at least one column';
        }

        if (!empty($arError)) {
            return $this->response->setJSON(['error' => "Yes", 'errors' => $arError]);
        }

        // Role-based whitelist from DB
        $roleName = strtolower($gname);
        $roleId   = user_group_id($roleName);

        $listKey = (string) (
            $this->request->getPost('list_key')
            ?: $this->request->getGet('list_key')
            ?: 'all_leads'
        );

        $roleAllowed = [];
        if ($roleId > 0) {
            $dbCols = $this->db->table('role_lead_view_columns')
                ->select('column_key')
                ->where('role_id', $roleId)
                ->where('list_key', $listKey)
                ->orderBy('position', 'ASC')
                ->get()
                ->getResultArray();

            $roleAllowed = array_column($dbCols, 'column_key');
        }

        // If no role_lead_view_columns config exists, allow any active columns as fallback
        if (empty($roleAllowed)) {
            $rows = $this->db->table('lead_column_master')
                ->select('column_key')
                ->where('is_active', 1)
                ->get()
                ->getResultArray();
            $roleAllowed = array_column($rows, 'column_key');
        }

        // whitelist + preserve order
        $safeCols = [];
        foreach ((array) $columnKeys as $k) {
            $k = trim((string) $k);
            if ($k === '') continue;

            if (in_array($k, $roleAllowed, true)) {
                $safeCols[] = $k;
            }
        }

        // de-duplicate but keep order
        $safeCols = array_values(array_unique($safeCols));

        if (empty($safeCols)) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'  => "Yes",
                'errors' => ['column_keys' => 'No valid columns selected']
            ]);
        }

        // Permission checks (owner / shared-edit)
        if ($viewId > 0) {
            $view = $this->db->table('tbl_saved_views')
                ->where(['id' => $viewId, 'module' => 'leads'])
                ->get()->getRowArray();

            if (!$view) {
                return $this->response
                    ->setStatusCode(404)
                    ->setJSON(['status' => false, 'message' => 'Not found']);
            }

            $isOwner = ((int) $view['owner_user_id'] === $uid);

            if (!$isOwner) {
                if ((int) $view['is_locked'] === 1) {
                    return $this->response
                        ->setStatusCode(403)
                        ->setJSON(['status' => false, 'message' => 'This view is locked']);
                }

                $su = $this->db->table('saved_view_share_users')
                    ->select('can_edit')
                    ->where(['view_id' => $viewId, 'user_id' => $uid])
                    ->get()->getRowArray();

                $sg = $this->db->table('saved_view_share_groups')
                    ->select('can_edit')
                    ->where(['view_id' => $viewId, 'group_name' => $gname])
                    ->get()->getRowArray();

                $canEdit = ((int) ($su['can_edit'] ?? 0) === 1)
                    || ((int) ($sg['can_edit'] ?? 0) === 1);

                if (!$canEdit) {
                    return $this->response
                        ->setStatusCode(403)
                        ->setJSON(['status' => false, 'message' => 'No edit permission']);
                }
            }
        }

        if ($isDefault === 1) {
            $this->db->table('tbl_saved_views')
                ->where(['module' => 'leads', 'owner_user_id' => $uid])
                ->set(['is_default' => 0])
                ->update();
        }

        $data = [
            'view_name'    => $viewName,
            'column_keys'  => json_encode($safeCols),
            'page_length'  => $pageLength,
            'filter_rules' => $filterRaw,
            'is_default'   => ($isDefault ? 1 : 0),
        ];

        $data['show_in_menu'] = $showInMenu ? 1 : 0;
        $data['menu_label']   = ($showInMenu ? ($menuLabel !== '' ? $menuLabel : null) : null);
        $data['menu_icon']    = ($showInMenu ? ($menuIcon !== '' ? $menuIcon : null) : null);

        if ($viewId > 0) {
            $this->db->table('tbl_saved_views')->where('id', $viewId)->update($data);
        } else {
            $data['user_id']       = $uid;
            $data['owner_user_id'] = $uid;
            $data['module']        = 'leads';
            $this->db->table('tbl_saved_views')->insert($data);
        }

        return $this->response->setJSON(['status' => true, 'message' => 'View saved']);
    }

    /* ============================================================
       Saved View: delete (owner only)
    ============================================================ */
    public function delete_saved_view()
    {
        $uid = (int) session('user_id');
        $id  = (int) $this->request->getPost('id');

        $view = $this->db->table('tbl_saved_views')
            ->where([
                'id'     => $id,
                'module' => 'leads'
            ])
            ->get()->getRowArray();

        if (!$view) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => false,
                'message' => 'Not found'
            ]);
        }

        if ((int) $view['owner_user_id'] !== $uid) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => false,
                'message' => 'Only owner can delete'
            ]);
        }

        // cleanup share mappings
        $this->db->table('saved_view_share_users')->where('view_id', $id)->delete();
        $this->db->table('saved_view_share_groups')->where('view_id', $id)->delete();
        $this->db->table('tbl_saved_views')->where('id', $id)->delete();

        return $this->response->setJSON(['status' => true, 'message' => 'Deleted']);
    }

    /* ============================================================
       Saved View: reorder (owner only)
       payload: ids[] (ordered)
    ============================================================ */
    public function reorder_views()
    {
        $uid = (int) session('user_id');
        $ids = $this->request->getPost('ids');

        if (!is_array($ids) || empty($ids)) {
            return $this->response->setStatusCode(422)->setJSON(['status' => false, 'message' => 'No ids']);
        }

        $pos = 1;
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) continue;

            $this->db->table('tbl_saved_views')
                ->where([
                    'id'            => $id,
                    'owner_user_id' => $uid,
                    'module'        => 'leads'
                ])
                ->update(['sort_order' => $pos]);

            $pos++;
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Reordered']);
    }

    /* ============================================================
       Saved View: share (owner only)
    ============================================================ */
    public function share_view_post()
    {
        $uid        = (int) session('user_id');
        $actorGroup = strtolower(trim((string) session('group_name')));

        $viewId     = (int) $this->request->getPost('view_id');
        $visibility = strtolower(trim((string) $this->request->getPost('visibility'))); // private/shared/public
        $isLocked   = (int) $this->request->getPost('is_locked');

        // inputs
        $shareGroups   = $this->request->getPost('share_groups') ?? [];
        $shareUsers    = $this->request->getPost('share_users') ?? [];
        $canEditGroups = $this->request->getPost('can_edit_groups') ?? [];
        $canEditUsers  = $this->request->getPost('can_edit_users') ?? [];

        // sanitize
        $shareGroups   = array_values(array_filter(array_map('trim', (array) $shareGroups)));
        $shareUsers    = array_values(array_filter(array_map('intval', (array) $shareUsers)));
        $canEditGroups = array_values(array_filter(array_map('trim', (array) $canEditGroups)));
        $canEditUsers  = array_values(array_filter(array_map('intval', (array) $canEditUsers)));

        if ($viewId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'  => "Yes",
                'errors' => ['view_id' => 'Invalid view']
            ]);
        }

        // load view and owner check
        $view = $this->db->table('tbl_saved_views')
            ->where([
                'id'     => $viewId,
                'module' => 'leads'
            ])
            ->get()->getRowArray();

        if (!$view) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Not found']);
        }

        if ((int) $view['owner_user_id'] !== $uid) {
            return $this->response->setStatusCode(403)->setJSON(['status' => false, 'message' => 'Only owner can share']);
        }

        // normalize visibility
        if (!in_array($visibility, ['private', 'shared', 'public'], true)) {
            $visibility = 'private';
        }

        // policy
        $allowedGroups = $this->sharePolicyAllowedGroups($actorGroup); // ['*'] OR ['agent'] OR ['salesrep'] etc
        $isAdminLike   = in_array('*', $allowedGroups, true);

        // public allowed only for admin-like
        if (!$isAdminLike && $visibility === 'public') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => false,
                'message' => 'You cannot set Public visibility'
            ]);
        }

        // For non-admin-like: groups are not allowed
        if (!$isAdminLike) {
            $shareGroups   = [];
            $canEditGroups = [];
        }

        // validation for shared
        if ($visibility === 'shared') {
            if ($isAdminLike) {
                if (empty($shareUsers) && empty($shareGroups)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'error'  => "Yes",
                        'errors' => [
                            'share_users'  => 'Select at least one user or role',
                            'share_groups' => 'Select at least one role or user'
                        ]
                    ]);
                }
            } else {
                if (empty($shareUsers)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'error'  => "Yes",
                        'errors' => [
                            'share_users' => 'Select at least one user to share with'
                        ]
                    ]);
                }
            }
        }

        // Enforce user-level share policy for non-admin
        if (!$isAdminLike && !empty($shareUsers)) {
            $rows = $this->db->table('users_list')
                ->select('id, group_name')
                ->whereIn('id', $shareUsers)
                ->get()->getResultArray();

            $userGroupMap = [];
            foreach ($rows as $r) {
                $userGroupMap[(int) $r['id']] = strtolower(trim((string) $r['group_name']));
            }

            $allowedLower = array_map('strtolower', $allowedGroups);

            foreach ($shareUsers as $u) {
                $tg = $userGroupMap[$u] ?? '';
                if ($tg === '' || !in_array($tg, $allowedLower, true)) {
                    return $this->response->setStatusCode(403)->setJSON([
                        'status'  => false,
                        'message' => "Not allowed to share with selected user (id: {$u})"
                    ]);
                }
            }
        }

        // Update view flags
        $this->db->table('tbl_saved_views')
            ->where('id', $viewId)
            ->update([
                'visibility' => $visibility,
                'is_locked'  => ($isLocked ? 1 : 0),
            ]);

        // Replace mappings
        $this->db->table('saved_view_share_users')->where('view_id', $viewId)->delete();
        $this->db->table('saved_view_share_groups')->where('view_id', $viewId)->delete();

        // Insert user shares
        $canEditUsersStr = array_map('strval', $canEditUsers);

        foreach ($shareUsers as $u) {
            if ($u <= 0) continue;

            $this->db->table('saved_view_share_users')->insert([
                'view_id'  => $viewId,
                'user_id'  => $u,
                'can_edit' => in_array((string) $u, $canEditUsersStr, true) ? 1 : 0,
            ]);
        }

        // Insert group shares (admin-like only)
        if ($isAdminLike) {
            foreach ($shareGroups as $g) {
                $g = trim((string) $g);
                if ($g === '') continue;

                $this->db->table('saved_view_share_groups')->insert([
                    'view_id'    => $viewId,
                    'group_name' => $g,
                    'can_edit'   => in_array($g, $canEditGroups, true) ? 1 : 0,
                ]);
            }
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Sharing updated']);
    }

    /* ============================================================
       OPTIONS for Share UI
    ============================================================ */
    public function optionGroups()
    {
        $actorGroup = (string) session('group_name');
        $allowed    = $this->sharePolicyAllowedGroups($actorGroup);

        $rows = $this->db->table('users_list')
            ->select('`group`')
            ->where('`group` IS NOT NULL', null, false)
            ->groupBy('`group`')
            ->orderBy('`group`', 'asc')
            ->get()->getResultArray();

        $groups = array_values(array_filter(array_map(
            fn($r) => trim((string) $r['group']),
            $rows
        )));

        if (!in_array('*', $allowed, true)) {
            $allowedLower = array_map('strtolower', $allowed);
            $groups = array_values(array_filter($groups, function ($g) use ($allowedLower) {
                return in_array(strtolower($g), $allowedLower, true);
            }));
        }

        return $this->response->setJSON(['groups' => $groups]);
    }

    public function optionUsers()
    {
        $actorGroup = (string) session('group_name');
        $allowed    = $this->allowedShareGroups($actorGroup);

        $b = $this->db->table('users_list')
            ->select("id, CONCAT(first_name,' ',last_name) AS name, group_name", false);

        // superadmin/manager can optionally filter by groups from query param
        if (in_array('*', $allowed, true)) {
            $groups = (string) $this->request->getGet('groups'); // comma-separated (optional)
            $req    = array_values(array_filter(array_map('trim', explode(',', $groups))));
            if (!empty($req)) {
                $b->whereIn('group_name', $req);
            }
        } else {
            // agent/salesrep/vendor: enforce allowed groups automatically
            $b->whereIn('group_name', $allowed);
        }

        $users = $b->orderBy('first_name', 'asc')->get()->getResultArray();
        return $this->response->setJSON(['users' => $users]);
    }

    /* ============================================================
       DataTable: main leads list with DB-driven columns
    ============================================================ */
	public function datatable()
	{
		$ctx = $this->ctx();
		
		$viewId  = (int) ($this->request->getGet('view_id') ?: $this->request->getPost('view_id'));
		$listKey = (string) ($this->request->getPost('list_key') ?: $this->request->getGet('list_key') ?: 'all_leads');

		$viewRow          = null;
		$savedFilterRules = null;

		if ($viewId > 0) {
			$access = new SavedViewModel();
			$view   = $access->getAccessibleView($viewId, $ctx, 'leads');
			if ($view) {
				$viewRow          = is_array($view) ? $view : (array) $view;
				$savedFilterRules = $viewRow['filter_rules'] ?? null;
			}
		}

		$fallbackKeys = ['lead_id', 'first_name', 'last_name', 'create_date'];
		$allowedKeys  = $this->resolveAllowedKeys($ctx, $viewRow, $fallbackKeys);

		if (empty($allowedKeys)) {
			$builder = $this->db->table('leads')->where('1 = 0', null, false);
			return DataTable::of($builder)->toJson(true);
		}

		$advRulesJson = $this->request->getPost('adv_rules');
		$advRules     = [];

		if (!empty($savedFilterRules)) {
			$decodedSaved = is_array($savedFilterRules) ? $savedFilterRules : json_decode((string) $savedFilterRules, true);
			if (!empty($decodedSaved) && !empty($decodedSaved['rules']) && is_array($decodedSaved['rules'])) {
				$advRules = $decodedSaved;
			}
		}

		if (!empty($advRulesJson)) {
			$decodedRuntime = is_array($advRulesJson) ? $advRulesJson : json_decode((string) $advRulesJson, true);
			if (!empty($decodedRuntime) && !empty($decodedRuntime['rules']) && is_array($decodedRuntime['rules'])) {
				if (!empty($advRules) && !empty($advRules['rules'])) {
					$advRules = [
						'condition' => 'AND',
						'rules'     => [$advRules, $decodedRuntime],
					];
				} else {
					$advRules = $decodedRuntime;
				}
			}
		}

		$metaKeys = $this->collectRequestedMetaKeys($allowedKeys, $advRules);

		$metaRows = [];
		if (!empty($metaKeys)) {
			$metaRows = $this->db->table('lead_column_master')
				->where('is_active', 1)
				->whereIn('column_key', $metaKeys)
				->get()
				->getResultArray();
		}

		$meta = [];
		foreach ($metaRows as $m) {
			$meta[$m['column_key']] = $m;
		}
		$filterMeta = $meta;

		/** @var BaseBuilder $builder */
		$builder = $this->db->table('leads l');

		$addedJoins = [];
		$joinCandidateKeys = array_unique(array_merge($allowedKeys, array_keys($filterMeta)));

		if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'vendor v')) {
			$builder->join('vendor v', 'v.id = l.vendor_id', 'left');
			$addedJoins['vendor v'] = true;
		}

		if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'users_list ur')) {
			$builder->join('users ur', 'ur.id = l.rep_id', 'left');
			$addedJoins['users ur'] = true;
			$addedJoins['users_list ur'] = true;
		}

		if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'users_list sr')) {
			$builder->join('users sr', 'sr.id = l.sales_rep_id', 'left');
			$addedJoins['users sr'] = true;
			$addedJoins['users_list sr'] = true;
		}

		if ($this->needsSaleLeadJoin($joinCandidateKeys, $meta)) {
			$builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
			$addedJoins['tbl_sale_lead sl'] = true;
			$builder->join('tbl_case_status cs', 'cs.id = sl.status', 'left');
			$addedJoins['tbl_case_status cs'] = true;
		}

		if (!isset($addedJoins['tbl_sale_lead sl']) && $this->needsSaleLeadJoinFromRequest($listKey)) {
			$builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
			$addedJoins['tbl_sale_lead sl'] = true;
		}

		if ($this->needsFollowUpAggregate($allowedKeys, $advRules)) {
			$builder->join('(SELECT lead_id, COUNT(*) AS ttl_follow_up FROM tbl_follow_up GROUP BY lead_id) fu', 'fu.lead_id = l.id', 'left', false);
			$addedJoins['(SELECT lead_id, COUNT(*) AS ttl_follow_up FROM tbl_follow_up GROUP BY lead_id) fu'] = true;
		}

		if (in_array('feedback', $allowedKeys, true)) {
			$latestFollowUpJoin = $this->latestFollowUpJoinSql();
			$builder->join($latestFollowUpJoin, 'fu_latest.lead_id = l.id', 'left', false);
			$addedJoins[$latestFollowUpJoin] = true;
		}

		if ($this->needsProductAggregate($joinCandidateKeys)) {
			if (!isset($addedJoins['tbl_sale_lead sl'])) {
				$builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
				$addedJoins['tbl_sale_lead sl'] = true;
			}

			$builder->join(
				'(SELECT lead_id, sid,
					ROUND(SUM(CASE WHEN pid = 1 THEN IFNULL(system_size, 0) ELSE 0 END), 2) AS pv_size,
					ROUND(SUM(CASE WHEN pid = 3 THEN IFNULL(system_size, 0) ELSE 0 END), 2) AS bty_size
				FROM tbl_lead_product_detail
				WHERE pid IN (1, 3)
				GROUP BY lead_id, sid) prod',
				'prod.lead_id = l.id AND prod.sid = sl.selected_system',
				'left',
				false
			);
			$addedJoins['prod'] = true;
		}

		if ($this->needsProductPresenceJoin($allowedKeys)) {
			$builder->join(
				'(SELECT lead_id,
					MAX(CASE WHEN pid = 1 THEN 1 ELSE 0 END) AS has_panel,
					MAX(CASE WHEN pid = 2 THEN 1 ELSE 0 END) AS has_inverter,
					MAX(CASE WHEN pid = 3 THEN 1 ELSE 0 END) AS has_battery
				FROM tbl_lead_product_detail
				GROUP BY lead_id) prod_flags',
				'prod_flags.lead_id = l.id',
				'left',
				false
			);
			$addedJoins['prod_flags'] = true;
		}

		foreach ($joinCandidateKeys as $k) {
			$m = $filterMeta[$k] ?? $meta[$k] ?? null;
			if (!$m) continue;

			$joinTable = trim((string) ($m['join_table'] ?? ''));
			$joinCond  = trim((string) ($m['join_condition'] ?? ''));

			if ($joinTable === '' || $joinCond === '') continue;
			if (in_array($k, ['ttl_follow_up', 'pv_size', 'bty_size'], true)) continue;
			if (isset($addedJoins[$joinTable])) continue;

			$joinType = strtolower(trim((string) ($m['join_type'] ?? 'left'))) ?: 'left';
			$builder->join($joinTable, $joinCond, $joinType);
			$addedJoins[$joinTable] = true;
		}

		(new LeadVisibilityService())->apply($builder, $ctx);
		$this->applyListFilters($builder, $listKey);

		// Build SELECT: always alias by column_key so formatters can reference $row->column_key
		$select = ['l.id AS id'];

		foreach ($allowedKeys as $k) {
			if (!isset($meta[$k])) continue;

			$dbExpr = $this->resolveSelectExpression($k, $meta[$k]);
			if ($dbExpr === '') continue;

			$alias = '`' . str_replace('`', '', $k) . '`';
			$select[] = $dbExpr . ' AS ' . $alias;
		}

		// Always include phone_no and mobile_no (used by duplicate count in customer_name formatter)
		if (in_array('customer_name', $allowedKeys)) {
			if (!in_array('phone_no', $allowedKeys)) {
				$select[] = 'l.phone_no AS `phone_no`';
			}
			if (!in_array('mobile_no', $allowedKeys)) {
				$select[] = 'l.mobile_no AS `mobile_no`';
			}
		}

		// Include follow-up count when feedback is visible even if the column is hidden.
		if (in_array('feedback', $allowedKeys, true) && !in_array('ttl_follow_up', $allowedKeys, true) && $this->needsFollowUpAggregate($allowedKeys, $advRules)) {
			$select[] = 'COALESCE(fu.ttl_follow_up,0) AS `ttl_follow_up`';
		}
		if (in_array('feedback', $allowedKeys, true)) {
			$select[] = 'fu_latest.next_action_date AS `__next_action_date`';
			$select[] = 'fu_latest.next_action_time AS `__next_action_time`';
		}

		// Include pylon project link when lead_id column is visible and pylon is integrated
		$pylonEnabled = (($this->data['appConfig']->pylon_integrated ?? '') === 'Yes');
		if ($pylonEnabled && in_array('lead_id', $allowedKeys, true)) {
			$builder->join(
				'(SELECT lead_id, MIN(pylon_project_id) AS pylon_project_id, MAX(web_proposal_url) AS web_proposal_url FROM pylon_projects GROUP BY lead_id) pylonpp',
				'pylonpp.lead_id = l.id', 'left', false
			);
			$select[] = 'pylonpp.pylon_project_id AS `pylon_project_id`';
			$select[] = 'pylonpp.web_proposal_url AS `pylon_proposal_url`';
		}

		if (in_array('lead_id', $allowedKeys, true) && $this->needsProductPresenceJoin($allowedKeys)) {
			$builder->join(
				'(SELECT lead_id,
					MAX(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS has_active_attention
				FROM tbl_attention
				GROUP BY lead_id) attn_flags',
				'attn_flags.lead_id = l.id',
				'left',
				false
			);
			$builder->join(
				'(SELECT t.lead_id,
					MAX(CASE WHEN IFNULL(ts.is_closed, 0) = 0 THEN 1 ELSE 0 END) AS has_open_complaint,
					MIN(CASE WHEN IFNULL(ts.is_closed, 0) = 0 THEN t.id ELSE NULL END) AS open_ticket_id
				FROM tbl_tickets t
				LEFT JOIN tbl_ticket_statuses ts ON ts.id = t.status_id
				GROUP BY t.lead_id) complaint_flags',
				'complaint_flags.lead_id = l.id',
				'left',
				false
			);
			$select[] = 'COALESCE(prod_flags.has_panel, 0) AS `product_has_panel`';
			$select[] = 'COALESCE(prod_flags.has_inverter, 0) AS `product_has_inverter`';
			$select[] = 'COALESCE(prod_flags.has_battery, 0) AS `product_has_battery`';
			$select[] = 'COALESCE(attn_flags.has_active_attention, 0) AS `lead_has_active_attention`';
			$select[] = 'COALESCE(complaint_flags.has_open_complaint, 0) AS `lead_has_open_complaint`';
			$select[] = 'COALESCE(complaint_flags.open_ticket_id, 0) AS `lead_open_complaint_id`';
		}

		if ($listKey === 'sales_leads' && !isset($addedJoins['users_list post_pit_user'])) {
			$builder->join('users_list post_pit_user', 'post_pit_user.id = sl.post_installer_id', 'left');
			$addedJoins['users_list post_pit_user'] = true;
		}

		$builder->select(implode(', ', $select), false);

		if ($listKey === 'sales_leads') {
			$builder->select('COALESCE(sl.status, 0) AS `__sale_status_id`', false);
			$builder->select('COALESCE(cs.color_code, \'\') AS `__sale_status_color`', false);
			$builder->select('COALESCE(sl.installer_id, 0) AS `__installer_id`', false);
			$builder->select('COALESCE(sl.post_installer_id, 0) AS `__post_installer_id`', false);
			$builder->select('COALESCE(sl.post_installer_completed, 0) AS `__post_installer_completed`', false);
			$builder->select('COALESCE(post_pit_user.alias_name, \'\') AS `__post_installer_name`', false);
		}

		if (!empty($advRules) && !empty($advRules['rules'])) {
			$this->applyAdvancedFilters($builder, $advRules, $filterMeta);
		}
		
		/*
		|--------------------------------------------------------------------------
		| APPLY COMMON EXTRA FILTERS (from window.EXTRA_DT_FILTERS)
		|--------------------------------------------------------------------------
		*/
		$this->applyExtraTableFilters($builder);

		/*
		|--------------------------------------------------------------------------
		| ORDERING
		|--------------------------------------------------------------------------
		*/
		$order = $this->request->getPost('order')[0] ?? null;

		if ($order) {
			$colIdx = (int) ($order['column'] ?? 0);
			$dir    = strtolower((string) ($order['dir'] ?? 'asc')) === 'asc' ? 'ASC' : 'DESC';

			// Resolve column key from DataTable's columns[colIdx].name
			$dtColumns = $this->request->getPost('columns') ?? [];
			$colName   = trim((string) ($dtColumns[$colIdx]['name'] ?? ''));
			$colKey    = null;

			// Try to match the column name to an allowed key
			if ($colName !== '') {
				// name could be sort_expression (e.g. "l.first_name") or column_key (e.g. "customer_name")
				foreach ($allowedKeys as $k) {
					if ($k === $colName) {
						$colKey = $k;
						break;
					}
					if (isset($meta[$k])) {
						$se = trim((string) ($meta[$k]['sort_expression'] ?? ''));
						$de = trim((string) ($meta[$k]['db_expression'] ?? ''));
						if (($se !== '' && $se === $colName) || ($de !== '' && $de === $colName)) {
							$colKey = $k;
							break;
						}
					}
				}
			}

			// Fallback: index-based (skip non-data columns)
			if (!$colKey && $colIdx >= 2) {
				// Count non-data columns at the start (checkbox, S.No, Action — all have orderable=false)
				$nonDataCols = 0;
				foreach ($dtColumns as $dc) {
					if (isset($dc['orderable']) && $dc['orderable'] === 'false') {
						$nonDataCols++;
					} else {
						break;
					}
				}
				$dataIdx = $colIdx - $nonDataCols;
				if ($dataIdx >= 0) {
					$colKey = $allowedKeys[$dataIdx] ?? null;
				}
			}

			if ($colKey && isset($meta[$colKey])) {
				$m = $meta[$colKey];

				if ((int) ($m['sortable'] ?? 0) === 1) {
					$dbExpr   = $this->resolveSelectExpression($colKey, $m);
					$sortExpr = trim((string) ($m['sort_expression'] ?? ''));
					$rawExpr  = trim((string) ($m['db_expression'] ?? ''));

					if ($sortExpr !== '') {
						$builder->orderBy($sortExpr, $dir, false);
					} elseif ($dbExpr !== '' && preg_match('/\w+\s*\(/', $dbExpr)) {
						$builder->orderBy($colKey, $dir);
					} elseif ($dbExpr !== '') {
						$builder->orderBy($dbExpr, $dir);
					} elseif ($rawExpr !== '' && stripos($rawExpr, 'SELECT ') !== false) {
						$builder->orderBy($rawExpr, $dir, false);
					}
				}
			}
		} else {
			$builder->orderBy('l.id', 'DESC');
		}

		$searchableDbCols = [];
		foreach ($allowedKeys as $k) {
			if (!isset($meta[$k])) {
				continue;
			}
			if ((int) ($meta[$k]['searchable'] ?? 0) !== 1) {
				continue;
			}

			// These fields are rendered from batched lookups / virtual helpers and
			// must never be pushed into SQL LIKE search generation.
			if ($k === 'department' || $k === 'dept_ind_status' || str_ends_with((string) $k, '_ind_status')) {
				continue;
			}

			$expr = $this->resolveSearchExpression($k, $meta[$k]);
			if ($expr === '') {
				continue;
			}

			$searchableDbCols[] = $expr;
		}
		$searchableDbCols = array_values(array_unique($searchableDbCols));

		// Pre-compute row actions once (same for every row — avoids N+1 DB query)
		$svc            = new LeadActionService();
		$actionsCfg     = $svc->getAllowedActions($ctx, $listKey);
		$cachedRowActions = [];
		foreach (($actionsCfg['row'] ?? []) as $a) {
			$cachedRowActions[] = [
				'key'   => $a['key'],
				'label' => $a['label'],
				'icon'  => 'icon-base ' . ($a['icon'] ?: 'ri-more-line'),
			];
		}
		$vendorOnlyAccess = auth()->user()->can('leads.vendor_only_access');
		$canInlineManageSales = $listKey === 'sales_leads'
			&& in_array(strtolower((string) ($ctx['group_name'] ?? '')), ['superadmin', 'manager'], true);

		// Pre-compute simple recordsTotal (avoids COUNT with all JOINs)
		// Skip the shortcut when extra filters are active so the library
		// counts from the real (filtered) builder instead.
		$hasExtraFilters = $this->hasActiveExtraFilters();
		$totalCount = null;
		if (!$hasExtraFilters) {
			$countBuilder = $this->db->table('leads l');
			(new LeadVisibilityService())->apply($countBuilder, $ctx);
			$this->applyListFilters($countBuilder, $listKey);
			$totalCount = (int) $countBuilder->countAllResults();
		}

		// Pre-fetch page lead IDs to scope formatter batch queries
		$dtLength = max(1, (int) ($this->request->getPost('length') ?: 25));
		$dtStart  = max(0, (int) ($this->request->getPost('start') ?: 0));
		$idBuilder = clone $builder;
		$searchVal = trim((string) ($this->request->getPost('search')['value'] ?? ''));
		if ($searchVal !== '' && !empty($searchableDbCols)) {
			$idBuilder->groupStart();
			foreach ($searchableDbCols as $expr) {
				if (!is_string($expr) || $expr === '') continue;
				$idBuilder->orLike($expr, $searchVal);
			}
			$idBuilder->groupEnd();
		}
		$idBuilder->limit($dtLength, $dtStart);
		$_pageLeadIds = array_map('intval', array_column($idBuilder->get()->getResultArray(), 'id'));

		$hasPreAppliedFilters = (!empty($advRules) && !empty($advRules['rules'])) || $this->hasActiveExtraFilters();

		$dt = DataTable::of($builder);
		if ($totalCount !== null) {
			$dt->setTotalCount($totalCount);
		}
		return $dt
			->edit('lead_id', function ($row) use ($pylonEnabled, $canInlineManageSales, $vendorOnlyAccess) {
				$value = $row->lead_id;
				$html = '';
				if (auth()->user()->can('leads.salesform')) {
					$html .= "<a href='" . base_url('salesform/' . $value) . "' target='_blank'>" . esc($value) . "</a>";
				} else {
					$html .= esc($value);
				}
				if ($vendorOnlyAccess) {
					return $html;
				}
				$productBadges = [];
				if ((int) ($row->product_has_panel ?? 0) === 1) {
					$productBadges[] = '<span title="Panel" style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:999px;background:#eff6ff;color:#2563eb;"><i class="fas fa-solar-panel" style="font-size:.62rem;"></i></span>';
				}
				if ((int) ($row->product_has_inverter ?? 0) === 1) {
					$productBadges[] = '<span title="Inverter" style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:999px;background:#eef2ff;color:#4f46e5;"><i class="fas fa-sliders-h" style="font-size:.6rem;"></i></span>';
				}
				if ((int) ($row->product_has_battery ?? 0) === 1) {
					$productBadges[] = '<span title="Battery" style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:999px;background:#ecfdf5;color:#059669;"><i class="fas fa-car-battery" style="font-size:.62rem;"></i></span>';
				}
				if (!empty($productBadges)) {
					$html .= '<div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:6px;">' . implode('', $productBadges) . '</div>';
				}
				$leadAlerts = [];
				if ((int) ($row->lead_has_active_attention ?? 0) === 1) {
					$leadAlerts[] = '<a href="' . site_url('attention/' . $value) . '" target="_blank" title="Open Attention" class="lead-alert-icon lead-alert-attention is-blink">'
						. '<i class="fas fa-bell"></i></a>';
				}
				if ((int) ($row->lead_has_open_complaint ?? 0) === 1 && (int) ($row->lead_open_complaint_id ?? 0) > 0) {
					$leadAlerts[] = '<a href="' . site_url('complaint/detail/' . (int) $row->lead_open_complaint_id) . '" target="_blank" title="Open Complaint" class="lead-alert-icon lead-alert-complaint is-blink">'
						. '<i class="fas fa-headset"></i></a>';
				}
				$leadAlerts[] = '<button type="button" title="View Remarks" class="lead-alert-icon lead-alert-remarks js-lead-remarks-toggle"'
					. ' data-lead_id="' . (int) ($row->id ?? 0) . '"'
					. ' style="border:none;">'
					. '<i class="fas fa-comments"></i></button>';
				if (!empty($leadAlerts)) {
					$html .= '<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;">' . implode('', $leadAlerts) . '</div>';
				}
				if ($canInlineManageSales) {
					$postInstallerId = (int) ($row->__post_installer_id ?? 0);
					$postInstallerName = trim((string) ($row->__post_installer_name ?? ''));
					$postInstallerCompleted = (int) ($row->__post_installer_completed ?? 0);
					$pitTools = [];
					$pitTools[] = '<button type="button" class="btn btn-sm btn-outline-primary js-inline-post-installer-action"'
						. ' data-lead_id="' . (int) ($row->id ?? 0) . '"'
						. ' title="' . esc($postInstallerId > 0 ? 'Change Post Installer' : 'Assign Post Installer') . '"'
						. ' style="padding:4px 8px;font-size:.72rem;display:inline-flex;align-items:center;justify-content:center;">'
						. '<i class="' . ($postInstallerId > 0 ? 'ri ri-user-settings-line' : 'ri ri-user-add-line') . '"></i></button>';
					if ($postInstallerId > 0) {
						$pitTools[] = '<button type="button" class="btn btn-sm btn-outline-danger js-inline-post-installer-unassign"'
							. ' data-lead_id="' . (int) ($row->id ?? 0) . '"'
							. ' title="Unassign Post Installer"'
							. ' style="padding:4px 8px;font-size:.72rem;display:inline-flex;align-items:center;justify-content:center;">'
							. '<i class="ri ri-user-unfollow-line"></i></button>';
					}
					$html .= '<div style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">';
					if ($postInstallerId > 0 && $postInstallerName !== '') {
						$pitBadgeBg = $postInstallerCompleted === 1 ? '#dcfce7' : '#ede9fe';
						$pitBadgeColor = $postInstallerCompleted === 1 ? '#166534' : '#5b21b6';
						$pitBadgeText = 'PIT: ' . $postInstallerName . ($postInstallerCompleted === 1 ? ' (Done)' : '');
						$html .= '<span class="badge" style="width:max-content;padding:4px 8px;border:1px solid rgba(99,102,241,.18);background:' . esc($pitBadgeBg) . ';color:' . esc($pitBadgeColor) . ';font-weight:700;">' . esc($pitBadgeText) . '</span>';
					}
					$html .= '<div style="display:flex;flex-wrap:wrap;gap:6px;">' . implode('', $pitTools) . '</div></div>';
				}
				if ($pylonEnabled && !empty($row->pylon_project_id)) {
					$pylonUrl = !empty($row->pylon_proposal_url) ? $row->pylon_proposal_url : base_url('pylon/view/' . $row->pylon_project_id);
					$html .= ' <br> <a href="' . esc($pylonUrl) . '" target="_blank" title="View Pylon Proposal">'
						. '<img src="' . base_url('public/assets/images/pylon-logo.png') . '" alt="Pylon" style="height:16px; vertical-align:middle; margin-left:4px;">'
						. '</a>';
				}
				return $html;
			})
			->edit('case_status', function ($row) use ($canInlineManageSales) {
				$statusName = trim((string) ($row->case_status ?? ''));
				$statusName = $statusName !== '' ? $statusName : 'Not set';
				$statusColor = trim((string) ($row->__sale_status_color ?? ''));
				$badgeBg = '#f1f5f9';
				$badgeText = '#111827';
				$badgeBorder = '#cbd5e1';
				if (preg_match('/^#([A-Fa-f0-9]{6})$/', $statusColor, $m)) {
					$hex = $m[1];
					$r = hexdec(substr($hex, 0, 2));
					$g = hexdec(substr($hex, 2, 2));
					$b = hexdec(substr($hex, 4, 2));
					$badgeBg = "rgba({$r}, {$g}, {$b}, 0.22)";
					$badgeBorder = $statusColor;
				}
				$badgeStyle = 'background:' . esc($badgeBg) . ';color:' . esc($badgeText) . ';border-color:' . esc($badgeBorder) . ';';
				$html = '<div style="display:flex;flex-direction:column;gap:6px;">'
					. '<span class="badge" style="width:max-content;padding:6px 10px;border:1px solid transparent;font-weight:700;' . $badgeStyle . '">' . esc($statusName) . '</span>';
				if ($canInlineManageSales) {
					$html .= '<button type="button" class="btn btn-sm btn-outline-primary js-inline-status-action"'
						. ' data-lead_id="' . (int) ($row->id ?? 0) . '"'
						. ' title="Change Overall Status"'
						. ' style="width:30px;height:30px;padding:0;font-size:.82rem;display:inline-flex;align-items:center;justify-content:center;border-radius:999px;">'
						. '<i class="ri ri-refresh-line"></i></button>';
				}
				$html .= '</div>';
				return $html;
			})
			->edit('installer', function ($row) use ($canInlineManageSales) {
				$installerName = trim((string) ($row->installer ?? ''));
				$installerId = (int) ($row->__installer_id ?? 0);
				$html = '<div style="display:flex;flex-direction:column;gap:6px;">';
				if ($installerName !== '') {
					$html .= '<span style="font-weight:600;color:#1f2937;">' . esc($installerName) . '</span>';
				}
				if ($canInlineManageSales) {
					$html .= '<div style="display:flex;flex-wrap:wrap;gap:6px;">'
						. '<button type="button" class="btn btn-sm btn-outline-primary js-inline-installer-action"'
						. ' data-lead_id="' . (int) ($row->id ?? 0) . '"'
						. ' title="' . ($installerId > 0 ? 'Change Installer' : 'Assign Installer') . '"'
						. ' style="padding:4px 8px;font-size:.72rem;display:inline-flex;align-items:center;justify-content:center;">'
						. '<i class="' . ($installerId > 0 ? 'ri ri-user-settings-line' : 'ri ri-user-add-line') . '"></i></button>';
					if ($installerId > 0) {
						$html .= '<button type="button" class="btn btn-sm btn-outline-danger js-inline-installer-action"'
							. ' data-lead_id="' . (int) ($row->id ?? 0) . '"'
							. ' data-force_unassign="1"'
							. ' title="Unassign Installer"'
							. ' style="padding:4px 8px;font-size:.72rem;display:inline-flex;align-items:center;justify-content:center;">'
							. '<i class="ri ri-user-unfollow-line"></i></button>';
					}
					$html .= '</div>';
				}
				$html .= '</div>';
				return $html;
			})
			->format('phone_no', function ($value) {
                return '<a href="tel:' . $value . '">' . $value . '</a>';
            })
            ->format('mobile_no', function ($value) {
                return ($value !== '' ? '<a href="tel:' . $value . '">' . $value . '</a>' : '');
            })
			->edit('complete_address', function ($row) {
				$addr = esc($row->complete_address ?? '');
				if (!$addr) return '<span class="text-muted">—</span>';
				return '<span class="ld-addr">' . $addr . '</span>'
					. ' ' . anchor('leads/map/' . $row->lead_id, '<i class="fas fa-map-marker-alt"></i>', 'class="ld-map-link" target="_blank" title="View on map"');
			})
			->edit('customer_name', function ($row) {
				$name = esc($row->customer_name ?? '');
				$leadId = (int) ($row->id ?? 0);
				$phone  = trim((string) ($row->phone_no ?? ''));
				$mobile = trim((string) ($row->mobile_no ?? ''));

				static $dupCache = null;
				if ($dupCache === null) {
					$dupCache = [];
					$db = db_connect();
					$allPhones = $db->query(
						"SELECT id, phone_no, mobile_no FROM leads WHERE (phone_no IS NOT NULL AND phone_no != '') OR (mobile_no IS NOT NULL AND mobile_no != '')"
					)->getResultArray();
					$phoneIndex = [];
					foreach ($allPhones as $r) {
						$rid = (int) $r['id'];
						if (!empty($r['phone_no'])) $phoneIndex[$r['phone_no']][] = $rid;
						if (!empty($r['mobile_no'])) $phoneIndex[$r['mobile_no']][] = $rid;
					}
					foreach ($allPhones as $r) {
						$rid = (int) $r['id'];
						$matches = [];
						if (!empty($r['phone_no']) && isset($phoneIndex[$r['phone_no']])) {
							$matches = array_merge($matches, $phoneIndex[$r['phone_no']]);
						}
						if (!empty($r['mobile_no']) && isset($phoneIndex[$r['mobile_no']])) {
							$matches = array_merge($matches, $phoneIndex[$r['mobile_no']]);
						}
						$cnt = count(array_unique(array_diff($matches, [$rid])));
						if ($cnt > 0) $dupCache[$rid] = $cnt;
					}
					unset($allPhones, $phoneIndex);
				}

				$dupCount = $dupCache[$leadId] ?? 0;

				$dup = '';
				if ($dupCount > 0) {
					$dup = ' <span class="ld-dup-badge duplicate_leads_detail" data-lead_id="' . $leadId . '" title="' . $dupCount . ' duplicates found"><i class="fa-solid fa-clone"></i> ' . $dupCount . '</span>';
				}
				return '<span class="ld-cust-name">' . $name . '</span>' . $dup;
			})
			->format('create_date', function ($value) {
				return $value ? date_display($value) : '';
			})
			->edit('interaction_date', function ($row) use ($vendorOnlyAccess) {
				$value = trim((string) ($row->interaction_date ?? ''));
				$fallback = trim((string) ($row->create_date ?? ''));
				$baseDate = ($value !== '' && $value !== '0000-00-00') ? $value : $fallback;
				if ($baseDate === '' || $baseDate === '0000-00-00') {
					return '<span class="text-muted">â€”</span>';
				}
				if ($vendorOnlyAccess) {
					return esc(date_display($baseDate));
				}
				$daysIdle = (int) floor((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', strtotime($baseDate)))) / 86400);
				$badgeBg = '#dcfce7';
				$badgeColor = '#166534';
				if ($daysIdle >= 7) {
					$badgeBg = '#fee2e2';
					$badgeColor = '#b91c1c';
				} elseif ($daysIdle >= 3) {
					$badgeBg = '#fef3c7';
					$badgeColor = '#b45309';
				}
				return '<div style="display:flex;flex-direction:column;gap:5px;">'
					. '<span>' . esc(date_display($baseDate)) . '</span>'
					. '<span class="badge" style="width:max-content;padding:4px 8px;background:' . $badgeBg . ';color:' . $badgeColor . ';font-weight:700;">' . esc($daysIdle . 'd idle') . '</span>'
					. '</div>';
			})
			->format('interaction_time', function ($value) {
				return $value ? time_display($value) : '';
			})
			->edit('interaction_date_time', function ($row) use ($vendorOnlyAccess) {
				$value = trim((string) ($row->interaction_date_time ?? ''));
				$fallback = trim((string) ($row->interaction_date ?? $row->create_date ?? ''));
				$display = $value !== '' ? datetime_display($value) : ($fallback !== '' && $fallback !== '0000-00-00' ? date_display($fallback) : '');
				if ($display === '') {
					return '<span class="text-muted">â€”</span>';
				}
				if ($vendorOnlyAccess) {
					return esc($display);
				}
				$baseDate = trim((string) ($row->interaction_date ?? $row->create_date ?? ''));
				$daysIdle = $baseDate !== '' && $baseDate !== '0000-00-00'
					? (int) floor((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', strtotime($baseDate)))) / 86400)
					: 0;
				$badgeBg = '#dcfce7';
				$badgeColor = '#166534';
				if ($daysIdle >= 7) {
					$badgeBg = '#fee2e2';
					$badgeColor = '#b91c1c';
				} elseif ($daysIdle >= 3) {
					$badgeBg = '#fef3c7';
					$badgeColor = '#b45309';
				}
				return '<div style="display:flex;flex-direction:column;gap:5px;">'
					. '<span>' . esc($display) . '</span>'
					. '<span class="badge" style="width:max-content;padding:4px 8px;background:' . $badgeBg . ';color:' . $badgeColor . ';font-weight:700;">' . esc($daysIdle . 'd idle') . '</span>'
					. '</div>';
			})
			->format('updated_at', function ($value) {
				return $value ? datetime_display($value) : '';
			})
			->format('sale_date', function ($value) {
				return $value ? date_display($value) : '';
			})
			->format('output', function ($value) {
				$v = (int) $value;
				if ($v === 1) return '<span style="color:#10b981;font-weight:600">Qualified</span>';
				if ($v === 2) return '<span style="color:#ef4444;font-weight:600">Not Qualified</span>';
				return '';
			})
			->edit('feedback', function ($row) {
				$status = trim((string) ($row->feedback ?? ''));

				if (!auth()->user()->can('leads.feedback')) {
					if ($status === '') return '<span class="text-muted">—</span>';
					return '<span class="ld-status-text">' . esc($status) . '</span>';
				}

				$output = (int) ($row->output ?? 0);
				$count  = (int) ($row->ttl_follow_up ?? 0);
				$nextActionDate = trim((string) ($row->__next_action_date ?? ''));
				$nextActionTime = trim((string) ($row->__next_action_time ?? ''));

				if ($status === '') $status = 'N/A';
				$sl = strtolower($status);

				$cls = 'ld-fb-default';
				if ($sl === 'open')                    $cls = 'ld-fb-open';
				if ($sl === 'follow up')               $cls = 'ld-fb-open';
				if ($sl === 'close' && $output !== 1)  $cls = 'ld-fb-closed';
				if ($sl === 'close' && $output === 1)  $cls = 'ld-fb-won';
				$buttonHtml = sprintf(
					'<button type="button" class="ld-fb-btn %s js-followups" data-lead-id="%d" data-status="%s">'
					. '<span class="ld-fb-label">%s</span>'
					. ($count > 0 ? '<span class="ld-fb-count">%d</span>' : '')
					. '</button>',
					$cls,
					(int) $row->id,
					esc($status),
					esc($status),
					$count
				);
				$nextActionHtml = '';
				if ($nextActionDate !== '' && $nextActionDate !== '0000-00-00') {
					$isDueToday = date('Y-m-d', strtotime($nextActionDate)) === date('Y-m-d');
					$isOverdue = strtotime($nextActionDate) < strtotime(date('Y-m-d'));
					if (!$isOverdue && $isDueToday && $nextActionTime !== '') {
						$nextTs = strtotime(trim($nextActionDate . ' ' . $nextActionTime));
						$isOverdue = $nextTs !== false && $nextTs < time();
					}
					$nextActionColor = $isOverdue ? '#dc2626' : ($isDueToday ? '#d97706' : '#475569');
					$nextActionLabel = $isOverdue ? 'Overdue' : ($isDueToday ? 'Due Today' : 'Next');
					$nextActionHtml = '<div style="margin-top:6px;font-size:.72rem;font-weight:700;color:' . $nextActionColor . ';">'
						. $nextActionLabel . ': ' . esc(date_display($nextActionDate))
						. ($nextActionTime !== '' ? ' ' . esc(time_display($nextActionTime)) : '')
						. '</div>';
				}
				return '<div style="display:flex;flex-direction:column;align-items:flex-start;">' . $buttonHtml . $nextActionHtml . '</div>';
			})
			->filter(function ($builder, $request) use ($searchableDbCols, $hasPreAppliedFilters) {
				// The datatable package reuses recordsTotal as recordsFiltered unless its
				// filter callback mutates the builder. Saved-view and extra filters are
				// already applied before DataTable::of(), so mark the builder as filtered.
				if ($hasPreAppliedFilters) {
					$builder->where('1 = 1', null, false);
				}

				$search = '';

				if (is_array($request) && isset($request['search']['value'])) {
					$search = (string) $request['search']['value'];
				} elseif (is_object($request) && isset($request->search->value)) {
					$search = (string) $request->search->value;
				}

				$search = trim($search);

				if ($search === '' || empty($searchableDbCols)) {
					return;
				}

				$builder->groupStart();
				foreach ($searchableDbCols as $expr) {
					if (!is_string($expr) || $expr === '') {
						continue;
					}
					$builder->orLike($expr, $search);
				}
				$builder->groupEnd();
			})
			->add('department', function ($row) use (&$_deptCache, $_pageLeadIds) {
				$leadId = (int)($row->id ?? 0);
				if (!$leadId) return '';
				if (!isset($_deptCache)) {
					$_deptCache = [];
					if (!empty($_pageLeadIds)) {
						$idList = implode(',', $_pageLeadIds);
						$rows = db_connect()->query("SELECT sl.lead_id, g.display_name as dept_name, s.status_name as dept_status_name FROM tbl_sale_lead sl LEFT JOIN groups g ON g.id = sl.dept_role_id LEFT JOIN individual_status s ON s.id = sl.dept_status_id WHERE sl.dept_role_id IS NOT NULL AND sl.lead_id IN ({$idList})")->getResultArray();
						foreach ($rows as $r) $_deptCache[(int)$r['lead_id']] = $r;
					}
				}
				return $_deptCache[$leadId]['dept_name'] ?? '';
			})
			->add('dept_ind_status', function ($row) use (&$_deptCache) {
				$leadId = (int)($row->id ?? 0);
				return $_deptCache[$leadId]['dept_status_name'] ?? '';
			})
			->add('admin_ind_status', function ($row) use (&$_indCache, $_pageLeadIds) {
				$leadId = (int)($row->id ?? 0);
				if (!$leadId) return '';
				if (!isset($_indCache)) {
					$_indCache = [];
					if (!empty($_pageLeadIds)) {
						$idList = implode(',', $_pageLeadIds);
						$rows = db_connect()->query("SELECT lis.lead_id, lis.role_id, s.status_name FROM tbl_lead_individual_status lis JOIN individual_status s ON s.id = lis.status_id WHERE lis.lead_id IN ({$idList})")->getResultArray();
						foreach ($rows as $r) $_indCache[(int)$r['lead_id']][(int)$r['role_id']] = $r['status_name'];
					}
				}
				return $_indCache[$leadId][11] ?? '';
			})
			->add('installer_ind_status', function ($row) use (&$_indCache) {
				return $_indCache[(int)($row->id ?? 0)][12] ?? '';
			})
			->add('account_ind_status', function ($row) use (&$_indCache) {
				return $_indCache[(int)($row->id ?? 0)][13] ?? '';
			})
			->add('actions', function ($row) use ($cachedRowActions) {
				$feedback = strtolower(trim((string) ($row->feedback ?? '')));
				if ($feedback === 'close') {
					return array_values(array_filter($cachedRowActions, function ($a) {
						return $a['key'] !== 'edit_lead';
					}));
				}
				return $cachedRowActions;
			})
			->add('_id', function ($row) {
				return (int) ($row->id ?? 0);
			})
			->edit('tags', function ($row) use (&$_tagsCache, $_pageLeadIds) {
				$leadId = (int) ($row->id ?? 0);
				if (!$leadId) return '';

				if (!isset($_tagsCache)) {
					$_tagsCache = [];
					if (!empty($_pageLeadIds)) {
						$rows = db_connect()->table('tbl_lead_tags lt')
							->select('lt.lead_id, t.name, t.color, t.icon')
							->join('tbl_tags t', 't.id = lt.tag_id AND t.is_active = 1')
							->whereIn('lt.lead_id', $_pageLeadIds)
							->orderBy('t.sort_order', 'ASC')
							->get()->getResultArray();
						foreach ($rows as $r) {
							$_tagsCache[(int) $r['lead_id']][] = $r;
						}
					}
				}

				$tags = $_tagsCache[$leadId] ?? [];
				if (empty($tags)) return '';
				$html = '';
				foreach ($tags as $t) {
					$icon = !empty($t['icon']) ? '<i class="fas '.esc($t['icon']).'" style="font-size:.55rem"></i> ' : '';
					$html .= '<span style="display:inline-block;padding:1px 8px;border-radius:50px;font-size:.64rem;font-weight:600;color:#fff;background:'.esc($t['color'] ?? '#6366f1').';margin:1px 2px;white-space:nowrap">'.$icon.esc($t['name']).'</span>';
				}
				return $html;
			})
			->toJson(true);
	}


    /**
     * Apply list-key filters: all_leads / sales_leads / followup_leads etc.
     */
	protected function collectRequestedMetaKeys(array $allowedKeys, array $advRules): array
	{
		$keys = $allowedKeys;
		$keys = array_merge($keys, $this->extractRuleFieldKeys($advRules));

		if (!empty($this->getArrayFilterInput('case_status_ids'))) {
			$keys[] = 'case_status';
		}

		$proposalMetric = trim((string) ($this->request->getPost('proposal_metric') ?? ''));
		if ($proposalMetric !== '') {
			$keys = array_merge($keys, ['quotation_status', 'sale_date', 'install_date']);
		}

		$pipelineType = trim((string) ($this->request->getPost('pipeline_type') ?? ''));
		if ($pipelineType !== '') {
			$keys = array_merge($keys, ['pv_size', 'bty_size']);
		}

		$dateType = trim((string) ($this->request->getPost('date_type') ?? 'create_date'));
		if ($dateType === 'install_date') {
			$keys[] = 'install_date';
		} elseif ($dateType === 'sale_date') {
			$keys[] = 'sale_date';
		}

		return array_values(array_unique(array_filter($keys)));
	}

	protected function extractRuleFieldKeys(array $rules): array
	{
		$out = [];

		foreach (($rules['rules'] ?? []) as $rule) {
			if (!is_array($rule)) {
				continue;
			}

			if (!empty($rule['rules']) && is_array($rule['rules'])) {
				$out = array_merge($out, $this->extractRuleFieldKeys($rule));
				continue;
			}

			$fieldKey = (string) ($rule['field'] ?? $rule['id'] ?? '');
			if ($fieldKey !== '') {
				$out[] = $fieldKey;
			}
		}

		return array_values(array_unique($out));
	}

	protected function needsAliasJoin(array $keys, array $meta, string $joinAlias): bool
	{
		foreach ($keys as $key) {
			$joinTable = trim((string) ($meta[$key]['join_table'] ?? ''));
			if ($joinTable === $joinAlias) {
				return true;
			}
		}

		return false;
	}

	protected function needsSaleLeadJoin(array $keys, array $meta): bool
	{
		foreach ($keys as $key) {
			$joinTable = trim((string) ($meta[$key]['join_table'] ?? ''));
			$dbExpr    = trim((string) ($meta[$key]['db_expression'] ?? ''));
			$sortExpr  = trim((string) ($meta[$key]['sort_expression'] ?? ''));

			if ($joinTable === 'tbl_sale_lead sl') {
				return true;
			}

			if ($dbExpr !== '' && str_contains($dbExpr, 'sl.')) {
				return true;
			}

			if ($sortExpr !== '' && str_contains($sortExpr, 'sl.')) {
				return true;
			}
		}

		$caseStatusIds = $this->getArrayFilterInput('case_status_ids');
		if (!empty($caseStatusIds)) {
			return true;
		}

		$pitStatus = trim((string) ($this->request->getPost('pit_status') ?? ''));
		if ($pitStatus !== '') {
			return true;
		}

		$proposalMetric = trim((string) ($this->request->getPost('proposal_metric') ?? ''));
		$dateType       = trim((string) ($this->request->getPost('date_type') ?? 'create_date'));

		return $proposalMetric !== '' || in_array($dateType, ['install_date', 'sale_date'], true);
	}

	protected function needsFollowUpAggregate(array $allowedKeys, array $advRules): bool
	{
		if (in_array('feedback', $allowedKeys, true) || in_array('ttl_follow_up', $allowedKeys, true)) {
			return true;
		}

		return in_array('ttl_follow_up', $this->extractRuleFieldKeys($advRules), true);
	}

	protected function latestFollowUpJoinSql(): string
	{
		return "(SELECT fu1.lead_id, fu1.next_action_date, fu1.next_action_time
			FROM tbl_follow_up fu1
			INNER JOIN (
				SELECT lead_id, MAX(id) AS max_id
				FROM tbl_follow_up
				GROUP BY lead_id
			) ful ON ful.max_id = fu1.id) fu_latest";
	}

	protected function getQuoteValidDays(): int
	{
		$appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
		return max(1, (int) ($appConfig->quote_valid_days ?? 14));
	}

	protected function needsSaleLeadJoinFromRequest(string $listKey): bool
	{
		$dateType = trim((string) ($this->request->getPost('date_type') ?? ''));
		if ($listKey === 'sales_leads') {
			return true;
		}

		if (in_array($dateType, ['install_date'], true)) {
			return true;
		}

		$keys = ['proposal_metric', 'pit_status', 'rebate_expiring', 'pre_approval_expiring', 'quote_pending_upload', 'quotation_expiring', 'quotation_lifecycle'];
		foreach ($keys as $key) {
			$value = $this->request->getPost($key);
			if ($value !== null && $value !== '') {
				return true;
			}
		}

		return false;
	}

	protected function needsProductAggregate(array $keys): bool
	{
		return in_array('pv_size', $keys, true) || in_array('bty_size', $keys, true);
	}

	protected function needsProductPresenceJoin(array $allowedKeys): bool
	{
		return in_array('lead_id', $allowedKeys, true);
	}

	/** Column keys that use subqueries — handled via ->add() instead of SELECT to avoid SQL parser issues */
	protected array $subqueryColumns = ['department', 'dept_ind_status', 'admin_ind_status', 'installer_ind_status', 'account_ind_status'];

	private function fieldExistsCached(string $field, string $table): bool
	{
		static $cache = [];
		$key = "$table.$field";
		if (!isset($cache[$key])) {
			$cache[$key] = $this->db->fieldExists($field, $table);
		}
		return $cache[$key];
	}

	protected function resolveSelectExpression(string $columnKey, array $metaRow): string
	{
		// Skip subquery columns — they break PHPSQLParser; handled via ->add() in datatable()
		if (in_array($columnKey, $this->subqueryColumns, true)) {
			return '';
		}

		return match ($columnKey) {
			'pv_size'  => 'COALESCE(prod.pv_size,0)',
			'bty_size' => 'COALESCE(prod.bty_size,0)',
			default    => trim((string) ($metaRow['db_expression'] ?? '')),
		};
	}

	protected function resolveSearchExpression(string $columnKey, array $metaRow): string
	{
		if (in_array($columnKey, ['pv_size', 'bty_size', 'ttl_follow_up', 'tags'], true)) {
			return '';
		}

		// Subquery columns cannot be used in LIKE — CI4 breaks backtick escaping
		if (in_array($columnKey, $this->subqueryColumns, true)) {
			return '';
		}

		// Also skip any db_expression that contains a subquery (SELECT ...)
		$dbExpr = trim((string) ($metaRow['db_expression'] ?? ''));
		if (stripos($dbExpr, 'SELECT ') !== false) {
			return '';
		}

		return $this->resolveSelectExpression($columnKey, $metaRow);
	}

    /**
     * Apply list-key filters: all_leads / sales_leads / followup_leads etc.
     */
    protected function applyListFilters(BaseBuilder $builder, string $listKey): void
    {
        switch ($listKey) {
            case 'all_leads':
                // no extra filter
                break;

            case 'sales_leads':
				$builder->groupStart()
                    ->where('l.feedback', 'Close')
                    ->where('l.output', 1)
                    ->where('l.reason', 15)
                    ->groupEnd();
                break;

            case 'followup_leads':
                $builder->groupStart()
                    ->where('l.callon_date IS NOT NULL', null, false)
                    ->orWhere('l.rebook_for_date IS NOT NULL', null, false)
                    ->groupEnd();
                break;

            default:
                // unknown listKey -> block results
                $builder->where('1 = 0', null, false);
        }
    }
	
	protected function applyAdvancedFilters(BaseBuilder $builder, array $advRules, array $meta): bool
	{
		$rules = $advRules['rules'] ?? [];

		if (empty($rules) || !is_array($rules)) {
			return false;
		}

		$condition = strtoupper((string) ($advRules['condition'] ?? 'AND'));
		$condition = $condition === 'OR' ? 'OR' : 'AND';

		$appliedAny = false;
		$first      = true;

		foreach ($rules as $rule) {
			if (!is_array($rule)) {
				continue;
			}

			// Nested group support
			if (!empty($rule['rules']) && is_array($rule['rules'])) {
				if ($first) {
					$builder->groupStart();
				} else {
					$condition === 'OR' ? $builder->orGroupStart() : $builder->groupStart();
				}

				$nestedApplied = $this->applyAdvancedFilters($builder, $rule, $meta);
				$builder->groupEnd();

				if ($nestedApplied) {
					$appliedAny = true;
					$first      = false;
				}

				continue;
			}

			$fieldKey = (string) ($rule['field'] ?? $rule['id'] ?? '');
			$operator = strtolower(trim((string) ($rule['operator'] ?? '')));
			$value    = $rule['value'] ?? null;
			$valueTo  = $rule['value_to'] ?? null;

			if ($fieldKey === '' || $operator === '') {
				continue;
			}

			$metaRow = $meta[$fieldKey] ?? null;
			if (!$metaRow) {
				foreach ($meta as $mk => $mv) {
					if ((string) $mk === $fieldKey || (string) ($mv['column_key'] ?? '') === $fieldKey) {
						$metaRow = $mv;
						break;
					}
				}
			}

			if (!$metaRow) {
				continue;
			}

			$expr = trim((string) ($metaRow['db_expression'] ?? ''));
			$fieldType = strtolower(trim((string) ($metaRow['qb_type'] ?? $metaRow['type'] ?? 'datetime')));
			if ($expr === '') {
				continue;
			}

			// Special handling for individual status columns (junction table subquery)
			$indStatusRoleMap = ['admin_ind_status' => 11, 'installer_ind_status' => 12, 'account_ind_status' => 13];
			if (isset($indStatusRoleMap[$fieldKey])) {
				$roleId = $indStatusRoleMap[$fieldKey];
				$statusIds = is_array($value) ? $value : [$value];
				$statusIds = array_filter(array_map('intval', $statusIds));
				if (!empty($statusIds)) {
					$useOr = (!$first && $condition === 'OR');
					$idList = implode(',', $statusIds);
					if ($operator === 'in' || $operator === 'equal') {
						$sub = "l.id IN (SELECT lis_f.lead_id FROM tbl_lead_individual_status lis_f WHERE lis_f.role_id = {$roleId} AND lis_f.status_id IN ({$idList}))";
						$useOr ? $builder->orWhere($sub, null, false) : $builder->where($sub, null, false);
					} elseif ($operator === 'not_in' || $operator === 'not_equal') {
						$sub = "l.id NOT IN (SELECT lis_f.lead_id FROM tbl_lead_individual_status lis_f WHERE lis_f.role_id = {$roleId} AND lis_f.status_id IN ({$idList}))";
						$useOr ? $builder->orWhere($sub, null, false) : $builder->where($sub, null, false);
					}
					$appliedAny = true;
					$first = false;
				}
				continue;
			}

			// Special handling for tags column (virtual)
			if ($fieldKey === 'tags' && $expr === "'__tags__'") {
				$tagValues = is_array($value) ? $value : [$value];
				$tagValues = array_filter(array_map('trim', $tagValues));
				if (!empty($tagValues)) {
					$useOr = (!$first && $condition === 'OR');
					if ($operator === 'contains' || $operator === 'in' || $operator === 'equal') {
						$sub = "l.id IN (SELECT lt_f.lead_id FROM tbl_lead_tags lt_f INNER JOIN tbl_tags tf ON tf.id = lt_f.tag_id AND tf.is_active = 1 WHERE tf.name IN (" . implode(',', array_map(fn($v) => $this->db->escape($v), $tagValues)) . "))";
						$useOr ? $builder->orWhere($sub, null, false) : $builder->where($sub, null, false);
					} elseif ($operator === 'not_contains' || $operator === 'not_in' || $operator === 'not_equal') {
						$sub = "l.id NOT IN (SELECT lt_f.lead_id FROM tbl_lead_tags lt_f INNER JOIN tbl_tags tf ON tf.id = lt_f.tag_id AND tf.is_active = 1 WHERE tf.name IN (" . implode(',', array_map(fn($v) => $this->db->escape($v), $tagValues)) . "))";
						$useOr ? $builder->orWhere($sub, null, false) : $builder->where($sub, null, false);
					}
					$appliedAny = true;
					$first = false;
				}
				continue;
			}

			if (is_array($value) && $operator === 'between') {
				$value   = $value[0] ?? null;
				$valueTo = $value[1] ?? null;
			}

			if (is_string($value)) {
				$value = trim($value);
			}
			if (is_string($valueTo)) {
				$valueTo = trim($valueTo);
			}

			$operatorAliases = [
				'this_quator' => 'this_quarter',
				'last_quator' => 'last_quarter',
			];
			$operator = $operatorAliases[$operator] ?? $operator;

			$noValueOperators = array_merge(['is_null', 'is_not_null'], $this->getDateShortcutOperators());

			if (!in_array($operator, $noValueOperators, true)) {
				if ($value === null || $value === '' || (is_array($value) && empty($value))) {
					continue;
				}
			}

			$useOr = (!$first && $condition === 'OR');
			$ruleApplied = false;

			switch ($operator) {
				case 'equal':
				case '=':
					$useOr ? $builder->orWhere($expr, $value) : $builder->where($expr, $value);
					$ruleApplied = true;
					break;

				case 'not_equal':
				case '!=':
					$useOr ? $builder->orWhere($expr . ' !=', $value) : $builder->where($expr . ' !=', $value);
					$ruleApplied = true;
					break;

				case 'contains':
					$useOr ? $builder->orLike($expr, $value) : $builder->like($expr, $value);
					$ruleApplied = true;
					break;

				case 'not_contains':
					$useOr ? $builder->orNotLike($expr, $value) : $builder->notLike($expr, $value);
					$ruleApplied = true;
					break;

				case 'starts_with':
					$useOr ? $builder->orLike($expr, $value, 'after') : $builder->like($expr, $value, 'after');
					$ruleApplied = true;
					break;

				case 'ends_with':
					$useOr ? $builder->orLike($expr, $value, 'before') : $builder->like($expr, $value, 'before');
					$ruleApplied = true;
					break;

				case 'in':
					$vals = is_array($value) ? array_values(array_filter($value, static fn($v) => $v !== '' && $v !== null)) : [$value];
					if (!empty($vals)) {
						$useOr ? $builder->orWhereIn($expr, $vals) : $builder->whereIn($expr, $vals);
						$ruleApplied = true;
					}
					break;

				case 'not_in':
					$vals = is_array($value) ? array_values(array_filter($value, static fn($v) => $v !== '' && $v !== null)) : [$value];
					if (!empty($vals)) {
						$useOr ? $builder->orWhereNotIn($expr, $vals) : $builder->whereNotIn($expr, $vals);
						$ruleApplied = true;
					}
					break;

				case 'greater':
				case '>':
					$useOr ? $builder->orWhere($expr . ' >', $value) : $builder->where($expr . ' >', $value);
					$ruleApplied = true;
					break;

				case 'greater_or_equal':
				case '>=':
					$useOr ? $builder->orWhere($expr . ' >=', $value) : $builder->where($expr . ' >=', $value);
					$ruleApplied = true;
					break;

				case 'less':
				case '<':
					$useOr ? $builder->orWhere($expr . ' <', $value) : $builder->where($expr . ' <', $value);
					$ruleApplied = true;
					break;

				case 'less_or_equal':
				case '<=':
					$useOr ? $builder->orWhere($expr . ' <=', $value) : $builder->where($expr . ' <=', $value);
					$ruleApplied = true;
					break;

				case 'between':
					if ($value !== null && $value !== '' && $valueTo !== null && $valueTo !== '') {
						if ($useOr) {
							$builder->orGroupStart()
								->where($expr . ' >=', $value)
								->where($expr . ' <=', $valueTo)
							->groupEnd();
						} else {
							$builder->groupStart()
								->where($expr . ' >=', $value)
								->where($expr . ' <=', $valueTo)
							->groupEnd();
						}
						$ruleApplied = true;
					}
					break;

				case 'on':
					$useOr ? $builder->orWhere($expr, $value) : $builder->where($expr, $value);
					$ruleApplied = true;
					break;

				case 'before':
					$useOr ? $builder->orWhere($expr . ' <', $value) : $builder->where($expr . ' <', $value);
					$ruleApplied = true;
					break;

				case 'after':
					$useOr ? $builder->orWhere($expr . ' >', $value) : $builder->where($expr . ' >', $value);
					$ruleApplied = true;
					break;

				case 'is_null':
					$useOr ? $builder->orWhere($expr . ' IS NULL', null, false) : $builder->where($expr . ' IS NULL', null, false);
					$ruleApplied = true;
					break;

				case 'is_not_null':
					$useOr ? $builder->orWhere($expr . ' IS NOT NULL', null, false) : $builder->where($expr . ' IS NOT NULL', null, false);
					$ruleApplied = true;
					break;
				
				case 'today':
				case 'yesterday':
				case 'this_week':
				case 'last_week':
				case 'this_month':
				case 'last_month':
				case 'this_quarter':
				case 'last_quarter':
				case 'this_year':
				case 'last_year':
					[$start, $end] = $this->resolveDateShortcutBounds($operator, $fieldType);

					if ($start !== '' && $end !== '') {
						if ($useOr) {
							$builder->orGroupStart()
								->where($expr . ' >=', $start)
								->where($expr . ' <=', $end)
							->groupEnd();
						} else {
							$builder->groupStart()
								->where($expr . ' >=', $start)
								->where($expr . ' <=', $end)
							->groupEnd();
						}
						$ruleApplied = true;
					}
					break;
				
			}

			if ($ruleApplied) {
				$appliedAny = true;
				$first      = false;
			}
		}

		return $appliedAny;
	}
	
	
	protected function hasActiveExtraFilters(): bool
	{
		$keys = ['dashboard_metric', 'proposal_metric', 'pipeline_type', 'feedback', 'period', 'lead_source', 'vendor_id', 'assigned_user', 'assign_status', 'sales_rep_filter', 'filter_tag_ids', 'product_type', 'pit_status', 'active_attention', 'open_complaint', 'rebate_expiring', 'pre_approval_expiring', 'quote_pending_upload', 'quotation_expiring', 'followup_state', 'quotation_lifecycle'];
		foreach ($keys as $k) {
			$v = $this->request->getPost($k);
			if ($v !== null && $v !== '' && $v !== '0') {
				return true;
			}
		}
		$caseStatusIds = $this->getArrayFilterInput('case_status_ids');
		if (!empty($caseStatusIds)) return true;
		$taskRulesRaw = $this->request->getPost('task_rules');
		if (!empty($taskRulesRaw)) return true;
		return false;
	}

	/**
	 * Apply reusable extra datatable filters sent from window.EXTRA_DT_FILTERS.
	 */
	protected function applyExtraTableFilters(BaseBuilder $builder): void
	{
		$caseStatusIds = $this->getArrayFilterInput('case_status_ids');

		if (!empty($caseStatusIds)) {
			$builder->whereIn('sl.status', $caseStatusIds);
		}

		// ─── Filter by Tasks (per-task status rules) ───
		$taskRulesRaw  = $this->request->getPost('task_rules');
		$taskCondition = strtolower(trim((string) ($this->request->getPost('task_condition') ?? 'or')));

		$taskRules = [];
		if (!empty($taskRulesRaw)) {
			$decoded = is_array($taskRulesRaw) ? $taskRulesRaw : json_decode((string) $taskRulesRaw, true);
			if (is_array($decoded)) {
				foreach ($decoded as $rule) {
					$tid = (int) ($rule['task_id'] ?? 0);
					$st  = strtolower(trim((string) ($rule['status'] ?? '')));
					if ($tid > 0 && in_array($st, ['open', 'closed'], true)) {
						$taskRules[] = ['task_id' => $tid, 'status' => $st];
					}
				}
			}
		}

		if (!empty($taskRules)) {
			$openStatuses   = ['pending', 'in_progress'];
			$closedStatuses = ['completed', 'skipped', 'cancelled'];

			if ($taskCondition === 'and') {
				// AND: lead must match ALL task rules
				foreach ($taskRules as $i => $rule) {
					$alias = 'lt_tf' . $i;
					$statuses = ($rule['status'] === 'open') ? $openStatuses : $closedStatuses;

					$sub = $this->db->table("tbl_lead_tasks {$alias}")
						->select('1')
						->where("{$alias}.lead_id = l.id", null, false)
						->where("{$alias}.task_id", $rule['task_id'])
						->whereIn("{$alias}.status", $statuses);

					$builder->where('EXISTS (' . $sub->getCompiledSelect() . ')', null, false);
				}
			} else {
				// OR: lead must match ANY of the task rules
				$builder->groupStart();
				foreach ($taskRules as $i => $rule) {
					$alias = 'lt_tf' . $i;
					$statuses = ($rule['status'] === 'open') ? $openStatuses : $closedStatuses;

					$sub = $this->db->table("tbl_lead_tasks {$alias}")
						->select('1')
						->where("{$alias}.lead_id = l.id", null, false)
						->where("{$alias}.task_id", $rule['task_id'])
						->whereIn("{$alias}.status", $statuses);

					if ($i === 0) {
						$builder->where('EXISTS (' . $sub->getCompiledSelect() . ')', null, false);
					} else {
						$builder->orWhere('EXISTS (' . $sub->getCompiledSelect() . ')', null, false);
					}
				}
				$builder->groupEnd();
			}
		}

		$dashboardMetric = trim((string) ($this->request->getPost('dashboard_metric') ?? ''));
		if ($dashboardMetric !== '') {
			switch ($dashboardMetric) {
				case 'open_leads':
					$builder->where('l.feedback', 'Open');
					break;
				case 'followup_leads':
					$builder->where('l.feedback', 'Follow up');
					break;
				case 'closed_leads':
					$builder->where('l.feedback', 'Close');
					break;
				case 'closed_qualified':
					$builder->where('l.feedback', 'Close')
						->where('l.output', 1)
						->where('IFNULL(l.reason, 0) <> 15', null, false);
					break;
				case 'closed_not_qualified':
					$builder->where('l.feedback', 'Close')
						->where('l.output', 2);
					break;
				case 'sales_leads':
					$builder->where('l.feedback', 'Close')
						->where('l.output', 1)
						->where('l.reason', 15);
					break;
				case 'total_leads':
				default:
					break;
			}
		}

		$feedback = trim((string) ($this->request->getPost('feedback') ?? ''));
		if (in_array($feedback, ['Open', 'Close'], true)) {
			$builder->where('l.feedback', $feedback);
		}

		$proposalMetric = trim((string) ($this->request->getPost('proposal_metric') ?? ''));
		if ($proposalMetric !== '') {
			switch ($proposalMetric) {
				case 'proposal_open':
					$builder->where('sl.quotation_sent_on IS NOT NULL', null, false)
						->where("sl.quotation_sent_on <> ''", null, false)
						->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
						->where('l.feedback', 'Open');
					break;
				case 'proposal_not_closed':
					$builder->where('sl.quotation_sent_on IS NOT NULL', null, false)
						->where("sl.quotation_sent_on <> ''", null, false)
						->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
						->where('IFNULL(l.output, 0) <> 1', null, false);
					break;
				case 'signed_not_closed':
					$builder->where('sl.quotation_approved', 'Yes')
						->where("IFNULL(l.feedback, '') <> 'Close'", null, false);
					break;
				case 'signed_not_closed_sale':
					$builder->where('sl.quotation_approved', 'Yes')
						->where('IFNULL(l.reason, 0) <> 15', null, false);
					break;
				case 'attention_requested':
					$builder->where('EXISTS (SELECT 1 FROM tbl_attention ta WHERE ta.lead_id = l.id AND ta.is_active = 1)', null, false);
					break;
				default:
					break;
			}
		}

		$pipelineType = trim((string) ($this->request->getPost('pipeline_type') ?? ''));
		if ($pipelineType !== '') {
			switch ($pipelineType) {
				case 'panel':
					$builder->where('EXISTS (SELECT 1 FROM tbl_lead_product_detail lpd WHERE lpd.lead_id = l.id AND lpd.pid = 1 AND IFNULL(lpd.system_size, 0) > 0)', null, false);
					break;
				case 'battery':
					$builder->where('EXISTS (SELECT 1 FROM tbl_lead_product_detail lpd WHERE lpd.lead_id = l.id AND lpd.pid = 3 AND IFNULL(lpd.system_size, 0) > 0)', null, false);
					break;
				case 'total':
				default:
					break;
			}

			$builder->where('l.feedback', 'Close')
				->where('l.output', 1)
				->where('l.reason', 15);
		}

		$dateType = trim((string) ($this->request->getPost('date_type') ?? 'interaction_date'));
		$dateField = 'l.interaction_date';
		if ($dateType === 'create_date' && $this->fieldExistsCached('create_date', 'leads')) {
			$dateField = 'l.create_date';
		} elseif ($dateType === 'sale_date' && $this->fieldExistsCached('sale_date', 'leads')) {
			$dateField = 'l.sale_date';
		} elseif ($dateType === 'interaction_date' && $this->fieldExistsCached('interaction_date', 'leads')) {
			$dateField = 'l.interaction_date';
		} elseif ($dateType === 'install_date') {
			$dateField = 'sl.install_date';
		}

		$period   = trim((string) ($this->request->getPost('period') ?? ''));
		$dateFrom = trim((string) ($this->request->getPost('date_from') ?? ''));
		$dateTo   = trim((string) ($this->request->getPost('date_to') ?? ''));

		if ($period !== '') {
			[$start, $end] = $this->resolveDashboardDateRange($period, $dateFrom, $dateTo);
			if ($start !== '' && $end !== '') {
				$builder->where("{$dateField} >=", $start)
					->where("{$dateField} <=", $end);
			}
		}

		$leadSource = (int) ($this->request->getPost('lead_source') ?? 0);
		if ($leadSource > 0) {
			$builder->where('l.lead_source', $leadSource);
		}

		$vendorId = (int) ($this->request->getPost('vendor_id') ?? 0);
		if ($vendorId > 0) {
			$builder->where('l.vendor_id', $vendorId);
		}

		$assignedUser = (int) ($this->request->getPost('assigned_user') ?? 0);
		if ($assignedUser > 0) {
			$hasAssignedTo = $this->fieldExistsCached('assigned_to', 'leads');
			$builder->groupStart()
				->where('l.rep_id', $assignedUser)
				->orWhere('l.sales_rep_id', $assignedUser)
				->orWhere('l.created_by', $assignedUser);

			if ($hasAssignedTo) {
				$builder->orWhere('l.assigned_to', $assignedUser);
			}

			$builder->groupEnd();
		}

		$assignStatus = trim((string) ($this->request->getPost('assign_status') ?? ''));
		if ($assignStatus !== '') {
			$hasSalesRep = 'IFNULL(l.sales_rep_id, 0) > 0';
			$noSalesRep = 'IFNULL(l.sales_rep_id, 0) = 0';
			switch ($assignStatus) {
				case 'Assign':
					$builder->where($hasSalesRep, null, false);
					break;
				case 'Assign_open':
					$builder->where($hasSalesRep, null, false)
						->where('l.feedback', 'Open');
					break;
				case 'Assign_close':
					$builder->where($hasSalesRep, null, false)
						->where('l.feedback', 'Close');
					break;
				case 'Unassign':
					$builder->where($noSalesRep, null, false);
					break;
				case 'Unassign_open':
					$builder->where($noSalesRep, null, false)
						->where('l.feedback', 'Open');
					break;
				case 'Unassign_close':
					$builder->where($noSalesRep, null, false)
						->where('l.feedback', 'Close');
					break;
			}
		}

		$salesRepRaw = $this->request->getPost('sales_rep_filter');
		$salesRepIds = [];
		if (is_array($salesRepRaw)) {
			$salesRepIds = $salesRepRaw;
		} elseif ($salesRepRaw !== null && $salesRepRaw !== '') {
			$salesRepIds = explode(',', (string) $salesRepRaw);
		}
		$salesRepIds = array_values(array_filter(array_map('intval', $salesRepIds)));
		if (!empty($salesRepIds)) {
			$builder->whereIn('l.sales_rep_id', $salesRepIds);
		}

		// ─── Filter by Tags ───
		$productType = trim((string) ($this->request->getPost('product_type') ?? ''));
		if ($productType !== '') {
			$productPidMap = [
				'panel'    => 1,
				'inverter' => 2,
				'battery'  => 3,
			];
			$productParts = array_values(array_filter(array_map('trim', explode(',', strtolower($productType)))));
			$productPids = [];
			foreach ($productParts as $part) {
				if (isset($productPidMap[$part])) {
					$productPids[] = $productPidMap[$part];
				}
			}
			$productPids = array_values(array_unique($productPids));
			$allKnownProductPids = [1, 2, 3];
			$excludedPids = array_values(array_diff($allKnownProductPids, $productPids));
			if (!empty($productPids)) {
				foreach ($productPids as $productPid) {
					$builder->where(
						"EXISTS (SELECT 1 FROM lead_product_detail lpdv WHERE lpdv.lead_id = l.id AND lpdv.pid = {$productPid})",
						null,
						false
					);
				}
				if (!empty($excludedPids)) {
					$builder->where(
						"NOT EXISTS (SELECT 1 FROM lead_product_detail lpdv_ex WHERE lpdv_ex.lead_id = l.id AND lpdv_ex.pid IN (" . implode(',', $excludedPids) . "))",
						null,
						false
					);
				}
			}
		}

		$pitStatus = trim((string) ($this->request->getPost('pit_status') ?? ''));
		if ($pitStatus !== '') {
			switch ($pitStatus) {
				case 'assigned':
					$builder->where('IFNULL(sl.post_installer_id, 0) > 0', null, false);
					break;
				case 'in_progress':
					$builder->where('IFNULL(sl.post_installer_id, 0) > 0', null, false)
						->where('IFNULL(sl.post_installer_completed, 0) = 0', null, false);
					break;
				case 'completed':
					$builder->where('IFNULL(sl.post_installer_id, 0) > 0', null, false)
						->where('IFNULL(sl.post_installer_completed, 0) = 1', null, false);
					break;
			}
		}

		$activeAttention = trim((string) ($this->request->getPost('active_attention') ?? ''));
		if ($activeAttention === '1') {
			$builder->where('EXISTS (SELECT 1 FROM tbl_attention ta WHERE ta.lead_id = l.id AND ta.is_active = 1)', null, false);
		}

		$openComplaint = trim((string) ($this->request->getPost('open_complaint') ?? ''));
		if ($openComplaint === '1') {
			$builder->where('EXISTS (
				SELECT 1
				FROM tbl_tickets tc
				LEFT JOIN tbl_ticket_statuses tcs ON tcs.id = tc.status_id
				WHERE tc.lead_id = l.id
				  AND IFNULL(tcs.is_closed, 0) = 0
			)', null, false);
		}

		$rebateExpiring = trim((string) ($this->request->getPost('rebate_expiring') ?? ''));
		if ($rebateExpiring === '1') {
			$builder->where('sl.rebate_expiry_date IS NOT NULL', null, false)
				->where("sl.rebate_expiry_date <> ''", null, false)
				->where('DATE(sl.rebate_expiry_date) >= CURDATE()', null, false)
				->where('DATE(sl.rebate_expiry_date) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)', null, false);
		}

		$preApprovalExpiring = trim((string) ($this->request->getPost('pre_approval_expiring') ?? ''));
		if ($preApprovalExpiring === '1') {
			$builder->where('sl.pre_approval_expiry_date IS NOT NULL', null, false)
				->where("sl.pre_approval_expiry_date <> ''", null, false)
				->where('DATE(sl.pre_approval_expiry_date) >= CURDATE()', null, false)
				->where('DATE(sl.pre_approval_expiry_date) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)', null, false);
		}

		$quotePendingUpload = trim((string) ($this->request->getPost('quote_pending_upload') ?? ''));
		if ($quotePendingUpload === '1') {
			$builder->where('sl.quotation_approved', 'Yes')
				->where('sl.rebate_applied', 'Yes');
			$builder->groupStart()
				->where('sl.date_uploaded IS NULL', null, false)
				->orWhere("sl.date_uploaded = ''", null, false)
				->orWhere("sl.date_uploaded = '0000-00-00'", null, false)
			->groupEnd()
			->groupStart()
				->groupStart()
					->where('l.feedback', 'Close')
					->where('l.reason', 15)
					->whereNotIn('sl.status', [2, 3, 5])
				->groupEnd()
				->orWhere('l.feedback', 'Open')
			->groupEnd();
		}

		$quotationExpiring = trim((string) ($this->request->getPost('quotation_expiring') ?? ''));
		if ($quotationExpiring === '1') {
			$validDays = $this->getQuoteValidDays();
			$builder->where('sl.quotation_sent_on IS NOT NULL', null, false)
				->where("sl.quotation_sent_on <> ''", null, false)
				->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
				->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
				->whereIn('sl.quotation_status', ['sent', 'viewed'])
				->where("DATE_ADD(DATE(sl.quotation_sent_on), INTERVAL {$validDays} DAY) >= CURDATE()", null, false)
				->where("DATE_ADD(DATE(sl.quotation_sent_on), INTERVAL {$validDays} DAY) <= DATE_ADD(CURDATE(), INTERVAL 2 DAY)", null, false);
		}

		$followupState = trim((string) ($this->request->getPost('followup_state') ?? ''));
		if ($followupState !== '') {
			$latestFollowUpSubquery = "(SELECT fu1.lead_id, fu1.next_action_date, fu1.next_action_time
				FROM tbl_follow_up fu1
				INNER JOIN (
					SELECT lead_id, MAX(id) AS max_id
					FROM tbl_follow_up
					GROUP BY lead_id
				) ful ON ful.max_id = fu1.id)";
			switch ($followupState) {
				case 'due_today':
					$builder->where("EXISTS (
						SELECT 1 FROM {$latestFollowUpSubquery} fu_latest_filter
						WHERE fu_latest_filter.lead_id = l.id
						AND fu_latest_filter.next_action_date = CURDATE()
					)", null, false);
					break;
				case 'overdue':
					$builder->where("EXISTS (
						SELECT 1 FROM {$latestFollowUpSubquery} fu_latest_filter
						WHERE fu_latest_filter.lead_id = l.id
						AND (
							fu_latest_filter.next_action_date < CURDATE()
							OR (
								fu_latest_filter.next_action_date = CURDATE()
								AND fu_latest_filter.next_action_time IS NOT NULL
								AND fu_latest_filter.next_action_time <> ''
								AND TIME(fu_latest_filter.next_action_time) < CURTIME()
							)
						)
					)", null, false);
					break;
				case 'no_followup':
					$builder->where('NOT EXISTS (SELECT 1 FROM tbl_follow_up fu_missing WHERE fu_missing.lead_id = l.id)', null, false);
					break;
			}
		}

		$quotationLifecycle = trim((string) ($this->request->getPost('quotation_lifecycle') ?? ''));
		if ($quotationLifecycle !== '') {
			$validDays = $this->getQuoteValidDays();
			switch ($quotationLifecycle) {
				case 'sent':
					$builder->where('sl.quotation_sent_on IS NOT NULL', null, false)
						->where("sl.quotation_sent_on <> ''", null, false)
						->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
						->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
						->groupStart()
							->where('IFNULL(sl.quotation_view_count, 0) =', 0)
							->orWhere("IFNULL(sl.quotation_status, '') = 'sent'", null, false)
						->groupEnd();
					break;
				case 'viewed':
					$builder->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
						->groupStart()
							->where('IFNULL(sl.quotation_view_count, 0) >', 0)
							->orWhere("IFNULL(sl.quotation_status, '') = 'viewed'", null, false)
						->groupEnd();
					break;
				case 'approved':
					$builder->where('sl.quotation_approved', 'Yes');
					break;
				case 'expired':
					$builder->where('sl.quotation_sent_on IS NOT NULL', null, false)
						->where("sl.quotation_sent_on <> ''", null, false)
						->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
						->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
						->where("DATE(sl.quotation_sent_on) < DATE_SUB(CURDATE(), INTERVAL {$validDays} DAY)", null, false);
					break;
				case 'expiring':
					$builder->where('sl.quotation_sent_on IS NOT NULL', null, false)
						->where("sl.quotation_sent_on <> ''", null, false)
						->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
						->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
						->where("DATE(sl.quotation_sent_on) >= DATE_SUB(CURDATE(), INTERVAL {$validDays} DAY)", null, false)
						->where("DATE(sl.quotation_sent_on) < DATE_SUB(CURDATE(), INTERVAL GREATEST({$validDays} - 2, 0) DAY)", null, false);
					break;
			}
		}

		$filterTagIds = $this->getArrayFilterInput('filter_tag_ids');
		if (!empty($filterTagIds)) {
			$tagIds = array_map('intval', $filterTagIds);
			$placeholders = implode(',', $tagIds);
			$builder->where(
				"l.id IN (SELECT lt_ft.lead_id FROM tbl_lead_tags lt_ft WHERE lt_ft.tag_id IN ({$placeholders}))",
				null, false
			);
		}

		// ─── Filter by Department ───
		$filterDeptIds = $this->getArrayFilterInput('filter_dept_ids');
		if (!empty($filterDeptIds)) {
			$deptIds = array_map('intval', $filterDeptIds);
			$builder->whereIn('sl.dept_role_id', $deptIds);
		}

		// ─── Filter by Individual Status ───
		$filterIndStatusIds = $this->getArrayFilterInput('filter_ind_status_ids');
		if (!empty($filterIndStatusIds)) {
			$statusIds = array_map('intval', $filterIndStatusIds);
			$placeholders = implode(',', $statusIds);
			$builder->where(
				"l.id IN (SELECT lis_ft.lead_id FROM tbl_lead_individual_status lis_ft WHERE lis_ft.status_id IN ({$placeholders}))",
				null, false
			);
		}
	}

	/**
	 * Reads a POST filter value and always returns a clean array.
	 * Supports:
	 * - array input: [1,2,3]
	 * - comma string: "1,2,3"
	 * - single scalar: "1"
	 */
	protected function getArrayFilterInput(string $key): array
	{
		$value = $this->request->getPost($key);

		if ($value === null || $value === '' || $value === false) {
			return [];
		}

		if (is_string($value)) {
			$value = trim($value);

			if ($value === '') {
				return [];
			}

			// support comma-separated values
			if (strpos($value, ',') !== false) {
				$value = explode(',', $value);
			} else {
				$value = [$value];
			}
		}

		if (!is_array($value)) {
			$value = [$value];
		}

		$value = array_map(static function ($item) {
			return trim((string) $item);
		}, $value);

		$value = array_filter($value, static function ($item) {
			return $item !== '';
		});

		return array_values(array_unique($value));
	}

	protected function resolveDashboardDateRange(string $period, string $dateFrom = '', string $dateTo = ''): array
	{
		$period = strtolower(trim($period));
		$today  = new \DateTimeImmutable(date('Y-m-d'));

		return match ($period) {
			'today' => [
				$today->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'yesterday' => [
				$today->modify('-1 day')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->modify('-1 day')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'this_week' => [
				$today->modify('monday this week')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->modify('sunday this week')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'last_week' => [
				$today->modify('monday last week')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->modify('sunday last week')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'last_month' => [
				$today->modify('first day of last month')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->modify('last day of last month')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'this_quarter' => [
				$today
					->setDate((int) $today->format('Y'), (((int) floor((((int) $today->format('n')) - 1) / 3) * 3) + 1), 1)
					->setTime(0, 0, 0)
					->format('Y-m-d H:i:s'),
				$today
					->setDate((int) $today->format('Y'), (((int) floor((((int) $today->format('n')) - 1) / 3) * 3) + 1), 1)
					->setTime(0, 0, 0)
					->modify('+3 months')
					->modify('-1 second')
					->format('Y-m-d H:i:s'),
			],
			'this_year' => [
				$today->setDate((int) $today->format('Y'), 1, 1)->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->setDate((int) $today->format('Y'), 12, 31)->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'last_year' => [
				$today->setDate(((int) $today->format('Y')) - 1, 1, 1)->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->setDate(((int) $today->format('Y')) - 1, 12, 31)->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
			'custom' => [
				($dateFrom !== '' ? date('Y-m-d 00:00:00', strtotime($dateFrom)) : ''),
				($dateTo !== '' ? date('Y-m-d 23:59:59', strtotime($dateTo)) : ''),
			],
			default => [
				$today->modify('first day of this month')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
				$today->modify('last day of this month')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
			],
		};
	}
	
    public function form()
    {
        $ctx  = $this->ctx();
        $role = (string) ($ctx['group_name'] ?? 'agent');

        $viewId  = (int) $this->request->getGet('view_id');
        $cloneId = (int) $this->request->getGet('clone_id');

        $view = null;

        if ($viewId > 0) {
            $view = $this->db->table('tbl_saved_views')
                ->where(['id' => $viewId, 'module' => 'leads'])
                ->get()->getRowArray();
        } elseif ($cloneId > 0) {
            $view = $this->db->table('tbl_saved_views')
                ->where(['id' => $cloneId, 'module' => 'leads'])
                ->get()->getRowArray();

            if ($view) {
                $view['id']         = 0;
                $view['view_name']  = ($view['view_name'] ?? 'View') . ' (Copy)';
                $view['is_default'] = 0;
            }
        }

        // Role-based allowed columns from DB
        $roleName = strtolower($role);
        $roleId   = user_group_id($roleName);

        $listKey = (string) ( $this->request->getGet('list_key') ?: 'all_leads' );

        $allowedKeys = [];
        if ($roleId > 0) {
            $rows = $this->db->table('role_lead_view_columns')
                ->select('column_key')
                ->where('role_id', $roleId)
                ->where('list_key', $listKey)
                ->orderBy('position', 'ASC')
                ->get()->getResultArray();
            $allowedKeys = array_column($rows, 'column_key');
        }

        if (empty($allowedKeys)) {
            // fallback to all active columns
            $rows = $this->db->table('lead_column_master')
                ->select('column_key')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
            $allowedKeys = array_column($rows, 'column_key');
        }

        // Build meta from lead_column_master
        $metaRows = $this->db->table('lead_column_master')
            ->whereIn('column_key', $allowedKeys)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $columnsMeta = [];
        foreach ($metaRows as $m) {
            $key = $m['column_key'];
            $columnsMeta[$key] = [
                'key'   => $key,
                'label' => $m['label'] ?? $key,
            ];
        }

        return view('Modules\\Leads\\Views\\partial\\saved_view\\saved_view_form', [
            'viewRow'     => $view,
            'allowedKeys' => array_values(array_keys($columnsMeta)),
            'columnsMeta' => $columnsMeta,
        ]);
    }

    // GET: /leads/views/share?view_id=
    public function share_view()
    {
        $uid        = (int) session('user_id');
        $actorGroup = strtolower(trim((string) session('group_name')));

        $viewId = (int) $this->request->getGet('view_id');

        $view = $this->db->table('tbl_saved_views')
            ->where([
                'id'     => $viewId,
                'module' => 'leads'
            ])
            ->get()->getRowArray();

        $groups = $this->db->table('saved_view_share_groups')
            ->where('view_id', $viewId)
            ->get()->getResultArray();

        $users = $this->db->table('saved_view_share_users')
            ->where('view_id', $viewId)
            ->get()->getResultArray();

        $allowedGroups = $this->sharePolicyAllowedGroups($actorGroup);
        $isAdminLike   = in_array('*', $allowedGroups, true);

        // Non-admin: do not show groups
        if (!$isAdminLike) {
            $groups = [];
        }

        return view('Modules\\Leads\\Views\\partial\\saved_view\\saved_view_share', [
            'viewRow'     => $view,
            'shareGroups' => $groups,
            'shareUsers'  => $users,
            'ui'          => [
                'isAdminLike' => $isAdminLike,
                'actorGroup'  => $actorGroup,
            ]
        ]);
    }

    // GET: /leads/views/manage
    public function manage()
    {
        $ctx = $this->ctx();
        $uid = (int) $ctx['user_id'];

        $rows = (new SavedViewModel())
            ->where('module', 'leads')
            ->where('owner_user_id', $uid)
            ->orderBy('is_default', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return view('Modules\\Leads\\Views\\partial\\saved_view\\saved_view_manage', [
            'rows' => $rows
        ]);
    }

    protected function sharePolicyAllowedGroups(string $actorGroup): array
    {
        $actorGroup = strtolower(trim($actorGroup));

        // full access
        if (in_array($actorGroup, ['superadmin', 'manager'], true)) {
            return ['*']; // wildcard
        }

        // same-role-only
        if (in_array($actorGroup, ['salesrep', 'agent'], true)) {
            return [$actorGroup];
        }

        // vendor -> agents only
        if ($actorGroup === 'vendor') {
            return ['agent'];
        }

        // default: no sharing
        return [];
    }

    protected function canShareToGroup(string $actorGroup, string $targetGroup): bool
    {
        $allowed = $this->sharePolicyAllowedGroups($actorGroup);
        if (empty($allowed)) return false;
        if (in_array('*', $allowed, true)) return true;
        return in_array(
            strtolower(trim($targetGroup)),
            array_map('strtolower', $allowed),
            true
        );
    }

    protected function getDateShortcutOperators(): array
    {
        return [
            'today',
            'yesterday',
            'this_week',
            'last_week',
            'this_month',
            'last_month',
            'this_quarter',
            'last_quarter',
            'this_year',
            'last_year',
        ];
    }

    protected function getDateFilterOperators(?array $existingOperators = null): array
    {
        $operators = is_array($existingOperators) && !empty($existingOperators)
            ? $existingOperators
            : ['equal', 'not_equal', 'between', 'before', 'after', 'is_null', 'is_not_null'];

        foreach ($this->getDateShortcutOperators() as $shortcut) {
            if (!in_array($shortcut, $operators, true)) {
                $operators[] = $shortcut;
            }
        }

        return array_values(array_unique($operators));
    }

    protected function resolveDateShortcutRange(string $operator): array
    {
        $today = new \DateTimeImmutable(date('Y-m-d'));
        $year = (int) $today->format('Y');
        $month = (int) $today->format('n');
        $quarterStartMonth = (int) (floor(($month - 1) / 3) * 3) + 1;
        $quarterStart = $today->setDate($year, $quarterStartMonth, 1)->setTime(0, 0, 0);
        $quarterEnd = $quarterStart->modify('+3 months')->modify('-1 second');
        $lastQuarterStart = $quarterStart->modify('-3 months')->setTime(0, 0, 0);
        $lastQuarterEnd = $quarterStart->modify('-1 second');

        return match ($operator) {
            'today' => [
                $today->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'yesterday' => [
                $today->modify('-1 day')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->modify('-1 day')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'this_week' => [
                $today->modify('monday this week')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->modify('sunday this week')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'last_week' => [
                $today->modify('monday last week')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->modify('sunday last week')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'this_month' => [
                $today->modify('first day of this month')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->modify('last day of this month')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'last_month' => [
                $today->modify('first day of last month')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->modify('last day of last month')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'this_quarter' => [
                $quarterStart->format('Y-m-d H:i:s'),
                $quarterEnd->format('Y-m-d H:i:s'),
            ],
            'last_quarter' => [
                $lastQuarterStart->format('Y-m-d H:i:s'),
                $lastQuarterEnd->format('Y-m-d H:i:s'),
            ],
            'this_year' => [
                $today->setDate($year, 1, 1)->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->setDate($year, 12, 31)->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            'last_year' => [
                $today->setDate($year - 1, 1, 1)->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                $today->setDate($year - 1, 12, 31)->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            ],
            default => ['', ''],
        };
    }

    protected function resolveDateShortcutBounds(string $operator, string $fieldType = 'datetime'): array
    {
        [$start, $end] = $this->resolveDateShortcutRange($operator);

        if ($start === '' || $end === '') {
            return ['', ''];
        }

        if (strtolower(trim($fieldType)) === 'date') {
            return [substr($start, 0, 10), substr($end, 0, 10)];
        }

        return [$start, $end];
    }

    /* ============================================================
       QueryBuilder Filters (definition only, from DB meta)
    ============================================================ */
    public function qb_filters()
    {
        $ctx  = $this->ctx();

        // figure out what columns this role can filter on
        $roleName = strtolower((string)($ctx['group_name'] ?? ''));
        $roleId   = user_group_id($roleName);

        $listKey = (string) ( $this->request->getGet('list_key') ?: 'all_leads' );

        $filterKeys = [];

        if ($roleId > 0) {
            $rows = $this->db->table('role_lead_view_columns')
                ->select('column_key')
                ->where('role_id', $roleId)
                ->where('list_key', $listKey)
                ->orderBy('position', 'ASC')
                ->get()
                ->getResultArray();
            $filterKeys = array_column($rows, 'column_key');
        }

        if (empty($filterKeys)) {
            $rows = $this->db->table('lead_column_master')
                ->select('column_key')
                ->where('is_active', 1)
                ->get()
                ->getResultArray();
            $filterKeys = array_column($rows, 'column_key');
        }

        // Load meta for those keys
        $metaRows = $this->db->table('lead_column_master')
            ->whereIn('column_key', $filterKeys)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $metaIndex = [];
        foreach ($metaRows as $m) {
            $metaIndex[$m['column_key']] = $m;
        }

        $filters = [];
        foreach ($filterKeys as $k) {
            if (!isset($metaIndex[$k])) continue;
            $col = $metaIndex[$k];

            $qbType      = $col['qb_type']      ?? 'string';
            $qbInput     = $col['qb_input']     ?? 'text';
            $qbOperators = $col['qb_operators'] ?? null;
            $qbValues    = $col['qb_values']    ?? null;

            $values = null;

            // If qb_values present, try to decode JSON
            if (!empty($qbValues)) {
                $decoded = json_decode($qbValues, true);
                if (is_array($decoded)) {
                    $values = $decoded;
                }
            }

            // Dynamic values if still null and select input
            if ($values === null && $qbInput === 'select') {
                $values = $this->getQbValues($k, $ctx);
            }

            // Operators: assume JSON if not empty
            $operators = null;
            if (!empty($qbOperators)) {
                $tmp = json_decode($qbOperators, true);
                if (is_array($tmp)) {
                    $operators = $tmp;
                }
            }

            if (in_array($qbType, ['date', 'datetime'], true)) {
                $operators = $this->getDateFilterOperators($operators);
            }

            $filters[] = array_filter([
                'id'        => $k,
                'label'     => $col['label'] ?? $k,
                'type'      => $qbType,
                'input'     => $qbInput,
                'values'    => $values,
                'operators' => $operators,
            ], fn($v) => $v !== null);
        }

        return $this->response->setJSON(['filters' => $filters]);
    }

    /**
     * Return values for select filters dynamically
     * Format: [value => label]
     */
    protected function getQbValues(string $key, array $ctx): array
    {
        $db  = $this->db;
        $opt = new LeadOptionsService();

        switch ($key) {
            case 'vendor_id':
                $rows = $db->table('vendor')
                    ->select('id, name')
                    ->where('status', 1)
                    ->orderBy('name', 'asc')
                    ->get()->getResultArray();

                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['name'];
                return $out;

            case 'lead_source':
                $rows = $db->table('tbl_lead_source')
                    ->select('id, name')
                    ->where('status', 1)
                    ->orderBy('name', 'asc')
                    ->get()->getResultArray();

                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['name'];
                return $out;

            case 'sales_rep_id':
                $rows = $db->table('users_list')
                    ->select('id, name')
                    ->where('group_name', 'salesrep')
                    ->where('status', 1)
                    ->orderBy('name', 'asc')
                    ->get()->getResultArray();

                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['name'];
                return $out;

            case 'agent_name':
                $agentRows = (new LeadOptionsService())->agents($ctx);
                $out = [];
                foreach ($agentRows as $r) $out[(int) $r['id']] = (string) $r['name'];
                return $out;

            case 'sales_rep':
                $repRows = (new LeadOptionsService())->salesReps();
                $out = [];
                foreach ($repRows as $r) $out[(int) $r['id']] = (string) $r['name'];
                return $out;

            case 'reason':
                $rows = $db->table('tbl_output_reason')
                    ->select('id, reason')
                    ->where('status', 1)
                    ->orderBy('reason', 'asc')
                    ->get()->getResultArray();

                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['reason'];
                return $out;

            case 'state':
                $rows = $opt->states();
                $out  = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['name'];
                return $out;

            case 'department':
                $rows = $db->table('groups g')
                    ->distinct()
                    ->select('g.id, g.display_name')
                    ->join('individual_status s', 's.role_id = g.id AND s.is_active = 1')
                    ->orderBy('g.display_name')
                    ->get()->getResultArray();
                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['display_name'];
                return $out;

            case 'dept_ind_status':
                $rows = $db->table('individual_status')
                    ->select('id, status_name')
                    ->where('is_active', 1)
                    ->orderBy('status_name')
                    ->get()->getResultArray();
                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['status_name'];
                return $out;

            case 'admin_ind_status':
                $rows = $db->table('individual_status')
                    ->select('id, status_name')
                    ->where(['role_id' => 11, 'is_active' => 1])
                    ->orderBy('status_name')
                    ->get()->getResultArray();
                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['status_name'];
                return $out;

            case 'installer_ind_status':
                $rows = $db->table('individual_status')
                    ->select('id, status_name')
                    ->where(['role_id' => 12, 'is_active' => 1])
                    ->orderBy('status_name')
                    ->get()->getResultArray();
                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['status_name'];
                return $out;

            case 'account_ind_status':
                $rows = $db->table('individual_status')
                    ->select('id, status_name')
                    ->where(['role_id' => 13, 'is_active' => 1])
                    ->orderBy('status_name')
                    ->get()->getResultArray();
                $out = [];
                foreach ($rows as $r) $out[(int) $r['id']] = (string) $r['status_name'];
                return $out;

            default:
                return [];
        }
    }

    /* ============================================================
       Left menu saved-view items
    ============================================================ */
    public function menu_items()
    {
        $ctx = $this->ctx();
        $uid = (int) $ctx['user_id'];
        $g   = strtolower(trim((string) $ctx['group_name']));

        $db = $this->db;

        $builder = $db->table('tbl_saved_views v');

        $builder->distinct();

        $builder->select('v.id, v.view_name, v.menu_label, v.menu_icon, v.visibility, v.owner_user_id');

        // Join user share
        $builder->join(
            'saved_view_share_users su',
            'su.view_id = v.id AND su.user_id = ' . $uid,
            'left',
            false
        );

        // Join group share (case-insensitive)
        $builder->join(
            'saved_view_share_groups sg',
            'sg.view_id = v.id AND LOWER(sg.group_name) = ' . $db->escape($g),
            'left',
            false
        );

        $builder->where('v.module', 'leads');
        $builder->where('v.show_in_menu', 1);

        $builder->groupStart()
            // owner
            ->where('v.owner_user_id', $uid)

            // public
            ->orWhere('v.visibility', 'public')

            // shared via user
            ->orGroupStart()
                ->where('v.visibility', 'shared')
                ->where('su.user_id IS NOT NULL', null, false)
            ->groupEnd()

            // shared via group
            ->orGroupStart()
                ->where('v.visibility', 'shared')
                ->where('sg.group_name IS NOT NULL', null, false)
            ->groupEnd()
        ->groupEnd();

        // sort
        $builder->orderBy('v.sort_order', 'asc');
        $builder->orderBy('v.id', 'desc');

        $rows = $builder->get()->getResultArray();

        $items = array_map(function ($r) {
            $id = (int) $r['id'];
            return [
                'id'    => $id,
                'label' => ($r['menu_label'] ?: $r['view_name']),
                'icon'  => ($r['menu_icon'] ?: 'ri ri-filter-3-line'),
                'url'   => site_url('leads?view_id=' . $id),
            ];
        }, $rows);

        return $this->response->setJSON(['status' => true, 'items' => $items]);
    }

    /**
     * GET /leads-saved-view/status-summary?list_key=sales_leads
     * Returns case-status counts for the status summary bar.
     */
    public function statusSummary()
    {
        $ctx     = $this->ctx();
        $listKey = trim((string) ($this->request->getPost('list_key') ?: $this->request->getGet('list_key') ?: 'sales_leads'));
        $viewId  = (int) ($this->request->getGet('view_id') ?: $this->request->getPost('view_id'));

        $savedFilterRules = null;
        if ($viewId > 0) {
            $access = new SavedViewModel();
            $view   = $access->getAccessibleView($viewId, $ctx, 'leads');
            if ($view) {
                $viewRow          = is_array($view) ? $view : (array) $view;
                $savedFilterRules = $viewRow['filter_rules'] ?? null;
            }
        }

        $advRulesJson = $this->request->getPost('adv_rules');
        $advRules     = [];

        if (!empty($savedFilterRules)) {
            $decodedSaved = is_array($savedFilterRules) ? $savedFilterRules : json_decode((string) $savedFilterRules, true);
            if (!empty($decodedSaved) && !empty($decodedSaved['rules']) && is_array($decodedSaved['rules'])) {
                $advRules = $decodedSaved;
            }
        }

        if (!empty($advRulesJson)) {
            $decodedRuntime = is_array($advRulesJson) ? $advRulesJson : json_decode((string) $advRulesJson, true);
            if (!empty($decodedRuntime) && !empty($decodedRuntime['rules']) && is_array($decodedRuntime['rules'])) {
                if (!empty($advRules) && !empty($advRules['rules'])) {
                    $advRules = [
                        'condition' => 'AND',
                        'rules'     => [$advRules, $decodedRuntime],
                    ];
                } else {
                    $advRules = $decodedRuntime;
                }
            }
        }

        if ($listKey === 'all_leads') {
            $metaKeys = $this->collectRequestedMetaKeys([], $advRules);
            $metaRows = [];
            if (!empty($metaKeys)) {
                $metaRows = $this->db->table('lead_column_master')
                    ->where('is_active', 1)
                    ->whereIn('column_key', $metaKeys)
                    ->get()
                    ->getResultArray();
            }

            $meta = [];
            foreach ($metaRows as $m) {
                $meta[$m['column_key']] = $m;
            }

            $builder = $this->db->table('leads l');
            $joinCandidateKeys = array_values(array_unique(array_merge(['lead_id'], array_keys($meta))));
            $addedJoins = [];

            if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'vendor v')) {
                $builder->join('vendor v', 'v.id = l.vendor_id', 'left');
                $addedJoins['vendor v'] = true;
            }

            if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'users_list ur')) {
                $builder->join('users ur', 'ur.id = l.rep_id', 'left');
                $addedJoins['users ur'] = true;
                $addedJoins['users_list ur'] = true;
            }

            if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'users_list sr')) {
                $builder->join('users sr', 'sr.id = l.sales_rep_id', 'left');
                $addedJoins['users sr'] = true;
                $addedJoins['users_list sr'] = true;
            }

            $builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
            $addedJoins['tbl_sale_lead sl'] = true;

            foreach ($joinCandidateKeys as $k) {
                $m = $meta[$k] ?? null;
                if (!$m) {
                    continue;
                }

                $joinTable = trim((string) ($m['join_table'] ?? ''));
                $joinCond  = trim((string) ($m['join_condition'] ?? ''));
                if ($joinTable === '' || $joinCond === '' || isset($addedJoins[$joinTable])) {
                    continue;
                }

                $joinType = strtolower(trim((string) ($m['join_type'] ?? 'left'))) ?: 'left';
                $builder->join($joinTable, $joinCond, $joinType);
                $addedJoins[$joinTable] = true;
            }

            (new LeadVisibilityService())->apply($builder, $ctx);
            $this->applyListFilters($builder, $listKey);

            if (!empty($advRules) && !empty($advRules['rules'])) {
                $this->applyAdvancedFilters($builder, $advRules, $meta);
            }

            $this->applyExtraTableFilters($builder);

            $leadRows = $builder
                ->select("
                    l.id AS lead_id,
                    COALESCE(l.feedback, '') AS feedback,
                    COALESCE(l.output, 0) AS output,
                    COALESCE(l.reason, 0) AS reason,
                    CASE
                        WHEN l.feedback = 'Close' AND IFNULL(l.output, 0) = 1 AND IFNULL(l.reason, 0) = 15 THEN 1
                        ELSE 0
                    END AS is_sale_lead
                ", false)
                ->groupBy('l.id, l.feedback, l.output, l.reason')
                ->get()
                ->getResultArray();

            $totals = [
                'total_leads'          => 0,
                'open_leads'           => 0,
                'followup_leads'       => 0,
                'closed_leads'         => 0,
                'closed_qualified'     => 0,
                'closed_not_qualified' => 0,
                'sale_leads'           => 0,
            ];

            foreach ($leadRows as $leadRow) {
                $feedback = trim((string) ($leadRow['feedback'] ?? ''));
                $isSaleLead = (int) ($leadRow['is_sale_lead'] ?? 0) === 1;
                $output = (int) ($leadRow['output'] ?? 0);

                $totals['total_leads']++;
                if ($feedback === 'Open') {
                    $totals['open_leads']++;
                }
                if ($feedback === 'Follow up') {
                    $totals['followup_leads']++;
                }
                if ($feedback === 'Close') {
                    $totals['closed_leads']++;
                    if ($output === 1 && !$isSaleLead) {
                        $totals['closed_qualified']++;
                    }
                    if ($output === 2) {
                        $totals['closed_not_qualified']++;
                    }
                }
                if ($isSaleLead) {
                    $totals['sale_leads']++;
                }
            }

            return $this->response->setJSON([
                'status' => true,
                'mode'   => 'all_leads',
                'totals' => $totals,
                'rows'   => [],
                'total'  => (int) $totals['total_leads'],
            ]);
        }

        $baseKeys = ['lead_id', 'case_status', 'pv_size', 'bty_size', 'sale_date', 'install_date'];
        $metaKeys = $this->collectRequestedMetaKeys($baseKeys, $advRules);
        $metaRows = [];
        if (!empty($metaKeys)) {
            $metaRows = $this->db->table('lead_column_master')
                ->where('is_active', 1)
                ->whereIn('column_key', $metaKeys)
                ->get()
                ->getResultArray();
        }

        $meta = [];
        foreach ($metaRows as $m) {
            $meta[$m['column_key']] = $m;
        }

        $builder = $this->db->table('leads l');
        $joinCandidateKeys = array_values(array_unique(array_merge($baseKeys, array_keys($meta))));
        $addedJoins = [];

        if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'vendor v')) {
            $builder->join('vendor v', 'v.id = l.vendor_id', 'left');
            $addedJoins['vendor v'] = true;
        }

        if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'users_list ur')) {
            $builder->join('users ur', 'ur.id = l.rep_id', 'left');
            $addedJoins['users ur'] = true;
            $addedJoins['users_list ur'] = true;
        }

        if ($this->needsAliasJoin($joinCandidateKeys, $meta, 'users_list sr')) {
            $builder->join('users sr', 'sr.id = l.sales_rep_id', 'left');
            $addedJoins['users sr'] = true;
            $addedJoins['users_list sr'] = true;
        }

        $builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
        $addedJoins['tbl_sale_lead sl'] = true;

        $builder->join(
            '(SELECT lead_id, sid,
                ROUND(SUM(CASE WHEN pid = 1 THEN IFNULL(system_size, 0) ELSE 0 END), 2) AS pv_size,
                ROUND(SUM(CASE WHEN pid = 3 THEN IFNULL(system_size, 0) ELSE 0 END), 2) AS bty_size
            FROM tbl_lead_product_detail
            WHERE pid IN (1, 3)
            GROUP BY lead_id, sid) prod',
            'prod.lead_id = l.id AND prod.sid = sl.selected_system',
            'left',
            false
        );
        $addedJoins['prod'] = true;

        $builder->join('tbl_lead_system_detail lsd', 'lsd.lead_id = l.id AND lsd.sid = sl.selected_system', 'left');
        $addedJoins['tbl_lead_system_detail lsd'] = true;

        foreach ($joinCandidateKeys as $k) {
            $m = $meta[$k] ?? null;
            if (!$m) {
                continue;
            }

            $joinTable = trim((string) ($m['join_table'] ?? ''));
            $joinCond  = trim((string) ($m['join_condition'] ?? ''));

            if ($joinTable === '' || $joinCond === '') {
                continue;
            }
            if (in_array($k, ['ttl_follow_up', 'pv_size', 'bty_size'], true)) {
                continue;
            }
            if (isset($addedJoins[$joinTable])) {
                continue;
            }

            $joinType = strtolower(trim((string) ($m['join_type'] ?? 'left'))) ?: 'left';
            $builder->join($joinTable, $joinCond, $joinType);
            $addedJoins[$joinTable] = true;
        }

        (new LeadVisibilityService())->apply($builder, $ctx);
        $this->applyListFilters($builder, $listKey);

        if (!empty($advRules) && !empty($advRules['rules'])) {
            $this->applyAdvancedFilters($builder, $advRules, $meta);
        }

        $this->applyExtraTableFilters($builder);

        $leadRows = $builder
            ->select("
                l.id AS lead_id,
                COALESCE(sl.status, 0) AS status_id,
                COALESCE(prod.pv_size, 0) AS pv_size,
                COALESCE(prod.bty_size, 0) AS bty_size,
                COALESCE(lsd.no_stc, 0) AS pv_stcs,
                COALESCE(lsd.no_battery_stc, 0) AS bty_stcs,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM tbl_attention ta
                        WHERE ta.lead_id = l.id
                          AND ta.is_active = 1
                    ) THEN 1
                    ELSE 0
                END AS has_active_attention
            ", false)
            ->groupBy('l.id, sl.status, prod.pv_size, prod.bty_size, lsd.no_stc, lsd.no_battery_stc')
            ->get()
            ->getResultArray();

        $allStatuses = $this->db->table('tbl_case_status')
            ->where('status', 1)
            ->orderBy('order_no', 'ASC')
            ->get()
            ->getResultArray();

        $statusMap = [];
        foreach ($allStatuses as $status) {
            $statusMap[(int) $status['id']] = [
                'status_id'   => (int) $status['id'],
                'case_status' => $status['case_status'],
                'color_code'  => $status['color_code'],
                'order_no'    => (int) $status['order_no'],
                'cnt'         => 0,
                'pv_size'     => 0.0,
                'bty_size'    => 0.0,
                'pv_stcs'     => 0,
                'bty_stcs'    => 0,
            ];
        }

        $totals = [
            'total_leads'      => 0,
            'active_attention' => 0,
            'total_pv_kw'      => 0.0,
            'total_bty_kw'     => 0.0,
            'pv_stcs'          => 0,
            'bty_stcs'         => 0,
        ];

        foreach ($leadRows as $leadRow) {
            $statusId     = (int) ($leadRow['status_id'] ?? 0);
            $pvSize       = round((float) ($leadRow['pv_size'] ?? 0), 2);
            $btySize      = round((float) ($leadRow['bty_size'] ?? 0), 2);
            $pvStcs       = (int) round((float) ($leadRow['pv_stcs'] ?? 0));
            $btyStcs      = (int) round((float) ($leadRow['bty_stcs'] ?? 0));
            $hasAttention = (int) ($leadRow['has_active_attention'] ?? 0) === 1;

            $totals['total_leads']++;
            $totals['total_pv_kw'] += $pvSize;
            $totals['total_bty_kw'] += $btySize;
            $totals['pv_stcs'] += $pvStcs;
            $totals['bty_stcs'] += $btyStcs;
            if ($hasAttention) {
                $totals['active_attention']++;
            }

            if (isset($statusMap[$statusId])) {
                $statusMap[$statusId]['cnt']++;
                $statusMap[$statusId]['pv_size'] += $pvSize;
                $statusMap[$statusId]['bty_size'] += $btySize;
                $statusMap[$statusId]['pv_stcs'] += $pvStcs;
                $statusMap[$statusId]['bty_stcs'] += $btyStcs;
            }
        }

        $rows = array_values(array_map(function (array $row) {
            $row['pv_size']  = round((float) $row['pv_size'], 2);
            $row['bty_size'] = round((float) $row['bty_size'], 2);
            return $row;
        }, $statusMap));

        usort($rows, static function (array $a, array $b) {
            return ((int) $a['order_no']) <=> ((int) $b['order_no']);
        });

        $totals['total_pv_kw']  = round((float) $totals['total_pv_kw'], 2);
        $totals['total_bty_kw'] = round((float) $totals['total_bty_kw'], 2);

        return $this->response->setJSON([
            'error'    => 'No',
            'totals'   => $totals,
            'statuses' => $rows,
            'total'    => (int) $totals['total_leads'],
        ]);
    }

    /**
     * GET /leads-saved-view/task-groups
     * Returns groups that have tasks mapped (for superadmin/manager group selector).
     */
    public function taskGroups()
    {
        $rows = $this->db->table('groups g')
            ->select('g.id, g.display_name')
            ->join('tbl_task_master_groups tmg', 'tmg.user_group_id = g.id', 'inner')
            ->join('tbl_task_master tm', 'tm.id = tmg.task_id AND tm.is_active = 1', 'inner')
            ->where('g.status', 1)
            ->groupBy('g.id, g.display_name')
            ->orderBy('g.display_name', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON(['results' => array_map(function ($r) {
            return ['id' => (int) $r['id'], 'text' => $r['display_name']];
        }, $rows)]);
    }

    /**
     * GET /leads-saved-view/tasks-for-group?group_id=11
     * Returns active tasks for a given group.
     */
    public function tasksForGroup()
    {
        $groupId = (int) $this->request->getGet('group_id');

        // Non-admin users can only see tasks for their own group
        $ctx = $this->ctx();
        $isFullAccess = in_array(strtolower($ctx['group_name']), ['superadmin', 'manager']);

        if (!$isFullAccess) {
            $groupId = (int) ($ctx['user_group_id'] ?? 0);
        }

        if ($groupId <= 0) {
            return $this->response->setJSON(['results' => []]);
        }

        $rows = $this->db->table('tbl_task_master tm')
            ->select('tm.id, tm.task_name')
            ->join('tbl_task_master_groups tmg', 'tmg.task_id = tm.id AND tmg.user_group_id = ' . $groupId, 'inner')
            ->where('tm.is_active', 1)
            ->orderBy('tm.sort_order', 'ASC')
            ->orderBy('tm.task_name', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON(['results' => array_map(function ($r) {
            return ['id' => (int) $r['id'], 'text' => $r['task_name']];
        }, $rows)]);
    }

    /**
     * GET /leads-saved-view/active-installers
     * Returns active installers who have sales leads assigned, with their job scheduler URL.
     */
    public function activeInstallers()
    {
        $rows = $this->db->table('tbl_installer i')
            ->select('i.id, i.alias_name, i.unique_url, i.url_status, COUNT(sl.lead_id) AS lead_count', false)
            ->join('tbl_sale_lead sl', 'sl.installer_id = i.id', 'inner')
            ->where('i.status', 1)
            ->whereNotIn('sl.status', [2, 3])
            ->groupBy('i.id, i.alias_name, i.unique_url, i.url_status')
            ->having('COUNT(sl.lead_id) >', 0)
            ->orderBy('i.alias_name', 'ASC')
            ->get()->getResultArray();

        $installers = [];
        foreach ($rows as $r) {
            $hasUrl = !empty($r['unique_url']) && ($r['url_status'] ?? '') === 'active';
            $installers[] = [
                'id'         => (int) $r['id'],
                'name'       => $r['alias_name'],
                'lead_count' => (int) $r['lead_count'],
                'has_url'    => $hasUrl,
                'url'        => $hasUrl ? site_url('job-schedule/' . $r['unique_url']) : '',
            ];
        }

        return $this->response->setJSON(['error' => 'No', 'installers' => $installers]);
    }

    public function remarksPreview(int $leadId)
    {
        if ($leadId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Yes',
                'message' => 'Invalid lead ID.',
            ]);
        }

        $fetchRemarks = function (string $type, bool $selfOnly = false) use ($leadId): array {
            $builder = $this->db->table('tbl_lead_remarks r')
                ->select('r.id, r.remarks, r.added_on, COALESCE(u.alias_name, \'\') AS added_by', false)
                ->join('users_list u', 'u.id = r.added_by', 'left')
                ->where('r.lead_id', $leadId)
                ->where('r.type', $type)
                ->orderBy('r.id', 'DESC');

            if ($selfOnly) {
                $builder->where('r.added_by', (int) user_id());
            }

            $rows = $builder->get()->getResultArray();

            return array_values(array_map(static function (array $row): array {
                $addedOn = trim((string) ($row['added_on'] ?? ''));
                return [
                    'id' => (int) ($row['id'] ?? 0),
                    'remarks' => (string) ($row['remarks'] ?? ''),
                    'added_by' => (string) ($row['added_by'] ?? ''),
                    'added_on' => $addedOn,
                    'added_on_display' => $addedOn !== '' ? datetime_display($addedOn) : '',
                ];
            }, $rows));
        };

        return $this->response->setJSON([
            'error' => 'No',
            'sections' => [
                'remarks_for_all' => $fetchRemarks('remarks_for_all'),
                'self_remarks' => $fetchRemarks('self_remarks', true),
                'ipp_remarks' => $fetchRemarks('ipp_remarks'),
            ],
        ]);
    }
}
