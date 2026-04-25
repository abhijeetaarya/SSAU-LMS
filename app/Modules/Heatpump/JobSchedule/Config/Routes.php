<?php

/*
|--------------------------------------------------------------------------
| Heatpump Job Schedule Routes (Public — no auth required)
|--------------------------------------------------------------------------
| Installers access via unique URL. No session auth filter.
*/

$routes->group('hp-job-schedule', [
    'namespace' => 'Modules\Heatpump\JobSchedule\Controllers',
], function ($routes) {
    $routes->get('(:segment)',                       'HpJobScheduleController::index/$1');
    $routes->post('(:segment)/leads',                'HpJobScheduleController::leadsList/$1');
    $routes->post('(:segment)/lead-detail',          'HpJobScheduleController::leadDetail/$1');
    $routes->post('(:segment)/update-date',          'HpJobScheduleController::updateDate/$1');
    $routes->post('(:segment)/mark-installed',       'HpJobScheduleController::markInstalled/$1');
    $routes->post('(:segment)/upload',               'HpJobScheduleController::uploadFile/$1');
    $routes->post('(:segment)/submit-invoice',       'HpJobScheduleController::submitInvoice/$1');
});
