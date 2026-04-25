<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class MasterMenu extends BaseConfig
{
    /**
     * Each card has:
     * - title
     * - image
     * - items[] (each item can be protected by a permission)
     */
    public array $cards = [
        [
            'title' => 'Access & permission',
            'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRImi6xOVJXHpKpahPl_VuCq0nxDJfmeJKtBQ&s',
            'items' => [
                [	
					'label' => 'Vendors',
					'url' 	=> 'vendors', 
					'perm' 	=> 'master.vendors.view'
				],
                [
					'label' => 'Users',           
					'url' 	=> 'users',            
					'perm' 	=> 'master.users.view'
				],
                [
					'label' => 'Report Builder',
					'url'   => 'reports/builder',
					'perm'  => 'report.manage',
				],
                [
					'label' => 'Sales form access',
					'url' 	=> 'salesform-access',
					'perm' 	=> 'master.salesform_access.view'
				],
                [
					'label' => 'Permissions',     
					'url' 	=> 'acl/permissions',  
					'perm' 	=> 'master.acl'
				],
                [
					'label' => 'Groups',
					'url' 	=> 'acl/groups',       
					'perm' 	=> 'master.acl'
				],
                [
					'label' => 'ACL log',         
					'url' 	=> 'acl/audit',        
					'perm' 	=> 'master.acl'
				],
				[
					'label' 	=> 'Lead list configuration',
					'url' 		=> 'master/lead-config',
					'perm' 		=> 'master.leads_list.manage',
				],
				[
					'label' 	=> 'Leads advance search fields',
					'url' 		=> 'master/leads-view/search-fields',
					'perm' 		=> 'master.leads_list.manage',
				],
				[
					'label' 	=> 'Sidebar menu',
					'url' 		=> 'master/sidebar-menu',
					'perm' 		=> 'master.sidebar_menu.manage',
				],
				[
					'label' 	=> 'Dashboard widgets',
					'url' 		=> 'master/dashboard-widgets',
					'perm' 		=> 'master.acl',
				],
            ],
        ],
        [
            'title' => 'App Setting',
            'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTaljHQaYgyE9zCbwboLXsJX4ox_y3yNSO4dA&s',
            'items' => [
				[
					'label' => 'App setting',
					'url' 	=> 'app-setting',
					'perm' 	=> 'master.appsetting.view'
				],
				[
					'label' => 'Tags',
					'url' 	=> 'master/tags',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Automations',
					'url' 	=> 'master/automations',
					'perm' 	=> 'master.general_access.view'
				],
                [
					'label' => 'Lead source',      
					'url' 	=> 'master-setting/lead_source',   
					'perm' 	=> 'master.lead_source.view'
				],
                [
					'label' => 'Lead sub source',  
					'url' 	=> 'master-setting/lead_sub_source',
					'perm' 	=> 'master.lead_sub_source.view'
				],
				[
					'label' => 'Output reason',  
					'url' 	=> 'master-setting/output_reason',
					'perm' 	=> 'master.output_reason.view'
				],
				[
					'label' => 'Solar rebates',  
					'url' 	=> 'master-setting/solar_rebate',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Rebate type',  
					'url' 	=> 'master-setting/rebate_type',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Power distributor',  
					'url' 	=> 'master-setting/power_distributor',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Power retailer',  
					'url' 	=> 'master-setting/power_retailer',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Finance company',  
					'url' 	=> 'master-setting/finance-company',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Consent forms fields',  
					'url' 	=> 'custom-fields?module=consent',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Consent forms',  
					'url' 	=> 'consent-master/forms',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Document category',  
					'url' 	=> 'master-setting/document-category',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Document access',  
					'url' 	=> 'master/doc-access',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Tasks',
					'url' 	=> 'tasks',
					'perm' 	=> 'master.general_access.view'
				],
				[
					'label' => 'Installers',
					'url' 	=> 'master-setting/installer',
					'perm' 	=> 'master.general_access.view'
				],
            ],
        ],
        [
            'title' => 'Email/SMS template',
            'image' => 'public/assets/images/email_sms_setting.jpg',
            'items' => [
                [
					'label' 	=> 'Follow up template',
					'url' 		=> 'master-setting/followup-template', 
					'perm' 		=> 'master.followup_template.view',
				],
				[
					'label' 	=> 'Email template',
					'url' 		=> 'mail-templates', 
					'perm' 		=> 'master.email_template.view',
				],
				[
					'label' 	=> 'SMS template',
					'url' 		=> 'sms-templates',
					'perm' 		=> 'master.sms_template.view',
				],
				[
					'label' 	=> 'Communication Log',
					'url' 		=> 'comm-log',
					'perm' 		=> 'master.comm_log.view',
				]
            ],
		],
		[
            'title' => 'Integration',
            'image' => 'public/assets/images/system_integration.png',
            'items' => [
                [
					'label' 	=> 'Integration Accounts',
					'url' 		=> 'master-setting/integration',
					'perm' 		=> 'master.integration.access',
				]
            ],
		],
		[
            'title' => 'Products',
            'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRvK8wDXuoAx4HOuixPyGo11tkA6IuD4aiHSw&s',
            'items' => [
                [
					'label' 	=> 'Product',
					'url' 		=> 'master/product', 
					'perm' 		=> 'master.product.view',
				],
				[
					'label' 	=> 'Installation fields',
					'url' 		=> 'custom-fields?module=installation_detail', 
					'perm' 		=> 'master.product.view',
				]
            ],
		],
		[
            'title' => 'Dashboard',
            'image' => 'https://cdn-icons-png.flaticon.com/512/1828/1828765.png',
            'items' => [
                [
					'label' => 'Manage Dashboards',
					'url'   => 'master/dashboards',
					'perm'  => 'master.dashboard.manage',
				],
                [
					'label' => 'Manage Widgets',
					'url'   => 'master/dashboard-widgets',
					'perm'  => 'master.dashboard.manage',
				],
            ],
		],
		[
            'title' => 'Leads view',
            'image' => 'https://cdn-icons-png.flaticon.com/512/11637/11637719.png',
            'items' => [

            ],
		]
    ];
}
