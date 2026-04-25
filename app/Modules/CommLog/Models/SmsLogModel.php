<?php

namespace Modules\CommLog\Models;

use App\Models\BaseModel;

class SmsLogModel extends BaseModel
{
    protected $table            = 'sms_logs';
    protected $primaryKey       = 'id';
    protected $useTimestamps    = false;
    protected bool $autoUserstamp = false;

    protected $allowedFields = [
        'lead_id', 'user_id', 'template_id', 'template_type', 'template_code',
        'to_phone', 'body', 'vars_json', 'request_json', 'response_json',
        'status', 'error', 'provider_message_id', 'created_at',
    ];

    protected $returnType = 'array';
}
