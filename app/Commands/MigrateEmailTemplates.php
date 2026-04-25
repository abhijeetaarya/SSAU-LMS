<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MigrateEmailTemplates extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:email-templates';
    protected $description = 'Migrate old tbl_email_template to mail_templates with placeholder conversion';

    public function run(array $params)
    {
        require_once APPPATH . 'Database/Migrations/2026-04-14-000001_MigrateOldEmailTemplates.php';

        $migration = new \App\Database\Migrations\MigrateOldEmailTemplates();
        $migration->up();
        CLI::write('Email template migration completed.', 'green');
    }
}
