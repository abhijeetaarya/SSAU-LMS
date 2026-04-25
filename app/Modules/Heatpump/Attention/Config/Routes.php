<?php

$routes->group('hp/attention', [
    'namespace' => 'Modules\Heatpump\Attention\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.access',
], function ($routes) {
    $routes->get('/',               'HpAttentionController::index');
    $routes->post('datatable',      'HpAttentionController::datatable');
    $routes->post('create',         'HpAttentionController::create');
    $routes->post('resolve',        'HpAttentionController::resolve');
});
