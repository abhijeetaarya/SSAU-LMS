<?php

$routes->group('vendors', [ 
	'filter' => 'permission:master.vendors.view',
	'namespace' => 'Modules\Vendors\Controllers'
], function ($routes) {
    $routes->get('/', 'VendorsController::index');
    $routes->post('load_form', 'VendorsController::load_form');
    $routes->post('form_post', 'VendorsController::form_post');
    $routes->post('list', 'VendorsController::vendors_list');
    $routes->post('datatable', 'VendorsController::datatable');
    $routes->post('change_status', 'VendorsController::change_status');
});