<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Purges old auth security records to prevent table bloat.
 *
 * Usage:
 *   php spark auth:cleanup         # default 90 days
 *   php spark auth:cleanup 60      # custom retention in days
 *
 * Recommended cron (daily at 2am):
 *   0 2 * * * cd /path/to/project && php spark auth:cleanup
 */
class AuthCleanup extends BaseCommand
{
    protected $group       = 'Auth';
    protected $name        = 'auth:cleanup';
    protected $description = 'Purge old login_attempts, auth_audit_log, and password_history records.';
    protected $usage       = 'auth:cleanup [days]';
    protected $arguments   = [
        'days' => 'Retention period in days (default: 90)',
    ];

    public function run(array $params)
    {
        $days     = (int) ($params[0] ?? 90);
        $cutoff   = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        $db       = db_connect();
        $total    = 0;

        CLI::write("Purging records older than {$days} days (before {$cutoff})...", 'yellow');

        // 1. login_attempts
        $db->table('login_attempts')->where('attempted_at <', $cutoff)->delete();
        $count = $db->affectedRows();
        $total += $count;
        CLI::write("  login_attempts: {$count} rows deleted", 'green');

        // 2. auth_audit_log
        $db->table('auth_audit_log')->where('created_at <', $cutoff)->delete();
        $count = $db->affectedRows();
        $total += $count;
        CLI::write("  auth_audit_log: {$count} rows deleted", 'green');

        // 3. Expired password reset tokens
        $db->table('auth_password_resets')->where('expires_at <', date('Y-m-d H:i:s'))->delete();
        $count = $db->affectedRows();
        $total += $count;
        CLI::write("  auth_password_resets (expired): {$count} rows deleted", 'green');

        CLI::write("Done. {$total} total rows purged.", 'white');
    }
}
