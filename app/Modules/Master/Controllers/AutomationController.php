<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;

class AutomationController extends BaseController
{
    /**
     * GET /master/automations
     */
    public function index()
    {
        $db = db_connect();
        $this->data['title'] = 'Automations';
        $this->data['automations'] = $db->table('tbl_automations a')
            ->select('a.*, u.alias_name as created_by_name,
                      (SELECT COUNT(*) FROM tbl_automation_logs al WHERE al.automation_id = a.id) as run_count,
                      (SELECT MAX(al2.executed_at) FROM tbl_automation_logs al2 WHERE al2.automation_id = a.id) as last_run')
            ->join('users_list u', 'u.id = a.created_by', 'left')
            ->orderBy('a.priority', 'ASC')
            ->orderBy('a.id', 'DESC')
            ->get()->getResultArray();

        return view('\Modules\Master\Views\automation\index', $this->data);
    }

    /**
     * GET /master/automations/form-data — returns dropdown data for the builder
     */
    public function formData()
    {
        $db = db_connect();
        return $this->response->setJSON([
            'triggers' => $this->triggerDefinitions(),
            'tags'     => $db->table('tbl_tags')->select('id, name, color')->where('is_active', 1)->orderBy('sort_order')->get()->getResultArray(),
            'mail_templates' => $db->table('mail_templates')->select('id, code as template_code, name')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'sms_templates'  => $db->table('sms_templates')->select('id, code as template_code, name')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'fields' => $this->fieldDefinitions(),
            'operators' => ['=','!=','>','<','>=','<=','contains','not_contains','in','not_in','empty','not_empty'],
        ]);
    }

    protected function triggerDefinitions(): array
    {
        return [
            ['event' => 'lead.created',        'label' => 'Lead Created',         'icon' => 'fa-plus-circle',   'has_config' => false],
            ['event' => 'status.changed',       'label' => 'Status Changed',       'icon' => 'fa-exchange-alt',  'has_config' => true, 'config_fields' => ['field','from','to']],
            ['event' => 'field.updated',        'label' => 'Field Updated',        'icon' => 'fa-edit',          'has_config' => true, 'config_fields' => ['field']],
            ['event' => 'tag.added',            'label' => 'Tag Added',            'icon' => 'fa-tag',           'has_config' => true, 'config_fields' => ['tag_id']],
            ['event' => 'tag.removed',          'label' => 'Tag Removed',          'icon' => 'fa-tag',           'has_config' => true, 'config_fields' => ['tag_id']],
            ['event' => 'quotation.approved',   'label' => 'Quotation Approved',   'icon' => 'fa-check-circle',  'has_config' => false],
            ['event' => 'payment.received',     'label' => 'Payment Received',     'icon' => 'fa-dollar-sign',   'has_config' => false],
            ['event' => 'task.completed',       'label' => 'Task Completed',       'icon' => 'fa-tasks',         'has_config' => true, 'config_fields' => ['task_id']],
        ];
    }

    protected function fieldDefinitions(): array
    {
        return [
            ['key' => 'state',         'label' => 'State',          'type' => 'string'],
            ['key' => 'suburb',        'label' => 'Suburb',         'type' => 'string'],
            ['key' => 'feedback',      'label' => 'Feedback',       'type' => 'string'],
            ['key' => 'output',        'label' => 'Output',         'type' => 'number'],
            ['key' => 'reason',        'label' => 'Reason',         'type' => 'number'],
            ['key' => 'system_type',   'label' => 'System Type',    'type' => 'string'],
            ['key' => 'system_size',   'label' => 'System Size kW', 'type' => 'number'],
            ['key' => 'sales_rep_id',  'label' => 'Sales Rep ID',   'type' => 'number'],
            ['key' => 'vendor_id',     'label' => 'Vendor ID',      'type' => 'number'],
            ['key' => 'lead_source',   'label' => 'Lead Source',    'type' => 'number'],
            ['key' => 'sale_status',   'label' => 'Sale Status',    'type' => 'string'],
            ['key' => 'tags',          'label' => 'Tags',           'type' => 'tags'],
        ];
    }

    /**
     * POST /master/automations/save
     */
    public function save()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $id   = (int)$this->request->getPost('id');
        $name = trim($this->request->getPost('name') ?? '');

        if (!$name) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Name is required.']);
        }

        $data = [
            'name'              => $name,
            'description'       => trim($this->request->getPost('description') ?? ''),
            'trigger_event'     => trim($this->request->getPost('trigger_event') ?? ''),
            'trigger_config'    => $this->request->getPost('trigger_config') ?: null,
            'conditions'        => $this->request->getPost('conditions') ?: null,
            'actions'           => $this->request->getPost('actions') ?: null,
            'run_once_per_lead' => (int)($this->request->getPost('run_once_per_lead') ?? 0),
            'priority'          => (int)($this->request->getPost('priority') ?? 10),
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        $db = db_connect();
        if ($id) {
            $db->table('tbl_automations')->where('id', $id)->update($data);
            $msg = 'Automation updated.';
        } else {
            $data['is_active']  = 1;
            $data['created_by'] = (int)user_id();
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('tbl_automations')->insert($data);
            $id  = (int)$db->insertID();
            $msg = 'Automation created.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg, 'id' => $id]);
    }

    /**
     * POST /master/automations/delete
     */
    public function delete()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        $db = db_connect();
        $db->table('tbl_automation_logs')->where('automation_id', $id)->delete();
        $db->table('tbl_automation_lead_history')->where('automation_id', $id)->delete();
        $db->table('tbl_automations')->where('id', $id)->delete();
        return $this->jsonResponse(['error' => 'No', 'message' => 'Automation deleted.']);
    }

    /**
     * POST /master/automations/toggle-status
     */
    public function toggleStatus()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id  = (int)$this->request->getPost('id');
        $row = db_connect()->table('tbl_automations')->select('is_active')->where('id', $id)->get()->getRowArray();
        $new = ((int)($row['is_active'] ?? 0)) ? 0 : 1;
        db_connect()->table('tbl_automations')->where('id', $id)->update(['is_active' => $new]);
        return $this->jsonResponse(['error' => 'No', 'message' => $new ? 'Activated.' : 'Deactivated.']);
    }

    /**
     * POST /master/automations/duplicate
     */
    public function duplicate()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id  = (int)$this->request->getPost('id');
        $row = db_connect()->table('tbl_automations')->where('id', $id)->get()->getRowArray();
        if (!$row) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found.']);

        unset($row['id']);
        $row['name']       = $row['name'] . ' (Copy)';
        $row['is_active']  = 0;
        $row['created_by'] = (int)user_id();
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = date('Y-m-d H:i:s');
        db_connect()->table('tbl_automations')->insert($row);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Duplicated.']);
    }

    /**
     * GET /master/automations/logs/{id}
     */
    public function logs(int $id)
    {
        $logs = db_connect()->table('tbl_automation_logs')
            ->where('automation_id', $id)
            ->orderBy('id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        return $this->response->setJSON($logs);
    }
}
