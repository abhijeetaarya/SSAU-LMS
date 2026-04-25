<?php

namespace Modules\Heatpump\Master\Controllers;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Core\Controllers\HpBaseController;
use Modules\Auth\Models\UserGroupModel;

class HpLeadViewController extends HpBaseController
{
    protected UserGroupModel $groupModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->groupModel = new UserGroupModel();
    }

    /**
     * Lead View Manager page with role and list-type selectors.
     */
    public function index()
    {
        $this->data['title'] = 'HP Lead View Manager';
        $this->data['roles'] = $this->groupModel->findAll();

        return view('Modules\Heatpump\Master\Views\leads_view', $this->data);
    }

    /**
     * AJAX – returns partial HTML for a role + list-key combination.
     */
    public function loadRoleView(int $roleId, string $listKey)
    {
        // All active columns from HP DB
        $allCols = $this->hpDb->table('lead_column_master')
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // Role columns for this list key
        $roleCols = $this->hpDb->table('role_lead_view_columns')
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->orderBy('position', 'ASC')
            ->get()
            ->getResultArray();

        // Index by column_key
        $roleIndex = [];
        foreach ($roleCols as $rc) {
            $roleIndex[$rc['column_key']] = $rc;
        }

        // Split into selected (visible) and available columns
        $selectedCols  = [];
        $availableCols = [];

        foreach ($allCols as $c) {
            $key = $c['column_key'];
            if (isset($roleIndex[$key]) && (int) $roleIndex[$key]['visible'] === 1) {
                $c['_position'] = (int) $roleIndex[$key]['position'];
                $selectedCols[] = $c;
            } else {
                $availableCols[] = $c;
            }
        }

        // Sort selected by position
        usort($selectedCols, function ($a, $b) {
            return ($a['_position'] ?? 9999) <=> ($b['_position'] ?? 9999);
        });

        // Current default sort
        $currentSortCol = '';
        $currentSortDir = 'asc';
        foreach ($roleCols as $rc) {
            if (!empty($rc['is_default_sort'])) {
                $currentSortCol = $rc['column_key'];
                $currentSortDir = $rc['sort_direction'];
                break;
            }
        }

        return view('Modules\Heatpump\Master\Views\leads_view_role_columns', [
            'roleId'         => $roleId,
            'listKey'        => $listKey,
            'selectedCols'   => $selectedCols,
            'availableCols'  => $availableCols,
            'currentSortCol' => $currentSortCol,
            'currentSortDir' => $currentSortDir,
        ]);
    }

    /**
     * AJAX POST – save column config for a role + list key.
     */
    public function saveRoleView()
    {
        $roleId  = (int) $this->request->getPost('role_id');
        $listKey = (string) $this->request->getPost('list_key');
        $cols    = $this->request->getPost('cols') ?? [];
        $sortCol = (string) $this->request->getPost('sort_col');
        $sortDir = (string) $this->request->getPost('sort_dir') ?: 'asc';

        if (!$roleId || !$listKey) {
            return $this->response->setJSON([
                'error'   => 'Yes',
                'message' => 'Missing role or list key',
            ]);
        }

        // Remove old config for this role + list
        $this->hpDb->table('role_lead_view_columns')
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->delete();

        // Insert new rows – only selected (visible) columns are posted
        foreach ($cols as $columnKey => $c) {
            $position = isset($c['position']) ? (int) $c['position'] : 9999;

            $this->hpDb->table('role_lead_view_columns')->insert([
                'role_id'         => $roleId,
                'list_key'        => $listKey,
                'column_key'      => $columnKey,
                'position'        => $position,
                'visible'         => 1,
                'is_default_sort' => ($sortCol === $columnKey) ? 1 : 0,
                'sort_direction'  => $sortDir,
            ]);
        }

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'Configuration saved successfully',
        ]);
    }
}
