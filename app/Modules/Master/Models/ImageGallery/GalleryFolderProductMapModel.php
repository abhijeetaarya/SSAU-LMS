<?php

namespace Modules\Master\Models\ImageGallery;

use CodeIgniter\Model;
use App\Models\BaseModel;

class GalleryFolderProductMapModel extends BaseModel
{
    
	protected $table      = 'tbl_gallery_folder_product_map';
    protected $primaryKey = 'id';
    protected $allowedFields = ['folder_id','pid','status'];
    protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
	
}
