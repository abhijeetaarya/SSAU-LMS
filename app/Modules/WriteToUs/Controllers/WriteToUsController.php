<?php

namespace Modules\WriteToUs\Controllers;

use App\Controllers\BaseController;
use Modules\WriteToUs\Models\TaskModel;

class WriteToUsController extends BaseController
{
    protected TaskModel $model;
    protected array $adminRoles = ['superadmin', 'manager'];

    public function __construct()
    {
        $this->model = new TaskModel();
    }

    /**
     * GET /write-to-us — Kanban board for all roles.
     * Admin sees all tasks, staff sees only their own.
     */
    public function index()
    {
        $ctx     = $this->ctx();
        $isAdmin = in_array($ctx['group_name'], $this->adminRoles, true);
        $db      = db_connect();

        return view('\Modules\WriteToUs\Views\board', array_merge($this->data, [
            'title'      => 'Write to Us',
            'boardData'  => $isAdmin ? $this->model->boardData() : $this->model->boardDataForUser($ctx['user_id']),
            'categories' => $db->table('tbl_write_to_us_categories')->where('status', 1)->orderBy('sort_order')->get()->getResultArray(),
            'labels'     => $db->table('tbl_write_to_us_labels')->where('status', 1)->orderBy('sort_order')->get()->getResultArray(),
            'isAdmin'    => $isAdmin,
            'userId'     => $ctx['user_id'],
        ]));
    }

    /**
     * GET /write-to-us/board — Alias to index.
     */
    public function board()
    {
        return $this->index();
    }

    /**
     * POST /write-to-us/store — Create new task.
     */
    public function store()
    {
        $ctx   = $this->ctx();
        $title = trim($this->request->getPost('title') ?? '');
        $desc  = trim($this->request->getPost('description') ?? '');
        $priority = $this->request->getPost('priority') ?? 'Medium';
        $catId = (int)$this->request->getPost('category_id');

        if ($title === '' || $desc === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Title and description are required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        // Get default "New" status
        $db = db_connect();
        $defaultLabel = $db->table('tbl_write_to_us_labels')->where('status', 1)->orderBy('sort_order')->get()->getRowArray();

        $id = (int)$this->model->insert([
            'title'       => $title,
            'description' => $desc,
            'priority'    => $priority,
            'category_id' => $catId ?: null,
            'due_date'    => $this->request->getPost('due_date') ?: null,
            'status'      => $defaultLabel['id'] ?? 1,
            'sort_order'  => $this->model->nextSortOrder($defaultLabel['id'] ?? 1),
            'created_by'  => $ctx['user_id'],
        ], true);

        if ($id > 0) {
            $this->logActivity($id, 'created', 'Task created', $ctx['user_id']);
            $this->notifyAdmins($id, 'new');

            // Handle file upload
            $file = $this->request->getFile('attachment');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $this->uploadFile($id, $file, $ctx['user_id']);
            }
        }

        return $this->response->setJSON([
            'error'            => $id > 0 ? 'No' : 'Yes',
            'message'          => $id > 0 ? 'Request submitted successfully.' : 'Failed.',
            'task_id'          => $id,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /write-to-us/reply
     */
    public function reply()
    {
        $ctx   = $this->ctx();
        $tid   = (int)$this->request->getPost('task_id');
        $reply = trim($this->request->getPost('reply') ?? '');

        if (!$tid || $reply === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Reply is required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        db_connect()->table('tbl_write_to_us_reply')->insert([
            'tid'      => $tid,
            'reply'    => $reply,
            'reply_by' => $ctx['user_id'],
            'reply_on' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity($tid, 'reply', 'Reply added', $ctx['user_id']);

        // Notify: if admin replies, notify creator. If staff replies, notify admins.
        $task = $this->model->find($tid);
        if ($task) {
            if (in_array($ctx['group_name'], $this->adminRoles, true)) {
                $this->notifyUser((int)$task['created_by'], $tid, 'replied');
            } else {
                $this->notifyAdmins($tid, 'reply');
            }
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Reply added.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * POST /write-to-us/move — Drag-drop status change (admin only).
     */
    public function move()
    {
        $tid    = (int)$this->request->getPost('task_id');
        $status = (int)$this->request->getPost('status');
        $pos    = (int)$this->request->getPost('position');
        $ctx    = $this->ctx();

        if (!$tid || !$status) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid data.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $label = db_connect()->table('tbl_write_to_us_labels')->where('id', $status)->get()->getRowArray();
        $updateData = ['status' => $status, 'sort_order' => $pos];

        if ($label && (int)$label['is_closed']) {
            $updateData['closed_at'] = date('Y-m-d H:i:s');
            $updateData['closed_by'] = $ctx['user_id'];
        } else {
            $updateData['closed_at'] = null;
            $updateData['closed_by'] = null;
        }

        $this->model->update($tid, $updateData);
        $this->logActivity($tid, 'status_changed', 'Moved to ' . ($label['label_name'] ?? ''), $ctx['user_id']);

        // Notify creator
        $task = $this->model->find($tid);
        if ($task) {
            $this->notifyUser((int)$task['created_by'], $tid, 'status_changed', $label['label_name'] ?? '');
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Status updated.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * POST /write-to-us/sort — Reorder within column (admin only).
     */
    public function sort()
    {
        $statusId = (int)$this->request->getPost('status');
        $order    = $this->request->getPost('order') ?? [];

        if (!$statusId || empty($order)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid data.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $db = db_connect();
        $db->transStart();
        foreach ((array)$order as $i => $taskId) {
            $db->table('tbl_write_to_us')->where('id', (int)$taskId)->where('status', $statusId)->update(['sort_order' => $i]);
        }
        $db->transComplete();

        return $this->response->setJSON(['error' => 'No', 'message' => 'Order saved.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * GET /write-to-us/detail/{id} — Task detail (AJAX).
     */
    public function detail(int $id)
    {
        $task    = $this->model->taskDetail($id);
        $replies = $this->model->getReplies($id);
        $files   = $this->model->getFiles($id);

        if (!$task) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Task not found.']);
        }

        return $this->response->setJSON([
            'error'   => 'No',
            'task'    => $task,
            'replies' => $replies,
            'files'   => $files,
        ]);
    }

    /**
     * POST /write-to-us/upload — File upload.
     */
    public function upload()
    {
        $tid  = (int)$this->request->getPost('task_id');
        $file = $this->request->getFile('file');
        $ctx  = $this->ctx();

        if (!$tid || !$file || !$file->isValid()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid file.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $ok = $this->uploadFile($tid, $file, $ctx['user_id']);

        return $this->response->setJSON([
            'error'            => $ok ? 'No' : 'Yes',
            'message'          => $ok ? 'File uploaded.' : 'Upload failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * GET /write-to-us/settings — Label + Category management (admin).
     */
    public function settings()
    {
        $db = db_connect();
        return view('\Modules\WriteToUs\Views\settings', array_merge($this->data, [
            'title'      => 'Write to Us — Settings',
            'labels'     => $db->table('tbl_write_to_us_labels')->orderBy('sort_order')->get()->getResultArray(),
            'categories' => $db->table('tbl_write_to_us_categories')->orderBy('sort_order')->get()->getResultArray(),
        ]));
    }

    public function labelAction()
    {
        $action = $this->request->getPost('action');
        $id     = (int)$this->request->getPost('id');
        $name   = trim($this->request->getPost('label_name') ?? '');
        $color  = trim($this->request->getPost('color') ?? '#64748b');
        $db     = db_connect();

        if ($action === 'add' && $name) {
            $max = (int)($db->table('tbl_write_to_us_labels')->selectMax('sort_order')->get()->getRowArray()['sort_order'] ?? 0);
            $db->table('tbl_write_to_us_labels')->insert(['label_name' => $name, 'color' => $color, 'sort_order' => $max + 1]);
        } elseif ($action === 'edit' && $id) {
            $db->table('tbl_write_to_us_labels')->where('id', $id)->update(['label_name' => $name, 'color' => $color]);
        } elseif ($action === 'toggle' && $id) {
            $cur = $db->table('tbl_write_to_us_labels')->where('id', $id)->get()->getRowArray();
            $db->table('tbl_write_to_us_labels')->where('id', $id)->update(['status' => (int)$cur['status'] ? 0 : 1]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Done.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    public function categoryAction()
    {
        $action = $this->request->getPost('action');
        $id     = (int)$this->request->getPost('id');
        $name   = trim($this->request->getPost('name') ?? '');
        $color  = trim($this->request->getPost('color') ?? '#3b82f6');
        $db     = db_connect();

        if ($action === 'add' && $name) {
            $db->table('tbl_write_to_us_categories')->insert(['name' => $name, 'color' => $color]);
        } elseif ($action === 'edit' && $id) {
            $db->table('tbl_write_to_us_categories')->where('id', $id)->update(['name' => $name, 'color' => $color]);
        } elseif ($action === 'toggle' && $id) {
            $cur = $db->table('tbl_write_to_us_categories')->where('id', $id)->get()->getRowArray();
            $db->table('tbl_write_to_us_categories')->where('id', $id)->update(['status' => (int)$cur['status'] ? 0 : 1]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Done.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    // ── Helpers ──

    private function uploadFile(int $tid, $file, int $userId): bool
    {
        try {
            $s3  = service('s3');
            $key = 'uploads/writetous/' . $tid . '/' . time() . '_' . $file->getClientName();
            $uploaded = $s3->upload_file_aws_s3([
                'file'          => $file->getTempName(),
                's3_key'        => $key,
                'upload_folder' => 'uploads/writetous',
                'contentType'   => $file->getClientMimeType(),
            ]);

            if (($uploaded['error'] ?? 'Yes') === 'No') {
                db_connect()->table('tbl_write_to_us_files')->insert([
                    'tid'         => $tid,
                    'filename'    => $file->getClientName(),
                    'filetype'    => $file->getClientMimeType(),
                    'filepath'    => $key,
                    'fileurl'     => $uploaded['file_url'] ?? $uploaded['url'] ?? '',
                    'uploaded_by' => $userId,
                ]);
                return true;
            }
        } catch (\Throwable $e) {
            log_message('error', 'WriteToUs file upload: ' . $e->getMessage());
        }
        return false;
    }

    private function logActivity(int $taskId, string $action, string $detail, int $userId): void
    {
        db_connect()->table('tbl_write_to_us_activity')->insert([
            'task_id'    => $taskId,
            'action'     => $action,
            'detail'     => $detail,
            'user_id'    => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function notifyAdmins(int $taskId, string $type): void
    {
        try {
            $task = $this->model->taskDetail($taskId);
            if (!$task) return;
            $db = db_connect();

            $admins = $db->query("SELECT u.id FROM users u JOIN auth_groups_users ag ON ag.user_id = u.id WHERE ag.group IN ('superadmin','manager')")->getResultArray();
            foreach ($admins as $a) {
                $db->table('notifications')->insert([
                    'user_id'    => $a['id'],
                    'type'       => 'writetous_' . $type,
                    'title'      => $type === 'new' ? 'New Request' : 'Request Update',
                    'message'    => ($task['created_by_name'] ?? 'User') . ': ' . ($task['title'] ?? ''),
                    'ref_type'   => 'writetous',
                    'ref_id'     => $taskId,
                    'created_on' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('warning', 'WriteToUs notification: ' . $e->getMessage());
        }
    }

    private function notifyUser(int $userId, int $taskId, string $type, string $extra = ''): void
    {
        try {
            $task = $this->model->find($taskId);
            $db = db_connect();
            $db->table('notifications')->insert([
                'user_id'    => $userId,
                'type'       => 'writetous_' . $type,
                'title'      => $type === 'replied' ? 'Reply on your request' : 'Request status changed',
                'message'    => ($task['title'] ?? '') . ($extra ? " → {$extra}" : ''),
                'ref_type'   => 'writetous',
                'ref_id'     => $taskId,
                'created_on' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', 'WriteToUs user notification: ' . $e->getMessage());
        }
    }
}
