<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('attention', ['namespace' => 'Modules\Attention\Controllers', 'filter' => 'adminAcl:perm,sidebar.attention'], function ($routes) {
    // Standalone list
    $routes->get('/',                   'AttentionController::index');
    // Lead-specific
    $routes->get('(:num)',              'AttentionController::detail/$1');
    $routes->post('create',             'AttentionController::create');
    $routes->post('reply',              'AttentionController::reply');
    $routes->post('close',              'AttentionController::close');
    $routes->post('reopen',             'AttentionController::reopen');
    $routes->get('load/(:num)',         'AttentionController::loadThread/$1');  // AJAX thread
    $routes->get('unread-count',        'AttentionController::unreadCount');    // AJAX badge
});
