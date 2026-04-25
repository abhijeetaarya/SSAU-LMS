<?php

$routes->group('migration', ['namespace' => 'Modules\Migration\Controllers'], function($routes){
    $routes->get('custom-form', 'CustomForm::index');
    $routes->post('custom-form-post', 'CustomForm::save');
});