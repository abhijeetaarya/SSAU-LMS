<?php

namespace Modules\Report\Models;

use CodeIgniter\Model;

class ReportAccessModel extends Model
{
    protected $table         = 'tbl_report_access';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['report_id', 'group_name'];
    protected $useTimestamps = false;

    /**
     * Get group names that have access to a report.
     */
    public function getGroups(int $reportId): array
    {
        return array_column(
            $this->where('report_id', $reportId)->findAll(),
            'group_name'
        );
    }

    /**
     * Get user IDs that have direct access to a report.
     */
    public function getUsers(int $reportId): array
    {
        return array_column(
            $this->db->table('tbl_report_user_access')
                ->select('user_id')
                ->where('report_id', $reportId)
                ->get()->getResultArray(),
            'user_id'
        );
    }

    /**
     * Get user details with direct access to a report.
     */
    public function getUsersWithDetails(int $reportId): array
    {
        return $this->db->table('tbl_report_user_access rua')
            ->select('rua.user_id, u.alias_name, u.email')
            ->join('users_list u', 'u.id = rua.user_id', 'left')
            ->where('rua.report_id', $reportId)
            ->get()->getResultArray();
    }

    /**
     * Sync group access — replace all groups for a report.
     */
    public function syncGroups(int $reportId, array $groups): void
    {
        $this->where('report_id', $reportId)->delete();

        foreach ($groups as $group) {
            $group = trim($group);
            if ($group !== '') {
                $this->insert(['report_id' => $reportId, 'group_name' => $group]);
            }
        }
    }

    /**
     * Sync user access — replace all user IDs for a report.
     */
    public function syncUsers(int $reportId, array $userIds): void
    {
        $this->db->table('tbl_report_user_access')
            ->where('report_id', $reportId)
            ->delete();

        foreach ($userIds as $uid) {
            $uid = (int)$uid;
            if ($uid > 0) {
                $this->db->table('tbl_report_user_access')->insert([
                    'report_id' => $reportId,
                    'user_id'   => $uid,
                ]);
            }
        }
    }
}
