<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\AuditLogModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class AuditLog extends BaseInventory
{
    protected AuditLogModel $auditModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->auditModel = new AuditLogModel();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::AUDIT_VIEW)) return $denied;

        $this->data['title']         = 'Audit Log';
        $this->data['invActivePage'] = 'audit_log';

        return view('\Modules\Inventory\Views\audit\index', $this->data);
    }

    public function list()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $entityType = $this->request->getPost('entity_type') ?: null;
        $limit      = (int) ($this->request->getPost('limit') ?? 100);

        $data = $this->auditModel->getRecent($limit, $entityType);
        return $this->response->setJSON(['data' => $data]);
    }
}
