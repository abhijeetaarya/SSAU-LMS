<?php

namespace Modules\Users\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class OpenSolarRoleMapModel extends BaseModel
{
	
	protected $table = 'opensolar_role_map';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'crm_rep_id','opensolar_role_url','opensolar_role_id','opensolar_role_email','opensolar_role_name',
        'created_at','updated_at'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
	protected bool $autoUserstamp 	= false;
	
    public function getRoleUrlForRep(int $repId): ?string
    {
        $row = $this->select('opensolar_role_url')->where('crm_rep_id', $repId)->first();
        return $row['opensolar_role_url'] ?? null;
    }
	
}
