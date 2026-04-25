<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

/**
 * Populate tbl_lead_system_detail from old tbl_sale_lead, tbl_account_detail & tbl_installer_data.
 *
 * Old system: one lead = one system (no sid concept)
 * New system: one lead = multiple systems (sid = 1,2,3...)
 * For migration: all old data gets sid = 1
 *
 * Data sources for tbl_lead_system_detail:
 *   - tbl_sale_lead: STC info, finance, deposit, pricing
 *   - tbl_installer_data: STC details (no_stc, stc_rate, stc_price_weGet, etc.)
 *   - tbl_account_detail: not mapped to system_detail (separate accounting table)
 *
 * Usage:
 *   php spark migrate:legacy-system-detail              Run migration
 *   php spark migrate:legacy-system-detail --dry-run     Preview only
 */
class MigrateLegacySystemDetail extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-system-detail';
    protected $description = 'Populate tbl_lead_system_detail from old sale_lead + installer_data';
    protected $usage       = 'migrate:legacy-system-detail [--dry-run]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected array $logs  = [];
    protected int $totalInserted = 0;
    protected int $totalFailed   = 0;

    public function run(array $params)
    {
        $this->dryRun = CLI::getOption('dry-run') !== null;

        if ($this->dryRun) {
            CLI::write('DRY RUN MODE — No data will be modified.', 'yellow');
            CLI::newLine();
        }

        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy System Detail Migration ===', 'light_green');
        CLI::write("Source: tbl_sale_lead + tbl_installer_data (au_startsolarlms)");
        CLI::write("Target: tbl_lead_system_detail (ssau_v2)");
        CLI::newLine();

        // Load installer_data lookup
        CLI::write('Loading installer_data...', 'light_gray');
        $installerLookup = [];
        $instRows = $this->oldDb->query("SELECT * FROM tbl_installer_data ORDER BY lead_id ASC")->getResultArray();
        foreach ($instRows as $ir) {
            $installerLookup[(int) $ir['lead_id']] = $ir;
        }
        CLI::write("Loaded " . count($installerLookup) . " installer records", 'light_gray');

        // Get all sale_leads from old DB
        $totalRows = (int) $this->oldDb->query("SELECT COUNT(*) as c FROM tbl_sale_lead")->getRow()->c;
        CLI::write("[tbl_sale_lead] {$totalRows} rows → tbl_lead_system_detail (sid=1)");

        // Truncate target
        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE tbl_lead_system_detail");
            CLI::write('Truncated tbl_lead_system_detail', 'light_gray');
        }

        $inserted = 0;
        $failed   = 0;
        $batchSize = 1000;
        $offset    = 0;

        while ($offset < $totalRows) {
            $saleRows = $this->oldDb->query(
                "SELECT * FROM tbl_sale_lead ORDER BY id ASC LIMIT {$batchSize} OFFSET {$offset}"
            )->getResultArray();

            if (empty($saleRows)) break;

            $batch = [];

            foreach ($saleRows as $sl) {
                $leadId = (int) $sl['lead_id'];
                $inst   = $installerLookup[$leadId] ?? [];

                $row = [
                    'lead_id' => $leadId,
                    'sid'     => 1, // Default system 1 for all old data

                    // OpenSolar (not in old system)
                    'opensolar_pid'         => null,
                    'opensolar_system_data' => null,
                    'system_design_comment' => null,

                    // STC — from installer_data (primary) or sale_lead (fallback)
                    'no_stc'    => $this->val($inst['no_stc'] ?? null) ?: $this->val($sl['ttl_stc'] ?? null),
                    'stc_rate'  => $this->val($inst['today_stc_price'] ?? null) ?: $this->val($sl['stc_rate'] ?? null),
                    'stc_price' => $this->val($inst['stc_price_weGet'] ?? null) ?: $this->val($sl['stc_price'] ?? null),

                    // Battery STC — from sale_lead
                    'no_battery_stc'   => $this->val($sl['no_battery_stc'] ?? null),
                    'battery_stc_rate' => $this->val($sl['battery_stc_rate'] ?? null),
                    'battery_stc_price' => $this->val($sl['battery_stc_price'] ?? null),

                    // System cost
                    'total_inc_gst_cost'   => $this->numVal($sl['cost_inc_gst'] ?? null),
                    'total_gst_cost'       => $this->numVal($sl['gst_cost'] ?? null),
                    'pocket_cost'          => $this->numVal($sl['pocket_rate'] ?? null) ?: $this->numVal($sl['net_payable_by_cust'] ?? null),
                    'charged_to_customer'  => $this->numVal($sl['ttl_sale_price'] ?? null),
                    'system_cost_comment'  => null,

                    // Deposit
                    'initial_deposit_required' => ($this->numVal($sl['initial_amount'] ?? null) > 0) ? 'Yes' : 'No',
                    'initial_deposit_amount'   => $this->numVal($sl['initial_amount'] ?? null),

                    // Finance
                    'finance_applied'           => null,
                    'finance_company'           => $this->intVal($sl['finance_comp'] ?? null),
                    'financed_amount'           => $this->numVal($sl['finance_amt'] ?? null),
                    'finance_fee'               => null,
                    'finance_installment_amount' => $this->numVal($sl['instalment_amount'] ?? null),
                    'finance_period'            => $this->intVal($sl['period_fin'] ?? null),
                    'finance_term'              => $this->val($sl['finance_term'] ?? null),
                ];

                // Determine finance_applied from old data
                $cashFinance = strtolower(trim($sl['cash_finance'] ?? ''));
                if ($cashFinance === 'finance' || $this->numVal($sl['finance_amt'] ?? null) > 0) {
                    $row['finance_applied'] = 'Yes';
                } elseif ($cashFinance === 'cash' || $cashFinance === '') {
                    $row['finance_applied'] = 'No';
                }

                $batch[] = $row;
            }

            if (!$this->dryRun && !empty($batch)) {
                $result = $this->batchInsert('tbl_lead_system_detail', $batch);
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
            $maxId = (int) ($this->newDb->query("SELECT MAX(id) as m FROM tbl_lead_system_detail")->getRow()->m ?? 0);
            $this->newDb->query("ALTER TABLE tbl_lead_system_detail AUTO_INCREMENT = " . ($maxId + 1));
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            $finalCount = (int) $this->newDb->query("SELECT COUNT(*) as c FROM tbl_lead_system_detail")->getRow()->c;
            CLI::write("  Inserted: {$inserted}, Failed: {$failed}, Final: {$finalCount}/{$totalRows}", $failed > 0 ? 'yellow' : 'green');
        } else {
            CLI::write("  Would insert: {$inserted}", 'light_gray');
        }

        $this->totalInserted += $inserted;
        $this->totalFailed   += $failed;

        // Summary
        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$this->totalInserted}", 'green');
        CLI::write("Failed:   {$this->totalFailed}", $this->totalFailed > 0 ? 'red' : 'green');
        CLI::newLine();
        CLI::write('All records created with sid=1 (single system per lead).', 'yellow');

        $logFile = WRITEPATH . 'logs/migration_system_detail_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    /**
     * Return value or null if empty/zero-date.
     */
    protected function val($v)
    {
        if ($v === null || $v === '' || $v === '0000-00-00' || $v === '0000-00-00 00:00:00') {
            return null;
        }
        return $v;
    }

    /**
     * Return float or null.
     */
    protected function numVal($v): ?float
    {
        $v = $this->val($v);
        if ($v === null) return null;
        $n = (float) $v;
        return ($n == 0) ? null : $n;
    }

    /**
     * Return int or null.
     */
    protected function intVal($v): ?int
    {
        $v = $this->val($v);
        if ($v === null) return null;
        $n = (int) $v;
        return ($n == 0) ? null : $n;
    }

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
                    $this->logs[] = '[' . date('Y-m-d H:i:s') . '] FAIL tbl_lead_system_detail lead_id=' . ($row['lead_id'] ?? '?') . ': ' . $e2->getMessage();
                    CLI::write("  FAIL lead_id={$row['lead_id']}: " . substr($e2->getMessage(), 0, 100), 'red');
                }
            }
        }

        return ['success' => $success, 'failed' => $failed];
    }
}
