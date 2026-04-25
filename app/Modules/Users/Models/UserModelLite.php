<?php

namespace Modules\Users\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class UserModelLite extends BaseModel
{
	
	protected $table 			= 'users_list'; // change to users if needed
    protected $primaryKey 		= 'user_id';
    protected $allowedFields 	= ['alias_name', 'first_name', 'last_name', 'vendor_id', 'group_name', 'reporting_manager_id' ];
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
    }
	
    public function asDropdown(string $labelField = 'alias_name')
    {
        return $this->select("id, {$labelField} as label");
    }
	
}
