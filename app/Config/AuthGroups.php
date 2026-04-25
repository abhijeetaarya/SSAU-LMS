<?php

declare(strict_types=1);

/**
 * This file is part of CodeIgniter Shield.
 *
 * (c) CodeIgniter Foundation <admin@codeigniter.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;
use Modules\Auth\Models\UserGroupModel;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * The group that a newly registered user is added to.
     */
    public string $defaultGroup = 'user';

    /**
     * --------------------------------------------------------------------
     * Groups
     * --------------------------------------------------------------------
     * An associative array of the available groups in the system, where the keys
     * are the group names and the values are arrays of the group info.
     *
     * Whatever value you assign as the key will be used to refer to the group
     * when using functions such as:
     *      $user->addGroup('superadmin');
     *
     * @var array<string, array<string, string>>
     *
     * @see https://codeigniter4.github.io/shield/quick_start_guide/using_authorization/#change-available-groups for more info
     */
    // public array $groups = [
        // 'superadmin' => [
            // 'title'       => 'Super Admin',
            // 'description' => 'Complete control of the site.',
        // ],
        // 'manager' => [
            // 'title'       => 'Admin',
            // 'description' => 'Day to day administrators of the site.',
        // ]
    // ];
	
	public array $groups = [];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     * The available permissions in the system.
     *
     * If a permission is not listed here it cannot be used.
     */
    public array $permissions = [
        // 'admin.access'        => 'Can access the sites admin area',
        // 'admin.settings'      => 'Can access the main site settings',
        // 'users.manage-admins' => 'Can manage other admins',
        // 'users.create'        => 'Can create new non-admin users',
        // 'users.edit'          => 'Can edit existing non-admin users',
        // 'users.delete'        => 'Can delete existing non-admin users',
        // 'beta.access'         => 'Can access beta-level features',
		//'master.business_type.view',
		// 'master.business_type.add',
		// 'master.business_type.edit',
		// 'master.business_type.delete',
		// 'master.lead_source.view',
		// 'master.lead_source.add',
		// 'master.lead_source.edit',
		// 'master.lead_source.delete',
        'dashboard.leads_summary' => 'Can view the Leads Summary dashboard widget',
        'dashboard.proposal_summary' => 'Can view the Proposal Status Summary dashboard widget',
        'dashboard.sales_pipeline_summary' => 'Can view the Sales Pipeline Summary dashboard widget',

        // Heatpump application permissions
        'heatpump.access'            => 'Can access the Heatpump application',
        'heatpump.dashboard.view'    => 'Can view the Heatpump dashboard',
        'heatpump.leads.view'        => 'Can view Heatpump leads',
        'heatpump.leads.create'      => 'Can create Heatpump leads',
        'heatpump.leads.edit'        => 'Can edit Heatpump leads',
        'heatpump.leads.delete'      => 'Can delete Heatpump leads',
        'heatpump.salesform.view'    => 'Can view Heatpump sales form',
        'heatpump.salesform.edit'    => 'Can edit Heatpump sales form',
        'heatpump.invoice.view'      => 'Can view Heatpump invoices',
        'heatpump.invoice.manage'    => 'Can manage Heatpump invoices',
        'heatpump.quotation.view'    => 'Can view Heatpump quotations',
        'heatpump.quotation.manage'  => 'Can manage Heatpump quotations',
        'heatpump.calendar.view'     => 'Can view Heatpump calendar',
        'heatpump.report.view'       => 'Can view Heatpump reports',
        'heatpump.master.manage'     => 'Can manage Heatpump settings',
        'heatpump.users.manage'      => 'Can manage Heatpump installers',

        // BOI Leads permissions
        'leads.vendor_only_access'   => 'Restrict leads list to vendor-only minimal cell rendering',
        'leads.boi.view'             => 'Can view BOI leads list',
        'leads.boi.manage'           => 'Can add/delete BOI reminders',
        'leads.boi.export'           => 'Can export BOI data',
        'sidebar.leads.boi'          => 'Show BOI Leads in sidebar',

        // Report permissions
        'report.view'                => 'Can view reports',
        'report.manage'              => 'Can create/edit/delete report configs',
        'sidebar.reports'            => 'Show Reports in sidebar',
        'sidebar.pylon'              => 'Show Pylon in sidebar',
      ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     * Maps permissions to groups.
     *
     * This defines group-level permissions.
     */
    public array $matrix = [
        'superadmin' => [
            'admin.*',
            'master.*',
            'beta.*',
            'heatpump.*',
            'leads.*',
            'report.*',
            'sidebar.*',
        ],
        'manager' => [
            'admin.*',
            'master.*',
            'beta.*',
            'heatpump.*',
            'leads.*',
            'report.*',
            'sidebar.*',
        ],
        'admin' => [
            'admin.access',
            'users.create',
            'users.edit',
            'users.delete',
            'beta.access',
        ],
        'developer' => [
            'admin.access',
            'admin.settings',
            'users.create',
            'users.edit',
            'beta.access',
        ],
        'vendor' => [
            'leads.vendor_only_access',
        ],
        'quality' => [
            'leads.vendor_only_access',
        ],
        'teamleader' => [
            'leads.vendor_only_access',
        ],
        'agent' => [
            'leads.vendor_only_access',
        ],
        'user' => [],
        'beta' => [
            'beta.access',
        ],
    ];
	
	public function __construct() {
		
        parent::__construct();
		
		$UserGroupModel = new UserGroupModel();
		$groups = $UserGroupModel->where('status',1)->findAll();
		if(!empty($groups)){
			foreach($groups as $group){
				$this->groups[$group['name']] = [
					'title'       	=> $group['name'],
					'description' 	=> $group['description'],
					'display_name' 	=> $group['display_name'],
				];
			}
		}
		
	}
	
}
