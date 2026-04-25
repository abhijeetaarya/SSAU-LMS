<?php

namespace Modules\Heatpump\Users\Models;

use Modules\Heatpump\Core\Models\HpBaseModel;

class HpInstallerModel extends HpBaseModel
{
    protected $table      = 'tbl_heatpump_users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'name', 'user_type', 'company_id', 'email', 'contact_no',
        'address', 'unique_url', 'status',
    ];

    /**
     * Generate a unique URL for the installer's job schedule portal.
     */
    public function generateUniqueUrl(int $installerId): string
    {
        $encrypter = \Config\Services::encrypter();

        // Use UUID v4 for security
        $token = bin2hex(random_bytes(16));

        $this->update($installerId, ['unique_url' => $token]);

        return $token;
    }

    /**
     * Get the full job schedule URL for an installer.
     */
    public function getScheduleUrl(int $installerId): ?string
    {
        $installer = $this->find($installerId);
        if (! $installer || empty($installer['unique_url'])) {
            return null;
        }

        return base_url('hp-job-schedule/' . $installer['unique_url']);
    }
}
