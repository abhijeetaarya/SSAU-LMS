<?php

namespace App\Commands;

use App\Services\MailQueueService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MailWorker extends BaseCommand
{
    protected $group       = 'Mail';
    protected $name        = 'mail:worker';
    protected $description = 'Process queued emails via PHPMailer.';

    public function run(array $params)
    {
        $batch  = (int)($params[0] ?? (int) env('mail.worker_batch', 50));
        $loops  = (int)($params[1] ?? (int) env('mail.worker_loops', 3));
        $worker = gethostname() . ':' . getmypid();

        $svc = new MailQueueService();

        for ($i = 0; $i < $loops; $i++) {
            $jobs = $svc->claimBatch($batch, $worker);

            if (!$jobs) {
                CLI::write('No pending jobs.', 'yellow');
                return;
            }

            CLI::write('Claimed ' . count($jobs) . ' jobs', 'green');

            foreach ($jobs as $job) {
                try {
                    $ok = $svc->processJob($job);
                    CLI::write("Job #{$job['id']} => " . ($ok ? 'SENT' : 'FAILED/RETRY'), $ok ? 'green' : 'red');
                } catch (\Throwable $e) {
                    CLI::error("Job #{$job['id']} exception: " . $e->getMessage());
                }
            }
        }
    }
}
