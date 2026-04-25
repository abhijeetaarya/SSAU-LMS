<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class OpenSolarProjectsModel extends BaseModel
{
	
	protected $table 			= 'opensolar_projects';
    protected $primaryKey 		= 'id';
	protected $returnType 		= 'array';
    protected $allowedFields 	= [
        'lead_id','opensolar_project_id','opensolar_project_url',
		'last_synced_at','raw_project_json','raw_system_details_json',
		'needs_sync','sync_attempts','last_sync_error',
		'last_webhook_at','webhook_payload_json',
		'created_at','updated_at',
		'needs_project_sync','needs_system_sync','last_event','last_event_at','changed_fields_json',
		'sync_lock_token','sync_locked_at','sync_lock_expires_at'
		
    ];

	protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function upsertByLead(int $leadId, array $data): void
    {
        $existing = $this->where('lead_id', $leadId)->first();
        if ($existing) {
            $this->update($existing['id'], $data);
        } else {
            $data['lead_id'] = $leadId;
            $this->insert($data);
        }
    }
	
}
