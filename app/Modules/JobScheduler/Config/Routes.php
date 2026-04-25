<?php

// Public customer satisfaction form (no auth required, encrypted lead ID in URL)
$routes->get('customer-satisfaction/thanks',                     '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::thanks');
$routes->get('customer-satisfaction/(:segment)/draw-panel',      '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::drawPanelLayout/$1');
$routes->get('customer-satisfaction/(:segment)/signature',       '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::signaturePage/$1');
$routes->get('customer-satisfaction/(:segment)',                  '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::index/$1');
$routes->post('customer-satisfaction/save-panel-layout',         '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::savePanelLayout');
$routes->post('customer-satisfaction/save-signature',            '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::saveSignature');
$routes->post('customer-satisfaction/save-field',                '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::saveField');
$routes->post('customer-satisfaction/submit',                    '\Modules\JobScheduler\Controllers\CustomerSatisfactionController::submit');

// Public installer job scheduler (no auth required)
$routes->group('job-schedule/(:segment)', ['namespace' => 'Modules\JobScheduler\Controllers'], function ($routes) {
    // Pages
    $routes->get('/',                    'JobScheduleController::index/$1');
    $routes->get('calendar',            'JobScheduleController::calendar/$1');
    $routes->get('job/(:num)',          'JobScheduleController::jobDetail/$1/$2');

    // AJAX API
    $routes->post('api/jobs',           'JobScheduleController::apiJobs/$1');
    $routes->post('api/schedule',       'JobScheduleController::apiSchedule/$1');
    $routes->post('api/delete-schedule','JobScheduleController::apiDeleteSchedule/$1');
    $routes->post('api/mark-installed', 'JobScheduleController::apiMarkInstalled/$1');
    $routes->post('api/upload-ces',     'JobScheduleController::apiUploadCes/$1');
    $routes->post('api/submit-invoice', 'JobScheduleController::apiSubmitInvoice/$1');
    $routes->post('api/copy-job',       'JobScheduleController::apiCopyJob/$1');
    $routes->post('api/send-email',     'JobScheduleController::apiSendEmail/$1');
    $routes->post('api/upload-logo',    'JobScheduleController::apiUploadLogo/$1');
    $routes->get('api/calendar-events', 'JobScheduleController::apiCalendarEvents/$1');
});
