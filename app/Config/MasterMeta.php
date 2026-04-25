<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class MasterMeta extends BaseConfig
{
    public array $masters = [
		// ==========================
        // Business type
        // ==========================
        'business_type' => [
            'table'      => 'tbl_business_type',
            'primaryKey' => 'id',
            'title'      => 'Business Type',
            'list'       => ['id', 'name', 'status'],

            'option_label' => 'name',

            'fields'     => [
                'name' => [
                    'label' => 'Business Type',
                    'type'  => 'text',
                    'rules' => 'required|max_length[100]',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],

        // ==========================
        // Lead Source
        // ==========================
        'lead_source' => [
            'table'      => 'tbl_lead_source',
            'primaryKey' => 'id',
            'title'      => 'Lead Source',
            'list'       => ['id', 'name', 'status'],

            'option_label' => 'name',

            'fields'     => [
                'name' => [
                    'label' => 'Lead Source',
                    'type'  => 'text',
                    'rules' => 'required|max_length[100]',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],
		// ==========================
        // Lead Sub Source
        // ==========================
		'lead_sub_source' => [
			'table'      	=> 'tbl_lead_sub_source',
			'primaryKey' 	=> 'id',
			'title'      	=> 'Sub source',
			'option_label' 	=> 'name',
			'parent_field' 	=> 'lead_source_id',  // column in tbl_lead_sub_source
			'parent_key'   	=> 'lead_source',     // refers to the 'lead_source' master above
			'display_map' => [
				'lead_source_id' => [
					'source' => 'lead_source',   // use "lead_source" master for labels
				],
			],
			'list' => ['id', 'lead_source_id', 'name', 'status'],

			'fields' => [
				'lead_source_id' => [
					'label'  			=> 'Lead source',
					'type'    			=> 'select_db', // dynamic options from parent table
					'options_source'	=> 'lead_source', // refers config entry
					'rules'   			=> 'required',
				],
				'name' => [
					'label' => 'Lead sub source',
					'type'  => 'text',
					'rules' => 'required',
				],
				'status' => [
					'label'   => 'Status',
					'type'    => 'select',
					'options' => [1 => 'Active', 0 => 'Inactive'],
				],
			],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
			'permissions' => [
                'view'   => 'master.general_access.view'
            ],
		],
		// ==========================
        // Output reason
        // ==========================
        'output_reason' => [
            'table'      	=> 'tbl_output_reason',
            'primaryKey' 	=> 'id',
            'title'     	=> 'Output reason',
            'list'       	=> ['id', 'reason', 'output', 'status'],
            'option_label' 	=> 'reason',
            'fields'     => [
                'reason' => [
                    'label' => 'Reason',
                    'type'  => 'text',
                    'rules' => 'required',
                ],
				'output' => [
                    'label'   => 'Output',
                    'type'    => 'select',
                    'options' => [1 => 'Qualified', 2 => 'Not Qualified'],
                    'rules'   => 'required|in_list[1,2]',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'output' => [
					'static' => [
						'1' => 'Qualified',
						'2' => 'Not Qualified',
					],
				],
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],
		// ==========================
        // Finance
        // ==========================
        'finance-company' => [
            'table'      	=> 'tbl_finance',
            'primaryKey' 	=> 'id',
            'title'     	=> 'Finance company',
            'list'       	=> ['id', 'name', 'status'],
            'option_label' 	=> 'name',
            'fields'     => [
                'name' => [
                    'label' => 'Name',
                    'type'  => 'text',
                    'rules' => 'required',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],
		// ==========================
        // Solar Rebate
        // ==========================
        'solar_rebate' => [
            'table'      	=> 'tbl_solar_rebate',
            'primaryKey' 	=> 'id',
            'title'     	=> 'Solar rebate',
            'list'       	=> ['id', 'rebate', 'status'],
            'option_label' 	=> 'rebate',
            'fields'     => [
                'rebate' => [
                    'label' => 'Rebate',
                    'type'  => 'text',
                    'rules' => 'required',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],
		'rebate_type' => [
			'table'       => 'tbl_rebate_type',
			'primaryKey'  => 'id',
			'title'       => 'Rebate Types',
			'list'        => ['id', 'rebate_type', 'rebate_label', 'rebate_amount', 'dependent_id', 'status'],
			'option_label' => 'rebate_type',
			'fields' => [
				'rebate_type' => [
					'label' => 'Rebate Type',
					'type'  => 'text',
					'rules' => 'required|max_length[150]',
				],
				'rebate_label' => [
					'label' => 'Rebate Label',
					'type'  => 'text',
					'rules' => 'permit_empty|max_length[250]',
				],
				'rebate_amount' => [
					'label' => 'Rebate Amount',
					'type'  => 'number',
					'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
				],
				'dependent_id' => [
					'label'          => 'Dependent On',
					'type'           => 'select_db',
					'options_source' => 'rebate_type',   // self master
					'rules'          => 'permit_empty|integer',
					'allow_zero'     => true,            // keeps 0 allowed (means "None")
				],
				'status' => [
					'label'   => 'Status',
					'type'    => 'select',
					'options' => [1 => 'Active', 0 => 'Inactive'],
					'rules'   => 'required|in_list[0,1]',
				],
			],
			'display_map' => [
				'dependent_id' => [
					'source'      => 'rebate_type',
					'label_col'   => 'rebate_type',
					'empty_value' => 0,
					'empty_label' => 'None',
					'only_active' => false, //IMPORTANT: include inactive too
				],
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
			'permissions' => [
				'view'   => 'master.general_access.view',
				
			],
		],
		'solarvic-status' => [
			'table'       => 'tbl_solarvic_status',
			'primaryKey'  => 'id',
			'title'       => 'SolarVIC status',
			'list'        => ['id', 'solarvic_status', 'solarvic_portal_status', 'status'],
			'option_label' => 'solarvic_portal_status',
			'fields' => [
				'solarvic_status' => [
					'label' => 'SolarVIC status',
					'type'  => 'text',
					'rules' => 'required|max_length[150]',
				],
				'solarvic_portal_status' => [
					'label' => 'SolarVIC portal status',
					'type'  => 'text',
					'rules' => 'permit_empty|max_length[250]',
				],
				'status' => [
					'label'   => 'Status',
					'type'    => 'select',
					'options' => [1 => 'Active', 0 => 'Inactive'],
					'rules'   => 'required|in_list[0,1]',
				],
			],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
			'permissions' => [
				'view'   => 'master.general_access.view',
				
			],
		],
		// ==========================
        // Power distributor
        // ==========================
        'power_distributor' => [
            'table'      	=> 'tbl_power_dis',
            'primaryKey' 	=> 'id',
            'title'     	=> 'Power distributor',
            'list'       	=> ['id', 'name', 'status'],
            'option_label' 	=> 'name',
            'fields'     => [
                'name' => [
                    'label' => 'Name',
                    'type'  => 'text',
                    'rules' => 'required',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],
		// ==========================
        // Power retailer
        // ==========================
        'power_retailer' => [
            'table'      	=> 'tbl_power_ret',
            'primaryKey' 	=> 'id',
            'title'     	=> 'Power retailer',
            'list'       	=> ['id', 'name', 'email', 'status'],
            'option_label' 	=> 'name',
            'fields'     => [
                'name' => [
                    'label' => 'Name',
                    'type'  => 'text',
                    'rules' => 'required',
                ],
				'email' => [
                    'label' => 'Email',
                    'type'  => 'text',
                    'rules' => '',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],
		
		// ==========================
        // Followup template
        // ==========================
        'followup-template' => [
            'table'      	=> 'tbl_followup_templates',
            'primaryKey' 	=> 'id',
            'title'     	=> 'Followup templates',
            'list'       	=> ['id', 'title', 'body', 'default_status', 'is_active'],
            'option_label' 	=> 'title',
            'fields'     => [
                'title' => [
                    'label' => 'Title',
                    'type'  => 'text',
                    'rules' => 'required',
                ],
				'body' => [
                    'label' => 'Body',
                    'type'  => 'textarea',
                    'rules' => 'required',
                ],
				'default_status' => [
                    'label'   => 'Default follow status',
                    'type'    => 'select',
                    'options' => [ 
						'Appointment' 	=> 'Appointment', 
						'Follow up' 	=> 'Follow up',
						'Close'			=> 'Close'
					],
                    'rules'   => 'required|in_list[Appointment,Follow up,Close]',
                ],
                'is_active' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.followup_template.view'
            ],
        ],
		
		// ==========================
        // Placeholders
        // ==========================
        'placeholders' => [
			'table'        => 'tbl_placeholders',
			'primaryKey'   => 'id',
			'title'        => 'Placeholders',
			'list' => [
				'id',
				'scope',
				'owner_user_id',
				'group_key',
				'label',
				'token',
				'placeholder',
				'description',
				'example',
				'sort_order',
				'is_active',
			],
			'option_label' => 'placeholder',
			'fields' => [
				'scope' => [
					'label'   => 'Scope',
					'type'    => 'select',
					'options' => [
						'system' => 'System',
						'common' => 'Common',
						'user'   => 'User',
					],
					'rules'   => 'required|in_list[system,common]',
				],
				'owner_user_id' => [
					'label' => 'Owner User',
					'type'  => 'number',
					'rules' => 'permit_empty|integer',
					'show_if' => [
						'field' => 'scope',
						'value' => 'user',
					],
				],
				'group_key' => [
					'label' => 'Group',
					'type'  => 'text',
					'rules' => 'required|alpha_dash|max_length[50]',
					'help'  => 'Example: lead, rep, auth, invoice',
				],
				'label' => [
					'label' => 'Label',
					'type'  => 'text',
					'rules' => 'required|max_length[120]',
					'help'  => 'Human readable name (e.g. Customer Name)',
				],
				'token' => [
					'label' => 'Token',
					'type'  => 'text',
					'rules' => 'required|regex_match[/^[a-zA-Z0-9_]+(\.[a-zA-Z0-9_]+)+$/]',
					'help'  => 'Example: lead.name (dot notation required)',
				],
				'placeholder' => [
					'label' => 'Placeholder',
					'type'  => 'text',
					'rules' => 'required',
					'readonly' => true,
					'help'  => 'Auto-generated as {token}',
				],
				'description' => [
					'label' => 'Description',
					'type'  => 'textarea',
					'rules' => 'permit_empty|max_length[255]',
				],
				'example' => [
					'label' => 'Example Value',
					'type'  => 'text',
					'rules' => 'permit_empty|max_length[255]',
					'help'  => 'Example: John Smith',
				],
				'sort_order' => [
					'label' => 'Sort Order',
					'type'  => 'number',
					'rules' => 'required|integer',
					'default' => 100,
				],
				'is_active' => [
					'label'   => 'Status',
					'type'    => 'select',
					'options' => [
						1 => 'Active',
						0 => 'Inactive',
					],
					'rules'   => 'required|in_list[0,1]',
				],
			],
			'display_map' => [
				'is_active' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
				'scope' => [
					'static' => [
						'system' => 'System',
						'common' => 'Common',
						'user'   => 'User',
					],
				],
			],
			'permissions' => [
				'view'   => 'master.general_access.view'
			],
		],
		// ==========================
        // Document category
        // ==========================
        'document-category' => [
            'table'      => 'tbl_doc_cat',
            'primaryKey' => 'id',
            'title'      => 'Document category',
            'list'       => ['id', 'name', 'sample_image', 'status'],

            'option_label' => 'name',

            'fields'     => [
                'name' => [
                    'label' => 'Document category',
                    'type'  => 'text',
                    'rules' => 'required|max_length[100]',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                ],
            ],
			'display_map' => [
				'status' => [
					'static' => [
						'1' => 'Active',
						'0' => 'Inactive',
					],
				],
			],
            'permissions' => [
                'view'   => 'master.general_access.view'
            ],
        ],

        // ==========================
        // Installer
        // ==========================
        'installer' => [
            'table'        => 'tbl_installer',
            'primaryKey'   => 'id',
            'title'        => 'Installers',
            'option_label' => 'alias_name',
            'list'         => ['id', 'alias_name', 'accreditation_no', 'email', 'contact_number', 'license_no', 'license_expiry_date', 'url_status', 'status'],

            'fields' => [
                'first_name' => [
                    'label' => 'First Name',
                    'type'  => 'text',
                    'rules' => 'required|max_length[30]',
                    'col'   => 'col-md-4',
                ],
                'last_name' => [
                    'label' => 'Last Name',
                    'type'  => 'text',
                    'rules' => 'required|max_length[30]',
                    'col'   => 'col-md-4',
                ],
                'alias_name' => [
                    'label' => 'Alias / Display Name',
                    'type'  => 'text',
                    'rules' => 'required|max_length[35]',
                    'col'   => 'col-md-4',
                ],
                'email' => [
                    'label' => 'Email',
                    'type'  => 'text',
                    'rules' => 'valid_email|max_length[500]',
                    'col'   => 'col-md-4',
                ],
                'contact_number' => [
                    'label' => 'Contact Number',
                    'type'  => 'text',
                    'rules' => 'required|max_length[20]',
                    'col'   => 'col-md-4',
                ],
                'address' => [
                    'label' => 'Address',
                    'type'  => 'text',
                    'rules' => 'required|max_length[100]',
                    'col'   => 'col-md-4',
                ],
                'state' => [
                    'label'   => 'State',
                    'type'    => 'select',
                    'options' => [
                        'VIC' => 'VIC',
                        'NSW' => 'NSW',
                        'SA'  => 'SA',
                        'TAS' => 'TAS',
                        'ACT' => 'ACT',
                        'QLD' => 'QLD',
                        'WA'  => 'WA',
                        'NT'  => 'NT',
                    ],
                    'rules' => 'required|max_length[3]',
                    'col'   => 'col-md-4',
                ],
                'accreditation_no' => [
                    'label' => 'Accreditation No',
                    'type'  => 'text',
                    'rules' => 'required|max_length[35]',
                    'col'   => 'col-md-4',
                ],
                'license_no' => [
                    'label' => 'License No',
                    'type'  => 'text',
                    'rules' => 'required|max_length[35]',
                    'col'   => 'col-md-4',
                ],
                'license_expiry_date' => [
                    'label' => 'License Expiry Date',
                    'type'  => 'date',
                    'rules' => 'required',
                    'col'   => 'col-md-4',
                ],
                'status' => [
                    'label'   => 'Status',
                    'type'    => 'select',
                    'options' => [1 => 'Active', 0 => 'Inactive'],
                    'rules'   => 'required|in_list[0,1]',
                    'col'     => 'col-md-4',
                ],
            ],

            'display_map' => [
                'status' => [
                    'static' => ['1' => 'Active', '0' => 'Inactive'],
                ],
                'url_status' => [
                    'static' => [
                        'active'  => '<span class="badge bg-success">Active</span>',
                        'revoked' => '<span class="badge bg-danger">Revoked</span>',
                        ''        => '<span class="text-muted">—</span>',
                    ],
                ],
            ],

            'permissions' => [
                'view' => 'master.general_access.view',
            ],
        ],

    ];

    public function get(string $key): ?array
    {
        return $this->masters[$key] ?? null;
    }
}