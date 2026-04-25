<?php

$routes->group('stc', ['namespace' => 'Modules\Stc\Controllers'], function ($routes) {
    $routes->get('/',                'StcController::dashboard');
    $routes->get('panel',            'StcController::dashboard');
    $routes->get('battery',          'StcController::dashboard');
    $routes->post('datatable',       'StcController::datatable');
    $routes->post('summary',         'StcController::summary');
    $routes->post('form',            'StcController::form');
    $routes->post('save',            'StcController::save');
    $routes->post('update-field',    'StcController::updateField');
    $routes->post('delete',          'StcController::delete');
    $routes->post('upload-invoice',  'StcController::uploadInvoice');
    $routes->post('delete-file',     'StcController::deleteFile');
    $routes->get('export',           'StcController::export');
});
