<?php

namespace Modules\Complaint\Controllers;

use App\Controllers\BaseController;

class ComplaintSettingsController extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * GET /complaint/settings
     */
    public function index()
    {
        return view('\Modules\Complaint\Views\settings', array_merge($this->data, [
            'title'           => 'Complaint Settings',
            'sources'         => $this->db->table('tbl_complaints_source')->orderBy('id')->get()->getResultArray(),
            'purposes'        => $this->db->table('tbl_complaints_purpose')->orderBy('id')->get()->getResultArray(),
            'questions'       => $this->db->table('tbl_purpose_question')->orderBy('pid,id')->get()->getResultArray(),
            'solutions'       => $this->db->table('tbl_quick_solution')->orderBy('pid,id')->get()->getResultArray(),
            'warrantyStatuses' => $this->db->table('tbl_complaint_warranty_status')->orderBy('id')->get()->getResultArray(),
            'docCategories'   => $this->db->table('tbl_complaint_warranty_doccat')->orderBy('id')->get()->getResultArray(),
            'slaRules'        => $this->db->table('tbl_ticket_sla_rules')->orderBy('id')->get()->getResultArray(),
            'ticketStatuses'  => $this->db->table('tbl_ticket_statuses')->orderBy('sort_order')->get()->getResultArray(),
        ]));
    }

    // Generic CRUD for each master table
    public function sourceAction()      { return $this->crudAction('tbl_complaints_source', 'source'); }
    public function purposeAction()     { return $this->crudAction('tbl_complaints_purpose', 'purpose'); }
    public function warrantyStatusAction() { return $this->crudAction('tbl_complaint_warranty_status', 'name'); }
    public function docCategoryAction() { return $this->crudAction('tbl_complaint_warranty_doccat', 'name'); }

    public function questionAction()
    {
        $action = $this->request->getPost('action');
        $id     = (int)$this->request->getPost('id');
        $pid    = (int)$this->request->getPost('pid');
        $value  = trim($this->request->getPost('question') ?? '');

        if ($action === 'add' && $pid && $value) {
            $this->db->table('tbl_purpose_question')->insert(['pid' => $pid, 'question' => $value, 'added_on' => date('Y-m-d H:i:s')]);
        } elseif ($action === 'edit' && $id && $value) {
            $this->db->table('tbl_purpose_question')->where('id', $id)->update(['question' => $value]);
        } elseif ($action === 'delete' && $id) {
            $this->db->table('tbl_purpose_question')->where('id', $id)->update(['status' => 0]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Done.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    public function solutionAction()
    {
        $action = $this->request->getPost('action');
        $id     = (int)$this->request->getPost('id');
        $pid    = (int)$this->request->getPost('pid');
        $title  = trim($this->request->getPost('title') ?? '');
        $sol    = trim($this->request->getPost('solution') ?? '');

        if ($action === 'add' && $pid && $title) {
            $this->db->table('tbl_quick_solution')->insert(['pid' => $pid, 'title' => $title, 'solution' => $sol]);
        } elseif ($action === 'edit' && $id) {
            $this->db->table('tbl_quick_solution')->where('id', $id)->update(['title' => $title, 'solution' => $sol]);
        } elseif ($action === 'delete' && $id) {
            $this->db->table('tbl_quick_solution')->where('id', $id)->update(['status' => 0]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Done.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    public function slaAction()
    {
        $priority   = $this->request->getPost('priority');
        $response   = (int)$this->request->getPost('response_hours');
        $resolution = (int)$this->request->getPost('resolution_hours');

        if ($priority && $response && $resolution) {
            $exists = $this->db->table('tbl_ticket_sla_rules')->where('priority', $priority)->get()->getRowArray();
            if ($exists) {
                $this->db->table('tbl_ticket_sla_rules')->where('priority', $priority)->update(['response_hours' => $response, 'resolution_hours' => $resolution]);
            } else {
                $this->db->table('tbl_ticket_sla_rules')->insert(['priority' => $priority, 'response_hours' => $response, 'resolution_hours' => $resolution, 'business_hours_only' => 1]);
            }
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'SLA updated.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    public function ticketStatusAction()
    {
        $action = $this->request->getPost('action');
        $id     = (int)$this->request->getPost('id');
        $name   = trim($this->request->getPost('name') ?? '');
        $color  = trim($this->request->getPost('color') ?? '#64748b');

        if ($action === 'add' && $name) {
            $maxSort = (int)($this->db->table('tbl_ticket_statuses')->selectMax('sort_order')->get()->getRowArray()['sort_order'] ?? 0);
            $this->db->table('tbl_ticket_statuses')->insert(['name' => $name, 'color' => $color, 'sort_order' => $maxSort + 1]);
        } elseif ($action === 'edit' && $id) {
            $this->db->table('tbl_ticket_statuses')->where('id', $id)->update(['name' => $name, 'color' => $color]);
        } elseif ($action === 'delete' && $id) {
            $this->db->table('tbl_ticket_statuses')->where('id', $id)->update(['status' => 0]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Done.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * Generic CRUD action for simple master tables.
     */
    private function crudAction(string $table, string $nameField): \CodeIgniter\HTTP\ResponseInterface
    {
        $action = $this->request->getPost('action');
        $id     = (int)$this->request->getPost('id');
        $value  = trim($this->request->getPost($nameField) ?? '');

        if ($action === 'add' && $value !== '') {
            $this->db->table($table)->insert([$nameField => $value, 'status' => 1]);
        } elseif ($action === 'edit' && $id && $value !== '') {
            $this->db->table($table)->where('id', $id)->update([$nameField => $value]);
        } elseif ($action === 'delete' && $id) {
            $this->db->table($table)->where('id', $id)->update(['status' => 0]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Done.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }
}
