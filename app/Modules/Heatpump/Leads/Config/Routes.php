<?php

/*
|--------------------------------------------------------------------------
| Heatpump Leads Routes
|--------------------------------------------------------------------------
*/

// Saved-views / DataTable endpoints (must come before the catch-all)
$routes->group('hp/leads-saved-view', [
    'namespace' => 'Modules\Heatpump\Leads\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.leads.view',
], function ($routes) {
    $routes->get('views',           'HpSavedViews::views_list');
    $routes->get('show/(:num)',     'HpSavedViews::showView/$1');
    $routes->post('save',           'HpSavedViews::saveView');
    $routes->post('delete/(:num)',  'HpSavedViews::deleteView/$1');
    $routes->get('columns',         'HpSavedViews::columns');
    $routes->match(['GET','POST'], 'datatable', 'HpSavedViews::datatable');
});

// Import routes (must come before catch-all)
$routes->group('hp/leads/import', [
    'namespace' => 'Modules\Heatpump\Leads\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.leads.create',
], function ($routes) {
    $routes->get('/',       'HpLeadsImportController::index');
    $routes->post('upload', 'HpLeadsImportController::upload');
    $routes->post('commit', 'HpLeadsImportController::commit');
});

// Export
$routes->get('hp/leads/export', 'Modules\Heatpump\Leads\Controllers\HpLeadsImportController::export', [
    'filter' => 'adminAcl:perm,heatpump.leads.view',
]);

// Main leads routes
$routes->group('hp/leads', [
    'namespace' => 'Modules\Heatpump\Leads\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.leads.view',
], function ($routes) {
    $routes->get('/',                   'HpLeadsController::index');
    $routes->post('lead-form',          'HpLeadsController::lead_form');
    $routes->post('save',               'HpLeadsController::save');
    $routes->post('delete',             'HpLeadsController::delete');
    $routes->post('duplicate-leads',    'HpLeadsController::duplicate_leads');
    $routes->get('map/(:num)',          'HpLeadsController::open_gmap/$1');
    $routes->get('options/subsources/(:num)', 'HpLeadsController::subSources/$1');
    $routes->get('options/agents',      'HpLeadsController::agentsByVendor');

    // Catch-all for list keys: sales, boi, etc.
    $routes->get('(:segment)',          'HpLeadsController::index/$1');
});
