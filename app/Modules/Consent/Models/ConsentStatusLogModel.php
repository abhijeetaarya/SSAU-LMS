<?php 

namespace Modules\Consent\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ConsentStatusLogModel  extends Model {
	
	protected $table = 'consent_status_logs';
    protected $primaryKey = 'id';
    protected $allowedFields = ['consent_instance_id','old_status','new_status','note','changed_by','ip_address','created_at'];
    protected $useTimestamps = false;
    protected $returnType = 'array';

	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
}
