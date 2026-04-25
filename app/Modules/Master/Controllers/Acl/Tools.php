<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;
use App\Services\AclService;
use App\Services\AclAuditLogger;

class Tools extends BaseController
{
    protected AclService $acl;

    public function __construct()
    {
        $this->acl = service('acl');
    }

    public function syncPermissions()
    {
        $added = $this->acl->syncFromControllers();

        AclAuditLogger::log('permissions.synced', null, ['added' => $added]);

        return redirect()->back()->with('success', "Generated permissions. Added {$added} new permissions.");
    }
}
