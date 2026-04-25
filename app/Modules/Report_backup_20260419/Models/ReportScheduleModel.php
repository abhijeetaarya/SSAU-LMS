<?php

namespace Modules\Report\Models;

use CodeIgniter\Model;

class ReportScheduleModel extends Model
{
    protected $table         = 'tbl_report_schedule';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'report_id', 'frequency', 'day_of_week', 'day_of_month',
        'send_time', 'email_to', 'filters_snapshot',
        'last_sent_at', 'status', 'created_by',
    ];
    protected $useTimestamps = false;

    protected array $casts = [];

    /**
     * Get schedules for a report.
     */
    public function getByReportId(int $reportId): array
    {
        return $this->where('report_id', $reportId)->findAll();
    }

    /**
     * Get all active schedules due to run.
     */
    public function getDueSchedules(): array
    {
        $now       = date('H:i');
        $dayOfWeek = (int)date('w');
        $dayOfMonth= (int)date('j');

        return $this->where('status', 1)
            ->where('send_time <=', $now)
            ->groupStart()
                ->where('frequency', 'daily')
                ->orGroupStart()
                    ->where('frequency', 'weekly')
                    ->where('day_of_week', $dayOfWeek)
                ->groupEnd()
                ->orGroupStart()
                    ->where('frequency', 'monthly')
                    ->where('day_of_month', $dayOfMonth)
                ->groupEnd()
            ->groupEnd()
            ->groupStart()
                ->where('last_sent_at IS NULL', null, false)
                ->orWhere('DATE(last_sent_at) <', date('Y-m-d'))
            ->groupEnd()
            ->findAll();
    }
}
