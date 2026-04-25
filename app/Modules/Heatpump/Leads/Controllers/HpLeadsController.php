<?php

namespace Modules\Heatpump\Leads\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Leads\Models\HpLeadModel;
use Modules\Heatpump\Leads\Services\HpLeadOptionsService;

class HpLeadsController extends HpBaseController
{
    protected HpLeadModel $leadModel;
    protected HpLeadOptionsService $opt;

    protected array $aclMap = [
        'index'  => 'heatpump.leads.view',
        'create' => 'heatpump.leads.create',
        'edit'   => 'heatpump.leads.edit',
        'delete' => 'heatpump.leads.delete',
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->leadModel = new HpLeadModel();
        $this->opt       = new HpLeadOptionsService();
    }

    /**
     * Main leads list view (all_leads or sales_leads based on segment).
     */
    public function index($segment = null)
    {
        $ctx    = $this->ctx();
        $userId = (int) $ctx['user_id'];

        $this->data['arCaseStatus'] = $this->opt->caseStatuses();

        $phptojs = [];
        $phptojs['arReasons'] = $this->opt->outputReasons();

        if ($segment !== null && $segment !== '') {
            $this->data['list_key'] = 'sales_leads';
            $phptojs['list_key']    = 'sales_leads';
        } else {
            $this->data['list_key'] = 'all_leads';
            $phptojs['list_key']    = 'all_leads';
        }

        // HP-specific URL bases for the view JS
        $this->data['dtBaseUrl']   = 'hp/leads-saved-view';
        $this->data['leadsBaseUrl'] = 'hp/leads';
        $this->data['salesformBaseUrl'] = 'hp/salesform';

        $this->data['phptojs'] = $this->phptojs->put($phptojs);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('Modules\Heatpump\Leads\Views\leads_list', $this->data);
    }

    /**
     * Lead form (create / edit) — loaded via AJAX offcanvas.
     */
    public function lead_form()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $ctx    = $this->ctx();
        $action = $this->request->getPost('action') ?? 'Add';
        $leadId = (int) ($this->request->getPost('lead_id') ?? 0);

        $lead = [];
        if ($action === 'Edit' && $leadId > 0) {
            $lead = $this->leadModel->lead_info($leadId);
            if (! $lead) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found'], 404);
            }
        }

        $data = [
            'action'          => $action,
            'lead'            => $lead,
            'vendors'         => $this->opt->vendors($ctx),
            'agents'          => $this->opt->agents($ctx),
            'salesReps'       => $this->opt->salesReps($ctx),
            'leadSources'     => $this->opt->leadSources(),
            'leadSubSources'  => [],
            'leadTypes'       => $this->opt->leadTypes(),
            'states'          => $this->opt->states(),
            'titles'          => $this->opt->titles(),
        ];

        return view('Modules\Heatpump\Leads\Views\lead_form', $data);
    }

    /**
     * Save (create or update) a lead.
     */
    public function save()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $ctx    = $this->ctx();
        $leadId = (int) ($this->request->getPost('id') ?? 0);
        $isEdit = $leadId > 0;

        $rules = [
            'first_name' => 'required|max_length[100]',
            'last_name'  => 'permit_empty|max_length[100]',
            'phone_no'   => 'required|max_length[30]',
            'email'      => 'permit_empty|valid_email|max_length[255]',
            'state'      => 'permit_empty|max_length[20]',
            'postcode'   => 'permit_empty|max_length[10]',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonResponse([
                'error'  => 'Yes',
                'errors' => $this->validator->getErrors(),
            ], 422);
        }

        $data = [
            'title'            => $this->request->getPost('title') ?: null,
            'first_name'       => $this->request->getPost('first_name'),
            'last_name'        => $this->request->getPost('last_name'),
            'phone_no'         => $this->request->getPost('phone_no'),
            'mobile_no'        => $this->request->getPost('mobile_no'),
            'email'            => $this->request->getPost('email'),
            'address'          => $this->request->getPost('address'),
            'suburb'           => $this->request->getPost('suburb'),
            'state'            => $this->request->getPost('state'),
            'postcode'         => $this->request->getPost('postcode'),
            'lead_source'      => $this->request->getPost('lead_source') ?: null,
            'lead_sub_source'  => $this->request->getPost('lead_sub_source') ?: null,
            'lead_cat'         => $this->request->getPost('lead_cat') ?: null,
            'lead_appointment' => $this->request->getPost('lead_appointment') ?: 'Lead',
            'interaction_date' => $this->request->getPost('interaction_date') ?: null,
            'interaction_time' => $this->request->getPost('interaction_time') ?: null,
        ];

        // Only admin/manager can set these fields
        $role = $ctx['group_name'] ?? '';
        if (in_array($role, ['superadmin', 'manager'])) {
            $data['vendor_id']    = $this->request->getPost('vendor_id') ?: null;
            $data['rep_id']       = $this->request->getPost('rep_id') ?: null;
            $data['sales_rep_id'] = $this->request->getPost('sales_rep_id') ?: null;
        }

        if ($isEdit) {
            if (! auth()->user()->can('heatpump.leads.edit')) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
            }
            $this->leadModel->update($leadId, $data);
            $msg = 'Lead updated successfully.';
        } else {
            if (! auth()->user()->can('heatpump.leads.create')) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
            }
            $data['feedback']    = 'Open';
            $data['create_date'] = date('Y-m-d H:i:s');
            $data['created_by']  = $ctx['user_id'];

            if (! in_array($role, ['superadmin', 'manager'])) {
                $data['vendor_id'] = $ctx['vendor_id'] ?? null;
                $data['rep_id']    = $ctx['user_id'];
            }

            $leadId = $this->leadModel->insert($data);
            $msg = 'Lead created successfully.';
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => $msg,
            'lead_id' => $leadId,
        ]);
    }

    /**
     * Delete a lead.
     */
    public function delete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.leads.delete')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $leadId = (int) $this->request->getPost('lead_id');
        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead ID'], 400);
        }

        $this->leadModel->delete($leadId);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Lead deleted successfully.']);
    }

    /**
     * Check for duplicate leads (AJAX).
     */
    public function duplicate_leads()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId = (int) $this->request->getPost('lead_id');
        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead ID'], 400);
        }

        $duplicates = $this->leadModel->duplicate_lead($leadId, 'list');

        return $this->jsonResponse([
            'error'      => 'No',
            'count'      => count($duplicates),
            'duplicates' => $duplicates,
        ]);
    }

    /**
     * Open Google Maps for a lead address.
     */
    public function open_gmap($lead_id = null)
    {
        if (empty($lead_id) || ! is_numeric($lead_id)) {
            return redirect()->back()->with('error', 'Invalid lead ID.');
        }

        $arInfo = $this->leadModel->find((int) $lead_id);

        if (empty($arInfo)) {
            return redirect()->back()->with('error', 'Lead not found.');
        }

        $completeAddress = trim(implode(' ', array_filter([
            $arInfo['address']  ?? '',
            $arInfo['suburb']   ?? '',
            $arInfo['state']    ?? '',
            $arInfo['postcode'] ?? '',
        ])));

        if ($completeAddress === '') {
            return redirect()->back()->with('error', 'Address not available.');
        }

        return redirect()->to(
            'https://www.google.com/maps/search/?api=1&query=' . urlencode($completeAddress)
        );
    }

    /**
     * AJAX: Get sub-sources for a lead source.
     */
    public function subSources(int $sourceId)
    {
        return $this->response->setJSON([
            'subsources' => $this->opt->leadSubSources($sourceId),
        ]);
    }

    /**
     * AJAX: Get agents for a vendor.
     */
    public function agentsByVendor()
    {
        $ctx      = $this->ctx();
        $vendorId = (int) $this->request->getGet('vendor_id');
        return $this->response->setJSON([
            'agents' => $this->opt->agents($ctx, $vendorId ?: null),
        ]);
    }
}
