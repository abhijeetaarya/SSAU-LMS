<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class LeadColumnMasterModel extends BaseModel
{
    protected $table         = 'lead_column_master';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'column_key',
        'label',
		'select_expression',
		'db_expression',
        'sort_expression',
        'sortable',
		'searchable',
		'is_filterable',
		'join_table',
		'join_condition',
		'join_type',
		'qb_type',
		'qb_input',
		'qb_multiple',
		'qb_values',
		'qb_operators',
        'is_active',
    ];
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
}
