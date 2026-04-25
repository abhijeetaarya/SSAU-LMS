<?php

$routes->group('bookmarks', ['namespace' => 'Modules\Bookmark\Controllers'], function ($routes) {
    $routes->get('list', 'BookmarkController::list');
    $routes->get('check', 'BookmarkController::check');
    $routes->post('toggle', 'BookmarkController::toggle');
    $routes->post('remove', 'BookmarkController::remove');
    $routes->post('rename', 'BookmarkController::rename');
    $routes->post('save-sort', 'BookmarkController::saveSort');
});
