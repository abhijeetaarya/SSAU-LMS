<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\AuditLogModel;

class AuditLog extends BaseInventory
{
    public array $aclMap = [
        'index' => 'inventory.audit.view',
        'list'  => 'inventory.audit.view',
    ];

    protected AuditLogModel $logModel;

    public function __construct()
    {
        $this->logModel = model(AuditLogModel::class);
    }

    public function index()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Audit Log';
        $this->data['invActivePage'] = 'audit_log';

        return view('\Modules\Inventory\Views\audit\index', $this->data);
    }

    public function list()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $params = $this->request->getPost();
        $db     = $this->db;

        $builder = $db->table('inv_stock_audit_log al')
            ->select('al.*, u.username AS performed_by_name')
            ->join('users u', 'u.id = al.performed_by', 'left');

        // Filters
        $entityType = $params['entity_type'] ?? '';
        if ($entityType !== '') {
            $builder->where('al.entity_type', $entityType);
        }

        $dateFrom = $params['date_from'] ?? '';
        $dateTo   = $params['date_to'] ?? '';
        if ($dateFrom !== '') {
            $builder->where('al.performed_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('al.performed_at <=', $dateTo . ' 23:59:59');
        }

        $userId = (int) ($params['user_id'] ?? 0);
        if ($userId > 0) {
            $builder->where('al.performed_by', $userId);
        }

        // Total (with filters, no search)
        $totalBuilder = clone $builder;
        $totalRecords = $totalBuilder->countAllResults(false);

        // Search
        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $builder->groupStart()
                ->like('al.action', $search)
                ->orLike('al.entity_type', $search)
                ->orLike('u.username', $search)
                ->groupEnd();
        }

        $filteredBuilder = clone $builder;
        $filteredCount   = $filteredBuilder->countAllResults(false);

        // Order
        $columns = ['al.id', 'al.action', 'al.entity_type', 'al.entity_id', 'u.username', 'al.performed_at'];
        $orderCol = (int) ($params['order'][0]['column'] ?? 5);
        $orderDir = ($params['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        if (isset($columns[$orderCol])) {
            $builder->orderBy($columns[$orderCol], $orderDir);
        } else {
            $builder->orderBy('al.performed_at', 'DESC');
        }

        // Pagination
        $start  = (int) ($params['start'] ?? 0);
        $length = (int) ($params['length'] ?? 25);
        if ($length > 0) {
            $builder->limit($length, $start);
        }

        $rows = $builder->get()->getResultArray();

        return $this->jsonResponse([
            'draw'            => (int) ($params['draw'] ?? 1),
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredCount,
            'data'            => $rows,
        ]);
    }
}
