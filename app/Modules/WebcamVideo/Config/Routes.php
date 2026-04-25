<?php

$routes->group('webcam-video', ['namespace' => 'Modules\WebcamVideo\Controllers'], static function ($routes) {
    $routes->get('/', 'WebcamVideoController::index');
    $routes->get('list', 'WebcamVideoController::list');
    $routes->post('save', 'WebcamVideoController::save');
    $routes->post('delete', 'WebcamVideoController::delete');
});
