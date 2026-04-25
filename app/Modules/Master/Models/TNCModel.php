<?php

namespace Modules\Master\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use App\Entities\AppSetting;

class TNCModel extends BaseModel
{
    protected $table            = 'tbl_tnc';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [ 'tnc', 'system_type', 'status', 'version_no', 'created_at','updated_at','created_by','updated_by'];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
