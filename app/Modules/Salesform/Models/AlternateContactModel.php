<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class AlternateContactModel extends BaseModel
{
	protected $table            = 'tbl_alternate_contact';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['lead_id', 'title', 'first_name', 'last_name', 'phone_no', 'mobile_no', 'email', 'contact_type', 'added_by'];
	protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	
	protected function initialize(): void
    {
        parent::initialize();
    }
	
}
