<?php

$routes->group('dashboard', ['namespace' => 'Modules\Dashboard\Controllers'], function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('vendor-demo', 'DashboardController::vendorDemo');
    $routes->post('load-widget', 'DashboardController::loadWidget');
    $routes->post('save-layout', 'DashboardController::saveLayout');
    $routes->post('toggle-widget', 'DashboardController::toggleWidget');
    $routes->get('available-widgets', 'DashboardController::availableWidgets');
    $routes->post('add-widget', 'DashboardController::addWidget');
});
