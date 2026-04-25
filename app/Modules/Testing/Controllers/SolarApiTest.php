<?php

namespace Modules\Testing\Controllers;

use App\Controllers\BaseController;
use App\Services\GoogleSolarService;

class SolarApiTest extends BaseController
{
    public function index()
    {
        $result = null;
        $metrics = null;
        $roi = null;
        $error = null;
        $input = [
            'lat'        => $this->request->getGet('lat') ?? '',
            'lng'        => $this->request->getGet('lng') ?? '',
            'address'    => $this->request->getGet('address') ?? '',
            'api_key'    => $this->request->getGet('api_key') ?? '',
            'panels'     => $this->request->getGet('panels') ?? '20',
            'system_kw'  => $this->request->getGet('system_kw') ?? '6.6',
            'cost'       => $this->request->getGet('cost') ?? '8000',
            'import_rate'=> $this->request->getGet('import_rate') ?? '0.30',
            'feed_in'    => $this->request->getGet('feed_in') ?? '0.05',
        ];

        if (!empty($input['lat']) && !empty($input['lng'])) {
            $apiKey = $input['api_key'] ?: null;
            $svc = new GoogleSolarService($apiKey);

            $result = $svc->getBuildingInsights((float)$input['lat'], (float)$input['lng']);

            if ($result['success'] && !empty($result['data'])) {
                $metrics = $svc->extractMetrics($result['data']);
                $roi = $svc->computeRoi($metrics, [
                    'panel_count'          => (int)$input['panels'],
                    'system_kw'            => (float)$input['system_kw'],
                    'system_cost'          => (float)$input['cost'],
                    'import_rate'          => (float)$input['import_rate'],
                    'feed_in_rate'         => (float)$input['feed_in'],
                    'self_consumption_pct' => 0.70,
                ]);
            } else {
                $error = $result['error'] ?? 'Unknown error';
            }
        }

        return view('Modules\Testing\Views\solar_api_test', array_merge( $this->data,[
            'input'   => $input,
            'result'  => $result,
            'metrics' => $metrics,
            'roi'     => $roi,
            'error'   => $error,
        ]));
    }
}
