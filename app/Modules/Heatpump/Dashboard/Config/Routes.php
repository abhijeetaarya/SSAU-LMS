<?php

$routes->group('hp/dashboard', [
    'namespace' => 'Modules\Heatpump\Dashboard\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.access',
], function ($routes) {
    $routes->get('/', 'HpDashboardController::index');
    $routes->post('load-widget', 'HpDashboardController::loadWidget');
    $routes->post('save-layout', 'HpDashboardController::saveLayout');
    $routes->post('toggle-widget', 'HpDashboardController::toggleWidget');
    $routes->get('available-widgets', 'HpDashboardController::availableWidgets');
    $routes->post('add-widget', 'HpDashboardController::addWidget');
});
