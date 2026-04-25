<?php

namespace Modules\Complaint\Controllers;

use App\Controllers\BaseController;
use Modules\Complaint\Models\TicketModel;
use Modules\Complaint\Models\TicketFeedbackModel;
use Modules\Complaint\Models\TicketFileModel;
use Modules\Complaint\Services\TicketService;

class ComplaintController extends BaseController
{
    protected TicketModel $ticketModel;
    protected TicketService $service;

    protected array $officeRoles = ['superadmin', 'manager', 'admin', 'account', 'installer'];

    public function __construct()
    {
        $this->ticketModel = new TicketModel();
        $this->service     = new TicketService();
    }

    /**
     * GET /complaint — List page with filters.
     */
    public function index()
    {
        $ctx = $this->ctx();
        $isSalesRep = ($ctx['group_name'] === 'salesrep');

        $filters = [
            'status'      => $this->request->getGet('status') ?? 'open',
            'priority'    => $this->request->getGet('priority') ?? '',
            'purpose_id'  => $this->request->getGet('purpose_id') ?? '',
            'assigned_to' => $this->request->getGet('assigned_to') ?? '',
            'search'      => $this->request->getGet('q') ?? '',
            'sla_breached' => $this->request->getGet('sla_breached') ?? '',
        ];

        if ($isSalesRep) {
            $filters['sales_rep_id'] = $ctx['user_id'];
        }

        return view('\Modules\Complaint\Views\index', array_merge($this->data, [
            'title'     => 'Complaints',
            'tickets'   => $this->ticketModel->filteredList($filters),
            'filters'   => $filters,
            'statuses'  => $this->service->getStatuses(),
            'purposes'  => $this->service->getPurposes(),
            'stats'     => $this->ticketModel->dashboardStats($isSalesRep ? $ctx['user_id'] : null),
            'isOffice'  => in_array($ctx['group_name'], $this->officeRoles, true),
        ]));
    }

    /**
     * GET /complaint/dashboard — Dashboard with charts.
     */
    public function dashboard()
    {
        $ctx = $this->ctx();
        $isSalesRep = ($ctx['group_name'] === 'salesrep');

        return view('\Modules\Complaint\Views\dashboard', array_merge($this->data, [
            'title'   => 'Complaint Dashboard',
            'stats'   => $this->ticketModel->dashboardStats($isSalesRep ? $ctx['user_id'] : null),
            'trend'   => $this->ticketModel->monthlyTrend(),
            'statuses' => $this->service->getStatuses(),
        ]));
    }

    /**
     * GET /complaint/create/{leadId} — Create form (office only).
     */
    public function create(int $leadId)
    {
        $ctx = $this->ctx();
        if (!in_array($ctx['group_name'], $this->officeRoles, true)) {
            return redirect()->to(site_url('complaint'))->with('error', 'Access denied.');
        }

        $db = db_connect();
        $lead = $db->query("
            SELECT l.*, CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                   u.alias_name AS sales_rep, sl.sale_date
            FROM leads l
            LEFT JOIN users_list u ON u.id = l.sales_rep_id
            LEFT JOIN tbl_sale_lead sl ON sl.lead_id = l.id
            WHERE l.id = ?
        ", [$leadId])->getRowArray();

        if (!$lead) {
            return redirect()->to(site_url('complaint'))->with('error', 'Lead not found.');
        }

        return view('\Modules\Complaint\Views\form', array_merge($this->data, [
            'title'    => 'New Complaint',
            'mode'     => 'create',
            'lead_id'  => $leadId,
            'lead'     => $lead,
            'ticket'   => [],
            'sources'  => $this->service->getSources(),
            'purposes' => $this->service->getPurposes(),
            'statuses' => $this->service->getStatuses(),
            'users'    => $db->table('users_list')->select('id, alias_name')->where('active', 1)->orderBy('alias_name')->get()->getResultArray(),
        ]));
    }

    /**
     * POST /complaint/store — Save new ticket.
     */
    public function store()
    {
        $ctx = $this->ctx();
        if (!in_array($ctx['group_name'], $this->officeRoles, true)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Access denied.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $data = [
            'lead_id'            => (int)$this->request->getPost('lead_id'),
            'type'               => $this->request->getPost('type') ?? 'Complaint',
            'source_id'          => (int)$this->request->getPost('source_id'),
            'purpose_id'         => (int)$this->request->getPost('purpose_id'),
            'priority'           => $this->request->getPost('priority') ?? 'Normal',
            'remarks'            => trim($this->request->getPost('remarks') ?? ''),
            'assigned_to'        => ((int)$this->request->getPost('assigned_to')) ?: null,
            'assigned_role'      => $this->request->getPost('assigned_role') ?? null,
            'resolution_date'    => $this->request->getPost('resolution_date') ?: null,
            'followup_date'      => $this->request->getPost('followup_date') ?: null,
            'tags'               => trim($this->request->getPost('tags') ?? ''),
            'question_answers'   => $this->request->getPost('question_answers') ?? [],
        ];

        if (!$data['lead_id'] || !$data['source_id'] || !$data['purpose_id'] || $data['remarks'] === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Lead, Source, Purpose and Remarks are required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $id = $this->service->create($data, $ctx['user_id'], $ctx['group_name']);

        return $this->response->setJSON([
            'error'            => $id > 0 ? 'No' : 'Yes',
            'message'          => $id > 0 ? 'Complaint created successfully.' : 'Failed to create.',
            'ticket_id'        => $id,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * GET /complaint/detail/{id} — Ticket detail page.
     */
    public function detail(int $id)
    {
        $ticket = $this->ticketModel->ticketInfo($id);
        if (!$ticket) {
            return redirect()->to(site_url('complaint'))->with('error', 'Ticket not found.');
        }

        $ctx = $this->ctx();

        $feedbackModel = new TicketFeedbackModel();
        $fileModel     = new TicketFileModel();

        // Questions
        $questions = [];
        if (!empty($ticket['purpose_id'])) {
            $questions = $this->service->getQuestions((int)$ticket['purpose_id']);
        }
        $answers = json_decode($ticket['question_answers'] ?? '{}', true) ?: [];

        // Activity log
        $activity = db_connect()->table('tbl_ticket_activity_log al')
            ->select('al.*, u.alias_name AS user_name')
            ->join('users_list u', 'u.id = al.user_id', 'LEFT')
            ->where('al.ticket_id', $id)
            ->orderBy('al.id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        // Internal notes
        $notes = db_connect()->query("
            SELECT n.*, u.alias_name AS added_by_name
            FROM tbl_ticket_notes n
            LEFT JOIN users_list u ON u.id = n.added_by
            WHERE n.ticket_id = ?
            ORDER BY n.id DESC
        ", [$id])->getResultArray();

        // Warranty
        $warranty = db_connect()->table('tbl_warranty_applied')
            ->where('tid', $id)
            ->get()->getRowArray();

        // Linked tickets
        $links = db_connect()->query("
            SELECT tl.*, t.ticket_no, t.priority, ts.name AS status_name, ts.color AS status_color,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name
            FROM tbl_ticket_links tl
            JOIN tbl_tickets t ON t.id = tl.linked_ticket_id
            JOIN leads l ON l.id = t.lead_id
            LEFT JOIN tbl_ticket_statuses ts ON ts.id = t.status_id
            WHERE tl.ticket_id = ?
        ", [$id])->getResultArray();

        helper('security');

        return view('\Modules\Complaint\Views\detail', array_merge($this->data, [
            'title'      => "Ticket #{$ticket['ticket_no']}",
            'ticket'     => $ticket,
            'feedback'   => $feedbackModel->forTicket($id),
            'files'      => $fileModel->forTicket($id),
            'questions'  => $questions,
            'answers'    => $answers,
            'activity'   => $activity,
            'notes'      => $notes,
            'warranty'   => $warranty,
            'links'      => $links,
            'statuses'   => $this->service->getStatuses(),
            'isOffice'   => in_array($ctx['group_name'], $this->officeRoles, true),
            'userId'     => $ctx['user_id'],
            'portalLink' => site_url('complaint-portal/' . encrypt_url($id)),
        ]));
    }

    /**
     * POST /complaint/feedback — Add feedback (AJAX).
     */
    public function addFeedback()
    {
        $ctx = $this->ctx();
        $data = [
            't_id'          => (int)$this->request->getPost('ticket_id'),
            'status_id'     => ((int)$this->request->getPost('status_id')) ?: null,
            'remarks'       => trim($this->request->getPost('remarks') ?? ''),
            'is_internal'   => (int)($this->request->getPost('is_internal') ?? 0),
            'followup_date' => $this->request->getPost('followup_date') ?: null,
        ];

        if (!$data['t_id'] || $data['remarks'] === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Ticket and remarks required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $id = $this->service->addFeedback($data, $ctx['user_id']);

        return $this->response->setJSON([
            'error'            => $id > 0 ? 'No' : 'Yes',
            'message'          => $id > 0 ? 'Feedback added.' : 'Failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /complaint/note — Add internal note (AJAX).
     */
    public function addNote()
    {
        $ctx      = $this->ctx();
        $ticketId = (int)$this->request->getPost('ticket_id');
        $note     = trim($this->request->getPost('note') ?? '');

        if (!$ticketId || $note === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Note is required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        db_connect()->table('tbl_ticket_notes')->insert([
            'ticket_id' => $ticketId,
            'note'      => $note,
            'added_by'  => $ctx['user_id'],
            'added_on'  => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Note added.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * POST /complaint/close
     */
    public function close()
    {
        $ctx    = $this->ctx();
        $id     = (int)$this->request->getPost('ticket_id');
        $reason = trim($this->request->getPost('close_reason') ?? '');
        $ok     = $this->service->close($id, $ctx['user_id'], $reason);

        return $this->response->setJSON(['error' => $ok ? 'No' : 'Yes', 'message' => $ok ? 'Ticket closed.' : 'Failed.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * POST /complaint/reopen
     */
    public function reopen()
    {
        $ctx = $this->ctx();
        $id  = (int)$this->request->getPost('ticket_id');
        $ok  = $this->service->reopen($id, $ctx['user_id']);

        return $this->response->setJSON(['error' => $ok ? 'No' : 'Yes', 'message' => $ok ? 'Ticket reopened.' : 'Failed.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * POST /complaint/upload-file — Upload attachment.
     */
    public function uploadFile()
    {
        $ticketId = (int)$this->request->getPost('ticket_id');
        $file     = $this->request->getFile('file');
        $ctx      = $this->ctx();

        if (!$ticketId || !$file || !$file->isValid()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid file.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        try {
            $s3  = service('s3');
            $key = 'uploads/complaint/' . $ticketId . '/' . time() . '_' . $file->getClientName();
            $uploaded = $s3->upload_file_aws_s3([
                'file'          => $file->getTempName(),
                's3_key'        => $key,
                'upload_folder' => 'uploads/complaint',
                'contentType'   => $file->getClientMimeType(),
            ]);

            if (($uploaded['error'] ?? 'Yes') === 'No') {
                (new TicketFileModel())->insert([
                    'tid'         => $ticketId,
                    'filename'    => $file->getClientName(),
                    'fileurl'     => $uploaded['file_url'] ?? $uploaded['url'] ?? '',
                    'file_size'   => $file->getSize(),
                    'mime_type'   => $file->getClientMimeType(),
                    'uploaded_by' => $ctx['user_id'],
                    'uploaded_on' => date('Y-m-d H:i:s'),
                ]);

                return $this->response->setJSON(['error' => 'No', 'message' => 'File uploaded.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Complaint file upload failed: ' . $e->getMessage());
        }

        return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * GET /complaint/questions/{purposeId} — AJAX.
     */
    public function questions(int $purposeId)
    {
        return $this->response->setJSON($this->service->getQuestions($purposeId));
    }

    /**
     * GET /complaint/solutions/{purposeId} — AJAX.
     */
    public function solutions(int $purposeId)
    {
        return $this->response->setJSON($this->service->getQuickSolutions($purposeId));
    }

    /**
     * GET /complaint/search-lead — AJAX lead search.
     */
    public function searchLead()
    {
        $q = trim($this->request->getGet('q') ?? '');
        if (strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $results = db_connect()->query("
            SELECT l.id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email,
                   l.address, l.suburb, l.state, l.postcode,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name
            FROM leads l
            WHERE l.first_name LIKE ? OR l.last_name LIKE ? OR l.phone_no LIKE ?
               OR l.mobile_no LIKE ? OR l.email LIKE ? OR l.id = ?
            LIMIT 15
        ", ["%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%", (int)$q])->getResultArray();

        return $this->response->setJSON($results);
    }
}
