<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('write-to-us', ['namespace' => 'Modules\WriteToUs\Controllers'], function ($routes) {
    $routes->get('/',               'WriteToUsController::index');
    $routes->get('board',           'WriteToUsController::board');
    $routes->get('board-data',      'WriteToUsController::boardData');
    $routes->post('store',          'WriteToUsController::store');
    $routes->post('update/(:num)',  'WriteToUsController::update/$1');
    $routes->post('reply',          'WriteToUsController::reply');
    $routes->post('move',           'WriteToUsController::move');
    $routes->post('sort',           'WriteToUsController::sort');
    $routes->get('detail/(:num)',   'WriteToUsController::detail/$1');
    $routes->post('upload',         'WriteToUsController::upload');

    // Settings (admin only)
    $routes->get('settings',         'WriteToUsController::settings');
    $routes->post('settings/label',  'WriteToUsController::labelAction');
    $routes->post('settings/category','WriteToUsController::categoryAction');
});
