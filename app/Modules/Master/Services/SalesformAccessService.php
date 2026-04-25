<?php

namespace Modules\Master\Services;

use Modules\Master\Models\Salesform\SalesformAccessModel;

class SalesformAccessService
{
    /**
     * map[type][key] = perm (0/1/2)
     */
    protected array $map = [];

    /**
     * ids[type][key] = resource_id
     */
    protected array $ids = [];

    protected string $userGroup = '';

    public function __construct(protected int $userId, protected int $roleId, string $userGroup = '')
    {
        $this->userGroup = $userGroup;
        $db = db_connect();
        $sql = "
        SELECT 
			r.id AS resource_id,
			r.resource_type, 
			r.resource_key,
            COALESCE(u.permission, ra.permission, 0) AS perm
        FROM salesform_access_resources r
        LEFT JOIN salesform_role_access_rules ra ON ra.resource_id = r.id AND ra.role_id = ?
        LEFT JOIN salesform_user_access_overrides u ON u.resource_id = r.id AND u.user_id = ?
        ";
        $rows = $db->query($sql, [$this->roleId, $this->userId])->getResultArray();

        foreach ($rows as $row) {
            $type = (string)$row['resource_type'];
            $key  = (string)$row['resource_key'];

            $this->map[$type][$key] = (int)$row['perm'];
            $this->ids[$type][$key] = (int)$row['resource_id'];
        }
    }

    public function getUserGroup(): string
    {
        return $this->userGroup;
    }

    public function level(string $type, string $key): int
    {
        return $this->map[$type][$key] ?? 0; // 0/1/2
    }

    public function resourceId(string $type, string $key): ?int
    {
        return $this->ids[$type][$key] ?? null;
    }

    public function canRead(string $type, string $key): bool
    {
        return $this->level($type, $key) >= 1;
    }

    public function canWrite(string $type, string $key): bool
    {
        return $this->level($type, $key) === 2;
    }
	
	/**
     * Useful for bootstrap API: return all sections with view/edit flags
     * $keys can be passed to keep order.
     */
    public function sectionMatrix(?array $keys = null): array
    {
        $keys = $keys ?: array_keys($this->map['section'] ?? []);
        $out  = [];

        foreach ($keys as $k) {
            $lvl = $this->level('section', $k);
            $out[$k] = [
                'level' => $lvl,
                'view'  => $lvl >= 1,
                'edit'  => $lvl === 2,
            ];
        }
        return $out;
    }

    public function actionMatrix(?array $keys = null): array
    {
        $keys = $keys ?: array_keys($this->map['action'] ?? []);
        $out  = [];

        foreach ($keys as $k) {
            $lvl = $this->level('action', $k);
            $out[$k] = [
                'level' => $lvl,
                'allow' => $lvl === 2,
            ];
        }
        return $out;
    }

    // Optional: controller guards
    public function assertRead(string $type, string $key): void
    {
        if (!$this->canRead($type, $key)) {
            throw new \CodeIgniter\Exceptions\PageForbiddenException('Access denied');
        }
    }

    public function assertWrite(string $type, string $key): void
    {
        if (!$this->canWrite($type, $key)) {
            throw new \CodeIgniter\Exceptions\PageForbiddenException('Write access denied');
        }
    }
	
	
}
