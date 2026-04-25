<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('complaint', ['namespace' => 'Modules\Complaint\Controllers', 'filter' => 'adminAcl:perm,sidebar.complaints'], function ($routes) {
    // Dashboard + List
    $routes->get('/',                       'ComplaintController::index');
    $routes->get('dashboard',               'ComplaintController::dashboard');

    // CRUD
    $routes->get('create/(:num)',           'ComplaintController::create/$1');       // create for lead
    $routes->post('store',                  'ComplaintController::store');
    $routes->get('detail/(:num)',           'ComplaintController::detail/$1');       // ticket detail
    $routes->post('update/(:num)',          'ComplaintController::update/$1');
    $routes->post('close',                  'ComplaintController::close');
    $routes->post('reopen',                 'ComplaintController::reopen');

    // AJAX
    $routes->post('feedback',               'ComplaintController::addFeedback');
    $routes->post('note',                   'ComplaintController::addNote');
    $routes->post('upload-file',            'ComplaintController::uploadFile');
    $routes->post('delete-file',            'ComplaintController::deleteFile');
    $routes->get('questions/(:num)',        'ComplaintController::questions/$1');    // AJAX questions by purpose
    $routes->get('solutions/(:num)',        'ComplaintController::solutions/$1');    // AJAX solutions by purpose
    $routes->get('search-lead',             'ComplaintController::searchLead');      // AJAX lead search
    $routes->get('activity/(:num)',         'ComplaintController::activityLog/$1');  // AJAX audit log

    // Warranty
    $routes->get('warranty/(:num)',         'WarrantyController::index/$1');         // warranty form
    $routes->post('warranty/save',          'WarrantyController::save');
    $routes->post('warranty/create',        'WarrantyController::create');           // create from ticket
    $routes->post('warranty/upload-doc',    'WarrantyController::uploadDoc');
    $routes->post('warranty/delete-doc',    'WarrantyController::deleteDoc');

    // Invoice
    $routes->get('invoice/(:num)',          'InvoiceController::preview/$1');
    $routes->get('invoice/download/(:num)', 'InvoiceController::download/$1');
    $routes->post('invoice/save',           'InvoiceController::save');
    $routes->post('invoice/delete',         'InvoiceController::delete');
    $routes->post('invoice/send-email',     'InvoiceController::sendEmail');

    // Master settings
    $routes->get('settings',                'ComplaintSettingsController::index');
    $routes->post('settings/source',        'ComplaintSettingsController::sourceAction');
    $routes->post('settings/purpose',       'ComplaintSettingsController::purposeAction');
    $routes->post('settings/question',      'ComplaintSettingsController::questionAction');
    $routes->post('settings/solution',      'ComplaintSettingsController::solutionAction');
    $routes->post('settings/warranty-status','ComplaintSettingsController::warrantyStatusAction');
    $routes->post('settings/doc-category',  'ComplaintSettingsController::docCategoryAction');
    $routes->post('settings/sla',           'ComplaintSettingsController::slaAction');
    $routes->post('settings/ticket-status', 'ComplaintSettingsController::ticketStatusAction');
});

// Customer portal (no auth)
$routes->group('complaint-portal', ['namespace' => 'Modules\Complaint\Controllers'], function ($routes) {
    $routes->get('(:segment)',              'CustomerPortalController::view/$1');
    $routes->post('(:segment)/comment',     'CustomerPortalController::addComment/$1');
    $routes->post('(:segment)/upload',      'CustomerPortalController::uploadFile/$1');
    $routes->post('(:segment)/csat',        'CustomerPortalController::submitCsat/$1');
});
