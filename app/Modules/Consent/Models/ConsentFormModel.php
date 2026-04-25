<?php 

namespace Modules\Consent\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ConsentFormModel extends BaseModel {
	
	protected $table 				= 'consent_forms';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['key','title','status','effective_from','effective_to'];
    protected $useTimestamps 		= true;
    protected $returnType 			= 'array';
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();

    }
	
}
