<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class WidgetTemplates extends BaseConfig
{
    public array $templates = [

        // ─── Summary Cards ───
        'open_leads_count' => [
            'title'       => 'Open Leads Count',
            'description' => 'Shows total number of currently open leads',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-address-book',
            'color'       => 'primary',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "COUNT(*) AS total",
                'where'    => [['field' => 'l.feedback', 'operator' => '=', 'value' => 'Open']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Open Leads',
                'format'      => 'number',
                'agg_rows'    => [
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'total', 'label' => 'Open Leads', 'format' => 'number',
                     'cond_field' => 'l.feedback', 'cond_op' => '=', 'cond_value' => 'Open'],
                ],
            ],
        ],

        'follow_up_leads' => [
            'title'       => 'Follow-up Leads',
            'description' => 'Count of leads in Follow-up status',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-phone-volume',
            'color'       => 'warning',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "SUM(IF(l.feedback = 'Follow up', 1, 0)) AS total",
                'where'    => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Follow-up Leads',
                'format'      => 'number',
                'agg_rows'    => [
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'total', 'label' => 'Follow-up Leads', 'format' => 'number',
                     'cond_field' => 'l.feedback', 'cond_op' => '=', 'cond_value' => 'Follow up'],
                ],
            ],
        ],

        'closed_leads_count' => [
            'title'       => 'Closed Leads',
            'description' => 'Total closed leads count',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-circle-check',
            'color'       => 'success',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "SUM(IF(l.feedback = 'Close', 1, 0)) AS total",
                'where'    => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Closed Leads',
                'format'      => 'number',
                'agg_rows'    => [
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'total', 'label' => 'Closed Leads', 'format' => 'number',
                     'cond_field' => 'l.feedback', 'cond_op' => '=', 'cond_value' => 'Close'],
                ],
            ],
        ],

        'leads_summary_multi' => [
            'title'       => 'Leads Summary (Multi)',
            'description' => 'Open, Follow-up, and Closed leads at a glance',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-chart-simple',
            'color'       => 'info',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "COUNT(*) AS total_leads, SUM(IF(l.feedback = 'Open', 1, 0)) AS open_leads, SUM(IF(l.feedback = 'Follow up', 1, 0)) AS followup_leads, SUM(IF(l.feedback = 'Close', 1, 0)) AS closed_leads",
                'where'    => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'  => 'multi',
                'items' => [
                    ['value_field' => 'total_leads',    'label' => 'Total Leads',    'format' => 'number', 'click_url' => '/leads'],
                    ['value_field' => 'open_leads',     'label' => 'Open',           'format' => 'number', 'click_url' => '/leads?feedback=Open'],
                    ['value_field' => 'followup_leads', 'label' => 'Follow-up',      'format' => 'number', 'click_url' => '/leads?feedback=Follow+up'],
                    ['value_field' => 'closed_leads',   'label' => 'Closed',         'format' => 'number', 'click_url' => '/leads?feedback=Close'],
                ],
                'agg_rows' => [
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'total_leads', 'label' => 'Total Leads', 'format' => 'number', 'click_url' => '/leads'],
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'open_leads', 'label' => 'Open', 'format' => 'number', 'click_url' => '/leads?feedback=Open',
                     'cond_field' => 'l.feedback', 'cond_op' => '=', 'cond_value' => 'Open'],
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'followup_leads', 'label' => 'Follow-up', 'format' => 'number', 'click_url' => '/leads?feedback=Follow+up',
                     'cond_field' => 'l.feedback', 'cond_op' => '=', 'cond_value' => 'Follow up'],
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'closed_leads', 'label' => 'Closed', 'format' => 'number', 'click_url' => '/leads?feedback=Close',
                     'cond_field' => 'l.feedback', 'cond_op' => '=', 'cond_value' => 'Close'],
                ],
            ],
        ],

        'this_month_leads' => [
            'title'       => 'This Month\'s Leads',
            'description' => 'Leads created this month',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-calendar-day',
            'color'       => 'info',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "COUNT(*) AS total",
                'where'    => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{this_month}}']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Leads This Month',
                'format'      => 'number',
                'agg_rows'    => [
                    ['fn' => 'COUNT', 'field' => '*', 'alias' => 'total', 'label' => 'Leads This Month', 'format' => 'number'],
                ],
            ],
        ],

        'sales_this_month' => [
            'title'       => 'Sales This Month',
            'description' => 'Count of sales closed this month',
            'category'    => 'sales',
            'icon'        => 'fa-solid fa-trophy',
            'color'       => 'success',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads_sales',
            'data_source' => [
                'select'   => "COUNT(DISTINCT sl.lead_id) AS total",
                'where'    => [['field' => 'sl.sale_date', 'operator' => '=', 'value' => '{{this_month}}']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Sales This Month',
                'format'      => 'number',
                'agg_rows'    => [
                    ['fn' => 'COUNT_DISTINCT', 'field' => 'sl.lead_id', 'alias' => 'total', 'label' => 'Sales This Month', 'format' => 'number'],
                ],
            ],
        ],

        // ─── Charts ───
        'leads_by_state' => [
            'title'       => 'Leads by State',
            'description' => 'Pie chart breakdown of leads by Australian state',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-chart-pie',
            'color'       => 'primary',
            'widget_type' => 'chart',
            'chart_type'  => 'pie',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "l.state AS label, COUNT(*) AS value",
                'where'    => [],
                'cond_logic' => 'AND',
                'group_by' => 'l.state',
                'order_by' => [['field' => 'l.state', 'dir' => 'ASC']],
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 350,
                'colors'        => '#696cff,#03c3ec,#71dd37,#fdb528,#ff4560,#775dd0,#00d4bd,#546E7A',
            ],
        ],

        'leads_by_source' => [
            'title'       => 'Leads by Source',
            'description' => 'Bar chart showing lead sources',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-chart-bar',
            'color'       => 'info',
            'widget_type' => 'chart',
            'chart_type'  => 'bar',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "l.lead_source AS label, COUNT(*) AS value",
                'where'    => [],
                'cond_logic' => 'AND',
                'group_by' => 'l.lead_source',
                'order_by' => [['field' => 'value', 'dir' => 'DESC']],
                'limit'    => 10,
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 350,
            ],
        ],

        'leads_by_feedback' => [
            'title'       => 'Leads by Status',
            'description' => 'Doughnut chart of leads grouped by feedback status',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-circle-half-stroke',
            'color'       => 'warning',
            'widget_type' => 'chart',
            'chart_type'  => 'doughnut',
            'width'       => 'col-md-4',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => "l.feedback AS label, COUNT(*) AS value",
                'where'    => [],
                'cond_logic' => 'AND',
                'group_by' => 'l.feedback',
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 300,
                'colors'        => '#696cff,#fdb528,#28c76f',
            ],
        ],

        // ─── Tables ───
        'recent_leads_table' => [
            'title'       => 'Recent Leads',
            'description' => 'Table showing the 20 most recent leads',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-table-list',
            'color'       => 'info',
            'widget_type' => 'table',
            'width'       => 'col-md-8',
            'dataset'     => 'leads',
            'data_source' => [
                'select'   => 'l.ref_no, l.first_name, l.last_name, l.state, l.feedback, l.create_date',
                'where'    => [],
                'cond_logic' => 'AND',
                'order_by' => [['field' => 'l.create_date', 'dir' => 'DESC']],
                'limit'    => 20,
            ],
            'config_json' => [
                'columns' => [
                    ['key' => 'l.ref_no',      'label' => 'Ref No',     'sortable' => true],
                    ['key' => 'l.first_name',  'label' => 'First Name', 'sortable' => true],
                    ['key' => 'l.last_name',   'label' => 'Last Name',  'sortable' => true],
                    ['key' => 'l.state',       'label' => 'State',      'sortable' => true],
                    ['key' => 'l.feedback',    'label' => 'Status',     'sortable' => true],
                    ['key' => 'l.create_date', 'label' => 'Created',    'sortable' => true],
                ],
                'empty_text' => 'No leads found',
            ],
        ],

        'follow_up_due_table' => [
            'title'       => 'Follow-ups Due Today',
            'description' => 'List of follow-ups scheduled for today',
            'category'    => 'followups',
            'icon'        => 'fa-solid fa-clock',
            'color'       => 'warning',
            'widget_type' => 'table',
            'width'       => 'col-md-6',
            'dataset'     => 'followups',
            'data_source' => [
                'select'   => 'l.first_name, l.last_name, f.follow_status, f.priority, f.next_action_date',
                'where'    => [['field' => 'f.next_action_date', 'operator' => '=', 'value' => '{{today}}']],
                'cond_logic' => 'AND',
                'order_by' => [['field' => 'f.priority', 'dir' => 'ASC']],
                'limit'    => 20,
            ],
            'config_json' => [
                'columns' => [
                    ['key' => 'l.first_name',      'label' => 'First Name',  'sortable' => true],
                    ['key' => 'l.last_name',       'label' => 'Last Name',   'sortable' => true],
                    ['key' => 'f.follow_status',   'label' => 'Status',      'sortable' => true],
                    ['key' => 'f.priority',        'label' => 'Priority',    'sortable' => true],
                    ['key' => 'f.next_action_date','label' => 'Due Date',    'sortable' => true],
                ],
                'empty_text' => 'No follow-ups due today',
            ],
        ],

        // ─── Special Widgets ───
        'sales_matrix' => [
            'title'       => 'Sales Matrix',
            'description' => 'Sales breakdown by case status with kW totals',
            'category'    => 'sales',
            'icon'        => 'fa-solid fa-table-cells',
            'color'       => 'success',
            'widget_type' => 'sales_matrix',
            'width'       => 'col-md-12',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'sales_pipeline' => [
            'title'       => 'Sales Pipeline',
            'description' => 'Visual pipeline with conversion rates between stages',
            'category'    => 'sales',
            'icon'        => 'fa-solid fa-arrow-right-arrow-left',
            'color'       => 'primary',
            'widget_type' => 'sales_pipeline_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'preapproval_expiry' => [
            'title'       => 'Pre-approval Expiry',
            'description' => 'Pre-approvals expiring soon, grouped by time buckets',
            'category'    => 'compliance',
            'icon'        => 'fa-solid fa-file-shield',
            'color'       => 'danger',
            'widget_type' => 'preapproval_expiry',
            'width'       => 'col-md-6',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'stc_expiry' => [
            'title'       => 'STC Expiry Tracker',
            'description' => 'STCs expiring or already expired',
            'category'    => 'compliance',
            'icon'        => 'fa-solid fa-hourglass-half',
            'color'       => 'warning',
            'widget_type' => 'stc_expiry',
            'width'       => 'col-md-6',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'rebate_expiry' => [
            'title'       => 'Rebate Expiry',
            'description' => 'SolarVIC rebates expiring grouped by time range',
            'category'    => 'compliance',
            'icon'        => 'fa-solid fa-receipt',
            'color'       => 'danger',
            'widget_type' => 'rebate_expiry',
            'width'       => 'col-md-6',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'pending_upload' => [
            'title'       => 'Pending SolarVIC Upload',
            'description' => 'Quotes approved but not yet uploaded to SolarVIC',
            'category'    => 'compliance',
            'icon'        => 'fa-solid fa-cloud-arrow-up',
            'color'       => 'info',
            'widget_type' => 'pending_upload',
            'width'       => 'col-md-6',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'stale_leads' => [
            'title'       => 'Stale Leads Alert',
            'description' => 'Open leads grouped by days since last contact',
            'category'    => 'leads',
            'icon'        => 'fa-solid fa-temperature-half',
            'color'       => 'danger',
            'widget_type' => 'stale_leads_alert',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [],
            'config_json' => [],
        ],

        'my_wins_month' => [
            'title'       => 'My Wins This Month',
            'description' => 'Your closed deals with month-over-month comparison',
            'category'    => 'sales',
            'icon'        => 'fa-solid fa-medal',
            'color'       => 'success',
            'widget_type' => 'my_wins_month',
            'width'       => 'col-md-6',
            'dataset'     => 'leads_sales',
            'data_source' => [],
            'config_json' => [],
        ],

        'my_day_queue' => [
            'title'       => 'My Day — Action Queue',
            'description' => 'Today\'s follow-ups and tasks in priority order',
            'category'    => 'productivity',
            'icon'        => 'fa-solid fa-list-check',
            'color'       => 'primary',
            'widget_type' => 'my_day_action_queue',
            'width'       => 'col-md-8',
            'dataset'     => 'leads',
            'data_source' => [],
            'config_json' => [],
        ],

        'vendor_hub' => [
            'title'       => 'Vendor Lead Action Hub',
            'description' => 'KPI metrics, pipeline, and action queue for vendor users',
            'category'    => 'vendor',
            'icon'        => 'fa-solid fa-briefcase',
            'color'       => 'primary',
            'widget_type' => 'vendor_lead_action_hub',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [],
            'config_json' => [],
        ],
    ];

    public array $categories = [
        'leads'        => ['label' => 'Leads',        'icon' => 'fa-solid fa-address-book',       'color' => 'primary'],
        'sales'        => ['label' => 'Sales',        'icon' => 'fa-solid fa-trophy',             'color' => 'success'],
        'followups'    => ['label' => 'Follow-ups',   'icon' => 'fa-solid fa-phone-volume',       'color' => 'warning'],
        'compliance'   => ['label' => 'Compliance',   'icon' => 'fa-solid fa-shield-halved',      'color' => 'danger'],
        'productivity' => ['label' => 'Productivity', 'icon' => 'fa-solid fa-list-check',         'color' => 'info'],
        'vendor'       => ['label' => 'Vendor',       'icon' => 'fa-solid fa-briefcase',          'color' => 'secondary'],
    ];

    public function get(string $key): ?array
    {
        return $this->templates[$key] ?? null;
    }

    public function all(): array
    {
        return $this->templates;
    }

    public function getByCategory(?string $category = null): array
    {
        if (!$category) return $this->templates;

        return array_filter($this->templates, fn($t) => ($t['category'] ?? '') === $category);
    }

    public function getCategories(): array
    {
        return $this->categories;
    }
}
