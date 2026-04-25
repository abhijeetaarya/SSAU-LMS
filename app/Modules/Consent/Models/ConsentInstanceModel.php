<?php 

namespace Modules\Consent\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ConsentInstanceModel extends Model {
	
	protected $table = 'consent_instances';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'consent_form_id','consent_version','module','record_id',
        'status','token','sent_at','opened_at','submitted_at','signed_at','locked_at',
        'pdf_url','pdf_generated_at','created_by', 'resolved_html'
    ];
    protected $useTimestamps = true;
    protected $returnType = 'array';

	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function byToken(string $token): ?array
    {
        return $this->where('token',$token)->first();
    }
	
	public function consent_by_lead( int $lead_id): ?array
    {
		
		$builder = $this->db->table('consent_instances i');
		$builder->select("i.*, cf.title as consent_form, ur.alias_name as created_by");
		$builder->join('consent_forms cf', 'cf.id = i.consent_form_id');
		$builder->join('users_list ur', ' ur.id = i.created_by', 'LEFT');
		$builder->where('i.module', 'leads');
		$builder->where('i.record_id', $lead_id);
		$builder->orderBy('id','DESC');
		$query = $builder->get();
		$instances = $query->getResultArray();
		
        return $instances;
    }
	
}
