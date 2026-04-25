<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('sms', ['namespace' => 'Modules\Sms\Controllers'], function ($routes) {
    $routes->get('(:num)',              'SmsController::compose/$1');
    $routes->post('(:num)/send',       'SmsController::send/$1');
    $routes->post('(:num)/preview',    'SmsController::preview/$1');
    $routes->post('save-template',     'SmsController::saveTemplate');
    $routes->get('(:num)/history',     'SmsController::history/$1');
});
