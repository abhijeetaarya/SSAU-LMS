<?php

namespace Modules\Users\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class UserProfileModel extends BaseModel
{
	
	protected $table 			= 'tbl_users_profile'; // change to users if needed
    protected $primaryKey 		= 'user_id';
	protected $useAutoIncrement = false;
    protected $allowedFields 	= [
		'user_id', 'address', 'suburb', 'state', 'postcode', 'presonal_email', 'emergency_contact_name', 'emergency_contact_no', 'date_of_birth', 'married', 'marriage_anniversary', 'bank_name', 'account_name', 'account_no', 'bsb', 'joining_date', 'last_working_date'
	];
	
	protected $useTimestamps = false;
	protected bool $autoUserstamp 	= false;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);	
    }
	
	public function user_information( $user_id ){
		
		$builder = $this->db->table('users_list ul');
		$builder->select("ul.id, ul.first_name, ul.last_name, ul.phone_no, ul.alias_name, ul.profile_pic, ul.last_active, ul.group_name, ul.email, user_id, address, suburb, state, postcode, presonal_email, emergency_contact_name, emergency_contact_no, joining_date, date_of_birth, married, marriage_anniversary, last_working_date, bank_name, account_name, account_no, bsb ");
		$builder->join('tbl_users_profile up','up.user_id = ul.id', 'LEFT OUTER');
		$builder->where('ul.id', $user_id);
		//$sql = $builder->getCompiledSelect();
		//echo $sql;die;
		$query = $builder->get();
		return $query->getRowArray();
		
	}
	
}
