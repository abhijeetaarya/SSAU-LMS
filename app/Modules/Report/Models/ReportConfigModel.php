<?php

namespace Modules\Report\Models;

use CodeIgniter\Model;

class ReportConfigModel extends Model
{
    protected $table         = 'tbl_report_config';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'name', 'slug', 'description', 'base_table', 'base_alias',
        'columns', 'joins', 'filters', 'default_filters',
        'group_by', 'order_by', 'chart_type', 'chart_config',
        'data_scope_field', 'exportable', 'status',
        'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;

    protected array $casts = [];

    /**
     * Get a report config by slug.
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->where('status', 1)->first();
    }

    /**
     * All active reports with access counts.
     */
    public function allWithAccessCounts(bool $includeDisabled = false): array
    {
        $statusFilter = $includeDisabled ? [] : ['rc.status' => 1];

        $builder = $this->db->table($this->table . ' rc')
            ->select('rc.*,
                (SELECT COUNT(*) FROM tbl_report_access ra WHERE ra.report_id = rc.id) AS group_count,
                (SELECT COUNT(*) FROM tbl_report_user_access rua WHERE rua.report_id = rc.id) AS user_count,
                (SELECT alias_name FROM users_list WHERE id = rc.created_by LIMIT 1) AS created_by_name,
                (SELECT COUNT(*) FROM tbl_report_schedule rs WHERE rs.report_id = rc.id AND rs.status = 1) AS schedule_count');

        if (!empty($statusFilter)) {
            $builder->where($statusFilter);
        }

        return $builder->orderBy('rc.name', 'ASC')->get()->getResultArray();
    }

    /**
     * Reports accessible by a user (via group or direct user access).
     */
    public function accessibleByUser(int $userId, string $groupName): array
    {
        return $this->db->table($this->table . ' rc')
            ->select('rc.id, rc.name, rc.slug, rc.description, rc.chart_type')
            ->where('rc.status', 1)
            ->groupStart()
                ->whereIn('rc.id', function ($builder) use ($groupName) {
                    return $builder->select('report_id')
                        ->from('tbl_report_access')
                        ->where('group_name', $groupName);
                })
                ->orWhereIn('rc.id', function ($builder) use ($userId) {
                    return $builder->select('report_id')
                        ->from('tbl_report_user_access')
                        ->where('user_id', $userId);
                })
            ->groupEnd()
            ->orderBy('rc.name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Check if a user has access to a specific report.
     */
    public function userHasAccess(int $reportId, int $userId, string $groupName): bool
    {
        $groupAccess = $this->db->table('tbl_report_access')
            ->where(['report_id' => $reportId, 'group_name' => $groupName])
            ->countAllResults();

        if ($groupAccess > 0) return true;

        $userAccess = $this->db->table('tbl_report_user_access')
            ->where(['report_id' => $reportId, 'user_id' => $userId])
            ->countAllResults();

        return $userAccess > 0;
    }

    /**
     * Generate a unique slug from name.
     */
    public function generateSlug(string $name, ?int $excludeId = null): string
    {
        $slug = url_title($name, '-', true);
        $builder = $this->where('slug', $slug);
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }
        $i = 1;
        $base = $slug;
        while ($builder->countAllResults(false) > 0) {
            $slug = $base . '-' . $i++;
            $builder = $this->where('slug', $slug);
            if ($excludeId) {
                $builder->where('id !=', $excludeId);
            }
        }
        return $slug;
    }
}
