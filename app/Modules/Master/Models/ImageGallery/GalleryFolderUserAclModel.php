<?php

namespace Modules\Master\Models\ImageGallery;

use CodeIgniter\Model;
use App\Models\BaseModel;

class GalleryFolderUserAclModel extends BaseModel
{
    
	protected $table      = 'tbl_gallery_folder_user_acl';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'folder_id','user_id','mode','can_view','can_upload','can_download','can_delete','status'
    ];
    protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
}
