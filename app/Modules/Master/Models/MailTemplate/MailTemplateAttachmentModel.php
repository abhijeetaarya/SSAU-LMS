<?php

namespace Modules\Master\Models\MailTemplate;

use CodeIgniter\Model;
use App\Models\BaseModel;

class MailTemplateAttachmentModel extends BaseModel
{
    protected $table            	= 'mail_template_attachments';
    protected $primaryKey       	= 'id';
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected $allowedFields = [ 
		'template_id',
        'file_name',
        'stored_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    protected $returnType = 'array';
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
