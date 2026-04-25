<?php

namespace Modules\Pylon\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Pylon\Models\PylonProjectModel;

class PylonPushController extends BaseController
{
    protected PylonProjectModel $projectModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->projectModel = new PylonProjectModel($this->db);
    }

    public function pushLead()
    {
        $leadId = (int) $this->request->getPost('lead_id');

        if (!$leadId) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'            => 'Yes',
                'errors'           => ['lead_id' => 'lead_id required'],
                'message'          => 'Validation failed',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $db   = db_connect();
        $lead = $db->table('leads')->where('id', $leadId)->get()->getRowArray();

        if (!$lead) {
            return $this->response->setStatusCode(404)->setJSON([
                'error'            => 'Yes',
                'errors'           => [],
                'message'          => 'Lead not found',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        // Check if lead already has a Pylon project
        $existing = $this->projectModel->where('lead_id', $leadId)
            ->where('push_direction', 'push')
            ->first();

        if ($existing && !empty($existing['pylon_project_id'])) {
            return $this->response->setJSON([
                'error'              => 'No',
                'errors'             => [],
                'message'            => 'Pylon project already exists for this lead.',
                'pylon_project_id'   => $existing['pylon_project_id'],
                'csrf_token_name'    => csrf_token(),
                'csrf_token_value'   => csrf_hash(),
            ]);
        }

        // Build JSON:API payload for POST /solar_projects
        $customerName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));

        $longitude = !empty($lead['longitude']) ? (float) $lead['longitude'] : null;
        $latitude  = !empty($lead['latitude'])  ? (float) $lead['latitude']  : null;

        // Geocode if coordinates are missing
        if ($longitude === null || $latitude === null) {
            $fullAddress = implode(', ', array_filter([
                $lead['address'] ?? '',
                $lead['suburb'] ?? '',
                ($lead['state'] ?? '') . ' ' . ($lead['postcode'] ?? ''),
                'Australia',
            ]));

            $geo = getGooglePlaceUrl($fullAddress);

            if (empty($geo['status']) || empty($geo['data']['lat']) || empty($geo['data']['lng'])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'error'            => 'Yes',
                    'errors'           => [],
                    'message'          => 'Could not geocode address. Please verify the address.',
                    'csrf_token_name'  => csrf_token(),
                    'csrf_token_value' => csrf_hash(),
                ]);
            }

            $longitude = (float) $geo['data']['lng'];
            $latitude  = (float) $geo['data']['lat'];

            // Store coordinates in leads table for future use
            $db->table('leads')->where('id', $leadId)->update([
                'longitude' => $longitude,
                'latitude'  => $latitude,
            ]);
        }

        // Build Pylon deep link URL
        $pylonParams = http_build_query(array_filter([
            'customer_name'    => $customerName,
            'customer_email'   => (string) ($lead['email'] ?? ''),
            'customer_phone'   => (string) ($lead['mobile_no'] ?: ($lead['phone_no'] ?? '')),
            'reference_number' => (string) ($lead['ref_no'] ?? $leadId),
        ]));

        $pylonUrl = "https://app.getpylon.com/map/at/{$latitude},{$longitude}"
            . ($pylonParams ? '?' . $pylonParams : '');

        // Store locally
        $this->projectModel->upsertByLead($leadId, [
            'project_name'     => $customerName,
            'customer_name'    => $customerName,
            'customer_email'   => $lead['email'] ?? null,
            'customer_phone'   => $lead['phone_no'] ?? null,
            'customer_mobile'  => $lead['mobile_no'] ?? null,
            'site_address'     => $lead['address'] ?? null,
            'site_latitude'    => $latitude,
            'site_longitude'   => $longitude,
            'push_direction'   => 'push',
            'synced_at'        => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'error'            => 'No',
            'errors'           => [],
            'message'          => 'Pylon job link generated successfully.',
            'pylon_url'        => $pylonUrl,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }
}
