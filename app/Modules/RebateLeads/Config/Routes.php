<?php

$routes->group('rebate-leads', ['namespace' => 'Modules\RebateLeads\Controllers', 'filter' => 'adminAcl:perm,leads.rebate_leads_access'], function ($routes) {
    $routes->get('/',                'RebateLeadsController::index');
    $routes->post('datatable',      'RebateLeadsController::datatable');
    $routes->get('status-counts',   'RebateLeadsController::statusCounts');
    $routes->post('status-counts',  'RebateLeadsController::statusCounts');
    $routes->post('metrics',        'RebateLeadsController::metrics');
    $routes->post('summary',        'RebateLeadsController::summary');
    $routes->post('update-status',  'RebateLeadsController::updateStatus');
    $routes->post('update-fields',  'RebateLeadsController::updateFields');
    $routes->post('mark-completed', 'RebateLeadsController::markCompleted');
    $routes->get('solarvic-statuses', 'RebateLeadsController::solarvicStatuses');
    $routes->get('bulk-upload',     'RebateLeadsController::bulkUpload');
    $routes->post('bulk-upload',    'RebateLeadsController::processBulkUpload');
});
