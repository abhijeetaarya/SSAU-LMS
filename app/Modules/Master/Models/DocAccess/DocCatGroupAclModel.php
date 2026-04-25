<?php

namespace Modules\Master\Models\DocAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class DocCatGroupAclModel extends BaseModel
{
    
	protected $table				= 'tbl_doc_cat_group_acl';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['cat_id','group','can_view','can_upload','can_delete','status'];
    protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function byCategory(int $catId): array
    {
        $rows = $this->where(['cat_id' => $catId, 'status' => 1])->findAll();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['group']] = $r;
        }
        return $map;
    }

    public function upsertRow(int $catId, string $group, array $flags): bool
    {
        $data = [
            'cat_id'     => $catId,
            'group'      => $group,
            'can_view'   => (int)!empty($flags['can_view']),
            'can_upload' => (int)!empty($flags['can_upload']),
            'can_delete' => (int)!empty($flags['can_delete']),
            'status'     => 1,
        ];

        $existing = $this->where(['cat_id'=>$catId,'group'=>$group])->first();
        if ($existing) {
            return (bool)$this->update($existing['id'], $data);
        }
        return (bool)$this->insert($data);
    }
	
}
