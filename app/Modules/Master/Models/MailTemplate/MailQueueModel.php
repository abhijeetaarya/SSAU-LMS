<?php

namespace Modules\Master\Models\MailTemplate;

use CodeIgniter\Model;
use App\Models\BaseModel;

class MailQueueModel extends BaseModel
{
    protected $table         = 'mail_queue';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected bool $autoUserstamp = false;

    protected $allowedFields = [
        'lead_id','sent_by','on_behalf_of',
		'template_code','to_json','cc_json','bcc_json',
        'subject','body_html','body_text',
        'variables_json','attachments_json','options_json',
        'priority','status','attempts','max_attempts',
		'available_at','last_error','claimed_at','claimed_by'
    ];

    protected $returnType = 'array';
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
