<?php

namespace Modules\Master\Models\Acl;

use CodeIgniter\Model;

class UserPermissionDenyModel extends Model
{
    protected $table         = 'auth_permissions_users_deny';
    protected $allowedFields = ['user_id', 'permission'];
    public    $timestamps    = false;

    public function listByUser(int $userId): array
    {
        return array_column(
            $this->select('permission')->where('user_id', $userId)->findAll(),
            'permission'
        );
    }

    public function sync(int $userId, array $denied): void
    {
        $denied = array_values(array_unique($denied));
        $this->where('user_id', $userId)->delete();

        if (!$denied) return;

        $rows = [];
        foreach ($denied as $p) {
            $rows[] = ['user_id' => $userId, 'permission' => $p];
        }
        $this->insertBatch($rows);
    }
}
