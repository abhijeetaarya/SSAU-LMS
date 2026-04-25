<?php

namespace Modules\Report\Config;

class ReportMeta
{
    public const TABLES = [
        'leads' => [
            'label'       => 'Customers / Leads',
            'description' => 'Customer contact details, addresses, and lead information',
            'alias'       => 'l',
            'category'    => 'Core',
        ],
        'tbl_sale_lead' => [
            'label'       => 'Sales Details',
            'description' => 'Quotation, installation, system info, and sales rep assignment',
            'alias'       => 'sl',
            'category'    => 'Sales',
        ],
        'tbl_lead_product_detail' => [
            'label'       => 'Lead Products',
            'description' => 'Products (panels, inverters, batteries) assigned to each lead',
            'alias'       => 'lp',
            'category'    => 'Sales',
        ],
        'tbl_lead_system_detail' => [
            'label'       => 'System & Pricing',
            'description' => 'System design, STC calculations, costs, and finance details',
            'alias'       => 'lsd',
            'category'    => 'Sales',
        ],
        'tbl_lead_cost_detail' => [
            'label'       => 'Additional Costs',
            'description' => 'Extra costs or charges applied to a lead',
            'alias'       => 'lcd',
            'category'    => 'Sales',
        ],
        'tbl_lead_deposit_detail' => [
            'label'       => 'Payment Records',
            'description' => 'Customer deposits and payment history',
            'alias'       => 'ldd',
            'category'    => 'Finance',
        ],
        'tbl_lead_applied_rebate' => [
            'label'       => 'Applied Rebates',
            'description' => 'Government rebates applied to each lead',
            'alias'       => 'lar',
            'category'    => 'Finance',
        ],
        'tbl_lead_stc_detail' => [
            'label'       => 'STC Details',
            'description' => 'STC (Small-scale Technology Certificate) submissions and payments',
            'alias'       => 'lstc',
            'category'    => 'Finance',
        ],
        'tbl_invoice' => [
            'label'       => 'Invoices',
            'description' => 'Invoices issued for plumber/electrician work',
            'alias'       => 'inv',
            'category'    => 'Finance',
        ],
        'tbl_invoice_payment' => [
            'label'       => 'Invoice Payments',
            'description' => 'Payments received against invoices',
            'alias'       => 'ip',
            'category'    => 'Finance',
        ],
        'quotation' => [
            'label'       => 'Quotations',
            'description' => 'Customer quotations with pricing, approval status, and tracking',
            'alias'       => 'q',
            'category'    => 'Sales',
        ],
        'tbl_follow_up' => [
            'label'       => 'Follow-Ups',
            'description' => 'Sales follow-up activities and scheduled callbacks',
            'alias'       => 'fu',
            'category'    => 'Follow-ups',
        ],
        'tbl_boi_follow_up' => [
            'label'       => 'BOI Follow-Ups',
            'description' => 'Back-office follow-up reminders',
            'alias'       => 'bfu',
            'category'    => 'Follow-ups',
        ],
        'tbl_complaint_tickets' => [
            'label'       => 'Complaint Tickets',
            'description' => 'Customer complaint and support tickets',
            'alias'       => 'ct',
            'category'    => 'Support',
        ],
        'tbl_lead_remarks' => [
            'label'       => 'Lead Remarks / Notes',
            'description' => 'Internal notes and timeline entries for each lead',
            'alias'       => 'lr',
            'category'    => 'Support',
        ],
        'tbl_attention' => [
            'label'       => 'Attention Requests',
            'description' => 'Internal attention flags raised for a lead',
            'alias'       => 'att',
            'category'    => 'Support',
        ],
        'tbl_lead_tasks' => [
            'label'       => 'Lead Tasks',
            'description' => 'Task checklist items assigned to each lead',
            'alias'       => 'lt',
            'category'    => 'Support',
        ],
        'tbl_case_status' => [
            'label'       => 'Case Statuses',
            'description' => 'Master list of case/lead status values',
            'alias'       => 'cs',
            'category'    => 'Master Data',
        ],
        'tbl_lead_source' => [
            'label'       => 'Lead Sources',
            'description' => 'Where leads originate from (e.g. website, referral)',
            'alias'       => 'ls',
            'category'    => 'Master Data',
        ],
        'tbl_lead_sub_source' => [
            'label'       => 'Lead Sub-Sources',
            'description' => 'Detailed sub-categories within each lead source',
            'alias'       => 'lss',
            'category'    => 'Master Data',
        ],
        'vendor' => [
            'label'       => 'Vendors / Branches',
            'description' => 'Company branches or vendor entities',
            'alias'       => 'v',
            'category'    => 'Master Data',
        ],
        'users_list' => [
            'label'       => 'Users / Staff',
            'description' => 'System users (sales reps, admins, managers)',
            'alias'       => 'u',
            'category'    => 'Master Data',
        ],
        'tbl_installer' => [
            'label'       => 'Installers',
            'description' => 'Accredited solar installers and electricians',
            'alias'       => 'ins',
            'category'    => 'Master Data',
        ],
    ];

    public const RELATIONSHIPS = [
        'tbl_sale_lead'           => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_deposit_detail' => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_product_detail' => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_system_detail'  => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_cost_detail'    => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_applied_rebate' => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_stc_detail'     => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_remarks'        => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_follow_up'           => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_boi_follow_up'       => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_complaint_tickets'   => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_tasks'          => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_attention'           => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_invoice'             => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_invoice_payment'     => ['join' => 'LEFT', 'on_target' => 'iid',     'on_base_col' => 'id',      'base' => 'tbl_invoice'],
        'quotation'               => ['join' => 'LEFT', 'on_target' => 'lead_id', 'on_base_col' => 'id',      'base' => 'leads'],
        'tbl_lead_sub_source'     => ['join' => 'LEFT', 'on_target' => 'lead_source_id', 'on_base_col' => 'id', 'base' => 'tbl_lead_source'],
        'vendor'                  => ['join' => 'LEFT', 'on_target' => 'id',      'on_base_col' => 'vendor_id', 'base' => 'leads'],
        'users_list'              => ['join' => 'LEFT', 'on_target' => 'id',      'on_base_col' => 'sales_rep_id', 'base' => 'leads'],
        'tbl_installer'           => ['join' => 'LEFT', 'on_target' => 'id',      'on_base_col' => 'installer_id', 'base' => 'tbl_sale_lead'],
    ];

    public const SCOPE_FIELDS = [
        'leads'         => 'sales_rep_id',
        'tbl_sale_lead' => 'sales_rep_id',
    ];

    public const COLUMNS = [
        'leads' => [
            'id'                 => ['label' => 'Lead ID',              'description' => 'Unique lead identifier'],
            'ref_no'             => ['label' => 'Reference No',         'description' => 'Lead reference number'],
            'first_name'         => ['label' => 'First Name',           'description' => 'Customer first name'],
            'last_name'          => ['label' => 'Last Name',            'description' => 'Customer last name'],
            'phone_no'           => ['label' => 'Phone',               'description' => 'Primary phone number'],
            'mobile_no'          => ['label' => 'Mobile',              'description' => 'Mobile phone number'],
            'email'              => ['label' => 'Email',               'description' => 'Email address'],
            'address'            => ['label' => 'Address',             'description' => 'Street address'],
            'suburb'             => ['label' => 'Suburb',              'description' => 'Suburb / locality'],
            'state'              => ['label' => 'State',               'description' => 'State or territory',            'filterable' => true],
            'postcode'           => ['label' => 'Postcode',            'description' => 'Postal code'],
            'lead_source'        => ['label' => 'Lead Source',         'description' => 'Where the lead came from',      'filterable' => true],
            'lead_cat'           => ['label' => 'Lead Category',       'description' => 'Category of the lead',          'filterable' => true],
            'business_type'      => ['label' => 'Business Type',       'description' => 'Residential or commercial',     'filterable' => true],
            'interaction_type'   => ['label' => 'Interaction Type',    'description' => 'How the customer was contacted', 'filterable' => true],
            'interaction_date'   => ['label' => 'Interaction Date',    'description' => 'Date of last interaction',      'format' => 'date'],
            'interaction_time'   => ['label' => 'Interaction Time',    'description' => 'Time of last interaction'],
            'feedback'           => ['label' => 'Feedback',            'description' => 'Customer feedback notes'],
            'output'             => ['label' => 'Output',              'description' => 'Outcome of interaction',        'filterable' => true],
            'reason'             => ['label' => 'Reason',              'description' => 'Reason for status / outcome'],
            'case_status'        => ['label' => 'Case Status',         'description' => 'Current case status',           'filterable' => true],
            'current_status'     => ['label' => 'Current Status',      'description' => 'Latest pipeline status',        'filterable' => true],
            'sale_date'          => ['label' => 'Sale Date',           'description' => 'Date the sale was made',        'format' => 'date'],
            'approved_by_customer' => ['label' => 'Customer Approved', 'description' => 'Whether customer approved'],
            'approved_on'        => ['label' => 'Approved On',         'description' => 'Date customer approved',        'format' => 'date'],
            'quotation_sent_on'  => ['label' => 'Quotation Sent On',   'description' => 'Date quotation was sent',       'format' => 'date'],
            'vendor_id'          => ['label' => 'Vendor ID',           'description' => 'Branch / vendor assignment'],
            'rep_id'             => ['label' => 'Rep ID',              'description' => 'Representative who owns this lead'],
            'sales_rep_id'       => ['label' => 'Sales Rep ID',        'description' => 'Assigned sales representative'],
            'quantity'           => ['label' => 'Quantity',            'description' => 'Number of units',               'format' => 'number'],
            'total_due'          => ['label' => 'Total Due',           'description' => 'Total amount due',              'format' => 'currency'],
            'solar_vic_rebate'   => ['label' => 'Solar Vic Rebate',    'description' => 'Solar Victoria rebate amount',  'format' => 'currency'],
            'financed_amt'       => ['label' => 'Financed Amount',     'description' => 'Amount under finance',          'format' => 'currency'],
            'finance_applied'    => ['label' => 'Finance Applied',     'description' => 'Whether finance was applied',   'filterable' => true],
            'total_stc_amount'   => ['label' => 'Total STC Amount',    'description' => 'Total STC value',               'format' => 'currency'],
            'total_veec_amount'  => ['label' => 'Total VEEC Amount',   'description' => 'Total VEEC value',              'format' => 'currency'],
            'rebate_applied'     => ['label' => 'Rebate Applied',      'description' => 'Whether rebate was applied',    'filterable' => true],
            'rebate_expiry_date' => ['label' => 'Rebate Expiry',       'description' => 'Date rebate expires',           'format' => 'date'],
            'solarvic_status'    => ['label' => 'Solar Vic Status',    'description' => 'Solar Victoria application status', 'filterable' => true],
            'plumber'            => ['label' => 'Plumber',             'description' => 'Assigned plumber'],
            'electrician'        => ['label' => 'Electrician',         'description' => 'Assigned electrician'],
            'plumber_install_date'      => ['label' => 'Plumber Install Date',      'description' => 'Plumber installation date',      'format' => 'date'],
            'electrician_install_date'  => ['label' => 'Electrician Install Date',  'description' => 'Electrician installation date',  'format' => 'date'],
            'create_date'        => ['label' => 'Created Date',        'description' => 'When the lead was created',     'format' => 'date'],
            'created_by'         => ['label' => 'Created By',          'description' => 'User who created the lead'],
            'updated_at'         => ['label' => 'Last Updated',        'description' => 'Last modification date',        'format' => 'date'],
        ],

        'tbl_sale_lead' => [
            'id'                   => ['label' => 'Sale Record ID',      'description' => 'Unique sale record identifier'],
            'lead_id'              => ['label' => 'Lead ID',             'description' => 'Associated lead'],
            'selected_system'      => ['label' => 'Selected System',     'description' => 'System option chosen by customer'],
            'quotation_no'         => ['label' => 'Quotation No',        'description' => 'Quotation reference number'],
            'quotation_sent_on'    => ['label' => 'Quotation Sent',      'description' => 'Date quotation was sent',      'format' => 'date'],
            'quotation_approved'   => ['label' => 'Quotation Approved',  'description' => 'Whether quotation was approved', 'filterable' => true],
            'quotation_status'     => ['label' => 'Quotation Status',    'description' => 'Current quotation status',     'filterable' => true],
            'quotation_first_viewed_at' => ['label' => 'First Viewed',   'description' => 'When customer first viewed the quote', 'format' => 'date'],
            'quotation_view_count' => ['label' => 'View Count',          'description' => 'Times quotation was viewed',   'format' => 'number'],
            'install_address'      => ['label' => 'Install Address',     'description' => 'Installation street address'],
            'install_suburb'       => ['label' => 'Install Suburb',      'description' => 'Installation suburb'],
            'install_state'        => ['label' => 'Install State',       'description' => 'Installation state',           'filterable' => true],
            'install_postcode'     => ['label' => 'Install Postcode',    'description' => 'Installation postcode'],
            'system_type'          => ['label' => 'System Type',         'description' => 'Type of solar system',         'filterable' => true],
            'business_name'        => ['label' => 'Business Name',       'description' => 'Customer business name'],
            'business_type'        => ['label' => 'Business Type',       'description' => 'Residential or commercial',    'filterable' => true],
            'abn'                  => ['label' => 'ABN',                 'description' => 'Australian Business Number'],
            'rebate_applied'       => ['label' => 'Rebate Applied',      'description' => 'Whether rebate was applied',   'filterable' => true],
            'solar_rebate'         => ['label' => 'Solar Rebate',        'description' => 'Solar rebate amount',          'format' => 'currency'],
            'solar_vic_id'         => ['label' => 'Solar Vic ID',        'description' => 'Solar Victoria application ID'],
            'solarvic_status'      => ['label' => 'Solar Vic Status',    'description' => 'Solar Victoria status',        'filterable' => true],
            'is_existing_system'   => ['label' => 'Has Existing System', 'description' => 'Whether site has existing solar', 'filterable' => true],
            'existing_system_size' => ['label' => 'Existing System Size', 'description' => 'Existing system size (kW)',  'format' => 'number'],
            'meter_no'             => ['label' => 'Meter Number',        'description' => 'Electricity meter number'],
            'nmi_no'               => ['label' => 'NMI Number',          'description' => 'National Meter Identifier'],
            'meter_phase'          => ['label' => 'Meter Phase',         'description' => 'Single or three phase',        'filterable' => true],
            'ele_retailer'         => ['label' => 'Electricity Retailer', 'description' => 'Current electricity retailer', 'filterable' => true],
            'ele_distributor'      => ['label' => 'Electricity Distributor', 'description' => 'Network distributor',      'filterable' => true],
            'pre_approval_applied' => ['label' => 'Pre-Approval Applied', 'description' => 'Whether pre-approval was applied', 'filterable' => true],
            'pre_approval_no'      => ['label' => 'Pre-Approval No',     'description' => 'Pre-approval reference number'],
            'sale_date'            => ['label' => 'Sale Date',           'description' => 'Date the sale was confirmed',  'format' => 'date'],
            'paper_work_date'      => ['label' => 'Paperwork Date',      'description' => 'Date paperwork was received',  'format' => 'date'],
            'welcome_call_date'    => ['label' => 'Welcome Call Date',   'description' => 'Date of welcome call',         'format' => 'date'],
            'scheduled_install_date' => ['label' => 'Scheduled Install', 'description' => 'Planned installation date',   'format' => 'date'],
            'install_date'         => ['label' => 'Install Date',        'description' => 'Actual installation date',     'format' => 'date'],
            'installed_date'       => ['label' => 'Installed Date',      'description' => 'Date marked as installed',     'format' => 'date'],
            'installer_id'         => ['label' => 'Installer ID',        'description' => 'Assigned installer'],
            'electrician_id'       => ['label' => 'Electrician ID',      'description' => 'Assigned electrician'],
            'status'               => ['label' => 'Lead Status',         'description' => 'Current sales pipeline stage', 'filterable' => true],
            'installation_type'    => ['label' => 'Installation Type',   'description' => 'Type of installation',         'filterable' => true],
            'connection_type'      => ['label' => 'Connection Type',     'description' => 'Grid connection type',         'filterable' => true],
            'green_deal_ref'       => ['label' => 'Green Deal Ref',      'description' => 'Green deal reference number'],
            'grid_applied_date'    => ['label' => 'Grid Applied Date',   'description' => 'Date grid connection applied', 'format' => 'date'],
            'grid_completed_date'  => ['label' => 'Grid Completed Date', 'description' => 'Date grid connection completed', 'format' => 'date'],
        ],

        'tbl_lead_deposit_detail' => [
            'id'               => ['label' => 'Payment ID',       'description' => 'Unique payment identifier'],
            'lead_id'          => ['label' => 'Lead ID',          'description' => 'Associated lead'],
            'receipt_no'       => ['label' => 'Receipt No',       'description' => 'Payment receipt number'],
            'payment_type'     => ['label' => 'Payment Type',     'description' => 'Type of payment',             'filterable' => true],
            'payment_amount'   => ['label' => 'Payment Amount',   'description' => 'Amount paid',                 'format' => 'currency'],
            'fee'              => ['label' => 'Fee',              'description' => 'Processing fee',              'format' => 'currency'],
            'payment_method'   => ['label' => 'Payment Method',   'description' => 'How payment was made',        'filterable' => true],
            'payment_date'     => ['label' => 'Payment Date',     'description' => 'Date payment was received',   'format' => 'date'],
            'next_payment_date' => ['label' => 'Next Payment Due', 'description' => 'Date of next payment',       'format' => 'date'],
            'payment_evidence' => ['label' => 'Payment Evidence',  'description' => 'Uploaded proof of payment'],
            'added_by'         => ['label' => 'Added By',          'description' => 'User who recorded the payment'],
            'added_on'         => ['label' => 'Added On',          'description' => 'Date payment was recorded',  'format' => 'date'],
        ],

        'tbl_lead_product_detail' => [
            'id'                  => ['label' => 'Product Record ID', 'description' => 'Unique product record ID'],
            'lead_id'             => ['label' => 'Lead ID',           'description' => 'Associated lead'],
            'sid'                 => ['label' => 'System No',         'description' => 'System option number'],
            'pid'                 => ['label' => 'Product Type ID',   'description' => 'Product category ID'],
            'pbid'                => ['label' => 'Brand ID',          'description' => 'Product brand ID'],
            'psid'                => ['label' => 'Size ID',           'description' => 'Product size ID'],
            'pmid'                => ['label' => 'Model ID',          'description' => 'Product model ID'],
            'product_no'          => ['label' => 'Quantity',          'description' => 'Number of units',          'format' => 'number'],
            'system_size'         => ['label' => 'System Size',       'description' => 'Total system size',        'format' => 'number'],
            'post_install_product' => ['label' => 'Post-Install Product', 'description' => 'Whether this is a post-install product'],
            'created_at'          => ['label' => 'Created Date',      'description' => 'When product was added',   'format' => 'date'],
        ],

        'tbl_lead_system_detail' => [
            'id'                        => ['label' => 'System Detail ID',      'description' => 'Unique record ID'],
            'lead_id'                   => ['label' => 'Lead ID',               'description' => 'Associated lead'],
            'sid'                       => ['label' => 'System No',             'description' => 'System option number'],
            'no_stc'                    => ['label' => 'No. of STCs',           'description' => 'Number of STCs',            'format' => 'number'],
            'stc_rate'                  => ['label' => 'STC Rate',              'description' => 'Rate per STC',              'format' => 'currency'],
            'stc_price'                 => ['label' => 'STC Value',             'description' => 'Total STC value',           'format' => 'currency'],
            'no_battery_stc'            => ['label' => 'Battery STCs',          'description' => 'STCs for battery',          'format' => 'number'],
            'battery_stc_rate'          => ['label' => 'Battery STC Rate',      'description' => 'Rate per battery STC',      'format' => 'currency'],
            'battery_stc_price'         => ['label' => 'Battery STC Value',     'description' => 'Total battery STC value',   'format' => 'currency'],
            'total_inc_gst_cost'        => ['label' => 'Total Inc GST',         'description' => 'Total cost including GST',  'format' => 'currency'],
            'total_gst_cost'            => ['label' => 'GST Amount',            'description' => 'GST component',             'format' => 'currency'],
            'pocket_cost'               => ['label' => 'Out of Pocket',         'description' => 'Customer out-of-pocket cost', 'format' => 'currency'],
            'charged_to_customer'       => ['label' => 'Charged to Customer',   'description' => 'Amount charged to customer', 'format' => 'currency'],
            'initial_deposit_required'  => ['label' => 'Deposit Required',      'description' => 'Whether deposit is required'],
            'initial_deposit_amount'    => ['label' => 'Deposit Amount',         'description' => 'Required deposit amount',  'format' => 'currency'],
            'finance_applied'           => ['label' => 'Finance Applied',       'description' => 'Whether finance was applied', 'filterable' => true],
            'finance_company'           => ['label' => 'Finance Company',       'description' => 'Finance provider name',     'filterable' => true],
            'financed_amount'           => ['label' => 'Financed Amount',       'description' => 'Amount financed',           'format' => 'currency'],
            'finance_fee'               => ['label' => 'Finance Fee',           'description' => 'Finance processing fee',    'format' => 'currency'],
            'finance_installment_amount' => ['label' => 'Instalment Amount',    'description' => 'Monthly instalment amount', 'format' => 'currency'],
            'finance_period'            => ['label' => 'Finance Period',        'description' => 'Finance repayment period'],
            'finance_term'              => ['label' => 'Finance Term',          'description' => 'Finance term in months',    'format' => 'number'],
        ],

        'tbl_lead_cost_detail' => [
            'id'                  => ['label' => 'Cost Record ID',    'description' => 'Unique cost record ID'],
            'lead_id'             => ['label' => 'Lead ID',           'description' => 'Associated lead'],
            'sid'                 => ['label' => 'System No',         'description' => 'System option number'],
            'before_sale'         => ['label' => 'Before Sale',       'description' => 'Whether cost was before sale', 'filterable' => true],
            'type'                => ['label' => 'Cost Type',         'description' => 'Type of cost',                'filterable' => true],
            'reason'              => ['label' => 'Reason',            'description' => 'Reason for the cost'],
            'charged_to_customer' => ['label' => 'Charged to Customer', 'description' => 'Whether charged to customer', 'filterable' => true],
            'cost_inc_gst'        => ['label' => 'Cost Inc GST',      'description' => 'Cost amount including GST',   'format' => 'currency'],
            'last_updated_on'     => ['label' => 'Last Updated',      'description' => 'Date of last update',         'format' => 'date'],
        ],

        'tbl_lead_applied_rebate' => [
            'id'            => ['label' => 'Rebate Record ID', 'description' => 'Unique rebate record ID'],
            'lead_id'       => ['label' => 'Lead ID',          'description' => 'Associated lead'],
            'sid'           => ['label' => 'System No',        'description' => 'System option number'],
            'rebate_type'   => ['label' => 'Rebate Type',      'description' => 'Type of rebate applied',     'filterable' => true],
            'rebate_amount' => ['label' => 'Rebate Amount',    'description' => 'Rebate value',               'format' => 'currency'],
            'added_by'      => ['label' => 'Added By',         'description' => 'User who added the rebate'],
            'added_on'      => ['label' => 'Added On',         'description' => 'Date rebate was recorded',   'format' => 'date'],
        ],

        'tbl_lead_stc_detail' => [
            'id'                => ['label' => 'STC Record ID',      'description' => 'Unique STC record ID'],
            'lead_id'           => ['label' => 'Lead ID',            'description' => 'Associated lead'],
            'stc_type'          => ['label' => 'STC Type',           'description' => 'Type of STC',              'filterable' => true],
            'submitted_to'      => ['label' => 'Submitted To',       'description' => 'Where STCs were submitted', 'filterable' => true],
            'customer_type'     => ['label' => 'Customer Type',      'description' => 'Type of customer',         'filterable' => true],
            'submitted_date'    => ['label' => 'Submitted Date',     'description' => 'Date STCs were submitted', 'format' => 'date'],
            'no_of_stc'         => ['label' => 'No. of STCs',        'description' => 'Number of STCs submitted', 'format' => 'number'],
            'todays_stc_price'  => ['label' => "Today's STC Price",  'description' => 'STC spot price on submission', 'format' => 'currency'],
            'stc_price_we_get'  => ['label' => 'STC Price We Get',   'description' => 'Actual STC sale price',    'format' => 'currency'],
            'gst'               => ['label' => 'GST',                'description' => 'GST on STC sale',          'format' => 'currency'],
            'expected_price'    => ['label' => 'Expected Revenue',   'description' => 'Expected STC revenue',     'format' => 'currency'],
            'pvd_number'        => ['label' => 'PVD Number',         'description' => 'PVD reference number'],
            'stc_sold_date'     => ['label' => 'STC Sold Date',      'description' => 'Date STCs were sold',      'format' => 'date'],
            'received_date'     => ['label' => 'Payment Received',   'description' => 'Date payment received',    'format' => 'date'],
            'amount'            => ['label' => 'Amount',             'description' => 'Payment amount',           'format' => 'currency'],
            'total_amount'      => ['label' => 'Total Amount',       'description' => 'Total including GST',      'format' => 'currency'],
            'created_at'        => ['label' => 'Created Date',       'description' => 'Record creation date',     'format' => 'date'],
        ],

        'tbl_follow_up' => [
            'id'               => ['label' => 'Follow-Up ID',     'description' => 'Unique follow-up ID'],
            'lead_id'          => ['label' => 'Lead ID',           'description' => 'Associated lead'],
            'follow_status'    => ['label' => 'Status',            'description' => 'Open or Closed',            'filterable' => true],
            'contact_result'   => ['label' => 'Contact Result',    'description' => 'Outcome of contact attempt', 'filterable' => true],
            'priority'         => ['label' => 'Priority',          'description' => 'Follow-up priority level',  'filterable' => true],
            'interaction_at'   => ['label' => 'Interaction Date',  'description' => 'Date of interaction',       'format' => 'date'],
            'next_action_date' => ['label' => 'Next Action Date',  'description' => 'Scheduled next action',     'format' => 'date'],
            'next_action_time' => ['label' => 'Next Action Time',  'description' => 'Scheduled next action time'],
            'output'           => ['label' => 'Output',            'description' => 'Follow-up outcome',         'filterable' => true],
            'reason'           => ['label' => 'Reason',            'description' => 'Reason for follow-up'],
            'remarks'          => ['label' => 'Remarks',           'description' => 'Follow-up notes'],
            'added_by'         => ['label' => 'Added By',          'description' => 'User who created this'],
            'added_on'         => ['label' => 'Added On',          'description' => 'Date follow-up was created', 'format' => 'date'],
            'is_latest'        => ['label' => 'Is Latest',         'description' => 'Whether this is the latest follow-up'],
            'closed_on'        => ['label' => 'Closed On',         'description' => 'Date follow-up was closed', 'format' => 'date'],
        ],

        'tbl_boi_follow_up' => [
            'id'             => ['label' => 'Follow-Up ID',    'description' => 'Unique BOI follow-up ID'],
            'lead_id'        => ['label' => 'Lead ID',         'description' => 'Associated lead'],
            'reminder_date'  => ['label' => 'Reminder Date',   'description' => 'Date set for reminder',     'format' => 'date'],
            'remarks'        => ['label' => 'Remarks',         'description' => 'Follow-up notes'],
            'follow_by'      => ['label' => 'Follow-Up By',    'description' => 'User assigned to follow up'],
            'created_at'     => ['label' => 'Created Date',    'description' => 'When follow-up was created', 'format' => 'date'],
        ],

        'tbl_complaint_tickets' => [
            'id'                => ['label' => 'Ticket ID',         'description' => 'Unique ticket ID'],
            'lead_id'           => ['label' => 'Lead ID',           'description' => 'Associated lead'],
            'ticket_no'         => ['label' => 'Ticket No',         'description' => 'Ticket reference number'],
            'type'              => ['label' => 'Ticket Type',       'description' => 'Type of ticket',           'filterable' => true],
            'priority'          => ['label' => 'Priority',          'description' => 'Ticket priority level',    'filterable' => true],
            'status_id'         => ['label' => 'Status',            'description' => 'Current ticket status',    'filterable' => true],
            'owner'             => ['label' => 'Owner',             'description' => 'Ticket owner'],
            'assigned_to'       => ['label' => 'Assigned To',       'description' => 'User assigned to resolve'],
            'assigned_role'     => ['label' => 'Assigned Role',     'description' => 'Role assigned to',         'filterable' => true],
            'remarks'           => ['label' => 'Remarks',           'description' => 'Ticket notes'],
            'resolution_date'   => ['label' => 'Resolution Date',   'description' => 'Date ticket was resolved', 'format' => 'date'],
            'followup_date'     => ['label' => 'Follow-Up Date',    'description' => 'Next follow-up date',      'format' => 'date'],
            'closing_date'      => ['label' => 'Closing Date',      'description' => 'Date ticket was closed',   'format' => 'date'],
            'close_reason'      => ['label' => 'Close Reason',      'description' => 'Reason for closing'],
            'is_active'         => ['label' => 'Is Active',         'description' => 'Whether ticket is active', 'filterable' => true],
            'tags'              => ['label' => 'Tags',              'description' => 'Ticket tags / labels'],
            'added_by'          => ['label' => 'Created By',        'description' => 'User who created the ticket'],
            'added_on'          => ['label' => 'Created Date',      'description' => 'When ticket was created',  'format' => 'date'],
            'updated_at'        => ['label' => 'Last Updated',      'description' => 'Last modification date',   'format' => 'date'],
        ],

        'tbl_lead_remarks' => [
            'id'       => ['label' => 'Remark ID',    'description' => 'Unique remark ID'],
            'lead_id'  => ['label' => 'Lead ID',      'description' => 'Associated lead'],
            'type'     => ['label' => 'Type',         'description' => 'Type of remark',           'filterable' => true],
            'remarks'  => ['label' => 'Remark Text',  'description' => 'The actual remark content'],
            'added_by' => ['label' => 'Added By',     'description' => 'User who posted the remark'],
            'added_on' => ['label' => 'Added On',     'description' => 'Date remark was posted',   'format' => 'date'],
        ],

        'tbl_attention' => [
            'id'           => ['label' => 'Attention ID',   'description' => 'Unique attention request ID'],
            'lead_id'      => ['label' => 'Lead ID',        'description' => 'Associated lead'],
            'requested_by' => ['label' => 'Requested By',   'description' => 'User who raised the flag'],
            'requested_to' => ['label' => 'Requested To',   'description' => 'User asked to review'],
            'title'        => ['label' => 'Title',          'description' => 'Attention request title'],
            'description'  => ['label' => 'Description',    'description' => 'Details of the request'],
            'is_active'    => ['label' => 'Is Active',      'description' => 'Whether request is still active', 'filterable' => true],
            'created_at'   => ['label' => 'Created Date',   'description' => 'When request was created',        'format' => 'date'],
        ],

        'tbl_lead_tasks' => [
            'id'           => ['label' => 'Task Record ID',  'description' => 'Unique task record ID'],
            'lead_id'      => ['label' => 'Lead ID',         'description' => 'Associated lead'],
            'task_id'      => ['label' => 'Task ID',         'description' => 'Task definition ID'],
            'is_completed' => ['label' => 'Completed',       'description' => 'Whether task is done',    'filterable' => true],
            'completed_by' => ['label' => 'Completed By',    'description' => 'User who completed it'],
            'completed_at' => ['label' => 'Completed Date',  'description' => 'When task was completed', 'format' => 'date'],
            'created_at'   => ['label' => 'Created Date',    'description' => 'When task was assigned',  'format' => 'date'],
        ],

        'tbl_invoice' => [
            'id'             => ['label' => 'Invoice ID',      'description' => 'Unique invoice ID'],
            'lead_id'        => ['label' => 'Lead ID',         'description' => 'Associated lead'],
            'invoice_type'   => ['label' => 'Invoice Type',    'description' => 'Type of invoice',           'filterable' => true],
            'plumber_id'     => ['label' => 'Plumber ID',      'description' => 'Associated plumber'],
            'electrician_id' => ['label' => 'Electrician ID',  'description' => 'Associated electrician'],
            'invoice_no'     => ['label' => 'Invoice No',      'description' => 'Invoice reference number'],
            'invoice_amount' => ['label' => 'Invoice Amount',  'description' => 'Net invoice amount',       'format' => 'currency'],
            'gst_amount'     => ['label' => 'GST Amount',      'description' => 'GST on invoice',           'format' => 'currency'],
            'amount_inc_gst' => ['label' => 'Amount Inc GST',  'description' => 'Total including GST',      'format' => 'currency'],
            'invoice_date'   => ['label' => 'Invoice Date',    'description' => 'Date invoice was issued',  'format' => 'date'],
            'due_date'       => ['label' => 'Due Date',        'description' => 'Payment due date',         'format' => 'date'],
            'status'         => ['label' => 'Status',          'description' => 'Invoice payment status',   'filterable' => true],
            'is_verified'    => ['label' => 'Verified',        'description' => 'Whether invoice is verified', 'filterable' => true],
            'remarks'        => ['label' => 'Remarks',         'description' => 'Invoice notes'],
            'created_at'     => ['label' => 'Created Date',    'description' => 'When invoice was created', 'format' => 'date'],
        ],

        'tbl_invoice_payment' => [
            'id'             => ['label' => 'Payment ID',      'description' => 'Unique payment ID'],
            'iid'            => ['label' => 'Invoice ID',      'description' => 'Associated invoice'],
            'paid_amount'    => ['label' => 'Paid Amount',     'description' => 'Amount paid',              'format' => 'currency'],
            'payment_date'   => ['label' => 'Payment Date',    'description' => 'Date payment was made',    'format' => 'date'],
            'payment_method' => ['label' => 'Payment Method',  'description' => 'How payment was made',     'filterable' => true],
            'reference_no'   => ['label' => 'Reference No',    'description' => 'Payment reference number'],
            'added_by'       => ['label' => 'Added By',        'description' => 'User who recorded payment'],
            'created_at'     => ['label' => 'Created Date',    'description' => 'When payment was recorded', 'format' => 'date'],
        ],

        'quotation' => [
            'id'                => ['label' => 'Quotation ID',      'description' => 'Unique quotation ID'],
            'lead_id'           => ['label' => 'Lead ID',           'description' => 'Associated lead'],
            'quotation_no'      => ['label' => 'Quotation No',      'description' => 'Quotation reference number'],
            'version'           => ['label' => 'Version',           'description' => 'Quotation version number',  'format' => 'number'],
            'title'             => ['label' => 'Title',             'description' => 'Quotation title'],
            'status'            => ['label' => 'Status',            'description' => 'Current quotation status',   'filterable' => true],
            'customer_name'     => ['label' => 'Customer Name',     'description' => 'Customer full name'],
            'customer_email'    => ['label' => 'Customer Email',    'description' => 'Customer email address'],
            'customer_phone'    => ['label' => 'Customer Phone',    'description' => 'Customer phone number'],
            'customer_address'  => ['label' => 'Customer Address',  'description' => 'Customer address'],
            'system_type'       => ['label' => 'System Type',       'description' => 'Type of system quoted',      'filterable' => true],
            'system_size_kw'    => ['label' => 'System Size (kW)',  'description' => 'Quoted system size',          'format' => 'number'],
            'subtotal'          => ['label' => 'Subtotal',          'description' => 'Subtotal before discounts',  'format' => 'currency'],
            'discount_amount'   => ['label' => 'Discount',          'description' => 'Discount applied',           'format' => 'currency'],
            'extras_amount'     => ['label' => 'Extras',            'description' => 'Additional items amount',    'format' => 'currency'],
            'tax_amount'        => ['label' => 'Tax Amount',        'description' => 'Tax / GST amount',           'format' => 'currency'],
            'total_amount'      => ['label' => 'Total Amount',      'description' => 'Grand total',                'format' => 'currency'],
            'grant_amount'      => ['label' => 'Grant / Rebate',    'description' => 'Government grant or rebate', 'format' => 'currency'],
            'net_payable'       => ['label' => 'Net Payable',       'description' => 'Amount customer pays',       'format' => 'currency'],
            'finance_available' => ['label' => 'Finance Available',  'description' => 'Whether finance option shown', 'filterable' => true],
            'finance_amount'    => ['label' => 'Finance Amount',    'description' => 'Financed amount',            'format' => 'currency'],
            'valid_days'        => ['label' => 'Valid Days',         'description' => 'Quotation validity period',  'format' => 'number'],
            'expires_at'        => ['label' => 'Expires On',        'description' => 'Quotation expiry date',      'format' => 'date'],
            'sent_at'           => ['label' => 'Sent Date',         'description' => 'Date quotation was sent',    'format' => 'date'],
            'first_viewed_at'   => ['label' => 'First Viewed',      'description' => 'When customer first viewed', 'format' => 'date'],
            'approved_at'       => ['label' => 'Approved Date',     'description' => 'When customer approved',     'format' => 'date'],
            'rejected_at'       => ['label' => 'Rejected Date',     'description' => 'When customer rejected',     'format' => 'date'],
            'created_by'        => ['label' => 'Created By',        'description' => 'User who created the quote'],
            'created_at'        => ['label' => 'Created Date',      'description' => 'When quotation was created', 'format' => 'date'],
        ],

        'tbl_case_status' => [
            'id'          => ['label' => 'Status ID',   'description' => 'Unique status ID'],
            'case_status' => ['label' => 'Status Name', 'description' => 'Name of the status'],
            'order_no'    => ['label' => 'Sort Order',  'description' => 'Display ordering',       'format' => 'number'],
            'status'      => ['label' => 'Active',      'description' => 'Whether status is active', 'filterable' => true],
        ],

        'tbl_lead_source' => [
            'id'     => ['label' => 'Source ID',   'description' => 'Unique source ID'],
            'source' => ['label' => 'Source Name', 'description' => 'Name of the lead source'],
            'status' => ['label' => 'Active',      'description' => 'Whether source is active', 'filterable' => true],
        ],

        'tbl_lead_sub_source' => [
            'id'             => ['label' => 'Sub-Source ID',   'description' => 'Unique sub-source ID'],
            'lead_source_id' => ['label' => 'Parent Source ID', 'description' => 'Parent lead source'],
            'name'           => ['label' => 'Sub-Source Name', 'description' => 'Name of the sub-source'],
            'status'         => ['label' => 'Active',          'description' => 'Whether sub-source is active', 'filterable' => true],
        ],

        'vendor' => [
            'id'     => ['label' => 'Vendor ID',   'description' => 'Unique vendor ID'],
            'name'   => ['label' => 'Vendor Name', 'description' => 'Company or branch name'],
            'city'   => ['label' => 'City',        'description' => 'Vendor city',              'filterable' => true],
            'lead_type' => ['label' => 'Lead Type', 'description' => 'Type of leads handled',   'filterable' => true],
            'status' => ['label' => 'Active',      'description' => 'Whether vendor is active', 'filterable' => true],
        ],

        'users_list' => [
            'id'          => ['label' => 'User ID',       'description' => 'Unique user ID'],
            'first_name'  => ['label' => 'First Name',    'description' => 'User first name'],
            'last_name'   => ['label' => 'Last Name',     'description' => 'User last name'],
            'alias_name'  => ['label' => 'Display Name',  'description' => 'Preferred display name'],
            'phone_no'    => ['label' => 'Phone',         'description' => 'User phone number'],
            'vendor_id'   => ['label' => 'Vendor ID',     'description' => 'User branch assignment'],
            'username'    => ['label' => 'Username',       'description' => 'Login username'],
            'status'      => ['label' => 'Status',        'description' => 'Account status',         'filterable' => true],
            'active'      => ['label' => 'Active',        'description' => 'Whether user is active', 'filterable' => true],
            'last_active' => ['label' => 'Last Active',   'description' => 'Last activity date',     'format' => 'date'],
            'created_at'  => ['label' => 'Created Date',  'description' => 'Account creation date',  'format' => 'date'],
        ],

        'tbl_installer' => [
            'id'                => ['label' => 'Installer ID',       'description' => 'Unique installer ID'],
            'first_name'        => ['label' => 'First Name',         'description' => 'Installer first name'],
            'last_name'         => ['label' => 'Last Name',          'description' => 'Installer last name'],
            'alias_name'        => ['label' => 'Display Name',       'description' => 'Preferred display name'],
            'address'           => ['label' => 'Address',            'description' => 'Installer address'],
            'state'             => ['label' => 'State',              'description' => 'State / territory',        'filterable' => true],
            'email'             => ['label' => 'Email',              'description' => 'Installer email address'],
            'contact_number'    => ['label' => 'Contact Number',     'description' => 'Phone number'],
            'accreditation_no'  => ['label' => 'Accreditation No',   'description' => 'CEC accreditation number'],
            'license_no'        => ['label' => 'License No',         'description' => 'Electrician license number'],
            'license_expiry_date' => ['label' => 'License Expiry',   'description' => 'License expiry date',      'format' => 'date'],
            'status'            => ['label' => 'Active',             'description' => 'Whether installer is active', 'filterable' => true],
        ],
    ];

    public const HIDDEN_COLUMNS = [
        'sync_lock_token', 'sync_locked_at', 'sync_lock_expires_at',
        'password', 'password_hash', 'secret', 'access_token', 'token_expires_at',
        'pdf_key', 'signed_pdf_key',
        'customer_signature', 'profile_pic', 'logo_url',
        'pid', 'pbid', 'psid', 'pmid',
        'alitsy_install_id', 'alitsy_customer_id',
        'opensolar_pid', 'opensolar_system_data',
        'bs_api_system', 'bs_api_sent_by', 'bs_api_sent_at',
        'question_answers', 'tnc_content',
        'unique_url', 'url_version', 'url_status', 'url_generated_at', 'url_revoked_at', 'url_shared_at',
        'deleted_at',
    ];

    public const FRIENDLY_OPERATORS = [
        '='           => 'equals',
        '!='          => 'does not equal',
        '>'           => 'is greater than',
        '<'           => 'is less than',
        '>='          => 'is at least',
        '<='          => 'is at most',
        'LIKE'        => 'contains',
        'NOT LIKE'    => 'does not contain',
        'IN'          => 'is any of',
        'NOT IN'      => 'is none of',
        'IS NULL'     => 'is empty',
        'IS NOT NULL' => 'is not empty',
    ];

    public const FRIENDLY_AGGREGATES = [
        ''      => 'No Aggregation',
        'COUNT' => 'Count',
        'SUM'   => 'Total',
        'AVG'   => 'Average',
        'MIN'   => 'Minimum',
        'MAX'   => 'Maximum',
    ];

    public const COLUMN_PRESETS = [
        'leads' => [
            [
                'name'  => 'All Leads',
                'icon'  => 'fa-users',
                'color' => '#696cff',
                'col'   => ['field' => 'l.id', 'label' => 'All Leads', 'alias' => 'all_leads', 'aggregate' => 'COUNT', 'format' => 'number', 'conditions' => []],
            ],
            [
                'name'  => 'Qualified',
                'icon'  => 'fa-check-circle',
                'color' => '#027a48',
                'col'   => ['field' => 'l.id', 'label' => 'Qualified', 'alias' => 'qualified', 'aggregate' => 'COUNT', 'format' => 'number', 'conditions' => [
                    ['condition_join' => 'AND', 'condition_field' => 'l.feedback', 'condition_operator' => '=', 'condition_value' => 'Close'],
                    ['condition_join' => 'AND', 'condition_field' => 'l.output', 'condition_operator' => '=', 'condition_value' => '1'],
                ]],
            ],
            [
                'name'  => 'Not Qualified',
                'icon'  => 'fa-times-circle',
                'color' => '#d92d20',
                'col'   => ['field' => 'l.id', 'label' => 'Not Qualified', 'alias' => 'not_qualified', 'aggregate' => 'COUNT', 'format' => 'number', 'conditions' => [
                    ['condition_join' => 'AND', 'condition_field' => 'l.feedback', 'condition_operator' => '=', 'condition_value' => 'Close'],
                    ['condition_join' => 'AND', 'condition_field' => 'l.output', 'condition_operator' => '=', 'condition_value' => '0'],
                ]],
            ],
            [
                'name'  => 'Sale',
                'icon'  => 'fa-dollar-sign',
                'color' => '#b54708',
                'col'   => ['field' => 'l.id', 'label' => 'Sale', 'alias' => 'sale', 'aggregate' => 'COUNT', 'format' => 'number', 'conditions' => [
                    ['condition_join' => 'AND', 'condition_field' => 'l.current_status', 'condition_operator' => '=', 'condition_value' => 'Sale'],
                ]],
            ],
            [
                'name'  => 'Qualified %',
                'icon'  => 'fa-percentage',
                'color' => '#6941c6',
                'col'   => ['field' => '', 'label' => 'Qualified %', 'alias' => 'qualified_pct', 'aggregate' => '', 'format' => 'percentage', 'pct_numerator' => 'qualified', 'pct_denominator' => 'all_leads', 'conditions' => []],
            ],
            [
                'name'  => 'Total Revenue',
                'icon'  => 'fa-coins',
                'color' => '#027a48',
                'col'   => ['field' => 'l.total_due', 'label' => 'Total Revenue', 'alias' => 'total_revenue', 'aggregate' => 'SUM', 'format' => 'currency', 'conditions' => []],
            ],
            [
                'name'  => 'Avg Deal Value',
                'icon'  => 'fa-chart-bar',
                'color' => '#3538cd',
                'col'   => ['field' => 'l.total_due', 'label' => 'Avg Deal Value', 'alias' => 'avg_deal_value', 'aggregate' => 'AVG', 'format' => 'currency', 'conditions' => []],
            ],
        ],
    ];

    public static function getPresetsForTable(string $baseTable): array
    {
        return self::COLUMN_PRESETS[$baseTable] ?? [];
    }

    public static function getTablesByCategory(): array
    {
        $grouped = [];
        foreach (self::TABLES as $table => $meta) {
            $cat = $meta['category'] ?? 'Other';
            $grouped[$cat][$table] = $meta;
        }
        return $grouped;
    }

    public static function getColumnLabel(string $table, string $column): string
    {
        return self::COLUMNS[$table][$column]['label']
            ?? ucwords(str_replace('_', ' ', $column));
    }

    public static function getColumnMeta(string $table, string $column): array
    {
        return self::COLUMNS[$table][$column] ?? [
            'label'       => ucwords(str_replace('_', ' ', $column)),
            'description' => '',
        ];
    }

    public static function isHiddenColumn(string $column): bool
    {
        return in_array($column, self::HIDDEN_COLUMNS, true);
    }

    public static function resolveJoinChain(string $baseTable, string $targetTable): array
    {
        if ($baseTable === $targetTable) return [];

        $rel = self::RELATIONSHIPS[$targetTable] ?? null;
        if (!$rel) return [];

        $baseAlias   = self::TABLES[$baseTable]['alias'] ?? 't';
        $targetAlias = self::TABLES[$targetTable]['alias'] ?? 'j';

        if ($rel['base'] === $baseTable) {
            return [[
                'type'  => strtolower($rel['join']),
                'table' => $targetTable,
                'alias' => $targetAlias,
                'on'    => "{$targetAlias}.{$rel['on_target']} = {$baseAlias}.{$rel['on_base_col']}",
            ]];
        }

        $intermediateTable = $rel['base'];
        $chain = self::resolveJoinChain($baseTable, $intermediateTable);

        $intAlias = self::TABLES[$intermediateTable]['alias'] ?? 'j2';
        $chain[] = [
            'type'  => strtolower($rel['join']),
            'table' => $targetTable,
            'alias' => $targetAlias,
            'on'    => "{$targetAlias}.{$rel['on_target']} = {$intAlias}.{$rel['on_base_col']}",
        ];

        return $chain;
    }

    public static function autoGenerateJoins(string $baseTable, array $usedTables): array
    {
        $joins = [];
        $added = [$baseTable => true];

        foreach ($usedTables as $table) {
            if (isset($added[$table])) continue;

            $chain = self::resolveJoinChain($baseTable, $table);
            foreach ($chain as $j) {
                if (!isset($added[$j['table']])) {
                    $joins[] = $j;
                    $added[$j['table']] = true;
                }
            }
        }

        return $joins;
    }
}
