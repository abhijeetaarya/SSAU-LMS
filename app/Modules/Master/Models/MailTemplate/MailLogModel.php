<?php

namespace Modules\Master\Models\MailTemplate;

use CodeIgniter\Model;
use App\Models\BaseModel;

class MailLogModel extends BaseModel
{
    protected $table      			= 'mail_logs';
    protected $primaryKey 			= 'id';
	protected $useTimestamps 		= false;
	protected bool $autoUserstamp 	= false;
	
    protected $allowedFields = [
        'queue_id','lead_id','sent_by','on_behalf_of','channel',
		'status','to_json','subject',
        'request_json','error_text','debug_text',
        'message_id','sent_at','created_at',
		'email_opened_at','email_open_count'
    ];

    protected $returnType = 'array';
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
