<?php

$routes->group('comm-log', ['namespace' => 'Modules\CommLog\Controllers', 'filter' => 'adminAcl:perm,utility.communication_log'], function ($routes) {
    $routes->get('/',                'CommLogController::dashboard');
    $routes->get('email',            'CommLogController::emailLogs');
    $routes->get('sms',              'CommLogController::smsLogs');
    $routes->post('email/datatable', 'CommLogController::emailDatatable');
    $routes->post('sms/datatable',   'CommLogController::smsDatatable');
    $routes->get('stats',            'CommLogController::stats');
    $routes->get('email/detail/(:num)', 'CommLogController::emailDetail/$1');
});
