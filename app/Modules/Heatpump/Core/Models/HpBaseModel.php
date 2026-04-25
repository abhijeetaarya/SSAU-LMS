<?php

namespace Modules\Heatpump\Core\Models;

use App\Models\BaseModel;

/**
 * Base model for all Heatpump module models.
 *
 * Automatically connects to the heatpump database via $DBGroup.
 * Inherits auto-timestamps (created_at, updated_at, created_by, updated_by)
 * from BaseModel's AutoTimestampUserTrait.
 *
 * Usage:
 *   $this->db           → heatpump database (automatic via $DBGroup)
 *   $this->primaryDb()  → primary database (users, auth, shared tables)
 */
class HpBaseModel extends BaseModel
{
    protected $DBGroup = 'heatpump';

    /**
     * Get a connection to the primary (default) database.
     * Use this when you need user names, vendor info, or other
     * data stored in the main application database.
     *
     * @return \CodeIgniter\Database\BaseConnection
     */
    protected function primaryDb()
    {
        return db_connect('default');
    }
}
