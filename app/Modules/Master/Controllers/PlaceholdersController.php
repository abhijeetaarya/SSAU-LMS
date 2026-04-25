<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\PlaceholdersModel;

class PlaceholdersController extends BaseController
{
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

	}
	
	public function list()
    {
        
        $userId = (int) user_id();

        $model = new PlaceholdersModel();

        // filter by context ?context=lead/invoice
        $context = (string) ($this->request->getGet('context') ?? '');
        $rows = $model->activeForUser($userId);

        if ($context !== '') {
            
            $rows = array_values(array_filter($rows, fn($r) => $r['group_key'] === $context));
        }

        $out = array_map(function($r){
            return [
                'group'       => $r['group_key'],
                'label'       => $r['label'],
                'placeholder' => $r['placeholder'],
                'token'       => $r['token'],
                'example'     => $r['example'],
                'description' => $r['description'],
            ];
        }, $rows);

        return $this->response->setJSON([
            'status' => 'ok',
            'data'   => $out,
        ]);
    }
	
}
