<?php

namespace App\Services;

use Config\BridgeSelect;
use RuntimeException;

class BridgeSelectService
{
    protected array $account = [];
    protected ?string $accountKey = null;
    protected string $googleApiKey;

    public function __construct()
    {
        $this->googleApiKey = config(BridgeSelect::class)->googleApiKey;
    }

    public function setAccount(string $accountKey): self
    {
        $row = db_connect()->table('integration_accounts')
            ->where('account_key', $accountKey)
            ->where('provider', 'bridgeselect')
            ->where('is_active', 1)
            ->get()->getRowArray();

        if (!$row) {
            throw new RuntimeException('Bridge Select account not found or inactive: ' . $accountKey);
        }

        $this->accountKey = $accountKey;
        $this->account    = json_decode($row['config_json'] ?? '{}', true) ?: [];
        $this->account['name'] = $row['account_name'];

        return $this;
    }

    public function createOrEditJobFromLead(int $leadId): array
    {
        $payload = $this->buildLeadPayload($leadId);
        return $this->createOrEditJob($payload);
    }

    public function createOrEditJob(string $encodedPayload): array
    {
        $checksum = hash('sha256', $encodedPayload . $this->account['salt']);
        $request  = json_encode(['data' => $encodedPayload, 'csum' => $checksum], JSON_UNESCAPED_SLASHES);
        $url      = rtrim($this->account['base_url'], '/') . '/' . $this->account['key'] . '/job/create-or-edit';

        return $this->postJson($url, $request);
    }

    public function buildLeadPayload(int $leadId): string
    {
        $db = db_connect();

        // Lead data
        $data = $db->table('leads l')
            ->select("l.id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email, sl.install_address, sl.install_suburb, sl.install_state, sl.install_postcode, sl.system_type, sl.abn, sl.trading_as, sl.nmi_no, sl.meter_no, sl.ele_distributor,
				sl.rebate_applied, sl.sale_date, sl.scheduled_install_date,
				sl.installer_id, sl.install_date, sl.scheduled_install_date, sl.installer_remark,
				sl.electrician_id, sl.visible_to_installer, sl.installation_type, sl.selected_system", false)
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (!$data) {
            throw new RuntimeException('Lead data not found for lead_id: ' . $leadId);
        }

        // Get selected system ID
        $selectedSystem = (int)($data['selected_system'] ?? 1);
        if ($selectedSystem <= 0) $selectedSystem = 1;

        // Load all products from the view for the selected system
        $products = $db->table('lead_product_detail')
            ->where('lead_id', $leadId)
            ->where('sid', $selectedSystem)
            ->get()->getResultArray();

        // Calculate system sizes and build product payloads
        $data['ttl_system_size']  = 0;
        $data['ttl_battery_size'] = 0;
        $pData = [];
        $iData = [];
        $bData = [];

        foreach ($products as $p) {
            $pid  = (int)$p['pid'];
            $bn   = str_replace(' ', '_', trim((string)($p['brand'] ?? '')));
            $mn   = str_replace(' ', '_', trim((string)($p['model'] ?? '')));
            $size = (string)($p['size'] ?? '');
            $qty  = (int)($p['product_no'] ?? 1);

            if ($pid === 1) {
                // Panel
                $data['ttl_system_size'] += (float)($p['system_size'] ?? 0);
                $pData[$bn] = [
                    'ms' => [$mn => [
                        'n'  => str_replace('_', '/', $mn),
                        'w'  => $size,
                        'rs' => ($bn === 'Leapton_Solar_Changshu_Co_Ltd' ? 'Sola Now Pty Ltd' : ''),
                        'np' => $qty,
                    ]],
                    'n' => str_replace('_', ' ', $bn),
                ];
            } elseif ($pid === 2) {
                // Inverter
                $iData[$bn] = [
                    'ms' => [$mn => [
                        'n'  => str_replace('_', '/', $mn),
                        'sr' => $mn,
                        'w'  => ((float)$size * 1000),
                        'np' => $qty,
                    ]],
                    'n' => str_replace('_', ' ', $bn),
                ];
            } elseif ($pid === 3) {
                // Battery
                $data['ttl_battery_size'] += (float)($p['system_size'] ?? 0);
                $bData[$bn] = [
                    'ms' => [$mn => [
                        'n'  => str_replace('_', '/', $mn),
                        'sr' => $mn,
                        'uc' => (float)($p['system_size'] ?? 0),
                        'nc' => (float)($p['system_size'] ?? 0),
                        'np' => $qty,
                        'u'  => $qty,
                        'bn' => str_replace('_', ' ', $bn),
                    ]],
                    'n' => str_replace('_', ' ', $bn),
                ];
            }
        }

        // Geocode address
        $fullAddress = trim(($data['install_address'] ?? '') . ', ' . ($data['install_suburb'] ?? '') . ' ' . ($data['install_state'] ?? '') . ' ' . ($data['install_postcode'] ?? ''));
        $gData = $this->geoAddress($fullAddress);
        if (!$gData) {
            throw new RuntimeException('Unable to geocode install address.');
        }

        $addressFields = $this->buildAddressFields($data, $gData);

        $targetDate    = !empty($data['scheduled_install_date']) ? $data['scheduled_install_date'] : date('Y-m-d');
        $deemingPeriod = (2030 - (int)date('Y', strtotime($targetDate))) + 1;

        // Installer accreditation
        $installerAccreditation = '';
        $iEmp = (int)($data['electrician_id'] ?? 0);
        $instId = (int)($data['installer_id'] ?? 0);
        $accField = $iEmp > 0 ? $iEmp : $instId;
        if ($accField > 0) {
            $row = $db->table('tbl_installer_field')->select('accreditation_no')->where('id', $accField)->get()->getRowArray();
            $installerAccreditation = $row['accreditation_no'] ?? '';
        }

        // STC price from tbl_lead_stc_detail
        $stcRow = $db->table('tbl_lead_stc_detail')
            ->select('stc_price_we_get')
            ->where('lead_id', $leadId)
            ->where('stc_type', 'panel')
            ->get()->getRowArray();
        $data['stc_price'] = $stcRow['stc_price_we_get'] ?? '';

        // Distributor name
        $distName = '';
        if (!empty($data['ele_distributor'])) {
            $row = $db->table('tbl_power_dis')->select('name')->where('id', (int)$data['ele_distributor'])->get()->getRowArray();
            $distName = $row['name'] ?? '';
        }

        $bsData = [
            'crmid' => $data['id'],
            'fn'    => $data['first_name'],
            'ln'    => $data['last_name'],
            'e'     => $data['email'],
            'id'    => !empty($data['install_date']) ? date('d/m/Y', strtotime($data['install_date'])) : '',
            'm'     => $data['mobile_no'],
            'ot'    => (($data['system_type'] ?? '') === 'Residential' ? 'Individual' : 'Trustee'),
            'p'     => $data['phone_no'],
            'orn'   => $data['trading_as'] ?? '',
            'cgst'  => (($data['system_type'] ?? '') === 'Residential' ? 0 : 1),
            'ie'    => $data['email'],
            'ifn'   => $data['first_name'],
            'iln'   => $data['last_name'],
            'im'    => $data['phone_no'],
            'iph'   => $data['mobile_no'],
            'nmi'   => $data['nmi_no'] ?? '',
            'mea'   => 'No',
            'pabn'  => (($data['system_type'] ?? '') === 'Commercial' ? ($data['abn'] ?? '') : ''),
            'rn'    => (($data['system_type'] ?? '') === 'Commercial' ? ($data['trading_as'] ?? '') : ''),
            'stcdp' => $this->convertNumber($deemingPeriod) . ' years',
            'sz'    => ($data['ttl_system_size'] * 1000),
            'installer' => $installerAccreditation,
            'jt'    => ($data['ttl_system_size'] > 0 ? 1 : 6),
            'mtrn'  => $data['meter_no'] ?? '',
            'dstbn' => $distName,
            'mfs'   => $pData,
            'ifs'   => $iData,
            'bfs'   => $bData,
            'fp'    => $data['stc_price'] ?? '',
            'smt'   => 'Building or structure',
            'ac'    => $data['installer_remark'] ?? '',
            'inst'  => $data['installation_type'] ?? 'New system',
            'esvic' => ((($data['install_state'] ?? '') === 'VIC') ? ((($data['rebate_applied'] ?? '') === 'Yes') ? 1 : 0) : 0),
            'ismd'  => 1,
        ] + $addressFields;

        return base64_encode(json_encode($bsData, JSON_UNESCAPED_SLASHES));
    }

    protected function postJson(string $url, string $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)],
            CURLOPT_USERAGENT      => $this->account['user_agent'] ?? 'Bridge Select',
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => (int)($this->account['timeout'] ?? 30),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $result    = curl_exec($ch);
        $httpCode  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($result === false || $curlError) {
            return ['error' => 'Yes', 'msg' => 'Curl error: ' . $curlError, 'bselectid' => ''];
        }

        $decoded = json_decode($result, true);
        if (!is_array($decoded)) {
            return ['error' => 'Yes', 'msg' => 'Invalid JSON response', 'bselectid' => ''];
        }

        if (!empty($decoded['Error'])) {
            return ['error' => 'Yes', 'msg' => $decoded['Error']['Description'] ?? 'Unknown error', 'bselectid' => ''];
        }

        return [
            'error'     => 'No',
            'msg'       => $decoded['Success']['Description'] ?? 'Success',
            'bselectid' => $decoded['Success']['Details']['bselectid'] ?? '',
            'raw'       => $decoded,
        ];
    }

    protected function geoAddress(string $address): ?array
    {
        if (empty($address) || empty($this->googleApiKey)) return null;

        $url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . rawurlencode($address) . '&sensor=false&key=' . $this->googleApiKey;

        $ch = curl_init();
        curl_setopt_array($ch, [CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_SSL_VERIFYPEER => true]);
        $result = curl_exec($ch);
        curl_close($ch);

        if (!$result) return null;
        $response = json_decode($result, true);
        if (($response['status'] ?? '') !== 'OK' || empty($response['results'][0])) return null;

        $res = $response['results'][0];
        $components = $res['address_components'] ?? [];

        $map = ['subpremise' => '', 'street_number' => '', 'route' => '', 'locality' => '', 'administrative_area_level_1' => '', 'postal_code' => ''];
        foreach ($components as $c) {
            foreach ($c['types'] ?? [] as $type) {
                if (array_key_exists($type, $map) && $map[$type] === '') {
                    $map[$type] = $c['short_name'] ?? '';
                }
            }
        }

        $routeParts = $this->parseStreetRoute($map['route']);

        return [
            'lat' => $res['geometry']['location']['lat'] ?? null,
            'lng' => $res['geometry']['location']['lng'] ?? null,
            'subpremise'    => $map['subpremise'],
            'street_number' => $map['street_number'],
            'street_name'   => $routeParts['street_name'],
            'street_type'   => $routeParts['street_type'],
            'suburb'        => $map['locality'],
            'state'         => $map['administrative_area_level_1'],
            'postcode'      => $map['postal_code'],
        ];
    }

    protected function parseStreetRoute(string $route): array
    {
        $route = trim($route);
        if ($route === '') return ['street_name' => '', 'street_type' => ''];

        $types = ['STREET'=>'ST','ST'=>'ST','ROAD'=>'RD','RD'=>'RD','AVENUE'=>'AVE','AVE'=>'AVE','BOULEVARD'=>'BLVD','DRIVE'=>'DR','DR'=>'DR','COURT'=>'CT','CT'=>'CT','PLACE'=>'PL','PL'=>'PL','LANE'=>'LN','LN'=>'LN','CRESCENT'=>'CRES','CRES'=>'CRES','PARADE'=>'PDE','PDE'=>'PDE','WAY'=>'WAY','TERRACE'=>'TCE','TCE'=>'TCE','CIRCUIT'=>'CCT','HIGHWAY'=>'HWY','HWY'=>'HWY','CLOSE'=>'CL','CL'=>'CL','GROVE'=>'GR','GR'=>'GR','RISE'=>'RISE','SQUARE'=>'SQ','SQ'=>'SQ'];
        $parts = preg_split('/\s+/', $route);
        $last  = strtoupper(end($parts));

        if (isset($types[$last])) {
            array_pop($parts);
            return ['street_name' => implode(' ', $parts), 'street_type' => $types[$last]];
        }
        return ['street_name' => $route, 'street_type' => ''];
    }

    protected function buildAddressFields(array $lead, array $geo): array
    {
        $un = $geo['subpremise'] ?? '';
        $ul = $un ? 'UNIT' : '';
        $sn = $geo['street_number'] ?? '';
        $sname = $geo['street_name'] ?? '';
        $stype = strtoupper($geo['street_type'] ?? '');
        $sb = $geo['suburb'] ?? '';
        $st = $geo['state'] ?? '';
        $pc = $geo['postcode'] ?? '';
        $lat = $geo['lat'];
        $lng = $geo['lng'];
        $short = trim($sn . ' ' . $sname);

        return [
            'at'=>'Physical Address','ipa'=>$short,'istp'=>$stype,'ilat'=>$lat,'ist'=>$st,'ilng'=>$lng,'ipc'=>$pc,'ipra'=>$sname,'isb'=>$sb,'istn'=>$sn,'iunt'=>$ul,'iuntn'=>$un,
            'lat'=>$lat,'lng'=>$lng,'pa'=>$short,'pc'=>$pc,'pra'=>$sname,'pt'=>$lead['system_type']??'Residential','sb'=>$sb,'st'=>$st,'stn'=>$sn,'stp'=>$stype,'unt'=>$ul,'untn'=>$un,
        ];
    }

    protected function convertNumber(int $num): string
    {
        $words = ['','one','two','three','four','five','six','seven','eight','nine','ten','eleven','twelve','thirteen','fourteen','fifteen'];
        return $words[$num] ?? (string)$num;
    }
}
