<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class TicketFileModel extends Model
{
    protected $table         = 'tbl_tickets_files';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'tid', 'filename', 'fileurl', 'file_size', 'mime_type',
        'uploaded_by', 'uploaded_on',
    ];
    protected $returnType = 'array';

    public function forTicket(int $ticketId): array
    {
        return $this->db->query("
            SELECT f.*, u.alias_name AS uploaded_by_name
            FROM tbl_tickets_files f
            LEFT JOIN users_list u ON u.id = f.uploaded_by
            WHERE f.tid = ?
            ORDER BY f.id DESC
        ", [$ticketId])->getResultArray();
    }
}
