<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Salesform\Controllers\SalesformController;
use Modules\Salesform\Models\LeadTaskModel;

class LeadTasksController extends SalesformController
{
	
	protected LeadTaskModel $taskModel;

	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->taskModel = new LeadTaskModel();
		
    }
	
    protected function currentUserGroupIds(): array
    {
        if (!function_exists('user')) {
            return [];
        }
        $user = user();
        if (!$user) return [];

        $db = \Config\Database::connect();
        $rows = $db->table('auth_groups_users')
            ->select('group_id')
            ->where('user_id', $user->id)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'group_id'));
    }

    /**
     * View fragment: tasks for a specific lead.
     * You can load it inline or via AJAX.
     */
    public function listByLead(int $leadId)
    {
        $userId   = (int) user_id();
        $groupIds = $this->currentUserGroupIds();

        $tasks = $this->taskModel->getTasksForLead($leadId);

        $data = [
            'leadId'   => $leadId,
            'tasks'    => $tasks,
            'groupIds' => $groupIds,
        ];

        return view('Modules\Tasks\Views\lead_tasks', $data);
    }

	
}
