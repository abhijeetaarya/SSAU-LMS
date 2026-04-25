<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Report Builder (admin)
$routes->group('reports/builder', ['namespace' => 'Modules\Report\Controllers', 'filter' => 'adminAcl:perm,report.manage'], function ($routes) {
    $routes->get('/',                   'ReportBuilderController::index');
    $routes->get('create',              'ReportBuilderController::create');
    $routes->post('store',              'ReportBuilderController::store');
    $routes->get('edit/(:num)',         'ReportBuilderController::edit/$1');
    $routes->post('update/(:num)',      'ReportBuilderController::update/$1');
    $routes->post('delete/(:num)',      'ReportBuilderController::delete/$1');
    $routes->post('restore/(:num)',    'ReportBuilderController::restore/$1');
    $routes->post('duplicate/(:num)',   'ReportBuilderController::duplicate/$1');
    $routes->get('meta',                'ReportBuilderController::meta');
    $routes->get('tables',              'ReportBuilderController::tables');
    $routes->get('columns/(:segment)',  'ReportBuilderController::columns/$1');
    $routes->post('all-columns',        'ReportBuilderController::allColumns');
    $routes->post('preview',            'ReportBuilderController::preview');
    $routes->get('search-users',        'ReportBuilderController::searchUsers');
});

// Report Viewer (end-user)
$routes->group('reports', ['namespace' => 'Modules\Report\Controllers'], function ($routes) {
    $routes->get('/',                    'ReportController::index');
    $routes->get('view/(:segment)',      'ReportController::view/$1');
    $routes->post('data/(:segment)',     'ReportController::data/$1');
    $routes->get('export/(:segment)',    'ReportController::export/$1');
    $routes->get('chart-data/(:segment)','ReportController::chartData/$1');
});
