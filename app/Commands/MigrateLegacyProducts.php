<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

/**
 * Migrate product master data (brand/size/model) and lead product data
 * from legacy database (au_startsolarlms_v2) to new unified tables (ssau_v2).
 *
 * Old system: panel/inverter/battery use dedicated tables, other products use unified tables.
 * New system: unified product, brand, size, model, and lead product tables.
 *
 * Usage:
 *   php spark migrate:legacy-products              Run migration
 *   php spark migrate:legacy-products --dry-run     Preview only
 */
class MigrateLegacyProducts extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-products';
    protected $description = 'Migrate product brands/sizes/models and lead product data from legacy DB';
    protected $usage       = 'migrate:legacy-products [--dry-run]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected array $logs = [];
    protected ?array $legacyProducts = null;

    // ID mapping: [pid][oldId] => newId
    protected array $brandMap = [];
    protected array $sizeMap  = [];
    protected array $modelMap = [];
    protected array $sizeValueMap = [];

    protected int $totalInserted = 0;
    protected int $totalFailed   = 0;

    /**
     * Product type configs for master data migration.
     */
    protected function productConfigs(): array
    {
        $configs = [
            // Panel = pid 1
            [
                'pid'         => 1,
                'label'       => 'Panel',
                'brand_table' => 'tbl_panel_brand',
                'brand_col'   => 'brand_name',
                'brand_name_col' => 'name',
                'size_table'  => 'tbl_panel_size',
                'size_fk'     => 'p_id',
                'size_col'    => 'size',
                'model_table' => 'tbl_panel_model',
                'model_fk_brand' => 'p_id',
                'model_fk_size'  => 'p_size',
                'model_col'   => 'p_model',
                'model_extra' => [
                    'warranty_statement' => 'warranty_years',
                    'open_solar_model'   => 'bs_model_name',
                ],
                'model_json_extra' => ['datasheet_url'],
            ],
            // Inverter = pid 2
            [
                'pid'         => 2,
                'label'       => 'Inverter',
                'brand_table' => 'tbl_invertor',
                'brand_col'   => 'brand_name',
                'brand_name_col' => 'name',
                'size_table'  => 'tbl_invertor_size',
                'size_fk'     => 'i_id',
                'size_col'    => 'size',
                'model_table' => 'tbl_inverter_model',
                'model_fk_brand' => 'i_id',
                'model_fk_size'  => 'i_size',
                'model_col'   => 'i_model',
                'model_extra' => [
                    'warranty_statement' => 'warranty_years',
                    'open_solar_model'   => 'bs_model_name',
                ],
                'model_json_extra' => ['datasheet_url'],
            ],
            // Battery = pid 3
            [
                'pid'         => 3,
                'label'       => 'Battery',
                'brand_table' => 'battery_brand',
                'brand_col'   => 'brand',
                'brand_name_col' => null,
                'size_table'  => 'battery_brand_size',
                'size_fk'     => 'brand_id',
                'size_col'    => 'brand_size',
                'model_table' => 'battery_brand_model',
                'model_fk_brand' => 'b_id',
                'model_fk_size'  => 'b_size',
                'model_col'   => 'b_model',
                'model_extra' => [
                    'warranty_statement' => 'warranty_years',
                    'usable_capacity'    => 'usable_capacity',
                    'open_solar_model'   => 'bs_model_name',
                ],
                'model_json_extra' => ['datasheet_url'],
            ],
        ];

        foreach ($this->legacyProductRows() as $product) {
            $pid = (int) ($product['id'] ?? 0);

            if ($pid <= 3) {
                continue;
            }

            $configs[] = [
                'pid'         => $pid,
                'label'       => $product['name'] ?? ('Product ' . $pid),
                'brand_table' => 'tbl_product_brand',
                'brand_where' => "p_id = {$pid}",
                'brand_col'   => 'brand_name',
                'brand_name_col' => null,
                'size_table'  => 'tbl_product_size',
                'size_where'  => "p_id = {$pid}",
                'size_fk'     => 'b_id',
                'size_col'    => 'p_size',
                'model_table' => 'tbl_product_model',
                'model_where' => "p_id = {$pid}",
                'model_fk_brand' => 'b_id',
                'model_fk_size'  => 'p_size',
                'model_col'   => 'p_model',
                'model_extra' => [
                    'warranty_statement' => 'warranty',
                ],
                'model_json_map' => [
                    'datasheet' => 'datasheet_url',
                    'type' => 'type',
                    'residential_gas_rate' => 'residential_gas_rate',
                    'residential_gas_veec' => 'residential_gas_veec',
                    'residential_gas_stc' => 'residential_gas_stc',
                    'residential_electric_rate' => 'residential_electric_rate',
                    'residential_electric_veec' => 'residential_electric_veec',
                    'residential_electric_stc' => 'residential_electric_stc',
                    'commercial_gas_rate' => 'commercial_gas_rate',
                    'commercial_gas_veec' => 'commercial_gas_veec',
                    'commercial_gas_stc' => 'commercial_gas_stc',
                    'commercial_electric_rate' => 'commercial_electric_rate',
                    'commercial_electric_veec' => 'commercial_electric_veec',
                    'commercial_electric_stc' => 'commercial_electric_stc',
                ],
            ];
        }

        return $configs;
    }

    /**
     * Lead product table configs.
     */
    protected function leadProductConfigs(): array
    {
        return [
            [
                'pid'        => 1,
                'label'      => 'Panel',
                'old_table'  => 'tbl_lead_panel_detail',
                'brand_col'  => 'p_brand',
                'size_col'   => 'p_size',
                'model_col'  => 'p_model',
                'qty_col'    => 'panle_no',
                'syssize_col' => 'sys_size',
            ],
            [
                'pid'        => 2,
                'label'      => 'Inverter',
                'old_table'  => 'tbl_lead_inverter_detail',
                'brand_col'  => 'i_brand',
                'size_col'   => 'i_size',
                'model_col'  => 'i_model',
                'qty_col'    => 'i_no',
                'syssize_col' => 'inverter_size',
            ],
            [
                'pid'        => 3,
                'label'      => 'Battery',
                'old_table'  => 'tbl_lead_battery_detail',
                'brand_col'  => 'b_id',
                'size_col'   => 'b_size',
                'model_col'  => 'b_model',
                'qty_col'    => 'b_no',
                'syssize_col' => 'battery_size',
            ],
        ];
    }

    public function run(array $params)
    {
        $this->dryRun = CLI::getOption('dry-run') !== null;

        if ($this->dryRun) {
            CLI::write('DRY RUN MODE — No data will be modified.', 'yellow');
            CLI::newLine();
        }

        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy Product Data Migration ===', 'light_green');
        CLI::write("Source: {$this->oldDb->database}");
        CLI::write("Target: {$this->newDb->database}");
        CLI::newLine();

        // Phase 0: Sync base product list
        CLI::write('--- Phase 0: Product Types ---', 'light_cyan');
        $this->syncProducts();

        // Phase 1: Migrate master product data (brands, sizes, models)
        CLI::newLine();
        CLI::write('--- Phase 1: Product Master Data ---', 'light_cyan');
        $this->migrateMasterData();

        // Phase 2: Migrate lead product data
        CLI::newLine();
        CLI::write('--- Phase 2: Lead Product Data ---', 'light_cyan');
        $this->migrateLeadProductData();

        // Summary
        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$this->totalInserted}", 'green');
        CLI::write("Failed:   {$this->totalFailed}", $this->totalFailed > 0 ? 'red' : 'green');

        // ID Mapping summary
        CLI::newLine();
        CLI::write('--- ID Mappings Created ---', 'light_cyan');
        foreach ($this->productConfigs() as $cfg) {
            $label = $cfg['label'];
            $pid = $cfg['pid'];
            $bc = count($this->brandMap[$pid] ?? []);
            $sc = count($this->sizeMap[$pid] ?? []);
            $mc = count($this->modelMap[$pid] ?? []);
            CLI::write("  {$label}: Brands={$bc}, Sizes={$sc}, Models={$mc}");
        }

        // Write log
        $logFile = WRITEPATH . 'logs/migration_products_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    // ============================================================
    // Phase 1: Master Data
    // ============================================================

    protected function migrateMasterData(): void
    {
        $configs = $this->productConfigs();
        $pids = array_map(static fn(array $cfg): int => (int) $cfg['pid'], $configs);

        // Remove target master rows for product ids being re-migrated.
        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            foreach ($pids as $pid) {
                $this->newDb->query("DELETE FROM tbl_product_model WHERE pid = {$pid}");
                $this->newDb->query("DELETE FROM tbl_product_size WHERE pid = {$pid}");
                $this->newDb->query("DELETE FROM tbl_product_brand WHERE pid = {$pid}");
            }
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            CLI::write('Cleared existing target product master rows for migrated product ids', 'light_gray');
        }

        foreach ($configs as $cfg) {
            $this->migrateBrands($cfg);
            $this->migrateSizes($cfg);
            $this->migrateModels($cfg);
            CLI::newLine();
        }
    }

    protected function migrateBrands(array $cfg): void
    {
        $pid   = $cfg['pid'];
        $label = $cfg['label'];
        $rows  = $this->fetchRows($cfg['brand_table'], $cfg['brand_where'] ?? null);

        CLI::write("[{$label} Brands] {$cfg['brand_table']} → tbl_product_brand (pid={$pid}): " . count($rows) . " rows");

        $inserted = 0;
        $this->brandMap[$pid] = [];

        foreach ($rows as $old) {
            $brandName = $old[$cfg['brand_col']] ?? '';
            $shortName = $cfg['brand_name_col'] ? ($old[$cfg['brand_name_col']] ?? $brandName) : $brandName;

            $newRow = [
                'pid'                    => $pid,
                'brand'                  => $shortName ?: $brandName,
                'old_id'                 => $old['id'],
                'manufacturer_url'       => $old['manufacturer_url'] ?? null,
                'manufacturer_contact_no' => $old['manufacturer_contact_no'] ?? null,
                'logo_url'               => null,
                'status'                 => $old['status'] ?? 1,
            ];

            if (!$this->dryRun) {
                try {
                    $this->newDb->table('tbl_product_brand')->insert($newRow);
                    $newId = $this->newDb->insertID();
                    $this->brandMap[$pid][$old['id']] = $newId;
                    $inserted++;
                } catch (\Throwable $e) {
                    $this->totalFailed++;
                    $this->log("FAIL brand pid={$pid} old_id={$old['id']}: {$e->getMessage()}");
                    CLI::write("  FAIL id={$old['id']}: {$e->getMessage()}", 'red');
                }
            } else {
                $this->brandMap[$pid][$old['id']] = 'dry_' . $old['id'];
                $inserted++;
            }
        }

        $this->totalInserted += $inserted;
        CLI::write("  Inserted: {$inserted}", 'green');
    }

    protected function migrateSizes(array $cfg): void
    {
        $pid   = $cfg['pid'];
        $label = $cfg['label'];
        $rows  = $this->fetchRows($cfg['size_table'], $cfg['size_where'] ?? null);

        CLI::write("[{$label} Sizes] {$cfg['size_table']} → tbl_product_size (pid={$pid}): " . count($rows) . " rows");

        $inserted = 0;
        $this->sizeMap[$pid] = [];
        $this->sizeValueMap[$pid] = [];

        foreach ($rows as $old) {
            $oldBrandId = $old[$cfg['size_fk']] ?? 0;
            $newBrandId = $this->brandMap[$pid][$oldBrandId] ?? 0;

            $newRow = [
                'pid'    => $pid,
                'pbid'   => $newBrandId,
                'size'   => $old[$cfg['size_col']] ?? '',
                'old_id' => $old['id'],
                'status' => $old['status'] ?? 1,
            ];

            if (!$this->dryRun) {
                try {
                    $this->newDb->table('tbl_product_size')->insert($newRow);
                    $newId = $this->newDb->insertID();
                    $this->sizeMap[$pid][$old['id']] = $newId;
                    $inserted++;
                } catch (\Throwable $e) {
                    $this->totalFailed++;
                    $this->log("FAIL size pid={$pid} old_id={$old['id']}: {$e->getMessage()}");
                    CLI::write("  FAIL id={$old['id']}: {$e->getMessage()}", 'red');
                }
            } else {
                $this->sizeMap[$pid][$old['id']] = 'dry_' . $old['id'];
                $inserted++;
            }

            $this->sizeValueMap[$pid][$old['id']] = $old[$cfg['size_col']] ?? null;
        }

        $this->totalInserted += $inserted;
        CLI::write("  Inserted: {$inserted}", 'green');
    }

    protected function migrateModels(array $cfg): void
    {
        $pid   = $cfg['pid'];
        $label = $cfg['label'];
        $rows  = $this->fetchRows($cfg['model_table'], $cfg['model_where'] ?? null);

        CLI::write("[{$label} Models] {$cfg['model_table']} → tbl_product_model (pid={$pid}): " . count($rows) . " rows");

        $inserted = 0;
        $this->modelMap[$pid] = [];

        foreach ($rows as $old) {
            $oldBrandId = $old[$cfg['model_fk_brand']] ?? 0;
            $oldSizeId  = $old[$cfg['model_fk_size']] ?? 0;
            $newBrandId = $this->brandMap[$pid][$oldBrandId] ?? 0;
            $newSizeId  = $this->sizeMap[$pid][$oldSizeId] ?? 0;

            $newRow = [
                'pid'    => $pid,
                'pbid'   => $newBrandId,
                'psid'   => $newSizeId,
                'model'  => $old[$cfg['model_col']] ?? '',
                'old_id' => $old['id'],
                'status' => $old['status'] ?? 1,
            ];

            // Map extra columns (direct column mapping)
            foreach ($cfg['model_extra'] as $newCol => $oldCol) {
                if (isset($old[$oldCol]) && $old[$oldCol] !== '') {
                    $newRow[$newCol] = $old[$oldCol];
                }
            }

            // Map JSON extra columns into additional_attr
            $jsonExtra = [];
            foreach ($cfg['model_json_extra'] ?? [] as $oldCol) {
                if (isset($old[$oldCol]) && $old[$oldCol] !== '') {
                    $jsonExtra[$oldCol] = $old[$oldCol];
                }
            }
            foreach ($cfg['model_json_map'] ?? [] as $oldCol => $jsonKey) {
                if (isset($old[$oldCol]) && $old[$oldCol] !== '' && $old[$oldCol] !== null) {
                    $jsonExtra[$jsonKey] = $old[$oldCol];
                }
            }
            if (!empty($jsonExtra)) {
                $newRow['additional_attr'] = json_encode($jsonExtra);
            }

            if (!$this->dryRun) {
                try {
                    $this->newDb->table('tbl_product_model')->insert($newRow);
                    $newId = $this->newDb->insertID();
                    $this->modelMap[$pid][$old['id']] = $newId;
                    $inserted++;
                } catch (\Throwable $e) {
                    $this->totalFailed++;
                    $this->log("FAIL model pid={$pid} old_id={$old['id']}: {$e->getMessage()}");
                    CLI::write("  FAIL id={$old['id']}: {$e->getMessage()}", 'red');
                }
            } else {
                $this->modelMap[$pid][$old['id']] = 'dry_' . $old['id'];
                $inserted++;
            }
        }

        $this->totalInserted += $inserted;
        CLI::write("  Inserted: {$inserted}", 'green');
    }

    // ============================================================
    // Phase 2: Lead Product Data
    // ============================================================

    protected function migrateLeadProductData(): void
    {
        // Truncate existing lead product data and disable FK checks for the whole phase
        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE tbl_lead_product_detail");
            CLI::write('Truncated tbl_lead_product_detail (FK checks disabled)', 'light_gray');
        }

        foreach ($this->leadProductConfigs() as $cfg) {
            $this->migrateLeadProducts($cfg);
        }

        // Reset auto_increment and re-enable FK checks
        if (!$this->dryRun) {
            $maxId = $this->newDb->query("SELECT MAX(id) as m FROM tbl_lead_product_detail")->getRow()->m ?? 0;
            $this->newDb->query("ALTER TABLE tbl_lead_product_detail AUTO_INCREMENT = " . ($maxId + 1));
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            CLI::write('FK checks re-enabled', 'light_gray');
        }
    }

    protected function migrateLeadProducts(array $cfg): void
    {
        $pid      = $cfg['pid'];
        $label    = $cfg['label'];
        $oldTable = $cfg['old_table'];

        $totalRows = (int) $this->oldDb->query("SELECT COUNT(*) as c FROM {$oldTable}")->getRow()->c;
        CLI::write("[{$label}] {$oldTable} → tbl_lead_product_detail (pid={$pid}): {$totalRows} rows");

        $inserted   = 0;
        $failed     = 0;
        $unmapped   = 0;
        $batchSize  = 1000;
        $offset     = 0;

        while ($offset < $totalRows) {
            $rows = $this->oldDb->query("SELECT * FROM {$oldTable} ORDER BY id ASC LIMIT {$batchSize} OFFSET {$offset}")->getResultArray();
            if (empty($rows)) break;

            $batch = [];

            foreach ($rows as $old) {
                $oldBrandId = (int) ($old[$cfg['brand_col']] ?? 0);
                $oldSizeId  = (int) ($old[$cfg['size_col']] ?? 0);
                $oldModelId = (int) ($old[$cfg['model_col']] ?? 0);

                $newBrandId = $this->brandMap[$pid][$oldBrandId] ?? 0;
                $newSizeId  = $this->sizeMap[$pid][$oldSizeId] ?? 0;
                $newModelId = $this->modelMap[$pid][$oldModelId] ?? 0;

                if ($newBrandId === 0 && $oldBrandId > 0) {
                    $unmapped++;
                    $this->log("UNMAPPED {$oldTable} id={$old['id']}: brand old_id={$oldBrandId} not found in mapping");
                }

                $qty = (float) ($old[$cfg['qty_col']] ?? 0);
                $sizeValue = $this->sizeValueMap[$pid][$oldSizeId] ?? null;
                $sysSize = $this->calculateSystemSize($pid, $sizeValue, $qty);

                $batch[] = [
                    'lead_id'              => (int) $old['lead_id'],
                    'sid'                  => 1, // Default system 1
                    'pid'                  => $pid,
                    'pbid'                 => $newBrandId,
                    'psid'                 => $newSizeId,
                    'pmid'                 => $newModelId,
                    'old_id'               => (int) $old['id'],
                    'source_table'         => $oldTable,
                    'product_no'           => $qty,
                    'system_size'          => $sysSize,
                    'post_install_product' => 0,
                    'added_by'             => null,
                    'created_at'           => null,
                    'updated_at'           => null,
                    'deleted_at'           => null,
                ];
            }

            if (!$this->dryRun && !empty($batch)) {
                try {
                    $this->newDb->table('tbl_lead_product_detail')->insertBatch($batch);
                    $inserted += count($batch);
                } catch (\Throwable $e) {
                    // Fallback: insert one by one
                    foreach ($batch as $row) {
                        try {
                            $this->newDb->table('tbl_lead_product_detail')->insert($row);
                            $inserted++;
                        } catch (\Throwable $e2) {
                            $failed++;
                            $this->log("FAIL {$oldTable} lead_id={$row['lead_id']}: {$e2->getMessage()}");
                        }
                    }
                }
            } else {
                $inserted += count($batch);
            }

            $offset += $batchSize;
            // Progress
            $pct = min(100, round(($offset / $totalRows) * 100));
            CLI::showProgress($pct, 100);
        }

        CLI::showProgress(false);
        $this->totalInserted += $inserted;
        $this->totalFailed   += $failed;

        $status = ($failed === 0) ? 'green' : 'yellow';
        CLI::write("  Inserted: {$inserted}, Failed: {$failed}, Unmapped brands: {$unmapped}", $status);
        $this->log("OK {$oldTable} → tbl_lead_product_detail(pid={$pid}): inserted={$inserted}, failed={$failed}, unmapped={$unmapped}");
    }

    protected function log(string $msg): void
    {
        $this->logs[] = '[' . date('Y-m-d H:i:s') . '] ' . $msg;
    }

    protected function syncProducts(): void
    {
        $rows = $this->legacyProductRows();
        CLI::write('[Products] tbl_product → tbl_product: ' . count($rows) . ' rows');

        if ($this->dryRun) {
            $this->totalInserted += count($rows);
            CLI::write('  Would sync: ' . count($rows), 'green');
            return;
        }

        $existing = [];
        foreach ($this->newDb->table('tbl_product')->get()->getResultArray() as $row) {
            $existing[(int) $row['id']] = $row;
        }

        $synced = 0;

        foreach ($rows as $old) {
            $id = (int) ($old['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $newRow = [
                'id' => $id,
                'name' => $old['name'] ?? ('Product ' . $id),
                'before_sale' => (int) ($old['cost_applied'] ?? 0),
                'display_order' => (int) ($old['display_order'] ?? 0),
                'unit' => $existing[$id]['unit'] ?? '',
                'status' => (int) ($old['status'] ?? 1),
            ];

            try {
                if (isset($existing[$id])) {
                    $this->newDb->table('tbl_product')->where('id', $id)->update($newRow);
                } else {
                    $this->newDb->table('tbl_product')->insert($newRow);
                }
                $synced++;
            } catch (\Throwable $e) {
                $this->totalFailed++;
                $this->log("FAIL tbl_product id={$id}: {$e->getMessage()}");
                CLI::write("  FAIL id={$id}: {$e->getMessage()}", 'red');
            }
        }

        $this->totalInserted += $synced;

        $maxId = (int) ($this->newDb->query("SELECT MAX(id) as m FROM tbl_product")->getRow()->m ?? 0);
        $this->newDb->query("ALTER TABLE tbl_product AUTO_INCREMENT = " . ($maxId + 1));

        CLI::write("  Synced: {$synced}", 'green');
    }

    protected function legacyProductRows(): array
    {
        if ($this->legacyProducts !== null) {
            return $this->legacyProducts;
        }

        $this->legacyProducts = $this->oldDb
            ->query("SELECT * FROM tbl_product ORDER BY id ASC")
            ->getResultArray();

        return $this->legacyProducts;
    }

    protected function fetchRows(string $table, ?string $where = null): array
    {
        $sql = "SELECT * FROM {$table}";

        if ($where) {
            $sql .= " WHERE {$where}";
        }

        $sql .= " ORDER BY id ASC";

        return $this->oldDb->query($sql)->getResultArray();
    }

    protected function calculateSystemSize(int $pid, $sizeValue, float $qty): ?float
    {
        if ($sizeValue === null || $sizeValue === '') {
            return null;
        }

        $size = (float) $sizeValue;
        if ($size <= 0 || $qty <= 0) {
            return null;
        }

        if ($pid === 1) {
            return round(($size * $qty) / 1000, 2);
        }

        if ($pid === 2 || $pid === 3) {
            return round($size * $qty, 2);
        }

        return round($size * $qty, 2);
    }
}
