<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Heatpump Master Data CRUD Definitions
 *
 * Same format as MasterMeta.php but for HP-specific lookup tables
 * stored in the heatpump database.
 */
class HpMasterMeta extends BaseConfig
{
    public array $masters = [

        'hp_case_status' => [
            'table'      => 'tbl_case_status',
            'primaryKey' => 'id',
            'title'      => 'Case Status',
            'list'       => ['id', 'case_status', 'order_no', 'status'],
            'option_label' => 'case_status',
            'fields'     => [
                'case_status' => ['label' => 'Case Status', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'order_no'    => ['label' => 'Order',       'type' => 'number', 'rules' => 'permit_empty|integer'],
                'status'      => ['label' => 'Status',      'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_current_status' => [
            'table'      => 'tbl_current_status',
            'primaryKey' => 'id',
            'title'      => 'Current Status',
            'list'       => ['id', 'current_status', 'status'],
            'option_label' => 'current_status',
            'fields'     => [
                'current_status' => ['label' => 'Status Name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'status'         => ['label' => 'Status',      'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_lead_source' => [
            'table'      => 'tbl_lead_source',
            'primaryKey' => 'id',
            'title'      => 'Lead Source',
            'list'       => ['id', 'source', 'status'],
            'option_label' => 'source',
            'fields'     => [
                'source' => ['label' => 'Source', 'type' => 'text', 'rules' => 'required|max_length[150]'],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_business_type' => [
            'table'      => 'tbl_business_type',
            'primaryKey' => 'id',
            'title'      => 'Business Type',
            'list'       => ['id', 'business_type', 'status'],
            'option_label' => 'business_type',
            'fields'     => [
                'business_type' => ['label' => 'Business Type', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'status'        => ['label' => 'Status',        'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_output_reason' => [
            'table'      => 'tbl_output_reason',
            'primaryKey' => 'id',
            'title'      => 'Output Reason',
            'list'       => ['id', 'name', 'output', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'   => ['label' => 'Reason',  'type' => 'text', 'rules' => 'required|max_length[150]'],
                'output' => ['label' => 'Output',  'type' => 'select', 'options' => [0 => 'Negative', 1 => 'Positive'], 'rules' => 'required|in_list[0,1]'],
                'status' => ['label' => 'Status',  'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => [
                'output' => ['static' => ['0' => 'Negative', '1' => 'Positive']],
                'status' => ['static' => ['1' => 'Active', '0' => 'Inactive']],
            ],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_task' => [
            'table'      => 'tbl_task',
            'primaryKey' => 'id',
            'title'      => 'Task',
            'list'       => ['id', 'task_name', 'sort_order', 'status'],
            'option_label' => 'task_name',
            'fields'     => [
                'task_name'  => ['label' => 'Task Name',  'type' => 'text', 'rules' => 'required|max_length[200]'],
                'sort_order' => ['label' => 'Sort Order', 'type' => 'number', 'rules' => 'permit_empty|integer'],
                'status'     => ['label' => 'Status',     'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_doc_cat' => [
            'table'      => 'tbl_doc_cat',
            'primaryKey' => 'id',
            'title'      => 'Document Category',
            'list'       => ['id', 'name', 'sort_order', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'       => ['label' => 'Category',   'type' => 'text', 'rules' => 'required|max_length[150]'],
                'sort_order' => ['label' => 'Sort Order', 'type' => 'number', 'rules' => 'permit_empty|integer'],
                'status'     => ['label' => 'Status',     'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_supplier' => [
            'table'      => 'tbl_supplier',
            'primaryKey' => 'id',
            'title'      => 'Supplier',
            'list'       => ['id', 'name', 'email', 'phone', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'   => ['label' => 'Supplier Name', 'type' => 'text', 'rules' => 'required|max_length[200]'],
                'email'  => ['label' => 'Email',         'type' => 'email', 'rules' => 'permit_empty|valid_email|max_length[255]'],
                'phone'  => ['label' => 'Phone',         'type' => 'text', 'rules' => 'permit_empty|max_length[30]'],
                'status' => ['label' => 'Status',        'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_payment_type' => [
            'table'      => 'tbl_payment_type',
            'primaryKey' => 'id',
            'title'      => 'Payment Type',
            'list'       => ['id', 'name', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'   => ['label' => 'Type Name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'status' => ['label' => 'Status',    'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_payment_method' => [
            'table'      => 'tbl_payment_method',
            'primaryKey' => 'id',
            'title'      => 'Payment Method',
            'list'       => ['id', 'name', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'   => ['label' => 'Method Name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'status' => ['label' => 'Status',      'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_solar_rebate' => [
            'table'      => 'tbl_solar_rebate',
            'primaryKey' => 'id',
            'title'      => 'Rebate Type',
            'list'       => ['id', 'name', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'   => ['label' => 'Rebate Type', 'type' => 'text', 'rules' => 'required|max_length[150]'],
                'status' => ['label' => 'Status',      'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],

        'hp_solarvic_status' => [
            'table'      => 'tbl_solarvic_status',
            'primaryKey' => 'id',
            'title'      => 'SolarVIC Status',
            'list'       => ['id', 'name', 'status'],
            'option_label' => 'name',
            'fields'     => [
                'name'   => ['label' => 'Status Name', 'type' => 'text', 'rules' => 'required|max_length[150]'],
                'status' => ['label' => 'Status',      'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'rules' => 'required|in_list[0,1]'],
            ],
            'display_map' => ['status' => ['static' => ['1' => 'Active', '0' => 'Inactive']]],
            'permissions' => ['view' => 'heatpump.master.manage'],
        ],
    ];

    /**
     * Get a specific master definition.
     */
    public function get(string $key): ?array
    {
        return $this->masters[$key] ?? null;
    }
}
