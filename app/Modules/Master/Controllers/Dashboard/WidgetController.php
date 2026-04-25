<?php

namespace Modules\Master\Controllers\Dashboard;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Config\WidgetDatasets;
use Config\WidgetTemplates;
use Modules\Master\Models\Dashboard\DashboardModel;
use Modules\Master\Models\Dashboard\DashboardWidgetModel;
use Modules\Master\Models\Dashboard\DashboardWidgetAccessModel;
use Modules\Master\Models\Dashboard\DashboardWidgetFilterModel;
use Modules\Master\Models\Dashboard\DashboardWidgetLogModel;
use Modules\Dashboard\Services\WidgetRendererService;

class WidgetController extends BaseController
{
    protected DashboardModel             $dashModel;
    protected DashboardWidgetModel       $widgetModel;
    protected DashboardWidgetAccessModel $accessModel;
    protected DashboardWidgetFilterModel $filterModel;
    protected DashboardWidgetLogModel    $logModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->dashModel   = new DashboardModel();
        $this->widgetModel = new DashboardWidgetModel();
        $this->accessModel = new DashboardWidgetAccessModel();
        $this->filterModel = new DashboardWidgetFilterModel();
        $this->logModel    = new DashboardWidgetLogModel();
    }

    // ── CRUD ──

    public function index()
    {
        $dashboardId = (int) ($this->request->getGet('dashboard_id') ?? 0);
        $dashboards  = $this->dashModel->orderBy('sort_order')->findAll();

        $widgets = [];
        if ($dashboardId) {
            $widgets = $this->widgetModel->getWidgetsByDashboard($dashboardId, false);
        } elseif ($dashboards) {
            $dashboardId = $dashboards[0]['id'];
            $widgets = $this->widgetModel->getWidgetsByDashboard($dashboardId, false);
        }

        foreach ($widgets as &$w) {
            $w['access'] = $this->accessModel->getAccessByWidget($w['id']);
        }
        unset($w);

        return view('Modules\Master\Views\dashboard\widgets\index', array_merge($this->data, [
            'title'       => 'Manage Widgets',
            'dashboards'  => $dashboards,
            'dashboardId' => $dashboardId,
            'widgets'     => $widgets,
            'groups'      => $this->loadGroups(),
        ]));
    }

    public function create()
    {
        $dashboardId = (int) $this->request->getGet('dashboard_id');
        $dsCfg       = config(WidgetDatasets::class);

        return view('Modules\Master\Views\dashboard\widgets\form', array_merge($this->data, [
            'title'       => 'Create Widget',
            'widget'      => null,
            'dashboardId' => $dashboardId,
            'dashboards'  => $this->dashModel->orderBy('sort_order')->findAll(),
            'groups'      => $this->loadGroups(),
            'access'      => [],
            'filters'     => [],
            'datasets'    => $dsCfg->all(),
            'opsByType'   => $dsCfg->operatorsByType,
        ]));
    }

    public function store()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $post = $this->request->getPost();
        $data = $this->extractWidgetData($post);
        $data['created_by'] = $this->currentUser->id;
        $data['is_active']  = (int) ($post['is_active'] ?? 0);

        if (!$this->widgetModel->validate($data)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->widgetModel->errors()], 422);
        }

        $id = $this->widgetModel->insert($data);
        $this->saveAccess($id, $post);
        $this->saveFilters($id, $post);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget created successfully', 'id' => $id]);
    }

    public function edit(int $id)
    {
        $widget = $this->widgetModel->find($id);
        if (!$widget) return redirect()->to(site_url('master/dashboard-widgets'))->with('error', 'Not found');

        if (is_string($widget['data_source'] ?? null)) {
            $widget['data_source'] = json_decode($widget['data_source'], true) ?? [];
        }
        if (is_string($widget['config_json'] ?? null)) {
            $widget['config_json'] = json_decode($widget['config_json'], true) ?? [];
        }

        $dsCfg = config(WidgetDatasets::class);

        return view('Modules\Master\Views\dashboard\widgets\form', array_merge($this->data, [
            'title'       => 'Edit Widget',
            'widget'      => $widget,
            'dashboardId' => $widget['dashboard_id'],
            'dashboards'  => $this->dashModel->orderBy('sort_order')->findAll(),
            'groups'      => $this->loadGroups(),
            'access'      => $this->accessModel->getAccessByWidget($id),
            'filters'     => $this->filterModel->getFiltersByWidget($id),
            'datasets'    => $dsCfg->all(),
            'opsByType'   => $dsCfg->operatorsByType,
        ]));
    }

    public function update(int $id)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $existing = $this->widgetModel->find($id);
        if (!$existing) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $post = $this->request->getPost();
        $data = $this->extractWidgetData($post);
        $data['updated_by'] = $this->currentUser->id;
        $data['slug']       = $existing['slug'];

        if (!$this->widgetModel->validate($data)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->widgetModel->errors()], 422);
        }

        $this->widgetModel->update($id, $data);
        $this->saveAccess($id, $post);
        $this->saveFilters($id, $post);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget updated']);
    }

    public function delete(int $id)
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        $this->accessModel->where('widget_id', $id)->delete();
        $this->filterModel->where('widget_id', $id)->delete();
        $this->widgetModel->delete($id);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget deleted']);
    }

    // ── AJAX actions ──

    public function toggleStatus()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        $id = (int) $this->request->getPost('id');
        $w  = $this->widgetModel->find($id);
        if (!$w) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        $this->widgetModel->update($id, ['is_active' => $w['is_active'] ? 0 : 1]);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Status toggled']);
    }

    public function cloneWidget()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        $id = (int) $this->request->getPost('id');
        $w  = $this->widgetModel->find($id);
        if (!$w) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);

        $this->db->transBegin();

        try {
            unset($w['id']);
            $w['title']      .= ' (Copy)';
            $w['slug']       .= '-copy-' . time();
            $w['is_active']  = 0;
            $w['created_by'] = $this->currentUser->id;
            $newId = $this->widgetModel->insert($w);

            foreach ($this->accessModel->getAccessByWidget($id) as $a) {
                unset($a['id']);
                $a['widget_id'] = $newId;
                $this->accessModel->insert($a);
            }
            foreach ($this->filterModel->getFiltersByWidget($id) as $f) {
                unset($f['id']);
                $f['widget_id'] = $newId;
                $this->filterModel->insert($f);
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Failed to clone widget.');
            }

            $this->db->transCommit();

            return $this->jsonResponse([
                'error' => 'No',
                'message' => 'Widget duplicated as a draft copy.',
                'id' => $newId,
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->jsonResponse([
                'error' => 'Yes',
                'message' => 'Unable to duplicate this widget right now. Please try again.',
            ], 500);
        }
    }

    public function preview()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        $id = (int) $this->request->getPost('widget_id');
        $w  = $this->widgetModel->find($id);
        if (!$w) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);

        if (is_string($w['data_source'] ?? null)) $w['data_source'] = json_decode($w['data_source'], true) ?? [];
        if (is_string($w['config_json'] ?? null)) $w['config_json'] = json_decode($w['config_json'], true) ?? [];

        $result = (new WidgetRendererService())->render($w, [], $this->ctx());
        return $this->jsonResponse(['error' => 'No', 'html' => $result['html']]);
    }

    public function updateSortOrders()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        foreach ($this->request->getPost('orders') ?? [] as $item) {
            $this->widgetModel->update($item['id'], ['sort_order' => (int) $item['sort_order']]);
        }
        return $this->jsonResponse(['error' => 'No', 'message' => 'Sort orders updated']);
    }

    public function logs(int $id)
    {
        return $this->jsonResponse(['error' => 'No', 'logs' => $this->logModel->getLogsByWidget($id, 100)]);
    }

    public function searchUsers()
    {
        $q = $this->request->getGet('q') ?? '';
        if (strlen($q) < 2) return $this->jsonResponse(['results' => []]);
        $users = $this->db->table('users')->select('id, username AS text')->like('username', $q)->limit(20)->get()->getResultArray();
        return $this->jsonResponse(['results' => $users]);
    }

    // ── Templates ──

    public function templates()
    {
        $dashboardId = (int) $this->request->getGet('dashboard_id');
        $dashboards  = $this->dashModel->orderBy('sort_order')->findAll();
        $activeRows  = $this->widgetModel
            ->select('dashboard_id, title')
            ->where('is_active', 1)
            ->findAll();

        $dashboardTemplateStates = [];
        foreach ($activeRows as $row) {
            $dashId = (int) ($row['dashboard_id'] ?? 0);
            $title  = strtolower(trim((string) ($row['title'] ?? '')));
            if (!$dashId || $title === '') {
                continue;
            }

            $dashboardTemplateStates[$dashId][$title] = true;
        }

        return view('Modules\Master\Views\dashboard\widgets\templates', array_merge($this->data, [
            'title'                   => 'Create from Template',
            'dashboardId'             => $dashboardId,
            'dashboards'              => $dashboards,
            'templates'               => config(WidgetTemplates::class)->all(),
            'categories'              => config(WidgetTemplates::class)->getCategories(),
            'dashboardTemplateStates' => $dashboardTemplateStates,
        ]));
    }

    public function createFromTemplate()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $templateKey = $this->request->getPost('template_key');
        $dashboardId = (int) $this->request->getPost('dashboard_id');

        if (!$this->dashModel->find($dashboardId)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Dashboard not found'], 404);
        }

        $tplCfg = config(WidgetTemplates::class);
        $tpl    = $tplCfg->get($templateKey);
        if (!$tpl) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Template not found'], 404);
        }

        $dsCfg = config(WidgetDatasets::class);
        $dsDef = $dsCfg->get($tpl['dataset'] ?? '');

        $ds = $tpl['data_source'] ?? [];
        if ($dsDef) {
            $ds['dataset'] = $tpl['dataset'];
            $ds['table']   = $dsDef['table'];
            $ds['alias']   = $dsDef['alias'];
            $ds['joins']   = $dsDef['joins'] ?? [];
        }

        $data = [
            'dashboard_id'     => $dashboardId,
            'title'            => $tpl['title'],
            'slug'             => url_title($tpl['title'], '-', true) . '-' . time(),
            'widget_type'      => $tpl['widget_type'],
            'chart_type'       => $tpl['chart_type'] ?? null,
            'width'            => $tpl['width'] ?? 'col-md-4',
            'min_height'       => 'auto',
            'sort_order'       => 0,
            'refresh_interval' => 0,
            'cache_ttl'        => 0,
            'icon'             => $tpl['icon'] ?? null,
            'color'            => $tpl['color'] ?? null,
            'click_url'        => null,
            'is_active'        => 0,
            'data_source'      => json_encode($ds),
            'config_json'      => json_encode($tpl['config_json'] ?? []),
            'created_by'       => $this->currentUser->id,
        ];

        if (!$this->widgetModel->validate($data)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->widgetModel->errors()], 422);
        }

        $id = $this->widgetModel->insert($data);

        if (!empty($tpl['filters']) && is_array($tpl['filters'])) {
            $this->filterModel->syncFilters((int) $id, $tpl['filters']);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => 'Widget "' . $tpl['title'] . '" created as a draft from template.',
            'id'      => $id,
        ]);
    }

    /**
     * AJAX: Return dataset fields metadata for the builder UI.
     */
    public function datasetMeta()
    {
        $key = $this->request->getGet('dataset') ?? '';
        $dsCfg = config(WidgetDatasets::class);
        $ds = $dsCfg->get($key);
        if (!$ds) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Unknown dataset'], 404);

        return $this->jsonResponse([
            'error'      => 'No',
            'fields'     => $ds['fields'],
            'opsByType'  => $dsCfg->operatorsByType,
        ]);
    }

    // ── Helpers ──

    protected function extractWidgetData(array $post): array
    {
        $data = [
            'dashboard_id'     => (int) ($post['dashboard_id'] ?? 0),
            'title'            => $post['title'] ?? '',
            'slug'             => url_title($post['title'] ?? '', '-', true) . '-' . time(),
            'widget_type'      => $post['widget_type'] ?? 'summary_card',
            'chart_type'       => $post['chart_type'] ?? null,
            'width'            => $post['width'] ?? 'col-md-4',
            'min_height'       => $post['min_height'] ?? 'auto',
            'sort_order'       => (int) ($post['sort_order'] ?? 0),
            'refresh_interval' => (int) ($post['refresh_interval'] ?? 0),
            'cache_ttl'        => (int) ($post['cache_ttl'] ?? 0),
            'icon'             => $post['icon'] ?? null,
            'color'            => $post['color'] ?? null,
            'click_url'        => $post['click_url'] ?? null,
            'is_active'        => (int) ($post['is_active'] ?? 1),
        ];

        // ── Build data_source from Dataset config ──
        $datasetKey = $post['dataset'] ?? '';
        $dsCfg      = config(WidgetDatasets::class);
        $dsDef      = $dsCfg->get($datasetKey);
        $ds         = [];

        if ($dsDef) {
            $ds['dataset'] = $datasetKey;
            $ds['table']   = $dsDef['table'];
            $ds['alias']   = $dsDef['alias'];
            $ds['joins']   = $dsDef['joins'] ?? [];

            // SELECT: build from chosen columns or aggregation
            $ds['select'] = $post['ds_select'] ?? '*';

            // WHERE: from conditions builder
            $ds['where'] = [];
            if (!empty($post['cond_field'])) {
                foreach ((array) $post['cond_field'] as $i => $cf) {
                    if (empty($cf)) continue;
                    $ds['where'][] = [
                        'field'    => $cf,
                        'operator' => $post['cond_op'][$i] ?? '=',
                        'value'    => $post['cond_value'][$i] ?? '',
                    ];
                }
            }
            $ds['cond_logic'] = $post['cond_logic'] ?? 'AND';

            // GROUP BY, ORDER BY, LIMIT
            $ds['group_by'] = $post['ds_group_by'] ?? null;
            $ds['order_by'] = !empty($post['ds_order_field'])
                ? [['field' => $post['ds_order_field'], 'dir' => $post['ds_order_dir'] ?? 'DESC']]
                : null;
            $ds['limit'] = (int) ($post['ds_limit'] ?? 0);
        }
        $data['data_source'] = json_encode($ds);

        // ── Build config_json based on widget_type ──
        $cfg = [];
        $wtype = $data['widget_type'];

        if ($wtype === 'summary_card') {
            $mode = $post['cfg_summary_mode'] ?? 'single';
            $cfg['mode'] = $mode;

            // Store visual aggregation builder rows for re-editing
            if (!empty($post['cfg_agg_rows'])) {
                $cfg['agg_rows'] = json_decode($post['cfg_agg_rows'], true) ?? [];
            }

            if ($mode === 'multi') {
                $items = [];
                foreach ((array) ($post['multi_value_field'] ?? []) as $i => $vf) {
                    if (empty($vf)) continue;
                    $items[] = [
                        'value_field' => $vf,
                        'label'       => $post['multi_label'][$i] ?? '',
                        'click_url'   => $post['multi_click_url'][$i] ?? '',
                        'format'      => $post['multi_format'][$i] ?? 'number',
                    ];
                }
                $cfg['items'] = $items;
            } else {
                $cfg['value_field'] = $post['cfg_value_field'] ?? 'value';
                $cfg['label']       = $post['cfg_label'] ?? $data['title'];
                $cfg['format']      = $post['cfg_format'] ?? 'number';
            }
        } elseif ($wtype === 'table') {
            // Columns from checkbox picker
            $cols = [];
            foreach ((array) ($post['tbl_columns'] ?? []) as $colKey) {
                $cols[] = [
                    'key'      => $colKey,
                    'label'    => $post['tbl_col_labels'][$colKey] ?? ucwords(str_replace(['_', '.'], [' ', ' '], preg_replace('/^\w+\./', '', $colKey))),
                    'sortable' => true,
                ];
            }
            $cfg['columns']    = $cols;
            $cfg['empty_text'] = $post['cfg_empty_text'] ?? 'No data available';
            $cfg['export']     = !empty($post['cfg_export']);
        } elseif ($wtype === 'chart') {
            $cfg['chart_library'] = 'apexcharts';
            $cfg['label_field']   = $post['cfg_label_field'] ?? '';
            $cfg['value_field']   = $post['cfg_value_field'] ?? '';
            $cfg['series_field']  = $post['cfg_series_field'] ?? null;
            $cfg['colors']        = $post['cfg_colors'] ?? null;
            $cfg['height']        = (int) ($post['cfg_chart_height'] ?? 350);
        }
        $data['config_json'] = json_encode($cfg);

        return $data;
    }

    protected function saveAccess(int $widgetId, array $post): void
    {
        $groupIds = array_filter(array_map('intval', $post['access_groups'] ?? []));
        $userIds  = array_filter(array_map('intval', $post['access_users'] ?? []));
        $this->accessModel->syncWidgetAccess($widgetId, $groupIds, $userIds);
    }

    protected function saveFilters(int $widgetId, array $post): void
    {
        $filters = [];
        if (!empty($post['filter_key'])) {
            foreach ((array) $post['filter_key'] as $i => $key) {
                if (empty($key)) continue;
                $filters[] = [
                    'filter_key'   => $key,
                    'filter_label' => $post['filter_label'][$i] ?? $key,
                    'filter_type'  => $post['filter_type'][$i] ?? 'select',
                    'db_column'    => $post['filter_db_column'][$i] ?? null,
                    'default_value'=> $post['filter_default'][$i] ?? null,
                    'is_global'    => !empty($post['filter_is_global'][$i]) ? 1 : 0,
                    'sort_order'   => $i,
                ];
            }
        }
        $this->filterModel->syncFilters($widgetId, $filters);
    }

    protected function loadGroups(): array
    {
        return $this->db->table('groups')->select('id, name')->get()->getResultArray();
    }
}
