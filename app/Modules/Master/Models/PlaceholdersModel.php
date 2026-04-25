<?php

namespace Modules\Master\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class PlaceholdersModel extends BaseModel
{
	
	protected $table         = 'tbl_placeholders';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'scope','owner_user_id','group_key','label','token','placeholder',
        'description','example','sort_order','is_active',
        'created_by','updated_by','created_at','updated_at'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function activeForUser(int $userId, array $allowedScopes = ['system','common','user']): array
    {
        $b = $this->builder()
            ->where('is_active', 1)
            ->groupStart()
                ->groupStart()
                    ->whereIn('scope', array_values(array_intersect($allowedScopes, ['system','common'])))
                    ->where('owner_user_id', null)
                ->groupEnd();

        if (in_array('user', $allowedScopes, true)) {
            $b->orGroupStart()
                ->where('scope', 'user')
                ->where('owner_user_id', $userId)
            ->groupEnd();
        }

        $b->groupEnd()
          ->orderBy('group_key', 'ASC')
          ->orderBy('sort_order', 'ASC')
          ->orderBy('label', 'ASC');

        return $b->get()->getResultArray();
    }
	
}
