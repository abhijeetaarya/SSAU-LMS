<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class ReportScheduleRunModel extends BaseModel
{
    protected $table         = 'rpt_schedule_runs';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'schedule_id', 'report_id', 'status', 'started_at', 'finished_at',
        'row_count', 'file_path', 'recipients_sent', 'message', 'created_at',
    ];
    protected $returnType = 'array';

    public function getRunsForSchedule(int $scheduleId, int $limit = 20): array
    {
        return $this->where('schedule_id', $scheduleId)
            ->orderBy('started_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    public function getRecentRuns(int $limit = 50): array
    {
        return $this->select('rpt_schedule_runs.*, rd.name as report_name')
            ->join('rpt_definitions rd', 'rd.id = rpt_schedule_runs.report_id', 'left')
            ->orderBy('rpt_schedule_runs.started_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }
}
