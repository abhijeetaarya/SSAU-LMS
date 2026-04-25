<?php

namespace Modules\Master\Controllers\CustomField;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Services\DynamicFormService;

class CustomFieldValueController extends BaseController
{
    protected $formService;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->formService = new DynamicFormService();
		
		$this->data['page_title'] 		= "";
		$this->data['page_sub_title'] 	= "";
		
    }
	
    /**
     * Handle POST from dynamic form
     */
    public function save()
    {
        $moduleKey = $this->request->getPost('module_key');
        $stageId   = $this->request->getPost('stage_id');
        $recordId  = (int)$this->request->getPost('record_id');

        // In your app, you may get current logged-in user ID from Shield/Auth
        $userId = session('user_id') ?? null;

        $postData = $this->request->getPost();

        // Remove meta fields
        unset($postData['module_key'], $postData['stage_id'], $postData['record_id']);

        $this->formService->saveValues($moduleKey, $recordId, $postData, $stageId, $userId);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => 'success',
                'message'=> 'Custom fields saved',
            ]);
        }

        return redirect()->back()->with('success', 'Custom fields saved');
    }
}
