<?php 

namespace Modules\Consent\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ConsentSignatureModel  extends Model {
	
	protected $table = 'consent_signatures';
    protected $primaryKey = 'id';
    protected $allowedFields = ['consent_instance_id','signer_name','signer_email','signature_data','signed_ip','signed_user_agent','created_at'];
    protected $useTimestamps = false;
    protected $returnType = 'array';

	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
}
