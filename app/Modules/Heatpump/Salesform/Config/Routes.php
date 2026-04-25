<?php

/*
|--------------------------------------------------------------------------
| Heatpump Salesform Routes
|--------------------------------------------------------------------------
*/

$routes->group('hp/salesform', [
    'namespace' => 'Modules\Heatpump\Salesform\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.salesform.view',
], function ($routes) {
    $routes->get('(:num)',                  'HpSalesformController::index/$1');
    $routes->get('section/(:num)/(:any)',   'HpSalesformController::section/$1/$2');
    $routes->post('save',                   'HpSalesformController::save');
    $routes->post('update-field',           'HpSalesformController::updateField');
});

$routes->group('hp/salesform-api', [
    'namespace' => 'Modules\Heatpump\Salesform\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.salesform.view',
], function ($routes) {
    // Payment
    $routes->post('payment-form',           'HpSalesformAjaxController::paymentForm');
    $routes->post('payment-save',           'HpSalesformAjaxController::paymentSave');
    $routes->post('payment-delete',         'HpSalesformAjaxController::paymentDelete');

    // Extras & Discounts
    $routes->post('extra-save',             'HpSalesformAjaxController::extraSave');
    $routes->post('extra-delete',           'HpSalesformAjaxController::extraDelete');
    $routes->post('discount-save',          'HpSalesformAjaxController::discountSave');
    $routes->post('discount-delete',        'HpSalesformAjaxController::discountDelete');

    // Tasks
    $routes->post('task-complete',          'HpSalesformAjaxController::taskComplete');

    // Remarks
    $routes->post('remark-save',            'HpSalesformAjaxController::remarkSave');
    $routes->get('remarks/(:num)',          'HpSalesformAjaxController::remarksList/$1');

    // Commission
    $routes->post('commission-save',        'HpSalesformAjaxController::commissionSave');

    // Product cascade
    $routes->get('product-brands/(:num)',   'HpSalesformAjaxController::productBrands/$1');
    $routes->get('product-sizes/(:num)/(:num)', 'HpSalesformAjaxController::productSizes/$1/$2');
    $routes->get('product-models/(:num)/(:num)/(:num)', 'HpSalesformAjaxController::productModels/$1/$2/$3');
    $routes->get('product-detail/(:num)/(:num)/(:num)/(:num)', 'HpSalesformAjaxController::productDetail/$1/$2/$3/$4');

    // Status change
    $routes->post('status-change',          'HpSalesformAjaxController::statusChange');
});
