<?php namespace Config;

use CodeIgniter\Config\BaseConfig;

class OpenSolarProducts extends BaseConfig
{
    // key => OpenSolar endpoint
    public array $types = [
        'modules'   => 'component_modules',
        'inverters' => 'component_inverters',
        'batteries' => 'component_batteries',
        'others'    => 'component_others',
    ];

    public function endpoint(string $type): ?string
    {
        return $this->types[$type] ?? null;
    }

    public function label(string $type): string
    {
        return match ($type) {
            'modules'   => 'Panel',
            'inverters' => 'Inverter',
            'batteries' => 'Battery',
            'others'    => 'Other Component',
            default     => ucfirst($type),
        };
    }
}
