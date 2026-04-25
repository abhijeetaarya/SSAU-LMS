<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class GalleryImageModel extends BaseModel
{
	
	protected $table      = 'tbl_gallery_image';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'folder_id','lead_id','sid','title','file_name','mime','file_size','s3_key','status','added_by','created_at'
    ];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function active(): self { return $this->where('status', 1); }

}
