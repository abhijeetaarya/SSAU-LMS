<?php

namespace Modules\DocumentCenter\Controllers;

use App\Controllers\BaseController;
use App\Services\S3Service;
use Modules\DocumentCenter\Models\LibraryFolderModel;
use Modules\DocumentCenter\Models\LibraryFileModel;

class DocumentsLibraryController extends BaseController
{
    protected LibraryFolderModel $folderModel;
    protected LibraryFileModel $fileModel;
    protected S3Service $s3;

    public function __construct()
    {
        $this->folderModel = new LibraryFolderModel();
        $this->fileModel   = new LibraryFileModel();
        $this->s3          = service('s3');
    }

    // ─── Folder Navigation ──────────────────────────────

    /**
     * Root folder view
     */
    public function index()
    {
        return $this->renderFolder(0);
    }

    /**
     * Specific folder view
     */
    public function folder(int $folderId)
    {
        $folder = $this->folderModel->find($folderId);
        if (!$folder || !$this->canView($folderId)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $this->renderFolder($folderId);
    }

    /**
     * Render folder contents (folders + files)
     */
    protected function renderFolder(int $folderId): string
    {
        $groupIds = $this->userGroupIds();
        $isAdmin  = $this->isAdmin();

        $folders = $isAdmin
            ? $this->folderModel->childrenOf($folderId)
            : $this->folderModel->accessibleFolders($folderId, $groupIds);

        $files = $this->fileModel->filesInFolder($folderId);
        $breadcrumb = $folderId > 0 ? $this->folderModel->breadcrumb($folderId) : [];
        $currentFolder = $folderId > 0 ? $this->folderModel->find($folderId) : null;

        $canUpload = $isAdmin || ($folderId > 0 && $this->folderModel->userCan($folderId, 'can_upload', $groupIds, false));
        $canDelete = $isAdmin || ($folderId > 0 && $this->folderModel->userCan($folderId, 'can_delete', $groupIds, false));

        return view('Modules\DocumentCenter\Views\documents_library\index', array_merge($this->data, [
            'title'         => $currentFolder['name'] ?? 'Documents Library',
            'folderId'      => $folderId,
            'currentFolder' => $currentFolder,
            'folders'       => $folders,
            'files'         => $files,
            'breadcrumb'    => $breadcrumb,
            'canUpload'     => $canUpload,
            'canDelete'     => $canDelete,
            'canManage'     => $isAdmin,
        ]));
    }

    // ─── Folder CRUD ─────────────────────────────────────

    public function createFolder()
    {
        $this->ensureAdmin();

        $name     = trim($this->request->getPost('name') ?? '');
        $parentId = (int) ($this->request->getPost('parent_id') ?? 0);

        if (strlen($name) < 2) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Folder name must be at least 2 characters.']);
        }

        $this->folderModel->insert([
            'parent_id'  => $parentId,
            'name'       => $name,
            'slug'       => strtolower(url_title($name, '-', true)),
            'is_public'  => (int) ($this->request->getPost('is_public') ?? 0),
            'created_by' => (int) user_id(),
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Folder created.', 'id' => $this->folderModel->getInsertID()]);
    }

    public function renameFolder()
    {
        $this->ensureAdmin();

        $id   = (int) $this->request->getPost('id');
        $name = trim($this->request->getPost('name') ?? '');

        if (!$id || strlen($name) < 2) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid input.']);
        }

        $this->folderModel->update($id, ['name' => $name, 'slug' => strtolower(url_title($name, '-', true)), 'updated_by' => (int) user_id()]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Folder renamed.']);
    }

    public function deleteFolder()
    {
        $this->ensureAdmin();

        $id = (int) $this->request->getPost('id');
        $folder = $this->folderModel->find($id);
        if (!$folder) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Folder not found.']);
        }

        // Check for children
        $childCount = $this->folderModel->where('parent_id', $id)->where('status', 1)->countAllResults();
        $fileCount  = $this->fileModel->where('folder_id', $id)->where('status', 1)->countAllResults();

        if ($childCount > 0 || $fileCount > 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Folder is not empty. Move or delete all contents first.']);
        }

        $this->folderModel->update($id, ['status' => 0, 'updated_by' => (int) user_id()]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Folder deleted.']);
    }

    // ─── File Operations ─────────────────────────────────

    public function upload()
    {
        $folderId = (int) ($this->request->getPost('folder_id') ?? 0);

        if ($folderId > 0 && !$this->canUploadTo($folderId)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Yes', 'message' => 'Upload not permitted.']);
        }

        $files = $this->request->getFileMultiple('files');
        if (empty($files)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'No files selected.']);
        }

        $uploaded = [];
        $errors   = [];
        $baseKey  = 'uploads/documents-library' . ($folderId > 0 ? '/' . $folderId : '');

        foreach ($files as $file) {
            if (!$file->isValid() || $file->hasMoved()) {
                $errors[] = ($file->getName() ?? 'unknown') . ': Invalid file.';
                continue;
            }

            $originalName = $file->getName();
            $ext          = strtolower($file->getExtension());
            $safeBase     = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', pathinfo($originalName, PATHINFO_FILENAME));
            if ($safeBase === '') $safeBase = 'file';
            $storedName   = $safeBase . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $s3Key        = $baseKey . '/' . $storedName;

            $result = $this->s3->upload_file_aws_s3([
                'file'        => $file->getTempName(),
                's3_key'      => $s3Key,
                'contentType' => $file->getMimeType(),
            ]);

            if (($result['error'] ?? 'Yes') !== 'No') {
                $errors[] = $originalName . ': ' . ($result['message'] ?? 'Upload failed.');
                continue;
            }

            $fileUrl = $result['file_url'] ?? $this->s3->publicUrl($s3Key);

            $ok = $this->fileModel->insert([
                'folder_id'     => $folderId,
                'original_name' => $originalName,
                'file_name'     => $storedName,
                'file_ext'      => $ext,
                'mime_type'     => $file->getMimeType(),
                'file_size'     => $file->getSize(),
                'storage_path'  => $s3Key,
                'file_url'      => $fileUrl,
                'uploaded_by'   => (int) user_id(),
            ]);

            if (!$ok) {
                $this->s3->delete_file_aws_s3(['s3_key' => $s3Key]);
                $errors[] = $originalName . ': Database error.';
                continue;
            }

            $uploaded[] = $originalName;
        }

        $msg = count($uploaded) . ' file(s) uploaded.';
        if (!empty($errors)) $msg .= ' ' . count($errors) . ' failed.';

        return $this->response->setJSON([
            'error'    => empty($uploaded) ? 'Yes' : 'No',
            'message'  => $msg,
            'uploaded' => $uploaded,
            'errors'   => $errors,
        ]);
    }

    public function download(int $id)
    {
        $file = $this->fileModel->find($id);
        if (!$file) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($file['folder_id'] > 0 && !$this->canView($file['folder_id'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->fileModel->incrementDownloads($id);

        // Prefer stored URL, fall back to signed URL from S3 key
        $url = $file['file_url'] ?? '';
        if ($url === '' && !empty($file['storage_path'])) {
            $url = $this->s3->getSignedUrl($file['storage_path'], 15);
        }

        if ($url === '') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return redirect()->to($url);
    }

    public function preview(int $id)
    {
        $file = $this->fileModel->find($id);
        if (!$file) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'File not found.']);
        }

        return $this->response->setJSON([
            'id'       => $file['id'],
            'name'     => $file['original_name'],
            'ext'      => $file['file_ext'],
            'size'     => LibraryFileModel::formatSize((int) $file['file_size']),
            'url'      => $file['file_url'],
            'mime'     => $file['mime_type'],
            'uploaded' => $file['created_at'],
        ]);
    }

    public function renameFile()
    {
        $id   = (int) $this->request->getPost('id');
        $name = trim($this->request->getPost('name') ?? '');
        $file = $this->fileModel->find($id);

        if (!$file || strlen($name) < 1) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid input.']);
        }

        // Keep extension
        $ext = $file['file_ext'];
        if (!str_ends_with(strtolower($name), '.' . $ext)) {
            $name .= '.' . $ext;
        }

        $this->fileModel->update($id, ['original_name' => $name]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'File renamed.']);
    }

    public function deleteFile()
    {
        $id   = (int) $this->request->getPost('id');
        $file = $this->fileModel->find($id);

        if (!$file) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'File not found.']);
        }

        if ($file['folder_id'] > 0 && !$this->canDeleteFrom((int) $file['folder_id'])) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Yes', 'message' => 'Delete not permitted.']);
        }

        // Delete from S3
        if (!empty($file['storage_path'])) {
            $this->s3->delete_file_aws_s3(['s3_key' => $file['storage_path']]);
        }

        $this->fileModel->update($id, ['status' => 0]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'File deleted.']);
    }

    public function moveFile()
    {
        $this->ensureAdmin();

        $id       = (int) $this->request->getPost('id');
        $folderId = (int) $this->request->getPost('folder_id');

        $this->fileModel->update($id, ['folder_id' => $folderId]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'File moved.']);
    }

    // ─── Search ──────────────────────────────────────────

    public function search()
    {
        $q = trim($this->request->getGet('q') ?? '');
        if (strlen($q) < 2) {
            return $this->response->setJSON(['files' => []]);
        }

        $files = $this->fileModel->search($q);

        return $this->response->setJSON(['files' => $files]);
    }

    // ─── Access Management (Admin) ───────────────────────

    public function accessSettings(int $folderId)
    {
        $this->ensureAdmin();

        $folder = $this->folderModel->find($folderId);
        if (!$folder) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $groups = $this->db->table('groups')->where('status', 1)->orderBy('level', 'ASC')->get()->getResultArray();

        $accessRules = $this->db->table('documents_library_access')
            ->where('folder_id', $folderId)
            ->get()->getResultArray();

        $accessMap = [];
        foreach ($accessRules as $rule) {
            $accessMap[(int) $rule['group_id']] = $rule;
        }

        return $this->response->setJSON([
            'folder' => $folder,
            'groups' => $groups,
            'access' => $accessMap,
        ]);
    }

    public function saveAccess()
    {
        $this->ensureAdmin();

        $folderId = (int) $this->request->getPost('folder_id');
        $rules    = $this->request->getPost('rules') ?? [];

        // Delete existing
        $this->db->table('documents_library_access')->where('folder_id', $folderId)->delete();

        $now = date('Y-m-d H:i:s');
        $batch = [];
        foreach ($rules as $rule) {
            $gid = (int) ($rule['group_id'] ?? 0);
            if (!$gid) continue;
            $batch[] = [
                'folder_id'    => $folderId,
                'group_id'     => $gid,
                'can_view'     => (int) ($rule['can_view'] ?? 0),
                'can_upload'   => (int) ($rule['can_upload'] ?? 0),
                'can_download' => (int) ($rule['can_download'] ?? 0),
                'can_delete'   => (int) ($rule['can_delete'] ?? 0),
                'created_at'   => $now,
            ];
        }

        if (!empty($batch)) {
            $this->db->table('documents_library_access')->insertBatch($batch);
        }

        // Update is_public flag
        $isPublic = (int) ($this->request->getPost('is_public') ?? 0);
        $this->folderModel->update($folderId, ['is_public' => $isPublic, 'updated_by' => (int) user_id()]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Access settings saved.']);
    }

    // ─── Helpers ─────────────────────────────────────────

    protected function userGroupIds(): array
    {
        $user = auth()->user();
        if (!$user) return [];
        $groupNames = array_map('strtolower', (array) $user->getGroups());
        if (empty($groupNames)) return [];

        $rows = $this->db->table('groups')
            ->select('id')
            ->whereIn('LOWER(name)', $groupNames)
            ->get()->getResultArray();

        return array_column($rows, 'id');
    }

    protected function isAdmin(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        $groups = array_map('strtolower', (array) $user->getGroups());
        return (bool) array_intersect($groups, ['superadmin', 'manager', 'admin']);
    }

    protected function ensureAdmin(): void
    {
        if (!$this->isAdmin()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    protected function canView(int $folderId): bool
    {
        return $this->folderModel->userCan($folderId, 'can_view', $this->userGroupIds(), $this->isAdmin());
    }

    protected function canUploadTo(int $folderId): bool
    {
        return $this->folderModel->userCan($folderId, 'can_upload', $this->userGroupIds(), $this->isAdmin());
    }

    protected function canDeleteFrom(int $folderId): bool
    {
        return $this->folderModel->userCan($folderId, 'can_delete', $this->userGroupIds(), $this->isAdmin());
    }
}
