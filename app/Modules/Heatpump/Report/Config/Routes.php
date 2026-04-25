<?php

$routes->group('hp/report', [
    'namespace' => 'Modules\Heatpump\Report\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.report.view',
], function ($routes) {
    $routes->get('/',               'HpReportController::index');
    $routes->get('sales-rep',       'HpReportController::salesRep');
    $routes->post('sales-rep-data', 'HpReportController::salesRepData');
    $routes->get('vendor',          'HpReportController::vendor');
    $routes->post('vendor-data',    'HpReportController::vendorData');
    $routes->get('lead-assigned',   'HpReportController::leadAssigned');
    $routes->post('lead-assigned-data', 'HpReportController::leadAssignedData');
    $routes->get('invoices',        'HpReportController::invoices');
    $routes->post('invoices-data',  'HpReportController::invoicesData');
    $routes->get('export/(:segment)', 'HpReportController::export/$1');
});
