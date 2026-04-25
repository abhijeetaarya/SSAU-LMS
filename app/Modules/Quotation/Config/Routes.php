<?php

/**
 * ─── Internal Quotation Routes (Auth required) ───
 */
$routes->group('quotation', ['namespace' => 'Modules\Quotation\Controllers', 'filter' => 'adminAcl:denyperm,leads.vendor_only_access'], function ($routes) {
    $routes->get('/',                   'QuotationController::dashboard');
    $routes->get('reports',             'QuotationController::reports');
    $routes->post('quick-sms',          'QuotationController::quickSms');
    $routes->post('send-reminder',       'QuotationController::sendReminder');
    $routes->get('versions/(:num)',     'QuotationController::versions/$1');
    $routes->get('(:num)',              'QuotationController::index/$1');
    $routes->get('download/(:num)',     'QuotationController::download/$1');
    $routes->get('send/(:num)',         'QuotationController::sendQuotation/$1');
    $routes->post('send/(:num)',        'QuotationController::sendQuotation/$1');
});

/**
 * ─── Email Open Tracking (No auth, pixel) ───
 */
$routes->get('track/email-open/(:segment)', '\Modules\Quotation\Controllers\TrackingController::emailOpen/$1');

/**
 * ─── Public Customer Routes (No auth, encrypted lead_id) ───
 */
$routes->get('customer/portal/(:segment)',              '\Modules\Quotation\Controllers\CustomerPortalController::index/$1');
$routes->get('shareddocument/(:segment)',               '\Modules\Quotation\Controllers\CustomerPortalController::index/$1');
$routes->get('upload-document/(:segment)',              '\Modules\Quotation\Controllers\CustomerPortalController::uploadPage/$1');
$routes->post('upload-document-process',                '\Modules\Quotation\Controllers\CustomerPortalController::uploadDocumentBatch');
$routes->get('customer/portal/(:segment)/documents',       '\Modules\Quotation\Controllers\CustomerPortalController::sharedDocuments/$1');
$routes->get('customer/portal/(:segment)/documents/download-all', '\Modules\Quotation\Controllers\CustomerPortalController::downloadAllDocuments/$1');
$routes->get('customer/portal/(:segment)/doc-categories', '\Modules\Quotation\Controllers\CustomerPortalController::docCategories/$1');
$routes->post('customer/portal/(:segment)/upload-document', '\Modules\Quotation\Controllers\CustomerPortalController::uploadDocument/$1');
$routes->post('customer/portal/(:segment)/delete-document', '\Modules\Quotation\Controllers\CustomerPortalController::deleteDocument/$1');
$routes->post('customer/approval/(:segment)/approve',  '\Modules\Quotation\Controllers\CustomerQuotationController::approve/$1');
$routes->post('customer/approval/(:segment)/reject',   '\Modules\Quotation\Controllers\CustomerQuotationController::reject/$1');
$routes->post('customer/approval/(:segment)/reopen',   '\Modules\Quotation\Controllers\CustomerQuotationController::requestReopen/$1');
$routes->get('customer/approval/(:segment)',           '\Modules\Quotation\Controllers\CustomerQuotationController::view/$1');
