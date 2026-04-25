<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * DocAccessService
 *
 * Resolve effective permissions for a document category.
 *
 * Resolution order:
 * 1) privileged roles (superadmin/manager) => full access
 * 2) user override (deny) => block everything
 * 3) user override (allow) => take user flags
 * 4) group ACL => OR-merge all matching group rows
 * 5) default => no access
 *
 * Tables used:
 * - auth_groups_users (Shield)
 * - tbl_doc_cat_group_acl
 * - tbl_doc_cat_user_acl
 */
class DocAccessService
{
    protected BaseConnection $db;

    /** @var string[] groups with full access */
    protected array $fullAccessRoles = ['superadmin', 'manager'];

    /** @var array<int, string[]> cached user groups keyed by userId */
    protected array $groupsCache = [];

    /** @var array<string, array> cached category perms keyed by "catId:userId" */
    protected array $permCache = [];

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /** @return string[] */
    public function userGroups(int $userId): array
    {
        if ($userId <= 0) return [];

        if (isset($this->groupsCache[$userId])) {
            return $this->groupsCache[$userId];
        }

        $rows = $this->db->table('auth_groups_users')
            ->select('`group`')
            ->where('user_id', $userId)
            ->get()->getResultArray();

        $this->groupsCache[$userId] = array_values(array_filter(array_map(
            static fn($r) => (string)($r['group'] ?? ''),
            $rows
        )));

        return $this->groupsCache[$userId];
    }

    /**
     * Bulk-load permissions for all given categories + user in 2 queries.
     * Results are cached so subsequent canView/canUpload/canDelete are free.
     *
     * @param int[] $catIds
     */
    public function preloadPermissions(array $catIds, int $userId): void
    {
        if (empty($catIds) || $userId <= 0) return;

        $groups = $this->userGroups($userId);

        // Check privileged — if yes, cache all as full access and return
        foreach ($groups as $g) {
            if (in_array($g, $this->fullAccessRoles, true)) {
                foreach ($catIds as $catId) {
                    $this->permCache[$catId . ':' . $userId] = [
                        'view' => true, 'upload' => true, 'delete' => true,
                        'source' => 'privileged_role', 'groups' => $groups,
                    ];
                }
                return;
            }
        }

        // Batch load user overrides
        $userAcls = [];
        $rows = $this->db->table('tbl_doc_cat_user_acl')
            ->select('cat_id, mode, can_view, can_upload, can_delete')
            ->where('user_id', $userId)
            ->where('status', 1)
            ->whereIn('cat_id', $catIds)
            ->get()->getResultArray();
        foreach ($rows as $r) {
            $userAcls[(int)$r['cat_id']] = $r;
        }

        // Batch load group ACLs
        $groupAcls = [];
        if (!empty($groups)) {
            $rows = $this->db->table('tbl_doc_cat_group_acl')
                ->select('cat_id, can_view, can_upload, can_delete')
                ->whereIn('cat_id', $catIds)
                ->whereIn('`group`', $groups)
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $cid = (int)$r['cat_id'];
                if (!isset($groupAcls[$cid])) {
                    $groupAcls[$cid] = ['view' => false, 'upload' => false, 'delete' => false];
                }
                if ((int)($r['can_view'] ?? 0) === 1)   $groupAcls[$cid]['view'] = true;
                if ((int)($r['can_upload'] ?? 0) === 1) $groupAcls[$cid]['upload'] = true;
                if ((int)($r['can_delete'] ?? 0) === 1) $groupAcls[$cid]['delete'] = true;
            }
        }

        // Resolve each catId
        foreach ($catIds as $catId) {
            $key = $catId . ':' . $userId;
            if (isset($this->permCache[$key])) continue;

            // User override
            if (isset($userAcls[$catId])) {
                $uRow = $userAcls[$catId];
                if (($uRow['mode'] ?? 'allow') === 'deny') {
                    $this->permCache[$key] = [
                        'view' => false, 'upload' => false, 'delete' => false,
                        'source' => 'user_deny', 'groups' => $groups,
                    ];
                    continue;
                }
                $this->permCache[$key] = [
                    'view'   => ((int)($uRow['can_view'] ?? 0) === 1),
                    'upload' => ((int)($uRow['can_upload'] ?? 0) === 1),
                    'delete' => ((int)($uRow['can_delete'] ?? 0) === 1),
                    'source' => 'user_allow', 'groups' => $groups,
                ];
                continue;
            }

            // Group ACL
            if (isset($groupAcls[$catId])) {
                $g = $groupAcls[$catId];
                $this->permCache[$key] = [
                    'view' => $g['view'], 'upload' => $g['upload'], 'delete' => $g['delete'],
                    'source' => 'group_acl', 'groups' => $groups,
                ];
                continue;
            }

            // Default: no access
            $this->permCache[$key] = [
                'view' => false, 'upload' => false, 'delete' => false,
                'source' => 'default', 'groups' => $groups,
            ];
        }
    }

    /**
     * Get effective permission for (cat_id, user_id)
     *
     * @return array{view:bool,upload:bool,delete:bool,source:string,groups:array}
     */
    public function categoryPerm(int $catId, int $userId): array
    {
        $key = $catId . ':' . $userId;
        if (isset($this->permCache[$key])) {
            return $this->permCache[$key];
        }

        // Single-category fallback (still caches result)
        $this->preloadPermissions([$catId], $userId);
        return $this->permCache[$key];
    }

    public function canView(int $catId, int $userId): bool
    {
        return $this->categoryPerm($catId, $userId)['view'] === true;
    }

    public function canUpload(int $catId, int $userId): bool
    {
        return $this->categoryPerm($catId, $userId)['upload'] === true;
    }

    public function canDelete(int $catId, int $userId): bool
    {
        return $this->categoryPerm($catId, $userId)['delete'] === true;
    }
}
