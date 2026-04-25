<?php

namespace Modules\Master\Models\CustomField;

use CodeIgniter\Model;
use App\Models\BaseModel;

class CustomFieldValueModel extends BaseModel
{
	
	protected $table            = 'custom_field_values';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'module_key',
		'record_id',
		'field_id',
        'value',
		'created_by',
		'updated_by'
    ];

    protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function upsert(array $data): bool
	{
		if (
			empty($data['module_key']) ||
			empty($data['record_id']) ||
			empty($data['field_id'])
		) {
			return false;
		}

		// 🔒 SAFE: one-column WHEREs only
		$row = $this->where('module_key', $data['module_key'])
			->where('record_id', (int)$data['record_id'])
			->where('field_id', (int)$data['field_id'])
			->first();

		if ($row) {
			return (bool)$this->update($row['id'], [
				'value'      => (string)$data['value'],
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		}

		return (bool)$this->insert([
			'module_key' => $data['module_key'],
			'record_id'  => (int)$data['record_id'],
			'field_id'   => (int)$data['field_id'],
			'value'      => (string)$data['value'],
			'created_at'=> date('Y-m-d H:i:s'),
		]);
	}
	
	public function getValuesForRecord(string $moduleKey, int $recordId): array
    {
        $rows = $this->where([
                'module_key' => $moduleKey,
                'record_id'  => $recordId
            ])
            ->findAll();

        // Map: field_id => value
        $map = [];
        foreach ($rows as $r) {
            $map[$r['field_id']] = $r['value'];
        }

        return $map;
    }
		
}
