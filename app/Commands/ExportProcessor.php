<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Reporting\Services\ExportService;

class ExportProcessor extends BaseCommand
{
    protected $group       = 'Reporting';
    protected $name        = 'report:export-process';
    protected $description = 'Process pending async report exports.';

    public function run(array $params)
    {
        $svc = new ExportService();
        $pending = $svc->getPendingExports();

        if (empty($pending)) {
            CLI::write('No pending exports.', 'yellow');
            return;
        }

        CLI::write(count($pending) . ' pending export(s). Processing...', 'cyan');

        $results = $svc->processPendingExports();

        $success = count(array_filter($results, fn($r) => $r['success']));
        $failed  = count($results) - $success;

        CLI::write("Done. Success: {$success}, Failed: {$failed}", $failed > 0 ? 'yellow' : 'green');
    }
}
