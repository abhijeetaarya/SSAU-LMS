<?php

namespace App\Controllers;

use App\Services\LeadTransferService;

/**
 * Shared controller for cross-app lead transfers.
 * Accessible from both Solar and Heatpump contexts.
 */
class LeadTransferController extends BaseController
{
    /**
     * Transfer a lead from Solar to Heatpump.
     */
    public function solarToHeatpump()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.access')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No access to Heatpump'], 403);
        }

        $leadId = (int) $this->request->getPost('lead_id');
        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead ID'], 400);
        }

        $svc    = new LeadTransferService();
        $result = $svc->solarToHeatpump($leadId, (int) $this->ctx()['user_id']);

        return $this->jsonResponse([
            'error'       => $result['success'] ? 'No' : 'Yes',
            'message'     => $result['message'],
            'new_lead_id' => $result['new_lead_id'] ?? null,
        ]);
    }

    /**
     * Transfer a lead from Heatpump to Solar.
     */
    public function heatpumpToSolar()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId = (int) $this->request->getPost('lead_id');
        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead ID'], 400);
        }

        $svc    = new LeadTransferService();
        $result = $svc->heatpumpToSolar($leadId, (int) $this->ctx()['user_id']);

        return $this->jsonResponse([
            'error'       => $result['success'] ? 'No' : 'Yes',
            'message'     => $result['message'],
            'new_lead_id' => $result['new_lead_id'] ?? null,
        ]);
    }
}
