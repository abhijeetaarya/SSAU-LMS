<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

class MigrateLegacyInstallationDetails extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-installation-details';
    protected $description = 'Migrate salesform installation details from legacy tbl_sale_lead to custom_field_values';
    protected $usage       = 'migrate:legacy-installation-details [--dry-run]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected array $logs = [];
    protected array $fieldMap = [];

    public function run(array $params)
    {
        $this->dryRun = CLI::getOption('dry-run') !== null;

        if ($this->dryRun) {
            CLI::write('DRY RUN MODE - No data will be modified.', 'yellow');
            CLI::newLine();
        }

        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy Installation Detail Migration ===', 'light_green');
        CLI::write("Source: {$this->oldDb->database}.tbl_sale_lead");
        CLI::write("Target: {$this->newDb->database}.custom_field_values");
        CLI::newLine();

        $this->fieldMap = $this->loadFieldMap();
        if ($this->fieldMap === []) {
            CLI::error('No custom fields found for module_key=installation_detail');
            return;
        }

        $totalRows = (int) ($this->oldDb->query("SELECT COUNT(*) AS c FROM tbl_sale_lead")->getRow()->c ?? 0);
        CLI::write("[tbl_sale_lead] {$totalRows} rows to review");

        if (!$this->dryRun) {
            $this->newDb->table('custom_field_values')
                ->where('module_key', 'installation_detail')
                ->delete();
            CLI::write('Cleared existing installation_detail custom field values', 'light_gray');
        }

        $batchSize = 1000;
        $offset = 0;
        $inserted = 0;
        $skipped = 0;
        $failed = 0;

        while ($offset < $totalRows) {
            $rows = $this->oldDb->query(
                "SELECT * FROM tbl_sale_lead ORDER BY id ASC LIMIT {$batchSize} OFFSET {$offset}"
            )->getResultArray();

            if (empty($rows)) {
                break;
            }

            $batch = [];

            foreach ($rows as $old) {
                $recordId = (int) ($old['lead_id'] ?? 0);
                if ($recordId <= 0) {
                    continue;
                }

                foreach ($this->sourceMappings() as $fieldName => $config) {
                    $fieldId = $this->fieldMap[$fieldName]['id'] ?? null;
                    if (!$fieldId) {
                        continue;
                    }

                    $raw = $old[$config['source']] ?? null;
                    $value = $this->normalizeValue($raw, $config['type'] ?? 'text', $config['map'] ?? []);

                    if ($value === null || $value === '') {
                        $skipped++;
                        continue;
                    }

                    $batch[] = [
                        'module_key' => 'installation_detail',
                        'record_id'  => $recordId,
                        'field_id'   => (int) $fieldId,
                        'value'      => $value,
                        'created_by' => 1,
                        'updated_by' => null,
                    ];
                }
            }

            if (!$this->dryRun && !empty($batch)) {
                try {
                    $this->newDb->table('custom_field_values')->insertBatch($batch);
                    $inserted += count($batch);
                } catch (\Throwable $e) {
                    foreach ($batch as $row) {
                        try {
                            $this->newDb->table('custom_field_values')->insert($row);
                            $inserted++;
                        } catch (\Throwable $e2) {
                            $failed++;
                            $this->log("FAIL record_id={$row['record_id']} field_id={$row['field_id']}: {$e2->getMessage()}");
                        }
                    }
                }
            } else {
                $inserted += count($batch);
            }

            $offset += $batchSize;
            $pct = min(100, round(($offset / max(1, $totalRows)) * 100));
            CLI::showProgress($pct, 100);
        }

        CLI::showProgress(false);

        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$inserted}", 'green');
        CLI::write("Skipped empty values: {$skipped}", 'yellow');
        CLI::write("Failed: {$failed}", $failed > 0 ? 'red' : 'green');

        $logFile = WRITEPATH . 'logs/migration_installation_details_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    protected function loadFieldMap(): array
    {
        $rows = $this->newDb->query("
            SELECT cf.id, cf.name
            FROM custom_fields cf
            JOIN custom_modules cm ON cm.id = cf.module_id
            WHERE cm.module_key = 'installation_detail' AND cf.status = 1
        ")->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['name']] = $row;
        }

        return $map;
    }

    protected function sourceMappings(): array
    {
        return [
            'storeys' => [
                'source' => 'storeys',
                'type'   => 'option',
                'map'    => [
                    'single' => 'single',
                    'double' => 'double_storey',
                    'double storey' => 'double_storey',
                    'other' => 'other',
                ],
            ],
            'storeys_other' => ['source' => 'other_stories', 'type' => 'text'],
            'roof_type' => [
                'source' => 'roof_type',
                'type'   => 'option',
                'map'    => [
                    'tile' => 'tile',
                    'tin' => 'tin',
                    'clip lock' => 'klip_lok',
                    'klip lok' => 'klip_lok',
                    'other' => 'other',
                ],
            ],
            'roof_type_other' => ['source' => 'other_roof', 'type' => 'text'],
            'have_spare_tiles' => [
                'source' => 'have_spare_tiles',
                'type'   => 'yesno',
            ],
            'surface' => [
                'source' => 'surface',
                'type'   => 'option',
                'map'    => [
                    'flat' => 'flat',
                    'pitched' => 'pitched',
                    'other' => 'other',
                ],
            ],
            'installation_site' => [
                'source' => 'intall_site',
                'type'   => 'option',
                'map'    => [
                    'house' => 'house',
                    'shed' => 'shed',
                    'garage' => 'garage',
                    'other' => 'other',
                ],
            ],
            'installation_site_other' => ['source' => 'other_intall_site', 'type' => 'text'],
            'wall_type' => [
                'source' => 'wall_type',
                'type'   => 'option',
                'map'    => [
                    'brick' => 'brick',
                    'weather' => 'weather_board',
                    'weather board' => 'weather_board',
                    'hebel' => 'hebel',
                    'other' => 'other',
                ],
            ],
            'wall_type_other' => ['source' => 'other_wall_type', 'type' => 'text'],
            'trenching_required' => [
                'source' => 'trenching_required',
                'type'   => 'yesno',
            ],
            'switchboard_upgrade_required' => [
                'source' => 'switchboard_upgrade',
                'type'   => 'yesno',
            ],
            'switchboard_location' => ['source' => 'switchboard_location', 'type' => 'text'],
            'have_stable_internet' => [
                'source' => 'have_stable_internet',
                'type'   => 'yesno',
            ],
            'have_solar_system' => [
                'source' => 'have_solar_system',
                'type'   => 'yesno',
            ],
            'existing_system_action' => [
                'source' => 'existing_system_action',
                'type'   => 'option',
                'map'    => [
                    'is it to be removed' => 'to_be_removed',
                    'to be removed' => 'to_be_removed',
                    'not to be removed' => 'not_to_be_removed',
                ],
            ],
        ];
    }

    protected function normalizeValue($raw, string $type, array $map = []): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = trim((string) $raw);
        if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        if ($type === 'text') {
            return $value;
        }

        $key = strtolower($value);

        if ($type === 'yesno') {
            if ($key === 'yes') {
                return 'yes';
            }
            if ($key === 'no') {
                return 'no';
            }
            return null;
        }

        if ($type === 'option') {
            return $map[$key] ?? null;
        }

        return $value;
    }

    protected function log(string $msg): void
    {
        $this->logs[] = '[' . date('Y-m-d H:i:s') . '] ' . $msg;
    }
}
