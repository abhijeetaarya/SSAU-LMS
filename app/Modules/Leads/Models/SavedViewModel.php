<?php 

namespace Modules\Leads\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SavedViewModel extends BaseModel
{
    protected $table      	= 'tbl_saved_views';
    protected $primaryKey 	= 'id';
	 protected $returnType  = 'array';

    protected $allowedFields = [
        'user_id', 'owner_user_id', 'module', 'view_name', 'column_keys', 'filter_rules', 'page_length', 'is_default', 'visibility', 'is_locked', 'sort_order', 'created_at','updated_at'
    ];

    protected $useTimestamps 		= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
		parent::initialize();
		
    }
	
	
	/**
     * Get list of views available to a user for a given scope.
     * Used for the "Saved views" dropdown.
     *
     * Rules (you can tweak):
     *  - scope = 'leads'
     *  - AND (created_by = user OR is_global = 1 OR (is_shared = 1 AND same vendor))
     */
    public function getViewsForUser(int $userId, string $module = 'leads'): array
	{
		$builder = $this->builder();

		// Filter by module (leads, tasks, etc.)
		$builder->where('module', $module);

		// Views visible to this user:
		//  - Any PUBLIC view
		//  - Any view where user is the owner (user_id)
		//  - Any view where user is the original owner (owner_user_id)
		$builder->groupStart()
			->where('visibility', 'public')
			->orWhere('user_id', $userId)
			->orWhere('owner_user_id', $userId)
		->groupEnd();

		// Order: default by sort_order then by name
		$builder->orderBy('sort_order', 'ASC')
				->orderBy('view_name', 'ASC');

		return $builder->get()->getResultArray();
	}
	
	
	/**
     * Get a single view row if the user is allowed to access it,
     * otherwise return null.
     *
     * Used by SavedViews::columns() and SavedViews::datatable()
     */
    public function getAccessibleView(int $id, array $ctx, string $module = 'leads'): ?array
	{
		if ($id <= 0) {
			return null;
		}

		$userId   = (int)($ctx['user_id'] ?? 0);
		$group    = (string)($ctx['group_name'] ?? '');
		$roleSlug = strtolower($group);

		// Admin / manager / superadmin: full access within module
		if (in_array($roleSlug, ['superadmin', 'manager', 'admin'], true)) {
			$row = $this->builder()
				->where('id', $id)
				->where('module', $module)
				->get()
				->getRowArray();

			return $row ?: null;
		}

		$db      = $this->db;
		$groupLc = strtolower($group);

		$builder = $this->builder();

		// Base: same id + module
		$builder->where('tbl_saved_views.id', $id)
				->where('tbl_saved_views.module', $module);

		// Join share tables
		$builder->join(
			'saved_view_share_users su',
			'su.view_id = tbl_saved_views.id AND su.user_id = ' . $userId,
			'left',
			false
		);

		$builder->join(
			'saved_view_share_groups sg',
			'sg.view_id = tbl_saved_views.id AND LOWER(sg.group_name) = ' . $db->escape($groupLc),
			'left',
			false
		);

		// Access rules for non-admin:
		//  - owner_user_id = current user
		//  - visibility = 'public'
		//  - visibility = 'shared' and:
		//      - user in saved_view_share_users OR
		//      - group in saved_view_share_groups
		$builder->groupStart()
			// owner
			->where('tbl_saved_views.owner_user_id', $userId)

			// public
			->orWhere('tbl_saved_views.visibility', 'public')

			// shared via user
			->orGroupStart()
				->where('tbl_saved_views.visibility', 'shared')
				->where('su.user_id IS NOT NULL', null, false)
			->groupEnd()

			// shared via group
			->orGroupStart()
				->where('tbl_saved_views.visibility', 'shared')
				->where('sg.group_name IS NOT NULL', null, false)
			->groupEnd()
		->groupEnd();

		$row = $builder->get()->getRowArray();

		return $row ?: null;
	}
	
	/**
     * Helper: save/update a view for a user. (Optional, but handy if you
     * have a "Save View" or "Update View" API.)
     */
    public function saveView(array $data, int $userId): int
    {
        $isUpdate  = !empty($data['id']);
        $viewId    = (int)($data['id'] ?? 0);
        $now       = date('Y-m-d H:i:s');

        $payload = [
            'name'         => $data['name']         ?? 'Untitled view',
            'scope'        => $data['scope']        ?? 'leads',
            'description'  => $data['description']  ?? null,
            'column_keys'  => json_encode($data['column_keys'] ?? []),
            'filter_rules' => isset($data['filter_rules']) ? json_encode($data['filter_rules']) : null,
            'page_length'  => isset($data['page_length']) ? (int)$data['page_length'] : 25,
            'is_global'    => !empty($data['is_global']) ? 1 : 0,
            'is_shared'    => !empty($data['is_shared']) ? 1 : 0,
            'vendor_id'    => $data['vendor_id'] ?? null,
        ];

        if ($isUpdate && $viewId > 0) {
            // Check ownership or admin
            $existing = $this->find($viewId);
            if (!$existing) {
                return 0;
            }

            // Non-admin can only update their own view
            $roleSlug = strtolower((string)($data['role_slug'] ?? ''));
            if ((int)$existing['created_by'] !== $userId
                && !in_array($roleSlug, ['admin', 'manager'], true)
            ) {
                return 0;
            }

            $payload['id']         = $viewId;
            $payload['updated_at'] = $now;

            $this->save($payload);
            return $viewId;
        }

        // New view
        $payload['created_by'] = $userId;
        $payload['created_at'] = $now;

        $this->insert($payload);
        return (int)$this->getInsertID();
    }

    public function canEdit(int $viewId, array $ctx, array $viewRow): bool
    {
        $uid   = (int)($ctx['user_id'] ?? 0);
        $gname = strtolower(trim((string)($ctx['group_name'] ?? '')));

        if ((int)$viewRow['owner_user_id'] === $uid) return true;
        if ((int)($viewRow['is_locked'] ?? 0) === 1) return false;

        $su = $this->db->table('saved_view_share_users')
            ->select('can_edit')
            ->where('view_id', $viewId)
            ->where('user_id', $uid)
            ->get()->getRowArray();

        if ((int)($su['can_edit'] ?? 0) === 1) return true;

        $sg = $this->db->table('saved_view_share_groups')
            ->select('can_edit')
            ->where('view_id', $viewId)
            ->where('LOWER(group_name)', $gname)
            ->get()->getRowArray();

        return (int)($sg['can_edit'] ?? 0) === 1;
    }
	
}
