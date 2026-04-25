<?php

// Customer invoice
$routes->group('invoice', ['namespace' => 'Modules\Invoice\Controllers', 'filter' => 'adminAcl:perm,sidebar.invoices'], function ($routes) {
    $routes->get('/',                   'InvoiceController::dashboard');
    $routes->post('datatable',          'InvoiceController::datatable');
    $routes->post('summary',            'InvoiceController::summary');
    $routes->post('form',               'InvoiceController::form');
    $routes->post('save',               'InvoiceController::save');
    $routes->get('search-lead',         'InvoiceController::searchLead');
    $routes->post('delete',             'InvoiceController::deleteInvoice');
    $routes->post('check-duplicate',    'InvoiceController::checkDuplicate');
    $routes->post('verify',             'InvoiceController::verify');
    $routes->post('payment-form',       'InvoiceController::paymentForm');
    $routes->post('record-payment',     'InvoiceController::recordPayment');
    $routes->post('delete-payment',     'InvoiceController::deletePayment');
    $routes->post('upload-file',        'InvoiceController::uploadFile');
    $routes->post('delete-file',        'InvoiceController::deleteFile');
    $routes->get('export',              'InvoiceController::export');
    // Customer invoice
    $routes->get('(:num)',              'CustomerInvoiceController::preview/$1');
    $routes->post('(:num)/generate',   'CustomerInvoiceController::generate/$1');
    $routes->post('(:num)/send',       'CustomerInvoiceController::send/$1');
    $routes->post('(:num)/download',   'CustomerInvoiceController::downloadPdf/$1');
    $routes->get('(:num)/view/(:num)', 'CustomerInvoiceController::download/$1/$2');
    $routes->get('(:num)/history',     'CustomerInvoiceController::history/$1');
});
