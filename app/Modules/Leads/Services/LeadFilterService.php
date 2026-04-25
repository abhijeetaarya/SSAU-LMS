<?php namespace Modules\Leads\Services;

use Config\LeadColumns;
use CodeIgniter\Database\BaseBuilder;

class LeadFilterService
{
    protected LeadColumns $cfg;
    protected string $role;
    protected array $allowedFilterKeys = [];

    public function __construct(string $role = '')
    {
        $this->cfg  = new LeadColumns();
        $this->role = strtolower(trim($role));

        // allowed fields for this role
        $this->allowedFilterKeys = $this->cfg->roleFilters[$this->role]
            ?? ($this->cfg->roleColumns[$this->role] ?? array_keys($this->cfg->columns));
    }

    public function apply(BaseBuilder $builder, array $qb): BaseBuilder
    {
        if (empty($qb['rules']) || !is_array($qb['rules'])) return $builder;

        $condition = strtoupper((string)($qb['condition'] ?? 'AND'));
        if (!in_array($condition, ['AND','OR'], true)) $condition = 'AND';

        // wrap all filters in one group
        $builder->groupStart();
        $this->applyRules($builder, $qb['rules'], $condition);
        $builder->groupEnd();

        return $builder;
    }

    protected function applyRules(BaseBuilder $builder, array $rules, string $condition): void
    {
        $condition = strtoupper($condition);
        if (!in_array($condition, ['AND','OR'], true)) $condition = 'AND';

        $first = true;

        foreach ($rules as $r) {
            if (!is_array($r)) continue;

            // nested group
            if (!empty($r['rules']) && is_array($r['rules'])) {
                $nestedCond = strtoupper((string)($r['condition'] ?? 'AND'));
                if (!in_array($nestedCond, ['AND','OR'], true)) $nestedCond = 'AND';

                if (!$first && $condition === 'OR') $builder->orGroupStart();
                else $builder->groupStart();

                $this->applyRules($builder, $r['rules'], $nestedCond);
                $builder->groupEnd();

                $first = false;
                continue;
            }

            // leaf rule
            $id  = (string)($r['id'] ?? $r['field'] ?? '');
            $op  = (string)($r['operator'] ?? '');
            $val = $r['value'] ?? null;

            if ($id === '' || $op === '') continue;

            $dbExpr = $this->fieldToDb($id); // ✅ role-guarded
            if ($dbExpr === null) continue;

            $useOr = (!$first && $condition === 'OR');
            $this->applyRule($builder, $dbExpr, $op, $val, $useOr);

            $first = false;
        }
    }

    /**
     * Role-guarded mapping: QueryBuilder id => db expression
     */
    protected function fieldToDb(string $id): ?string
    {
        $id = trim($id);

        // ✅ ENFORCE ROLE FILTERS
        if (!in_array($id, $this->allowedFilterKeys, true)) {
            return null;
        }

        $col = $this->cfg->columns[$id] ?? null;
        if (!$col) return null;

        $db = $col['db'] ?? null;
        if (!$db) return null;

        return (string)$db;
    }

    protected function applyRule(BaseBuilder $builder, string $field, string $op, $value, bool $useOr): void
    {
        $op = strtolower($op);
        $op = match ($op) {
            'equals' => 'equal',
            'not_equals' => 'not_equal',
            'gt' => 'greater',
            'gte', 'greater_than_or_equal' => 'greater_or_equal',
            'lt' => 'less',
            'lte', 'less_than_or_equal' => 'less_or_equal',
            default => $op,
        };

        $w  = fn($k, $v=null) => $useOr ? $builder->orWhere($k, $v) : $builder->where($k, $v);
        $lk = fn($k, $v, $side='both') => $useOr ? $builder->orLike($k, $v, $side) : $builder->like($k, $v, $side);
        $nl = fn($k, $v, $side='both') => $useOr ? $builder->orNotLike($k, $v, $side) : $builder->notLike($k, $v, $side);

        switch ($op) {
            case 'equal':
                $w($field, $value);
                break;

            case 'not_equal':
                $w($field.' !=', $value);
                break;

            case 'greater':
                $w($field.' >', $value);
                break;

            case 'greater_or_equal':
                $w($field.' >=', $value);
                break;

            case 'less':
                $w($field.' <', $value);
                break;

            case 'less_or_equal':
                $w($field.' <=', $value);
                break;

            case 'contains':
                $lk($field, $value, 'both');
                break;

            case 'not_contains':
                $nl($field, $value, 'both');
                break;

            case 'begins_with':
                $lk($field, $value, 'after');
                break;

            case 'ends_with':
                $lk($field, $value, 'before');
                break;

            case 'in':
                $arr = is_array($value) ? $value : [$value];
                $arr = array_values(array_filter($arr, fn($x)=>$x!=='' && $x!==null));
                if (!$arr) break;
                $useOr ? $builder->orWhereIn($field, $arr) : $builder->whereIn($field, $arr);
                break;

            case 'not_in':
                $arr = is_array($value) ? $value : [$value];
                $arr = array_values(array_filter($arr, fn($x)=>$x!=='' && $x!==null));
                if (!$arr) break;
                $useOr ? $builder->orWhereNotIn($field, $arr) : $builder->whereNotIn($field, $arr);
                break;

            case 'between':
                if (is_array($value) && count($value) === 2) {
                    [$a,$b] = $value;
                    if ($useOr) $builder->orGroupStart(); else $builder->groupStart();
                    $builder->where($field.' >=', $a)->where($field.' <=', $b);
                    $builder->groupEnd();
                }
                break;

            case 'not_between':
                if (is_array($value) && count($value) === 2) {
                    [$a,$b] = $value;
                    if ($useOr) $builder->orGroupStart(); else $builder->groupStart();
                    $builder->where($field.' <', $a)->orWhere($field.' >', $b);
                    $builder->groupEnd();
                }
                break;

            case 'is_null':
                $useOr ? $builder->orWhere("$field IS NULL", null) : $builder->where("$field IS NULL", null);
                break;

            case 'is_not_null':
                $useOr ? $builder->orWhere("$field IS NOT NULL", null) : $builder->where("$field IS NOT NULL", null);
                break;
        }
    }
}
