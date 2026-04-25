<?php

namespace Modules\Master\Controllers\Task;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\Task\TaskRuleModel;
use Modules\Master\Models\Task\TaskRuleConditionModel;
use Modules\Master\Models\Task\TaskRuleTaskModel;
use Modules\Master\Models\Task\TaskMasterModel;

class TaskRuleController extends BaseController
{
    protected TaskRuleModel $ruleModel;
    protected TaskRuleConditionModel $condModel;
    protected TaskRuleTaskModel $ruleTaskModel;
    protected TaskMasterModel $taskModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->ruleModel     = new TaskRuleModel();
        $this->condModel     = new TaskRuleConditionModel();
        $this->ruleTaskModel = new TaskRuleTaskModel();
        $this->taskModel     = new TaskMasterModel();
    }

    public function index()
    {
        $data['title'] = 'Task Rules';
        $data['rules'] = $this->ruleModel
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('Modules\Master\Views\task_master\task_rules\rule_list', array_merge($this->data, $data));
    }

    public function create()
    {
        if ($this->request->getMethod() === 'POST') {
            return $this->saveRule();
        }

        $data['title']         = 'Create Task Rule';
        $data['rule']          = null;
        $data['selectedTasks'] = [];
        $data['tasks']         = $this->getAllTasks();
        $data['actionUrl']     = base_url('tasks/task-rules/create');
        $data['existingRules'] = null;

        return view('Modules\Master\Views\task_master\task_rules\rule_form', array_merge($this->data, $data));
    }

    public function edit(int $id)
    {
        $rule = $this->ruleModel->find($id);
        if (! $rule) {
            return redirect()->to('tasks/task-rules')->with('error', 'Rule not found');
        }

        if ($this->request->getMethod() === 'POST') {
            return $this->saveRule($id);
        }

        $conds   = $this->condModel->getByRule($id);
        $qbRules = $this->convertConditionsToQB($conds);

        $data['title']         = 'Edit Task Rule';
        $data['rule']          = $rule;
        $data['selectedTasks'] = $this->ruleTaskModel->getTaskIdsForRule($id);
        $data['tasks']         = $this->getAllTasks();
        $data['actionUrl']     = base_url('tasks/task-rules/edit/' . $id);
        $data['existingRules'] = json_encode($qbRules, JSON_UNESCAPED_UNICODE);

        return view('Modules\Master\Views\task_master\task_rules\rule_form', array_merge($this->data, $data));
    }

    protected function saveRule(?int $id = null)
    {
        $rules = [
            'rule_name'     => 'required|min_length[3]|max_length[150]',
            'trigger_event' => 'required|max_length[50]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->with('errors', $this->validator->getErrors())
                ->withInput();
        }

        $post = $this->request->getPost();

        $data = [
            'rule_name'     => (string) $post['rule_name'],
            'description'   => (string) ($post['description'] ?? ''),
            'trigger_event' => (string) $post['trigger_event'],
            'is_active'     => 1,
        ];

        $userId = (int) user_id();

        if ($id === null) {
            $data['created_by'] = $userId;
            $data['created_at'] = date('Y-m-d H:i:s');
            $ruleId = $this->ruleModel->insert($data, true);
        } else {
            $data['updated_by'] = $userId;
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->ruleModel->update($id, $data);
            $ruleId = $id;
        }

        // Save selected tasks
        $taskIds = (array) ($post['task_ids'] ?? []);
        $this->ruleTaskModel->replaceForRule($ruleId, $taskIds);

        // Save QueryBuilder conditions
        $qbJson = $post['rules_json'] ?? '';
        $this->saveQBConditions($ruleId, $qbJson);

        return redirect()->to('tasks/task-rules')
            ->with('success', 'Rule saved successfully.');
    }

    public function delete(int $id, int $status)
    {
        $rule = $this->ruleModel->find($id);
        if (! $rule) {
            return redirect()->to('tasks/task-rules')->with('error', 'Rule not found');
        }

        $newStatus = ($status == 1) ? 0 : 1;
        $this->ruleModel->update($id, ['is_active' => $newStatus]);

        $msg = $newStatus ? 'Rule activated successfully.' : 'Rule deactivated successfully.';
        return redirect()->to('tasks/task-rules')->with('success', $msg);
    }

    protected function getAllTasks(): array
    {
        return $this->taskModel
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('task_name', 'ASC')
            ->findAll();
    }

    protected function saveQBConditions(int $ruleId, ?string $rulesJson): void
    {
        $rulesJson = (string) $rulesJson;

        if ($rulesJson === '') {
            $this->condModel->replaceForRule($ruleId, []);
            return;
        }

        $data = json_decode($rulesJson, true);
        if (! is_array($data) || empty($data['rules'])) {
            $this->condModel->replaceForRule($ruleId, []);
            return;
        }

        $rows = [];
        $this->flattenQB($ruleId, $data, $rows, 1);
        $this->condModel->replaceForRule($ruleId, $rows);
    }

    protected function flattenQB(int $ruleId, array $group, array &$rows, int $logicGroup): void
    {
        if (empty($group['rules']) || ! is_array($group['rules'])) {
            return;
        }

        foreach ($group['rules'] as $r) {
            if (isset($r['rules']) && is_array($r['rules'])) {
                $this->flattenQB($ruleId, $r, $rows, $logicGroup + 1);
                continue;
            }

            if (empty($r['field']) || empty($r['operator'])) {
                continue;
            }

            $value = '';
            if (array_key_exists('value', $r)) {
                $value = is_array($r['value']) ? implode(',', $r['value']) : (string) $r['value'];
            }

            $rows[] = [
                'rule_id'     => $ruleId,
                'field'       => (string) $r['field'],
                'operator'    => (string) $r['operator'],
                'value'       => $value,
                'logic_group' => $logicGroup,
            ];
        }
    }

    protected function convertConditionsToQB(array $conds): array
    {
        if (empty($conds)) {
            return ['condition' => 'AND', 'rules' => []];
        }

        $rules = [];
        foreach ($conds as $c) {
            $val = $c['value'];

            // If operator is in/not_in, convert CSV string to array
            $op = strtolower($c['operator']);
            if (in_array($op, ['in', 'not_in'], true)) {
                $val = array_map('trim', explode(',', $c['value']));
            }

            $rules[] = [
                'id'       => $c['field'],
                'field'    => $c['field'],
                'operator' => $c['operator'],
                'value'    => $val,
            ];
        }

        return ['condition' => 'AND', 'rules' => $rules];
    }
}
