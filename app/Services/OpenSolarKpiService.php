<?php namespace App\Services;

/**
 * OpenSolarKpiService
 *
 * Goal:
 * - Take OpenSolar "systems/details" payload (which varies a LOT by account/version)
 * - Normalize it into a stable, slim structure (buildKpiPayload)
 * - Compute:
 *   - opensolar_bill_savings_monthly (Year-1 monthly)
 *   - opensolar_financial_yearly (0..20y)
 *   - opensolar_kpi_summary (headline KPIs)
 *
 * Currency: AUD (battery-first when available, else fallback keys)
 */
class OpenSolarKpiService
{
    /**
     * IMPORTANT:
     * OpenSolar systems/details responses are often huge + inconsistent.
     * This normalizes it to a small structure we can safely store + compute from.
     *
     * Returned shape:
     * [
     *   'project_id' => int|null,
     *   'systems' => [
     *      [
     *        'uuid' => string|null,
     *        'name' => string|null,
     *        'kw_stc' => float|null,
     *        'pricing' => [...],
     *        'output' => ['monthly'=>[12 floats]?, 'annual'=>float?],
     *        'consumption' => [...percentages..., 'usage_annual' => float?],
     *        'environmentals' => [...],
     *        'bills' => ['current'=>['monthly'=>[12]?, 'annual'=>?], 'proposed'=>[...] ],
     *      ],
     *   ]
     * ]
     */
    public static function buildKpiPayload(array $full): array
    {
        $root = $full;

        // Some wrappers: { data: {...} }
        if (isset($root['data']) && is_array($root['data'])) {
            // but keep root keys if systems not inside data
            if (isset($root['data']['systems']) && is_array($root['data']['systems'])) {
                $root = $root['data'];
            }
        }

        $systems = [];
        $rawSystems = null;

        if (isset($root['systems']) && is_array($root['systems'])) {
            $rawSystems = $root['systems'];
        } elseif (isset($full['systems']) && is_array($full['systems'])) {
            $rawSystems = $full['systems'];
        } elseif (isset($full['data']['systems']) && is_array($full['data']['systems'])) {
            $rawSystems = $full['data']['systems'];
        }

        if (is_array($rawSystems)) {
            foreach ($rawSystems as $sys) {
                if (!is_array($sys)) continue;
                $systems[] = self::normalizeSystem($sys);
            }
        }

        return [
            'project_id' => self::pickInt($root['project_id'] ?? ($root['project'] ?? null)),
            'systems'    => $systems,
        ];
    }

    private static function normalizeSystem(array $sys): array
    {
        // Many payloads keep useful values under 'data'
        $d = (isset($sys['data']) && is_array($sys['data'])) ? $sys['data'] : [];

        $name  = (string)($sys['name'] ?? ($d['name'] ?? ''));
        $uuid  = $sys['uuid'] ?? ($d['uuid'] ?? null);

        // size
        $kw = self::pickNum($sys['kw_stc'] ?? null);
        if ($kw === null) $kw = self::pickNum($d['kw_stc'] ?? ($sys['size_kw'] ?? null));

        // pricing
        $pricing = [];
        if (isset($sys['pricing']) && is_array($sys['pricing'])) $pricing = $sys['pricing'];
        elseif (isset($d['pricing']) && is_array($d['pricing'])) $pricing = $d['pricing'];

        // output
        $output = [];
        if (isset($sys['output']) && is_array($sys['output'])) $output = $sys['output'];
        elseif (isset($d['output']) && is_array($d['output'])) $output = $d['output'];

        $monthly = $output['monthly'] ?? ($sys['output_monthly'] ?? ($d['output_monthly'] ?? null));
        if (is_array($monthly)) {
            $monthly = array_values($monthly);
            if (count($monthly) >= 12) $monthly = array_slice($monthly, 0, 12);
            if (count($monthly) == 12) $monthly = array_map('floatval', $monthly);
            else $monthly = null;
        } else {
            $monthly = null;
        }

        $annual = null;
        if (is_array($monthly)) $annual = array_sum($monthly);
        if ($annual === null) {
            $annual = self::pickNum($output['annual'] ?? ($sys['output_annual'] ?? ($d['output_annual'] ?? null)));
        }

        $out = [
            'monthly' => $monthly,
            'annual'  => $annual,
        ];

        // consumption
        $cons = [];
        if (isset($sys['consumption']) && is_array($sys['consumption'])) $cons = $sys['consumption'];
        elseif (isset($d['consumption']) && is_array($d['consumption'])) $cons = $d['consumption'];

        // environmentals
        $env = [];
        if (isset($sys['environmentals']) && is_array($sys['environmentals'])) $env = $sys['environmentals'];
        elseif (isset($d['environmentals']) && is_array($d['environmentals'])) $env = $d['environmentals'];

        // bills (may exist in sys->data->bills OR sys->bills OR sys->financials[])
        $bills = self::normalizeBills($sys, $d);

        return [
            'uuid'  => $uuid ? (string)$uuid : null,
            'name'  => $name !== '' ? $name : null,
            'kw_stc'=> $kw,
            'pricing' => $pricing,
            'output'  => $out,
            'consumption' => $cons,
            'environmentals' => $env,
            'bills' => $bills,
        ];
    }

    private static function normalizeBills(array $sys, array $d): array
    {
        // direct
        $b = null;
        if (isset($sys['bills']) && is_array($sys['bills'])) $b = $sys['bills'];
        elseif (isset($d['bills']) && is_array($d['bills'])) $b = $d['bills'];

        // financials[0]['bills'] sometimes
        if (!$b && isset($sys['financials']) && is_array($sys['financials'])) {
            $fin0 = $sys['financials'][0] ?? null;
            if (is_array($fin0) && isset($fin0['bills']) && is_array($fin0['bills'])) $b = $fin0['bills'];
        }

        $out = ['current'=>[], 'proposed'=>[]];

        if (is_array($b)) {
            foreach (['current','proposed'] as $k) {
                $blk = $b[$k] ?? null;
                if (!is_array($blk)) continue;

                $m = $blk['monthly'] ?? ($blk['bill_monthly'] ?? null);
                if (is_array($m)) {
                    $m = array_values($m);
                    if (count($m) >= 12) $m = array_slice($m, 0, 12);
                    if (count($m) == 12) $m = array_map('floatval', $m);
                    else $m = null;
                } else {
                    $m = null;
                }

                $a = self::pickNum($blk['annual'] ?? ($blk['bill_annual'] ?? null));
                if ($a === null && is_array($m)) $a = array_sum($m);

                $out[$k] = [
                    'monthly' => $m,
                    'annual'  => $a,
                ];
            }
        }

        return $out;
    }

    private static function pickNum($v): ?float
    {
        return is_numeric($v) ? (float)$v : null;
    }
    private static function pickInt($v): ?int
    {
        return is_numeric($v) ? (int)$v : null;
    }

    /**
     * Compute KPIs for ALL system options in the normalized payload.
     */
    public function computeAllSystems(int $leadId, int $projectId, array $systemDetails): void
    {
        $systems = $this->extractSystems($systemDetails);
        if (!is_array($systems) || empty($systems)) {
            log_message('warning', "KPI skipped: no systems found lead={$leadId} project={$projectId}");
            return;
        }

        $idx = 1;
        foreach ($systems as $_) {
            $this->computeFromSystemDetails($leadId, $projectId, $systemDetails, $idx);
            $idx++;
        }

        $this->cleanupExtraSystems($leadId, $projectId, count($systems));
    }

    /**
     * Compute KPIs for a single system option (systemIndex = 1..N)
     */
    public function computeFromSystemDetails(int $leadId, int $projectId, array $systemDetails, int $systemIndex = 1): void
    {
        $db = db_connect();

        $systems = $this->extractSystems($systemDetails);
        if (!is_array($systems) || empty($systems)) return;

        $sys = $systems[$systemIndex - 1] ?? null;
        if (!is_array($sys)) return;

        // -------- core fields
        $systemName = (string)($sys['name'] ?? '');
        $systemKw   = $this->num($sys['kw_stc'] ?? null);

        // pricing
        $pricing = is_array($sys['pricing'] ?? null) ? $sys['pricing'] : [];
        $systemPrice = null;
        foreach (['system_price_payable','system_price_including_tax','net_system_price_after_all_incentives','total_price','net_system_price'] as $k) {
            if (isset($pricing[$k]) && is_numeric($pricing[$k])) { $systemPrice = (float)$pricing[$k]; break; }
        }

        // output (monthly + annual)
        $output = is_array($sys['output'] ?? null) ? $sys['output'] : [];
        $monthlyGen = $output['monthly'] ?? null;
        $annualGen  = $output['annual'] ?? null;
        if (is_array($monthlyGen)) $annualGen = array_sum(array_map('floatval', $monthlyGen));
        $annualGen = $this->num($annualGen);

        // consumption
        $cons = is_array($sys['consumption'] ?? null) ? $sys['consumption'] : [];

        $annualUsage = $this->num($sys['usage_annual'] ?? null);
        if ($annualUsage === null) $annualUsage = $this->num($cons['usage_annual'] ?? null);

        // battery-aware: use with_battery only if present
        $hasWithBattery = (
            isset($sys['self_consumption_percentage_with_battery']) ||
            isset($cons['self_consumption_percentage_with_battery']) ||
            isset($sys['grid_independence_percentage_with_battery']) ||
            isset($cons['grid_independence_percentage_with_battery'])
        );

        $selfConsumptionPct = $this->pickPercent($sys, $cons, $hasWithBattery ? [
            'self_consumption_percentage_with_battery',
            'self_consumption_pct_with_battery',
            'self_consumption_percentage',
            'self_consumption_percentage_no_battery',
        ] : [
            'self_consumption_percentage',
            'self_consumption_percentage_no_battery',
            'self_consumption_percentage_with_battery',
        ]);

        $gridIndPct = $this->pickPercent($sys, $cons, $hasWithBattery ? [
            'grid_independence_percentage_with_battery',
            'grid_independence_pct_with_battery',
            'grid_independence_percentage',
            'grid_independence_percentage_no_battery',
        ] : [
            'grid_independence_percentage',
            'grid_independence_percentage_no_battery',
            'grid_independence_percentage_with_battery',
        ]);

        $consOffsetPct = $this->pickPercent($sys, $cons, [
            'consumption_offset_percentage',
        ]);

        // export pct if possible
        $annualExport = $this->num($sys['total_kwh_export_to_grid'] ?? null);
        $exportPct = null;
        if ($annualGen && $annualGen > 0 && $annualExport !== null) {
            $exportPct = round(($annualExport / $annualGen) * 100, 2);
        }

        // environmentals
        $env = is_array($sys['environmentals'] ?? null) ? $sys['environmentals'] : [];
        $co2Yr     = $this->num($env['co2_tons'] ?? null);
        $co2Life   = $this->num($env['co2_tons_lifetime'] ?? null);
        $carKm     = $this->num($env['car_km'] ?? null);
        $trees     = $this->num($env['trees_planted'] ?? null);
        $flights   = $this->num($env['flights'] ?? null);

        // -------- Tariff inputs (AUD)
        $tar = $db->table('opensolar_tariff_inputs')->where('lead_id', $leadId)->get()->getRowArray();
        if (!$tar) {
            $db->table('opensolar_tariff_inputs')->insert([
                'lead_id' => $leadId,
                'import_rate' => 0.3000,
                'feed_in_rate' => 0.0500,
                'daily_supply_charge' => 0.0000,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $tar = $db->table('opensolar_tariff_inputs')->where('lead_id', $leadId)->get()->getRowArray();
        }

        $importRate = (float)($tar['import_rate'] ?? 0);
        $feedInRate = (float)($tar['feed_in_rate'] ?? 0);
        $supplyDay  = (float)($tar['daily_supply_charge'] ?? 0);

        // Optional usage profile (12 values). If missing -> spread annual usage evenly.
        $usageProfile = null;
        if (!empty($tar['monthly_usage_profile_json'])) {
            $tmp = json_decode((string)$tar['monthly_usage_profile_json'], true);
            if (is_array($tmp) && count($tmp) === 12) $usageProfile = array_map('floatval', $tmp);
        }
        if (!$usageProfile) {
            $annualUsageSafe = $annualUsage ?: 0.0;
            $usageProfile = array_fill(0, 12, $annualUsageSafe / 12.0);
        }
		
		$systemUuid = $sys['uuid'] ?? null;
		
        // If monthly generation missing, still upsert summary, but skip bill tables.
        if (!is_array($monthlyGen) || count($monthlyGen) !== 12) {
			
            $this->upsertSummary($db, $leadId, $projectId, $systemIndex, [
                'system_name' => $systemName,
                'system_size_kw' => $systemKw,
                'total_system_price' => $systemPrice,
                'annual_usage_kwh' => $annualUsage,
                'annual_solar_generation_kwh' => $annualGen,
                'self_consumption_pct' => $selfConsumptionPct,
                'export_to_grid_pct' => $exportPct,
                'grid_independence_pct' => $gridIndPct,
                'consumption_offset_pct' => $consOffsetPct,
                'co2_tons_per_year' => $co2Yr,
                'co2_tons_lifetime' => $co2Life,
                'car_km_lifetime' => $carKm,
                'trees_planted_lifetime' => $trees,
                'flights_avoided_lifetime' => $flights,
				'opensolar_system_uuid' => $systemUuid,
            ]);
            return;
        }

        // ---- If OpenSolar bills exist, prefer them for bill_before/bill_after (first year).
        $bills = is_array($sys['bills'] ?? null) ? $sys['bills'] : ['current'=>[],'proposed'=>[]];
        $osBeforeMonthly = $bills['current']['monthly'] ?? null;
        $osAfterMonthly  = $bills['proposed']['monthly'] ?? null;

        // ---- Compute Year-1 monthly savings
        $selfFrac = $selfConsumptionPct !== null ? ($selfConsumptionPct / 100.0) : 0.5; // fallback
        $daysInMonth = [31,28,31,30,31,30,31,31,30,31,30,31];

        $year1BillBefore = 0.0;
        $year1BillAfter  = 0.0;

        // clear previous monthly rows for that system (avoids duplicates if unique key missing/misconfigured)
        $db->table('opensolar_bill_savings_monthly')
            ->where(['lead_id'=>$leadId,'opensolar_project_id'=>$projectId,'system_index'=>$systemIndex])
            ->delete();

        for ($i=0; $i<12; $i++) {
            $gen = (float)$monthlyGen[$i];
            $use = (float)$usageProfile[$i];

            $self = min($gen * $selfFrac, $use);
            $import = max(0.0, $use - $self);
            $export = max(0.0, $gen - $self);

            // default computed bills
            $billBefore = ($use * $importRate) + ($supplyDay * $daysInMonth[$i]);
            $exportCredit = $export * $feedInRate;
            $billAfter = ($import * $importRate) + ($supplyDay * $daysInMonth[$i]) - $exportCredit;

            // override with OpenSolar-provided bill amounts if present
            if (is_array($osBeforeMonthly) && isset($osBeforeMonthly[$i]) && is_numeric($osBeforeMonthly[$i])) {
                $billBefore = (float)$osBeforeMonthly[$i];
            }
            if (is_array($osAfterMonthly) && isset($osAfterMonthly[$i]) && is_numeric($osAfterMonthly[$i])) {
                $billAfter = (float)$osAfterMonthly[$i];
                // if we override billAfter, exportCredit is unknown; keep computed (for reference)
            }

            $savings = $billBefore - $billAfter;

            $year1BillBefore += $billBefore;
            $year1BillAfter  += $billAfter;

            $db->table('opensolar_bill_savings_monthly')->insert([
                'lead_id' => $leadId,
                'opensolar_project_id' => $projectId,
                'system_index' => $systemIndex,
                'month_no' => $i+1,
                'solar_generation_kwh' => round($gen, 3),
                'usage_kwh' => round($use, 3),
                'self_consumed_kwh' => round($self, 3),
                'imported_kwh' => round($import, 3),
                'exported_kwh' => round($export, 3),
                'bill_before' => round($billBefore, 2),
                'bill_after' => round($billAfter, 2),
                'export_credit' => round($exportCredit, 2),
                'savings' => round($savings, 2),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $year1Savings = $year1BillBefore - $year1BillAfter;

        // ---- Financial yearly (0..20y)
        $lifetimeYears = 20;
        $utilityInfl = 0.03;
        $degradation = 0.005;
        $discount    = 0.0675;

        // clear previous yearly rows for that system
        $db->table('opensolar_financial_yearly')
            ->where(['lead_id'=>$leadId,'opensolar_project_id'=>$projectId,'system_index'=>$systemIndex])
            ->delete();

        $cumulative = 0.0;
        $npv = 0.0;

        $year0Cash = $systemPrice !== null ? -1.0 * (float)$systemPrice : 0.0;
        $cumulative = $year0Cash;
        $npv += $year0Cash;

        $this->upsertYearly($db, $leadId, $projectId, $systemIndex, 0, [
            'import_rate' => $importRate,
            'feed_in_rate' => $feedInRate,
            'bill_before' => null,
            'bill_after'  => null,
            'annual_savings' => null,
            'net_cashflow' => round($year0Cash,2),
            'cumulative_cashflow' => round($cumulative,2),
        ]);

        $paybackMonth = null;

        for ($y=1; $y<= $lifetimeYears; $y++) {
            $importRateY = $importRate * pow(1+$utilityInfl, $y-1);
            $feedInRateY = $feedInRate * pow(1+$utilityInfl, $y-1);
            $degFactor   = pow(1-$degradation, $y-1);

            $billBeforeY = 0.0;
            $billAfterY  = 0.0;

            for ($i=0; $i<12; $i++) {
                $gen = (float)$monthlyGen[$i] * $degFactor;
                $use = (float)$usageProfile[$i];

                $self = min($gen * $selfFrac, $use);
                $import = max(0.0, $use - $self);
                $export = max(0.0, $gen - $self);

                $billBefore = ($use * $importRateY) + ($supplyDay * $daysInMonth[$i]);
                $exportCredit = $export * $feedInRateY;
                $billAfter = ($import * $importRateY) + ($supplyDay * $daysInMonth[$i]) - $exportCredit;

                $billBeforeY += $billBefore;
                $billAfterY  += $billAfter;
            }

            $annualSavings = $billBeforeY - $billAfterY;
            $netCash = $annualSavings;
            $cumulative += $netCash;

            $npv += ($netCash / pow(1+$discount, $y));

            $this->upsertYearly($db, $leadId, $projectId, $systemIndex, $y, [
                'import_rate' => round($importRateY,4),
                'feed_in_rate' => round($feedInRateY,4),
                'bill_before' => round($billBeforeY,2),
                'bill_after'  => round($billAfterY,2),
                'annual_savings' => round($annualSavings,2),
                'net_cashflow' => round($netCash,2),
                'cumulative_cashflow' => round($cumulative,2),
            ]);

            if ($paybackMonth === null && $cumulative >= 0 && $systemPrice) {
                $prevCum = $cumulative - $netCash;
                $needed = 0 - $prevCum;

                $monthsIntoYear = 12;
                if ($netCash > 0) {
                    $raw = ($needed / max(1.0, $netCash)) * 12;
                    $monthsIntoYear = (int)ceil(min(12, max(1, $raw)));
                }
                $paybackMonth = (($y-1) * 12) + $monthsIntoYear;
            }
        }

        $roiTotal = null;
        if ($systemPrice && $systemPrice > 0) {
            $sumSavings = $db->table('opensolar_financial_yearly')
                ->selectSum('annual_savings','s')
                ->where(['lead_id'=>$leadId,'opensolar_project_id'=>$projectId,'system_index'=>$systemIndex])
                ->where('year_no >', 0)
                ->get()->getRow('s');

            $sumSavings = is_numeric($sumSavings) ? (float)$sumSavings : 0.0;
            $roiTotal = round(($sumSavings / (float)$systemPrice) * 100, 2);
        }

        $paybackYears = null; $paybackMonths = null;
        if ($paybackMonth !== null) {
            $paybackYears  = intdiv($paybackMonth, 12);
            $paybackMonths = $paybackMonth % 12;
        }

        $this->upsertSummary($db, $leadId, $projectId, $systemIndex, [
            'system_name' => $systemName,
            'system_size_kw' => $systemKw,
            'total_system_price' => $systemPrice,

            // savings
            'estimated_annual_bill_savings' => round($year1Savings,2),
            'payback_years'  => $paybackYears,
            'payback_months' => $paybackMonths,

            // performance
            'annual_usage_kwh' => $annualUsage,
            'annual_solar_generation_kwh' => $annualGen,
            'self_consumption_pct' => $selfConsumptionPct,
            'export_to_grid_pct' => $exportPct,
            'grid_independence_pct' => $gridIndPct,
            'consumption_offset_pct' => $consOffsetPct,

            // environmentals
            'co2_tons_per_year' => $co2Yr,
            'co2_tons_lifetime' => $co2Life,
            'car_km_lifetime' => $carKm,
            'trees_planted_lifetime' => $trees,
            'flights_avoided_lifetime' => $flights,

            // financial assumptions + results
            'lifetime_years' => $lifetimeYears,
            'utility_inflation_pct' => 3.000,
            'degradation_pct' => 0.500,
            'discount_rate_pct' => 6.750,
            'npv' => round($npv,2),
            'roi_total_pct' => $roiTotal,
        ]);
    }

    private function extractSystems(array $systemDetails): ?array
    {
        // normalized shape from buildKpiPayload
        if (isset($systemDetails['systems']) && is_array($systemDetails['systems'])) {
            return $systemDetails['systems'];
        }

        // legacy shapes
        $data = $systemDetails['data'] ?? null;
        if (is_array($data) && isset($data['systems']) && is_array($data['systems'])) return $data['systems'];

        return null;
    }

    private function cleanupExtraSystems(int $leadId, int $projectId, int $maxSystemIndex): void
    {
        $db = db_connect();
        foreach (['opensolar_kpi_summary', 'opensolar_bill_savings_monthly', 'opensolar_financial_yearly'] as $t) {
            $db->table($t)
                ->where('lead_id', $leadId)
                ->where('opensolar_project_id', $projectId)
                ->where('system_index >', $maxSystemIndex)
                ->delete();
        }
    }

    private function upsertSummary($db, int $leadId, int $projectId, int $systemIndex, array $data): void
    {
        $now = date('Y-m-d H:i:s');
        $base = array_merge([
            'lead_id' => $leadId,
            'opensolar_project_id' => $projectId,
            'system_index' => $systemIndex,
            'currency' => 'AUD',
            'updated_at' => $now,
        ], $data);

        $cols = array_keys($base);
        $place = implode(',', array_fill(0, count($cols), '?'));
        $updates = implode(',', array_map(
            fn($c)=>"`$c`=VALUES(`$c`)",
            array_filter($cols, fn($c)=>!in_array($c,['lead_id','opensolar_project_id','system_index']))
        ));

        $sql = "INSERT INTO opensolar_kpi_summary (`".implode('`,`',$cols)."`, `created_at`)
                VALUES ($place, ?)
                ON DUPLICATE KEY UPDATE $updates";

        $db->query($sql, array_merge(array_values($base), [$now]));
    }

    private function upsertYearly($db, int $leadId, int $projectId, int $systemIndex, int $yearNo, array $row): void
    {
        $db->table('opensolar_financial_yearly')->insert([
            'lead_id' => $leadId,
            'opensolar_project_id' => $projectId,
            'system_index' => $systemIndex,
            'year_no' => $yearNo,
            'import_rate' => $row['import_rate'] ?? null,
            'feed_in_rate' => $row['feed_in_rate'] ?? null,
            'bill_before' => $row['bill_before'] ?? null,
            'bill_after' => $row['bill_after'] ?? null,
            'annual_savings' => $row['annual_savings'] ?? null,
            'net_cashflow' => $row['net_cashflow'] ?? null,
            'cumulative_cashflow' => $row['cumulative_cashflow'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Picks a percent value from system root OR system['consumption'].
     * Priority order = keys array order.
     */
    private function pickPercent(array $sys, array $cons, array $keys): ?float
    {
        foreach ($keys as $k) {
            if (isset($sys[$k]) && is_numeric($sys[$k])) return round((float)$sys[$k], 2);
            if (isset($cons[$k]) && is_numeric($cons[$k])) return round((float)$cons[$k], 2);
        }

        // Sometimes nested under financials annual block
        $fin = $sys['financials'] ?? null;
        if (is_array($fin) && isset($fin[0]['annual']['self_consumption_fraction']) && is_numeric($fin[0]['annual']['self_consumption_fraction'])) {
            return round(((float)$fin[0]['annual']['self_consumption_fraction']) * 100, 2);
        }
        return null;
    }

    private function num($v): ?float
    {
        return is_numeric($v) ? (float)$v : null;
    }
}
