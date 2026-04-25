<?php

namespace Modules\Master\Models\CustomField;

use CodeIgniter\Model;
use App\Models\BaseModel;

class CustomFieldModel extends BaseModel
{
	
    protected $table            = 'custom_fields';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields    = [
		'module_id',
		'stage_id',
		'effective_from_date',
		'effective_to_date',
		'label',
		'name',
		'type',
		'placeholder',
		'is_required',
		'is_multiple',
		'show_in_customer_portal',
		'show_in_mobile',
		'sort_order',
		'status',
		'error_required',
		'error_invalid',
		'error_in_list',
		'error_numeric',
		'error_date',
		'error_maxlen',
	];

    protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getFieldsWithConditions(int $moduleId): array
	{
		return $this->db->table('custom_fields f')
			->select([
				'f.*',
				'c.condition_field_id',
				'c.operator',
				'c.compare_value',
				'pf.name AS condition_field_name',
			])
			->join('custom_field_conditions c', 'c.field_id = f.id', 'left')
			->join('custom_fields pf', 'pf.id = c.condition_field_id', 'left')
			->where('f.module_id', $moduleId)
			->where('f.status', 1)
			->orderBy('f.sort_order', 'ASC')
			->get()
			->getResultArray();
	}
	
}
