<?php

$routes->group('master', ['namespace' => 'Modules\Master\Controllers', 'filter' => 'adminAcl:perm,master.access'], function ($routes) {
    $routes->get('/', 'MasterController::index');
});

// ─── Automation Management ───
$routes->group('master/automations', ['namespace' => 'Modules\Master\Controllers', 'filter' => 'adminAcl:perm,master.automation'], function ($routes) {
    $routes->get('/',              'AutomationController::index');
    $routes->post('save',          'AutomationController::save');
    $routes->post('delete',        'AutomationController::delete');
    $routes->post('toggle-status', 'AutomationController::toggleStatus');
    $routes->post('duplicate',     'AutomationController::duplicate');
    $routes->get('logs/(:num)',    'AutomationController::logs/$1');
    $routes->get('form-data',      'AutomationController::formData');
});

// ─── Tag Management ───
$routes->group('master/tags', ['namespace' => 'Modules\Master\Controllers'], function ($routes) {
    $routes->get('/',              'TagController::index');
    $routes->post('save',          'TagController::save');
    $routes->post('delete',        'TagController::delete');
    $routes->post('toggle-status', 'TagController::toggleStatus');
    $routes->post('update-sort',   'TagController::updateSort');
    // API endpoints used by salesform/leads
    $routes->get('visible',        'TagController::visibleTags');
    $routes->post('apply',         'TagController::applyTags');
    $routes->post('remove',        'TagController::removeTag');
    $routes->post('create-quick',  'TagController::createQuick');
    $routes->get('lead-tags',      'TagController::getLeadTags');
});

// ─── Dashboard Management (Admin) ───
$routes->group('master/dashboards', ['namespace' => 'Modules\Master\Controllers\Dashboard'], function ($routes) {
    $routes->get('/',                  'DashboardMasterController::index');
    $routes->get('create',            'DashboardMasterController::create');
    $routes->post('store',            'DashboardMasterController::store');
    $routes->get('edit/(:num)',       'DashboardMasterController::edit/$1');
    $routes->post('update/(:num)',    'DashboardMasterController::update/$1');
    $routes->post('delete/(:num)',    'DashboardMasterController::delete/$1');
    $routes->post('toggle-status',    'DashboardMasterController::toggleStatus');
    $routes->post('clone/(:num)',          'DashboardMasterController::cloneDashboard/$1');
    $routes->post('update-sort-orders',   'DashboardMasterController::updateSortOrders');
});

// ─── Widget Management (Admin) ───
$routes->group('master/dashboard-widgets', ['namespace' => 'Modules\Master\Controllers\Dashboard'], function ($routes) {
    $routes->get('/',                     'WidgetController::index');
    $routes->get('create',                'WidgetController::create');
    $routes->post('store',                'WidgetController::store');
    $routes->get('edit/(:num)',           'WidgetController::edit/$1');
    $routes->post('update/(:num)',        'WidgetController::update/$1');
    $routes->post('delete/(:num)',        'WidgetController::delete/$1');
    $routes->post('toggle-status',        'WidgetController::toggleStatus');
    $routes->post('clone',                'WidgetController::cloneWidget');
    $routes->post('preview',              'WidgetController::preview');
    $routes->post('update-sort-orders',   'WidgetController::updateSortOrders');
    $routes->get('logs/(:num)',           'WidgetController::logs/$1');
    $routes->get('search-users',          'WidgetController::searchUsers');
    $routes->get('dataset-meta',          'WidgetController::datasetMeta');
    $routes->get('templates',             'WidgetController::templates');
    $routes->post('create-from-template', 'WidgetController::createFromTemplate');
});

$routes->group('master/doc-access', ['namespace' => 'Modules\Master\Controllers'], function ($routes) {
    $routes->get('/', 				'DocAccessController::index');
    $routes->post('save-group', 	'DocAccessController::saveGroupAcl');
    $routes->post('save-user', 		'DocAccessController::saveUserAcl');
    $routes->post('delete-user', 	'DocAccessController::deleteUserAcl');
    $routes->get('users', 			'DocAccessController::searchUsers');
    $routes->get('group', 			'DocAccessController::groupMatrix');
    $routes->post('group-save', 	'DocAccessController::saveGroupMatrix');
    $routes->get('user', 			'DocAccessController::userMatrix');
    $routes->post('user-save', 		'DocAccessController::saveUserMatrix');
    $routes->get('effective', 		'DocAccessController::effectiveAccess');
});

$routes->group('master/document-category', ['namespace' => 'Modules\Master\Controllers'], function ($routes) {
	$routes->get('(:num)/products', 	'DocumentCategoryProducts::edit/$1');
	$routes->post('(:num)/products', 	'DocumentCategoryProducts::update/$1');
	$routes->post('(:num)/sample-image','DocumentCategoryProducts::uploadSampleImage/$1');
	$routes->post('(:num)/remove-sample-image','DocumentCategoryProducts::removeSampleImage/$1');
});


$routes->group("app-setting", [ 
	"filter' 	=> 'adminAcl:perm, master.appsetting.view", 
	"namespace" => "\Modules\Master\Controllers" ], function ($routes) {
	$routes->get("/", 						"AppSettingController::index");
	$routes->get("info/(:num)", 			"AppSettingController::view_detail/$1");
	$routes->post('update-info', 			"AppSettingController::update_info");
	$routes->get("residential-tnc/(:num)", 	"AppSettingController::tnc_detail/$1/Residential");
	$routes->get("commercial-tnc/(:num)", 	"AppSettingController::tnc_detail/$1/Commercial");
	$routes->post("update-tnc", 			"AppSettingController::update_tnc");
	$routes->get("tnc-history/(:segment)", 	"AppSettingController::tnc_history/$1");
	$routes->get("tnc-version/(:num)", 		"AppSettingController::tnc_version_view/$1");
});

// Integration management
$routes->group('master-setting/integration', ['namespace' => 'Modules\Master\Controllers'], function ($routes) {
    $routes->get('/',     'IntegrationController::index');
    $routes->post('save', 'IntegrationController::save');
    $routes->post('toggle', 'IntegrationController::toggle');
    $routes->post('delete', 'IntegrationController::delete');
});

$routes->group('master-setting', [ 'namespace' => 'Modules\Master\Controllers' ], static function ($routes) {
    $routes->get('(:segment)',           	'MasterSettingController::index/$1');
    $routes->post('(:segment)/datatable', 	'MasterSettingController::datatable/$1');
    $routes->get('(:segment)/form',      	'MasterSettingController::form/$1');
    $routes->post('(:segment)/save',     	'MasterSettingController::save/$1');
    $routes->post('(:segment)/delete',   	'MasterSettingController::delete/$1');
    $routes->get('(:segment)/children',  	'MasterSettingController::children/$1');
    $routes->get('dependent',            	'MasterSettingController::loadDependent');
});

$routes->group('acl', [ "filter" 	=> 'adminAcl', "namespace" => "\Modules\Master\Controllers"], function ($routes) {
	$routes->get('/', 							'Acl\Dashboard::index');
	$routes->get('permissions', 				'Acl\Permissions::index');
	$routes->post('permissions/create', 		'Acl\Permissions::create');
	$routes->post('permissions/update', 		'Acl\Permissions::update');
	$routes->post('permissions/delete', 		'Acl\Permissions::delete');
	$routes->get('groups', 						'Acl\Groups::index');
	$routes->post('groups/create', 				'Acl\Groups::create');
	$routes->post('groups/delete', 				'Acl\Groups::delete');
	$routes->post('groups/restore', 			'Acl\Groups::restore');
	$routes->post('groups/clone', 				'Acl\Groups::clone');
	$routes->get('matrix/(:segment)', 			'Acl\Matrix::edit/$1');
	$routes->post('matrix/(:segment)', 			'Acl\Matrix::save/$1');
	$routes->post('matrix/(:segment)/ajax', 	'Acl\Matrix::saveAjax/$1');
	$routes->post('tools/sync-permissions', 	'Acl\Tools::syncPermissions');
	$routes->get('users', 						'Acl\UserPermissions::users');
	$routes->get('users/datatable', 			'Acl\UserPermissions::datatable');
	$routes->get('user/(:num)', 				'Acl\UserPermissions::edit/$1');
	$routes->post('user/(:num)', 				'Acl\UserPermissions::save/$1');
	$routes->post('user/(:num)/ajax', 			'Acl\UserPermissions::saveAjax/$1');
	$routes->get('audit', 						'Acl\Audit::index');
	$routes->get('auth-audit', 					'Acl\AuthAudit::index');
});

$routes->group('salesform-access', ['namespace' => '\Modules\Master\Controllers'], function($routes){
    $routes->get('/', 					'SalesformAccess::index');
    $routes->get('resources', 			'SalesformAccess::resources');
    $routes->get('role-rules', 			'SalesformAccess::roleRules');
    $routes->post('role-save', 			'SalesformAccess::roleSave');
    $routes->get('user-overrides', 		'SalesformAccess::userOverrides');
    $routes->post('user-save', 			'SalesformAccess::userSave');
    $routes->get('conditions-ui',     	'SalesformAccess::conditionsUI');
    $routes->get('condition-fields',  	'SalesformAccess::conditionFields');
	$routes->get('conditions', 			'SalesformAccess::conditions');
    $routes->post('conditions-save', 	'SalesformAccess::conditionsSave');
	$routes->post('conditions-delete',	'SalesformAccess::conditionsDelete');
	$routes->get('effective', 			'SalesFormAccess::effective');
});


$routes->group('installation-detail-fields', ['namespace' => '\Modules\Master\Controllers\CustomField'], function($routes){
    $routes->get('/', 							'FieldBuilderController::index');
    $routes->get('custom-fields/create', 		'FieldBuilderController::create');
    $routes->get('custom-fields/edit/(:num)', 	'FieldBuilderController::edit/$1');
    $routes->post('custom-fields/save', 		'FieldBuilderController::save');
    $routes->get('custom-fields/delete/(:num)', 'FieldBuilderController::delete/$1');
});

$routes->group('custom-fields', ['namespace' => '\Modules\Master\Controllers\CustomField'], function($routes) {
    $routes->get('/', 						'FieldBuilderController::index');
    $routes->get('create', 					'FieldBuilderController::create');
    $routes->get('edit/(:num)', 			'FieldBuilderController::edit/$1');
    $routes->post('save', 					'FieldBuilderController::save');
    $routes->get('delete/(:num)', 			'FieldBuilderController::delete/$1');
	$routes->get('condition-field-meta', 	'FieldBuilderController::condition_field_meta');
});

$routes->post('custom-fields/save', '\Modules\Master\Controllers\CustomField\CustomFieldValueController::save');

$routes->group('master/product', ['namespace' => 'Modules\Master\Controllers\Product'], static function ($routes) {
    $routes->get('/', 							'ProductController::index');
    $routes->get('import-from-opensolar', 		'ProductController::import_product');
    $routes->post('search_product', 			'ProductController::search_product');
	$routes->post('import_selected', 			'ProductController::import_selected');
	$routes->post('product_list', 				'ProductController::product_list');
	$routes->post('product-data', 				'ProductController::productData');
	$routes->post('change_status', 				'ProductController::change_status');
	$routes->post('update_usable_capacity', 	'ProductController::update_usable_capacity');
	$routes->post('change_warranty_statement', 	'ProductController::change_warranty_statement');
	$routes->post('upload_action', 				'ProductController::upload_action');
	$routes->post('delete_document', 			'ProductController::delete_document');
	$routes->get('add-manually', 				'ProductController::add_manually');
	$routes->post('autosuggest', 				'ProductController::autosuggest');
	$routes->post('cascade-options', 			'ProductController::cascadeOptions');
	$routes->post('bulk_manual_save', 			'ProductController::bulk_manual_save');
	
	$routes->post('product-dependency', 		'ProductController::product_dependency_form');
    $routes->post('product_dependency_save', 	'ProductController::product_dependency_save');
    $routes->get('brands_by_pid', 				'ProductController::brands_by_pid');
	$routes->get('sizes_by_pid_brand', 			'ProductController::sizes_by_pid_brand');
	$routes->get('models_by_filter', 			'ProductController::models_by_filter');

	// Brand management
	$routes->get('brands', 						'ProductController::brands');
	$routes->post('brand-save', 				'ProductController::brandSave');
});

$routes->group('mail-templates', [ 
		'filter' 	=> 'adminAcl:perm,master.email_template.view',
		'namespace' => '\Modules\Master\Controllers'
	], function($routes) {
    $routes->get('/', 					'MailTemplates::index');
    $routes->get('(:segment)', 			'MailTemplates::index/$1');
    $routes->get('(:segment)/create', 	'MailTemplates::create/$1');
    $routes->post('(:segment)/create', 	'MailTemplates::store/$1');
    $routes->get('edit/(:num)', 		'MailTemplates::edit/$1');
    $routes->post('edit/(:num)', 		'MailTemplates::update/$1');
    $routes->get('preview/(:num)', 		'MailTemplates::preview/$1');
    $routes->post('preview/(:num)', 	'MailTemplates::previewRender/$1');
    $routes->post('duplicate/(:num)', 	'MailTemplates::duplicate/$1');
    $routes->post('delete/(:num)', 		'MailTemplates::delete/$1');
});

$routes->group('placeholders', [
		'filter' 	=> 'adminAcl:perm,master.email_template.view',
		'namespace' => '\Modules\Master\Controllers'
	], function($routes) {
	$routes->get('/', 'PlaceholdersController::list');
});

$routes->group('sms-templates', [
		'filter' 	=> 'adminAcl:perm,master.sms_template.view',
		'namespace' => '\Modules\Master\Controllers'
	], function($routes) {
	$routes->get('/', 'SmsTemplates::index');
    $routes->match(['GET','POST'], 'create', 'SmsTemplates::create');
    $routes->match(['GET','POST'], 'edit/(:num)', 'SmsTemplates::edit/$1');
    $routes->post('delete/(:num)', 'SmsTemplates::delete/$1');
});

$routes->group('master/image-gallery', [ 'namespace' => '\Modules\Master\Controllers' ], function($routes) {
	$routes->get('folders', 								'ImageGallery::folders');
	$routes->get('folder/create', 							'ImageGallery::createFolder');
	$routes->post('folder/save', 							'ImageGallery::saveFolder');
	$routes->get('folder/(:num)/products', 					'ImageGallery::products/$1');
	$routes->post('folder/(:num)/products', 				'ImageGallery::saveProducts/$1');
	$routes->get('folder/(:num)/acl', 						'ImageGallery::acl/$1');
	$routes->post('folder/(:num)/acl/group', 				'ImageGallery::saveGroupAcl/$1');
	$routes->post('folder/(:num)/acl/user', 				'ImageGallery::saveUserAcl/$1');
	$routes->get('folder/(:num)/edit',                     	'ImageGallery::editFolder/$1');
	$routes->post('folder/(:num)/toggle',                  	'ImageGallery::toggleFolderStatus/$1');
	$routes->post('folder/(:num)/acl/group/delete/(:num)', 	'ImageGallery::deleteGroupAcl/$1/$2');
	$routes->post('folder/(:num)/acl/user/delete/(:num)',  	'ImageGallery::deleteUserAcl/$1/$2');
});

$routes->group('tasks', [
	'filter' => [ 'permission:master.tasks.manage'],
	'namespace' => 'Modules\Master\Controllers\Task'], function($routes) {
		// Task Master
		$routes->get('/',              			'TaskMasterController::index');
		$routes->post('task_form',     			'TaskMasterController::task_form');
		$routes->post('task_form_post',			'TaskMasterController::task_form_post');
		$routes->post('delete/(:num)/(:num)', 	'TaskMasterController::delete/$1/$2');

		// Task Rules (mapping)
		$routes->get( 'task-rules',             			'TaskRuleController::index');
		$routes->get( 'task-rules/create',      			'TaskRuleController::create');
		$routes->post('task-rules/create',      			'TaskRuleController::create');
		$routes->get( 'task-rules/edit/(:num)', 			'TaskRuleController::edit/$1');
		$routes->post('task-rules/edit/(:num)', 			'TaskRuleController::edit/$1');
		$routes->post('task-rules/delete/(:num)/(:num)', 	'TaskRuleController::delete/$1/$2');
});


$routes->group('master/leads-view', [ 'namespace' => 'Modules\Master\Controllers\LeadsView' ], function($routes) {
    $routes->get('/', 								'LeadViewController::index');
    $routes->get('load-role/(:num)/(:segment)', 	'LeadViewController::loadRoleView/$1/$2');
    $routes->post('save', 							'LeadViewController::saveRoleView');
	
	// $routes->get('search-fields', 					'SearchFieldController::index');
    // $routes->get('search-fields/create', 			'SearchFieldController::create');
    // $routes->post('search-fields/store', 			'SearchFieldController::store');
    // $routes->get('search-fields/edit/(:num)', 		'SearchFieldController::edit/$1');
    // $routes->post('search-fields/update/(:num)', 	'SearchFieldController::update/$1');
    // $routes->get('search-fields/permissions', 		'SearchFieldController::permissions');
    // $routes->post('search-fields/permissions/save', 'SearchFieldController::savePermissions');
	
	
	// Search field groups
    $routes->get('search-field-groups', 					'SearchFieldGroupController::index');
    $routes->get('search-field-groups/create', 				'SearchFieldGroupController::create');
    $routes->post('search-field-groups/store', 				'SearchFieldGroupController::store');
    $routes->get('search-field-groups/edit/(:num)', 		'SearchFieldGroupController::edit/$1');
    $routes->post('search-field-groups/update/(:num)', 		'SearchFieldGroupController::update/$1');
    $routes->get('search-field-groups/delete/(:num)', 		'SearchFieldGroupController::delete/$1');

    // Search fields
    $routes->get('search-fields', 							'SearchFieldController::index');
    $routes->get('search-fields/create', 					'SearchFieldController::create');
    $routes->post('search-fields/store', 					'SearchFieldController::store');
    $routes->get('search-fields/edit/(:num)', 				'SearchFieldController::edit/$1');
    $routes->post('search-fields/update/(:num)', 			'SearchFieldController::update/$1');
    $routes->get('search-fields/delete/(:num)', 			'SearchFieldController::delete/$1');

    // Permissions
    $routes->get('search-permissions/roles', 				'SearchFieldPermissionController::rolePermissions');
    $routes->get('search-permissions/roles/(:num)', 		'SearchFieldPermissionController::getRolePermissions/$1');
    $routes->post('search-permissions/roles/(:num)/save', 	'SearchFieldPermissionController::saveRolePermissions/$1');
    $routes->post('search-permissions/roles/(:num)/reset', 	'SearchFieldPermissionController::resetRolePermissions/$1');

    $routes->get('search-permissions/users', 				'SearchFieldPermissionController::userPermissions');
    $routes->get('search-permissions/users/(:num)', 		'SearchFieldPermissionController::getUserPermissions/$1');
    $routes->post('search-permissions/users/(:num)/save', 	'SearchFieldPermissionController::saveUserPermissions/$1');
    $routes->post('search-permissions/users/(:num)/reset', 	'SearchFieldPermissionController::resetUserPermissions/$1');
	
	
});

$routes->group('master/lead-actions', [ 'namespace' => 'Modules\Master\Controllers\LeadsView' ], function($routes) {
    $routes->get('/', 								'LeadActionController::index');
    $routes->post('save-action', 					'LeadActionController::saveAction');
    $routes->post('delete-action', 					'LeadActionController::deleteAction');
    $routes->post('save-sort', 						'LeadActionController::saveSort');
    $routes->get('role-config', 					'LeadActionController::roleConfig');
    $routes->post('save-role-config', 				'LeadActionController::saveRoleConfig');
});

// Combined Lead List Configuration (2-step: Columns + Actions)
$routes->group('master/lead-config', [ 'namespace' => 'Modules\Master\Controllers\LeadsView' ], function($routes) {
    $routes->get('/',                                'LeadConfigController::index');
    $routes->get('load-columns/(:num)/(:segment)',   'LeadConfigController::loadColumns/$1/$2');
    $routes->get('load-actions',                     'LeadConfigController::loadActions');
    $routes->post('save',                            'LeadConfigController::save');
    $routes->post('save-action',                     'LeadConfigController::saveAction');
    $routes->post('delete-action',                   'LeadConfigController::deleteAction');
    $routes->post('save-sort',                       'LeadConfigController::saveSort');
});

// ─── Sidebar Menu Management ───
$routes->group('master/sidebar-menu', ['namespace' => 'Modules\Master\Controllers', 'filter' => 'permission:master.sidebar_menu.manage'], function ($routes) {
    $routes->get('/',                   'SidebarMenuController::index');
    $routes->get('load-role/(:num)',    'SidebarMenuController::loadRole/$1');
    $routes->get('load-sort/(:num)',    'SidebarMenuController::loadSort/$1');
    $routes->post('save-role/(:num)',   'SidebarMenuController::saveRole/$1');
    $routes->post('save-sort/(:num)',   'SidebarMenuController::saveSort/$1');
});

// ─── Installer URL Management ───
$routes->group('master/installer', ['namespace' => 'Modules\Master\Controllers', 'filter' => 'session'], function ($routes) {
    $routes->post('generate-url',    'InstallerController::generateUrl');
    $routes->post('revoke-url',      'InstallerController::revokeUrl');
    $routes->post('share-url',       'InstallerController::shareUrl');
    $routes->get('detail',           'InstallerController::detail');
    $routes->get('expiring-licenses','InstallerController::expiringLicenses');
});

// ─── Individual Status (role-based lead statuses) ───
$routes->group('master/individual-status', ['namespace' => 'Modules\Master\Controllers', 'filter' => 'session'], function ($routes) {
    $routes->get('/',              'IndividualStatus::index');
    $routes->post('datatable',    'IndividualStatus::datatable');
    $routes->get('get/(:num)',    'IndividualStatus::get/$1');
    $routes->post('save',         'IndividualStatus::save');
    $routes->post('toggle',       'IndividualStatus::toggle');
    $routes->post('update-order', 'IndividualStatus::updateOrder');
    $routes->get('for-role',      'IndividualStatus::forRole');
});




