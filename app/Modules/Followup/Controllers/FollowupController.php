<?php

namespace Modules\Followup\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Followup\Models\FollowupModel;
use Modules\Followup\Services\FollowUpService;
use Modules\Leads\Services\LeadOptionsService;
use Modules\Leads\Services\LeadVisibilityService;
use Config\MasterMeta;

class FollowupController extends BaseController
{
    protected $leads_model;
    protected $followup_model;
    protected $opt;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->leads_model     = model('\Modules\Leads\Models\LeadModel', true, $this->db);
        $this->followup_model  = model('\Modules\Followup\Models\FollowupModel', true, $this->db);
        $this->opt             = new LeadOptionsService();
    }

    public function index()
    {
        $this->data['lead_id']   = (int) $this->request->getPost('lead_id');
        $this->data['feedback']  = trim((string) $this->request->getPost('feedback'));

        $this->data['arLead']    = $this->leads_model->lead_info($this->data['lead_id']);
        $history = $this->followup_model->timelineByLead($this->data['lead_id'], 100);

        // Resolve output/reason labels
        $outputMap = ['1' => 'Qualified', '2' => 'Not Qualified'];
        $reasonRows = $this->db->table('tbl_output_reason')->where('status', 1)->get()->getResultArray();
        $reasonMap = [];
        foreach ($reasonRows as $rr) {
            $reasonMap[(string) $rr['id']] = $rr['reason'];
        }
        foreach ($history as &$row) {
            $row['output_label'] = $outputMap[(string) ($row['output'] ?? '')] ?? '';
            $row['reason_label'] = $reasonMap[(string) ($row['reason'] ?? '')] ?? '';
        }
        unset($row);
        $this->data['arHistory'] = $history;

        $this->data['phptojs'] = $this->phptojs->put([
            'arReasons' => array_group_by($this->opt->output_reason(), ['output']),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Followup\Views\index', $this->data);
    }

    public function queuePage()
    {
        if (user_id() <= 0) {
            return redirect()->to(site_url('login'));
        }
		
		$this->data['phptojs'] = $this->phptojs->put([
            'arReasons' => array_group_by($this->opt->output_reason(), ['output']),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();
		
        return view('\Modules\Followup\Views\queue', $this->data);
    }

    protected function followUpRules(array $in): array
    {
        $status = trim((string) ($in['follow_status'] ?? ''));

        $rules = [
            'lead_id' => [
                'rules'  => 'required|is_natural_no_zero',
                'errors' => [
                    'required' => 'Lead is required.',
                ],
            ],
            'follow_status' => [
                'rules'  => 'required|in_list[Open,Appointment,Follow up,Close,reminder_date]',
                'errors' => [
                    'required' => 'Follow status required',
                ],
            ],
            'met_status' => [
                'rules'  => 'required|max_length[3]',
                'errors' => [
                    'required' => 'Met status required',
                ],
            ],
            'contact_result' => [
                'rules'  => 'permit_empty|max_length[30]',
                'errors' => [],
            ],
            'remarks' => [
                'rules'  => 'permit_empty|max_length[1000]',
                'errors' => [],
            ],
            'priority' => [
                'rules'  => 'permit_empty|in_list[1,2,3]',
                'errors' => [],
            ],
        ];

        if ($status === 'Close') {
            $rules['output'] = [
                'rules'  => 'required|is_natural_no_zero',
                'errors' => [
                    'required' => 'Output required',
                ],
            ];

            $rules['reason'] = [
                'rules'  => 'required|is_natural_no_zero',
                'errors' => [
                    'required' => 'Reason required',
                ],
            ];
        } else {
            $rules['next_action_date'] = [
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Next interaction date is required',
                ],
            ];

            $rules['next_action_time'] = [
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Next interaction time is required',
                ],
            ];
        }

        return $rules;
    }

    public function save()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        if (user_id() <= 0) {
            return $this->response->setJSON([
                'error'            => 'Yes',
                'message'          => 'Unauthorized',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $in = $this->request->getPost() ?: [];
        $rules = $this->followUpRules($in);

        if (! $this->validate($rules)) {
            return $this->response->setJSON([
                'error'            => 'Yes',
                'errors'           => $this->validator->getErrors(),
                'message'          => 'Please provide all required fields.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        try {
            $fuModel = new FollowupModel();
            $svc     = new FollowUpService($fuModel, $this->db);
            $roleId  = (int) (session('user_group_id') ?? (auth()->user()->user_group_id ?? 0));

            $latest = $fuModel->latestByLead((int) ($in['lead_id'] ?? 0));
            if ($latest && (string) ($latest['follow_status'] ?? '') === 'Close') {
                return $this->response->setJSON([
                    'error'            => 'Yes',
                    'message'          => 'This lead is already closed. No further action is allowed.',
                    'csrf_token_name'  => csrf_token(),
                    'csrf_token_value' => csrf_hash(),
                ]);
            }

            $id = $svc->save([
                'lead_id'           => (int) ($in['lead_id'] ?? 0),
                'follow_status'     => (string) ($in['follow_status'] ?? 'Open'),
                'contact_result'    => $in['contact_result'] ?? null,
                'next_action_date'  => $in['next_action_date'] ?? null,
                'next_action_time'  => $in['next_action_time'] ?? null,
                'output'            => $in['output'] ?? null,
                'reason'            => $in['reason'] ?? null,
                'met_status'        => $in['met_status'] ?? 'No',
                'remarks'           => $in['remarks'] ?? '',
                'priority'          => (int) ($in['priority'] ?? 2),
                'appt_date'         => $in['appt_date'] ?? null,
                'appt_time'         => $in['appt_time'] ?? null,
                'follow_date'       => $in['follow_date'] ?? null,
                'follow_time'       => $in['follow_time'] ?? null,
                'sales_rep_remarks' => $in['sales_rep_remarks'] ?? null,
                'role_id'           => $roleId,
            ], user_id());

            return $this->response->setJSON([
                'error'            => 'No',
                'message'          => 'Followup has been added successfully!',
                'id'               => $id,
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'error'            => 'Yes',
                'message'          => $e->getMessage() ?: 'Unable to save follow up. Please try again.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }
    }

    public function templates()
    {
        if (user_id() <= 0) {
            return $this->response
                ->setJSON(['ok' => false, 'msg' => 'Unauthorized'])
                ->setStatusCode(401);
        }

        $meta         = config(MasterMeta::class);
        $templateMeta = $meta->get('followup-template');

        $rows = $this->db->table($templateMeta['table'])
            ->where('is_active', 1)
            ->orderBy('title', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'ok'   => true,
            'rows' => $rows,
        ]);
    }

    public function queueData()
    {
        $userId = user_id();
        if ($userId <= 0) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Unauthorized',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ])->setStatusCode(401);
        }

        $tab = trim((string) ($this->request->getGet('tab') ?? 'today'));
        $q   = trim((string) ($this->request->getGet('q') ?? ''));

        $b = $this->db->table('tbl_follow_up fu');
        $b->join('leads l', 'l.id = fu.lead_id', 'left');

        $b->select("
            fu.id,
            fu.lead_id,
            fu.follow_status,
            fu.contact_result,
            fu.priority,
            fu.interaction_at,
            fu.next_action_date,
            fu.next_action_time,
            fu.output,
            fu.reason,
            fu.met_status,
            fu.remarks,
            fu.added_by,
            fu.added_on,
            fu.is_latest,
            fu.closed_on,
            fu.closed_by,
            l.company_name,
            CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
            l.phone_no,
            l.mobile_no,
            l.email,
            l.suburb,
            l.state,
            l.postcode
        ", false);

        // Apply role-based lead visibility
        (new LeadVisibilityService())->apply($b, $this->ctx());

        $b->where('fu.is_latest', 1);

        if ($tab === 'closed') {
            $b->where('fu.follow_status', 'Close');
            $b->where('DATE(fu.closed_on) = CURDATE()', null, false);
        } else {
            // Date-range tabs show all statuses (including closed within range)
            $dateRangeTabs = ['tomorrow', 'yesterday', 'this_week', 'last_week', 'this_month', 'last_month'];
            $isDateRange   = in_array($tab, $dateRangeTabs, true);

            if (!$isDateRange) {
                $b->where('fu.follow_status !=', 'Close');
            }

            switch ($tab) {
                case 'today_overdue':
                    $b->where('fu.next_action_date <= CURDATE()', null, false);
                    break;

                case 'today':
                    $b->where('fu.next_action_date = CURDATE()', null, false);
                    break;

                case 'overdue':
                    $b->where('fu.next_action_date < CURDATE()', null, false);
                    break;

                case 'upcoming':
                    $b->where('fu.next_action_date > CURDATE()', null, false);
                    $b->where('fu.next_action_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)', null, false);
                    break;

                case 'appt':
                    $b->where('fu.follow_status', 'Appointment');
                    break;

                case 'tomorrow':
                    $b->where('fu.next_action_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)', null, false);
                    break;

                case 'yesterday':
                    $b->where('fu.next_action_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)', null, false);
                    break;

                case 'this_week':
                    $b->where('fu.next_action_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)', null, false);
                    $b->where('fu.next_action_date <= DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)', null, false);
                    break;

                case 'last_week':
                    $b->where('fu.next_action_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) + 7 DAY)', null, false);
                    $b->where('fu.next_action_date <= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) + 1 DAY)', null, false);
                    break;

                case 'this_month':
                    $b->where('fu.next_action_date >= DATE_FORMAT(CURDATE(), \'%Y-%m-01\')', null, false);
                    $b->where('fu.next_action_date <= LAST_DAY(CURDATE())', null, false);
                    break;

                case 'last_month':
                    $b->where('fu.next_action_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), \'%Y-%m-01\')', null, false);
                    $b->where('fu.next_action_date <= LAST_DAY(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))', null, false);
                    break;

                default:
                    $b->where('fu.next_action_date <= CURDATE()', null, false);
                    break;
            }
        }

        if ($q !== '') {
            $b->groupStart()
                ->like('fu.remarks', $q)
                ->orLike('l.company_name', $q)
                ->orLike("CONCAT_WS(' ', l.first_name, l.last_name)", $q, 'both', false)
                ->orLike('l.phone_no', $q)
                ->orLike('l.mobile_no', $q)
              ->groupEnd();
        }

        // $b->orderBy("CASE 
            // WHEN fu.next_action_date < CURDATE() THEN 0
            // WHEN fu.next_action_date = CURDATE() THEN 1
            // ELSE 2
        // ", 'ASC', false);

        $b->orderBy('fu.next_action_date', 'ASC')
          ->orderBy('fu.priority', 'ASC')
          ->orderBy('fu.next_action_time', 'ASC')
          ->orderBy('fu.interaction_at', 'DESC');
		//$sql = $b->getCompiledSelect();
		//echo $sql;die;
        $rows = $b->get()->getResultArray();

        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $r['health'] = $this->healthBadge($r, $today);
            $r['followup_count'] = $this->followup_model->countByLead((int) $r['lead_id']);

            $prev = $this->followup_model->previousByLead((int) $r['lead_id']);
            $r['previous_history'] = $prev ? [
                'follow_status'    => $prev['follow_status'] ?? '',
                'contact_result'   => $prev['contact_result'] ?? '',
                'remarks'          => $prev['remarks'] ?? '',
                'interaction_at'   => $prev['interaction_at'] ?? '',
                'next_action_date' => $prev['next_action_date'] ?? '',
                'next_action_time' => $prev['next_action_time'] ?? '',
            ] : null;
        }
        unset($r);

        return $this->response->setJSON([
            'ok'               => true,
            'rows'             => $rows,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    public function history()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $leadId = (int) $this->request->getGet('lead_id');
        if ($leadId <= 0) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Invalid lead id',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $rows = $this->followup_model->timelineByLead($leadId, 100);

        // Resolve output/reason labels
        $outputMap = ['1' => 'Qualified', '2' => 'Not Qualified'];
        $reasonRows = $this->db->table('tbl_output_reason')->where('status', 1)->get()->getResultArray();
        $reasonMap = [];
        foreach ($reasonRows as $rr) {
            $reasonMap[(string) $rr['id']] = $rr['reason'];
        }

        foreach ($rows as &$row) {
            $row['output_label'] = $outputMap[(string) ($row['output'] ?? '')] ?? '';
            $row['reason_label'] = $reasonMap[(string) ($row['reason'] ?? '')] ?? '';
        }
        unset($row);

        return $this->response->setJSON([
            'ok'               => true,
            'rows'             => $rows,
            'count'            => count($rows),
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    public function reopen()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        if (user_id() <= 0) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Unauthorized',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ])->setStatusCode(401);
        }

        $leadId = (int) $this->request->getPost('lead_id');
        $reason = trim((string) $this->request->getPost('reopen_reason'));

        if ($leadId <= 0) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Invalid lead id',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        if (! has_permission('leads.reopen')) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'You do not have permission to reopen this lead.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $latest = $this->followup_model->latestByLead($leadId);
        if (! $latest || (string) ($latest['follow_status'] ?? '') !== 'Close') {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Only closed leads can be reopened.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        try {
            $svc = new FollowUpService($this->followup_model, $this->db);
            $roleId = (int) (session('user_group_id') ?? (auth()->user()->user_group_id ?? 0));

            $id = $svc->save([
                'lead_id'          => $leadId,
                'follow_status'    => 'Open',
                'contact_result'   => 'Reopened',
                'met_status'       => 'Yes',
                'remarks'          => $reason !== '' ? ('Lead reopened: ' . $reason) : 'Lead reopened by admin',
                'priority'         => 2,
                'next_action_date' => date('d-M-Y'),
                'next_action_time' => date('h:i A'),
                'role_id'          => $roleId,
                'reopen_mode'      => 1,
            ], user_id());

            $update = [
                'feedback' => 'Open',
            ];

            if ($this->db->fieldExists('reopened_by', 'leads')) {
                $update['reopened_by'] = user_id();
            }
            if ($this->db->fieldExists('reopened_on', 'leads')) {
                $update['reopened_on'] = date('Y-m-d H:i:s');
            }
            if ($this->db->fieldExists('reopen_reason', 'leads')) {
                $update['reopen_reason'] = $reason;
            }

            $this->db->table('leads')
                ->where('id', $leadId)
                ->update($update);

            return $this->response->setJSON([
                'ok'               => true,
                'msg'              => 'Lead reopened successfully.',
                'id'               => $id,
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => $e->getMessage() ?: 'Unable to reopen lead.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }
    }

    protected function healthBadge(array $row, string $today): array
    {
        $date   = $row['next_action_date'] ?? null;
        $status = (string) ($row['follow_status'] ?? '');

        if ($status === 'Close') {
            return ['label' => 'Closed', 'class' => 'bg-secondary'];
        }

        if ($status === 'Appointment') {
            return ['label' => 'Appointment', 'class' => 'bg-primary'];
        }

        if (! $date) {
            return ['label' => 'No Date', 'class' => 'bg-secondary'];
        }

        if ($date < $today) {
            return ['label' => 'Overdue', 'class' => 'bg-danger'];
        }

        if ($date === $today) {
            return ['label' => 'Today', 'class' => 'bg-warning'];
        }

        return ['label' => 'Upcoming', 'class' => 'bg-success'];
    }

    public function quick()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $userId = user_id();
        if ($userId <= 0) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Unauthorized',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ])->setStatusCode(401);
        }

        $leadId = (int) $this->request->getPost('lead_id');
        $action = trim((string) $this->request->getPost('action'));
        $roleId = (int) (session('user_group_id') ?? (auth()->user()->user_group_id ?? 0));

        if ($leadId <= 0 || $action === '') {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Invalid request',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $fu = new FollowupModel();
        $latest = $fu->latestByLead($leadId);

        if (! $latest) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'No followup found',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        if ((string) ($latest['follow_status'] ?? '') === 'Close') {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'This lead is already closed. No further action is allowed.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $defaultTime = ! empty($latest['next_action_time']) ? $latest['next_action_time'] : '10:00:00';

        $payload = [
            'lead_id'       => $leadId,
            'follow_status' => 'Follow up',
            'priority'      => (int) ($latest['priority'] ?? 2),
            'met_status'    => 'No',
            'remarks'       => '',
            'role_id'       => $roleId,
        ];

        switch ($action) {
            case 'no_answer':
                $payload['follow_status']    = 'Follow up';
                $payload['contact_result']   = 'No Answer';
                $payload['met_status']       = 'No';
                $payload['remarks']          = 'No answer';
                $payload['next_action_date'] = date('Y-m-d', strtotime('+1 day'));
                $payload['next_action_time'] = $defaultTime;
                break;

            case 'tomorrow':
                $payload['follow_status']    = 'Follow up';
                $payload['contact_result']   = 'No Answer';
                $payload['met_status']       = 'No';
                $payload['remarks']          = 'Snoozed to tomorrow';
                $payload['next_action_date'] = date('Y-m-d', strtotime('+1 day'));
                $payload['next_action_time'] = $defaultTime;
                break;

            case 'next_week':
                $payload['follow_status']    = 'Follow up';
                $payload['contact_result']   = 'Callback Requested';
                $payload['met_status']       = 'No';
                $payload['remarks']          = 'Snoozed to next week';
                $payload['next_action_date'] = date('Y-m-d', strtotime('+7 day'));
                $payload['next_action_time'] = $defaultTime;
                break;

            default:
                return $this->response->setJSON([
                    'ok'               => false,
                    'msg'              => 'Unknown action',
                    'csrf_token_name'  => csrf_token(),
                    'csrf_token_value' => csrf_hash(),
                ]);
        }

        try {
            $svc = new FollowUpService($fu, $this->db);
            $svc->save($payload, $userId);

            return $this->response->setJSON([
                'ok'               => true,
                'msg'              => 'Updated successfully',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => $e->getMessage() ?: 'Failed to update queue item',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }
    }

    // ─── GET /followup/reminder-templates ────────────────

    public function reminderTemplates()
    {
        $db = db_connect();

        $emailTpls = $db->table('mail_templates')
            ->select('id, code, name')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $smsTpls = $db->table('sms_templates')
            ->select('id, code, name')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON([
            'email_templates' => $emailTpls,
            'sms_templates'   => $smsTpls,
        ]);
    }

    // ─── POST /followup/send-reminder ────────────────────

    public function sendReminder()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $userId = user_id();
        if ($userId <= 0) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Unauthorized',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ])->setStatusCode(401);
        }

        $leadId       = (int) $this->request->getPost('lead_id');
        $channel      = trim((string) $this->request->getPost('channel')); // email, sms, both
        $emailTplCode = trim((string) $this->request->getPost('email_template'));
        $smsTplCode   = trim((string) $this->request->getPost('sms_template'));

        if ($leadId <= 0 || $channel === '') {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Lead and channel are required.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $db   = db_connect();
        $lead = $db->table('leads')->where('id', $leadId)->get()->getRowArray();

        if (!$lead) {
            return $this->response->setJSON([
                'ok'               => false,
                'msg'              => 'Lead not found.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        $results = [];

        // Send email
        if (in_array($channel, ['email', 'both'])) {
            $email = trim($lead['email'] ?? '');
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $results[] = 'Email skipped — no valid email on lead.';
            } elseif ($emailTplCode === '') {
                $results[] = 'Email skipped — no template selected.';
            } else {
                $mailData = (new \App\Services\MailDataService())->forLead($leadId);
                $mail     = new \App\Services\MailService();
                $resp     = $mail->send([
                    'sync'          => true,
                    'template_code' => $emailTplCode,
                    'to'            => $email,
                    'lead_id'       => $leadId,
                    'sent_by'       => $userId,
                    'vars'          => $mailData,
                ]);
                $results[] = ($resp['success'] ?? false) ? 'Email sent successfully.' : ('Email failed: ' . ($resp['error'] ?? 'Unknown error'));
            }
        }

        // Send SMS
        if (in_array($channel, ['sms', 'both'])) {
            $phone = trim($lead['mobile_no'] ?? $lead['phone_no'] ?? '');
            if ($phone === '') {
                $results[] = 'SMS skipped — no phone number on lead.';
            } elseif ($smsTplCode === '') {
                $results[] = 'SMS skipped — no template selected.';
            } else {
                $sms  = new \App\Services\SMSService();
                $resp = $sms->send([
                    'template_code' => $smsTplCode,
                    'to_phone'      => $phone,
                    'lead_id'       => $leadId,
                    'user_id'       => $userId,
                ]);
                $results[] = ($resp['success'] ?? false) ? 'SMS sent successfully.' : ('SMS failed: ' . ($resp['error'] ?? 'Unknown error'));
            }
        }

        return $this->response->setJSON([
            'ok'               => true,
            'msg'              => implode(' | ', $results),
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }
}