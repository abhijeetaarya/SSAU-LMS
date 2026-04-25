<?php

namespace Modules\DocumentCenter\Models;

use App\Models\BaseModel;

class LibraryFileModel extends BaseModel
{
    protected $table      = 'documents_library_files';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'folder_id', 'original_name', 'file_name', 'file_ext', 'mime_type',
        'file_size', 'storage_path', 'file_url', 'description', 'tags',
        'download_count', 'status', 'uploaded_by',
    ];

    protected $useTimestamps    = true;
    protected bool $autoUserstamp = false;

    protected function initialize(): void
    {
        parent::initialize();
    }

    /**
     * Get files in a folder with uploader info
     */
    public function filesInFolder(int $folderId): array
    {
        return $this->db->table('documents_library_files f')
            ->select('f.*, u.alias_name AS uploader_name')
            ->join('users u', 'u.id = f.uploaded_by', 'left')
            ->where('f.folder_id', $folderId)
            ->where('f.status', 1)
            ->orderBy('f.original_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Search files globally
     */
    public function search(string $query, int $limit = 50): array
    {
        return $this->db->table('documents_library_files f')
            ->select('f.*, u.alias_name AS uploader_name, dlf.name AS folder_name')
            ->join('users u', 'u.id = f.uploaded_by', 'left')
            ->join('documents_library_folders dlf', 'dlf.id = f.folder_id', 'left')
            ->where('f.status', 1)
            ->groupStart()
                ->like('f.original_name', $query)
                ->orLike('f.file_name', $query)
                ->orLike('f.description', $query)
                ->orLike('f.tags', $query)
            ->groupEnd()
            ->orderBy('f.original_name', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Increment download counter
     */
    public function incrementDownloads(int $id): void
    {
        $this->db->table($this->table)
            ->where('id', $id)
            ->set('download_count', 'download_count + 1', false)
            ->update();
    }

    /**
     * Format file size for display
     */
    public static function formatSize(int $bytes): string
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 1) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }

    /**
     * Get icon class based on file extension
     */
    public static function fileIcon(string $ext): array
    {
        $ext = strtolower($ext);
        $map = [
            'pdf'  => ['icon' => 'ri-file-pdf-2-line',   'color' => '#dc2626'],
            'doc'  => ['icon' => 'ri-file-word-line',     'color' => '#2563eb'],
            'docx' => ['icon' => 'ri-file-word-line',     'color' => '#2563eb'],
            'xls'  => ['icon' => 'ri-file-excel-line',    'color' => '#059669'],
            'xlsx' => ['icon' => 'ri-file-excel-line',    'color' => '#059669'],
            'csv'  => ['icon' => 'ri-file-excel-line',    'color' => '#059669'],
            'ppt'  => ['icon' => 'ri-file-ppt-line',      'color' => '#d97706'],
            'pptx' => ['icon' => 'ri-file-ppt-line',      'color' => '#d97706'],
            'jpg'  => ['icon' => 'ri-image-line',          'color' => '#0284c7'],
            'jpeg' => ['icon' => 'ri-image-line',          'color' => '#0284c7'],
            'png'  => ['icon' => 'ri-image-line',          'color' => '#0284c7'],
            'gif'  => ['icon' => 'ri-image-line',          'color' => '#0284c7'],
            'webp' => ['icon' => 'ri-image-line',          'color' => '#0284c7'],
            'svg'  => ['icon' => 'ri-image-line',          'color' => '#0284c7'],
            'zip'  => ['icon' => 'ri-file-zip-line',       'color' => '#7c3aed'],
            'rar'  => ['icon' => 'ri-file-zip-line',       'color' => '#7c3aed'],
            'mp4'  => ['icon' => 'ri-video-line',          'color' => '#ec4899'],
            'mp3'  => ['icon' => 'ri-music-line',          'color' => '#f59e0b'],
            'txt'  => ['icon' => 'ri-file-text-line',      'color' => '#64748b'],
        ];
        return $map[$ext] ?? ['icon' => 'ri-file-line', 'color' => '#94a3b8'];
    }
}
