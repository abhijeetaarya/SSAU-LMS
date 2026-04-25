<?php

namespace App\Services;

use Exception;

class PylonApiService
{
    private string $baseUrl;
    private string $token;
    private int $timeout;
    private ?string $jobUrl;

    /**
     * Load Pylon credentials from the integration_accounts table.
     * Falls back to .env variables if no active DB record found.
     */
    public function __construct()
    {
        $config = $this->loadIntegrationConfig();

        $this->baseUrl = rtrim($config['base_url'], '/');
        $this->token   = $config['api_key'];
        $this->timeout = (int) ($config['timeout'] ?? 30);
        $this->jobUrl  = $config['job_url'] ?? null;

        if ($this->token === '') {
            throw new Exception('Pylon API token is not configured. Set it in Master > Integrations.');
        }
    }

    /**
     * Read the first active Pylon account from integration_accounts.
     * Falls back to .env if none found.
     */
    private function loadIntegrationConfig(): array
    {
        try {
            $row = db_connect()
                ->table('integration_accounts')
                ->where('provider', 'pylon')
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            if ($row && !empty($row['config_json'])) {
                $cfg = json_decode($row['config_json'], true) ?: [];

                return [
                    'api_key'  => $cfg['api_key'] ?? '',
                    'base_url' => $cfg['base_url'] ?? 'https://api.getpylon.com/v1',
                    'job_url'  => $cfg['job_url'] ?? null,
                    'timeout'  => $cfg['timeout'] ?? 30,
                ];
            }
        } catch (\Throwable $e) {
            // Table might not exist yet — fall through to .env
        }

        // Fallback to .env
        return [
            'api_key'  => (string) env('pylon.token', ''),
            'base_url' => (string) env('pylon.baseUrl', 'https://api.getpylon.com/v1'),
            'job_url'  => null,
            'timeout'  => (int) env('pylon.timeout', 30),
        ];
    }

    public function getJobUrl(): ?string
    {
        return $this->jobUrl;
    }

    // ---------------------------------------------------------
    // HTTP client
    // ---------------------------------------------------------

    private function client()
    {
        return service('curlrequest', [
            'timeout'         => $this->timeout,
            'connect_timeout' => 20,
            'http_errors'     => false,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token,
                'User-Agent'    => 'CI4-Pylon/1.0',
                'Accept'        => 'application/vnd.api+json',
            ],
        ]);
    }

    private function jsonApiOptions(array $payload): array
    {
        return [
            'headers' => ['Content-Type' => 'application/vnd.api+json'],
            'body'    => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ];
    }

    private function ok(int $code): bool
    {
        return $code >= 200 && $code < 300;
    }

    private function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    private function request(string $method, string $uri, array $options = []): array
    {
        $url = $this->url($uri);

        $res  = $this->client()->request($method, $url, $options);
        $code = $res->getStatusCode();
        $body = (string) $res->getBody();

        if (!$this->ok($code)) {
            $decoded = json_decode($body, true);
            $error   = $body;

            if (is_array($decoded)) {
                $error = $decoded['title'] ?? ($decoded['message'] ?? $body);
                if (!empty($decoded['errors'])) {
                    $errorParts = [];
                    foreach ($decoded['errors'] as $field => $messages) {
                        if (is_array($messages)) {
                            $errorParts[] = $field . ': ' . implode(', ', $messages);
                        } else {
                            $errorParts[] = (string) $messages;
                        }
                    }
                    if ($errorParts) {
                        $error .= ' — ' . implode('; ', $errorParts);
                    }
                }
            }

            return ['ok' => false, 'status' => $code, 'error' => $error, 'data' => $decoded];
        }

        $data = json_decode($body, true);

        return ['ok' => true, 'status' => $code, 'data' => $data];
    }

    // ---------------------------------------------------------
    // JSON:API envelope helper
    // ---------------------------------------------------------

    public function jsonApiBody(string $type, array $attributes, ?array $relationships = null): array
    {
        $data = [
            'type'       => $type,
            'attributes' => $attributes,
        ];

        if ($relationships !== null) {
            $data['relationships'] = $relationships;
        }

        return ['data' => $data];
    }

    // ---------------------------------------------------------
    // Solar Projects
    // ---------------------------------------------------------

    public function getProject(string $projectId): array
    {
        return $this->request('GET', 'solar_projects/' . rawurlencode($projectId));
    }

    public function getProjectList(int $page = 1, int $pageSize = 25, array $filters = []): array
    {
        $query = array_merge($filters, [
            'page[number]' => $page,
            'page[size]'   => $pageSize,
        ]);

        return $this->request('GET', 'solar_projects?' . http_build_query($query));
    }

    public function createProject(array $payload): array
    {
        return $this->request('POST', 'solar_projects', $this->jsonApiOptions($payload));
    }

    public function updateProject(string $projectId, array $payload): array
    {
        return $this->request('PATCH', 'solar_projects/' . rawurlencode($projectId), $this->jsonApiOptions($payload));
    }

    // ---------------------------------------------------------
    // Solar Designs
    // ---------------------------------------------------------

    public function getSolarDesign(string $designId, ?array $fields = null): array
    {
        $defaultFields = [
            'is_primary', 'summary', 'description', 'pricing', 'line_items',
            'proposal_quote', 'module_types', 'material_types', 'inverter_types',
            'heat_pump_types', 'ev_charger_types', 'solar_mounting_system_types',
        ];

        $query = [
            'fields[solar_designs]' => implode(',', $fields ?? $defaultFields),
        ];

        return $this->request('GET', 'solar_designs/' . rawurlencode($designId) . '?' . http_build_query($query));
    }

    public function getSolarDesignList(array $filters = []): array
    {
        if (empty($filters['fields[solar_designs]'])) {
            $filters['fields[solar_designs]'] = 'is_primary,summary,description,pricing';
        }

        return $this->request('GET', 'solar_designs?' . http_build_query($filters));
    }

    // ---------------------------------------------------------
    // Events (polling — Pylon has no webhooks)
    // ---------------------------------------------------------

    public function getEvents(array $filters = []): array
    {
        return $this->request('GET', 'events?' . http_build_query($filters));
    }

    // ---------------------------------------------------------
    // Users (for owner assignment)
    // ---------------------------------------------------------

    public function getUsers(): array
    {
        return $this->request('GET', 'users');
    }
}
