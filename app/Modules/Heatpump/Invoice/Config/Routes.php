<?php

/*
|--------------------------------------------------------------------------
| Heatpump Invoice Routes
|--------------------------------------------------------------------------
*/

$routes->group('hp/invoice', [
    'namespace' => 'Modules\Heatpump\Invoice\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.invoice.view',
], function ($routes) {
    $routes->get('/',                   'HpInvoiceController::dashboard');
    $routes->post('datatable',          'HpInvoiceController::datatable');
    $routes->post('summary',            'HpInvoiceController::summary');
    $routes->post('form',               'HpInvoiceController::form');
    $routes->post('save',               'HpInvoiceController::save');
    $routes->post('delete',             'HpInvoiceController::deleteInvoice');
    $routes->post('verify',             'HpInvoiceController::verify');
    $routes->post('payment-form',       'HpInvoiceController::paymentForm');
    $routes->post('record-payment',     'HpInvoiceController::recordPayment');
    $routes->post('delete-payment',     'HpInvoiceController::deletePayment');
    $routes->post('upload-file',        'HpInvoiceController::uploadFile');
    $routes->get('export',              'HpInvoiceController::export');
});
