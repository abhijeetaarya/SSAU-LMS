<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MigrateSmsTemplates extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:sms-templates';
    protected $description = 'Migrate old tbl_sms_template to sms_templates with placeholder conversion';

    public function run(array $params)
    {
        require_once APPPATH . 'Database/Migrations/2026-04-14-000002_MigrateOldSmsTemplates.php';

        $migration = new \App\Database\Migrations\MigrateOldSmsTemplates();
        $migration->up();
        CLI::write('SMS template migration completed.', 'green');
    }
}
