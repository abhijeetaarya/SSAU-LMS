<?php

namespace App\Services;

/**
 * GoogleSolarService
 *
 * Calls Google Solar API (Building Insights) and computes ROI estimates.
 *
 * API Docs: https://developers.google.com/maps/documentation/solar/building-insights
 */
class GoogleSolarService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://solar.googleapis.com/v1/buildingInsights:findClosest';

    public function __construct(?string $apiKey = null)
    {
        $this->apiKey = $apiKey ?: $this->getApiKeyFromConfig();
    }

    /**
     * Get API key from app config.
     */
    protected function getApiKeyFromConfig(): string
    {
        try {
            $config = db_connect()->table('tbl_app_config')
                ->select('google_solar_api_key')
                ->where('id', 1)
                ->get()->getRow();
            return $config->google_solar_api_key ?? '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Fetch Building Insights from Google Solar API.
     *
     * @param float $lat Latitude
     * @param float $lng Longitude
     * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
     */
    public function getBuildingInsights(float $lat, float $lng): array
    {
        if (empty($this->apiKey)) {
            return ['success' => false, 'data' => null, 'error' => 'Google Solar API key is not configured.'];
        }

        // Try HIGH quality first, fall back to MEDIUM, then no quality filter
        $qualities = ['HIGH', 'MEDIUM', ''];

        foreach ($qualities as $quality) {
            $params = [
                'location.latitude'  => $lat,
                'location.longitude' => $lng,
                'key'                => $this->apiKey,
            ];
            if ($quality !== '') {
                $params['requiredQuality'] = $quality;
            }

            $url = $this->baseUrl . '?' . http_build_query($params);

            try {
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 30,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($curlError) {
                    return ['success' => false, 'data' => null, 'error' => 'cURL error: ' . $curlError];
                }

                $data = json_decode($response, true);

                if ($httpCode === 200) {
                    $data['_quality_used'] = $quality ?: 'none';
                    return ['success' => true, 'data' => $data, 'error' => null];
                }

                // If "not found" with HIGH/MEDIUM, try next quality level
                $errCode = $data['error']['status'] ?? '';
                if ($errCode === 'NOT_FOUND' && $quality !== '') {
                    continue;
                }

                // Other errors — return immediately
                $errMsg = $data['error']['message'] ?? ('HTTP ' . $httpCode);
                return ['success' => false, 'data' => $data, 'error' => 'API error: ' . $errMsg];

            } catch (\Throwable $e) {
                return ['success' => false, 'data' => null, 'error' => 'Exception: ' . $e->getMessage()];
            }
        }

        return [
            'success' => false,
            'data'    => null,
            'error'   => 'No solar data available for this location. Google Solar API does not have coverage for these coordinates. Try coordinates that point directly at a building rooftop.',
        ];
    }

    /**
     * Extract key solar metrics from Building Insights response.
     */
    public function extractMetrics(array $data): array
    {
        $sp = $data['solarPotential'] ?? [];

        $maxPanels = (int)($sp['maxArrayPanelsCount'] ?? 0);
        $maxSunHours = (float)($sp['maxSunshineHoursPerYear'] ?? 0);
        $maxRoofArea = (float)($sp['maxArrayAreaMeters2'] ?? 0);
        $panelCapacity = (int)($sp['panelCapacityWatts'] ?? 250);
        $panelHeight = (float)($sp['panelHeightMeters'] ?? 1.65);
        $panelWidth = (float)($sp['panelWidthMeters'] ?? 0.99);

        // Get the best config (max panels)
        $configs = $sp['solarPanelConfigs'] ?? [];
        $bestConfig = !empty($configs) ? end($configs) : null;
        $yearlyDcKwh = (float)($bestConfig['yearlyEnergyDcKwh'] ?? 0);
        $bestPanelCount = (int)($bestConfig['panelsCount'] ?? $maxPanels);

        // Per-panel generation
        $perPanelKwh = $bestPanelCount > 0 ? $yearlyDcKwh / $bestPanelCount : 0;

        // Roof segments
        $segments = [];
        foreach ($sp['roofSegmentStats'] ?? [] as $seg) {
            $segments[] = [
                'pitch'    => round((float)($seg['pitchDegrees'] ?? 0), 1),
                'azimuth'  => round((float)($seg['azimuthDegrees'] ?? 0), 1),
                'area_m2'  => round((float)($seg['stats']['areaMeters2'] ?? 0), 1),
                'sunshine_hours' => round((float)($seg['stats']['sunshineQuantiles'][5] ?? 0), 1),
            ];
        }

        return [
            'max_panels'          => $maxPanels,
            'max_sunshine_hours'  => round($maxSunHours, 1),
            'max_roof_area_m2'    => round($maxRoofArea, 1),
            'panel_capacity_w'    => $panelCapacity,
            'panel_size'          => $panelHeight . 'm x ' . $panelWidth . 'm',
            'best_config_panels'  => $bestPanelCount,
            'yearly_dc_kwh'       => round($yearlyDcKwh, 1),
            'per_panel_kwh'       => round($perPanelKwh, 1),
            'roof_segments'       => $segments,
            'configs_count'       => count($configs),
        ];
    }

    /**
     * Compute Solar ROI for a given system.
     *
     * @param array $metrics  Output from extractMetrics()
     * @param array $system   [
     *   'panel_count' => int,        // actual panels in the system
     *   'system_kw'   => float,      // system size in kW
     *   'system_cost' => float,      // total cost to customer ($)
     *   'import_rate'  => float,     // $/kWh (default 0.30)
     *   'feed_in_rate' => float,     // $/kWh (default 0.05)
     *   'self_consumption_pct' => float, // 0-1 (default 0.70)
     * ]
     */
    public function computeRoi(array $metrics, array $system): array
    {
        $panelCount       = (int)($system['panel_count'] ?? 0);
        $systemKw         = (float)($system['system_kw'] ?? 0);
        $systemCost       = (float)($system['system_cost'] ?? 0);
        $importRate       = (float)($system['import_rate'] ?? 0.38);
        $feedInRate       = (float)($system['feed_in_rate'] ?? 0.10);
        $selfConsumePct   = (float)($system['self_consumption_pct'] ?? 0.50);
        $degradation      = 0.005;   // 0.5% per year
        $inflation        = 0.03;    // 3% electricity price increase per year
        $co2Factor        = 0.83;    // kg CO2 per kWh (Australian NEM average — OpenSolar aligned)
        $systemLosses     = 0.164;   // 16.4% total system losses (OpenSolar standard)
        $inverterLosses   = 0.035;   // 3.5% inverter losses (included in system losses)

        // System cost validation — use the most reasonable value
        if ($systemCost <= 100) $systemCost = (float)($system['system_cost_fallback'] ?? 0);

        // Annual generation — use Google's sunshine data with realistic losses
        // Google sunshine hours are theoretical maximums; real-world output is lower
        // due to weather variability, temperature derating, and non-optimal angles.
        // A 0.75 weather derating factor aligns output with SAM (System Advisor Model).
        $sunHours = $metrics['max_sunshine_hours'] ?? 1400;
        $weatherDerating = 0.75; // real weather vs theoretical sunshine
        $annualAcKwh = $systemKw * $sunHours * $weatherDerating * (1 - $systemLosses);

        // Cross-check with Google's per-panel data (scaled to actual panel wattage)
        $perPanelKwh = $metrics['per_panel_kwh'] ?? 0;
        $googleCapacityW = $metrics['panel_capacity_w'] ?? 400;
        if ($perPanelKwh > 0 && $googleCapacityW > 0 && $panelCount > 0) {
            $actualPanelW = $systemKw > 0 ? ($systemKw * 1000 / $panelCount) : $googleCapacityW;
            $scaledPerPanel = $perPanelKwh * ($actualPanelW / $googleCapacityW);
            $googleAcEstimate = $scaledPerPanel * $panelCount * (1 - $systemLosses);
            // Use the lower (conservative) estimate
            if ($googleAcEstimate > 0) {
                $annualAcKwh = min($annualAcKwh, $googleAcEstimate);
            }
        }

        $annualDcKwh = $annualAcKwh / (1 - $systemLosses); // back-calculate DC for display

        $selfConsKwh    = $annualAcKwh * $selfConsumePct;
        $exportKwh      = $annualAcKwh * (1 - $selfConsumePct);
        $annualSavings  = ($selfConsKwh * $importRate) + ($exportKwh * $feedInRate);
        $paybackYears   = $annualSavings > 0 ? $systemCost / $annualSavings : 0;
        $co2OffsetKg    = $annualAcKwh * $co2Factor; // kg CO2 per kWh

        // 25-year projection
        $yearlyData = [];
        $cumSavings = 0;
        $generation = $annualAcKwh;
        $rate       = $importRate;
        $fir        = $feedInRate;

        for ($y = 1; $y <= 25; $y++) {
            $selfKwh = $generation * $selfConsumePct;
            $expKwh  = $generation * (1 - $selfConsumePct);
            $savings = ($selfKwh * $rate) + ($expKwh * $fir);
            $cumSavings += $savings;
            $netPosition = $cumSavings - $systemCost;

            $yearlyData[] = [
                'year'        => $y,
                'generation'  => round($generation, 0),
                'savings'     => round($savings, 2),
                'cumulative'  => round($cumSavings, 2),
                'net_position'=> round($netPosition, 2),
            ];

            // Apply degradation and inflation for next year
            $generation *= (1 - $degradation);
            $rate *= (1 + $inflation);
            $fir *= (1 + $inflation);
        }

        // Monthly generation profile (Australian solar — Southern Hemisphere)
        $monthGenFactors = [0.12, 0.11, 0.10, 0.08, 0.06, 0.05, 0.05, 0.06, 0.08, 0.09, 0.10, 0.10];
        // Monthly consumption profile (typical Australian household — higher in summer/winter for cooling/heating)
        $monthConFactors = [0.10, 0.09, 0.08, 0.07, 0.07, 0.09, 0.10, 0.09, 0.08, 0.07, 0.08, 0.08];
        $monthNames      = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        $annualConsKwh   = (float)($system['annual_consumption'] ?? 7300); // default 7300 kWh/yr (Australian avg)
        $monthlyGen      = [];
        foreach ($monthGenFactors as $i => $f) {
            $gen  = round($annualAcKwh * $f, 1);
            $cons = round($annualConsKwh * $monthConFactors[$i], 1);
            // Self-consumed solar = min(generation, consumption * self_consume_pct adjusted)
            $selfUsed   = min($gen, $cons);
            $imported    = max(0, round($cons - $selfUsed, 0));
            $exported    = max(0, round($gen - $selfUsed, 0));
            $exportCredit = round($exported * $feedInRate, 0);
            $billBefore  = round($cons * $importRate, 0);
            $billAfter   = round($imported * $importRate, 0);
            $savings     = $billBefore - $billAfter + $exportCredit;

            $monthlyGen[] = [
                'month'        => $monthNames[$i],
                'generation'   => $gen,
                'consumption'  => $cons,
                'imported'     => $imported,
                'exported'     => $exported,
                'export_credit'=> $exportCredit,
                'bill_before'  => $billBefore,
                'bill_after'   => $billAfter,
                'savings'      => $savings,
            ];
        }

        // Bill comparison (monthly average)
        $oldMonthlyBill  = (float)($system['old_monthly_bill'] ?? 250); // default $250/month
        $monthlySavings  = $annualSavings / 12;
        $newMonthlyBill  = max(0, $oldMonthlyBill - $monthlySavings);

        // Environmental metrics (25-year lifetime) — calibrated to OpenSolar
        $lifetimeKwh = 0;
        foreach ($yearlyData as $yr) $lifetimeKwh += $yr['generation'];
        $lifetimeCo2Tonnes = $lifetimeKwh * $co2Factor / 1000; // kg to tonnes
        $annualCo2Tonnes   = $annualAcKwh * $co2Factor / 1000; // kg to tonnes
        // OpenSolar factors: 12t/yr for 14,389kWh = 0.834 kg/kWh
        $treesPlanted    = round($lifetimeCo2Tonnes * 7.9);    // ~7.9 trees per tonne CO2 (OpenSolar aligned)
        $carKmAvoided    = round($lifetimeCo2Tonnes * 1000 / 0.82); // 0.82 kg CO2/km (lifecycle, OpenSolar aligned)
        $flightsAvoided  = round($lifetimeCo2Tonnes / 1.15);  // ~1.15 tonnes per long-haul flight (OpenSolar aligned)

        return [
            'annual_dc_kwh'       => round($annualDcKwh, 0),
            'annual_ac_kwh'       => round($annualAcKwh, 0),
            'self_consumption_kwh'=> round($selfConsKwh, 0),
            'export_kwh'          => round($exportKwh, 0),
            'annual_savings'      => round($annualSavings, 2),
            'payback_years'       => round($paybackYears, 1),
            'co2_offset_tonnes'   => round($annualCo2Tonnes, 1),
            'total_25yr_savings'  => round($cumSavings, 2),
            'net_25yr_return'     => round($cumSavings - $systemCost, 2),
            'roi_pct'             => $systemCost > 0 ? round((($cumSavings - $systemCost) / $systemCost) * 100, 1) : 0,
            'yearly_projection'   => $yearlyData,
            'monthly_generation'  => $monthlyGen,
            'bill_comparison'     => [
                'old_monthly' => round($oldMonthlyBill, 0),
                'new_monthly' => round($newMonthlyBill, 0),
                'monthly_savings' => round($monthlySavings, 0),
            ],
            'environmental'       => [
                'co2_annual_tonnes' => round($annualCo2Tonnes, 1),
                'co2_lifetime_tonnes' => round($lifetimeCo2Tonnes, 1),
                'trees_planted'     => $treesPlanted,
                'car_km_avoided'    => $carKmAvoided,
                'flights_avoided'   => $flightsAvoided,
            ],
            'assumptions'         => [
                'import_rate'    => $importRate,
                'feed_in_rate'   => $feedInRate,
                'self_consume'   => $selfConsumePct * 100,
                'system_losses'  => $systemLosses * 100,
                'degradation'    => $degradation * 100,
                'inflation'      => $inflation * 100,
            ],
            'calculation_notes'   => [
                'system_total_losses'   => ($systemLosses * 100) . '%',
                'inverter_losses'       => ($inverterLosses * 100) . '%',
                'weather_derating'      => ($weatherDerating * 100) . '% (real weather vs theoretical sunshine)',
                'shading_losses'        => '0% (not modelled — use panel designer for visual placement)',
                'performance_adjustment'=> '0%',
                'output_calculator'     => 'Google Solar API (Building Insights) + Australian performance model',
                'sunshine_hours_source' => 'Google Solar API — ' . round($sunHours, 0) . ' peak sun hours/year for this location',
                'co2_factor'            => $co2Factor . ' kg CO₂/kWh (Australian NEM grid average)',
                'panel_degradation'     => ($degradation * 100) . '% per year (linear)',
                'electricity_inflation' => ($inflation * 100) . '% annual increase in energy costs',
                'self_consumption'      => ($selfConsumePct * 100) . '% of generation consumed on-site',
                'export_rate'           => '$' . number_format($feedInRate, 2) . '/kWh feed-in tariff',
                'import_rate_note'      => '$' . number_format($importRate, 2) . '/kWh average electricity import rate',
                'system_cost_used'      => '$' . number_format($systemCost, 2) . ' (net system price after STC discount)',
                'stc_note'              => 'STC point-of-sale discount applied before ROI calculation',
                'gst_note'              => 'All prices include GST where applicable',
                'disclaimer'            => 'Estimates are indicative only. Actual performance depends on weather, shading, panel orientation, system maintenance, and electricity usage patterns. Your electricity tariff rates may change as a result of installing the system. Contact your electricity retailer for further information.',
                'portability'           => 'The solar system(s) quoted in this proposal are not intended to be portable.',
            ],
        ];
    }
}
