<?php

namespace Modules\WriteToUs\Models;

use CodeIgniter\Model;

class TaskModel extends Model
{
    protected $table         = 'tbl_write_to_us';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'title', 'description', 'priority', 'status', 'category_id',
        'due_date', 'sort_order', 'created_by', 'closed_at', 'closed_by',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $returnType    = 'array';

    /**
     * Tasks grouped by status for kanban board.
     * If userId is null, returns all tasks (admin). Otherwise only user's tasks.
     */
    public function boardData(?int $userId = null): array
    {
        $db = db_connect();
        $labels = $db->table('tbl_write_to_us_labels')
            ->where('status', 1)->orderBy('sort_order')->get()->getResultArray();

        $result = [];
        foreach ($labels as $lbl) {
            $userWhere = $userId ? "AND t.created_by = {$userId}" : '';
            $tasks = $db->query("
                SELECT t.*, u.alias_name AS created_by_name, c.name AS category_name, c.color AS category_color, c.icon AS category_icon,
                       (SELECT COUNT(*) FROM tbl_write_to_us_reply WHERE tid = t.id) AS reply_count
                FROM tbl_write_to_us t
                LEFT JOIN users_list u ON u.id = t.created_by
                LEFT JOIN tbl_write_to_us_categories c ON c.id = t.category_id
                WHERE t.status = ? {$userWhere}
                ORDER BY t.sort_order ASC
            ", [(int)$lbl['id']])->getResultArray();

            $result[] = [
                'label'  => $lbl,
                'tasks'  => $tasks,
                'count'  => count($tasks),
            ];
        }
        return $result;
    }

    /**
     * Alias: board data filtered by user.
     */
    public function boardDataForUser(int $userId): array
    {
        return $this->boardData($userId);
    }

    /**
     * Full task detail.
     */
    public function taskDetail(int $id): ?array
    {
        return db_connect()->query("
            SELECT t.*, u.alias_name AS created_by_name, u.email AS created_by_email,
                   l.label_name AS status_name, l.color AS status_color, l.is_closed,
                   c.name AS category_name, c.color AS category_color
            FROM tbl_write_to_us t
            LEFT JOIN users_list u ON u.id = t.created_by
            LEFT JOIN tbl_write_to_us_labels l ON l.id = t.status
            LEFT JOIN tbl_write_to_us_categories c ON c.id = t.category_id
            WHERE t.id = ?
        ", [$id])->getRowArray();
    }

    /**
     * Next sort order for a status column.
     */
    public function nextSortOrder(int $statusId): int
    {
        $max = db_connect()->table('tbl_write_to_us')
            ->selectMax('sort_order')
            ->where('status', $statusId)
            ->get()->getRowArray();
        return ((int)($max['sort_order'] ?? 0)) + 1;
    }

    /**
     * Replies for a task.
     */
    public function getReplies(int $taskId): array
    {
        return db_connect()->query("
            SELECT r.*, u.alias_name AS reply_by_name
            FROM tbl_write_to_us_reply r
            LEFT JOIN users_list u ON u.id = r.reply_by
            WHERE r.tid = ?
            ORDER BY r.id ASC
        ", [$taskId])->getResultArray();
    }

    /**
     * Files for a task.
     */
    public function getFiles(int $taskId): array
    {
        return db_connect()->table('tbl_write_to_us_files')
            ->where('tid', $taskId)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
    }
}
