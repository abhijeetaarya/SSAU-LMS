<?php

namespace Modules\Master\Models\ImageGallery;

use CodeIgniter\Model;
use App\Models\BaseModel;

class GalleryFolderGroupAclModel extends BaseModel
{
    
	protected $table      = 'tbl_gallery_folder_group_acl';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'folder_id','group_id','can_view','can_upload','can_download','can_delete','status'
    ];
    protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
	
}
