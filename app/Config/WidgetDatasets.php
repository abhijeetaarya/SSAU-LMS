<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * WidgetDatasets
 *
 * Pre-defined datasets for the dashboard widget builder.
 * Each dataset defines the base table, joins, and allowed fields
 * so that admin users can create widgets without writing raw SQL.
 */
class WidgetDatasets extends BaseConfig
{
    public array $datasets = [

        // ─── Leads (basic) ───
        'leads' => [
            'title'       => 'Leads',
            'description' => 'All leads with basic info',
            'table'       => 'leads',
            'alias'       => 'l',
            'joins'       => [],
            'fields'      => [
                'l.id'                => ['label' => 'Lead ID',           'type' => 'number'],
                'l.ref_no'            => ['label' => 'Ref No',            'type' => 'text'],
                'l.first_name'        => ['label' => 'First Name',        'type' => 'text'],
                'l.last_name'         => ['label' => 'Last Name',         'type' => 'text'],
                'l.phone_no'          => ['label' => 'Phone',             'type' => 'text'],
                'l.mobile_no'         => ['label' => 'Mobile',            'type' => 'text'],
                'l.email'             => ['label' => 'Email',             'type' => 'text'],
                'l.address'           => ['label' => 'Address',           'type' => 'text'],
                'l.suburb'            => ['label' => 'Suburb',            'type' => 'text'],
                'l.state'             => ['label' => 'State',             'type' => 'enum', 'options' => ['VIC','NSW','QLD','SA','WA','TAS','ACT','NT']],
                'l.postcode'          => ['label' => 'Postcode',          'type' => 'text'],
                'l.lead_cat'          => ['label' => 'Lead Category',     'type' => 'text'],
                'l.feedback'          => ['label' => 'Feedback',          'type' => 'enum', 'options' => ['Open','Follow up','Close']],
                'l.output'            => ['label' => 'Output',            'type' => 'enum', 'options' => ['1','2']],
                'l.reason'            => ['label' => 'Reason ID',         'type' => 'number'],
                'l.lead_source'       => ['label' => 'Lead Source ID',    'type' => 'number'],
                'l.lead_sub_source'   => ['label' => 'Sub Source ID',     'type' => 'number'],
                'l.vendor_id'         => ['label' => 'Vendor ID',         'type' => 'number'],
                'l.rep_id'            => ['label' => 'Rep ID (Agent)',     'type' => 'number'],
                'l.sales_rep_id'      => ['label' => 'Sales Rep ID',      'type' => 'number'],
                'l.qc_status'         => ['label' => 'QC Status',         'type' => 'text'],
                'l.interaction_type'  => ['label' => 'Interaction Type',  'type' => 'text'],
                'l.interaction_date'  => ['label' => 'Interaction Date',  'type' => 'date'],
                'l.create_date'       => ['label' => 'Create Date',       'type' => 'date'],
                'l.created_at'        => ['label' => 'Created At',        'type' => 'date'],
                'l.is_active'         => ['label' => 'Active',            'type' => 'enum', 'options' => ['0','1']],
            ],
        ],

        // ─── Leads + Sales info ───
        'leads_sales' => [
            'title'       => 'Leads with Sales Info',
            'description' => 'Leads joined with sale lead details (quotation, install, etc.)',
            'table'       => 'leads',
            'alias'       => 'l',
            'joins'       => [
                ['table' => 'tbl_sale_lead', 'alias' => 'sl', 'on' => 'sl.lead_id = l.id', 'type' => 'LEFT'],
            ],
            'fields'      => [
                'l.id'                      => ['label' => 'Lead ID',              'type' => 'number'],
                'l.ref_no'                  => ['label' => 'Ref No',               'type' => 'text'],
                'l.first_name'              => ['label' => 'First Name',           'type' => 'text'],
                'l.last_name'               => ['label' => 'Last Name',            'type' => 'text'],
                'l.phone_no'                => ['label' => 'Phone',                'type' => 'text'],
                'l.email'                   => ['label' => 'Email',                'type' => 'text'],
                'l.address'                 => ['label' => 'Address',              'type' => 'text'],
                'l.suburb'                  => ['label' => 'Suburb',               'type' => 'text'],
                'l.state'                   => ['label' => 'State',                'type' => 'enum', 'options' => ['VIC','NSW','QLD','SA','WA','TAS','ACT','NT']],
                'l.postcode'                => ['label' => 'Postcode',             'type' => 'text'],
                'l.feedback'                => ['label' => 'Feedback',             'type' => 'enum', 'options' => ['Open','Follow up','Close']],
                'l.output'                  => ['label' => 'Output',               'type' => 'enum', 'options' => ['1','2']],
                'l.reason'                  => ['label' => 'Reason ID',            'type' => 'number'],
                'l.lead_source'             => ['label' => 'Lead Source ID',       'type' => 'number'],
                'l.vendor_id'               => ['label' => 'Vendor ID',            'type' => 'number'],
                'l.rep_id'                  => ['label' => 'Rep ID (Agent)',       'type' => 'number'],
                'l.sales_rep_id'            => ['label' => 'Sales Rep ID',         'type' => 'number'],
                'l.create_date'             => ['label' => 'Lead Create Date',     'type' => 'date'],
                'l.created_at'              => ['label' => 'Lead Created At',      'type' => 'date'],
                'sl.quotation_sent_on'      => ['label' => 'Quotation Sent On',    'type' => 'date'],
                'sl.quotation_approved'     => ['label' => 'Quotation Approved',   'type' => 'enum', 'options' => ['Yes','No','']],
                'sl.quotation_approved_date'=> ['label' => 'Quotation Approved Date','type' => 'date'],
                'sl.sale_date'              => ['label' => 'Sale Date',            'type' => 'date'],
                'sl.install_date'           => ['label' => 'Install Date',         'type' => 'date'],
                'sl.installed_date'         => ['label' => 'Installed Date',       'type' => 'date'],
                'sl.status'                 => ['label' => 'Sale Status',          'type' => 'text'],
                'sl.system_type'            => ['label' => 'System Type',          'type' => 'text'],
                'sl.install_state'          => ['label' => 'Install State',        'type' => 'enum', 'options' => ['VIC','NSW','QLD','SA','WA','TAS','ACT','NT']],
                'sl.meter_phase'            => ['label' => 'Meter Phase',          'type' => 'text'],
                'sl.rebate_applied'         => ['label' => 'Rebate Applied',       'type' => 'text'],
            ],
        ],

        // ─── Follow-ups ───
        'followups' => [
            'title'       => 'Follow-ups',
            'description' => 'Follow-up records joined with lead names',
            'table'       => 'tbl_follow_up',
            'alias'       => 'f',
            'joins'       => [
                ['table' => 'leads', 'alias' => 'l', 'on' => 'l.id = f.lead_id', 'type' => 'LEFT'],
            ],
            'fields'      => [
                'f.id'               => ['label' => 'Follow-up ID',     'type' => 'number'],
                'f.lead_id'          => ['label' => 'Lead ID',          'type' => 'number'],
                'l.first_name'       => ['label' => 'First Name',       'type' => 'text'],
                'l.last_name'        => ['label' => 'Last Name',        'type' => 'text'],
                'f.follow_status'    => ['label' => 'Status',           'type' => 'enum', 'options' => ['Appointment','Follow up','Close']],
                'f.contact_result'   => ['label' => 'Contact Result',   'type' => 'text'],
                'f.priority'         => ['label' => 'Priority',         'type' => 'text'],
                'f.interaction_at'   => ['label' => 'Interaction At',   'type' => 'date'],
                'f.next_action_date' => ['label' => 'Next Action Date', 'type' => 'date'],
                'f.output'           => ['label' => 'Output',           'type' => 'text'],
                'f.remarks'          => ['label' => 'Remarks',          'type' => 'text'],
                'f.added_on'         => ['label' => 'Added On',         'type' => 'date'],
                'f.is_latest'        => ['label' => 'Is Latest',        'type' => 'enum', 'options' => ['0','1']],
            ],
        ],

        // ─── Vendors ───
        'vendors' => [
            'title'       => 'Vendors',
            'description' => 'Vendor list',
            'table'       => 'vendor',
            'alias'       => 'v',
            'joins'       => [],
            'fields'      => [
                'v.id'         => ['label' => 'Vendor ID',   'type' => 'number'],
                'v.name'       => ['label' => 'Vendor Name', 'type' => 'text'],
                'v.city'       => ['label' => 'City',        'type' => 'text'],
                'v.lead_type'  => ['label' => 'Lead Type',   'type' => 'text'],
                'v.status'     => ['label' => 'Status',      'type' => 'enum', 'options' => ['active','inactive']],
                'v.created_at' => ['label' => 'Created At',  'type' => 'date'],
            ],
        ],

        // ─── Users ───
        'users' => [
            'title'       => 'Users',
            'description' => 'System users',
            'table'       => 'users',
            'alias'       => 'u',
            'joins'       => [],
            'fields'      => [
                'u.id'           => ['label' => 'User ID',    'type' => 'number'],
                'u.first_name'   => ['label' => 'First Name', 'type' => 'text'],
                'u.last_name'    => ['label' => 'Last Name',  'type' => 'text'],
                'u.alias_name'   => ['label' => 'Alias',      'type' => 'text'],
                'u.phone_no'     => ['label' => 'Phone',      'type' => 'text'],
                'u.username'     => ['label' => 'Email',      'type' => 'text'],
                'u.vendor_id'    => ['label' => 'Vendor ID',  'type' => 'number'],
                'u.active'       => ['label' => 'Active',     'type' => 'enum', 'options' => ['0','1']],
                'u.created_at'   => ['label' => 'Created At', 'type' => 'date'],
            ],
        ],
    ];

    /**
     * Operator choices by field type.
     */
    public array $operatorsByType = [
        'number' => ['=', '!=', '>', '>=', '<', '<=', 'IN', 'BETWEEN'],
        'text'   => ['=', '!=', 'LIKE', 'NOT LIKE', 'IN'],
        'date'   => ['=', '!=', '>', '>=', '<', '<=', 'BETWEEN'],
        'enum'   => ['=', '!=', 'IN'],
    ];

    public function get(string $key): ?array
    {
        return $this->datasets[$key] ?? null;
    }

    public function all(): array
    {
        return $this->datasets;
    }
}
