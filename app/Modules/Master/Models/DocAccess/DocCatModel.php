<?php

namespace Modules\Master\Models\DocAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class DocCatModel extends BaseModel
{
    
	protected $table				= 'tbl_doc_cat';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['name', 'status'];
    protected $useTimestamps 		= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function activeList(): array
    {
        return $this->select('id, name, status')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }
	
}
