<?php

namespace Modules\Dashboard\Services;

use Modules\Master\Models\Dashboard\DashboardWidgetLogModel;

class WidgetRendererService
{
    protected WidgetQueryService  $queryService;
    protected WidgetFilterService $filterService;
    protected DashboardWidgetLogModel $logModel;

    public function __construct()
    {
        $this->queryService  = new WidgetQueryService();
        $this->filterService = new WidgetFilterService();
        $this->logModel      = new DashboardWidgetLogModel();
    }

    public function render(array $widget, array $filters = [], array $ctx = []): array
    {
        $start = microtime(true);

        $dataSource = $widget['data_source'] ?? [];
        $dataSource = $this->normalizeKnownWidgetFormulas($widget, $dataSource);
        $config     = $widget['config_json'] ?? [];
        $config     = $this->normalizeKnownWidgetConfig($widget, $config);
        $cacheTtl   = (int) ($widget['cache_ttl'] ?? 0);

        $filterDefs = $this->filterService->getWidgetFilters($widget['id']);
        [$filterDefs, $filters] = $this->normalizeKnownWidgetFilters($widget, $filterDefs, $filters);
        $dataSource['filter_defs'] = $filterDefs;

        $cacheKey = 'widget_' . $widget['id'] . '_' . md5(json_encode($filters) . json_encode($ctx));

        $data = null;
        if ($cacheTtl > 0) {
            $data = cache($cacheKey);
        }

        if ($data === null) {
            $data = $this->fetchData($widget, $dataSource, $filters, $ctx);
            if ($cacheTtl > 0) {
                cache()->save($cacheKey, $data, $cacheTtl);
            }
        }

        $html = $this->renderType($widget, $data, $config, $filterDefs, $filters);

        $ms = (int) ((microtime(true) - $start) * 1000);
        $this->logModel->log($widget['id'], $ctx['user_id'] ?? null, 'loaded', ['filters' => $filters], $ms);

        return ['html' => $html, 'data' => $data, 'filters' => $filterDefs];
    }

    protected function normalizeKnownWidgetFilters(array $widget, array $filterDefs, array $filters): array
    {
        $title = strtolower(trim((string) ($widget['title'] ?? '')));
        $slug  = strtolower(trim((string) ($widget['slug'] ?? '')));

        if ($title === 'weekly sales won' || str_contains($slug, 'weekly-sales-won')) {
            foreach ($filterDefs as &$def) {
                if (($def['filter_key'] ?? '') === 'sales_period') {
                    $def['default_value'] = $def['default_value'] ?: 'last_4_weeks';
                    $def['is_global'] = 0;
                    break;
                }
            }
            unset($def);

            if (empty($filters['sales_period'])) {
                $filters['sales_period'] = 'last_4_weeks';
            }
        }

        return [$filterDefs, $filters];
    }

    protected function normalizeKnownWidgetFormulas(array $widget, array $dataSource): array
    {
        $select = $dataSource['select'] ?? null;
        if (!is_string($select) || $select === '') {
            return $dataSource;
        }

        $title = strtolower(trim((string) ($widget['title'] ?? '')));
        $slug  = strtolower(trim((string) ($widget['slug'] ?? '')));

        if (in_array($title, ['center conversion snapshot', 'my conversion snapshot'], true)
            || str_contains($slug, 'conversion-snapshot')) {
            if ($select === "COUNT(*) AS total_submitted, COUNT(*) AS total_closed, COUNT(*) AS total_sale, COUNT(*) AS sale_conversion") {
                $dataSource['select'] = "COUNT(*) AS total_submitted, SUM(IF(l.feedback = 'Close', 1, 0)) AS total_closed, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS total_sale, ROUND(SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) / NULLIF(SUM(IF(l.feedback = 'Close', 1, 0)), 0) * 100, 1) AS sale_conversion";
                return $dataSource;
            }

            $dataSource['select'] = str_replace(
                "ROUND(SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) / NULLIF(COUNT(*), 0) * 100, 1) AS sale_conversion",
                "ROUND(SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) / NULLIF(SUM(IF(l.feedback = 'Close', 1, 0)), 0) * 100, 1) AS sale_conversion",
                $select
            );
            return $dataSource;
        }

        if ($title === 'sales this month' || str_contains($slug, 'sales-this-month')) {
            if ($select === 'COUNT(DISTINCT *) AS total') {
                $dataSource['select'] = 'COUNT(DISTINCT sl.lead_id) AS total';
            }
            unset($dataSource['limit']);
            return $dataSource;
        }

        if (in_array($title, ['leads summary', 'lead summary', 'center lead summary', 'my lead summary'], true)
            || str_contains($slug, 'leads-summary')
            || str_contains($slug, 'lead-summary')) {
            if ($select === "COUNT(*) AS total_submitted, COUNT(*) AS open_leads, COUNT(*) AS closed_qualified, COUNT(*) AS closed_not_qualified, COUNT(*) AS sale_count") {
                $dataSource['select'] = "COUNT(*) AS total_submitted, SUM(IF(l.feedback != 'Close', 1, 0)) AS open_leads, SUM(IF(l.feedback = 'Close' AND l.output = 1, 1, 0)) AS closed_qualified, SUM(IF(l.feedback = 'Close' AND l.output = 2, 1, 0)) AS closed_not_qualified, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS sale_count";
                return $dataSource;
            }

            $dataSource['select'] = str_replace(
                'ROUND(IF(COUNT(*) > 0, SUM(IF(l.feedback = "Close" AND l.output = 1 AND l.reason = 15, 1, 0)) / COUNT(*) * 100, 0), 1) AS sale_pct',
                'ROUND(IF(SUM(IF(l.feedback = "Close", 1, 0)) > 0, SUM(IF(l.feedback = "Close" AND l.output = 1 AND l.reason = 15, 1, 0)) / SUM(IF(l.feedback = "Close", 1, 0)) * 100, 0), 1) AS sale_pct',
                $select
            );
        }

        if ($title === 'quotation status summary' || str_contains($slug, 'quotation-status-summary')) {
            if ($select === "COUNT(*) AS total_sent, COUNT(*) AS total_viewed, COUNT(*) AS total_approved, COUNT(*) AS total_expired, COUNT(*) AS total_expiring") {
                $dataSource['select'] = "COUNT(DISTINCT IF(sl.quotation_sent_on IS NOT NULL, l.id, NULL)) AS total_sent, COUNT(DISTINCT IF(sl.quotation_view_count > 0, l.id, NULL)) AS total_viewed, COUNT(DISTINCT IF(sl.quotation_approved = 'Yes', l.id, NULL)) AS total_approved, COUNT(DISTINCT IF(sl.quotation_approved != 'Yes' AND sl.quotation_sent_on IS NOT NULL AND sl.quotation_sent_on < DATE_SUB(CURDATE(), INTERVAL COALESCE(NULLIF((SELECT CAST(ac.quote_valid_days AS UNSIGNED) FROM tbl_app_config ac WHERE ac.id = 1 LIMIT 1), 0), 14) DAY), l.id, NULL)) AS total_expired, COUNT(DISTINCT IF(sl.quotation_approved != 'Yes' AND sl.quotation_sent_on IS NOT NULL AND sl.quotation_sent_on >= DATE_SUB(CURDATE(), INTERVAL COALESCE(NULLIF((SELECT CAST(ac.quote_valid_days AS UNSIGNED) FROM tbl_app_config ac WHERE ac.id = 1 LIMIT 1), 0), 14) DAY) AND sl.quotation_sent_on < DATE_SUB(CURDATE(), INTERVAL GREATEST(COALESCE(NULLIF((SELECT CAST(ac.quote_valid_days AS UNSIGNED) FROM tbl_app_config ac WHERE ac.id = 1 LIMIT 1), 0), 14) - 2, 0) DAY), l.id, NULL)) AS total_expiring";
            }
            unset($dataSource['limit']);
            return $dataSource;
        }

        if ($title === 'last 15 days submissions' || str_contains($slug, 'last-15-days-submissions')) {
            if (($dataSource['select'] ?? '') === 'l.id AS label, COUNT(*) AS value') {
                $dataSource['select'] = "DATE_FORMAT(l.create_date, '%d %b') AS label, COUNT(*) AS value";
            }
            if (($dataSource['group_by'] ?? '') === 'l.id') {
                $dataSource['group_by'] = 'DATE(l.create_date)';
            }
            if (($dataSource['order_by'][0]['field'] ?? '') === 'l.id') {
                $dataSource['order_by'] = [['field' => 'MIN(l.create_date)', 'dir' => 'ASC']];
            }
            unset($dataSource['limit']);
            return $dataSource;
        }

        if ($title === 'weekly submission outcomes' || str_contains($slug, 'weekly-submission-outcomes')) {
            if (($dataSource['select'] ?? '') === 'l.id AS label, COUNT(*) AS value') {
                $dataSource['select'] = "CONCAT('Week of ', DATE_FORMAT(DATE_SUB(l.create_date, INTERVAL WEEKDAY(l.create_date) DAY), '%d %b')) AS label, COUNT(*) AS submitted, SUM(IF(l.feedback != 'Close', 1, 0)) AS open_leads, SUM(IF(l.feedback = 'Close', 1, 0)) AS closed_leads, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS sale_leads";
            }
            if (($dataSource['group_by'] ?? '') === 'l.id') {
                $dataSource['group_by'] = 'YEARWEEK(l.create_date, 1)';
            }
            if (($dataSource['order_by'][0]['field'] ?? '') === 'l.id') {
                $dataSource['order_by'] = [['field' => 'MIN(l.create_date)', 'dir' => 'ASC']];
            }
            unset($dataSource['limit']);
            return $dataSource;
        }

        if ($title === 'weekly sales won' || str_contains($slug, 'weekly-sales-won')) {
            if (($dataSource['select'] ?? '') === 'l.id AS label, COUNT(*) AS value') {
                $dataSource['select'] = "CONCAT('Week of ', DATE_FORMAT(DATE_SUB(sl.sale_date, INTERVAL WEEKDAY(sl.sale_date) DAY), '%d %b')) AS label, COUNT(DISTINCT l.id) AS value";
            }
            if (($dataSource['group_by'] ?? '') === 'l.id') {
                $dataSource['group_by'] = 'YEARWEEK(sl.sale_date, 1)';
            }
            if (($dataSource['order_by'][0]['field'] ?? '') === 'l.id') {
                $dataSource['order_by'] = [['field' => 'MIN(sl.sale_date)', 'dir' => 'ASC']];
            }
            unset($dataSource['limit']);
            return $dataSource;
        }

        return $dataSource;
    }

    protected function normalizeKnownWidgetConfig(array $widget, array $config): array
    {
        $title = strtolower(trim((string) ($widget['title'] ?? '')));
        $slug  = strtolower(trim((string) ($widget['slug'] ?? '')));

        if ($title === 'weekly submission outcomes' || str_contains($slug, 'weekly-submission-outcomes')) {
            if (empty($config['series']) || !is_array($config['series'])) {
                $config['series'] = [
                    ['field' => 'submitted', 'label' => 'Submitted'],
                    ['field' => 'open_leads', 'label' => 'Open'],
                    ['field' => 'closed_leads', 'label' => 'Closed'],
                    ['field' => 'sale_leads', 'label' => 'Sale'],
                ];
            }
            $config['label_field'] = $config['label_field'] ?? 'label';
            $config['height'] = (int) ($config['height'] ?? 340);
            $config['colors'] = $config['colors'] ?? '#6366f1,#0ea5e9,#f59e0b,#22c55e';
        }

        if ($title === 'last 15 days submissions' || str_contains($slug, 'last-15-days-submissions')) {
            $config['label_field'] = $config['label_field'] ?? 'label';
            $config['value_field'] = $config['value_field'] ?? 'value';
            $config['height'] = (int) ($config['height'] ?? 340);
            $config['colors'] = $config['colors'] ?? '#6366f1';
        }

        if ($title === 'weekly sales won' || str_contains($slug, 'weekly-sales-won')) {
            $config['label_field'] = $config['label_field'] ?? 'label';
            $config['value_field'] = $config['value_field'] ?? 'value';
            $config['height'] = (int) ($config['height'] ?? 340);
            $config['colors'] = $config['colors'] ?? '#22c55e';
        }

        return $config;
    }

    protected function fetchData(array $widget, array $dataSource, array $filters, array $ctx): array
    {
        $type = $widget['widget_type'] ?? '';

        // Custom fetch for special widget types
        if ($type === 'sales_matrix') {
            return $this->fetchSalesMatrix($widget, $filters, $ctx);
        }
        if ($type === 'preapproval_expiry') {
            return $this->fetchPreapprovalExpiry($ctx);
        }
        if ($type === 'stc_expiry') {
            return $this->fetchStcExpiry($ctx);
        }
        if ($type === 'rebate_expiry') {
            return $this->fetchRebateExpiry($ctx);
        }
        if ($type === 'pending_upload') {
            return $this->fetchPendingUpload($ctx);
        }
        if ($type === 'vendor_lead_action_hub') {
            return $this->fetchVendorLeadActionHub($filters, $ctx);
        }
        if ($type === 'sales_pipeline_card') {
            return $this->fetchSalesPipelineCard($widget, $filters, $ctx);
        }
        if ($type === 'stale_leads_alert') {
            return $this->fetchStaleLeadsAlert($filters, $ctx);
        }
        if ($type === 'my_wins_month') {
            return $this->fetchMyWinsMonth($filters, $ctx);
        }
        if ($type === 'my_day_action_queue') {
            return $this->fetchMyDayActionQueue($filters, $ctx);
        }

        if (empty($dataSource['table'])) {
            return [];
        }
        return $this->queryService->execute($dataSource, $filters, $ctx);
    }

    /**
     * Fetch sales-by-status matrix data.
     *
     * Statuses from tbl_case_status.
     * Panel = tbl_lead_product_detail.pid = 1
     * Battery = tbl_lead_product_detail.pid = 3
     * sid = tbl_sale_lead.selected_system (fallback to 1 if 0/null)
     */
    protected function fetchSalesMatrix(array $widget, array $filters, array $ctx): array
    {
        $db     = db_connect();
        $config = $widget['config_json'] ?? [];

        $dateType = $filters['date_type'] ?? 'sale_date';
        $dateCol  = ($dateType === 'install_date') ? 'sl.install_date' : 'sl.sale_date';
        $period   = $filters['period'] ?? '';

        $sql = "SELECT
            cs.id AS status_id,
            cs.case_status AS status_name,
            cs.order_no,
            COUNT(DISTINCT sl.lead_id) AS sale_count,
            ROUND(COALESCE(SUM(pp.system_size), 0) + COALESCE(SUM(pb.system_size), 0), 2) AS total_kw,
            COUNT(DISTINCT IF(pp.lead_id IS NOT NULL, sl.lead_id, NULL)) AS panel_sale,
            ROUND(COALESCE(SUM(pp.system_size), 0), 2) AS panel_kw,
            COUNT(DISTINCT IF(pb.lead_id IS NOT NULL, sl.lead_id, NULL)) AS battery_sale,
            ROUND(COALESCE(SUM(pb.system_size), 0), 2) AS battery_kw
        FROM tbl_sale_lead sl
        LEFT JOIN tbl_case_status cs ON cs.id = sl.status
        LEFT JOIN tbl_lead_product_detail pp
            ON pp.lead_id = sl.lead_id
            AND pp.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
            AND pp.pid = 1
        LEFT JOIN tbl_lead_product_detail pb
            ON pb.lead_id = sl.lead_id
            AND pb.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
            AND pb.pid = 3
        WHERE 1=1";

        $binds = [];

        // Period filter
        $now = date('Y-m-d');
        switch ($period) {
            case 'today':
                $sql .= " AND {$dateCol} = ?";
                $binds[] = $now;
                break;
            case 'this_week':
                $sql .= " AND {$dateCol} >= ? AND {$dateCol} <= ?";
                $binds[] = date('Y-m-d', strtotime('monday this week'));
                $binds[] = $now;
                break;
            case 'this_month':
                $sql .= " AND {$dateCol} >= ? AND {$dateCol} <= ?";
                $binds[] = date('Y-m-01');
                $binds[] = $now;
                break;
            case 'this_year':
                $sql .= " AND {$dateCol} >= ? AND {$dateCol} <= ?";
                $binds[] = date('Y-01-01');
                $binds[] = $now;
                break;
        }

        // Lead visibility for restricted roles
        $role = strtolower($ctx['group_name'] ?? '');
        if (!in_array($role, ['manager', 'superadmin', ''])) {
            $sql .= " AND sl.lead_id IN (SELECT l.id FROM leads l WHERE 1=1";
            if ($role === 'salesrep') {
                $sql .= " AND l.sales_rep_id = ?";
                $binds[] = $ctx['user_id'];
            } elseif (in_array($role, ['vendor', 'appt_setter'])) {
                $sql .= " AND l.vendor_id = ?";
                $binds[] = $ctx['vendor_id'] ?? 0;
            } elseif ($role === 'agent') {
                $sql .= " AND l.created_by = ?";
                $binds[] = $ctx['user_id'];
            }
            $sql .= ")";
        }

        $sql .= " GROUP BY cs.id, cs.case_status, cs.order_no ORDER BY cs.order_no";

        $data = $db->query($sql, $binds)->getResultArray();

        // Also return the statuses list for the view (from tbl_case_status)
        // We attach it as a special _statuses key
        $statusList = $db->query("SELECT id, case_status, color_code, order_no FROM tbl_case_status WHERE status = 1 ORDER BY order_no")->getResultArray();

        // Prepend statuses meta as first element with a marker
        return ['_statuses' => $statusList, '_rows' => $data];
    }

    /**
     * Pre-approvals expiring — bucketed by week ranges.
     */
    protected function fetchPreapprovalExpiry(array $ctx): array
    {
        $db = db_connect();
        $today   = date('Y-m-d');
        $day7    = date('Y-m-d', strtotime('+7 days'));
        $day8    = date('Y-m-d', strtotime('+8 days'));
        $day14   = date('Y-m-d', strtotime('+14 days'));
        $day15   = date('Y-m-d', strtotime('+15 days'));
        $day30   = date('Y-m-d', strtotime('+30 days'));

        // Single query with CASE expressions instead of 4 separate queries
        $sql = "SELECT
            CASE
                WHEN sl.pre_approval_expiry_date BETWEEN ? AND ? THEN 'within_7'
                WHEN sl.pre_approval_expiry_date BETWEEN ? AND ? THEN '8_to_14'
                WHEN sl.pre_approval_expiry_date BETWEEN ? AND ? THEN '15_to_30'
                WHEN sl.pre_approval_expiry_date > ? THEN 'over_30'
            END AS bucket,
            COUNT(*) AS total,
            ROUND(COALESCE(SUM(pp.system_size), 0), 2) AS ttl_kw
        FROM tbl_sale_lead sl
        LEFT JOIN tbl_lead_product_detail pp
            ON pp.lead_id = sl.lead_id AND pp.pid = 1
            AND pp.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
        WHERE sl.pre_approval_expiry_date IS NOT NULL
          AND sl.pre_approval_applied = 'Yes'
          AND sl.pre_approval_expiry_date >= ?
        GROUP BY bucket
        HAVING bucket IS NOT NULL";

        $binds = [$today, $day7, $day8, $day14, $day15, $day30, $day30, $today];
        $results = $db->query($sql, $binds)->getResultArray();

        $bucketMeta = [
            'within_7' => ['label' => 'Within 7 days',  'start' => $today, 'end' => $day7],
            '8_to_14'  => ['label' => '8 – 14 days',    'start' => $day8,  'end' => $day14],
            '15_to_30' => ['label' => '15 – 30 days',   'start' => $day15, 'end' => $day30],
            'over_30'  => ['label' => '> 30 days',       'start' => $day30, 'end' => ''],
        ];

        $rows = [];
        foreach ($results as $r) {
            $key = $r['bucket'];
            if (isset($bucketMeta[$key]) && (int) $r['total'] > 0) {
                $rows[] = [
                    'label'      => $bucketMeta[$key]['label'],
                    'count'      => (int) $r['total'],
                    'kw'         => $r['ttl_kw'],
                    'start_date' => $bucketMeta[$key]['start'],
                    'end_date'   => $bucketMeta[$key]['end'],
                ];
            }
        }
        return $rows;
    }

    /**
     * STC expiry — already expired, this month, next 3 months.
     */
    protected function fetchStcExpiry(array $ctx): array
    {
        $db = db_connect();

        $baseJoin = "FROM leads l
            JOIN tbl_sale_lead sl ON sl.lead_id = l.id
            LEFT JOIN tbl_lead_product_detail pp ON pp.lead_id = l.id AND pp.pid = 1 AND pp.sid = IF(sl.selected_system>0,sl.selected_system,1)
            WHERE sl.status = 5
              AND pp.lead_id IS NOT NULL
              AND sl.install_date IS NOT NULL";

        $select = "SELECT l.id, CONCAT_WS(' ', l.first_name, l.last_name) AS cust_name, sl.install_date";

        $oneYearAgo = date('Y-m-d', strtotime('-1 year'));
        $oneYearAgoMonth = date('Y-m', strtotime('-1 year'));
        $threeMonthsAgo = date('Y-m-d', strtotime('-1 year +3 months'));

        // Already expired: install_date < 1 year ago
        $expired = $db->query(
            "{$select} {$baseJoin} AND sl.install_date < ? ORDER BY sl.install_date DESC LIMIT 50",
            [$oneYearAgo]
        )->getResultArray();

        // Expiring this month: install_date in the "1 year ago" month
        $thisMonth = $db->query(
            "{$select} {$baseJoin} AND sl.install_date >= ? AND DATE_FORMAT(sl.install_date, '%Y-%m') = ? ORDER BY sl.install_date DESC LIMIT 50",
            [$oneYearAgo, $oneYearAgoMonth]
        )->getResultArray();

        // Expiring in next 3 months
        $next3 = $db->query(
            "{$select} {$baseJoin} AND sl.install_date > ? AND sl.install_date <= ? ORDER BY sl.install_date DESC LIMIT 50",
            [$oneYearAgo, $threeMonthsAgo]
        )->getResultArray();

        return [
            'already_expired'   => ['count' => count($expired),   'rows' => $expired],
            'this_month_expire' => ['count' => count($thisMonth), 'rows' => $thisMonth],
            'expiring_3_months' => ['count' => count($next3),     'rows' => $next3],
        ];
    }

    /**
     * SolarVIC rebates expiring — bucketed by period.
     */
    protected function fetchRebateExpiry(array $ctx): array
    {
        $db    = db_connect();
        $today = date('Y-m-d');
        $day7  = date('Y-m-d', strtotime('+7 days'));
        $day8  = date('Y-m-d', strtotime('+8 days'));
        $day14 = date('Y-m-d', strtotime('+14 days'));
        $day15 = date('Y-m-d', strtotime('+15 days'));
        $day30 = date('Y-m-d', strtotime('+30 days'));

        // Visibility restriction for salesrep
        $visWhere = '';
        $visBind  = [];
        $role = strtolower($ctx['group_name'] ?? '');
        if ($role === 'salesrep') {
            $visWhere = ' AND l.sales_rep_id = ?';
            $visBind  = [$ctx['user_id']];
        }

        // Single query for all buckets using CASE expression
        $sql = "SELECT
            CASE
                WHEN l.reason = 15 AND sl.rebate_expiry_date < ? THEN 'expired'
                WHEN sl.rebate_expiry_date = ? THEN 'today'
                WHEN sl.rebate_expiry_date BETWEEN ? AND ? THEN 'within_7'
                WHEN sl.rebate_expiry_date BETWEEN ? AND ? THEN '8_to_14'
                WHEN sl.rebate_expiry_date BETWEEN ? AND ? THEN '15_to_30'
                WHEN sl.rebate_expiry_date > ? THEN 'over_30'
            END AS bucket,
            COUNT(*) AS total,
            GROUP_CONCAT(DISTINCT sl.lead_id SEPARATOR ', ') AS leads
        FROM leads l
        JOIN tbl_sale_lead sl ON sl.lead_id = l.id
        WHERE sl.rebate_expiry_date IS NOT NULL
          AND sl.rebate_expiry_date != '0000-00-00'
          AND sl.status NOT IN (2,3,5)
          {$visWhere}
        GROUP BY bucket
        HAVING bucket IS NOT NULL";

        $binds = array_merge(
            [$today, $today, $today, $day7, $day8, $day14, $day15, $day30, $day30],
            $visBind
        );

        $results = $db->query($sql, $binds)->getResultArray();

        $bucketMeta = [
            'expired'  => ['label' => 'Already expired', 'highlight' => true],
            'today'    => ['label' => 'Today',           'highlight' => true],
            'within_7' => ['label' => 'Within 7 days',   'highlight' => false],
            '8_to_14'  => ['label' => '8 – 14 days',     'highlight' => false],
            '15_to_30' => ['label' => '15 – 30 days',    'highlight' => false],
            'over_30'  => ['label' => '> 30 days',       'highlight' => false],
        ];

        // Maintain display order
        $bucketOrder = ['expired', 'today', 'within_7', '8_to_14', '15_to_30', 'over_30'];
        $indexed = [];
        foreach ($results as $r) {
            $indexed[$r['bucket']] = $r;
        }

        $rows = [];
        foreach ($bucketOrder as $key) {
            if (isset($indexed[$key]) && (int) $indexed[$key]['total'] > 0) {
                $rows[] = [
                    'label'     => $bucketMeta[$key]['label'],
                    'count'     => (int) $indexed[$key]['total'],
                    'leads'     => $indexed[$key]['leads'] ?? '',
                    'highlight' => $bucketMeta[$key]['highlight'],
                ];
            }
        }
        return $rows;
    }

    /**
     * Quotes pending to be uploaded on SolarVIC portal.
     */
    protected function fetchPendingUpload(array $ctx): array
    {
        $db = db_connect();

        $rows = $db->query(
            "SELECT l.id, CONCAT_WS(' ', l.first_name, l.last_name) AS cust_name,
                    COALESCE(u.alias_name, CONCAT_WS(' ', u.first_name, u.last_name)) AS sales_rep,
                    l.feedback,
                    sl.sale_date,
                    sl.quotation_approved_date AS quotation_approve_date,
                    sl.rebate_approved_date AS agreement_approved_date
             FROM leads l
             JOIN tbl_sale_lead sl ON sl.lead_id = l.id
             LEFT JOIN users u ON u.id = l.sales_rep_id
             WHERE sl.quotation_approved = 'Yes'
               AND sl.rebate_applied = 'Yes'
               AND (sl.date_uploaded IS NULL OR sl.date_uploaded = '0000-00-00')
               AND ((l.feedback = 'Close' AND l.reason = 15 AND sl.status NOT IN (2,3,5)) OR l.feedback = 'Open')
             ORDER BY sl.quotation_approved_date DESC
             LIMIT 200"
        )->getResultArray();

        return ['count' => count($rows), 'rows' => $rows];
    }

    /**
     * Vendor-facing widget that mixes KPI visibility with actionable follow-up work.
     */
    protected function fetchVendorLeadActionHub(array $filters, array $ctx): array
    {
        $vendorId = (int) ($ctx['vendor_id'] ?? 0);
        if ($vendorId <= 0) {
            return [
                'metrics'     => [],
                'pipeline'    => [],
                'actions'     => [],
                'urgent_rows' => [],
            ];
        }

        $db           = db_connect();
        $leadSourceId = (int) ($filters['lead_source'] ?? 0);
        $period       = strtolower(trim((string) ($filters['period'] ?? 'this_month')));
        $today        = date('Y-m-d');

        [$periodStart, $periodEnd] = $this->resolvePeriodRange($period);

        $periodWhere = '';
        $periodBinds = [];
        if ($periodStart && $periodEnd) {
            $periodWhere = ' AND l.create_date >= ? AND l.create_date <= ?';
            $periodBinds = [$periodStart, $periodEnd];
        }

        $sourceWhere = '';
        $sourceBinds = [];
        if ($leadSourceId > 0) {
            $sourceWhere = ' AND l.lead_source = ?';
            $sourceBinds = [$leadSourceId];
        }

        $metricsSql = "SELECT
                COUNT(*) AS total_leads,
                SUM(CASE WHEN l.create_date = ? THEN 1 ELSE 0 END) AS new_today,
                SUM(CASE
                        WHEN COALESCE(fu.next_action_date, '') != ''
                         AND fu.next_action_date <= ?
                         AND l.feedback != 'Close'
                    THEN 1 ELSE 0 END) AS follow_up_due,
                SUM(CASE
                        WHEN l.feedback IN ('Open', 'Follow up')
                         AND (
                            fu.next_action_date = ?
                            OR (
                                l.interaction_date IS NOT NULL
                                AND l.interaction_date >= DATE_SUB(?, INTERVAL 3 DAY)
                            )
                         )
                    THEN 1 ELSE 0 END) AS hot_leads,
                SUM(CASE
                        WHEN l.feedback = 'Close'
                         AND l.interaction_date >= DATE_FORMAT(?, '%Y-%m-01')
                    THEN 1 ELSE 0 END) AS closed_this_month
            FROM leads l
            LEFT JOIN (
                SELECT tf.lead_id, MAX(tf.next_action_date) AS next_action_date
                FROM tbl_follow_up tf
                WHERE tf.is_latest = 1
                GROUP BY tf.lead_id
            ) fu ON fu.lead_id = l.id
            WHERE l.vendor_id = ?{$periodWhere}{$sourceWhere}";

        $metricsRow = $db->query(
            $metricsSql,
            array_merge([$today, $today, $today, $today, $today, $vendorId], $periodBinds, $sourceBinds)
        )->getRowArray() ?? [];

        $pipelineSql = "SELECT
                SUM(CASE WHEN l.feedback = 'Open' AND fu.follow_count = 0 THEN 1 ELSE 0 END) AS new_count,
                SUM(CASE WHEN l.feedback = 'Open' AND fu.follow_count > 0 THEN 1 ELSE 0 END) AS contacted_count,
                SUM(CASE WHEN l.feedback = 'Follow up' THEN 1 ELSE 0 END) AS follow_up_count,
                SUM(CASE WHEN sl.quotation_sent_on IS NOT NULL AND COALESCE(sl.quotation_approved, '') != 'Yes' THEN 1 ELSE 0 END) AS quoted_count,
                SUM(CASE WHEN l.feedback = 'Close' AND l.output = 1 AND l.reason = 15 THEN 1 ELSE 0 END) AS won_count,
                SUM(CASE WHEN l.feedback = 'Close' AND NOT (l.output = 1 AND l.reason = 15) THEN 1 ELSE 0 END) AS lost_count
            FROM leads l
            LEFT JOIN tbl_sale_lead sl ON sl.lead_id = l.id
            LEFT JOIN (
                SELECT tf.lead_id, COUNT(*) AS follow_count
                FROM tbl_follow_up tf
                GROUP BY tf.lead_id
            ) fu ON fu.lead_id = l.id
            WHERE l.vendor_id = ?{$periodWhere}{$sourceWhere}";

        $pipelineRow = $db->query(
            $pipelineSql,
            array_merge([$vendorId], $periodBinds, $sourceBinds)
        )->getRowArray() ?? [];

        $actionSql = "SELECT
                l.id,
                CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                l.feedback,
                l.create_date,
                l.interaction_date,
                fu.next_action_date,
                fu.follow_status,
                CASE
                    WHEN COALESCE(fu.next_action_date, '') != '' AND fu.next_action_date < ? THEN 'overdue_followups'
                    WHEN fu.next_action_date = ? THEN 'todays_callbacks'
                    WHEN (fu.next_action_date IS NULL OR fu.next_action_date = '')
                         AND l.feedback != 'Close'
                         AND l.create_date >= DATE_SUB(?, INTERVAL 2 DAY) THEN 'new_assignments'
                    WHEN l.feedback != 'Close'
                         AND (
                            l.interaction_date IS NULL
                            OR l.interaction_date < DATE_SUB(?, INTERVAL 5 DAY)
                         ) THEN 'stale_leads'
                    ELSE NULL
                END AS action_bucket
            FROM leads l
            LEFT JOIN (
                SELECT tf.lead_id, tf.next_action_date, tf.follow_status, tf.added_on
                FROM tbl_follow_up tf
                WHERE tf.is_latest = 1
            ) fu ON fu.lead_id = l.id
            WHERE l.vendor_id = ?{$periodWhere}{$sourceWhere}
            HAVING action_bucket IS NOT NULL
            ORDER BY
                CASE action_bucket
                    WHEN 'overdue_followups' THEN 1
                    WHEN 'todays_callbacks' THEN 2
                    WHEN 'stale_leads' THEN 3
                    WHEN 'new_assignments' THEN 4
                    ELSE 5
                END,
                COALESCE(fu.next_action_date, l.create_date) ASC";

        $actionRows = $db->query(
            $actionSql,
            array_merge([$today, $today, $today, $today, $vendorId], $periodBinds, $sourceBinds)
        )->getResultArray();

        $actionCounts = [
            'overdue_followups' => 0,
            'todays_callbacks'  => 0,
            'stale_leads'       => 0,
            'new_assignments'   => 0,
        ];

        foreach ($actionRows as $row) {
            $bucket = $row['action_bucket'] ?? '';
            if (isset($actionCounts[$bucket])) {
                $actionCounts[$bucket]++;
            }
        }

        $baseUrl     = site_url('leads');
        $salesUrl    = site_url('leads/sales');
        $sourceQuery = $leadSourceId > 0 ? '&lead_source=' . $leadSourceId : '';

        $metrics = [
            [
                'label'     => 'Total Leads',
                'value'     => (int) ($metricsRow['total_leads'] ?? 0),
                'icon'      => 'fas fa-users',
                'tone'      => 'primary',
                'click_url' => $baseUrl . '?period=' . urlencode($period) . $sourceQuery,
            ],
            [
                'label'     => 'New Today',
                'value'     => (int) ($metricsRow['new_today'] ?? 0),
                'icon'      => 'fas fa-bolt',
                'tone'      => 'info',
                'click_url' => $baseUrl . '?period=today' . $sourceQuery,
            ],
            [
                'label'     => 'Follow Up Due',
                'value'     => (int) ($metricsRow['follow_up_due'] ?? 0),
                'icon'      => 'fas fa-phone-volume',
                'tone'      => 'warning',
                'click_url' => $baseUrl . '?feedback=Follow+up' . $sourceQuery,
            ],
            [
                'label'     => 'Hot Leads',
                'value'     => (int) ($metricsRow['hot_leads'] ?? 0),
                'icon'      => 'fas fa-fire',
                'tone'      => 'danger',
                'click_url' => $baseUrl . '?feedback=Open' . $sourceQuery,
            ],
            [
                'label'     => 'Closed This Month',
                'value'     => (int) ($metricsRow['closed_this_month'] ?? 0),
                'icon'      => 'fas fa-circle-check',
                'tone'      => 'success',
                'click_url' => $salesUrl,
            ],
        ];

        $pipeline = [
            ['label' => 'New',       'count' => (int) ($pipelineRow['new_count'] ?? 0),       'tone' => 'primary',   'click_url' => $baseUrl . '?feedback=Open' . $sourceQuery],
            ['label' => 'Contacted', 'count' => (int) ($pipelineRow['contacted_count'] ?? 0), 'tone' => 'info',      'click_url' => $baseUrl . '?feedback=Open' . $sourceQuery],
            ['label' => 'Follow Up', 'count' => (int) ($pipelineRow['follow_up_count'] ?? 0), 'tone' => 'warning',   'click_url' => $baseUrl . '?feedback=Follow+up' . $sourceQuery],
            ['label' => 'Quoted',    'count' => (int) ($pipelineRow['quoted_count'] ?? 0),    'tone' => 'secondary', 'click_url' => $salesUrl],
            ['label' => 'Won',       'count' => (int) ($pipelineRow['won_count'] ?? 0),       'tone' => 'success',   'click_url' => $salesUrl],
            ['label' => 'Lost',      'count' => (int) ($pipelineRow['lost_count'] ?? 0),      'tone' => 'danger',    'click_url' => $baseUrl . '?feedback=Close' . $sourceQuery],
        ];

        $actions = [
            ['key' => 'overdue_followups', 'label' => 'Overdue follow-ups', 'count' => $actionCounts['overdue_followups'], 'tone' => 'danger',  'click_url' => $baseUrl . '?feedback=Follow+up' . $sourceQuery],
            ['key' => 'todays_callbacks',  'label' => "Today's callbacks",  'count' => $actionCounts['todays_callbacks'],  'tone' => 'warning', 'click_url' => $baseUrl . '?feedback=Follow+up' . $sourceQuery],
            ['key' => 'stale_leads',       'label' => 'Stale leads',        'count' => $actionCounts['stale_leads'],       'tone' => 'dark',    'click_url' => $baseUrl . '?feedback=Open' . $sourceQuery],
            ['key' => 'new_assignments',   'label' => 'New assignments',    'count' => $actionCounts['new_assignments'],   'tone' => 'info',    'click_url' => $baseUrl . '?period=today' . $sourceQuery],
        ];

        $bucketLabels = [
            'overdue_followups' => 'Overdue follow-up',
            'todays_callbacks'  => 'Callback today',
            'stale_leads'       => 'Stale lead',
            'new_assignments'   => 'New assignment',
        ];

        $urgentRows = [];
        foreach (array_slice($actionRows, 0, 6) as $row) {
            $bucket = $row['action_bucket'] ?? '';
            $urgentRows[] = [
                'lead_id'          => (int) ($row['id'] ?? 0),
                'customer_name'    => $row['customer_name'] ?: 'Unknown',
                'stage'            => $bucketLabels[$bucket] ?? ($row['feedback'] ?? 'Open'),
                'next_action_date' => $row['next_action_date'] ?: '-',
                'staleness'        => $this->vendorLeadStalenessLabel($row, $today),
                'click_url'        => site_url('salesform/' . ((int) ($row['id'] ?? 0))),
            ];
        }

        return [
            'metrics'     => $metrics,
            'pipeline'    => $pipeline,
            'actions'     => $actions,
            'urgent_rows' => $urgentRows,
        ];
    }

    /**
     * My Pipeline Snapshot — leads grouped by tbl_case_status with kW totals
     * and stage-to-stage conversion percentages.
     */
    protected function fetchSalesPipelineCard(array $widget, array $filters, array $ctx): array
    {
        $db     = db_connect();
        $period = $filters['period'] ?? 'this_month';

        // Custom date range overrides period preset
        $customRange = trim($filters['date_range'] ?? '');
        if ($customRange && str_contains($customRange, ' to ')) {
            [$periodStart, $periodEnd] = array_map('trim', explode(' to ', $customRange, 2));
        } else {
            [$periodStart, $periodEnd] = $this->resolvePeriodRange($period);
        }

        // Build WHERE conditions for the filtered sale leads subquery
        $slWhere = '1=1';
        $binds   = [];

        if ($periodStart && $periodEnd) {
            $slWhere .= " AND sl.sale_date >= ? AND sl.sale_date <= ?";
            $binds[] = $periodStart;
            $binds[] = $periodEnd;
        }

        // Role-based visibility
        $role = strtolower($ctx['group_name'] ?? '');
        if (!in_array($role, ['manager', 'superadmin', ''])) {
            if ($role === 'salesrep') {
                $slWhere .= " AND l.sales_rep_id = ?";
                $binds[] = $ctx['user_id'];
            } elseif (in_array($role, ['vendor', 'appt_setter'])) {
                $slWhere .= " AND l.vendor_id = ?";
                $binds[] = $ctx['vendor_id'] ?? 0;
            } elseif ($role === 'agent') {
                $slWhere .= " AND l.created_by = ?";
                $binds[] = $ctx['user_id'];
            }
        }

        // Use a subquery so all active statuses always appear (even with 0 leads)
        $sql = "SELECT
            cs.id           AS status_id,
            cs.case_status  AS status_name,
            cs.color_code,
            cs.order_no,
            COALESCE(d.lead_count, 0)   AS lead_count,
            COALESCE(d.total_kw, 0)     AS total_kw,
            COALESCE(d.panel_kw, 0)     AS panel_kw,
            COALESCE(d.battery_kw, 0)   AS battery_kw
        FROM tbl_case_status cs
        LEFT JOIN (
            SELECT
                sl.status,
                COUNT(DISTINCT sl.lead_id) AS lead_count,
                ROUND(COALESCE(SUM(pp.system_size), 0) + COALESCE(SUM(pb.system_size), 0), 2) AS total_kw,
                ROUND(COALESCE(SUM(pp.system_size), 0), 2) AS panel_kw,
                ROUND(COALESCE(SUM(pb.system_size), 0), 2) AS battery_kw
            FROM tbl_sale_lead sl
            JOIN leads l ON l.id = sl.lead_id
            LEFT JOIN tbl_lead_product_detail pp
                ON pp.lead_id = sl.lead_id
                AND pp.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
                AND pp.pid = 1
            LEFT JOIN tbl_lead_product_detail pb
                ON pb.lead_id = sl.lead_id
                AND pb.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
                AND pb.pid = 3
            WHERE {$slWhere}
            GROUP BY sl.status
        ) d ON d.status = cs.id
        WHERE cs.status = 1
        ORDER BY cs.order_no";

        $rows = $db->query($sql, $binds)->getResultArray();

        // Build stages with conversion percentages
        $stages    = [];
        $prevCount = 0;
        $grandTotal = 0;
        $grandKw    = 0;

        foreach ($rows as $i => $row) {
            $count = (int) $row['lead_count'];
            $grandTotal += $count;
            $grandKw    += (float) $row['total_kw'];

            $conversion = null;
            if ($i > 0 && $prevCount > 0) {
                $conversion = round(($count / $prevCount) * 100, 1);
            }

            $stages[] = [
                'status_id'   => (int) $row['status_id'],
                'status_name' => $row['status_name'],
                'color_code'  => $row['color_code'] ?? '#6b7280',
                'lead_count'  => $count,
                'total_kw'    => (float) $row['total_kw'],
                'panel_kw'    => (float) $row['panel_kw'],
                'battery_kw'  => (float) $row['battery_kw'],
                'conversion'  => $conversion,
            ];

            $prevCount = $count;
        }

        return [
            'stages'      => $stages,
            'grand_total' => $grandTotal,
            'grand_kw'    => round($grandKw, 2),
        ];
    }

    /**
     * Stale Leads Alert — buckets open leads by days since last interaction.
     */
    protected function fetchStaleLeadsAlert(array $filters, array $ctx): array
    {
        $db    = db_connect();
        $today = date('Y-m-d');

        $visWhere = '';
        $visBind  = [];
        $role = strtolower($ctx['group_name'] ?? '');
        if ($role === 'salesrep') {
            $visWhere = ' AND l.sales_rep_id = ?';
            $visBind  = [$ctx['user_id']];
        } elseif (in_array($role, ['vendor', 'appt_setter'])) {
            $visWhere = ' AND l.vendor_id = ?';
            $visBind  = [$ctx['vendor_id'] ?? 0];
        } elseif ($role === 'agent') {
            $visWhere = ' AND l.created_by = ?';
            $visBind  = [$ctx['user_id']];
        }

        $sql = "SELECT
            l.id,
            CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
            l.feedback,
            fu.interaction_at,
            DATEDIFF(?, COALESCE(DATE(fu.interaction_at), l.create_date)) AS days_stale
        FROM leads l
        LEFT JOIN tbl_follow_up fu ON fu.lead_id = l.id AND fu.is_latest = 1
        WHERE l.feedback != 'Close'
          {$visWhere}
        ORDER BY days_stale DESC";

        $rows = $db->query($sql, array_merge([$today], $visBind))->getResultArray();

        $buckets = [
            'hot'     => ['label' => 'Hot',     'range' => '< 3 days',   'tone' => 'success', 'min' => 0,  'max' => 2,  'count' => 0, 'leads' => []],
            'warm'    => ['label' => 'Warm',    'range' => '3–7 days',   'tone' => 'warning', 'min' => 3,  'max' => 7,  'count' => 0, 'leads' => []],
            'cooling' => ['label' => 'Cooling', 'range' => '7–14 days',  'tone' => 'orange',  'min' => 8,  'max' => 14, 'count' => 0, 'leads' => []],
            'cold'    => ['label' => 'Cold',    'range' => '14+ days',   'tone' => 'danger',  'min' => 15, 'max' => 99999, 'count' => 0, 'leads' => []],
        ];

        foreach ($rows as $row) {
            $days = (int) ($row['days_stale'] ?? 0);
            foreach ($buckets as $key => &$bucket) {
                if ($days >= $bucket['min'] && $days <= $bucket['max']) {
                    $bucket['count']++;
                    if (count($bucket['leads']) < 5) {
                        $bucket['leads'][] = [
                            'id'            => (int) $row['id'],
                            'customer_name' => $row['customer_name'] ?: 'Unknown',
                            'days_stale'    => $days,
                            'feedback'      => $row['feedback'],
                            'click_url'     => site_url('salesform/' . (int) $row['id']),
                        ];
                    }
                    break;
                }
            }
            unset($bucket);
        }

        return [
            'buckets'     => $buckets,
            'total_open'  => count($rows),
            'leads_url'   => site_url('leads'),
        ];
    }

    /**
     * My Wins This Month — closed deals, total kW, with previous month comparison.
     */
    protected function fetchMyWinsMonth(array $filters, array $ctx): array
    {
        $db    = db_connect();
        $today = date('Y-m-d');

        $thisMonthStart = date('Y-m-01');
        $lastMonthStart = date('Y-m-01', strtotime('-1 month'));
        $lastMonthEnd   = date('Y-m-t', strtotime('-1 month'));

        $visWhere = '';
        $visBind  = [];
        $role = strtolower($ctx['group_name'] ?? '');
        if ($role === 'salesrep') {
            $visWhere = ' AND l.sales_rep_id = ?';
            $visBind  = [$ctx['user_id']];
        } elseif (in_array($role, ['vendor', 'appt_setter'])) {
            $visWhere = ' AND l.vendor_id = ?';
            $visBind  = [$ctx['vendor_id'] ?? 0];
        } elseif ($role === 'agent') {
            $visWhere = ' AND l.created_by = ?';
            $visBind  = [$ctx['user_id']];
        }

        // Both months in a single query
        $sql = "SELECT
            CASE
                WHEN sl.sale_date >= ? AND sl.sale_date <= ? THEN 'this_month'
                WHEN sl.sale_date >= ? AND sl.sale_date <= ? THEN 'last_month'
            END AS period,
            COUNT(DISTINCT sl.lead_id) AS deals,
            ROUND(COALESCE(SUM(pp.system_size), 0) + COALESCE(SUM(pb.system_size), 0), 2) AS total_kw,
            ROUND(COALESCE(SUM(pp.system_size), 0), 2) AS panel_kw,
            ROUND(COALESCE(SUM(pb.system_size), 0), 2) AS battery_kw
        FROM tbl_sale_lead sl
        JOIN leads l ON l.id = sl.lead_id
        LEFT JOIN tbl_lead_product_detail pp
            ON pp.lead_id = sl.lead_id
            AND pp.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
            AND pp.pid = 1
        LEFT JOIN tbl_lead_product_detail pb
            ON pb.lead_id = sl.lead_id
            AND pb.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
            AND pb.pid = 3
        WHERE sl.status NOT IN (2, 3)
          AND sl.sale_date >= ?
          AND sl.sale_date <= ?
          {$visWhere}
        GROUP BY period
        HAVING period IS NOT NULL";

        $binds = array_merge(
            [$thisMonthStart, $today, $lastMonthStart, $lastMonthEnd, $lastMonthStart, $today],
            $visBind
        );

        $rows = $db->query($sql, $binds)->getResultArray();

        $thisMonth = ['deals' => 0, 'total_kw' => 0, 'panel_kw' => 0, 'battery_kw' => 0];
        $lastMonth = ['deals' => 0, 'total_kw' => 0, 'panel_kw' => 0, 'battery_kw' => 0];

        foreach ($rows as $row) {
            $target = ($row['period'] === 'this_month') ? 'thisMonth' : 'lastMonth';
            $$target = [
                'deals'      => (int) $row['deals'],
                'total_kw'   => (float) $row['total_kw'],
                'panel_kw'   => (float) $row['panel_kw'],
                'battery_kw' => (float) $row['battery_kw'],
            ];
        }

        // Comparison percentages
        $dealsDiff = ($lastMonth['deals'] > 0)
            ? round((($thisMonth['deals'] - $lastMonth['deals']) / $lastMonth['deals']) * 100, 1)
            : null;
        $kwDiff = ($lastMonth['total_kw'] > 0)
            ? round((($thisMonth['total_kw'] - $lastMonth['total_kw']) / $lastMonth['total_kw']) * 100, 1)
            : null;

        return [
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
            'deals_diff' => $dealsDiff,
            'kw_diff'    => $kwDiff,
            'sales_url'  => site_url('leads/sales'),
        ];
    }

    /**
     * My Day — Action Queue: today's follow-ups + today's tasks in one list.
     */
    protected function fetchMyDayActionQueue(array $filters, array $ctx): array
    {
        $db    = db_connect();
        $today = date('Y-m-d');

        // Role-based visibility
        $visWhere = '';
        $visBind  = [];
        $role = strtolower($ctx['group_name'] ?? '');
        if ($role === 'salesrep') {
            $visWhere = ' AND l.sales_rep_id = ?';
            $visBind  = [$ctx['user_id']];
        } elseif (in_array($role, ['vendor', 'appt_setter'])) {
            $visWhere = ' AND l.vendor_id = ?';
            $visBind  = [$ctx['vendor_id'] ?? 0];
        } elseif ($role === 'agent') {
            $visWhere = ' AND l.created_by = ?';
            $visBind  = [$ctx['user_id']];
        }

        // ── Follow-ups due today ──
        $fuSql = "SELECT
            'followup'                                          AS item_type,
            fu.id                                               AS item_id,
            fu.lead_id,
            CONCAT_WS(' ', l.first_name, l.last_name)          AS customer_name,
            l.phone_no,
            l.mobile_no,
            l.address,
            l.suburb,
            l.state,
            l.postcode,
            l.feedback                                          AS lead_status,
            fu.priority,
            fu.next_action_date                                 AS due_date,
            fu.next_action_time                                 AS due_time,
            fu.follow_status                                    AS sub_type,
            fu.remarks                                          AS note
        FROM tbl_follow_up fu
        JOIN leads l ON l.id = fu.lead_id
        WHERE fu.is_latest = 1
          AND fu.next_action_date = ?
          AND l.feedback != 'Close'
          {$visWhere}
        ORDER BY fu.priority ASC, fu.next_action_time ASC";

        $followups = $db->query($fuSql, array_merge([$today], $visBind))->getResultArray();

        // ── Tasks due today ──
        $taskSql = "SELECT
            'task'                                              AS item_type,
            lt.id                                               AS item_id,
            lt.lead_id,
            CONCAT_WS(' ', l.first_name, l.last_name)          AS customer_name,
            l.phone_no,
            l.mobile_no,
            l.address,
            l.suburb,
            l.state,
            l.postcode,
            l.feedback                                          AS lead_status,
            1                                                   AS priority,
            lt.due_date,
            NULL                                                AS due_time,
            tm.task_name                                        AS sub_type,
            NULL                                                AS note
        FROM tbl_lead_tasks lt
        JOIN leads l ON l.id = lt.lead_id
        LEFT JOIN tbl_task_master tm ON tm.id = lt.task_id
        WHERE lt.due_date = ?
          AND lt.status NOT IN ('completed', 'skipped', 'cancelled')
          {$visWhere}
        ORDER BY lt.due_date ASC";

        $tasks = $db->query($taskSql, array_merge([$today], $visBind))->getResultArray();

        // Merge and sort: priority ASC, then due_time ASC (nulls last)
        $items = array_merge($followups, $tasks);
        usort($items, function ($a, $b) {
            $pa = (int) ($a['priority'] ?? 99);
            $pb = (int) ($b['priority'] ?? 99);
            if ($pa !== $pb) return $pa - $pb;
            $ta = $a['due_time'] ?? '23:59';
            $tb = $b['due_time'] ?? '23:59';
            return strcmp($ta, $tb);
        });

        return [
            'items'          => $items,
            'followup_count' => count($followups),
            'task_count'     => count($tasks),
            'total'          => count($items),
        ];
    }

    protected function resolvePeriodRange(string $period): array
    {
        $today = date('Y-m-d');

        return match ($period) {
            'today'      => [$today, $today],
            'this_week'  => [date('Y-m-d', strtotime('monday this week')), $today],
            'last_week'  => [date('Y-m-d', strtotime('monday last week')), date('Y-m-d', strtotime('sunday last week'))],
            'this_month' => [date('Y-m-01'), $today],
            'last_month' => [date('Y-m-01', strtotime('-1 month')), date('Y-m-t', strtotime('-1 month'))],
            'this_year'  => [date('Y-01-01'), $today],
            'last_year'  => [date('Y-01-01', strtotime('-1 year')), date('Y-12-31', strtotime('-1 year'))],
            ''           => [null, null],
            default      => [null, null],
        };
    }

    protected function vendorLeadStalenessLabel(array $row, string $today): string
    {
        if (!empty($row['next_action_date'])) {
            $diff = (int) ((strtotime($row['next_action_date']) - strtotime($today)) / 86400);
            if ($diff < 0) {
                return abs($diff) . ' day(s) overdue';
            }

            return $diff === 0 ? 'Due today' : 'Due in ' . $diff . ' day(s)';
        }

        if (!empty($row['interaction_date'])) {
            $gap = (int) ((strtotime($today) - strtotime($row['interaction_date'])) / 86400);
            return $gap . ' day(s) since last touch';
        }

        if (!empty($row['create_date'])) {
            $gap = (int) ((strtotime($today) - strtotime($row['create_date'])) / 86400);
            return $gap . ' day(s) old';
        }

        return 'Needs review';
    }

    protected function renderType(array $widget, array $data, array $config, array $filterDefs, array $filters): string
    {
        $type = $widget['widget_type'] ?? 'summary_card';

        $viewData = [
            'widget'     => $widget,
            'data'       => $data,
            'config'     => $config,
            'filterDefs' => $filterDefs,
            'filters'    => $filters,
        ];

        switch ($type) {
            case 'summary_card':
                if (!empty($config['mode']) && $config['mode'] === 'multi') {
                    return view('Modules\Dashboard\Views\widgets\multi_summary_card', $viewData);
                }
                return view('Modules\Dashboard\Views\widgets\summary_card', $viewData);
            case 'table':
                return view('Modules\Dashboard\Views\widgets\table_widget', $viewData);
            case 'chart':
                return view('Modules\Dashboard\Views\widgets\chart_widget', $viewData);
            case 'sales_matrix':
                return view('Modules\Dashboard\Views\widgets\sales_matrix', $viewData);
            case 'preapproval_expiry':
                return view('Modules\Dashboard\Views\widgets\preapproval_expiry', $viewData);
            case 'stc_expiry':
                return view('Modules\Dashboard\Views\widgets\stc_expiry', $viewData);
            case 'rebate_expiry':
                return view('Modules\Dashboard\Views\widgets\rebate_expiry', $viewData);
            case 'pending_upload':
                return view('Modules\Dashboard\Views\widgets\pending_upload', $viewData);
            case 'vendor_lead_action_hub':
                return view('Modules\Dashboard\Views\widgets\vendor_lead_action_hub', $viewData);
            case 'sales_pipeline_card':
                return view('Modules\Dashboard\Views\widgets\sales_pipeline_card', $viewData);
            case 'stale_leads_alert':
                return view('Modules\Dashboard\Views\widgets\stale_leads_alert', $viewData);
            case 'my_wins_month':
                return view('Modules\Dashboard\Views\widgets\my_wins_month', $viewData);
            case 'my_day_action_queue':
                return view('Modules\Dashboard\Views\widgets\my_day_action_queue', $viewData);
            default:
                return '<div class="text-muted p-3">Unknown widget type</div>';
        }
    }
}
