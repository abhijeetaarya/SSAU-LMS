<?php namespace Config;

use CodeIgniter\Config\BaseConfig;

class LeadVisibility extends BaseConfig
{
    public array $rules = [

        'superadmin' => [
			'type' => 'all'
		],
        'manager'    => [
			'type' => 'all'
		],
        'callcentermanager' => [
			'type' => 'all'
		],
        'vendor'  => [
			'type' 	=> 'vendor', 
			'field' => 'vendor_id'
		],
        'agent'   => [
			'type' 	=> 'self', 
			'field' => 'rep_id'
		],
        'salesrep' => [
			'type'   => 'mixed_or',
			'fields' => ['l.rep_id', 'l.sales_rep_id'],
		],
        'ssi_co-ordinator' => [
            'type' 			=> 'status',
            'conditions' 	=> [
				'feedback' 	=> 'close', 
				'output' 	=> 1, 
				'reason' 	=> 15
			],
        ],
        'admin' => [
            'type' => 'status',
            'conditions' => [
				'feedback' 	=> 'close', 
				'output' 	=> 1, 
				'reason' 	=> 15
			],
        ],
        'installer' => [
            'type' 			=> 'status',
            'conditions' 	=> [
				'feedback' 	=> 'close', 
				'output' 	=> 1, 
				'reason' => 15
			],
        ],
        'account' => [
            'type' 			=> 'status',
            'conditions' 	=> [
				'feedback' 	=> 'close', 
				'output' 	=> 1, 
				'reason' 	=> 15
			],
        ],
    ];
}
