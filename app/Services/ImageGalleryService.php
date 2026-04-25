<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use App\Services\S3Service;

class ImageGalleryService
{
    protected BaseConnection $db;

    protected string $tFolder   = 'tbl_gallery_folder';
    protected string $tMap      = 'tbl_gallery_folder_product_map';
    protected string $tAclGroup = 'tbl_gallery_folder_group_acl';
    protected string $tAclUser  = 'tbl_gallery_folder_user_acl';
    protected string $tImage    = 'tbl_gallery_image';
    protected string $tLeadProd = 'tbl_lead_product_detail';

    /** @var \App\Services\S3Service */
    protected $s3;

    // ---- Upload controls (tune as needed)
    protected int $maxFilesPerRequest = 20;
    protected int $maxFileSizeBytes   = 10_485_760; // 10 MB

    // Align with frontend: jpg, jpeg, png, svg, webp (and optionally gif)
    protected array $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;

        $this->s3 = service('s3');
    }

    /**
     * Decide effective SID:
     * - If provided sid > 0 -> use it
     * - Else try tbl_sale_lead.selected_system
     * - Else fallback: MAX(tbl_lead_product_detail.sid)
     * - Else 0 (lead-level)
     */
    public function effectiveSid(?int $sid, int $leadId): int
    {
        if ($sid !== null && (int) $sid > 0) return (int) $sid;

        // Try tbl_sale_lead.selected_system
        try {
            $row = $this->db->table('tbl_sale_lead')
                ->select('selected_system')
                ->where('lead_id', $leadId)
                ->get()->getRowArray();

            $s = (int)($row['selected_system'] ?? 0);
            if ($s > 0) return $s;
        } catch (\Throwable $e) {
            // ignore
        }

        // Fallback: latest sid from lead product detail
        try {
            $row = $this->db->table($this->tLeadProd)
                ->select('MAX(sid) AS sid')
                ->where('lead_id', $leadId)
                ->get()->getRowArray();

            $s = (int)($row['sid'] ?? 0);
            return $s > 0 ? $s : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function listFoldersForLead(int $leadId, int $sid, int $userId, array $groupIds): array
    {
        $folders = $this->db->table($this->tFolder)
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $out = [];

        foreach ($folders as $f) {
            $fid = (int)($f['id'] ?? 0);
            if ($fid <= 0) continue;

            // Dependency check
            if (!$this->passesDependency($fid, (string)($f['dependency_mode'] ?? 'none'), $leadId, $sid)) {
                continue;
            }

            // ACL check
            $perm = $this->resolveFolderPerm($fid, $userId, $groupIds);
            if (empty($perm['view'])) continue;

            $f['_perm'] = $perm;
            $out[] = $f;
        }

        return $out;
    }

    /**
     * Returns:
     *  - folder info
     *  - perm (view/upload/download/delete)
     *  - rows with: id, s3_key, file_name, mime, file_size, created_at, created_on, uploaded_by, user_name
     */
    public function listImages(int $folderId, int $userId, array $groupIds, int $leadId, int $sid): array
    {
        $folder = $this->db->table($this->tFolder)->where('id', $folderId)->get()->getRowArray();
        if (!$folder || (int)($folder['status'] ?? 0) !== 1) {
            return ['error' => 'Yes', 'msg' => 'Folder not found or disabled'];
        }

        if (!$this->passesDependency($folderId, (string)($folder['dependency_mode'] ?? 'none'), $leadId, $sid)) {
            return ['error' => 'Yes', 'msg' => 'Folder not available for this system'];
        }

        $perm = $this->resolveFolderPerm($folderId, $userId, $groupIds);
        if (empty($perm['view'])) {
            return ['error' => 'Yes', 'msg' => 'Access denied'];
        }

        // Base query
        $imgQ = $this->db->table($this->tImage . ' gi')
            ->select('gi.*, gf.name as folder_name')
            ->join($this->tFolder.' gf', 'gf.id = gi.folder_id')
            ->where([
                'gi.folder_id' => $folderId,
                'gi.lead_id'   => $leadId,
                'gi.status'    => 1,
            ]);

        // Lead-level images store sid as NULL (not 0)
        if ($sid > 0) {
            $imgQ->where('gi.sid', $sid);
        } else {
            $imgQ->where('gi.sid IS NULL', null, false);
        }

        // Optional: join for uploaded_by name (works if users_detail exists)
        // If your user table differs, adjust these joins/columns.
        try {
            $tables = $this->db->listTables();
            if (in_array('users_list', $tables, true)) {
                $imgQ->select("ud.alias_name AS uploaded_by", false)
                     ->join('users_list ud', 'ud.id = gi.added_by', 'left');
            } else {
                $imgQ->select("gi.added_by AS uploaded_by", false);
            }
        } catch (\Throwable $e) {
            $imgQ->select("gi.added_by AS uploaded_by", false);
        }

        $rows = $imgQ->orderBy('gi.id', 'DESC')->get()->getResultArray();

        // Add created_on for your view
        foreach ($rows as &$r) {
            $r['created_on'] = datetime_display($r['created_at']);
            $r['user_name']  = (string)($r['uploaded_by'] ?? '');
        }
        unset($r);

        return ['error' => 'No', 'folder' => $folder, 'rows' => $rows, 'perm' => $perm];
    }

    public function uploadImages(int $folderId, int $userId, array $groupIds, array $files, int $leadId, int $sid): array
	{
		$perm = $this->resolveFolderPerm($folderId, $userId, $groupIds);
		if (empty($perm['upload'])) return ['error' => 'Yes', 'msg' => 'Upload not allowed'];

		$folder = $this->db->table($this->tFolder)->where('id', $folderId)->get()->getRowArray();
		if (!$folder || (int)($folder['status'] ?? 0) !== 1) return ['error' => 'Yes', 'msg' => 'Folder not found'];

		// block upload if folder dependency doesn’t pass
		if (!$this->passesDependency($folderId, (string)($folder['dependency_mode'] ?? 'none'), $leadId, $sid)) {
			return ['error' => 'Yes', 'msg' => 'Folder not available for this system'];
		}

		// Normalize files
		$norm = [];
		foreach ($files as $f) {
			if ($f instanceof UploadedFile) $norm[] = $f;
		}

		if (empty($norm)) return ['error' => 'Yes', 'msg' => 'No valid files received'];

		if (count($norm) > $this->maxFilesPerRequest) {
			return ['error' => 'Yes', 'msg' => 'Too many files. Max '.$this->maxFilesPerRequest.' allowed.'];
		}

		$saved  = 0;
		$errors = [];

		// S3 path
		$uploadFolder = 'uploads/document/' . $leadId . '/images/' . $folderId;

		foreach ($norm as $file) {
			if (!$file->isValid()) {
				$errors[] = $file->getErrorString();
				continue;
			}

			$size = (int) $file->getSize();
			if ($size <= 0) {
				$errors[] = 'Empty file: ' . ($file->getClientName() ?? 'file');
				continue;
			}
			if ($size > $this->maxFileSizeBytes) {
				$errors[] = 'File too large: ' . ($file->getClientName() ?? 'file');
				continue;
			}

			$ext = strtolower($file->getClientExtension() ?: '');
			if (!in_array($ext, $this->allowedExt, true)) {
				$errors[] = 'Invalid file type: ' . ($file->getClientName() ?? 'file');
				continue;
			}

			$tmpPath  = $file->getTempName();
			$origName = (string) $file->getClientName();
			$mime     = (string) $file->getClientMimeType();

			$safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $origName);
			if (!$safeName) $safeName = 'image.' . $ext;

			try {
				$rand  = bin2hex(random_bytes(6));
				$s3Key = trim($uploadFolder, '/') . '/' . $rand . '_' . $safeName;

				$up = $this->s3->upload_file_aws_s3([
					'file'          => $tmpPath,
					'upload_folder' => $uploadFolder,
					's3_key'        => $s3Key,
					'contentType'   => $mime,
				]);

				if (($up['error'] ?? 'Yes') === 'Yes') {
					$errors[] = 'S3 upload failed: ' . $origName . ' (' . ($up['message'] ?? 'Unknown S3 error') . ')';
					continue;
				}

				$keySaved = (string)($up['key'] ?? $s3Key);
				if ($keySaved === '') {
					$errors[] = 'S3 upload failed: missing key for ' . $origName;
					continue;
				}

				// Build public URL
				$fileUrl = '';

				if (!empty($up['url'])) {
					$fileUrl = (string)$up['url'];
				} else if (method_exists($this->s3, 'publicUrl')) {
					$fileUrl = (string)$this->s3->publicUrl($keySaved);
				} else if (method_exists($this->s3, 'getObjectUrl')) {
					$fileUrl = (string)$this->s3->getObjectUrl($keySaved);
				} else {
					$base = (string)(getenv('S3_PUBLIC_BASE_URL') ?: '');
					if ($base !== '') {
						$fileUrl = rtrim($base, '/') . '/' . ltrim($keySaved, '/');
					}
				}

				// ✅ DB insert (capture errors)
				$data = [
					'folder_id'  => $folderId,
					'lead_id'    => $leadId,
					'sid'        => ($sid > 0 ? $sid : null),
					'title'      => null,
					'file_name'  => $origName,
					'mime'       => $mime,
					'file_size'  => $size,
					's3_key'     => $keySaved,
					'fileurl'    => $fileUrl, // must exist in table
					'status'     => 1,
					'added_by'   => $userId,
					'created_at' => date('Y-m-d H:i:s'),
				];

				$ok = $this->db->table($this->tImage)->insert($data);

				if (!$ok) {
					$dbErr = $this->db->error();
					$errors[] = 'DB insert failed for '.$origName.': '.($dbErr['message'] ?? 'unknown db error');
					continue;
				}

				$saved++;

			} catch (\Throwable $e) {
				$errors[] = 'Upload failed: ' . $origName . ' (' . $e->getMessage() . ')';
			}
		}

		if ($saved === 0) {
			return ['error' => 'Yes', 'msg' => !empty($errors) ? implode(', ', array_unique($errors)) : 'Upload failed'];
		}

		return [
			'error'  => 'No',
			'msg'    => $saved . ' file(s) uploaded',
			'saved'  => $saved,
			'errors' => array_values(array_unique($errors))
		];
	}


    public function getDownloadUrl(int $imageId, int $userId, array $groupIds): array
    {
        $img = $this->db->table($this->tImage)->where(['id' => $imageId, 'status' => 1])->get()->getRowArray();
        if (!$img) return ['error' => 'Yes', 'msg' => 'Image not found'];

        $folderId = (int)($img['folder_id'] ?? 0);
        $perm = $this->resolveFolderPerm($folderId, $userId, $groupIds);
        if (empty($perm['download'])) return ['error' => 'Yes', 'msg' => 'Download not allowed'];

        $s3Key = (string)($img['s3_key'] ?? '');
        if ($s3Key === '') return ['error' => 'Yes', 'msg' => 'Missing file key'];

        try {
            $url = $this->s3->getSignedUrl($s3Key, 15); // minutes
            return ['error' => 'No', 'url' => $url];
        } catch (\Throwable $e) {
            return ['error' => 'Yes', 'msg' => 'Unable to generate download URL'];
        }
    }

    public function deleteImage(int $imageId, int $userId, array $groupIds): array
    {
        $img = $this->db->table($this->tImage)->where(['id' => $imageId, 'status' => 1])->get()->getRowArray();
        if (!$img) return ['error' => 'Yes', 'msg' => 'Image not found'];

        $folderId = (int)($img['folder_id'] ?? 0);
        $perm = $this->resolveFolderPerm($folderId, $userId, $groupIds);
        if (empty($perm['delete'])) return ['error' => 'Yes', 'msg' => 'Delete not allowed'];

        $this->db->table($this->tImage)->where('id', $imageId)->update([
            'status'     => 0,
            //'deleted_by' => $userId,
            //'deleted_at' => date('Y-m-d H:i:s'),
        ]);

        // OPTIONAL S3 hard delete:
        // try { $this->s3->delete_file_aws_s3(['s3_key' => (string)$img['s3_key']]); } catch (\Throwable $e) {}

        return ['error' => 'No', 'msg' => 'Image deleted'];
    }

    // ===================== DEPENDENCY =====================

    /**
     * If sid=0 (lead-level), dependency checks across ALL sids for that lead.
     */
    protected function passesDependency(int $folderId, string $mode, int $leadId, int $sid): bool
    {
        $mode = strtolower($mode ?: 'none');
        if ($mode === 'none') return true;

        $mapped = $this->db->table($this->tMap)
            ->select('pid')
            ->where(['folder_id' => $folderId, 'status' => 1])
            ->get()->getResultArray();

        $pids = [];
        foreach ($mapped as $m) {
            $pid = (int)($m['pid'] ?? 0);
            if ($pid > 0) $pids[] = $pid;
        }
        $pids = array_values(array_unique($pids));

        // any/all but no mapping => hide
        if (empty($pids)) return false;

        $qb = $this->db->table($this->tLeadProd)
            ->select('pid')
            ->where('lead_id', $leadId)
            ->whereIn('pid', $pids);

        if ($sid > 0) {
            $qb->where('sid', $sid);
        }

        $existingRows = $qb->groupBy('pid')->get()->getResultArray();
        $existing = [];
        foreach ($existingRows as $r) {
            $existing[(int)$r['pid']] = true;
        }

        if ($mode === 'any') {
            foreach ($pids as $pid) {
                if (!empty($existing[$pid])) return true;
            }
            return false;
        }

        // all
        foreach ($pids as $pid) {
            if (empty($existing[$pid])) return false;
        }
        return true;
    }

    // ===================== FULL ACCESS =====================

    protected function hasFullAccess(array $groupIds): bool
    {
        if (empty($groupIds)) return false;

        try {
            $rows = $this->db->table('groups')
                ->select('id, name')
                ->whereIn('id', $groupIds)
                ->get()->getResultArray();

            foreach ($rows as $r) {
                $name = strtolower(trim((string)($r['name'] ?? '')));
                if ($name === 'superadmin' || $name === 'manager') {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return false;
    }

    // ===================== ACL =====================

    protected function resolveFolderPerm(int $folderId, int $userId, array $groupIds): array
	{
		$deny = ['view' => 0, 'upload' => 0, 'download' => 0, 'delete' => 0];

		$folder = $this->db->table($this->tFolder)->where('id', $folderId)->get()->getRowArray();
		if (!$folder) return $deny;

		// ✅ Superadmin/Manager (or your chosen full access roles)
		if ($this->hasFullAccess($groupIds)) {
			return ['view' => 1, 'upload' => 1, 'download' => 1, 'delete' => 1];
		}

		// 1) User ACL override (highest priority)
		$u = $this->db->table($this->tAclUser)
			->where(['folder_id' => $folderId, 'user_id' => $userId, 'status' => 1])
			->get()->getRowArray();

		if ($u) {
			if (($u['mode'] ?? 'allow') === 'deny') return $deny;

			return [
				'view'     => (int)($u['can_view'] ?? 0) ? 1 : 0,
				'upload'   => (int)($u['can_upload'] ?? 0) ? 1 : 0,
				'download' => (int)($u['can_download'] ?? 0) ? 1 : 0,
				'delete'   => (int)($u['can_delete'] ?? 0) ? 1 : 0,
			];
		}

		// 2) Group ACL (OR across groups)
		$perm = $deny;

		if (!empty($groupIds)) {
			$rows = $this->db->table($this->tAclGroup)
				->where(['folder_id' => $folderId, 'status' => 1])
				->whereIn('group_id', $groupIds)
				->get()->getResultArray();

			foreach ($rows as $r) {
				if ((int)($r['can_view'] ?? 0))     $perm['view'] = 1;
				if ((int)($r['can_upload'] ?? 0))   $perm['upload'] = 1;
				if ((int)($r['can_download'] ?? 0)) $perm['download'] = 1;
				if ((int)($r['can_delete'] ?? 0))   $perm['delete'] = 1;
			}

			// If group ACL exists, return it (may still be deny)
			if (!empty($rows)) {
				return $perm;
			}
		}

		// 3) Inherit ACL from parent (only if enabled)
		if ((int)($folder['inherit_acl'] ?? 0) === 1) {
			$parentId = (int)($folder['parent_id'] ?? 0);
			$hop = 0;

			while ($parentId > 0 && $hop < 10) {
				$p = $this->db->table($this->tFolder)->where('id', $parentId)->get()->getRowArray();
				if (!$p) break;

				$pPerm = $this->resolveFolderPerm($parentId, $userId, $groupIds);
				if (!empty($pPerm['view'])) return $pPerm;

				$parentId = (int)($p['parent_id'] ?? 0);
				$hop++;
			}
		}

		// ✅ Default deny (no ACL => not visible)
		return $deny;
	}

}
