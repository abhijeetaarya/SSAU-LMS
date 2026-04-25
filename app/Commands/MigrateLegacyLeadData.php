<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

/**
 * Migrate lead-related data, tickets, and write-to-us from legacy DB.
 *
 * Usage:
 *   php spark migrate:legacy-lead-data              Run migration
 *   php spark migrate:legacy-lead-data --dry-run     Preview only
 *   php spark migrate:legacy-lead-data --table=tbl_follow_up  Single table
 */
class MigrateLegacyLeadData extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-lead-data';
    protected $description = 'Migrate lead data, tickets, write-to-us from legacy DB';
    protected $usage       = 'migrate:legacy-lead-data [--dry-run] [--table=name]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected array $logs  = [];
    protected int $totalInserted = 0;
    protected int $totalFailed   = 0;

    protected function getTableConfigs(): array
    {
        return [
            // --- LEAD DATA ---
            [
                'old' => 'tbl_follow_up',
                'new' => 'tbl_follow_up',
                'map' => [
                    'date'        => 'interaction_at',
                    'caller_id'   => 'added_by',
                    'follow_date' => 'next_action_date',
                    'follow_time' => 'next_action_time',
                ],
                'defaults' => [
                    'contact_result' => null,
                    'priority'       => null,
                    'added_on'       => null,
                    'is_latest'      => 0,
                    'closed_on'      => null,
                    'closed_by'      => null,
                ],
            ],
            [
                'old' => 'tbl_remarks',
                'new' => 'tbl_lead_remarks',
                'map' => [],
                'defaults' => ['type' => 'general'],
            ],
            [
                'old' => 'tbl_leads_files',
                'new' => 'tbl_leads_files',
                'map' => null,
            ],
            [
                'old' => 'tbl_lead_payment_detail',
                'new' => 'tbl_lead_payment_detail',
                'map' => [
                    'extra_id'       => 'extras_id',
                    'invoice_amount' => 'invoice_amt',
                    'gst_amount'     => 'gst_amt',
                    'added_by'       => 'created_by',
                    'added_on'       => 'created_at',
                ],
                'defaults' => [
                    'invoice_for'   => null,
                    'total_amount'  => null,
                    'paid_amount'   => null,
                    'invoice_type'  => null,
                    'updated_at'    => null,
                ],
            ],
            [
                'old' => 'tbl_lead_stc_detail',
                'new' => 'tbl_lead_stc_detail',
                'map' => [
                    'stc_sub_on'        => 'submitted_date',
                    'stc_apply_date'    => 'submitted_date', // fallback
                    'no_stc'            => 'no_of_stc',
                    'today_stc_price'   => 'todays_stc_price',
                    'stc_price_weGet'   => 'stc_price_we_get',
                    'is_gst'            => 'gst',
                    'audit_fee_paid'    => 'audit_fee_paid_date',
                    'stc_sold'          => 'stc_sold_date',
                    'stc_amount'        => 'amount',
                    'stc_gst_amount'    => 'gst_amount',
                    'stc_total_amount'  => 'total_amount',
                    'added_on'          => 'created_at',
                    'updated_on'        => 'updated_at',
                ],
                'defaults' => [
                    'submitted_to'  => null,
                    'customer_type' => null,
                    'added_by'      => null,
                ],
            ],
            [
                'old' => 'tbl_lead_tasks',
                'new' => 'tbl_lead_tasks',
                'map' => [
                    'complete_date' => 'completed_on',
                ],
                'defaults' => [
                    'rule_id'       => null,
                    'assigned_to'   => null,
                    'status'        => null,
                    'due_date'      => null,
                    'completed_by'  => null,
                    'reminder_at'   => null,
                    'reminder_sent' => 0,
                    'created_at'    => null,
                    'created_by'    => null,
                    'updated_at'    => null,
                    'updated_by'    => null,
                ],
                'transform' => function (array $row, array $old): array {
                    // Map is_completed to status
                    if (isset($old['is_completed'])) {
                        $row['status'] = ((int) $old['is_completed'] === 1) ? 'completed' : 'pending';
                    }
                    if (isset($old['role_id'])) {
                        $row['assigned_to'] = $old['role_id'] > 0 ? (int) $old['role_id'] : null;
                    }
                    return $row;
                },
            ],
            [
                'old' => 'tbl_attention',
                'new' => 'tbl_attention',
                'map' => null,
                'defaults' => [
                    'assigned_to' => null,
                    'due_date'    => null,
                    'close_reason' => null,
                    'reopened_at' => null,
                    'reopened_by' => null,
                    'close_by'    => null,
                ],
            ],
            [
                'old' => 'tbl_attention_reply',
                'new' => 'tbl_attention_reply',
                'map' => null,
                'defaults' => ['attachment_url' => null, 'attachment_name' => null],
            ],
            [
                'old' => 'tbl_lead_supplier_detail',
                'new' => 'tbl_lead_supplier_detail',
                'map' => [
                    'supp_id'          => 'supplier_id',
                    'supp_invoice_no'  => 'invoice_no',
                    'supp_order_date'  => 'order_date',
                    'added_on'         => 'created_at',
                ],
            ],
            [
                'old' => 'tbl_solarvic_status_history',
                'new' => 'tbl_solarvic_status_history',
                'map' => ['updated_on' => 'created_at'],
            ],
            [
                'old' => 'tbl_sales_rep_remarks',
                'new' => 'tbl_sales_rep_remarks',
                'map' => null,
            ],
            [
                'old' => 'tbl_lead_warranty',
                'new' => 'tbl_warranty_applied',
                'map' => ['w_id' => 'tid'],
                'defaults' => [
                    'warranty_applied_date'      => null,
                    'warranty_approved_date'      => null,
                    'product_have_issue'          => null,
                    'faulty_product_serial_no'    => null,
                    'new_product_serial_no'       => null,
                    'warranty_claim_ref_no'       => null,
                    'replaced_on'                 => null,
                    'faulty_product_picked_on'    => null,
                    'replacement_deliver_address' => null,
                    'warranty_status'             => null,
                    'added_by'                    => null,
                    'added_on'                    => null,
                    'updated_at'                  => null,
                ],
            ],
            [
                'old' => 'tbl_lead_inverter_serial_no',
                'new' => 'tbl_lead_inverter_serial',
                'map' => [
                    'serial_no_date' => 'date_installed',
                    'added_on'       => 'created_at',
                ],
            ],

            // --- TICKETS ---
            [
                'old' => 'tbl_tickets',
                'new' => 'tbl_tickets',
                'map' => [
                    'purpose'         => 'purpose_id',
                    'status'          => 'status_id',
                    'assign_to'       => 'assigned_to',
                    'assign_to_user'  => 'assigned_role',
                ],
                'transform' => function (array $row, array $old): array {
                    // Wrap que_remarks as valid JSON for question_answers CHECK constraint
                    $remarks = $old['que_remarks'] ?? null;
                    if ($remarks !== null && $remarks !== '') {
                        // If already valid JSON, use as-is; otherwise wrap as JSON string
                        json_decode($remarks);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $row['question_answers'] = json_encode(['remarks' => $remarks]);
                        } else {
                            $row['question_answers'] = $remarks;
                        }
                    } else {
                        $row['question_answers'] = null;
                    }
                    return $row;
                },
                'defaults' => [
                    'sla_response_due'    => null,
                    'sla_resolution_due'  => null,
                    'sla_responded_at'    => null,
                    'sla_breached'        => 0,
                    'tags'                => null,
                    'is_active'           => 1,
                    'closing_date'        => null,
                    'close_by'            => null,
                    'close_reason'        => null,
                    'reopened_at'         => null,
                    'reopened_by'         => null,
                    'added_by_role'       => null,
                    'updated_at'          => null,
                ],
            ],
            [
                'old' => 'tbl_tickets_feedback',
                'new' => 'tbl_tickets_feedback',
                'map' => [
                    'status'     => 'status_id',
                    'added_user' => 'customer_name',
                ],
                'defaults' => ['is_internal' => 0],
            ],
            [
                'old' => 'tbl_tickets_files',
                'new' => 'tbl_tickets_files',
                'map' => null,
                'defaults' => ['file_size' => null, 'mime_type' => null],
            ],

            // --- WRITE TO US ---
            [
                'old' => 'tbl_write_to_us',
                'new' => 'tbl_write_to_us',
                'map' => null,
                'defaults' => ['category_id' => null, 'due_date' => null, 'closed_by' => null],
            ],
            [
                'old' => 'tbl_write_to_us_reply',
                'new' => 'tbl_write_to_us_reply',
                'map' => null,
            ],
            [
                'old' => 'tbl_write_to_us_files',
                'new' => 'tbl_write_to_us_files',
                'map' => null,
            ],
            [
                'old' => 'tbl_write_to_us_labels',
                'new' => 'tbl_write_to_us_labels',
                'map' => null,
                'defaults' => ['color' => null, 'is_closed' => 0],
            ],

            // --- DOCUMENT SHARED ---
            [
                'old' => 'tbl_document_shared',
                'new' => 'tbl_document_shared',
                'map' => null,
                'defaults' => ['is_revoked' => 0, 'revoked_by' => null, 'revoked_on' => null],
            ],

            // --- CLOSER NOTIFICATION ---
            [
                'old' => 'tbl_closer_notification',
                'new' => 'tbl_closer_notification',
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

        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy Lead Data Migration ===', 'light_green');
        CLI::write("Source: {$this->oldDb->database}");
        CLI::write("Target: {$this->newDb->database}");
        CLI::newLine();

        foreach ($this->getTableConfigs() as $cfg) {
            if ($singleTable && $singleTable !== $cfg['old'] && $singleTable !== $cfg['new']) {
                continue;
            }
            $this->migrateTable($cfg);
        }

        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$this->totalInserted}", 'green');
        CLI::write("Failed:   {$this->totalFailed}", $this->totalFailed > 0 ? 'red' : 'green');

        $logFile = WRITEPATH . 'logs/migration_lead_data_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    protected function migrateTable(array $cfg): void
    {
        $oldTable  = $cfg['old'];
        $newTable  = $cfg['new'];
        $colMap    = $cfg['map'] ?? [];
        $defaults  = $cfg['defaults'] ?? [];
        $transform = $cfg['transform'] ?? null;

        $totalRows = (int) $this->oldDb->query("SELECT COUNT(*) as c FROM {$oldTable}")->getRow()->c;
        if ($totalRows === 0) {
            CLI::write("[{$oldTable}] Empty — skipping.", 'yellow');
            return;
        }

        $newColumns = $this->getColumns($newTable);

        CLI::write("[{$oldTable} → {$newTable}] {$totalRows} rows");

        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE {$newTable}");
        }

        $inserted  = 0;
        $failed    = 0;
        $batchSize = 1000;
        $offset    = 0;

        while ($offset < $totalRows) {
            $oldRows = $this->oldDb->query("SELECT * FROM {$oldTable} ORDER BY id ASC LIMIT {$batchSize} OFFSET {$offset}")->getResultArray();
            if (empty($oldRows)) break;

            $batch = [];
            foreach ($oldRows as $old) {
                $newRow = $this->mapRow($old, $newColumns, $colMap, $defaults);

                if ($transform) {
                    $newRow = $transform($newRow, $old);
                }

                if (!empty($newRow)) {
                    $batch[] = $newRow;
                }
            }

            if (!$this->dryRun && !empty($batch)) {
                $result = $this->batchInsert($newTable, $batch);
                $inserted += $result['success'];
                $failed   += $result['failed'];
            } else {
                $inserted += count($batch);
            }

            $offset += $batchSize;
            if ($totalRows > 2000) {
                CLI::showProgress(min(100, round(($offset / $totalRows) * 100)), 100);
            }
        }

        if ($totalRows > 2000) {
            CLI::showProgress(false);
        }

        if (!$this->dryRun) {
            $maxId = $this->newDb->query("SELECT MAX(id) as m FROM {$newTable}")->getRow()->m ?? 0;
            if ($maxId > 0) {
                $this->newDb->query("ALTER TABLE {$newTable} AUTO_INCREMENT = " . ($maxId + 1));
            }
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            $finalCount = (int) $this->newDb->query("SELECT COUNT(*) as c FROM {$newTable}")->getRow()->c;
            CLI::write("  Inserted: {$inserted}, Failed: {$failed}, Final: {$finalCount}/{$totalRows}", $failed > 0 ? 'yellow' : 'green');
        } else {
            CLI::write("  Would insert: {$inserted}", 'light_gray');
        }

        $this->totalInserted += $inserted;
        $this->totalFailed   += $failed;
        $this->log("OK {$oldTable} → {$newTable}: inserted={$inserted}, failed={$failed}");
    }

    protected function mapRow(array $oldRow, array $newColumns, ?array $colMap, array $defaults): array
    {
        $newRow = [];

        // 1. Common columns
        foreach ($oldRow as $col => $val) {
            if (in_array($col, $newColumns)) {
                if ($val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
                    $val = null;
                }
                $newRow[$col] = $val;
            }
        }

        // 2. Renames
        if (!empty($colMap)) {
            foreach ($colMap as $oldCol => $newCol) {
                if (array_key_exists($oldCol, $oldRow) && in_array($newCol, $newColumns)) {
                    $val = $oldRow[$oldCol];
                    if ($val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
                        $val = null;
                    }
                    // Don't overwrite if already set by a previous mapping
                    if (!isset($newRow[$newCol]) || $newRow[$newCol] === null) {
                        $newRow[$newCol] = $val;
                    }
                }
            }
        }

        // 3. Defaults
        foreach ($defaults as $col => $defaultVal) {
            if (!isset($newRow[$col]) && in_array($col, $newColumns)) {
                $newRow[$col] = $defaultVal;
            }
        }

        return array_intersect_key($newRow, array_flip($newColumns));
    }

    protected function getColumns(string $table): array
    {
        $result = $this->newDb->query("SHOW COLUMNS FROM {$table}")->getResultArray();
        return array_column($result, 'Field');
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
                    $id = $row['id'] ?? '?';
                    $this->log("FAIL {$table} id={$id}: {$e2->getMessage()}");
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
