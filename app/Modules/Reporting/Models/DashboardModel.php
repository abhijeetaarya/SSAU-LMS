<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class DashboardModel extends BaseModel
{
    protected $table         = 'rpt_dashboards';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'name', 'slug', 'description', 'created_by',
        'is_shared', 'allowed_groups', 'is_active',
    ];
    protected $returnType = 'array';

    public function getAccessibleDashboards(int $userId, string $groupName): array
    {
        $escapedGroup = $this->db->escape('"' . $groupName . '"');

        return $this->where('is_active', 1)
            ->groupStart()
                ->where('created_by', $userId)
                ->orGroupStart()
                    ->where('is_shared', 1)
                    ->groupStart()
                        ->where('allowed_groups IS NULL')
                        ->orWhere("JSON_LENGTH(allowed_groups) = 0", null, false)
                        ->orWhere("JSON_CONTAINS(allowed_groups, {$escapedGroup})", null, false)
                    ->groupEnd()
                ->groupEnd()
            ->groupEnd()
            ->orderBy('name')
            ->findAll();
    }

    public function getBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->where('is_active', 1)->first();
    }

    public function generateSlug(string $name, ?int $excludeId = null): string
    {
        $base = url_title($name, '-', true);
        $slug = $base;
        $i = 1;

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
