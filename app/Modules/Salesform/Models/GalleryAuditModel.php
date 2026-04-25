<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class GalleryAuditModel extends BaseModel
{
	
	protected $table      = 'tbl_gallery_audit';
    protected $primaryKey = 'id';
    protected $allowedFields = ['action','folder_id','image_id','by_user','message','meta_json','created_at'];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function log(string $action, ?int $folderId, ?int $imageId, ?int $byUser, string $message = '', array $meta = []): void
    {
        $this->insert([
            'action'    => $action,
            'folder_id' => $folderId,
            'image_id'  => $imageId,
            'by_user'   => $byUser,
            'message'   => $message,
            'meta_json' => json_encode($meta, JSON_UNESCAPED_SLASHES),
        ]);
    }

}
