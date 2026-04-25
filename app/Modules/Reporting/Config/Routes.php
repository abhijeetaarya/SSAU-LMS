<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Admin: Reporting Settings (Data Sources, Columns, Metrics, Joins)
$routes->group('reporting/admin/settings', ['namespace' => 'Modules\Reporting\Controllers', 'filter' => 'adminAcl:perm,report.manage'], function ($routes) {
    $routes->get('/',                       'ReportingSettingsController::index');
    $routes->get('sources/form',            'ReportingSettingsController::sourceForm');
    $routes->post('sources/save',           'ReportingSettingsController::sourceSave');
    $routes->post('sources/delete',         'ReportingSettingsController::sourceDelete');
    $routes->post('sources/toggle',         'ReportingSettingsController::sourceToggle');
    $routes->get('source/(:num)',           'ReportingSettingsController::sourceDetail/$1');
    $routes->get('columns/form',            'ReportingSettingsController::columnForm');
    $routes->post('columns/save',           'ReportingSettingsController::columnSave');
    $routes->post('columns/delete',         'ReportingSettingsController::columnDelete');
    $routes->get('metrics/form',            'ReportingSettingsController::metricForm');
    $routes->post('metrics/save',           'ReportingSettingsController::metricSave');
    $routes->post('metrics/delete',         'ReportingSettingsController::metricDelete');
    $routes->get('joins/form',              'ReportingSettingsController::joinForm');
    $routes->post('joins/save',             'ReportingSettingsController::joinSave');
    $routes->post('joins/delete',           'ReportingSettingsController::joinDelete');
    // Row Actions
    $routes->get('row-actions/(:num)',      'ReportingSettingsController::rowActions/$1');
    $routes->get('row-actions/form',        'ReportingSettingsController::rowActionForm');
    $routes->post('row-actions/save',       'ReportingSettingsController::rowActionSave');
    $routes->post('row-actions/delete',     'ReportingSettingsController::rowActionDelete');
});

// Admin: Report Builder
$routes->group('reporting/admin', ['namespace' => 'Modules\Reporting\Controllers', 'filter' => 'adminAcl:perm,report.manage'], function ($routes) {
    $routes->get('/',                  'ReportingAdminController::index');
    $routes->get('create',             'ReportingAdminController::create');
    $routes->get('edit/(:num)',        'ReportingAdminController::edit/$1');
    $routes->get('metadata',           'ReportingAdminController::metadata');
    $routes->post('preview',           'ReportingAdminController::preview');
    $routes->post('store',             'ReportingAdminController::store');
    $routes->post('update/(:num)',     'ReportingAdminController::update/$1');
    $routes->post('delete/(:num)',     'ReportingAdminController::delete/$1');
    $routes->post('duplicate/(:num)',  'ReportingAdminController::duplicate/$1');
    $routes->get('search-users',       'ReportingAdminController::searchUsers');
    $routes->get('health',             'ReportingAdminController::health');

    // Schedules
    $routes->get('schedules',                'ReportingAdminController::schedules');
    $routes->get('schedules/form',           'ReportingAdminController::scheduleForm');
    $routes->post('schedules/save',          'ReportingAdminController::scheduleSave');
    $routes->post('schedules/delete/(:num)', 'ReportingAdminController::scheduleDelete/$1');
    $routes->post('schedules/toggle/(:num)', 'ReportingAdminController::scheduleToggle/$1');
    $routes->get('schedules/runs/(:num)',    'ReportingAdminController::scheduleRuns/$1');
    $routes->get('schedules/run-history',    'ReportingAdminController::runHistory');
});

// Dashboards
$routes->group('reporting/dashboards', ['namespace' => 'Modules\Reporting\Controllers'], function ($routes) {
    $routes->get('/',                       'DashboardController::index');
    $routes->get('view/(:segment)',         'DashboardController::view/$1');
    $routes->get('form',                    'DashboardController::dashboardForm');
    $routes->post('create',                 'DashboardController::create');
    $routes->post('update/(:num)',          'DashboardController::update/$1');
    $routes->post('delete/(:num)',          'DashboardController::delete/$1');
    // Widgets
    $routes->get('widget-data/(:num)',      'DashboardController::widgetData/$1');
    $routes->get('widget-form',             'DashboardController::widgetForm');
    $routes->post('add-widget',             'DashboardController::addWidget');
    $routes->post('update-widget/(:num)',   'DashboardController::updateWidget/$1');
    $routes->post('delete-widget/(:num)',   'DashboardController::deleteWidget/$1');
    $routes->post('reorder-widgets',        'DashboardController::reorderWidgets');
});

// User: Report Viewer
$routes->group('reporting', ['namespace' => 'Modules\Reporting\Controllers'], function ($routes) {
    $routes->get('/',                       'ReportingViewController::index');
    $routes->get('view/(:segment)',         'ReportingViewController::view/$1');
    $routes->post('data/(:segment)',        'ReportingViewController::data/$1');
    $routes->get('chart-data/(:segment)',   'ReportingViewController::chartData/$1');
    $routes->get('export/(:segment)',       'ReportingViewController::export/$1');
    $routes->post('export-async/(:segment)', 'ReportingViewController::exportAsync/$1');
    $routes->get('export-leads/(:segment)', 'ReportingViewController::exportLeads/$1');
    $routes->get('export-history',          'ReportingViewController::exportHistory');
    $routes->get('download-export/(:num)',  'ReportingViewController::downloadExport/$1');
    // Drill-down & Row Actions
    $routes->post('drill-down/(:segment)',  'ReportingViewController::drillDown/$1');
    $routes->post('row-actions/(:segment)', 'ReportingViewController::rowActions/$1');
});
