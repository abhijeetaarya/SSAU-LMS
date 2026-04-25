<?php

$routes->group('hp/rebate-leads', [
    'namespace' => 'Modules\Heatpump\RebateLeads\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.leads.view',
], function ($routes) {
    $routes->get('/',                   'HpRebateLeadsController::index');
    $routes->post('datatable',          'HpRebateLeadsController::datatable');
    $routes->post('update-status',      'HpRebateLeadsController::updateStatus');
    $routes->get('export',              'HpRebateLeadsController::export');
});
