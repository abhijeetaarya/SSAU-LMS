<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

/**
 * Migrate master data from legacy database (au_startsolarlms) to new database (ssau_v2).
 *
 * Usage:
 *   php spark migrate:legacy-master              Run migration
 *   php spark migrate:legacy-master --dry-run     Preview only, no changes
 *   php spark migrate:legacy-master --table=vendor Migrate single table
 */
class MigrateLegacyMaster extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-master';
    protected $description = 'Migrate master data from legacy DB (au_startsolarlms) to new DB (ssau_v2)';
    protected $usage       = 'migrate:legacy-master [--dry-run] [--table=table_name]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected int $totalInserted = 0;
    protected int $totalSkipped  = 0;
    protected int $totalFailed   = 0;
    protected array $logs = [];

    /**
     * Master table migration config.
     * Format: [old_table, new_table, column_map, options]
     *
     * column_map: ['old_col' => 'new_col'] for renames, or null for auto-match common columns
     * Special values:
     *   '_defaults' => ['new_col' => 'value']  — set default for new-only columns
     *   '_skip'     => ['old_col1', 'old_col2'] — skip these old columns
     */
    protected function getMigrationConfig(): array
    {
        return [
            [
                'old' => 'tbl_case_status',
                'new' => 'tbl_case_status',
                'map' => null, // All columns match
            ],
            [
                'old' => 'tbl_lead_source',
                'new' => 'tbl_lead_source',
                'map' => ['source' => 'name'], // Renamed column
            ],
            [
                'old' => 'tbl_product',
                'new' => 'tbl_product',
                'map' => null,
                'defaults' => ['before_sale' => 0, 'unit' => ''],
            ],
            [
                'old' => 'tbl_product_brand',
                'new' => 'tbl_product_brand',
                'map' => ['p_id' => 'pid', 'brand_name' => 'brand'],
                'defaults' => ['old_id' => null, 'logo_url' => null],
            ],
            [
                'old' => 'tbl_product_size',
                'new' => 'tbl_product_size',
                'map' => ['p_id' => 'pid', 'b_id' => 'pbid', 'p_size' => 'size'],
                'defaults' => ['old_id' => null],
            ],
            [
                'old' => 'tbl_product_model',
                'new' => 'tbl_product_model',
                'map' => ['p_id' => 'pid', 'b_id' => 'pbid', 'p_size' => 'psid', 'p_model' => 'model'],
                'defaults' => ['old_id' => null, 'skus' => null, 'usable_capacity' => null, 'open_solar_model' => null, 'warranty_statement' => null, 'performance_statement' => null, 'additional_attr' => null],
            ],
            [
                'old' => 'tbl_payment_method',
                'new' => 'tbl_payment_method',
                'map' => null,
            ],
            [
                'old' => 'tbl_payment_type',
                'new' => 'tbl_payment_type',
                'map' => null,
            ],
            [
                'old' => 'tbl_business_type',
                'new' => 'tbl_business_type',
                'map' => ['business_type' => 'name'],
            ],
            [
                'old' => 'tbl_output_reason',
                'new' => 'tbl_output_reason',
                'map' => null,
                'defaults' => ['status' => 1],
            ],
            [
                'old' => 'tbl_complaints_purpose',
                'new' => 'tbl_complaints_purpose',
                'map' => null,
                'defaults' => ['added_on' => date('Y-m-d H:i:s')],
            ],
            [
                'old' => 'tbl_complaints_source',
                'new' => 'tbl_complaints_source',
                'map' => null,
                'defaults' => ['added_on' => date('Y-m-d H:i:s')],
            ],
            [
                'old' => 'vendor',
                'new' => 'vendor',
                'map' => null,
                'defaults' => ['lead_type' => null, 'allowed_to_export' => 0, 'export_days_limit' => 0, 'api_access' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => null, 'deleted_at' => null],
            ],
            [
                'old' => 'tbl_doc_cat',
                'new' => 'tbl_doc_cat',
                'map' => null,
                'defaults' => ['sample_image' => null, 'sample_image_key' => null, 'is_required_global' => 0],
            ],
            [
                'old' => 'tbl_power_dis',
                'new' => 'tbl_power_dis',
                'map' => null,
            ],
            [
                'old' => 'tbl_power_ret',
                'new' => 'tbl_power_ret',
                'map' => null,
                'defaults' => ['email' => null],
            ],
            [
                'old' => 'tbl_solar_rebate',
                'new' => 'tbl_solar_rebate',
                'map' => null,
            ],
            [
                'old' => 'tbl_battery_stc_price',
                'new' => 'tbl_battery_stc_price',
                'map' => null,
            ],
            [
                'old' => 'tbl_pc_rating',
                'new' => 'tbl_pc_rating',
                'map' => null,
            ],
            [
                'old' => 'tbl_pc_rating_2020',
                'new' => 'tbl_pc_rating_2020',
                'map' => null,
            ],
            [
                'old' => 'tbl_dnc',
                'new' => 'tbl_dnc',
                'map' => null,
            ],
            [
                'old' => 'tbl_purpose_question',
                'new' => 'tbl_purpose_question',
                'map' => null,
                'defaults' => ['added_on' => date('Y-m-d H:i:s')],
            ],
            [
                'old' => 'tbl_quick_solution',
                'new' => 'tbl_quick_solution',
                'map' => null,
            ],
            [
                'old' => 'tbl_solarvic_status',
                'new' => 'tbl_solarvic_status',
                'map' => ['portal_status' => 'solarvic_portal_status'],
                'defaults' => ['solarvic_status' => ''],
                'transform' => function (array $row): array {
                    // Map old 'state' to new 'solarvic_status' if needed
                    if (isset($row['status'])) {
                        $row['solarvic_status'] = $row['solarvic_status'] ?: $row['status'];
                    }
                    return $row;
                },
            ],
            [
                'old' => 'tbl_finance',
                'new' => 'tbl_finance',
                'map' => null,
            ],
            [
                'old' => 'tbl_complaint_warranty_doccat',
                'new' => 'tbl_complaint_warranty_doccat',
                'map' => null,
            ],
            [
                'old' => 'tbl_complaint_warranty_status',
                'new' => 'tbl_complaint_warranty_status',
                'map' => null,
            ],
        ];
    }

    public function run(array $params)
    {
        $this->dryRun = CLI::getOption('dry-run') !== null;
        $singleTable  = CLI::getOption('table');

        if ($this->dryRun) {
            CLI::write('DRY RUN MODE — No data will be modified.', 'yellow');
            CLI::newLine();
        }

        // Connect to both databases
        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy Master Data Migration ===', 'light_green');
        CLI::write("Source: {$this->oldDb->database}");
        CLI::write("Target: {$this->newDb->database}");
        CLI::newLine();

        $configs = $this->getMigrationConfig();

        foreach ($configs as $config) {
            $oldTable = $config['old'];
            $newTable = $config['new'];

            // Filter single table if specified
            if ($singleTable && $singleTable !== $oldTable && $singleTable !== $newTable) {
                continue;
            }

            $this->migrateTable($config);
        }

        // Summary
        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$this->totalInserted}", 'green');
        CLI::write("Skipped:  {$this->totalSkipped}", 'yellow');
        CLI::write("Failed:   {$this->totalFailed}", $this->totalFailed > 0 ? 'red' : 'green');

        // Write log file
        $logFile = WRITEPATH . 'logs/migration_master_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    protected function migrateTable(array $config): void
    {
        $oldTable  = $config['old'];
        $newTable  = $config['new'];
        $colMap    = $config['map'] ?? [];
        $defaults  = $config['defaults'] ?? [];
        $transform = $config['transform'] ?? null;

        // Get old data
        $oldRows = $this->oldDb->query("SELECT * FROM {$oldTable} ORDER BY id ASC")->getResultArray();
        $oldCount = count($oldRows);

        if ($oldCount === 0) {
            CLI::write("[{$oldTable}] No data in source — skipping.", 'yellow');
            $this->log("SKIP {$oldTable}: No source data");
            return;
        }

        // Get new table columns
        $newColsResult = $this->newDb->query("SHOW COLUMNS FROM {$newTable}")->getResultArray();
        $newColumns = array_column($newColsResult, 'Field');

        // Get current new table count
        $newCount = (int) $this->newDb->query("SELECT COUNT(*) as c FROM {$newTable}")->getRow()->c;

        CLI::write("[{$oldTable} → {$newTable}] Source: {$oldCount} rows, Target: {$newCount} rows");

        // Truncate new table (preserving auto_increment reset)
        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE {$newTable}");
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            CLI::write("  Truncated {$newTable}", 'light_gray');
        } else {
            CLI::write("  Would truncate {$newTable}", 'light_gray');
        }

        $inserted = 0;
        $failed   = 0;
        $batchData = [];

        foreach ($oldRows as $oldRow) {
            $newRow = [];

            // 1. Map common columns (same name in both)
            foreach ($oldRow as $col => $val) {
                if (in_array($col, $newColumns)) {
                    $newRow[$col] = $val;
                }
            }

            // 2. Apply column renames
            if (!empty($colMap)) {
                foreach ($colMap as $oldCol => $newCol) {
                    if (array_key_exists($oldCol, $oldRow) && in_array($newCol, $newColumns)) {
                        $newRow[$newCol] = $oldRow[$oldCol];
                    }
                }
            }

            // 3. Apply defaults for new-only columns
            foreach ($defaults as $col => $defaultVal) {
                if (!isset($newRow[$col]) && in_array($col, $newColumns)) {
                    $newRow[$col] = $defaultVal;
                }
            }

            // 4. Apply transform function
            if ($transform) {
                $newRow = $transform($newRow);
            }

            // 5. Remove any columns not in new table
            $newRow = array_intersect_key($newRow, array_flip($newColumns));

            if (empty($newRow)) {
                $failed++;
                $this->log("FAIL {$newTable} id={$oldRow['id']}: No mappable columns");
                continue;
            }

            $batchData[] = $newRow;

            // Batch insert every 500 rows
            if (count($batchData) >= 500) {
                if (!$this->dryRun) {
                    $result = $this->batchInsert($newTable, $batchData);
                    $inserted += $result['success'];
                    $failed   += $result['failed'];
                } else {
                    $inserted += count($batchData);
                }
                $batchData = [];
            }
        }

        // Insert remaining batch
        if (!empty($batchData)) {
            if (!$this->dryRun) {
                $result = $this->batchInsert($newTable, $batchData);
                $inserted += $result['success'];
                $failed   += $result['failed'];
            } else {
                $inserted += count($batchData);
            }
        }

        // Verify
        if (!$this->dryRun) {
            $finalCount = (int) $this->newDb->query("SELECT COUNT(*) as c FROM {$newTable}")->getRow()->c;
            $maxId = $this->newDb->query("SELECT MAX(id) as m FROM {$newTable}")->getRow()->m ?? 0;

            // Reset auto_increment to max+1
            $this->newDb->query("ALTER TABLE {$newTable} AUTO_INCREMENT = " . ($maxId + 1));

            $status = ($finalCount === $oldCount) ? 'green' : 'yellow';
            CLI::write("  Inserted: {$inserted}, Failed: {$failed}, Final count: {$finalCount}/{$oldCount}, Max ID: {$maxId}", $status);
        } else {
            CLI::write("  Would insert: {$inserted} rows", 'light_gray');
        }

        $this->totalInserted += $inserted;
        $this->totalFailed   += $failed;
        $this->log("OK {$oldTable} → {$newTable}: inserted={$inserted}, failed={$failed}");
    }

    /**
     * Batch insert with individual fallback on failure.
     */
    protected function batchInsert(string $table, array $rows): array
    {
        $success = 0;
        $failed  = 0;

        try {
            // Try batch insert
            $this->newDb->table($table)->insertBatch($rows);
            $success = count($rows);
        } catch (\Throwable $e) {
            // Fallback: insert one by one to find the bad row
            foreach ($rows as $row) {
                try {
                    $this->newDb->table($table)->insert($row);
                    $success++;
                } catch (\Throwable $e2) {
                    $failed++;
                    $id = $row['id'] ?? '?';
                    $this->log("FAIL {$table} id={$id}: {$e2->getMessage()}");
                    CLI::write("  FAIL id={$id}: {$e2->getMessage()}", 'red');
                }
            }
        }

        return ['success' => $success, 'failed' => $failed];
    }

    protected function log(string $msg): void
    {
        $this->logs[] = '[' . date('Y-m-d H:i:s') . '] ' . $msg;
    }
}
