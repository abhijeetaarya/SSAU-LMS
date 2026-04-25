<?php

namespace Modules\Heatpump\Leads\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use CodeIgniter\Database\BaseBuilder;
use Hermawan\DataTables\DataTable;
use Modules\Heatpump\Leads\Models\HpLeadModel;
use Modules\Heatpump\Leads\Services\HpLeadVisibilityService;

/**
 * Heatpump SavedViews controller — powers the DataTable for HP leads.
 *
 * Same architecture as Solar SavedViews but queries the heatpump database.
 * Uses lead_column_master, role_lead_view_columns, tbl_saved_views
 * from the heatpump DB.
 */
class HpSavedViews extends HpBaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /* ============================================================
       Saved Views: list (user's views)
    ============================================================ */
    public function views_list()
    {
        $ctx = $this->ctx();
        $uid = (int) $ctx['user_id'];

        $rows = $this->hpDb->table('tbl_saved_views')
            ->where('user_id', $uid)
            ->orderBy('is_default', 'DESC')
            ->orderBy('title', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON(['views' => $rows]);
    }

    /* ============================================================
       Show a single saved view
    ============================================================ */
    public function showView($id)
    {
        $ctx    = $this->ctx();
        $uid    = (int) $ctx['user_id'];
        $viewId = (int) $id;

        $view = $this->hpDb->table('tbl_saved_views')
            ->where(['id' => $viewId, 'user_id' => $uid])
            ->get()->getRowArray();

        if (! $view) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Not found']);
        }

        // Decode JSON fields
        foreach (['column_keys', 'filter_rules'] as $f) {
            if (is_string($view[$f] ?? null)) {
                $view[$f] = json_decode($view[$f], true);
            }
        }

        return $this->response->setJSON(['status' => true, 'view' => $view]);
    }

    /* ============================================================
       Save / update a saved view
    ============================================================ */
    public function saveView()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $ctx    = $this->ctx();
        $uid    = (int) $ctx['user_id'];
        $viewId = (int) ($this->request->getPost('id') ?? 0);

        $data = [
            'title'        => trim((string) $this->request->getPost('title')),
            'list_key'     => trim((string) ($this->request->getPost('list_key') ?? 'all_leads')),
            'column_keys'  => json_encode($this->request->getPost('column_keys') ?? []),
            'filter_rules' => json_encode($this->request->getPost('filter_rules') ?? []),
            'sort_column'  => $this->request->getPost('sort_column'),
            'sort_dir'     => $this->request->getPost('sort_dir') ?? 'desc',
            'page_length'  => (int) ($this->request->getPost('page_length') ?? 25),
        ];

        if ($data['title'] === '') {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Title is required'], 422);
        }

        if ($viewId > 0) {
            $this->hpDb->table('tbl_saved_views')
                ->where(['id' => $viewId, 'user_id' => $uid])
                ->update($data);
        } else {
            $data['user_id'] = $uid;
            $this->hpDb->table('tbl_saved_views')->insert($data);
            $viewId = $this->hpDb->insertID();
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Saved', 'id' => $viewId]);
    }

    /* ============================================================
       Delete a saved view
    ============================================================ */
    public function deleteView($id)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $uid = (int) $this->ctx()['user_id'];
        $this->hpDb->table('tbl_saved_views')
            ->where(['id' => (int) $id, 'user_id' => $uid])
            ->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => 'Deleted']);
    }

    /* ============================================================
       Columns: return column metadata for DataTable init
    ============================================================ */
    public function columns()
    {
        $ctx     = $this->ctx();
        $viewId  = (int) ($this->request->getGet('view_id') ?? 0);
        $listKey = trim((string) ($this->request->getGet('list_key') ?? 'all_leads'));

        $viewRow = null;
        if ($viewId > 0) {
            $viewRow = $this->hpDb->table('tbl_saved_views')
                ->where('id', $viewId)
                ->get()->getRowArray();
            if ($viewRow && is_string($viewRow['column_keys'] ?? null)) {
                $viewRow['column_keys'] = json_decode($viewRow['column_keys'], true);
            }
        }

        $fallbackKeys = ['lead_id', 'customer_name', 'phone_no', 'state', 'feedback', 'create_date'];
        $allowedKeys  = $this->resolveAllowedKeys($ctx, $viewRow, $fallbackKeys);

        $metaRows = $this->hpDb->table('lead_column_master')
            ->whereIn('column_key', $allowedKeys)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();

        // Maintain order from allowedKeys
        $metaByKey = [];
        foreach ($metaRows as $m) {
            $metaByKey[$m['column_key']] = $m;
        }

        $columns = [];
        foreach ($allowedKeys as $k) {
            $m = $metaByKey[$k] ?? null;
            if (! $m) continue;

            $columns[] = [
                'data'       => $k,
                'name'       => $m['db_expression'] ?? $k,
                'title'      => $m['label'] ?? $k,
                'orderable'  => (bool) ($m['sortable'] ?? true),
                'searchable' => (bool) ($m['searchable'] ?? true),
            ];
        }

        $pageLength = 25;
        if ($viewRow && isset($viewRow['page_length'])) {
            $pageLength = (int) $viewRow['page_length'];
        }

        return $this->response->setJSON([
            'status'      => true,
            'keys'        => $allowedKeys,
            'columns'     => $columns,
            'page_length' => $pageLength,
        ]);
    }

    /* ============================================================
       DataTable: main HP leads list with DB-driven columns
    ============================================================ */
    public function datatable()
    {
        $ctx = $this->ctx();

        $viewId  = (int) ($this->request->getGet('view_id') ?: $this->request->getPost('view_id'));
        $listKey = (string) ($this->request->getPost('list_key') ?: $this->request->getGet('list_key') ?: 'all_leads');

        $viewRow          = null;
        $savedFilterRules = null;

        if ($viewId > 0) {
            $viewRow = $this->hpDb->table('tbl_saved_views')
                ->where('id', $viewId)
                ->get()->getRowArray();

            if ($viewRow) {
                if (is_string($viewRow['column_keys'] ?? null))  $viewRow['column_keys']  = json_decode($viewRow['column_keys'], true);
                if (is_string($viewRow['filter_rules'] ?? null)) $viewRow['filter_rules'] = json_decode($viewRow['filter_rules'], true);
                $savedFilterRules = $viewRow['filter_rules'] ?? null;
            }
        }

        $fallbackKeys = ['lead_id', 'customer_name', 'phone_no', 'state', 'feedback', 'create_date'];
        $allowedKeys  = $this->resolveAllowedKeys($ctx, $viewRow, $fallbackKeys);

        if (empty($allowedKeys)) {
            $builder = $this->hpDb->table('leads')->where('1 = 0', null, false);
            return DataTable::of($builder)->toJson(true);
        }

        // Load column metadata
        $visibleMetaRows = $this->hpDb->table('lead_column_master')
            ->whereIn('column_key', $allowedKeys)
            ->where('is_active', 1)
            ->get()->getResultArray();

        $meta = [];
        foreach ($visibleMetaRows as $m) {
            $meta[$m['column_key']] = $m;
        }

        // All active columns for filter meta
        $filterMetaRows = $this->hpDb->table('lead_column_master')
            ->where('is_active', 1)
            ->get()->getResultArray();

        $filterMeta = [];
        foreach ($filterMetaRows as $m) {
            $filterMeta[$m['column_key']] = $m;
        }

        // Build query on heatpump DB
        /** @var BaseBuilder $builder */
        $builder = $this->hpDb->table('leads l');

        // Dynamic joins from column master
        $addedJoins      = [];
        $joinCandidateKeys = array_unique(array_merge($allowedKeys, array_keys($filterMeta)));

        foreach ($joinCandidateKeys as $k) {
            $m = $filterMeta[$k] ?? $meta[$k] ?? null;
            if (! $m) continue;

            $joinTable = trim((string) ($m['join_table'] ?? ''));
            $joinCond  = trim((string) ($m['join_condition'] ?? ''));

            if ($joinTable === '' || $joinCond === '') continue;
            if (isset($addedJoins[$joinTable])) continue;

            $joinType = strtolower(trim((string) ($m['join_type'] ?? 'left'))) ?: 'left';
            $builder->join($joinTable, $joinCond, $joinType);
            $addedJoins[$joinTable] = true;
        }

        // Visibility filtering
        (new HpLeadVisibilityService())->apply($builder, $ctx);
        $this->applyListFilters($builder, $listKey);

        // Build SELECT
        $select = ['l.id AS id'];
        foreach ($allowedKeys as $k) {
            if (! isset($meta[$k])) continue;
            $dbExpr = trim((string) ($meta[$k]['db_expression'] ?? ''));
            if ($dbExpr === '') continue;
            $alias    = '`' . str_replace('`', '', $k) . '`';
            $select[] = $dbExpr . ' AS ' . $alias;
        }

        // Always include follow_count for feedback formatter
        if (! in_array('follow_count', $allowedKeys) && isset($filterMeta['follow_count'])) {
            $fuMeta = $filterMeta['follow_count'];
            $fuJoin = trim((string) ($fuMeta['join_table'] ?? ''));
            $fuCond = trim((string) ($fuMeta['join_condition'] ?? ''));
            if ($fuJoin !== '' && $fuCond !== '' && ! isset($addedJoins[$fuJoin])) {
                $builder->join($fuJoin, $fuCond, 'left');
            }
            $select[] = 'COALESCE(fc.cnt, 0) AS `follow_count`';
        }

        $builder->select(implode(', ', $select), false);

        // Apply saved + runtime advanced filters
        $advRulesJson = $this->request->getPost('adv_rules');
        $advRules     = [];

        if (! empty($savedFilterRules)) {
            $decoded = is_array($savedFilterRules) ? $savedFilterRules : json_decode((string) $savedFilterRules, true);
            if (! empty($decoded['rules'])) {
                $advRules = $decoded;
            }
        }

        if (! empty($advRulesJson)) {
            $decoded = is_array($advRulesJson) ? $advRulesJson : json_decode((string) $advRulesJson, true);
            if (! empty($decoded['rules'])) {
                if (! empty($advRules['rules'])) {
                    $advRules = ['condition' => 'AND', 'rules' => [$advRules, $decoded]];
                } else {
                    $advRules = $decoded;
                }
            }
        }

        if (! empty($advRules['rules'])) {
            $this->applyAdvancedFilters($builder, $advRules, $filterMeta);
        }

        // Extra DT filters
        $this->applyExtraTableFilters($builder);

        // Ordering
        $order = $this->request->getPost('order')[0] ?? null;
        if ($order) {
            $colIdx = (int) ($order['column'] ?? 0);
            $dir    = strtolower((string) ($order['dir'] ?? 'asc')) === 'asc' ? 'ASC' : 'DESC';

            if ($colIdx >= 2) {
                $dataIdx = $colIdx - 2;
                $colKey  = $allowedKeys[$dataIdx] ?? null;

                if ($colKey && isset($meta[$colKey]) && (int) ($meta[$colKey]['sortable'] ?? 0) === 1) {
                    $dbExpr   = trim((string) ($meta[$colKey]['db_expression'] ?? ''));
                    $sortExpr = trim((string) ($meta[$colKey]['sort_expression'] ?? ''));

                    if ($sortExpr !== '') {
                        $builder->orderBy($sortExpr, $dir, false);
                    } elseif ($dbExpr !== '' && preg_match('/\w+\s*\(/', $dbExpr)) {
                        $builder->orderBy($colKey, $dir);
                    } elseif ($dbExpr !== '') {
                        $builder->orderBy($dbExpr, $dir);
                    }
                }
            }
        } else {
            $builder->orderBy('l.id', 'DESC');
        }

        // Searchable columns
        $searchableDbCols = [];
        foreach ($allowedKeys as $k) {
            if (! isset($meta[$k]) || (int) ($meta[$k]['searchable'] ?? 0) !== 1) continue;
            $expr = trim((string) $meta[$k]['db_expression']);
            if ($expr !== '') $searchableDbCols[] = $expr;
        }
        $searchableDbCols = array_values(array_unique($searchableDbCols));

        return DataTable::of($builder)
            ->format('lead_id', function ($value) {
                if (auth()->user()->can('heatpump.salesform.view')) {
                    return "<a href='" . base_url('hp/salesform/' . $value) . "' target='_blank'>" . esc($value) . "</a>";
                }
                return esc($value);
            })
            ->format('phone_no', fn($v) => $v ? '<a href="tel:' . $v . '">' . $v . '</a>' : '')
            ->format('mobile_no', fn($v) => $v ? '<a href="tel:' . $v . '">' . $v . '</a>' : '')
            ->edit('complete_address', function ($row) {
                return ($row->complete_address ?? '') . '<br>' .
                    anchor('hp/leads/map/' . ($row->id ?? ''), '<i class="fas fa-map-marker"></i>', 'class="badge rounded-pill bg-warning float-end" target="_blank"');
            })
            ->edit('customer_name', function ($row) {
                $count = (new HpLeadModel())->duplicate_lead((int) $row->id, 'count');
                $badge = $count > 1
                    ? ' <span class="btn btn-xs btn-warning duplicate_leads_detail" data-lead_id="' . $row->id . '"><i class="fa-solid fa-clone"></i></span>'
                    : '';
                return ($row->customer_name ?? '') . '<br>' . $badge;
            })
            ->format('create_date', fn($v) => $v ? date_display($v) : '')
            ->format('sale_date', fn($v) => $v ? date_display($v) : '')
            ->format('plumber_install_date', fn($v) => $v ? date_display($v) : '')
            ->format('electrician_install_date', fn($v) => $v ? date_display($v) : '')
            ->format('quotation_sent_on', fn($v) => $v ? date_display($v) : '')
            ->edit('feedback', function ($row) {
                $status = trim((string) ($row->feedback ?? ''));
                if (! auth()->user()->can('heatpump.leads.edit')) return $status;

                $output = (int) ($row->output ?? 0);
                $count  = (int) ($row->follow_count ?? 0);

                if ($status === '') $status = 'N/A';

                $btnClass = 'btn-outline-secondary';
                if (strtolower($status) === 'open')  $btnClass = 'btn-warning';
                if (strtolower($status) === 'close') $btnClass = 'btn-danger';
                if (strtolower($status) === 'close' && $output === 1) $btnClass = 'btn-success';

                return sprintf(
                    '<button type="button" class="btn btn-xs %s js-followups" data-lead-id="%d" data-status="%s">%s <div class="badge bg-label-secondary rounded-pill fw-normal ms-1">%d</div></button>',
                    $btnClass, (int) $row->id, esc($status), esc($status), $count
                );
            })
            ->filter(function ($builder, $request) use ($searchableDbCols) {
                $search = '';
                if (is_array($request) && isset($request['search']['value'])) {
                    $search = (string) $request['search']['value'];
                } elseif (is_object($request) && isset($request->search->value)) {
                    $search = (string) $request->search->value;
                }
                $search = trim($search);
                if ($search === '' || empty($searchableDbCols)) return;

                $builder->groupStart();
                foreach ($searchableDbCols as $expr) {
                    $builder->orLike($expr, $search);
                }
                $builder->groupEnd();
            })
            ->add('actions', function ($row) {
                $actions = [];
                if (auth()->user()->can('heatpump.leads.edit')) {
                    $actions[] = ['key' => 'edit_lead', 'label' => 'Edit', 'icon' => 'icon-base fas fa-edit'];
                }
                if (auth()->user()->can('heatpump.salesform.view')) {
                    $actions[] = ['key' => 'open_salesform', 'label' => 'Sales Form', 'icon' => 'icon-base fas fa-file-alt'];
                }
                if (auth()->user()->can('heatpump.leads.edit')) {
                    $actions[] = ['key' => 'transfer_to_solar', 'label' => 'Transfer to Solar', 'icon' => 'icon-base fas fa-exchange-alt'];
                }
                if (auth()->user()->can('heatpump.leads.delete')) {
                    $actions[] = ['key' => 'delete', 'label' => 'Delete', 'icon' => 'icon-base fas fa-trash'];
                }
                return $actions;
            })
            ->add('_id', fn($row) => (int) ($row->id ?? 0))
            ->toJson(true);
    }

    /* ============================================================
       Helper: resolve allowed column keys
    ============================================================ */
    protected function resolveAllowedKeys(array $ctx, ?array $viewRow, array $fallback): array
    {
        $roleId = (int) ($ctx['user_group_id'] ?? 0);

        // View-defined columns take priority
        if (! empty($viewRow['column_keys']) && is_array($viewRow['column_keys'])) {
            return $viewRow['column_keys'];
        }

        // Role-based columns (per-row schema matching Solar)
        $roleRows = $this->hpDb->table('role_lead_view_columns')
            ->where('role_id', $roleId)
            ->where('visible', 1)
            ->orderBy('position', 'ASC')
            ->get()->getResultArray();

        if (! empty($roleRows)) {
            $keys = array_column($roleRows, 'column_key');
            if (! empty($keys)) {
                return $keys;
            }
        }

        return $fallback;
    }

    /* ============================================================
       Helper: apply list-key filters
    ============================================================ */
    protected function applyListFilters(BaseBuilder $builder, string $listKey): void
    {
        switch ($listKey) {
            case 'all_leads':
                break;

            case 'sales_leads':
                $builder->groupStart()
                    ->where('l.feedback', 'Close')
                    ->where('l.output', 1)
                    ->where('l.reason', 15)
                ->groupEnd();
                break;

            case 'boi_leads':
                // Balance on Install: approved but not yet fully installed
                $builder->groupStart()
                    ->where('l.feedback', 'Close')
                    ->where('l.output', 1)
                    ->where('l.reason', 15)
                    ->where('l.approved_by_customer', 'Yes')
                ->groupEnd();
                break;

            default:
                $builder->where('1 = 0', null, false);
        }
    }

    /* ============================================================
       Helper: apply advanced filters (recursive)
    ============================================================ */
    protected function applyAdvancedFilters(BaseBuilder $builder, array $advRules, array $meta): bool
    {
        $rules = $advRules['rules'] ?? [];
        if (empty($rules)) return false;

        $condition  = strtoupper((string) ($advRules['condition'] ?? 'AND')) === 'OR' ? 'OR' : 'AND';
        $appliedAny = false;
        $first      = true;

        foreach ($rules as $rule) {
            if (! is_array($rule)) continue;

            // Nested group
            if (! empty($rule['rules'])) {
                $first ? $builder->groupStart() : ($condition === 'OR' ? $builder->orGroupStart() : $builder->groupStart());
                $nested = $this->applyAdvancedFilters($builder, $rule, $meta);
                $builder->groupEnd();
                if ($nested) { $appliedAny = true; $first = false; }
                continue;
            }

            $fieldKey = (string) ($rule['field'] ?? $rule['id'] ?? '');
            $operator = strtolower(trim((string) ($rule['operator'] ?? '')));
            $value    = $rule['value'] ?? null;
            $valueTo  = $rule['value_to'] ?? null;

            if ($fieldKey === '' || $operator === '') continue;

            $metaRow = $meta[$fieldKey] ?? null;
            if (! $metaRow) continue;

            $expr = trim((string) ($metaRow['db_expression'] ?? ''));
            if ($expr === '') continue;

            $noValueOps = ['is_null', 'is_not_null', 'today', 'yesterday', 'this_week', 'last_week', 'this_month', 'last_month', 'this_year', 'last_year'];

            if (! in_array($operator, $noValueOps, true)) {
                if ($value === null || $value === '' || (is_array($value) && empty($value))) continue;
            }

            $useOr = (! $first && $condition === 'OR');

            switch ($operator) {
                case 'equal': case '=':
                    $useOr ? $builder->orWhere($expr, $value) : $builder->where($expr, $value);
                    break;
                case 'not_equal': case '!=':
                    $useOr ? $builder->orWhere("$expr !=", $value) : $builder->where("$expr !=", $value);
                    break;
                case 'contains':
                    $useOr ? $builder->orLike($expr, $value) : $builder->like($expr, $value);
                    break;
                case 'not_contains':
                    $useOr ? $builder->orNotLike($expr, $value) : $builder->notLike($expr, $value);
                    break;
                case 'in':
                    $vals = is_array($value) ? array_filter($value, fn($v) => $v !== '' && $v !== null) : [$value];
                    if ($vals) $useOr ? $builder->orWhereIn($expr, $vals) : $builder->whereIn($expr, $vals);
                    break;
                case 'not_in':
                    $vals = is_array($value) ? array_filter($value, fn($v) => $v !== '' && $v !== null) : [$value];
                    if ($vals) $useOr ? $builder->orWhereNotIn($expr, $vals) : $builder->whereNotIn($expr, $vals);
                    break;
                case 'between':
                    if ($value !== null && $value !== '' && $valueTo !== null && $valueTo !== '') {
                        if ($useOr) {
                            $builder->orGroupStart()->where("$expr >=", $value)->where("$expr <=", $valueTo)->groupEnd();
                        } else {
                            $builder->groupStart()->where("$expr >=", $value)->where("$expr <=", $valueTo)->groupEnd();
                        }
                    }
                    break;
                case 'greater': case '>':
                    $useOr ? $builder->orWhere("$expr >", $value) : $builder->where("$expr >", $value);
                    break;
                case 'less': case '<':
                    $useOr ? $builder->orWhere("$expr <", $value) : $builder->where("$expr <", $value);
                    break;
                case 'is_null':
                    $useOr ? $builder->orWhere("$expr IS NULL", null, false) : $builder->where("$expr IS NULL", null, false);
                    break;
                case 'is_not_null':
                    $useOr ? $builder->orWhere("$expr IS NOT NULL", null, false) : $builder->where("$expr IS NOT NULL", null, false);
                    break;
                case 'today':
                    $useOr ? $builder->orWhere("DATE($expr)", date('Y-m-d')) : $builder->where("DATE($expr)", date('Y-m-d'));
                    break;
                case 'this_week':
                    $useOr ? $builder->orWhere("YEARWEEK($expr,1) = YEARWEEK(CURDATE(),1)", null, false) : $builder->where("YEARWEEK($expr,1) = YEARWEEK(CURDATE(),1)", null, false);
                    break;
                case 'this_month':
                    $useOr
                        ? $builder->orGroupStart()->where("YEAR($expr)", date('Y'))->where("MONTH($expr)", date('m'))->groupEnd()
                        : $builder->groupStart()->where("YEAR($expr)", date('Y'))->where("MONTH($expr)", date('m'))->groupEnd();
                    break;
                default:
                    continue 2;
            }

            $appliedAny = true;
            $first      = false;
        }

        return $appliedAny;
    }

    /* ============================================================
       Helper: apply extra DT filters from POST
    ============================================================ */
    protected function applyExtraTableFilters(BaseBuilder $builder): void
    {
        $caseStatusIds = $this->request->getPost('case_status_ids');
        if (! empty($caseStatusIds) && is_array($caseStatusIds)) {
            $builder->whereIn('l.case_status', array_map('intval', $caseStatusIds));
        }
    }
}
