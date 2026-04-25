<?php

namespace Modules\BoiLeads\Controllers;

use App\Controllers\BaseController;
use Modules\BoiLeads\Models\BoiFollowUpModel;
use Modules\BoiLeads\Models\BoiLeadsModel;
use Modules\Salesform\Models\PaymentModel;

class BoiLeadsController extends BaseController
{
    protected BoiLeadsModel $boiModel;
    protected BoiFollowUpModel $followUpModel;

    protected array $allowedRoles = ['superadmin', 'manager', 'admin', 'account'];

    public function __construct()
    {
        $this->boiModel      = new BoiLeadsModel();
        $this->followUpModel = new BoiFollowUpModel();
    }

    public function index()
    {
        $ctx = $this->ctx();

        return view('\Modules\BoiLeads\Views\index', array_merge($this->data, [
            'title'             => 'BOI Leads',
            'sub_title'         => 'Balance pending leads',
            'user_group'        => $ctx['group_name'],
            'salesRepOptions'   => $this->boiModel->getSalesRepOptions(),
            'caseStatusOptions' => $this->boiModel->getCaseStatusOptions(),
            'boiWorkflowOptions'=> $this->boiModel->getBoiWorkflowOptions(),
        ]));
    }

    public function datatable()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $post   = $this->request->getPost();
        $result = $this->boiModel->getDatatableList($post);

        $data  = [];
        $start = (int) ($post['start'] ?? 0);

        foreach ($result['rows'] as $i => $row) {
            $sub   = [];
            $sub[] = '<label class="select-all-checkbox"><input type="checkbox" class="boi-row-select" value="' . (int) $row['lead_id'] . '"><span></span></label>';
            $sub[] = $i + 1 + $start;
            $workflowStatus = (string) ($row['boi_workflow_status'] ?? '');
            $chaseDate = trim((string) ($row['boi_follow_date'] ?? ''));
            $hasChase  = $chaseDate !== '' && $chaseDate !== '0000-00-00';
            $isResolved = $workflowStatus === BoiLeadsModel::WORKFLOW_RESOLVED;
            $isEscalated = $workflowStatus === BoiLeadsModel::WORKFLOW_ESCALATED;

            $actions = [
                [
                    'key'   => 'chase',
                    'label' => $hasChase ? 'Update Chase' : 'Add Chase',
                ],
                [
                    'key'   => 'payment',
                    'label' => 'Open Payment Detail',
                ],
                [
                    'key'   => 'remark',
                    'label' => 'Add Remark',
                ],
            ];

            if ($isResolved || $isEscalated) {
                $actions[] = [
                    'key'   => 'reopen',
                    'label' => 'Reopen',
                ];
            } else {
                $actions[] = [
                    'key'   => 'resolve',
                    'label' => 'Mark Resolved',
                ];
                $actions[] = [
                    'key'    => 'escalate',
                    'label'  => 'Mark Escalated',
                    'danger' => true,
                ];
            }

            $actions[] = [
                'key'   => 'open_lead',
                'label' => 'Open Lead',
            ];

            $menuTrigger = '<button type="button" class="lead-menu-btn boi-menu-btn"'
                . ' data-id="' . (int) $row['lead_id'] . '"'
                . ' data-reminder-date="' . esc($chaseDate) . '"'
                . ' data-open-url="' . esc(site_url('salesform/' . $row['lead_id'])) . '"'
                . ' data-actions="' . esc(rawurlencode(json_encode($actions))) . '"'
                . ' title="Lead actions">'
                . '<i class="fa-solid fa-ellipsis-vertical"></i>'
                . '</button>';
            $sub[] = '<div class="boi-actions boi-actions--menu">' . $menuTrigger . '</div>';

            $sub[] = (int) $row['lead_id'];

            $sub[] = esc(ucwords(strtolower(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')))));

            $phone       = esc($row['phone_no'] ?? '');
            $mobile      = esc($row['mobile_no'] ?? '');
            $contactHtml = '<div class="boi-contact">';
            if ($phone) {
                $contactHtml .= $phone;
            }
            if ($mobile) {
                $contactHtml .= '<small>' . $mobile . '</small>';
            }
            if (!$phone && !$mobile) {
                $contactHtml .= '<span class="text-muted">-</span>';
            }
            $contactHtml .= '</div>';
            $sub[] = $contactHtml;

            $sub[] = esc(trim(($row['address'] ?? '') . ' ' . ($row['suburb'] ?? '') . ' ' . ($row['state'] ?? '') . ' ' . ($row['postcode'] ?? '')));
            $sub[] = esc(ucwords(strtolower($row['sales_rep'] ?? '-')));
            $sub[] = date_display($row['sale_date'] ?? '');

            $sysSize = $row['system_size'] ?? '';
            $sub[] = $sysSize ? esc($sysSize) . ' <span class="text-muted small">kW</span>' : '-';

            $sysCost = (float) ($row['system_cost'] ?? 0);
            $selectedSystem = (int) ($row['selected_system'] ?? 0);
            $costHtml = '<div class="boi-cost-stack">';
            $costHtml .= '<span class="boi-cost-value">' . ($sysCost > 0 ? '$ ' . number_format($sysCost) : '-') . '</span>';
            $costHtml .= '<div class="boi-cost-actions">';
            if ($selectedSystem > 0) {
                $costHtml .= '<button type="button" class="boi-inline-link js-boi-pricing-detail" data-id="' . (int) $row['lead_id'] . '" data-sid="' . $selectedSystem . '">'
                    . '<i class="fa-solid fa-calculator"></i> Pricing</button>';
            }
            $costHtml .= '<button type="button" class="boi-inline-link js-boi-payment-detail" data-id="' . (int) $row['lead_id'] . '">'
                . '<i class="fa-solid fa-wallet"></i> Payment</button>';
            $costHtml .= '</div></div>';
            $sub[] = $costHtml;

            $sub[] = !empty($row['install_date']) ? date_display($row['install_date']) : '-';

            $statusText = ucwords(strtolower($row['case_status'] ?? '-'));
            $sub[] = '<div class="boi-status-stack">'
                . '<span class="boi-status boi-status--workflow boi-status--' . esc($workflowStatus) . '">' . esc($this->prettyWorkflowStatus($workflowStatus)) . '</span>'
                . '<span class="boi-status boi-status--case">' . esc($statusText) . '</span>'
                . '</div>';

            $balance         = (float) ($row['balance_amount'] ?? 0);
            $balClass        = $balance > 0 ? 'negative' : 'positive';
            $customerBalance = max((float) ($row['customer_balance'] ?? 0), 0);
            $financeBalance  = max((float) ($row['finance_balance'] ?? 0), 0);
            $rebateBalance   = max((float) ($row['rebate_balance'] ?? 0), 0);
            $balanceHints    = [];

            if ($customerBalance > 0) {
                $balanceHints[] = '<span class="boi-balance-hint boi-balance-hint--customer">Customer $ ' . number_format($customerBalance) . '</span>';
            }
            if ($financeBalance > 0) {
                $balanceHints[] = '<span class="boi-balance-hint boi-balance-hint--finance">Finance $ ' . number_format($financeBalance) . '</span>';
            }
            if ($rebateBalance > 0) {
                $balanceHints[] = '<span class="boi-balance-hint boi-balance-hint--rebate">Rebate $ ' . number_format($rebateBalance) . '</span>';
            }

            $balanceHtml = '<div class="boi-balance-stack">';
            $balanceHtml .= '<span class="boi-balance ' . $balClass . '">$ ' . number_format(abs($balance)) . '</span>';
            if (!empty($balanceHints)) {
                $balanceHtml .= '<div class="boi-balance-hints">' . implode('', $balanceHints) . '</div>';
            }
            $balanceHtml .= '<div class="boi-balance-actions">'
                . '<button type="button" class="boi-inline-link boi-inline-link--add js-boi-add-payment" data-id="' . (int) $row['lead_id'] . '">'
                . '<i class="fa-solid fa-plus"></i> Add Payment</button>'
                . '</div>';
            $balanceHtml .= '</div>';
            $sub[] = $balanceHtml;

            $sub[] = $this->renderChaseMeta($row);

            $data[] = $sub;
        }

        return $this->response->setJSON([
            'draw'                  => (int) ($post['draw'] ?? 1),
            'recordsTotal'          => $result['records_total'],
            'recordsFiltered'       => $result['records_filtered'],
            'data'                  => $data,
            'ttl_lead'              => $result['ttl_lead'],
            'balance'               => '$ ' . number_format((float) $result['balance']),
            'summary'               => $result['summary'],
            'high_balance_threshold'=> $result['high_balance_threshold'],
            csrf_token()            => csrf_hash(),
        ]);
    }

    private function prettyWorkflowStatus(string $status): string
    {
        return match ($status) {
            BoiLeadsModel::WORKFLOW_PENDING => 'Pending Chase',
            BoiLeadsModel::WORKFLOW_CUSTOMER => 'Awaiting Customer',
            BoiLeadsModel::WORKFLOW_FINANCE => 'Awaiting Finance',
            BoiLeadsModel::WORKFLOW_REBATE => 'Awaiting Rebate',
            BoiLeadsModel::WORKFLOW_ESCALATED => 'Escalated',
            BoiLeadsModel::WORKFLOW_RESOLVED => 'Resolved',
            default => 'Active',
        };
    }

    private function renderChaseMeta(array $row): string
    {
        $chaseDate    = trim((string) ($row['boi_follow_date'] ?? ''));
        $chaseRemarks = trim((string) ($row['boi_follow_remarks'] ?? ''));
        $chaseBy      = trim((string) ($row['boi_follow_by_name'] ?? ''));
        $chaseHtml    = '<div class="boi-chase-meta">';

        if ($chaseDate !== '' && $chaseDate !== '0000-00-00') {
            $todayTs = strtotime(date('Y-m-d'));
            $chaseTs = strtotime($chaseDate);
            $dayDiff = (int) floor(($chaseTs - $todayTs) / 86400);

            if ($dayDiff < 0) {
                $badgeClass = 'boi-chase-badge--overdue';
                $badgeLabel = 'Overdue ' . abs($dayDiff) . 'd';
            } elseif ($dayDiff === 0) {
                $badgeClass = 'boi-chase-badge--today';
                $badgeLabel = 'Due Today';
            } else {
                $badgeClass = 'boi-chase-badge--upcoming';
                $badgeLabel = 'Due in ' . $dayDiff . 'd';
            }

            $chaseHtml .= '<span class="boi-chase-badge ' . $badgeClass . '">' . esc($badgeLabel) . '</span>';
            $chaseHtml .= '<div class="boi-chase-date">' . date_display($chaseDate) . '</div>';
        } else {
            $chaseHtml .= '<span class="boi-chase-badge boi-chase-badge--empty">No chase set</span>';
        }

        if ($chaseBy !== '') {
            $chaseHtml .= '<div class="boi-chase-sub">By ' . esc($chaseBy) . '</div>';
        }
        if ($chaseRemarks !== '') {
            $preview = function_exists('mb_strimwidth') ? mb_strimwidth($chaseRemarks, 0, 64, '...') : (strlen($chaseRemarks) > 64 ? substr($chaseRemarks, 0, 61) . '...' : $chaseRemarks);
            $chaseHtml .= '<div class="boi-chase-remark">' . esc($preview) . '</div>';
        }

        $chaseHtml .= '</div>';

        return $chaseHtml;
    }

    public function getLeadData(int $leadId)
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $leadInfo     = $this->boiModel->getLeadBalanceData($leadId);
        $paymentModel = new PaymentModel();
        $payment      = $paymentModel->payment_detail($leadId);
        $followup     = $this->followUpModel->getByLeadId($leadId);

        return view('\Modules\BoiLeads\Views\partial\balance_modal', [
            'result'   => $leadInfo,
            'payment'  => $payment,
            'followup' => $followup,
        ]);
    }

    public function addReminder()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $ctx          = $this->ctx();
        $leadId       = (int) $this->request->getPost('lead_id');
        $reminderDate = trim($this->request->getPost('reminder_date') ?? '');
        $remarks      = trim($this->request->getPost('remarks') ?? '');

        if ($leadId <= 0 || $reminderDate === '' || $remarks === '') {
            return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Date and comment required.']);
        }

        $ok = $this->followUpModel->addReminder($leadId, $reminderDate, $remarks, $ctx['user_id']);

        if ($ok) {
            return $this->jsonResponse(['error' => 'No', 'msg' => 'Added successfully.']);
        }

        return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Something went wrong.']);
    }

    public function addRemark()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $ctx     = $this->ctx();
        $leadId  = (int) $this->request->getPost('lead_id');
        $remarks = trim((string) $this->request->getPost('remarks'));

        if ($leadId <= 0 || $remarks === '') {
            return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Remark is required.']);
        }

        if ($this->followUpModel->addRemarkOnly($leadId, $remarks, $ctx['user_id'])) {
            return $this->jsonResponse(['error' => 'No', 'msg' => 'Remark added successfully.']);
        }

        return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Something went wrong.']);
    }

    public function markResolved()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $ctx     = $this->ctx();
        $leadId  = (int) $this->request->getPost('lead_id');
        $remarks = trim((string) $this->request->getPost('remarks'));

        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Invalid lead ID.']);
        }

        if ($this->followUpModel->markResolved($leadId, $remarks, $ctx['user_id'])) {
            return $this->jsonResponse(['error' => 'No', 'msg' => 'Lead removed from active BOI queue.']);
        }

        return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Something went wrong.']);
    }

    public function markEscalated()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $ctx     = $this->ctx();
        $leadId  = (int) $this->request->getPost('lead_id');
        $remarks = trim((string) $this->request->getPost('remarks'));

        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Invalid lead ID.']);
        }

        if ($this->followUpModel->markEscalated($leadId, $remarks, $ctx['user_id'])) {
            return $this->jsonResponse(['error' => 'No', 'msg' => 'Lead marked as escalated.']);
        }

        return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Something went wrong.']);
    }

    public function reopen()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $ctx     = $this->ctx();
        $leadId  = (int) $this->request->getPost('lead_id');
        $remarks = trim((string) $this->request->getPost('remarks'));

        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Invalid lead ID.']);
        }

        if ($this->followUpModel->reopen($leadId, $remarks, $ctx['user_id'])) {
            return $this->jsonResponse(['error' => 'No', 'msg' => 'Lead reopened in active BOI queue.']);
        }

        return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Something went wrong.']);
    }

    public function deleteReminder()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $id = (int) $this->request->getPost('id');

        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Invalid ID.']);
        }

        if ($this->followUpModel->deleteReminder($id)) {
            return $this->jsonResponse(['error' => 'No', 'msg' => 'Deleted successfully.']);
        }

        return $this->jsonResponse(['error' => 'Yes', 'msg' => 'Something went wrong.']);
    }

    public function export()
    {
        $filters = [
            'queue_filter'        => trim((string) $this->request->getGet('queue_filter')),
            'sales_rep_id'        => (int) $this->request->getGet('sales_rep_id'),
            'case_status'         => (int) $this->request->getGet('case_status'),
            'boi_workflow_status' => trim((string) $this->request->getGet('boi_workflow_status')),
            'search_value'        => trim((string) $this->request->getGet('search')),
            'selected_ids'        => array_filter(array_map('intval', explode(',', (string) $this->request->getGet('selected_ids')))),
        ];

        $rows     = $this->boiModel->getExportData($filters);
        $filename = 'SSA_BOI_Data_' . date('Ymd') . '.xls';

        $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename=' . $filename);

        $html = '<table border="1">
            <tr>
                <th>UniqueId</th><th>Customer Name</th><th>Phone No</th><th>Mobile No</th>
                <th>Address</th><th>Suburb</th><th>State</th><th>Postcode</th><th>Sales Rep</th>
                <th>Sale Date</th><th>System Size</th><th>System Cost</th><th>Install Date</th>
                <th>Overall Status</th><th>Balance Amount</th><th>Chase Date</th><th>Last Remark</th>
            </tr>';

        foreach ($rows as $row) {
            $html .= '<tr>'
                . '<td>' . esc($row['lead_id']) . '</td>'
                . '<td>' . esc(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) . '</td>'
                . '<td>' . esc($row['phone_no'] ?? '') . '</td>'
                . '<td>' . esc($row['mobile_no'] ?? '') . '</td>'
                . '<td>' . esc($row['address'] ?? '') . '</td>'
                . '<td>' . esc($row['suburb'] ?? '') . '</td>'
                . '<td>' . esc($row['state'] ?? '') . '</td>'
                . '<td>' . esc($row['postcode'] ?? '') . '</td>'
                . '<td>' . esc($row['sales_rep'] ?? '') . '</td>'
                . '<td>' . date_display($row['sale_date'] ?? '') . '</td>'
                . '<td>' . esc($row['system_size'] ?? '') . '</td>'
                . '<td>' . esc($row['system_cost'] ?? '') . '</td>'
                . '<td>' . (!empty($row['install_date']) ? date_display($row['install_date']) : '') . '</td>'
                . '<td>' . esc($row['case_status'] ?? '') . '</td>'
                . '<td>' . esc($row['balance_amount'] ?? '') . '</td>'
                . '<td>' . (!empty($row['boi_follow_date']) ? date_display($row['boi_follow_date']) : '') . '</td>'
                . '<td>' . esc($row['boi_follow_remarks'] ?? '') . '</td>'
                . '</tr>';
        }

        $html .= '</table>';

        return $this->response->setBody($html);
    }
}
