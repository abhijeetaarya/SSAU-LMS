<?php

$routes->group('hp/users', [
    'namespace' => 'Modules\Heatpump\Users\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.users.manage',
], function ($routes) {
    $routes->get('/',                       'HpUsersController::index');
    $routes->post('datatable',              'HpUsersController::datatable');
    $routes->post('save',                   'HpUsersController::save');
    $routes->post('toggle-status',          'HpUsersController::toggleStatus');
    $routes->post('generate-url',           'HpUsersController::generateUrl');
    $routes->post('send-schedule-email',    'HpUsersController::sendScheduleEmail');
    $routes->post('company-save',           'HpUsersController::companySave');
    $routes->get('companies',               'HpUsersController::companyList');
});
