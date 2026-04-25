<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;
use Modules\Master\Models\Acl\AclAuditLogModel;

class Audit extends BaseController
{
    public function index()
    {
        $model  = new AclAuditLogModel();
        $result = $model->getPaginatedLogs(50);

        $this->data['logs']        = $result['logs'];
        $this->data['total']       = $result['total'];
        $this->data['perPage']     = $result['perPage'];
        $this->data['currentPage'] = $result['currentPage'];
        $this->data['lastPage']    = $result['lastPage'];

        return view('Modules\Master\Views\acl\audit\index', $this->data);
    }
}
