<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class LeadActionMasterModel extends BaseModel
{
    protected $table         = 'lead_action_master';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'action_key',
        'label',
        'icon_class',
        'type',
        'permission',
        'sort_order',
    ];
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= false;
	protected bool $autoUserstamp 	= false;
	
	// Basic validation – controller does more detailed checks
    protected $validationRules = [
        'action_key' => 'required|min_length[3]|max_length[50]',
        'label'      => 'required|min_length[3]|max_length[100]',
        'type'       => 'required|in_list[toolbar,row]',
        'sort_order' => 'permit_empty|integer',
    ];

    protected $validationMessages = [
        'action_key' => [
            'required'   => 'Action key is required.',
            'min_length' => 'Action key must be at least 3 characters.',
            'max_length' => 'Action key must not exceed 50 characters.',
        ],
        'label' => [
            'required'   => 'Label is required.',
            'min_length' => 'Label must be at least 3 characters.',
            'max_length' => 'Label must not exceed 100 characters.',
        ],
        'type' => [
            'required' => 'Type is required.',
            'in_list'  => 'Type must be either toolbar or row.',
        ],
    ];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
}
