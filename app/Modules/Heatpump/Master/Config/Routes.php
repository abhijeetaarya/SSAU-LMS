<?php

$routes->group('hp/master', [
    'namespace' => 'Modules\Heatpump\Master\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.access',
], function ($routes) {
    // Sync HP permissions (superadmin only — bootstrap route)
    $routes->get('sync-permissions', 'HpMasterController::syncPermissions');

    // HP Sidebar Menu management
    $routes->get('sidebar-menu',                    'HpSidebarMenuController::index');
    $routes->get('sidebar-menu/load-role/(:num)',   'HpSidebarMenuController::loadRole/$1');
    $routes->post('sidebar-menu/save-role/(:num)',  'HpSidebarMenuController::saveRole/$1');
    $routes->post('sidebar-menu/save-sort',         'HpSidebarMenuController::saveSort');

    // HP Leads View (column visibility per role)
    $routes->get('leads-view',                          'HpLeadViewController::index');
    $routes->get('leads-view/load-role/(:num)/(:segment)', 'HpLeadViewController::loadRoleView/$1/$2');
    $routes->post('leads-view/save',                    'HpLeadViewController::saveRoleView');

    // HP Lead Actions (row/toolbar actions per role)
    $routes->get('lead-actions',                    'HpLeadActionController::index');
    $routes->post('lead-actions/save-action',       'HpLeadActionController::saveAction');
    $routes->post('lead-actions/delete-action',     'HpLeadActionController::deleteAction');
    $routes->post('lead-actions/save-sort',         'HpLeadActionController::saveSort');
    $routes->get('lead-actions/role-config',        'HpLeadActionController::roleConfig');
    $routes->post('lead-actions/save-role-config',  'HpLeadActionController::saveRoleConfig');

    // HP Search Fields (advance search field definitions)
    $routes->get('search-fields',                   'HpSearchFieldController::index');
    $routes->get('search-fields/create',            'HpSearchFieldController::create');
    $routes->post('search-fields/store',            'HpSearchFieldController::store');
    $routes->get('search-fields/edit/(:num)',       'HpSearchFieldController::edit/$1');
    $routes->post('search-fields/update/(:num)',    'HpSearchFieldController::update/$1');
    $routes->get('search-fields/delete/(:num)',     'HpSearchFieldController::delete/$1');

    // HP Salesform Access (section access per role/user)
    $routes->get('salesform-access',                'HpSalesformAccessController::index');
    $routes->get('salesform-access/resources',      'HpSalesformAccessController::resources');
    $routes->get('salesform-access/role-rules',     'HpSalesformAccessController::roleRules');
    $routes->post('salesform-access/role-save',     'HpSalesformAccessController::roleSave');
    $routes->get('salesform-access/user-overrides', 'HpSalesformAccessController::userOverrides');
    $routes->post('salesform-access/user-save',     'HpSalesformAccessController::userSave');
    $routes->get('salesform-access/conditions',     'HpSalesformAccessController::conditions');
    $routes->post('salesform-access/conditions-save',   'HpSalesformAccessController::conditionsSave');
    $routes->post('salesform-access/conditions-delete', 'HpSalesformAccessController::conditionsDelete');

    // HP Master CRUD index
    $routes->get('/',                       'HpMasterController::index');

    // HP Master CRUD — generic catch-all (regex excludes known management prefixes)
    $routes->get('([a-z_]+)',              'HpMasterController::listView/$1', ['priority' => 100]);
    $routes->post('([a-z_]+)/datatable',   'HpMasterController::datatable/$1', ['priority' => 100]);
    $routes->post('([a-z_]+)/save',        'HpMasterController::save/$1', ['priority' => 100]);
    $routes->post('([a-z_]+)/delete',      'HpMasterController::delete/$1', ['priority' => 100]);
});
