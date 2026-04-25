<?php 

namespace Modules\Consent\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ConsentFormFieldModel extends Model {
	
	protected $table = 'consent_form_fields';
    protected $primaryKey = 'id';
    protected $allowedFields = ['consent_form_id','field_id','sort_order','is_required'];
    protected $useTimestamps = false;
    protected $returnType = 'array';

	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getFieldIds(int $consentFormId): array
    {
        $rows = $this->select('field_id')->where('consent_form_id',$consentFormId)->orderBy('sort_order')->findAll();
        return array_map(fn($r)=>(int)$r['field_id'], $rows);
    }
	
}
