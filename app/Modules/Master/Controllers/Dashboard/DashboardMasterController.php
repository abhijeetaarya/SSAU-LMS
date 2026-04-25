<?php

namespace Modules\Master\Controllers\Dashboard;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\Dashboard\DashboardModel;
use Modules\Master\Models\Dashboard\DashboardWidgetModel;
use Modules\Master\Models\Dashboard\DashboardWidgetAccessModel;
use Modules\Master\Models\Dashboard\DashboardWidgetFilterModel;
use Modules\Master\Models\Dashboard\DashboardGroupDefaultModel;
use Modules\Auth\Models\UserGroupModel;

class DashboardMasterController extends BaseController
{
    protected DashboardModel $model;
    protected DashboardGroupDefaultModel $groupDefaultModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->model             = new DashboardModel();
        $this->groupDefaultModel = new DashboardGroupDefaultModel();
    }

    public function index()
    {
        $dashboards = $this->model->orderBy('sort_order', 'ASC')->findAll();

        $widgetModel = new DashboardWidgetModel();
        foreach ($dashboards as &$d) {
            $d['default_groups'] = $this->groupDefaultModel->getGroupsForDashboard($d['id']);
            $d['widget_count']   = $widgetModel->where('dashboard_id', $d['id'])->countAllResults();
        }
        unset($d);

        $groups = (new UserGroupModel())->where('status', 1)->orderBy('display_name', 'ASC')->findAll();

        return view('Modules\Master\Views\dashboard\dashboards\index', array_merge($this->data, [
            'title'      => 'Manage Dashboards',
            'dashboards' => $dashboards,
            'groups'     => $groups,
        ]));
    }

    public function create()
    {
        $groups = (new UserGroupModel())->where('status', 1)->orderBy('display_name', 'ASC')->findAll();

        return view('Modules\Master\Views\dashboard\dashboards\form', array_merge($this->data, [
            'title'         => 'Create Dashboard',
            'dashboard'     => null,
            'groups'        => $groups,
            'defaultGroups' => [],
        ]));
    }

    public function store()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $data = [
            'title'       => $this->request->getPost('title'),
            'slug'        => url_title($this->request->getPost('title'), '-', true),
            'description' => $this->request->getPost('description'),
            'is_default'  => (int) $this->request->getPost('is_default'),
            'is_active'   => (int) ($this->request->getPost('is_active') ?? 1),
            'sort_order'  => (int) $this->request->getPost('sort_order'),
            'created_by'  => $this->currentUser->id,
        ];

        if (!$this->model->validate($data)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->model->errors()], 422);
        }

        if ($data['is_default']) {
            $this->model->set('is_default', 0)->update();
        }

        $id = $this->model->insert($data);

        // Save group defaults
        $groupIds = array_filter(array_map('intval', $this->request->getPost('default_groups') ?? []));
        $this->groupDefaultModel->syncForDashboard($id, $groupIds);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Dashboard created successfully', 'id' => $id]);
    }

    public function edit(int $id)
    {
        $dashboard = $this->model->find($id);
        if (!$dashboard) return redirect()->to(site_url('master/dashboards'))->with('error', 'Not found');

        $groups        = (new UserGroupModel())->where('status', 1)->orderBy('display_name', 'ASC')->findAll();
        $defaultGroups = $this->groupDefaultModel->getGroupsForDashboard($id);

        return view('Modules\Master\Views\dashboard\dashboards\form', array_merge($this->data, [
            'title'         => 'Edit Dashboard',
            'dashboard'     => $dashboard,
            'groups'        => $groups,
            'defaultGroups' => $defaultGroups,
        ]));
    }

    public function update(int $id)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboard = $this->model->find($id);
        if (!$dashboard) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $data = [
            'title'       => $this->request->getPost('title'),
            'slug'        => url_title($this->request->getPost('title'), '-', true),
            'description' => $this->request->getPost('description'),
            'is_default'  => (int) $this->request->getPost('is_default'),
            'is_active'   => (int) ($this->request->getPost('is_active') ?? 1),
            'sort_order'  => (int) $this->request->getPost('sort_order'),
            'updated_by'  => $this->currentUser->id,
        ];

        if (!$this->model->validate($data)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->model->errors()], 422);
        }

        if ($data['is_default']) {
            $this->model->where('id !=', $id)->set('is_default', 0)->update();
        }

        $this->model->update($id, $data);

        // Save group defaults
        $groupIds = array_filter(array_map('intval', $this->request->getPost('default_groups') ?? []));
        $this->groupDefaultModel->syncForDashboard($id, $groupIds);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Dashboard updated']);
    }

    public function delete(int $id)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboard = $this->model->find($id);
        if (!$dashboard) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Dashboard not found'], 404);
        }

        $forceDelete = (int) ($this->request->getPost('force_delete') ?? 0) === 1;

        $widgetModel  = new DashboardWidgetModel();
        $accessModel  = new DashboardWidgetAccessModel();
        $filterModel  = new DashboardWidgetFilterModel();
        $widgetCount  = $widgetModel->where('dashboard_id', $id)->countAllResults();

        if ($widgetCount > 0 && !$forceDelete) {
            return $this->jsonResponse([
                'error'        => 'Yes',
                'message'      => 'This dashboard still has widgets attached.',
                'requires_confirmation' => true,
                'widget_count' => $widgetCount,
            ], 409);
        }

        $this->db->transBegin();

        try {
            $widgets = $widgetModel->where('dashboard_id', $id)->findAll();
            foreach ($widgets as $widget) {
                $accessModel->where('widget_id', $widget['id'])->delete();
                $filterModel->where('widget_id', $widget['id'])->delete();
                $widgetModel->delete($widget['id']);
            }

            $this->groupDefaultModel->where('dashboard_id', $id)->delete();
            $this->model->delete($id);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Failed to delete dashboard.');
            }

            $this->db->transCommit();

            return $this->jsonResponse([
                'error' => 'No',
                'message' => $widgetCount > 0
                    ? 'Dashboard and its widgets were deleted successfully.'
                    : 'Dashboard deleted successfully',
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->jsonResponse([
                'error' => 'Yes',
                'message' => 'Unable to delete this dashboard right now. Please try again.',
            ], 500);
        }
    }

    public function toggleStatus()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');
        $dashboard = $this->model->find($id);
        if (!$dashboard) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $this->model->update($id, ['is_active' => $dashboard['is_active'] ? 0 : 1]);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Status updated']);
    }

    public function updateSortOrders()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $orders = $this->request->getPost('orders') ?? [];
        foreach ($orders as $o) {
            $this->model->update((int) $o['id'], ['sort_order' => (int) $o['sort_order']]);
        }
        return $this->jsonResponse(['error' => 'No', 'message' => 'Order updated']);
    }

    /**
     * Clone a dashboard with all its widgets and access rules.
     */
    public function cloneDashboard(int $id)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboard = $this->model->find($id);
        if (!$dashboard) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $widgetModel  = new DashboardWidgetModel();
        $accessModel  = new DashboardWidgetAccessModel();
        $filterModel  = new DashboardWidgetFilterModel();
        $widgets      = $widgetModel->where('dashboard_id', $id)->findAll();
        $groupIds     = $this->groupDefaultModel->getGroupsForDashboard($id);

        $this->db->transBegin();

        try {
            $newDash = [
                'title'       => $dashboard['title'] . ' (Copy)',
                'slug'        => $dashboard['slug'] . '-copy-' . time(),
                'description' => $dashboard['description'],
                'is_default'  => 0,
                'is_active'   => 0,
                'sort_order'  => (int) $dashboard['sort_order'] + 1,
                'created_by'  => $this->currentUser->id,
            ];
            $newDashId = $this->model->insert($newDash);

            foreach ($widgets as $w) {
                $oldWidgetId = $w['id'];
                unset($w['id'], $w['created_at'], $w['updated_at']);
                $w['dashboard_id'] = $newDashId;
                $w['slug']         = $w['slug'] . '-copy-' . time();
                $w['is_active']    = 0;
                $w['created_by']   = $this->currentUser->id;
                $newWidgetId       = $widgetModel->insert($w);

                $accessRows = $accessModel->where('widget_id', $oldWidgetId)->findAll();
                foreach ($accessRows as $a) {
                    unset($a['id']);
                    $a['widget_id'] = $newWidgetId;
                    $accessModel->insert($a);
                }

                $filterRows = $filterModel->where('widget_id', $oldWidgetId)->findAll();
                foreach ($filterRows as $f) {
                    unset($f['id']);
                    $f['widget_id'] = $newWidgetId;
                    $filterModel->insert($f);
                }
            }

            $this->groupDefaultModel->syncForDashboard($newDashId, $groupIds);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Failed to clone dashboard.');
            }

            $this->db->transCommit();

            return $this->jsonResponse([
                'error'   => 'No',
                'message' => 'Dashboard cloned as "' . $newDash['title'] . '" with ' . count($widgets) . ' widgets. The copy is saved as a draft.',
                'id'      => $newDashId,
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->jsonResponse([
                'error' => 'Yes',
                'message' => 'Unable to clone this dashboard right now. Please try again.',
            ], 500);
        }
    }
}
