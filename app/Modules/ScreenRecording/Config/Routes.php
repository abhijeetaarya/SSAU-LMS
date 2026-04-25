<?php

$routes->group('screen-recording', ['namespace' => 'Modules\ScreenRecording\Controllers'], static function ($routes) {
    $routes->get('/', 'ScreenRecordingController::index');
    $routes->get('list', 'ScreenRecordingController::list');
    $routes->post('save', 'ScreenRecordingController::save');
    $routes->post('delete', 'ScreenRecordingController::delete');
});
