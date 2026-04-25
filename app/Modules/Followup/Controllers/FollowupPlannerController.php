<?php

namespace Modules\Followup\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Followup\Models\FollowupModel;


class FollowupPlannerController extends BaseController
{
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
	}
	
    public function index()
    {
        if (user_id() <= 0) return redirect()->to(site_url('login'));
        return view('\Modules\Followup\Views\planner', $this->data);
    }

    public function data()
    {
        $userId = user_id();
        if ($userId <= 0) return $this->response->setJSON(['ok'=>false,'msg'=>'Unauthorized'])->setStatusCode(401);

        $from = (string)$this->request->getGet('from');
        $to   = (string)$this->request->getGet('to');

        if (!$from || !$to) {
            return $this->response->setJSON(['ok'=>false,'msg'=>'from/to required']);
        }

        $b = (new FollowupModel())->builder();
        $b->from('tbl_follow_up fu')
          ->select("fu.*, l.company_name, CONCAT_WS(' ', l.first_name, l.last_name) as customer_name, l.mobile_no, l.phone_no", false)
          ->join('leads l', 'l.id = fu.lead_id', 'left')
          ->where('fu.added_by', $userId)
          ->where('fu.follow_status !=', 'Close')
          ->where('fu.next_action_date >=', $from)
          ->where('fu.next_action_date <=', $to)
          ->orderBy('fu.next_action_date','ASC')
          ->orderBy('fu.next_action_time','ASC')
          ->orderBy('fu.priority','ASC')
          ->orderBy('fu.interaction_at','DESC');

        $rows = $b->get()->getResultArray();
        return $this->response->setJSON(['ok'=>true,'rows'=>$rows]);
    }
	
}
