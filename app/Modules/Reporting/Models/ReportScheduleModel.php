<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class ReportScheduleModel extends BaseModel
{
    protected $table         = 'rpt_schedules';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'report_id', 'frequency', 'time', 'timezone', 'day_of_week',
        'day_of_month', 'recipients', 'recipient_groups', 'export_format',
        'user_filters', 'send_condition', 'last_result_hash',
        'max_retries', 'retry_count', 'last_failure_at', 'last_failure_message',
        'is_enabled', 'next_run_at', 'created_by',
    ];
    protected $returnType = 'array';

    public function getSchedulesForReport(int $reportId): array
    {
        return $this->where('report_id', $reportId)->orderBy('created_at', 'DESC')->findAll();
    }

    public function getDueSchedules(): array
    {
        return $this->where('is_enabled', 1)
            ->where('next_run_at <=', date('Y-m-d H:i:s'))
            ->findAll();
    }

    public function getWithReportName(): array
    {
        return $this->select('rpt_schedules.*, rd.name as report_name, rd.slug as report_slug')
            ->join('rpt_definitions rd', 'rd.id = rpt_schedules.report_id', 'left')
            ->where('rpt_schedules.is_enabled', 1)
            ->orderBy('rpt_schedules.next_run_at', 'ASC')
            ->findAll();
    }
}
