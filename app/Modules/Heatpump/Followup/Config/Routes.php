<?php

$routes->group('hp/followup', [
    'namespace' => 'Modules\Heatpump\Followup\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.access',
], function ($routes) {
    $routes->get('(:num)',          'HpFollowupController::list/$1');
    $routes->post('save',           'HpFollowupController::save');
    $routes->post('delete',         'HpFollowupController::delete');
});
