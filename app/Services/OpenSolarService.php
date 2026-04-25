<?php namespace App\Services;

class OpenSolarService
{
    private string $baseUrl;
    private string $token;
	private int $orgId;

    public function __construct()
    {
        $this->baseUrl = rtrim((string)getenv('OPENSOLAR_BASE_URL'), '/');
        $this->token   = (string)getenv('OPENSOLAR_API_TOKEN');
		$this->orgId   = (int) getenv('OPENSOLAR_ORG_ID');
    }

    private function client()
	{
		return service('curlrequest', [
			'timeout'         => 120,  // was 30
			'connect_timeout' => 20,
			'http_errors'     => false,
			'allow_redirects' => [
				'max'       => 10,
				'strict'    => true,
				'referer'   => true,
				'protocols' => ['https'],
			],
			'headers' => [
				'Authorization'    => 'Bearer ' . $this->token,
				'User-Agent'       => 'CI4-OpenSolar/1.0',
				'Accept'           => 'application/json',
				'Accept-Encoding'  => 'gzip', // huge for systems/details
			],
		]);
	}
	
	private function json(array $payload): array
    {
        return [
            'headers' => ['Content-Type' => 'application/json'],
            'body'    => json_encode($payload),
        ];
    }

    private function ok(int $code): bool
    {
        return $code >= 200 && $code < 300;
    }

    private function orgUrl(string $path): string
    {
        // /api/orgs/:org_id/....
        return $this->baseUrl . '/orgs/' . $this->orgId . '/' . ltrim($path, '/');
    }
	
	// ---------------------------------------------------------
    // ROLES (for mapping rep_id -> opensolar role url)
    // ---------------------------------------------------------
    public function listRoles(int $page = 1, int $limit = 200): array
    {
        $url = $this->orgUrl("roles/?page={$page}&limit={$limit}");
       
		$res = $this->client()->get($url);
		
        $code = $res->getStatusCode();
        $body = (string) $res->getBody();

        if (!$this->ok($code)) return ['ok'=>false,'status'=>$code,'error'=>$body];
        return ['ok'=>true,'status'=>$code,'data'=>json_decode($body, true)];
    }

    // ---------------------------------------------------------
    // PROJECTS (create/get/patch)
    // ---------------------------------------------------------
    public function createProject(array $payload): array
    {
        $url = $this->orgUrl('projects/');
		
        $res = $this->client()->post($url, $this->json($payload));

        $code = $res->getStatusCode();
        $body = (string)$res->getBody();

        if (!$this->ok($code)) return ['ok'=>false,'status'=>$code,'error'=>$body];
        return ['ok'=>true,'status'=>$code,'data'=>json_decode($body, true)];
    }

    public function getProject(int $projectId): array
    {
        $url = $this->orgUrl("projects/{$projectId}/");
        $res = $this->client()->get($url);

        $code = $res->getStatusCode();
        $body = (string)$res->getBody();

        if (!$this->ok($code)) return ['ok'=>false,'status'=>$code,'error'=>$body];
        return ['ok'=>true,'status'=>$code,'data'=>json_decode($body, true)];
    }

    public function patchProject(int $projectId, array $payload): array
    {
        $url = $this->orgUrl("projects/{$projectId}/");
        $res = $this->client()->request('PATCH', $url, $this->json($payload));

        $code = $res->getStatusCode();
        $body = (string)$res->getBody();

        if (!$this->ok($code)) return ['ok'=>false,'status'=>$code,'error'=>$body];
        return ['ok'=>true,'status'=>$code,'data'=>json_decode($body, true)];
    }
	
	// ---------------------------------------------------------
    // SYSTEMS DETAILS (fetch project related system data)
    // ---------------------------------------------------------
    public function getSystemsDetails(int $projectId, string $includeParts = ''): array
	{
		$q = $includeParts ? ('?include_parts=' . rawurlencode($includeParts)) : '';
		$url = $this->orgUrl("projects/{$projectId}/systems/details/") . $q;

		$ch = curl_init();

		curl_setopt_array($ch, [
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 10,

			// IMPORTANT: let big responses finish
			CURLOPT_TIMEOUT        => 0,     // no overall timeout (like your old library)
			CURLOPT_CONNECTTIMEOUT => 30,    // still protect connect hang

			// IMPORTANT: auto decode gzip/deflate
			CURLOPT_ENCODING       => '',

			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => 'GET',
			CURLOPT_HTTPHEADER     => [
				'Authorization: Bearer ' . $this->token,
				'Accept: application/json',
				'User-Agent: CI4-OpenSolar/1.0',
			],
		]);

		$body = curl_exec($ch);
		$err  = curl_error($ch);
		$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

		curl_close($ch);

		if ($err) {
			return ['ok'=>false, 'status'=>$code ?: 0, 'error'=>'cURL error: ' . $err];
		}

		if ($code < 200 || $code >= 300) {
			return ['ok'=>false, 'status'=>$code, 'error'=>$body];
		}

		$data = json_decode((string)$body, true);

		if (!is_array($data)) {
			// show first 300 chars only, body may be huge
			return [
				'ok' => false,
				'status' => $code,
				'error' => 'Invalid JSON (partial download). Body head: ' . substr((string)$body, 0, 300),
			];
		}

		return ['ok'=>true, 'status'=>$code, 'data'=>$data];
	}

    /**
     * Generic search/list by endpoint (modules/inverters/batteries/others)
     */
    public function searchProducts(string $endpoint, string $search, int $page = 1, int $limit = 20): array
    {
        $params = [
            'country_iso2' => 'AU',
            'fieldset'     => 'list',
            'limit'        => $limit,
            'ordering'     => 'code',
            'page'         => $page,
            'search'       => $search,
            'show_exhibited_first' => 'true',
        ];

        $url = $this->baseUrl . '/' . trim($endpoint, '/') . '/?' . http_build_query($params);

        $res  = $this->client()->get($url);
        $code = $res->getStatusCode();
        $body = (string)$res->getBody();

        if ($code < 200 || $code >= 300) {
            return ['ok'=>false, 'status'=>$code, 'error'=>$body];
        }

        return ['ok'=>true, 'status'=>$code, 'data'=>json_decode($body, true)];
    }

    /**
     * Fetch detail by ID (recommended for importing selected items)
     */
    public function getProductById(string $endpoint, int $id): ?array
    {
        $url = $this->baseUrl . '/' . trim($endpoint,'/') . '/' . $id . '/';

        $res  = $this->client()->get($url);
        $code = $res->getStatusCode();
        if ($code < 200 || $code >= 300) {
            return null;
        }
        return json_decode((string)$res->getBody(), true);
    }

    // Backward compatible (your controller currently calls this) :contentReference[oaicite:5]{index=5}
    public function searchModules(string $search, int $page = 1, int $limit = 20): array
    {
        return $this->searchProducts('component_modules', $search, $page, $limit);
    }
	
	public function slimSystemDetails(array $data): array
	{
		if (!isset($data['systems']) || !is_array($data['systems'])) {
			return $data;
		}

		foreach ($data['systems'] as $i => $sys) {
			unset(
				$data['systems'][$i]['data']['unstrungModulesByModuleGrid'],
				$data['systems'][$i]['data']['strings'],
				$data['systems'][$i]['data']['module_grid'],
				$data['systems'][$i]['data']['unstrungModules'],
				$data['systems'][$i]['data']['moduleGrid']
			);
		}

		return $data;
	}
	
	public function extractKpiPayload(array $data): array
	{
		$systems = $data['systems'] ?? ($data['data']['systems'] ?? null);

		if (!is_array($systems)) {
			return ['systems' => []];
		}

		$out = ['systems' => []];

		foreach ($systems as $s) {
			// Some fields live in different places depending on API shape
			$consumption = $s['consumption'] ?? [];
			$output      = $s['output'] ?? [];
			$pricing     = $s['pricing'] ?? [];
			$env         = $s['environmentals'] ?? [];

			$out['systems'][] = [
				// identity
				'id'   => $s['id']   ?? null,
				'uuid' => $s['uuid'] ?? null,
				'name' => $s['name'] ?? null,

				// recommended system option
				'kw_stc' => $s['kw_stc'] ?? null,
				'total_module_quantity' => $s['total_module_quantity'] ?? null,
				'pricing' => [
					'system_price_payable'        => $pricing['system_price_payable'] ?? null,
					'system_price_including_tax'  => $pricing['system_price_including_tax'] ?? null,
					'tax'                         => $pricing['tax'] ?? null,
				],

				// performance + savings inputs (with battery preferred in KPI)
				'consumption' => [
					'usage_annual' => $consumption['usage_annual'] ?? ($s['usage_annual'] ?? null),

					'self_consumption_percentage_with_battery' =>
						$consumption['self_consumption_percentage_with_battery'] ?? ($s['self_consumption_percentage_with_battery'] ?? null),

					'grid_independence_percentage_with_battery' =>
						$consumption['grid_independence_percentage_with_battery'] ?? ($s['grid_independence_percentage_with_battery'] ?? null),

					'consumption_offset_percentage' =>
						$consumption['consumption_offset_percentage'] ?? ($s['consumption_offset_percentage'] ?? null),

					'total_kwh_export_to_grid' =>
						$consumption['total_kwh_export_to_grid'] ?? ($s['total_kwh_export_to_grid'] ?? null),
				],

				// output needed for monthly bill savings
				'output' => [
					'monthly' => $output['monthly'] ?? null,
				],

				// environmental benefits
				'environmentals' => [
					'co2_tons'          => $env['co2_tons'] ?? null,
					'co2_tons_lifetime' => $env['co2_tons_lifetime'] ?? null,
					'car_km'            => $env['car_km'] ?? null,
					'trees_planted'     => $env['trees_planted'] ?? null,
					'flights'           => $env['flights'] ?? null,
				],

				// battery presence (so KPI can decide)
				'batteries' => $s['batteries'] ?? ($s['data']['batteries'] ?? null),
			];
		}

		return $out;
	}
	
	public function getSystemImageBinary(int $projectId, string $systemUuid, int $w=500, int $h=500): array
	{
		$orgId = (int) getenv('OPENSOLAR_ORG_ID');
		$base  = rtrim((string) getenv('OPENSOLAR_BASE_URL'), '/'); // https://api.opensolar.com/api

		$url = "{$base}/orgs/{$orgId}/projects/{$projectId}/systems/" . rawurlencode($systemUuid) .
			   "/image/?width={$w}&height={$h}";

		$ch = curl_init();
		curl_setopt_array($ch, [
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING       => '',   // auto decode gzip/deflate
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 10,
			CURLOPT_TIMEOUT        => 0,    // images can be slow
			CURLOPT_CONNECTTIMEOUT => 30,
			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => 'GET',
			CURLOPT_HTTPHEADER     => [
				'Authorization: Bearer ' . getenv('OPENSOLAR_API_TOKEN')
			],
		]);

		$bin   = curl_exec($ch);
		
		$err   = curl_error($ch);
		$code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$ctype = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
		curl_close($ch);

		if ($err || $bin === false || $code < 200 || $code >= 300) {
			return ['ok'=>false, 'status'=>$code ?: 0, 'error'=>$err ?: ('HTTP '.$code)];
		}

		$mime = $ctype ?: 'image/png';
		$ext  = str_contains($mime, 'jpeg') ? 'jpg' : (str_contains($mime, 'png') ? 'png' : 'img');

		return [
			'ok' => true,
			'status' => $code,
			'mime' => $mime,
			'ext' => $ext,
			'bytes' => (string) $bin,           // raw binary
			'hash' => hash('sha256', (string)$bin),
			'size' => strlen((string)$bin),
		];
	}
	
}
