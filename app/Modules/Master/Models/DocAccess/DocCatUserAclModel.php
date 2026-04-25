<?php

namespace Modules\Master\Models\DocAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class DocCatUserAclModel extends BaseModel
{
    
	protected $table				= 'tbl_doc_cat_user_acl';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['cat_id','user_id','mode','can_view','can_upload','can_delete','status'];
    protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function listByCategory(int $catId): array
    {
        return $this->where(['cat_id'=>$catId,'status'=>1])
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function upsertRow(int $catId, int $userId, string $mode, array $flags): bool
    {
        $mode = ($mode === 'deny') ? 'deny' : 'allow';

        $data = [
            'cat_id'     => $catId,
            'user_id'    => $userId,
            'mode'       => $mode,
            'can_view'   => (int)!empty($flags['can_view']),
            'can_upload' => (int)!empty($flags['can_upload']),
            'can_delete' => (int)!empty($flags['can_delete']),
            'status'     => 1,
        ];

        $existing = $this->where(['cat_id'=>$catId,'user_id'=>$userId])->first();
        if ($existing) {
            return (bool)$this->update($existing['id'], $data);
        }
        return (bool)$this->insert($data);
    }
	
}
