<?php namespace Modules\Auth\Services;

class UserHierarchyService
{
    /**
     * Returns manager + all descendants (recursive BFS)
     */
    public function getAllSubUsers(int $managerId): array
    {
        if ($managerId <= 0) return [];

        $db = db_connect();

        $ids   = [$managerId];
        $queue = [$managerId];

        while (!empty($queue)) {
            $parent = array_shift($queue);

            $rows = $db->table('users')
                ->select('id')
                ->where('reporting_manager_id', $parent)
                ->get()
                ->getResultArray();

            foreach ($rows as $r) {
                $child = (int) $r['id'];
                if (!in_array($child, $ids, true)) {
                    $ids[] = $child;
                    $queue[] = $child;
                }
            }
        }

        return $ids;
    }
}
