<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class ReportDefinitionModel extends BaseModel
{
    protected $table         = 'rpt_definitions';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $deletedField  = 'deleted_at';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'name', 'slug', 'description', 'source_id', 'config', 'created_by',
        'is_public', 'is_active', 'allowed_groups', 'allowed_users',
        'scope_field', 'chart_type', 'chart_config', 'exportable',
    ];
    protected $returnType    = 'array';

    public function getAccessibleReports(int $userId, string $groupName): array
    {
        $builder = $this->where('is_active', 1);

        $escapedGroup = $this->db->escape('"' . $groupName . '"');
        $escapedUser  = $this->db->escape((string) $userId);

        $builder->groupStart()
            ->where('is_public', 1)
            ->orWhere('created_by', $userId)
            ->orWhere("JSON_CONTAINS(allowed_groups, {$escapedGroup})", null, false)
            ->orWhere("JSON_CONTAINS(allowed_users, {$escapedUser})", null, false)
        ->groupEnd();

        return $builder->orderBy('name')->findAll();
    }

    public function getBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->where('is_active', 1)->first();
    }

    public function generateSlug(string $name, ?int $excludeId = null): string
    {
        $base = url_title($name, '-', true);
        $slug = $base;
        $i    = 1;

        while (true) {
            $builder = $this->where('slug', $slug);
            if ($excludeId) {
                $builder->where('id !=', $excludeId);
            }
            if (!$builder->first()) break;
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
