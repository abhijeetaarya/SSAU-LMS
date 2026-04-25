<?php

namespace Modules\Master\Models\MailTemplate;

use CodeIgniter\Model;
use App\Models\BaseModel;

class MailTemplateModel extends BaseModel
{
    protected $table            	= 'mail_templates';
    protected $primaryKey       	= 'id';
    protected $useSoftDeletes   	= true;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected $allowedFields = [ 
		'scope',
		'owner_id',
		'code',
		'name',
		'subject',
		'send_to_type',
		'other_to_emails',
		'cc_emails',
        'bcc_emails',
		'body_html',
		'body_text',
        'meta_json',
		'is_active'
    ];

    protected $returnType = 'array';
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
