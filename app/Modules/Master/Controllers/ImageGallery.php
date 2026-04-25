<?php

declare(strict_types=1);

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use Modules\Master\Models\ImageGallery\GalleryFolderModel;
use Modules\Master\Models\ImageGallery\GalleryFolderProductMapModel;
use Modules\Master\Models\ImageGallery\GalleryFolderGroupAclModel;
use Modules\Master\Models\ImageGallery\GalleryFolderUserAclModel;

/**
 * Master Image Gallery (Folder + ACL + Product Mapping)
 *
 * - superadmin + manager => full access
 * - others => only active folders they can view (allow via ACL; deny overrides)
 * - folder edit + enable/disable
 * - remove ACL rules (soft delete: status=0)
 */
class ImageGallery extends BaseController
{
    
    protected GalleryFolderModel $folderModel;
    protected GalleryFolderProductMapModel $mapModel;
    protected GalleryFolderGroupAclModel $groupAclModel;
    protected GalleryFolderUserAclModel $userAclModel;

    public function __construct()
    {
        $this->folderModel   = new GalleryFolderModel($this->db);
        $this->mapModel      = new GalleryFolderProductMapModel($this->db);
        $this->groupAclModel = new GalleryFolderGroupAclModel($this->db);
        $this->userAclModel  = new GalleryFolderUserAclModel($this->db);
    }

    /* ===== Auth helpers ===== */

    private function hasFullAccess(): bool
    {
		if ( auth()->user()->inGroup('superadmin', 'manager')) {
            return true;
        }
        return false;
    }

    private function userId(): int
    {
        return function_exists('user_id') ? (int) user_id() : 0;
    }

    private function requireFullAccess(): void
    {
        if (!$this->hasFullAccess()) {
            throw \CodeIgniter\Exceptions\PageForbiddenException::forPageForbidden('Access denied');
        }
    }

    /* ===== Folders ===== */

    public function folders()
    {
        $isFull = $this->hasFullAccess();
        $uid    = $this->userId();

        $rows = $isFull
            ? $this->folderModel->orderBy('id', 'DESC')->findAll()
            : $this->listAccessibleFolders($uid);

        return view('Modules\Master\Views\image_gallery\folders', array_merge( $this->data, [
            'rows'         => $rows,
            'isFullAccess' => $isFull,
        ]));
    }

   public function createFolder()
	{
		$this->requireFullAccess();

		// For create: all folders can be parent options (UI will render “None” too)
		$folders = $this->folderModel->orderBy('name', 'ASC')->findAll();

		return view('Modules\Master\Views\image_gallery\folder_form', array_merge($this->data, [
			'folder'  => null,
			'folders' => $folders,
		]));
	}

	public function editFolder(int $id)
	{
		$this->requireFullAccess();

		$folder = $this->folderModel->find($id);
		if (!$folder) {
			return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Folder not found.');
		}

		// Exclude self + descendants from parent options to avoid circular tree
		$excludeIds = [$id];
		$excludeIds = array_merge($excludeIds, $this->getDescendantFolderIds($id));

		$folders = $this->folderModel
			->whereNotIn('id', array_unique($excludeIds))
			->orderBy('name', 'ASC')
			->findAll();

		return view('Modules\Master\Views\image_gallery\folder_form', array_merge($this->data, [
			'folder'  => $folder,
			'folders' => $folders,
		]));
	}
	
	/**
	 * Collect all descendant folder IDs (children, grand-children, etc.)
	 * to prevent selecting any descendant as a parent (cycle).
	 */
	protected function getDescendantFolderIds(int $folderId, int $depthLimit = 25): array
	{
		$out = [];
		$seen = [];
		$queue = [$folderId];
		$depth = 0;

		while (!empty($queue) && $depth < $depthLimit) {
			$current = array_shift($queue);
			if (isset($seen[$current])) {
				continue;
			}
			$seen[$current] = true;

			$children = $this->folderModel
				->select('id')
				->where('parent_id', $current)
				->findAll();

			foreach ($children as $ch) {
				$cid = (int)($ch['id'] ?? 0);
				if ($cid > 0 && !isset($seen[$cid])) {
					$out[] = $cid;
					$queue[] = $cid;
				}
			}

			$depth++;
		}

		return $out;
	}

    public function saveFolder()
	{
		$this->requireFullAccess();

		$id = (int)($this->request->getPost('id') ?? 0);

		// parent_id: allow null (empty option)
		$parentRaw = $this->request->getPost('parent_id');
		$parentId  = ($parentRaw === '' || $parentRaw === null) ? null : (int)$parentRaw;

		// inherit_acl checkbox: unchecked => 0
		$inheritAcl = $this->request->getPost('inherit_acl') ? 1 : 0;

		$name        = trim((string)$this->request->getPost('name'));
		$description = trim((string)$this->request->getPost('description'));
		$dependency  = (string)($this->request->getPost('dependency_mode') ?? 'none');
		$status      = (int)($this->request->getPost('status') ?? 1);

		// Basic validation
		if ($name === '') {
			return redirect()->back()->withInput()->with('msg', 'Folder name is required.');
		}

		if (!in_array($dependency, ['none', 'any', 'all'], true)) {
			$dependency = 'none';
		}

		$status = ($status === 1) ? 1 : 0;

		// Validate parent folder if provided
		if ($parentId !== null) {
			$parent = $this->folderModel->find($parentId);
			if (!$parent) {
				return redirect()->back()->withInput()->with('msg', 'Selected parent folder does not exist.');
			}
		}

		// Prevent self-parenting & cycles (edit mode)
		if ($id > 0) {
			if ($parentId !== null && $parentId === $id) {
				return redirect()->back()->withInput()->with('msg', 'A folder cannot be its own parent.');
			}

			if ($parentId !== null) {
				// If parent is any descendant, it creates a cycle
				$desc = $this->getDescendantFolderIds($id);
				if (in_array($parentId, $desc, true)) {
					return redirect()->back()->withInput()->with('msg', 'Invalid parent: cannot move folder under its own subfolder.');
				}
			}
		}

		$data = [
			'parent_id'       => $parentId,
			'inherit_acl'     => $inheritAcl,
			'name'            => $name,
			'description'     => $description,
			'dependency_mode' => $dependency,
			'status'          => $status,
		];

		if ($id > 0) {
			// Optional: keep audit columns if your table has them
			if ($this->folderModel->allowedFields && in_array('updated_by', $this->folderModel->allowedFields, true)) {
				$data['updated_by'] = $this->userId();
			}
			if ($this->folderModel->allowedFields && in_array('updated_at', $this->folderModel->allowedFields, true)) {
				$data['updated_at'] = date('Y-m-d H:i:s');
			}

			$this->folderModel->update($id, $data);
			return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Folder updated.');
		}

		$data['created_by'] = $this->userId();
		$data['created_at'] = date('Y-m-d H:i:s');

		$newId = $this->folderModel->insert($data, true);

		return redirect()
			->to(site_url('master/image-gallery/folders'))
			->with('msg', 'Folder created (#' . (int)$newId . ').');
	}

    public function toggleFolderStatus(int $id)
	{
		$this->requireFullAccess();

		// Recommended: status change should be POST
		if (strtoupper((string)$this->request->getMethod()) !== 'POST') {
			return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Invalid request.');
		}

		$folder = $this->folderModel->find($id);
		if (!$folder) {
			return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Folder not found.');
		}

		$newStatus = ((int)($folder['status'] ?? 0) === 1) ? 0 : 1;

		$data = ['status' => $newStatus];

		// Optional audit columns (only if exist in allowedFields)
		if (is_array($this->folderModel->allowedFields ?? null)) {
			if (in_array('updated_by', $this->folderModel->allowedFields, true)) {
				$data['updated_by'] = $this->userId();
			}
			if (in_array('updated_at', $this->folderModel->allowedFields, true)) {
				$data['updated_at'] = date('Y-m-d H:i:s');
			}
		}

		$this->folderModel->update($id, $data);

		return redirect()
			->to(site_url('master/image-gallery/folders'))
			->with('msg', $newStatus ? 'Folder enabled.' : 'Folder disabled.');
	}

    /* ===== Products mapping ===== */

    public function products(int $folderId)
    {
        $folder = $this->folderModel->find($folderId);
        if (!$folder) {
            return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Folder not found.');
        }

        $products  = $this->loadProducts();
        $mappedIds = $this->mapModel->where(['folder_id' => $folderId, 'status' => 1])->findColumn('pid') ?? [];
        $mappedIds = array_map('intval', $mappedIds);

        return view('Modules\Master\Views\image_gallery\folder_products', array_merge( $this->data,[
            'folder'       => $folder,
            'products'     => $products,
            'mappedIds'    => $mappedIds,
            'isFullAccess' => $this->hasFullAccess(),
        ]));
    }

    public function saveProducts(int $folderId)
    {
        $this->requireFullAccess();

        $folder = $this->folderModel->find($folderId);
        if (!$folder) {
            return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Folder not found.');
        }

        $pids = $this->request->getPost('pids');
        $pids = is_array($pids) ? array_values(array_unique(array_map('intval', $pids))) : [];

        // Soft-disable previous mappings, then enable selected
        $this->mapModel->where('folder_id', $folderId)->set(['status' => 0])->update();

        foreach ($pids as $pid) {
            if ($pid <= 0) continue;

            $row = $this->mapModel->where(['folder_id' => $folderId, 'pid' => $pid])->first();
            if ($row) {
                $this->mapModel->update((int)$row['id'], ['status' => 1]);
            } else {
                $this->mapModel->insert(['folder_id' => $folderId, 'pid' => $pid, 'status' => 1]);
            }
        }

        return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/products'))->with('msg', 'Product mapping saved.');
    }

    /* ===== ACL ===== */

    public function acl(int $folderId)
	{
		$this->requireFullAccess();

		$folder = $this->folderModel->find($folderId);
		if (!$folder) {
			return redirect()->to(site_url('master/image-gallery/folders'))->with('msg', 'Folder not found.');
		}

		$groups = $this->loadGroups(); // expects id, display_name
		$users  = $this->loadUsers();  // expects id, alias_name, email

		// Build lookups for fast mapping
		$groupMap = [];
		foreach ((array)$groups as $g) {
			$gid = (int)($g['id'] ?? 0);
			if ($gid > 0) $groupMap[$gid] = (string)($g['display_name'] ?? ('Group #' . $gid));
		}

		$userMap = [];
		foreach ((array)$users as $u) {
			$uid = (int)($u['id'] ?? 0);
			if ($uid > 0) {
				$alias = trim((string)($u['alias_name'] ?? ''));
				$email = trim((string)($u['email'] ?? ''));
				$label = $alias !== '' ? $alias : ('User #' . $uid);
				if ($email !== '') $label .= ' — ' . $email;
				$userMap[$uid] = $label;
			}
		}

		$groupRows = $this->groupAclModel
			->where(['folder_id' => $folderId, 'status' => 1])
			->orderBy('id', 'DESC')
			->findAll();

		foreach ($groupRows as &$r) {
			$gid = (int)($r['group_id'] ?? 0);
			$r['group_name'] = $groupMap[$gid] ?? ('Group #' . $gid);
		}
		unset($r);

		$userRows = $this->userAclModel
			->where(['folder_id' => $folderId, 'status' => 1])
			->orderBy('id', 'DESC')
			->findAll();

		foreach ($userRows as &$r) {
			$uid = (int)($r['user_id'] ?? 0);
			$r['user_name'] = $userMap[$uid] ?? ('User #' . $uid);
		}
		unset($r);

		return view('Modules\Master\Views\image_gallery\acl', array_merge($this->data, [
			'folder'    => $folder,
			'groups'    => $groups,
			'users'     => $users,
			'groupRows' => $groupRows,
			'userRows'  => $userRows,
		]));
	}

    public function saveGroupAcl(int $folderId)
    {
        $this->requireFullAccess();

        $groupIds = $this->request->getPost('group_ids');
        $groupIds = is_array($groupIds) ? array_values(array_unique(array_map('intval', $groupIds))) : [];

        $mode = (string)($this->request->getPost('mode') ?? 'allow');
        if (!in_array($mode, ['allow','deny'], true)) $mode = 'allow';

        $flags = [
            'can_view'     => (int)($this->request->getPost('can_view') ?? 0),
            'can_upload'   => (int)($this->request->getPost('can_upload') ?? 0),
            'can_download' => (int)($this->request->getPost('can_download') ?? 0),
            'can_delete'   => (int)($this->request->getPost('can_delete') ?? 0),
        ];

        foreach ($groupIds as $gid) {
            if ($gid <= 0) continue;

            $row = $this->groupAclModel->where(['folder_id' => $folderId, 'group_id' => $gid])->first();
            $data = [
                'folder_id'    => $folderId,
                'group_id'     => $gid,
                'can_view'     => ($mode === 'allow' && $flags['can_view']) ? 1 : 0,
                'can_upload'   => ($mode === 'allow' && $flags['can_upload']) ? 1 : 0,
                'can_download' => ($mode === 'allow' && $flags['can_download']) ? 1 : 0,
                'can_delete'   => ($mode === 'allow' && $flags['can_delete']) ? 1 : 0,
                'status'       => 1,
            ];

            if ($row) {
                $this->groupAclModel->update((int)$row['id'], $data);
            } else {
                $this->groupAclModel->insert($data);
            }
        }

        return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'Group ACL saved.');
    }

    public function saveUserAcl(int $folderId)
    {
        $this->requireFullAccess();

        $userIds = $this->request->getPost('user_ids');
        $userIds = is_array($userIds) ? array_values(array_unique(array_map('intval', $userIds))) : [];

        $mode = (string)($this->request->getPost('mode') ?? 'allow');
        if (!in_array($mode, ['allow','deny'], true)) $mode = 'allow';

        $flags = [
            'can_view'     => (int)($this->request->getPost('can_view') ?? 0),
            'can_upload'   => (int)($this->request->getPost('can_upload') ?? 0),
            'can_download' => (int)($this->request->getPost('can_download') ?? 0),
            'can_delete'   => (int)($this->request->getPost('can_delete') ?? 0),
        ];

        foreach ($userIds as $uid) {
            if ($uid <= 0) continue;

            $row = $this->userAclModel->where(['folder_id' => $folderId, 'user_id' => $uid])->first();
            $data = [
                'folder_id'    => $folderId,
                'user_id'      => $uid,
                'can_view'     => ($mode === 'allow' && $flags['can_view']) ? 1 : 0,
                'can_upload'   => ($mode === 'allow' && $flags['can_upload']) ? 1 : 0,
                'can_download' => ($mode === 'allow' && $flags['can_download']) ? 1 : 0,
                'can_delete'   => ($mode === 'allow' && $flags['can_delete']) ? 1 : 0,
                'status'       => 1,
            ];

            if ($row) {
                $this->userAclModel->update((int)$row['id'], $data);
            } else {
                $this->userAclModel->insert($data);
            }
        }

        return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'User ACL saved.');
    }

    public function deleteGroupAcl(int $folderId, int $aclId)
	{
		$this->requireFullAccess();

		if (strtoupper((string)$this->request->getMethod()) !== 'POST') {
			return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'Invalid request.');
		}

		$row = $this->groupAclModel->where(['id' => $aclId, 'folder_id' => $folderId])->first();
		if (!$row) {
			return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'ACL row not found.');
		}

		$this->groupAclModel->update($aclId, ['status' => 0]);

		return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'Group access removed.');
	}

    public function deleteUserAcl(int $folderId, int $aclId)
	{
		$this->requireFullAccess();

		if (strtoupper((string)$this->request->getMethod()) !== 'POST') {
			return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'Invalid request.');
		}

		$row = $this->userAclModel->where(['id' => $aclId, 'folder_id' => $folderId])->first();
		if (!$row) {
			return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'ACL row not found.');
		}

		$this->userAclModel->update($aclId, ['status' => 0]);

		return redirect()->to(site_url('master/image-gallery/folder/'.$folderId.'/acl'))->with('msg', 'User access removed.');
	}

    /* ===== Internal: accessible folders for non-full users ===== */

    private function listAccessibleFolders(int $userId): array
    {
        if ($userId <= 0) return [];

        $folders = $this->folderModel->where('status', 1)->orderBy('id','DESC')->findAll();
        if (!$folders) return [];

        // Resolve user's group slugs (Shield)
        $groupSlugs = [];
        if ($this->db->tableExists('auth_groups_users')) {
            $rows = $this->db->table('auth_groups_users')->select('group')->where('user_id', $userId)->get()->getResultArray();
            foreach ($rows as $r) {
                $g = (string)($r['group'] ?? '');
                if ($g !== '') $groupSlugs[] = $g;
            }
            $groupSlugs = array_values(array_unique($groupSlugs));
        }

        $groupIds = $this->resolveGroupIds($groupSlugs);

        $out = [];
        foreach ($folders as $f) {
            if ($this->canViewFolder((int)$f['id'], $userId, $groupIds)) $out[] = $f;
        }
        return $out;
    }

    private function resolveGroupIds(array $groupSlugs): array
    {
        if (!$groupSlugs) return [];
        if (!$this->db->tableExists('auth_groups')) return [];

        $rows = $this->db->table('auth_groups')->select('id')->whereIn('name', $groupSlugs)->get()->getResultArray();
        $ids = [];
        foreach ($rows as $r) $ids[] = (int)$r['id'];
        return array_values(array_unique(array_filter($ids)));
    }

    private function canViewFolder(int $folderId, int $userId, array $groupIds): bool
    {
        // User deny overrides
        $denyUser = $this->userAclModel->where(['folder_id'=>$folderId,'user_id'=>$userId,'status'=>1,'can_view'=>0])->countAllResults() > 0;
        if ($denyUser) return false;

        $allowUser = $this->userAclModel->where(['folder_id'=>$folderId,'user_id'=>$userId,'status'=>1,'can_view'=>1])->countAllResults() > 0;
        if ($allowUser) return true;

        if ($groupIds) {
            $denyGroup = $this->groupAclModel->where('folder_id',$folderId)->whereIn('group_id',$groupIds)->where('status',1)->where('can_view',0)->countAllResults() > 0;
            if ($denyGroup) return false;

            $allowGroup = $this->groupAclModel->where('folder_id',$folderId)->whereIn('group_id',$groupIds)->where('status',1)->where('can_view',1)->countAllResults() > 0;
            if ($allowGroup) return true;
        }

        return false;
    }

    /* ===== Data loaders ===== */

    private function loadGroups(): array
    {
        if ($this->db->tableExists('groups')) {
            return $this->db->table('groups')->select('id,display_name ,description')->orderBy('display_name','ASC')->get()->getResultArray();
        }
        return [];
    }

    private function loadUsers(): array
    {
        if ($this->db->tableExists('users_list')) {
            return $this->db->table('users_list')->select('id, alias_name,email')->orderBy('alias_name','ASC')->limit(2000)->get()->getResultArray();
        }
        return [];
    }

    private function loadProducts(): array
    {
        $candidates = [
            ['table'=>'tbl_product',   'id'=>'id', 'label'=>'name'],
        ];

        foreach ($candidates as $c) {
            if ($this->db->tableExists($c['table'])) {
                return $this->db->table($c['table'])
                    ->select($c['id'].' as id, '.$c['label'].' as name')
                    ->orderBy($c['label'], 'ASC')
                    ->get()->getResultArray();
            }
        }

        return [];
    }
}
