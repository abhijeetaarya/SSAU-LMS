<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('email', ['namespace' => 'Modules\Email\Controllers', 'filter' => 'adminAcl:denyperm,leads.vendor_only_access'], function ($routes) {
    $routes->get('(:num)',                      'EmailController::compose/$1');
    $routes->get('document-reposetory/(:num)',  'EmailController::compose/$1/repository');
    $routes->post('(:num)/send',                'EmailController::send/$1');
    $routes->get('(:num)/history',              'EmailController::history/$1');
    $routes->post('load-template',              'EmailController::loadTemplate');
});

// Tracking pixel — no auth
$routes->get('track/mail-open/(:segment)/(:num)', '\Modules\Email\Controllers\EmailTrackingController::open/$1/$2');
