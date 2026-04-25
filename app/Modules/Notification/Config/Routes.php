<?php

$routes->group('notifications', ['namespace' => 'Modules\Notification\Controllers'], function ($routes) {
    $routes->post('register-token', 'NotificationController::registerToken');
    $routes->post('unregister-token', 'NotificationController::unregisterToken');
    $routes->get('list', 'NotificationController::list');
    $routes->get('unread-count', 'NotificationController::unreadCount');
    $routes->post('mark-read', 'NotificationController::markRead');
    $routes->post('mark-all-read', 'NotificationController::markAllRead');
});
