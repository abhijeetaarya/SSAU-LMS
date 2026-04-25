<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class ReactDemo extends BaseController
{
    public function index()
    {
        $manifest = $this->getViteManifest();

        return view('react_demo', [
            'viteAssets' => $manifest,
            'devMode'    => $manifest === null,
        ]);
    }

    public function demoData(): ResponseInterface
    {
        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'Hello from CodeIgniter 4 API!',
            'server'  => [
                'framework' => 'CodeIgniter ' . \CodeIgniter\CodeIgniter::CI_VERSION,
                'php'       => PHP_VERSION,
                'timestamp' => date('Y-m-d H:i:s'),
                'timezone'  => date_default_timezone_get(),
            ],
            'sample_items' => [
                ['id' => 1, 'name' => 'Solar Panel 400W', 'price' => 289.00],
                ['id' => 2, 'name' => 'Inverter 5kW',     'price' => 1150.00],
                ['id' => 3, 'name' => 'Battery 10kWh',    'price' => 4200.00],
            ],
        ]);
    }

    private function getViteManifest(): ?array
    {
        $manifestPath = FCPATH . 'public/assets/react/.vite/manifest.json';
        if (!is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode(file_get_contents($manifestPath), true);
        $entry = $manifest['main.jsx'] ?? $manifest['resources/react/main.jsx'] ?? null;

        if (!$entry) {
            return null;
        }

        $base = base_url('public/assets/react/');

        $assets = [
            'js'  => $base . $entry['file'],
            'css' => [],
        ];

        foreach ($entry['css'] ?? [] as $css) {
            $assets['css'][] = $base . $css;
        }

        return $assets;
    }
}
