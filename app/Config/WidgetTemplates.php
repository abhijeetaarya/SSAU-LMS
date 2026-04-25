<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class WidgetTemplates extends BaseConfig
{
    public array $templates = [

        'leads_summary_multi' => [
            'title'       => 'Leads Summary',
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

        'quotation_status_summary' => [
            'title'       => 'Quotation Status Summary',
            'description' => 'Lead counts across sent, viewed, approved, expired and expiring quotation statuses',
            'category'    => 'sales',
            'icon'        => 'fa-solid fa-file-signature',
            'color'       => 'warning',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads_sales',
            'data_source' => [
                'select'     => "COUNT(DISTINCT IF(sl.quotation_sent_on IS NOT NULL, l.id, NULL)) AS total_sent, COUNT(DISTINCT IF(sl.quotation_view_count > 0, l.id, NULL)) AS total_viewed, COUNT(DISTINCT IF(sl.quotation_approved = 'Yes', l.id, NULL)) AS total_approved, COUNT(DISTINCT IF(sl.quotation_approved != 'Yes' AND sl.quotation_sent_on IS NOT NULL AND sl.quotation_sent_on < DATE_SUB(CURDATE(), INTERVAL COALESCE(NULLIF((SELECT CAST(ac.quote_valid_days AS UNSIGNED) FROM tbl_app_config ac WHERE ac.id = 1 LIMIT 1), 0), 14) DAY), l.id, NULL)) AS total_expired, COUNT(DISTINCT IF(sl.quotation_approved != 'Yes' AND sl.quotation_sent_on IS NOT NULL AND sl.quotation_sent_on >= DATE_SUB(CURDATE(), INTERVAL COALESCE(NULLIF((SELECT CAST(ac.quote_valid_days AS UNSIGNED) FROM tbl_app_config ac WHERE ac.id = 1 LIMIT 1), 0), 14) DAY) AND sl.quotation_sent_on < DATE_SUB(CURDATE(), INTERVAL GREATEST(COALESCE(NULLIF((SELECT CAST(ac.quote_valid_days AS UNSIGNED) FROM tbl_app_config ac WHERE ac.id = 1 LIMIT 1), 0), 14) - 2, 0) DAY), l.id, NULL)) AS total_expiring",
                'where'      => [
                    ['field' => 'sl.quotation_sent_on', 'operator' => 'IS NOT NULL'],
                ],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'  => 'multi',
                'items' => [
                    ['value_field' => 'total_sent',     'label' => 'Sent',     'format' => 'number', 'icon' => 'fas fa-paper-plane'],
                    ['value_field' => 'total_viewed',   'label' => 'Viewed',   'format' => 'number', 'icon' => 'fas fa-eye'],
                    ['value_field' => 'total_approved', 'label' => 'Approved', 'format' => 'number', 'icon' => 'fas fa-circle-check'],
                    ['value_field' => 'total_expired',  'label' => 'Expired',  'format' => 'number', 'icon' => 'fas fa-clock-rotate-left'],
                    ['value_field' => 'total_expiring', 'label' => 'Expiring', 'format' => 'number', 'icon' => 'fas fa-hourglass-half'],
                ],
            ],
            'filters' => [
                [
                    'filter_key'     => 'quotation_status',
                    'filter_label'   => 'Quotation Status',
                    'filter_type'    => 'select',
                    'filter_options' => [
                        'all'      => 'All',
                        'sent'     => 'Sent',
                        'viewed'   => 'Viewed',
                        'approved' => 'Approved',
                        'expired'  => 'Expired',
                        'expiring' => 'Expiring',
                    ],
                    'default_value'  => 'all',
                    'db_column'      => null,
                    'sort_order'     => 0,
                    'is_global'      => 1,
                ],
                [
                    'filter_key'     => 'quotation_period',
                    'filter_label'   => 'Quotation Period',
                    'filter_type'    => 'period',
                    'default_value'  => 'this_month',
                    'db_column'      => 'sl.quotation_sent_on',
                    'sort_order'     => 1,
                    'is_global'      => 1,
                ],
            ],
        ],

        'weekly_sales_won' => [
            'title'       => 'Weekly Sales Won',
            'description' => 'Weekly sales count based on sale date for approved quotations and closed sale leads',
            'category'    => 'sales',
            'icon'        => 'fa-solid fa-chart-column',
            'color'       => 'success',
            'widget_type' => 'chart',
            'chart_type'  => 'bar',
            'width'       => 'col-md-6',
            'dataset'     => 'leads_sales',
            'data_source' => [
                'select'     => "CONCAT('Week of ', DATE_FORMAT(DATE_SUB(sl.sale_date, INTERVAL WEEKDAY(sl.sale_date) DAY), '%d %b')) AS label, COUNT(DISTINCT l.id) AS value",
                'where'      => [
                    ['field' => 'sl.sale_date', 'operator' => 'IS NOT NULL'],
                    ['field' => 'sl.quotation_approved', 'operator' => '=', 'value' => 'Yes'],
                    ['field' => 'l.feedback', 'operator' => '=', 'value' => 'Close'],
                    ['field' => 'l.output', 'operator' => '=', 'value' => '1'],
                    ['field' => 'l.reason', 'operator' => '=', 'value' => '15'],
                ],
                'cond_logic' => 'AND',
                'group_by'   => 'YEARWEEK(sl.sale_date, 1)',
                'order_by'   => [['field' => 'MIN(sl.sale_date)', 'dir' => 'ASC']],
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 340,
                'colors'        => '#22c55e',
            ],
            'filters' => [
                [
                    'filter_key'     => 'sales_period',
                    'filter_label'   => 'Sales Period',
                    'filter_type'    => 'period',
                    'default_value'  => 'last_4_weeks',
                    'db_column'      => 'sl.sale_date',
                    'sort_order'     => 0,
                    'is_global'      => 0,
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

        // ─── Call Center — Manager (Center) ───

        'center_lead_summary' => [
            'title'       => 'Center Lead Summary',
            'description' => 'Total Submitted, Open, Closed Qualified, Closed Not Qualified, Sale',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-headset',
            'color'       => 'primary',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "COUNT(*) AS total_submitted, SUM(IF(l.feedback != 'Close', 1, 0)) AS open_leads, SUM(IF(l.feedback = 'Close' AND l.output = 1, 1, 0)) AS closed_qualified, SUM(IF(l.feedback = 'Close' AND l.output = 2, 1, 0)) AS closed_not_qualified, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS sale_count",
                'where'      => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'  => 'multi',
                'items' => [
                    ['value_field' => 'total_submitted',     'label' => 'Total Submitted',      'format' => 'number', 'icon' => 'fas fa-paper-plane'],
                    ['value_field' => 'open_leads',          'label' => 'Open',                  'format' => 'number', 'icon' => 'fas fa-folder-open'],
                    ['value_field' => 'closed_qualified',    'label' => 'Closed Qualified',      'format' => 'number', 'icon' => 'fas fa-check-circle'],
                    ['value_field' => 'closed_not_qualified','label' => 'Closed Not Qualified',  'format' => 'number', 'icon' => 'fas fa-times-circle'],
                    ['value_field' => 'sale_count',          'label' => 'Sale',                  'format' => 'number', 'icon' => 'fas fa-trophy'],
                ],
            ],
        ],

        'submitted_today_center' => [
            'title'       => 'Submitted Today',
            'description' => 'Leads submitted today across the center',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-calendar-day',
            'color'       => 'info',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => 'COUNT(*) AS total',
                'where'      => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{today}}']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Submitted Today',
                'format'      => 'number',
            ],
        ],

        'submitted_this_month_center' => [
            'title'       => 'Submitted This Month',
            'description' => 'Leads submitted this month across the center',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-calendar',
            'color'       => 'success',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => 'COUNT(*) AS total',
                'where'      => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{this_month}}']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'Submitted This Month',
                'format'      => 'number',
            ],
        ],

        'center_outcome_mix' => [
            'title'       => 'Center Outcome Mix',
            'description' => 'Doughnut chart of lead outcomes for the center',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-chart-pie',
            'color'       => 'warning',
            'widget_type' => 'chart',
            'chart_type'  => 'doughnut',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "CASE WHEN l.feedback = 'Close' AND l.output = 1 AND l.reason = 15 THEN 'Sale' WHEN l.feedback = 'Close' AND l.output = 1 THEN 'Closed Qualified' WHEN l.feedback = 'Close' AND l.output = 2 THEN 'Closed Not Qualified' ELSE 'Open' END AS label, COUNT(*) AS value",
                'where'      => [],
                'cond_logic' => 'AND',
                'group_by'   => 'label',
                'order_by'   => [['field' => 'value', 'dir' => 'DESC']],
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 350,
                'colors'        => '#3b82f6,#10b981,#ef4444,#f59e0b',
            ],
        ],

        'center_conversion_snapshot' => [
            'title'       => 'Center Conversion Snapshot',
            'description' => 'Total Submitted, Total Closed, Total Sale, Sale Conversion %',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-bullseye',
            'color'       => 'success',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "COUNT(*) AS total_submitted, SUM(IF(l.feedback = 'Close', 1, 0)) AS total_closed, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS total_sale, ROUND(SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) / NULLIF(SUM(IF(l.feedback = 'Close', 1, 0)), 0) * 100, 1) AS sale_conversion",
                'where'      => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'  => 'multi',
                'items' => [
                    ['value_field' => 'total_submitted', 'label' => 'Total Submitted', 'format' => 'number', 'icon' => 'fas fa-paper-plane'],
                    ['value_field' => 'total_closed',    'label' => 'Total Closed',    'format' => 'number', 'icon' => 'fas fa-lock'],
                    ['value_field' => 'total_sale',      'label' => 'Total Sale',      'format' => 'number', 'icon' => 'fas fa-trophy'],
                    ['value_field' => 'sale_conversion', 'label' => 'Sale Conversion', 'format' => 'percent', 'icon' => 'fas fa-percentage'],
                ],
            ],
        ],

        'recent_submitted_leads_center' => [
            'title'       => 'Recent Submitted Leads',
            'description' => 'Latest leads submitted by the center',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-table-list',
            'color'       => 'info',
            'widget_type' => 'table',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "l.ref_no, l.first_name, l.last_name, l.state, l.feedback, CASE WHEN l.feedback = 'Close' AND l.output = 1 AND l.reason = 15 THEN 'Sale' WHEN l.feedback = 'Close' AND l.output = 1 THEN 'Qualified' WHEN l.feedback = 'Close' AND l.output = 2 THEN 'Not Qualified' ELSE l.feedback END AS outcome, l.create_date",
                'where'      => [],
                'cond_logic' => 'AND',
                'order_by'   => [['field' => 'l.create_date', 'dir' => 'DESC']],
                'limit'      => 20,
            ],
            'config_json' => [
                'columns' => [
                    ['key' => 'ref_no',      'label' => 'Ref No',     'sortable' => true],
                    ['key' => 'first_name',  'label' => 'First Name', 'sortable' => true],
                    ['key' => 'last_name',   'label' => 'Last Name',  'sortable' => true],
                    ['key' => 'state',       'label' => 'State',      'sortable' => true],
                    ['key' => 'outcome',     'label' => 'Outcome',    'sortable' => true],
                    ['key' => 'create_date', 'label' => 'Submitted',  'sortable' => true],
                ],
                'empty_text' => 'No leads found',
            ],
        ],

        'leads_by_agent_center' => [
            'title'       => 'Leads By Agent',
            'description' => 'Bar chart of leads grouped by agent',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-users',
            'color'       => 'primary',
            'widget_type' => 'chart',
            'chart_type'  => 'bar',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "COALESCE((SELECT CONCAT_WS(' ', u.first_name, u.last_name) FROM users u WHERE u.id = l.rep_id LIMIT 1), 'Unassigned') AS label, COUNT(*) AS value",
                'where'      => [],
                'cond_logic' => 'AND',
                'group_by'   => 'l.rep_id',
                'order_by'   => [['field' => 'value', 'dir' => 'DESC']],
                'limit'      => 15,
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 350,
            ],
        ],

        'leads_by_source_center' => [
            'title'       => 'Leads By Source',
            'description' => 'Bar chart of leads grouped by source',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-chart-bar',
            'color'       => 'info',
            'widget_type' => 'chart',
            'chart_type'  => 'bar',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "COALESCE((SELECT ls.name FROM tbl_lead_source ls WHERE ls.id = l.lead_source LIMIT 1), 'Unknown') AS label, COUNT(*) AS value",
                'where'      => [],
                'cond_logic' => 'AND',
                'group_by'   => 'l.lead_source',
                'order_by'   => [['field' => 'value', 'dir' => 'DESC']],
                'limit'      => 10,
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 350,
            ],
        ],

        'center_submissions_last_15_days' => [
            'title'       => 'Last 15 Days Submissions',
            'description' => 'Daily submitted leads trend for the last 15 days',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-chart-column',
            'color'       => 'primary',
            'widget_type' => 'chart',
            'chart_type'  => 'bar',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "DATE_FORMAT(l.create_date, '%d %b') AS label, COUNT(*) AS value",
                'where'      => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{last_15_days}}']],
                'cond_logic' => 'AND',
                'group_by'   => 'DATE(l.create_date)',
                'order_by'   => [['field' => 'MIN(l.create_date)', 'dir' => 'ASC']],
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 340,
                'colors'        => '#6366f1',
            ],
        ],

        'center_weekly_submission_outcomes' => [
            'title'       => 'Weekly Submission Outcomes',
            'description' => 'Last 4 weeks submitted, open, closed and sale counts',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-chart-line',
            'color'       => 'success',
            'widget_type' => 'chart',
            'chart_type'  => 'bar',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "CONCAT('Week of ', DATE_FORMAT(DATE_SUB(l.create_date, INTERVAL WEEKDAY(l.create_date) DAY), '%d %b')) AS label, COUNT(*) AS submitted, SUM(IF(l.feedback != 'Close', 1, 0)) AS open_leads, SUM(IF(l.feedback = 'Close', 1, 0)) AS closed_leads, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS sale_leads",
                'where'      => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{last_4_weeks}}']],
                'cond_logic' => 'AND',
                'group_by'   => 'YEARWEEK(l.create_date, 1)',
                'order_by'   => [['field' => 'MIN(l.create_date)', 'dir' => 'ASC']],
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'height'        => 340,
                'series'        => [
                    ['field' => 'submitted',    'label' => 'Submitted'],
                    ['field' => 'open_leads',   'label' => 'Open'],
                    ['field' => 'closed_leads', 'label' => 'Closed'],
                    ['field' => 'sale_leads',   'label' => 'Sale'],
                ],
                'colors'        => '#6366f1,#0ea5e9,#f59e0b,#22c55e',
            ],
        ],

        // ─── Call Center — Agent (My) ───

        'my_lead_summary' => [
            'title'       => 'My Lead Summary',
            'description' => 'Total Submitted, Open, Closed Qualified, Closed Not Qualified, Sale for agent',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-user-headset',
            'color'       => 'primary',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "COUNT(*) AS total_submitted, SUM(IF(l.feedback != 'Close', 1, 0)) AS open_leads, SUM(IF(l.feedback = 'Close' AND l.output = 1, 1, 0)) AS closed_qualified, SUM(IF(l.feedback = 'Close' AND l.output = 2, 1, 0)) AS closed_not_qualified, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS sale_count",
                'where'      => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'  => 'multi',
                'items' => [
                    ['value_field' => 'total_submitted',     'label' => 'Total Submitted',      'format' => 'number', 'icon' => 'fas fa-paper-plane'],
                    ['value_field' => 'open_leads',          'label' => 'Open',                  'format' => 'number', 'icon' => 'fas fa-folder-open'],
                    ['value_field' => 'closed_qualified',    'label' => 'Closed Qualified',      'format' => 'number', 'icon' => 'fas fa-check-circle'],
                    ['value_field' => 'closed_not_qualified','label' => 'Closed Not Qualified',  'format' => 'number', 'icon' => 'fas fa-times-circle'],
                    ['value_field' => 'sale_count',          'label' => 'Sale',                  'format' => 'number', 'icon' => 'fas fa-trophy'],
                ],
            ],
        ],

        'my_submitted_today' => [
            'title'       => 'My Submitted Today',
            'description' => 'Leads submitted by this agent today',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-calendar-day',
            'color'       => 'info',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => 'COUNT(*) AS total',
                'where'      => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{today}}']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'My Submitted Today',
                'format'      => 'number',
            ],
        ],

        'my_submitted_this_month' => [
            'title'       => 'My Submitted This Month',
            'description' => 'Leads submitted by this agent this month',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-calendar',
            'color'       => 'success',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-3',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => 'COUNT(*) AS total',
                'where'      => [['field' => 'l.create_date', 'operator' => '=', 'value' => '{{this_month}}']],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'        => 'single',
                'value_field' => 'total',
                'label'       => 'My Submitted This Month',
                'format'      => 'number',
            ],
        ],

        'my_outcome_mix' => [
            'title'       => 'My Outcome Mix',
            'description' => 'Doughnut chart of lead outcomes for this agent',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-chart-pie',
            'color'       => 'warning',
            'widget_type' => 'chart',
            'chart_type'  => 'doughnut',
            'width'       => 'col-md-6',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "CASE WHEN l.feedback = 'Close' AND l.output = 1 AND l.reason = 15 THEN 'Sale' WHEN l.feedback = 'Close' AND l.output = 1 THEN 'Closed Qualified' WHEN l.feedback = 'Close' AND l.output = 2 THEN 'Closed Not Qualified' ELSE 'Open' END AS label, COUNT(*) AS value",
                'where'      => [],
                'cond_logic' => 'AND',
                'group_by'   => 'label',
                'order_by'   => [['field' => 'value', 'dir' => 'DESC']],
            ],
            'config_json' => [
                'chart_library' => 'apexcharts',
                'label_field'   => 'label',
                'value_field'   => 'value',
                'height'        => 350,
                'colors'        => '#3b82f6,#10b981,#ef4444,#f59e0b',
            ],
        ],

        'my_conversion_snapshot' => [
            'title'       => 'My Conversion Snapshot',
            'description' => 'Total Submitted, Total Closed, Total Sale, Sale Conversion % for agent',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-bullseye',
            'color'       => 'success',
            'widget_type' => 'summary_card',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "COUNT(*) AS total_submitted, SUM(IF(l.feedback = 'Close', 1, 0)) AS total_closed, SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) AS total_sale, ROUND(SUM(IF(l.feedback = 'Close' AND l.output = 1 AND l.reason = 15, 1, 0)) / NULLIF(SUM(IF(l.feedback = 'Close', 1, 0)), 0) * 100, 1) AS sale_conversion",
                'where'      => [],
                'cond_logic' => 'AND',
            ],
            'config_json' => [
                'mode'  => 'multi',
                'items' => [
                    ['value_field' => 'total_submitted', 'label' => 'Total Submitted', 'format' => 'number', 'icon' => 'fas fa-paper-plane'],
                    ['value_field' => 'total_closed',    'label' => 'Total Closed',    'format' => 'number', 'icon' => 'fas fa-lock'],
                    ['value_field' => 'total_sale',      'label' => 'Total Sale',      'format' => 'number', 'icon' => 'fas fa-trophy'],
                    ['value_field' => 'sale_conversion', 'label' => 'Sale Conversion', 'format' => 'percent', 'icon' => 'fas fa-percentage'],
                ],
            ],
        ],

        'my_recent_leads' => [
            'title'       => 'My Recent Leads',
            'description' => 'Latest leads submitted by this agent',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-table-list',
            'color'       => 'info',
            'widget_type' => 'table',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => "l.ref_no, l.first_name, l.last_name, l.state, CASE WHEN l.feedback = 'Close' AND l.output = 1 AND l.reason = 15 THEN 'Sale' WHEN l.feedback = 'Close' AND l.output = 1 THEN 'Qualified' WHEN l.feedback = 'Close' AND l.output = 2 THEN 'Not Qualified' ELSE l.feedback END AS outcome, l.create_date",
                'where'      => [],
                'cond_logic' => 'AND',
                'order_by'   => [['field' => 'l.create_date', 'dir' => 'DESC']],
                'limit'      => 20,
            ],
            'config_json' => [
                'columns' => [
                    ['key' => 'ref_no',      'label' => 'Ref No',     'sortable' => true],
                    ['key' => 'first_name',  'label' => 'First Name', 'sortable' => true],
                    ['key' => 'last_name',   'label' => 'Last Name',  'sortable' => true],
                    ['key' => 'state',       'label' => 'State',      'sortable' => true],
                    ['key' => 'outcome',     'label' => 'Outcome',    'sortable' => true],
                    ['key' => 'create_date', 'label' => 'Submitted',  'sortable' => true],
                ],
                'empty_text' => 'No leads found',
            ],
        ],

        'my_sales_won' => [
            'title'       => 'My Sales Won',
            'description' => 'Leads closed as Sale by this agent',
            'category'    => 'call_center',
            'icon'        => 'fa-solid fa-trophy',
            'color'       => 'success',
            'widget_type' => 'table',
            'width'       => 'col-md-12',
            'dataset'     => 'leads',
            'data_source' => [
                'select'     => 'l.ref_no, l.first_name, l.last_name, l.state, l.create_date',
                'where'      => [
                    ['field' => 'l.feedback', 'operator' => '=', 'value' => 'Close'],
                    ['field' => 'l.output',   'operator' => '=', 'value' => '1'],
                    ['field' => 'l.reason',   'operator' => '=', 'value' => '15'],
                ],
                'cond_logic' => 'AND',
                'order_by'   => [['field' => 'l.create_date', 'dir' => 'DESC']],
                'limit'      => 20,
            ],
            'config_json' => [
                'columns' => [
                    ['key' => 'ref_no',      'label' => 'Ref No',     'sortable' => true],
                    ['key' => 'first_name',  'label' => 'First Name', 'sortable' => true],
                    ['key' => 'last_name',   'label' => 'Last Name',  'sortable' => true],
                    ['key' => 'state',       'label' => 'State',      'sortable' => true],
                    ['key' => 'create_date', 'label' => 'Submitted',  'sortable' => true],
                ],
                'empty_text' => 'No sales won yet',
            ],
        ],
    ];

    public array $categories = [
        'leads'        => ['label' => 'Leads',        'icon' => 'fa-solid fa-address-book',       'color' => 'primary'],
        'sales'        => ['label' => 'Sales',        'icon' => 'fa-solid fa-trophy',             'color' => 'success'],
        'followups'    => ['label' => 'Follow-ups',   'icon' => 'fa-solid fa-phone-volume',       'color' => 'warning'],
        'compliance'   => ['label' => 'Compliance',   'icon' => 'fa-solid fa-shield-halved',      'color' => 'danger'],
        'productivity' => ['label' => 'Productivity', 'icon' => 'fa-solid fa-list-check',         'color' => 'info'],
        'vendor'       => ['label' => 'Vendor',       'icon' => 'fa-solid fa-briefcase',          'color' => 'secondary'],
        'call_center'  => ['label' => 'Call Center',  'icon' => 'fa-solid fa-headset',            'color' => 'dark'],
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
