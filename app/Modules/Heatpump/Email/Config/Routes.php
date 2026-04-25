<?php

$routes->group('hp/email', [
    'namespace' => 'Modules\Heatpump\Email\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.access',
], function ($routes) {
    $routes->get('compose/(:num)',   'HpEmailController::compose/$1');
    $routes->post('send',            'HpEmailController::send');
    $routes->get('templates',        'HpEmailController::templates');
    $routes->get('template/(:num)',  'HpEmailController::templateDetail/$1');
});
