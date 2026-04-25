<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('boi-leads', ['namespace' => 'Modules\BoiLeads\Controllers', 'filter' => 'adminAcl:perm,sidebar.leads.boi'], function ($routes) {
    $routes->get('/',                  'BoiLeadsController::index');
    $routes->post('datatable',         'BoiLeadsController::datatable');
    $routes->post('lead-data/(:num)',  'BoiLeadsController::getLeadData/$1');
    $routes->post('add-reminder',      'BoiLeadsController::addReminder');
    $routes->post('add-remark',        'BoiLeadsController::addRemark');
    $routes->post('mark-resolved',     'BoiLeadsController::markResolved');
    $routes->post('mark-escalated',    'BoiLeadsController::markEscalated');
    $routes->post('reopen',            'BoiLeadsController::reopen');
    $routes->post('delete-reminder',   'BoiLeadsController::deleteReminder');
    $routes->get('export',             'BoiLeadsController::export');
});
