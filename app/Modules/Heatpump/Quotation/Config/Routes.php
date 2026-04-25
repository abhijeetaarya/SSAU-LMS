<?php

/*
|--------------------------------------------------------------------------
| Heatpump Quotation Routes
|--------------------------------------------------------------------------
*/

// Internal (authenticated) routes
$routes->group('hp/quotation', [
    'namespace' => 'Modules\Heatpump\Quotation\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.quotation.view',
], function ($routes) {
    $routes->get('(:num)',              'HpQuotationController::preview/$1');
    $routes->get('download/(:num)',     'HpQuotationController::download/$1');
    $routes->get('send/(:num)',         'HpQuotationController::composeSend/$1');
    $routes->post('send/(:num)',        'HpQuotationController::sendQuotation/$1');
});

// Public customer-facing routes (no auth, encrypted lead_id)
$routes->group('hp-customer', [
    'namespace' => 'Modules\Heatpump\Quotation\Controllers',
], function ($routes) {
    $routes->get('approval/(:segment)',             'HpCustomerQuotationController::view/$1');
    $routes->post('approval/(:segment)/approve',    'HpCustomerQuotationController::approve/$1');
    $routes->post('approval/(:segment)/reject',     'HpCustomerQuotationController::reject/$1');
});
