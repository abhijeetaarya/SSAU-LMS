<?php
namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Resolution order:
 * 1) privileged groups => full
 * 2) user override deny => none
 * 3) user override allow => take user flags
 * 4) group ACL => OR merge
 */
class GalleryAccessService
{
    protected BaseConnection $db;

    /** Put your privileged group ids here (SuperAdmin/Manager etc.) */
    protected array $privilegedGroups = [1];

    public function __construct(BaseConnection $db) { $this->db = $db; }

    public function folderPerm(int $folderId, int $userId, array $groupIds, int $depth = 0): array
	{
		// Prevent infinite loops if bad data
		if ($depth > 5) {
			return ['view'=>false,'upload'=>false,'download'=>false,'delete'=>false,'source'=>'depth_limit'];
		}

		// 1) privileged groups => full access
		foreach ($groupIds as $gid) {
			if (in_array((int)$gid, $this->privilegedGroups, true)) {
				return ['view'=>true,'upload'=>true,'download'=>true,'delete'=>true,'source'=>'privileged'];
			}
		}

		// read folder meta (parent + inherit)
		$folderRow = $this->db->table('tbl_gallery_folder')
			->select('id,parent_id,inherit_acl,status')
			->where('id', $folderId)
			->get()->getRowArray();

		if (!$folderRow || (int)$folderRow['status'] !== 1) {
			return ['view'=>false,'upload'=>false,'download'=>false,'delete'=>false,'source'=>'folder_inactive'];
		}

		$parentId   = (int)($folderRow['parent_id'] ?? 0);
		$inheritAcl = ((int)($folderRow['inherit_acl'] ?? 0) === 1);

		// 2) user override (deny blocks all)
		$userRow = $this->db->table('tbl_gallery_folder_user_acl')
			->where(['folder_id'=>$folderId,'user_id'=>$userId,'status'=>1])
			->get()->getRowArray();

		if ($userRow) {
			$mode = (string)($userRow['mode'] ?? 'allow');
			if ($mode === 'deny') {
				return ['view'=>false,'upload'=>false,'download'=>false,'delete'=>false,'source'=>'user_deny'];
			}

			// allow row exists: use it (no inheritance needed)
			return [
				'view'     => ((int)($userRow['can_view'] ?? 0) === 1),
				'upload'   => ((int)($userRow['can_upload'] ?? 0) === 1),
				'download' => ((int)($userRow['can_download'] ?? 0) === 1),
				'delete'   => ((int)($userRow['can_delete'] ?? 0) === 1),
				'source'   => 'user_allow'
			];
		}

		// 3) group ACL merge (OR across groups)
		$perm = ['view'=>false,'upload'=>false,'download'=>false,'delete'=>false,'source'=>'group_acl'];

		$hasAnyGroupRule = false;

		if (!empty($groupIds)) {
			$rows = $this->db->table('tbl_gallery_folder_group_acl')
				->where('folder_id', $folderId)
				->whereIn('group_id', $groupIds)
				->where('status', 1)
				->get()->getResultArray();

			if ($rows) $hasAnyGroupRule = true;

			foreach ($rows as $r) {
				$perm['view']     = $perm['view']     || ((int)$r['can_view'] === 1);
				$perm['upload']   = $perm['upload']   || ((int)$r['can_upload'] === 1);
				$perm['download'] = $perm['download'] || ((int)$r['can_download'] === 1);
				$perm['delete']   = $perm['delete']   || ((int)$r['can_delete'] === 1);
			}
		}

		// If ANY permission granted on current folder, return immediately
		if ($perm['view'] || $perm['upload'] || $perm['download'] || $perm['delete']) {
			return $perm;
		}

		// If folder has explicit group rule rows but all are 0 -> it means admin intended no access
		// So do not inherit.
		if ($hasAnyGroupRule) {
			$perm['source'] = 'group_acl_explicit_none';
			return $perm;
		}

		// 4) Inherit from parent ONLY if enabled and parent exists
		if ($inheritAcl && $parentId > 0) {
			$p = $this->folderPerm($parentId, $userId, $groupIds, $depth + 1);
			$p['source'] = 'inherited_from_parent:' . ($p['source'] ?? 'parent');
			return $p;
		}

		return $perm;
	}

    public function canView(int $folderId, int $userId, array $groupIds): bool
    { return $this->folderPerm($folderId,$userId,$groupIds)['view'] === true; }

    public function canUpload(int $folderId, int $userId, array $groupIds): bool
    { return $this->folderPerm($folderId,$userId,$groupIds)['upload'] === true; }

    public function canDownload(int $folderId, int $userId, array $groupIds): bool
    { return $this->folderPerm($folderId,$userId,$groupIds)['download'] === true; }

    public function canDelete(int $folderId, int $userId, array $groupIds): bool
    { return $this->folderPerm($folderId,$userId,$groupIds)['delete'] === true; }
}
