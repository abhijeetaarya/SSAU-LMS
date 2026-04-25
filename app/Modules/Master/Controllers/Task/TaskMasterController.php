<?php

namespace Modules\Master\Controllers\Task;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\Task\TaskMasterModel;
use Modules\Master\Models\Task\TaskMasterGroupModel;
use Modules\Master\Models\Task\TaskDependencyModel;
use Modules\Master\Models\Task\TaskTransitionModel;

class TaskMasterController extends BaseController
{
    
	protected TaskMasterModel $taskModel;
    protected TaskMasterGroupModel $taskGroupModel;
	protected TaskDependencyModel $taskDepModel;
	protected TaskTransitionModel $taskTransitionModel;
	
    public function __construct()
    {
        $this->taskModel      = new TaskMasterModel();
        $this->taskGroupModel = new TaskMasterGroupModel();
		$this->taskDepModel   = new TaskDependencyModel();
		$this->taskTransitionModel = new TaskTransitionModel();
    }

    public function index()
    {
        $data['title'] = 'Task Master';
        $data['tasks'] = $this->taskModel
            ->orderBy('sort_order', 'ASC')
            ->orderBy('task_name', 'ASC')
            ->findAll();

        return view('Modules\Master\Views\task_master\task_list', array_merge( $this->data, $data));
    }
	
	public function task_form(){
		
		$this->data['action'] 	= (string)$this->request->getPost('action');
		$this->data['id'] 		= (int)$this->request->getPost('id');
		$this->data['arGroups'] = $this->getAllUserGroups();
		
		$this->data['tasksAll'] = $this->taskModel->orderBy('sort_order','ASC')->orderBy('task_name','ASC')->findAll();
		
		$this->data['arTask']			= [];
		$this->data['groupIds']			= [];
		$this->data['dependencyIds']   	= [];
		$this->data['transitionsByTo']  = [];
		if($this->data['action'] == "Edit"){
			$this->data['arTask']			= $this->taskModel->find($this->data['id']);
			$this->data['groupIds']			= $this->taskGroupModel->getGroupIdsForTask($this->data['id']);
			$this->data['dependencyIds'] 	= $this->taskDepModel->getDependencyIdsForTask($this->data['id']);
			$this->data['tasksAll'] 		= $this->taskModel->orderBy('sort_order','ASC')->where('id !=', $this->data['id'] )->orderBy('task_name','ASC')->findAll();
			
			// Load existing transitions (completed trigger) for this task
			$transitions = $this->taskTransitionModel
				->where('from_task_id', $this->data['id'])
				->where('trigger_status', 'completed')
				->findAll();

			$byTo = [];
			foreach ($transitions as $row) {
				$byTo[(int)$row['to_task_id']] = $row;
			}
			$this->data['transitionsByTo'] = $byTo;
			
		}
		
		return view('Modules\Master\Views\task_master\task_form', $this->data );
		
	}
	
    public function task_form_post()
	{
		$action = (string)$this->request->getPost('action');
		$id     = (int)$this->request->getPost('id');

		$rules = [
			'task_name'      => 'required',
			'user_group_ids' => 'required'
		];

		if (!$this->validate($rules)) {

			return $this->response->setJSON([
				'error'   => 'Yes',
				'errors'  => $this->validator->getErrors(),
				'message' => 'Please provide required fields',
			]);
		}

		$post = $this->request->getPost();

		$data = [
			'task_name'            => (string) $post['task_name'],
			'task_desc'            => (string) ($post['task_desc'] ?? ''),
			'default_due_days'     => (int) ($post['default_due_days'] ?? 0),
			'is_active'            => 1,
			'is_default_all_leads' => isset($post['is_default_all_leads']) ? 1 : 0,
			'sort_order'           => (int) ($post['sort_order'] ?? 0),
		];

		$userId = (int) user_id();

		// transitions data from form
		$transitionsPost = (array) ($post['transitions'] ?? []);

		if ($id === 0) {
			// -------------- CREATE --------------
			$data['created_by'] = $userId;
			$data['created_at'] = date('Y-m-d H:i:s');

			$taskId = $this->taskModel->insert($data, true);

			$groupIds = (array) ($post['user_group_ids'] ?? []);
			$this->taskGroupModel->replaceGroupsForTask($taskId, $groupIds);

			$depIds = (array) ($post['dependency_task_ids'] ?? []);
			$this->taskDepModel->replaceForTask($taskId, $depIds);

			// Save transitions (automation)
			$this->saveTaskTransitions($taskId, $transitionsPost);

			return $this->response->setJSON([
				'error'   => 'No',
				'errors'  => [],
				'message' => 'Task created successfully',
			]);
		}

		// -------------- UPDATE --------------

		$data['updated_by'] = $userId;
		$data['updated_at'] = date('Y-m-d H:i:s');

		$this->taskModel->update($id, $data);

		$groupIds = (array) ($post['user_group_ids'] ?? []);
		$this->taskGroupModel->replaceGroupsForTask($id, $groupIds);

		$depIds = (array) ($post['dependency_task_ids'] ?? []);
		$this->taskDepModel->replaceForTask($id, $depIds);

		// Save transitions (automation)
		$this->saveTaskTransitions($id, $transitionsPost);

		return $this->response->setJSON([
			'error'   => 'No',
			'errors'  => [],
			'message' => 'Task updated successfully',
		]);
	}

    public function delete(int $id, int $status )
    {
        $task = $this->taskModel->find($id);
        if (!$task) {
            return redirect()->to('tasks')->with('error', 'Task not found');
        }

        $this->taskModel->update($id, [
			'is_active' => ($status == 1 ? 0:1)
		]);
        return redirect()->to('tasks')->with('success', 'Task status changed successfully.');
    }
	
	
	/**
	 * Save task transitions (automation rules) for "completed" trigger.
	 *
	 * @param int   $fromTaskId
	 * @param array $transitionsPost  structure: [to_task_id => ['enabled' => '1', 'offset_due_days' => '']]
	 */
	protected function saveTaskTransitions(int $fromTaskId, array $transitionsPost): void
	{
		// delete existing completed transitions for this from_task
		$this->taskTransitionModel
			->where('from_task_id', $fromTaskId)
			->where('trigger_status', 'completed')
			->delete();

		if (empty($transitionsPost)) {
			return;
		}

		$sortOrder = 1;
		foreach ($transitionsPost as $toTaskId => $row) {
			$toTaskId = (int) $toTaskId;

			// only process if checkbox ticked
			if (empty($row['enabled'])) {
				continue;
			}

			$offset = null;
			if (isset($row['offset_due_days']) && $row['offset_due_days'] !== '') {
				$offset = (int) $row['offset_due_days'];
			}

			$this->taskTransitionModel->insert([
				'from_task_id'    => $fromTaskId,
				'to_task_id'      => $toTaskId,
				'trigger_status'  => 'completed',
				'offset_due_days' => $offset,
				'is_active'       => 1,
				'sort_order'      => $sortOrder++,
			]);
		}
	}
	
	
    /**
     * Replace with your real groups table (Shield auth_groups, etc.).
     */
    protected function getAllUserGroups(): array
    {
        
		return $this->db->table('groups')->orderBy('display_name','ASC')->get()->getResultArray();

        // // placeholder
        // return [
            // ['id' => 1, 'name' => 'Admin'],
            // ['id' => 2, 'name' => 'Installer'],
            // ['id' => 3, 'name' => 'Accounts'],
            // ['id' => 4, 'name' => 'Sales'],
        // ];
    }
	
}
