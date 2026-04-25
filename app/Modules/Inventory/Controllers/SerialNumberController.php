<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\SerialNumberModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class SerialNumberController extends BaseInventory
{
    protected SerialNumberModel $serialModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->serialModel = new SerialNumberModel();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::SERIAL_VIEW)) return $denied;

        $this->data['title']         = 'Serial Numbers';
        $this->data['invActivePage'] = 'serial';

        return view('\Modules\Inventory\Views\serial\index', $this->data);
    }

    public function list()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement DataTables list
        return $this->response->setJSON(['draw' => 1, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
    }

    public function history(int $id)
    {
        if ($denied = $this->requirePermission(Perm::SERIAL_VIEW)) return $denied;

        $this->data['title']         = 'Serial Number History';
        $this->data['invActivePage'] = 'serial';
        $this->data['serial']        = $this->serialModel->find($id);
        // TODO: $this->data['history'] = $this->serialModel->getHistory($id);

        return view('\Modules\Inventory\Views\serial\history', $this->data);
    }
}
