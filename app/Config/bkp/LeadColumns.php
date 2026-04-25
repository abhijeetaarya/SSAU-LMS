<?php namespace Config;

use CodeIgniter\Config\BaseConfig;

class LeadColumns extends BaseConfig
{
    public array $columns = [

        'id' => [
            'label'      => 'LMSID',
            'select'     => 'l.id AS id',
            'db'         => 'l.id',
            'searchable' => false,
            'orderable'  => true,
        ],

        // 'ref_no' => [
            // 'label'      => 'Ref',
            // 'select'     => 'l.ref_no AS ref_no',
            // 'db'         => 'l.ref_no',
            // 'searchable' => true,
            // 'orderable'  => true,
        // ],

        'customer_name' => [
            'label'      => 'Customer',
            'select'     => 'CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name',
            'db'         => 'customer_name',
            'searchable' => true,
            'orderable'  => true,
        ],

        'phone_no' => [
            'label'      => 'Phone No.',
            'select'     => 'l.phone_no',
            'db'         => 'l.phone_no',
            'searchable' => true,
            'orderable'  => false,
        ],
		
		'mobile_no' => [
            'label'      => 'Mobile No.',
            'select'     => 'l.mobile_no',
            'db'         => 'l.mobile_no',
            'searchable' => true,
            'orderable'  => true,
        ],
		
		'email' => [
            'label'      => 'Email',
            'select'     => 'l.email',
            'db'         => 'l.email',
            'searchable' => true,
            'orderable'  => true,
        ],
		
		'address' => [
            'label'      => 'Address',
            'select'     => 'l.address',
            'db'         => 'l.address',
            'searchable' => true,
            'orderable'  => true,
        ],
		
		'suburb' => [
            'label'      => 'Suburb',
            'select'     => 'l.suburb',
            'db'         => 'l.suburb',
            'searchable' => true,
            'orderable'  => true,
        ],
		
		'state'	 => [
            'label'      	=> 'State',
            'select'     	=> 'l.state',
            'db'         	=> 'l.state',
            'searchable' 	=> true,
            'orderable'  	=> true,
			'qb_type' 		=> 'string',
			'qb_input'		=> 'select',
			'qb_values' 	=> null,
			'qb_operators' => [
				'equal','not_equal','in','not_in'
			],
        ],
		
		'postcode' => [
            'label'      	=> 'Postcode',
            'select'     	=> 'l.postcode',
            'db'         	=> 'l.postcode',
            'searchable' 	=> true,
            'orderable'  	=> true,
			'qb_type' 		=> 'string',
			'qb_input'		=> 'text',
			'qb_operators' 	=> [
				'equal', 'not_equal', 'contains', 'begins_with', 'ends_with', 'in', 'not_in'
			],
        ],
		
		'complete_address' => [
            'label'      => 'Complete address',
            'select'     => 'CONCAT_WS(" ", l.address, l.suburb, l.state, l.postcode) AS complete_address',
            'db'         => 'complete_address',
            'searchable' => true,
            'orderable'  => true,
        ],
		
		'create_date' => [
            'label'      	=> 'Create date',
            'select'     	=> 'l.create_date',
            'db'         	=> 'l.create_date',
            'searchable' 	=> false,
            'orderable'  	=> true,
			'qb_type' 		=> 'date',
			'qb_input'		=> 'text',
			'qb_operators' 	=> [
				'equal','not_equal','less','less_or_equal','greater','greater_or_equal','between','not_between'
			],
        ],
		'interaction_date' => [
			'label' 		=> 'Interaction Date',
			'select'		=> 'l.interaction_date',
			'db'    		=> 'l.interaction_date',
			'searchable'	=> false,
			'orderable' 	=> true,
			'qb_type' 		=> 'date',
			'qb_input'		=> 'text',
			'qb_operators' 	=> [
				'equal','not_equal','less','less_or_equal','greater','greater_or_equal','between','not_between'
			],
		],
		'interaction_date_time' => [
			'label' 		=> 'Interaction Date',
			'select'		=> 'CONCAT_WS(" ", l.interaction_date, l.interaction_time) AS interaction_date_time',
			'db'    		=> 'interaction_date_time',
			'searchable'	=> false,
			'orderable' 	=> true
		],
		'sale_date' => [
			'label' 		=> 'Sale Date',
			'select'		=> 'sl.sale_date',
			'db'    		=> 'sl.sale_date',
			'searchable'	=> false,
			'orderable' 	=> true,

			'qb_type' 		=> 'date',
			'qb_input'		=> 'text',
			'qb_operators' => [
				'equal','not_equal','less','less_or_equal','greater','greater_or_equal','between','not_between'
			],
		],
		'install_date' => [
			'label' 		=> 'Install Date',
			'select'		=> 'sl.install_date',
			'db'    		=> 'sl.install_date',
			'searchable'	=> false,
			'orderable' 	=> true,
			'qb_type' 		=> 'date',
			'qb_input'		=> 'text',
			'qb_operators' 	=> [
				'equal','not_equal','less','less_or_equal','greater','greater_or_equal','between','not_between'
			],
		],
        'vendor_name' => [
            'label'      => 'Vendor',
            'select'     => 'v.name AS vendor_name',
            'db'         => 'v.name',
            'join'       => ['vendor v', 'v.id = l.vendor_id', 'left'],
            'searchable' => true,
            'orderable'  => true,
			'qb_type' => 'integer',
			'qb_input'=> 'select',
			'qb_values' => null,
			'qb_operators' => [
				'equal','not_equal','in','not_in'
			]
        ],
        'rep_id' => [
            'label'      	=> 'Agent',
            'select'     	=> 'ur.alias_name AS agent_name',
            'db'         	=> 'ur.alias_name',
            'join'       	=> ['users_list ur', 'ur.id = l.rep_id', 'left'],
            'searchable' 	=> true,
            'orderable'  	=> true,
			'qb_type' 		=> 'string',
			'qb_input'		=> 'text',
			'qb_operators' 	=> [
				'equal','not_equal','contains','begins_with','ends_with','in','not_in'
			]
        ],
        'sales_rep_id' => [
            'label'      	=> 'Sales Rep',
            'select'     	=> 'sr.alias_name AS sales_rep',
            'db'         	=> 'sr.alias_name',
            'join'       	=> ['users_list sr', 'sr.id = l.sales_rep_id', 'left'],
            'searchable' 	=> true,
            'orderable'  	=> true,
			'qb_type' 		=> 'string',
			'qb_input'		=> 'text',
			'qb_operators' 	=> [
				'equal','not_equal','contains','begins_with','ends_with','in','not_in'
			]
        ],

        'feedback' => [
            'label'      	=> 'Feedback',
            'select'     	=> 'l.feedback AS feedback',
            'db'         	=> 'l.feedback',
            'searchable' 	=> true,
            'orderable'  	=> true,
			'qb_type' 		=> 'string',
			'qb_input'		=> 'select',
			'qb_multiple'  	=> false,
			'qb_values' 	=> [
				'Open'  => 'Open',
				'Close' => 'Close',
			],
			'qb_operators' => ['equal','not_equal','in','not_in'],
        ],
		'lead_source' => [
			'label' 		=> 'Lead Source',
			'select'		=> 'l.lead_source',
			'db'    		=> 'l.lead_source',
			'searchable'	=> true,
			'orderable' 	=> true,
			'qb_type' 		=> 'integer',
			'qb_input'		=> 'select',
			'qb_multiple'  	=> false,
			'qb_values' 	=> null, // dynamic values (API) – leave null here
			'qb_operators' 	=> ['equal','not_equal','in','not_in'],
		],
		'lead_type' => [
			'label' 		=> 'Lead Type',
			'select'		=> 'l.lead_cat',
			'db'    		=> 'l.lead_cat',
			'searchable'	=> true,
			'orderable' 	=> true,
			'qb_type' 		=> 'string',
			'qb_input'		=> 'select',
			'qb_multiple'  	=> false,
			'qb_values'		=> [
				'Residential' => 'Residential',
				'Commercial'  => 'Commercial',
			],
			'qb_operators' => ['equal','not_equal','in','not_in'],
		],
        'output' => [
            'label'      	=> 'Output',
            'select'     	=> 'l.output AS output',
            'db'         	=> 'l.output',
            'searchable' 	=> false,
            'orderable'  	=> true,
			'qb_type' 		=> 'integer',
			'qb_input'		=> 'select',
			'qb_multiple'  	=> false, 
			'qb_values' 	=> [
				0 => 'Qualified',
				1 => 'Not Qualified',
			],
			'qb_operators' => [
				'equal','not_equal'
			]
        ],

        'reason' => [
            'label'      	=> 'Reason',
            'select'     	=> 'l.reason AS reason',
            'db'         	=> 'l.reason',
            'searchable' 	=> false,
            'orderable'  	=> true,
			'qb_type' 		=> 'integer',
			'qb_input'		=> 'select',
			'qb_multiple'  	=> true, 
			'qb_values' 	=> null, // dynamic reasons list
			'qb_operators' 	=> [
				'in','not_in'
			]
        ],
		'ttl_follow_up' => [
			'label'  => 'Follow Ups',
			'select' => 'COALESCE(fu.ttl_follow_up,0) AS ttl_follow_up',
			'join'   => [
			'(SELECT lead_id, COUNT(*) AS ttl_follow_up FROM tbl_follow_up GROUP BY lead_id) fu',
			'fu.lead_id = l.id',
			'left'
			],
			'searchable' => false,
		],
    ];

    public array $roleColumns = [
        'superadmin' => [
			'id', 'customer_name', 'phone_no', 'mobile_no', 'email', 'complete_address', 'create_date', 'vendor_name', 'agent_name', 'sales_rep', 'feedback', 'output'
		],
		'manager'    => [
			'id', 'customer_name', 'phone_no', 'mobile_no', 'email', 'complete_address', 'create_date', 'vendor_name', 'agent_name', 'sales_rep', 'feedback', 'output'
		],
        'vendor'     => [
			'id', 'customer_name', 'phone_no', 'mobile_no', 'email', 'complete_address', 'create_date', 'interaction_date_time', 'agent_name', 'feedback', 'output'
		],
        'agent'      => [
			'id', 'customer_name', 'phone_no', 'mobile_no', 'email', 'complete_address', 'create_date', 'feedback', 'output'
		],
        'salesrep'   => [
			'id', 'feedback', 'customer_name', 'phone_no', 'mobile_no', 'email', 'complete_address', 'create_date', 'interaction_date_time', 'output'
		],
        'admin'      => ['id','ref_no','customer_name','salesrep_name','feedback','create_date'],
        'installer'  => ['id','ref_no','customer_name','salesrep_name','feedback','create_date'],
        'account'    => ['id','ref_no','customer_name','salesrep_name','feedback','create_date'],
    ];
	
	public array $roleFilters = [
		'superadmin' => [
			'create_date', 'interaction_date', 'sale_date', 'install_date', 'feedback', 'vendor_id', 'lead_source','lead_type', 'sales_rep_id', 'postcode', 'output', 'reason'
		],
		'manager'    => [
			'create_date', 'interaction_date', 'sale_date', 'install_date', 'feedback', 'vendor_id', 'lead_source','lead_type', 'sales_rep_id', 'postcode', 'output', 'reason'
		],
		'vendor'     => [
			'create_date', 'interaction_date', 'feedback', 'lead_type', 'postcode'
		],
		'salesrep'   => [
			'create_date', 'interaction_date', 'sale_date', 'feedback', 'lead_source', 'lead_type', 'postcode', 'output','reason'
		],
		'agent'      => [
			'create_date', 'interaction_date', 'lead_type', 'postcode', 'state'
		],
	];
	
}
