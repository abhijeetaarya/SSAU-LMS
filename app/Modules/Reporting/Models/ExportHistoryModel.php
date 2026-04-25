<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class ExportHistoryModel extends BaseModel
{
    protected $table         = 'rpt_export_history';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'report_id', 'user_id', 'export_type', 'format', 'status',
        'row_count', 'file_path', 'file_size', 'filters_snapshot',
        'columns_snapshot', 'error_message', 'started_at', 'completed_at',
        'created_at',
    ];
    protected $returnType = 'array';

    public function getHistoryForUser(int $userId, int $limit = 50): array
    {
        return $this->select('rpt_export_history.*, rd.name as report_name')
            ->join('rpt_definitions rd', 'rd.id = rpt_export_history.report_id', 'left')
            ->where('rpt_export_history.user_id', $userId)
            ->orderBy('rpt_export_history.created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    public function getPendingExports(): array
    {
        return $this->whereIn('status', ['pending', 'processing'])
            ->orderBy('created_at', 'ASC')
            ->findAll();
    }

    public function getById(int $id): ?array
    {
        return $this->select('rpt_export_history.*, rd.name as report_name, rd.slug as report_slug')
            ->join('rpt_definitions rd', 'rd.id = rpt_export_history.report_id', 'left')
            ->where('rpt_export_history.id', $id)
            ->first();
    }
}
