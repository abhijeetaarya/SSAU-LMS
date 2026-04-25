<?php

namespace Modules\Followup\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Followup\Models\NotificationModel;


class NotificationController extends BaseController
{
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
	}
	
    public function index()
    {
        $userId = user_id();
        if ($userId <= 0) return $this->response->setJSON(['ok'=>false,'msg'=>'Unauthorized'])->setStatusCode(401);

        $m = new NotificationModel();
        $rows = $m->where('user_id', $userId)->orderBy('id','DESC')->findAll(50);

        return $this->response->setJSON([
            'ok'=>true,
            'rows'=>$rows,
            'unread'=>$m->unreadCount($userId)
        ]);
    }

    public function markRead()
    {
        $userId = user_id();
        if ($userId <= 0) return $this->response->setJSON(['ok'=>false,'msg'=>'Unauthorized'])->setStatusCode(401);

        $id = (int)$this->request->getPost('id');

        $m = new NotificationModel();
        $row = $m->where('id',$id)->where('user_id',$userId)->first();
        if (!$row) return $this->response->setJSON(['ok'=>false,'msg'=>'Not found']);

        $m->update($id, ['is_read'=>1,'read_on'=>date('Y-m-d H:i:s')]);

        return $this->response->setJSON(['ok'=>true,'unread'=>$m->unreadCount($userId)]);
    }
	
	public function readAll()
	{
		$userId = user_id();
		if ($userId <= 0) {
			return $this->response->setJSON(['ok'=>false,'msg'=>'Unauthorized'])->setStatusCode(401);
		}

		$m = new \Modules\Followup\Models\NotificationModel();

		$m->where('user_id', $userId)
		  ->where('is_read', 0)
		  ->set([
			  'is_read' => 1,
			  'read_on' => date('Y-m-d H:i:s'),
		  ])->update();

		return $this->response->setJSON([
			'ok' => true,
			'unread' => $m->unreadCount($userId),
		]);
	}
	
}
