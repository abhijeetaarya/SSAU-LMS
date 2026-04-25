<?php

namespace Modules\Calendar\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class CalendarController extends BaseController
{
	protected $calendar_model;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->calendar_model 	= model('\Modules\Calendar\Models\CalendarModel', true, $this->db);
		
	}
	
    public function index()
    {
		
        return view("\Modules\Calendar\Views\index", $this->data);
    }
	
	public function appt_list(){

		$data = $this->calendar_model->get_appt_list($this->ctx());
		return $this->response->setJSON($data);
	}
	
}
