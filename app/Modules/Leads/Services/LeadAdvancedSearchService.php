<?php

namespace Modules\Leads\Services;

use Modules\Auth\Models\UserGroupModel;
use Modules\Master\Models\LeadsView\SearchFieldModel;
use Modules\Master\Models\LeadsView\SearchFieldGroupModel;
use Modules\Master\Models\LeadsView\RoleSearchFieldPermissionModel;
use Modules\Master\Models\LeadsView\UserSearchFieldPermissionModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class LeadAdvancedSearchService
{
    
	protected BaseConnection $db;
    protected SearchFieldModel $fieldModel;
    protected SearchFieldGroupModel $groupModel;
    protected RoleSearchFieldPermissionModel $rolePermissionModel;
    protected UserSearchFieldPermissionModel $userPermissionModel;

    public function __construct()
    {
        $this->db 					= Database::connect();
        $this->fieldModel 			= new SearchFieldModel();
        $this->groupModel		 	= new SearchFieldGroupModel();
        $this->rolePermissionModel 	= new RoleSearchFieldPermissionModel();
        $this->userPermissionModel 	= new UserSearchFieldPermissionModel();
    }
	
	public function getAllowedFields(int $roleId, ?int $userId = null): array
    {
        $commonFields = $this->fieldModel
            ->where('is_active', 1)
            ->where('is_common', 1)
            ->findAll();

        $roleFields = $this->fieldModel
            ->select('search_fields.*')
            ->join('role_search_field_permissions rsp', 'rsp.field_id = search_fields.id AND rsp.can_view = 1', 'inner')
            ->where('search_fields.is_active', 1)
            ->where('search_fields.is_common', 0)
            ->where('rsp.role_id', $roleId)
            ->findAll();

        $userFields = [];
        if ($userId) {
            $userFields = $this->fieldModel
                ->select('search_fields.*')
                ->join('user_search_field_permissions usp', 'usp.field_id = search_fields.id AND usp.can_view = 1', 'inner')
                ->where('search_fields.is_active', 1)
                ->where('usp.user_id', $userId)
                ->findAll();
        }

        $merged = [];
        foreach (array_merge($commonFields, $roleFields, $userFields) as $field) {
            $merged[$field['field_key']] = $field;
        }

        $fields = array_values($merged);

        usort($fields, function ($a, $b) {
            if ((int) $a['group_id'] === (int) $b['group_id']) {
                return (int) $a['sort_order'] <=> (int) $b['sort_order'];
            }
            return (int) $a['group_id'] <=> (int) $b['group_id'];
        });

        foreach ($fields as &$field) {
            $field['options'] = $this->getFieldOptions($field);
            $field['operators'] = $this->getOperatorOptions($field['operator_type']);
        }

        return $fields;
    }

    public function getAllowedFieldMap(int $roleId, ?int $userId = null): array
    {
        $fields = $this->getAllowedFields($roleId, $userId);
        $map = [];
        foreach ($fields as $field) {
            $map[$field['field_key']] = $field;
        }
        return $map;
    }

    public function getGroupedFields(int $roleId, ?int $userId = null): array
    {
        $fields = $this->getAllowedFields($roleId, $userId);
        $groups = $this->groupModel
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        $groupMap = [];
        foreach ($groups as $group) {
            $groupMap[$group['id']] = [
                'group' => $group,
                'fields' => [],
            ];
        }

        foreach ($fields as $field) {
            $gid = (int) ($field['group_id'] ?? 0);
            if (! isset($groupMap[$gid])) {
                $groupMap[$gid] = [
                    'group' => [
                        'id' => $gid,
                        'group_name' => 'Other',
                        'group_key' => 'other',
                    ],
                    'fields' => [],
                ];
            }
            $groupMap[$gid]['fields'][] = $field;
        }

        return array_values(array_filter($groupMap, fn($row) => !empty($row['fields'])));
    }

    public function applyJoins($builder, array $allowedMap, array $filters)
    {
        $addedJoins = [];

        foreach ($filters as $fieldKey => $item) {
            if (! isset($allowedMap[$fieldKey])) {
                continue;
            }

            $field = $allowedMap[$fieldKey];

            if (! empty($field['join_table']) && ! empty($field['join_alias']) && ! empty($field['join_condition'])) {
                $joinKey = $field['join_table'] . ' ' . $field['join_alias'];

                if (! isset($addedJoins[$joinKey])) {
                    $builder->join(
                        $field['join_table'] . ' ' . $field['join_alias'],
                        $field['join_condition'],
                        'left'
                    );
                    $addedJoins[$joinKey] = true;
                }
            }
        }

        return $builder;
    }

    public function applyFilters($builder, array $filters, array $allowedMap)
    {
        foreach ($filters as $fieldKey => $item) {
            if (! isset($allowedMap[$fieldKey])) {
                continue;
            }

            $field = $allowedMap[$fieldKey];
            $value = $item['value'] ?? '';
            $operator = $item['operator'] ?? '';

            if (is_array($value)) {
                $value = array_filter($value, fn($v) => $v !== '' && $v !== null);
                if (empty($value)) {
                    continue;
                }
            } else {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }
            }

            $column = trim((string) ($field['search_column'] ?? ''));
            if ($column === '') {
                continue;
            }

            switch ($field['operator_type']) {
                case 'text':
                    $this->applyTextFilter($builder, $column, (string)$value, $operator);
                    break;

                case 'exact':
                    $builder->where($column, $value);
                    break;

                case 'number':
                    $this->applyNumberFilter($builder, $column, (string)$value, $operator);
                    break;

                case 'date':
                    $dateFrom = $item['value'] ?? '';
					$dateTo   = $item['value_to'] ?? '';

					$dateFrom = is_array($dateFrom) ? '' : trim((string) $dateFrom);
					$dateTo   = is_array($dateTo) ? '' : trim((string) $dateTo);

					if ($operator === 'between') {
						if ($dateFrom === '' || $dateTo === '') {
							continue 2;
						}
						$this->applyDateFilter($builder, $column, $dateFrom, $operator, $dateTo);
					} else {
						if ($dateFrom === '') {
							continue 2;
						}
						$this->applyDateFilter($builder, $column, $dateFrom, $operator);
					}
                    break;

                case 'in':
                    if (is_array($value)) {
                        $builder->whereIn($column, $value);
                    } else {
                        $builder->where($column, $value);
                    }
                    break;

                default:
                    $builder->where($column, $value);
                    break;
            }
        }

        return $builder;
    }

    protected function applyTextFilter($builder, string $column, string $value, ?string $operator = null): void
    {
        $operator = $operator ?: 'contains';

        switch ($operator) {
            case 'equals':
                $builder->where($column, $value);
                break;
            case 'starts_with':
                $builder->like($column, $value, 'after');
                break;
            case 'ends_with':
                $builder->like($column, $value, 'before');
                break;
            case 'contains':
            default:
                $builder->like($column, $value);
                break;
        }
    }

    protected function applyNumberFilter($builder, string $column, string $value, ?string $operator = null): void
    {
        if (! is_numeric($value)) {
            return;
        }

        $operator = $operator ?: 'equals';

        switch ($operator) {
            case 'gt':
                $builder->where($column . ' >', $value);
                break;
            case 'gte':
                $builder->where($column . ' >=', $value);
                break;
            case 'lt':
                $builder->where($column . ' <', $value);
                break;
            case 'lte':
                $builder->where($column . ' <=', $value);
                break;
            case 'equals':
            default:
                $builder->where($column, $value);
                break;
        }
    }

    protected function applyDateFilter($builder, string $column, string $value, ?string $operator = null, ?string $valueTo = null): void
	{
		$operator = $operator ?: 'on';

		switch ($operator) {
			case 'before':
				$builder->where("DATE($column) <", $value);
				break;

			case 'after':
				$builder->where("DATE($column) >", $value);
				break;

			case 'between':
				if ($valueTo !== null && $valueTo !== '') {
					$builder->where("DATE($column) >=", $value);
					$builder->where("DATE($column) <=", $valueTo);
				}
				break;

			case 'on':
			default:
				$builder->where("DATE($column)", $value);
				break;
		}
	}

    public function getOperatorOptions(string $operatorType): array
    {
        return match ($operatorType) {
            'text' => [
                'contains' 		=> 'Contains',
                'equals' 		=> 'Equals',
                'starts_with' 	=> 'Starts With',
                'ends_with' 	=> 'Ends With',
            ],
            'number' => [
                'equals' 	=> 'Equals',
                'gt' 		=> 'Greater Than',
                'gte' 		=> 'Greater Than Or Equal',
                'lt' 		=> 'Less Than',
                'lte' 		=> 'Less Than Or Equal',
            ],
            'date' => [
                'on' 			=> 'On',
                'before' 		=> 'Before',
                'after' 		=> 'After',
				'between' 		=> 'Between',
				'today'			=> 'Today',
				'yesterday'		=> 'Yesterday',
				'this_week'		=> 'This week',
				'last_week'		=> 'Last week',
				'this_month'	=> 'This month',
				'last_month'	=> 'Last month',
				'this_year'		=> 'This year',
				'last_year'		=> 'Last year',
            ],
            default => [
                'equals' => 'Equals',
            ],
        };
    }

    public function getFieldOptions(array $field): array
	{
		$type   = $field['option_source_type'] ?? 'none';
		$source = $field['option_source_value'] ?? null;

		// Static options
		if ($type === 'static' && !empty($source)) {
			$items = array_filter(array_map('trim', explode(',', $source)));

			$options = [];
			foreach ($items as $item) {
				$options[] = [
					'id'   => $item,
					'text' => $item,
				];
			}

			return $options;
		}

		// Table-driven options
		if ($type === 'table' && !empty($source)) {
			$json = json_decode($source, true);

			if (
				!is_array($json) ||
				empty($json['table']) ||
				empty($json['key']) ||
				empty($json['label'])
			) {
				return [];
			}

			$table     = trim((string) $json['table']);
			$key       = trim((string) $json['key']);
			$label     = trim((string) $json['label']);
			$label2    = !empty($json['label2']) ? trim((string) $json['label2']) : null;
			$label3    = !empty($json['label3']) ? trim((string) $json['label3']) : null;
			$separator = isset($json['separator']) ? (string) $json['separator'] : ' ';
			$where     = isset($json['where']) && is_array($json['where']) ? $json['where'] : [];
			$whereIn   = isset($json['where_in']) && is_array($json['where_in']) ? $json['where_in'] : [];
			$orderBy   = isset($json['order_by']) && is_array($json['order_by']) ? $json['order_by'] : [];

			if (! $this->db->tableExists($table)) {
				return [];
			}

			$builder = $this->db->table($table);

			$selectColumns = [$key, $label];

			if ($label2 && !in_array($label2, $selectColumns, true)) {
				$selectColumns[] = $label2;
			}

			if ($label3 && !in_array($label3, $selectColumns, true)) {
				$selectColumns[] = $label3;
			}

			$builder->select(implode(', ', $selectColumns));

			// Apply where conditions
			foreach ($where as $column => $value) {
				if ($column === '' || is_array($value)) {
					continue;
				}
				$builder->where($column, $value);
			}

			// Apply whereIn conditions
			foreach ($whereIn as $column => $values) {
				if ($column === '' || !is_array($values) || empty($values)) {
					continue;
				}
				$builder->whereIn($column, $values);
			}

			// Apply order by
			if (!empty($orderBy)) {
				foreach ($orderBy as $column => $direction) {
					$direction = strtoupper((string) $direction) === 'DESC' ? 'DESC' : 'ASC';
					if ($column !== '') {
						$builder->orderBy($column, $direction);
					}
				}
			} else {
				$builder->orderBy($label, 'ASC');
			}

			$rows = $builder->get()->getResultArray();

			$options = [];

			foreach ($rows as $row) {
				if (!array_key_exists($key, $row)) {
					continue;
				}

				$parts = [];

				if (!empty($row[$label])) {
					$parts[] = $row[$label];
				}

				if ($label2 && !empty($row[$label2])) {
					$parts[] = $row[$label2];
				}

				if ($label3 && !empty($row[$label3])) {
					$parts[] = $row[$label3];
				}

				$text = trim(implode($separator, $parts));

				if ($text === '') {
					$text = (string) $row[$key];
				}

				$options[] = [
					'id'   => $row[$key],
					'text' => $text,
				];
			}

			return $options;
		}

		return [];
	}

}
