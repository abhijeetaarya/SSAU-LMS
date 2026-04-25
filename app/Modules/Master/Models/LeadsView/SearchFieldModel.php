<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SearchFieldModel extends BaseModel
{
    protected $table         = 'search_fields';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'group_id',
        'field_key',
        'field_label',
        'search_column',
        'input_type',
        'operator_type',
        'option_source_type',
        'option_source_value',
        'join_table',
        'join_alias',
        'join_condition',
        'placeholder',
        'is_common',
        'is_active',
        'sort_order',
        'created_at',
        'updated_at',
    ];
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getFieldsWithGroup(): array
    {
        return $this->select('search_fields.*, groups.display_name as group_name')
            ->join('groups', 'groups.id = search_fields.group_id', 'left')
            ->orderBy('groups.display_name', 'ASC')
            ->orderBy('search_fields.sort_order', 'ASC')
            ->findAll();
    }
	
	
}
