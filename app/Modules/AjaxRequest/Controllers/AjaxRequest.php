<?php 

namespace Modules\AjaxRequest\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Leads\Services\LeadOptionsService;

class AjaxRequest extends BaseController
{
	protected $leadModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
    }
	
	public function getCaseStatus(){
		
        $ctx 			= $this->ctx();
        $case_status 	= (int) $this->request->getGet('case_status') ?? "";
        $opt = new LeadOptionsService();
		
		$options = $opt->getCaseStatus();
		
		$results = array_map(function ($option) {
			return [
				'id'         => (string) $option['id'],
				'text'       => $option['case_status'],
				'color_code' => $option['color_code'],
				'order_no'   => $option['order_no'],
				'status'     => $option['status'],
			];
		}, $options);
		
        return $this->response->setJSON( $results );
    }
	
	public function salesreps(){
		
        $ctx 			= $this->ctx();
        $opt 			= new LeadOptionsService();
		
		$options 		= $opt->salesReps();
		
		$results = array_map(function ($option) {
			return [
				'id'         => (string) $option['id'],
				'text'       => $option['name'],
			];
		}, $options);
		
        return $this->response->setJSON( $results );
    }
	
	
}
