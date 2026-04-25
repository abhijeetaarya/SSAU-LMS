<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class LeadTaskLogModel extends BaseModel
{
	
	protected $table      = 'tbl_lead_task_log';
    protected $primaryKey = 'id';
    protected $allowedFields = [
		'lead_task_id',
        'lead_id',
        'task_id',
        'action',
        'old_status',
        'new_status',
        'log_note',
        'log_at',
        'log_by',
	];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function listForLeadTask(int $leadTaskId): array
    {
        return $this->where('lead_task_id', $leadTaskId)->orderBy('id', 'DESC')->findAll();
    }

}
