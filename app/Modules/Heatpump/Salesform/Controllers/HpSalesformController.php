<?php

namespace Modules\Heatpump\Salesform\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Salesform\Models\HpSalesformModel;
use Modules\Heatpump\Salesform\Services\HpMarginService;
use Modules\Heatpump\Leads\Services\HpLeadOptionsService;

class HpSalesformController extends HpBaseController
{
    protected HpSalesformModel $sfModel;
    protected HpLeadOptionsService $opt;

    /**
     * Section definitions — order, labels, and permission requirements.
     * Access levels: 0 = hidden, 1 = read-only, 2 = read-write
     */
    protected array $sectionOrder = [
        'customer_detail'       => ['label' => 'Customer Detail',       'icon' => 'fas fa-user'],
        'system_specification'  => ['label' => 'System Specification',  'icon' => 'fas fa-cogs'],
        'installation_detail'   => ['label' => 'Installation Detail',   'icon' => 'fas fa-tools'],
        'stc_veec_detail'       => ['label' => 'STC & VEEC Detail',     'icon' => 'fas fa-certificate'],
        'payment_detail'        => ['label' => 'Payment Detail',        'icon' => 'fas fa-credit-card'],
        'product_invoice'       => ['label' => 'Product Invoices',      'icon' => 'fas fa-file-invoice'],
        'company_margin'        => ['label' => 'Company Margin',        'icon' => 'fas fa-chart-pie'],
        'salesrep_commission'   => ['label' => 'Sales Rep Commission',  'icon' => 'fas fa-hand-holding-usd'],
        'tasks'                 => ['label' => 'Tasks',                 'icon' => 'fas fa-tasks'],
        'comments'              => ['label' => 'Comments',              'icon' => 'fas fa-comments'],
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->sfModel = new HpSalesformModel();
        $this->opt     = new HpLeadOptionsService();
    }

    /**
     * Main salesform page — loads section skeletons, AJAX fills them.
     */
    public function index(int $leadId)
    {
        $ctx  = $this->ctx();
        $lead = $this->sfModel->lead_information($leadId);

        if (! $lead) {
            return redirect()->to(base_url('hp/leads'))->with('error', 'Lead not found.');
        }

        $role = $ctx['group_name'] ?? '';

        // Build section permissions based on role
        $sections = [];
        foreach ($this->sectionOrder as $key => $meta) {
            $level = $this->sectionAccessLevel($key, $role, $lead);
            if ($level < 1) continue;

            $sections[$key] = array_merge($meta, [
                'level'    => $level,
                'canEdit'  => ($level === 2),
                'canRead'  => ($level >= 1),
            ]);
        }

        $this->data['lead']       = $lead;
        $this->data['leadId']     = $leadId;
        $this->data['sections']   = $sections;
        $this->data['role']       = $role;

        return view('Modules\Heatpump\Salesform\Views\salesform', $this->data);
    }

    /**
     * AJAX: Load a single section's HTML.
     */
    public function section(int $leadId, string $sectionKey)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! isset($this->sectionOrder[$sectionKey])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Unknown section'], 404);
        }

        $ctx  = $this->ctx();
        $role = $ctx['group_name'] ?? '';
        $lead = $this->sfModel->lead_information($leadId);

        if (! $lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found'], 404);
        }

        $level = $this->sectionAccessLevel($sectionKey, $role, $lead);
        if ($level < 1) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $canEdit = ($level === 2);
        $data    = $this->loadSectionData($leadId, $sectionKey, $lead, $ctx);

        $data['lead']     = $lead;
        $data['leadId']   = $leadId;
        $data['canEdit']  = $canEdit;
        $data['role']     = $role;

        $html = view("Modules\\Heatpump\\Salesform\\Views\\sections\\{$sectionKey}", $data);

        return $this->jsonResponse(['error' => 'No', 'html' => $html]);
    }

    /**
     * Save main form fields (customer detail, system spec, installation).
     */
    public function save()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $leadId  = (int) $this->request->getPost('lead_id');
        $section = $this->request->getPost('section');

        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead ID'], 400);
        }

        $lead = $this->sfModel->find($leadId);
        if (! $lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found'], 404);
        }

        $updateData = $this->extractSectionFields($section);

        if (! empty($updateData)) {
            $this->sfModel->update($leadId, $updateData);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Saved successfully.']);
    }

    /**
     * AJAX: Update a single field on the lead.
     */
    public function updateField()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $leadId = (int) $this->request->getPost('lead_id');
        $field  = $this->request->getPost('field');
        $value  = $this->request->getPost('value');

        if ($leadId <= 0 || ! $field) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request'], 400);
        }

        // Only allow updating fields in the allowedFields list
        $allowed = $this->sfModel->allowedFields ?? [];
        if (! empty($allowed) && ! in_array($field, $allowed, true)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Field not allowed'], 400);
        }

        $this->sfModel->update($leadId, [$field => $value]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Updated.']);
    }

    /**
     * Determine access level for a section based on role.
     *
     * @return int 0=hidden, 1=read-only, 2=read-write
     */
    protected function sectionAccessLevel(string $key, string $role, array $lead): int
    {
        $isSale = ($lead['feedback'] === 'Close' && (int) $lead['output'] === 1 && (int) $lead['reason'] === 15);

        // Admin roles get full write access to all sections
        if (in_array($role, ['superadmin', 'manager'])) {
            return 2;
        }

        // Account/staff roles
        if (in_array($role, ['admin', 'account'])) {
            if (in_array($key, ['company_margin', 'salesrep_commission'])) return 0;
            return 2;
        }

        // Sales rep
        if ($role === 'salesrep') {
            if (in_array($key, ['company_margin', 'salesrep_commission', 'product_invoice'])) return 0;
            if (in_array($key, ['payment_detail']) && ! $isSale) return 0;
            return $lead['feedback'] === 'Open' ? 2 : 1;
        }

        // Post-installer
        if ($role === 'post_installer') {
            if (in_array($key, ['customer_detail', 'system_specification'])) return 1;
            if (in_array($key, ['installation_detail', 'tasks', 'comments'])) return 2;
            return 0;
        }

        // Vendor
        if ($role === 'vendor') {
            if (in_array($key, ['company_margin', 'salesrep_commission'])) return 0;
            return 1;
        }

        return 0;
    }

    /**
     * Load section-specific data.
     */
    protected function loadSectionData(int $leadId, string $key, array $lead, array $ctx): array
    {
        $data = [];

        switch ($key) {
            case 'customer_detail':
                $data['states']          = $this->opt->states();
                $data['leadSources']     = $this->opt->leadSources();
                $data['businessTypes']   = $this->opt->businessTypes();
                $data['currentStatuses'] = $this->opt->currentStatuses();
                break;

            case 'system_specification':
                $data['products'] = $this->sfModel->product_types();
                break;

            case 'installation_detail':
                $data['plumbers']     = $this->opt->plumbers();
                $data['electricians'] = $this->opt->electricians();
                $data['caseStatuses'] = $this->opt->caseStatuses();
                break;

            case 'stc_veec_detail':
                // No extra data needed, all on the lead
                break;

            case 'payment_detail':
                $data['paymentSummary'] = $this->sfModel->payment_summary($leadId);
                $data['payments']       = $this->sfModel->payment_list($leadId);
                $data['extras']         = $this->sfModel->extras_list($leadId);
                $data['discounts']      = $this->sfModel->discount_list($leadId);
                break;

            case 'product_invoice':
                $data['invoices'] = $this->sfModel->invoice_list($leadId);
                break;

            case 'company_margin':
                $marginSvc     = new HpMarginService();
                $data['margin'] = $marginSvc->calculate($leadId);
                break;

            case 'salesrep_commission':
                $data['commissions'] = $this->sfModel->commission_list($leadId);
                break;

            case 'tasks':
                $data['leadTasks']      = $this->sfModel->task_list($leadId);
                $data['availableTasks'] = $this->sfModel->available_tasks();
                break;

            case 'comments':
                $data['remarks'] = $this->sfModel->remarks_list($leadId);
                break;
        }

        return $data;
    }

    /**
     * Extract updateable fields from POST based on section.
     */
    protected function extractSectionFields(?string $section): array
    {
        $post = $this->request->getPost();
        $data = [];

        $sectionFields = [
            'customer_detail' => [
                'first_name', 'last_name', 'phone_no', 'mobile_no', 'email',
                'address', 'suburb', 'state', 'postcode',
                'lead_source', 'business_type', 'current_status',
                'interaction_type', 'interaction_date', 'interaction_time',
            ],
            'system_specification' => [
                'pid', 'pbid', 'psid', 'pmid', 'quantity',
                'total_due', 'solar_vic_rebate', 'total_stc_amount', 'total_veec_amount',
            ],
            'installation_detail' => [
                'plumber', 'electrician', 'case_status',
                'plumber_scheduled_date', 'plumber_install_date',
                'electrician_scheduled_date', 'electrician_install_date',
                'approved_by_customer', 'approved_on',
            ],
            'stc_veec_detail' => [
                'total_stc_amount', 'total_veec_amount',
            ],
            'payment_settings' => [
                'finance_applied', 'financed_amt',
                'rebate_applied', 'rebate_expiry_date', 'solar_vic_id',
                'solarvic_status', 'date_uploaded',
            ],
        ];

        $fields = $sectionFields[$section] ?? [];

        foreach ($fields as $f) {
            if (array_key_exists($f, $post)) {
                $data[$f] = $post[$f] === '' ? null : $post[$f];
            }
        }

        return $data;
    }
}
