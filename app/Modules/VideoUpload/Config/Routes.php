<?php

$routes->group('video-upload', ['namespace' => 'Modules\VideoUpload\Controllers'], static function ($routes) {
    $routes->get('/', 'VideoUploadController::index');
    $routes->get('list', 'VideoUploadController::list');
    $routes->post('save', 'VideoUploadController::save');
    $routes->post('delete', 'VideoUploadController::delete');
    $routes->get('download/(:num)', 'VideoUploadController::download/$1');
});
