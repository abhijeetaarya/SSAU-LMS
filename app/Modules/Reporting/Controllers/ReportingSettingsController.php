<?php

namespace Modules\Reporting\Controllers;

use App\Controllers\BaseController;
use Modules\Reporting\Models\DataSourceModel;
use Modules\Reporting\Models\ColumnModel;
use Modules\Reporting\Models\MetricModel;
use Modules\Reporting\Models\DataSourceJoinModel;
use Modules\Reporting\Services\ReportDefinitionValidator;

class ReportingSettingsController extends BaseController
{
    protected DataSourceModel    $sourceModel;
    protected ColumnModel        $columnModel;
    protected MetricModel        $metricModel;
    protected DataSourceJoinModel $joinModel;

    public function __construct()
    {
        $this->sourceModel = new DataSourceModel();
        $this->columnModel = new ColumnModel();
        $this->metricModel = new MetricModel();
        $this->joinModel   = new DataSourceJoinModel();
    }

    // ── Data Sources ───────────────────────────────────────

    public function index()
    {
        $this->data['pageTitle']  = 'Reporting Settings';
        $this->data['activePage'] = 'reporting-builder';
        $this->data['sources']    = $this->sourceModel->getSourcesWithCounts();

        return view('Modules\Reporting\Views\admin\settings\index', $this->data);
    }

    public function sourceForm()
    {
        $id   = (int) $this->request->getGet('id');
        $data = ['source' => null];

        if ($id > 0) {
            $data['source'] = $this->sourceModel->find($id);
        }

        return view('Modules\Reporting\Views\admin\settings\source_form', $data);
    }

    public function sourceSave()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');

        $rules = [
            'name'       => 'required|max_length[100]|is_unique[rpt_data_sources.name,id,' . $id . ']',
            'table_name' => 'required|max_length[100]',
            'alias'      => 'required|max_length[10]',
            'label'      => 'required|max_length[150]',
        ];

        if (!$this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Validation failed', 'errors' => $this->validator->getErrors()], 422);
        }

        $tableName = $this->request->getPost('table_name');
        $alias     = $this->request->getPost('alias');

        if (!ReportDefinitionValidator::isSafeIdentifier($tableName)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Table name contains invalid characters'], 422);
        }
        if (!ReportDefinitionValidator::isSafeIdentifier($alias)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Alias contains invalid characters'], 422);
        }

        $save = [
            'name'        => $this->request->getPost('name'),
            'table_name'  => $tableName,
            'alias'       => $alias,
            'label'       => $this->request->getPost('label'),
            'description' => $this->request->getPost('description') ?? '',
            'category'    => $this->request->getPost('category') ?: 'General',
            'is_active'   => (int) ($this->request->getPost('is_active') ?? 1),
        ];

        if ($id > 0) $save['id'] = $id;

        $this->sourceModel->save($save);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Data source saved successfully']);
    }

    public function sourceDelete()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid ID'], 400);
        }

        $this->columnModel->where('source_id', $id)->delete();
        $this->metricModel->where('source_id', $id)->delete();
        $this->joinModel->where('source_id', $id)->delete();
        $this->sourceModel->delete($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Data source deleted']);
    }

    public function sourceToggle()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');
        $source = $this->sourceModel->find($id);
        if (!$source) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Source not found'], 404);
        }

        $this->sourceModel->update($id, ['is_active' => $source['is_active'] ? 0 : 1]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Status updated']);
    }

    public function sourceDetail(int $id)
    {
        $source = $this->sourceModel->find($id);
        if (!$source) {
            return redirect()->to('/reporting/admin/settings')->with('error', 'Source not found.');
        }

        $this->data['pageTitle']  = $source['label'] . ' — Settings';
        $this->data['activePage'] = 'reporting-builder';
        $this->data['source']     = $source;
        $this->data['columns']    = $this->columnModel->getAllForSource($id);
        $this->data['metrics']    = $this->metricModel->getAllForSource($id);
        $this->data['joins']      = $this->joinModel->getAllForSource($id);

        $drillSvc = new \Modules\Reporting\Services\DrillDownService();
        $this->data['rowActions'] = $drillSvc->getActionsForSource($id);

        return view('Modules\Reporting\Views\admin\settings\detail', $this->data);
    }

    // ── Columns ────────────────────────────────────────────

    public function columnForm()
    {
        $id       = (int) $this->request->getGet('id');
        $sourceId = (int) $this->request->getGet('source_id');
        $data     = ['column' => null, 'source_id' => $sourceId];

        if ($id > 0) {
            $data['column'] = $this->columnModel->find($id);
            if ($data['column']) $data['source_id'] = $data['column']['source_id'];
        }

        return view('Modules\Reporting\Views\admin\settings\column_form', $data);
    }

    public function columnSave()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');

        $rules = [
            'source_id'    => 'required|integer',
            'column_name'  => 'required|max_length[255]',
            'column_alias' => 'required|max_length[100]',
            'label'        => 'required|max_length[150]',
        ];

        if (!$this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Validation failed', 'errors' => $this->validator->getErrors()], 422);
        }

        $columnAlias = $this->request->getPost('column_alias');
        $sourceId    = (int) $this->request->getPost('source_id');

        if (!ReportDefinitionValidator::isSafeIdentifier($columnAlias)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Column alias contains invalid characters'], 422);
        }

        $existing = $this->columnModel->where('source_id', $sourceId)
            ->where('column_alias', $columnAlias)
            ->first();
        if ($existing && (int)$existing['id'] !== $id) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => "Column alias '{$columnAlias}' already exists for this source"], 422);
        }

        $save = [
            'source_id'     => $sourceId,
            'column_name'   => $this->request->getPost('column_name'),
            'column_alias'  => $columnAlias,
            'label'         => $this->request->getPost('label'),
            'description'   => $this->request->getPost('description') ?? '',
            'data_type'     => $this->request->getPost('data_type') ?: 'string',
            'format'        => $this->request->getPost('format') ?: 'text',
            'table_ref'     => $this->request->getPost('table_ref') ?? '',
            'is_filterable' => (int) ($this->request->getPost('is_filterable') ?? 0),
            'is_sortable'   => (int) ($this->request->getPost('is_sortable') ?? 0),
            'is_groupable'  => (int) ($this->request->getPost('is_groupable') ?? 0),
            'filter_options' => $this->request->getPost('filter_options') ?: null,
            'sort_order'    => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'     => (int) ($this->request->getPost('is_active') ?? 1),
        ];

        if ($id > 0) $save['id'] = $id;

        $this->columnModel->save($save);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Column saved successfully']);
    }

    public function columnDelete()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid ID'], 400);
        }

        $this->columnModel->delete($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Column deleted']);
    }

    // ── Metrics ────────────────────────────────────────────

    public function metricForm()
    {
        $id       = (int) $this->request->getGet('id');
        $sourceId = (int) $this->request->getGet('source_id');
        $data     = ['metric' => null, 'source_id' => $sourceId];

        if ($id > 0) {
            $data['metric'] = $this->metricModel->find($id);
            if ($data['metric']) $data['source_id'] = $data['metric']['source_id'];
        }

        return view('Modules\Reporting\Views\admin\settings\metric_form', $data);
    }

    public function metricSave()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');

        $rules = [
            'source_id'   => 'required|integer',
            'name'        => 'required|max_length[100]',
            'alias'       => 'required|max_length[100]',
            'label'       => 'required|max_length[150]',
            'metric_type' => 'required|in_list[aggregate,conditional_count,formula]',
        ];

        if (!$this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Validation failed', 'errors' => $this->validator->getErrors()], 422);
        }

        $metricAlias = $this->request->getPost('alias');
        $sourceId    = (int) $this->request->getPost('source_id');

        if (!ReportDefinitionValidator::isSafeIdentifier($metricAlias)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Metric alias contains invalid characters'], 422);
        }

        $existing = $this->metricModel->where('source_id', $sourceId)
            ->where('alias', $metricAlias)
            ->first();
        if ($existing && (int)$existing['id'] !== $id) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => "Metric alias '{$metricAlias}' already exists for this source"], 422);
        }

        $conditions = null;
        $condJson = $this->request->getPost('conditions');
        if ($condJson && json_decode($condJson) !== null) {
            $conditions = $condJson;
        }

        $save = [
            'source_id'    => (int) $this->request->getPost('source_id'),
            'name'         => $this->request->getPost('name'),
            'alias'        => $this->request->getPost('alias'),
            'label'        => $this->request->getPost('label'),
            'description'  => $this->request->getPost('description') ?? '',
            'metric_type'  => $this->request->getPost('metric_type'),
            'aggregate_fn' => $this->request->getPost('aggregate_fn') ?: null,
            'field'        => $this->request->getPost('field') ?? '',
            'conditions'   => $conditions,
            'formula'      => $this->request->getPost('formula') ?? '',
            'format'       => $this->request->getPost('format') ?: 'number',
            'sort_order'   => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'    => (int) ($this->request->getPost('is_active') ?? 1),
        ];

        if ($id > 0) $save['id'] = $id;

        $this->metricModel->save($save);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Metric saved successfully']);
    }

    public function metricDelete()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid ID'], 400);
        }

        $this->metricModel->delete($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Metric deleted']);
    }

    // ── Joins ──────────────────────────────────────────────

    public function joinForm()
    {
        $id       = (int) $this->request->getGet('id');
        $sourceId = (int) $this->request->getGet('source_id');
        $data     = ['join' => null, 'source_id' => $sourceId];

        if ($id > 0) {
            $data['join'] = $this->joinModel->find($id);
            if ($data['join']) $data['source_id'] = $data['join']['source_id'];
        }

        return view('Modules\Reporting\Views\admin\settings\join_form', $data);
    }

    public function joinSave()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');

        $rules = [
            'source_id'        => 'required|integer',
            'target_table'     => 'required|max_length[100]',
            'target_alias'     => 'required|max_length[10]',
            'join_type'        => 'required|in_list[INNER,LEFT,RIGHT]',
            'on_source_column' => 'required|max_length[100]',
            'on_target_column' => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Validation failed', 'errors' => $this->validator->getErrors()], 422);
        }

        $targetTable = $this->request->getPost('target_table');
        $targetAlias = $this->request->getPost('target_alias');

        if (!ReportDefinitionValidator::isSafeIdentifier($targetTable)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Target table name contains invalid characters'], 422);
        }
        if (!ReportDefinitionValidator::isSafeIdentifier($targetAlias)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Target alias contains invalid characters'], 422);
        }

        $sourceId = (int) $this->request->getPost('source_id');
        $source = $this->sourceModel->find($sourceId);
        if (!$source) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Data source not found'], 422);
        }

        $onSourceCol = $this->request->getPost('on_source_column');
        $onTargetCol = $this->request->getPost('on_target_column');
        foreach ([$onSourceCol, $onTargetCol] as $joinCol) {
            $colParts = explode('.', $joinCol, 2);
            foreach ($colParts as $part) {
                if (!ReportDefinitionValidator::isSafeIdentifier(trim($part))) {
                    return $this->jsonResponse(['error' => 'Yes', 'message' => "Join column '{$joinCol}' contains invalid characters"], 422);
                }
            }
        }

        $sourceAlias = $source['alias'];
        $srcParts = explode('.', $onSourceCol, 2);
        if (count($srcParts) === 2 && $srcParts[0] !== $sourceAlias) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => "Source column alias '{$srcParts[0]}' does not match source alias '{$sourceAlias}'"], 422);
        }

        $targetAlias = $this->request->getPost('target_alias');
        $tgtParts = explode('.', $onTargetCol, 2);
        if (count($tgtParts) === 2 && $tgtParts[0] !== $targetAlias) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => "Target column alias '{$tgtParts[0]}' does not match target alias '{$targetAlias}'"], 422);
        }

        $existing = $this->joinModel->where('source_id', $sourceId)
            ->where('target_table', $targetTable)
            ->where('target_alias', $targetAlias)
            ->first();
        if ($existing && (int) $existing['id'] !== $id) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => "A join to '{$targetTable}' with alias '{$targetAlias}' already exists for this source"], 422);
        }

        $save = [
            'source_id'        => $sourceId,
            'target_table'     => $targetTable,
            'target_alias'     => $targetAlias,
            'join_type'        => $this->request->getPost('join_type'),
            'on_source_column' => $this->request->getPost('on_source_column'),
            'on_target_column' => $this->request->getPost('on_target_column'),
            'label'            => $this->request->getPost('label') ?? '',
            'description'      => $this->request->getPost('description') ?? '',
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'        => (int) ($this->request->getPost('is_active') ?? 1),
        ];

        if ($id > 0) $save['id'] = $id;

        $this->joinModel->save($save);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Join saved successfully']);
    }

    public function joinDelete()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid ID'], 400);
        }

        $this->joinModel->delete($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Join deleted']);
    }

    // ── Row Actions ───────────────────────────────────────

    public function rowActions(int $sourceId)
    {
        $drillSvc = new \Modules\Reporting\Services\DrillDownService();
        $actions = $drillSvc->getActionsForSource($sourceId);
        $source  = $this->sourceModel->find($sourceId);

        if (!$source) {
            return redirect()->to('/reporting/admin/settings')->with('error', 'Source not found.');
        }

        $this->data['pageTitle']    = 'Row Actions — ' . ($source['label'] ?? $source['name']);
        $this->data['activePage']   = 'reporting-builder';
        $this->data['actions']      = $actions;
        $this->data['source']       = $source;
        $this->data['source_id']    = $sourceId;

        return view('Modules\Reporting\Views\admin\settings\row_actions', $this->data);
    }

    public function rowActionForm()
    {
        $id       = (int) $this->request->getGet('id');
        $sourceId = (int) $this->request->getGet('source_id');

        $drillSvc = new \Modules\Reporting\Services\DrillDownService();
        $action = $id > 0 ? $drillSvc->getRowAction($id) : null;
        if ($action) $sourceId = (int)$action['source_id'];

        $columns = $this->columnModel->getColumnsForSource($sourceId);

        return view('Modules\Reporting\Views\admin\settings\row_action_form', [
            'action'    => $action,
            'source_id' => $sourceId,
            'columns'   => $columns,
        ]);
    }

    public function rowActionSave()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');

        $urlTemplate = trim($this->request->getPost('url_template') ?? '');
        if ($urlTemplate === '') {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'URL template is required'], 422);
        }

        $actionKey = trim($this->request->getPost('action_key') ?? '');
        if ($actionKey === '' || !ReportDefinitionValidator::isSafeIdentifier($actionKey)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Action key must be a valid identifier'], 422);
        }

        $requiredColumns = $this->request->getPost('required_columns') ?? [];
        if (is_string($requiredColumns)) {
            $requiredColumns = array_filter(array_map('trim', explode(',', $requiredColumns)));
        }

        $data = [
            'source_id'           => (int) $this->request->getPost('source_id'),
            'action_key'          => $actionKey,
            'label'               => trim($this->request->getPost('label') ?? ''),
            'url_template'        => $urlTemplate,
            'icon'                => trim($this->request->getPost('icon') ?? ''),
            'target'              => $this->request->getPost('target') ?: '_blank',
            'required_columns'    => json_encode($requiredColumns),
            'required_permission' => trim($this->request->getPost('required_permission') ?? '') ?: null,
            'sort_order'          => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'           => (int) ($this->request->getPost('is_active') ?? 1),
        ];

        if ($id > 0) $data['id'] = $id;

        $drillSvc = new \Modules\Reporting\Services\DrillDownService();
        $drillSvc->saveRowAction($data);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Row action saved']);
    }

    public function rowActionDelete()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid ID'], 400);
        }

        $drillSvc = new \Modules\Reporting\Services\DrillDownService();
        $drillSvc->deleteRowAction($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Row action deleted']);
    }
}
