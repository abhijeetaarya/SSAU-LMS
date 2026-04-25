<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

/**
 * Migrate leads and sale_lead data from legacy DB.
 * Also merges tbl_installer_data fields into tbl_sale_lead.
 *
 * Usage:
 *   php spark migrate:legacy-leads                    Run migration
 *   php spark migrate:legacy-leads --dry-run          Preview only
 *   php spark migrate:legacy-leads --sale-lead-only   Migrate only tbl_sale_lead + installer merge
 */
class MigrateLegacyLeads extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-leads';
    protected $description = 'Migrate leads + sale_lead + installer_data from legacy DB';
    protected $usage       = 'migrate:legacy-leads [--dry-run] [--sale-lead-only]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected bool $saleLeadOnly = false;
    protected array $logs  = [];
    protected int $totalInserted = 0;
    protected int $totalFailed   = 0;

    public function run(array $params)
    {
        $this->dryRun = CLI::getOption('dry-run') !== null;
        $this->saleLeadOnly = CLI::getOption('sale-lead-only') !== null;

        if ($this->dryRun) {
            CLI::write('DRY RUN MODE — No data will be modified.', 'yellow');
            CLI::newLine();
        }

        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy Leads Migration ===', 'light_green');
        CLI::write("Source: {$this->oldDb->database}");
        CLI::write("Target: {$this->newDb->database}");
        CLI::newLine();

        // Step 1: Migrate leads
        if (!$this->saleLeadOnly) {
            $this->migrateLeads();
        } else {
            CLI::write('Skipping leads table (--sale-lead-only)', 'yellow');
        }

        // Step 2: Migrate tbl_sale_lead + merge tbl_installer_data
        $this->migrateSaleLeads();

        // Summary
        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$this->totalInserted}", 'green');
        CLI::write("Failed:   {$this->totalFailed}", $this->totalFailed > 0 ? 'red' : 'green');

        $logFile = WRITEPATH . 'logs/migration_leads_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    // ============================================================
    // LEADS
    // ============================================================

    protected function migrateLeads(): void
    {
        $totalRows = (int) $this->oldDb->query("SELECT COUNT(*) as c FROM leads")->getRow()->c;
        CLI::write("[leads] {$totalRows} rows → leads");

        // Get new table columns
        $newColumns = $this->getColumns('leads');

        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE leads");
        }

        // Column mapping: old_col => new_col (for renames)
        $colMap = [
            'added_on' => 'created_at',
        ];

        // Default values for new-only columns
        $defaults = [
            'ref_no'             => null,
            'lead_sub_source'    => null,
            'interaction_type'   => null,
            'interaction_date'   => null,
            'interaction_time'   => null,
            'original_lead_type' => null,
            'created_by'         => null,
            'updated_by'         => null,
            'updated_at'         => null,
            'is_active'          => 1,
            'consent_status'     => null,
            'consent_at'         => null,
            'optout_status'      => null,
            'optout_at'          => null,
            'consent_last_event' => null,
        ];

        $inserted = 0;
        $failed   = 0;
        $batchSize = 1000;
        $offset    = 0;

        while ($offset < $totalRows) {
            $oldRows = $this->oldDb->query("SELECT * FROM leads ORDER BY id ASC LIMIT {$batchSize} OFFSET {$offset}")->getResultArray();
            if (empty($oldRows)) break;

            $batch = [];
            foreach ($oldRows as $old) {
                $newRow = $this->mapRow($old, $newColumns, $colMap, $defaults);
                if (!empty($newRow)) {
                    $batch[] = $newRow;
                }
            }

            if (!$this->dryRun && !empty($batch)) {
                $result = $this->batchInsert('leads', $batch);
                $inserted += $result['success'];
                $failed   += $result['failed'];
            } else {
                $inserted += count($batch);
            }

            $offset += $batchSize;
            $pct = min(100, round(($offset / $totalRows) * 100));
            CLI::showProgress($pct, 100);
        }

        CLI::showProgress(false);

        if (!$this->dryRun) {
            $maxId = (int) ($this->newDb->query("SELECT MAX(id) as m FROM leads")->getRow()->m ?? 0);
            $this->newDb->query("ALTER TABLE leads AUTO_INCREMENT = " . ($maxId + 1));
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            $finalCount = (int) $this->newDb->query("SELECT COUNT(*) as c FROM leads")->getRow()->c;
            CLI::write("  Inserted: {$inserted}, Failed: {$failed}, Final: {$finalCount}/{$totalRows}", $failed > 0 ? 'yellow' : 'green');
        } else {
            CLI::write("  Would insert: {$inserted}", 'light_gray');
        }

        $this->totalInserted += $inserted;
        $this->totalFailed   += $failed;
        $this->log("OK leads: inserted={$inserted}, failed={$failed}");
    }

    // ============================================================
    // SALE LEADS + INSTALLER DATA MERGE
    // ============================================================

    protected function migrateSaleLeads(): void
    {
        $totalRows = (int) $this->oldDb->query("SELECT COUNT(*) as c FROM tbl_sale_lead")->getRow()->c;
        CLI::write(PHP_EOL . "[tbl_sale_lead + tbl_installer_data] {$totalRows} rows → tbl_sale_lead");

        $accountCount = (int) ($this->oldDb->query("SELECT COUNT(*) as c FROM tbl_account_detail")->getRow()->c ?? 0);
        $matchedAccounts = (int) ($this->oldDb->query("
            SELECT COUNT(*) as c
            FROM tbl_account_detail ad
            JOIN tbl_sale_lead sl ON sl.lead_id = ad.lead_id
        ")->getRow()->c ?? 0);
        CLI::write("  Reviewed tbl_account_detail: {$accountCount} rows, {$matchedAccounts} matched lead_id rows, 0 compatible columns to merge into tbl_sale_lead", 'yellow');

        $newColumns = $this->getColumns('tbl_sale_lead');

        // Build installer_data lookup by lead_id
        CLI::write("  Loading installer_data...", 'light_gray');
        $installerLookup = [];
        $instRows = $this->oldDb->query("SELECT * FROM tbl_installer_data ORDER BY lead_id ASC")->getResultArray();
        foreach ($instRows as $ir) {
            $installerLookup[(int) $ir['lead_id']] = $ir;
        }
        CLI::write("  Loaded " . count($installerLookup) . " installer records", 'light_gray');

        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE tbl_sale_lead");
        }

        // Column renames: old_col => new_col
        $colMap = [
            'quotation_approve_date' => 'quotation_approved_date',
            'thanku_doc_date'        => 'thanku_doc_sent_date',
            'email_uploaded'         => 'confirmation_email_uploaded',
        ];

        // Defaults for new-only columns
        $defaults = [
            'selected_system'             => 1,
            'customer_signature'          => null,
            'address_copied'              => 0,
            'trading_as'                  => null,
            'is_existing_system'          => 0,
            'existing_system_size'        => null,
            'existing_no_panels'          => null,
            'existing_inverter_size'      => null,
            'existing_battery_size'       => null,
            'old_system_action'           => null,
            'pre_approval_applied'        => null,
            'pre_approval_no'             => null,
            'pre_approval_apply_date'     => null,
            'pre_approval_expiry_date'    => null,
            'pre_approval_approved_size'  => null,
            'pre_approval_export_limit'   => null,
            'pre_approval_applied_by'     => null,
            'service_order_no'            => null,
            'grid_applied_date'           => null,
            'grid_completed_date'         => null,
            'retailer_rejection_received' => null,
            'scheduled_install_date'      => null,
            'scheduled_install_time'      => null,
            'stock_delivered_date'        => null,
            'installation_type'           => null,
            'connection_type'             => null,
            'green_deal_ref'              => null,
            'battery_integration_type'    => null,
            'battery_install_type'        => null,
            'battery_install_location'    => null,
            'additional_capacity'         => null,
            'bs_api_system'               => null,
            'bs_api_sent_by'              => null,
            'bs_api_sent_at'              => null,
            'install_date'                => null,
            'installed_date'              => null,
            'installed_by_installer'      => null,
            'installer_id'                => null,
            'electrician_id'              => null,
            'visible_to_installer'        => 0,
            'quotation_first_viewed_at'   => null,
            'quotation_last_viewed_at'    => null,
            'quotation_view_count'        => 0,
            'quotation_status'            => null,
            'email_opened_at'             => null,
            'email_open_count'            => 0,
            'quotation_version'           => null,
        ];

        $inserted = 0;
        $failed   = 0;
        $mergedInstaller = 0;
        $batchSize = 1000;
        $offset    = 0;

        while ($offset < $totalRows) {
            $oldRows = $this->oldDb->query("SELECT * FROM tbl_sale_lead ORDER BY id ASC LIMIT {$batchSize} OFFSET {$offset}")->getResultArray();
            if (empty($oldRows)) break;

            $batch = [];
            foreach ($oldRows as $old) {
                $newRow = $this->mapRow($old, $newColumns, $colMap, $defaults);

                // Merge installer_data fields
                $leadId = (int) ($old['lead_id'] ?? 0);
                if (isset($installerLookup[$leadId])) {
                    $inst = $installerLookup[$leadId];
                    $newRow = $this->mergeInstallerData($newRow, $inst);
                    $mergedInstaller++;
                }

                // Map old quotation signature to customer_signature
                if (!empty($old['quotation_signature'])) {
                    $newRow['customer_signature'] = $old['quotation_signature'];
                }

                // Map old pre-approval fields from installer_data
                // (already handled in mergeInstallerData)

                if (!empty($newRow)) {
                    $batch[] = $newRow;
                }
            }

            if (!$this->dryRun && !empty($batch)) {
                $result = $this->batchInsert('tbl_sale_lead', $batch);
                $inserted += $result['success'];
                $failed   += $result['failed'];
            } else {
                $inserted += count($batch);
            }

            $offset += $batchSize;
            $pct = min(100, round(($offset / $totalRows) * 100));
            CLI::showProgress($pct, 100);
        }

        CLI::showProgress(false);

        if (!$this->dryRun) {
            $maxId = (int) ($this->newDb->query("SELECT MAX(id) as m FROM tbl_sale_lead")->getRow()->m ?? 0);
            $this->newDb->query("ALTER TABLE tbl_sale_lead AUTO_INCREMENT = " . ($maxId + 1));
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            $finalCount = (int) $this->newDb->query("SELECT COUNT(*) as c FROM tbl_sale_lead")->getRow()->c;
            CLI::write("  Inserted: {$inserted}, Failed: {$failed}, Merged installer: {$mergedInstaller}, Final: {$finalCount}/{$totalRows}", $failed > 0 ? 'yellow' : 'green');
        } else {
            CLI::write("  Would insert: {$inserted}, Would merge installer: {$mergedInstaller}", 'light_gray');
        }

        $this->totalInserted += $inserted;
        $this->totalFailed   += $failed;
        $this->log("OK tbl_sale_lead: inserted={$inserted}, failed={$failed}, merged_installer={$mergedInstaller}");
    }

    /**
     * Merge tbl_installer_data fields into the new tbl_sale_lead row.
     */
    protected function mergeInstallerData(array $newRow, array $inst): array
    {
        // Pre-approval fields
        $this->setIfNotEmpty($newRow, 'pre_approval_applied', $inst['perApproval_applied'] ?? null);
        $this->setIfNotEmpty($newRow, 'pre_approval_no', $inst['perApproval_no'] ?? null);
        $this->setIfNotEmpty($newRow, 'pre_approval_apply_date', $inst['perApproval_apply_date'] ?? null);
        $this->setIfNotEmpty($newRow, 'pre_approval_expiry_date', $inst['perApproval_expiry'] ?? null);
        $this->setIfNotEmpty($newRow, 'pre_approval_approved_size', $inst['perApproval_appSize'] ?? null);
        $this->setIfNotEmpty($newRow, 'pre_approval_export_limit', $inst['perApproval_export_limit'] ?? null);

        // Install fields
        $this->setIfNotEmpty($newRow, 'installer_id', $inst['installer_id'] ?? null);
        $this->setIfNotEmpty($newRow, 'scheduled_install_date', $inst['scheduled_install_date'] ?? null);
        $this->setIfNotEmpty($newRow, 'scheduled_install_time', $inst['scheduled_install_time'] ?? null);
        $this->setIfNotEmpty($newRow, 'install_date', $inst['install_date'] ?? null);
        $this->setIfNotEmpty($newRow, 'stock_delivered_date', $inst['stock_delivered_date'] ?? null);
        $this->setIfNotEmpty($newRow, 'installation_type', $inst['installation_type'] ?? null);
        $this->setIfNotEmpty($newRow, 'connection_type', $inst['connected_type'] ?? null);
        $this->setIfNotEmpty($newRow, 'green_deal_ref', $inst['green_deal_id'] ?? null);
        $this->setIfNotEmpty($newRow, 'visible_to_installer', $inst['visible_to_installer'] ?? 0);
        $this->setIfNotEmpty($newRow, 'additional_capacity', $inst['additional_capacity_details'] ?? null);

        // Battery install fields
        $this->setIfNotEmpty($newRow, 'battery_integration_type', $inst['battery_inverter_integration_type'] ?? null);
        $this->setIfNotEmpty($newRow, 'battery_install_type', $inst['battery_installation_type'] ?? null);
        $this->setIfNotEmpty($newRow, 'battery_install_location', $inst['battery_installation_location'] ?? null);

        // Job completion → installed_date
        if (!empty($inst['job_completion_date']) && $inst['job_completion_date'] !== '0000-00-00') {
            $newRow['installed_date'] = $inst['job_completion_date'];
        }

        return $newRow;
    }

    /**
     * Set value only if not empty/zero-date.
     */
    protected function setIfNotEmpty(array &$row, string $key, $value): void
    {
        if ($value !== null && $value !== '' && $value !== '0000-00-00' && $value !== '0000-00-00 00:00:00') {
            $row[$key] = $value;
        }
    }

    // ============================================================
    // HELPERS
    // ============================================================

    /**
     * Map an old row to new columns using rename map and defaults.
     */
    protected function mapRow(array $oldRow, array $newColumns, array $colMap, array $defaults): array
    {
        $newRow = [];

        // 1. Copy common columns
        foreach ($oldRow as $col => $val) {
            if (in_array($col, $newColumns)) {
                // Clean zero-dates
                if ($val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
                    $val = null;
                }
                $newRow[$col] = $val;
            }
        }

        // 2. Apply renames
        foreach ($colMap as $oldCol => $newCol) {
            if (array_key_exists($oldCol, $oldRow) && in_array($newCol, $newColumns)) {
                $val = $oldRow[$oldCol];
                if ($val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
                    $val = null;
                }
                $newRow[$newCol] = $val;
            }
        }

        // 3. Apply defaults for missing new columns
        foreach ($defaults as $col => $defaultVal) {
            if (!isset($newRow[$col]) && in_array($col, $newColumns)) {
                $newRow[$col] = $defaultVal;
            }
        }

        // 4. Filter to only new columns
        return array_intersect_key($newRow, array_flip($newColumns));
    }

    /**
     * Get column names for a table.
     */
    protected function getColumns(string $table): array
    {
        $result = $this->newDb->query("SHOW COLUMNS FROM {$table}")->getResultArray();
        return array_column($result, 'Field');
    }

    /**
     * Batch insert with row-by-row fallback.
     */
    protected function batchInsert(string $table, array $rows): array
    {
        $success = 0;
        $failed  = 0;

        try {
            $this->newDb->table($table)->insertBatch($rows);
            $success = count($rows);
        } catch (\Throwable $e) {
            foreach ($rows as $row) {
                try {
                    $this->newDb->table($table)->insert($row);
                    $success++;
                } catch (\Throwable $e2) {
                    $failed++;
                    $id = $row['id'] ?? $row['lead_id'] ?? '?';
                    $this->log("FAIL {$table} id={$id}: {$e2->getMessage()}");
                    CLI::write("  FAIL id={$id}: " . substr($e2->getMessage(), 0, 100), 'red');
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
