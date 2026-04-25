<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Reporting\Services\ReportScheduleService;

class ReportScheduleRunner extends BaseCommand
{
    protected $group       = 'Reporting';
    protected $name        = 'report:schedule';
    protected $description = 'Execute all due scheduled reports.';

    public function run(array $params)
    {
        $svc = new ReportScheduleService();
        $due = $svc->getDueSchedules();

        if (empty($due)) {
            CLI::write('No scheduled reports are due.', 'yellow');
            return;
        }

        CLI::write(count($due) . ' schedule(s) due. Processing...', 'cyan');

        $success = 0;
        $failed  = 0;

        foreach ($due as $schedule) {
            $reportId = $schedule['report_id'] ?? 0;
            CLI::write("  Running schedule #{$schedule['id']} (report #{$reportId})...", 'white');

            $result = $svc->executeSchedule($schedule);

            if ($result['success']) {
                $success++;
                CLI::write("    OK — {$result['rows']} rows exported", 'green');
            } else {
                $failed++;
                CLI::write("    FAILED — {$result['error']}", 'red');
            }
        }

        CLI::write("Done. Success: {$success}, Failed: {$failed}", $failed > 0 ? 'yellow' : 'green');
    }
}
