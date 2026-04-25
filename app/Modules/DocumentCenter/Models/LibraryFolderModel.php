<?php

namespace Modules\DocumentCenter\Models;

use App\Models\BaseModel;

class LibraryFolderModel extends BaseModel
{
    protected $table      = 'documents_library_folders';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'parent_id', 'name', 'slug', 'description', 'icon', 'color',
        'sort_order', 'is_public', 'status', 'created_by', 'updated_by',
    ];

    protected $useTimestamps    = true;
    protected bool $autoUserstamp = false;

    protected function initialize(): void
    {
        parent::initialize();
    }

    /**
     * Get child folders for a parent (with file counts)
     */
    public function childrenOf(int $parentId): array
    {
        return $this->db->table('documents_library_folders f')
            ->select('f.*, (SELECT COUNT(*) FROM documents_library_files WHERE folder_id = f.id AND status = 1) AS file_count,
                      (SELECT COUNT(*) FROM documents_library_folders WHERE parent_id = f.id AND status = 1) AS subfolder_count')
            ->where('f.parent_id', $parentId)
            ->where('f.status', 1)
            ->orderBy('f.sort_order', 'ASC')
            ->orderBy('f.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Build breadcrumb path from root to given folder
     */
    public function breadcrumb(int $folderId): array
    {
        $crumbs = [];
        $currentId = $folderId;
        $depth = 0;

        while ($currentId > 0 && $depth < 10) {
            $folder = $this->where('id', $currentId)->first();
            if (!$folder) break;
            array_unshift($crumbs, $folder);
            $currentId = (int) $folder['parent_id'];
            $depth++;
        }

        return $crumbs;
    }

    /**
     * Get folders accessible by user's groups
     */
    public function accessibleFolders(int $parentId, array $groupIds): array
    {
        $folders = $this->childrenOf($parentId);

        return array_values(array_filter($folders, function ($folder) use ($groupIds) {
            if ((int) $folder['is_public'] === 1) return true;
            if (empty($groupIds)) return false;

            $access = $this->db->table('documents_library_access')
                ->where('folder_id', $folder['id'])
                ->whereIn('group_id', $groupIds)
                ->where('can_view', 1)
                ->get()
                ->getRow();

            return $access !== null;
        }));
    }

    /**
     * Check if user can perform action on folder
     */
    public function userCan(int $folderId, string $action, array $groupIds, bool $isAdmin): bool
    {
        if ($isAdmin) return true;

        $folder = $this->find($folderId);
        if (!$folder) return false;

        if ((int) $folder['is_public'] && $action === 'can_view') return true;

        if (empty($groupIds)) return false;

        $row = $this->db->table('documents_library_access')
            ->selectMax($action)
            ->where('folder_id', $folderId)
            ->whereIn('group_id', $groupIds)
            ->get()
            ->getRowArray();

        return (int) ($row[$action] ?? 0) === 1;
    }
}
