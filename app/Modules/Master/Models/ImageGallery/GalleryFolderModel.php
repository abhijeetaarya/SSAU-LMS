<?php

namespace Modules\Master\Models\ImageGallery;

use CodeIgniter\Model;
use App\Models\BaseModel;

class GalleryFolderModel extends BaseModel
{
    
	protected $table      = 'tbl_gallery_folder';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'parent_id', 'inherit_acl', 'name', 'description', 'dependency_mode', 'status', 'created_by', 'created_at'
    ];
    protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function active(): self
    {
        return $this->where('status', 1);
    }
	
}
