<?php

namespace App\Services;

use Config\BridgeSelect;
use RuntimeException;

class GreenDealService
{
    protected string $clientId;
    protected string $clientSecret;
    protected string $baseUrl;
    protected string $signature = '';
    protected string $timestamp = '';

    public function __construct()
    {
        $row = db_connect()->table('integration_accounts')
            ->where('provider', 'greendeal')
            ->where('is_active', 1)
            ->get()->getRowArray();

        if ($row) {
            $cfg = json_decode($row['config_json'] ?? '{}', true) ?: [];
            $this->clientId     = $cfg['client_id'] ?? '';
            $this->clientSecret = $cfg['client_secret'] ?? '';
            $this->baseUrl      = rtrim($cfg['base_url'] ?? 'https://www.greendeal.com.au/rapi/v1', '/') . '/';
        } else {
            // Fallback to config
            $config = config(BridgeSelect::class);
            $this->clientId     = $config->gdClientId;
            $this->clientSecret = $config->gdClientSecret;
            $this->baseUrl      = rtrim($config->gdBaseUrl, '/') . '/';
        }
    }

    public function createJob(int $leadId): array
    {
        $this->generateSignature();

        $db = db_connect();

        // Load lead info
        $arInfo = $this->leadInfo($leadId);
        if (!$arInfo) {
            return ['error' => 'Yes', 'message' => 'Lead data not found.'];
        }

        // Load products from view for selected system
        $selectedSystem = (int)($arInfo['selected_system'] ?? 1);
        if ($selectedSystem <= 0) $selectedSystem = 1;

        $products = $db->table('lead_product_detail')
            ->where('lead_id', $leadId)
            ->where('sid', $selectedSystem)
            ->get()->getResultArray();

        // Resolve brand IDs via Green Deal API and build product arrays
        $arProducts = [];
        $arErrors   = [];
        $arInfo['ttl_system_size']  = 0;
        $arInfo['ttl_battery_size'] = 0;
        $existingBatCapacity = 0;
        $existingBatUsable   = 0;

        foreach ($products as $p) {
            $pid  = (int)$p['pid'];
            $qty  = (int)($p['product_no'] ?? 1);
            $modelName = trim((string)($p['model'] ?? ''));

            $productType = match($pid) { 1 => 'Panel', 2 => 'Inverter', 3 => 'Battery', default => '' };
            if (!$productType || !$modelName) continue;

            // Track system sizes
            if ($pid === 1) $arInfo['ttl_system_size'] += (float)($p['system_size'] ?? 0);
            if ($pid === 3) {
                $arInfo['ttl_battery_size'] += (float)($p['system_size'] ?? 0);
                $existingBatCapacity += (float)($p['system_size'] ?? 0);
                $existingBatUsable   += (float)($p['system_size'] ?? 0);
            }

            // Call GD API to resolve brand_id using model name
            $brand = $this->productDetail($productType, $modelName);

            if ($brand['error'] === 'No') {
                $entry = ['brand_id' => $brand['brand_id'], 'qty' => $qty];
                if ($pid === 1) $entry['watts_per'] = $p['size'] ?? '';
                if ($pid === 3) $entry['vpp_capable'] = 'true';
                $arProducts[$pid][] = $entry;
            } else {
                $arErrors[] = "Not able to find {$productType} ({$modelName}) brand in Green Deal";
            }
        }

        if (!empty($arErrors)) {
            return ['error' => 'Yes', 'message' => implode('<br>', $arErrors)];
        }

        // Load installation detail custom fields
        $cfRows = $db->table('custom_field_values cfv')
            ->select('cf.id, cf.label, cfv.value')
            ->join('custom_fields cf', 'cf.id = cfv.field_id')
            ->where('cfv.module_key', 'installation_detail')
            ->where('cfv.record_id', $leadId)
            ->get()->getResultArray();

        $installFields = [];
        foreach ($cfRows as $cf) {
            $installFields[(int)$cf['id']] = $cf['value'] ?? '';
        }

        // Map custom field IDs: 1=Storeys, 3=Roof type, 6=Surface
        $storeys = ucfirst(strtolower($installFields[1] ?? ''));
        $roofType = ucfirst(strtolower($installFields[3] ?? ''));
        $surface = ucfirst(strtolower($installFields[6] ?? ''));

        // STC price from tbl_lead_stc_detail
        $stcRow = $db->table('tbl_lead_stc_detail')
            ->select('stc_price_we_get')
            ->where('lead_id', $leadId)
            ->where('stc_type', 'panel')
            ->get()->getRowArray();
        $arInfo['stc_price'] = $stcRow['stc_price_we_get'] ?? 0;

        // Parse addresses
        $address        = $this->getAddressComponents(trim(($arInfo['address'] ?? '') . ' ' . ($arInfo['suburb'] ?? '') . ' ' . ($arInfo['state'] ?? '') . ' ' . ($arInfo['postcode'] ?? '')));
        $installAddress = $this->getAddressComponents(trim(($arInfo['install_address'] ?? '') . ' ' . ($arInfo['install_suburb'] ?? '') . ' ' . ($arInfo['install_state'] ?? '') . ' ' . ($arInfo['install_postcode'] ?? '')));

        // Installer info
        $arInstaller = [];
        if (($arInfo['installer_id'] ?? 0) > 0) {
            $arInstaller = [
                'first_name'    => $arInfo['installer_first_name'] ?? '',
                'last_name'     => $arInfo['installer_last_name'] ?? '',
                'accreditation' => $arInfo['accreditation_no'] ?? '',
            ];
        }

        $payload = [
            'client_id'      => $this->clientId,
            'signature'      => $this->signature,
            'timestamp'      => $this->timestamp,
            'created_by'     => '',
            'trade_mode'     => 'Credit',
            'work_type'      => $this->workType((float)($arInfo['ttl_system_size'] ?? 0), (float)($arInfo['ttl_battery_size'] ?? 0)),
            'po_reference'   => $arInfo['lead_id'] . ' - ' . $arInfo['first_name'],
            'order_reference' => $arInfo['lead_id'] . ' - ' . $arInfo['first_name'],
            'gst'            => ($arInfo['system_type'] === 'Residential' ? 'false' : 'true'),
            'owner_address'  => [
                'owner_type'                    => ($arInfo['system_type'] === 'Residential' ? 'Individual' : 'Trustee'),
                'first_name'                    => $arInfo['first_name'],
                'last_name'                     => $arInfo['last_name'],
                'owner_type_name'               => ($arInfo['system_type'] === 'Commercial' ? ($arInfo['trading_as'] ?? '') : ''),
                'owner_representative_name'     => ($arInfo['system_type'] === 'Commercial' ? ($arInfo['business_name'] ?? '') : ''),
                'owner_representative_position' => ($arInfo['system_type'] === 'Commercial' ? 'NA' : ''),
                'unit_type'     => $address['unit_type'] ?? '',
                'unit_number'   => $address['unit_number'] ?? '',
                'street_number' => $address['street_number'] ?? '',
                'street_name'   => preg_replace('/[^a-zA-Z0-9 ]/', '', $address['street_name'] ?? ''),
                'street_type'   => $address['street_type'] ?? '',
                'suburb'        => $address['suburb'] ?? '',
                'state'         => $address['state'] ?? '',
                'post_code'     => $address['post_code'] ?? '',
                'address_type'  => $address['address_type'] ?? 'Physical',
                'phone'         => ($arInfo['mobile_no'] ?? '') ?: ($arInfo['phone_no'] ?? ''),
                'email'         => $arInfo['email'] ?? '',
                'is_owner_price_consistent' => true,
                'price_to_the_home_owner'   => 33,
                'home_owner_abn' => ($arInfo['system_type'] === 'Commercial' ? ($arInfo['abn'] ?? '') : ''),
            ],
            'install_address' => [
                'same_as_postal' => 'false',
                'property_type'  => $arInfo['system_type'] ?? 'Residential',
                'story'          => (strtolower($storeys) === 'single' ? 'Single story' : 'Multi story'),
                'nmi'            => $arInfo['nmi_no'] ?? '',
                'job_number'     => $arInfo['lead_id'] . ' - ' . $arInfo['first_name'],
                'unit_type'      => $installAddress['unit_type'] ?? '',
                'unit_number'    => $installAddress['unit_number'] ?? '',
                'street_number'  => $installAddress['street_number'] ?? '',
                'street_name'    => preg_replace('/[^a-zA-Z0-9 ]/', '', $installAddress['street_name'] ?? ''),
                'street_type'    => $installAddress['street_type'] ?? '',
                'suburb'         => $installAddress['suburb'] ?? '',
                'state'          => $installAddress['state'] ?? '',
                'post_code'      => $installAddress['post_code'] ?? '',
            ],
            'system' => [
                'installation_type'                     => $arInfo['installation_type'] ?? '',
                'connected_type'                        => $arInfo['connection_type'] ?? '',
                'is_battery'                            => ((float)($arInfo['ttl_battery_size'] ?? 0) > 0 ? 'true' : 'false'),
                'install_date'                          => $arInfo['scheduled_install_date'] ?? '',
                'install_on_building'                   => 'true',
                'additional_capacity_details'            => $arInfo['additional_capacity'] ?? '',
                'battery_inverter_integration_type'      => $arInfo['battery_integration_type'] ?? '',
                'battery_installation_type'              => $arInfo['battery_install_type'] ?? '',
                'battery_installation_location'          => $arInfo['battery_install_location'] ?? '',
                'existing_battery_capacity_kwh'          => $existingBatCapacity,
                'existing_battery_usable_capacity_kwh'   => $existingBatUsable,
                'panels'    => $arProducts[1] ?? [],
                'inverters' => $arProducts[2] ?? [],
                'batteries' => $arProducts[3] ?? [],
            ],
            'installer'   => $arInstaller,
            'designer'    => $arInstaller,
            'electrician' => [
                'first_name' => $arInfo['installer_first_name'] ?? '',
                'last_name'  => $arInfo['installer_last_name'] ?? '',
                'license'    => $arInfo['license_no'] ?? '',
            ],
        ];

        // Validate
        $errors = $this->validatePayload($payload);
        if (!empty($errors)) {
            return ['error' => 'Yes', 'message' => implode('<br>', $errors)];
        }

        // Determine create vs update
        $greenDealId = $arInfo['green_deal_id'] ?? '';
        $method = 'POST';
        $url    = $this->baseUrl . 'pvds.json';
        if ($greenDealId !== '') {
            $method = 'PUT';
            $url    = $this->baseUrl . 'pvds/' . $greenDealId . '.json';
        }

        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_CUSTOMREQUEST  => $method,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            ]);

            $response = curl_exec($ch);
            if (curl_errno($ch)) {
                throw new RuntimeException('cURL Error: ' . curl_error($ch));
            }
            curl_close($ch);

            $data = json_decode($response, true);
            if (!$data) {
                throw new RuntimeException('API returned empty response');
            }

            if (($data['code'] ?? '') == '200') {
                return [
                    'error'         => 'No',
                    'message'       => 'Job ' . ($greenDealId ? 'updated' : 'created') . ' successfully.',
                    'green_deal_id' => $data['response']['body']['gwtid'] ?? '',
                ];
            }

            return ['error' => 'Yes', 'message' => 'Error: ' . ($data['error'] ?? 'Unknown')];
        } catch (\Throwable $e) {
            log_message('error', 'Green Deal job failed: ' . $e->getMessage());
            return ['error' => 'Yes', 'message' => $e->getMessage()];
        }
    }

    protected function generateSignature(): void
    {
        date_default_timezone_set('Australia/Sydney');
        $this->timestamp = date('Y-m-d\TH:i:sP');
        $this->signature = md5('GD:' . $this->clientId . $this->timestamp . $this->clientSecret);
    }

    protected function productDetail(string $product, $modelId): array
    {
        $urls = [
            'Panel'    => $this->baseUrl . 'dictionaries/panel_brands.json',
            'Inverter' => $this->baseUrl . 'dictionaries/inverter_brands.json',
            'Battery'  => $this->baseUrl . 'dictionaries/battery_storages.json',
        ];

        if (!isset($urls[$product])) return ['error' => 'Yes', 'message' => 'Unknown product type'];

        $postdata = ['client_id' => $this->clientId, 'signature' => $this->signature, 'timestamp' => $this->timestamp, 'id' => $modelId];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $urls[$product], CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CUSTOMREQUEST => 'GET', CURLOPT_POSTFIELDS => json_encode($postdata),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        if (empty($data['response']['body'])) {
            return ['error' => 'Yes', 'message' => $product . ' model not found'];
        }

        return ['error' => 'No', 'brand_id' => $data['response']['body'][0]['brand_id'] ?? '', 'data' => $data['response']['body'][0]];
    }

    protected function workType(float $pvSize, float $btySize): string
    {
        $types = [];
        if ($pvSize > 0) $types[] = 'STC-PV';
        if ($btySize > 0) $types[] = 'STC-BATTERY';
        return implode(',', $types);
    }

    protected function leadInfo(int $leadId): ?array
    {
        $db = db_connect();
        return $db->table('leads l')
            ->select("l.id as lead_id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email, l.address, l.suburb, l.state, l.postcode,
                CONCAT_WS(' ', l.address, l.suburb, l.state, l.postcode) as complete_address,
                CONCAT_WS(' ', sl.install_address, sl.install_suburb, sl.install_state, sl.install_postcode) as complete_install_address,
                sl.install_address, sl.install_suburb, sl.install_state, sl.install_postcode,
                sl.system_type, sl.business_name, sl.abn, sl.trading_as, sl.nmi_no, sl.meter_no, sl.rebate_applied,
                sl.install_date, sl.scheduled_install_date, sl.installer_id, 
				sl.green_deal_ref, sl.installation_type, sl.connection_type, sl.additional_capacity, sl.battery_integration_type,
				sl.battery_install_type, sl.battery_install_location, sl.selected_system, 
                sl.connection_type, sl.additional_capacity,
                inf.first_name as installer_first_name, inf.last_name as installer_last_name, inf.accreditation_no, inf.license_no", false)
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id')
            ->join('tbl_installer inf', 'inf.id = sl.installer_id', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();
    }

    protected function getAddressComponents(string $address): array
    {
        // Simple address parsing — split into parts
        $parts = preg_split('/[\s,]+/', trim($address));
        return [
            'unit_type'     => '',
            'unit_number'   => '',
            'street_number' => $parts[0] ?? '',
            'street_name'   => implode(' ', array_slice($parts, 1, -3)),
            'street_type'   => '',
            'suburb'        => $parts[count($parts) - 3] ?? '',
            'state'         => $parts[count($parts) - 2] ?? '',
            'post_code'     => $parts[count($parts) - 1] ?? '',
            'address_type'  => 'Physical',
        ];
    }

    protected function validatePayload(array $p): array
    {
        $errors = [];
        if (empty($p['work_type'])) $errors[] = 'Work type missing (STC-PV, STC-BATTERY)';
        if (empty($p['owner_address']['owner_type'])) $errors[] = 'Owner type missing';
        if (empty($p['install_address']['property_type'])) $errors[] = 'Property type missing';
        if (empty($p['install_address']['nmi'])) $errors[] = 'NMI number missing';
        if (!empty($p['install_address']['nmi']) && strlen($p['install_address']['nmi']) < 10) $errors[] = 'NMI must be >= 10 digits';
        if (empty($p['system']['installation_type'])) $errors[] = 'Installation type missing';
        if (empty($p['system']['connection_type'])) $errors[] = 'Connected type missing';
        if (empty($p['system']['install_date'])) $errors[] = 'Scheduled install date missing';
        return $errors;
    }
}
