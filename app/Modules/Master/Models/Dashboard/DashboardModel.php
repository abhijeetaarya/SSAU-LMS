<?php

namespace Modules\Master\Models\Dashboard;

use App\Models\BaseModel;

class DashboardModel extends BaseModel
{
    protected $table         = 'dashboards';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'title', 'slug', 'description', 'is_default', 'is_active',
        'sort_order', 'created_by', 'updated_by',
    ];

    protected $validationRules = [
        'title' => 'required|max_length[255]',
        'slug'  => 'required|max_length[180]|alpha_dash',
    ];

    public function getActiveDashboards(): array
    {
        return $this->where('is_active', 1)
                     ->orderBy('sort_order', 'ASC')
                     ->findAll();
    }

    public function getVisibleDashboardsForGroup(int $groupId): array
    {
        $builder = $this->db->table($this->table . ' d');
        $builder->select('d.*')
            ->join('dashboard_group_defaults dgd', 'dgd.dashboard_id = d.id', 'left')
            ->where('d.is_active', 1)
            ->groupStart()
                ->where('dgd.id IS NULL', null, false)
                ->orWhere('dgd.group_id', $groupId)
            ->groupEnd()
            ->groupBy('d.id')
            ->orderBy('d.sort_order', 'ASC');

        return $builder->get()->getResultArray();
    }

    public function findVisibleDashboardBySlug(string $slug, int $groupId): ?array
    {
        $row = $this->db->table($this->table . ' d')
            ->select('d.*')
            ->join('dashboard_group_defaults dgd', 'dgd.dashboard_id = d.id', 'left')
            ->where(['d.slug' => $slug, 'd.is_active' => 1])
            ->groupStart()
                ->where('dgd.id IS NULL', null, false)
                ->orWhere('dgd.group_id', $groupId)
            ->groupEnd()
            ->groupBy('d.id')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function findVisibleDashboardById(int $dashboardId, int $groupId): ?array
    {
        $row = $this->db->table($this->table . ' d')
            ->select('d.*')
            ->join('dashboard_group_defaults dgd', 'dgd.dashboard_id = d.id', 'left')
            ->where(['d.id' => $dashboardId, 'd.is_active' => 1])
            ->groupStart()
                ->where('dgd.id IS NULL', null, false)
                ->orWhere('dgd.group_id', $groupId)
            ->groupEnd()
            ->groupBy('d.id')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getDefaultDashboard(): ?array
    {
        return $this->where(['is_active' => 1, 'is_default' => 1])
                     ->first();
    }
}
